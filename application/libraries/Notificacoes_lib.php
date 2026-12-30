<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Biblioteca unificada da Central de Notificações Flutuante ERP.
 * Reúne ocorrências pendentes de múltiplos módulos respeitando permissões.
 */
class Notificacoes_lib
{
    private const MAX_ITENS_POR_MODULO = 20;

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    /**
     * Retorna resumo agrupado por módulo para o usuário autenticado.
     */
    public function obterResumoUsuario(): array
    {
        $modulos = [];
        $totalGeral = 0;
        $totalUrgentes = 0;

        $coletores = [
            'coletarAgenda',
            'coletarPosServico',
            'coletarFinanceiro',
            'coletarOs',
            'coletarEstoque',
            'coletarPedidosCompra',
        ];

        foreach ($coletores as $metodo) {
            try {
                $modulo = $this->{$metodo}();
                if (! is_array($modulo) || empty($modulo['itens'])) {
                    continue;
                }
                $modulo['total'] = count($modulo['itens']);
                $urgentes = 0;
                foreach ($modulo['itens'] as $it) {
                    if (! empty($it['urgente'])) {
                        $urgentes++;
                    }
                }
                $modulo['urgentes'] = $urgentes;
                $totalGeral += $modulo['total'];
                $totalUrgentes += $urgentes;
                $modulos[] = $modulo;
            } catch (\Throwable $e) {
                log_message('debug', 'Notificacoes_lib::' . $metodo . ' - ' . $e->getMessage());
            }
        }

        return [
            'ok' => true,
            'total' => $totalGeral,
            'urgentes' => $totalUrgentes,
            'gerado_em' => date('Y-m-d H:i:s'),
            'modulos' => $modulos,
        ];
    }

    private function temPermissao(string $chave): bool
    {
        if (! isset($this->CI->permission)) {
            $this->CI->load->library('permission');
        }

        return (bool) $this->CI->permission->checkPermission(
            $this->CI->session->userdata('permissao'),
            $chave
        );
    }

    private function limparTexto($texto, int $maxLen = 0): string
    {
        $limpo = html_entity_decode((string) $texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $limpo = strip_tags($limpo);
        $limpo = preg_replace('/\s+/u', ' ', $limpo);
        $limpo = trim((string) $limpo);

        if ($maxLen > 0 && mb_strlen($limpo) > $maxLen) {
            $limpo = rtrim(mb_substr($limpo, 0, max(1, $maxLen - 3))) . '...';
        }

        return $limpo;
    }

    private function normalizarTelefone(string $bruto): string
    {
        $digits = preg_replace('/\D/', '', $bruto);
        $len = strlen($digits);
        if ($len < 10 || $len > 15) {
            return '';
        }
        if (($len === 12 || $len === 13) && strpos($digits, '55') === 0) {
            return $digits;
        }
        if ($len === 10 || $len === 11) {
            return '55' . $digits;
        }

        return $digits;
    }

    private function extrairWhatsapp(string $celular, string $telefone = ''): string
    {
        $zap = $this->normalizarTelefone($celular);
        if ($zap !== '') {
            return $zap;
        }

        return $this->normalizarTelefone($telefone);
    }

    private function coletarAgenda(): ?array
    {
        if (! $this->temPermissao('vAgenda')) {
            return null;
        }
        if (! $this->CI->db->table_exists('agenda_eventos')) {
            return null;
        }

        $this->CI->load->model('Agenda_model');
        if (method_exists($this->CI->Agenda_model, 'ensureSchema')) {
            $this->CI->Agenda_model->ensureSchema();
        }

        $hoje = date('Y-m-d');
        $inicio = date('Y-m-d', strtotime('-7 days'));
        $brutos = $this->CI->Agenda_model->listarItensPeriodo($inicio, $hoje);
        if (empty($brutos) || ! is_array($brutos)) {
            return null;
        }

        $temPermOs = $this->temPermissao('vOs');
        $filtrados = [];

        foreach ($brutos as $ev) {
            $props = is_array($ev['extendedProps'] ?? null) ? $ev['extendedProps'] : [];
            if (! empty($props['concluido'])) {
                continue;
            }
            $tipoItem = (string) ($props['tipo_item'] ?? '');
            if ($temPermOs && $tipoItem === 'os') {
                continue;
            }
            $dataIni = substr((string) ($props['data_inicio'] ?? ($ev['start'] ?? '')), 0, 10);
            if ($dataIni === '' || $dataIni > $hoje) {
                continue;
            }

            $titulo = $this->limparTexto($props['titulo'] ?? ($ev['title'] ?? 'Compromisso'), 80);
            $fluxoNome = $this->limparTexto($props['fluxo_nome'] ?? '', 36);
            $local = $this->limparTexto($props['local_ou_veiculo'] ?? ($props['os_cliente'] ?? ''), 52);
            $horaIni = trim((string) ($props['hora_inicio'] ?? ''));
            $diaInteiro = ! empty($props['dia_inteiro']) || ! empty($props['sem_horario']);
            $osId = ! empty($props['os_id']) ? (int) $props['os_id'] : 0;

            $urgente = ($dataIni < $hoje);
            if ($urgente) {
                $dias = (int) round((strtotime($hoje) - strtotime($dataIni)) / 86400);
                $badge = $dias === 1 ? 'Atrasado 1 dia' : "Atrasado {$dias} dias";
                $tone = 'danger';
            } elseif ($diaInteiro || $horaIni === '' || $horaIni === '00:00') {
                $badge = 'Hoje';
                $tone = 'info';
            } else {
                $badge = 'Hoje ' . substr($horaIni, 0, 5);
                $tone = 'info';
            }

            $subtituloParts = array_filter([$fluxoNome, $local], static function ($v) {
                return $v !== '';
            });
            $detalhe = $this->limparTexto($props['descricao'] ?? '', 95);

            $acoes = [];
            if ($osId > 0 && $temPermOs) {
                $acoes[] = [
                    'label' => 'Ver O.S.',
                    'url' => site_url('os/visualizar/' . $osId),
                    'icone' => 'bx-wrench',
                    'tipo' => 'secondary',
                ];
            }
            $acoes[] = [
                'label' => 'Abrir Agenda',
                'url' => site_url('agenda'),
                'icone' => 'bx-calendar-event',
                'tipo' => 'primary',
            ];

            $filtrados[] = [
                'id' => (string) ($ev['id'] ?? ('ag_' . md5($titulo . $dataIni))),
                'titulo' => $titulo,
                'subtitulo' => implode(' • ', $subtituloParts),
                'detalhe' => $detalhe,
                'badge' => $badge,
                'badge_tone' => $tone,
                'urgente' => $urgente,
                'sort_key' => ($urgente ? '0_' : '1_') . $dataIni . '_' . ($horaIni ?: '23:59'),
                'acoes' => $acoes,
            ];
        }

        if (empty($filtrados)) {
            return null;
        }

        usort($filtrados, static function ($a, $b) {
            return strcmp($a['sort_key'], $b['sort_key']);
        });
        $filtrados = array_slice($filtrados, 0, self::MAX_ITENS_POR_MODULO);
        foreach ($filtrados as &$item) {
            unset($item['sort_key']);
        }
        unset($item);

        return [
            'id' => 'agenda',
            'titulo' => 'Agenda',
            'icone' => 'bx-calendar-event',
            'cor' => '#6366f1',
            'url_painel' => site_url('agenda'),
            'itens' => $filtrados,
        ];
    }

    private function coletarPosServico(): ?array
    {
        if (! $this->temPermissao('vPosServico')) {
            return null;
        }

        $this->CI->load->model('Pos_servico_model', 'pos_servico_model');
        if (method_exists($this->CI->pos_servico_model, 'ensureSchema')) {
            $this->CI->pos_servico_model->ensureSchema();
        }

        $configs = $this->CI->pos_servico_model->getConfigs();
        if (($configs['pos_popup_ativo'] ?? '1') !== '1') {
            return null;
        }

        $this->CI->load->model('Mapos_model');
        $emitente = $this->CI->Mapos_model->getEmitente();
        $nomeEmitente = $this->limparTexto(
            ($emitente && ! empty($emitente->nome)) ? $emitente->nome : ($this->CI->config->item('app_name') ?: 'Map-OS')
        );

        $pendentes = $this->CI->pos_servico_model->getListaPosServico([
            'janela' => 'elegiveis',
            'status' => 'pendente',
            'dias_minimos' => $configs['pos_dias_apos'],
            'dias_maximo' => $configs['pos_dias_maximo'],
            'limit' => self::MAX_ITENS_POR_MODULO,
        ]);

        $itens = [];
        $osJaListadas = [];

        foreach ($pendentes as $row) {
            $oid = (int) $row->idOs;
            $osJaListadas[$oid] = true;

            $cliente = $this->limparTexto($row->nomeCliente ?? 'Cliente', 60);
            $aparelho = $this->limparTexto(
                ! empty($row->modelo_aparelho)
                    ? $row->modelo_aparelho
                    : (! empty($row->checklist_modelo) ? $row->checklist_modelo : ($row->descricaoProduto ?? '')),
                56
            );
            if ($aparelho === '') {
                $aparelho = $this->limparTexto($row->lista_servicos ?? 'Serviço técnico', 56);
            }
            $servicos = $this->limparTexto(
                ! empty($row->lista_servicos) ? $row->lista_servicos : (! empty($row->lista_produtos) ? $row->lista_produtos : $aparelho),
                90
            );
            $dias = (int) ($row->dias_faturado ?? 0);
            $zap = $this->extrairWhatsapp((string) ($row->celular_cliente ?? ''), (string) ($row->telefone_cliente ?? ''));

            $msgFeedback = $this->montarMensagemPos($configs['pos_msg_feedback'] ?? '', $row, $configs, $nomeEmitente);
            $msgGoogle = $this->montarMensagemPos($configs['pos_msg_google'] ?? '', $row, $configs, $nomeEmitente);
            $urlFeedback = $zap !== ''
                ? 'https://api.whatsapp.com/send?phone=' . $zap . '&text=' . rawurlencode($msgFeedback)
                : site_url('pos_servico?focus_os=' . $oid . '&abrir_whats=feedback');
            $urlGoogle = $zap !== ''
                ? 'https://api.whatsapp.com/send?phone=' . $zap . '&text=' . rawurlencode($msgGoogle)
                : site_url('pos_servico?focus_os=' . $oid . '&abrir_whats=google');

            $acoes = [
                [
                    'label' => 'Feedback',
                    'url' => $urlFeedback,
                    'icone' => 'bxl-whatsapp',
                    'tipo' => 'whatsapp',
                    'externo' => ($zap !== ''),
                    'pos_log' => $zap !== '' ? ['os_id' => $oid, 'tipo' => 'feedback'] : null,
                ],
                [
                    'label' => 'Google',
                    'url' => $urlGoogle,
                    'icone' => 'bx-star',
                    'tipo' => 'secondary',
                    'externo' => ($zap !== ''),
                    'pos_log' => $zap !== '' ? ['os_id' => $oid, 'tipo' => 'google'] : null,
                ],
            ];

            $itens[] = [
                'id' => 'pos_' . $oid,
                'os_id' => $oid,
                'item_tipo' => 'pos_servico',
                'titulo' => $cliente,
                'subtitulo' => 'OS #' . $oid . ' • ' . $aparelho,
                'detalhe' => $servicos,
                'badge' => $dias === 1 ? 'Faz 1 dia' : "Faz {$dias} dias",
                'badge_tone' => $dias >= 14 ? 'warning' : 'success',
                'urgente' => ($dias >= 14),
                'url_item' => site_url('pos_servico?focus_os=' . $oid),
                'acoes' => $acoes,
            ];
        }

        $retornos = $this->CI->pos_servico_model->getRetornosProximos(7, 14, 10);
        $prioritarios = [];
        $restantes = [];

        foreach ($retornos as $ret) {
            $oid = (int) $ret->idOs;
            if (isset($osJaListadas[$oid])) {
                continue;
            }
            $diasPara = (int) ($ret->dias_para_retorno ?? 0);
            if ($diasPara === 0) {
                $badge = 'Retorno hoje';
                $tone = 'warning';
                $urgente = false;
            } elseif ($diasPara === 1) {
                $badge = 'Retorno amanhã';
                $tone = 'info';
                $urgente = false;
            } elseif ($diasPara > 1) {
                $badge = "Em {$diasPara} dias";
                $tone = 'info';
                $urgente = false;
            } else {
                $atraso = abs($diasPara);
                $badge = $atraso === 1 ? 'Atrasado 1 dia' : "Atrasado {$atraso} dias";
                $tone = 'danger';
                $urgente = true;
            }

            $cliente = $this->limparTexto($ret->nomeCliente ?? 'Cliente', 60);
            $dataRetFmt = date('d/m/Y', strtotime((string) $ret->retorno_agendado_data));
            $motivo = $this->limparTexto(
                ! empty($ret->retorno_agendado_motivo) ? $ret->retorno_agendado_motivo : 'Revisão preventiva agendada',
                90
            );
            $aparelho = $this->limparTexto(
                ! empty($ret->modelo_aparelho) ? $ret->modelo_aparelho : ($ret->descricaoProduto ?? 'seu equipamento'),
                56
            );
            $zap = $this->extrairWhatsapp((string) ($ret->celular_cliente ?? ''), (string) ($ret->telefone_cliente ?? ''));
            $msgRet = "Olá, *{$cliente}*! Passando para lembrar da sua revisão preventiva referente à OS *#{$oid}* ({$aparelho}), prevista para *{$dataRetFmt}*. Gostaria de confirmar o melhor horário? — *{$nomeEmitente}*";
            $urlRet = $zap !== ''
                ? 'https://api.whatsapp.com/send?phone=' . $zap . '&text=' . rawurlencode($msgRet)
                : site_url('pos_servico?focus_os=' . $oid);

            $card = [
                'id' => 'ret_' . $oid,
                'os_id' => $oid,
                'item_tipo' => 'retorno',
                'titulo' => $cliente,
                'subtitulo' => 'OS #' . $oid . ' • ' . $aparelho,
                'detalhe' => $motivo,
                'badge' => $badge,
                'badge_tone' => $tone,
                'urgente' => $urgente,
                'url_item' => site_url('pos_servico?focus_os=' . $oid),
                'acoes' => [
                    [
                        'label' => 'Lembrar',
                        'url' => $urlRet,
                        'icone' => 'bxl-whatsapp',
                        'tipo' => 'whatsapp',
                        'externo' => ($zap !== ''),
                        'pos_log' => null,
                    ],
                    [
                        'label' => 'Abrir',
                        'url' => site_url('pos_servico?focus_os=' . $oid),
                        'icone' => 'bx-right-arrow-alt',
                        'tipo' => 'primary',
                    ],
                ],
            ];

            if ($diasPara <= 0) {
                $prioritarios[] = $card;
            } else {
                $restantes[] = $card;
            }
        }

        $finais = array_slice(array_merge($prioritarios, $itens, $restantes), 0, self::MAX_ITENS_POR_MODULO);
        if (empty($finais)) {
            return null;
        }

        return [
            'id' => 'pos_servico',
            'titulo' => 'Pós-Serviço',
            'icone' => 'bx-heart-circle',
            'cor' => '#10b981',
            'url_painel' => site_url('pos_servico'),
            'itens' => $finais,
        ];
    }

    private function montarMensagemPos($template, $item, array $configs, string $nomeEmitente): string
    {
        $nomeCliente = $this->limparTexto($item->nomeCliente ?? '');
        $aparelho = $this->limparTexto(
            ! empty($item->modelo_aparelho)
                ? $item->modelo_aparelho
                : (! empty($item->checklist_modelo) ? $item->checklist_modelo : ($item->descricaoProduto ?? ''))
        );
        if ($aparelho === '') {
            $aparelho = 'seu equipamento';
        }

        $servicos = $this->limparTexto(
            ! empty($item->lista_servicos)
                ? $item->lista_servicos
                : (! empty($item->lista_produtos) ? $item->lista_produtos : 'manutenção técnica')
        );

        $valorFinal = ((float) ($item->valor_desconto ?? 0)) > 0
            ? (float) $item->valor_desconto
            : ((float) ($item->totalProdutos ?? 0) + (float) ($item->totalServicos ?? 0));
        $valorFormatado = 'R$ ' . number_format($valorFinal, 2, ',', '.');

        $cupomCodigo = ! empty($item->cupom_codigo)
            ? $item->cupom_codigo
            : $this->CI->pos_servico_model->gerarCodigoCupom($item->idOs, $nomeCliente);

        $cupomTipo = ! empty($item->cupom_tipo) ? $item->cupom_tipo : ($configs['pos_cupom_padrao_tipo'] ?? 'porcento');
        $cupomVal = (! empty($item->cupom_valor) && $item->cupom_valor > 0)
            ? $item->cupom_valor
            : ($configs['pos_cupom_padrao_valor'] ?? 10);
        $cupomDescontoStr = $cupomTipo === 'real'
            ? 'R$ ' . number_format((float) $cupomVal, 2, ',', '.')
            : rtrim(rtrim(number_format((float) $cupomVal, 2, ',', '.'), '0'), ',') . '% OFF';

        $cupomValidadeStr = ! empty($item->cupom_validade)
            ? date('d/m/Y', strtotime((string) $item->cupom_validade))
            : date('d/m/Y', strtotime('+' . ($configs['pos_cupom_padrao_dias'] ?? 30) . ' days'));

        $linkGoogle = ! empty($configs['pos_google_maps_url']) ? $configs['pos_google_maps_url'] : '[Link do Google Maps]';
        $linkInsta = ! empty($configs['pos_instagram_url']) ? $configs['pos_instagram_url'] : '@' . preg_replace('/\s+/', '', strtolower($nomeEmitente));

        $map = [
            '{CLIENTE_NOME}' => $nomeCliente,
            '{NUMERO_OS}' => (string) $item->idOs,
            '{DIAS_CONCLUIDO}' => (string) max(1, (int) ($item->dias_faturado ?? 1)),
            '{APARELHO}' => $aparelho,
            '{SERVICOS}' => $servicos,
            '{VALOR_OS}' => $valorFormatado,
            '{EMITENTE}' => $nomeEmitente,
            '{LINK_GOOGLE}' => $linkGoogle,
            '{LINK_INSTAGRAM}' => $linkInsta,
            '{CUPOM_CODIGO}' => $cupomCodigo,
            '{CUPOM_DESCONTO}' => $cupomDescontoStr,
            '{CUPOM_VALIDADE}' => $cupomValidadeStr,
        ];

        $texto = str_replace(array_keys($map), array_values($map), (string) $template);
        $texto = preg_replace('/\?{3,}\x{FE0F}?\s*/u', '', $texto);

        return trim((string) $texto);
    }

    private function coletarFinanceiro(): ?array
    {
        if (! $this->temPermissao('vLancamento')) {
            return null;
        }
        if (! $this->CI->db->table_exists('lancamentos')) {
            return null;
        }

        $liq = "CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto WHEN COALESCE(desconto, 0) > 0 THEN GREATEST(0, valor - IF(tipo_desconto = 'porcento', (COALESCE(desconto, 0) * valor) / 100, COALESCE(desconto, 0))) ELSE valor END";
        $sql = "SELECT idLancamentos, tipo, cliente_fornecedor, descricao, data_vencimento, forma_pgto, ({$liq}) AS valor_liquido
                FROM lancamentos
                WHERE baixado = 0
                  AND data_vencimento IS NOT NULL
                  AND DATE(data_vencimento) <= DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                ORDER BY data_vencimento ASC, idLancamentos DESC
                LIMIT " . self::MAX_ITENS_POR_MODULO;

        $query = $this->CI->db->query($sql);
        $rows = $query !== false ? $query->result() : [];
        if (empty($rows)) {
            return null;
        }

        $hoje = date('Y-m-d');
        $amanha = date('Y-m-d', strtotime('+1 day'));
        $itens = [];

        foreach ($rows as $r) {
            $dataVenc = substr((string) $r->data_vencimento, 0, 10);
            $tipo = strtolower((string) $r->tipo) === 'receita' ? 'Receita' : 'Despesa';
            $valorFmt = 'R$ ' . number_format((float) $r->valor_liquido, 2, ',', '.');
            $desc = $this->limparTexto($r->descricao ?: ($tipo . ' #' . (int) $r->idLancamentos), 72);
            $pessoa = $this->limparTexto($r->cliente_fornecedor ?? '', 52);

            if ($dataVenc < $hoje) {
                $dias = (int) round((strtotime($hoje) - strtotime($dataVenc)) / 86400);
                $badge = $dias === 1 ? 'Vencido há 1 dia' : "Vencido há {$dias} dias";
                $tone = 'danger';
                $urgente = true;
            } elseif ($dataVenc === $hoje) {
                $badge = 'Vence hoje';
                $tone = 'warning';
                $urgente = false;
            } else {
                $badge = 'Vence amanhã';
                $tone = 'info';
                $urgente = false;
            }

            $detalheParts = array_filter([$tipo . ' • ' . $valorFmt, date('d/m/Y', strtotime($dataVenc))], static function ($v) {
                return $v !== '';
            });

            $itens[] = [
                'id' => 'fin_' . (int) $r->idLancamentos,
                'titulo' => $desc,
                'subtitulo' => $pessoa !== '' ? $pessoa : $tipo,
                'detalhe' => implode(' • ', $detalheParts),
                'badge' => $badge,
                'badge_tone' => $tone,
                'urgente' => $urgente,
                'acoes' => [
                    [
                        'label' => 'Abrir Financeiro',
                        'url' => site_url('financeiro/lancamentos'),
                        'icone' => 'bx-wallet',
                        'tipo' => 'primary',
                    ],
                ],
            ];
        }

        return [
            'id' => 'financeiro',
            'titulo' => 'Financeiro',
            'icone' => 'bx-wallet',
            'cor' => '#f59e0b',
            'url_painel' => site_url('financeiro/lancamentos'),
            'itens' => $itens,
        ];
    }

    private function coletarOs(): ?array
    {
        if (! $this->temPermissao('vOs')) {
            return null;
        }
        if (! $this->CI->db->table_exists('os')) {
            return null;
        }

        $sql = "SELECT os.idOs, os.status, os.dataFinal, os.descricaoProduto, clientes.nomeCliente
                FROM os
                LEFT JOIN clientes ON clientes.idClientes = os.clientes_id
                WHERE os.status NOT IN ('Finalizado', 'Faturado', 'Cancelado')
                  AND os.dataFinal IS NOT NULL
                  AND os.dataFinal != '0000-00-00'
                  AND DATE(os.dataFinal) <= CURDATE()
                ORDER BY os.dataFinal ASC, os.idOs DESC
                LIMIT " . self::MAX_ITENS_POR_MODULO;

        $query = $this->CI->db->query($sql);
        $rows = $query !== false ? $query->result() : [];
        if (empty($rows)) {
            return null;
        }

        $hoje = date('Y-m-d');
        $podeEditar = $this->temPermissao('eOs');
        $itens = [];

        foreach ($rows as $r) {
            $oid = (int) $r->idOs;
            $dataFinal = substr((string) $r->dataFinal, 0, 10);
            $cliente = $this->limparTexto($r->nomeCliente ?? 'Cliente', 56);
            $status = $this->limparTexto($r->status ?? '', 30);
            $equip = $this->limparTexto($r->descricaoProduto ?? '', 72);

            if ($dataFinal < $hoje) {
                $dias = (int) round((strtotime($hoje) - strtotime($dataFinal)) / 86400);
                $badge = $dias === 1 ? 'Atrasada 1 dia' : "Atrasada {$dias} dias";
                $tone = 'danger';
                $urgente = true;
            } else {
                $badge = 'Entrega hoje';
                $tone = 'warning';
                $urgente = false;
            }

            $acoes = [
                [
                    'label' => 'Visualizar',
                    'url' => site_url('os/visualizar/' . $oid),
                    'icone' => 'bx-show',
                    'tipo' => 'secondary',
                ],
            ];
            if ($podeEditar) {
                $acoes[] = [
                    'label' => 'Editar',
                    'url' => site_url('os/editar/' . $oid),
                    'icone' => 'bx-edit',
                    'tipo' => 'primary',
                ];
            }

            $itens[] = [
                'id' => 'os_' . $oid,
                'titulo' => 'OS #' . $oid . ' • ' . $cliente,
                'subtitulo' => $status,
                'detalhe' => $equip !== '' ? $equip : 'Previsão ' . date('d/m/Y', strtotime($dataFinal)),
                'badge' => $badge,
                'badge_tone' => $tone,
                'urgente' => $urgente,
                'acoes' => $acoes,
            ];
        }

        return [
            'id' => 'os',
            'titulo' => 'Ordens de Serviço',
            'icone' => 'bx-wrench',
            'cor' => '#3b82f6',
            'url_painel' => site_url('os'),
            'itens' => $itens,
        ];
    }

    private function coletarEstoque(): ?array
    {
        if (! $this->temPermissao('vProduto')) {
            return null;
        }
        if (! $this->CI->db->table_exists('produtos')) {
            return null;
        }

        $whereExtra = '';
        if ($this->CI->db->field_exists('controla_estoque', 'produtos')) {
            $whereExtra .= ' AND controla_estoque = 1';
        }
        if ($this->CI->db->field_exists('ativo', 'produtos')) {
            $whereExtra .= ' AND ativo = 1';
        }

        $sql = "SELECT idProdutos, codDeBarra, descricao, estoque, estoqueMinimo
                FROM produtos
                WHERE estoqueMinimo > 0
                  AND estoque <= estoqueMinimo{$whereExtra}
                ORDER BY (estoque <= 0) DESC, estoque ASC, idProdutos DESC
                LIMIT " . self::MAX_ITENS_POR_MODULO;

        $query = $this->CI->db->query($sql);
        $rows = $query !== false ? $query->result() : [];
        if (empty($rows)) {
            return null;
        }

        $temPedidoCompra = $this->temPermissao('vPedidoCompra');
        $itens = [];

        foreach ($rows as $r) {
            $id = (int) $r->idProdutos;
            $estoque = (int) $r->estoque;
            $minimo = (int) $r->estoqueMinimo;
            $zerado = ($estoque <= 0);
            $codigo = $this->limparTexto($r->codDeBarra ?? '', 30);

            $acoes = [
                [
                    'label' => 'Ver Produto',
                    'url' => site_url('produtos/visualizar/' . $id),
                    'icone' => 'bx-show',
                    'tipo' => 'secondary',
                ],
            ];
            if ($temPedidoCompra) {
                $acoes[] = [
                    'label' => 'Pedido de Compra',
                    'url' => site_url('pedido_compra'),
                    'icone' => 'bx-cart-add',
                    'tipo' => 'primary',
                ];
            }

            $itens[] = [
                'id' => 'est_' . $id,
                'titulo' => $this->limparTexto($r->descricao ?? 'Produto', 74),
                'subtitulo' => 'Mínimo configurado: ' . $minimo,
                'detalhe' => $codigo !== '' ? 'Código ' . $codigo : 'Reposição recomendada',
                'badge' => $zerado ? 'Zerado' : 'Restam ' . $estoque,
                'badge_tone' => $zerado ? 'danger' : 'warning',
                'urgente' => $zerado,
                'acoes' => $acoes,
            ];
        }

        return [
            'id' => 'estoque',
            'titulo' => 'Estoque Crítico',
            'icone' => 'bx-package',
            'cor' => '#ea580c',
            'url_painel' => site_url('produtos'),
            'itens' => $itens,
        ];
    }

    private function coletarPedidosCompra(): ?array
    {
        if (! $this->temPermissao('vPedidoCompra')) {
            return null;
        }
        if (! $this->CI->db->table_exists('pedidos_compra_itens')) {
            return null;
        }

        $this->CI->load->model('Produtos_model');
        $rows = $this->CI->Produtos_model->getPedidosCompraItens();
        if (empty($rows) || ! is_array($rows)) {
            return null;
        }

        $rows = array_slice($rows, 0, self::MAX_ITENS_POR_MODULO);
        $itens = [];

        foreach ($rows as $r) {
            $qtd = max(1, (int) ($r->quantidade ?? 1));
            $votos = (int) ($r->votos ?? 0);
            $categoria = $this->limparTexto($r->categoria ?? '', 40);
            $urgente = ($votos >= 3);

            $itens[] = [
                'id' => 'pc_' . (int) $r->id,
                'titulo' => $this->limparTexto($r->descricao ?? 'Item solicitado', 74),
                'subtitulo' => $categoria !== '' ? $categoria : 'Sem categoria',
                'detalhe' => $votos > 1 ? $votos . ' solicitações registradas' : 'Solicitação pendente de vínculo',
                'badge' => 'Qtd ' . $qtd,
                'badge_tone' => $urgente ? 'warning' : 'info',
                'urgente' => $urgente,
                'acoes' => [
                    [
                        'label' => 'Abrir Pedidos',
                        'url' => site_url('pedido_compra?tab=pedidos'),
                        'icone' => 'bx-notepad',
                        'tipo' => 'primary',
                    ],
                ],
            ];
        }

        return [
            'id' => 'pedido_compra',
            'titulo' => 'Pedidos de Clientes',
            'icone' => 'bx-notepad',
            'cor' => '#8b5cf6',
            'url_painel' => site_url('pedido_compra?tab=pedidos'),
            'itens' => $itens,
        ];
    }
}
