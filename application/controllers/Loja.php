<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Vitrine Online Pública (Catálogo de Produtos e Serviços, Página de Detalhes, Contato e Pedido via WhatsApp).
 *
 * @property Vitrine_model $vitrine_model
 * @property Vendas_model $vendas_model
 */
class Loja extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('vitrine_model');
        $this->load->model('vendas_model');
        $this->load->helper(['general', 'vitrine_host']);
    }

    private function baseData(array $cfg, string $pageTitle, array $extra = []): array
    {
        $emitente = $this->vitrine_model->getEmitente();
        $isAdminLogado = ! empty($this->session->userdata('logado'));
        $safeMode = ! empty($_GET['safe_mode']) && $isAdminLogado;

        return array_merge([
            'cfg' => $cfg,
            'emitente' => $emitente,
            'logo_url' => $this->vitrine_model->getLogoUrl($cfg, $emitente),
            'page_title' => $pageTitle,
            'is_admin_logado' => $isAdminLogado,
            'safe_mode' => $safeMode,
            'url_home' => $this->vitrine_model->urlHomeVitrine(),
            'url_produtos' => $this->vitrine_model->urlProdutos($cfg),
            'url_servicos' => $this->vitrine_model->urlServicos($cfg),
            'url_contato' => $this->vitrine_model->urlContato(),
            'url_painel' => site_url('vitrine_admin'),
            'endpoint_pedido' => vitrine_construir_url_limpa('loja/pedido_whatsapp', $cfg),
            'menus_header' => $this->vitrine_model->getMenusPublicos('header', $cfg),
            'menus_footer' => $this->vitrine_model->getMenusPublicos('footer', $cfg),
            'mostrar_preco' => ! empty($cfg['mostrar_preco']),
            'mostrar_estoque' => ! empty($cfg['mostrar_estoque_qtd']),
            'pagina_slug_atual' => '',
            'whatsapp_url_geral' => $this->vitrine_model->montarWhatsappUrl(
                (string) ($cfg['whatsapp_numero'] ?? ''),
                'Olá! Estava visitando a vitrine online de *' . ($cfg['nome_loja'] ?? 'Loja') . '* e gostaria de tirar uma dúvida.'
            ),
        ], $extra);
    }

    private function verificarVitrineDisponivel(array $cfg): bool
    {
        if (! empty($cfg['vitrine_ativa'])) {
            return true;
        }
        if (! empty($this->session->userdata('logado'))) {
            return true;
        }

        $data = $this->baseData($cfg, ($cfg['nome_loja'] ?? 'Vitrine') . ' — Em Manutenção', [
            'manutencao' => true,
            'content_view' => null,
        ]);
        $this->load->view('loja/layout', $data);

        return false;
    }

    private function extrairIdSlug($raw): int
    {
        if (preg_match('/^(\d+)/', trim((string) $raw), $m)) {
            return (int) $m[1];
        }

        return 0;
    }

    public function index()
    {
        $cfg = $this->vitrine_model->getConfig();
        if (! $this->verificarVitrineDisponivel($cfg)) {
            return;
        }

        $q = trim((string) $this->input->get('q'));
        $cat = trim((string) $this->input->get('cat'));
        $tipo = trim((string) ($this->input->get('tipo') ?: 'todos'));
        $ordem = trim((string) ($this->input->get('ordem') ?: 'destaque'));
        $mostrarPreco = ! empty($cfg['mostrar_preco']);
        $mostrarEstoque = ! empty($cfg['mostrar_estoque_qtd']);
        $somenteEstoque = $mostrarEstoque && ! empty($this->input->get('estoque')) ? 1 : 0;

        $parseMoney = static function ($raw): ?float {
            $clean = preg_replace('/[^\d,\.]/', '', trim((string) $raw));
            if ($clean === '') {
                return null;
            }
            if (strpos($clean, ',') !== false) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            }
            $val = (float) $clean;

            return $val > 0 ? round($val, 2) : null;
        };
        $precoMin = $mostrarPreco ? $parseMoney($this->input->get('min')) : null;
        $precoMax = $mostrarPreco ? $parseMoney($this->input->get('max')) : null;

        if (! in_array($tipo, ['todos', 'destaques', 'produtos', 'servicos'], true)) {
            $tipo = 'todos';
        }
        if (! in_array($ordem, ['destaque', 'menor_preco', 'maior_preco', 'az'], true)) {
            $ordem = 'destaque';
        }
        if (! $mostrarPreco && in_array($ordem, ['menor_preco', 'maior_preco'], true)) {
            $ordem = 'destaque';
        }

        $exibirServicos = ! empty($cfg['exibir_servicos']);
        if (! $exibirServicos && $tipo === 'servicos') {
            $tipo = 'todos';
        }

        $blocos = $this->vitrine_model->getBlocosPublicos();
        $catBlkCfg = [];
        $servBlkCfg = [];
        foreach ($blocos as $bl) {
            if (($bl['tipo'] ?? '') === 'catalogo' && empty($catBlkCfg)) {
                $catBlkCfg = is_array($bl['config'] ?? null) ? $bl['config'] : [];
            } elseif (($bl['tipo'] ?? '') === 'servicos' && empty($servBlkCfg)) {
                $servBlkCfg = is_array($bl['config'] ?? null) ? $bl['config'] : [];
            }
        }

        $isLiveAjax = $this->input->is_ajax_request() && (string) $this->input->get('_live') === '1';
        $todosServicos = (! $isLiveAjax && $exibirServicos)
            ? $this->vitrine_model->listarServicosVitrine([], $cfg, true)
            : [];
        $categorias = $isLiveAjax
            ? []
            : $this->vitrine_model->getCategoriasVitrineRapido($cfg, $todosServicos);

        $pg = max(1, (int) ($this->input->get('pg') ?: 1));
        $spg = max(1, (int) ($this->input->get('spg') ?: 1));
        $temFiltroBusca = ($q !== '' || $cat !== '' || $tipo !== 'todos' || $somenteEstoque || $precoMin !== null || $precoMax !== null);
        $catLimBlk = (int) ($catBlkCfg['limite_home'] ?? 0);
        $perPageLoja = (! $temFiltroBusca && $catLimBlk > 0)
            ? $catLimBlk
            : max(4, min(60, (int) ($cfg['produtos_por_pagina'] ?? 12)));

        if ($tipo === 'servicos') {
            $produtosPaginados = [];
            $totalProdutosAll = 0;
            $pg = 1;
            $pgTotal = 1;
        } else {
            $paginado = $this->vitrine_model->listarProdutosVitrinePaginado([
                'q' => $q,
                'categoria' => $cat,
                'destaque' => $tipo === 'destaques' ? 1 : 0,
                'ordem' => $ordem,
                'somente_estoque' => $somenteEstoque,
                'preco_min' => $precoMin,
                'preco_max' => $precoMax,
            ], $pg, $perPageLoja, $cfg);
            $produtosPaginados = $paginado['items'];
            $totalProdutosAll = (int) $paginado['total'];
            $pg = (int) $paginado['page'];
            $pgTotal = (int) $paginado['total_pages'];
        }

        $servPerPageHome = ($tipo === 'servicos')
            ? max(4, min(48, (int) ($cfg['servicos_por_pagina'] ?? 12)))
            : max(4, min(12, (int) ($servBlkCfg['limite_home'] ?? 4)));

        if ($exibirServicos && $tipo !== 'produtos') {
            $servPag = $this->vitrine_model->listarServicosVitrinePaginado([
                'q' => $q,
                'categoria' => $cat,
                'destaque' => $tipo === 'destaques' ? 1 : 0,
                'ordem' => $ordem,
                'preco_min' => $precoMin,
                'preco_max' => $precoMax,
            ], $spg, $servPerPageHome, $cfg);
            $servicos = $servPag['items'];
            $servicosTotal = (int) $servPag['total'];
            $servicosPgAtual = (int) $servPag['page'];
            $servicosPgTotal = (int) $servPag['total_pages'];
            $servicosIni = (int) $servPag['item_inicio'];
            $servicosFim = (int) $servPag['item_fim'];
        } else {
            $servicos = [];
            $servicosTotal = 0;
            $servicosPgAtual = 1;
            $servicosPgTotal = 1;
            $servicosIni = 0;
            $servicosFim = 0;
        }

        $banners = $isLiveAjax ? [] : $this->vitrine_model->getBanners(true);
        $itemInicio = $totalProdutosAll > 0 ? (($pg - 1) * $perPageLoja) + 1 : 0;
        $itemFim = $totalProdutosAll > 0 ? min($totalProdutosAll, $itemInicio + count($produtosPaginados) - 1) : 0;

        $viewPayload = [
            'cfg' => $cfg,
            'url_home' => $this->vitrine_model->urlHomeVitrine(),
            'url_produtos' => $this->vitrine_model->urlProdutos($cfg),
            'url_servicos' => $this->vitrine_model->urlServicos($cfg),
            'mostrar_preco' => $mostrarPreco,
            'mostrar_estoque' => $mostrarEstoque,
            'banners' => $banners,
            'blocos' => $blocos,
            'produtos' => $produtosPaginados,
            'produtos_total' => $totalProdutosAll,
            'pg_atual' => $pg,
            'pg_total' => $pgTotal,
            'per_page' => $perPageLoja,
            'item_inicio' => $itemInicio,
            'item_fim' => $itemFim,
            'servicos' => $servicos,
            'servicos_total' => $servicosTotal,
            'servicos_pg_atual' => $servicosPgAtual,
            'servicos_pg_total' => $servicosPgTotal,
            'servicos_item_inicio' => $servicosIni,
            'servicos_item_fim' => $servicosFim,
            'categorias' => $categorias,
            'filtro_q' => $q,
            'filtro_cat' => $cat,
            'filtro_tipo' => $tipo,
            'filtro_ordem' => $ordem,
            'filtro_estoque' => $somenteEstoque,
            'filtro_min' => $precoMin !== null ? number_format($precoMin, 2, '.', '') : '',
            'filtro_max' => $precoMax !== null ? number_format($precoMax, 2, '.', '') : '',
            'og_description' => $cfg['slogan'] ?: $cfg['sobre_loja'],
            'og_image' => $isLiveAjax ? '' : $this->vitrine_model->getLogoUrl($cfg, $this->vitrine_model->getEmitente()),
            'content_view' => 'loja/index',
        ];
        if ($isLiveAjax) {
            $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
            $this->load->view('loja/index', $viewPayload);

            return;
        }
        $data = $this->baseData($cfg, $cfg['nome_loja'], $viewPayload);

        $this->load->view('loja/layout', $data);
    }

    public function produto($idSlug = '')
    {
        $cfg = $this->vitrine_model->getConfig();
        if (! $this->verificarVitrineDisponivel($cfg)) {
            return;
        }

        $id = $this->extrairIdSlug($idSlug);
        $item = $this->vitrine_model->getProdutoVitrine($id, true, $cfg);
        if (! $item) {
            show_404();

            return;
        }

        $relacionadosAll = $this->vitrine_model->listarProdutosVitrine(
            $item['categoria'] !== '' ? ['categoria' => $item['categoria']] : [],
            $cfg
        );
        $relacionados = [];
        foreach ($relacionadosAll as $rel) {
            if ($rel['id'] !== $item['id']) {
                $relacionados[] = $rel;
            }
            if (count($relacionados) >= 4) {
                break;
            }
        }

        $precoTxt = (empty($cfg['mostrar_preco']) || ! empty($item['vitrine_sob_consulta']))
            ? 'Sob consulta'
            : ('R$ ' . number_format((float) $item['preco_efetivo'], 2, ',', '.'));
        $msgZap = str_replace(
            ['{item}', '{variacao}', '{preco}', '{link}', '{loja}'],
            [$item['nome'], '', $precoTxt, $item['url'], $cfg['nome_loja']],
            (string) ($cfg['msg_produto_tpl'] ?? '')
        );

        $data = $this->baseData($cfg, $item['nome'] . ' | ' . $cfg['nome_loja'], [
            'item' => $item,
            'relacionados' => $relacionados,
            'whats_produto_url' => $this->vitrine_model->montarWhatsappUrl((string) $cfg['whatsapp_numero'], $msgZap),
            'og_description' => $item['descricao_detalhada'] !== '' ? mb_substr($item['descricao_detalhada'], 0, 150) : $cfg['slogan'],
            'og_image' => $item['foto_capa'] ?: $this->vitrine_model->getLogoUrl($cfg, $this->vitrine_model->getEmitente()),
            'content_view' => 'loja/produto',
        ]);

        $this->load->view('loja/layout', $data);
    }

    public function produtos()
    {
        $cfg = $this->vitrine_model->getConfig();
        if (! $this->verificarVitrineDisponivel($cfg)) {
            return;
        }

        $q = trim((string) $this->input->get('q'));
        $cat = trim((string) $this->input->get('cat'));
        $ordem = trim((string) ($this->input->get('ordem') ?: 'destaque'));
        $mostrarPreco = ! empty($cfg['mostrar_preco']);
        $mostrarEstoque = ! empty($cfg['mostrar_estoque_qtd']);
        $somenteEstoque = $mostrarEstoque && ! empty($this->input->get('estoque')) ? 1 : 0;
        $parseMoney = static function ($raw): ?float {
            $clean = preg_replace('/[^\d,\.]/', '', trim((string) $raw));
            if ($clean === '') {
                return null;
            }
            if (strpos($clean, ',') !== false) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            }
            $val = (float) $clean;

            return $val > 0 ? round($val, 2) : null;
        };
        $precoMin = $mostrarPreco ? $parseMoney($this->input->get('min')) : null;
        $precoMax = $mostrarPreco ? $parseMoney($this->input->get('max')) : null;
        if (! in_array($ordem, ['destaque', 'menor_preco', 'maior_preco', 'az'], true)) {
            $ordem = 'destaque';
        }
        if (! $mostrarPreco && in_array($ordem, ['menor_preco', 'maior_preco'], true)) {
            $ordem = 'destaque';
        }

        $isLiveAjax = $this->input->is_ajax_request() && (string) $this->input->get('_live') === '1';
        $categorias = $isLiveAjax ? [] : $this->vitrine_model->getCategoriasVitrineRapido($cfg, []);
        $pg = max(1, (int) ($this->input->get('pg') ?: 1));
        $perPage = max(4, min(60, (int) ($cfg['produtos_por_pagina'] ?? 12)));
        $paginado = $this->vitrine_model->listarProdutosVitrinePaginado([
            'q' => $q,
            'categoria' => $cat,
            'ordem' => $ordem,
            'somente_estoque' => $somenteEstoque,
            'preco_min' => $precoMin,
            'preco_max' => $precoMax,
        ], $pg, $perPage, $cfg);

        $itemInicio = $paginado['total'] > 0 ? (($paginado['page'] - 1) * $perPage) + 1 : 0;
        $itemFim = $paginado['total'] > 0 ? min($paginado['total'], $itemInicio + count($paginado['items']) - 1) : 0;

        $viewPayload = [
            'cfg' => $cfg,
            'url_home' => $this->vitrine_model->urlHomeVitrine(),
            'url_produtos' => $this->vitrine_model->urlProdutos($cfg),
            'url_servicos' => $this->vitrine_model->urlServicos($cfg),
            'mostrar_preco' => $mostrarPreco,
            'mostrar_estoque' => $mostrarEstoque,
            'produtos' => $paginado['items'],
            'produtos_total' => (int) $paginado['total'],
            'pg_atual' => (int) $paginado['page'],
            'pg_total' => (int) $paginado['total_pages'],
            'item_inicio' => $itemInicio,
            'item_fim' => $itemFim,
            'categorias' => $categorias,
            'filtro_q' => $q,
            'filtro_cat' => $cat,
            'filtro_tipo' => 'produtos',
            'filtro_ordem' => $ordem,
            'filtro_estoque' => $somenteEstoque,
            'filtro_min' => $precoMin !== null ? number_format($precoMin, 2, '.', '') : '',
            'filtro_max' => $precoMax !== null ? number_format($precoMax, 2, '.', '') : '',
            'og_description' => 'Catálogo completo de produtos de ' . $cfg['nome_loja'],
            'og_image' => $isLiveAjax ? '' : $this->vitrine_model->getLogoUrl($cfg, $this->vitrine_model->getEmitente()),
            'content_view' => 'loja/produtos',
        ];
        if ($isLiveAjax) {
            $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
            $this->load->view('loja/produtos', $viewPayload);

            return;
        }
        $data = $this->baseData($cfg, 'Produtos | ' . $cfg['nome_loja'], $viewPayload);

        $this->load->view('loja/layout', $data);
    }

    public function servicos()
    {
        $cfg = $this->vitrine_model->getConfig();
        if (! $this->verificarVitrineDisponivel($cfg)) {
            return;
        }
        if (empty($cfg['exibir_servicos'])) {
            show_404();

            return;
        }

        $q = trim((string) $this->input->get('q'));
        $cat = trim((string) $this->input->get('cat'));
        $ordem = trim((string) ($this->input->get('ordem') ?: 'destaque'));
        $mostrarPreco = ! empty($cfg['mostrar_preco']);
        if (! in_array($ordem, ['destaque', 'menor_preco', 'maior_preco', 'az'], true)) {
            $ordem = 'destaque';
        }
        if (! $mostrarPreco && in_array($ordem, ['menor_preco', 'maior_preco'], true)) {
            $ordem = 'destaque';
        }

        $isLiveAjax = $this->input->is_ajax_request() && (string) $this->input->get('_live') === '1';
        $todosServicos = $isLiveAjax ? [] : $this->vitrine_model->listarServicosVitrine([], $cfg, true);
        $categorias = $isLiveAjax ? [] : $this->vitrine_model->getCategoriasVitrine([], $todosServicos);

        $pg = max(1, (int) ($this->input->get('pg') ?: 1));
        $perPage = max(4, min(48, (int) ($cfg['servicos_por_pagina'] ?? 12)));
        $paginado = $this->vitrine_model->listarServicosVitrinePaginado([
            'q' => $q,
            'categoria' => $cat,
            'ordem' => $ordem,
        ], $pg, $perPage, $cfg);

        $viewPayload = [
            'cfg' => $cfg,
            'url_home' => $this->vitrine_model->urlHomeVitrine(),
            'url_produtos' => $this->vitrine_model->urlProdutos($cfg),
            'url_servicos' => $this->vitrine_model->urlServicos($cfg),
            'mostrar_preco' => $mostrarPreco,
            'servicos' => $paginado['items'],
            'servicos_total' => (int) $paginado['total'],
            'pg_atual' => (int) $paginado['page'],
            'pg_total' => (int) $paginado['total_pages'],
            'item_inicio' => (int) $paginado['item_inicio'],
            'item_fim' => (int) $paginado['item_fim'],
            'categorias' => $categorias,
            'filtro_q' => $q,
            'filtro_cat' => $cat,
            'filtro_tipo' => 'servicos',
            'filtro_ordem' => $ordem,
            'og_description' => 'Serviços especializados de ' . $cfg['nome_loja'],
            'og_image' => $isLiveAjax ? '' : $this->vitrine_model->getLogoUrl($cfg, $this->vitrine_model->getEmitente()),
            'content_view' => 'loja/servicos',
        ];
        if ($isLiveAjax) {
            $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
            $this->load->view('loja/servicos', $viewPayload);

            return;
        }
        $data = $this->baseData($cfg, 'Serviços | ' . $cfg['nome_loja'], $viewPayload);

        $this->load->view('loja/layout', $data);
    }

    public function servico($idSlug = '')
    {
        $cfg = $this->vitrine_model->getConfig();
        if (! $this->verificarVitrineDisponivel($cfg)) {
            return;
        }
        if (empty($cfg['exibir_servicos'])) {
            show_404();

            return;
        }

        $id = $this->extrairIdSlug($idSlug);
        $item = $this->vitrine_model->getServicoVitrine($id, true, $cfg);
        if (! $item) {
            show_404();

            return;
        }

        $relacionadosAll = $this->vitrine_model->listarServicosVitrine([], $cfg, true);
        $relacionados = [];
        foreach ($relacionadosAll as $rel) {
            if ($rel['id'] !== $item['id']) {
                $relacionados[] = $rel;
            }
            if (count($relacionados) >= 4) {
                break;
            }
        }

        $precoTxt = (empty($cfg['mostrar_preco']) || ! empty($item['vitrine_sob_consulta']))
            ? 'Sob consulta'
            : ('R$ ' . number_format((float) $item['preco_efetivo'], 2, ',', '.'));
        $msgZap = str_replace(
            ['{item}', '{preco}', '{link}', '{loja}'],
            [$item['nome'], $precoTxt, $item['url'], $cfg['nome_loja']],
            (string) ($cfg['msg_servico_tpl'] ?? '')
        );

        $data = $this->baseData($cfg, $item['nome'] . ' | ' . $cfg['nome_loja'], [
            'item' => $item,
            'relacionados' => $relacionados,
            'whats_servico_url' => $this->vitrine_model->montarWhatsappUrl((string) $cfg['whatsapp_numero'], $msgZap),
            'og_description' => $item['descricao'] !== '' ? mb_substr($item['descricao'], 0, 150) : $cfg['slogan'],
            'og_image' => $item['foto_capa'] ?: $this->vitrine_model->getLogoUrl($cfg, $this->vitrine_model->getEmitente()),
            'content_view' => 'loja/servico',
        ]);

        $this->load->view('loja/layout', $data);
    }

    public function contato()
    {
        $cfg = $this->vitrine_model->getConfig();
        if (! $this->verificarVitrineDisponivel($cfg)) {
            return;
        }

        $data = $this->baseData($cfg, 'Contato | ' . $cfg['nome_loja'], [
            'og_description' => 'Fale com ' . $cfg['nome_loja'] . ' pelo WhatsApp.',
            'content_view' => 'loja/contato',
        ]);

        $this->load->view('loja/layout', $data);
    }

    public function pagina($slug = '')
    {
        $cfg = $this->vitrine_model->getConfig();
        if (! $this->verificarVitrineDisponivel($cfg)) {
            return;
        }

        $isAdminLogado = ! empty($this->session->userdata('logado'));
        $pagina = $this->vitrine_model->getPaginaPorSlug((string) $slug, ! $isAdminLogado);
        if (! $pagina) {
            show_404();

            return;
        }

        $whatsUrl = $this->vitrine_model->montarWhatsappUrl(
            (string) ($cfg['whatsapp_numero'] ?? ''),
            'Olá! Estava visitando a página *' . $pagina['titulo'] . '* da vitrine *' . ($cfg['nome_loja'] ?? 'Loja') . '* e gostaria de mais informações.'
        );
        $tokens = [
            '{{nome_loja}}' => htmlspecialchars((string) ($cfg['nome_loja'] ?? ''), ENT_QUOTES, 'UTF-8'),
            '{{whatsapp_url}}' => htmlspecialchars($whatsUrl, ENT_QUOTES, 'UTF-8'),
            '{{whatsapp_numero}}' => htmlspecialchars((string) ($cfg['whatsapp_numero'] ?? ''), ENT_QUOTES, 'UTF-8'),
            '{{email_contato}}' => htmlspecialchars((string) ($cfg['email_contato'] ?? ''), ENT_QUOTES, 'UTF-8'),
            '{{endereco}}' => htmlspecialchars((string) ($cfg['endereco_custom'] ?? ''), ENT_QUOTES, 'UTF-8'),
            '{{horario}}' => htmlspecialchars((string) ($cfg['horario_atendimento'] ?? ''), ENT_QUOTES, 'UTF-8'),
            '{{url_home}}' => htmlspecialchars($this->vitrine_model->urlHomeVitrine($cfg), ENT_QUOTES, 'UTF-8'),
            '{{url_contato}}' => htmlspecialchars($this->vitrine_model->urlContato($cfg), ENT_QUOTES, 'UTF-8'),
        ];
        $pagina['conteudo_html'] = strtr((string) ($pagina['conteudo_html'] ?? ''), $tokens);

        $metaTitle = trim((string) ($pagina['meta_title'] ?? ''));
        $metaDesc = trim((string) ($pagina['meta_description'] ?? ''));
        $ogImg = trim((string) ($pagina['og_image'] ?? ''));
        $pageTitleFinal = $metaTitle !== '' ? $metaTitle : ($pagina['titulo'] . ' | ' . $cfg['nome_loja']);
        $ogDescFinal = $metaDesc !== '' ? $metaDesc : ($pagina['resumo'] !== '' ? $pagina['resumo'] : ($cfg['slogan'] ?: $cfg['sobre_loja']));
        $ogImgFinal = $ogImg !== '' ? $ogImg : $this->vitrine_model->getLogoUrl($cfg, $this->vitrine_model->getEmitente());

        $data = $this->baseData($cfg, $pageTitleFinal, [
            'pagina' => $pagina,
            'pagina_slug_atual' => $pagina['slug'],
            'og_description' => $ogDescFinal,
            'og_image' => $ogImgFinal,
            'canonical_url' => (string) ($pagina['url'] ?? ''),
            'content_view' => 'loja/pagina',
        ]);

        $this->load->view('loja/layout', $data);
    }

    public function pedido_whatsapp()
    {
        $jsonResp = function (array $payload, int $status = 200) {
            $payload['MAPOS_TOKEN'] = $this->security->get_csrf_hash();

            return $this->output
                ->set_status_header($status)
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        };

        if (strtolower((string) $this->input->method()) !== 'post') {
            return $jsonResp(['result' => false, 'message' => 'Método não permitido.'], 405);
        }

        $cfg = $this->vitrine_model->getConfig();
        if (empty($cfg['vitrine_ativa']) && empty($this->session->userdata('logado'))) {
            return $jsonResp(['result' => false, 'message' => 'Vitrine indisponível no momento.'], 403);
        }

        // Honeypot anti-bot
        if (trim((string) $this->input->post('empresa_site')) !== '') {
            return $jsonResp(['result' => false, 'message' => 'Solicitação inválida.'], 400);
        }

        $clienteNome = mb_substr(trim((string) $this->input->post('cliente_nome')), 0, 100);
        $clienteWhats = preg_replace('/\D+/', '', (string) $this->input->post('cliente_whatsapp'));
        $clienteObs = mb_substr(trim((string) $this->input->post('cliente_obs')), 0, 300);

        $itensJson = (string) $this->input->post('itens_json', false);
        $itensReq = @json_decode($itensJson, true);
        if (! is_array($itensReq) || empty($itensReq)) {
            return $jsonResp(['result' => false, 'message' => 'Sua sacola está vazia.'], 400);
        }

        // Limite por IP e sessão contra abuso (máx 6 orçamentos em 5 minutos)
        $agora = time();
        if (! $this->verificarRateLimitIp('pedido_whatsapp', 6, 300, false)) {
            return $jsonResp(['result' => false, 'message' => 'Muitas solicitações em sequência. Aguarde alguns minutos ou chame direto no WhatsApp.'], 429);
        }
        $histReq = $this->session->userdata('vitrine_rate_limit') ?: [];
        $histReq = array_values(array_filter($histReq, static function ($ts) use ($agora) {
            return ($agora - (int) $ts) < 300;
        }));
        if (count($histReq) >= 6) {
            return $jsonResp(['result' => false, 'message' => 'Muitas solicitações em sequência. Aguarde alguns minutos ou chame direto no WhatsApp.'], 429);
        }

        $itensValidados = [];
        $produtosVenda = [];
        $servicosResumo = [];
        $totalEstimado = 0.0;
        $algumSobConsulta = false;
        $mostrarPreco = ! empty($cfg['mostrar_preco']);

        foreach (array_slice($itensReq, 0, 25) as $req) {
            $tipo = ($req['tipo'] ?? 'produto') === 'servico' ? 'servico' : 'produto';
            $id = (int) ($req['id'] ?? 0);
            $qtd = max(1, min(999, (int) ($req['qtd'] ?? 1)));
            $varId = (int) ($req['variacao_id'] ?? 0);

            if ($id <= 0) {
                continue;
            }

            if ($tipo === 'servico') {
                $serv = $this->vitrine_model->getServicoVitrine($id, true, $cfg);
                if (! $serv) {
                    continue;
                }
                $sobC = ! empty($serv['vitrine_sob_consulta']);
                $preco = $sobC ? 0.0 : (float) $serv['preco_efetivo'];
                if ($sobC) {
                    $algumSobConsulta = true;
                }
                $sub = $preco * $qtd;
                $totalEstimado += $sub;
                $itensValidados[] = [
                    'label' => $serv['nome'] . ($qtd > 1 ? " ({$qtd}x)" : ''),
                    'preco_txt' => (! $mostrarPreco || $sobC) ? 'Sob consulta' : ('R$ ' . number_format($sub, 2, ',', '.')),
                ];
                $servicosResumo[] = $serv['nome'] . ($qtd > 1 ? " x{$qtd}" : '') . ($sobC ? ' (Sob consulta)' : ' (R$ ' . number_format($preco, 2, ',', '.') . ')');
            } else {
                $prod = $this->vitrine_model->getProdutoVitrine($id, true, $cfg);
                if (! $prod) {
                    continue;
                }
                $varNome = '';
                $preco = (float) $prod['preco_efetivo'];
                $precoCompra = 0.0;
                $prodRaw = $this->db->select('precoCompra')->where('idProdutos', $id)->limit(1)->get('produtos')->row();
                if ($prodRaw) {
                    $precoCompra = (float) ($prodRaw->precoCompra ?? 0);
                }

                if ($varId > 0 && ! empty($prod['variacoes'])) {
                    foreach ($prod['variacoes'] as $v) {
                        if ((int) $v['id'] === $varId) {
                            $varNome = (string) $v['nome'];
                            if ($prod['vitrine_preco'] === null && (float) ($v['precoVenda'] ?? 0) > 0) {
                                $preco = (float) $v['precoVenda'];
                            }
                            if (isset($v['precoCompra']) && $v['precoCompra'] !== null) {
                                $precoCompra = (float) $v['precoCompra'];
                            }
                            break;
                        }
                    }
                } else {
                    $varId = 0;
                }

                $sobC = ! empty($prod['vitrine_sob_consulta']);
                if ($sobC) {
                    $preco = 0.0;
                    $algumSobConsulta = true;
                }
                $sub = $preco * $qtd;
                $totalEstimado += $sub;

                $itensValidados[] = [
                    'label' => $qtd . 'x ' . $prod['nome'] . ($varNome !== '' ? ' [' . $varNome . ']' : ''),
                    'preco_txt' => (! $mostrarPreco || $sobC) ? 'Sob consulta' : ('R$ ' . number_format($sub, 2, ',', '.')),
                ];

                $produtosVenda[] = [
                    'produtos_id' => $id,
                    'quantidade' => $qtd,
                    'preco' => $preco,
                    'subTotal' => $sub,
                    'variacao_id' => $varId > 0 ? $varId : null,
                    'variacao_nome' => $varNome !== '' ? mb_substr($varNome, 0, 120) : null,
                    'preco_compra' => $precoCompra,
                ];
            }
        }

        if (empty($itensValidados)) {
            return $jsonResp(['result' => false, 'message' => 'Nenhum item válido encontrado na vitrine.'], 400);
        }

        $idVenda = 0;
        $pedidoUrl = '';

        // Registra Orçamento na tabela `vendas` apenas quando configurado e houver produtos no carrinho
        if (! empty($cfg['registrar_orcamento_vendas']) && ! empty($produtosVenda)) {
            $cfRow = $this->db->select('idClientes')->where('nomeCliente', 'Consumidor Final')->limit(1)->get('clientes')->row();
            $clientesId = $cfRow ? (int) $cfRow->idClientes : 0;
            if ($clientesId <= 0) {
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
                $clientesId = (int) $this->db->insert_id();
            }

            $userRow = $this->db->select('idUsuarios')->where('situacao', 1)->order_by('idUsuarios', 'ASC')->limit(1)->get('usuarios')->row();
            $usuariosId = $userRow ? (int) $userRow->idUsuarios : 1;

            $obsParts = ['Pedido via Vitrine Online'];
            if ($clienteNome !== '') {
                $obsParts[] = 'Cliente: ' . $clienteNome;
            }
            if ($clienteWhats !== '') {
                $obsParts[] = 'WhatsApp: ' . $clienteWhats;
            }
            if (! empty($servicosResumo)) {
                $obsParts[] = 'Serviços solicitados: ' . implode(', ', $servicosResumo);
            }
            if ($clienteObs !== '') {
                $obsParts[] = 'Obs.: ' . $clienteObs;
            }

            $this->vendas_model->ensureDescontoItensColumns();
            $this->db->trans_start();
            $idVenda = (int) $this->vendas_model->add('vendas', [
                'dataVenda' => date('Y-m-d'),
                'valorTotal' => $totalEstimado,
                'desconto' => 0,
                'observacoes' => implode(' | ', $obsParts),
                'observacoes_cliente' => $clienteObs !== '' ? $clienteObs : 'Solicitação enviada pela Vitrine Online.',
                'clientes_id' => $clientesId,
                'usuarios_id' => $usuariosId,
                'faturado' => 0,
                'status' => 'Orçamento',
                'garantia' => '',
            ], true);

            if ($idVenda > 0) {
                foreach ($produtosVenda as $pv) {
                    $pv['vendas_id'] = $idVenda;
                    $pv['desconto'] = 0;
                    $pv['tipo_desconto'] = null;
                    $this->vendas_model->add('itens_de_vendas', $pv);
                }
            }
            $this->db->trans_complete();

            if ($this->db->trans_status() !== false && $idVenda > 0) {
                $pedidoUrl = multilojas_anexar_param_publico(site_url('pedido/v/' . $idVenda . '/' . $this->vendas_model->gerarTokenPublico($idVenda)));
            }
        }

        $this->verificarRateLimitIp('pedido_whatsapp', 6, 300, true);
        $histReq[] = $agora;
        $this->session->set_userdata('vitrine_rate_limit', $histReq);

        $linhasItens = [];
        foreach ($itensValidados as $iv) {
            $linhasItens[] = '• ' . $iv['label'] . ' → ' . $iv['preco_txt'];
        }
        $totalTxt = (! $mostrarPreco || ($algumSobConsulta && $totalEstimado <= 0))
            ? 'Sob consulta'
            : ('R$ ' . number_format($totalEstimado, 2, ',', '.') . ($algumSobConsulta ? ' + itens sob consulta' : ''));

        $clienteLinha = '';
        if ($clienteNome !== '' || $clienteWhats !== '') {
            $clienteLinha = "\n• Cliente: " . ($clienteNome !== '' ? $clienteNome : 'Não informado')
                . ($clienteWhats !== '' ? ' (' . $clienteWhats . ')' : '');
        }
        if ($clienteObs !== '') {
            $clienteLinha .= "\n• Observações: " . $clienteObs;
        }
        $linkPedidoLinha = $pedidoUrl !== '' ? ("\n\nLink de conferência do orçamento:\n" . $pedidoUrl) : '';

        $msgTpl = (string) ($cfg['msg_sacola_tpl'] ?? "Olá! Segue meu pedido montado na vitrine *{loja}*:\n{itens}\n• Total estimado: *{total}*\n{cliente}{link_pedido}");
        $mensagem = str_replace(
            ['{loja}', '{itens}', '{total}', '{cliente}', '{link_pedido}'],
            [$cfg['nome_loja'], implode("\n", $linhasItens), $totalTxt, $clienteLinha, $linkPedidoLinha],
            $msgTpl
        );

        $whatsappUrl = $this->vitrine_model->montarWhatsappUrl((string) $cfg['whatsapp_numero'], trim($mensagem));

        return $jsonResp([
            'result' => true,
            'idVendas' => $idVenda,
            'pedido_url' => $pedidoUrl,
            'whatsapp_url' => $whatsappUrl,
        ]);
    }

    /**
     * Rate-limit persistente por IP em disco (imune a descarte de cookies de sessão).
     */
    private function verificarRateLimitIp(string $acao, int $maxReqs = 6, int $janelaSeg = 300, bool $registrar = false): bool
    {
        $dir = APPPATH . 'cache' . DIRECTORY_SEPARATOR . 'vitrine_rl';
        if (! is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        if (! is_dir($dir) || ! is_writable($dir)) {
            return true;
        }

        // Limpeza probabilística de arquivos antigos (> 1h)
        if (mt_rand(1, 20) === 1) {
            $agoraLimpeza = time();
            foreach ((array) @glob($dir . DIRECTORY_SEPARATOR . '*.json') as $oldFile) {
                if (is_file($oldFile) && ($agoraLimpeza - (int) @filemtime($oldFile)) > 3600) {
                    @unlink($oldFile);
                }
            }
        }

        $ip = trim((string) $this->input->ip_address());
        $hash = hash('sha256', $acao . '|' . ($ip !== '' ? $ip : 'unknown'));
        $filePath = $dir . DIRECTORY_SEPARATOR . $hash . '.json';
        $agora = time();

        $fp = @fopen($filePath, 'c+');
        if (! $fp) {
            return true;
        }

        $permitido = true;
        if (@flock($fp, LOCK_EX)) {
            rewind($fp);
            $raw = stream_get_contents($fp);
            $hist = $raw ? @json_decode($raw, true) : [];
            if (! is_array($hist)) {
                $hist = [];
            }
            $hist = array_values(array_filter($hist, static function ($ts) use ($agora, $janelaSeg) {
                return ($agora - (int) $ts) < $janelaSeg;
            }));

            if (count($hist) >= $maxReqs) {
                $permitido = false;
            } elseif ($registrar) {
                $hist[] = $agora;
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($hist));
            }
            @flock($fp, LOCK_UN);
        }
        fclose($fp);

        return $permitido;
    }
}
