<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Autenticação em dois fatores por TOTP (RFC 6238) sem dependência externa em nuvem.
 */
class Totp
{
    public const QUANTIDADE_CODIGOS = 10;

    private const DISCREPANCIA = 1;

    private const BASE32_ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** @var string */
    private $chave;

    /** @var string */
    private $emissor;

    public function __construct($opcoes = null)
    {
        $opcoes = is_array($opcoes) ? $opcoes : [];
        $segredoInstalacao = (string) ($opcoes['chave'] ?? config_item('encryption_key'));
        if ($segredoInstalacao === '') {
            $segredoInstalacao = (string) ($_ENV['APP_ENCRYPTION_KEY'] ?? 'mapos-totp-fallback-key');
        }

        $this->chave = hash_hkdf('sha256', $segredoInstalacao, 32, 'mapos-totp-v1');
        $this->emissor = (string) ($opcoes['emissor'] ?? (config_item('app_name') ?: 'Map-OS'));
    }

    public function criarSegredo($bytes = 20)
    {
        $raw = random_bytes(max(16, (int) $bytes));
        return $this->base32Encode($raw);
    }

    public static function formatarSegredo($segredo)
    {
        return trim(chunk_split(strtoupper((string) $segredo), 4, ' '));
    }

    public function uri($conta, $segredo)
    {
        $emissor = rawurlencode($this->emissor);
        $contaEnc = rawurlencode($this->emissor . ':' . trim((string) $conta));

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            $contaEnc,
            strtoupper(trim((string) $segredo)),
            $emissor
        );
    }

    public function qrCodeDataUri($conta, $segredo, $tamanho = 220)
    {
        $otpUri = $this->uri($conta, $segredo);

        if (class_exists(QRCode::class) && class_exists(QROptions::class)) {
            $options = new QROptions([
                'outputType' => QRCode::OUTPUT_MARKUP_SVG,
                'eccLevel' => QRCode::ECC_M,
                'scale' => 5,
                'imageBase64' => true,
            ]);

            return (string) (new QRCode($options))->render($otpUri);
        }

        return '';
    }

    public function gerarCodigo($segredo, $passo = null)
    {
        if ($passo === null) {
            $passo = (int) floor(time() / 30);
        }
        $chaveBin = $this->base32Decode($segredo);
        if ($chaveBin === '') {
            return '';
        }

        $high = (int) floor($passo / 4294967296);
        $low = $passo & 0xffffffff;
        $tempoBin = pack('NN', $high, $low);
        $hmac = hash_hmac('sha1', $tempoBin, $chaveBin, true);
        $offset = ord(substr($hmac, -1)) & 0x0f;
        $chunk = substr($hmac, $offset, 4);
        $val = unpack('N', $chunk)[1] & 0x7fffffff;

        return str_pad((string) ($val % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public function verificar($segredo, $codigo, $ultimoPasso = null, $agora = null)
    {
        $codigo = preg_replace('/\s+/', '', (string) $codigo) ?? '';
        if (! preg_match('/^\d{6}$/', $codigo)) {
            return null;
        }

        $ts = $agora !== null ? (int) $agora : time();
        $passoBase = (int) floor($ts / 30);

        for ($delta = -self::DISCREPANCIA; $delta <= self::DISCREPANCIA; $delta++) {
            $passo = $passoBase + $delta;
            if ($passo <= 0) {
                continue;
            }
            $esperado = $this->gerarCodigo($segredo, $passo);
            if ($esperado !== '' && hash_equals($esperado, $codigo)) {
                if ($ultimoPasso !== null && $passo <= (int) $ultimoPasso) {
                    return null;
                }

                return $passo;
            }
        }

        return null;
    }

    public function aceitar($modelo, $usuario, $codigo)
    {
        $codigoStr = (string) $codigo;
        if (self::pareceCodigoDeRecuperacao($codigoStr)) {
            return (bool) $modelo->usarCodigoDeRecuperacao((int) $usuario->idUsuarios, self::hashDoCodigo($codigoStr));
        }

        $segredo = $this->decifrar($usuario->totp_secreto ?? null);
        if ($segredo === null) {
            return false;
        }

        $ultimoPasso = isset($usuario->totp_ultimo_passo) && $usuario->totp_ultimo_passo !== null
            ? (int) $usuario->totp_ultimo_passo
            : null;
        $passo = $this->verificar($segredo, $codigoStr, $ultimoPasso);

        return $passo !== null && (bool) $modelo->registrarPassoTotp((int) $usuario->idUsuarios, $passo);
    }

    public function cifrar($segredo)
    {
        $nonce = random_bytes(12);
        $tag = '';
        $cifrado = openssl_encrypt((string) $segredo, 'aes-256-gcm', $this->chave, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($cifrado === false) {
            throw new RuntimeException('Não foi possível cifrar o segredo do 2FA.');
        }

        return base64_encode($nonce . $tag . $cifrado);
    }

    public function decifrar($valor)
    {
        $bruto = base64_decode((string) $valor, true);
        if ($bruto === false || strlen($bruto) < 29) {
            return null;
        }

        $segredo = openssl_decrypt(
            substr($bruto, 28),
            'aes-256-gcm',
            $this->chave,
            OPENSSL_RAW_DATA,
            substr($bruto, 0, 12),
            substr($bruto, 12, 16)
        );

        return $segredo === false ? null : $segredo;
    }

    public function gerarCodigosDeRecuperacao($quantidade = self::QUANTIDADE_CODIGOS)
    {
        $alfabeto = 'abcdefghjkmnpqrstuvwxyz23456789';
        $maxIdx = strlen($alfabeto) - 1;
        $codigos = [];

        while (count($codigos) < (int) $quantidade) {
            $letras = '';
            for ($i = 0; $i < 12; $i++) {
                $letras .= $alfabeto[random_int(0, $maxIdx)];
            }
            $codigos[$letras] = implode('-', str_split($letras, 4));
        }

        return array_values($codigos);
    }

    public static function normalizarCodigo($codigo)
    {
        return strtolower(preg_replace('/[\s\-]+/', '', (string) $codigo) ?? '');
    }

    public static function hashDoCodigo($codigo)
    {
        return hash('sha256', self::normalizarCodigo($codigo));
    }

    public static function pareceCodigoDeRecuperacao($codigo)
    {
        return (bool) preg_match('/^[a-z2-9]{12}$/', self::normalizarCodigo($codigo));
    }

    private function base32Encode($bin)
    {
        $bits = '';
        $len = strlen($bin);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($bin[$i])), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        $bitLen = strlen($bits);
        for ($i = 0; $i < $bitLen; $i += 5) {
            $chunk = str_pad(substr($bits, $i, 5), 5, '0', STR_PAD_RIGHT);
            $out .= self::BASE32_ALFABETO[bindec($chunk)];
        }

        return $out;
    }

    private function base32Decode($b32)
    {
        $b32 = strtoupper(preg_replace('/[^A-Z2-7]/i', '', (string) $b32) ?? '');
        if ($b32 === '') {
            return '';
        }

        $bits = '';
        $len = strlen($b32);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos(self::BASE32_ALFABETO, $b32[$i]);
            if ($pos === false) {
                continue;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $out = '';
        $bytesCount = (int) floor(strlen($bits) / 8);
        for ($i = 0; $i < $bytesCount; $i++) {
            $out .= chr(bindec(substr($bits, $i * 8, 8)));
        }

        return $out;
    }
}
