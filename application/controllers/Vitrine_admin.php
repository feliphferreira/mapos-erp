<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Controlador administrativo da Vitrine Online, Estúdio de Fotos/IA e Roteamento de Domínios.
 *
 * @property Vitrine_model $vitrine_model
 * @property Produtos_model $produtos_model
 */
class Vitrine_admin extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('vitrine_model');
        $this->load->model('produtos_model');
        $this->data['menuVitrine'] = 'Vitrine';
    }

    private function podeVerVitrine(): bool
    {
        $perm = $this->session->userdata('permissao');

        return $this->permission->checkPermission($perm, 'vVitrine');
    }

    private function podeUsarEstudioMidia(bool $editar = false): bool
    {
        $perm = $this->session->userdata('permissao');
        if ($editar) {
            return $this->podeEditarVitrine()
                || $this->permission->checkPermission($perm, 'aProduto')
                || $this->permission->checkPermission($perm, 'eProduto')
                || $this->permission->checkPermission($perm, 'aServico')
                || $this->permission->checkPermission($perm, 'eServico')
                || $this->permission->checkPermission($perm, 'cSistema');
        }

        return $this->podeVerVitrine()
            || $this->permission->checkPermission($perm, 'aProduto')
            || $this->permission->checkPermission($perm, 'eProduto')
            || $this->permission->checkPermission($perm, 'aServico')
            || $this->permission->checkPermission($perm, 'eServico')
            || $this->permission->checkPermission($perm, 'cSistema');
    }

    private function exigirPermissaoEstudioMidia(bool $editar = false): bool
    {
        if ($this->podeUsarEstudioMidia($editar)) {
            return true;
        }
        $this->jsonOut(['ok' => false, 'erro' => 'Sem permissão para usar o Estúdio de Fotos.'], 403);

        return false;
    }

    private function podeEditarVitrine(): bool
    {
        $perm = $this->session->userdata('permissao');

        return $this->permission->checkPermission($perm, 'aProduto')
            || $this->permission->checkPermission($perm, 'eProduto')
            || $this->permission->checkPermission($perm, 'aServico')
            || $this->permission->checkPermission($perm, 'eServico')
            || $this->permission->checkPermission($perm, 'cSistema');
    }

    private function jsonOut(array $payload, int $status = 200)
    {
        if (! isset($payload['MAPOS_TOKEN'])) {
            $payload['MAPOS_TOKEN'] = $this->security->get_csrf_hash();
        }

        return $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function exigirPermissaoLeitura(bool $ajax = false): bool
    {
        if ($this->podeVerVitrine()) {
            return true;
        }
        if ($ajax) {
            $this->jsonOut(['ok' => false, 'erro' => 'Sem permissão para acessar a Vitrine Online.'], 403);
        } else {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar a Vitrine Online.');
            redirect(site_url('mapos'));
        }

        return false;
    }

    private function exigirPermissaoEdicao(bool $ajax = false): bool
    {
        if ($this->podeEditarVitrine()) {
            return true;
        }
        if ($ajax) {
            $this->jsonOut(['ok' => false, 'erro' => 'Sem permissão para editar configurações ou itens da Vitrine Online.'], 403);
        } else {
            $this->session->set_flashdata('error', 'Sem permissão para alterar a Vitrine Online.');
            redirect(site_url('vitrine_admin'));
        }

        return false;
    }

    public function index()
    {
        if (! $this->exigirPermissaoLeitura(false)) {
            return;
        }
        if (trim((string) $this->input->get('aba')) === 'dominios') {
            return redirect(site_url('mapos/configurar?tab=roteamento'));
        }

        $cfg = $this->vitrine_model->getConfig();
        $emitente = $this->vitrine_model->getEmitente();
        $pq = trim((string) $this->input->get('pq'));
        $pcat = trim((string) $this->input->get('pcat'));
        $pfilter = trim((string) ($this->input->get('pfilter') ?: 'todos'));
        $ppg = max(1, (int) ($this->input->get('ppg') ?: 1));
        $perPage = 25;
        $totalProdMatch = 0;

        $produtos = $this->vitrine_model->listarProdutosAdmin(
            ['q' => $pq, 'categoria' => $pcat, 'pfilter' => $pfilter],
            $perPage,
            ($ppg - 1) * $perPage,
            $totalProdMatch
        );

        $sq = trim((string) $this->input->get('sq'));
        $spg = max(1, (int) ($this->input->get('spg') ?: 1));
        $servicosAll = $this->vitrine_model->listarServicosVitrine(['q' => $sq], $cfg, false);
        $totalServMatch = count($servicosAll);
        $servicos = array_slice($servicosAll, ($spg - 1) * $perPage, $perPage);

        $banners = $this->vitrine_model->getBanners(false);
        $diagnostico = $this->vitrine_model->diagnosticarHospedagem();
        $urlPublica = Vitrine_model::urlVitrineBase($cfg);

        $this->data['vit_config'] = $cfg;
        $this->data['vit_emitente'] = $emitente;
        $this->data['vit_logo_url'] = $this->vitrine_model->getLogoUrl($cfg, $emitente);
        $this->data['vit_url_publica'] = $urlPublica;
        $this->data['vit_url_produtos'] = $this->vitrine_model->urlProdutos($cfg);
        $this->data['vit_url_servicos'] = $this->vitrine_model->urlServicos($cfg);
        $this->data['vit_produtos'] = $produtos;
        $this->data['vit_servicos'] = $servicos;
        $this->data['vit_banners'] = $banners;
        $this->data['vit_paginas'] = $this->vitrine_model->listarPaginas(false);
        $this->data['vit_menus'] = $this->vitrine_model->listarMenusAdmin();
        $this->data['vit_blocos'] = $this->vitrine_model->listarBlocosAdmin();
        $this->data['vit_tipos_blocos'] = Vitrine_model::catalogoTiposBlocos();
        $this->data['vit_page_templates'] = $this->vitrine_model->catalogoTemplatesPaginas($cfg);
        $this->data['vit_categorias'] = $this->produtos_model->getCategorias();
        $this->data['vit_diagnostico'] = $diagnostico;
        $this->data['vit_pode_editar'] = $this->podeEditarVitrine();
        $this->data['vit_kpis'] = $this->vitrine_model->getKpisAdmin();
        $this->data['vit_prod_filtros'] = [
            'pq' => $pq,
            'pcat' => $pcat,
            'pfilter' => $pfilter,
            'ppg' => $ppg,
            'total_pages' => max(1, (int) ceil($totalProdMatch / $perPage)),
            'total_match' => $totalProdMatch,
        ];
        $this->data['vit_serv_filtros'] = [
            'sq' => $sq,
            'spg' => $spg,
            'total_pages' => max(1, (int) ceil($totalServMatch / $perPage)),
            'total_match' => $totalServMatch,
        ];
        $this->data['aba_ativa'] = trim((string) ($this->input->get('aba') ?: 'produtos'));
        $this->data['view'] = 'vitrine/painel';

        return $this->layout();
    }

    public function salvar_config()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return redirect(site_url('vitrine_admin'));
        }
        $isAjax = $this->input->is_ajax_request();
        if (! $this->exigirPermissaoEdicao($isAjax)) {
            return;
        }

        $secao = trim((string) $this->input->post('secao'));
        $partial = [];

        if ($secao === 'aparencia') {
            $partial = [
                'nome_loja' => mb_substr(trim((string) $this->input->post('nome_loja')), 0, 120),
                'slogan' => mb_substr(trim((string) $this->input->post('slogan')), 0, 200),
                'aviso_topo' => mb_substr(trim((string) $this->input->post('aviso_topo')), 0, 220),
                'cor_primaria' => trim((string) $this->input->post('cor_primaria')),
                'cor_secundaria' => trim((string) $this->input->post('cor_secundaria')),
                'tema_vitrine' => trim((string) $this->input->post('tema_vitrine')),
                'estilo_card' => trim((string) $this->input->post('estilo_card')),
                'apenas_com_foto' => $this->input->post('apenas_com_foto') ? 1 : 0,
                'apenas_com_estoque' => $this->input->post('apenas_com_estoque') ? 1 : 0,
                'exibir_servicos' => $this->input->post('exibir_servicos') ? 1 : 0,
                'mostrar_preco' => $this->input->post('mostrar_preco') ? 1 : 0,
                'mostrar_estoque_qtd' => $this->input->post('mostrar_estoque_qtd') ? 1 : 0,
                'mostrar_codigo' => $this->input->post('mostrar_codigo') ? 1 : 0,
                'produtos_por_pagina' => (int) ($this->input->post('produtos_por_pagina') ?: 12),
                'servicos_por_pagina' => (int) ($this->input->post('servicos_por_pagina') ?: 12),
                'texto_parcelamento' => mb_substr(trim((string) $this->input->post('texto_parcelamento')), 0, 120),
                'exibir_formas_pagamento' => $this->input->post('exibir_formas_pagamento') ? 1 : 0,
                'formas_pagamento' => is_array($this->input->post('formas_pagamento')) ? $this->input->post('formas_pagamento') : [],
                'formas_pagamento_extra' => mb_substr(trim((string) $this->input->post('formas_pagamento_extra')), 0, 180),
            ];
            if ($this->input->post('vitrine_ativa') !== null) {
                $partial['vitrine_ativa'] = $this->input->post('vitrine_ativa') ? 1 : 0;
            }
            if ($this->input->post('remover_logo') == '1') {
                $cfgAtual = $this->vitrine_model->getConfig();
                if (! empty($cfgAtual['logo_custom'])) {
                    $this->vitrine_model->removerArquivoMidia((string) $cfgAtual['logo_custom']);
                }
                $partial['logo_custom'] = '';
            }
        } elseif ($secao === 'contato') {
            $partial = [
                'whatsapp_numero' => trim((string) $this->input->post('whatsapp_numero')),
                'habilitar_sacola' => $this->input->post('habilitar_sacola') ? 1 : 0,
                'registrar_orcamento_vendas' => $this->input->post('registrar_orcamento_vendas') ? 1 : 0,
                'msg_produto_tpl' => (string) $this->input->post('msg_produto_tpl', false),
                'msg_servico_tpl' => (string) $this->input->post('msg_servico_tpl', false),
                'msg_sacola_tpl' => (string) $this->input->post('msg_sacola_tpl', false),
                'horario_atendimento' => mb_substr(trim((string) $this->input->post('horario_atendimento')), 0, 180),
                'endereco_custom' => mb_substr(trim((string) $this->input->post('endereco_custom')), 0, 255),
                'maps_url' => mb_substr(trim((string) $this->input->post('maps_url')), 0, 350),
                'email_contato' => mb_substr(trim((string) $this->input->post('email_contato')), 0, 120),
                'instagram_url' => mb_substr(trim((string) $this->input->post('instagram_url')), 0, 220),
                'facebook_url' => mb_substr(trim((string) $this->input->post('facebook_url')), 0, 220),
                'sobre_loja' => trim((string) $this->input->post('sobre_loja')),
            ];
        } elseif ($secao === 'dominios') {
            $partial = [
                'routing_mode' => $this->input->post('routing_mode') === 'vitrine_root' ? 'vitrine_root' : 'erp_root',
                'dominio_principal' => trim((string) $this->input->post('dominio_principal')),
                'subdominio_painel' => trim((string) $this->input->post('subdominio_painel')),
                'subdominio_loja' => trim((string) $this->input->post('subdominio_loja')),
                'aceitar_subdominios' => $this->input->post('aceitar_subdominios') ? 1 : 0,
                'urls_amigaveis' => $this->input->post('urls_amigaveis') ? 1 : 0,
            ];
        } elseif ($secao === 'codigo') {
            // Lê sem xss_clean para não corromper CSS/JS personalizado com [removed]
            $partial = [
                'removebg_api_key' => trim((string) $this->input->post('removebg_api_key', false)),
                'serper_api_key' => trim((string) $this->input->post('serper_api_key', false)),
                'google_cse_api_key' => trim((string) $this->input->post('google_cse_api_key', false)),
                'google_cse_cx' => trim((string) $this->input->post('google_cse_cx', false)),
                'custom_css' => (string) $this->input->post('custom_css', false),
                'custom_head_html' => (string) $this->input->post('custom_head_html', false),
                'custom_body_js' => (string) $this->input->post('custom_body_js', false),
            ];
        } else {
            if ($isAjax) {
                return $this->jsonOut(['ok' => false, 'erro' => 'Seção de configuração inválida.'], 400);
            }
            $this->session->set_flashdata('error', 'Seção de configuração inválida.');

            return redirect(site_url('vitrine_admin'));
        }

        $novoCfg = $this->vitrine_model->salvarConfig($partial);
        log_info('Atualizou configurações da Vitrine Online (seção: ' . $secao . ').');

        if ($isAjax) {
            return $this->jsonOut([
                'ok' => true,
                'mensagem' => 'Configurações da Vitrine salvas com sucesso!',
                'url_publica' => Vitrine_model::urlVitrineBase($novoCfg),
                'config' => [
                    'cor_primaria' => (string) ($novoCfg['cor_primaria'] ?? '#0f766e'),
                    'cor_secundaria' => (string) ($novoCfg['cor_secundaria'] ?? '#0f172a'),
                    'tema_vitrine' => (string) ($novoCfg['tema_vitrine'] ?? 'light'),
                    'estilo_card' => (string) ($novoCfg['estilo_card'] ?? 'modern'),
                    'produtos_por_pagina' => (int) ($novoCfg['produtos_por_pagina'] ?? 12),
                    'servicos_por_pagina' => (int) ($novoCfg['servicos_por_pagina'] ?? 12),
                    'exibir_servicos' => ! empty($novoCfg['exibir_servicos']) ? 1 : 0,
                ],
                'blocos' => $secao === 'aparencia' ? $this->vitrine_model->listarBlocosAdmin() : null,
            ]);
        }

        $abaDestino = $secao === 'aparencia' ? 'aparencia' : ($secao === 'contato' ? 'contato' : ($secao === 'dominios' ? 'dominios' : 'codigo'));
        $this->session->set_flashdata('success', 'Configurações da Vitrine salvas com sucesso!');

        return redirect(site_url('vitrine_admin') . '?aba=' . $abaDestino);
    }

    public function toggle_item_ajax()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }

        $tipo = $this->input->post('tipo') === 'servico' ? 'servico' : 'produto';
        $id = (int) $this->input->post('id');
        $campo = trim((string) $this->input->post('campo'));
        $valor = $this->input->post('valor') ? 1 : 0;

        $permitidos = ['vitrine_ativo', 'vitrine_destaque', 'vitrine_sob_consulta'];
        if ($id <= 0 || ! in_array($campo, $permitidos, true)) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Parâmetros inválidos.'], 400);
        }

        $tabela = $tipo === 'servico' ? 'servicos' : 'produtos';
        $pk = $tipo === 'servico' ? 'idServicos' : 'idProdutos';
        $this->db->where($pk, $id)->update($tabela, [$campo => $valor]);

        return $this->jsonOut(['ok' => true, 'valor' => $valor]);
    }

    public function atualizar_item_rapido()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }

        $tipo = $this->input->post('tipo') === 'servico' ? 'servico' : 'produto';
        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            return $this->jsonOut(['ok' => false, 'erro' => 'ID inválido.'], 400);
        }

        $parseNullableDec = static function ($raw) {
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
        };

        $update = [
            'vitrine_preco' => $parseNullableDec($this->input->post('vitrine_preco')),
            'vitrine_preco_antigo' => $parseNullableDec($this->input->post('vitrine_preco_antigo')),
        ];

        if ($tipo === 'servico') {
            $prazo = mb_substr(trim((string) $this->input->post('vitrine_prazo')), 0, 80);
            $cat = mb_substr(trim((string) $this->input->post('vitrine_categoria')), 0, 100);
            if ($this->input->post('vitrine_prazo') !== null) {
                $update['vitrine_prazo'] = $prazo !== '' ? $prazo : null;
            }
            if ($this->input->post('vitrine_categoria') !== null) {
                $update['vitrine_categoria'] = $cat !== '' ? $cat : null;
            }
            $this->db->where('idServicos', $id)->update('servicos', $update);
        } else {
            $this->db->where('idProdutos', $id)->update('produtos', $update);
        }

        return $this->jsonOut(['ok' => true]);
    }

    public function acao_massa_ajax()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }

        $tipo = $this->input->post('tipo') === 'servico' ? 'servico' : 'produto';
        $acao = trim((string) $this->input->post('acao'));
        $idsRaw = $this->input->post('ids');
        $ids = [];
        if (is_array($idsRaw)) {
            foreach ($idsRaw as $v) {
                if ((int) $v > 0) {
                    $ids[] = (int) $v;
                }
            }
        }
        $ids = array_values(array_unique($ids));
        if (empty($ids)) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Selecione ao menos um item.'], 400);
        }

        $tabela = $tipo === 'servico' ? 'servicos' : 'produtos';
        $pk = $tipo === 'servico' ? 'idServicos' : 'idProdutos';

        if ($acao === 'publicar') {
            $this->db->where_in($pk, $ids)->update($tabela, ['vitrine_ativo' => 1]);
        } elseif ($acao === 'ocultar') {
            $this->db->where_in($pk, $ids)->update($tabela, ['vitrine_ativo' => 0]);
        } elseif ($acao === 'destacar') {
            $this->db->where_in($pk, $ids)->update($tabela, ['vitrine_destaque' => 1]);
        } elseif ($acao === 'remover_destaque') {
            $this->db->where_in($pk, $ids)->update($tabela, ['vitrine_destaque' => 0]);
        } else {
            return $this->jsonOut(['ok' => false, 'erro' => 'Ação em massa inválida.'], 400);
        }

        return $this->jsonOut(['ok' => true, 'afetados' => count($ids)]);
    }

    // ==================== BANNERS ====================

    public function salvar_banner()
    {
        $isAjax = $this->input->is_ajax_request();
        if (strtolower((string) $this->input->method()) !== 'post') {
            if ($isAjax) {
                return $this->jsonOut(['ok' => false, 'erro' => 'Método inválido.'], 405);
            }

            return redirect(site_url('vitrine_admin') . '?aba=aparencia');
        }
        if (! $this->exigirPermissaoEdicao($isAjax)) {
            return;
        }

        $id = (int) $this->input->post('id');
        $dados = [
            'titulo' => (string) $this->input->post('titulo'),
            'subtitulo' => (string) $this->input->post('subtitulo'),
            'texto_botao' => (string) $this->input->post('texto_botao'),
            'link_botao' => (string) $this->input->post('link_botao'),
            'cor_fundo' => (string) $this->input->post('cor_fundo'),
            'cor_destaque' => (string) $this->input->post('cor_destaque'),
            'ativo' => $this->input->post('ativo') ? 1 : 0,
            'ordem' => (int) $this->input->post('ordem'),
        ];

        $imgBase64 = (string) $this->input->post('imagem_base64', false);
        if (strpos($imgBase64, 'data:image/') === 0) {
            $resImg = $this->vitrine_model->salvarImagemBase64EmDisco($imgBase64, 'vitrine', 'banner');
            if ($resImg['ok']) {
                if ($id > 0) {
                    $antigo = $this->db->where('id', $id)->limit(1)->get('vitrine_banners')->row_array();
                    if ($antigo && ! empty($antigo['imagem'])) {
                        $this->vitrine_model->removerArquivoMidia((string) $antigo['imagem']);
                    }
                }
                $dados['imagem'] = $resImg['arquivo'];
            }
        } elseif ($this->input->post('remover_imagem') == '1' && $id > 0) {
            $antigo = $this->db->where('id', $id)->limit(1)->get('vitrine_banners')->row_array();
            if ($antigo && ! empty($antigo['imagem'])) {
                $this->vitrine_model->removerArquivoMidia((string) $antigo['imagem']);
            }
            $dados['imagem'] = '';
        }

        $this->vitrine_model->salvarBanner($dados, $id);
        if ($isAjax) {
            return $this->jsonOut(['ok' => true, 'mensagem' => 'Banner salvo com sucesso!']);
        }
        $this->session->set_flashdata('success', 'Banner salvo com sucesso!');

        return redirect(site_url('vitrine_admin') . '?aba=aparencia');
    }

    public function toggle_banner()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        $ativo = $this->input->post('ativo') ? 1 : 0;
        if ($id <= 0) {
            return $this->jsonOut(['ok' => false, 'erro' => 'ID inválido.'], 400);
        }
        $this->db->where('id', $id)->update('vitrine_banners', ['ativo' => $ativo]);

        return $this->jsonOut(['ok' => true, 'ativo' => $ativo]);
    }

    public function excluir_banner()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Banner inválido.'], 400);
        }
        $this->vitrine_model->excluirBanner($id);

        return $this->jsonOut(['ok' => true]);
    }

    // ==================== ESTÚDIO DE FOTOS, PESQUISA ONLINE E IA ====================

    public function listar_fotos_produto()
    {
        if (! $this->exigirPermissaoEstudioMidia(false)) {
            return;
        }
        $prodId = (int) ($this->input->get('produtos_id') ?: $this->input->post('produtos_id'));
        $tempToken = trim((string) ($this->input->get('temp_token') ?: $this->input->post('temp_token')));
        $fotos = $prodId > 0
            ? $this->vitrine_model->getFotosProduto($prodId)
            : $this->vitrine_model->getFotosPorTempToken($tempToken);

        return $this->jsonOut(['ok' => true, 'fotos' => $fotos]);
    }

    public function salvar_midia_base64()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método inválido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }

        $targetType = trim((string) $this->input->post('target_type'));
        $rawImg = (string) $this->input->post('imagem_base64', false);

        if ($targetType === 'bloco') {
            $res = $this->vitrine_model->salvarImagemBase64EmDisco($rawImg, 'vitrine', 'bloco');
            if (! $res['ok']) {
                return $this->jsonOut(['ok' => false, 'erro' => $res['erro']], 400);
            }

            return $this->jsonOut(['ok' => true, 'arquivo' => $res['arquivo'], 'url' => $res['url']]);
        }

        if ($targetType === 'variacao') {
            $varId = (int) $this->input->post('target_id');
            $res = $this->vitrine_model->salvarImagemBase64EmDisco($rawImg, 'produtos', 'var');
            if (! $res['ok']) {
                return $this->jsonOut(['ok' => false, 'erro' => $res['erro']], 400);
            }
            if ($varId > 0 && $this->db->table_exists('produtos_variacoes')) {
                $pvFields = $this->db->list_fields('produtos_variacoes');
                if (in_array('imagem', $pvFields, true)) {
                    $antigo = $this->db->select('imagem')->where('id', $varId)->limit(1)->get('produtos_variacoes')->row_array();
                    if ($antigo && ! empty($antigo['imagem'])) {
                        $this->vitrine_model->removerArquivoMidia((string) $antigo['imagem']);
                    }
                    $this->db->where('id', $varId)->update('produtos_variacoes', ['imagem' => $res['arquivo']]);
                }
            }

            return $this->jsonOut(['ok' => true, 'arquivo' => $res['arquivo'], 'url' => $res['url']]);
        }

        if ($targetType === 'banner') {
            $res = $this->vitrine_model->salvarImagemBase64EmDisco($rawImg, 'vitrine', 'banner');
            if (! $res['ok']) {
                return $this->jsonOut(['ok' => false, 'erro' => $res['erro']], 400);
            }
            $bannerId = (int) $this->input->post('target_id');
            if ($bannerId > 0) {
                $antigo = $this->db->where('id', $bannerId)->limit(1)->get('vitrine_banners')->row_array();
                if ($antigo && ! empty($antigo['imagem'])) {
                    $this->vitrine_model->removerArquivoMidia((string) $antigo['imagem']);
                }
                $this->db->where('id', $bannerId)->update('vitrine_banners', ['imagem' => $res['arquivo']]);
            }

            return $this->jsonOut(['ok' => true, 'arquivo' => $res['arquivo'], 'url' => $res['url']]);
        }

        if ($targetType === 'logo') {
            $res = $this->vitrine_model->salvarImagemBase64EmDisco($rawImg, 'vitrine', 'logo');
            if (! $res['ok']) {
                return $this->jsonOut(['ok' => false, 'erro' => $res['erro']], 400);
            }
            $cfgAtual = $this->vitrine_model->getConfig();
            if (! empty($cfgAtual['logo_custom'])) {
                $this->vitrine_model->removerArquivoMidia((string) $cfgAtual['logo_custom']);
            }
            $this->vitrine_model->salvarConfig(['logo_custom' => $res['arquivo']]);

            return $this->jsonOut(['ok' => true, 'arquivo' => $res['arquivo'], 'url' => $res['url']]);
        }

        if ($targetType === 'servico') {
            $servId = (int) $this->input->post('target_id');
            $res = $this->vitrine_model->salvarImagemBase64EmDisco($rawImg, 'produtos', 'serv');
            if (! $res['ok']) {
                return $this->jsonOut(['ok' => false, 'erro' => $res['erro']], 400);
            }
            if ($servId > 0) {
                $antigo = $this->db->select('vitrine_imagem')->where('idServicos', $servId)->limit(1)->get('servicos')->row_array();
                if ($antigo && ! empty($antigo['vitrine_imagem'])) {
                    $this->vitrine_model->removerArquivoMidia((string) $antigo['vitrine_imagem']);
                }
                $this->db->where('idServicos', $servId)->update('servicos', ['vitrine_imagem' => $res['arquivo']]);
            }

            return $this->jsonOut(['ok' => true, 'arquivo' => $res['arquivo'], 'url' => $res['url']]);
        }

        // Produto (com ID existente ou temp_token durante o cadastro)
        $prodId = (int) $this->input->post('target_id');
        $tempToken = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $this->input->post('temp_token'));
        if ($prodId <= 0 && $tempToken === '') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Identificador do produto não informado.'], 400);
        }

        $res = $this->vitrine_model->salvarImagemBase64EmDisco($rawImg, 'produtos', 'prod');
        if (! $res['ok']) {
            return $this->jsonOut(['ok' => false, 'erro' => $res['erro']], 400);
        }

        $fotoId = $this->vitrine_model->registrarFotoProduto($prodId, $tempToken, $res['arquivo']);
        $fotos = $prodId > 0
            ? $this->vitrine_model->getFotosProduto($prodId)
            : $this->vitrine_model->getFotosPorTempToken($tempToken);

        return $this->jsonOut([
            'ok' => true,
            'foto_id' => $fotoId,
            'arquivo' => $res['arquivo'],
            'url' => $res['url'],
            'fotos' => $fotos,
        ]);
    }

    public function definir_foto_principal()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $fotoId = (int) $this->input->post('foto_id');
        $prodId = (int) $this->input->post('produtos_id');
        $tempToken = trim((string) $this->input->post('temp_token'));

        $this->vitrine_model->definirFotoPrincipal($fotoId);
        $fotos = $prodId > 0
            ? $this->vitrine_model->getFotosProduto($prodId)
            : $this->vitrine_model->getFotosPorTempToken($tempToken);

        return $this->jsonOut(['ok' => true, 'fotos' => $fotos]);
    }

    public function excluir_foto_produto()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $fotoId = (int) $this->input->post('foto_id');
        $prodId = (int) $this->input->post('produtos_id');
        $tempToken = trim((string) $this->input->post('temp_token'));

        $this->vitrine_model->excluirFotoProduto($fotoId);
        $fotos = $prodId > 0
            ? $this->vitrine_model->getFotosProduto($prodId)
            : $this->vitrine_model->getFotosPorTempToken($tempToken);

        return $this->jsonOut(['ok' => true, 'fotos' => $fotos]);
    }

    public function excluir_imagem_servico()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $servId = (int) $this->input->post('id');
        if ($servId <= 0) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Serviço inválido.'], 400);
        }
        $row = $this->db->select('vitrine_imagem')->where('idServicos', $servId)->limit(1)->get('servicos')->row_array();
        if ($row && ! empty($row['vitrine_imagem'])) {
            $this->vitrine_model->removerArquivoMidia((string) $row['vitrine_imagem']);
        }
        $this->db->where('idServicos', $servId)->update('servicos', ['vitrine_imagem' => null]);

        return $this->jsonOut(['ok' => true]);
    }

    private function resolverUrlRelativa(string $baseUrl, string $location): string
    {
        $loc = trim($location);
        if ($loc === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $loc)) {
            return $loc;
        }
        $p = @parse_url($baseUrl);
        if (! $p || empty($p['scheme']) || empty($p['host'])) {
            return '';
        }
        $origin = $p['scheme'] . '://' . $p['host'] . (! empty($p['port']) ? ':' . $p['port'] : '');
        if (strpos($loc, '//') === 0) {
            return $p['scheme'] . ':' . $loc;
        }
        if ($loc[0] === '/') {
            return $origin . $loc;
        }
        $path = (string) ($p['path'] ?? '/');
        $dir = rtrim(substr($path, 0, strrpos($path, '/') !== false ? strrpos($path, '/') : 0), '/');

        return $origin . ($dir !== '' ? $dir : '') . '/' . $loc;
    }

    private function httpGetExterno(string $url, int $timeout = 12, int $maxBytes = 8388608, array $extraHeaders = [], ?string $customUa = null): array
    {
        $ua = $customUa ?: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';
        $currentUrl = $url;
        $maxRedirects = 3;
        $sslErrnos = [35, 51, 58, 60, 77, 83];

        if (function_exists('curl_init')) {
            for ($hop = 0; $hop <= $maxRedirects; $hop++) {
                $headers = array_merge(['Accept-Language: pt-BR,pt;q=0.9,en-US;q=0.8'], $extraHeaders);
                $body = false;
                $code = 0;
                $err = '';
                $errno = 0;
                $location = '';

                foreach ([true, false] as $attemptIdx => $verifySsl) {
                    $location = '';
                    $ch = curl_init($currentUrl);
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_TIMEOUT => $timeout,
                        CURLOPT_CONNECTTIMEOUT => 6,
                        CURLOPT_FOLLOWLOCATION => false,
                        CURLOPT_ENCODING => '',
                        CURLOPT_IPRESOLVE => defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1,
                        CURLOPT_SSL_VERIFYPEER => $verifySsl,
                        CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
                        CURLOPT_USERAGENT => $ua,
                        CURLOPT_HTTPHEADER => $headers,
                        CURLOPT_HEADERFUNCTION => static function ($curl, $headerLine) use (&$location) {
                            $len = strlen($headerLine);
                            if (stripos($headerLine, 'Location:') === 0) {
                                $location = trim(substr($headerLine, 9));
                            }

                            return $len;
                        },
                    ]);

                    $body = curl_exec($ch);
                    $errno = (int) curl_errno($ch);
                    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $err = curl_error($ch);
                    curl_close($ch);

                    if ($body !== false) {
                        break;
                    }
                    if ($attemptIdx === 0 && in_array($errno, $sslErrnos, true)) {
                        continue;
                    }
                    break;
                }

                if ($body === false) {
                    // Fallback para file_get_contents se allow_url_fopen estiver disponível
                    if ($hop === 0 && ini_get('allow_url_fopen')) {
                        $ctx = stream_context_create([
                            'http' => [
                                'method' => 'GET',
                                'timeout' => $timeout,
                                'header' => implode("\r\n", array_merge(['User-Agent: ' . $ua], $headers)),
                                'ignore_errors' => true,
                                'follow_location' => 1,
                                'max_redirects' => 3,
                            ],
                            'ssl' => [
                                'verify_peer' => false,
                                'verify_peer_name' => false,
                            ],
                        ]);
                        $rawBody = @file_get_contents($currentUrl, false, $ctx);
                        if ($rawBody !== false && strlen($rawBody) > 0 && ($maxBytes <= 0 || strlen($rawBody) <= $maxBytes)) {
                            $httpStatus = 200;
                            if (! empty($http_response_header) && is_array($http_response_header)) {
                                foreach ($http_response_header as $hl) {
                                    if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $hl, $ms)) {
                                        $httpStatus = (int) $ms[1];
                                    }
                                }
                            }
                            if ($httpStatus >= 200 && $httpStatus < 300) {
                                return ['ok' => true, 'body' => (string) $rawBody, 'code' => $httpStatus, 'final_url' => $currentUrl];
                            }
                        }
                    }

                    return ['ok' => false, 'erro' => $err !== '' ? $err : 'Falha de rede'];
                }

                if ($maxBytes > 0 && strlen((string) $body) > $maxBytes) {
                    return ['ok' => false, 'erro' => 'Resposta externa excedeu o limite permitido.'];
                }

                if (in_array($code, [301, 302, 303, 307, 308], true) && $location !== '' && $hop < $maxRedirects) {
                    $nextUrl = $this->resolverUrlRelativa($currentUrl, $location);
                    $check = $this->urlPublicaSegura($nextUrl);
                    if (! $check['ok']) {
                        return ['ok' => false, 'erro' => $check['erro']];
                    }
                    $currentUrl = $check['url'];
                    continue;
                }

                if ($code < 200 || $code >= 300) {
                    return ['ok' => false, 'erro' => $err !== '' ? $err : ('HTTP ' . $code), 'code' => $code];
                }

                return ['ok' => true, 'body' => (string) $body, 'code' => $code, 'final_url' => $currentUrl];
            }

            return ['ok' => false, 'erro' => 'Muitos redirecionamentos'];
        }

        if (ini_get('allow_url_fopen')) {
            $headers = array_merge(['User-Agent: ' . $ua, 'Accept-Language: pt-BR,pt;q=0.9,en-US;q=0.8'], $extraHeaders);
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'timeout' => $timeout,
                    'header' => implode("\r\n", $headers),
                    'ignore_errors' => true,
                    'follow_location' => 1,
                    'max_redirects' => 3,
                ],
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ]);
            $rawBody = @file_get_contents($currentUrl, false, $ctx);
            if ($rawBody !== false && ($maxBytes <= 0 || strlen($rawBody) <= $maxBytes)) {
                return ['ok' => true, 'body' => (string) $rawBody, 'code' => 200, 'final_url' => $currentUrl];
            }
        }

        return ['ok' => false, 'erro' => 'Extensão PHP cURL não habilitada no servidor.'];
    }

    private function httpPostJsonExterno(string $url, array $payload, int $timeout = 10, array $extraHeaders = []): array
    {
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';
        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers = array_merge([
            'Content-Type: application/json',
            'Accept: application/json',
            'Accept-Language: pt-BR,pt;q=0.9',
        ], $extraHeaders);
        $sslErrnos = [35, 51, 58, 60, 77, 83];

        if (function_exists('curl_init')) {
            $body = false;
            $code = 0;
            $err = '';
            $errno = 0;

            foreach ([true, false] as $attemptIdx => $verifySsl) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $jsonBody,
                    CURLOPT_TIMEOUT => $timeout,
                    CURLOPT_CONNECTTIMEOUT => 6,
                    CURLOPT_IPRESOLVE => defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1,
                    CURLOPT_SSL_VERIFYPEER => $verifySsl,
                    CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
                    CURLOPT_USERAGENT => $ua,
                    CURLOPT_HTTPHEADER => $headers,
                ]);
                $body = curl_exec($ch);
                $errno = (int) curl_errno($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $err = curl_error($ch);
                curl_close($ch);

                if ($body !== false) {
                    break;
                }
                if ($attemptIdx === 0 && in_array($errno, $sslErrnos, true)) {
                    continue;
                }
                break;
            }

            if ($body !== false) {
                return [
                    'ok' => ($code >= 200 && $code < 300),
                    'code' => $code,
                    'body' => (string) $body,
                    'erro' => ($code >= 200 && $code < 300) ? '' : 'HTTP ' . $code,
                ];
            }
        }

        if (ini_get('allow_url_fopen')) {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'timeout' => $timeout,
                    'header' => implode("\r\n", array_merge(['User-Agent: ' . $ua], $headers)),
                    'content' => $jsonBody,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ]);
            $rawBody = @file_get_contents($url, false, $ctx);
            if ($rawBody !== false && strlen($rawBody) > 0) {
                $httpStatus = 200;
                if (! empty($http_response_header) && is_array($http_response_header)) {
                    foreach ($http_response_header as $hl) {
                        if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $hl, $ms)) {
                            $httpStatus = (int) $ms[1];
                        }
                    }
                }

                return [
                    'ok' => ($httpStatus >= 200 && $httpStatus < 300),
                    'code' => $httpStatus,
                    'body' => (string) $rawBody,
                    'erro' => ($httpStatus >= 200 && $httpStatus < 300) ? '' : 'HTTP ' . $httpStatus,
                ];
            }
        }

        return ['ok' => false, 'code' => 0, 'body' => '', 'erro' => 'Falha de rede externa'];
    }

    private function parsearListaChaves(string $raw): array
    {
        $partes = preg_split('/[\r\n,;]+/', $raw) ?: [];
        $chaves = [];
        foreach ($partes as $p) {
            $k = trim($p);
            if ($k !== '' && ! in_array($k, $chaves, true)) {
                $chaves[] = $k;
            }
        }

        return $chaves;
    }

    private function normalizarTextoBusca(string $s): string
    {
        $s = html_entity_decode($s, ENT_QUOTES, 'UTF-8');
        $mapa = [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
            'Á' => 'a', 'À' => 'a', 'Ã' => 'a', 'Â' => 'a', 'Ä' => 'a',
            'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
            'Í' => 'i', 'Ì' => 'i', 'Î' => 'i', 'Ï' => 'i',
            'Ó' => 'o', 'Ò' => 'o', 'Õ' => 'o', 'Ô' => 'o', 'Ö' => 'o',
            'Ú' => 'u', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
            'Ç' => 'c', 'Ñ' => 'n',
        ];
        $s = strtr($s, $mapa);
        $s = function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $s));
    }

    private function filtrarTextoRelevanteParaTermo(string $texto, string $termo): bool
    {
        $stopwords = [
            'para', 'com', 'sem', 'por', 'das', 'dos', 'uma', 'uns', 'umas', 'que',
            'mini', 'micro', 'super', 'ultra', 'pro', 'max', 'plus', 'kit', 'novo', 'nova',
            'original', 'fundo', 'branco', 'branca', 'preto', 'preta', 'azul', 'verde',
            'rosa', 'ouro', 'prata', 'grande', 'pequeno', 'pequena', 'portatil',
            'eletrico', 'eletrica', 'digital', 'usb', 'led', 'full', 'tipo', 'modelo',
        ];
        $termoNorm = $this->normalizarTextoBusca($termo);
        $tokens = array_filter(explode(' ', $termoNorm), static function ($w) use ($stopwords) {
            return strlen($w) >= 3 && ! in_array($w, $stopwords, true);
        });
        if (empty($tokens)) {
            return true;
        }
        $textoNorm = ' ' . $this->normalizarTextoBusca($texto) . ' ';
        foreach ($tokens as $tk) {
            if (strpos($textoNorm, $tk) !== false) {
                return true;
            }
        }

        return false;
    }

    private function extrairItensBing(string $html, string $termo, callable $addItem, int $limite = 18, string $fonteLabel = 'Bing BR'): int
    {
        $adicionados = 0;

        // 1) Formato atual do Bing com atributos HTML escapados (&quot;murl&quot;:&quot;...&quot; ... &quot;turl&quot;:&quot;...&quot;)
        if (preg_match_all('/&quot;murl&quot;:&quot;(https?:\/\/(?:(?!&quot;).)+)&quot;((?:(?!&quot;murl&quot;).)*?)&quot;turl&quot;:&quot;(https?:\/\/(?:(?!&quot;).)+)&quot;((?:(?!&quot;murl&quot;).){0,1200})/s', $html, $pairs, PREG_SET_ORDER)) {
            foreach ($pairs as $p) {
                $url = str_replace('\\/', '/', html_entity_decode($p[1], ENT_QUOTES, 'UTF-8'));
                $thumb = str_replace('\\/', '/', html_entity_decode($p[3], ENT_QUOTES, 'UTF-8'));
                $titulo = $termo;
                if (! empty($p[4]) && preg_match('/&quot;t&quot;:&quot;((?:(?!&quot;).)+)&quot;/s', $p[4], $tm)) {
                    $tCand = trim(html_entity_decode($tm[1], ENT_QUOTES, 'UTF-8'));
                    if ($tCand !== '') {
                        $titulo = $tCand;
                    }
                }
                $addItem([
                    'url' => $url,
                    'thumb' => $thumb !== '' ? $thumb : $url,
                    'titulo' => $titulo,
                    'fonte' => $fonteLabel,
                ]);
                $adicionados++;
                if ($adicionados >= $limite) {
                    return $adicionados;
                }
            }
        }

        // 2) Fallback: atributo m="..." JSON escapado
        if ($adicionados === 0 && preg_match_all('/\bm=(["\'])(.*?)\1/s', $html, $matches)) {
            foreach ($matches[2] as $rawMeta) {
                $decoded = html_entity_decode($rawMeta, ENT_QUOTES, 'UTF-8');
                $meta = @json_decode($decoded, true);
                if (! is_array($meta) || empty($meta['murl'])) {
                    continue;
                }
                $addItem([
                    'url' => (string) $meta['murl'],
                    'thumb' => (string) ($meta['turl'] ?? $meta['murl']),
                    'titulo' => trim((string) ($meta['desc'] ?? $meta['t'] ?? $termo)),
                    'fonte' => $fonteLabel,
                ]);
                $adicionados++;
                if ($adicionados >= $limite) {
                    return $adicionados;
                }
            }
        }

        // 3) Fallback: JSON não-escapado ("murl":"...") ou apenas murl escapado
        if ($adicionados === 0 && preg_match_all('/(?:"murl"|&quot;murl&quot;):(?:"|&quot;)(https?:[^"&]+|(?:https?:\/\/(?:(?!&quot;).)+))(?:"|&quot;)/i', $html, $mUrls)) {
            foreach ($mUrls[1] as $rawUrl) {
                $u = str_replace('\\/', '/', html_entity_decode($rawUrl, ENT_QUOTES, 'UTF-8'));
                $addItem([
                    'url' => $u,
                    'thumb' => $u,
                    'titulo' => $termo,
                    'fonte' => $fonteLabel,
                ]);
                $adicionados++;
                if ($adicionados >= $limite) {
                    return $adicionados;
                }
            }
        }

        return $adicionados;
    }

    private function urlPublicaSegura(string $rawUrl): array
    {
        $url = trim($rawUrl);
        $parts = @parse_url($url);
        if (! $parts || empty($parts['scheme']) || empty($parts['host'])) {
            return ['ok' => false, 'erro' => 'URL inválida.'];
        }
        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return ['ok' => false, 'erro' => 'Apenas URLs HTTP ou HTTPS são permitidas.'];
        }

        $host = strtolower((string) $parts['host']);
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return ['ok' => false, 'erro' => 'Endereços locais são bloqueados por segurança.'];
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
        if (empty($ips)) {
            return ['ok' => false, 'erro' => 'Não foi possível resolver o domínio da imagem.'];
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return ['ok' => false, 'erro' => 'Endereço de rede privado bloqueado por segurança.'];
            }
        }

        return ['ok' => true, 'url' => $url];
    }

    private function vitrineEstadoCachePath(string $nome): string
    {
        $safe = preg_replace('/[^a-z0-9_-]/i', '_', $nome);
        $base = defined('APPPATH') ? rtrim((string) APPPATH, '/\\') . '/cache' : sys_get_temp_dir();
        if (! is_dir($base)) {
            @mkdir($base, 0775, true);
        }
        if (! is_dir($base) || ! is_writable($base)) {
            $base = rtrim(sys_get_temp_dir(), '/\\');
        }

        return $base . '/mapos_vitrine_pool_' . $safe . '.json';
    }

    private function lerEstadoCooldown(string $nome): array
    {
        $path = $this->vitrineEstadoCachePath($nome);
        if (! is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        $data = $raw ? @json_decode($raw, true) : null;

        return is_array($data) ? $data : [];
    }

    private function salvarEstadoCooldown(string $nome, array $estado): void
    {
        $path = $this->vitrineEstadoCachePath($nome);
        @file_put_contents($path, json_encode($estado, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    public function zerar_cooldown_midia()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }

        foreach (['search_providers', 'removebg_keys', 'serper_keys', 'google_cse_keys'] as $pool) {
            $path = $this->vitrineEstadoCachePath($pool);
            if (is_file($path)) {
                @unlink($path);
            }
        }

        return $this->jsonOut(['ok' => true, 'msg' => 'Cooldown zerado com sucesso.']);
    }

    public function buscar_fotos_online()
    {
        if (! $this->exigirPermissaoEstudioMidia(false)) {
            return;
        }

        $termo = trim((string) ($this->input->get('q') ?: $this->input->post('q')));
        if ($termo === '') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Informe um termo para pesquisar fotos.'], 400);
        }

        $termoLimpo = trim((string) preg_replace('/\s+/', ' ', preg_replace('/[,;|]+/', ' ', $termo)));
        $palavrasCurto = array_slice(array_values(array_filter(explode(' ', $termoLimpo))), 0, 3);
        $termoCurto = implode(' ', $palavrasCurto);

        $fundoBranco = ($this->input->get('fundo_branco') ?: $this->input->post('fundo_branco')) == '1';
        $query = $termo . ($fundoBranco ? ' fundo branco' : '');
        $itens = [];
        $vistos = [];
        $fontesUsadas = [];
        $falhasRede = 0;

        $addItem = static function (array $item) use (&$itens, &$vistos) {
            $u = trim((string) ($item['url'] ?? ''));
            if ($u === '' || ! preg_match('#^https?://#i', $u) || isset($vistos[$u])) {
                return;
            }
            $vistos[$u] = true;
            $itens[] = [
                'url' => $u,
                'thumb' => trim((string) ($item['thumb'] ?? $u)) ?: $u,
                'titulo' => trim((string) ($item['titulo'] ?? '')),
                'fonte' => (string) ($item['fonte'] ?? 'Web'),
            ];
        };

        $agora = time();
        $cfg = $this->vitrine_model->getConfig();
        $serperKeys = $this->parsearListaChaves((string) ($cfg['serper_api_key'] ?? ''));
        $gcseKeys = $this->parsearListaChaves((string) ($cfg['google_cse_api_key'] ?? ''));
        $gcseCx = trim((string) ($cfg['google_cse_cx'] ?? ''));
        $googleConfigurado = ! empty($serperKeys) || (! empty($gcseKeys) && $gcseCx !== '');

        $cooldownMap = $this->lerEstadoCooldown('search_providers');
        $ordemBase = [];
        if (! empty($serperKeys)) {
            $ordemBase[] = 'google_serper';
        }
        if (! empty($gcseKeys) && $gcseCx !== '') {
            $ordemBase[] = 'google_cse';
        }
        $ordemBase[] = 'bing_async';
        $ordemBase[] = 'bing_search';
        $ordemBase[] = 'duckduckgo_br';
        $ordemBase[] = 'openverse';
        $ordemBase[] = 'wikimedia';

        $ativos = [];
        $emCooldown = [];
        foreach ($ordemBase as $prov) {
            $ate = (int) ($cooldownMap[$prov]['until'] ?? 0);
            if ($ate <= $agora) {
                $ativos[] = $prov;
            } else {
                $emCooldown[$prov] = $ate;
            }
        }
        asort($emCooldown);
        $fila = array_merge($ativos, array_keys($emCooldown));
        $provedoresOk = [];

        $marcarFalha = static function (string $prov, int $httpCode, string $erro) use (&$cooldownMap, &$falhasRede, $agora) {
            if (in_array($httpCode, [403, 429, 500, 502, 503, 504], true) || $erro !== '') {
                $falhasRede++;
                $cooldownMap[$prov] = ['until' => $agora + 90, 'code' => $httpCode, 'erro' => mb_substr($erro, 0, 120)];
            }
        };

        $bingHeaders = [
            'Accept: text/html,application/xhtml+xml,*/*',
            'Accept-Language: pt-BR,pt;q=0.9',
            'Cookie: SRCHHPGUSR=SRCHLANG=pt&UTC=-180; _EDGE_S=mkt=pt-br&ui=pt-br',
        ];

        foreach ($fila as $prov) {
            if (count($itens) >= 12) {
                break;
            }

            if ($prov === 'google_serper') {
                $serperState = $this->lerEstadoCooldown('serper_keys');
                $antesTotal = count($itens);
                foreach ($serperKeys as $k) {
                    $kh = md5($k);
                    if ((int) ($serperState[$kh]['until'] ?? 0) > $agora) {
                        continue;
                    }
                    $resSp = $this->httpPostJsonExterno(
                        'https://google.serper.dev/images',
                        [
                            'q' => $query,
                            'gl' => 'br',
                            'hl' => 'pt-br',
                            'num' => 20,
                        ],
                        10,
                        ['X-API-KEY: ' . $k]
                    );
                    if ($resSp['ok']) {
                        $jsonSp = @json_decode($resSp['body'], true);
                        foreach (($jsonSp['images'] ?? []) as $row) {
                            if (empty($row['imageUrl'])) {
                                continue;
                            }
                            $addItem([
                                'url' => (string) $row['imageUrl'],
                                'thumb' => (string) ($row['thumbnailUrl'] ?? $row['imageUrl']),
                                'titulo' => (string) ($row['title'] ?? $termo),
                                'fonte' => 'Google BR',
                            ]);
                            if (count($itens) >= 18) {
                                break;
                            }
                        }
                        if (count($itens) > $antesTotal) {
                            unset($serperState[$kh]);
                            break;
                        }
                    } else {
                        $code = (int) ($resSp['code'] ?? 0);
                        if (in_array($code, [400, 401, 402, 403, 429], true)) {
                            $serperState[$kh] = ['until' => $agora + 21600, 'code' => $code];
                        } else {
                            $falhasRede++;
                        }
                    }
                }
                $this->salvarEstadoCooldown('serper_keys', $serperState);
                if (count($itens) > $antesTotal) {
                    unset($cooldownMap['google_serper']);
                    if (! in_array('Google BR', $fontesUsadas, true)) {
                        $fontesUsadas[] = 'Google BR';
                    }
                    $provedoresOk[] = 'google_serper';
                }
            } elseif ($prov === 'google_cse') {
                $cseState = $this->lerEstadoCooldown('google_cse_keys');
                $antesTotal = count($itens);
                foreach ($gcseKeys as $k) {
                    $kh = md5($k);
                    if ((int) ($cseState[$kh]['until'] ?? 0) > $agora) {
                        continue;
                    }
                    $cseUrl = 'https://www.googleapis.com/customsearch/v1?' . http_build_query([
                        'key' => $k,
                        'cx' => $gcseCx,
                        'q' => $query,
                        'searchType' => 'image',
                        'gl' => 'br',
                        'hl' => 'pt-BR',
                        'lr' => 'lang_pt',
                        'safe' => 'active',
                        'num' => 10,
                    ]);
                    $resCse = $this->httpGetExterno($cseUrl, 10, 2097152, ['Accept: application/json']);
                    if ($resCse['ok']) {
                        $jsonCse = @json_decode($resCse['body'], true);
                        foreach (($jsonCse['items'] ?? []) as $row) {
                            if (empty($row['link'])) {
                                continue;
                            }
                            $addItem([
                                'url' => (string) $row['link'],
                                'thumb' => (string) ($row['image']['thumbnailLink'] ?? $row['link']),
                                'titulo' => (string) ($row['title'] ?? $termo),
                                'fonte' => 'Google BR',
                            ]);
                            if (count($itens) >= 18) {
                                break;
                            }
                        }
                        if (count($itens) > $antesTotal) {
                            unset($cseState[$kh]);
                            break;
                        }
                    } else {
                        $code = (int) ($resCse['code'] ?? 0);
                        if (in_array($code, [403, 429], true)) {
                            $cseState[$kh] = ['until' => $agora + 21600, 'code' => $code];
                        } else {
                            $falhasRede++;
                        }
                    }
                }
                $this->salvarEstadoCooldown('google_cse_keys', $cseState);
                if (count($itens) > $antesTotal) {
                    unset($cooldownMap['google_cse']);
                    if (! in_array('Google BR', $fontesUsadas, true)) {
                        $fontesUsadas[] = 'Google BR';
                    }
                    $provedoresOk[] = 'google_cse';
                }
            } elseif ($prov === 'bing_async') {
                $consultas = [$query];
                if ($fundoBranco && $termoLimpo !== '') {
                    $consultas[] = $termoLimpo;
                }
                $antesTotal = count($itens);
                foreach ($consultas as $qTry) {
                    if (count($itens) >= 4) {
                        break;
                    }
                    $bingUrl = 'https://www.bing.com/images/async?' . http_build_query([
                        'q' => $qTry,
                        'first' => 0,
                        'count' => 28,
                        'adlt' => 'moderate',
                        'mkt' => 'pt-BR',
                        'cc' => 'BR',
                        'setlang' => 'pt-BR',
                        'ensearch' => 0,
                        'qft' => $fundoBranco && $qTry === $query ? '+filterui:photo-photo' : '',
                    ]);
                    $resBing = $this->httpGetExterno($bingUrl, 10, 4194304, $bingHeaders);
                    if ($resBing['ok']) {
                        $this->extrairItensBing($resBing['body'], $termo, $addItem, 18, 'Bing BR');
                    } else {
                        $marcarFalha('bing_async', (int) ($resBing['code'] ?? 0), (string) ($resBing['erro'] ?? ''));
                        break;
                    }
                }
                if (count($itens) > $antesTotal) {
                    unset($cooldownMap['bing_async']);
                    if (! in_array('Bing BR', $fontesUsadas, true)) {
                        $fontesUsadas[] = 'Bing BR';
                    }
                    $provedoresOk[] = 'bing_async';
                }
            } elseif ($prov === 'bing_search') {
                $bingSearchUrl = 'https://www.bing.com/images/search?' . http_build_query([
                    'q' => $termoLimpo !== '' ? $termoLimpo : $termo,
                    'form' => 'HDRSC3',
                    'mkt' => 'pt-BR',
                    'cc' => 'BR',
                    'setlang' => 'pt-BR',
                    'ensearch' => 0,
                ]);
                $resBs = $this->httpGetExterno($bingSearchUrl, 10, 4194304, $bingHeaders);
                if ($resBs['ok']) {
                    $antes = count($itens);
                    $this->extrairItensBing($resBs['body'], $termo, $addItem, 18, 'Bing BR');
                    if (count($itens) > $antes) {
                        unset($cooldownMap['bing_search']);
                        if (! in_array('Bing BR', $fontesUsadas, true)) {
                            $fontesUsadas[] = 'Bing BR';
                        }
                        $provedoresOk[] = 'bing_search';
                    }
                } else {
                    $marcarFalha('bing_search', (int) ($resBs['code'] ?? 0), (string) ($resBs['erro'] ?? ''));
                }
            } elseif ($prov === 'duckduckgo_br') {
                if (count($itens) >= 4) {
                    continue;
                }
                $qDdg = $termoLimpo !== '' ? $termoLimpo : $termo;
                $antesTotal = count($itens);
                $ddgInitUrl = 'https://duckduckgo.com/?' . http_build_query([
                    'q' => $qDdg,
                    'kl' => 'br-pt',
                    'iax' => 'images',
                    'ia' => 'images',
                ]);
                $resDdgInit = $this->httpGetExterno($ddgInitUrl, 8, 2097152, [
                    'Accept: text/html,application/xhtml+xml,*/*',
                    'Accept-Language: pt-BR,pt;q=0.9',
                ]);
                if ($resDdgInit['ok'] && preg_match('/vqd=["\']?([0-9a-zA-Z_-]+)/', $resDdgInit['body'], $mVqd)) {
                    $ddgApiUrl = 'https://duckduckgo.com/i.js?' . http_build_query([
                        'l' => 'br-pt',
                        'o' => 'json',
                        'q' => $qDdg,
                        'vqd' => $mVqd[1],
                        'f' => ',,,,,',
                        'p' => 1,
                    ]);
                    $resDdg = $this->httpGetExterno($ddgApiUrl, 10, 2097152, [
                        'Referer: https://duckduckgo.com/',
                        'Accept: application/json',
                        'Accept-Language: pt-BR,pt;q=0.9',
                    ]);
                    if ($resDdg['ok']) {
                        $jsonDdg = @json_decode($resDdg['body'], true);
                        foreach (($jsonDdg['results'] ?? []) as $row) {
                            if (empty($row['image'])) {
                                continue;
                            }
                            $addItem([
                                'url' => (string) $row['image'],
                                'thumb' => (string) ($row['thumbnail'] ?? $row['image']),
                                'titulo' => (string) ($row['title'] ?? $termo),
                                'fonte' => 'DuckDuckGo BR',
                            ]);
                            if (count($itens) >= 18) {
                                break;
                            }
                        }
                    } else {
                        $marcarFalha('duckduckgo_br', (int) ($resDdg['code'] ?? 0), (string) ($resDdg['erro'] ?? ''));
                    }
                } elseif (! $resDdgInit['ok']) {
                    $marcarFalha('duckduckgo_br', (int) ($resDdgInit['code'] ?? 0), (string) ($resDdgInit['erro'] ?? ''));
                }
                if (count($itens) > $antesTotal) {
                    unset($cooldownMap['duckduckgo_br']);
                    if (! in_array('DuckDuckGo BR', $fontesUsadas, true)) {
                        $fontesUsadas[] = 'DuckDuckGo BR';
                    }
                    $provedoresOk[] = 'duckduckgo_br';
                }
            } elseif ($prov === 'openverse') {
                if (count($itens) >= 4) {
                    continue;
                }
                $consultasOv = array_unique(array_filter([$termoLimpo, $termoCurto]));
                $antesTotal = count($itens);
                foreach ($consultasOv as $qOv) {
                    if (count($itens) >= 6) {
                        break;
                    }
                    $openUrl = 'https://api.openverse.org/v1/images/?' . http_build_query([
                        'q' => $qOv,
                        'page_size' => 16,
                    ]);
                    $resOpen = $this->httpGetExterno(
                        $openUrl,
                        10,
                        2097152,
                        ['Accept: application/json'],
                        'MapOS-Vitrine/1.0 (https://github.com/RamonSilva20/mapos)'
                    );
                    if ($resOpen['ok']) {
                        $jsonOpen = @json_decode($resOpen['body'], true);
                        foreach (($jsonOpen['results'] ?? []) as $row) {
                            if (empty($row['url'])) {
                                continue;
                            }
                            $tituloRow = (string) ($row['title'] ?? $termo);
                            if (! $this->filtrarTextoRelevanteParaTermo($tituloRow . ' ' . (string) $row['url'], $termoLimpo)) {
                                continue;
                            }
                            $addItem([
                                'url' => (string) $row['url'],
                                'thumb' => (string) ($row['thumbnail'] ?? $row['url']),
                                'titulo' => $tituloRow,
                                'fonte' => 'Openverse',
                            ]);
                            if (count($itens) >= 18) {
                                break;
                            }
                        }
                    } else {
                        $marcarFalha('openverse', (int) ($resOpen['code'] ?? 0), (string) ($resOpen['erro'] ?? ''));
                        break;
                    }
                }
                if (count($itens) > $antesTotal) {
                    unset($cooldownMap['openverse']);
                    $fontesUsadas[] = 'Openverse';
                    $provedoresOk[] = 'openverse';
                }
            } elseif ($prov === 'wikimedia') {
                if (count($itens) >= 4) {
                    continue;
                }
                $consultasWk = array_unique(array_filter([$termoLimpo, $termoCurto]));
                $antesTotal = count($itens);
                foreach ($consultasWk as $qWk) {
                    if (count($itens) >= 6) {
                        break;
                    }
                    $wikiUrl = 'https://commons.wikimedia.org/w/api.php?' . http_build_query([
                        'action' => 'query',
                        'generator' => 'search',
                        'gsrsearch' => $qWk . ' filetype:bitmap',
                        'gsrnamespace' => 6,
                        'gsrlimit' => 14,
                        'prop' => 'imageinfo',
                        'iiprop' => 'url|mime',
                        'iiurlwidth' => 600,
                        'format' => 'json',
                    ]);
                    $resWiki = $this->httpGetExterno(
                        $wikiUrl,
                        10,
                        2097152,
                        ['Accept: application/json'],
                        'MapOS-Vitrine/1.0 (Map-OS)'
                    );
                    if ($resWiki['ok']) {
                        $jsonWiki = @json_decode($resWiki['body'], true);
                        if (! empty($jsonWiki['error'])) {
                            $marcarFalha('wikimedia', 429, (string) ($jsonWiki['error']['code'] ?? 'busy'));
                            break;
                        }
                        foreach (($jsonWiki['query']['pages'] ?? []) as $pg) {
                            $ii = $pg['imageinfo'][0] ?? null;
                            if (! $ii || empty($ii['url'])) {
                                continue;
                            }
                            $tituloRow = preg_replace('/^File:/i', '', (string) ($pg['title'] ?? $termo));
                            if (! $this->filtrarTextoRelevanteParaTermo($tituloRow . ' ' . (string) $ii['url'], $termoLimpo)) {
                                continue;
                            }
                            $addItem([
                                'url' => (string) $ii['url'],
                                'thumb' => (string) ($ii['thumburl'] ?? $ii['url']),
                                'titulo' => $tituloRow,
                                'fonte' => 'Wikimedia',
                            ]);
                        }
                    } else {
                        $marcarFalha('wikimedia', (int) ($resWiki['code'] ?? 0), (string) ($resWiki['erro'] ?? ''));
                        break;
                    }
                }
                if (count($itens) > $antesTotal) {
                    unset($cooldownMap['wikimedia']);
                    $fontesUsadas[] = 'Wikimedia';
                    $provedoresOk[] = 'wikimedia';
                }
            }
        }

        $this->salvarEstadoCooldown('search_providers', $cooldownMap);
        $diagnostico = '';
        if (empty($itens) && $falhasRede >= 2) {
            $diagnostico = 'server_network_error';
        }

        return $this->jsonOut([
            'ok' => true,
            'itens' => $itens,
            'fonte' => implode(', ', $fontesUsadas),
            'fonte_principal' => $fontesUsadas[0] ?? '',
            'google_configurado' => $googleConfigurado,
            'provedores_ok' => $provedoresOk,
            'diagnostico' => $diagnostico,
            'aviso' => empty($itens)
                ? ($diagnostico === 'server_network_error'
                    ? 'A hospedagem bloqueou a busca externa. Use o link do Google Imagens acima e cole a foto com Ctrl+V.'
                    : 'Nenhuma imagem encontrada online no momento.')
                : '',
        ]);
    }

    public function importar_foto_url()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método inválido.'], 405);
        }
        if (! $this->exigirPermissaoEstudioMidia(true)) {
            return;
        }

        $rawUrl = trim((string) $this->input->post('url', false));
        $thumbUrl = trim((string) $this->input->post('thumb_url', false));
        $check = $this->urlPublicaSegura($rawUrl);
        if (! $check['ok']) {
            return $this->jsonOut(['ok' => false, 'erro' => $check['erro']], 400);
        }

        $parts = @parse_url($check['url']);
        $refHeaders = ['Accept: image/avif,image/webp,image/png,image/jpeg,*/*;q=0.8'];
        if ($parts && ! empty($parts['scheme']) && ! empty($parts['host'])) {
            $refHeaders[] = 'Referer: ' . $parts['scheme'] . '://' . $parts['host'] . '/';
        }

        $res = $this->httpGetExterno($check['url'], 14, 8388608, $refHeaders);
        $info = $res['ok'] ? @getimagesizefromstring($res['body']) : false;

        if ((! $res['ok'] || ! $info || empty($info[0]) || empty($info[1])) && $thumbUrl !== '' && $thumbUrl !== $rawUrl) {
            $checkThumb = $this->urlPublicaSegura($thumbUrl);
            if ($checkThumb['ok']) {
                $tParts = @parse_url($checkThumb['url']);
                $tHeaders = ['Accept: image/avif,image/webp,image/png,image/jpeg,*/*;q=0.8'];
                if ($tParts && ! empty($tParts['scheme']) && ! empty($tParts['host'])) {
                    $tHeaders[] = 'Referer: ' . $tParts['scheme'] . '://' . $tParts['host'] . '/';
                }
                $resThumb = $this->httpGetExterno($checkThumb['url'], 12, 8388608, $tHeaders);
                $infoThumb = $resThumb['ok'] ? @getimagesizefromstring($resThumb['body']) : false;
                if ($resThumb['ok'] && $infoThumb && ! empty($infoThumb[0]) && ! empty($infoThumb[1])) {
                    $res = $resThumb;
                    $info = $infoThumb;
                }
            }
        }

        if (! $res['ok']) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Não foi possível baixar esta imagem (' . $res['erro'] . ').'], 400);
        }

        if (! $info || empty($info[0]) || empty($info[1])) {
            return $this->jsonOut(['ok' => false, 'erro' => 'O link informado não retornou uma imagem válida.'], 400);
        }

        $dataUri = $this->converterBinarioParaDataUri($res['body'], $info['mime'] ?? 'image/jpeg');

        return $this->jsonOut(['ok' => true, 'data_uri' => $dataUri]);
    }

    private function converterBinarioParaDataUri(string $binary, string $mime = 'image/jpeg'): string
    {
        if (function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($binary);
            if ($img) {
                $w = imagesx($img);
                $h = imagesy($img);
                $maxDim = 1100;
                if ($w > $maxDim || $h > $maxDim) {
                    $ratio = min($maxDim / max(1, $w), $maxDim / max(1, $h));
                    $nw = max(1, (int) round($w * $ratio));
                    $nh = max(1, (int) round($h * $ratio));
                } else {
                    $nw = $w;
                    $nh = $h;
                }
                $canvas = imagecreatetruecolor($nw, $nh);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
                imagefill($canvas, 0, 0, $transparent);
                imagecopyresampled($canvas, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($img);

                ob_start();
                imagepng($canvas, null, 6);
                $pngBytes = ob_get_clean();
                imagedestroy($canvas);

                if ($pngBytes !== false && strlen($pngBytes) > 0) {
                    return 'data:image/png;base64,' . base64_encode($pngBytes);
                }
            }
        }

        $safeMime = in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true) ? $mime : 'image/jpeg';

        return 'data:' . $safeMime . ';base64,' . base64_encode($binary);
    }

    public function gerar_imagem_ia()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método inválido.'], 405);
        }
        if (! $this->exigirPermissaoEstudioMidia(true)) {
            return;
        }

        $promptBase = trim((string) $this->input->post('prompt'));
        $estilo = trim((string) $this->input->post('estilo') ?: 'produto');
        if ($promptBase === '') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Informe o nome ou descrição do item para gerar a imagem.'], 400);
        }

        if ($estilo === 'banner') {
            $promptFinal = $promptBase . ', modern clean commercial hero banner, electronics and tech store style, soft studio lighting, sleek gradient composition, no text, ultra high quality';
            $w = 1280;
            $h = 560;
        } elseif ($estilo === 'servico') {
            $promptFinal = $promptBase . ', modern clean commercial photography of smartphone and electronics repair service on pure white background #FFFFFF, crisp studio lighting, minimal, centered, high quality';
            $w = 960;
            $h = 960;
        } else {
            $promptFinal = $promptBase . ', e-commerce commercial product photography isolated on pure white background #FFFFFF, soft natural contact shadow, sharp details, centered, studio lighting, high resolution';
            $w = 960;
            $h = 960;
        }

        $seed = random_int(1000, 999999);
        $directUrl = 'https://image.pollinations.ai/prompt/' . rawurlencode($promptFinal)
            . '?width=' . $w . '&height=' . $h . '&nologo=true&seed=' . $seed . '&model=flux';

        $res = $this->httpGetExterno($directUrl, 25, 8388608);
        if ($res['ok']) {
            $info = @getimagesizefromstring($res['body']);
            if ($info && ! empty($info[0])) {
                return $this->jsonOut([
                    'ok' => true,
                    'data_uri' => $this->converterBinarioParaDataUri($res['body'], $info['mime'] ?? 'image/jpeg'),
                    'direct_url' => $directUrl,
                ]);
            }
        }

        // Se cURL de saída do servidor gratuito falhar/estourar tempo, devolve direct_url para carregamento direto no navegador
        return $this->jsonOut([
            'ok' => true,
            'data_uri' => '',
            'direct_url' => $directUrl,
            'erro_servidor' => $res['erro'] ?? '',
        ]);
    }

    public function remover_fundo_api()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método inválido.'], 405);
        }
        if (! $this->exigirPermissaoEstudioMidia(true)) {
            return;
        }

        $cfg = $this->vitrine_model->getConfig();
        $rawKeys = trim((string) ($cfg['removebg_api_key'] ?? ''));
        $keys = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $rawKeys) ?: []))));
        if (empty($keys)) {
            return $this->jsonOut([
                'ok' => false,
                'fallback_local' => true,
                'erro' => 'Nenhuma chave remove.bg configurada. Alternando para a IA local gratuita.',
            ], 200);
        }

        $rawImg = (string) $this->input->post('imagem_base64', false);
        if (! preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/is', trim($rawImg), $m)) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Imagem base inválida.'], 400);
        }

        $b64 = preg_replace('/\s+/', '', $m[2]);
        if (! function_exists('curl_init')) {
            return $this->jsonOut([
                'ok' => false,
                'fallback_local' => true,
                'erro' => 'PHP cURL indisponível. Alternando para a IA local gratuita.',
            ], 200);
        }

        $agora = time();
        $keyState = $this->lerEstadoCooldown('removebg_keys');
        $chavesAtivas = [];
        $chavesCooldown = [];
        foreach ($keys as $k) {
            $hash = substr(sha1($k), 0, 12);
            $ate = (int) ($keyState[$hash]['until'] ?? 0);
            if ($ate <= $agora) {
                $chavesAtivas[] = $k;
            } else {
                $chavesCooldown[$k] = $ate;
            }
        }
        asort($chavesCooldown);
        $filaChaves = array_merge($chavesAtivas, array_keys($chavesCooldown));
        $ultimoErro = '';
        $rotacionou = false;

        foreach ($filaChaves as $idx => $apiKey) {
            $hash = substr(sha1($apiKey), 0, 12);
            $ch = curl_init('https://api.remove.bg/v1.0/removebg');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 25,
                CURLOPT_HTTPHEADER => ['X-Api-Key: ' . $apiKey],
                CURLOPT_POSTFIELDS => [
                    'image_file_b64' => $b64,
                    'size' => 'auto',
                    'bg_color' => 'ffffff',
                    'format' => 'png',
                ],
            ]);
            $resp = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            if ($resp !== false && $code >= 200 && $code < 300 && strlen($resp) > 64) {
                unset($keyState[$hash]);
                $this->salvarEstadoCooldown('removebg_keys', $keyState);

                return $this->jsonOut([
                    'ok' => true,
                    'data_uri' => 'data:image/png;base64,' . base64_encode($resp),
                    'chave_indice' => $idx + 1,
                    'rotacionou' => $rotacionou,
                ]);
            }

            $rotacionou = true;
            $ultimoErro = 'HTTP ' . $code . ($err !== '' ? ' (' . $err . ')' : '');
            if ($code === 402) {
                $keyState[$hash] = ['until' => $agora + 86400, 'code' => 402];
            } elseif ($code === 429) {
                $keyState[$hash] = ['until' => $agora + 900, 'code' => 429];
            } elseif ($code === 403) {
                $keyState[$hash] = ['until' => $agora + 3600, 'code' => 403];
            }
        }

        $this->salvarEstadoCooldown('removebg_keys', $keyState);

        return $this->jsonOut([
            'ok' => false,
            'fallback_local' => true,
            'erro' => 'Todas as chaves remove.bg atingiram o limite (' . $ultimoErro . '). Alternando para a IA local gratuita.',
        ], 200);
    }

    public function ativar_urls_limpas()
    {
        $isAjax = $this->input->is_ajax_request();
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $isAjax
                ? $this->jsonOut(['ok' => false, 'erro' => 'Método inválido.'], 405)
                : redirect(site_url('mapos/configurar?tab=roteamento'));
        }
        if (! $this->exigirPermissaoEdicao($isAjax)) {
            return;
        }

        if (vitrine_htaccess_suporta_urls_limpas()) {
            $msgOk = 'O arquivo .htaccess já está preparado para URLs limpas sem /index.php.';
            if ($isAjax) {
                return $this->jsonOut(['ok' => true, 'mensagem' => $msgOk]);
            }
            $this->session->set_flashdata('success', $msgOk);

            return redirect(site_url('mapos/configurar?tab=roteamento'));
        }

        $root = rtrim((string) FCPATH, "/\\");
        $htaccessPath = $root . DIRECTORY_SEPARATOR . '.htaccess';
        $atual = is_file($htaccessPath) && is_readable($htaccessPath) ? (string) @file_get_contents($htaccessPath) : '';

        if (is_file($htaccessPath) && ! is_writable($htaccessPath)) {
            $msgErr = 'O arquivo .htaccess não possui permissão de escrita no servidor.';
            if ($isAjax) {
                return $this->jsonOut(['ok' => false, 'erro' => $msgErr], 403);
            }
            $this->session->set_flashdata('error', $msgErr);

            return redirect(site_url('mapos/configurar?tab=roteamento'));
        }

        $bloco = "\n<IfModule mod_rewrite.c>\n    RewriteEngine On\n    RewriteCond %{REQUEST_FILENAME} !-f\n    RewriteCond %{REQUEST_FILENAME} !-d\n    RewriteRule ^ index.php [L]\n</IfModule>\n";
        $novo = rtrim($atual) . "\n" . ltrim($bloco, "\n");
        if (@file_put_contents($htaccessPath, $novo, LOCK_EX) === false) {
            $msgErrWrite = 'Não foi possível gravar a regra de URLs limpas no .htaccess.';
            if ($isAjax) {
                return $this->jsonOut(['ok' => false, 'erro' => $msgErrWrite], 500);
            }
            $this->session->set_flashdata('error', $msgErrWrite);

            return redirect(site_url('mapos/configurar?tab=roteamento'));
        }

        $this->vitrine_model->salvarConfig(['urls_amigaveis' => 1]);
        $msgDone = 'Regra de URLs limpas ativada no .htaccess com sucesso.';
        if ($isAjax) {
            return $this->jsonOut(['ok' => true, 'mensagem' => $msgDone]);
        }
        $this->session->set_flashdata('success', $msgDone);

        return redirect(site_url('mapos/configurar?tab=roteamento'));
    }

    // ==================== PUBLICAÇÃO, PÁGINAS E MENUS ====================

    public function toggle_vitrine_publicada()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }

        $ativa = $this->input->post('ativa') ? 1 : 0;
        $novoCfg = $this->vitrine_model->salvarConfig(['vitrine_ativa' => $ativa]);
        log_info(($ativa ? 'Publicou' : 'Despublicou') . ' a Vitrine Online.');

        return $this->jsonOut([
            'ok' => true,
            'vitrine_ativa' => $ativa,
            'url_publica' => Vitrine_model::urlVitrineBase($novoCfg),
            'mensagem' => $ativa ? 'Vitrine publicada e visível para clientes.' : 'Vitrine ocultada para visitantes.',
        ]);
    }

    public function obter_pagina()
    {
        if (! $this->exigirPermissaoLeitura(true)) {
            return;
        }
        $id = (int) ($this->input->get('id') ?: $this->input->post('id'));
        $pagina = $this->vitrine_model->getPaginaPorId($id);
        if (! $pagina) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Página não encontrada.'], 404);
        }

        return $this->jsonOut(['ok' => true, 'pagina' => $pagina]);
    }

    public function salvar_pagina()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }

        $id = (int) $this->input->post('id');
        $titulo = trim((string) $this->input->post('titulo'));
        if ($titulo === '') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Informe o título da página.'], 400);
        }

        // Lê HTML/CSS/JS sem xss_clean para não corromper tags e scripts legítimos da página
        $conteudoCodigo = $this->input->post('conteudo_codigo', false);
        $pageData = [
            'titulo' => $titulo,
            'slug' => (string) $this->input->post('slug'),
            'resumo' => (string) $this->input->post('resumo'),
            'meta_title' => (string) $this->input->post('meta_title'),
            'meta_description' => (string) $this->input->post('meta_description'),
            'og_image' => (string) $this->input->post('og_image'),
            'template_chave' => (string) $this->input->post('template_chave'),
            'layout_modo' => (string) $this->input->post('layout_modo'),
            'ativo' => $this->input->post('ativo') ? 1 : 0,
            'ordem' => (int) $this->input->post('ordem'),
        ];
        if ($conteudoCodigo !== null) {
            $pageData['conteudo_codigo'] = (string) $conteudoCodigo;
        } else {
            $pageData['conteudo_html'] = (string) $this->input->post('conteudo_html', false);
            $pageData['conteudo_css'] = (string) $this->input->post('conteudo_css', false);
            $pageData['conteudo_js'] = (string) $this->input->post('conteudo_js', false);
        }
        $saved = $this->vitrine_model->salvarPagina($pageData, $id);

        $menuCriado = false;
        if ($this->input->post('adicionar_ao_menu') == '1' && ! empty($saved['id'])) {
            $jaExiste = $this->db->where('tipo', 'pagina')->where('pagina_id', (int) $saved['id'])->count_all_results('vitrine_menus') > 0;
            if (! $jaExiste) {
                $this->vitrine_model->salvarMenu([
                    'titulo' => mb_substr($titulo, 0, 80),
                    'localizacao' => 'header',
                    'tipo' => 'pagina',
                    'pagina_id' => (int) $saved['id'],
                    'icone' => 'bx-file',
                    'nova_aba' => 0,
                    'ativo' => 1,
                ]);
                $menuCriado = true;
            }
        }

        $pagina = $this->vitrine_model->getPaginaPorId((int) $saved['id']);
        log_info(($id > 0 ? 'Atualizou' : 'Criou') . ' página da Vitrine Online: ' . $titulo);

        return $this->jsonOut([
            'ok' => true,
            'pagina' => $pagina,
            'menu_criado' => $menuCriado,
            'mensagem' => $menuCriado ? 'Página salva e adicionada ao menu principal!' : 'Página salva com sucesso!',
        ]);
    }

    public function toggle_pagina()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        $ativo = $this->input->post('ativo') ? 1 : 0;
        if ($id <= 0) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Página inválida.'], 400);
        }
        $this->vitrine_model->togglePagina($id, $ativo);

        return $this->jsonOut(['ok' => true, 'ativo' => $ativo]);
    }

    public function excluir_pagina()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Página inválida.'], 400);
        }
        $this->vitrine_model->excluirPagina($id);
        log_info('Excluiu página da Vitrine Online ID ' . $id);

        return $this->jsonOut(['ok' => true, 'mensagem' => 'Página excluída com sucesso.']);
    }

    public function duplicar_pagina()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Página inválida.'], 400);
        }
        $copia = $this->vitrine_model->duplicarPagina($id);
        if (! $copia) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Página não encontrada.'], 404);
        }
        log_info('Duplicou página da Vitrine Online ID ' . $id . ' para ID ' . $copia['id']);

        return $this->jsonOut([
            'ok' => true,
            'pagina' => $copia,
            'mensagem' => 'Página duplicada como rascunho!',
        ]);
    }

    public function salvar_menu()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }

        $id = (int) $this->input->post('id');
        $titulo = trim((string) $this->input->post('titulo'));
        $tipo = trim((string) $this->input->post('tipo'));
        if ($titulo === '') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Informe o título do item de menu.'], 400);
        }
        if ($tipo === 'pagina' && (int) $this->input->post('pagina_id') <= 0) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Selecione a página de destino.'], 400);
        }
        if ($tipo === 'categoria' && trim((string) $this->input->post('destino')) === '') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Selecione a categoria de destino.'], 400);
        }
        if ($tipo === 'url') {
            $urlValid = $this->vitrine_model->sanitizarDestinoMenu((string) $this->input->post('destino'));
            if ($urlValid === '') {
                return $this->jsonOut(['ok' => false, 'erro' => 'Informe uma URL válida (https://, / ou #).'], 400);
            }
        }

        $savedId = $this->vitrine_model->salvarMenu([
            'titulo' => $titulo,
            'localizacao' => (string) $this->input->post('localizacao'),
            'tipo' => $tipo,
            'destino' => (string) $this->input->post('destino'),
            'pagina_id' => (int) $this->input->post('pagina_id'),
            'icone' => (string) $this->input->post('icone'),
            'nova_aba' => $this->input->post('nova_aba') ? 1 : 0,
            'ativo' => $this->input->post('ativo') ? 1 : 0,
            'ordem' => (int) $this->input->post('ordem'),
        ], $id);

        return $this->jsonOut(['ok' => true, 'id' => $savedId, 'mensagem' => 'Menu salvo com sucesso!']);
    }

    public function toggle_menu()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        $ativo = $this->input->post('ativo') ? 1 : 0;
        if ($id <= 0) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Item inválido.'], 400);
        }
        $this->vitrine_model->toggleMenu($id, $ativo);

        return $this->jsonOut(['ok' => true, 'ativo' => $ativo]);
    }

    public function reordenar_menu()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        $direcao = trim((string) $this->input->post('direcao'));
        if ($id <= 0 || ! in_array($direcao, ['up', 'down'], true)) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Parâmetros inválidos.'], 400);
        }
        $this->vitrine_model->reordenarMenu($id, $direcao);

        return $this->jsonOut(['ok' => true]);
    }

    public function excluir_menu()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Item inválido.'], 400);
        }
        $this->vitrine_model->excluirMenu($id);

        return $this->jsonOut(['ok' => true, 'mensagem' => 'Item de menu excluído.']);
    }

    public function toggle_exibir_servicos()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $ativo = $this->input->post('exibir_servicos') ? 1 : 0;
        $novoCfg = $this->vitrine_model->salvarConfig(['exibir_servicos' => $ativo]);
        log_info(($ativo ? 'Ativou' : 'Desativou') . ' a exibição de serviços na Vitrine Online.');

        return $this->jsonOut([
            'ok' => true,
            'exibir_servicos' => ! empty($novoCfg['exibir_servicos']) ? 1 : 0,
            'blocos' => $this->vitrine_model->listarBlocosAdmin(),
            'mensagem' => $ativo ? 'Serviços visíveis na vitrine!' : 'Serviços ocultados da vitrine!',
        ]);
    }

    // ==================== BLOCOS DESLOCÁVEIS DA HOME ====================

    public function obter_bloco($id = 0)
    {
        if (! $this->exigirPermissaoLeitura(true)) {
            return;
        }
        $bid = (int) ($id ?: $this->input->get('id'));
        $bloco = $this->vitrine_model->getBlocoPorId($bid);
        if (! $bloco) {
            return $this->jsonOut(['ok' => false, 'erro' => 'Bloco não encontrado.'], 404);
        }

        return $this->jsonOut(['ok' => true, 'bloco' => $bloco]);
    }

    public function salvar_bloco()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }

        // Lê config_json sem xss_clean para não corromper HTML/CSS/JS ou embed oficial
        $cfgRawJson = (string) $this->input->post('config_json', false);
        $cfgArr = @json_decode($cfgRawJson, true);
        if (! is_array($cfgArr)) {
            $cfgArr = [];
        }

        $res = $this->vitrine_model->salvarBloco([
            'id' => (int) $this->input->post('id'),
            'tipo' => trim((string) $this->input->post('tipo')),
            'titulo' => (string) $this->input->post('titulo'),
            'subtitulo' => (string) $this->input->post('subtitulo'),
            'ativo' => $this->input->post('ativo') ? 1 : 0,
            'config' => $cfgArr,
        ]);

        if (empty($res['ok'])) {
            return $this->jsonOut(['ok' => false, 'erro' => $res['erro'] ?? 'Não foi possível salvar o bloco.'], 400);
        }

        log_info('Salvou bloco da Vitrine Online (ID: ' . (int) ($res['bloco']['id'] ?? 0) . ', tipo: ' . (string) ($res['bloco']['tipo'] ?? '') . ').');

        return $this->jsonOut([
            'ok' => true,
            'mensagem' => 'Bloco salvo com sucesso!',
            'bloco' => $res['bloco'],
            'blocos' => $res['blocos'],
        ]);
    }

    public function toggle_bloco()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        $ativo = $this->input->post('ativo') ? 1 : 0;
        $res = $this->vitrine_model->toggleBloco($id, $ativo);
        if (empty($res['ok'])) {
            return $this->jsonOut($res, 400);
        }

        return $this->jsonOut($res);
    }

    public function reordenar_blocos()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }

        $ids = $this->input->post('ids');
        if (is_array($ids) && ! empty($ids)) {
            $res = $this->vitrine_model->reordenarBlocos($ids);
            return $this->jsonOut($res, ! empty($res['ok']) ? 200 : 400);
        }

        $id = (int) $this->input->post('id');
        $direcao = trim((string) $this->input->post('direcao'));
        $res = $this->vitrine_model->moverBlocoDirecao($id, $direcao);

        return $this->jsonOut($res, ! empty($res['ok']) ? 200 : 400);
    }

    public function duplicar_bloco()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        $res = $this->vitrine_model->duplicarBloco($id);
        if (empty($res['ok'])) {
            return $this->jsonOut($res, 400);
        }

        return $this->jsonOut([
            'ok' => true,
            'mensagem' => 'Bloco duplicado como oculto.',
            'bloco' => $res['bloco'],
            'blocos' => $res['blocos'],
        ]);
    }

    public function excluir_bloco()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonOut(['ok' => false, 'erro' => 'Método não permitido.'], 405);
        }
        if (! $this->exigirPermissaoEdicao(true)) {
            return;
        }
        $id = (int) $this->input->post('id');
        $res = $this->vitrine_model->excluirBloco($id);
        if (empty($res['ok'])) {
            return $this->jsonOut($res, 400);
        }

        return $this->jsonOut([
            'ok' => true,
            'mensagem' => 'Bloco excluído.',
            'blocos' => $res['blocos'],
        ]);
    }
}
