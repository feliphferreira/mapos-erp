<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Motor de faturamento compartilhado entre Vendas e Ordens de Serviço.
 *
 * Gera os lançamentos financeiros a partir do modal de faturamento:
 *  - desconto na hora (R$ ou %)
 *  - múltiplas formas de pagamento recebidas no ato (dinheiro, pix, cartão...)
 *  - saldo pendente (fiado / a pagar) em vencimento único ou parcelado
 *
 * Convenção da tabela `lancamentos` (a mesma usada em Financeiro):
 *  valor          = valor bruto (sem desconto)
 *  desconto       = valor do desconto em R$
 *  valor_desconto = valor líquido (com desconto)
 */
class Faturamento_lib
{
    protected $CI;

    /** @var array<string, bool> Cache de checagem de colunas da maquininha por banco (Multi-Lojas). */
    private static $maquininhaSchemaChecked = [];

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    /**
     * Garante de forma idempotente as colunas de parcelas e taxa da maquininha em `lancamentos`.
     */
    public static function ensureMaquininhaSchema($db): void
    {
        if (! $db || ! $db->table_exists('lancamentos')) {
            return;
        }
        $dbKey = (string) ($db->database ?? 'default');
        if (! empty(self::$maquininhaSchemaChecked[$dbKey])) {
            return;
        }

        $changed = false;
        if (! $db->field_exists('parcelas_cartao', 'lancamentos')) {
            $db->query('ALTER TABLE `lancamentos` ADD COLUMN `parcelas_cartao` TINYINT(2) UNSIGNED NULL DEFAULT NULL');
            $changed = true;
        }
        if (! $db->field_exists('taxa_maquininha_pct', 'lancamentos')) {
            $db->query('ALTER TABLE `lancamentos` ADD COLUMN `taxa_maquininha_pct` DECIMAL(5,2) NOT NULL DEFAULT 0.00');
            $changed = true;
        }
        if (! $db->field_exists('taxa_maquininha_valor', 'lancamentos')) {
            $db->query('ALTER TABLE `lancamentos` ADD COLUMN `taxa_maquininha_valor` DECIMAL(10,2) NOT NULL DEFAULT 0.00');
            $changed = true;
        }

        if ($changed) {
            $db->data_cache = [];
        }
        self::$maquininhaSchemaChecked[$dbKey] = true;
    }

    /**
     * Estrutura padrão das taxas da maquininha (%).
     */
    public static function getDefaultTaxasMaquininha(): array
    {
        $credito = [];
        for ($i = 1; $i <= 12; $i++) {
            $credito[$i] = 0.0;
        }

        return [
            'pix' => 0.0,
            'debito' => 0.0,
            'credito' => $credito,
        ];
    }

    /**
     * Sanitiza e normaliza taxas em percentual [0.00, 99.99].
     *
     * @param string|array|null $raw
     */
    public static function normalizarTaxasMaquininha($raw): array
    {
        $defaults = self::getDefaultTaxasMaquininha();
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return $defaults;
        }

        $clamp = static function ($v): float {
            $num = self::parseMoney($v);
            if (! is_finite($num) || $num < 0) {
                return 0.0;
            }
            if ($num > 99.99) {
                return 99.99;
            }

            return round($num, 2);
        };

        $out = $defaults;
        if (array_key_exists('pix', $raw)) {
            $out['pix'] = $clamp($raw['pix']);
        }
        if (array_key_exists('debito', $raw)) {
            $out['debito'] = $clamp($raw['debito']);
        }
        $credIn = isset($raw['credito']) && is_array($raw['credito']) ? $raw['credito'] : [];
        for ($i = 1; $i <= 12; $i++) {
            if (array_key_exists($i, $credIn)) {
                $out['credito'][$i] = $clamp($credIn[$i]);
            } elseif (array_key_exists((string) $i, $credIn)) {
                $out['credito'][$i] = $clamp($credIn[(string) $i]);
            }
        }

        return $out;
    }

    /**
     * Lê a configuração atual de taxas da maquininha (preferindo `financeiro_taxas_pagamento` com fallback em `configuracoes`).
     */
    public static function getConfigTaxasMaquininha($db = null): array
    {
        if (! $db) {
            $ci = &get_instance();
            $db = $ci->db ?? null;
        }
        $ativo = true;
        $taxas = self::getDefaultTaxasMaquininha();
        $bandeiras = [];
        $temBandeirasCustom = false;

        if ($db && $db->table_exists('configuracoes')) {
            $rows = $db->select('config, valor')
                ->from('configuracoes')
                ->where_in('config', ['maquininha_taxas_ativo', 'maquininha_taxas_json'])
                ->get()
                ->result();
            foreach ($rows as $row) {
                if ($row->config === 'maquininha_taxas_ativo') {
                    $ativo = ((string) $row->valor === '1');
                } elseif ($row->config === 'maquininha_taxas_json') {
                    $taxas = self::normalizarTaxasMaquininha((string) $row->valor);
                }
            }
        }

        if ($db && $db->table_exists('financeiro_taxas_pagamento')) {
            $tRows = $db->where('ativo', 1)->get('financeiro_taxas_pagamento')->result_array();
            if (! empty($tRows)) {
                foreach ($tRows as $tr) {
                    $b = (string) ($tr['bandeira'] ?: 'todas');
                    $f = (string) $tr['forma'];
                    $p = $f === 'credito' ? max(1, min(12, (int) $tr['parcelas'])) : 1;
                    $pct = round(max(0.0, min(99.99, (float) $tr['taxa_pct'])), 2);
                    $prazo = max(0, (int) ($tr['prazo_dias'] ?? ($f === 'pix' ? 0 : ($f === 'debito' ? 1 : 30))));
                    $contaDest = ! empty($tr['conta_destino_id']) ? (int) $tr['conta_destino_id'] : null;

                    $bandeiras[$b][$f][$p] = [
                        'taxa_pct' => $pct,
                        'prazo_dias' => $prazo,
                        'conta_destino_id' => $contaDest,
                    ];

                    if ($b === 'todas') {
                        if ($f === 'pix') {
                            $taxas['pix'] = $pct;
                        } elseif ($f === 'debito') {
                            $taxas['debito'] = $pct;
                        } elseif ($f === 'credito') {
                            $taxas['credito'][$p] = $pct;
                        }
                    } else {
                        if ($pct > 0) {
                            $temBandeirasCustom = true;
                        }
                    }
                }
            }
        }

        return [
            'ativo' => $ativo,
            'taxas' => $taxas,
            'bandeiras' => $bandeiras,
            'tem_bandeiras_custom' => $temBandeirasCustom,
        ];
    }

    /**
     * Identifica o tipo de forma para fins de maquininha: 'pix', 'debito', 'credito' ou ''.
     */
    public static function classificarFormaMaquininha(string $forma): string
    {
        $f = trim($forma);
        if ($f === '') {
            return '';
        }
        $fLower = function_exists('mb_strtolower') ? mb_strtolower($f, 'UTF-8') : strtolower($f);
        $fNorm = strtr($fLower, [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a',
            'é' => 'e', 'ê' => 'e', 'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c',
        ]);
        if ($fNorm === 'pix' || strpos($fNorm, 'pix') !== false) {
            return 'pix';
        }
        if (strpos($fNorm, 'debito') !== false) {
            return 'debito';
        }
        if (strpos($fNorm, 'credito') !== false && strpos($fNorm, 'cliente') === false) {
            return 'credito';
        }

        return '';
    }

    /**
     * Calcula parcelas, bandeira, alíquota (%), prazo de repasse e valor retido pela maquininha sem alterar o valor cobrado do cliente.
     */
    public static function calcularTaxaMaquininha($forma, $parcelas, $valorBase, $config = null, string $bandeira = 'todas'): array
    {
        $cfg = is_array($config) ? $config : self::getConfigTaxasMaquininha();
        $ativo = ! empty($cfg['ativo']);
        $taxas = isset($cfg['taxas']) && is_array($cfg['taxas'])
            ? self::normalizarTaxasMaquininha($cfg['taxas'])
            : self::getDefaultTaxasMaquininha();
        $bandeirasMap = isset($cfg['bandeiras']) && is_array($cfg['bandeiras']) ? $cfg['bandeiras'] : [];

        $bandeiraNorm = trim(strtolower($bandeira)) ?: 'todas';
        $tipoForma = self::classificarFormaMaquininha((string) $forma);
        $parcelasCartao = null;
        $taxaPct = 0.0;
        $prazoDias = ($tipoForma === 'pix') ? 0 : (($tipoForma === 'debito') ? 1 : (($tipoForma === 'credito') ? 30 : 0));
        $contaDestinoId = null;

        if ($tipoForma !== '') {
            $pLookup = 1;
            if ($tipoForma === 'credito') {
                $p = max(1, min(12, (int) ($parcelas ?: 1)));
                $parcelasCartao = $p;
                $pLookup = $p;
            }

            $entry = null;
            if ($bandeiraNorm !== 'todas' && isset($bandeirasMap[$bandeiraNorm][$tipoForma][$pLookup])) {
                $cand = $bandeirasMap[$bandeiraNorm][$tipoForma][$pLookup];
                if ((float) ($cand['taxa_pct'] ?? 0) > 0 || ! empty($cand['conta_destino_id'])) {
                    $entry = $cand;
                }
            }
            if ($entry === null && isset($bandeirasMap['todas'][$tipoForma][$pLookup])) {
                $entry = $bandeirasMap['todas'][$tipoForma][$pLookup];
            }

            if ($entry !== null) {
                $prazoDias = max(0, (int) ($entry['prazo_dias'] ?? $prazoDias));
                $contaDestinoId = ! empty($entry['conta_destino_id']) ? (int) $entry['conta_destino_id'] : null;
                if ($ativo) {
                    $taxaPct = (float) ($entry['taxa_pct'] ?? 0.0);
                }
            } elseif ($ativo) {
                if ($tipoForma === 'credito') {
                    $taxaPct = (float) ($taxas['credito'][$pLookup] ?? 0.0);
                } elseif ($tipoForma === 'debito') {
                    $taxaPct = (float) ($taxas['debito'] ?? 0.0);
                } elseif ($tipoForma === 'pix') {
                    $taxaPct = (float) ($taxas['pix'] ?? 0.0);
                }
            }
        }

        $base = max(0.0, (float) $valorBase);
        $taxaValor = $taxaPct > 0 ? round($base * $taxaPct / 100, 2) : 0.0;
        $liquidoReal = round(max(0.0, $base - $taxaValor), 2);
        $dataRepasse = date('Y-m-d', strtotime('+' . $prazoDias . ' days'));

        return [
            'parcelas_cartao' => $parcelasCartao,
            'bandeira' => $tipoForma !== '' ? $bandeiraNorm : null,
            'taxa_pct' => round($taxaPct, 2),
            'taxa_valor' => $taxaValor,
            'valor_liquido_real' => $liquidoReal,
            'prazo_dias' => $prazoDias,
            'data_repasse_prevista' => $tipoForma !== '' ? $dataRepasse : null,
            'conta_destino_id' => $contaDestinoId,
        ];
    }

    /** Converte "1.234,56", "1234.56", "12,5" em float. */
    public static function parseMoney($v)
    {
        if ($v === null || $v === '') {
            return 0.0;
        }
        if (is_numeric($v)) {
            return (float) $v;
        }
        $v = preg_replace('/[^0-9,.\-]/', '', (string) $v);
        if (strpos($v, ',') !== false) {
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
        }

        return is_numeric($v) ? (float) $v : 0.0;
    }

    /** Aceita Y-m-d ou d/m/Y. */
    public static function parseDate($v, $default = null)
    {
        $default = $default ?: date('Y-m-d');
        if (! $v) {
            return $default;
        }
        $v = trim($v);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return $v;
        }
        $d = DateTime::createFromFormat('d/m/Y', $v);

        return $d ? $d->format('Y-m-d') : $default;
    }

    /**
     * Calcula o desconto em R$ a partir do tipo e valor informados.
     */
    public static function calcularDesconto($bruto, $tipo, $valor)
    {
        $valor = max(0, (float) $valor);
        if ($tipo === 'porcento') {
            $valor = min(100, $valor);
            $desc = $bruto * $valor / 100;
        } else {
            $desc = $valor;
        }

        return round(min($bruto, max(0, $desc)), 2);
    }

    /**
     * Calcula o acréscimo em R$ a partir do tipo e valor informados.
     */
    public static function calcularAcrescimo($bruto, $tipo, $valor)
    {
        $valor = max(0, (float) $valor);
        if ($tipo === 'porcento') {
            $acres = $bruto * $valor / 100;
        } else {
            $acres = $valor;
        }

        return round(max(0, $acres), 2);
    }

    /**
     * Processa o POST do modal e insere os lançamentos.
     *
     * @param array $ctx [bruto, descricao, cliente, clientes_id, vendas_id(opcional)]
     *
     * @return array [ok, msg, first_id, bruto, desconto, liquido, tipo_desconto, desconto_input, pago, pendente]
     */
    public function processar(array $ctx)
    {
        $in = $this->CI->input;
        $bruto = round((float) $ctx['bruto'], 2);

        if ($bruto <= 0) {
            return ['ok' => false, 'msg' => 'Não há valor a faturar. Adicione produtos ou serviços.'];
        }

        $this->CI->load->model('cliente_saldo_model');
        $this->CI->cliente_saldo_model->ensureSchema();
        self::ensureMaquininhaSchema($this->CI->db);
        $maqCfg = self::getConfigTaxasMaquininha($this->CI->db);

        $modoAjuste = $in->post('ajuste_modo') === 'acrescimo' ? 'acrescimo' : 'desconto';
        $tipoDesconto = $in->post('desconto_tipo') === 'porcento' ? 'porcento' : 'real';
        $descontoInput = self::parseMoney($in->post('desconto_valor'));

        $cupomRow = null;
        $cupomCodigo = strtoupper(trim((string) $in->post('cupom_codigo')));
        if ($cupomCodigo !== '' && $this->CI->db->table_exists('pos_servico')) {
            $cupomQuery = $this->CI->db->query(
                'SELECT * FROM `pos_servico` WHERE UPPER(`cupom_codigo`) = ? LIMIT 1 FOR UPDATE',
                [$cupomCodigo]
            );
            $cupomRow = $cupomQuery ? $cupomQuery->row() : null;
            if (! $cupomRow) {
                return ['ok' => false, 'msg' => 'O cupom informado (' . $cupomCodigo . ') não foi encontrado.'];
            }
            if ((int) ($cupomRow->cupom_utilizado ?? 0) === 1) {
                return ['ok' => false, 'msg' => 'O cupom ' . $cupomCodigo . ' já foi utilizado em outro atendimento.'];
            }
            if (! empty($cupomRow->cupom_validade) && $cupomRow->cupom_validade < date('Y-m-d')) {
                return ['ok' => false, 'msg' => 'O cupom ' . $cupomCodigo . ' expirou em ' . date('d/m/Y', strtotime($cupomRow->cupom_validade)) . '.'];
            }
            $cupomVal = (float) ($cupomRow->cupom_valor ?? 0);
            if ($cupomVal <= 0) {
                return ['ok' => false, 'msg' => 'O cupom ' . $cupomCodigo . ' não possui valor de desconto válido.'];
            }
            $modoAjuste = 'desconto';
            $tipoDesconto = ($cupomRow->cupom_tipo ?? 'porcento') === 'real' ? 'real' : 'porcento';
            $descontoInput = $cupomVal;
        }

        if ($modoAjuste === 'acrescimo') {
            $acrescimo = self::calcularAcrescimo($bruto, $tipoDesconto, $descontoInput);
            $desconto = 0;
            $liquido = round($bruto + $acrescimo, 2);
        } else {
            $desconto = self::calcularDesconto($bruto, $tipoDesconto, $descontoInput);
            $acrescimo = 0;
            $liquido = round($bruto - $desconto, 2);
        }

        $dataPagamento = self::parseDate($in->post('data_pagamento'));

        $clienteId = (int) ($ctx['clientes_id'] ?? 0);
        $usarCredito = (string) $in->post('usar_credito') === '1';
        $creditoInformado = round(max(0.0, self::parseMoney($in->post('credito_valor'))), 2);
        $creditoAplicado = 0.0;
        $saldoDisponivel = $clienteId > 0 ? $this->CI->cliente_saldo_model->getSaldoForUpdate($clienteId) : 0.0;

        if ($usarCredito && $clienteId > 0 && $liquido > 0) {
            if ($saldoDisponivel <= 0.009) {
                return [
                    'ok' => false,
                    'refresh' => true,
                    'cliente_saldo' => 0.0,
                    'msg' => 'Este cliente não possui mais crédito disponível. Confira os valores e tente novamente.',
                ];
            }
            $creditoSolicitado = $creditoInformado > 0 ? $creditoInformado : min($saldoDisponivel, $liquido);
            if ($creditoSolicitado - $saldoDisponivel > 0.009) {
                return [
                    'ok' => false,
                    'refresh' => true,
                    'cliente_saldo' => $saldoDisponivel,
                    'msg' => 'O crédito disponível do cliente mudou (R$ ' . number_format($saldoDisponivel, 2, ',', '.') . '). Confira e fature novamente.',
                ];
            }
            $creditoAplicado = round(min($creditoSolicitado, $saldoDisponivel, $liquido), 2);
        }

        $restanteAposCredito = round(max(0.0, $liquido - $creditoAplicado), 2);

        // Pagamentos recebidos no ato
        $formas = (array) $in->post('pag_forma');
        $valores = (array) $in->post('pag_valor');
        $parcelasPost = (array) $in->post('pag_parcelas');
        $bandeirasPost = (array) $in->post('pag_bandeira');
        $pagamentos = [];
        $pago = 0;
        $totalDinheiro = 0;
        foreach ($formas as $i => $forma) {
            $v = round(self::parseMoney($valores[$i] ?? 0), 2);
            if ($v <= 0) {
                continue;
            }
            $forma = trim(strip_tags((string) $forma)) ?: 'Dinheiro';
            $tipoMaq = self::classificarFormaMaquininha($forma);
            $parcelasItem = $tipoMaq === 'credito' ? max(1, min(12, (int) ($parcelasPost[$i] ?? 1))) : null;
            $bandeiraItem = $tipoMaq !== '' ? (trim(strtolower((string) ($bandeirasPost[$i] ?? 'todas'))) ?: 'todas') : 'todas';
            $pagamentos[] = ['forma' => $forma, 'valor' => $v, 'parcelas' => $parcelasItem, 'bandeira' => $bandeiraItem];
            $pago += $v;
            if ($forma === 'Dinheiro') {
                $totalDinheiro += $v;
            }
        }
        $pago = round($pago, 2);
        $totalDinheiro = round($totalDinheiro, 2);
        $troco = 0;

        if ($pago - $restanteAposCredito > 0.009) {
            $diff = round($pago - $restanteAposCredito, 2);
            if ($totalDinheiro > 0 && $diff <= $totalDinheiro + 0.009) {
                $troco = $diff;
                // Ajusta o lançamento em dinheiro para o valor retido
                foreach ($pagamentos as &$pagItem) {
                    if ($pagItem['forma'] === 'Dinheiro') {
                        $abater = min($pagItem['valor'], $diff);
                        $pagItem['valor'] = round($pagItem['valor'] - $abater, 2);
                        $diff = round($diff - $abater, 2);
                        if ($diff <= 0) {
                            break;
                        }
                    }
                }
                unset($pagItem);
                // Remove pagamentos em dinheiro que ficaram com valor zero
                $pagamentos = array_values(array_filter($pagamentos, function($p) {
                    return $p['valor'] > 0;
                }));
                $pago = $restanteAposCredito;
            } else {
                return ['ok' => false, 'msg' => 'A soma dos pagamentos (R$ ' . number_format($pago, 2, ',', '.') . ') é maior que o valor restante a receber (R$ ' . number_format($restanteAposCredito, 2, ',', '.') . ').'];
            }
        }

        $pendente = round(max(0.0, $restanteAposCredito - $pago), 2);

        // Monta a lista de lançamentos (valor líquido de cada um)
        $descricao = $ctx['descricao'];
        $itens = [];
        $qtdPag = count($pagamentos);

        if ($creditoAplicado > 0) {
            $itens[] = [
                'descricao' => $descricao . (($qtdPag > 0 || $pendente > 0) ? ' - Crédito do Cliente' : ''),
                'liquido' => $creditoAplicado,
                'forma' => 'Crédito do Cliente',
                'vencimento' => $dataPagamento,
                'pagamento' => $dataPagamento,
                'baixado' => 1,
                'is_credito' => true,
            ];
        }

        foreach ($pagamentos as $k => $p) {
            $parcelaTag = ! empty($p['parcelas']) ? ' ' . (int) $p['parcelas'] . 'x' : '';
            $sufixo = ($qtdPag > 1 || $pendente > 0 || $creditoAplicado > 0)
                ? ' - Pago ' . ($qtdPag > 1 ? ($k + 1) . '/' . $qtdPag . ' ' : '') . '(' . $p['forma'] . $parcelaTag . ')'
                : (! empty($p['parcelas']) && (int) $p['parcelas'] > 1 ? ' - ' . $p['forma'] . $parcelaTag : '');
            $itens[] = [
                'descricao' => $descricao . $sufixo,
                'liquido' => $p['valor'],
                'forma' => $p['forma'],
                'parcelas' => $p['parcelas'] ?? null,
                'bandeira' => $p['bandeira'] ?? 'todas',
                'vencimento' => $dataPagamento,
                'pagamento' => $dataPagamento,
                'baixado' => 1,
            ];
        }

        if ($pendente > 0) {
            $modo = $in->post('pend_modo') === 'parcelado' ? 'parcelado' : 'unico';
            $formaPrevista = trim(strip_tags((string) $in->post('pend_forma'))) ?: 'Dinheiro';
            $venc = self::parseDate($in->post('pend_vencimento'));
            $qtd = $modo === 'parcelado' ? max(1, min(120, (int) $in->post('pend_parcelas'))) : 1;
            $freq = $in->post('pend_frequencia') ?: 'mensal';
            $dias = max(1, (int) $in->post('pend_dias'));

            $centavos = (int) round($pendente * 100);
            $base = intdiv($centavos, $qtd);
            $resto = $centavos - ($base * $qtd);
            $dataIni = new DateTime($venc);
            $diaOriginal = (int) $dataIni->format('j');

            for ($i = 0; $i < $qtd; $i++) {
                $d = clone $dataIni;
                if ($i > 0) {
                    if ($freq === 'semanal') {
                        $d->modify('+' . ($i * 7) . ' days');
                    } elseif ($freq === 'quinzenal') {
                        $d->modify('+' . ($i * 15) . ' days');
                    } elseif ($freq === 'personalizado') {
                        $d->modify('+' . ($i * $dias) . ' days');
                    } else {
                        // mensal sem "pular" mês (ex.: 31/01 -> 28/02)
                        $d->modify('first day of +' . $i . ' month');
                        $d->setDate((int) $d->format('Y'), (int) $d->format('m'), min($diaOriginal, (int) $d->format('t')));
                    }
                }
                $valorParcela = ($base + ($i === $qtd - 1 ? $resto : 0)) / 100;
                $sufixo = $qtd > 1 ? ' - Parc. ' . ($i + 1) . '/' . $qtd : (($qtdPag > 0 || $creditoAplicado > 0) ? ' - Pendente' : '');
                $itens[] = [
                    'descricao' => $descricao . $sufixo,
                    'liquido' => $valorParcela,
                    'forma' => $formaPrevista,
                    'vencimento' => $d->format('Y-m-d'),
                    'pagamento' => null,
                    'baixado' => 0,
                ];
            }
        }

        // Desconto total (100%): registra um lançamento quitado com valor líquido zero
        if (empty($itens)) {
            $itens[] = [
                'descricao' => $descricao,
                'liquido' => 0,
                'forma' => 'Desconto',
                'vencimento' => $dataPagamento,
                'pagamento' => $dataPagamento,
                'baixado' => 1,
            ];
        }

        // Observação limpa e objetiva sem poluição
        $obs = $ctx['observacoes'] ?? '';
        if ($cupomRow) {
            $obs = ($obs ? $obs . ' | ' : '') . 'Cupom: ' . $cupomRow->cupom_codigo;
        }
        if ($creditoAplicado > 0) {
            $obs = ($obs ? $obs . ' | ' : '') . 'Crédito utilizado: R$ ' . number_format($creditoAplicado, 2, ',', '.');
        }
        if ($troco > 0) {
            $obs = ($obs ? $obs . ' | ' : '') . 'Troco: R$ ' . number_format($troco, 2, ',', '.');
        }

        $brutoRestante = $bruto;
        $n = count($itens);
        $firstId = 0;
        $creditoLancId = 0;
        $totalTaxaMaquininha = 0.0;
        $repassarTaxa = ((string) $in->post('repassar_taxa_maquininha') === '1') && ! empty($maqCfg['ativo']);
        $hasOsIdCol = $this->CI->db->field_exists('os_id', 'lancamentos');
        $hasMaqCols = $this->CI->db->field_exists('taxa_maquininha_valor', 'lancamentos');
        $hasCaixaCol = $this->CI->db->field_exists('caixa_id', 'lancamentos');
        $hasBandeiraCol = $this->CI->db->field_exists('bandeira_cartao', 'lancamentos');
        $hasRepasseCol = $this->CI->db->field_exists('data_repasse_prevista', 'lancamentos');
        $hasContasCol = $this->CI->db->field_exists('conta_id', 'lancamentos');
        $caixaIdCtx = ! empty($ctx['caixa_id']) ? (int) $ctx['caixa_id'] : null;
        $contaIdPadraoCtx = ! empty($ctx['conta_id']) ? (int) $ctx['conta_id'] : (! empty($ctx['contas_id']) ? (int) $ctx['contas_id'] : null);
        $caixaContaIdCtx = ! empty($ctx['caixa_conta_id']) ? (int) $ctx['caixa_conta_id'] : null;
        if (! $contaIdPadraoCtx && $hasContasCol && $this->CI->db->table_exists('financeiro_contas')) {
            $cPad = $this->CI->db->select('id')->where('ativo', 1)->order_by('padrao', 'DESC')->order_by('id', 'ASC')->limit(1)->get('financeiro_contas')->row();
            $contaIdPadraoCtx = $cPad ? (int) $cPad->id : null;
        }
        foreach ($itens as $idx => $it) {
            if ($idx === $n - 1) {
                $brutoItem = round($brutoRestante, 2);
            } else {
                $brutoItem = $liquido > 0 ? round($it['liquido'] * $bruto / $liquido, 2) : 0;
                $brutoRestante -= $brutoItem;
            }
            $descItem = round(max(0, $brutoItem - $it['liquido']), 2);

            $data = [
                'descricao' => $it['descricao'],
                'valor' => $brutoItem,
                'desconto' => $descItem,
                'tipo_desconto' => 'real',
                'valor_desconto' => $it['liquido'],
                'clientes_id' => $ctx['clientes_id'] ?: null,
                'data_vencimento' => $it['vencimento'],
                'data_pagamento' => $it['pagamento'],
                'baixado' => $it['baixado'],
                'cliente_fornecedor' => $ctx['cliente'],
                'forma_pgto' => $it['forma'],
                'tipo' => 'receita',
                'observacoes' => $obs,
                'usuarios_id' => $this->CI->session->userdata('id_admin'),
            ];
            if ($hasCaixaCol && $caixaIdCtx) {
                $data['caixa_id'] = $caixaIdCtx;
            }
            $contaItem = null;
            if ($hasMaqCols) {
                if (! empty($it['baixado']) && empty($it['is_credito'])) {
                    $calcMaq = self::calcularTaxaMaquininha($it['forma'], $it['parcelas'] ?? null, $it['liquido'], $maqCfg, (string) ($it['bandeira'] ?? 'todas'));
                    $data['parcelas_cartao'] = $calcMaq['parcelas_cartao'];
                    if ($hasBandeiraCol) {
                        $data['bandeira_cartao'] = $calcMaq['bandeira'];
                    }
                    if ($hasRepasseCol) {
                        $data['data_repasse_prevista'] = $calcMaq['data_repasse_prevista'];
                    }
                    if (! empty($calcMaq['conta_destino_id'])) {
                        $contaItem = (int) $calcMaq['conta_destino_id'];
                    }
                    if ($repassarTaxa && $calcMaq['taxa_pct'] > 0) {
                        $data['taxa_maquininha_pct'] = 0.00;
                        $data['taxa_maquininha_valor'] = 0.00;
                        if (stripos((string) $data['observacoes'], 'Taxa da maquininha repassada ao cliente') === false) {
                            $data['observacoes'] = trim((string) $data['observacoes']) !== ''
                                ? ($data['observacoes'] . ' | Taxa da maquininha repassada ao cliente')
                                : 'Taxa da maquininha repassada ao cliente';
                        }
                    } else {
                        $data['taxa_maquininha_pct'] = $calcMaq['taxa_pct'];
                        $data['taxa_maquininha_valor'] = $calcMaq['taxa_valor'];
                        $totalTaxaMaquininha += $calcMaq['taxa_valor'];
                    }
                } else {
                    $data['parcelas_cartao'] = null;
                    $data['taxa_maquininha_pct'] = 0.00;
                    $data['taxa_maquininha_valor'] = 0.00;
                }
            }
            if ($hasContasCol && ! empty($it['baixado']) && empty($it['is_credito'])) {
                if (! $contaItem && stripos((string) $it['forma'], 'dinheiro') !== false && $caixaContaIdCtx) {
                    $contaItem = $caixaContaIdCtx;
                }
                if ($contaItem || $contaIdPadraoCtx) {
                    $data['conta_id'] = $contaItem ?: $contaIdPadraoCtx;
                }
            }
            if (! empty($ctx['vendas_id'])) {
                $data['vendas_id'] = $ctx['vendas_id'];
            }
            if ($hasOsIdCol && ! empty($ctx['os_id'])) {
                $data['os_id'] = (int) $ctx['os_id'];
            }

            if (! $this->CI->db->insert('lancamentos', $data)) {
                return ['ok' => false, 'msg' => 'Erro ao gravar lançamento financeiro.'];
            }
            $insertedId = (int) $this->CI->db->insert_id();
            if (! $firstId) {
                $firstId = $insertedId;
            }
            if (! empty($it['is_credito'])) {
                $creditoLancId = $insertedId;
            }
        }

        $saldoRestante = $saldoDisponivel;
        if ($creditoAplicado > 0) {
            $origemTipo = $ctx['origem_tipo'] ?? (! empty($ctx['vendas_id']) ? 'venda' : (! empty($ctx['os_id']) ? 'os' : null));
            $origemId = $ctx['origem_id'] ?? (! empty($ctx['vendas_id']) ? (int) $ctx['vendas_id'] : (! empty($ctx['os_id']) ? (int) $ctx['os_id'] : null));
            $debRes = $this->CI->cliente_saldo_model->debitar(
                $clienteId,
                $creditoAplicado,
                'uso_faturamento',
                $origemTipo,
                $origemId,
                'Uso de crédito no faturamento (' . $descricao . ')',
                $this->CI->session->userdata('id_admin'),
                $creditoLancId ?: $firstId
            );
            if (! $debRes['ok']) {
                return ['ok' => false, 'msg' => $debRes['msg']];
            }
            $saldoRestante = (float) $debRes['saldo_posterior'];
        }

        if ($cupomRow) {
            $this->CI->db
                ->where('id', (int) $cupomRow->id)
                ->where('cupom_utilizado', 0)
                ->update('pos_servico', [
                    'cupom_utilizado' => 1,
                    'cupom_utilizado_em' => date('Y-m-d H:i:s'),
                ]);
        }

        return [
            'ok' => true,
            'first_id' => $firstId,
            'bruto' => $bruto,
            'desconto' => $desconto,
            'liquido' => $liquido,
            'tipo_desconto' => $tipoDesconto,
            'desconto_input' => $tipoDesconto === 'porcento' ? min(100, $descontoInput) : $desconto,
            'pago' => round($creditoAplicado + $pago, 2),
            'pendente' => $pendente,
            'troco' => $troco,
            'credito_usado' => $creditoAplicado,
            'saldo_restante' => round($saldoRestante, 2),
            'cupom_aplicado' => $cupomRow ? (string) $cupomRow->cupom_codigo : null,
            'taxa_maquininha_total' => round($totalTaxaMaquininha, 2),
            'liquido_pos_taxa' => round(max(0.0, $liquido - $totalTaxaMaquininha), 2),
        ];
    }
}
