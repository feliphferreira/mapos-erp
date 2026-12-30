<?php

use Piggly\Pix\Parser;

if (! function_exists('convertUrlToUploadsPath')) {
    function convertUrlToUploadsPath($url)
    {
        if (! $url) {
            return;
        }

        return FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . basename($url);
    }
}

if (! function_exists('limitarTexto')) {
    function limitarTexto($texto, $limite)
    {
        $contador = strlen($texto);

        if ($contador >= $limite) {
            $texto = substr($texto, 0, strrpos(substr($texto, 0, $limite), ' ')) . '...';

            return $texto;
        } else {
            return $texto;
        }
    }
}

if (! function_exists('getMoneyAsCents')) {
    function getMoneyAsCents($value)
    {
        // make sure we are dealing with a proper number now, no +.4393 or 3...304 or 76.5895,94
        if (! is_numeric($value)) {
            throw new \InvalidArgumentException('A entrada deve ser numérica!');
        }

        return intval(round(floatval($value), 2) * 100);
    }
}

if (! function_exists('getCobrancaTransactionStatus')) {
    function getCobrancaTransactionStatus($paymentGatewaysConfig, $paymentGateway, $status)
    {
        return $paymentGatewaysConfig[$paymentGateway]['transaction_status'][$status];
    }
}

if (! function_exists('getPixKeyType')) {
    function getPixKeyType($value)
    {
        if (Parser::validateDocument($value)) {
            return Parser::KEY_TYPE_DOCUMENT;
        }

        if (Parser::validateEmail($value)) {
            return Parser::KEY_TYPE_EMAIL;
        }

        if (Parser::validatePhone($value)) {
            return Parser::KEY_TYPE_PHONE;
        }

        if (Parser::validateRandom($value)) {
            return Parser::KEY_TYPE_RANDOM;
        }

        return null;
    }
}

if (! function_exists('getAmount')) {
    function getAmount($money)
    {
        $cleanString = preg_replace('/([^0-9\.,])/i', '', $money);
        $onlyNumbersString = preg_replace('/([^0-9])/i', '', $money);

        $separatorsCountToBeErased = strlen($cleanString) - strlen($onlyNumbersString) - 1;

        $stringWithCommaOrDot = preg_replace('/([,\.])/', '', $cleanString, $separatorsCountToBeErased);
        $removedThousandSeparator = preg_replace('/(\.|,)(?=[0-9]{3,}$)/', '', $stringWithCommaOrDot);

        return floatval(str_replace(',', '.', $removedThousandSeparator));
    }
}

if (! function_exists('item_parse_decimal')) {
    /**
     * Converte entrada decimal (PT-BR ou US) para float nao-negativo, ou null se invalido.
     */
    function item_parse_decimal($valor): ?float
    {
        if (is_int($valor) || is_float($valor)) {
            return (! is_nan((float) $valor) && ! is_infinite((float) $valor) && $valor >= 0) ? (float) $valor : null;
        }
        if (! is_string($valor)) {
            return null;
        }

        $limpo = trim($valor);
        $limpo = preg_replace('/R\$|\s+/u', '', $limpo);
        if ($limpo === '' || $limpo === null) {
            return null;
        }

        if (strpos($limpo, ',') !== false && strpos($limpo, '.') !== false) {
            // Se a ultima virgula vier depois do ultimo ponto, formato BR (1.234,56)
            if (strrpos($limpo, ',') > strrpos($limpo, '.')) {
                $limpo = str_replace('.', '', $limpo);
                $limpo = str_replace(',', '.', $limpo);
            } else {
                // Formato US (1,234.56)
                $limpo = str_replace(',', '', $limpo);
            }
        } elseif (strpos($limpo, ',') !== false) {
            $limpo = str_replace(',', '.', $limpo);
        }

        if (! is_numeric($limpo)) {
            return null;
        }

        $num = (float) $limpo;

        return $num >= 0 ? $num : null;
    }
}

if (! function_exists('item_valor_bruto')) {
    /**
     * Valor bruto do item (preco x quantidade) antes do desconto individual.
     */
    function item_valor_bruto(object $item): float
    {
        $preco = (float) ($item->preco ?? 0) ?: (float) ($item->precoVenda ?? 0);
        $qtd = (float) ($item->quantidade ?? 0) ?: 1.0;

        return round($preco * $qtd, 2);
    }
}

if (! function_exists('item_valor_liquido')) {
    /**
     * Valor liquido do item ja com o desconto individual aplicado.
     * Protege linhas antigas de servicos_os que tenham subTotal nulo ou zerado sem desconto.
     */
    function item_valor_liquido(object $item): float
    {
        if ((float) ($item->desconto ?? 0) > 0) {
            return round(max(0.0, (float) ($item->subTotal ?? 0)), 2);
        }

        if (isset($item->subTotal) && $item->subTotal !== '' && $item->subTotal !== null && (float) $item->subTotal > 0) {
            return round((float) $item->subTotal, 2);
        }

        return item_valor_bruto($item);
    }
}

if (! function_exists('item_calcular_desconto')) {
    /**
     * Calcula desconto individual de um item em 'real' ou 'porcento'.
     *
     * @return array{0: array{tipo_desconto: ?string, desconto: float, subTotal: float, valor_desconto_real: float}, 1: ?string}
     */
    function item_calcular_desconto(float $bruto, $tipo, $valor): array
    {
        $bruto = round(max(0.0, $bruto), 2);
        $semDesconto = [
            'tipo_desconto' => null,
            'desconto' => 0.0,
            'subTotal' => $bruto,
            'valor_desconto_real' => 0.0,
        ];

        if ($valor === null || (is_scalar($valor) && trim((string) $valor) === '')) {
            return [$semDesconto, null];
        }

        if (! is_scalar($valor)) {
            return [$semDesconto, 'Informe um desconto válido para o item (ex.: 10 ou 10,50).'];
        }

        $numero = item_parse_decimal($valor);
        if ($numero === null) {
            return [$semDesconto, 'Informe um desconto válido para o item (ex.: 10 ou 10,50).'];
        }

        if ($numero == 0.0) {
            return [$semDesconto, null];
        }

        $tipo = is_string($tipo) ? trim($tipo) : '';
        if (! in_array($tipo, ['real', 'porcento'], true)) {
            return [$semDesconto, 'Tipo de desconto inválido.'];
        }

        if ($tipo === 'porcento' && $numero > 100.0) {
            return [$semDesconto, 'O desconto em porcentagem não pode ultrapassar 100%.'];
        }

        $emReais = ($tipo === 'porcento') ? round($bruto * $numero / 100.0, 2) : round($numero, 2);
        if ($emReais > $bruto) {
            return [$semDesconto, 'O desconto do item não pode ser maior que o valor bruto (R$ ' . number_format($bruto, 2, ',', '.') . ').'];
        }

        return [[
            'tipo_desconto' => $tipo,
            'desconto' => round($numero, 2),
            'subTotal' => round(max(0.0, $bruto - $emReais), 2),
            'valor_desconto_real' => $emReais,
        ], null];
    }
}

if (! function_exists('item_desconto_texto')) {
    /**
     * Formata o desconto individual do item para exibicao ("R$ 10,00" ou "10% (R$ 15,00)").
     */
    function item_desconto_texto(object $item): string
    {
        $desconto = (float) ($item->desconto ?? 0);
        if ($desconto <= 0) {
            return '';
        }

        $emReais = max(0.0, round(item_valor_bruto($item) - (float) ($item->subTotal ?? 0), 2));
        $emReaisFmt = 'R$ ' . number_format($emReais, 2, ',', '.');

        if (($item->tipo_desconto ?? null) !== 'porcento') {
            return $emReaisFmt;
        }

        $pctFmt = rtrim(rtrim(number_format($desconto, 2, ',', '.'), '0'), ',');

        return $pctFmt . '% (' . $emReaisFmt . ')';
    }
}

if (! function_exists('item_desconto_total')) {
    /**
     * Soma total em reais dos descontos individuais de uma lista de itens.
     */
    function item_desconto_total(iterable $itens): float
    {
        $soma = 0.0;
        foreach ($itens as $item) {
            if ((float) ($item->desconto ?? 0) <= 0) {
                continue;
            }
            $soma += max(0.0, item_valor_bruto($item) - (float) ($item->subTotal ?? 0));
        }

        return round($soma, 2);
    }
}
