<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Zip_updater
{
    /**
     * Converte um tamanho no formato php.ini (ex: 128M, 2G) em bytes.
     *
     * @param string|int $value
     * @return int
     */
    public function parseIniBytes($value)
    {
        $raw = trim((string) $value);
        if ($raw === '' || $raw === '-1') {
            return 0;
        }

        $unit = strtolower(substr($raw, -1));
        $num = (float) $raw;

        switch ($unit) {
            case 'g':
                $num *= 1024;
                // no break
            case 'm':
                $num *= 1024;
                // no break
            case 'k':
                $num *= 1024;
                break;
        }

        return (int) round($num);
    }

    /**
     * Formata bytes em texto legível.
     *
     * @param int|float $bytes
     * @return string
     */
    public function formatBytes($bytes)
    {
        $bytes = (float) $bytes;
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $idx = 0;
        while ($bytes >= 1024 && $idx < count($units) - 1) {
            $bytes /= 1024;
            $idx++;
        }

        $decimals = $idx === 0 ? 0 : ($bytes >= 100 ? 0 : 1);
        return number_format($bytes, $decimals, ',', '.') . ' ' . $units[$idx];
    }

    /**
     * Retorna os limites efetivos de upload do servidor PHP.
     *
     * @return array
     */
    public function getServerUploadLimits()
    {
        $uploadRaw = (string) ini_get('upload_max_filesize');
        $postRaw = (string) ini_get('post_max_size');

        $uploadBytes = $this->parseIniBytes($uploadRaw);
        $postBytes = $this->parseIniBytes($postRaw);

        $positives = [];
        if ($uploadBytes > 0) {
            $positives[] = $uploadBytes;
        }
        if ($postBytes > 0) {
            $positives[] = $postBytes;
        }

        $effectiveBytes = !empty($positives) ? min($positives) : 0;

        return [
            'upload_max_filesize' => $uploadRaw !== '' ? $uploadRaw : 'N/D',
            'post_max_size' => $postRaw !== '' ? $postRaw : 'N/D',
            'effective_bytes' => $effectiveBytes,
            'effective_label' => $effectiveBytes > 0 ? $this->formatBytes($effectiveBytes) : 'Ilimitado',
        ];
    }

    /**
     * Aplica atualização offline a partir de um arquivo ZIP contendo a estrutura htdocs/...
     *
     * @param string $zipFilePath
     * @param string $originalFileName
     * @param array $options
     * @return array
     */
    public function apply($zipFilePath, $originalFileName = '', array $options = [])
    {
        $opts = [
            'preservar_sql_env' => array_key_exists('preservar_sql_env', $options) ? (bool) $options['preservar_sql_env'] : true,
            'preservar_assets_midias' => array_key_exists('preservar_assets_midias', $options) ? (bool) $options['preservar_assets_midias'] : true,
            'preservar_assets_total' => !empty($options['preservar_assets_total']),
            'preservar_htaccess' => array_key_exists('preservar_htaccess', $options) ? (bool) $options['preservar_htaccess'] : true,
            'reset_opcache' => array_key_exists('reset_opcache', $options) ? (bool) $options['reset_opcache'] : true,
        ];

        $zipName = $originalFileName !== '' ? basename($originalFileName) : basename((string) $zipFilePath);

        $result = [
            'success' => false,
            'message' => '',
            'zip_name' => $zipName,
            'total_in_zip' => 0,
            'updated_count' => 0,
            'preserved_count' => 0,
            'ignored_count' => 0,
            'removed_count' => 0,
            'error_count' => 0,
            'updated_sample' => [],
            'preserved_sample' => [],
            'removed_sample' => [],
            'errors' => [],
            'options' => $opts,
        ];

        if (!class_exists('ZipArchive')) {
            $result['message'] = 'A extensão PHP ZipArchive não está habilitada neste servidor.';
            return $result;
        }

        if ($zipFilePath === '' || !is_file($zipFilePath) || !is_readable($zipFilePath)) {
            $result['message'] = 'Não foi possível ler o arquivo ZIP enviado.';
            return $result;
        }

        $baseReal = realpath(FCPATH);
        if ($baseReal === false || !is_dir($baseReal)) {
            $result['message'] = 'Diretório raiz da aplicação (FCPATH) não localizado.';
            return $result;
        }
        $baseRealPrefix = rtrim($baseReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        @set_time_limit(0);

        $zip = new ZipArchive();
        $openStatus = $zip->open($zipFilePath);
        if ($openStatus !== true) {
            $result['message'] = 'Falha ao abrir o arquivo ZIP (código ' . (string) $openStatus . '). Verifique se o pacote está íntegro.';
            return $result;
        }

        $prefix = $this->detectHtdocsPrefix($zip);
        if ($prefix === null) {
            $zip->close();
            $result['message'] = 'Estrutura inválida: o arquivo ZIP deve conter a pasta htdocs/ ou os arquivos raiz da aplicação (index.php e application/config/config.php).';
            return $result;
        }

        $numEntries = (int) $zip->numFiles;
        $prefixLen = strlen($prefix);
        $cleanupManifest = null;

        for ($i = 0; $i < $numEntries; $i++) {
            $rawName = $zip->getNameIndex($i);
            if ($rawName === false) {
                continue;
            }

            $normalized = $this->normalizeEntryName($rawName);
            if ($normalized === '' || substr($normalized, -1) === '/') {
                continue;
            }

            if ($this->isJunkEntry($normalized)) {
                $result['ignored_count']++;
                continue;
            }

            if ($prefix !== '' && stripos($normalized, $prefix) !== 0) {
                $result['ignored_count']++;
                continue;
            }

            $relPath = $prefix !== '' ? ltrim(substr($normalized, $prefixLen), '/') : ltrim($normalized, '/');
            if ($relPath === '') {
                continue;
            }

            // Segurança contra path traversal, nul-byte, drive Windows e symlink Unix
            if ($this->isUnsafeRelativePath($relPath) || $this->isUnixSymlink($zip, $i)) {
                $result['error_count']++;
                if (count($result['errors']) < 20) {
                    $result['errors'][] = 'Entrada bloqueada por segurança: ' . $relPath;
                }
                continue;
            }

            // Manifesto opcional de limpeza: lido em memória sem gravar em produção
            if (strtolower($relPath) === '.ota-cleanup.json') {
                $rawCleanup = $zip->getFromIndex($i);
                if (is_string($rawCleanup) && $rawCleanup !== '' && strlen($rawCleanup) <= 1048576) {
                    $decodedCleanup = json_decode($rawCleanup, true);
                    if (is_array($decodedCleanup)) {
                        $cleanupManifest = $decodedCleanup;
                    }
                }
                $result['ignored_count']++;
                continue;
            }

            if ($this->isAlwaysIgnoredPath($relPath)) {
                $result['ignored_count']++;
                continue;
            }

            $result['total_in_zip']++;

            if ($this->shouldPreservePath($relPath, $opts)) {
                $result['preserved_count']++;
                if (count($result['preserved_sample']) < 25) {
                    $result['preserved_sample'][] = $relPath;
                }
                continue;
            }

            $destPath = $baseReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
            $destDir = dirname($destPath);

            if (!is_dir($destDir) && !@mkdir($destDir, 0755, true) && !is_dir($destDir)) {
                $result['error_count']++;
                if (count($result['errors']) < 20) {
                    $result['errors'][] = 'Não foi possível criar diretório para: ' . $relPath;
                }
                continue;
            }

            $destDirReal = realpath($destDir);
            if ($destDirReal === false || ($destDirReal !== $baseReal && strpos($destDirReal . DIRECTORY_SEPARATOR, $baseRealPrefix) !== 0)) {
                $result['error_count']++;
                if (count($result['errors']) < 20) {
                    $result['errors'][] = 'Destino fora do diretório da aplicação: ' . $relPath;
                }
                continue;
            }

            if (is_link($destPath)) {
                $result['error_count']++;
                if (count($result['errors']) < 20) {
                    $result['errors'][] = 'Destino é um link simbólico e foi bloqueado: ' . $relPath;
                }
                continue;
            }

            if ($this->extractEntryAtomically($zip, $rawName, $destPath)) {
                $result['updated_count']++;
                if (count($result['updated_sample']) < 25) {
                    $result['updated_sample'][] = $relPath;
                }
            } else {
                $result['error_count']++;
                if (count($result['errors']) < 20) {
                    $result['errors'][] = 'Falha ao gravar arquivo: ' . $relPath;
                }
            }
        }

        $zip->close();

        if (is_array($cleanupManifest) && $result['updated_count'] > 0) {
            $this->applyCleanupManifest($baseReal, $baseRealPrefix, $cleanupManifest, $opts, $result);
        }

        if ($result['total_in_zip'] === 0 && $result['removed_count'] === 0 && $result['error_count'] === 0) {
            $result['message'] = 'A pasta htdocs/ dentro do arquivo ZIP não contém arquivos válidos para atualizar.';
            return $result;
        }

        if ($opts['reset_opcache'] && $result['updated_count'] > 0 && function_exists('opcache_reset')) {
            @opcache_reset();
        }

        if ($result['error_count'] > 0 && $result['updated_count'] === 0) {
            $result['success'] = false;
            $result['message'] = 'Não foi possível aplicar a atualização: ' . $result['error_count'] . ' falha(s) de gravação ou validação.';
            return $result;
        }

        $result['success'] = true;
        $msg = 'Atualização concluída! '
            . $result['updated_count'] . ' arquivo(s) atualizado(s), '
            . $result['preserved_count'] . ' preservado(s)';
        if ($result['removed_count'] > 0) {
            $msg .= ', ' . $result['removed_count'] . ' removido(s)';
        }
        if ($result['error_count'] > 0) {
            $msg .= ' (' . $result['error_count'] . ' erro(s))';
        }
        $msg .= '.';
        $result['message'] = $msg;

        return $result;
    }

    /**
     * Normaliza separadores e prefixos relativos de uma entrada do ZIP.
     *
     * @param string $name
     * @return string
     */
    private function normalizeEntryName($name)
    {
        $clean = str_replace('\\', '/', (string) $name);
        while (strpos($clean, './') === 0 || strpos($clean, '/') === 0) {
            if (strpos($clean, './') === 0) {
                $clean = substr($clean, 2);
            } else {
                $clean = substr($clean, 1);
            }
        }
        return $clean;
    }

    /**
     * Identifica lixo de sistema operacional no ZIP antes de detectar htdocs/.
     *
     * @param string $normalized
     * @return bool
     */
    private function isJunkEntry($normalized)
    {
        $lower = strtolower($normalized);
        if (strpos($lower, '__macosx/') === 0 || strpos($lower, '/__macosx/') !== false) {
            return true;
        }
        $base = basename($lower);
        return $base === '.ds_store' || $base === 'thumbs.db';
    }

    /**
     * Detecta o prefixo da aplicação no ZIP:
     * 1. htdocs/ direto
     * 2. <wrapper>/htdocs/ único
     * 3. Raiz direta ('') quando contiver index.php e application/config/config.php
     * 4. <repo>-<ref>/ único (zipball do GitHub) contendo index.php e application/config/config.php
     *
     * @param ZipArchive $zip
     * @return string|null
     */
    private function detectHtdocsPrefix(ZipArchive $zip)
    {
        $htdocsWrappers = [];
        $rootHasIndex = false;
        $rootHasConfig = false;
        $topWrappers = [];
        $numEntries = (int) $zip->numFiles;

        for ($i = 0; $i < $numEntries; $i++) {
            $rawName = $zip->getNameIndex($i);
            if ($rawName === false) {
                continue;
            }
            $normalized = $this->normalizeEntryName($rawName);
            if ($normalized === '' || $this->isJunkEntry($normalized)) {
                continue;
            }

            if (preg_match('#^(htdocs)/(.*)$#i', $normalized, $m)) {
                return $m[1] . '/';
            }

            if (preg_match('#^([^/]+/htdocs)/(.*)$#i', $normalized, $m)) {
                $htdocsWrappers[strtolower($m[1])] = $m[1] . '/';
                continue;
            }

            $lower = strtolower($normalized);
            if ($lower === 'index.php') {
                $rootHasIndex = true;
            } elseif ($lower === 'application/config/config.php') {
                $rootHasConfig = true;
            } elseif (preg_match('#^([^/]+)/(.*)$#', $normalized, $m)) {
                $wrapName = $m[1];
                $wrapKey = strtolower($wrapName);
                $inner = strtolower($m[2]);
                if (!isset($topWrappers[$wrapKey])) {
                    $topWrappers[$wrapKey] = [
                        'prefix' => $wrapName . '/',
                        'has_index' => false,
                        'has_config' => false,
                    ];
                }
                if ($inner === 'index.php') {
                    $topWrappers[$wrapKey]['has_index'] = true;
                } elseif ($inner === 'application/config/config.php') {
                    $topWrappers[$wrapKey]['has_config'] = true;
                }
            }
        }

        if (count($htdocsWrappers) === 1) {
            return reset($htdocsWrappers);
        }

        if ($rootHasIndex && $rootHasConfig) {
            return '';
        }

        $validZipballWrappers = [];
        foreach ($topWrappers as $info) {
            if ($info['has_index'] && $info['has_config']) {
                $validZipballWrappers[] = $info['prefix'];
            }
        }

        if (count($validZipballWrappers) === 1) {
            return $validZipballWrappers[0];
        }

        return null;
    }

    /**
     * Bloqueia path traversal, nul bytes e drivers Windows.
     *
     * @param string $relPath
     * @return bool
     */
    private function isUnsafeRelativePath($relPath)
    {
        if (strpos($relPath, "\0") !== false || preg_match('#^[a-zA-Z]:#', $relPath)) {
            return true;
        }

        $parts = explode('/', $relPath);
        foreach ($parts as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                return true;
            }
        }

        return false;
    }

    /**
     * Verifica se a entrada no ZIP é um symlink Unix.
     *
     * @param ZipArchive $zip
     * @param int $index
     * @return bool
     */
    private function isUnixSymlink(ZipArchive $zip, $index)
    {
        $stat = $zip->statIndex($index);
        if (!is_array($stat)) {
            return false;
        }

        if (isset($stat['opsys'], $stat['external_attributes']) && (int) $stat['opsys'] === ZipArchive::OPSYS_UNIX) {
            $mode = (((int) $stat['external_attributes']) >> 16) & 0xF000;
            if ($mode === 0xA000) {
                return true;
            }
        }

        return false;
    }

    /**
     * Arquivos internos/temporários que nunca devem ser aplicados por OTA.
     *
     * @param string $relPath
     * @return bool
     */
    private function isAlwaysIgnoredPath($relPath)
    {
        $lower = strtolower($relPath);

        if ($lower === '.git' || strpos($lower, '.git/') === 0 || strpos($lower, '/.git/') !== false) {
            return true;
        }
        if ($lower === '.github' || strpos($lower, '.github/') === 0 || strpos($lower, '/.github/') !== false) {
            return true;
        }
        if (strpos($lower, '__macosx/') === 0 || strpos($lower, '/__macosx/') !== false) {
            return true;
        }

        $base = basename($lower);
        if ($base === '.ds_store' || $base === 'thumbs.db' || strpos($base, '.ota_tmp_') !== false) {
            return true;
        }

        if (preg_match('#^application/logs/log-.*\.php$#i', $lower)) {
            return true;
        }

        if (strpos($lower, 'ci_sessions/') === 0) {
            return true;
        }

        if (strpos($lower, 'application/cache/ota_chunks/') === 0 || strpos($lower, 'application/cache/gh_backups/') === 0) {
            return true;
        }

        if ($lower === 'banco.sql' || preg_match('#^banco de testes.*\.sql$#i', $base)) {
            return true;
        }

        return false;
    }

    /**
     * Verifica se um caminho relativo deve ser preservado conforme opções escolhidas pelo usuário.
     *
     * @param string $relPath
     * @param array $opts
     * @return bool
     */
    private function shouldPreservePath($relPath, array $opts)
    {
        $lower = strtolower($relPath);

        if ($opts['preservar_sql_env']) {
            if ($lower === 'application/config/database.php' || $lower === 'application/.multilojas.json') {
                return true;
            }
            if (preg_match('#^application/\.env(\..*)?$#i', $lower) && $lower !== 'application/.env.example') {
                return true;
            }
        }

        if ($opts['preservar_assets_total']) {
            if (strpos($lower, 'assets/') === 0) {
                return true;
            }
        } elseif ($opts['preservar_assets_midias']) {
            if (
                strpos($lower, 'assets/uploads/') === 0 ||
                strpos($lower, 'assets/anexos/') === 0 ||
                strpos($lower, 'assets/arquivos/') === 0 ||
                strpos($lower, 'assets/userimage/') === 0
            ) {
                return true;
            }
        }

        if ($opts['preservar_htaccess']) {
            if ($lower === '.htaccess' || $lower === 'application/.htaccess') {
                return true;
            }
        }

        return false;
    }

    /**
     * Extrai uma entrada do ZIP via stream para arquivo temporário irmão e move atomicamente.
     *
     * @param ZipArchive $zip
     * @param string $rawEntryName
     * @param string $destPath
     * @return bool
     */
    private function extractEntryAtomically(ZipArchive $zip, $rawEntryName, $destPath)
    {
        $in = $zip->getStream($rawEntryName);
        if ($in === false) {
            return false;
        }

        $suffix = function_exists('random_bytes') ? bin2hex(random_bytes(4)) : str_replace('.', '', uniqid('', true));
        $tmpPath = $destPath . '.ota_tmp_' . $suffix;

        $out = @fopen($tmpPath, 'wb');
        if ($out === false) {
            fclose($in);
            return false;
        }

        $writeOk = true;
        while (!feof($in)) {
            $chunk = fread($in, 65536);
            if ($chunk === false) {
                $writeOk = false;
                break;
            }
            if ($chunk !== '' && @fwrite($out, $chunk) === false) {
                $writeOk = false;
                break;
            }
        }

        fclose($in);
        fclose($out);

        if (!$writeOk) {
            @unlink($tmpPath);
            return false;
        }

        if (@rename($tmpPath, $destPath)) {
            clearstatcache(true, $destPath);
            if (is_file($destPath)) {
                return true;
            }
            @unlink($destPath);
            return false;
        }

        if (@copy($tmpPath, $destPath)) {
            @unlink($tmpPath);
            clearstatcache(true, $destPath);
            if (is_file($destPath)) {
                return true;
            }
            @unlink($destPath);
            return false;
        }

        @unlink($tmpPath);
        return false;
    }

    /**
     * Remove apenas arquivos obsoletos listados explicitamente em .ota-cleanup.json,
     * bloqueando caminhos inseguros, links simbólicos e arquivos protegidos.
     *
     * @param string $baseReal
     * @param string $baseRealPrefix
     * @param array $manifest
     * @param array $opts
     * @param array &$result
     * @return void
     */
    private function applyCleanupManifest($baseReal, $baseRealPrefix, array $manifest, array $opts, array &$result)
    {
        $protectedExact = [
            'index.php',
            '.htaccess',
            'application/.htaccess',
            'application/config/database.php',
            'application/.multilojas.json',
            'banco.sql',
        ];

        $deleteFiles = isset($manifest['delete_files']) && is_array($manifest['delete_files'])
            ? $manifest['delete_files']
            : [];

        foreach ($deleteFiles as $rawRel) {
            $rel = $this->normalizeEntryName((string) $rawRel);
            $rel = ltrim($rel, '/');
            if ($rel === '' || substr($rel, -1) === '/' || $this->isUnsafeRelativePath($rel)) {
                continue;
            }

            $lower = strtolower($rel);
            if (
                in_array($lower, $protectedExact, true)
                || (preg_match('#^application/\.env(\..*)?$#i', $lower) && $lower !== 'application/.env.example')
                || strpos($lower, 'assets/uploads/') === 0
                || strpos($lower, 'assets/anexos/') === 0
                || strpos($lower, 'assets/arquivos/') === 0
                || strpos($lower, 'assets/userimage/') === 0
                || $this->shouldPreservePath($rel, $opts)
            ) {
                continue;
            }

            $candidate = $baseReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (! file_exists($candidate) && ! is_link($candidate)) {
                continue;
            }
            if (is_link($candidate) || is_dir($candidate)) {
                continue;
            }
            $realTarget = realpath($candidate);
            if ($realTarget === false || strpos($realTarget, $baseRealPrefix) !== 0) {
                continue;
            }

            if (@unlink($realTarget)) {
                $result['removed_count']++;
                if (count($result['removed_sample']) < 25) {
                    $result['removed_sample'][] = $rel;
                }
            }
        }

        $deleteDirs = isset($manifest['delete_dirs_if_empty']) && is_array($manifest['delete_dirs_if_empty'])
            ? $manifest['delete_dirs_if_empty']
            : [];
        usort($deleteDirs, static function ($a, $b) {
            return strlen((string) $b) <=> strlen((string) $a);
        });

        foreach ($deleteDirs as $rawDir) {
            $dirRel = trim($this->normalizeEntryName((string) $rawDir), '/');
            if ($dirRel === '' || $this->isUnsafeRelativePath($dirRel)) {
                continue;
            }
            $lowerDir = strtolower($dirRel);
            if (
                strpos($lowerDir, 'assets/uploads') === 0
                || strpos($lowerDir, 'assets/anexos') === 0
                || strpos($lowerDir, 'assets/arquivos') === 0
                || strpos($lowerDir, 'assets/userimage') === 0
            ) {
                continue;
            }
            $dirPath = $baseReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dirRel);
            if (! is_dir($dirPath) || is_link($dirPath)) {
                continue;
            }
            $realDir = realpath($dirPath);
            if ($realDir === false || $realDir === $baseReal || strpos($realDir . DIRECTORY_SEPARATOR, $baseRealPrefix) !== 0) {
                continue;
            }
            $entries = @scandir($realDir);
            if (is_array($entries) && count($entries) === 2) {
                @rmdir($realDir);
            }
        }
    }
}
