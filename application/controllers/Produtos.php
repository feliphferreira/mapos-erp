<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Produtos extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->helper('form');
        $this->load->model('produtos_model');
        $this->load->model('vitrine_model');
        $this->data['menuProdutos'] = 'Produtos';
    }

    private function parseVitrineNullableDecimal($raw)
    {
        $str = trim((string) $raw);
        if ($str === '') {
            return null;
        }
        $str = str_replace(['R$', ' '], '', $str);
        if (strpos($str, ',') !== false) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        }
        $val = (float) $str;

        return $val > 0 ? number_format($val, 2, '.', '') : null;
    }

    private function extrairDadosVitrinePost(): array
    {
        return [
            'vitrine_ativo' => $this->input->post('vitrine_ativo') !== null ? ($this->input->post('vitrine_ativo') ? 1 : 0) : 1,
            'vitrine_destaque' => $this->input->post('vitrine_destaque') ? 1 : 0,
            'vitrine_sob_consulta' => $this->input->post('vitrine_sob_consulta') ? 1 : 0,
            'vitrine_preco' => $this->parseVitrineNullableDecimal($this->input->post('vitrine_preco')),
            'vitrine_preco_antigo' => $this->parseVitrineNullableDecimal($this->input->post('vitrine_preco_antigo')),
        ];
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

    private function isAjaxAction()
    {
        return $this->input->is_ajax_request() || $this->getReqParam('ajax') == '1';
    }

    private function getPedidoCompraContadoresAjax()
    {
        if (trim((string) $this->getReqParam('return_to', '')) !== 'pedido_compra') {
            return null;
        }

        $filtros = [
            'pesquisa' => trim((string) $this->getReqParam('pc_pesquisa', '')),
            'categoria' => trim((string) $this->getReqParam('pc_categoria', '')),
            'bandeira' => trim((string) ($this->getReqParam('pc_bandeira', 'todos') ?: 'todos')),
            'ordem' => trim((string) ($this->getReqParam('pc_ordem', 'prioridade') ?: 'prioridade')),
            'inativos' => $this->getReqParam('pc_inativos') == '1',
            'somente_inativos' => $this->getReqParam('pc_somente_inativos') == '1',
        ];
        $res = $this->produtos_model->getProdutosPedidoCompra($filtros);

        return $res['contadores'];
    }

    public function index()
    {
        $this->gerenciar();
    }

    public function gerenciar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar produtos.');
            redirect(base_url());
        }

        $hasFilterGet = ($this->input->get('pesquisa') !== null
            || $this->input->get('categoria') !== null
            || $this->input->get('somente_inativos') !== null
            || $this->input->get('inativos') !== null
            || $this->input->get('ordenar_por') !== null
            || $this->input->get('ordem_dir') !== null);

        if ($hasFilterGet) {
            $normGet = $this->produtos_model->normalizarOrdenacaoProdutos(
                $this->input->get('ordenar_por') ?: 'id',
                $this->input->get('ordem_dir') ?: ''
            );
            $savedFilters = [
                'pesquisa' => $this->input->get('pesquisa'),
                'categoria' => trim((string) $this->input->get('categoria')),
                'somente_inativos' => $this->input->get('somente_inativos'),
                'inativos' => $this->input->get('inativos'),
                'ordenar_por' => $normGet['col'],
                'ordem_dir' => $normGet['dir'],
            ];
            $this->session->set_userdata('filtro_produtos', $savedFilters);
        } else {
            $savedFilters = $this->session->userdata('filtro_produtos') ?: [];
        }

        $pesquisa = $this->input->get('pesquisa') !== null ? $this->input->get('pesquisa') : ($savedFilters['pesquisa'] ?? null);
        $categoria = $this->input->get('categoria') !== null
            ? trim((string) $this->input->get('categoria'))
            : trim((string) ($savedFilters['categoria'] ?? ''));
        $somenteInativos = ($this->input->get('somente_inativos') !== null ? $this->input->get('somente_inativos') : ($savedFilters['somente_inativos'] ?? '0')) == '1';
        $inativos = ($this->input->get('inativos') !== null ? $this->input->get('inativos') : ($savedFilters['inativos'] ?? '0')) == '1';
        $filtroStatus = $somenteInativos ? 'somente' : $inativos;

        $normOrdem = $this->produtos_model->normalizarOrdenacaoProdutos(
            $this->input->get('ordenar_por') !== null ? $this->input->get('ordenar_por') : ($savedFilters['ordenar_por'] ?? 'id'),
            $this->input->get('ordem_dir') !== null ? $this->input->get('ordem_dir') : ($savedFilters['ordem_dir'] ?? '')
        );
        $ordenarPor = $normOrdem['col'];
        $ordemDir = $normOrdem['dir'];

        if ($pesquisa !== null) {
            $_GET['pesquisa'] = $pesquisa;
        }
        if ($categoria !== '') {
            $_GET['categoria'] = $categoria;
        }
        $_GET['somente_inativos'] = $somenteInativos ? '1' : '0';
        if ($inativos) {
            $_GET['inativos'] = '1';
        }

        $focusId = (int) ($this->input->get('focus_id') ?: $this->session->flashdata('focus_produto_id'));
        $batchSize = 50;
        $totalMatching = (int) $this->produtos_model->count('produtos', $pesquisa, $filtroStatus, $categoria);
        $startOffset = 0;
        $initialLimit = min($batchSize, max(0, $totalMatching));

        if ($focusId > 0) {
            $focusPos = $this->produtos_model->getFocusPosition($focusId, $pesquisa, $filtroStatus, $categoria, $ordenarPor, $ordemDir);
            if ($focusPos === null) {
                $vizinhoId = $this->produtos_model->getVizinhoParaFoco($focusId, $pesquisa, $filtroStatus, $categoria, $ordenarPor, $ordemDir);
                if ($vizinhoId > 0) {
                    $focusId = (int) $vizinhoId;
                    $focusPos = $this->produtos_model->getFocusPosition($focusId, $pesquisa, $filtroStatus, $categoria, $ordenarPor, $ordemDir);
                }
            }
            if ($focusPos !== null) {
                $rank = (int) $focusPos['rank'];
                $totalMatching = (int) $focusPos['total'];
                if ($rank <= 300) {
                    $startOffset = 0;
                    $minEnd = min($totalMatching, $rank + 1 + 25);
                    $initialLimit = max($batchSize, min($totalMatching, (int) (ceil($minEnd / $batchSize) * $batchSize)));
                } else {
                    $startOffset = max(0, $rank - 25);
                    $initialLimit = min(max(0, $totalMatching - $startOffset), 75);
                }
            }
        }

        $results = ($totalMatching > 0 && $initialLimit > 0)
            ? $this->produtos_model->get('produtos', '*', $pesquisa, $initialLimit, $startOffset, false, 'array', $filtroStatus, $categoria, $ordenarPor, $ordemDir)
            : [];

        $idsResultados = [];
        foreach ($results as $rowProd) {
            if (isset($rowProd->idProdutos)) {
                $idsResultados[] = (int) $rowProd->idProdutos;
            }
        }

        $this->data['results'] = $results;
        $this->data['variacoes_por_produto'] = $this->produtos_model->getVariacoesPorProdutos($idsResultados);
        $this->data['fotos_por_produto'] = $this->vitrine_model->getFotosPrincipaisPorProdutos($idsResultados);
        $this->data['lista_prefs'] = $this->produtos_model->getPreferenciasListaUsuario((int) $this->session->userdata('id_admin'));
        $this->data['focus_id'] = $focusId;
        $this->data['prod_limit'] = $batchSize;
        $this->data['prod_offset_start'] = $startOffset;
        $this->data['prod_total'] = $totalMatching;
        $this->data['prod_has_more'] = ($startOffset + count($results)) < $totalMatching;
        $this->data['prod_has_prev'] = $startOffset > 0;

        $this->data['inativos'] = $inativos;
        $this->data['somente_inativos'] = $somenteInativos;
        $this->data['categoria_atual'] = $categoria;
        $this->data['ordenar_por'] = $ordenarPor;
        $this->data['ordem_dir'] = $ordemDir;
        $this->data['categorias_produto'] = $this->produtos_model->getCategorias();

        $this->data['view'] = 'produtos/produtos';

        return $this->layout();
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar produtos.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';
        $this->data['categorias_produto'] = $this->produtos_model->getCategorias();
        $pedidoIdParam = (int) ($this->input->post('pedido_compra_id') ?: $this->input->get('pedido_id'));
        $returnToParam = trim((string) ($this->input->post('return_to') ?: $this->input->get('return_to')));
        $this->data['return_to'] = $returnToParam;
        $this->data['prefill_pedido'] = [
            'id' => $pedidoIdParam,
            'descricao' => trim((string) ($this->input->post('descricao') !== null ? $this->input->post('descricao') : $this->input->get('descricao'))),
            'categoria' => trim((string) ($this->input->post('categoria') !== null ? $this->input->post('categoria') : $this->input->get('categoria'))),
            'estoqueMinimo' => $this->input->post('estoqueMinimo') !== null ? $this->input->post('estoqueMinimo') : $this->input->get('estoqueMinimo'),
        ];

        $varInfo = $this->prepararVariacoesPost();
        $codigoModoPost = strtolower(trim((string) ($this->input->post('codigo_modo') ?? 'auto')));
        if (! in_array($codigoModoPost, ['auto', 'livre', 'manual'], true)) {
            $codigoModoPost = 'auto';
        }
        $codigoManualRaw = trim((string) ($this->input->post('codigo_manual') ?? ''));
        $codigoErro = '';
        $codigoEscolhido = null;

        if ($this->input->method(true) === 'POST') {
            if ($codigoModoPost === 'livre') {
                $codigoEscolhido = $this->produtos_model->getProximoCodigoLivre();
            } elseif ($codigoModoPost === 'manual') {
                $codInt = ctype_digit($codigoManualRaw) ? (int) $codigoManualRaw : 0;
                if ($codInt <= 0) {
                    $codigoErro = 'Informe um código numérico válido maior que zero.';
                } elseif ($this->produtos_model->codigoProdutoExiste($codInt)) {
                    $codigoErro = 'O código ' . $codInt . ' já está em uso por outro produto.';
                } else {
                    $codigoEscolhido = $codInt;
                }
            }
        }

        if ($this->form_validation->run('produtos') == false || $varInfo['erro'] !== '' || $codigoErro !== '') {
            $erros = validation_errors();
            if ($varInfo['erro'] !== '') {
                $erros .= '<p>' . $varInfo['erro'] . '</p>';
            }
            if ($codigoErro !== '') {
                $erros .= '<p>' . $codigoErro . '</p>';
            }
            $this->data['custom_error'] = ($erros !== '' ? '<div class="form_error">' . $erros . '</div>' : false);
        } else {
            $precoCompra = number_format($this->parseMoneyInput($this->input->post('precoCompra')), 2, '.', '');
            $precoVenda = number_format($this->parseMoneyInput($this->input->post('precoVenda')), 2, '.', '');
            $controlaEstoque = $this->input->post('controla_estoque') !== null ? (int) $this->input->post('controla_estoque') : 1;
            $estoqueInput = $this->input->post('estoque');
            $estoqueMinimoInput = $this->input->post('estoqueMinimo');
            $categoriaInput = trim((string) $this->input->post('categoria'));
            $data = [
                'codDeBarra' => set_value('codDeBarra'),
                'descricao' => set_value('descricao'),
                'descricao_detalhada' => $this->input->post('descricao_detalhada'),
                'categoria' => $categoriaInput !== '' ? mb_substr($categoriaInput, 0, 100) : null,
                'unidade' => set_value('unidade'),
                'precoCompra' => $precoCompra,
                'precoVenda' => $precoVenda,
                'estoque' => $controlaEstoque === 0 ? ($estoqueInput !== '' && $estoqueInput !== null ? $estoqueInput : 0) : set_value('estoque'),
                'estoqueMinimo' => $controlaEstoque === 0 ? 0 : ($estoqueMinimoInput !== '' && $estoqueMinimoInput !== null ? $estoqueMinimoInput : 0),
                'saida' => set_value('saida'),
                'entrada' => set_value('entrada'),
                'ativo' => $this->input->post('ativo') !== null ? (int) $this->input->post('ativo') : 1,
                'controla_estoque' => $controlaEstoque,
                'tem_variacoes' => $varInfo['tem_variacoes'],
            ] + $this->extrairDadosVitrinePost();
            if ($codigoEscolhido !== null && $codigoEscolhido > 0) {
                $data['idProdutos'] = $codigoEscolhido;
                if ($this->db->table_exists('vitrine_produtos_fotos')) {
                    $this->db->where('produtos_id', $codigoEscolhido)->delete('vitrine_produtos_fotos');
                }
            }

            if ($this->produtos_model->add('produtos', $data) == true) {
                /** @var mixed $db */
                $db = $this->db;
                $novoId = ! empty($data['idProdutos']) ? (int) $data['idProdutos'] : (int) $db->insert_id();
                $tempToken = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $this->input->post('vitrine_temp_token'));
                if ($tempToken !== '' && $novoId > 0) {
                    $this->vitrine_model->vincularFotosTemp($tempToken, $novoId);
                }
                $usuarioCad = (string) ($this->session->userdata('nome_admin') ?: '');
                if ($varInfo['tem_variacoes'] === 1) {
                    $this->produtos_model->salvarVariacoesProduto($novoId, $varInfo['variacoes']);
                    $varsCriadas = $this->produtos_model->getVariacoesProduto($novoId);
                    foreach ($varsCriadas as $vc) {
                        $ctrlVar = ! isset($vc->controla_estoque) || (int) $vc->controla_estoque === 1;
                        $estVar = (int) ($vc->estoque ?? 0);
                        if ($ctrlVar && $estVar !== 0) {
                            $this->produtos_model->registrarMovimentacaoEstoque(
                                $novoId,
                                $estVar > 0 ? 'entrada' : 'saida',
                                abs($estVar),
                                0,
                                $estVar,
                                'Estoque inicial no cadastro',
                                $usuarioCad,
                                (int) $vc->id,
                                (string) $vc->nome,
                                'cadastro',
                                $novoId,
                                ''
                            );
                        }
                    }
                } elseif ($controlaEstoque === 1 && (int) $data['estoque'] !== 0) {
                    $estInicial = (int) $data['estoque'];
                    $this->produtos_model->registrarMovimentacaoEstoque(
                        $novoId,
                        $estInicial > 0 ? 'entrada' : 'saida',
                        abs($estInicial),
                        0,
                        $estInicial,
                        'Estoque inicial no cadastro',
                        $usuarioCad,
                        null,
                        null,
                        'cadastro',
                        $novoId,
                        ''
                    );
                }
                if ($pedidoIdParam > 0) {
                    $this->produtos_model->vincularPedidoAoProduto($pedidoIdParam, $novoId);
                }
                $this->session->set_flashdata('focus_produto_id', $novoId);
                $this->session->set_flashdata('success', 'Produto adicionado com sucesso!');
                log_info('Adicionou um produto. ID: ' . $novoId);
                if ($pedidoIdParam > 0 || $returnToParam === 'pedido_compra') {
                    redirect(site_url('pedido_compra?focus_id=' . $novoId));
                }
                redirect(site_url('produtos/gerenciar?focus_id=' . $novoId));
            } else {
                $this->data['custom_error'] = '<div class="form_error"><p>An Error Occured.</p></div>';
            }
        }
        $tempTokenView = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $this->input->post('vitrine_temp_token'));
        if ($tempTokenView === '') {
            $tempTokenView = 'tmp_' . bin2hex(random_bytes(8));
        }
        $vitCfg = $this->vitrine_model->getConfig();
        $this->data['vitrine_temp_token'] = $tempTokenView;
        $this->data['fotos_produto'] = $this->vitrine_model->getFotosPorTempToken($tempTokenView);
        $this->data['vit_removebg_ativo'] = trim((string) ($vitCfg['removebg_api_key'] ?? '')) !== '';
        $this->data['proximo_codigo_auto'] = $this->produtos_model->getProximoCodigoAuto();
        $this->data['proximo_codigo_livre'] = $this->produtos_model->getProximoCodigoLivre();
        $this->data['codigo_modo_post'] = $codigoModoPost;
        $this->data['codigo_manual_post'] = $codigoManualRaw;
        $this->data['tem_variacoes_form'] = $this->input->method(true) === 'POST' ? $varInfo['tem_variacoes'] : 0;
        $this->data['variacoes_produto'] = $this->input->method(true) === 'POST' ? $varInfo['variacoes_view'] : [];
        $this->data['view'] = 'produtos/adicionarProduto';

        return $this->layout();
    }

    public function editar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar produtos.');
            redirect(base_url());
        }
        $this->load->library('form_validation');
        $this->data['custom_error'] = '';
        $this->data['categorias_produto'] = $this->produtos_model->getCategorias();
        $returnToParam = trim((string) ($this->input->post('return_to') ?: $this->input->get('return_to')));
        $fallbackFocusId = (int) $this->getReqParam('fallback_focus_id', 0);
        $this->data['return_to'] = $returnToParam;
        $this->data['fallback_focus_id'] = $fallbackFocusId;

        $varInfo = $this->prepararVariacoesPost();

        if ($this->form_validation->run('produtos') == false || $varInfo['erro'] !== '') {
            $erros = validation_errors();
            if ($varInfo['erro'] !== '') {
                $erros .= '<p>' . $varInfo['erro'] . '</p>';
            }
            $this->data['custom_error'] = ($erros !== '' ? '<div class="form_error">' . $erros . '</div>' : false);
        } else {
            $precoCompra = number_format($this->parseMoneyInput($this->input->post('precoCompra')), 2, '.', '');
            $precoVenda = number_format($this->parseMoneyInput($this->input->post('precoVenda')), 2, '.', '');
            $controlaEstoque = $this->input->post('controla_estoque') !== null ? (int) $this->input->post('controla_estoque') : 1;
            $estoqueInput = $this->input->post('estoque');
            $estoqueMinimoInput = $this->input->post('estoqueMinimo');
            $categoriaInput = trim((string) $this->input->post('categoria'));
            $editId = (int) $this->input->post('idProdutos');
            $produtoAtual = $this->produtos_model->getById($editId);
            $data = [
                'codDeBarra' => set_value('codDeBarra'),
                'descricao' => $this->input->post('descricao'),
                'descricao_detalhada' => $this->input->post('descricao_detalhada'),
                'categoria' => $categoriaInput !== '' ? mb_substr($categoriaInput, 0, 100) : null,
                'unidade' => $this->input->post('unidade'),
                'precoCompra' => $precoCompra,
                'precoVenda' => $precoVenda,
                'estoque' => $controlaEstoque === 0 ? ($estoqueInput !== '' && $estoqueInput !== null ? $estoqueInput : 0) : $estoqueInput,
                'estoqueMinimo' => $controlaEstoque === 0 ? 0 : ($estoqueMinimoInput !== '' && $estoqueMinimoInput !== null ? $estoqueMinimoInput : 0),
                'saida' => set_value('saida'),
                'entrada' => set_value('entrada'),
                'ativo' => $this->input->post('ativo') !== null ? (int) $this->input->post('ativo') : 1,
                'controla_estoque' => $controlaEstoque,
                'tem_variacoes' => $varInfo['tem_variacoes'],
            ] + $this->extrairDadosVitrinePost();
            $novoEstoqueEdit = (int) $data['estoque'];
            $estoqueAnterior = $produtoAtual ? (int) ($produtoAtual->estoque ?? 0) : 0;
            $temVarAntes = $produtoAtual && ! empty($produtoAtual->tem_variacoes) ? 1 : 0;
            $variacoesAntes = $temVarAntes ? $this->produtos_model->getVariacoesProduto($editId) : [];
            $varsAntesMap = [];
            foreach ($variacoesAntes as $va) {
                $varsAntesMap[(int) $va->id] = $va;
            }
            if ($this->db->field_exists('qtd_compra', 'produtos')) {
                if ($controlaEstoque === 1 && $novoEstoqueEdit > $estoqueAnterior) {
                    $data['qtd_compra'] = 0;
                }
            }

            if ($this->produtos_model->edit('produtos', $data, 'idProdutos', $editId) == true) {
                $this->produtos_model->salvarVariacoesProduto(
                    $editId,
                    $varInfo['tem_variacoes'] === 1 ? $varInfo['variacoes'] : []
                );
                $usuarioEdit = (string) ($this->session->userdata('nome_admin') ?: '');
                if ($varInfo['tem_variacoes'] === 1) {
                    $varsDepois = $this->produtos_model->getVariacoesProduto($editId);
                    $varsDepoisIds = [];
                    foreach ($varsDepois as $vd) {
                        $vid = (int) $vd->id;
                        $varsDepoisIds[$vid] = true;
                        $oldVar = $varsAntesMap[$vid] ?? null;
                        $oldCtrl = $oldVar && (! isset($oldVar->controla_estoque) || (int) $oldVar->controla_estoque === 1);
                        $newCtrl = ! isset($vd->controla_estoque) || (int) $vd->controla_estoque === 1;
                        $estOldVar = $oldCtrl ? (int) ($oldVar->estoque ?? 0) : 0;
                        $estNewVar = $newCtrl ? (int) ($vd->estoque ?? 0) : 0;
                        $diffVar = $estNewVar - $estOldVar;
                        if ($diffVar !== 0) {
                            $motivoVar = $oldVar ? 'Alteração de estoque no cadastro' : 'Variação adicionada no cadastro';
                            $this->produtos_model->registrarMovimentacaoEstoque(
                                $editId,
                                $diffVar > 0 ? 'entrada' : 'saida',
                                abs($diffVar),
                                $estOldVar,
                                $estNewVar,
                                $motivoVar,
                                $usuarioEdit,
                                $vid,
                                (string) $vd->nome,
                                'cadastro',
                                $editId,
                                ''
                            );
                        }
                    }
                    foreach ($varsAntesMap as $oldVid => $oldVarObj) {
                        if (! isset($varsDepoisIds[$oldVid])) {
                            $oldCtrl = ! isset($oldVarObj->controla_estoque) || (int) $oldVarObj->controla_estoque === 1;
                            $estOldVar = $oldCtrl ? (int) ($oldVarObj->estoque ?? 0) : 0;
                            if ($estOldVar > 0) {
                                $this->produtos_model->registrarMovimentacaoEstoque(
                                    $editId,
                                    'saida',
                                    $estOldVar,
                                    $estOldVar,
                                    0,
                                    'Variação removida no cadastro',
                                    $usuarioEdit,
                                    $oldVid,
                                    (string) $oldVarObj->nome,
                                    'cadastro',
                                    $editId,
                                    ''
                                );
                            }
                        }
                    }
                } elseif ($controlaEstoque === 1 && $novoEstoqueEdit !== $estoqueAnterior) {
                    $diffProd = $novoEstoqueEdit - $estoqueAnterior;
                    $this->produtos_model->registrarMovimentacaoEstoque(
                        $editId,
                        $diffProd > 0 ? 'entrada' : 'saida',
                        abs($diffProd),
                        $estoqueAnterior,
                        $novoEstoqueEdit,
                        'Alteração de estoque no cadastro',
                        $usuarioEdit,
                        null,
                        null,
                        'cadastro',
                        $editId,
                        ''
                    );
                }
                if ($controlaEstoque === 1 && $novoEstoqueEdit !== $estoqueAnterior) {
                    $this->produtos_model->desarquivarPedidoCompraSeEstoqueMudou($editId);
                }
                $this->session->set_flashdata('focus_produto_id', $editId);
                $this->session->set_flashdata('success', 'Produto editado com sucesso!');
                log_info('Alterou um produto. ID: ' . $editId);
                if ($returnToParam === 'pedido_compra') {
                    $urlPc = 'pedido_compra?focus_id=' . $editId;
                    if ($fallbackFocusId > 0) {
                        $urlPc .= '&fallback_focus_id=' . $fallbackFocusId;
                    }
                    redirect(site_url($urlPc));
                }
                redirect(site_url('produtos/gerenciar?focus_id=' . $editId));
            } else {
                $this->data['custom_error'] = '<div class="form_error"><p>An Error Occured</p></div>';
            }
        }

        $produtoResult = $this->produtos_model->getById($this->uri->segment(3));
        $this->data['result'] = $produtoResult;
        $vitCfg = $this->vitrine_model->getConfig();
        $this->data['vitrine_temp_token'] = '';
        $this->data['fotos_produto'] = $produtoResult ? $this->vitrine_model->getFotosProduto((int) $produtoResult->idProdutos) : [];
        $this->data['vit_removebg_ativo'] = trim((string) ($vitCfg['removebg_api_key'] ?? '')) !== '';
        if ($this->input->method(true) === 'POST') {
            $this->data['tem_variacoes_form'] = $varInfo['tem_variacoes'];
            $this->data['variacoes_produto'] = $varInfo['variacoes_view'];
        } else {
            $this->data['tem_variacoes_form'] = ($produtoResult && isset($produtoResult->tem_variacoes)) ? (int) $produtoResult->tem_variacoes : 0;
            $this->data['variacoes_produto'] = $produtoResult ? $this->produtos_model->getVariacoesProduto((int) $produtoResult->idProdutos) : [];
        }

        $this->data['view'] = 'produtos/editarProduto';

        return $this->layout();
    }

    public function visualizar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar produtos.');
            redirect(base_url());
        }

        $this->data['result'] = $this->produtos_model->getById($this->uri->segment(3));

        if ($this->data['result'] == null) {
            $this->session->set_flashdata('error', 'Produto não encontrado.');
            redirect(site_url('produtos/editar/') . $this->input->post('idProdutos'));
        }

        $idProdutoView = (int) $this->uri->segment(3);
        $this->load->model('devolucao_fornecedor_model');
        $this->load->model('vitrine_model');
        $this->data['categorias_produto'] = $this->produtos_model->getCategorias();
        $this->data['variacoes_produto'] = $this->produtos_model->getVariacoesProduto($idProdutoView);
        $fotosProdView = $this->vitrine_model->getFotosProduto($idProdutoView);
        $this->data['fotos_produto'] = is_array($fotosProdView) ? $fotosProdView : [];
        $fotoMapaView = $this->vitrine_model->getFotosPrincipaisPorProdutos([$idProdutoView]);
        $this->data['foto_principal'] = (string) ($fotoMapaView[$idProdutoView] ?? '');
        $histVendasView = $this->produtos_model->getHistoricoVendas($idProdutoView);
        $histOsView = $this->produtos_model->getHistoricoOs($idProdutoView);
        $movEstoqueView = $this->produtos_model->getMovimentacoesEstoque($idProdutoView);
        $this->data['historico_vendas'] = $histVendasView;
        $this->data['historico_os'] = $histOsView;
        $this->data['movimentacoes_estoque'] = $movEstoqueView;
        $this->data['historico_unificado'] = $this->montarHistoricoUnificado($this->data['result'], $histVendasView, $histOsView, $movEstoqueView);
        $this->data['fornecedores_sugestoes'] = $this->devolucao_fornecedor_model->listarSugestoesFornecedores();
        $this->data['fallback_focus_id'] = (int) $this->input->get('fallback_focus_id');
        $this->data['view'] = 'produtos/visualizarProduto';

        return $this->layout();
    }

    public function excluir()
    {
        $isAjax = $this->isAjaxAction();
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dProduto')) {
            if ($isAjax) {
                return $this->output->set_content_type('application/json')->set_status_header(403)
                    ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para excluir produtos.']));
            }
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir produtos.');
            redirect(base_url());
        }

        $id = (int) $this->getReqParam('id', 0);
        $returnTo = trim((string) $this->getReqParam('return_to', ''));
        $fallbackFocusId = (int) $this->getReqParam('fallback_focus_id', 0);
        if ($id <= 0) {
            if ($isAjax) {
                return $this->output->set_content_type('application/json')->set_status_header(400)
                    ->set_output(json_encode(['result' => false, 'message' => 'Produto inválido.']));
            }
            $this->session->set_flashdata('error', 'Erro ao tentar excluir produto.');
            redirect($returnTo === 'pedido_compra' ? site_url('pedido_compra') : base_url() . 'index.php/produtos/gerenciar/');
        }

        $savedFilters = $this->session->userdata('filtro_produtos') ?: [];
        $pesquisa = $savedFilters['pesquisa'] ?? null;
        $categoria = trim((string) ($savedFilters['categoria'] ?? ''));
        $somenteInativos = ($savedFilters['somente_inativos'] ?? '0') == '1';
        $inativos = ($savedFilters['inativos'] ?? '0') == '1';
        $filtroStatus = $somenteInativos ? 'somente' : $inativos;
        $ordenarPor = (string) ($savedFilters['ordenar_por'] ?? 'id');
        $ordemDir = (string) ($savedFilters['ordem_dir'] ?? 'desc');

        $this->produtos_model->delete('produtos_os', 'produtos_id', $id);
        $this->produtos_model->delete('itens_de_vendas', 'produtos_id', $id);
        if ($this->db->table_exists('produtos_movimentacoes')) {
            $this->produtos_model->delete('produtos_movimentacoes', 'produtos_id', $id);
        }
        if ($this->db->table_exists('produtos_variacoes')) {
            $this->produtos_model->delete('produtos_variacoes', 'produtos_id', $id);
        }
        if ($this->db->table_exists('vitrine_produtos_fotos')) {
            $this->db->where('produtos_id', $id)->delete('vitrine_produtos_fotos');
        }
        $this->produtos_model->delete('produtos', 'idProdutos', $id);

        log_info('Removeu um produto. ID: ' . $id);

        if ($isAjax) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode([
                    'result' => true,
                    'id' => $id,
                    'message' => 'Produto excluído com sucesso!',
                    'contadores' => $this->getPedidoCompraContadoresAjax(),
                ]));
        }

        $nextFocusId = $this->produtos_model->getVizinhoParaFoco($id, $pesquisa, $filtroStatus, $categoria, $ordenarPor, $ordemDir);
        if (! $nextFocusId) {
            $nextFocusId = $this->produtos_model->getVizinhoParaFoco($id, '', false, '', $ordenarPor, $ordemDir);
        }

        if ($nextFocusId > 0) {
            $this->session->set_flashdata('focus_produto_id', (int) $nextFocusId);
        }
        $this->session->set_flashdata('success', 'Produto excluido com sucesso!');
        if ($returnTo === 'pedido_compra') {
            $pcFocus = $fallbackFocusId > 0 ? $fallbackFocusId : (int) $nextFocusId;
            redirect($pcFocus > 0 ? site_url('pedido_compra?focus_id=' . $pcFocus) : site_url('pedido_compra'));
        }
        redirect($nextFocusId > 0 ? site_url('produtos/gerenciar?focus_id=' . (int) $nextFocusId) : site_url('produtos/gerenciar/'));
    }

    public function atualizar_estoque()
    {
        $isAjax = $this->isAjaxAction();
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')) {
            if ($isAjax) {
                return $this->output->set_content_type('application/json')->set_status_header(403)
                    ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para atualizar estoque de produtos.']));
            }
            $this->session->set_flashdata('error', 'Você não tem permissão para atualizar estoque de produtos.');
            redirect(base_url());
        }

        $idProduto = (int) $this->getReqParam('id', 0);
        $variacaoId = (int) $this->getReqParam('variacao_id', 0);
        $tipo = strtolower(trim((string) $this->getReqParam('tipo', 'entrada')));
        $qtdRaw = str_replace(',', '.', trim((string) $this->getReqParam('estoque', '')));
        $motivo = mb_substr(trim((string) $this->getReqParam('motivo', '')), 0, 255);
        $returnTo = trim((string) $this->getReqParam('return_to', ''));
        $isAvaria = ($tipo === 'avaria');
        $enviarDevPc = $isAvaria && ((int) $this->getReqParam('enviar_devolucao_pc', 0) === 1);
        $fornecedorAvaria = $isAvaria
            ? mb_substr(trim(html_entity_decode(strip_tags((string) $this->getReqParam('fornecedor', '')), ENT_QUOTES, 'UTF-8')), 0, 160)
            : '';

        $produto = $this->produtos_model->getById($idProduto);
        if (! $produto) {
            if ($isAjax) {
                return $this->output->set_content_type('application/json')->set_status_header(404)
                    ->set_output(json_encode(['result' => false, 'message' => 'Produto não encontrado.']));
            }
            $this->session->set_flashdata('error', 'Produto não encontrado.');
            redirect($returnTo === 'pedido_compra' ? site_url('pedido_compra') : site_url('produtos/gerenciar/'));
        }

        $temVariacoesProd = isset($produto->tem_variacoes) && (int) $produto->tem_variacoes === 1;
        $varAlvo = null;
        if ($temVariacoesProd) {
            $varAlvo = $variacaoId > 0 ? $this->produtos_model->getVariacaoById($variacaoId) : null;
            if (! $varAlvo || (int) $varAlvo->produtos_id !== $idProduto) {
                if ($isAjax) {
                    return $this->output->set_content_type('application/json')->set_status_header(400)
                        ->set_output(json_encode(['result' => false, 'message' => 'Selecione a variação para atualizar o estoque.']));
                }
                $this->session->set_flashdata('error', 'Selecione a variação para atualizar o estoque.');
                redirect($returnTo === 'pedido_compra' ? site_url('pedido_compra?focus_id=' . $idProduto) : site_url('produtos/gerenciar?focus_id=' . $idProduto));
            }
            if (isset($varAlvo->controla_estoque) && (int) $varAlvo->controla_estoque === 0) {
                if ($isAjax) {
                    return $this->output->set_content_type('application/json')->set_status_header(400)
                        ->set_output(json_encode(['result' => false, 'message' => 'Esta variação está configurada como Sempre em Estoque.']));
                }
                $this->session->set_flashdata('error', 'Esta variação está configurada como Sempre em Estoque.');
                redirect($returnTo === 'pedido_compra' ? site_url('pedido_compra?focus_id=' . $idProduto) : site_url('produtos/gerenciar?focus_id=' . $idProduto));
            }
        } elseif (isset($produto->controla_estoque) && (int) $produto->controla_estoque === 0) {
            if ($isAjax) {
                return $this->output->set_content_type('application/json')->set_status_header(400)
                    ->set_output(json_encode(['result' => false, 'message' => 'Este produto está configurado como Sempre em Estoque.']));
            }
            $this->session->set_flashdata('error', 'Este produto está configurado como Sempre em Estoque.');
            redirect($returnTo === 'pedido_compra' ? site_url('pedido_compra?focus_id=' . $idProduto) : site_url('produtos/gerenciar?focus_id=' . $idProduto));
        }

        if ($qtdRaw === '' || ! is_numeric($qtdRaw) || (int) round((float) $qtdRaw) === 0) {
            if ($isAjax) {
                return $this->output->set_content_type('application/json')->set_status_header(400)
                    ->set_output(json_encode(['result' => false, 'message' => 'Informe uma quantidade válida diferente de zero.']));
            }
            $this->session->set_flashdata('error', 'Informe uma quantidade válida diferente de zero.');
            redirect($returnTo === 'pedido_compra' ? site_url('pedido_compra?focus_id=' . $idProduto) : site_url('produtos/gerenciar?focus_id=' . $idProduto));
        }

        $qtdInt = (int) round((float) $qtdRaw);
        if ($isAvaria || $qtdInt < 0 || $tipo === 'saida') {
            $tipo = 'saida';
            $qtdAbs = abs($qtdInt);
        } else {
            $tipo = 'entrada';
            $qtdAbs = abs($qtdInt);
        }

        $delta = ($tipo === 'saida') ? -$qtdAbs : $qtdAbs;
        $motivoFinal = $motivo;
        if ($isAvaria) {
            $motivoFinal = $motivo !== ''
                ? (stripos($motivo, 'avaria') === 0 ? $motivo : ('Avaria: ' . $motivo))
                : 'Avaria no estoque';
        }
        $usuarioNome = (string) $this->session->userdata('nome_admin');

        if ($temVariacoesProd && $varAlvo) {
            $estAntesArq = isset($produto->pc_arquivado) ? (int) $produto->pc_arquivado : 0;
            $estoqueAnteriorVar = (int) ($varAlvo->estoque ?? 0);
            $novoEstoqueVar = $estoqueAnteriorVar + $delta;

            $okVar = $this->db->where('id', $variacaoId)
                ->where('produtos_id', $idProduto)
                ->update('produtos_variacoes', ['estoque' => $novoEstoqueVar]);

            if ($okVar) {
                $this->produtos_model->sincronizarResumoVariacoesProduto($idProduto);
                $this->produtos_model->desarquivarPedidoCompraSeEstoqueMudou($idProduto);
                if ($delta > 0 && $this->db->field_exists('qtd_compra', 'produtos')) {
                    $this->db->where('idProdutos', $idProduto)->update('produtos', ['qtd_compra' => 0]);
                }
                $this->produtos_model->registrarMovimentacaoEstoque(
                    $idProduto,
                    $tipo,
                    $qtdAbs,
                    $estoqueAnteriorVar,
                    $novoEstoqueVar,
                    $motivoFinal,
                    $usuarioNome,
                    $variacaoId,
                    (string) $varAlvo->nome,
                    'ajuste'
                );

                if ($enviarDevPc) {
                    $this->registrarAvariaEstoqueNoPedidoCompra(
                        $produto,
                        $qtdAbs,
                        $fornecedorAvaria,
                        $motivoFinal,
                        $usuarioNome,
                        $varAlvo
                    );
                }

                $sinal = ($tipo === 'saida') ? '-' : '+';
                $logMsg = ($isAvaria ? 'Registrou avaria no estoque da variação ' : 'Atualizou estoque da variação ')
                    . "{$varAlvo->nome} (ID {$variacaoId}) do produto {$idProduto} ({$sinal}{$qtdAbs}: {$estoqueAnteriorVar} -> {$novoEstoqueVar})";
                if ($motivoFinal !== '') {
                    $logMsg .= " | Motivo: {$motivoFinal}";
                }
                log_info($logMsg);

                $produtoAtualizado = $this->produtos_model->getById($idProduto);
                $estDepoisArq = ($produtoAtualizado && isset($produtoAtualizado->pc_arquivado)) ? (int) $produtoAtualizado->pc_arquivado : 0;
                $desarquivadoAuto = ($estAntesArq === 1 && $estDepoisArq === 0);
                $varsAtualizadas = $this->produtos_model->getVariacoesProduto($idProduto);
                $estTotalNovo = $produtoAtualizado ? (int) ($produtoAtualizado->estoque ?? 0) : $novoEstoqueVar;
                $estMinTotal = $produtoAtualizado ? (int) ($produtoAtualizado->estoqueMinimo ?? 0) : 0;
                $ctrlTotal = $produtoAtualizado && isset($produtoAtualizado->controla_estoque) ? (int) $produtoAtualizado->controla_estoque : 1;
                $bandeira = $this->produtos_model->calcularBandeiraEstoque($estTotalNovo, $estMinTotal, $ctrlTotal);

                if ($isAjax) {
                    if ($isAvaria) {
                        $msg = "Avaria de {$qtdAbs} un. ({$varAlvo->nome}) registrada. Estoque da variação: {$novoEstoqueVar}.";
                        if ($enviarDevPc) {
                            $msg .= ' Enviada para Pedido de Compra -> Devoluções.';
                        }
                    } else {
                        $msg = ($tipo === 'saida' ? "Saída de {$qtdAbs} un. ({$varAlvo->nome}) registrada." : "Entrada de {$qtdAbs} un. ({$varAlvo->nome}) registrada.") . " Estoque da variação: {$novoEstoqueVar}.";
                    }
                    if ($desarquivadoAuto) {
                        $msg .= ' Item desarquivado automaticamente no Pedido de Compra!';
                    }

                    return $this->output->set_content_type('application/json')
                        ->set_output(json_encode([
                            'result' => true,
                            'message' => $msg,
                            'is_avaria' => $isAvaria,
                            'enviou_devolucao_pc' => $enviarDevPc,
                            'url_devolucao_fornecedor' => $enviarDevPc ? site_url('pedido_compra?tab=devolucao') : '',
                            'variacao' => [
                                'id' => $variacaoId,
                                'nome' => (string) $varAlvo->nome,
                                'estoque' => $novoEstoqueVar,
                                'estoqueMinimo' => (int) ($varAlvo->estoqueMinimo ?? 0),
                                'controla_estoque' => 1,
                            ],
                            'produto' => [
                                'id' => $idProduto,
                                'estoque' => $estTotalNovo,
                                'estoqueMinimo' => $estMinTotal,
                                'controla_estoque' => $ctrlTotal,
                                'ativo' => isset($produto->ativo) ? (int) $produto->ativo : 1,
                                'qtd_comprar' => ($delta > 0) ? 0 : (int) ($produto->qtd_compra ?? 0),
                                'pc_arquivado' => $estDepoisArq,
                                'desarquivado_auto' => $desarquivadoAuto,
                                'variacoes' => $this->formatarVariacoesLista($varsAtualizadas),
                                'bandeira' => $bandeira,
                            ],
                            'contadores' => $this->getPedidoCompraContadoresAjax(),
                        ]));
                }

                $this->session->set_flashdata('focus_produto_id', $idProduto);
                $this->session->set_flashdata('success', 'Estoque da variação atualizado com sucesso!');
                if ($returnTo === 'pedido_compra') {
                    redirect(site_url('pedido_compra?focus_id=' . $idProduto));
                }
                redirect(site_url('produtos/gerenciar?focus_id=' . $idProduto));
            }
        } else {
            $estAntesArq = isset($produto->pc_arquivado) ? (int) $produto->pc_arquivado : 0;
            $estoqueAnterior = (int) ($produto->estoque ?? 0);
            $novoEstoque = $estoqueAnterior + $delta;

            $data = [
                'estoque' => $novoEstoque,
            ];
            if ($delta > 0 && $this->db->field_exists('qtd_compra', 'produtos')) {
                $data['qtd_compra'] = 0;
            }

            if ($this->produtos_model->edit('produtos', $data, 'idProdutos', $idProduto) == true) {
                $desarquivadoAuto = $this->produtos_model->desarquivarPedidoCompraSeEstoqueMudou($idProduto);
                $pcArqAtual = $desarquivadoAuto ? 0 : $estAntesArq;
                $this->produtos_model->registrarMovimentacaoEstoque(
                    $idProduto,
                    $tipo,
                    $qtdAbs,
                    $estoqueAnterior,
                    $novoEstoque,
                    $motivoFinal,
                    $usuarioNome,
                    null,
                    null,
                    'ajuste'
                );

                if ($enviarDevPc) {
                    $this->registrarAvariaEstoqueNoPedidoCompra(
                        $produto,
                        $qtdAbs,
                        $fornecedorAvaria,
                        $motivoFinal,
                        $usuarioNome,
                        null
                    );
                }

                $sinal = ($tipo === 'saida') ? '-' : '+';
                $logMsg = ($isAvaria ? 'Registrou avaria no estoque do produto. ID: ' : 'Atualizou estoque de um produto. ID: ')
                    . "{$idProduto} ({$sinal}{$qtdAbs}: {$estoqueAnterior} -> {$novoEstoque})";
                if ($motivoFinal !== '') {
                    $logMsg .= " | Motivo: {$motivoFinal}";
                }
                log_info($logMsg);

                $estMin = (int) ($produto->estoqueMinimo ?? 0);
                $bandeira = $this->produtos_model->calcularBandeiraEstoque($novoEstoque, $estMin, 1);

                if ($isAjax) {
                    if ($isAvaria) {
                        $msg = "Avaria de {$qtdAbs} un. registrada. Estoque atual: {$novoEstoque}.";
                        if ($enviarDevPc) {
                            $msg .= ' Enviada para Pedido de Compra -> Devoluções.';
                        }
                    } else {
                        $msg = ($tipo === 'saida' ? "Saída de {$qtdAbs} un. registrada." : "Entrada de {$qtdAbs} un. registrada.") . " Estoque atual: {$novoEstoque}.";
                    }
                    if ($desarquivadoAuto) {
                        $msg .= ' Item desarquivado automaticamente no Pedido de Compra!';
                    }

                    return $this->output->set_content_type('application/json')
                        ->set_output(json_encode([
                            'result' => true,
                            'message' => $msg,
                            'is_avaria' => $isAvaria,
                            'enviou_devolucao_pc' => $enviarDevPc,
                            'url_devolucao_fornecedor' => $enviarDevPc ? site_url('pedido_compra?tab=devolucao') : '',
                            'produto' => [
                                'id' => $idProduto,
                                'estoque' => $novoEstoque,
                                'estoqueMinimo' => $estMin,
                                'controla_estoque' => 1,
                                'ativo' => isset($produto->ativo) ? (int) $produto->ativo : 1,
                                'qtd_comprar' => ($delta > 0) ? 0 : (int) ($produto->qtd_compra ?? 0),
                                'pc_arquivado' => $pcArqAtual,
                                'desarquivado_auto' => $desarquivadoAuto,
                                'bandeira' => $bandeira,
                            ],
                            'contadores' => $this->getPedidoCompraContadoresAjax(),
                        ]));
                }

                $this->session->set_flashdata('focus_produto_id', $idProduto);
                $this->session->set_flashdata('success', 'Estoque de Produto atualizado com sucesso!');
                if ($returnTo === 'pedido_compra') {
                    redirect(site_url('pedido_compra?focus_id=' . $idProduto));
                }
                redirect(site_url('produtos/gerenciar?focus_id=' . $idProduto));
            }
        }

        if ($isAjax) {
            return $this->output->set_content_type('application/json')->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Erro ao atualizar estoque.']));
        }
        $this->data['custom_error'] = '<div class="alert">Ocorreu um erro.</div>';
    }

    private function registrarAvariaEstoqueNoPedidoCompra($produto, int $qtd, string $fornecedor, string $observacao, string $usuarioNome, $variacao = null): void
    {
        $this->load->model('devolucao_fornecedor_model');
        $custoUnit = round((float) ($produto->precoCompra ?? 0), 2);
        if ($variacao && $variacao->precoCompra !== null && $variacao->precoCompra !== '') {
            $custoUnit = round((float) $variacao->precoCompra, 2);
        }
        $this->devolucao_fornecedor_model->registrarAvaria([
            'origem_tipo' => 'avulsa',
            'produtos_id' => (int) $produto->idProdutos,
            'produto_descricao' => (string) $produto->descricao,
            'variacao_nome' => $variacao ? (string) $variacao->nome : null,
            'fornecedor' => $fornecedor,
            'quantidade' => $qtd,
            'custo_unitario' => $custoUnit,
            'observacao' => $observacao,
            'usuarios_id' => (int) $this->session->userdata('id_admin') ?: null,
            'usuario_nome' => $usuarioNome,
        ]);
    }

    /**
     * Alterna o status Ativo / Inativo de um produto diretamente pela lista (Produtos ou Pedido de Compra).
     */
    public function alternar_ativo()
    {
        $isAjax = $this->isAjaxAction();
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')) {
            if ($isAjax) {
                return $this->output->set_content_type('application/json')->set_status_header(403)
                    ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para editar produtos.']));
            }
            $this->session->set_flashdata('error', 'Você não tem permissão para editar produtos.');
            redirect(base_url());
        }

        $id = (int) $this->getReqParam('id', 0);
        $ativoParam = $this->getReqParam('ativo', null);
        $returnTo = trim((string) $this->getReqParam('return_to', ''));
        $fallbackFocusId = (int) $this->getReqParam('fallback_focus_id', 0);

        $produto = $this->produtos_model->getById($id);
        if (! $produto) {
            if ($isAjax) {
                return $this->output->set_content_type('application/json')->set_status_header(404)
                    ->set_output(json_encode(['result' => false, 'message' => 'Produto não encontrado.']));
            }
            $this->session->set_flashdata('error', 'Produto não encontrado.');
            redirect($returnTo === 'pedido_compra' ? site_url('pedido_compra') : site_url('produtos/gerenciar/'));
        }

        $ativoAtual = isset($produto->ativo) ? (int) $produto->ativo : 1;
        $novoAtivo = ($ativoParam !== null && $ativoParam !== '')
            ? (((int) $ativoParam === 1) ? 1 : 0)
            : ($ativoAtual === 1 ? 0 : 1);

        $this->produtos_model->edit('produtos', ['ativo' => $novoAtivo], 'idProdutos', $id);
        log_info(($novoAtivo === 1 ? 'Ativou' : 'Inativou') . ' um produto. ID: ' . $id);

        $msg = $novoAtivo === 1 ? 'Produto ativado com sucesso!' : 'Produto inativado com sucesso!';

        if ($isAjax) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode([
                    'result' => true,
                    'id' => $id,
                    'ativo' => $novoAtivo,
                    'message' => $msg,
                    'contadores' => $this->getPedidoCompraContadoresAjax(),
                ]));
        }

        $this->session->set_flashdata('focus_produto_id', $id);
        $this->session->set_flashdata('success', $msg);
        if ($returnTo === 'pedido_compra') {
            $urlPc = 'pedido_compra?focus_id=' . $id;
            if ($fallbackFocusId > 0) {
                $urlPc .= '&fallback_focus_id=' . $fallbackFocusId;
            }
            redirect(site_url($urlPc));
        }
        redirect(site_url('produtos/gerenciar?focus_id=' . $id));
    }

    public function pesquisar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) {
            return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
                'result' => [],
                'total' => 0,
                'offset' => 0,
                'limit' => 50,
                'has_more' => false,
            ]));
        }

        $q = trim((string) $this->input->get('q'));
        $categoria = trim((string) $this->input->get('categoria'));
        $somenteInativos = $this->input->get('somente_inativos') == '1';
        $inativos = $this->input->get('inativos') == '1';
        $filtroStatus = $somenteInativos ? 'somente' : $inativos;
        $normOrdem = $this->produtos_model->normalizarOrdenacaoProdutos(
            $this->input->get('ordenar_por') ?: 'id',
            $this->input->get('ordem_dir') ?: ''
        );
        $ordenarPor = $normOrdem['col'];
        $ordemDir = $normOrdem['dir'];

        $limitRaw = $this->input->get('limit');
        $limit = ($limitRaw !== null && $limitRaw !== '') ? max(1, min(200, (int) $limitRaw)) : 50;
        $offset = max(0, (int) $this->input->get('offset'));

        if ($offset === 0) {
            $this->session->set_userdata('filtro_produtos', [
                'pesquisa' => $q,
                'categoria' => $categoria,
                'somente_inativos' => $somenteInativos ? '1' : '0',
                'inativos' => $inativos ? '1' : '0',
                'ordenar_por' => $ordenarPor,
                'ordem_dir' => $ordemDir,
            ]);
        }

        $total = (int) $this->produtos_model->count('produtos', $q, $filtroStatus, $categoria);
        $results = $total > 0
            ? $this->produtos_model->get('produtos', '*', $q, $limit, $offset, false, 'array', $filtroStatus, $categoria, $ordenarPor, $ordemDir)
            : [];
        $idsPesq = [];
        foreach ($results as $rProd) {
            if (isset($rProd->idProdutos)) {
                $idsPesq[] = (int) $rProd->idProdutos;
            }
        }
        $variacoesPorProd = $this->produtos_model->getVariacoesPorProdutos($idsPesq);
        $fotosPorProd = $this->vitrine_model->getFotosPrincipaisPorProdutos($idsPesq);
        $data = [];
        foreach ($results as $r) {
            $ctrlEst = isset($r->controla_estoque) ? (int) $r->controla_estoque : 1;
            $estMin = (int) ($r->estoqueMinimo ?? 0);
            $prodId = (int) $r->idProdutos;
            $varsFormatadas = ((int) ($r->tem_variacoes ?? 0) === 1 && ! empty($variacoesPorProd[$prodId]))
                ? $this->formatarVariacoesLista($variacoesPorProd[$prodId])
                : [];
            $precoCompraFloat = (float) ($r->precoCompra ?? 0);
            $precoVendaFloat = (float) ($r->precoVenda ?? 0);
            $data[] = [
                'id' => $r->idProdutos,
                'codDeBarra' => $r->codDeBarra,
                'descricao' => $r->descricao,
                'descricao_detalhada' => $r->descricao_detalhada ?? '',
                'categoria' => $r->categoria ?? '',
                'unidade' => (string) ($r->unidade ?? ''),
                'estoque' => $r->estoque,
                'estoqueMinimo' => $estMin,
                'precoCompra' => $precoCompraFloat,
                'precoCompraBr' => number_format($precoCompraFloat, 2, ',', '.'),
                'precoVendaNum' => $precoVendaFloat,
                'precoVenda' => number_format($precoVendaFloat, 2, ',', '.'),
                'ativo' => isset($r->ativo) ? (int) $r->ativo : 1,
                'controla_estoque' => $ctrlEst,
                'tem_variacoes' => (! empty($varsFormatadas) && (int) ($r->tem_variacoes ?? 0) === 1) ? 1 : 0,
                'variacoes' => $varsFormatadas,
                'foto_url' => $fotosPorProd[$prodId] ?? '',
                'bandeira' => $this->produtos_model->calcularBandeiraEstoque($r->estoque ?? 0, $estMin, $ctrlEst),
            ];
        }

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
            'result' => $data,
            'total' => $total,
            'offset' => $offset,
            'limit' => $limit,
            'has_more' => ($offset + count($data)) < $total,
            'ordenar_por' => $ordenarPor,
            'ordem_dir' => $ordemDir,
        ]));
    }

    /**
     * Salva preferências de visualização da lista de produtos (card com foto e colunas visíveis).
     */
    public function salvar_preferencias_lista()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Permissão negada.']));
        }

        $uid = (int) $this->session->userdata('id_admin');
        $cardComFoto = (int) $this->input->post('card_com_foto') === 1 ? 1 : 0;
        $modoRaw = strtolower(trim((string) $this->input->post('modo_exibicao')));
        $modoExibicao = $modoRaw === 'cards' ? 'cards' : 'tabela';

        $colunasRaw = $this->input->post('colunas');
        if (is_string($colunasRaw)) {
            $trimmed = trim($colunasRaw);
            if ($trimmed === '') {
                $colunas = [];
            } elseif ($trimmed[0] === '[') {
                $decoded = json_decode($trimmed, true);
                $colunas = is_array($decoded) ? $decoded : [];
            } else {
                $colunas = explode(',', $trimmed);
            }
        } elseif (is_array($colunasRaw)) {
            $colunas = $colunasRaw;
        } else {
            $colunas = [];
        }

        $ordemRaw = $this->input->post('ordem_colunas');
        $ordemColunas = null;
        if (is_string($ordemRaw)) {
            $trimmedOrdem = trim($ordemRaw);
            if ($trimmedOrdem !== '') {
                if ($trimmedOrdem[0] === '[') {
                    $decodedOrdem = json_decode($trimmedOrdem, true);
                    $ordemColunas = is_array($decodedOrdem) ? $decodedOrdem : null;
                } else {
                    $ordemColunas = explode(',', $trimmedOrdem);
                }
            }
        } elseif (is_array($ordemRaw)) {
            $ordemColunas = $ordemRaw;
        }

        $cardMobRaw = $this->input->post('card_com_foto_mobile');
        $cardMobParam = ($cardMobRaw !== null && $cardMobRaw !== '') ? ((int) $cardMobRaw === 1 ? 1 : 0) : null;
        $cardDeskRaw = $this->input->post('card_com_foto_desktop');
        $cardDeskParam = ($cardDeskRaw !== null && $cardDeskRaw !== '') ? ((int) $cardDeskRaw === 1 ? 1 : 0) : null;

        $prefs = $this->produtos_model->salvarPreferenciasListaUsuario($uid, $cardComFoto, $colunas, $modoExibicao, $ordemColunas, $cardMobParam, $cardDeskParam);

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
                'result' => true,
                'preferencias' => $prefs,
            ]));
    }

    /**
     * Retorna em JSON o histórico de vendas de um produto para a sub-aba/modal Histórico.
     */
    /**
     * Busca produtos ativos (expandindo variações) para substituição na troca de item.
     */
    public function buscar_para_troca()
    {
        $perm = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($perm, 'eProduto')
            && ! $this->permission->checkPermission($perm, 'eVenda')
            && ! $this->permission->checkPermission($perm, 'eOs')) {
            return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para buscar produtos para troca.']));
        }

        $q = trim((string) $this->input->get('q'));
        $limpar = static function ($txt): string {
            return trim(html_entity_decode(strip_tags((string) $txt), ENT_QUOTES, 'UTF-8'));
        };
        $itens = [];

        if ($q === '') {
            $hasAtivo = $this->db->field_exists('ativo', 'produtos');
            $hasControla = $this->db->field_exists('controla_estoque', 'produtos');
            $hasVariacoes = $this->db->field_exists('tem_variacoes', 'produtos') && $this->db->table_exists('produtos_variacoes');

            $this->db->select('*')->from('produtos')->where('saida', 1);
            if ($hasAtivo) {
                $this->db->where('ativo', 1);
            }
            $rows = $this->db->order_by('idProdutos', 'DESC')->limit(20)->get()->result_array();
            $ids = array_column($rows, 'idProdutos');
            $varsMap = ($hasVariacoes && ! empty($ids)) ? $this->produtos_model->getVariacoesPorProdutos($ids) : [];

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
                            'variacao_nome' => $limpar($v->nome),
                            'descricao' => $limpar($row['descricao']) . ' - ' . $limpar($v->nome),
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
                        'descricao' => $limpar($row['descricao']),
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
        } else {
            $rawList = $this->produtos_model->buscarParaAutocomplete($q, true) ?: [];
            foreach ($rawList as $r) {
                $est = (int) ($r['estoque'] ?? 0);
                $itens[] = [
                    'id' => (int) ($r['id'] ?? 0),
                    'variacao_id' => (int) ($r['variacao_id'] ?? 0),
                    'variacao_nome' => $limpar($r['variacao_nome'] ?? ''),
                    'descricao' => $limpar($r['value'] ?? ''),
                    'preco' => round((float) ($r['preco'] ?? 0), 2),
                    'preco_compra' => round((float) ($r['preco_compra'] ?? 0), 2),
                    'estoque' => $est,
                    'sempre_em_estoque' => $est >= 999999,
                    'codbar' => (string) ($r['codbar'] ?? ''),
                ];
            }
        }

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode(['result' => true, 'itens' => $itens]));
    }

    public function historico($idProduto = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para visualizar produtos.']));
        }

        $idProduto = (int) $idProduto;
        $produto = $this->produtos_model->getById($idProduto);
        if (! $produto) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Produto não encontrado.']));
        }

        $historico = $this->produtos_model->getHistoricoVendas($idProduto);
        $itens = [];
        $custoDefault = round((float) ($produto->precoCompra ?? 0), 2);
        $variacoesRaw = (! empty($produto->tem_variacoes) && method_exists($this->produtos_model, 'getVariacoesProduto'))
            ? ($this->produtos_model->getVariacoesProduto($idProduto) ?: [])
            : [];
        $variacoesCustoMap = [];
        $variacoesResp = [];
        foreach ($variacoesRaw as $vr) {
            $vid = (int) $vr->id;
            $vCusto = ($vr->precoCompra !== null && $vr->precoCompra !== '') ? round((float) $vr->precoCompra, 2) : $custoDefault;
            $variacoesCustoMap[$vid] = $vCusto;
            $variacoesResp[] = [
                'id' => $vid,
                'nome' => html_entity_decode((string) ($vr->nome ?? ''), ENT_QUOTES, 'UTF-8'),
                'estoque' => (int) ($vr->estoque ?? 0),
                'controla_estoque' => (! isset($vr->controla_estoque) || (int) $vr->controla_estoque === 1) ? 1 : 0,
                'precoCompra' => $vCusto,
                'precoVenda' => round((float) ($vr->precoVenda ?? 0), 2),
            ];
        }

        foreach ($historico as $h) {
            $qtd = (int) $h->quantidade;
            $precoUnit = (float) $h->preco > 0
                ? (float) $h->preco
                : ($qtd > 0 ? round((float) $h->subTotal / $qtd, 2) : (float) $produto->precoVenda);
            $subTotal = (float) $h->subTotal > 0 ? (float) $h->subTotal : round($precoUnit * $qtd, 2);
            $varIdH = (int) ($h->variacao_id ?? 0);
            $custoItemUnit = (isset($h->item_preco_compra) && $h->item_preco_compra !== null && $h->item_preco_compra !== '')
                ? round((float) $h->item_preco_compra, 2)
                : ($varIdH > 0 && isset($variacoesCustoMap[$varIdH]) ? $variacoesCustoMap[$varIdH] : $custoDefault);
            $dataVendaIso = ! empty($h->dataVenda) ? date('Y-m-d', strtotime($h->dataVenda)) : '';
            $dataVendaBr = ! empty($h->dataVenda) ? date('d/m/Y', strtotime($h->dataVenda)) : '-';
            $isCancelada = strtolower((string) $h->status) === 'cancelado';

            $itens[] = [
                'idItens' => (int) $h->idItens,
                'idVendas' => (int) $h->idVendas,
                'urlVenda' => site_url('vendas/visualizar/' . (int) $h->idVendas),
                'urlEditarVenda' => site_url('vendas/editar/' . (int) $h->idVendas),
                'idClientes' => (int) ($h->clientes_id ?? 0),
                'nomeCliente' => $h->nomeCliente ?: 'Consumidor Final',
                'urlCliente' => ! empty($h->clientes_id) ? site_url('clientes/visualizar/' . (int) $h->clientes_id) : '',
                'variacaoNome' => (string) ($h->variacao_nome ?? ''),
                'dataVenda' => $dataVendaBr,
                'dataVendaIso' => $dataVendaIso,
                'quantidade' => $qtd,
                'precoUnit' => round($precoUnit, 2),
                'subTotal' => round($subTotal, 2),
                'custoUnit' => $custoItemUnit,
                'custoItem' => round($custoItemUnit * $qtd, 2),
                'status' => (string) $h->status,
                'faturado' => (int) $h->faturado,
                'valorTotalVenda' => round((float) $h->valorTotal, 2),
                'valorDescontoVenda' => round((float) $h->valor_desconto, 2),
                'despesaValor' => round((float) $h->despesa_valor, 2),
                'despesaPago' => round((float) $h->despesa_pago, 2),
                'despesaPendente' => round((float) $h->despesa_pendente, 2),
                'despesaBaixado' => (int) $h->despesa_baixado,
                'receitaPago' => round((float) $h->receita_pago, 2),
                'receitaPendente' => round((float) $h->receita_pendente, 2),
                'receitaBaixado' => (int) $h->receita_baixado,
                'podeCancelar' => ! $isCancelada && $qtd > 0,
            ];
        }

        $historicoOs = $this->produtos_model->getHistoricoOs($idProduto);
        $itensOs = [];
        foreach ($historicoOs as $hOs) {
            $qtdOs = (int) $hOs->quantidade;
            $precoUnitOs = (float) $hOs->preco > 0
                ? (float) $hOs->preco
                : ($qtdOs > 0 ? round((float) $hOs->subTotal / $qtdOs, 2) : (float) $produto->precoVenda);
            $subTotalOs = (float) $hOs->subTotal > 0 ? (float) $hOs->subTotal : round($precoUnitOs * $qtdOs, 2);
            $varIdOs = (int) ($hOs->variacao_id ?? 0);
            $custoOsUnit = (isset($hOs->item_preco_compra) && $hOs->item_preco_compra !== null && $hOs->item_preco_compra !== '')
                ? round((float) $hOs->item_preco_compra, 2)
                : ($varIdOs > 0 && isset($variacoesCustoMap[$varIdOs]) ? $variacoesCustoMap[$varIdOs] : $custoDefault);
            $dataOsIso = ! empty($hOs->dataInicial) ? date('Y-m-d', strtotime($hOs->dataInicial)) : '';
            $dataOsBr = ! empty($hOs->dataInicial) ? date('d/m/Y', strtotime($hOs->dataInicial)) : '-';
            $isCanceladaOs = strtolower((string) $hOs->status) === 'cancelado';

            $itensOs[] = [
                'idProdutosOs' => (int) $hOs->idProdutos_os,
                'idOs' => (int) $hOs->idOs,
                'urlOs' => site_url('os/visualizar/' . (int) $hOs->idOs),
                'urlEditarOs' => site_url('os/editar/' . (int) $hOs->idOs),
                'idClientes' => (int) ($hOs->clientes_id ?? 0),
                'nomeCliente' => $hOs->nomeCliente ?: 'Consumidor Final',
                'urlCliente' => ! empty($hOs->clientes_id) ? site_url('clientes/visualizar/' . (int) $hOs->clientes_id) : '',
                'variacaoNome' => (string) ($hOs->variacao_nome ?? ''),
                'dataOs' => $dataOsBr,
                'dataOsIso' => $dataOsIso,
                'quantidade' => $qtdOs,
                'precoUnit' => round($precoUnitOs, 2),
                'subTotal' => round($subTotalOs, 2),
                'custoUnit' => $custoOsUnit,
                'custoItem' => round($custoOsUnit * $qtdOs, 2),
                'status' => (string) $hOs->status,
                'faturado' => (int) $hOs->faturado,
                'valorTotalOs' => round((float) $hOs->valorTotal, 2),
                'valorDescontoOs' => round((float) $hOs->valor_desconto_os, 2),
                'despesaValor' => round((float) $hOs->despesa_valor, 2),
                'despesaPago' => round((float) $hOs->despesa_pago, 2),
                'despesaPendente' => round((float) $hOs->despesa_pendente, 2),
                'despesaBaixado' => (int) $hOs->despesa_baixado,
                'receitaPago' => round((float) $hOs->receita_pago, 2),
                'receitaPendente' => round((float) $hOs->receita_pendente, 2),
                'receitaBaixado' => (int) $hOs->receita_baixado,
                'podeCancelar' => ! $isCanceladaOs && $qtdOs > 0,
            ];
        }

        $this->load->model('devolucao_fornecedor_model');

        $movimentacoes = $this->produtos_model->getMovimentacoesEstoque($idProduto);
        $timeline = $this->montarHistoricoUnificado($produto, $historico, $historicoOs, $movimentacoes);

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
            'result' => true,
            'produto' => [
                'idProdutos' => (int) $produto->idProdutos,
                'descricao' => (string) $produto->descricao,
                'codDeBarra' => (string) ($produto->codDeBarra ?? ''),
                'estoque' => (int) $produto->estoque,
                'controla_estoque' => isset($produto->controla_estoque) ? (int) $produto->controla_estoque : 1,
                'precoCompra' => $custoDefault,
                'precoVenda' => round((float) ($produto->precoVenda ?? 0), 2),
            ],
            'itens' => $itens,
            'itens_os' => $itensOs,
            'variacoes' => $variacoesResp,
            'movimentacoes' => $movimentacoes,
            'timeline' => $timeline,
            'fornecedores_sugestoes' => $this->devolucao_fornecedor_model->listarSugestoesFornecedores(),
        ]));
    }

    /**
     * Unifica vendas, O.S., ajustes manuais e alterações de cadastro em uma única lista cronológica.
     */
    private function montarHistoricoUnificado($produto, array $historicoVendas, array $historicoOs, array $movimentacoes)
    {
        $timeline = [];
        $precoVendaPadrao = (float) ($produto->precoVenda ?? 0);

        foreach ($historicoVendas as $idx => $h) {
            $qtd = (int) ($h->quantidade ?? 0);
            $precoUnit = (float) ($h->preco ?? 0) > 0
                ? (float) $h->preco
                : ($qtd > 0 ? round((float) ($h->subTotal ?? 0) / $qtd, 2) : $precoVendaPadrao);
            $subTotal = (float) ($h->subTotal ?? 0) > 0 ? (float) $h->subTotal : round($precoUnit * $qtd, 2);

            $criadoEm = trim((string) ($h->criado_em ?? ''));
            $temHora = $criadoEm !== '' && strpos($criadoEm, '0000-00-00') === false && strtotime($criadoEm) !== false;
            $dataDocRaw = trim((string) ($h->dataVenda ?? ''));
            $dataDocIso = ($dataDocRaw !== '' && strpos($dataDocRaw, '0000-00-00') === false && strtotime($dataDocRaw) !== false)
                ? date('Y-m-d', strtotime($dataDocRaw))
                : '';

            $sortTs = $temHora
                ? (int) strtotime($criadoEm)
                : ($dataDocIso !== '' ? (int) strtotime($dataDocIso . ' 00:00:00') : 0);
            $dataHoraBr = $temHora
                ? date('d/m/Y H:i', $sortTs)
                : ($dataDocIso !== '' ? date('d/m/Y', $sortTs) : '-');
            $dataDocBr = '';
            if ($dataDocIso !== '' && $temHora && date('Y-m-d', $sortTs) !== $dataDocIso) {
                $dataDocBr = date('d/m/Y', strtotime($dataDocIso));
            }

            $isCancelada = strtolower((string) ($h->status ?? '')) === 'cancelado';
            $clienteNome = trim((string) ($h->nomeCliente ?? ''));
            if ($clienteNome === '') {
                $clienteNome = 'Consumidor Final';
            }

            $timeline[] = [
                'origem' => 'venda',
                'origem_label' => 'Venda',
                'tipo' => 'saida',
                'quantidade' => $qtd,
                'estoque_anterior' => null,
                'estoque_novo' => null,
                'data_hora' => $dataHoraBr,
                'data_doc' => $dataDocBr,
                'data_iso' => $sortTs > 0 ? date('Y-m-d', $sortTs) : '',
                'doc_id' => (int) ($h->idVendas ?? 0),
                'doc_url' => site_url('vendas/visualizar/' . (int) ($h->idVendas ?? 0)),
                'doc_label' => 'Venda #' . (int) ($h->idVendas ?? 0),
                'cliente_nome' => $clienteNome,
                'cliente_url' => ! empty($h->clientes_id) ? site_url('clientes/visualizar/' . (int) $h->clientes_id) : '',
                'variacao_nome' => (string) ($h->variacao_nome ?? ''),
                'motivo' => '',
                'referencia' => '',
                'status' => (string) ($h->status ?? ''),
                'faturado' => (int) ($h->faturado ?? 0),
                'preco_unit' => round($precoUnit, 2),
                'subtotal' => round($subTotal, 2),
                'usuario' => (string) ($h->usuario_nome ?? ''),
                'pode_cancelar' => ! $isCancelada && $qtd > 0,
                'cancel_origem' => 'venda',
                'cancel_idx' => (int) $idx,
                'sort_ts' => $sortTs,
                'sort_bucket' => 1,
                'sort_seq' => (int) ($h->idItens ?? 0),
            ];
        }

        foreach ($historicoOs as $idxOs => $hOs) {
            $qtdOs = (int) ($hOs->quantidade ?? 0);
            $precoUnitOs = (float) ($hOs->preco ?? 0) > 0
                ? (float) $hOs->preco
                : ($qtdOs > 0 ? round((float) ($hOs->subTotal ?? 0) / $qtdOs, 2) : $precoVendaPadrao);
            $subTotalOs = (float) ($hOs->subTotal ?? 0) > 0 ? (float) $hOs->subTotal : round($precoUnitOs * $qtdOs, 2);

            $criadoEmOs = trim((string) ($hOs->criado_em ?? ''));
            $temHoraOs = $criadoEmOs !== '' && strpos($criadoEmOs, '0000-00-00') === false && strtotime($criadoEmOs) !== false;
            $dataDocRawOs = trim((string) ($hOs->dataInicial ?? ''));
            $dataDocIsoOs = ($dataDocRawOs !== '' && strpos($dataDocRawOs, '0000-00-00') === false && strtotime($dataDocRawOs) !== false)
                ? date('Y-m-d', strtotime($dataDocRawOs))
                : '';

            $sortTsOs = $temHoraOs
                ? (int) strtotime($criadoEmOs)
                : ($dataDocIsoOs !== '' ? (int) strtotime($dataDocIsoOs . ' 00:00:00') : 0);
            $dataHoraBrOs = $temHoraOs
                ? date('d/m/Y H:i', $sortTsOs)
                : ($dataDocIsoOs !== '' ? date('d/m/Y', $sortTsOs) : '-');
            $dataDocBrOs = '';
            if ($dataDocIsoOs !== '' && $temHoraOs && date('Y-m-d', $sortTsOs) !== $dataDocIsoOs) {
                $dataDocBrOs = date('d/m/Y', strtotime($dataDocIsoOs));
            }

            $isCanceladaOs = strtolower((string) ($hOs->status ?? '')) === 'cancelado';
            $clienteNomeOs = trim((string) ($hOs->nomeCliente ?? ''));
            if ($clienteNomeOs === '') {
                $clienteNomeOs = 'Consumidor Final';
            }

            $timeline[] = [
                'origem' => 'os',
                'origem_label' => 'O.S.',
                'tipo' => 'saida',
                'quantidade' => $qtdOs,
                'estoque_anterior' => null,
                'estoque_novo' => null,
                'data_hora' => $dataHoraBrOs,
                'data_doc' => $dataDocBrOs,
                'data_iso' => $sortTsOs > 0 ? date('Y-m-d', $sortTsOs) : '',
                'doc_id' => (int) ($hOs->idOs ?? 0),
                'doc_url' => site_url('os/visualizar/' . (int) ($hOs->idOs ?? 0)),
                'doc_label' => 'O.S. #' . (int) ($hOs->idOs ?? 0),
                'cliente_nome' => $clienteNomeOs,
                'cliente_url' => ! empty($hOs->clientes_id) ? site_url('clientes/visualizar/' . (int) $hOs->clientes_id) : '',
                'variacao_nome' => (string) ($hOs->variacao_nome ?? ''),
                'motivo' => '',
                'referencia' => '',
                'status' => (string) ($hOs->status ?? ''),
                'faturado' => (int) ($hOs->faturado ?? 0),
                'preco_unit' => round($precoUnitOs, 2),
                'subtotal' => round($subTotalOs, 2),
                'usuario' => (string) ($hOs->usuario_nome ?? ''),
                'pode_cancelar' => ! $isCanceladaOs && $qtdOs > 0,
                'cancel_origem' => 'os',
                'cancel_idx' => (int) $idxOs,
                'sort_ts' => $sortTsOs,
                'sort_bucket' => 1,
                'sort_seq' => (int) ($hOs->idProdutos_os ?? 0),
            ];
        }

        $labelsOrigem = [
            'venda' => 'Venda',
            'os' => 'O.S.',
            'cadastro' => 'Cadastro',
            'ajuste' => 'Ajuste',
        ];
        foreach ($movimentacoes as $m) {
            $orig = strtolower(trim((string) ($m->origem ?? 'ajuste')));
            if (! isset($labelsOrigem[$orig])) {
                $orig = 'ajuste';
            }
            $createdRaw = trim((string) ($m->created_at ?? ''));
            $sortTsMov = ($createdRaw !== '' && strpos($createdRaw, '0000-00-00') === false && strtotime($createdRaw) !== false)
                ? (int) strtotime($createdRaw)
                : 0;
            $docIdMov = ! empty($m->origem_id) ? (int) $m->origem_id : 0;
            $docUrlMov = '';
            $docLabelMov = '';
            if ($orig === 'venda' && $docIdMov > 0) {
                $docUrlMov = site_url('vendas/visualizar/' . $docIdMov);
                $docLabelMov = 'Venda #' . $docIdMov;
            } elseif ($orig === 'os' && $docIdMov > 0) {
                $docUrlMov = site_url('os/visualizar/' . $docIdMov);
                $docLabelMov = 'O.S. #' . $docIdMov;
            }

            $refMov = trim((string) ($m->referencia ?? ''));
            if ($orig === 'cadastro' && strcasecmp($refMov, trim((string) ($produto->descricao ?? ''))) === 0) {
                $refMov = '';
            }
            $motivoMov = trim((string) ($m->motivo ?? ''));
            if ($docLabelMov !== '' && $motivoMov !== '') {
                $motivoMov = trim((string) preg_replace('/\s+(?:da|de)\s+(?:Venda|O\.S\.)\s+#\d+$/i', '', $motivoMov));
            }

            $timeline[] = [
                'origem' => $orig,
                'origem_label' => $labelsOrigem[$orig],
                'tipo' => ((string) ($m->tipo ?? 'entrada') === 'saida') ? 'saida' : 'entrada',
                'quantidade' => (int) ($m->quantidade ?? 0),
                'estoque_anterior' => (int) ($m->estoque_anterior ?? 0),
                'estoque_novo' => (int) ($m->estoque_novo ?? 0),
                'data_hora' => $sortTsMov > 0 ? date('d/m/Y H:i', $sortTsMov) : '-',
                'data_doc' => '',
                'data_iso' => $sortTsMov > 0 ? date('Y-m-d', $sortTsMov) : '',
                'doc_id' => $docIdMov,
                'doc_url' => $docUrlMov,
                'doc_label' => $docLabelMov,
                'cliente_nome' => '',
                'cliente_url' => '',
                'variacao_nome' => (string) ($m->variacao_nome ?? ''),
                'motivo' => $motivoMov,
                'referencia' => $refMov,
                'status' => '',
                'faturado' => 0,
                'preco_unit' => null,
                'subtotal' => null,
                'usuario' => (string) ($m->usuario ?? ''),
                'pode_cancelar' => false,
                'cancel_origem' => '',
                'cancel_idx' => -1,
                'sort_ts' => $sortTsMov,
                'sort_bucket' => 2,
                'sort_seq' => (int) ($m->id ?? 0),
            ];
        }

        usort($timeline, static function ($a, $b) {
            if ($a['sort_ts'] !== $b['sort_ts']) {
                return $b['sort_ts'] <=> $a['sort_ts'];
            }
            if ($a['sort_bucket'] !== $b['sort_bucket']) {
                return $b['sort_bucket'] <=> $a['sort_bucket'];
            }

            return $b['sort_seq'] <=> $a['sort_seq'];
        });

        return $timeline;
    }

    /**
     * Retorna os dados detalhados de um item vendido, da venda, do cliente e seus débitos em aberto
     * para preenchimento do modal de cancelamento (devolução ou avaria).
     */
    public function resumo_cancelamento_item($idItens = null)
    {
        if ((! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda'))
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarVenda')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para cancelar itens de venda.']));
        }

        $idItens = (int) $idItens;
        if ($idItens <= 0) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Item inválido.']));
        }

        $item = $this->db->where('idItens', $idItens)->limit(1)->get('itens_de_vendas')->row();
        if (! $item) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Item da venda não encontrado.']));
        }

        $this->load->model('vendas_model');
        $this->load->model('cliente_saldo_model');
        $this->load->model('devolucao_fornecedor_model');
        $this->cliente_saldo_model->ensureSchema();
        $this->devolucao_fornecedor_model->ensureSchema();

        $venda = $this->vendas_model->getById($item->vendas_id);
        $produto = $this->produtos_model->getById((int) $item->produtos_id);
        if (! $venda || ! $produto) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Venda ou produto associado não encontrado.']));
        }

        $idVendas = (int) $venda->idVendas;
        $receitas = $this->produtos_model->getLancamentosReceitaVenda($idVendas, $venda->lancamentos_id ?? null);
        $despesas = $this->produtos_model->getLancamentosDespesaVenda($idVendas);
        $resumoLanc = $this->produtos_model->getResumoLancamentosVenda($idVendas, $venda->lancamentos_id ?? null);

        $idsLancVenda = [];
        foreach (array_merge($receitas, $despesas) as $l) {
            $idsLancVenda[] = (int) $l->idLancamentos;
        }

        $clienteId = (int) ($venda->clientes_id ?? 0);
        $clienteNome = trim(html_entity_decode(strip_tags((string) ($venda->nomeCliente ?? 'Consumidor Final')), ENT_QUOTES, 'UTF-8')) ?: 'Consumidor Final';
        $isConsumidorFinal = mb_strtolower($clienteNome, 'UTF-8') === 'consumidor final';
        $saldoCliente = $clienteId > 0 ? $this->cliente_saldo_model->getSaldo($clienteId) : 0.0;
        $debitosRaw = $clienteId > 0 ? $this->cliente_saldo_model->getDebitosAbertosCliente($clienteId, $idsLancVenda) : [];

        $debitos = [];
        $totalDebitos = 0.0;
        foreach ($debitosRaw as $deb) {
            $totalDebitos += (float) $deb['valor'];
            $debitos[] = [
                'id' => (int) $deb['id'],
                'descricao' => $deb['descricao'],
                'vencimento' => $deb['vencimento'],
                'valor' => round((float) $deb['valor'], 2),
            ];
        }
        $totalDebitos = round($totalDebitos, 2);

        $qtd = (float) ($item->quantidade ?: 1);
        $precoUnit = (float) $item->preco > 0
            ? (float) $item->preco
            : ($qtd > 0 ? round((float) $item->subTotal / $qtd, 2) : (float) ($produto->precoVenda ?? 0));
        $subTotal = item_valor_liquido($item);
        $custoUnit = (isset($item->preco_compra) && $item->preco_compra !== null && $item->preco_compra !== '')
            ? round((float) $item->preco_compra, 2)
            : round((float) ($produto->precoCompra ?? 0), 2);
        $varIdResumo = (int) ($item->variacao_id ?? 0);
        $varControlaEstoque = (! isset($produto->controla_estoque) || (int) $produto->controla_estoque === 1) ? 1 : 0;
        if ($varIdResumo > 0) {
            $varObjResumo = $this->produtos_model->getVariacaoById($varIdResumo);
            if ($varObjResumo) {
                if ((! isset($item->preco_compra) || $item->preco_compra === null || $item->preco_compra === '') && $varObjResumo->precoCompra !== null && $varObjResumo->precoCompra !== '') {
                    $custoUnit = round((float) $varObjResumo->precoCompra, 2);
                }
                if (isset($varObjResumo->controla_estoque)) {
                    $varControlaEstoque = (int) $varObjResumo->controla_estoque === 1 ? 1 : 0;
                }
            }
        }

        $itensVenda = $this->vendas_model->getProdutos($idVendas) ?: [];
        $brutoVendaAtual = 0.0;
        foreach ($itensVenda as $iv) {
            $brutoVendaAtual += item_valor_liquido($iv);
        }
        $brutoVendaAtual = round($brutoVendaAtual, 2);

        $this->load->model('devolucao_fornecedor_model');

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
            'result' => true,
            'tipo_origem' => 'venda',
            'fornecedores_sugestoes' => $this->devolucao_fornecedor_model->listarSugestoesFornecedores(),
            'item' => [
                'idItens' => (int) $item->idItens,
                'produtos_id' => (int) $produto->idProdutos,
                'descricao' => html_entity_decode((string) $produto->descricao, ENT_QUOTES, 'UTF-8'),
                'controla_estoque' => (! isset($produto->controla_estoque) || (int) $produto->controla_estoque === 1) ? 1 : 0,
                'variacao_id' => $varIdResumo,
                'variacao_controla_estoque' => $varControlaEstoque,
                'quantidade' => $qtd,
                'precoUnit' => round($precoUnit, 2),
                'desconto' => round((float) ($item->desconto ?? 0), 2),
                'tipo_desconto' => (($item->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real',
                'subTotal' => round($subTotal, 2),
                'custoUnit' => $custoUnit,
                'variacaoNome' => html_entity_decode((string) ($item->variacao_nome ?? ''), ENT_QUOTES, 'UTF-8'),
            ],
            'venda' => [
                'idVendas' => $idVendas,
                'dataVenda' => ! empty($venda->dataVenda) ? date('d/m/Y', strtotime($venda->dataVenda)) : '-',
                'status' => (string) $venda->status,
                'faturado' => (int) $venda->faturado,
                'valorTotal' => $brutoVendaAtual,
                'desconto' => round((float) ($venda->desconto ?? 0), 2),
                'tipo_desconto' => (($venda->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real',
                'valor_desconto' => round((float) ($venda->valor_desconto ?? 0), 2),
                'receita_pago' => (float) $resumoLanc['receita_pago'],
                'receita_pendente' => (float) $resumoLanc['receita_pendente'],
                'despesa_total' => (float) $resumoLanc['despesa_total'],
                'despesa_pago' => (float) $resumoLanc['despesa_pago'],
                'despesa_pendente' => (float) $resumoLanc['despesa_pendente'],
                'despesa_baixado' => (int) $resumoLanc['despesa_baixado'],
            ],
            'cliente' => [
                'id' => $clienteId,
                'nome' => $clienteNome,
                'url' => $clienteId > 0 ? site_url('clientes/visualizar/' . $clienteId) : '',
                'is_consumidor_final' => $isConsumidorFinal,
                'saldo_credito' => $saldoCliente,
                'debitos_abertos' => $debitos,
                'total_debitos' => $totalDebitos,
            ],
        ]));
    }

    /**
     * Retorna os dados detalhados de um item lançado em Ordem de Serviço para devolução ou avaria.
     */
    public function resumo_cancelamento_item_os($idProdutosOs = null)
    {
        if ((! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs'))
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarOs')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para cancelar itens de Ordem de Serviço.']));
        }

        $idProdutosOs = (int) $idProdutosOs;
        if ($idProdutosOs <= 0) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Item da O.S. inválido.']));
        }

        $item = $this->db->where('idProdutos_os', $idProdutosOs)->limit(1)->get('produtos_os')->row();
        if (! $item) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Item da O.S. não encontrado.']));
        }

        $this->load->model('os_model');
        $this->load->model('cliente_saldo_model');
        $this->load->model('devolucao_fornecedor_model');
        $this->cliente_saldo_model->ensureSchema();

        $os = $this->os_model->getById($item->os_id);
        $produto = $this->produtos_model->getById((int) $item->produtos_id);
        if (! $os || ! $produto) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Ordem de Serviço ou produto não encontrado.']));
        }

        $idOs = (int) $os->idOs;
        $receitas = $this->produtos_model->getLancamentosReceitaOs($idOs, $os->lancamento ?? null);
        $despesas = $this->produtos_model->getLancamentosDespesaProdutosOs($idOs);
        $resumoLanc = $this->produtos_model->getResumoLancamentosOs($idOs, $os->lancamento ?? null);

        $idsLancOs = [];
        foreach (array_merge($receitas, $despesas) as $l) {
            $idsLancOs[] = (int) $l->idLancamentos;
        }

        $clienteId = (int) ($os->clientes_id ?? 0);
        $clienteNome = trim(html_entity_decode(strip_tags((string) ($os->nomeCliente ?? 'Consumidor Final')), ENT_QUOTES, 'UTF-8')) ?: 'Consumidor Final';
        $isConsumidorFinal = mb_strtolower($clienteNome, 'UTF-8') === 'consumidor final';
        $saldoCliente = $clienteId > 0 ? $this->cliente_saldo_model->getSaldo($clienteId) : 0.0;
        $debitosRaw = $clienteId > 0 ? $this->cliente_saldo_model->getDebitosAbertosCliente($clienteId, $idsLancOs) : [];

        $debitos = [];
        $totalDebitos = 0.0;
        foreach ($debitosRaw as $deb) {
            $totalDebitos += (float) $deb['valor'];
            $debitos[] = [
                'id' => (int) $deb['id'],
                'descricao' => $deb['descricao'],
                'vencimento' => $deb['vencimento'],
                'valor' => round((float) $deb['valor'], 2),
            ];
        }
        $totalDebitos = round($totalDebitos, 2);

        $qtd = (float) ($item->quantidade ?: 1);
        $precoUnit = (float) $item->preco > 0
            ? (float) $item->preco
            : ($qtd > 0 ? round((float) $item->subTotal / $qtd, 2) : (float) ($produto->precoVenda ?? 0));
        $subTotal = item_valor_liquido($item);
        $custoUnit = (isset($item->preco_compra) && $item->preco_compra !== null && $item->preco_compra !== '')
            ? round((float) $item->preco_compra, 2)
            : round((float) ($produto->precoCompra ?? 0), 2);
        $varIdResumoOs = (int) ($item->variacao_id ?? 0);
        $varControlaEstoqueOs = (! isset($produto->controla_estoque) || (int) $produto->controla_estoque === 1) ? 1 : 0;
        if ($varIdResumoOs > 0) {
            $varObjResumoOs = $this->produtos_model->getVariacaoById($varIdResumoOs);
            if ($varObjResumoOs) {
                if ((! isset($item->preco_compra) || $item->preco_compra === null || $item->preco_compra === '') && $varObjResumoOs->precoCompra !== null && $varObjResumoOs->precoCompra !== '') {
                    $custoUnit = round((float) $varObjResumoOs->precoCompra, 2);
                }
                if (isset($varObjResumoOs->controla_estoque)) {
                    $varControlaEstoqueOs = (int) $varObjResumoOs->controla_estoque === 1 ? 1 : 0;
                }
            }
        }

        $prodsOs = $this->os_model->getProdutos($idOs) ?: [];
        $servsOs = $this->os_model->getServicos($idOs) ?: [];
        $brutoOsAtual = 0.0;
        foreach ($prodsOs as $po) {
            $brutoOsAtual += item_valor_liquido($po);
        }
        foreach ($servsOs as $so) {
            $brutoOsAtual += item_valor_liquido($so);
        }
        $brutoOsAtual = round($brutoOsAtual, 2);

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
            'result' => true,
            'tipo_origem' => 'os',
            'fornecedores_sugestoes' => $this->devolucao_fornecedor_model->listarSugestoesFornecedores(),
            'item' => [
                'idItens' => (int) $item->idProdutos_os,
                'produtos_id' => (int) $produto->idProdutos,
                'descricao' => html_entity_decode((string) $produto->descricao, ENT_QUOTES, 'UTF-8'),
                'controla_estoque' => (! isset($produto->controla_estoque) || (int) $produto->controla_estoque === 1) ? 1 : 0,
                'variacao_id' => $varIdResumoOs,
                'variacao_controla_estoque' => $varControlaEstoqueOs,
                'quantidade' => $qtd,
                'precoUnit' => round($precoUnit, 2),
                'desconto' => round((float) ($item->desconto ?? 0), 2),
                'tipo_desconto' => (($item->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real',
                'subTotal' => round($subTotal, 2),
                'custoUnit' => $custoUnit,
                'variacaoNome' => html_entity_decode((string) ($item->variacao_nome ?? ''), ENT_QUOTES, 'UTF-8'),
            ],
            'venda' => [
                'idVendas' => $idOs,
                'idOs' => $idOs,
                'dataVenda' => ! empty($os->dataInicial) ? date('d/m/Y', strtotime($os->dataInicial)) : '-',
                'status' => (string) $os->status,
                'faturado' => (int) $os->faturado,
                'valorTotal' => $brutoOsAtual,
                'desconto' => round((float) ($os->desconto ?? 0), 2),
                'tipo_desconto' => (($os->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real',
                'valor_desconto' => round((float) ($os->valor_desconto ?? 0), 2),
                'receita_pago' => (float) $resumoLanc['receita_pago'],
                'receita_pendente' => (float) $resumoLanc['receita_pendente'],
                'despesa_total' => (float) $resumoLanc['despesa_total'],
                'despesa_pago' => (float) $resumoLanc['despesa_pago'],
                'despesa_pendente' => (float) $resumoLanc['despesa_pendente'],
                'despesa_baixado' => (int) $resumoLanc['despesa_baixado'],
            ],
            'cliente' => [
                'id' => $clienteId,
                'nome' => $clienteNome,
                'url' => $clienteId > 0 ? site_url('clientes/visualizar/' . $clienteId) : '',
                'is_consumidor_final' => $isConsumidorFinal,
                'saldo_credito' => $saldoCliente,
                'debitos_abertos' => $debitos,
                'total_debitos' => $totalDebitos,
            ],
        ]));
    }

    /**
     * Cancela total ou parcialmente um item vendido a partir do Histórico do produto (devolução ou avaria),
     * atualiza a venda/nota, receitas, despesas de custo e aplica o destino financeiro escolhido ao cliente.
     */
    public function cancelar_item_venda()
    {
        if ((! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eVenda'))
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarVenda')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para cancelar itens de venda.']));
        }

        $idItens = (int) $this->input->post('idItens');
        $idProdutos = (int) $this->input->post('idProdutos');
        $qtdCancelar = item_parse_decimal($this->input->post('quantidade_cancelar')) ?? (float) $this->input->post('quantidade_cancelar');
        $motivoRaw = strtolower(trim((string) $this->input->post('motivo')));
        $retornarPost = (int) $this->input->post('retornar_estoque') === 1;
        $motivo = in_array($motivoRaw, ['avaria', 'devolucao', 'troca'], true)
            ? $motivoRaw
            : ($retornarPost ? 'devolucao' : 'avaria');
        $retornarEstoque = ($motivo === 'devolucao') && ($motivoRaw !== '' ? ($this->input->post('retornar_estoque') === null || $retornarPost) : $retornarPost);
        $enviarDevPost = $this->input->post('enviar_devolucao_pc');
        $enviarDevolucaoPc = ($enviarDevPost === null)
            ? ($motivo === 'avaria')
            : ((int) $enviarDevPost === 1);

        $destinoFinRaw = strtolower(trim((string) $this->input->post('destino_financeiro')));
        $sobraDestinoRaw = strtolower(trim((string) $this->input->post('sobra_destino')));
        $sobraDestino = $sobraDestinoRaw === 'devolucao' ? 'devolucao' : 'credito';
        $debitoIdsPost = (array) $this->input->post('debito_ids');
        $observacao = mb_substr(trim(strip_tags((string) $this->input->post('observacao'))), 0, 255);
        $fornecedor = ($enviarDevolucaoPc || $motivo === 'avaria' || $motivo === 'troca')
            ? mb_substr(trim(html_entity_decode(strip_tags((string) $this->input->post('fornecedor')), ENT_QUOTES, 'UTF-8')), 0, 160)
            : '';

        if ($idItens <= 0 || $idProdutos <= 0) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Item ou produto inválido.']));
        }

        $item = $this->db->where('idItens', $idItens)->limit(1)->get('itens_de_vendas')->row();
        if (! $item || (int) $item->produtos_id !== $idProdutos) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Item da venda não encontrado.']));
        }

        $this->load->model('vendas_model');
        $this->load->model('cliente_saldo_model');
        $this->load->model('devolucao_fornecedor_model');
        $this->cliente_saldo_model->ensureSchema();
        $this->devolucao_fornecedor_model->ensureSchema();

        $venda = $this->vendas_model->getById($item->vendas_id);
        if (! $venda) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Venda associada não encontrada.']));
        }

        if (strtolower((string) $venda->status) === 'cancelado') {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Esta venda já se encontra cancelada.']));
        }

        $produto = $this->produtos_model->getById($idProdutos);
        if (! $produto) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Produto não encontrado.']));
        }

        $qtdAtual = (float) ($item->quantidade ?: 0);
        if ($qtdCancelar <= 0 || $qtdCancelar > $qtdAtual + 0.0001) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Quantidade a cancelar inválida.']));
        }
        $qtdCancelar = round(min($qtdAtual, $qtdCancelar), 2);

        $idVendas = (int) $venda->idVendas;
        $clienteId = (int) ($venda->clientes_id ?? 0);
        $usuarioId = (int) $this->session->userdata('id_admin') ?: null;
        $dataVendaOriginal = (! empty($venda->dataVenda) && $venda->dataVenda !== '0000-00-00')
            ? date('Y-m-d', strtotime($venda->dataVenda))
            : date('Y-m-d');
        $estavaFaturada = (int) $venda->faturado === 1;

        $receitasAntes = $this->produtos_model->getLancamentosReceitaVenda($idVendas, $venda->lancamentos_id ?? null);
        $valorPagoAntes = 0.0;
        $idsReceitasVenda = [];
        foreach ($receitasAntes as $ra) {
            $idsReceitasVenda[] = (int) $ra->idLancamentos;
            if ((int) $ra->baixado === 1) {
                $valorPagoAntes += $this->produtos_model->calcularLiquidoLancamento($ra);
            }
        }
        $valorPagoAntes = round($valorPagoAntes, 2);

        $precoUnit = (float) $item->preco > 0
            ? (float) $item->preco
            : ($qtdAtual > 0 ? round((float) $item->subTotal / $qtdAtual, 2) : (float) $produto->precoVenda);
        $subTotalAntes = item_valor_liquido($item);
        $custoUnitItem = (isset($item->preco_compra) && $item->preco_compra !== null && $item->preco_compra !== '')
            ? round((float) $item->preco_compra, 2)
            : round((float) ($produto->precoCompra ?? 0), 2);
        if ((int) ($item->variacao_id ?? 0) > 0 && (! isset($item->preco_compra) || $item->preco_compra === null || $item->preco_compra === '')) {
            $varObj = $this->produtos_model->getVariacaoById((int) $item->variacao_id);
            if ($varObj && $varObj->precoCompra !== null && $varObj->precoCompra !== '') {
                $custoUnitItem = round((float) $varObj->precoCompra, 2);
            }
        }
        $custoCancelado = round($custoUnitItem * $qtdCancelar, 2);

        if ($motivo === 'troca') {
            $trocaOpts = $this->extrairOpcoesTrocaPost($debitoIdsPost, $sobraDestino, $destinoFinRaw);
            $respTroca = $this->processarTrocaItemDocumento(
                'venda',
                $idVendas,
                $venda,
                $item,
                $produto,
                $qtdCancelar,
                $qtdAtual,
                $precoUnit,
                $subTotalAntes,
                $custoUnitItem,
                $custoCancelado,
                $dataVendaOriginal,
                $estavaFaturada,
                $clienteId,
                $usuarioId,
                $enviarDevolucaoPc,
                $fornecedor,
                $observacao,
                $trocaOpts
            );

            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
                ->set_status_header($respTroca['status'])
                ->set_output(json_encode($respTroca['body']));
        }

        $this->db->trans_start();

        // 1. Atualiza ou remove o item em itens_de_vendas (preservando desconto proporcional por item)
        $novaQtdItem = round($qtdAtual - $qtdCancelar, 2);
        if ($novaQtdItem > 0.0001) {
            $brutoNovoItem = round($novaQtdItem * $precoUnit, 2);
            $tipoDescItem = (($item->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real';
            $descItemAtual = (float) ($item->desconto ?? 0);
            $descNovoInput = $tipoDescItem === 'porcento'
                ? $descItemAtual
                : round($descItemAtual * ($novaQtdItem / max(0.01, $qtdAtual)), 2);
            [$descCalcItem] = item_calcular_desconto($brutoNovoItem, $tipoDescItem, (string) $descNovoInput);
            $novoSubItem = $descCalcItem['subTotal'];
            $valorCanceladoItem = round(max(0.0, $subTotalAntes - $novoSubItem), 2);

            $this->db->where('idItens', $idItens)->update('itens_de_vendas', [
                'quantidade' => $novaQtdItem,
                'desconto' => $descCalcItem['desconto'],
                'tipo_desconto' => $descCalcItem['tipo_desconto'],
                'subTotal' => $novoSubItem,
            ]);
        } else {
            $valorCanceladoItem = round($subTotalAntes, 2);
            $this->db->where('idItens', $idItens)->delete('itens_de_vendas');
        }
        $valorUnitarioEfetivo = $qtdCancelar > 0 ? round($valorCanceladoItem / $qtdCancelar, 2) : round($precoUnit, 2);

        // 2. Retorno opcional ao estoque (somente em devolução; avaria não retorna ao estoque)
        if ($retornarEstoque) {
            $varIdCancel = isset($item->variacao_id) ? (int) $item->variacao_id : 0;
            $estAntesDev = $this->produtos_model->getEstoqueAtualItem($idProdutos, $varIdCancel);
            $this->produtos_model->updateEstoque($idProdutos, $qtdCancelar, '+', $varIdCancel);
            $estDepoisDev = $this->produtos_model->getEstoqueAtualItem($idProdutos, $varIdCancel);
            $nomeCliVenda = trim((string) ($venda->nomeCliente ?? ''));
            if ($nomeCliVenda === '' && $clienteId > 0) {
                $cliRow = $this->db->select('nomeCliente')->where('idClientes', $clienteId)->limit(1)->get('clientes')->row();
                $nomeCliVenda = $cliRow ? trim((string) ($cliRow->nomeCliente ?? '')) : '';
            }
            $this->produtos_model->registrarMovimentacaoEstoque(
                $idProdutos,
                'entrada',
                (int) round((float) $qtdCancelar),
                $estAntesDev,
                $estDepoisDev,
                'Devolução de item',
                (string) ($this->session->userdata('nome_admin') ?: ''),
                $varIdCancel ?: null,
                $item->variacao_nome ?? null,
                'venda',
                $idVendas,
                $nomeCliVenda !== '' ? $nomeCliVenda : 'Consumidor Final'
            );
            log_info('ESTOQUE: Produto id ' . $idProdutos . ($varIdCancel > 0 ? ' (variação ' . $varIdCancel . ')' : '') . ' voltou ao estoque (+' . $qtdCancelar . ') por devolução na Venda #' . $idVendas);
        } else {
            log_info('AVARIA: Produto id ' . $idProdutos . ' cancelado por avaria (-' . $qtdCancelar . ' un.) na Venda #' . $idVendas . ' sem retorno ao estoque.');
        }

        // 3. Recalcula totais da venda mantendo exatamente a mesma dataVenda original
        $itensRestantes = $this->vendas_model->getProdutos($idVendas) ?: [];
        $novoBruto = 0.0;
        $novoCustoItensRestantes = 0.0;
        foreach ($itensRestantes as $ir) {
            $qIr = (float) ($ir->quantidade ?: 0);
            $subIr = item_valor_liquido($ir);
            $novoBruto += $subIr;
            $custoIr = isset($ir->precoCompra) ? (float) $ir->precoCompra : 0.0;
            $novoCustoItensRestantes += ($custoIr * $qIr);
        }
        $novoBruto = round($novoBruto, 2);
        $novoCustoItensRestantes = round($novoCustoItensRestantes, 2);

        $novoDescontoReal = 0.0;
        $novoLiquido = 0.0;
        $novoDescontoInput = 0.0;

        if ($novoBruto <= 0) {
            $this->db->where('idVendas', $idVendas)->update('vendas', [
                'valorTotal' => 0.00,
                'desconto' => 0.00,
                'valor_desconto' => 0.00,
                'tipo_desconto' => null,
                'faturado' => 0,
                'lancamentos_id' => null,
                'status' => 'Cancelado',
                'dataVenda' => $dataVendaOriginal,
            ]);
        } else {
            $tipoDesc = ($venda->tipo_desconto === 'porcento') ? 'porcento' : 'real';
            $descAtual = (float) ($venda->desconto ?? 0);

            if ($descAtual <= 0 && (float) $venda->valorTotal > 0 && (float) $venda->valor_desconto > (float) $venda->valorTotal) {
                $acrescimoRatio = ((float) $venda->valor_desconto - (float) $venda->valorTotal) / (float) $venda->valorTotal;
                $novoLiquido = round($novoBruto * (1 + $acrescimoRatio), 2);
            } elseif ($tipoDesc === 'porcento') {
                $pct = min(100.0, max(0.0, $descAtual));
                $novoDescontoReal = round($novoBruto * $pct / 100, 2);
                $novoLiquido = round(max(0.0, $novoBruto - $novoDescontoReal), 2);
                $novoDescontoInput = $pct;
            } else {
                $novoDescontoReal = round(min($novoBruto, max(0.0, $descAtual)), 2);
                $novoLiquido = round(max(0.0, $novoBruto - $novoDescontoReal), 2);
                $novoDescontoInput = $novoDescontoReal;
            }

            $this->db->where('idVendas', $idVendas)->update('vendas', [
                'valorTotal' => $novoBruto,
                'desconto' => $novoDescontoInput,
                'valor_desconto' => $novoLiquido,
                'dataVenda' => $dataVendaOriginal,
            ]);
        }

        // 4. Verifica excedente já pago pelo cliente e valida escolha de destino
        $valorExcedentePago = $novoBruto <= 0
            ? $valorPagoAntes
            : round(max(0.0, $valorPagoAntes - $novoLiquido), 2);

        if ($valorExcedentePago > 0.009) {
            if (! in_array($destinoFinRaw, ['credito', 'devolucao', 'abatimento'], true)) {
                $this->db->trans_rollback();
                return $this->output->set_content_type('application/json')->set_status_header(422)
                    ->set_output(json_encode(['result' => false, 'message' => 'Informe o destino financeiro do valor pago (crédito, devolução em dinheiro ou abatimento de saldo devedor).']));
            }
            if (in_array($destinoFinRaw, ['credito', 'abatimento'], true) && $clienteId <= 0) {
                $this->db->trans_rollback();
                return $this->output->set_content_type('application/json')->set_status_header(422)
                    ->set_output(json_encode(['result' => false, 'message' => 'Venda sem cliente identificado para gerar crédito ou abater saldo devedor.']));
            }
        }

        // 5. Atualiza / refatura receitas da venda mantendo vencimentos e baixado
        $motivoTexto = $motivo === 'avaria' ? 'avaria' : 'devolução';
        $notaItemReceita = 'Refaturada após ' . $motivoTexto . ' de ' . $qtdCancelar . 'x ' . (string) $produto->descricao;
        $this->refaturarReceitasDocumento('venda', $idVendas, $receitasAntes, $novoBruto, $novoDescontoReal, $novoLiquido, $dataVendaOriginal, $notaItemReceita);

        // 6. Trata destino do valor pago excedente (crédito, devolução em dinheiro ou abatimento de saldo devedor)
        $descItemFull = trim((string) $produto->descricao . (! empty($item->variacao_nome) ? ' - ' . $item->variacao_nome : ''));
        $finRes = $this->processarDestinoFinanceiroCancelamento(
            'venda',
            $idVendas,
            'Venda Nº ' . $idVendas,
            $clienteId,
            $usuarioId,
            $motivo,
            $motivoTexto,
            $qtdCancelar,
            $descItemFull,
            $valorExcedentePago,
            $destinoFinRaw,
            $sobraDestino,
            $debitoIdsPost,
            $idsReceitasVenda,
            $valorCanceladoItem,
            $estavaFaturada
        );
        if (! empty($finRes['erro'])) {
            $this->db->trans_rollback();
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => $finRes['erro']]));
        }

        // 7. Registra o cancelamento na tabela vendas_itens_cancelados e, se avaria, envia para Pedido de Compra -> Devolução
        $itemCanceladoId = $this->cliente_saldo_model->registrarItemCancelado([
            'tipo_origem' => 'venda',
            'vendas_id' => $idVendas,
            'clientes_id' => $clienteId ?: null,
            'produtos_id' => $idProdutos,
            'produto_descricao' => $produto->descricao,
            'variacao_nome' => $item->variacao_nome ?? null,
            'quantidade' => $qtdCancelar,
            'valor_unitario' => $valorUnitarioEfetivo,
            'valor_total' => $valorCanceladoItem,
            'custo_unitario' => $custoUnitItem,
            'custo_total' => $custoCancelado,
            'contabilizar_custo' => $retornarEstoque ? 0 : 1,
            'motivo' => $motivo,
            'retornou_estoque' => $retornarEstoque ? 1 : 0,
            'destino_financeiro' => $finRes['destino_registrado'],
            'valor_financeiro' => $finRes['valor_financeiro'],
            'detalhes_financeiros' => $finRes['detalhes_str'],
            'observacao' => $observacao,
            'fornecedor' => $fornecedor !== '' ? $fornecedor : null,
            'usuarios_id' => $usuarioId,
        ]);

        if ($enviarDevolucaoPc) {
            $obsDev = $motivo === 'devolucao'
                ? ($observacao !== '' ? ('Devolução - ' . $observacao) : 'Devolução do cliente')
                : $observacao;
            $this->devolucao_fornecedor_model->registrarAvaria([
                'origem_tipo' => 'venda',
                'origem_id' => $idVendas,
                'item_cancelado_id' => $itemCanceladoId,
                'produtos_id' => $idProdutos,
                'produto_descricao' => $produto->descricao,
                'variacao_nome' => $item->variacao_nome ?? null,
                'fornecedor' => $fornecedor,
                'quantidade' => $qtdCancelar,
                'custo_unitario' => $custoUnitItem,
                'observacao' => $obsDev,
                'usuarios_id' => $usuarioId,
                'usuario_nome' => (string) $this->session->userdata('nome_admin'),
            ]);
        }

        // 8. Atualiza / refatura despesa de custo da venda (em avaria mantém o custo perdido como despesa)
        $custoAvariasTotal = $this->cliente_saldo_model->getCustoAvariasContabilizadasDocumento('venda', $idVendas);
        $novoCustoTotal = round($novoCustoItensRestantes + $custoAvariasTotal, 2);

        $despesas = $this->produtos_model->getLancamentosDespesaVenda($idVendas);
        $obsExtraDespesa = ! $retornarEstoque && $custoCancelado > 0.004
            ? ('Custo mantido por avaria de ' . $qtdCancelar . 'x ' . $descItemFull . ($fornecedor !== '' ? ' | Fornecedor: ' . $fornecedor : ''))
            : '';
        $resDespesa = $this->refaturarDespesasDocumento(
            'venda',
            $idVendas,
            $venda,
            $despesas,
            $novoCustoTotal,
            $dataVendaOriginal,
            $estavaFaturada,
            $novoBruto,
            $custoAvariasTotal,
            $obsExtraDespesa
        );

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return $this->output->set_content_type('application/json')->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Erro ao processar cancelamento do item no banco de dados.']));
        }

        $this->load->model('vendedores_model');
        $abaterLucroVend = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $this->vendedores_model->sincronizarObservacaoComissao('venda', (int) $idVendas, null, $abaterLucroVend);
        $this->vendedores_model->sincronizarCarteiraDocumento('venda', (int) $idVendas, true);

        $produtoAtualizado = $this->produtos_model->getById($idProdutos);
        log_info(sprintf(
            'HISTÓRICO PRODUTO: Cancelou %s un. do produto #%d na Venda #%d (Motivo: %s | Destino: %s | Novo total venda: R$ %s | Novo custo despesa: R$ %s)',
            (string) $qtdCancelar,
            $idProdutos,
            $idVendas,
            $motivo,
            $finRes['destino_registrado'],
            number_format($novoLiquido, 2, ',', '.'),
            number_format($novoCustoTotal, 2, ',', '.')
        ));

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
            'result' => true,
            'tipo_origem' => 'venda',
            'message' => 'Item cancelado e nota/lançamentos atualizados com sucesso!',
            'estoque_atual' => $produtoAtualizado ? (int) $produtoAtualizado->estoque : (int) $produto->estoque,
            'detalhes' => [
                'tipoOrigem' => 'venda',
                'idVendas' => $idVendas,
                'idDocumento' => $idVendas,
                'urlVenda' => site_url('vendas/visualizar/' . $idVendas),
                'urlDocumento' => site_url('vendas/visualizar/' . $idVendas),
                'urlCliente' => $clienteId > 0 ? site_url('clientes/visualizar/' . $clienteId . '?aba=devolucoes') : '',
                'urlDevolucaoFornecedor' => $enviarDevolucaoPc ? site_url('pedido_compra?tab=devolucao') : '',
                'enviouDevolucaoPc' => $enviarDevolucaoPc,
                'trocaRealizada' => false,
                'dataVenda' => date('d/m/Y', strtotime($dataVendaOriginal)),
                'motivo' => $motivo,
                'fornecedor' => $fornecedor,
                'retornouEstoque' => $retornarEstoque,
                'qtdCancelada' => $qtdCancelar,
                'valorCanceladoItem' => $valorCanceladoItem,
                'novoTotalVenda' => $novoBruto,
                'novoLiquidoVenda' => $novoLiquido,
                'vendaCanceladaTotalmente' => $novoBruto <= 0,
                'novoCustoDespesa' => $novoCustoTotal,
                'despesaMantidaPorAvaria' => ! $retornarEstoque && $custoCancelado > 0.004,
                'destinoFinanceiro' => $finRes['destino_registrado'],
                'valorExcedentePago' => $valorExcedentePago,
                'valorCreditado' => $finRes['valor_creditado'],
                'valorDevolvido' => $finRes['valor_devolvido'],
                'valorAbatido' => $finRes['valor_abatido'],
                'debitosAbatidos' => $finRes['debitos_abatidos'],
                'saldoFinalCliente' => $finRes['saldo_final'],
                'sobraPagaDespesa' => $resDespesa['sobra_paga'],
                'creditoAplicado' => $resDespesa['credito_aplicado'],
                'creditoRestante' => $resDespesa['credito_restante'],
                'despesasAbatidas' => $resDespesa['despesas_abatidas'],
            ],
        ]));
    }

    /**
     * Cancela total ou parcialmente um produto lançado em Ordem de Serviço a partir do Histórico do produto
     * (devolução ou avaria), atualiza a O.S., receitas, despesa de produtos e destino financeiro.
     */
    public function cancelar_item_os()
    {
        if ((! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            && ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs'))
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'cancelarOs')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para cancelar itens de Ordem de Serviço.']));
        }

        $idProdutosOs = (int) $this->input->post('idProdutosOs');
        if ($idProdutosOs <= 0) {
            $idProdutosOs = (int) $this->input->post('idItens');
        }
        $idProdutos = (int) $this->input->post('idProdutos');
        $qtdCancelar = item_parse_decimal($this->input->post('quantidade_cancelar')) ?? (float) $this->input->post('quantidade_cancelar');
        $motivoRaw = strtolower(trim((string) $this->input->post('motivo')));
        $retornarPost = (int) $this->input->post('retornar_estoque') === 1;
        $motivo = in_array($motivoRaw, ['avaria', 'devolucao', 'troca'], true)
            ? $motivoRaw
            : ($retornarPost ? 'devolucao' : 'avaria');
        $retornarEstoque = ($motivo === 'devolucao') && ($motivoRaw !== '' ? ($this->input->post('retornar_estoque') === null || $retornarPost) : $retornarPost);
        $enviarDevPost = $this->input->post('enviar_devolucao_pc');
        $enviarDevolucaoPc = ($enviarDevPost === null)
            ? ($motivo === 'avaria')
            : ((int) $enviarDevPost === 1);

        $destinoFinRaw = strtolower(trim((string) $this->input->post('destino_financeiro')));
        $sobraDestinoRaw = strtolower(trim((string) $this->input->post('sobra_destino')));
        $sobraDestino = $sobraDestinoRaw === 'devolucao' ? 'devolucao' : 'credito';
        $debitoIdsPost = (array) $this->input->post('debito_ids');
        $observacao = mb_substr(trim(strip_tags((string) $this->input->post('observacao'))), 0, 255);
        $fornecedor = ($enviarDevolucaoPc || $motivo === 'avaria' || $motivo === 'troca')
            ? mb_substr(trim(html_entity_decode(strip_tags((string) $this->input->post('fornecedor')), ENT_QUOTES, 'UTF-8')), 0, 160)
            : '';

        if ($idProdutosOs <= 0 || $idProdutos <= 0) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Item da O.S. ou produto inválido.']));
        }

        $item = $this->db->where('idProdutos_os', $idProdutosOs)->limit(1)->get('produtos_os')->row();
        if (! $item || (int) $item->produtos_id !== $idProdutos) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Item da Ordem de Serviço não encontrado.']));
        }

        $this->load->model('os_model');
        $this->load->model('cliente_saldo_model');
        $this->load->model('devolucao_fornecedor_model');
        $this->cliente_saldo_model->ensureSchema();
        $this->devolucao_fornecedor_model->ensureSchema();

        $os = $this->os_model->getById($item->os_id);
        if (! $os) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Ordem de Serviço associada não encontrada.']));
        }

        if (strtolower((string) $os->status) === 'cancelado') {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Esta O.S. já se encontra cancelada.']));
        }

        $produto = $this->produtos_model->getById($idProdutos);
        if (! $produto) {
            return $this->output->set_content_type('application/json')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Produto não encontrado.']));
        }

        $qtdAtual = (float) ($item->quantidade ?: 0);
        if ($qtdCancelar <= 0 || $qtdCancelar > $qtdAtual + 0.0001) {
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Quantidade a cancelar inválida.']));
        }
        $qtdCancelar = round(min($qtdAtual, $qtdCancelar), 2);

        $idOs = (int) $os->idOs;
        $clienteId = (int) ($os->clientes_id ?? 0);
        $usuarioId = (int) $this->session->userdata('id_admin') ?: null;
        $dataOsOriginal = (! empty($os->dataInicial) && $os->dataInicial !== '0000-00-00')
            ? date('Y-m-d', strtotime($os->dataInicial))
            : date('Y-m-d');
        $estavaFaturada = (int) $os->faturado === 1;

        $receitasAntes = $this->produtos_model->getLancamentosReceitaOs($idOs, $os->lancamento ?? null);
        $valorPagoAntes = 0.0;
        $idsReceitasOs = [];
        foreach ($receitasAntes as $ra) {
            $idsReceitasOs[] = (int) $ra->idLancamentos;
            if ((int) $ra->baixado === 1) {
                $valorPagoAntes += $this->produtos_model->calcularLiquidoLancamento($ra);
            }
        }
        $valorPagoAntes = round($valorPagoAntes, 2);

        $precoUnit = (float) $item->preco > 0
            ? (float) $item->preco
            : ($qtdAtual > 0 ? round((float) $item->subTotal / $qtdAtual, 2) : (float) $produto->precoVenda);
        $subTotalAntes = item_valor_liquido($item);
        $custoUnitItem = (isset($item->preco_compra) && $item->preco_compra !== null && $item->preco_compra !== '')
            ? round((float) $item->preco_compra, 2)
            : round((float) ($produto->precoCompra ?? 0), 2);
        if ((int) ($item->variacao_id ?? 0) > 0 && (! isset($item->preco_compra) || $item->preco_compra === null || $item->preco_compra === '')) {
            $varObj = $this->produtos_model->getVariacaoById((int) $item->variacao_id);
            if ($varObj && $varObj->precoCompra !== null && $varObj->precoCompra !== '') {
                $custoUnitItem = round((float) $varObj->precoCompra, 2);
            }
        }
        $custoCancelado = round($custoUnitItem * $qtdCancelar, 2);

        if ($motivo === 'troca') {
            $trocaOpts = $this->extrairOpcoesTrocaPost($debitoIdsPost, $sobraDestino, $destinoFinRaw);
            $respTroca = $this->processarTrocaItemDocumento(
                'os',
                $idOs,
                $os,
                $item,
                $produto,
                $qtdCancelar,
                $qtdAtual,
                $precoUnit,
                $subTotalAntes,
                $custoUnitItem,
                $custoCancelado,
                $dataOsOriginal,
                $estavaFaturada,
                $clienteId,
                $usuarioId,
                $enviarDevolucaoPc,
                $fornecedor,
                $observacao,
                $trocaOpts
            );

            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
                ->set_status_header($respTroca['status'])
                ->set_output(json_encode($respTroca['body']));
        }

        $this->db->trans_start();

        $novaQtdItem = round($qtdAtual - $qtdCancelar, 2);
        if ($novaQtdItem > 0.0001) {
            $brutoNovoItem = round($novaQtdItem * $precoUnit, 2);
            $tipoDescItem = (($item->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real';
            $descItemAtual = (float) ($item->desconto ?? 0);
            $descNovoInput = $tipoDescItem === 'porcento'
                ? $descItemAtual
                : round($descItemAtual * ($novaQtdItem / max(0.01, $qtdAtual)), 2);
            [$descCalcItem] = item_calcular_desconto($brutoNovoItem, $tipoDescItem, (string) $descNovoInput);
            $novoSubItem = $descCalcItem['subTotal'];
            $valorCanceladoItem = round(max(0.0, $subTotalAntes - $novoSubItem), 2);

            $this->db->where('idProdutos_os', $idProdutosOs)->update('produtos_os', [
                'quantidade' => $novaQtdItem,
                'desconto' => $descCalcItem['desconto'],
                'tipo_desconto' => $descCalcItem['tipo_desconto'],
                'subTotal' => $novoSubItem,
            ]);
        } else {
            $valorCanceladoItem = round($subTotalAntes, 2);
            $this->db->where('idProdutos_os', $idProdutosOs)->delete('produtos_os');
        }
        $valorUnitarioEfetivo = $qtdCancelar > 0 ? round($valorCanceladoItem / $qtdCancelar, 2) : round($precoUnit, 2);

        if ($retornarEstoque) {
            $varIdCancel = isset($item->variacao_id) ? (int) $item->variacao_id : 0;
            $estAntesDevOs = $this->produtos_model->getEstoqueAtualItem($idProdutos, $varIdCancel);
            $this->produtos_model->updateEstoque($idProdutos, $qtdCancelar, '+', $varIdCancel);
            $estDepoisDevOs = $this->produtos_model->getEstoqueAtualItem($idProdutos, $varIdCancel);
            $nomeCliOs = trim((string) ($os->nomeCliente ?? ''));
            if ($nomeCliOs === '' && $clienteId > 0) {
                $cliRowOs = $this->db->select('nomeCliente')->where('idClientes', $clienteId)->limit(1)->get('clientes')->row();
                $nomeCliOs = $cliRowOs ? trim((string) ($cliRowOs->nomeCliente ?? '')) : '';
            }
            $this->produtos_model->registrarMovimentacaoEstoque(
                $idProdutos,
                'entrada',
                (int) round((float) $qtdCancelar),
                $estAntesDevOs,
                $estDepoisDevOs,
                'Devolução de item',
                (string) ($this->session->userdata('nome_admin') ?: ''),
                $varIdCancel ?: null,
                $item->variacao_nome ?? null,
                'os',
                $idOs,
                $nomeCliOs !== '' ? $nomeCliOs : 'Consumidor Final'
            );
            log_info('ESTOQUE: Produto id ' . $idProdutos . ($varIdCancel > 0 ? ' (variação ' . $varIdCancel . ')' : '') . ' voltou ao estoque (+' . $qtdCancelar . ') por devolução na O.S. #' . $idOs);
        } else {
            log_info('AVARIA: Produto id ' . $idProdutos . ' cancelado por avaria (-' . $qtdCancelar . ' un.) na O.S. #' . $idOs . ' sem retorno ao estoque.');
        }

        $prodsRestantes = $this->os_model->getProdutos($idOs) ?: [];
        $servsRestantes = $this->os_model->getServicos($idOs) ?: [];
        $novoBrutoProdutos = 0.0;
        $novoCustoProdutosRestantes = 0.0;
        foreach ($prodsRestantes as $pr) {
            $qPr = (float) ($pr->quantidade ?: 0);
            $novoBrutoProdutos += item_valor_liquido($pr);
            $custoPr = isset($pr->precoCompra) ? (float) $pr->precoCompra : 0.0;
            $novoCustoProdutosRestantes += ($custoPr * $qPr);
        }
        $novoBrutoServicos = 0.0;
        foreach ($servsRestantes as $sr) {
            $novoBrutoServicos += item_valor_liquido($sr);
        }
        $novoBruto = round($novoBrutoProdutos + $novoBrutoServicos, 2);
        $novoCustoProdutosRestantes = round($novoCustoProdutosRestantes, 2);

        $novoDescontoReal = 0.0;
        $novoLiquido = 0.0;
        $novoDescontoInput = 0.0;

        if ($novoBruto <= 0) {
            $this->db->where('idOs', $idOs)->update('os', [
                'valorTotal' => 0.00,
                'desconto' => 0.00,
                'valor_desconto' => 0.00,
                'tipo_desconto' => null,
                'faturado' => 0,
                'lancamento' => null,
                'status' => 'Cancelado',
            ]);
        } else {
            $tipoDesc = ($os->tipo_desconto === 'porcento') ? 'porcento' : 'real';
            $descAtual = (float) ($os->desconto ?? 0);

            if ($descAtual <= 0 && (float) $os->valorTotal > 0 && (float) $os->valor_desconto > (float) $os->valorTotal) {
                $acrescimoRatio = ((float) $os->valor_desconto - (float) $os->valorTotal) / (float) $os->valorTotal;
                $novoLiquido = round($novoBruto * (1 + $acrescimoRatio), 2);
            } elseif ($tipoDesc === 'porcento') {
                $pct = min(100.0, max(0.0, $descAtual));
                $novoDescontoReal = round($novoBruto * $pct / 100, 2);
                $novoLiquido = round(max(0.0, $novoBruto - $novoDescontoReal), 2);
                $novoDescontoInput = $pct;
            } else {
                $novoDescontoReal = round(min($novoBruto, max(0.0, $descAtual)), 2);
                $novoLiquido = round(max(0.0, $novoBruto - $novoDescontoReal), 2);
                $novoDescontoInput = $novoDescontoReal;
            }

            $this->db->where('idOs', $idOs)->update('os', [
                'valorTotal' => $novoBruto,
                'desconto' => $novoDescontoInput,
                'valor_desconto' => $novoLiquido,
            ]);
        }

        $valorExcedentePago = $novoBruto <= 0
            ? $valorPagoAntes
            : round(max(0.0, $valorPagoAntes - $novoLiquido), 2);

        if ($valorExcedentePago > 0.009) {
            if (! in_array($destinoFinRaw, ['credito', 'devolucao', 'abatimento'], true)) {
                $this->db->trans_rollback();
                return $this->output->set_content_type('application/json')->set_status_header(422)
                    ->set_output(json_encode(['result' => false, 'message' => 'Informe o destino financeiro do valor pago (crédito, devolução em dinheiro ou abatimento de saldo devedor).']));
            }
            if (in_array($destinoFinRaw, ['credito', 'abatimento'], true) && $clienteId <= 0) {
                $this->db->trans_rollback();
                return $this->output->set_content_type('application/json')->set_status_header(422)
                    ->set_output(json_encode(['result' => false, 'message' => 'O.S. sem cliente identificado para gerar crédito ou abater saldo devedor.']));
            }
        }

        $motivoTexto = $motivo === 'avaria' ? 'avaria' : 'devolução';
        $notaItemReceita = 'Refaturada após ' . $motivoTexto . ' de ' . $qtdCancelar . 'x ' . (string) $produto->descricao;
        $this->refaturarReceitasDocumento('os', $idOs, $receitasAntes, $novoBruto, $novoDescontoReal, $novoLiquido, $dataOsOriginal, $notaItemReceita);

        $descItemFull = trim((string) $produto->descricao . (! empty($item->variacao_nome) ? ' - ' . $item->variacao_nome : ''));
        $finRes = $this->processarDestinoFinanceiroCancelamento(
            'os',
            $idOs,
            'OS Nº ' . $idOs,
            $clienteId,
            $usuarioId,
            $motivo,
            $motivoTexto,
            $qtdCancelar,
            $descItemFull,
            $valorExcedentePago,
            $destinoFinRaw,
            $sobraDestino,
            $debitoIdsPost,
            $idsReceitasOs,
            $valorCanceladoItem,
            $estavaFaturada
        );
        if (! empty($finRes['erro'])) {
            $this->db->trans_rollback();
            return $this->output->set_content_type('application/json')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => $finRes['erro']]));
        }

        $itemCanceladoId = $this->cliente_saldo_model->registrarItemCancelado([
            'tipo_origem' => 'os',
            'vendas_id' => null,
            'os_id' => $idOs,
            'clientes_id' => $clienteId ?: null,
            'produtos_id' => $idProdutos,
            'produto_descricao' => $produto->descricao,
            'variacao_nome' => $item->variacao_nome ?? null,
            'quantidade' => $qtdCancelar,
            'valor_unitario' => $valorUnitarioEfetivo,
            'valor_total' => $valorCanceladoItem,
            'custo_unitario' => $custoUnitItem,
            'custo_total' => $custoCancelado,
            'contabilizar_custo' => $retornarEstoque ? 0 : 1,
            'motivo' => $motivo,
            'retornou_estoque' => $retornarEstoque ? 1 : 0,
            'destino_financeiro' => $finRes['destino_registrado'],
            'valor_financeiro' => $finRes['valor_financeiro'],
            'detalhes_financeiros' => $finRes['detalhes_str'],
            'observacao' => $observacao,
            'fornecedor' => $fornecedor !== '' ? $fornecedor : null,
            'usuarios_id' => $usuarioId,
        ]);

        if ($enviarDevolucaoPc) {
            $obsDevOs = $motivo === 'devolucao'
                ? ($observacao !== '' ? ('Devolução - ' . $observacao) : 'Devolução do cliente')
                : $observacao;
            $this->devolucao_fornecedor_model->registrarAvaria([
                'origem_tipo' => 'os',
                'origem_id' => $idOs,
                'item_cancelado_id' => $itemCanceladoId,
                'produtos_id' => $idProdutos,
                'produto_descricao' => $produto->descricao,
                'variacao_nome' => $item->variacao_nome ?? null,
                'fornecedor' => $fornecedor,
                'quantidade' => $qtdCancelar,
                'custo_unitario' => $custoUnitItem,
                'observacao' => $obsDevOs,
                'usuarios_id' => $usuarioId,
                'usuario_nome' => (string) $this->session->userdata('nome_admin'),
            ]);
        }

        $custoAvariasTotal = $this->cliente_saldo_model->getCustoAvariasContabilizadasDocumento('os', $idOs);
        $novoCustoTotal = round($novoCustoProdutosRestantes + $custoAvariasTotal, 2);

        $despesas = $this->produtos_model->getLancamentosDespesaProdutosOs($idOs);
        $obsExtraDespesa = ! $retornarEstoque && $custoCancelado > 0.004
            ? ('Custo mantido por avaria de ' . $qtdCancelar . 'x ' . $descItemFull . ($fornecedor !== '' ? ' | Fornecedor: ' . $fornecedor : ''))
            : '';
        $resDespesa = $this->refaturarDespesasDocumento(
            'os',
            $idOs,
            $os,
            $despesas,
            $novoCustoTotal,
            $dataOsOriginal,
            $estavaFaturada,
            $novoBrutoProdutos,
            $custoAvariasTotal,
            $obsExtraDespesa
        );

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return $this->output->set_content_type('application/json')->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Erro ao processar cancelamento do item da O.S. no banco de dados.']));
        }

        $this->load->model('vendedores_model');
        $abaterLucroOs = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $this->vendedores_model->sincronizarObservacaoComissao('os', (int) $idOs, null, $abaterLucroOs);
        $this->vendedores_model->sincronizarCarteiraDocumento('os', (int) $idOs, true);

        $produtoAtualizado = $this->produtos_model->getById($idProdutos);
        log_info(sprintf(
            'HISTÓRICO PRODUTO: Cancelou %s un. do produto #%d na O.S. #%d (Motivo: %s | Destino: %s | Novo total O.S.: R$ %s | Novo custo produtos: R$ %s)',
            (string) $qtdCancelar,
            $idProdutos,
            $idOs,
            $motivo,
            $finRes['destino_registrado'],
            number_format($novoLiquido, 2, ',', '.'),
            number_format($novoCustoTotal, 2, ',', '.')
        ));

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode([
            'result' => true,
            'tipo_origem' => 'os',
            'message' => 'Item da O.S. cancelado e lançamentos atualizados com sucesso!',
            'estoque_atual' => $produtoAtualizado ? (int) $produtoAtualizado->estoque : (int) $produto->estoque,
            'detalhes' => [
                'tipoOrigem' => 'os',
                'idVendas' => $idOs,
                'idOs' => $idOs,
                'idDocumento' => $idOs,
                'urlVenda' => site_url('os/visualizar/' . $idOs),
                'urlDocumento' => site_url('os/visualizar/' . $idOs),
                'urlCliente' => $clienteId > 0 ? site_url('clientes/visualizar/' . $clienteId . '?aba=devolucoes') : '',
                'urlDevolucaoFornecedor' => $enviarDevolucaoPc ? site_url('pedido_compra?tab=devolucao') : '',
                'enviouDevolucaoPc' => $enviarDevolucaoPc,
                'trocaRealizada' => false,
                'dataVenda' => date('d/m/Y', strtotime($dataOsOriginal)),
                'motivo' => $motivo,
                'fornecedor' => $fornecedor,
                'retornouEstoque' => $retornarEstoque,
                'qtdCancelada' => $qtdCancelar,
                'valorCanceladoItem' => $valorCanceladoItem,
                'novoTotalVenda' => $novoBruto,
                'novoLiquidoVenda' => $novoLiquido,
                'vendaCanceladaTotalmente' => $novoBruto <= 0,
                'novoCustoDespesa' => $novoCustoTotal,
                'despesaMantidaPorAvaria' => ! $retornarEstoque && $custoCancelado > 0.004,
                'destinoFinanceiro' => $finRes['destino_registrado'],
                'valorExcedentePago' => $valorExcedentePago,
                'valorCreditado' => $finRes['valor_creditado'],
                'valorDevolvido' => $finRes['valor_devolvido'],
                'valorAbatido' => $finRes['valor_abatido'],
                'debitosAbatidos' => $finRes['debitos_abatidos'],
                'saldoFinalCliente' => $finRes['saldo_final'],
                'sobraPagaDespesa' => $resDespesa['sobra_paga'],
                'creditoAplicado' => $resDespesa['credito_aplicado'],
                'creditoRestante' => $resDespesa['credito_restante'],
                'despesasAbatidas' => $resDespesa['despesas_abatidas'],
            ],
        ]));
    }

    /**
     * Lê e normaliza os parâmetros de troca vindos do formulário (Histórico / Venda / O.S.).
     */
    private function extrairOpcoesTrocaPost(array $debitoIdsPost, string $sobraDestino, string $destinoFinRaw): array
    {
        $modoRaw = strtolower(trim((string) $this->input->post('troca_modo')));
        $modo = $modoRaw === 'outro' ? 'outro' : 'mesma';
        $contabPost = $this->input->post('contabilizar_custo');
        $contabilizarCusto = ((string) $contabPost === '1');
        $precoRaw = $this->input->post('troca_preco_unit');
        $precoParsed = $precoRaw !== null && trim((string) $precoRaw) !== '' ? item_parse_decimal($precoRaw) : null;
        $qtdRaw = $this->input->post('troca_quantidade');
        $qtdParsed = $qtdRaw !== null && trim((string) $qtdRaw) !== '' ? item_parse_decimal($qtdRaw) : 1.0;
        $vencRaw = trim((string) $this->input->post('troca_vencimento'));
        $vencValido = preg_match('/^\d{4}-\d{2}-\d{2}$/', $vencRaw) ? $vencRaw : date('Y-m-d');
        $formaPgto = mb_substr(trim(strip_tags((string) $this->input->post('troca_forma_pgto'))), 0, 60);
        if ($formaPgto === '') {
            $formaPgto = 'Dinheiro';
        }
        $acaoRaw = strtolower(trim((string) $this->input->post('troca_acao_diferenca')));
        if ($acaoRaw === '' && in_array($destinoFinRaw, ['credito', 'devolucao', 'abatimento'], true)) {
            $acaoRaw = $destinoFinRaw;
        }

        return [
            'troca_modo' => $modo,
            'contabilizar_custo' => $contabilizarCusto,
            'troca_produto_id' => (int) $this->input->post('troca_produto_id'),
            'troca_variacao_id' => (int) $this->input->post('troca_variacao_id'),
            'troca_quantidade' => $qtdParsed !== null ? (float) $qtdParsed : 0.0,
            'troca_preco_unit' => $precoParsed,
            'troca_acao_diferenca' => $acaoRaw,
            'troca_usar_credito' => (string) $this->input->post('troca_usar_credito') === '1',
            'troca_vencimento' => $vencValido,
            'troca_forma_pgto' => $formaPgto,
            'debito_ids' => $debitoIdsPost,
            'sobra_destino' => $sobraDestino,
        ];
    }

    /**
     * Registra troca de peça defeituosa:
     * - modo "mesma": mantém Venda/O.S. e receitas intactas, retira nova peça do estoque e só contabiliza custo da avaria se solicitado.
     * - modo "outro": substitui o item defeituoso por outro produto/variação, abate valores/custos e gera crédito, devolução, abatimento ou débito conforme diferença.
     */
    private function processarTrocaItemDocumento(
        $docTipo,
        $docId,
        $docRow,
        $item,
        $produto,
        $qtdCancelar,
        $qtdAtual,
        $precoUnit,
        $subTotalAntes,
        $custoUnitItem,
        $custoCancelado,
        $dataDocOriginal,
        $estavaFaturada,
        $clienteId,
        $usuarioId,
        $enviarDevolucaoPc,
        $fornecedor,
        $observacao,
        array $trocaOpts = []
    ): array {
        $idProdutos = (int) $produto->idProdutos;
        $varIdCancel = isset($item->variacao_id) ? (int) $item->variacao_id : 0;
        $descItemFull = trim((string) $produto->descricao . (! empty($item->variacao_nome) ? ' - ' . $item->variacao_nome : ''));
        $valorTrocaTotal = $qtdAtual > 0
            ? round($subTotalAntes * ($qtdCancelar / $qtdAtual), 2)
            : round($precoUnit * $qtdCancelar, 2);
        $valorUnitarioEfetivo = $qtdCancelar > 0 ? round($valorTrocaTotal / $qtdCancelar, 2) : round($precoUnit, 2);
        $rotuloDoc = $docTipo === 'os' ? ('O.S. #' . $docId) : ('Venda #' . $docId);
        $contabilizarCusto = ! empty($trocaOpts['contabilizar_custo']);
        $trocaModo = (($trocaOpts['troca_modo'] ?? 'mesma') === 'outro') ? 'outro' : 'mesma';
        $nomeCliDoc = trim(html_entity_decode(strip_tags((string) ($docRow->nomeCliente ?? '')), ENT_QUOTES, 'UTF-8'));
        if ($nomeCliDoc === '' && $clienteId > 0) {
            $cliRow = $this->db->select('nomeCliente')->where('idClientes', $clienteId)->limit(1)->get('clientes')->row();
            $nomeCliDoc = $cliRow ? trim(html_entity_decode(strip_tags((string) ($cliRow->nomeCliente ?? '')), ENT_QUOTES, 'UTF-8')) : '';
        }
        $nomeCliDocFinal = $nomeCliDoc !== '' ? $nomeCliDoc : 'Consumidor Final';
        $usuarioNome = (string) ($this->session->userdata('nome_admin') ?: '');

        // Modo "outro": substitui o item defeituoso por outro produto/variação
        if ($trocaModo === 'outro') {
            $novoProdutoId = (int) ($trocaOpts['troca_produto_id'] ?? 0);
            $novoVariacaoId = (int) ($trocaOpts['troca_variacao_id'] ?? 0);
            $qtdNovo = round((float) ($trocaOpts['troca_quantidade'] ?? 0), 2);
            if ($novoProdutoId <= 0) {
                return ['status' => 422, 'body' => ['result' => false, 'message' => 'Selecione o produto substituto para a troca.']];
            }
            if ($qtdNovo <= 0) {
                return ['status' => 422, 'body' => ['result' => false, 'message' => 'Informe uma quantidade válida para o produto substituto.']];
            }

            $novoProduto = $this->produtos_model->getById($novoProdutoId);
            if (! $novoProduto) {
                return ['status' => 404, 'body' => ['result' => false, 'message' => 'Produto substituto não encontrado.']];
            }

            $novoVarObj = null;
            $novoVarNome = '';
            $precoDefaultNovo = round((float) ($novoProduto->precoVenda ?? 0), 2);
            $custoUnitNovo = round((float) ($novoProduto->precoCompra ?? 0), 2);
            if ($novoVariacaoId > 0) {
                $novoVarObj = $this->produtos_model->getVariacaoById($novoVariacaoId);
                if (! $novoVarObj || (int) $novoVarObj->produtos_id !== $novoProdutoId) {
                    return ['status' => 422, 'body' => ['result' => false, 'message' => 'A variação selecionada não pertence ao produto substituto.']];
                }
                $novoVarNome = trim(html_entity_decode(strip_tags((string) ($novoVarObj->nome ?? '')), ENT_QUOTES, 'UTF-8'));
                $precoDefaultNovo = round((float) ($novoVarObj->precoVenda ?? $precoDefaultNovo), 2);
                if ($novoVarObj->precoCompra !== null && $novoVarObj->precoCompra !== '') {
                    $custoUnitNovo = round((float) $novoVarObj->precoCompra, 2);
                }
            }

            $precoUnitNovo = ($trocaOpts['troca_preco_unit'] !== null && (float) $trocaOpts['troca_preco_unit'] >= 0)
                ? round((float) $trocaOpts['troca_preco_unit'], 2)
                : $precoDefaultNovo;
            $valorNovoProduto = round($qtdNovo * $precoUnitNovo, 2);
            $diferenca = round($valorNovoProduto - $valorTrocaTotal, 2);
            $acaoDif = (string) ($trocaOpts['troca_acao_diferenca'] ?? '');
            $usarCredito = ! empty($trocaOpts['troca_usar_credito']);
            $vencDif = (string) ($trocaOpts['troca_vencimento'] ?? date('Y-m-d'));
            $formaPgtoDif = (string) ($trocaOpts['troca_forma_pgto'] ?? 'Dinheiro');

            if ($diferenca > 0.009) {
                if (! in_array($acaoDif, ['debito_pendente', 'receita_paga', 'sem_cobranca'], true)) {
                    $acaoDif = $clienteId > 0 ? 'debito_pendente' : 'receita_paga';
                }
                if ($acaoDif === 'debito_pendente' && $estavaFaturada && $clienteId <= 0) {
                    return ['status' => 422, 'body' => ['result' => false, 'message' => 'Não há cliente vinculado para gerar débito em aberto. Escolha receber agora ou não cobrar.']];
                }
            } elseif ($diferenca < -0.009) {
                if (! in_array($acaoDif, ['credito', 'devolucao', 'abatimento', 'sem_ajuste'], true)) {
                    $acaoDif = $clienteId > 0 ? 'credito' : 'devolucao';
                }
            }

            $receitasAntes = $docTipo === 'os'
                ? $this->produtos_model->getLancamentosReceitaOs($docId, $docRow->lancamento ?? null)
                : $this->produtos_model->getLancamentosReceitaVenda($docId, $docRow->lancamentos_id ?? null);
            $valorPagoAntes = 0.0;
            $idsReceitasDoc = [];
            foreach ($receitasAntes as $ra) {
                $idsReceitasDoc[] = (int) $ra->idLancamentos;
                if ((int) $ra->baixado === 1) {
                    $valorPagoAntes += $this->produtos_model->calcularLiquidoLancamento($ra);
                }
            }
            $valorPagoAntes = round($valorPagoAntes, 2);

            $itensAntes = $docTipo === 'os'
                ? ($this->os_model->getProdutos($docId) ?: [])
                : ($this->vendas_model->getProdutos($docId) ?: []);
            $brutoProdsAntes = 0.0;
            foreach ($itensAntes as $ia) {
                $brutoProdsAntes += item_valor_liquido($ia);
            }
            $brutoServAntes = 0.0;
            if ($docTipo === 'os') {
                foreach ($this->os_model->getServicos($docId) ?: [] as $sa) {
                    $brutoServAntes += item_valor_liquido($sa);
                }
            }
            $brutoDocAntes = round($brutoProdsAntes + $brutoServAntes, 2);
            $valorLiquidoAntes = (float) ($docRow->valor_desconto ?? 0) > 0
                ? round((float) $docRow->valor_desconto, 2)
                : $brutoDocAntes;

            $descNovoFull = trim(html_entity_decode(strip_tags((string) $novoProduto->descricao), ENT_QUOTES, 'UTF-8') . ($novoVarNome !== '' ? ' - ' . $novoVarNome : ''));
            $hasOsIdCol = $this->db->field_exists('os_id', 'lancamentos');

            $this->db->trans_start();

            // 1. Remove ou reduz o item defeituoso (sem retorno ao estoque)
            $novaQtdOrig = round($qtdAtual - $qtdCancelar, 2);
            if ($docTipo === 'os') {
                if ($novaQtdOrig > 0.0001) {
                    $brutoNovoOrig = round($novaQtdOrig * $precoUnit, 2);
                    $tipoDescOrig = (($item->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real';
                    $descOrigAt = (float) ($item->desconto ?? 0);
                    $descOrigIn = $tipoDescOrig === 'porcento' ? $descOrigAt : round($descOrigAt * ($novaQtdOrig / max(0.01, $qtdAtual)), 2);
                    [$descCalcOrig] = item_calcular_desconto($brutoNovoOrig, $tipoDescOrig, (string) $descOrigIn);
                    $this->db->where('idProdutos_os', (int) $item->idProdutos_os)->update('produtos_os', [
                        'quantidade' => $novaQtdOrig,
                        'desconto' => $descCalcOrig['desconto'],
                        'tipo_desconto' => $descCalcOrig['tipo_desconto'],
                        'subTotal' => $descCalcOrig['subTotal'],
                    ]);
                } else {
                    $this->db->where('idProdutos_os', (int) $item->idProdutos_os)->delete('produtos_os');
                }
            } else {
                if ($novaQtdOrig > 0.0001) {
                    $brutoNovoOrig = round($novaQtdOrig * $precoUnit, 2);
                    $tipoDescOrig = (($item->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real';
                    $descOrigAt = (float) ($item->desconto ?? 0);
                    $descOrigIn = $tipoDescOrig === 'porcento' ? $descOrigAt : round($descOrigAt * ($novaQtdOrig / max(0.01, $qtdAtual)), 2);
                    [$descCalcOrig] = item_calcular_desconto($brutoNovoOrig, $tipoDescOrig, (string) $descOrigIn);
                    $this->db->where('idItens', (int) $item->idItens)->update('itens_de_vendas', [
                        'quantidade' => $novaQtdOrig,
                        'desconto' => $descCalcOrig['desconto'],
                        'tipo_desconto' => $descCalcOrig['tipo_desconto'],
                        'subTotal' => $descCalcOrig['subTotal'],
                    ]);
                } else {
                    $this->db->where('idItens', (int) $item->idItens)->delete('itens_de_vendas');
                }
            }

            // 2. Insere o novo produto substituto na Venda/O.S.
            $descItemNovo = ($diferenca > 0.009 && $acaoDif === 'sem_cobranca') ? $diferenca : 0.0;
            $subTotalItemNovo = ($diferenca > 0.009 && $acaoDif === 'sem_cobranca') ? $valorTrocaTotal : $valorNovoProduto;
            if ($docTipo === 'os') {
                $this->db->insert('produtos_os', [
                    'quantidade' => $qtdNovo,
                    'subTotal' => $subTotalItemNovo,
                    'desconto' => $descItemNovo,
                    'tipo_desconto' => 'real',
                    'produtos_id' => $novoProdutoId,
                    'preco' => $precoUnitNovo,
                    'os_id' => $docId,
                    'descricao' => mb_substr($descNovoFull, 0, 255),
                    'variacao_id' => $novoVariacaoId > 0 ? $novoVariacaoId : null,
                    'variacao_nome' => $novoVarNome !== '' ? mb_substr($novoVarNome, 0, 120) : null,
                    'preco_compra' => $custoUnitNovo,
                ]);
            } else {
                $this->db->insert('itens_de_vendas', [
                    'quantidade' => $qtdNovo,
                    'subTotal' => $subTotalItemNovo,
                    'desconto' => $descItemNovo,
                    'tipo_desconto' => 'real',
                    'produtos_id' => $novoProdutoId,
                    'preco' => $precoUnitNovo,
                    'vendas_id' => $docId,
                    'variacao_id' => $novoVariacaoId > 0 ? $novoVariacaoId : null,
                    'variacao_nome' => $novoVarNome !== '' ? mb_substr($novoVarNome, 0, 120) : null,
                    'preco_compra' => $custoUnitNovo,
                ]);
            }
            $novoItemId = (int) $this->db->insert_id();
            $lancamentosCriadosIds = [];

            // 3. Dá baixa no estoque do produto substituto
            $estAntesNovo = $this->produtos_model->getEstoqueAtualItem($novoProdutoId, $novoVariacaoId);
            $this->produtos_model->updateEstoque($novoProdutoId, $qtdNovo, '-', $novoVariacaoId);
            $estDepoisNovo = $this->produtos_model->getEstoqueAtualItem($novoProdutoId, $novoVariacaoId);
            $this->produtos_model->registrarMovimentacaoEstoque(
                $novoProdutoId,
                'saida',
                (int) round($qtdNovo),
                $estAntesNovo,
                $estDepoisNovo,
                'Troca por outro produto',
                $usuarioNome,
                $novoVariacaoId ?: null,
                $novoVarNome !== '' ? $novoVarNome : null,
                $docTipo === 'os' ? 'os' : 'venda',
                $docId,
                $nomeCliDocFinal
            );

            // 4. Recalcula totais da Venda/O.S. preservando data original e status
            $itensDepois = $docTipo === 'os'
                ? ($this->os_model->getProdutos($docId) ?: [])
                : ($this->vendas_model->getProdutos($docId) ?: []);
            $novoBrutoProdutos = 0.0;
            $novoCustoProdutosRestantes = 0.0;
            foreach ($itensDepois as $ir) {
                $qIr = (float) ($ir->quantidade ?: 0);
                $novoBrutoProdutos += item_valor_liquido($ir);
                $custoIr = isset($ir->precoCompra) ? (float) $ir->precoCompra : 0.0;
                $novoCustoProdutosRestantes += ($custoIr * $qIr);
            }
            $novoBrutoServicos = 0.0;
            if ($docTipo === 'os') {
                foreach ($this->os_model->getServicos($docId) ?: [] as $sr) {
                    $novoBrutoServicos += item_valor_liquido($sr);
                }
            }
            $novoBruto = round($novoBrutoProdutos + $novoBrutoServicos, 2);
            $novoCustoProdutosRestantes = round($novoCustoProdutosRestantes, 2);

            $tipoDescDoc = (($docRow->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real';
            $descAtualDoc = (float) ($docRow->desconto ?? 0);
            $novoDescontoReal = 0.0;
            $novoDescontoInput = 0.0;
            if ($descAtualDoc <= 0 && (float) ($docRow->valorTotal ?? 0) > 0 && (float) ($docRow->valor_desconto ?? 0) > (float) $docRow->valorTotal) {
                $acrescimoRatio = ((float) $docRow->valor_desconto - (float) $docRow->valorTotal) / (float) $docRow->valorTotal;
                $novoLiquido = round($novoBruto * (1 + $acrescimoRatio), 2);
            } elseif ($tipoDescDoc === 'porcento') {
                $pct = min(100.0, max(0.0, $descAtualDoc));
                $novoDescontoReal = round($novoBruto * $pct / 100, 2);
                $novoLiquido = round(max(0.0, $novoBruto - $novoDescontoReal), 2);
                $novoDescontoInput = $pct;
            } else {
                $novoDescontoReal = round(min($novoBruto, max(0.0, $descAtualDoc)), 2);
                $novoLiquido = round(max(0.0, $novoBruto - $novoDescontoReal), 2);
                $novoDescontoInput = $novoDescontoReal;
            }

            if ($docTipo === 'os') {
                $this->db->where('idOs', $docId)->update('os', [
                    'valorTotal' => $novoBruto,
                    'desconto' => $novoDescontoInput,
                    'valor_desconto' => $novoLiquido,
                ]);
            } else {
                $this->db->where('idVendas', $docId)->update('vendas', [
                    'valorTotal' => $novoBruto,
                    'desconto' => $novoDescontoInput,
                    'valor_desconto' => $novoLiquido,
                    'dataVenda' => $dataDocOriginal,
                ]);
            }

            // 5. Trata a diferença financeira da troca
            $destinoRegistrado = 'troca_outro';
            $valorFinanceiroReg = 0.0;
            $valorCreditado = 0.0;
            $valorDevolvido = 0.0;
            $valorAbatido = 0.0;
            $valorDebitoGerado = 0.0;
            $creditoUsadoTroca = 0.0;
            $debitosAbatidos = [];
            $saldoFinalCliente = $clienteId > 0 ? $this->cliente_saldo_model->getSaldo($clienteId) : 0.0;
            $detalhesArr = ['Trocado por ' . $qtdNovo . 'x ' . $descNovoFull];
            $valorExcedentePago = 0.0;

            if ($diferenca > 0.009) {
                $valorCobrar = $estavaFaturada
                    ? round(max(0.0, $novoLiquido - $valorLiquidoAntes), 2)
                    : $diferenca;
                if ($valorCobrar <= 0.009 && $acaoDif !== 'sem_cobranca') {
                    $valorCobrar = $diferenca;
                }

                if ($acaoDif === 'sem_cobranca') {
                    $destinoRegistrado = 'troca_outro';
                    $detalhesArr[] = 'Diferença de R$ ' . number_format($diferenca, 2, ',', '.') . ' abonada';
                } elseif ($estavaFaturada) {
                    $restanteCobrar = $valorCobrar;
                    if ($usarCredito && $clienteId > 0 && $restanteCobrar > 0.009) {
                        $saldoDisp = $this->cliente_saldo_model->getSaldoForUpdate($clienteId);
                        if ($saldoDisp > 0.009) {
                            $abatCred = round(min($saldoDisp, $restanteCobrar), 2);
                            $debRes = $this->cliente_saldo_model->debitar(
                                $clienteId,
                                $abatCred,
                                'uso_troca',
                                $docTipo,
                                $docId,
                                'Crédito usado na diferença de troca — ' . $rotuloDoc,
                                $usuarioId
                            );
                            if (! empty($debRes['ok'])) {
                                $creditoUsadoTroca = $abatCred;
                                $saldoFinalCliente = (float) $debRes['saldo_posterior'];
                                $restanteCobrar = round(max(0.0, $restanteCobrar - $abatCred), 2);
                                $insCred = [
                                    'descricao' => 'Diferença de troca - ' . ($docTipo === 'os' ? 'OS Nº ' : 'Venda Nº ') . $docId . ' (Crédito)',
                                    'valor' => $abatCred,
                                    'desconto' => 0.00,
                                    'tipo_desconto' => 'real',
                                    'valor_desconto' => $abatCred,
                                    'clientes_id' => $clienteId ?: null,
                                    'data_vencimento' => date('Y-m-d'),
                                    'data_pagamento' => date('Y-m-d'),
                                    'baixado' => 1,
                                    'cliente_fornecedor' => $nomeCliDocFinal,
                                    'forma_pgto' => 'Crédito do Cliente',
                                    'tipo' => 'receita',
                                    'observacoes' => 'Quitado com saldo de crédito na troca de ' . $descItemFull . ' por ' . $descNovoFull,
                                    'usuarios_id' => $usuarioId,
                                ];
                                if ($docTipo === 'venda') {
                                    $insCred['vendas_id'] = (int) $docId;
                                } elseif ($hasOsIdCol) {
                                    $insCred['os_id'] = (int) $docId;
                                }
                                $this->db->insert('lancamentos', $insCred);
                                $lancamentosCriadosIds[] = (int) $this->db->insert_id();
                                $detalhesArr[] = 'Abatido R$ ' . number_format($abatCred, 2, ',', '.') . ' do crédito do cliente';
                            }
                        }
                    }

                    if ($restanteCobrar > 0.009) {
                        $isPago = ($acaoDif === 'receita_paga');
                        $insDif = [
                            'descricao' => 'Diferença de troca - ' . ($docTipo === 'os' ? 'OS Nº ' : 'Venda Nº ') . $docId,
                            'valor' => $restanteCobrar,
                            'desconto' => 0.00,
                            'tipo_desconto' => 'real',
                            'valor_desconto' => $restanteCobrar,
                            'clientes_id' => $clienteId ?: null,
                            'data_vencimento' => $isPago ? date('Y-m-d') : $vencDif,
                            'data_pagamento' => $isPago ? date('Y-m-d') : null,
                            'baixado' => $isPago ? 1 : 0,
                            'cliente_fornecedor' => $nomeCliDocFinal,
                            'forma_pgto' => $formaPgtoDif,
                            'tipo' => 'receita',
                            'observacoes' => 'Diferença de troca de ' . $descItemFull . ' por ' . $descNovoFull,
                            'usuarios_id' => $usuarioId,
                        ];
                        if ($docTipo === 'venda') {
                            $insDif['vendas_id'] = (int) $docId;
                        } elseif ($hasOsIdCol) {
                            $insDif['os_id'] = (int) $docId;
                        }
                        $this->db->insert('lancamentos', $insDif);
                        $lancamentosCriadosIds[] = (int) $this->db->insert_id();
                        $valorDebitoGerado = $isPago ? 0.0 : $restanteCobrar;
                        $valorFinanceiroReg = $valorCobrar;
                        $destinoRegistrado = $isPago ? 'troca_pago' : 'troca_debito';
                        $detalhesArr[] = $isPago
                            ? ('Diferença paga: R$ ' . number_format($restanteCobrar, 2, ',', '.') . ' (' . $formaPgtoDif . ')')
                            : ('Débito gerado: R$ ' . number_format($restanteCobrar, 2, ',', '.') . ' • Venc. ' . date('d/m/Y', strtotime($vencDif)));
                    } else {
                        $valorFinanceiroReg = $valorCobrar;
                        $destinoRegistrado = 'troca_pago';
                    }
                } else {
                    $detalhesArr[] = 'Novo total atualizado na ' . $rotuloDoc . ' (+R$ ' . number_format($diferenca, 2, ',', '.') . ')';
                    $destinoRegistrado = 'troca_outro';
                }
            } elseif ($diferenca < -0.009) {
                $valorExcedentePago = $estavaFaturada
                    ? round(max(0.0, $valorPagoAntes - $novoLiquido), 2)
                    : 0.0;

                if ($acaoDif === 'sem_ajuste') {
                    $destinoRegistrado = 'troca_outro';
                    $detalhesArr[] = 'Diferença de R$ ' . number_format(abs($diferenca), 2, ',', '.') . ' sem ajuste financeiro';
                } else {
                    if ($valorExcedentePago > 0.009 && in_array($acaoDif, ['credito', 'abatimento'], true) && $clienteId <= 0) {
                        $this->db->trans_rollback();
                        return ['status' => 422, 'body' => ['result' => false, 'message' => 'Documento sem cliente identificado para gerar crédito ou abater débito.']];
                    }

                    $notaRec = 'Refaturada após troca de ' . $qtdCancelar . 'x ' . $descItemFull . ' por ' . $qtdNovo . 'x ' . $descNovoFull;
                    $this->refaturarReceitasDocumento($docTipo, $docId, $receitasAntes, $novoBruto, $novoDescontoReal, $novoLiquido, $dataDocOriginal, $notaRec);

                    if ($valorExcedentePago > 0.009) {
                        $finRes = $this->processarDestinoFinanceiroCancelamento(
                            $docTipo,
                            $docId,
                            $docTipo === 'os' ? ('OS Nº ' . $docId) : ('Venda Nº ' . $docId),
                            $clienteId,
                            $usuarioId,
                            'troca',
                            'troca',
                            $qtdCancelar,
                            $descItemFull,
                            $valorExcedentePago,
                            $acaoDif,
                            (string) ($trocaOpts['sobra_destino'] ?? 'credito'),
                            (array) ($trocaOpts['debito_ids'] ?? []),
                            $idsReceitasDoc,
                            abs($diferenca),
                            $estavaFaturada
                        );
                        if (! empty($finRes['erro'])) {
                            $this->db->trans_rollback();
                            return ['status' => 422, 'body' => ['result' => false, 'message' => $finRes['erro']]];
                        }
                        $valorFinanceiroReg = (float) $finRes['valor_financeiro'];
                        $valorCreditado = (float) $finRes['valor_creditado'];
                        $valorDevolvido = (float) $finRes['valor_devolvido'];
                        $valorAbatido = (float) $finRes['valor_abatido'];
                        $debitosAbatidos = (array) $finRes['debitos_abatidos'];
                        $saldoFinalCliente = (float) $finRes['saldo_final'];
                        $destMapTroca = [
                            'credito' => 'troca_credito',
                            'devolucao_dinheiro' => 'troca_devolucao',
                            'abatimento_debito' => 'troca_abatimento',
                        ];
                        $destinoRegistrado = $destMapTroca[$finRes['destino_registrado']] ?? 'troca_outro';
                        if (! empty($finRes['detalhes_str'])) {
                            $detalhesArr[] = $finRes['detalhes_str'];
                        }
                    } elseif ($estavaFaturada) {
                        $destinoRegistrado = 'ajuste_pendente';
                        $valorFinanceiroReg = abs($diferenca);
                        $detalhesArr[] = 'Abatido R$ ' . number_format(abs($diferenca), 2, ',', '.') . ' do saldo em aberto';
                    } else {
                        $detalhesArr[] = 'Novo total reduzido em R$ ' . number_format(abs($diferenca), 2, ',', '.') . ' na ' . $rotuloDoc;
                    }
                }
            }

            // 6. Registra ocorrência e devolução ao fornecedor se solicitado
            $itemCanceladoId = $this->cliente_saldo_model->registrarItemCancelado([
                'tipo_origem' => $docTipo === 'os' ? 'os' : 'venda',
                'vendas_id' => $docTipo === 'venda' ? $docId : null,
                'os_id' => $docTipo === 'os' ? $docId : null,
                'clientes_id' => $clienteId ?: null,
                'produtos_id' => $idProdutos,
                'produto_descricao' => $produto->descricao,
                'variacao_nome' => $item->variacao_nome ?? null,
                'quantidade' => $qtdCancelar,
                'valor_unitario' => $valorUnitarioEfetivo,
                'valor_total' => $valorTrocaTotal,
                'custo_unitario' => $custoUnitItem,
                'custo_total' => $custoCancelado,
                'contabilizar_custo' => $contabilizarCusto ? 1 : 0,
                'motivo' => 'troca',
                'retornou_estoque' => 0,
                'destino_financeiro' => $destinoRegistrado,
                'valor_financeiro' => $valorFinanceiroReg,
                'detalhes_financeiros' => implode(' | ', $detalhesArr),
                'observacao' => $observacao,
                'fornecedor' => $fornecedor !== '' ? $fornecedor : null,
                'troca_meta' => [
                    'modo' => 'outro',
                    'orig_variacao_id' => $varIdCancel,
                    'orig_variacao_nome' => (string) ($item->variacao_nome ?? ''),
                    'orig_preco_unit' => round((float) $precoUnit, 2),
                    'orig_preco_compra' => round((float) $custoUnitItem, 2),
                    'orig_sub_trocado' => round((float) $valorTrocaTotal, 2),
                    'novo_item_id' => $novoItemId,
                    'novo_produto_id' => $novoProdutoId,
                    'novo_variacao_id' => $novoVariacaoId,
                    'novo_variacao_nome' => $novoVarNome,
                    'novo_qtd' => $qtdNovo,
                    'novo_preco_unit' => $precoUnitNovo,
                    'diferenca' => $diferenca,
                    'acao_diferenca' => $acaoDif,
                    'valor_creditado' => $valorCreditado,
                    'valor_devolvido' => $valorDevolvido,
                    'valor_abatido' => $valorAbatido,
                    'credito_usado' => $creditoUsadoTroca,
                    'lancamentos_criados_ids' => $lancamentosCriadosIds,
                    'contabilizar_custo' => $contabilizarCusto ? 1 : 0,
                    'estava_faturada' => $estavaFaturada ? 1 : 0,
                ],
                'usuarios_id' => $usuarioId,
            ]);

            if ($enviarDevolucaoPc) {
                $obsTrocaPc = $observacao !== '' ? ('Troca por outro produto - ' . $observacao) : ('Troca por ' . $descNovoFull);
                $this->devolucao_fornecedor_model->registrarAvaria([
                    'origem_tipo' => $docTipo === 'os' ? 'os' : 'venda',
                    'origem_id' => $docId,
                    'item_cancelado_id' => $itemCanceladoId,
                    'produtos_id' => $idProdutos,
                    'produto_descricao' => $produto->descricao,
                    'variacao_nome' => $item->variacao_nome ?? null,
                    'fornecedor' => $fornecedor,
                    'quantidade' => $qtdCancelar,
                    'custo_unitario' => $custoUnitItem,
                    'observacao' => $obsTrocaPc,
                    'usuarios_id' => $usuarioId,
                    'usuario_nome' => $usuarioNome,
                ]);
            }

            // 7. Recalcula despesas automáticas (custo da peça defeituosa só entra se contabilizar_custo = 1)
            $custoAvariasTotal = $this->cliente_saldo_model->getCustoAvariasContabilizadasDocumento($docTipo, $docId);
            $novoCustoTotal = round($novoCustoProdutosRestantes + $custoAvariasTotal, 2);
            $despesas = $docTipo === 'os'
                ? $this->produtos_model->getLancamentosDespesaProdutosOs($docId)
                : $this->produtos_model->getLancamentosDespesaVenda($docId);
            $obsExtraDespesa = ($contabilizarCusto && $custoCancelado > 0.004)
                ? ('Avaria contabilizada na troca de ' . $qtdCancelar . 'x ' . $descItemFull . ' por ' . $descNovoFull)
                : ('Custo ajustado após troca de ' . $qtdCancelar . 'x ' . $descItemFull . ' por ' . $descNovoFull);
            $resDespesa = $this->refaturarDespesasDocumento(
                $docTipo === 'os' ? 'os' : 'venda',
                $docId,
                $docRow,
                $despesas,
                $novoCustoTotal,
                $dataDocOriginal,
                $estavaFaturada,
                $novoBrutoProdutos,
                $custoAvariasTotal,
                $obsExtraDespesa
            );

            $this->db->trans_complete();

            if ($this->db->trans_status() === false) {
                return ['status' => 500, 'body' => ['result' => false, 'message' => 'Erro ao registrar troca por outro produto no banco de dados.']];
            }

            $this->load->model('vendedores_model');
            $abaterLucro = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
            $this->vendedores_model->sincronizarObservacaoComissao($docTipo === 'os' ? 'os' : 'venda', (int) $docId, null, $abaterLucro);
            $this->vendedores_model->sincronizarCarteiraDocumento($docTipo === 'os' ? 'os' : 'venda', (int) $docId, true);

            $produtoAtualizado = $this->produtos_model->getById($idProdutos);
            log_info(sprintf(
                'HISTÓRICO PRODUTO: Troca por outro produto na %s (%sx #%d -> %sx #%d | Dif: R$ %s | Custo avaria contab.: %s | Destino: %s)',
                $rotuloDoc,
                (string) $qtdCancelar,
                $idProdutos,
                (string) $qtdNovo,
                $novoProdutoId,
                number_format($diferenca, 2, ',', '.'),
                $contabilizarCusto ? 'SIM' : 'NAO',
                $destinoRegistrado
            ));

            return [
                'status' => 200,
                'body' => [
                    'result' => true,
                    'tipo_origem' => $docTipo === 'os' ? 'os' : 'venda',
                    'message' => 'Troca por outro produto realizada com sucesso!',
                    'estoque_atual' => $produtoAtualizado ? (int) $produtoAtualizado->estoque : (int) $produto->estoque,
                    'detalhes' => [
                        'tipoOrigem' => $docTipo === 'os' ? 'os' : 'venda',
                        'idVendas' => $docId,
                        'idOs' => $docTipo === 'os' ? $docId : null,
                        'idDocumento' => $docId,
                        'urlVenda' => site_url(($docTipo === 'os' ? 'os' : 'vendas') . '/visualizar/' . $docId),
                        'urlDocumento' => site_url(($docTipo === 'os' ? 'os' : 'vendas') . '/visualizar/' . $docId),
                        'urlCliente' => $clienteId > 0 ? site_url('clientes/visualizar/' . $clienteId . '?aba=devolucoes') : '',
                        'urlDevolucaoFornecedor' => $enviarDevolucaoPc ? site_url('pedido_compra?tab=devolucao') : '',
                        'enviouDevolucaoPc' => $enviarDevolucaoPc,
                        'trocaRealizada' => true,
                        'trocaModo' => 'outro',
                        'produtoSubstituto' => $descNovoFull,
                        'contabilizouCusto' => $contabilizarCusto,
                        'diferencaTroca' => $diferenca,
                        'dataVenda' => date('d/m/Y', strtotime($dataDocOriginal)),
                        'motivo' => 'troca',
                        'fornecedor' => $fornecedor,
                        'retornouEstoque' => false,
                        'qtdCancelada' => $qtdCancelar,
                        'valorCanceladoItem' => $valorTrocaTotal,
                        'novoTotalVenda' => $novoBruto,
                        'novoLiquidoVenda' => $novoLiquido,
                        'vendaCanceladaTotalmente' => false,
                        'novoCustoDespesa' => $novoCustoTotal,
                        'despesaMantidaPorAvaria' => $contabilizarCusto && $custoCancelado > 0.004,
                        'destinoFinanceiro' => $destinoRegistrado,
                        'valorExcedentePago' => $valorExcedentePago,
                        'valorCreditado' => $valorCreditado,
                        'valorDevolvido' => $valorDevolvido,
                        'valorAbatido' => $valorAbatido,
                        'valorDebitoGerado' => $valorDebitoGerado,
                        'creditoUsadoTroca' => $creditoUsadoTroca,
                        'debitosAbatidos' => $debitosAbatidos,
                        'saldoFinalCliente' => $saldoFinalCliente,
                        'sobraPagaDespesa' => $resDespesa['sobra_paga'],
                        'creditoAplicado' => $resDespesa['credito_aplicado'],
                        'creditoRestante' => $resDespesa['credito_restante'],
                        'despesasAbatidas' => $resDespesa['despesas_abatidas'],
                    ],
                ],
            ];
        }

        // Modo "mesma": troca pela mesma peça com defeito (custo da avaria opcional, padrão Não)
        $this->db->trans_start();

        $estAntesTroca = $this->produtos_model->getEstoqueAtualItem($idProdutos, $varIdCancel);
        $this->produtos_model->updateEstoque($idProdutos, $qtdCancelar, '-', $varIdCancel);
        $estDepoisTroca = $this->produtos_model->getEstoqueAtualItem($idProdutos, $varIdCancel);

        $this->produtos_model->registrarMovimentacaoEstoque(
            $idProdutos,
            'saida',
            (int) round((float) $qtdCancelar),
            $estAntesTroca,
            $estDepoisTroca,
            'Troca de peça com defeito',
            $usuarioNome,
            $varIdCancel ?: null,
            $item->variacao_nome ?? null,
            $docTipo === 'os' ? 'os' : 'venda',
            $docId,
            $nomeCliDocFinal
        );
        log_info('TROCA: Produto id ' . $idProdutos . ($varIdCancel > 0 ? ' (variação ' . $varIdCancel . ')' : '') . ' retirado novamente (-' . $qtdCancelar . ' un.) por troca na ' . $rotuloDoc);

        $itemCanceladoId = $this->cliente_saldo_model->registrarItemCancelado([
            'tipo_origem' => $docTipo === 'os' ? 'os' : 'venda',
            'vendas_id' => $docTipo === 'venda' ? $docId : null,
            'os_id' => $docTipo === 'os' ? $docId : null,
            'clientes_id' => $clienteId ?: null,
            'produtos_id' => $idProdutos,
            'produto_descricao' => $produto->descricao,
            'variacao_nome' => $item->variacao_nome ?? null,
            'quantidade' => $qtdCancelar,
            'valor_unitario' => $valorUnitarioEfetivo,
            'valor_total' => $valorTrocaTotal,
            'custo_unitario' => $custoUnitItem,
            'custo_total' => $custoCancelado,
            'contabilizar_custo' => $contabilizarCusto ? 1 : 0,
            'motivo' => 'troca',
            'retornou_estoque' => 0,
            'destino_financeiro' => 'troca_peca',
            'valor_financeiro' => 0.00,
            'detalhes_financeiros' => $contabilizarCusto ? 'Troca de peça com custo contabilizado' : 'Troca de peça sem custo de avaria',
            'observacao' => $observacao,
            'fornecedor' => $fornecedor !== '' ? $fornecedor : null,
            'troca_meta' => [
                'modo' => 'mesma',
                'orig_variacao_id' => $varIdCancel,
                'contabilizar_custo' => $contabilizarCusto ? 1 : 0,
                'estava_faturada' => $estavaFaturada ? 1 : 0,
            ],
            'usuarios_id' => $usuarioId,
        ]);

        if ($enviarDevolucaoPc) {
            $obsTrocaPc = $observacao !== '' ? ('Troca de peça - ' . $observacao) : 'Troca de peça com defeito';
            $this->devolucao_fornecedor_model->registrarAvaria([
                'origem_tipo' => $docTipo === 'os' ? 'os' : 'venda',
                'origem_id' => $docId,
                'item_cancelado_id' => $itemCanceladoId,
                'produtos_id' => $idProdutos,
                'produto_descricao' => $produto->descricao,
                'variacao_nome' => $item->variacao_nome ?? null,
                'fornecedor' => $fornecedor,
                'quantidade' => $qtdCancelar,
                'custo_unitario' => $custoUnitItem,
                'observacao' => $obsTrocaPc,
                'usuarios_id' => $usuarioId,
                'usuario_nome' => $usuarioNome,
            ]);
        }

        $resDespesa = [
            'sobra_paga' => 0.0,
            'credito_aplicado' => 0.0,
            'credito_restante' => 0.0,
            'despesas_abatidas' => [],
        ];
        $itensDoc = $docTipo === 'os'
            ? ($this->os_model->getProdutos($docId) ?: [])
            : ($this->vendas_model->getProdutos($docId) ?: []);
        $novoBrutoProdutos = 0.0;
        $novoCustoProdutosRestantes = 0.0;
        foreach ($itensDoc as $ir) {
            $qIr = (float) ($ir->quantidade ?: 0);
            $novoBrutoProdutos += item_valor_liquido($ir);
            $custoIr = isset($ir->precoCompra) ? (float) $ir->precoCompra : 0.0;
            $novoCustoProdutosRestantes += ($custoIr * $qIr);
        }
        $novoBrutoProdutos = round($novoBrutoProdutos, 2);
        $novoCustoProdutosRestantes = round($novoCustoProdutosRestantes, 2);

        $custoAvariasTotal = $this->cliente_saldo_model->getCustoAvariasContabilizadasDocumento($docTipo, $docId);
        $novoCustoTotal = round($novoCustoProdutosRestantes + $custoAvariasTotal, 2);

        if ($contabilizarCusto) {
            $despesas = $docTipo === 'os'
                ? $this->produtos_model->getLancamentosDespesaProdutosOs($docId)
                : $this->produtos_model->getLancamentosDespesaVenda($docId);
            $obsExtraDespesa = $custoCancelado > 0.004
                ? ('Custo adicional por troca de peça (' . $qtdCancelar . 'x ' . $descItemFull . ($fornecedor !== '' ? ' | Fornecedor: ' . $fornecedor : '') . ')')
                : '';
            $resDespesa = $this->refaturarDespesasDocumento(
                $docTipo === 'os' ? 'os' : 'venda',
                $docId,
                $docRow,
                $despesas,
                $novoCustoTotal,
                $dataDocOriginal,
                $estavaFaturada,
                $novoBrutoProdutos,
                $custoAvariasTotal,
                $obsExtraDespesa
            );
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return [
                'status' => 500,
                'body' => ['result' => false, 'message' => 'Erro ao registrar troca de peça no banco de dados.'],
            ];
        }

        if ($contabilizarCusto) {
            $this->load->model('vendedores_model');
            $abaterLucro = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
            $this->vendedores_model->sincronizarObservacaoComissao($docTipo === 'os' ? 'os' : 'venda', (int) $docId, null, $abaterLucro);
            $this->vendedores_model->sincronizarCarteiraDocumento($docTipo === 'os' ? 'os' : 'venda', (int) $docId, true);
        }

        $produtoAtualizado = $this->produtos_model->getById($idProdutos);
        log_info(sprintf(
            'HISTÓRICO PRODUTO: Registrou troca de %s un. do produto #%d na %s (Custo avaria contab.: %s | Novo custo despesa: R$ %s)',
            (string) $qtdCancelar,
            $idProdutos,
            $rotuloDoc,
            $contabilizarCusto ? 'SIM' : 'NAO',
            number_format($novoCustoTotal, 2, ',', '.')
        ));

        return [
            'status' => 200,
            'body' => [
                'result' => true,
                'tipo_origem' => $docTipo === 'os' ? 'os' : 'venda',
                'message' => 'Troca de peça registrada com sucesso!',
                'estoque_atual' => $produtoAtualizado ? (int) $produtoAtualizado->estoque : (int) $produto->estoque,
                'detalhes' => [
                    'tipoOrigem' => $docTipo === 'os' ? 'os' : 'venda',
                    'idVendas' => $docId,
                    'idOs' => $docTipo === 'os' ? $docId : null,
                    'idDocumento' => $docId,
                    'urlVenda' => site_url(($docTipo === 'os' ? 'os' : 'vendas') . '/visualizar/' . $docId),
                    'urlDocumento' => site_url(($docTipo === 'os' ? 'os' : 'vendas') . '/visualizar/' . $docId),
                    'urlCliente' => $clienteId > 0 ? site_url('clientes/visualizar/' . $clienteId . '?aba=devolucoes') : '',
                    'urlDevolucaoFornecedor' => $enviarDevolucaoPc ? site_url('pedido_compra?tab=devolucao') : '',
                    'enviouDevolucaoPc' => $enviarDevolucaoPc,
                    'trocaRealizada' => true,
                    'trocaModo' => 'mesma',
                    'contabilizouCusto' => $contabilizarCusto,
                    'dataVenda' => date('d/m/Y', strtotime($dataDocOriginal)),
                    'motivo' => 'troca',
                    'fornecedor' => $fornecedor,
                    'retornouEstoque' => false,
                    'qtdCancelada' => $qtdCancelar,
                    'valorCanceladoItem' => $valorTrocaTotal,
                    'novoTotalVenda' => round((float) ($docRow->valorTotal ?? 0), 2),
                    'novoLiquidoVenda' => round((float) ($docRow->valor_desconto ?? $docRow->valorTotal ?? 0), 2),
                    'vendaCanceladaTotalmente' => false,
                    'novoCustoDespesa' => $novoCustoTotal,
                    'despesaMantidaPorAvaria' => $contabilizarCusto && $estavaFaturada && $custoCancelado > 0.004,
                    'destinoFinanceiro' => 'troca_peca',
                    'valorExcedentePago' => 0.0,
                    'valorCreditado' => 0.0,
                    'valorDevolvido' => 0.0,
                    'valorAbatido' => 0.0,
                    'valorDebitoGerado' => 0.0,
                    'creditoUsadoTroca' => 0.0,
                    'debitosAbatidos' => [],
                    'saldoFinalCliente' => 0.0,
                    'sobraPagaDespesa' => $resDespesa['sobra_paga'],
                    'creditoAplicado' => $resDespesa['credito_aplicado'],
                    'creditoRestante' => $resDespesa['credito_restante'],
                    'despesasAbatidas' => $resDespesa['despesas_abatidas'],
                ],
            ],
        ];
    }

    /**
     * Estorna/desfaz uma troca registrada em vendas_itens_cancelados, restaurando estoque,
     * itens da Venda/O.S., receitas, despesas automáticas, saldo de crédito do cliente e pendência de fornecedor.
     */
    public function estornar_troca()
    {
        $idOcorrencia = (int) $this->input->post('id');
        if ($idOcorrencia <= 0) {
            return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Identificador da troca inválido.']));
        }

        $this->load->model('cliente_saldo_model');
        $this->load->model('devolucao_fornecedor_model');
        $this->load->model('vendas_model');
        $this->load->model('os_model');
        $this->cliente_saldo_model->ensureSchema();
        $this->devolucao_fornecedor_model->ensureSchema();

        $oc = $this->db->where('id', $idOcorrencia)->limit(1)->get('vendas_itens_cancelados')->row();
        if (! $oc || strtolower((string) ($oc->motivo ?? '')) !== 'troca') {
            return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Registro de troca não encontrado.']));
        }

        $docTipo = (($oc->tipo_origem ?? '') === 'os' || (! empty($oc->os_id) && empty($oc->vendas_id))) ? 'os' : 'venda';
        $docId = $docTipo === 'os' ? (int) ($oc->os_id ?? 0) : (int) ($oc->vendas_id ?? 0);
        $perm = $this->session->userdata('permissao');
        $temPerm = $docTipo === 'os'
            ? (($this->permission->checkPermission($perm, 'eProduto') || $this->permission->checkPermission($perm, 'eOs')) && $this->permission->checkPermission($perm, 'cancelarOs'))
            : (($this->permission->checkPermission($perm, 'eProduto') || $this->permission->checkPermission($perm, 'eVenda')) && $this->permission->checkPermission($perm, 'cancelarVenda'));

        if (! $temPerm) {
            return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para estornar esta troca.']));
        }

        $docRow = $docTipo === 'os' ? $this->os_model->getById($docId) : $this->vendas_model->getById($docId);
        if (! $docRow) {
            return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Documento associado não encontrado.']));
        }
        if (strtolower((string) ($docRow->status ?? '')) === 'cancelado') {
            return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Não é possível estornar troca de documento cancelado.']));
        }

        // Bloqueia se já houve devolução ao fornecedor efetivada
        if ($this->db->table_exists('avarias_fornecedor_itens')) {
            $afiRows = $this->db->where('item_cancelado_id', $idOcorrencia)->get('avarias_fornecedor_itens')->result() ?: [];
            foreach ($afiRows as $afi) {
                if ((float) ($afi->quantidade_devolvida ?? 0) > 0.0001 || strtolower((string) ($afi->status ?? '')) === 'devolvido') {
                    return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(422)
                        ->set_output(json_encode(['result' => false, 'message' => 'Esta troca já foi devolvida ao fornecedor e não pode ser estornada automaticamente.']));
                }
            }
        }

        $meta = [];
        if (! empty($oc->troca_meta)) {
            $decoded = json_decode((string) $oc->troca_meta, true);
            if (is_array($decoded)) {
                $meta = $decoded;
            }
        }
        $modo = (($meta['modo'] ?? 'mesma') === 'outro') ? 'outro' : 'mesma';
        if (empty($meta) && ($oc->destino_financeiro ?? '') !== 'troca_peca') {
            return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Esta troca antiga não possui metadados suficientes para estorno automático.']));
        }

        $valorAbatido = round((float) ($meta['valor_abatido'] ?? 0), 2);
        if ($valorAbatido > 0.009) {
            return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Esta troca abateu débitos de outras contas. Estorne manualmente os lançamentos antes de desfazer.']));
        }

        $clienteId = (int) ($oc->clientes_id ?? ($docRow->clientes_id ?? 0));
        $valorCreditado = round((float) ($meta['valor_creditado'] ?? 0), 2);
        $creditoUsado = round((float) ($meta['credito_usado'] ?? 0), 2);
        $contabCusto = ! empty($meta['contabilizar_custo']) || ! empty($oc->contabilizar_custo);
        $estavaFaturada = (int) ($docRow->faturado ?? 0) === 1;
        $dataDocOriginal = $docTipo === 'os'
            ? ((! empty($docRow->dataInicial) && $docRow->dataInicial !== '0000-00-00') ? date('Y-m-d', strtotime($docRow->dataInicial)) : date('Y-m-d'))
            : ((! empty($docRow->dataVenda) && $docRow->dataVenda !== '0000-00-00') ? date('Y-m-d', strtotime($docRow->dataVenda)) : date('Y-m-d'));
        $usuarioId = (int) $this->session->userdata('id_admin') ?: null;
        $usuarioNome = (string) ($this->session->userdata('nome_admin') ?: '');
        $rotuloDoc = $docTipo === 'os' ? ('O.S. #' . $docId) : ('Venda #' . $docId);
        $nomeCliDoc = trim(html_entity_decode(strip_tags((string) ($docRow->nomeCliente ?? '')), ENT_QUOTES, 'UTF-8')) ?: 'Consumidor Final';

        $this->db->trans_start();

        if ($valorCreditado > 0.009) {
            if ($clienteId <= 0) {
                $this->db->trans_rollback();
                return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(422)
                    ->set_output(json_encode(['result' => false, 'message' => 'Cliente inválido para estornar crédito gerado pela troca.']));
            }
            $saldoAtual = $this->cliente_saldo_model->getSaldoForUpdate($clienteId);
            if ($saldoAtual + 0.009 < $valorCreditado) {
                $this->db->trans_rollback();
                return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(422)
                    ->set_output(json_encode(['result' => false, 'message' => 'O cliente já utilizou parte do crédito gerado nesta troca (saldo atual: R$ ' . number_format($saldoAtual, 2, ',', '.') . ').']));
            }
            $debEst = $this->cliente_saldo_model->debitar(
                $clienteId,
                $valorCreditado,
                'estorno_troca',
                $docTipo,
                $docId,
                'Estorno de crédito por cancelamento de troca — ' . $rotuloDoc,
                $usuarioId
            );
            if (empty($debEst['ok'])) {
                $this->db->trans_rollback();
                return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(422)
                    ->set_output(json_encode(['result' => false, 'message' => $debEst['msg'] ?? 'Falha ao estornar crédito do cliente.']));
            }
        }

        if ($creditoUsado > 0.009 && $clienteId > 0) {
            $credEst = $this->cliente_saldo_model->creditar(
                $clienteId,
                $creditoUsado,
                'estorno_uso_troca',
                $docTipo,
                $docId,
                'Devolução de crédito usado na troca estornada — ' . $rotuloDoc,
                $usuarioId
            );
            if (empty($credEst['ok'])) {
                $this->db->trans_rollback();
                return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(422)
                    ->set_output(json_encode(['result' => false, 'message' => $credEst['msg'] ?? 'Falha ao devolver crédito ao cliente.']));
            }
        }

        $origProdId = (int) ($oc->produtos_id ?? 0);
        $origQtd = round((float) ($oc->quantidade ?? 0), 2);
        $origVarId = (int) ($meta['orig_variacao_id'] ?? 0);
        $origVarNome = (string) ($meta['orig_variacao_nome'] ?? ($oc->variacao_nome ?? ''));

        if ($modo === 'mesma') {
            $estAntes = $this->produtos_model->getEstoqueAtualItem($origProdId, $origVarId);
            $this->produtos_model->updateEstoque($origProdId, $origQtd, '+', $origVarId);
            $estDepois = $this->produtos_model->getEstoqueAtualItem($origProdId, $origVarId);
            $this->produtos_model->registrarMovimentacaoEstoque(
                $origProdId,
                'entrada',
                (int) round($origQtd),
                $estAntes,
                $estDepois,
                'Estorno de troca de peça',
                $usuarioNome,
                $origVarId ?: null,
                $origVarNome !== '' ? $origVarNome : null,
                $docTipo,
                $docId,
                $nomeCliDoc
            );
        } else {
            $novoItemId = (int) ($meta['novo_item_id'] ?? 0);
            $novoProdId = (int) ($meta['novo_produto_id'] ?? 0);
            $novoVarId = (int) ($meta['novo_variacao_id'] ?? 0);
            $novoVarNome = (string) ($meta['novo_variacao_nome'] ?? '');
            $novoQtd = round((float) ($meta['novo_qtd'] ?? 0), 2);
            $origPrecoUnit = round((float) ($meta['orig_preco_unit'] ?? $oc->valor_unitario ?? 0), 2);
            $origPrecoCompra = round((float) ($meta['orig_preco_compra'] ?? $oc->custo_unitario ?? 0), 2);
            $origSubTrocado = round((float) ($meta['orig_sub_trocado'] ?? $oc->valor_total ?? ($origQtd * $origPrecoUnit)), 2);

            // 1. Devolve estoque do produto substituto
            if ($novoProdId > 0 && $novoQtd > 0) {
                $estAntesN = $this->produtos_model->getEstoqueAtualItem($novoProdId, $novoVarId);
                $this->produtos_model->updateEstoque($novoProdId, $novoQtd, '+', $novoVarId);
                $estDepoisN = $this->produtos_model->getEstoqueAtualItem($novoProdId, $novoVarId);
                $this->produtos_model->registrarMovimentacaoEstoque(
                    $novoProdId,
                    'entrada',
                    (int) round($novoQtd),
                    $estAntesN,
                    $estDepoisN,
                    'Estorno de troca por outro produto',
                    $usuarioNome,
                    $novoVarId ?: null,
                    $novoVarNome !== '' ? $novoVarNome : null,
                    $docTipo,
                    $docId,
                    $nomeCliDoc
                );
            }

            // 2. Remove o item substituto da Venda/O.S.
            $tblItens = $docTipo === 'os' ? 'produtos_os' : 'itens_de_vendas';
            $pkItens = $docTipo === 'os' ? 'idProdutos_os' : 'idItens';
            $fkDoc = $docTipo === 'os' ? 'os_id' : 'vendas_id';
            if ($novoItemId > 0) {
                $this->db->where($pkItens, $novoItemId)->where($fkDoc, $docId)->delete($tblItens);
            }

            // 3. Restaura o item original na Venda/O.S.
            $this->db->where($fkDoc, $docId)->where('produtos_id', $origProdId);
            if ($origVarId > 0) {
                $this->db->where('variacao_id', $origVarId);
            } else {
                $this->db->group_start()->where('variacao_id IS NULL', null, false)->or_where('variacao_id', 0)->group_end();
            }
            $existingOrig = $this->db->limit(1)->get($tblItens)->row();
            if ($existingOrig) {
                $qtdRest = round((float) ($existingOrig->quantidade ?? 0) + $origQtd, 2);
                $subRest = round((float) ($existingOrig->subTotal ?? 0) + $origSubTrocado, 2);
                $this->db->where($pkItens, (int) $existingOrig->{$pkItens})->update($tblItens, [
                    'quantidade' => $qtdRest,
                    'subTotal' => $subRest,
                ]);
            } else {
                $origBruto = round($origQtd * $origPrecoUnit, 2);
                $origDesc = round(max(0.0, $origBruto - $origSubTrocado), 2);
                $insOrig = [
                    'quantidade' => $origQtd,
                    'subTotal' => $origSubTrocado,
                    'desconto' => $origDesc,
                    'tipo_desconto' => 'real',
                    'produtos_id' => $origProdId,
                    'preco' => $origPrecoUnit,
                    $fkDoc => $docId,
                    'variacao_id' => $origVarId > 0 ? $origVarId : null,
                    'variacao_nome' => $origVarNome !== '' ? mb_substr($origVarNome, 0, 120) : null,
                    'preco_compra' => $origPrecoCompra,
                ];
                if ($docTipo === 'os') {
                    $insOrig['descricao'] = mb_substr(trim((string) ($oc->produto_descricao ?? 'Produto') . ($origVarNome !== '' ? ' - ' . $origVarNome : '')), 0, 255);
                }
                $this->db->insert($tblItens, $insOrig);
            }

            // 4. Remove lançamentos financeiros criados pela troca
            $lancCriados = array_values(array_filter(array_map('intval', (array) ($meta['lancamentos_criados_ids'] ?? []))));
            if (! empty($lancCriados)) {
                $this->db->where_in('idLancamentos', $lancCriados)->delete('lancamentos');
            }
        }

        // 5. Remove pendência de devolução ao fornecedor ainda não enviada
        if ($this->db->table_exists('avarias_fornecedor_itens')) {
            $this->db->where('item_cancelado_id', $idOcorrencia)->where('quantidade_devolvida <=', 0)->delete('avarias_fornecedor_itens');
        }

        // 6. Exclui o registro da troca
        $this->db->where('id', $idOcorrencia)->delete('vendas_itens_cancelados');

        // 7. Recalcula totais e receitas/despesas quando necessário
        $itensDepois = $docTipo === 'os'
            ? ($this->os_model->getProdutos($docId) ?: [])
            : ($this->vendas_model->getProdutos($docId) ?: []);
        $novoBrutoProdutos = 0.0;
        $novoCustoProdutosRestantes = 0.0;
        foreach ($itensDepois as $ir) {
            $qIr = (float) ($ir->quantidade ?: 0);
            $novoBrutoProdutos += item_valor_liquido($ir);
            $custoIr = isset($ir->precoCompra) ? (float) $ir->precoCompra : 0.0;
            $novoCustoProdutosRestantes += ($custoIr * $qIr);
        }
        $novoBrutoServicos = 0.0;
        if ($docTipo === 'os') {
            foreach ($this->os_model->getServicos($docId) ?: [] as $sr) {
                $novoBrutoServicos += item_valor_liquido($sr);
            }
        }
        $novoBruto = round($novoBrutoProdutos + $novoBrutoServicos, 2);
        $novoCustoProdutosRestantes = round($novoCustoProdutosRestantes, 2);

        if ($modo === 'outro') {
            $tipoDescDoc = (($docRow->tipo_desconto ?? 'real') === 'porcento') ? 'porcento' : 'real';
            $descAtualDoc = (float) ($docRow->desconto ?? 0);
            $novoDescontoReal = 0.0;
            $novoDescontoInput = 0.0;
            if ($descAtualDoc <= 0 && (float) ($docRow->valorTotal ?? 0) > 0 && (float) ($docRow->valor_desconto ?? 0) > (float) $docRow->valorTotal) {
                $acrescimoRatio = ((float) $docRow->valor_desconto - (float) $docRow->valorTotal) / (float) $docRow->valorTotal;
                $novoLiquido = round($novoBruto * (1 + $acrescimoRatio), 2);
            } elseif ($tipoDescDoc === 'porcento') {
                $pct = min(100.0, max(0.0, $descAtualDoc));
                $novoDescontoReal = round($novoBruto * $pct / 100, 2);
                $novoLiquido = round(max(0.0, $novoBruto - $novoDescontoReal), 2);
                $novoDescontoInput = $pct;
            } else {
                $novoDescontoReal = round(min($novoBruto, max(0.0, $descAtualDoc)), 2);
                $novoLiquido = round(max(0.0, $novoBruto - $novoDescontoReal), 2);
                $novoDescontoInput = $novoDescontoReal;
            }

            if ($docTipo === 'os') {
                $this->db->where('idOs', $docId)->update('os', [
                    'valorTotal' => $novoBruto,
                    'desconto' => $novoDescontoInput,
                    'valor_desconto' => $novoLiquido,
                ]);
            } else {
                $this->db->where('idVendas', $docId)->update('vendas', [
                    'valorTotal' => $novoBruto,
                    'desconto' => $novoDescontoInput,
                    'valor_desconto' => $novoLiquido,
                    'dataVenda' => $dataDocOriginal,
                ]);
            }

            if ($estavaFaturada && (float) ($meta['diferenca'] ?? 0) < -0.009 && ($meta['acao_diferenca'] ?? '') !== 'sem_ajuste') {
                $receitas = $docTipo === 'os'
                    ? $this->produtos_model->getLancamentosReceitaOs($docId, $docRow->lancamento ?? null)
                    : $this->produtos_model->getLancamentosReceitaVenda($docId, $docRow->lancamentos_id ?? null);
                $this->refaturarReceitasDocumento($docTipo, $docId, $receitas, $novoBruto, $novoDescontoReal, $novoLiquido, $dataDocOriginal, 'Receita restaurada após estorno de troca');
            }
        }

        if ($modo === 'outro' || $contabCusto) {
            $custoAvariasTotal = $this->cliente_saldo_model->getCustoAvariasContabilizadasDocumento($docTipo, $docId);
            $novoCustoTotal = round($novoCustoProdutosRestantes + $custoAvariasTotal, 2);
            $despesas = $docTipo === 'os'
                ? $this->produtos_model->getLancamentosDespesaProdutosOs($docId)
                : $this->produtos_model->getLancamentosDespesaVenda($docId);
            $this->refaturarDespesasDocumento(
                $docTipo,
                $docId,
                $docRow,
                $despesas,
                $novoCustoTotal,
                $dataDocOriginal,
                $estavaFaturada,
                $novoBrutoProdutos,
                $custoAvariasTotal,
                'Custo restaurado após estorno de troca'
            );
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return $this->output->set_content_type('application/json', 'utf-8')->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Erro ao estornar troca no banco de dados.']));
        }

        $this->load->model('vendedores_model');
        $abaterLucro = ! isset($this->data['configuration']['comissao_abater_lucro']) || ! empty($this->data['configuration']['comissao_abater_lucro']);
        $this->vendedores_model->sincronizarObservacaoComissao($docTipo, $docId, null, $abaterLucro);
        $this->vendedores_model->sincronizarCarteiraDocumento($docTipo, $docId, true);

        log_info('ESTORNO TROCA: Troca #' . $idOcorrencia . ' desfeita na ' . $rotuloDoc . ' (modo: ' . $modo . ').');

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode(['result' => true, 'message' => 'Troca estornada com sucesso!']));
    }

    /**
     * Aplica crédito, devolução em dinheiro ou abatimento de saldo devedor após cancelamento de item de Venda/O.S.
     */
    private function processarDestinoFinanceiroCancelamento(
        $docTipo,
        $docId,
        $docLabel,
        $clienteId,
        $usuarioId,
        $motivo,
        $motivoTexto,
        $qtdCancelar,
        $descItemFull,
        $valorExcedentePago,
        $destinoFinRaw,
        $sobraDestino,
        array $debitoIdsPost,
        array $idsReceitasDoc,
        $valorCanceladoItem,
        $estavaFaturada
    ): array {
        $destinoRegistrado = $estavaFaturada ? 'ajuste_pendente' : 'sem_financeiro';
        $valorFinanceiroReg = $estavaFaturada ? $valorCanceladoItem : 0.0;
        $detalhesFinArr = [];
        $valorCreditadoCliente = 0.0;
        $valorDevolvidoDinheiro = 0.0;
        $valorAbatidoCliente = 0.0;
        $debitosAbatidosLista = [];
        $saldoFinalCliente = $clienteId > 0 ? $this->cliente_saldo_model->getSaldo($clienteId) : 0.0;

        if ($valorExcedentePago > 0.009) {
            $valorFinanceiroReg = $valorExcedentePago;
            if ($destinoFinRaw === 'credito') {
                $tipoMov = $motivo === 'avaria' ? 'credito_avaria' : ($motivo === 'troca' ? 'credito_troca' : 'credito_devolucao');
                $credRes = $this->cliente_saldo_model->creditar(
                    $clienteId,
                    $valorExcedentePago,
                    $tipoMov,
                    $docTipo,
                    $docId,
                    'Crédito por ' . $motivoTexto . ' de ' . $qtdCancelar . 'x ' . $descItemFull . ' — ' . $docLabel,
                    $usuarioId
                );
                if (! $credRes['ok']) {
                    return ['erro' => $credRes['msg'] ?? 'Erro ao creditar saldo do cliente.'];
                }
                $destinoRegistrado = 'credito';
                $valorCreditadoCliente = $valorExcedentePago;
                $saldoFinalCliente = (float) $credRes['saldo_posterior'];
                $detalhesFinArr[] = 'Creditado R$ ' . number_format($valorExcedentePago, 2, ',', '.') . ' no saldo do cliente';
            } elseif ($destinoFinRaw === 'devolucao') {
                if ($clienteId > 0) {
                    $this->cliente_saldo_model->registrarDevolucaoDinheiro(
                        $clienteId,
                        $valorExcedentePago,
                        $docTipo,
                        $docId,
                        'Devolução em dinheiro por ' . $motivoTexto . ' de ' . $qtdCancelar . 'x ' . $descItemFull . ' — ' . $docLabel,
                        $usuarioId
                    );
                }
                $destinoRegistrado = 'devolucao_dinheiro';
                $valorDevolvidoDinheiro = $valorExcedentePago;
                $detalhesFinArr[] = 'Devolvido R$ ' . number_format($valorExcedentePago, 2, ',', '.') . ' em dinheiro ao cliente';
            } elseif ($destinoFinRaw === 'abatimento') {
                $tipoMov = $motivo === 'avaria' ? 'credito_avaria' : ($motivo === 'troca' ? 'credito_troca' : 'credito_devolucao');
                $credRes = $this->cliente_saldo_model->creditar(
                    $clienteId,
                    $valorExcedentePago,
                    $tipoMov,
                    $docTipo,
                    $docId,
                    'Crédito por ' . $motivoTexto . ' para abatimento de débito — ' . $docLabel,
                    $usuarioId
                );
                if (! $credRes['ok']) {
                    return ['erro' => $credRes['msg'] ?? 'Erro ao processar abatimento.'];
                }

                $abatRes = $this->cliente_saldo_model->abaterDebitosSelecionados(
                    $clienteId,
                    $valorExcedentePago,
                    $debitoIdsPost,
                    $usuarioId,
                    $idsReceitasDoc,
                    $docTipo,
                    $docId,
                    $docLabel
                );

                $valorAbatidoCliente = (float) ($abatRes['valor_abatido'] ?? 0);
                $debitosAbatidosLista = (array) ($abatRes['detalhes'] ?? []);
                $saldoFinalCliente = (float) ($abatRes['saldo_final'] ?? 0);
                $sobra = round(max(0.0, $valorExcedentePago - $valorAbatidoCliente), 2);

                if ($valorAbatidoCliente > 0.009) {
                    $detalhesFinArr[] = 'Abatido R$ ' . number_format($valorAbatidoCliente, 2, ',', '.') . ' em débito(s) do cliente';
                }

                if ($sobra > 0.009) {
                    if ($sobraDestino === 'devolucao') {
                        $debSobra = $this->cliente_saldo_model->debitar(
                            $clienteId,
                            $sobra,
                            'devolucao_saldo',
                            $docTipo,
                            $docId,
                            'Devolução da sobra em dinheiro — ' . $docLabel,
                            $usuarioId
                        );
                        if ($debSobra['ok']) {
                            $saldoFinalCliente = (float) $debSobra['saldo_posterior'];
                            $valorDevolvidoDinheiro = $sobra;
                            $detalhesFinArr[] = 'Sobra devolvida em dinheiro: R$ ' . number_format($sobra, 2, ',', '.');
                        }
                    } else {
                        $valorCreditadoCliente = $sobra;
                        $detalhesFinArr[] = 'Sobra mantida em crédito: R$ ' . number_format($sobra, 2, ',', '.');
                    }
                }
                $destinoRegistrado = $valorAbatidoCliente > 0.009 ? 'abatimento_debito' : ($sobraDestino === 'devolucao' ? 'devolucao_dinheiro' : 'credito');
            }
        } elseif ($estavaFaturada) {
            $detalhesFinArr[] = $docTipo === 'os' ? 'Abatido do valor em aberto desta O.S.' : 'Abatido do valor em aberto desta venda';
        }

        return [
            'erro' => '',
            'destino_registrado' => $destinoRegistrado,
            'valor_financeiro' => $valorFinanceiroReg,
            'detalhes_str' => implode(' | ', $detalhesFinArr),
            'valor_creditado' => $valorCreditadoCliente,
            'valor_devolvido' => $valorDevolvidoDinheiro,
            'valor_abatido' => $valorAbatidoCliente,
            'debitos_abatidos' => $debitosAbatidosLista,
            'saldo_final' => $saldoFinalCliente,
        ];
    }

    /**
     * Atualiza as receitas associadas à Venda ou O.S. preservando se já foram pagas (baixado = 1) ou não,
     * preservando os vencimentos originais das parcelas e abatendo primeiramente parcelas pendentes.
     */
    private function refaturarReceitasDocumento($docTipo, $docId, array $receitas, $novoBruto, $novoDescontoReal, $novoLiquido, $dataDocOriginal, $notaExtra = '')
    {
        if (empty($receitas)) {
            return;
        }

        if ($novoBruto <= 0) {
            $ids = array_map(function ($r) {
                return (int) $r->idLancamentos;
            }, $receitas);
            $this->db->where_in('idLancamentos', $ids)->delete('lancamentos');
            return;
        }

        $appendObs = function ($obsAtual) use ($notaExtra) {
            $obsAtual = trim((string) ($obsAtual ?? ''));
            $notaExtra = trim((string) $notaExtra);
            if ($notaExtra === '') {
                return $obsAtual;
            }
            return $obsAtual !== '' ? ($obsAtual . ' | ' . $notaExtra) : $notaExtra;
        };

        if (count($receitas) === 1) {
            $rec = $receitas[0];
            $isPago = ((int) $rec->baixado === 1);
            $dataPag = $isPago
                ? ((! empty($rec->data_pagamento) && $rec->data_pagamento !== '0000-00-00') ? $rec->data_pagamento : $dataDocOriginal)
                : null;
            $dataVenc = (! empty($rec->data_vencimento) && $rec->data_vencimento !== '0000-00-00')
                ? $rec->data_vencimento
                : $dataDocOriginal;

            $this->db->where('idLancamentos', (int) $rec->idLancamentos)->update('lancamentos', [
                'valor' => $novoBruto,
                'desconto' => $novoDescontoReal,
                'tipo_desconto' => 'real',
                'valor_desconto' => $novoLiquido,
                'data_vencimento' => $dataVenc,
                'data_pagamento' => $dataPag,
                'baixado' => $isPago ? 1 : 0,
                'observacoes' => $appendObs($rec->observacoes ?? ''),
            ]);
            return;
        }

        $itensRec = [];
        $totalLiqAtual = 0.0;
        foreach ($receitas as $rec) {
            $liq = $this->produtos_model->calcularLiquidoLancamento($rec);
            $itensRec[] = ['row' => $rec, 'liq' => $liq, 'novo_liq' => $liq];
            $totalLiqAtual += $liq;
        }
        $totalLiqAtual = round($totalLiqAtual, 2);

        $deletedIds = [];
        $sobreviventes = [];

        if ($totalLiqAtual > $novoLiquido + 0.004) {
            $excedente = round($totalLiqAtual - $novoLiquido, 2);
            $totalCount = count($itensRec);
            foreach ($itensRec as $idx => $item) {
                $restantesDepois = $totalCount - $idx - 1;
                if ($excedente > 0.004) {
                    $podeRemover = ($item['liq'] <= $excedente + 0.004)
                        && ($novoLiquido > 0.004 || (count($sobreviventes) + $restantesDepois) > 0);
                    if ($podeRemover) {
                        $deletedIds[] = (int) $item['row']->idLancamentos;
                        $excedente = round($excedente - $item['liq'], 2);
                        continue;
                    }
                    $item['novo_liq'] = round(max(0.0, $item['liq'] - $excedente), 2);
                    $excedente = 0.0;
                }
                $sobreviventes[] = $item;
            }
        } elseif ($totalLiqAtual < $novoLiquido - 0.004) {
            $falta = round($novoLiquido - $totalLiqAtual, 2);
            $itensRec[0]['novo_liq'] = round($itensRec[0]['liq'] + $falta, 2);
            $sobreviventes = $itensRec;
        } else {
            $sobreviventes = $itensRec;
        }

        if (! empty($sobreviventes)) {
            usort($sobreviventes, function ($a, $b) {
                return (int) $a['row']->idLancamentos <=> (int) $b['row']->idLancamentos;
            });
            $firstSurvivingId = (int) $sobreviventes[0]['row']->idLancamentos;
            if ($docTipo === 'os') {
                $this->db->where('idOs', $docId)->update('os', ['lancamento' => $firstSurvivingId]);
            } else {
                $this->db->where('idVendas', $docId)->update('vendas', ['lancamentos_id' => $firstSurvivingId]);
            }
        } elseif (! empty($deletedIds)) {
            if ($docTipo === 'os') {
                $this->db->where('idOs', $docId)->update('os', ['lancamento' => null]);
            } else {
                $this->db->where('idVendas', $docId)->update('vendas', ['lancamentos_id' => null]);
            }
        }

        if (! empty($deletedIds)) {
            $this->db->where_in('idLancamentos', $deletedIds)->delete('lancamentos');
        }

        if (empty($sobreviventes)) {
            return;
        }

        $nSurv = count($sobreviventes);
        $brutoRestante = $novoBruto;
        $firstRecId = null;

        foreach ($sobreviventes as $idx => $sv) {
            $rec = $sv['row'];
            $recId = (int) $rec->idLancamentos;
            if ($firstRecId === null) {
                $firstRecId = $recId;
            }
            if ($idx === $nSurv - 1) {
                $brutoItem = round($brutoRestante, 2);
            } else {
                $brutoItem = $novoLiquido > 0 ? round($sv['novo_liq'] * $novoBruto / $novoLiquido, 2) : 0.0;
                $brutoRestante = round($brutoRestante - $brutoItem, 2);
            }
            $descItem = round(max(0.0, $brutoItem - $sv['novo_liq']), 2);
            $isPago = ((int) $rec->baixado === 1);
            $dataPag = $isPago
                ? ((! empty($rec->data_pagamento) && $rec->data_pagamento !== '0000-00-00') ? $rec->data_pagamento : $dataDocOriginal)
                : null;
            $dataVenc = (! empty($rec->data_vencimento) && $rec->data_vencimento !== '0000-00-00')
                ? $rec->data_vencimento
                : $dataDocOriginal;

            $this->db->where('idLancamentos', $recId)->update('lancamentos', [
                'valor' => $brutoItem,
                'desconto' => $descItem,
                'tipo_desconto' => 'real',
                'valor_desconto' => $sv['novo_liq'],
                'data_vencimento' => $dataVenc,
                'data_pagamento' => $dataPag,
                'baixado' => $isPago ? 1 : 0,
                'observacoes' => $appendObs($rec->observacoes ?? ''),
            ]);
        }

        if ($firstRecId !== null) {
            if ($docTipo === 'os') {
                $this->db->where('idOs', $docId)->update('os', ['lancamento' => $firstRecId]);
            } else {
                $this->db->where('idVendas', $docId)->update('vendas', ['lancamentos_id' => $firstRecId]);
            }
        }
    }

    /**
     * Atualiza a despesa de custo de produtos da Venda ou O.S. preservando o registro pago/pendente e,
     * em avarias, mantendo o custo das unidades perdidas na despesa com marcação em `valor_avaria`.
     */
    private function refaturarDespesasDocumento($docTipo, $docId, $docRow, array $despesas, $novoCustoTotal, $dataDocOriginal, $estavaFaturada, $novoBrutoProdutos, $custoAvariasTotal = 0.0, $obsExtraDespesa = '')
    {
        $resumo = [
            'sobra_paga' => 0.0,
            'credito_aplicado' => 0.0,
            'credito_restante' => 0.0,
            'despesas_abatidas' => [],
        ];

        $hasValorAvaria = $this->db->field_exists('valor_avaria', 'lancamentos');
        $hasOsIdCol = $this->db->field_exists('os_id', 'lancamentos');
        $custoAvariasReg = round(max(0.0, (float) $custoAvariasTotal), 2);
        $descDespesaProd = $docTipo === 'os'
            ? ('OS Nº ' . $docId . ' - Produtos')
            : ('Venda Nº ' . $docId . ' - Produtos');
        $rotuloDoc = $docTipo === 'os' ? ('O.S. Nº ' . $docId) : ('Venda Nº ' . $docId);

        $dataRefDespesa = '';
        foreach ($despesas as $d) {
            if (! empty($d->data_vencimento) && $d->data_vencimento !== '0000-00-00') {
                $dataRefDespesa = date('Y-m-d', strtotime((string) $d->data_vencimento));
                break;
            }
        }
        if ($dataRefDespesa === '' && $docTipo === 'os' && is_object($docRow) && ! empty($docRow->data_faturamento) && $docRow->data_faturamento !== '0000-00-00') {
            $dataRefDespesa = date('Y-m-d', strtotime((string) $docRow->data_faturamento));
        }
        if ($dataRefDespesa === '') {
            $recRefRows = $docTipo === 'os'
                ? $this->produtos_model->getLancamentosReceitaOs($docId, is_object($docRow) ? ($docRow->lancamento ?? null) : null)
                : $this->produtos_model->getLancamentosReceitaVenda($docId, is_object($docRow) ? ($docRow->lancamentos_id ?? null) : null);
            foreach ($recRefRows as $rr) {
                if (! empty($rr->data_pagamento) && $rr->data_pagamento !== '0000-00-00') {
                    $dataRefDespesa = date('Y-m-d', strtotime((string) $rr->data_pagamento));
                    break;
                }
                if (! empty($rr->data_vencimento) && $rr->data_vencimento !== '0000-00-00') {
                    $dataRefDespesa = date('Y-m-d', strtotime((string) $rr->data_vencimento));
                    break;
                }
            }
        }
        if ($dataRefDespesa === '') {
            $dataRefDespesa = date('Y-m-d');
        }

        $despesasPagas = [];
        $despesasPendentes = [];
        $idsDespesaDoc = [];
        $totalPago = 0.0;

        foreach ($despesas as $d) {
            $idsDespesaDoc[] = (int) $d->idLancamentos;
            if ((int) $d->baixado === 1) {
                $despesasPagas[] = $d;
                $totalPago += $this->produtos_model->calcularLiquidoLancamento($d);
            } else {
                $despesasPendentes[] = $d;
            }
        }
        $totalPago = round($totalPago, 2);

        if (empty($despesas)) {
            if ($estavaFaturada && ($novoBrutoProdutos > 0 || $custoAvariasReg > 0.004) && $novoCustoTotal > 0.004) {
                $obsInsert = 'Custo de produtos' . ($obsExtraDespesa !== '' ? ' | ' . $obsExtraDespesa : '');
                $insData = [
                    'descricao' => $descDespesaProd,
                    'valor' => $novoCustoTotal,
                    'tipo_desconto' => 'real',
                    'desconto' => 0.00,
                    'valor_desconto' => $novoCustoTotal,
                    'clientes_id' => $docRow->clientes_id,
                    'data_vencimento' => $dataRefDespesa,
                    'data_pagamento' => null,
                    'baixado' => 0,
                    'cliente_fornecedor' => 'Custo Automático',
                    'forma_pgto' => 'Dinheiro',
                    'tipo' => 'despesa',
                    'observacoes' => $obsInsert,
                    'usuarios_id' => $this->session->userdata('id_admin'),
                ];
                if ($docTipo === 'venda') {
                    $insData['vendas_id'] = (int) $docId;
                } elseif ($hasOsIdCol) {
                    $insData['os_id'] = (int) $docId;
                }
                if ($hasValorAvaria) {
                    $insData['valor_avaria'] = $custoAvariasReg;
                }
                $this->db->insert('lancamentos', $insData);
            }
            return $resumo;
        }

        if ($totalPago >= $novoCustoTotal - 0.004) {
            if (! empty($despesasPendentes)) {
                $pendIds = array_map(function ($d) {
                    return (int) $d->idLancamentos;
                }, $despesasPendentes);
                $this->db->where_in('idLancamentos', $pendIds)->delete('lancamentos');
            }

            $sobraPaga = round(max(0.0, $totalPago - $novoCustoTotal), 2);
            $resumo['sobra_paga'] = $sobraPaga;

            if ($novoCustoTotal > 0.004 && ! empty($despesasPagas)) {
                $dp0 = $despesasPagas[0];
                $dataPagDp = (! empty($dp0->data_pagamento) && $dp0->data_pagamento !== '0000-00-00')
                    ? $dp0->data_pagamento
                    : $dataDocOriginal;
                $obsAtual = trim((string) ($dp0->observacoes ?? ''));
                $notaRefat = $obsExtraDespesa !== ''
                    ? $obsExtraDespesa
                    : ('Refaturada para R$ ' . number_format($novoCustoTotal, 2, ',', '.') . ' após cancelamento de item');
                $novaObs = $obsAtual !== ''
                    ? (strpos($obsAtual, $notaRefat) === false ? $obsAtual . ' | ' . $notaRefat : $obsAtual)
                    : $notaRefat;

                $dataVencDp0 = (! empty($dp0->data_vencimento) && $dp0->data_vencimento !== '0000-00-00')
                    ? $dp0->data_vencimento
                    : $dataDocOriginal;
                $updPago = [
                    'valor' => $novoCustoTotal,
                    'desconto' => 0.00,
                    'tipo_desconto' => 'real',
                    'valor_desconto' => $novoCustoTotal,
                    'baixado' => 1,
                    'data_vencimento' => $dataVencDp0,
                    'data_pagamento' => $dataPagDp,
                    'observacoes' => $novaObs,
                ];
                if ($hasValorAvaria) {
                    $updPago['valor_avaria'] = $custoAvariasReg;
                }
                $this->db->where('idLancamentos', (int) $dp0->idLancamentos)->update('lancamentos', $updPago);

                if (count($despesasPagas) > 1) {
                    $extraPagoIds = [];
                    for ($i = 1; $i < count($despesasPagas); $i++) {
                        $extraPagoIds[] = (int) $despesasPagas[$i]->idLancamentos;
                    }
                    $this->db->where_in('idLancamentos', $extraPagoIds)->delete('lancamentos');
                }
            } elseif (! empty($despesasPagas)) {
                $pagoIds = array_map(function ($d) {
                    return (int) $d->idLancamentos;
                }, $despesasPagas);
                $this->db->where_in('idLancamentos', $pagoIds)->delete('lancamentos');
            }

            if ($sobraPaga > 0.004) {
                $this->db->from('lancamentos');
                $this->db->where('tipo', 'despesa');
                $this->db->where('baixado', 0);
                if (! empty($idsDespesaDoc)) {
                    $this->db->where_not_in('idLancamentos', $idsDespesaDoc);
                }
                $this->db->order_by("(CASE WHEN cliente_fornecedor = 'Custo Automático' OR descricao LIKE '%Produtos%' THEN 0 ELSE 1 END)", 'ASC', false);
                $this->db->order_by('data_vencimento', 'ASC');
                $this->db->order_by('idLancamentos', 'ASC');
                $outrasPendentes = $this->db->get()->result();

                $restanteCredito = $sobraPaga;
                foreach ($outrasPendentes as $odp) {
                    if ($restanteCredito <= 0.004) {
                        break;
                    }
                    $liqOdp = $this->produtos_model->calcularLiquidoLancamento($odp);
                    if ($liqOdp <= 0.004) {
                        continue;
                    }
                    $obsOdp = trim((string) ($odp->observacoes ?? ''));

                    if ($restanteCredito < $liqOdp - 0.004) {
                        $novoDescOdp = round((float) $odp->desconto + $restanteCredito, 2);
                        $novoLiqOdp = round($liqOdp - $restanteCredito, 2);
                        $notaCred = 'Descontado R$ ' . number_format($restanteCredito, 2, ',', '.') . ' (sobra paga da ' . $rotuloDoc . ')';
                        $novaObsOdp = $obsOdp !== '' ? $obsOdp . ' | ' . $notaCred : $notaCred;

                        $this->db->where('idLancamentos', (int) $odp->idLancamentos)->update('lancamentos', [
                            'desconto' => $novoDescOdp,
                            'tipo_desconto' => 'real',
                            'valor_desconto' => $novoLiqOdp,
                            'baixado' => 0,
                            'observacoes' => $novaObsOdp,
                        ]);

                        $resumo['credito_aplicado'] = round($resumo['credito_aplicado'] + $restanteCredito, 2);
                        $resumo['despesas_abatidas'][] = '#' . (int) $odp->idLancamentos . ' (' . $odp->descricao . ') - R$ ' . number_format($restanteCredito, 2, ',', '.');
                        $restanteCredito = 0.0;
                    } else {
                        $notaCred = 'Quitado com crédito pago da ' . $rotuloDoc . ' (R$ ' . number_format($liqOdp, 2, ',', '.') . ')';
                        $novaObsOdp = $obsOdp !== '' ? $obsOdp . ' | ' . $notaCred : $notaCred;

                        $this->db->where('idLancamentos', (int) $odp->idLancamentos)->update('lancamentos', [
                            'valor_desconto' => $liqOdp,
                            'baixado' => 1,
                            'data_pagamento' => date('Y-m-d'),
                            'observacoes' => $novaObsOdp,
                        ]);

                        $resumo['credito_aplicado'] = round($resumo['credito_aplicado'] + $liqOdp, 2);
                        $resumo['despesas_abatidas'][] = '#' . (int) $odp->idLancamentos . ' (' . $odp->descricao . ') - Quitado R$ ' . number_format($liqOdp, 2, ',', '.');
                        $restanteCredito = round($restanteCredito - $liqOdp, 2);
                    }
                }
                $resumo['credito_restante'] = round(max(0.0, $restanteCredito), 2);
            }

            return $resumo;
        }

        $novoPendente = round(max(0.0, $novoCustoTotal - $totalPago), 2);

        if (! empty($despesasPendentes)) {
            $dpPend0 = $despesasPendentes[0];
            $obsAtual = trim((string) ($dpPend0->observacoes ?? ''));
            $notaRefat = $obsExtraDespesa !== ''
                ? $obsExtraDespesa
                : ('Refaturada para R$ ' . number_format($novoPendente, 2, ',', '.') . ' após cancelamento de item');
            $novaObs = $obsAtual !== ''
                ? (strpos($obsAtual, $notaRefat) === false ? $obsAtual . ' | ' . $notaRefat : $obsAtual)
                : $notaRefat;

            $dataVencDpPend0 = (! empty($dpPend0->data_vencimento) && $dpPend0->data_vencimento !== '0000-00-00')
                ? $dpPend0->data_vencimento
                : $dataDocOriginal;
            $updPend = [
                'valor' => $novoPendente,
                'desconto' => 0.00,
                'tipo_desconto' => 'real',
                'valor_desconto' => $novoPendente,
                'baixado' => 0,
                'data_vencimento' => $dataVencDpPend0,
                'data_pagamento' => null,
                'observacoes' => $novaObs,
            ];
            if ($hasValorAvaria) {
                $updPend['valor_avaria'] = $custoAvariasReg;
            }
            $this->db->where('idLancamentos', (int) $dpPend0->idLancamentos)->update('lancamentos', $updPend);

            if (count($despesasPendentes) > 1) {
                $extraPendIds = [];
                for ($i = 1; $i < count($despesasPendentes); $i++) {
                    $extraPendIds[] = (int) $despesasPendentes[$i]->idLancamentos;
                }
                $this->db->where_in('idLancamentos', $extraPendIds)->delete('lancamentos');
            }
        } elseif ($estavaFaturada && ($novoBrutoProdutos > 0 || $custoAvariasReg > 0.004) && $novoPendente > 0.004) {
            $obsInsert = 'Custo de produtos' . ($obsExtraDespesa !== '' ? ' | ' . $obsExtraDespesa : '');
            $insPend = [
                'descricao' => $descDespesaProd,
                'valor' => $novoPendente,
                'tipo_desconto' => 'real',
                'desconto' => 0.00,
                'valor_desconto' => $novoPendente,
                'clientes_id' => $docRow->clientes_id,
                'data_vencimento' => ! empty($despesasPagas) ? date('Y-m-d') : $dataRefDespesa,
                'data_pagamento' => null,
                'baixado' => 0,
                'cliente_fornecedor' => 'Custo Automático',
                'forma_pgto' => 'Dinheiro',
                'tipo' => 'despesa',
                'observacoes' => $obsInsert,
                'usuarios_id' => $this->session->userdata('id_admin'),
            ];
            if ($docTipo === 'venda') {
                $insPend['vendas_id'] = (int) $docId;
            } elseif ($hasOsIdCol) {
                $insPend['os_id'] = (int) $docId;
            }
            if ($hasValorAvaria) {
                $insPend['valor_avaria'] = $custoAvariasReg;
            }
            $this->db->insert('lancamentos', $insPend);
        }

        return $resumo;
    }

    /**
     * Endpoint JSON para adicionar ou excluir categorias de produtos (inclusive padrões).
     */
    public function categorias_acao()
    {
        $podeGerenciar = $this->permission->checkPermission($this->session->userdata('permissao'), 'aProduto')
            || $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')
            || $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema');

        if (! $podeGerenciar) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão para gerenciar categorias.']));
        }

        $acaoRaw = $this->input->post('acao') !== null ? $this->input->post('acao') : $this->input->get('acao');
        $nomeRaw = $this->input->post('nome') !== null ? $this->input->post('nome') : $this->input->get('nome');
        $acao = trim((string) $acaoRaw);
        $nome = trim((string) $nomeRaw);

        if ($acao === 'adicionar') {
            if ($nome === '') {
                return $this->output->set_content_type('application/json')->set_status_header(400)
                    ->set_output(json_encode(['result' => false, 'message' => 'Informe o nome da categoria.']));
            }
            $categorias = $this->produtos_model->adicionarCategoria($nome);
            log_info('Adicionou categoria de produto: ' . $nome);

            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => true, 'categorias' => $categorias]));
        }

        if ($acao === 'excluir') {
            if ($nome === '') {
                return $this->output->set_content_type('application/json')->set_status_header(400)
                    ->set_output(json_encode(['result' => false, 'message' => 'Categoria inválida.']));
            }
            $categorias = $this->produtos_model->removerCategoria($nome);
            log_info('Removeu categoria de produto: ' . $nome);

            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => true, 'categorias' => $categorias]));
        }

        return $this->output->set_content_type('application/json')->set_status_header(400)
            ->set_output(json_encode(['result' => false, 'message' => 'Ação inválida.']));
    }

    /**
     * Converte entrada monetária (formato US `1,234.56` ou BR `1.234,56`) em float.
     */
    private function parseMoneyInput($val): float
    {
        $s = str_replace(['R$', ' '], '', trim((string) $val));
        if ($s === '') {
            return 0.0;
        }
        $hasComma = strpos($s, ',') !== false;
        $hasDot = strpos($s, '.') !== false;
        if ($hasComma && $hasDot) {
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif ($hasComma) {
            $s = str_replace(',', '.', $s);
        }

        return is_numeric($s) ? round((float) $s, 2) : 0.0;
    }

    /**
     * Formata uma lista de variações do banco para retorno JSON nas listagens/modais.
     */
    private function formatarVariacoesLista(array $vars): array
    {
        $lista = [];
        foreach ($vars as $v) {
            $ctrlEstVar = ! isset($v->controla_estoque) || (int) $v->controla_estoque === 1 ? 1 : 0;
            $lista[] = [
                'id' => (int) $v->id,
                'nome' => (string) $v->nome,
                'precoCompra' => $v->precoCompra !== null ? (float) $v->precoCompra : null,
                'precoCompraBr' => $v->precoCompra !== null ? number_format((float) $v->precoCompra, 2, ',', '.') : '',
                'precoVenda' => (float) $v->precoVenda,
                'precoVendaBr' => number_format((float) $v->precoVenda, 2, ',', '.'),
                'controla_estoque' => $ctrlEstVar,
                'estoque' => $ctrlEstVar === 0 ? 0 : (int) ($v->estoque ?? 0),
                'estoqueMinimo' => $ctrlEstVar === 0 ? 0 : max(0, (int) ($v->estoqueMinimo ?? 0)),
            ];
        }

        return $lista;
    }

    /**
     * Extrai e valida as variações enviadas via POST em adicionar/editar produto,
     * preenchendo preços e estoque agregados no $_POST para compatibilidade com form_validation.
     */
    private function prepararVariacoesPost(): array
    {
        $temVariacoes = $this->input->post('tem_variacoes') ? 1 : 0;
        $variacoes = [];
        $variacoesView = [];
        $erro = '';

        if ($this->input->method(true) !== 'POST' || $temVariacoes !== 1) {
            return [
                'tem_variacoes' => $temVariacoes,
                'variacoes' => [],
                'variacoes_view' => [],
                'erro' => '',
            ];
        }

        $ids = (array) $this->input->post('variacao_id');
        $nomes = (array) $this->input->post('variacao_nome');
        $compras = (array) $this->input->post('variacao_preco_compra');
        $vendas = (array) $this->input->post('variacao_preco_venda');
        $controles = (array) $this->input->post('variacao_controla_estoque');
        $estoques = (array) $this->input->post('variacao_estoque');
        $imagens = (array) $this->input->post('variacao_imagem');
        $total = max(count($nomes), count($vendas), count($compras), count($estoques));

        for ($i = 0; $i < $total; $i++) {
            $id = (int) ($ids[$i] ?? 0);
            $nome = trim((string) ($nomes[$i] ?? ''));
            $compraRaw = trim((string) ($compras[$i] ?? ''));
            $vendaRaw = trim((string) ($vendas[$i] ?? ''));
            $ctrlEst = isset($controles[$i]) ? ((int) $controles[$i] === 0 ? 0 : 1) : 1;
            $estRaw = trim((string) ($estoques[$i] ?? ''));
            $imgRaw = ltrim(str_replace(['\\', '..'], ['/', ''], trim((string) ($imagens[$i] ?? ''))), '/');
            $imgVal = $imgRaw !== '' ? mb_substr($imgRaw, 0, 255) : '';

            if ($nome === '' && $compraRaw === '' && $vendaRaw === '' && $estRaw === '') {
                continue;
            }

            $precoCompra = $compraRaw !== '' ? $this->parseMoneyInput($compraRaw) : null;
            $precoVenda = $this->parseMoneyInput($vendaRaw);
            $estoqueVal = ($ctrlEst === 1 && $estRaw !== '' && is_numeric($estRaw)) ? (int) round((float) $estRaw) : 0;

            $variacoesView[] = (object) [
                'id' => $id,
                'nome' => $nome,
                'precoCompra' => $precoCompra,
                'precoVenda' => $precoVenda,
                'controla_estoque' => $ctrlEst,
                'estoque' => $ctrlEst === 1 && $estRaw !== '' ? $estRaw : ($ctrlEst === 0 ? 0 : ''),
                'imagem' => $imgVal,
            ];

            if ($nome === '') {
                if ($erro === '') {
                    $erro = 'Informe o nome da marca/variação em todas as linhas preenchidas.';
                }
                continue;
            }
            if ($precoVenda <= 0) {
                if ($erro === '') {
                    $erro = 'Informe um preço de venda maior que zero para "' . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . '".';
                }
                continue;
            }
            if ($ctrlEst === 1 && ($estRaw === '' || ! is_numeric($estRaw))) {
                if ($erro === '') {
                    $erro = 'Informe um estoque válido para "' . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . '".';
                }
                continue;
            }

            $variacoes[] = [
                'id' => $id,
                'nome' => mb_substr($nome, 0, 120),
                'precoCompra' => $precoCompra,
                'precoVenda' => $precoVenda,
                'controla_estoque' => $ctrlEst,
                'estoque' => $estoqueVal,
                'imagem' => $imgVal,
            ];
        }

        if ($erro === '' && empty($variacoes)) {
            $erro = 'Adicione pelo menos uma variação com nome, preço de venda e estoque válidos.';
        }

        if (! empty($variacoes)) {
            $precosVenda = array_column($variacoes, 'precoVenda');
            $precosCompra = array_values(array_filter(array_column($variacoes, 'precoCompra'), static function ($v) {
                return $v !== null;
            }));
            $contadas = array_filter($variacoes, static function ($v) {
                return (int) ($v['controla_estoque'] ?? 1) === 1;
            });
            $ctrlAgg = ! empty($contadas) ? 1 : 0;
            $estAgg = 0;
            foreach ($contadas as $vc) {
                $estAgg += (int) ($vc['estoque'] ?? 0);
            }
            $_POST['precoVenda'] = number_format((float) min($precosVenda), 2, '.', '');
            $_POST['precoCompra'] = number_format((float) (! empty($precosCompra) ? min($precosCompra) : 0.0), 2, '.', '');
            $_POST['controla_estoque'] = (string) $ctrlAgg;
            $_POST['estoque'] = (string) $estAgg;
        } else {
            $_POST['precoVenda'] = trim((string) ($_POST['precoVenda'] ?? '')) !== '' ? $_POST['precoVenda'] : '0.00';
            $_POST['precoCompra'] = trim((string) ($_POST['precoCompra'] ?? '')) !== '' ? $_POST['precoCompra'] : '0.00';
            $_POST['estoque'] = trim((string) ($_POST['estoque'] ?? '')) !== '' ? $_POST['estoque'] : '0';
        }

        return [
            'tem_variacoes' => 1,
            'variacoes' => $variacoes,
            'variacoes_view' => $variacoesView,
            'erro' => $erro,
        ];
    }

    /**
     * Decodifica entidades HTML previamente salvas para evitar dupla codificação na saída JSON/PDF.
     */
    private function decodificarTexto($valor)
    {
        return html_entity_decode(trim((string) $valor), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Lista produtos filtrados para seleção prévia no modal de PDF do módulo Produtos.
     */
    public function listar_para_pdf_json()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Sem permissão.']));
        }

        $limitRaw = $this->getReqParam('limit', 500);
        $limit = max(1, min(500, (int) $limitRaw));

        $resultado = $this->produtos_model->getProdutosParaPdf([
            'pesquisa' => trim((string) $this->getReqParam('pesquisa', '')),
            'categoria' => trim((string) $this->getReqParam('categoria', '')),
            'marca' => trim((string) $this->getReqParam('marca', '')),
            'status' => trim((string) $this->getReqParam('status', 'ativos')),
            'estoque' => trim((string) $this->getReqParam('estoque', 'todos')),
            'ordem' => trim((string) $this->getReqParam('ordem', 'descricao_asc')),
            'limit' => $limit,
        ]);

        $itens = [];
        foreach (($resultado['itens'] ?? []) as $r) {
            $vars = (! empty($r->tem_variacoes) && ! empty($r->variacoes)) ? $r->variacoes : [];
            $varNomes = [];
            foreach ($vars as $v) {
                $n = $this->decodificarTexto($v->nome ?? '');
                if ($n !== '') {
                    $varNomes[] = $n;
                }
            }
            $precoVenda = round((float) ($r->precoVenda ?? 0), 2);
            $itens[] = [
                'id' => (int) $r->idProdutos,
                'descricao' => $this->decodificarTexto($r->descricao ?? ''),
                'categoria' => $this->decodificarTexto($r->categoria ?? ''),
                'codDeBarra' => (string) ($r->codDeBarra ?? ''),
                'estoque' => (int) ($r->estoque ?? 0),
                'controla_estoque' => isset($r->controla_estoque) ? (int) $r->controla_estoque : 1,
                'ativo' => isset($r->ativo) ? (int) $r->ativo : 1,
                'precoVenda' => $precoVenda,
                'precoVendaBr' => number_format($precoVenda, 2, ',', '.'),
                'tem_variacoes' => ! empty($vars) ? 1 : 0,
                'variacoes_nomes' => implode(', ', $varNomes),
                'variacoes_count' => count($vars),
            ];
        }

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'result' => true,
                'total' => (int) ($resultado['total'] ?? count($itens)),
                'mostrando' => count($itens),
                'itens' => $itens,
            ]));
    }

    /**
     * Gera PDF personalizável do catálogo de produtos com filtros e seleção de colunas.
     */
    public function gerar_pdf()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para imprimir produtos.');
            redirect(base_url());
        }

        require_once APPPATH . 'vendor/autoload.php';
        $this->load->helper('mpdf');
        $this->load->model('mapos_model');

        $pesquisa = trim((string) $this->getReqParam('pesquisa', ''));
        $categoria = trim((string) $this->getReqParam('categoria', ''));
        $marca = trim((string) $this->getReqParam('marca', ''));
        $status = trim((string) $this->getReqParam('status', 'ativos'));
        if (! in_array($status, ['ativos', 'inativos', 'todos'], true)) {
            $status = 'ativos';
        }
        $estoque = trim((string) $this->getReqParam('estoque', 'todos'));
        $ordem = trim((string) $this->getReqParam('ordem', 'descricao_asc'));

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
            'descricao_detalhada',
            'categoria',
            'marca',
            'unidade',
            'estoque',
            'estoque_minimo',
            'custo',
            'subtotal_custo',
            'lucro',
            'venda',
            'subtotal_venda',
            'status',
        ];
        $colsRaw = $this->getReqParam('cols', null);
        if ($colsRaw === null) {
            $colunas = ['codigo', 'categoria', 'marca', 'estoque', 'custo', 'venda'];
        } else {
            $colsInput = is_string($colsRaw)
                ? array_map('trim', explode(',', $colsRaw))
                : (is_array($colsRaw) ? array_map('trim', $colsRaw) : []);
            $colunas = array_values(array_filter($colunasPermitidas, function ($c) use ($colsInput) {
                return in_array($c, $colsInput, true);
            }));
        }

        $titulo = mb_substr($this->decodificarTexto($this->getReqParam('titulo', 'Lista de Produtos')), 0, 120);
        if ($titulo === '') {
            $titulo = 'Lista de Produtos';
        }
        $subtitulo = mb_substr($this->decodificarTexto($this->getReqParam('subtitulo', '')), 0, 180);
        $expandirVariacoes = ($this->getReqParam('expandir_variacoes', '1') != '0');
        $mostrarTotais = ($this->getReqParam('mostrar_totais', '1') != '0');
        $mostrarFiltros = ($this->getReqParam('mostrar_filtros', '0') == '1');
        $orientacao = trim((string) $this->getReqParam('orientacao', 'auto'));

        $filtros = [
            'pesquisa' => $pesquisa,
            'categoria' => $categoria,
            'marca' => $marca,
            'status' => $status,
            'estoque' => $estoque,
            'ordem' => $ordem,
            'limit' => 0,
        ];

        if ($selecaoParcial && empty($idsSelecionados)) {
            $itens = [];
        } else {
            if ($selecaoParcial && ! empty($idsSelecionados)) {
                $filtros['ids'] = $idsSelecionados;
            }
            $resultado = $this->produtos_model->getProdutosParaPdf($filtros);
            $itens = $resultado['itens'] ?? [];
        }

        $colsTabulares = array_values(array_filter($colunas, function ($c) {
            return $c !== 'descricao_detalhada';
        }));
        if ($orientacao === 'L') {
            $format = 'A4-L';
        } elseif ($orientacao === 'P') {
            $format = 'A4';
        } else {
            $format = count($colsTabulares) >= 6 ? 'A4-L' : 'A4';
        }

        $data = [
            'titulo' => $titulo,
            'subtitulo' => $subtitulo,
            'expandir_variacoes' => $expandirVariacoes,
            'mostrar_totais' => $mostrarTotais,
            'mostrar_filtros' => $mostrarFiltros,
            'colunas' => $colunas,
            'filtros' => $filtros,
            'itens' => $itens,
            'emitente' => $this->mapos_model->getEmitente(),
            'app_name' => $this->data['configuration']['app_name'] ?? 'Map-OS',
        ];

        $html = $this->load->view('produtos/imprimir_pdf', $data, true);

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
        $mpdf->Output('produtos_' . date('Ymd_His') . '.pdf', 'I');
    }

    /**
     * Cria uma cópia de um produto existente (incluindo variações).
     */
    public function copiar()
    {
        if (
            ! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'aProduto')
        ) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para copiar produtos.']));
        }

        $id = (int) $this->getReqParam('id', 0);
        if ($id <= 0) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Produto inválido.']));
        }

        $orig = $this->produtos_model->getById($id);
        if (! $orig) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'message' => 'Produto não encontrado.']));
        }

        $descReq = trim($this->decodificarTexto($this->getReqParam('descricao', '')));
        $descBase = trim(html_entity_decode((string) ($orig->descricao ?? ''), ENT_QUOTES, 'UTF-8'));
        $novaDesc = $descReq !== '' ? mb_substr($descReq, 0, 80) : mb_substr($descBase . ' - Cópia', 0, 80);
        $zerarEstoque = ($this->getReqParam('zerar_estoque', '1') != '0');

        $camposProd = array_flip($this->db->list_fields('produtos'));
        $controlaEstoque = ! isset($orig->controla_estoque) || (int) $orig->controla_estoque === 1 ? 1 : 0;
        $estoqueCopia = ($zerarEstoque || $controlaEstoque === 0) ? 0 : (int) ($orig->estoque ?? 0);

        $insertData = [
            'codDeBarra' => '',
            'descricao' => $novaDesc,
            'unidade' => $orig->unidade ?? '',
            'precoCompra' => $orig->precoCompra ?? 0,
            'precoVenda' => $orig->precoVenda ?? 0,
            'estoque' => $estoqueCopia,
            'estoqueMinimo' => $controlaEstoque === 0 ? 0 : (int) ($orig->estoqueMinimo ?? 0),
            'saida' => $orig->saida ?? 0,
            'entrada' => $orig->entrada ?? 0,
        ];

        $opcionaisCopia = [
            'descricao_detalhada',
            'categoria',
            'controla_estoque',
            'tem_variacoes',
            'vitrine_ativo',
            'vitrine_destaque',
            'vitrine_sob_consulta',
            'vitrine_preco',
            'vitrine_preco_antigo',
            'vitrine_descricao',
        ];
        foreach ($opcionaisCopia as $campo) {
            if (isset($camposProd[$campo]) && property_exists($orig, $campo)) {
                $insertData[$campo] = $orig->{$campo};
            }
        }
        if (isset($camposProd['ativo'])) {
            $insertData['ativo'] = 1;
        }
        if (isset($camposProd['qtd_compra'])) {
            $insertData['qtd_compra'] = 0;
        }
        foreach (['pc_arquivado' => 0, 'pc_arquivado_tipo' => null, 'pc_arquivado_ate' => null, 'pc_arquivado_estoque_ref' => null, 'pc_arquivado_em' => null] as $pcCol => $pcDef) {
            if (isset($camposProd[$pcCol])) {
                $insertData[$pcCol] = $pcDef;
            }
        }

        $varsOrig = (! empty($orig->tem_variacoes) && $this->db->table_exists('produtos_variacoes'))
            ? $this->produtos_model->getVariacoesProduto($id)
            : [];

        $this->db->trans_start();
        $this->db->insert('produtos', $insertData);
        $novoId = (int) $this->db->insert_id();

        $usuarioCad = (string) ($this->session->userdata('nome_admin') ?: ($this->session->userdata('nome') ?: ''));
        if ($novoId > 0 && ! empty($varsOrig)) {
            $varsInsert = [];
            foreach ($varsOrig as $vp) {
                $ctrlVp = ! isset($vp->controla_estoque) || (int) $vp->controla_estoque === 1 ? 1 : 0;
                $estVp = ($zerarEstoque || $ctrlVp === 0) ? 0 : (int) ($vp->estoque ?? 0);
                $varsInsert[] = [
                    'nome' => (string) $vp->nome,
                    'precoCompra' => $vp->precoCompra !== null ? (float) $vp->precoCompra : null,
                    'precoVenda' => (float) ($vp->precoVenda ?? 0),
                    'controla_estoque' => $ctrlVp,
                    'estoque' => $estVp,
                    'estoqueMinimo' => $ctrlVp === 0 ? 0 : max(0, (int) ($vp->estoqueMinimo ?? 0)),
                    'ordem' => (int) ($vp->ordem ?? 0),
                ];
            }
            $this->produtos_model->salvarVariacoesProduto($novoId, $varsInsert);
            if (! $zerarEstoque) {
                $varsCriadas = $this->produtos_model->getVariacoesProduto($novoId);
                foreach ($varsCriadas as $vc) {
                    $ctrlVar = ! isset($vc->controla_estoque) || (int) $vc->controla_estoque === 1;
                    $estVar = (int) ($vc->estoque ?? 0);
                    if ($ctrlVar && $estVar !== 0) {
                        $this->produtos_model->registrarMovimentacaoEstoque(
                            $novoId,
                            $estVar > 0 ? 'entrada' : 'saida',
                            abs($estVar),
                            0,
                            $estVar,
                            'Estoque inicial ao copiar produto #' . $id,
                            $usuarioCad,
                            (int) $vc->id,
                            (string) $vc->nome,
                            'cadastro',
                            $novoId,
                            ''
                        );
                    }
                }
            }
        } elseif ($novoId > 0 && ! $zerarEstoque && $controlaEstoque === 1 && $estoqueCopia !== 0) {
            $this->produtos_model->registrarMovimentacaoEstoque(
                $novoId,
                $estoqueCopia > 0 ? 'entrada' : 'saida',
                abs($estoqueCopia),
                0,
                $estoqueCopia,
                'Estoque inicial ao copiar produto #' . $id,
                $usuarioCad,
                null,
                null,
                'cadastro',
                $novoId,
                ''
            );
        }

        $this->db->trans_complete();
        if ($this->db->trans_status() === false || $novoId <= 0) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'message' => 'Erro ao copiar produto.']));
        }

        log_info('Copiou produto #' . $id . ' para o produto #' . $novoId);
        $this->session->set_flashdata('focus_produto_id', $novoId);
        $this->session->set_flashdata('success', 'Produto #' . $id . ' copiado com sucesso!');

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'result' => true,
                'id' => $novoId,
                'redirect' => site_url('produtos/editar/' . $novoId),
                'message' => 'Produto copiado com sucesso!',
            ]));
    }

    public function verificar_cod_barra()
    {
        $perm = $this->session->userdata('permissao');
        if (
            ! $this->permission->checkPermission($perm, 'vProduto')
            && ! $this->permission->checkPermission($perm, 'aProduto')
            && ! $this->permission->checkPermission($perm, 'eProduto')
        ) {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_status_header(403)
                ->set_output(json_encode(['ok' => false, 'duplicado' => false, 'itens' => []]));
        }

        $cod = trim((string) ($this->input->get('cod') ?: $this->input->post('cod')));
        $excluirId = (int) ($this->input->get('excluir_id') ?: $this->input->post('excluir_id'));

        if ($cod === '') {
            return $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['ok' => true, 'duplicado' => false, 'itens' => []]));
        }

        $this->db->select('idProdutos, descricao, codDeBarra');
        $this->db->from('produtos');
        $this->db->where('codDeBarra', $cod);
        if ($excluirId > 0) {
            $this->db->where('idProdutos !=', $excluirId);
        }
        $this->db->order_by('idProdutos', 'ASC');
        $this->db->limit(4);
        $rows = $this->db->get()->result();

        $itens = [];
        foreach ($rows as $r) {
            $idProd = (int) $r->idProdutos;
            $desc = html_entity_decode((string) ($r->descricao ?? ''), ENT_QUOTES, 'UTF-8');
            $itens[] = [
                'id' => $idProd,
                'descricao' => trim($desc),
                'url' => site_url('produtos/editar/' . $idProd),
            ];
        }

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'ok' => true,
                'duplicado' => ! empty($itens),
                'itens' => $itens,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
