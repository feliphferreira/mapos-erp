<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Frente de Caixa (PDV Ágil) integrado ao módulo de Vendas e Financeiro.
 *
 * @property CI_Input $input
 * @property CI_DB_query_builder $db
 * @property CI_Output $output
 */
class Pdv extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model('vendas_model');
        $this->load->model('produtos_model');
        $this->load->model('clientes_model');
        $this->load->model('mapos_model');
        $this->data['menuPdv'] = 'Frente de Caixa';
    }

    public function index()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPdv')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar o Frente de Caixa.');
            redirect(base_url());
        }

        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();
        $vendedorPdvPadrao = $this->vendedores_model->getByUsuarioId((int) $this->session->userdata('id_admin'));
        $this->data['vendedoresAtivos'] = $this->vendedores_model->getAtivos();
        $this->data['vendedorPadraoId'] = $vendedorPdvPadrao ? (int) $vendedorPdvPadrao->id : 0;
        $this->data['permitirAjusteComissao'] = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
        $this->data['consumidorFinal'] = $this->getOrCreateConsumidorFinal();
        $this->data['controlEstoque'] = ! empty($this->data['configuration']['control_estoque']);
        $this->data['podeVender'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'aVenda');
        $this->data['podeEditar'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda');
        $this->data['podeExcluir'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'dVenda');
        $this->data['podeFaturar'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'faturarVenda');
        $this->data['podeDesconto'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'darDesconto');
        $this->data['maxDescontoPct'] = $this->permission->getMaxDescontoPct();
        $this->load->model('tesouraria_model');
        $uidPdv = (int) $this->session->userdata('id_admin');
        $this->data['caixaAberto'] = $this->tesouraria_model->obterCaixaAberto($uidPdv);
        $this->data['exigirCaixaAberto'] = $this->tesouraria_model->exigirCaixaAbertoAtivo();
        $this->data['contasAtivas'] = $this->tesouraria_model->listarContasAtivas();
        $this->data['usuarioId'] = $uidPdv;
        $this->data['operadorNome'] = (string) ($this->session->userdata('nome_admin') ?: 'Operador');
        $this->data['pdvPrefs'] = $this->getPreferenciasPdvUsuario();
        $this->data['view'] = 'pdv/index';

        return $this->layout();
    }

    public function salvarConfig()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPdv')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Sem permissão para configurar o PDV.']);
        }

        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonResponse(405, ['result' => false, 'messages' => 'Método não permitido.']);
        }

        $autoPrint = ((string) $this->input->post('auto_print') === '1') ? '1' : '0';
        $printFormat = ((string) $this->input->post('print_format') === 'a4') ? 'a4' : '80mm';

        $uid = max(0, (int) $this->session->userdata('id_admin'));
        $pares = [
            'pdv_auto_print_u' . $uid => $autoPrint,
            'pdv_print_format_u' . $uid => $printFormat,
        ];

        foreach ($pares as $chave => $valor) {
            $existe = $this->db->select('idConfig')->where('config', $chave)->limit(1)->get('configuracoes')->row();
            if ($existe) {
                $this->db->where('idConfig', (int) $existe->idConfig)->update('configuracoes', ['valor' => $valor]);
            } else {
                $this->db->insert('configuracoes', ['config' => $chave, 'valor' => $valor]);
            }
        }

        return $this->jsonResponse(200, [
            'result' => true,
            'message' => 'Preferências de impressão salvas!',
            'prefs' => [
                'auto_print' => $autoPrint === '1',
                'print_format' => $printFormat,
            ],
        ]);
    }

    private function getPreferenciasPdvUsuario()
    {
        $uid = max(0, (int) $this->session->userdata('id_admin'));
        $cfg = $this->data['configuration'] ?? [];

        return [
            'auto_print' => (($cfg['pdv_auto_print_u' . $uid] ?? '0') === '1'),
            'print_format' => (($cfg['pdv_print_format_u' . $uid] ?? '80mm') === 'a4') ? 'a4' : '80mm',
        ];
    }

    public function buscarProdutos()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPdv')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Sem permissão.']);
        }

        $q = trim((string) $this->input->get('q'));
        $hasAtivo = $this->db->field_exists('ativo', 'produtos');
        $hasControla = $this->db->field_exists('controla_estoque', 'produtos');
        $hasVariacoes = $this->db->field_exists('tem_variacoes', 'produtos') && $this->db->table_exists('produtos_variacoes');

        // 1. Código de barras exato sem variações -> adição instantânea
        if ($q !== '') {
            $this->db->select('*')->from('produtos')->where('codDeBarra', $q)->where('saida', 1);
            if ($hasAtivo) {
                $this->db->where('ativo', 1);
            }
            $exactRows = $this->db->limit(2)->get()->result_array();
            if (count($exactRows) === 1 && empty($exactRows[0]['tem_variacoes'])) {
                $r = $exactRows[0];
                $sempre = $hasControla && isset($r['controla_estoque']) && (int) $r['controla_estoque'] === 0;
                $item = [
                    'id' => (int) $r['idProdutos'],
                    'variacao_id' => 0,
                    'variacao_nome' => '',
                    'descricao' => $this->limparTexto($r['descricao']),
                    'preco' => round((float) $r['precoVenda'], 2),
                    'preco_compra' => round((float) ($r['precoCompra'] ?? 0), 2),
                    'estoque' => $sempre ? 999999 : (int) $r['estoque'],
                    'sempre_em_estoque' => $sempre,
                    'codbar' => (string) ($r['codDeBarra'] ?? ''),
                ];

                return $this->jsonResponse(200, [
                    'result' => true,
                    'exact_barcode' => true,
                    'itens' => [$item],
                ]);
            }
        }

        // 2. Lista rápida quando campo vazio
        if ($q === '') {
            $this->db->select('*')->from('produtos')->where('saida', 1);
            if ($hasAtivo) {
                $this->db->where('ativo', 1);
            }
            $rows = $this->db->order_by('idProdutos', 'DESC')->limit(20)->get()->result_array();
            $ids = array_column($rows, 'idProdutos');
            $varsMap = ($hasVariacoes && ! empty($ids)) ? $this->produtos_model->getVariacoesPorProdutos($ids) : [];

            $itens = [];
            foreach ($rows as $row) {
                $pid = (int) $row['idProdutos'];
                $codBar = (string) ($row['codDeBarra'] ?? '');
                $vars = (! empty($row['tem_variacoes']) && ! empty($varsMap[$pid])) ? $varsMap[$pid] : [];
                if (! empty($vars)) {
                    foreach ($vars as $v) {
                        $varSempre = isset($v->controla_estoque) && (int) $v->controla_estoque === 0;
                        $itens[] = [
                            'id' => $pid,
                            'variacao_id' => (int) $v->id,
                            'variacao_nome' => $this->limparTexto($v->nome),
                            'descricao' => $this->limparTexto($row['descricao']) . ' - ' . $this->limparTexto($v->nome),
                            'preco' => round((float) $v->precoVenda, 2),
                            'preco_compra' => round((float) ($v->precoCompra !== null && $v->precoCompra !== '' ? $v->precoCompra : ($row['precoCompra'] ?? 0)), 2),
                            'estoque' => $varSempre ? 999999 : (int) ($v->estoque ?? 0),
                            'sempre_em_estoque' => $varSempre,
                            'codbar' => $codBar,
                        ];
                    }
                } else {
                    $sempre = $hasControla && isset($row['controla_estoque']) && (int) $row['controla_estoque'] === 0;
                    $itens[] = [
                        'id' => $pid,
                        'variacao_id' => 0,
                        'variacao_nome' => '',
                        'descricao' => $this->limparTexto($row['descricao']),
                        'preco' => round((float) $row['precoVenda'], 2),
                        'preco_compra' => round((float) ($row['precoCompra'] ?? 0), 2),
                        'estoque' => $sempre ? 999999 : (int) $row['estoque'],
                        'sempre_em_estoque' => $sempre,
                        'codbar' => $codBar,
                    ];
                }
                if (count($itens) >= 25) {
                    $itens = array_slice($itens, 0, 25);
                    break;
                }
            }

            return $this->jsonResponse(200, [
                'result' => true,
                'exact_barcode' => false,
                'itens' => $itens,
            ]);
        }

        // 3. Busca textual usando helper oficial com suporte a variações e sinônimos
        $rawList = $this->produtos_model->buscarParaAutocomplete($q, true) ?: [];
        $itens = [];
        foreach ($rawList as $r) {
            $est = (int) ($r['estoque'] ?? 0);
            $itens[] = [
                'id' => (int) ($r['id'] ?? 0),
                'variacao_id' => (int) ($r['variacao_id'] ?? 0),
                'variacao_nome' => $this->limparTexto($r['variacao_nome'] ?? ''),
                'descricao' => $this->limparTexto($r['value'] ?? ''),
                'preco' => round((float) ($r['preco'] ?? 0), 2),
                'preco_compra' => round((float) ($r['preco_compra'] ?? 0), 2),
                'estoque' => $est,
                'sempre_em_estoque' => $est >= 999999,
                'codbar' => (string) ($r['codbar'] ?? ''),
            ];
        }

        return $this->jsonResponse(200, [
            'result' => true,
            'exact_barcode' => false,
            'itens' => $itens,
        ]);
    }

    public function finalizar()
    {
        $vendaIdPost = (int) $this->input->post('venda_id');
        $permNecessaria = $vendaIdPost > 0 ? 'eVenda' : 'aVenda';
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), $permNecessaria)) {
            $msgPerm = $vendaIdPost > 0 ? 'Você não tem permissão para editar vendas.' : 'Você não tem permissão para registrar vendas.';
            return $this->jsonResponse(403, ['result' => false, 'messages' => $msgPerm]);
        }
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'faturarVenda')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Você não tem permissão para faturar vendas no PDV.']);
        }

        $this->load->library('faturamento_lib');
        $this->load->model('tesouraria_model');
        $uidCaixaChk = (int) $this->session->userdata('id_admin');
        $caixaAbertoAtual = $this->tesouraria_model->obterCaixaAberto($uidCaixaChk);
        if ($this->tesouraria_model->exigirCaixaAbertoAtivo() && $caixaAbertoAtual === null) {
            return $this->jsonResponse(422, [
                'result' => false,
                'require_open_caixa' => true,
                'messages' => 'Abra um turno de caixa antes de finalizar a venda.',
            ]);
        }

        $rawItens = json_decode((string) $this->input->post('itens_json'), true);
        if (! is_array($rawItens) || empty($rawItens)) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => 'Adicione ao menos um produto antes de faturar.']);
        }

        $vendaExistente = null;
        $itensAntigos = [];
        $reservadoAtual = [];
        $hasControla = $this->db->field_exists('controla_estoque', 'produtos');

        if ($vendaIdPost > 0) {
            $vendaExistente = $this->vendas_model->getById($vendaIdPost);
            if (! $vendaExistente) {
                return $this->jsonResponse(404, ['result' => false, 'messages' => 'Venda não encontrada.']);
            }
            if ((int) $vendaExistente->faturado === 1) {
                return $this->jsonResponse(422, ['result' => false, 'messages' => 'Esta venda já foi faturada.']);
            }
            if (mb_strtolower((string) $vendaExistente->status, 'UTF-8') === 'cancelado') {
                return $this->jsonResponse(422, ['result' => false, 'messages' => 'Vendas canceladas não podem ser faturadas pelo PDV.']);
            }

            $itensAntigos = $this->db->select('produtos_id, variacao_id, quantidade')
                ->where('vendas_id', $vendaIdPost)
                ->get('itens_de_vendas')
                ->result();
            foreach ($itensAntigos as $old) {
                $oldPid = (int) $old->produtos_id;
                $oldVid = (int) ($old->variacao_id ?? 0);
                $sempreAntigo = false;
                if ($oldVid > 0) {
                    $varOld = $this->produtos_model->getVariacaoById($oldVid);
                    $sempreAntigo = $varOld && isset($varOld->controla_estoque) && (int) $varOld->controla_estoque === 0;
                } elseif ($hasControla) {
                    $prodOld = $this->produtos_model->getById($oldPid);
                    $sempreAntigo = $prodOld && isset($prodOld->controla_estoque) && (int) $prodOld->controla_estoque === 0;
                }
                if (! $sempreAntigo) {
                    $keyOld = $oldPid . ':' . $oldVid;
                    $reservadoAtual[$keyOld] = ($reservadoAtual[$keyOld] ?? 0.0) + (float) $old->quantidade;
                }
            }
        }

        [$itensPreparados, $bruto, $custoTotal, $erroItens] = $this->validarPrepararItens($rawItens, true, $reservadoAtual);
        if ($erroItens !== null) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => $erroItens]);
        }
        $temDescontoItem = false;
        foreach ($itensPreparados as $itChk) {
            if ((float) ($itChk['desconto'] ?? 0) > 0) {
                $temDescontoItem = true;
                break;
            }
        }
        $descRawPdv = trim((string) ($this->input->post('desconto') ?? '0'));
        $descTotalPost = (float) (strpos($descRawPdv, ',') !== false ? str_replace(['.', ','], ['', '.'], $descRawPdv) : $descRawPdv);
        if (($temDescontoItem || $descTotalPost > 0) && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'darDesconto')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Você não tem permissão para aplicar descontos.']);
        }
        if ($temDescontoItem || $descTotalPost > 0) {
            $maxPctPdv = 0.0;
            foreach ($itensPreparados as $itChk) {
                $brutoIt = (float) ($itChk['preco'] ?? 0) * (float) ($itChk['quantidade'] ?? 0);
                if ($brutoIt > 0 && (float) ($itChk['desconto'] ?? 0) > 0) {
                    $pctIt = (($brutoIt - (float) ($itChk['subTotal'] ?? $brutoIt)) / $brutoIt) * 100;
                    if ($pctIt > $maxPctPdv) {
                        $maxPctPdv = $pctIt;
                    }
                }
            }
            if ($descTotalPost > 0) {
                $tipoDescPdv = (string) ($this->input->post('tipo_desconto') ?? 'real');
                $pctTotPdv = $tipoDescPdv === 'porcento'
                    ? $descTotalPost
                    : ($bruto > 0 ? ($descTotalPost / $bruto) * 100 : 0.0);
                if ($pctTotPdv > $maxPctPdv) {
                    $maxPctPdv = $pctTotPdv;
                }
            }
            if ($erroLimPdv = $this->permission->validarLimiteDesconto($maxPctPdv)) {
                return $this->jsonResponse(403, ['result' => false, 'messages' => $erroLimPdv]);
            }
        }

        [$clienteId, $clienteNome] = $this->resolverClientePost();
        $usuarioId = (int) $this->session->userdata('id_admin');
        $garantia = trim((string) $this->input->post('garantia'));
        $observacoes = trim((string) $this->input->post('observacoes'));
        $observacoesCliente = trim((string) $this->input->post('observacoes_cliente'));
        $descricaoPost = trim(strip_tags((string) $this->input->post('descricao')));

        $this->vendas_model->ensureDescontoItensColumns();
        $this->db->trans_start();

        $controlaEstoque = ! empty($this->data['configuration']['control_estoque']);

        if ($vendaIdPost > 0) {
            $vendaId = $vendaIdPost;
            if ($controlaEstoque) {
                $usuarioPdv = (string) ($this->session->userdata('nome_admin') ?: '');
                foreach ($itensAntigos as $old) {
                    $varIdOld = (int) ($old->variacao_id ?? 0);
                    $estAntesOld = $this->produtos_model->getEstoqueAtualItem((int) $old->produtos_id, $varIdOld);
                    $this->produtos_model->updateEstoque((int) $old->produtos_id, (float) $old->quantidade, '+', $varIdOld);
                    $estDepoisOld = $this->produtos_model->getEstoqueAtualItem((int) $old->produtos_id, $varIdOld);
                    if ($estDepoisOld !== $estAntesOld) {
                        $this->produtos_model->registrarMovimentacaoEstoque(
                            (int) $old->produtos_id,
                            'entrada',
                            (int) round((float) $old->quantidade),
                            $estAntesOld,
                            $estDepoisOld,
                            'Estorno na atualização',
                            $usuarioPdv,
                            $varIdOld > 0 ? $varIdOld : null,
                            $old->variacao_nome ?? null,
                            'venda',
                            (int) $vendaId,
                            ''
                        );
                    }
                }
            }
            $this->db->where('vendas_id', $vendaId)->delete('itens_de_vendas');
        } else {
            $this->load->model('vendedores_model');
            $this->vendedores_model->ensureSchema();
            $vendedorPdvId = (int) $this->input->post('vendedores_id');
            $permitirAjPdv = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
            $ovrPdvNew = $permitirAjPdv ? Vendedores_model::extrairOverridePost($this->input->post()) : ['comissao_tipo' => null, 'comissao_base' => null, 'comissao_valor' => null, 'obs_manual' => ''];

            $vendaId = (int) $this->vendas_model->add('vendas', [
                'dataVenda' => date('Y-m-d'),
                'observacoes' => $observacoes,
                'observacoes_cliente' => $observacoesCliente,
                'clientes_id' => $clienteId,
                'usuarios_id' => $usuarioId,
                'vendedores_id' => $vendedorPdvId > 0 ? $vendedorPdvId : null,
                'comissao_tipo' => $ovrPdvNew['comissao_tipo'],
                'comissao_base' => $ovrPdvNew['comissao_base'],
                'comissao_valor' => $ovrPdvNew['comissao_valor'],
                'faturado' => 0,
                'status' => 'Aberto',
                'garantia' => $garantia,
            ], true);

            if ($vendaId <= 0) {
                $this->db->trans_rollback();

                return $this->jsonResponse(500, ['result' => false, 'messages' => 'Erro ao criar registro da venda.']);
            }
        }

        foreach ($itensPreparados as $it) {
            $this->vendas_model->add('itens_de_vendas', [
                'quantidade' => $it['quantidade'],
                'subTotal' => $it['subTotal'],
                'desconto' => $it['desconto'],
                'tipo_desconto' => $it['tipo_desconto'],
                'produtos_id' => $it['produtos_id'],
                'preco' => $it['preco'],
                'vendas_id' => $vendaId,
                'variacao_id' => $it['variacao_id'] > 0 ? $it['variacao_id'] : null,
                'variacao_nome' => $it['variacao_nome'] !== '' ? mb_substr($it['variacao_nome'], 0, 120) : null,
                'preco_compra' => $it['preco_compra'],
            ]);

            if ($controlaEstoque) {
                $this->produtos_model->updateEstoque($it['produtos_id'], $it['quantidade'], '-', $it['variacao_id']);
            }
        }

        $descricao = ($descricaoPost !== '' && strcasecmp($descricaoPost, 'Venda PDV') !== 0)
            ? $descricaoPost
            : ('Venda Nº ' . $vendaId);

        $res = $this->faturamento_lib->processar([
            'bruto' => $bruto,
            'descricao' => $descricao,
            'cliente' => $clienteNome,
            'clientes_id' => $clienteId,
            'vendas_id' => $vendaId,
            'origem_tipo' => 'venda',
            'origem_id' => $vendaId,
            'caixa_id' => $caixaAbertoAtual ? (int) $caixaAbertoAtual['id'] : null,
            'caixa_conta_id' => ($caixaAbertoAtual && ! empty($caixaAbertoAtual['conta_id'])) ? (int) $caixaAbertoAtual['conta_id'] : null,
        ]);

        if (! $res['ok']) {
            $this->db->trans_rollback();

            return $this->jsonResponse(422, [
                'result' => false,
                'refresh' => ! empty($res['refresh']),
                'cliente_saldo' => $res['cliente_saldo'] ?? null,
                'messages' => $res['msg'],
            ]);
        }

        if ($custoTotal > 0) {
            $hoje = date('Y-m-d');
            $dataFaturamento = Faturamento_lib::parseDate($this->input->post('data_pagamento'), $hoje);

            $this->vendas_model->add('lancamentos', [
                'descricao' => 'Venda Nº ' . $vendaId . ' - Produtos',
                'valor' => $custoTotal,
                'tipo_desconto' => 'real',
                'desconto' => 0,
                'valor_desconto' => $custoTotal,
                'clientes_id' => $clienteId,
                'data_vencimento' => $dataFaturamento,
                'data_pagamento' => null,
                'baixado' => 0,
                'cliente_fornecedor' => 'Custo Automático',
                'forma_pgto' => 'Dinheiro',
                'tipo' => 'despesa',
                'observacoes' => 'Custo de produtos',
                'usuarios_id' => $usuarioId,
                'vendas_id' => $vendaId,
            ]);
        }

        $this->db->set('clientes_id', $clienteId);
        if ($this->input->post('vendedores_id') !== null) {
            $vidUp = (int) $this->input->post('vendedores_id');
            $this->db->set('vendedores_id', $vidUp > 0 ? $vidUp : null);
        }
        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();
        $permitirAjPdvFin = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
        $abaterLucroPdvFin = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $ovrPdvFin = $permitirAjPdvFin ? Vendedores_model::extrairOverridePost($this->input->post()) : null;
        if ($ovrPdvFin !== null && $this->input->post('comissao_personalizada') !== null) {
            $this->db->set('comissao_tipo', $ovrPdvFin['comissao_tipo']);
            $this->db->set('comissao_base', $ovrPdvFin['comissao_base']);
            $this->db->set('comissao_valor', $ovrPdvFin['comissao_valor']);
        }
        if ($this->input->post('observacoes') !== null) {
            $this->db->set('observacoes', trim((string) $this->input->post('observacoes')));
        }
        $this->db->set('faturado', 1);
        $this->db->set('valorTotal', $res['bruto']);
        $this->db->set('desconto', $res['desconto_input']);
        $this->db->set('tipo_desconto', $res['tipo_desconto']);
        $this->db->set('valor_desconto', $res['liquido']);
        $this->db->set('lancamentos_id', $res['first_id']);
        $this->db->set('status', 'Faturado');
        $this->db->where('idVendas', $vendaId);
        $this->db->update('vendas');

        $this->vendedores_model->sincronizarObservacaoComissao('venda', (int) $vendaId, $ovrPdvFin !== null ? $ovrPdvFin['obs_manual'] : null, $abaterLucroPdvFin);
        $this->vendedores_model->sincronizarCarteiraDocumento('venda', (int) $vendaId, true);

        log_info('Frente de Caixa finalizou venda ID: ' . $vendaId);
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return $this->jsonResponse(500, ['result' => false, 'messages' => 'Falha ao gravar venda no banco de dados.']);
        }

        return $this->jsonResponse(200, [
            'result' => true,
            'venda_id' => $vendaId,
            'cliente' => $clienteNome,
            'bruto' => $res['bruto'],
            'desconto' => $res['desconto'],
            'liquido' => $res['liquido'],
            'pago' => $res['pago'],
            'pendente' => $res['pendente'],
            'troco' => (float) ($res['troco'] ?? 0),
            'credito_usado' => (float) ($res['credito_usado'] ?? 0),
            'saldo_restante' => (float) ($res['saldo_restante'] ?? 0),
            'url_cupom' => site_url('vendas/imprimirTermica/' . $vendaId),
            'url_a4' => site_url('vendas/imprimir/' . $vendaId),
            'url_visualizar' => site_url('vendas/visualizar/' . $vendaId),
            'url_editar' => site_url('vendas/editar/' . $vendaId),
            'url_publica' => $this->vendas_model->getUrlPublicaVenda($vendaId, $clienteId),
        ]);
    }

    public function salvarAberta()
    {
        $vendaIdPost = (int) $this->input->post('venda_id');
        $permNecessaria = $vendaIdPost > 0 ? 'eVenda' : 'aVenda';
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), $permNecessaria)) {
            $msgPerm = $vendaIdPost > 0 ? 'Você não tem permissão para editar vendas.' : 'Você não tem permissão para salvar vendas.';
            return $this->jsonResponse(403, ['result' => false, 'messages' => $msgPerm]);
        }

        $rawItens = json_decode((string) $this->input->post('itens_json'), true);
        if (! is_array($rawItens) || empty($rawItens)) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => 'Adicione ao menos um produto antes de salvar.']);
        }

        $statusPermitidos = ['Aberto', 'Orçamento', 'Negociação'];
        $status = trim((string) $this->input->post('status'));
        if (! in_array($status, $statusPermitidos, true)) {
            $status = 'Aberto';
        }

        $itensAntigos = [];
        $reservadoAtual = [];
        $hasControla = $this->db->field_exists('controla_estoque', 'produtos');

        if ($vendaIdPost > 0) {
            $vendaExistente = $this->vendas_model->getById($vendaIdPost);
            if (! $vendaExistente) {
                return $this->jsonResponse(404, ['result' => false, 'messages' => 'Venda não encontrada.']);
            }
            if ((int) $vendaExistente->faturado === 1) {
                return $this->jsonResponse(422, ['result' => false, 'messages' => 'Esta venda já foi faturada e não pode ser editada.']);
            }
            if (mb_strtolower((string) $vendaExistente->status, 'UTF-8') === 'cancelado') {
                return $this->jsonResponse(422, ['result' => false, 'messages' => 'Vendas canceladas não podem ser editadas pelo PDV.']);
            }

            $itensAntigos = $this->db->select('produtos_id, variacao_id, quantidade')
                ->where('vendas_id', $vendaIdPost)
                ->get('itens_de_vendas')
                ->result();
            foreach ($itensAntigos as $old) {
                $oldPid = (int) $old->produtos_id;
                $oldVid = (int) ($old->variacao_id ?? 0);
                $sempreAntigo = false;
                if ($oldVid > 0) {
                    $varOld = $this->produtos_model->getVariacaoById($oldVid);
                    $sempreAntigo = $varOld && isset($varOld->controla_estoque) && (int) $varOld->controla_estoque === 0;
                } elseif ($hasControla) {
                    $prodOld = $this->produtos_model->getById($oldPid);
                    $sempreAntigo = $prodOld && isset($prodOld->controla_estoque) && (int) $prodOld->controla_estoque === 0;
                }
                if (! $sempreAntigo) {
                    $keyOld = $oldPid . ':' . $oldVid;
                    $reservadoAtual[$keyOld] = ($reservadoAtual[$keyOld] ?? 0.0) + (float) $old->quantidade;
                }
            }
        }

        [$itensPreparados, $bruto, $custoTotal, $erroItens] = $this->validarPrepararItens($rawItens, true, $reservadoAtual);
        if ($erroItens !== null) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => $erroItens]);
        }

        $descGlobalRaw = trim((string) ($this->input->post('desconto_global') ?? '0'));
        $descGlobalVal = max(0.0, (float) (strpos($descGlobalRaw, ',') !== false ? str_replace(['.', ','], ['', '.'], $descGlobalRaw) : $descGlobalRaw));
        $tipoDescGlobal = ((string) ($this->input->post('tipo_desconto_global') ?? 'real') === 'porcento') ? 'porcento' : 'real';
        if ($tipoDescGlobal === 'porcento' && $descGlobalVal > 100.0) {
            $descGlobalVal = 100.0;
        }
        $descGlobalReais = $tipoDescGlobal === 'porcento'
            ? round($bruto * $descGlobalVal / 100.0, 2)
            : round(min($bruto, $descGlobalVal), 2);
        $liquidoFinalAb = round(max(0.0, $bruto - $descGlobalReais), 2);

        $temDescontoItemAb = false;
        foreach ($itensPreparados as $itChkAb) {
            if ((float) ($itChkAb['desconto'] ?? 0) > 0) {
                $temDescontoItemAb = true;
                break;
            }
        }
        if (($temDescontoItemAb || $descGlobalVal > 0) && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'darDesconto')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Você não tem permissão para aplicar descontos.']);
        }
        if ($temDescontoItemAb || $descGlobalVal > 0) {
            $maxPctAb = 0.0;
            foreach ($itensPreparados as $itChkAb) {
                $brutoItAb = (float) ($itChkAb['preco'] ?? 0) * (float) ($itChkAb['quantidade'] ?? 0);
                if ($brutoItAb > 0 && (float) ($itChkAb['desconto'] ?? 0) > 0) {
                    $pctItAb = (($brutoItAb - (float) ($itChkAb['subTotal'] ?? $brutoItAb)) / $brutoItAb) * 100;
                    if ($pctItAb > $maxPctAb) {
                        $maxPctAb = $pctItAb;
                    }
                }
            }
            if ($descGlobalVal > 0) {
                $pctGlobAb = $tipoDescGlobal === 'porcento'
                    ? $descGlobalVal
                    : ($bruto > 0 ? ($descGlobalReais / $bruto) * 100.0 : 0.0);
                if ($pctGlobAb > $maxPctAb) {
                    $maxPctAb = $pctGlobAb;
                }
            }
            if ($erroLimAb = $this->permission->validarLimiteDesconto($maxPctAb)) {
                return $this->jsonResponse(403, ['result' => false, 'messages' => $erroLimAb]);
            }
        }

        [$clienteId, $clienteNome] = $this->resolverClientePost();
        $usuarioId = (int) $this->session->userdata('id_admin');
        $garantia = trim((string) $this->input->post('garantia'));

        $this->vendas_model->ensureDescontoItensColumns();
        $this->db->trans_start();

        $controlaEstoque = ! empty($this->data['configuration']['control_estoque']);

        if ($vendaIdPost > 0) {
            $vendaId = $vendaIdPost;
            if ($controlaEstoque) {
                $usuarioPdv = (string) ($this->session->userdata('nome_admin') ?: '');
                foreach ($itensAntigos as $old) {
                    $varIdOld = (int) ($old->variacao_id ?? 0);
                    $estAntesOld = $this->produtos_model->getEstoqueAtualItem((int) $old->produtos_id, $varIdOld);
                    $this->produtos_model->updateEstoque((int) $old->produtos_id, (float) $old->quantidade, '+', $varIdOld);
                    $estDepoisOld = $this->produtos_model->getEstoqueAtualItem((int) $old->produtos_id, $varIdOld);
                    if ($estDepoisOld !== $estAntesOld) {
                        $this->produtos_model->registrarMovimentacaoEstoque(
                            (int) $old->produtos_id,
                            'entrada',
                            (int) round((float) $old->quantidade),
                            $estAntesOld,
                            $estDepoisOld,
                            'Estorno na atualização',
                            $usuarioPdv,
                            $varIdOld > 0 ? $varIdOld : null,
                            $old->variacao_nome ?? null,
                            'venda',
                            (int) $vendaId,
                            ''
                        );
                    }
                }
            }
            $this->db->where('vendas_id', $vendaId)->delete('itens_de_vendas');
            $updateVenda = [
                'clientes_id' => $clienteId,
                'status' => $status,
                'valorTotal' => $bruto,
                'desconto' => $descGlobalVal,
                'tipo_desconto' => $tipoDescGlobal,
                'valor_desconto' => $descGlobalReais > 0 ? $liquidoFinalAb : 0.00,
                'observacoes' => trim((string) $this->input->post('observacoes')),
            ];
            if ($this->input->post('vendedores_id') !== null) {
                $vidAb = (int) $this->input->post('vendedores_id');
                $updateVenda['vendedores_id'] = $vidAb > 0 ? $vidAb : null;
            }
            $this->load->model('vendedores_model');
            $this->vendedores_model->ensureSchema();
            $permitirAjAb = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
            $ovrAbEdit = $permitirAjAb ? Vendedores_model::extrairOverridePost($this->input->post()) : null;
            if ($ovrAbEdit !== null && $this->input->post('comissao_personalizada') !== null) {
                $updateVenda['comissao_tipo'] = $ovrAbEdit['comissao_tipo'];
                $updateVenda['comissao_base'] = $ovrAbEdit['comissao_base'];
                $updateVenda['comissao_valor'] = $ovrAbEdit['comissao_valor'];
            }
            if ($this->input->post('observacoes_cliente') !== null) {
                $updateVenda['observacoes_cliente'] = trim((string) $this->input->post('observacoes_cliente'));
            }
            $this->db->where('idVendas', $vendaId)->update('vendas', $updateVenda);
        } else {
            $this->load->model('vendedores_model');
            $this->vendedores_model->ensureSchema();
            $vidAbNew = (int) $this->input->post('vendedores_id');
            $permitirAjAb = ! isset($this->data['configuration']['comissao_ajuste_movimento']) || ! empty($this->data['configuration']['comissao_ajuste_movimento']);
            $ovrAbEdit = $permitirAjAb ? Vendedores_model::extrairOverridePost($this->input->post()) : null;

            $vendaId = (int) $this->vendas_model->add('vendas', [
                'dataVenda' => date('Y-m-d'),
                'observacoes' => trim((string) $this->input->post('observacoes')),
                'observacoes_cliente' => trim((string) $this->input->post('observacoes_cliente')),
                'clientes_id' => $clienteId,
                'usuarios_id' => $usuarioId,
                'vendedores_id' => $vidAbNew > 0 ? $vidAbNew : null,
                'comissao_tipo' => $ovrAbEdit ? $ovrAbEdit['comissao_tipo'] : null,
                'comissao_base' => $ovrAbEdit ? $ovrAbEdit['comissao_base'] : null,
                'comissao_valor' => $ovrAbEdit ? $ovrAbEdit['comissao_valor'] : null,
                'faturado' => 0,
                'valorTotal' => $bruto,
                'desconto' => $descGlobalVal,
                'tipo_desconto' => $tipoDescGlobal,
                'valor_desconto' => $descGlobalReais > 0 ? $liquidoFinalAb : 0.00,
                'status' => $status,
                'garantia' => $garantia,
            ], true);

            if ($vendaId <= 0) {
                $this->db->trans_rollback();

                return $this->jsonResponse(500, ['result' => false, 'messages' => 'Erro ao salvar venda.']);
            }
        }

        foreach ($itensPreparados as $it) {
            $this->vendas_model->add('itens_de_vendas', [
                'quantidade' => $it['quantidade'],
                'subTotal' => $it['subTotal'],
                'desconto' => $it['desconto'],
                'tipo_desconto' => $it['tipo_desconto'],
                'produtos_id' => $it['produtos_id'],
                'preco' => $it['preco'],
                'vendas_id' => $vendaId,
                'variacao_id' => $it['variacao_id'] > 0 ? $it['variacao_id'] : null,
                'variacao_nome' => $it['variacao_nome'] !== '' ? mb_substr($it['variacao_nome'], 0, 120) : null,
                'preco_compra' => $it['preco_compra'],
            ]);

            if ($controlaEstoque) {
                $this->produtos_model->updateEstoque($it['produtos_id'], $it['quantidade'], '-', $it['variacao_id']);
            }
        }

        if ($vendaIdPost > 0) {
            log_info('Frente de Caixa atualizou venda em aberto (' . $status . ') ID: ' . $vendaId);
        } else {
            log_info('Frente de Caixa salvou venda em aberto (' . $status . ') ID: ' . $vendaId);
        }
        $abaterLucroAb = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $this->vendedores_model->sincronizarObservacaoComissao('venda', (int) $vendaId, isset($ovrAbEdit) && $ovrAbEdit !== null ? $ovrAbEdit['obs_manual'] : null, $abaterLucroAb);
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return $this->jsonResponse(500, ['result' => false, 'messages' => 'Falha ao salvar venda no banco de dados.']);
        }

        return $this->jsonResponse(200, [
            'result' => true,
            'atualizada' => $vendaIdPost > 0,
            'venda_id' => $vendaId,
            'cliente' => $clienteNome,
            'status' => $status,
            'total' => $descGlobalReais > 0 ? $liquidoFinalAb : $bruto,
            'desconto' => $descGlobalVal,
            'tipo_desconto' => $tipoDescGlobal,
            'url_cupom' => site_url('vendas/imprimirTermica/' . $vendaId),
            'url_a4' => site_url('vendas/imprimir/' . $vendaId),
            'url_editar' => site_url('vendas/editar/' . $vendaId),
            'url_orcamento' => site_url('vendas/imprimirVendaOrcamento/' . $vendaId),
            'url_visualizar' => site_url('vendas/visualizar/' . $vendaId),
            'url_publica' => $this->vendas_model->getUrlPublicaVenda($vendaId, $clienteId),
        ]);
    }

    public function carregarVenda($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Você não tem permissão para editar vendas.']);
        }

        $vendaId = (int) $id;
        if ($vendaId <= 0) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => 'Venda inválida.']);
        }

        $venda = $this->vendas_model->getById($vendaId);
        if (! $venda) {
            return $this->jsonResponse(404, ['result' => false, 'messages' => 'Venda não encontrada.']);
        }
        if ((int) $venda->faturado === 1) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => 'Esta venda já foi faturada e não pode ser editada no PDV.']);
        }
        if (mb_strtolower((string) $venda->status, 'UTF-8') === 'cancelado') {
            return $this->jsonResponse(422, ['result' => false, 'messages' => 'Vendas canceladas não podem ser editadas no PDV.']);
        }

        $this->vendas_model->ensureDescontoItensColumns();
        $hasControla = $this->db->field_exists('controla_estoque', 'produtos');
        $hasVariacoes = $this->db->field_exists('variacao_id', 'itens_de_vendas') && $this->db->table_exists('produtos_variacoes');

        $select = 'iv.idItens, iv.produtos_id, iv.quantidade, iv.preco, iv.desconto, iv.tipo_desconto, iv.subTotal, '
            . 'p.descricao AS prod_descricao, p.codDeBarra, p.estoque AS prod_estoque';
        if ($this->db->field_exists('variacao_id', 'itens_de_vendas')) {
            $select .= ', iv.variacao_id, iv.variacao_nome';
        }
        if ($hasControla) {
            $select .= ', p.controla_estoque';
        }

        $rows = $this->db->select($select)
            ->from('itens_de_vendas iv')
            ->join('produtos p', 'p.idProdutos = iv.produtos_id', 'left')
            ->where('iv.vendas_id', $vendaId)
            ->order_by('iv.idItens', 'ASC')
            ->get()
            ->result();

        $itens = [];
        $estoqueReservado = [];
        $apenasVerificar = ((string) $this->input->get('verificar') === '1');

        foreach ($rows as $row) {
            $pid = (int) $row->produtos_id;
            $vid = (int) ($row->variacao_id ?? 0);
            $varNome = $this->limparTexto($row->variacao_nome ?? '');
            $sempreEmEstoque = $hasControla && isset($row->controla_estoque) && (int) $row->controla_estoque === 0;
            $estoqueAtual = (int) ($row->prod_estoque ?? 0);

            if ($vid > 0 && $hasVariacoes) {
                $var = $this->produtos_model->getVariacaoById($vid);
                if ($var && (int) $var->produtos_id === $pid) {
                    if ($varNome === '') {
                        $varNome = $this->limparTexto($var->nome ?? '');
                    }
                    $sempreEmEstoque = isset($var->controla_estoque) && (int) $var->controla_estoque === 0;
                    $estoqueAtual = (int) ($var->estoque ?? 0);
                }
            }

            $qtd = round((float) $row->quantidade, 2);
            if (! $sempreEmEstoque) {
                $key = $pid . ':' . $vid;
                $estoqueReservado[$key] = round(($estoqueReservado[$key] ?? 0.0) + $qtd, 2);
            }

            if ($apenasVerificar) {
                continue;
            }

            $descBase = $this->limparTexto($row->prod_descricao ?: ('Produto #' . $pid));
            $descCompleta = $varNome !== '' ? ($descBase . ' - ' . $varNome) : $descBase;

            $itens[] = [
                'id' => $pid,
                'variacao_id' => $vid,
                'variacao_nome' => $varNome,
                'descricao' => $descCompleta,
                'preco' => round((float) $row->preco, 2),
                'estoque' => $sempreEmEstoque ? 999999 : $estoqueAtual,
                'sempre_em_estoque' => $sempreEmEstoque,
                'codbar' => (string) ($row->codDeBarra ?? ''),
                'quantidade' => $qtd,
                'desconto' => round((float) ($row->desconto ?? 0), 2),
                'tipo_desconto' => ((string) ($row->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real',
            ];
        }

        if ($apenasVerificar) {
            return $this->jsonResponse(200, [
                'result' => true,
                'venda_id' => $vendaId,
                'status' => (string) $venda->status,
                'estoque_reservado' => $estoqueReservado,
            ]);
        }

        $cliRow = $this->db->select('idClientes, nomeCliente, celular, telefone, documento')
            ->where('idClientes', (int) $venda->clientes_id)
            ->limit(1)
            ->get('clientes')
            ->row();

        $clienteObj = [
            'id' => (int) ($cliRow->idClientes ?? $venda->clientes_id ?? 0),
            'nome' => $this->limparTexto($cliRow->nomeCliente ?? $venda->nomeCliente ?? 'Consumidor Final'),
            'celular' => $this->limparTexto($cliRow->celular ?? ''),
            'telefone' => $this->limparTexto($cliRow->telefone ?? ''),
            'documento' => $this->limparTexto($cliRow->documento ?? ''),
        ];

        return $this->jsonResponse(200, [
            'result' => true,
            'venda_id' => $vendaId,
            'status' => (string) $venda->status,
            'vendedores_id' => ! empty($venda->vendedores_id) ? (int) $venda->vendedores_id : 0,
            'comissao_tipo' => (string) ($venda->comissao_tipo ?? ''),
            'comissao_base' => (string) ($venda->comissao_base ?? ''),
            'comissao_valor' => ($venda->comissao_valor !== null && $venda->comissao_valor !== '') ? number_format((float) $venda->comissao_valor, 2, ',', '.') : '',
            'comissao_obs' => (string) ($venda->comissao_obs ?? ''),
            'observacoes' => (string) ($venda->observacoes ?? ''),
            'desconto' => round((float) ($venda->desconto ?? 0), 2),
            'tipo_desconto' => ((string) ($venda->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real',
            'cliente' => $clienteObj,
            'itens' => $itens,
            'estoque_reservado' => $estoqueReservado,
        ]);
    }

    public function excluirVenda()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dVenda')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Você não tem permissão para excluir vendas.']);
        }

        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonResponse(405, ['result' => false, 'messages' => 'Método não permitido.']);
        }

        $vendaId = (int) $this->input->post('venda_id');
        if ($vendaId <= 0) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => 'Venda inválida para exclusão.']);
        }

        if (! $this->vendas_model->isEditable($vendaId)) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => 'Venda já faturada não pode ser excluída.']);
        }

        $venda = $this->vendas_model->getByIdCobrancas($vendaId);
        if ($venda === null) {
            $venda = $this->vendas_model->getById($vendaId);
            if ($venda === null) {
                return $this->jsonResponse(404, ['result' => false, 'messages' => 'Venda não encontrada.']);
            }
        }

        if ((int) ($venda->faturado ?? 0) === 1) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => 'Venda já faturada não pode ser excluída pelo PDV.']);
        }

        if (! empty($venda->idCobranca)) {
            if ((string) ($venda->status ?? '') === 'canceled') {
                $this->vendas_model->delete('cobrancas', 'vendas_id', $vendaId);
            } else {
                return $this->jsonResponse(422, ['result' => false, 'messages' => 'Existe uma cobrança associada a esta venda; cancele ou exclua a cobrança primeiro.']);
            }
        }

        $vendaAtual = $this->vendas_model->getById($vendaId);
        $controlaEstoque = ! empty($this->data['configuration']['control_estoque']);

        $this->db->trans_start();

        if ($vendaAtual && $controlaEstoque && mb_strtolower((string) $vendaAtual->status, 'UTF-8') !== 'cancelado') {
            $itens = $this->vendas_model->getProdutos($vendaId);
            if ($itens) {
                $usuarioPdv = (string) ($this->session->userdata('nome_admin') ?: '');
                foreach ($itens as $p) {
                    $varIdPdv = (int) ($p->variacao_id ?? 0);
                    $estAntesPdv = $this->produtos_model->getEstoqueAtualItem((int) $p->produtos_id, $varIdPdv);
                    $this->produtos_model->updateEstoque((int) $p->produtos_id, (float) $p->quantidade, '+', $varIdPdv);
                    $estDepoisPdv = $this->produtos_model->getEstoqueAtualItem((int) $p->produtos_id, $varIdPdv);
                    if ($estDepoisPdv !== $estAntesPdv) {
                        $this->produtos_model->registrarMovimentacaoEstoque(
                            (int) $p->produtos_id,
                            'entrada',
                            (int) round((float) $p->quantidade),
                            $estAntesPdv,
                            $estDepoisPdv,
                            'Exclusão da venda',
                            $usuarioPdv,
                            $varIdPdv > 0 ? $varIdPdv : null,
                            $p->variacao_nome ?? null,
                            'venda',
                            (int) $vendaId,
                            ($vendaAtual && ! empty($vendaAtual->nomeCliente)) ? (string) $vendaAtual->nomeCliente : 'Consumidor Final'
                        );
                    }
                }
            }
        }

        $this->vendas_model->delete('itens_de_vendas', 'vendas_id', $vendaId);
        $this->vendas_model->delete('vendas', 'idVendas', $vendaId);

        $this->load->model('cliente_saldo_model');
        $this->cliente_saldo_model->removerLancamentosDocumento('venda', $vendaId, $vendaAtual, false);

        log_info('Frente de Caixa excluiu venda ID: ' . $vendaId);
        $this->db->trans_complete();

        if ($this->db->trans_status() !== false) {
            $this->load->model('vendedores_model');
            $this->vendedores_model->sincronizarCarteiraDocumento('venda', (int) $vendaId, true);
        }

        if ($this->db->trans_status() === false) {
            return $this->jsonResponse(500, ['result' => false, 'messages' => 'Erro ao excluir venda no banco de dados.']);
        }

        return $this->jsonResponse(200, [
            'result' => true,
            'venda_id' => $vendaId,
            'message' => 'Venda #' . $vendaId . ' excluída com sucesso.',
        ]);
    }

    public function ultimasVendas()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPdv')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Sem permissão.']);
        }

        $podeEditar = $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda');
        $podeExcluir = $this->permission->checkPermission($this->session->userdata('permissao'), 'dVenda');

        $rows = $this->db->select('vendas.idVendas, vendas.clientes_id, vendas.dataVenda, vendas.status, vendas.faturado, vendas.valorTotal, vendas.valor_desconto, clientes.nomeCliente')
            ->from('vendas')
            ->join('clientes', 'clientes.idClientes = vendas.clientes_id', 'left')
            ->order_by('vendas.idVendas', 'DESC')
            ->limit(15)
            ->get()
            ->result();

        $vendas = [];
        foreach ($rows as $r) {
            $totalExibir = (float) $r->valor_desconto > 0
                ? (float) $r->valor_desconto
                : ((float) $r->valorTotal > 0 ? (float) $r->valorTotal : (float) $this->vendas_model->getTotalVendas($r->idVendas));

            $faturado = (int) $r->faturado === 1;
            $cancelado = mb_strtolower((string) $r->status, 'UTF-8') === 'cancelado';

            $vendas[] = [
                'id' => (int) $r->idVendas,
                'data' => date('d/m/Y', strtotime((string) $r->dataVenda)),
                'cliente' => $this->limparTexto($r->nomeCliente ?: 'Consumidor Final'),
                'status' => (string) $r->status,
                'faturado' => $faturado,
                'pode_editar_pdv' => $podeEditar && ! $faturado && ! $cancelado,
                'pode_excluir_pdv' => $podeExcluir && ! $faturado,
                'total' => round($totalExibir, 2),
                'url_cupom' => site_url('vendas/imprimirTermica/' . $r->idVendas),
                'url_a4' => site_url('vendas/imprimir/' . $r->idVendas),
                'url_editar' => site_url('vendas/editar/' . $r->idVendas),
                'url_visualizar' => site_url('vendas/visualizar/' . $r->idVendas),
                'url_publica' => $this->vendas_model->getUrlPublicaVenda((int) $r->idVendas, (int) ($r->clientes_id ?? 0)),
            ];
        }

        return $this->jsonResponse(200, ['result' => true, 'vendas' => $vendas]);
    }

    public function ultimosClientes()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPdv')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Sem permissão.']);
        }

        $rows = $this->db->select('c.idClientes, c.nomeCliente, c.celular, c.telefone, c.documento, MAX(v.idVendas) AS ultima_venda')
            ->from('vendas v')
            ->join('clientes c', 'c.idClientes = v.clientes_id', 'inner')
            ->where('c.nomeCliente !=', 'Consumidor Final')
            ->group_by('c.idClientes, c.nomeCliente, c.celular, c.telefone, c.documento')
            ->order_by('ultima_venda', 'DESC')
            ->limit(6)
            ->get()
            ->result();

        $clientes = [];
        foreach ($rows as $c) {
            $clientes[] = [
                'id' => (int) $c->idClientes,
                'nome' => $this->limparTexto($c->nomeCliente),
                'celular' => $this->limparTexto($c->celular ?: $c->telefone),
                'documento' => $this->limparTexto($c->documento),
            ];
        }

        return $this->jsonResponse(200, ['result' => true, 'clientes' => $clientes]);
    }

    private function validarPrepararItens(array $rawItens, $verificarEstoque = true, array $estoqueReservado = [])
    {
        $controlaEstoque = $verificarEstoque && ! empty($this->data['configuration']['control_estoque']);
        $hasControla = $this->db->field_exists('controla_estoque', 'produtos');
        $preparados = [];
        $bruto = 0.0;
        $custoTotal = 0.0;
        $qtdPorChaveEstoque = [];

        foreach ($rawItens as $raw) {
            if (! is_array($raw)) {
                continue;
            }
            $pid = (int) ($raw['id'] ?? $raw['produtos_id'] ?? 0);
            $vid = (int) ($raw['variacao_id'] ?? 0);
            $qtd = item_parse_decimal($raw['quantidade'] ?? 0);
            $preco = item_parse_decimal($raw['preco'] ?? null);

            if ($pid <= 0 || $qtd === null || $qtd <= 0 || $preco === null || $preco < 0) {
                return [[], 0.0, 0.0, 'Há item inválido no carrinho (produto, quantidade ou preço).'];
            }

            $prod = $this->produtos_model->getById($pid);
            if (! $prod) {
                return [[], 0.0, 0.0, 'Produto ID ' . $pid . ' não encontrado no estoque.'];
            }

            $nomeItem = $this->limparTexto($prod->descricao);
            $variacaoNome = '';
            $precoCompra = (float) ($prod->precoCompra ?? 0);
            $estoqueDisp = (int) ($prod->estoque ?? 0);
            $sempreEmEstoque = $hasControla && isset($prod->controla_estoque) && (int) $prod->controla_estoque === 0;

            if ($vid > 0) {
                $var = $this->produtos_model->getVariacaoById($vid);
                if (! $var || (int) $var->produtos_id !== $pid) {
                    return [[], 0.0, 0.0, 'Variação inválida para o produto ' . $nomeItem . '.'];
                }
                $variacaoNome = $this->limparTexto($var->nome);
                if ($var->precoCompra !== null && $var->precoCompra !== '') {
                    $precoCompra = (float) $var->precoCompra;
                }
                $sempreEmEstoque = isset($var->controla_estoque) && (int) $var->controla_estoque === 0;
                $estoqueDisp = (int) ($var->estoque ?? 0);
            }

            if ($controlaEstoque && ! $sempreEmEstoque) {
                $key = $pid . ':' . $vid;
                $qtdPorChaveEstoque[$key] = ($qtdPorChaveEstoque[$key] ?? 0) + $qtd;
                $estoqueEfetivo = $estoqueDisp + (float) ($estoqueReservado[$key] ?? 0);
                if ($qtdPorChaveEstoque[$key] > $estoqueEfetivo) {
                    $labelVar = $variacaoNome !== '' ? ($nomeItem . ' - ' . $variacaoNome) : $nomeItem;

                    return [[], 0.0, 0.0, 'Estoque insuficiente para "' . $labelVar . '" (disponível: ' . $estoqueEfetivo . ').'];
                }
            }

            $brutoItem = round($preco * $qtd, 2);
            [$descCalc, $erroDesc] = item_calcular_desconto(
                $brutoItem,
                $raw['tipo_desconto'] ?? 'real',
                $raw['desconto'] ?? 0
            );
            if ($erroDesc !== null) {
                return [[], 0.0, 0.0, $nomeItem . ': ' . $erroDesc];
            }

            $preparados[] = [
                'produtos_id' => $pid,
                'variacao_id' => $vid,
                'variacao_nome' => $variacaoNome,
                'quantidade' => $qtd,
                'preco' => round($preco, 2),
                'preco_compra' => round($precoCompra, 2),
                'desconto' => $descCalc['desconto'],
                'tipo_desconto' => $descCalc['tipo_desconto'],
                'subTotal' => $descCalc['subTotal'],
            ];

            $bruto += (float) $descCalc['subTotal'];
            $custoTotal += round($precoCompra * $qtd, 2);
        }

        if (empty($preparados)) {
            return [[], 0.0, 0.0, 'Nenhum item válido informado.'];
        }

        return [$preparados, round($bruto, 2), round($custoTotal, 2), null];
    }

    private function resolverClientePost()
    {
        $clienteIdPost = (int) $this->input->post('clientes_id');
        if ($clienteIdPost > 0) {
            $cli = $this->db->select('idClientes, nomeCliente')->where('idClientes', $clienteIdPost)->limit(1)->get('clientes')->row();
            if ($cli) {
                return [(int) $cli->idClientes, $this->limparTexto($cli->nomeCliente)];
            }
        }

        $nomePost = trim((string) $this->input->post('cliente'));
        if ($nomePost !== '' && mb_strtolower($nomePost, 'UTF-8') !== 'consumidor final') {
            $cli = $this->db->select('idClientes, nomeCliente')->where('nomeCliente', $nomePost)->limit(1)->get('clientes')->row();
            if ($cli) {
                return [(int) $cli->idClientes, $this->limparTexto($cli->nomeCliente)];
            }
        }

        $cf = $this->getOrCreateConsumidorFinal();

        return [$cf['id'], $cf['nome']];
    }

    private function getOrCreateConsumidorFinal()
    {
        $cliente = $this->db->select('idClientes, nomeCliente')->where('nomeCliente', 'Consumidor Final')->limit(1)->get('clientes')->row();
        if ($cliente) {
            return [
                'id' => (int) $cliente->idClientes,
                'nome' => $this->limparTexto($cliente->nomeCliente),
            ];
        }

        $this->db->insert('clientes', [
            'nomeCliente' => 'Consumidor Final',
            'contato' => 'Consumidor Final',
            'pessoa_fisica' => 1,
            'documento' => '',
            'telefone' => '',
            'celular' => '',
            'email' => '',
            'senha' => password_hash(uniqid(), PASSWORD_DEFAULT),
            'rua' => '',
            'numero' => '',
            'bairro' => '',
            'cidade' => '',
            'estado' => '',
            'cep' => '',
            'complemento' => '',
            'fornecedor' => 0,
            'dataCadastro' => date('Y-m-d'),
        ]);
        /** @var mixed $db */
        $db = $this->db;

        return [
            'id' => (int) $db->insert_id(),
            'nome' => 'Consumidor Final',
        ];
    }

    private function limparTexto($val)
    {
        return trim(html_entity_decode(strip_tags((string) ($val ?? '')), ENT_QUOTES, 'UTF-8'));
    }

    // ==================== CAIXA POR TURNO (ETAPA 4.1) ====================

    public function caixaStatus()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPdv')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Sem permissão.']);
        }
        $this->load->model('tesouraria_model');
        $uid = (int) $this->session->userdata('id_admin');

        return $this->jsonResponse(200, [
            'result' => true,
            'caixa' => $this->tesouraria_model->obterCaixaAberto($uid),
            'exigir_caixa_aberto' => $this->tesouraria_model->exigirCaixaAbertoAtivo(),
            'contas' => $this->tesouraria_model->listarContasAtivas(),
        ]);
    }

    public function abrirCaixa()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPdv')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Sem permissão.']);
        }
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonResponse(405, ['result' => false, 'messages' => 'Método não permitido.']);
        }
        $this->load->model('tesouraria_model');
        $uid = (int) $this->session->userdata('id_admin');
        $uNome = (string) ($this->session->userdata('nome_admin') ?: 'Operador');
        $fundo = Tesouraria_model::parseMoney($this->input->post('saldo_abertura'));
        $contaId = (int) $this->input->post('conta_id');
        $obs = (string) $this->input->post('observacao');

        $res = $this->tesouraria_model->abrirCaixa($uid, $uNome, $fundo, $contaId > 0 ? $contaId : null, $obs);
        if (! empty($res['ok'])) {
            log_info('Abriu caixa PDV #' . (int) ($res['caixa']['id'] ?? 0) . ' com fundo R$ ' . number_format($fundo, 2, ',', '.'));
        }

        return $this->jsonResponse(! empty($res['ok']) ? 200 : 422, [
            'result' => ! empty($res['ok']),
            'messages' => $res['message'] ?? '',
            'caixa' => $res['caixa'] ?? null,
        ]);
    }

    public function movimentarCaixa()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPdv')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Sem permissão.']);
        }
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonResponse(405, ['result' => false, 'messages' => 'Método não permitido.']);
        }
        $this->load->model('tesouraria_model');
        $uid = (int) $this->session->userdata('id_admin');
        $uNome = (string) ($this->session->userdata('nome_admin') ?: 'Operador');
        $caixa = $this->tesouraria_model->obterCaixaAberto($uid);
        if (! $caixa) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => 'Nenhum caixa aberto para movimentar.']);
        }
        $tipo = (string) $this->input->post('tipo');
        $valor = Tesouraria_model::parseMoney($this->input->post('valor'));
        $motivo = (string) $this->input->post('motivo');
        $forma = (string) ($this->input->post('forma_pgto') ?: 'Dinheiro');

        $res = $this->tesouraria_model->registrarMovimentacaoCaixa((int) $caixa['id'], $tipo, $valor, $motivo, $forma, $uid, $uNome);
        if (! empty($res['ok'])) {
            log_info('Registrou ' . $tipo . ' no caixa PDV #' . (int) $caixa['id'] . ' (R$ ' . number_format($valor, 2, ',', '.') . ') - Motivo: ' . $motivo);
        }

        return $this->jsonResponse(! empty($res['ok']) ? 200 : 422, [
            'result' => ! empty($res['ok']),
            'messages' => $res['message'] ?? '',
            'caixa' => $res['caixa'] ?? null,
        ]);
    }

    public function fecharCaixa()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPdv')) {
            return $this->jsonResponse(403, ['result' => false, 'messages' => 'Sem permissão.']);
        }
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonResponse(405, ['result' => false, 'messages' => 'Método não permitido.']);
        }
        $this->load->model('tesouraria_model');
        $uid = (int) $this->session->userdata('id_admin');
        $uNome = (string) ($this->session->userdata('nome_admin') ?: 'Operador');
        $caixa = $this->tesouraria_model->obterCaixaAberto($uid);
        if (! $caixa) {
            return $this->jsonResponse(422, ['result' => false, 'messages' => 'Nenhum caixa aberto para fechar.']);
        }

        $contado = [
            'dinheiro' => $this->input->post('contado_dinheiro'),
            'pix' => $this->input->post('contado_pix'),
            'debito' => $this->input->post('contado_debito'),
            'credito' => $this->input->post('contado_credito'),
            'outros' => $this->input->post('contado_outros'),
        ];
        $obs = (string) $this->input->post('observacao');

        $res = $this->tesouraria_model->fecharCaixaCego((int) $caixa['id'], $contado, $uid, $uNome, $obs);
        if (! empty($res['ok'])) {
            log_info('Fechou caixa PDV #' . (int) $caixa['id'] . ' (Conferência cega)');
        }

        return $this->jsonResponse(! empty($res['ok']) ? 200 : 422, [
            'result' => ! empty($res['ok']),
            'messages' => $res['message'] ?? '',
            'relatorio' => $res['relatorio'] ?? null,
            'url_comprovante' => site_url('tesouraria/comprovanteTurno/' . (int) $caixa['id']),
        ]);
    }

    private function jsonResponse($status, array $payload)
    {
        $payload['csrf_token'] = $this->security->get_csrf_hash();

        return $this->output
            ->set_status_header((int) $status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE));
    }
}
