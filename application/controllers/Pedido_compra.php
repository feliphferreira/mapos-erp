<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Pedido_compra extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->helper('form');
        $this->load->model('produtos_model');
        $this->load->model('devolucao_fornecedor_model');
        $this->data['menuPedidoCompra'] = 'PedidoCompra';
    }

    public function index()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar Pedido de Compra.');
            redirect(base_url());
        }

        $focusId = (int) ($this->input->get('focus_id') ?: $this->session->flashdata('focus_produto_id'));
        $fallbackFocusId = (int) $this->input->get('fallback_focus_id');
        $pageLimit = 50;

        $hasFilterGet = ($this->input->get('pesquisa') !== null
            || $this->input->get('categoria') !== null
            || $this->input->get('bandeira') !== null
            || $this->input->get('ordem') !== null
            || $this->input->get('inativos') !== null
            || $this->input->get('somente_inativos') !== null);

        if ($hasFilterGet) {
            $filtrosBase = [
                'pesquisa' => trim((string) $this->input->get('pesquisa')),
                'categoria' => trim((string) $this->input->get('categoria')),
                'bandeira' => trim((string) ($this->input->get('bandeira') ?: 'todos')),
                'ordem' => trim((string) ($this->input->get('ordem') ?: 'prioridade')),
                'inativos' => $this->input->get('inativos') == '1',
                'somente_inativos' => $this->input->get('somente_inativos') == '1',
            ];
            $this->session->set_userdata('filtro_pedido_compra', $filtrosBase);
        } elseif ($focusId > 0 || $fallbackFocusId > 0) {
            $savedFilters = $this->session->userdata('filtro_pedido_compra') ?: [];
            $filtrosBase = [
                'pesquisa' => trim((string) ($savedFilters['pesquisa'] ?? '')),
                'categoria' => trim((string) ($savedFilters['categoria'] ?? '')),
                'bandeira' => trim((string) (($savedFilters['bandeira'] ?? '') ?: 'todos')),
                'ordem' => trim((string) (($savedFilters['ordem'] ?? '') ?: 'prioridade')),
                'inativos' => ! empty($savedFilters['inativos']),
                'somente_inativos' => ! empty($savedFilters['somente_inativos']),
            ];
        } else {
            $filtrosBase = [
                'pesquisa' => '',
                'categoria' => '',
                'bandeira' => 'todos',
                'ordem' => 'prioridade',
                'inativos' => false,
                'somente_inativos' => false,
            ];
        }

        $filtros = array_merge($filtrosBase, [
            'limit' => $pageLimit,
            'offset' => 0,
            'focus_id' => $focusId,
            'fallback_focus_id' => $fallbackFocusId,
        ]);

        $resultado = $this->produtos_model->getProdutosPedidoCompra($filtros);

        $this->data['produtos_compra'] = $resultado['itens'];
        $this->data['contadores'] = $resultado['contadores'];
        $this->data['pc_total_filtrado'] = (int) ($resultado['total_filtrado'] ?? count($resultado['itens']));
        $this->data['pc_has_more'] = ! empty($resultado['has_more']);
        $this->data['pc_limit'] = $pageLimit;
        $this->data['pedidos_clientes'] = $this->produtos_model->getPedidosCompraItens();
        $this->data['comprados_inicial'] = $this->produtos_model->getCompradosPedidoCompra(['status' => 'pendente']);
        $this->data['categorias_produto'] = $this->produtos_model->getCategorias();
        $this->data['filtros'] = $filtros;
        $tabGet = strtolower(trim((string) ($this->input->get('tab') ?: $this->input->get('aba'))));
        $this->data['aba_ativa'] = in_array($tabGet, ['pedidos', 'comprados', 'devolucao'], true) ? $tabGet : 'prioridades';
        $this->data['devolucao_pendentes_cnt'] = $this->devolucao_fornecedor_model->contarPendentes();
        $this->data['fornecedores_sugestoes'] = $this->devolucao_fornecedor_model->listarSugestoesFornecedores();
        $this->data['focus_id'] = ! empty($resultado['resolved_focus_id']) ? (int) $resultado['resolved_focus_id'] : $focusId;
        $this->data['view'] = 'pedido_compra/index';

        return $this->layout();
    }

    public function listar_produtos_json()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $limitRaw = $this->input->get('limit');
        $limit = ($limitRaw !== null && $limitRaw !== '') ? max(1, min(200, (int) $limitRaw)) : 50;
        $offset = max(0, (int) $this->input->get('offset'));

        $filtros = [
            'pesquisa' => trim((string) $this->input->get('pesquisa')),
            'categoria' => trim((string) $this->input->get('categoria')),
            'bandeira' => trim((string) ($this->input->get('bandeira') ?: 'todos')),
            'ordem' => trim((string) ($this->input->get('ordem') ?: 'prioridade')),
            'inativos' => $this->input->get('inativos') == '1',
            'somente_inativos' => $this->input->get('somente_inativos') == '1',
            'limit' => $limit,
            'offset' => $offset,
        ];

        $this->session->set_userdata('filtro_pedido_compra', [
            'pesquisa' => $filtros['pesquisa'],
            'categoria' => $filtros['categoria'],
            'bandeira' => $filtros['bandeira'],
            'ordem' => $filtros['ordem'],
            'inativos' => $filtros['inativos'],
            'somente_inativos' => $filtros['somente_inativos'],
        ]);

        $resultado = $this->produtos_model->getProdutosPedidoCompra($filtros);
        $itens = [];
        foreach ($resultado['itens'] as $r) {
            $vars = (! empty($r->variacoes) && (int) ($r->tem_variacoes ?? 0) === 1) ? $r->variacoes : [];
            $temVar = ! empty($vars) ? 1 : 0;
            $precoCompraBase = number_format((float) ($r->precoCompra ?? 0), 2, ',', '.');
            $precoCompraDisplay = $precoCompraBase;
            $variacoesResumo = '';
            $varsPayload = [];
            if ($temVar) {
                $compras = [];
                $partes = [];
                foreach ($vars as $v) {
                    $ctrlVar = ! isset($v->controla_estoque) || (int) $v->controla_estoque === 1 ? 1 : 0;
                    $estVar = $ctrlVar === 0 ? 0 : (int) ($v->estoque ?? 0);
                    $estTxt = $ctrlVar === 0 ? 'Sempre em estoque' : ('Est. ' . $estVar);
                    $cVar = $v->precoCompra !== null ? (float) $v->precoCompra : null;
                    if ($cVar !== null) {
                        $compras[] = $cVar;
                        $partes[] = $v->nome . ': ' . $estTxt . ' | Compra R$ ' . number_format($cVar, 2, ',', '.') . ' | Venda R$ ' . number_format((float) $v->precoVenda, 2, ',', '.');
                    } else {
                        $partes[] = $v->nome . ': ' . $estTxt . ' | Venda R$ ' . number_format((float) $v->precoVenda, 2, ',', '.');
                    }
                    $varsPayload[] = [
                        'id' => (int) $v->id,
                        'nome' => (string) $v->nome,
                        'controla_estoque' => $ctrlVar,
                        'estoque' => $estVar,
                        'precoCompra' => $cVar,
                        'precoVenda' => (float) $v->precoVenda,
                    ];
                }
                $variacoesResumo = implode("\n", $partes);
                if (! empty($compras)) {
                    $minC = min($compras);
                    $maxC = max($compras);
                    $precoCompraDisplay = abs($maxC - $minC) < 0.01
                        ? number_format($minC, 2, ',', '.')
                        : number_format($minC, 2, ',', '.') . '–' . number_format($maxC, 2, ',', '.');
                }
            }
            $itens[] = [
                'id' => (int) $r->idProdutos,
                'codDeBarra' => (string) ($r->codDeBarra ?? ''),
                'descricao' => (string) $r->descricao,
                'categoria' => (string) ($r->categoria ?? ''),
                'estoque' => (int) ($r->estoque ?? 0),
                'estoqueMinimo' => (int) ($r->estoqueMinimo ?? 0),
                'qtd_comprar' => (int) ($r->qtd_comprar ?? 0),
                'precoCompra' => $precoCompraBase,
                'precoCompraDisplay' => $precoCompraDisplay,
                'precoVenda' => number_format((float) ($r->precoVenda ?? 0), 2, ',', '.'),
                'ativo' => isset($r->ativo) ? (int) $r->ativo : 1,
                'controla_estoque' => isset($r->controla_estoque) ? (int) $r->controla_estoque : 1,
                'tem_variacoes' => $temVar,
                'variacoes_count' => count($vars),
                'variacoes_resumo' => $variacoesResumo,
                'variacoes' => $varsPayload,
                'bandeira' => $r->bandeira,
                'pc_arquivado' => isset($r->pc_arquivado) ? (int) $r->pc_arquivado : 0,
                'pc_arquivado_tipo' => (string) ($r->pc_arquivado_tipo ?? ''),
                'pc_arquivado_ate' => (string) ($r->pc_arquivado_ate ?? ''),
                'pc_arquivado_dias' => isset($r->pc_arquivado_dias) ? (int) $r->pc_arquivado_dias : 7,
                'pc_arquivado_estoque_ref' => $r->pc_arquivado_estoque_ref ?? null,
                'pc_arquivado_label' => (string) ($r->pc_arquivado_label ?? ''),
                'pc_arquivado_resumo' => (string) ($r->pc_arquivado_resumo ?? ''),
            ];
        }

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'itens' => $itens,
                'contadores' => $resultado['contadores'],
                'total_filtrado' => (int) ($resultado['total_filtrado'] ?? count($itens)),
                'offset' => $offset,
                'limit' => $limit,
                'has_more' => ! empty($resultado['has_more']),
            ]));
    }

    public function listar_pedidos_json()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $pesquisa = trim((string) $this->input->get('pesquisa'));
        $categoria = trim((string) $this->input->get('categoria'));
        $dataInicio = trim((string) $this->input->get('data_inicio'));
        $dataFim = trim((string) $this->input->get('data_fim'));
        $rows = $this->produtos_model->getPedidosCompraItens($pesquisa, $categoria, $dataInicio, $dataFim);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'itens' => $this->formatarPedidos($rows),
            ]));
    }

    private function getReqParam($key, $default = null)
    {
        $val = $this->input->post($key);
        if ($val !== null) {
            return $val;
        }
        $val = $this->input->get($key);

        return $val !== null ? $val : $default;
    }

    public function adicionar_pedido()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $descricao = trim((string) $this->getReqParam('descricao', ''));
        $categoria = trim((string) $this->getReqParam('categoria', ''));
        $quantidade = max(1, (int) $this->getReqParam('quantidade', 1));

        if ($descricao === '') {
            return $this->output->set_content_type('application/json')->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'message' => 'Informe a descrição do produto/peça.']));
        }

        $novoId = $this->produtos_model->addPedidoCompraItem([
            'descricao' => $descricao,
            'categoria' => $categoria,
            'quantidade' => $quantidade,
            'votos' => 1,
        ]);

        if (! $novoId) {
            return $this->output->set_content_type('application/json')->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Não foi possível salvar o pedido.']));
        }

        log_info('Adicionou solicitação no Pedido de Compra. ID: ' . $novoId);
        $rows = $this->produtos_model->getPedidosCompraItens(
            trim((string) $this->getReqParam('filtro_pesquisa', '')),
            trim((string) $this->getReqParam('filtro_categoria', '')),
            trim((string) $this->getReqParam('filtro_data_inicio', '')),
            trim((string) $this->getReqParam('filtro_data_fim', ''))
        );

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'novo_id' => $novoId,
                'itens' => $this->formatarPedidos($rows),
                'total_geral' => count($this->produtos_model->getPedidosCompraItens()),
            ]));
    }

    public function votar_pedido()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $id = (int) $this->getReqParam('id', 0);
        $direcao = trim((string) $this->getReqParam('direcao', 'up'));
        $delta = $direcao === 'down' ? -1 : 1;

        $votos = $this->produtos_model->votarPedidoCompraItem($id, $delta);
        if ($votos === false) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Pedido não encontrado.']));
        }

        $rows = $this->produtos_model->getPedidosCompraItens(
            trim((string) $this->getReqParam('filtro_pesquisa', '')),
            trim((string) $this->getReqParam('filtro_categoria', '')),
            trim((string) $this->getReqParam('filtro_data_inicio', '')),
            trim((string) $this->getReqParam('filtro_data_fim', ''))
        );

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'votos' => $votos,
                'itens' => $this->formatarPedidos($rows),
                'total_geral' => count($this->produtos_model->getPedidosCompraItens()),
            ]));
    }

    public function atualizar_pedido()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $id = (int) $this->getReqParam('id', 0);
        if (! $this->produtos_model->getPedidoCompraItemById($id)) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Pedido não encontrado.']));
        }

        $data = [];
        $qtdParam = $this->getReqParam('quantidade');
        if ($qtdParam !== null) {
            $data['quantidade'] = max(1, (int) $qtdParam);
        }
        $descParam = $this->getReqParam('descricao');
        if ($descParam !== null) {
            $desc = trim((string) $descParam);
            if ($desc !== '') {
                $data['descricao'] = $desc;
            }
        }
        $catParam = $this->getReqParam('categoria');
        if ($catParam !== null) {
            $data['categoria'] = trim((string) $catParam);
        }

        $this->produtos_model->updatePedidoCompraItem($id, $data);

        $rows = $this->produtos_model->getPedidosCompraItens(
            trim((string) $this->getReqParam('filtro_pesquisa', '')),
            trim((string) $this->getReqParam('filtro_categoria', '')),
            trim((string) $this->getReqParam('filtro_data_inicio', '')),
            trim((string) $this->getReqParam('filtro_data_fim', ''))
        );

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'itens' => $this->formatarPedidos($rows),
                'total_geral' => count($this->produtos_model->getPedidosCompraItens()),
            ]));
    }

    public function excluir_pedido()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $id = (int) $this->getReqParam('id', 0);
        $this->produtos_model->deletePedidoCompraItem($id);
        log_info('Excluiu solicitação do Pedido de Compra. ID: ' . $id);

        $rows = $this->produtos_model->getPedidosCompraItens(
            trim((string) $this->getReqParam('filtro_pesquisa', '')),
            trim((string) $this->getReqParam('filtro_categoria', '')),
            trim((string) $this->getReqParam('filtro_data_inicio', '')),
            trim((string) $this->getReqParam('filtro_data_fim', ''))
        );

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'itens' => $this->formatarPedidos($rows),
                'total_geral' => count($this->produtos_model->getPedidosCompraItens()),
            ]));
    }

    private function formatarPedidos(array $rows)
    {
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => (int) $r->id,
                'descricao' => (string) $r->descricao,
                'categoria' => (string) ($r->categoria ?? ''),
                'quantidade' => (int) $r->quantidade,
                'votos' => (int) $r->votos,
                'url_cadastrar' => site_url('produtos/adicionar?' . http_build_query([
                    'pedido_id' => (int) $r->id,
                    'descricao' => (string) $r->descricao,
                    'categoria' => (string) ($r->categoria ?? ''),
                    'estoqueMinimo' => (int) $r->quantidade,
                    'return_to' => 'pedido_compra',
                ])),
            ];
        }

        return $out;
    }

    /**
     * Persiste a quantidade definida pelo usuário para compra do produto.
     * Aceita GET e POST para manter consistência mesmo se a aba ficar aberta por longos períodos.
     */
    public function salvar_qtd_compra()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $idRaw = $this->input->post('idProdutos') !== null ? $this->input->post('idProdutos') : $this->input->get('idProdutos');
        $qtdRaw = $this->input->post('qtd_compra') !== null ? $this->input->post('qtd_compra') : $this->input->get('qtd_compra');

        $idProduto = (int) $idRaw;
        if ($idProduto <= 0 || ! $this->produtos_model->getById($idProduto)) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Produto não encontrado.']));
        }

        $qtdSalva = max(0, (int) $qtdRaw);
        $this->produtos_model->salvarQtdCompraProduto($idProduto, $qtdSalva);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'id' => $idProduto,
                'qtd_comprar' => $qtdSalva,
            ]));
    }

    private function getContadoresPedidoCompraReq()
    {
        $pesquisa = $this->getReqParam('pc_pesquisa');
        if ($pesquisa === null) {
            $pesquisa = $this->getReqParam('pesquisa', '');
        }
        $categoria = $this->getReqParam('pc_categoria');
        if ($categoria === null) {
            $categoria = $this->getReqParam('categoria', '');
        }
        $bandeira = $this->getReqParam('pc_bandeira');
        if ($bandeira === null) {
            $bandeira = $this->getReqParam('bandeira', 'todos');
        }
        $ordem = $this->getReqParam('pc_ordem');
        if ($ordem === null) {
            $ordem = $this->getReqParam('ordem', 'prioridade');
        }
        $inativos = $this->getReqParam('pc_inativos');
        if ($inativos === null) {
            $inativos = $this->getReqParam('inativos', '0');
        }
        $somenteInativos = $this->getReqParam('pc_somente_inativos');
        if ($somenteInativos === null) {
            $somenteInativos = $this->getReqParam('somente_inativos', '0');
        }

        $res = $this->produtos_model->getProdutosPedidoCompra([
            'pesquisa' => trim((string) $pesquisa),
            'categoria' => trim((string) $categoria),
            'bandeira' => trim((string) ($bandeira ?: 'todos')),
            'ordem' => trim((string) ($ordem ?: 'prioridade')),
            'inativos' => $inativos == '1',
            'somente_inativos' => $somenteInativos == '1',
        ]);

        return $res['contadores'];
    }

    /**
     * Arquiva um produto no Pedido de Compra (permanente, por X dias ou até mudança de estoque).
     */
    public function arquivar_produto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para arquivar no Pedido de Compra.']));
        }

        $idProduto = (int) ($this->getReqParam('idProdutos') !== null ? $this->getReqParam('idProdutos') : $this->getReqParam('id', 0));
        if ($idProduto <= 0 || ! $this->produtos_model->getById($idProduto)) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Produto não encontrado.']));
        }

        $tipo = trim((string) $this->getReqParam('tipo', 'permanente'));
        $dias = (int) $this->getReqParam('dias', 7);
        if ($tipo === 'dias' && $dias <= 0) {
            return $this->output->set_content_type('application/json')->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'message' => 'Informe um número de dias válido (mínimo 1).']));
        }

        $arquivo = $this->produtos_model->arquivarProdutoPedidoCompra($idProduto, $tipo, $dias);
        if ($arquivo === false) {
            return $this->output->set_content_type('application/json')->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Não foi possível arquivar o produto.']));
        }

        log_info('Arquivou produto no Pedido de Compra. ID: ' . $idProduto . ' | Regra: ' . ($arquivo['pc_arquivado_tipo'] ?? $tipo));

        $msg = 'Produto arquivado no Pedido de Compra!';
        if (($arquivo['pc_arquivado_tipo'] ?? '') === 'dias') {
            $msg = 'Produto arquivado (' . ($arquivo['pc_arquivado_label'] ?? '') . ').';
        } elseif (($arquivo['pc_arquivado_tipo'] ?? '') === 'estoque') {
            $msg = 'Produto arquivado até ocorrer mudança de estoque.';
        }

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'id' => $idProduto,
                'arquivo' => $arquivo,
                'contadores' => $this->getContadoresPedidoCompraReq(),
                'message' => $msg,
            ]));
    }

    /**
     * Desarquiva manualmente um produto no Pedido de Compra.
     */
    public function desarquivar_produto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para desarquivar no Pedido de Compra.']));
        }

        $idProduto = (int) ($this->getReqParam('idProdutos') !== null ? $this->getReqParam('idProdutos') : $this->getReqParam('id', 0));
        if ($idProduto <= 0 || ! $this->produtos_model->getById($idProduto)) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Produto não encontrado.']));
        }

        $this->produtos_model->desarquivarProdutoPedidoCompra($idProduto);
        log_info('Desarquivou produto no Pedido de Compra. ID: ' . $idProduto);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'id' => $idProduto,
                'contadores' => $this->getContadoresPedidoCompraReq(),
                'message' => 'Produto desarquivado e retornado à lista!',
            ]));
    }

    /**
     * Converte string monetária em formato BR/US para float com 2 casas.
     */
    private function parseValorMonetario($val)
    {
        if (is_int($val) || is_float($val)) {
            return round((float) $val, 2);
        }
        $clean = trim(str_replace(['R$', ' ', "\xc2\xa0"], '', (string) $val));
        if ($clean === '') {
            return 0.0;
        }
        if (strpos($clean, ',') !== false && strpos($clean, '.') !== false) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (strpos($clean, ',') !== false) {
            $clean = str_replace(',', '.', $clean);
        }

        return round((float) $clean, 2);
    }

    /**
     * Decodifica entidades HTML previamente salvas para evitar dupla codificação na saída JSON/PDF.
     */
    private function decodificarTexto($valor)
    {
        return html_entity_decode(trim((string) $valor), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Formata os registros de peças compradas para resposta JSON na aba Comprados.
     */
    private function formatarListaComprados(array $rows)
    {
        $itens = [];
        foreach ($rows as $r) {
            $varsPayload = [];
            $vars = ! empty($r->variacoes) ? $r->variacoes : [];
            foreach ($vars as $v) {
                $ctrlVar = ! isset($v->controla_estoque) || (int) $v->controla_estoque === 1 ? 1 : 0;
                $varsPayload[] = [
                    'id' => (int) $v->id,
                    'nome' => $this->decodificarTexto($v->nome ?? ''),
                    'controla_estoque' => $ctrlVar,
                    'estoque' => $ctrlVar === 0 ? 0 : (int) ($v->estoque ?? 0),
                    'precoCompra' => $v->precoCompra !== null ? round((float) $v->precoCompra, 2) : null,
                    'precoVenda' => round((float) ($v->precoVenda ?? 0), 2),
                ];
            }

            $custo = round((float) ($r->preco_compra ?? 0), 2);
            $custoRef = round((float) ($r->preco_compra_ref ?? $r->preco_compra_anterior ?? 0), 2);
            $venda = round((float) ($r->preco_venda ?? 0), 2);
            $lucro = round((float) ($r->lucro_percent ?? 0), 2);
            $qtd = max(1, (int) ($r->quantidade_comprada ?? 1));

            $itens[] = [
                'id' => (int) $r->id,
                'produtos_id' => (int) $r->produtos_id,
                'codDeBarra' => (string) ($r->codDeBarra ?? ''),
                'descricao' => $this->decodificarTexto($r->descricao ?? ''),
                'nova_descricao' => $this->decodificarTexto($r->nova_descricao ?? ''),
                'categoria' => $this->decodificarTexto($r->categoria ?? ''),
                'nova_categoria' => $this->decodificarTexto($r->nova_categoria ?? ''),
                'novo_cod_barra' => $this->decodificarTexto($r->novo_cod_barra ?? ''),
                'tem_variacoes' => ! empty($r->produto_tem_variacoes) ? 1 : 0,
                'variacao_id' => ! empty($r->variacao_id) ? (int) $r->variacao_id : 0,
                'variacao_nome' => $this->decodificarTexto($r->variacao_nome ?? ''),
                'nova_variacao_nome' => $this->decodificarTexto($r->nova_variacao_nome ?? ''),
                'variacao_anterior_nome' => $this->decodificarTexto($r->variacao_anterior_nome ?? ''),
                'variacoes' => $varsPayload,
                'quantidade_comprada' => $qtd,
                'estoque_atual' => (int) ($r->estoque_atual ?? 0),
                'produto_estoque_base' => (! isset($r->produto_controla_estoque) || (int) $r->produto_controla_estoque === 1) ? (int) ($r->produto_estoque ?? 0) : 0,
                'produto_preco_compra_base' => round((float) ($r->produto_preco_compra ?? 0), 2),
                'estoque_anterior' => (int) ($r->estoque_anterior ?? 0),
                'estoque_novo_calc' => (int) ($r->estoque_novo_calc ?? 0),
                'estoque_manual' => ! empty($r->estoque_manual) ? 1 : 0,
                'preco_compra' => $custo,
                'preco_compra_fmt' => number_format($custo, 2, '.', ''),
                'preco_compra_br' => number_format($custo, 2, ',', '.'),
                'preco_compra_ref' => $custoRef,
                'preco_compra_anterior' => round((float) ($r->preco_compra_anterior ?? 0), 2),
                'tipo_lucro' => (string) ($r->tipo_lucro ?? 'markup'),
                'lucro_percent' => $lucro,
                'lucro_percent_fmt' => number_format($lucro, 2, '.', ''),
                'preco_venda' => $venda,
                'preco_venda_fmt' => number_format($venda, 2, '.', ''),
                'preco_venda_br' => number_format($venda, 2, ',', '.'),
                'subtotal_custo' => round($qtd * $custo, 2),
                'subtotal_venda' => round($qtd * $venda, 2),
                'fornecedor_obs' => $this->decodificarTexto($r->fornecedor_obs ?? ''),
                'status' => (string) ($r->status ?? 'pendente'),
                'usuario_compra' => $this->decodificarTexto($r->usuario_compra ?? ''),
                'usuario_conferencia' => $this->decodificarTexto($r->usuario_conferencia ?? ''),
                'created_at' => (string) ($r->created_at ?? ''),
                'created_at_fmt' => ! empty($r->created_at) ? date('d/m/Y H:i', strtotime($r->created_at)) : '',
                'conferido_em' => (string) ($r->conferido_em ?? ''),
                'conferido_em_fmt' => ! empty($r->conferido_em) ? date('d/m/Y H:i', strtotime($r->conferido_em)) : '',
            ];
        }

        return $itens;
    }

    /**
     * Lista itens pendentes ou já conferidos da aba Comprados.
     */
    public function listar_comprados_json()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $status = $this->getReqParam('status', 'pendente') === 'conferido' ? 'conferido' : 'pendente';
        $filtros = [
            'status' => $status,
            'pesquisa' => trim((string) $this->getReqParam('pesquisa', '')),
            'categoria' => trim((string) $this->getReqParam('categoria', '')),
            'fornecedor' => trim((string) $this->getReqParam('fornecedor', '')),
            'data_inicio' => trim((string) $this->getReqParam('data_inicio', '')),
            'data_fim' => trim((string) $this->getReqParam('data_fim', '')),
            'ordem' => trim((string) $this->getReqParam('ordem', '')),
        ];

        $limitParam = $this->getReqParam('limit', null);
        if ($limitParam !== null && $limitParam !== '') {
            $filtros['limit'] = max(0, (int) $limitParam);
        }

        $resultado = $this->produtos_model->getCompradosPedidoCompra($filtros);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'status' => $status,
                'itens' => $this->formatarListaComprados($resultado['itens']),
                'resumo' => $resultado['resumo'],
                'contadores' => $resultado['contadores'],
            ]));
    }

    /**
     * Marca um produto (e marca/variação se aplicável) como Peça Comprada para conferência.
     */
    public function marcar_comprado()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para marcar peças compradas.']));
        }

        $idProduto = (int) ($this->getReqParam('idProdutos') !== null ? $this->getReqParam('idProdutos') : $this->getReqParam('id', 0));
        $produto = $idProduto > 0 ? $this->produtos_model->getById($idProduto) : null;
        if (! $produto) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Produto não encontrado.']));
        }

        $variacaoId = (int) $this->getReqParam('variacao_id', 0);
        $novaVarNome = trim((string) $this->getReqParam('nova_variacao_nome', ''));

        if (! empty($produto->tem_variacoes) && $variacaoId <= 0 && $novaVarNome === '') {
            return $this->output->set_content_type('application/json')->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'message' => 'Selecione a marca/variação comprada ou informe uma nova marca.']));
        }

        $qtd = max(1, (int) $this->getReqParam('quantidade_comprada', 1));
        $precoCompraRaw = $this->getReqParam('preco_compra', null);
        $precoCompra = ($precoCompraRaw !== null && trim((string) $precoCompraRaw) !== '')
            ? $this->parseValorMonetario($precoCompraRaw)
            : null;
        $fornecedorObs = trim((string) $this->getReqParam('fornecedor_obs', ''));
        $usuario = trim((string) ($this->session->userdata('nome_admin') ?: ($this->session->userdata('nome') ?: '')));

        $novoId = $this->produtos_model->adicionarCompradoPedidoCompra([
            'idProdutos' => $idProduto,
            'variacao_id' => $variacaoId,
            'nova_variacao_nome' => $novaVarNome,
            'quantidade_comprada' => $qtd,
            'preco_compra' => $precoCompra,
            'fornecedor_obs' => $fornecedorObs,
            'usuario_compra' => $usuario,
        ]);

        if (! $novoId) {
            return $this->output->set_content_type('application/json')->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Não foi possível enviar o item para Comprados.']));
        }

        log_info('Marcou peça como comprada no Pedido de Compra. Produto ID: ' . $idProduto . ' | Item Comprado ID: ' . $novoId . ' | Qtd: ' . $qtd);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'id' => $novoId,
                'produtos_id' => $idProduto,
                'contadores' => $this->getContadoresPedidoCompraReq(),
                'comprados_contadores' => $this->produtos_model->contarCompradosPedidoCompra(),
                'message' => 'Peça enviada para Conferência de Comprados!',
            ]));
    }

    /**
     * Salva rascunho das alterações em um item pendente na tela de Conferência.
     */
    public function atualizar_comprado()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $id = (int) $this->getReqParam('id', 0);
        if ($id <= 0) {
            return $this->output->set_content_type('application/json')->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'message' => 'ID inválido.']));
        }

        $dados = [];
        if ($this->getReqParam('variacao_id') !== null) {
            $dados['variacao_id'] = (int) $this->getReqParam('variacao_id', 0);
        }
        if ($this->getReqParam('nova_variacao_nome') !== null) {
            $dados['nova_variacao_nome'] = trim((string) $this->getReqParam('nova_variacao_nome', ''));
        }
        if ($this->getReqParam('quantidade_comprada') !== null) {
            $dados['quantidade_comprada'] = max(1, (int) $this->getReqParam('quantidade_comprada', 1));
        }
        if ($this->getReqParam('estoque_manual') !== null) {
            $dados['estoque_manual'] = (int) $this->getReqParam('estoque_manual', 0) === 1;
        }
        if ($this->getReqParam('estoque_novo') !== null) {
            $dados['estoque_novo'] = (int) $this->getReqParam('estoque_novo', 0);
        }
        if ($this->getReqParam('preco_compra') !== null) {
            $dados['preco_compra'] = $this->parseValorMonetario($this->getReqParam('preco_compra', 0));
        }
        if ($this->getReqParam('tipo_lucro') !== null) {
            $dados['tipo_lucro'] = trim((string) $this->getReqParam('tipo_lucro', 'markup'));
        }
        if ($this->getReqParam('lucro_percent') !== null) {
            $dados['lucro_percent'] = $this->parseValorMonetario($this->getReqParam('lucro_percent', 0));
        }
        if ($this->getReqParam('preco_venda') !== null) {
            $dados['preco_venda'] = $this->parseValorMonetario($this->getReqParam('preco_venda', 0));
        }
        if ($this->getReqParam('fornecedor_obs') !== null) {
            $dados['fornecedor_obs'] = trim((string) $this->getReqParam('fornecedor_obs', ''));
        }
        if ($this->getReqParam('nova_descricao') !== null) {
            $dados['nova_descricao'] = trim((string) $this->getReqParam('nova_descricao', ''));
        }
        if ($this->getReqParam('nova_categoria') !== null) {
            $dados['nova_categoria'] = trim((string) $this->getReqParam('nova_categoria', ''));
        }
        if ($this->getReqParam('novo_cod_barra') !== null) {
            $dados['novo_cod_barra'] = trim((string) $this->getReqParam('novo_cod_barra', ''));
        }
        if ($this->getReqParam('variacao_anterior_nome') !== null) {
            $dados['variacao_anterior_nome'] = trim((string) $this->getReqParam('variacao_anterior_nome', ''));
        }

        $ok = $this->produtos_model->atualizarCompradoPedidoCompra($id, $dados);
        if (! $ok) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Item pendente não encontrado.']));
        }

        $res = $this->produtos_model->getCompradosPedidoCompra(['status' => 'pendente']);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'id' => $id,
                'resumo' => $res['resumo'],
                'comprados_contadores' => $res['contadores'],
            ]));
    }

    /**
     * Confirma entrada individual de uma peça comprada, atualizando estoque, custo, lucro e venda.
     */
    public function confirmar_comprado()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para atualizar estoque e preços de produtos.']));
        }

        $id = (int) $this->getReqParam('id', 0);
        if ($id <= 0) {
            return $this->output->set_content_type('application/json')->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'message' => 'Item inválido para confirmação.']));
        }

        $dados = [];
        foreach (['nova_descricao', 'nova_categoria', 'novo_cod_barra', 'variacao_id', 'nova_variacao_nome', 'variacao_anterior_nome', 'quantidade_comprada', 'estoque_manual', 'estoque_novo', 'preco_compra', 'tipo_lucro', 'lucro_percent', 'preco_venda', 'fornecedor_obs'] as $campo) {
            $v = $this->getReqParam($campo, null);
            if ($v !== null) {
                if (in_array($campo, ['preco_compra', 'lucro_percent', 'preco_venda'], true)) {
                    $dados[$campo] = $this->parseValorMonetario($v);
                } elseif ($campo === 'estoque_manual') {
                    $dados[$campo] = ((int) $v === 1);
                } elseif (in_array($campo, ['variacao_id', 'quantidade_comprada', 'estoque_novo'], true)) {
                    $dados[$campo] = (int) $v;
                } else {
                    $dados[$campo] = trim((string) $v);
                }
            }
        }

        $usuario = trim((string) ($this->session->userdata('nome_admin') ?: ($this->session->userdata('nome') ?: '')));
        $resp = $this->produtos_model->confirmarEntradaComprado($id, $dados, $usuario);

        if (empty($resp['result'])) {
            return $this->output->set_content_type('application/json')->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'message' => $resp['message'] ?? 'Não foi possível confirmar a entrada.']));
        }

        log_info('Confirmou entrada de peça comprada. Comprado ID: ' . $id . ' | Produto ID: ' . $resp['produtos_id'] . ' | Estoque: ' . $resp['estoque_anterior'] . ' -> ' . $resp['estoque_novo']);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'id' => $id,
                'produtos_id' => $resp['produtos_id'],
                'variacao_id' => $resp['variacao_id'],
                'variacao_nome' => $resp['variacao_nome'],
                'estoque_anterior' => $resp['estoque_anterior'],
                'estoque_novo' => $resp['estoque_novo'],
                'descricao_atualizada' => $resp['descricao_atualizada'] ?? '',
                'dados_produto_atualizados' => ! empty($resp['dados_produto_atualizados']) ? 1 : 0,
                'produto_tem_variacoes' => $resp['produto_tem_variacoes'] ?? 0,
                'contadores' => $this->getContadoresPedidoCompraReq(),
                'comprados_contadores' => $this->produtos_model->contarCompradosPedidoCompra(),
                'message' => 'Entrada confirmada e estoque atualizado para ' . $resp['estoque_novo'] . ' un.!',
            ]));
    }

    /**
     * Confirma em lote todas as peças pendentes enviadas da tela de Conferência.
     */
    public function confirmar_todos_comprados()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para confirmar entradas no estoque.']));
        }

        $itensRaw = $this->getReqParam('itens', null);
        if (is_string($itensRaw)) {
            $decoded = json_decode($itensRaw, true);
            $itensInput = is_array($decoded) ? $decoded : [];
        } elseif (is_array($itensRaw)) {
            $itensInput = $itensRaw;
        } else {
            $itensInput = [];
        }

        if (empty($itensInput)) {
            $pend = $this->produtos_model->getCompradosPedidoCompra(['status' => 'pendente']);
            foreach ($pend['itens'] as $pRow) {
                $itensInput[] = ['id' => (int) $pRow->id];
            }
        }

        if (empty($itensInput)) {
            return $this->output->set_content_type('application/json')->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'message' => 'Não há itens pendentes para confirmar.']));
        }

        $usuario = trim((string) ($this->session->userdata('nome_admin') ?: ($this->session->userdata('nome') ?: '')));
        $confirmados = [];
        $erros = [];

        foreach ($itensInput as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $dados = [];
            foreach (['nova_descricao', 'nova_categoria', 'novo_cod_barra', 'variacao_id', 'nova_variacao_nome', 'variacao_anterior_nome', 'quantidade_comprada', 'estoque_manual', 'estoque_novo', 'preco_compra', 'tipo_lucro', 'lucro_percent', 'preco_venda', 'fornecedor_obs'] as $campo) {
                if (array_key_exists($campo, $row) && $row[$campo] !== null) {
                    if (in_array($campo, ['preco_compra', 'lucro_percent', 'preco_venda'], true)) {
                        $dados[$campo] = $this->parseValorMonetario($row[$campo]);
                    } elseif ($campo === 'estoque_manual') {
                        $dados[$campo] = ! empty($row[$campo]);
                    } elseif (in_array($campo, ['variacao_id', 'quantidade_comprada', 'estoque_novo'], true)) {
                        $dados[$campo] = (int) $row[$campo];
                    } else {
                        $dados[$campo] = trim((string) $row[$campo]);
                    }
                }
            }

            $res = $this->produtos_model->confirmarEntradaComprado($id, $dados, $usuario);
            if (! empty($res['result'])) {
                $confirmados[] = $id;
            } else {
                $erros[] = [
                    'id' => $id,
                    'message' => $res['message'] ?? 'Falha ao confirmar item #' . $id,
                ];
            }
        }

        if (! empty($confirmados)) {
            log_info('Confirmou em lote ' . count($confirmados) . ' peça(s) comprada(s). IDs: ' . implode(',', $confirmados));
        }

        $qtdOk = count($confirmados);
        $qtdErr = count($erros);
        $msg = $qtdOk > 0
            ? ($qtdErr > 0
                ? "{$qtdOk} item(ns) confirmado(s) e {$qtdErr} com pendência."
                : "{$qtdOk} item(ns) confirmado(s) e estoque atualizado!")
            : ($erros[0]['message'] ?? 'Nenhum item pôde ser confirmado.');

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => $qtdOk > 0,
                'confirmados' => $confirmados,
                'erros' => $erros,
                'contadores' => $this->getContadoresPedidoCompraReq(),
                'comprados_contadores' => $this->produtos_model->contarCompradosPedidoCompra(),
                'message' => $msg,
            ]));
    }

    /**
     * Remove/cancela uma peça pendente da fila de Comprados.
     */
    public function remover_comprado()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para remover item de Comprados.']));
        }

        $id = (int) $this->getReqParam('id', 0);
        if ($id <= 0) {
            return $this->output->set_content_type('application/json')->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'message' => 'Item inválido.']));
        }

        $ok = $this->produtos_model->removerCompradoPedidoCompra($id);
        if (! $ok) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Item pendente não encontrado ou já conferido.']));
        }

        log_info('Cancelou/removeu item pendente de Comprados. Comprado ID: ' . $id);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'id' => $id,
                'contadores' => $this->getContadoresPedidoCompraReq(),
                'comprados_contadores' => $this->produtos_model->contarCompradosPedidoCompra(),
                'message' => 'Item removido de Comprados e retornado à Reposição!',
            ]));
    }

    /**
     * Gera folha PDF para impressão seguindo os filtros e ordenação ativos no Pedido de Compra.
     * Exibe apenas os itens com quantidade > 0 e somente Descrição + Quantidade.
     */
    public function gerar_pdf()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para imprimir Pedido de Compra.');
            redirect(base_url());
        }

        require_once APPPATH . 'vendor/autoload.php';
        $this->load->helper('mpdf');
        $this->load->model('mapos_model');

        $qtdsSync = $this->input->get('qtds');
        if (is_array($qtdsSync)) {
            foreach ($qtdsSync as $idSync => $valSync) {
                $idInt = (int) $idSync;
                if ($idInt > 0) {
                    $this->produtos_model->salvarQtdCompraProduto($idInt, max(0, (int) $valSync));
                }
            }
        }

        $aba = $this->input->get('aba') === 'pedidos' ? 'pedidos' : 'prioridades';
        $filtros = [
            'pesquisa' => trim((string) $this->input->get('pesquisa')),
            'categoria' => trim((string) $this->input->get('categoria')),
            'bandeira' => trim((string) ($this->input->get('bandeira') ?: 'todos')),
            'ordem' => trim((string) ($this->input->get('ordem') ?: 'prioridade')),
            'inativos' => $this->input->get('inativos') == '1',
            'somente_inativos' => $this->input->get('somente_inativos') == '1',
            'data_inicio' => trim((string) $this->input->get('data_inicio')),
            'data_fim' => trim((string) $this->input->get('data_fim')),
        ];

        $data = [
            'aba' => $aba,
            'filtros' => $filtros,
            'emitente' => $this->mapos_model->getEmitente(),
            'app_name' => $this->data['configuration']['app_name'] ?? 'Map-OS',
            'itens' => [],
            'pedidos' => [],
        ];

        if ($aba === 'pedidos') {
            $todosPedidos = $this->produtos_model->getPedidosCompraItens(
                $filtros['pesquisa'],
                $filtros['categoria'],
                $filtros['data_inicio'],
                $filtros['data_fim']
            );
            $data['pedidos'] = array_values(array_filter($todosPedidos, function ($p) {
                return (int) ($p->quantidade ?? 0) > 0;
            }));
        } else {
            $resultado = $this->produtos_model->getProdutosPedidoCompra($filtros);
            $data['itens'] = array_values(array_filter($resultado['itens'], function ($r) {
                return (int) ($r->qtd_comprar ?? 0) > 0;
            }));
        }

        $html = $this->load->view('pedido_compra/imprimir_pdf', $data, true);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 12,
            'tempDir' => mpdf_resolve_temp_dir(),
        ]);

        $mpdf->showImageErrors = false;
        $mpdf->WriteHTML($html);
        $mpdf->Output('pedido_compra_' . date('Ymd_His') . '.pdf', 'I');
    }

    /**
     * Gera PDF personalizável das peças conferidas na aba Comprados.
     */
    public function gerar_pdf_conferidos()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para imprimir Peças Conferidas.');
            redirect(base_url());
        }

        require_once APPPATH . 'vendor/autoload.php';
        $this->load->helper('mpdf');
        $this->load->model('mapos_model');

        $pesquisa = trim((string) $this->getReqParam('pesquisa', ''));
        $categoria = trim((string) $this->getReqParam('categoria', ''));
        $fornecedor = trim((string) $this->getReqParam('fornecedor', ''));
        $dataInicio = trim((string) $this->getReqParam('data_inicio', ''));
        $dataFim = trim((string) $this->getReqParam('data_fim', ''));
        $ordem = trim((string) $this->getReqParam('ordem', 'conferido_desc'));

        $selecaoParcial = ($this->getReqParam('selecao_parcial', '0') == '1');
        $idsRaw = $this->getReqParam('ids', null);
        $idsSelecionados = [];
        if (is_string($idsRaw)) {
            $parts = explode(',', $idsRaw);
            $idsSelecionados = array_values(array_unique(array_filter(array_map('intval', $parts), function ($v) {
                return $v > 0;
            })));
        } elseif (is_array($idsRaw)) {
            $idsSelecionados = array_values(array_unique(array_filter(array_map('intval', $idsRaw), function ($v) {
                return $v > 0;
            })));
        }

        $colunasPermitidas = [
            'codigo',
            'codbar',
            'categoria',
            'marca',
            'quantidade',
            'estoque',
            'custo',
            'subtotal_custo',
            'lucro',
            'venda',
            'subtotal_venda',
            'fornecedor',
            'data',
            'usuario',
        ];
        $colsRaw = $this->getReqParam('cols', null);
        if ($colsRaw === null) {
            $colunas = ['marca', 'quantidade', 'custo', 'venda', 'fornecedor', 'data'];
        } else {
            $colsInput = is_string($colsRaw)
                ? array_map('trim', explode(',', $colsRaw))
                : (is_array($colsRaw) ? array_map('trim', $colsRaw) : []);
            $colunas = array_values(array_filter($colunasPermitidas, function ($c) use ($colsInput) {
                return in_array($c, $colsInput, true);
            }));
        }

        $titulo = mb_substr($this->decodificarTexto($this->getReqParam('titulo', 'Lista de Peças Conferidas')), 0, 120);
        if ($titulo === '') {
            $titulo = 'Lista de Peças Conferidas';
        }
        $subtitulo = mb_substr($this->decodificarTexto($this->getReqParam('subtitulo', '')), 0, 180);
        $mostrarFiltros = ($this->getReqParam('mostrar_filtros', '0') == '1');
        $mostrarTotais = ($this->getReqParam('mostrar_totais', '1') != '0');
        $orientacao = trim((string) $this->getReqParam('orientacao', 'auto'));

        $filtros = [
            'status' => 'conferido',
            'pesquisa' => $pesquisa,
            'categoria' => $categoria,
            'fornecedor' => $fornecedor,
            'data_inicio' => $dataInicio,
            'data_fim' => $dataFim,
            'ordem' => $ordem,
            'limit' => 0,
        ];

        if ($selecaoParcial && empty($idsSelecionados)) {
            $itens = [];
        } else {
            if ($selecaoParcial && ! empty($idsSelecionados)) {
                $filtros['ids'] = $idsSelecionados;
            }
            $resultado = $this->produtos_model->getCompradosPedidoCompra($filtros);
            $itens = $resultado['itens'] ?? [];
        }

        if ($orientacao === 'L') {
            $format = 'A4-L';
        } elseif ($orientacao === 'P') {
            $format = 'A4';
        } else {
            $format = count($colunas) >= 6 ? 'A4-L' : 'A4';
        }

        $data = [
            'titulo' => $titulo,
            'subtitulo' => $subtitulo,
            'mostrar_filtros' => $mostrarFiltros,
            'mostrar_totais' => $mostrarTotais,
            'colunas' => $colunas,
            'filtros' => $filtros,
            'itens' => $itens,
            'emitente' => $this->mapos_model->getEmitente(),
            'app_name' => $this->data['configuration']['app_name'] ?? 'Map-OS',
        ];

        $html = $this->load->view('pedido_compra/imprimir_pdf_conferidos', $data, true);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 12,
            'tempDir' => mpdf_resolve_temp_dir(),
        ]);

        $mpdf->showImageErrors = false;
        $mpdf->WriteHTML($html);
        $mpdf->Output('pecas_conferidas_' . date('Ymd_His') . '.pdf', 'I');
    }

    /**
     * Limpa registros já conferidos da aba Comprados (sem alterar estoque, preços ou movimentações).
     */
    public function limpar_comprados_conferidos()
    {
        if (
            ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'dProduto')
        ) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para limpar peças conferidas.']));
        }

        $escopo = trim((string) $this->getReqParam('escopo', 'todos'));
        if (! in_array($escopo, ['todos', 'filtrados', 'anteriores'], true)) {
            $escopo = 'todos';
        }

        $pesquisa = trim((string) $this->getReqParam('pesquisa', ''));
        $categoria = trim((string) $this->getReqParam('categoria', ''));
        $dias = max(1, min(3650, (int) $this->getReqParam('dias', 30)));

        $removidos = $this->produtos_model->limparCompradosConferidos([
            'escopo' => $escopo,
            'pesquisa' => $pesquisa,
            'categoria' => $categoria,
            'dias' => $dias,
        ]);

        if ($removidos > 0) {
            log_info('Limpou ' . $removidos . ' registro(s) de peças conferidas no Pedido de Compra. Escopo: ' . $escopo);
        }

        $contadores = $this->produtos_model->contarCompradosPedidoCompra();
        $msg = $removidos > 0
            ? ($removidos === 1 ? '1 registro conferido removido da lista.' : "{$removidos} registros conferidos removidos da lista.")
            : 'Nenhum registro conferido correspondia ao critério selecionado.';

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'removidos' => $removidos,
                'comprados_contadores' => $contadores,
                'message' => $msg,
            ]));
    }

    /**
     * Lista peças avariadas pendentes e histórico de lotes devolvidos aos fornecedores.
     */
    public function listar_devolucoes_json()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para visualizar devoluções.']));
        }

        $fornecedorPend = trim((string) $this->getReqParam('fornecedor', ''));
        $pesquisaPend = trim((string) $this->getReqParam('pesquisa', ''));
        $tipoPend = trim((string) $this->getReqParam('tipo', ''));
        $fornecedorHist = trim((string) $this->getReqParam('hist_fornecedor', ''));
        $pesquisaHist = trim((string) $this->getReqParam('hist_pesquisa', ''));
        $tipoHist = trim((string) $this->getReqParam('hist_tipo', $tipoPend));

        $pendentes = $this->devolucao_fornecedor_model->listarPendentes([
            'fornecedor' => $fornecedorPend,
            'pesquisa' => $pesquisaPend,
            'tipo' => $tipoPend,
        ]);
        $historico = $this->devolucao_fornecedor_model->listarHistoricoLotes([
            'fornecedor' => $fornecedorHist,
            'pesquisa' => $pesquisaHist,
            'tipo' => $tipoHist,
        ]);

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'pendentes' => $pendentes,
                'historico' => $historico,
                'pendentes_cnt' => (int) ($pendentes['total_geral'] ?? 0),
                'fornecedores_sugestoes' => $this->devolucao_fornecedor_model->listarSugestoesFornecedores(),
            ]));
    }

    /**
     * Registra manualmente uma peça avariada avulsa na fila de devolução ao fornecedor.
     */
    public function adicionar_avaria_avulsa()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'aProduto')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para registrar peça avariada.']));
        }

        $idProduto = (int) $this->getReqParam('produtos_id', 0);
        $variacaoId = (int) $this->getReqParam('variacao_id', 0);
        $variacaoNome = trim((string) $this->getReqParam('variacao_nome', ''));
        $descricao = trim($this->decodificarTexto($this->getReqParam('produto_descricao', '')));
        $fornecedor = trim($this->decodificarTexto($this->getReqParam('fornecedor', '')));
        $qtd = round((float) str_replace(',', '.', trim((string) $this->getReqParam('quantidade', '1'))), 2);
        $custo = round($this->parseValorMonetario($this->getReqParam('custo_unitario', '0')), 2);
        $baixarEstoque = ((int) $this->getReqParam('baixar_estoque', 0) === 1);
        $observacao = trim($this->decodificarTexto($this->getReqParam('observacao', '')));

        $produto = $idProduto > 0 ? $this->produtos_model->getById($idProduto) : null;
        if ($produto) {
            $descricao = trim((string) $produto->descricao);
            if ($custo <= 0) {
                $custo = round((float) ($produto->precoCompra ?? 0), 2);
            }
            if ($variacaoId > 0 && $variacaoNome === '') {
                $vObj = $this->produtos_model->getVariacaoById($variacaoId);
                if ($vObj) {
                    $variacaoNome = (string) $vObj->nome;
                    if ($vObj->precoCompra !== null && $vObj->precoCompra !== '') {
                        $custo = round((float) $vObj->precoCompra, 2);
                    }
                }
            }
        }

        if ($descricao === '') {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Informe a descrição ou selecione o produto avariado.']));
        }
        if ($qtd <= 0) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Informe uma quantidade válida maior que zero.']));
        }

        $usuarioId = (int) $this->session->userdata('id_admin') ?: null;
        $usuarioNome = trim((string) ($this->session->userdata('nome_admin') ?: ($this->session->userdata('nome') ?: '')));

        if ($baixarEstoque && $produto && (! isset($produto->controla_estoque) || (int) $produto->controla_estoque === 1)) {
            $qtdEst = max(1, (int) round($qtd));
            if ($variacaoId > 0) {
                $varObj = $this->produtos_model->getVariacaoById($variacaoId);
                $estVarAnt = $varObj ? (int) ($varObj->estoque ?? 0) : 0;
                $this->db->where('id', $variacaoId)->where('produtos_id', $idProduto)->update('produtos_variacoes', [
                    'estoque' => $estVarAnt - $qtdEst,
                ]);
                $this->produtos_model->sincronizarEstoqueProdutoComVariacoes($idProduto);
            } else {
                $this->produtos_model->updateEstoque($idProduto, $qtdEst, '-');
            }
            if (method_exists($this->produtos_model, 'registrarMovimentacaoEstoque')) {
                $prodAtual = $this->produtos_model->getById($idProduto);
                $estDepois = $prodAtual ? (int) ($prodAtual->estoque ?? 0) : max(0, (int) ($produto->estoque ?? 0) - $qtdEst);
                $this->produtos_model->registrarMovimentacaoEstoque(
                    $idProduto,
                    'saida',
                    $qtdEst,
                    (int) ($produto->estoque ?? 0),
                    $estDepois,
                    'Avaria no estoque para devolução ao fornecedor' . ($fornecedor !== '' ? ' (' . $fornecedor . ')' : ''),
                    $usuarioNome,
                    $variacaoId ?: null,
                    $variacaoNome ?: null,
                    'ajuste'
                );
            }
        }

        $resAdd = $this->devolucao_fornecedor_model->registrarOuSomarAvariaAvulsa([
            'origem_tipo' => 'avulsa',
            'produtos_id' => $produto ? (int) $produto->idProdutos : null,
            'produto_descricao' => $descricao,
            'variacao_nome' => $variacaoNome !== '' ? $variacaoNome : null,
            'fornecedor' => $fornecedor,
            'quantidade' => $qtd,
            'custo_unitario' => $custo,
            'observacao' => $observacao,
            'usuarios_id' => $usuarioId,
            'usuario_nome' => $usuarioNome,
        ]);
        $novoId = (int) ($resAdd['id'] ?? 0);
        $somado = ! empty($resAdd['somado']);

        log_info(($somado ? 'Somou quantidade na avaria avulsa #' : 'Registrou avaria avulsa #') . $novoId . ' (' . $descricao . ', qtd +' . $qtd . ') para devolução ao fornecedor.');

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'id' => $novoId,
                'somado' => $somado,
                'quantidade_pendente' => (float) ($resAdd['quantidade_pendente'] ?? $qtd),
                'pendentes_cnt' => $this->devolucao_fornecedor_model->contarPendentes(),
                'message' => $somado
                    ? 'Peça já estava na fila: quantidade somada com sucesso!'
                    : 'Peça avariada adicionada à lista de devolução!',
            ]));
    }

    /**
     * Incrementa (+1 por padrão) a quantidade pendente de uma peça avariada na fila.
     */
    public function incrementar_avaria_pendente()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'aProduto')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para alterar quantidade da avaria.']));
        }

        $id = (int) $this->getReqParam('id', 0);
        $delta = round((float) str_replace(',', '.', trim((string) $this->getReqParam('delta', '1'))), 2);
        if (abs($delta) < 0.01) {
            $delta = 1.0;
        }

        $res = $this->devolucao_fornecedor_model->incrementarAvariaPendente($id, $delta);
        if (empty($res['ok'])) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => $res['msg'] ?? 'Não foi possível atualizar quantidade.']));
        }

        log_info(($delta >= 0 ? 'Incrementou +' : 'Reduziu ') . $delta . ' na avaria #' . $id . ' (pendente: ' . $res['quantidade_pendente'] . ').');

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'id' => $id,
                'quantidade_total' => $res['quantidade_total'],
                'quantidade_pendente' => $res['quantidade_pendente'],
                'pendentes_cnt' => $res['pendentes_cnt'],
                'message' => $delta >= 0 ? '+1 peça adicionada à avaria!' : '-1 peça removida da avaria!',
            ]));
    }

    /**
     * Atualiza o fornecedor/observação de uma peça avariada pendente de devolução.
     */
    public function atualizar_fornecedor_avaria()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para atualizar fornecedor.']));
        }

        $id = (int) $this->getReqParam('id', 0);
        $fornecedor = trim($this->decodificarTexto($this->getReqParam('fornecedor', '')));
        $observacao = $this->getReqParam('observacao', null);
        if ($observacao !== null) {
            $observacao = trim($this->decodificarTexto($observacao));
        }

        if (! $this->devolucao_fornecedor_model->atualizarFornecedorAvaria($id, $fornecedor, $observacao)) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Registro de avaria não encontrado.']));
        }

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'fornecedores_sugestoes' => $this->devolucao_fornecedor_model->listarSugestoesFornecedores(),
                'message' => 'Fornecedor atualizado com sucesso!',
            ]));
    }

    /**
     * Exclui uma avaria avulsa pendente que ainda não foi devolvida em nenhum lote.
     */
    public function excluir_avaria_pendente()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'dProduto')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para remover registro.']));
        }

        $id = (int) $this->getReqParam('id', 0);
        $res = $this->devolucao_fornecedor_model->excluirAvariaPendente($id);
        if (empty($res['ok'])) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => $res['msg'] ?? 'Não foi possível excluir.']));
        }

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'pendentes_cnt' => $this->devolucao_fornecedor_model->contarPendentes(),
                'message' => 'Registro avulso removido da fila.',
            ]));
    }

    /**
     * Confirma a devolução de peças avariadas selecionadas para um fornecedor, gera lote no histórico e retorna URL do PDF.
     */
    public function confirmar_devolucao_fornecedor()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'aProduto')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para confirmar devolução ao fornecedor.']));
        }

        $fornecedor = trim($this->decodificarTexto($this->getReqParam('fornecedor', '')));
        $observacao = trim($this->decodificarTexto($this->getReqParam('observacao', '')));
        $itensRaw = $this->getReqParam('itens', null);

        if (is_string($itensRaw)) {
            $decoded = json_decode($itensRaw, true);
            $itens = is_array($decoded) ? $decoded : [];
        } elseif (is_array($itensRaw)) {
            $itens = $itensRaw;
        } else {
            $itens = [];
        }

        $usuarioId = (int) $this->session->userdata('id_admin') ?: null;
        $usuarioNome = trim((string) ($this->session->userdata('nome_admin') ?: ($this->session->userdata('nome') ?: '')));

        $res = $this->devolucao_fornecedor_model->confirmarDevolucao($fornecedor, $itens, $observacao, $usuarioId, $usuarioNome);
        if (empty($res['ok'])) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => $res['msg'] ?? 'Erro ao confirmar devolução.']));
        }

        $loteId = (int) $res['lote_id'];
        log_info('Confirmou lote de devolução ao fornecedor #' . $loteId . ' (' . $res['fornecedor'] . ' | Qtd: ' . $res['total_quantidade'] . ')');

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'lote_id' => $loteId,
                'pdf_url' => site_url('pedido_compra/pdf_devolucao/' . $loteId),
                'pendentes_cnt' => $this->devolucao_fornecedor_model->contarPendentes(),
                'message' => 'Devolução #' . $loteId . ' confirmada! As peças confirmadas foram movidas para o histórico.',
            ]));
    }

    /**
     * Gera o comprovante em PDF de um lote de devolução ao fornecedor.
     */
    public function pdf_devolucao($loteId = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar comprovantes de devolução.');
            redirect(base_url());
        }

        $loteId = (int) $loteId;
        $dados = $this->devolucao_fornecedor_model->getLoteCompleto($loteId);
        if (! $dados) {
            $this->session->set_flashdata('error', 'Lote de devolução não encontrado.');
            redirect(site_url('pedido_compra?tab=devolucao'));
        }

        require_once APPPATH . 'vendor/autoload.php';
        $this->load->helper('mpdf');
        $this->load->model('mapos_model');

        $html = $this->load->view('pedido_compra/imprimir_pdf_devolucao', [
            'lote' => $dados['lote'],
            'itens' => $dados['itens'],
            'emitente' => $this->mapos_model->getEmitente(),
            'app_name' => $this->data['configuration']['app_name'] ?? 'Map-OS',
        ], true);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 12,
            'tempDir' => mpdf_resolve_temp_dir(),
        ]);

        $mpdf->showImageErrors = false;
        $mpdf->WriteHTML($html);
        $mpdf->Output('devolucao_fornecedor_' . $loteId . '_' . date('Ymd_His') . '.pdf', 'I');
    }

    /**
     * Gera relatório PDF das peças avariadas / trocas / devoluções respeitando todos os filtros ativos.
     */
    public function gerar_pdf_avarias()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vPedidoCompra')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para imprimir relatório de avarias.');
            redirect(base_url());
        }

        require_once APPPATH . 'vendor/autoload.php';
        $this->load->helper('mpdf');
        $this->load->model('mapos_model');

        $visao = $this->getReqParam('visao', 'pendentes') === 'historico' ? 'historico' : 'pendentes';
        $pesquisa = trim((string) $this->getReqParam('pesquisa', ''));
        $fornecedor = trim((string) $this->getReqParam('fornecedor', ''));
        $tipo = strtolower(trim((string) $this->getReqParam('tipo', '')));
        if (! in_array($tipo, ['avaria', 'troca', 'devolucao'], true)) {
            $tipo = '';
        }

        $idsRaw = $this->getReqParam('ids', null);
        $idsSelecionados = [];
        if (is_string($idsRaw) && trim($idsRaw) !== '') {
            $idsSelecionados = array_values(array_unique(array_filter(array_map('intval', explode(',', $idsRaw)), static function ($v) {
                return $v > 0;
            })));
        } elseif (is_array($idsRaw)) {
            $idsSelecionados = array_values(array_unique(array_filter(array_map('intval', $idsRaw), static function ($v) {
                return $v > 0;
            })));
        }

        $filtros = [
            'visao' => $visao,
            'pesquisa' => $pesquisa,
            'fornecedor' => $fornecedor,
            'tipo' => $tipo,
        ];

        $pendentes = [];
        $historico = [];
        if ($visao === 'historico') {
            $historico = $this->devolucao_fornecedor_model->listarHistoricoLotes([
                'fornecedor' => ($fornecedor !== '' && $fornecedor !== '__sem_fornecedor__') ? $fornecedor : '',
                'pesquisa' => $pesquisa,
                'tipo' => $tipo,
            ]);
        } else {
            $resPend = $this->devolucao_fornecedor_model->listarPendentes([
                'fornecedor' => $fornecedor,
                'pesquisa' => $pesquisa,
                'tipo' => $tipo,
                'ids' => $idsSelecionados,
            ]);
            $pendentes = $resPend['itens'] ?? [];
        }

        $html = $this->load->view('pedido_compra/imprimir_pdf_avarias', [
            'visao' => $visao,
            'filtros' => $filtros,
            'pendentes' => $pendentes,
            'historico' => $historico,
            'ids_selecionados' => $idsSelecionados,
            'emitente' => $this->mapos_model->getEmitente(),
            'app_name' => $this->data['configuration']['app_name'] ?? 'Map-OS',
        ], true);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 12,
            'tempDir' => mpdf_resolve_temp_dir(),
        ]);

        $mpdf->showImageErrors = false;
        $mpdf->WriteHTML($html);
        $mpdf->Output('avarias_devolucao_' . $visao . '_' . date('Ymd_His') . '.pdf', 'I');
    }
}
