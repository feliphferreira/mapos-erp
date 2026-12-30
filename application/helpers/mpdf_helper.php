<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

require_once __DIR__ . '/../vendor/autoload.php';

if (! function_exists('mpdf_resolve_temp_dir')) {
    /**
     * Resolve an application-isolated, writable temporary directory for mPDF cache.
     */
    function mpdf_resolve_temp_dir()
    {
        $candidates = [
            rtrim(FCPATH, '/\\') . '/assets/uploads/temp',
            rtrim(APPPATH, '/\\') . '/cache/mpdf_tmp',
            rtrim(sys_get_temp_dir(), '/\\') . '/mapos_mpdf_' . substr(md5(FCPATH), 0, 12),
        ];

        foreach ($candidates as $dir) {
            $subDirs = [
                $dir,
                $dir . '/mpdf',
                $dir . '/mpdf/ttfontdata',
            ];

            $ok = true;
            foreach ($subDirs as $sub) {
                if (! is_dir($sub)) {
                    @mkdir($sub, 0775, true);
                }
                if (! is_dir($sub) || ! is_writable($sub)) {
                    $ok = false;
                    break;
                }
            }

            if ($ok) {
                return $dir;
            }
        }

        return rtrim(sys_get_temp_dir(), '/\\');
    }
}

if (! function_exists('mpdf_write_html_chunked')) {
    /**
     * Escreve HTML grande no mPDF em fatias seguras para evitar estouro de pcre.backtrack_limit.
     */
    function mpdf_write_html_chunked(\Mpdf\Mpdf $mpdf, string $html): void
    {
        $len = strlen($html);
        if ($len <= 600000) {
            $mpdf->WriteHTML($html);

            return;
        }

        // Extrai blocos <style> para aplicar uma vez como HEADER_CSS
        $styles = '';
        $bodyHtml = preg_replace_callback('/<style\b[^>]*>(.*?)<\/style>/is', static function ($m) use (&$styles) {
            $styles .= $m[1] . "\n";

            return '';
        }, $html);
        if ($bodyHtml === null) {
            $bodyHtml = $html;
        }

        if (trim($styles) !== '') {
            $mpdf->WriteHTML($styles, \Mpdf\HTMLParserMode::HEADER_CSS);
        }

        // Remove envelope <head>...</head> se presente
        $bodyHtml = preg_replace('/<head\b[^>]*>.*?<\/head>/is', '', $bodyHtml) ?? $bodyHtml;
        if (preg_match('/<body\b[^>]*>(.*)<\/body>/is', $bodyHtml, $mb)) {
            $bodyHtml = $mb[1];
        }

        $maxChunk = 350000;
        $offset = 0;
        $totalLen = strlen($bodyHtml);
        while ($offset < $totalLen) {
            $remaining = $totalLen - $offset;
            if ($remaining <= $maxChunk) {
                $chunk = substr($bodyHtml, $offset);
                $offset = $totalLen;
            } else {
                $slice = substr($bodyHtml, $offset, $maxChunk);
                $cut = strrpos($slice, '</tr>');
                if ($cut !== false && $cut > 1000) {
                    $cut += 5;
                } else {
                    $cut = strrpos($slice, '</div>');
                    if ($cut !== false && $cut > 1000) {
                        $cut += 6;
                    } else {
                        $cut = strrpos($slice, '>');
                        $cut = ($cut !== false && $cut > 1000) ? ($cut + 1) : $maxChunk;
                    }
                }
                $chunk = substr($bodyHtml, $offset, $cut);
                $offset += $cut;
            }
            if ($chunk !== '') {
                $mpdf->WriteHTML($chunk, \Mpdf\HTMLParserMode::HTML_BODY);
            }
        }
    }
}

function pdf_create($html, $filename, $stream = true, $landscape = false)
{
    @ini_set('pcre.backtrack_limit', '10000000');
    @ini_set('pcre.recursion_limit', '1000000');
    $curMem = trim((string) ini_get('memory_limit'));
    if ($curMem !== '-1' && $curMem !== '') {
        $unit = strtolower(substr($curMem, -1));
        $val = (float) $curMem;
        $bytes = $val * ($unit === 'g' ? 1073741824 : ($unit === 'm' ? 1048576 : ($unit === 'k' ? 1024 : 1)));
        if ($bytes > 0 && $bytes < 536870912) {
            @ini_set('memory_limit', '512M');
        }
    }

    $tempDir = mpdf_resolve_temp_dir();

    $mpdf = new \Mpdf\Mpdf([
        'mode' => 'utf-8',
        'format' => $landscape ? 'A4-L' : 'A4',
        'tempDir' => $tempDir,
        'simpleTables' => true,
        'packTableData' => true,
        'useSubstitutions' => false,
    ]);

    $mpdf->showImageErrors = false;
    mpdf_write_html_chunked($mpdf, (string) $html);

    if ($stream) {
        $mpdf->Output($filename . '.pdf', 'I');
    } else {
        $uploadTempDir = rtrim(FCPATH, '/\\') . '/assets/uploads/temp';
        if (! is_dir($uploadTempDir)) {
            @mkdir($uploadTempDir, 0775, true);
        }

        $filePath = $uploadTempDir . '/' . $filename . '.pdf';
        $mpdf->Output($filePath, 'F');

        return $filePath;
    }
}
