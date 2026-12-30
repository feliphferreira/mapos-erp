<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

require_once APPPATH . 'helpers' . DIRECTORY_SEPARATOR . 'vitrine_host_helper.php';

class Vitrine_model extends CI_Model
{
    private static $schemaCheckedByDb = [];
    private static $schemaVersion = 'vitrine_schema_v5';

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function ensureSchema(): void
    {
        $dbKey = (string) ($this->db->database ?? 'default');
        if (! empty(self::$schemaCheckedByDb[$dbKey])) {
            return;
        }
        self::$schemaCheckedByDb[$dbKey] = true;

        $this->garantirDiretoriosMidia();

        $verRow = $this->db->table_exists('configuracoes')
            ? $this->db->select('valor')->where('config', 'vitrine_schema_ver')->limit(1)->get('configuracoes')->row()
            : null;

        if ($verRow && $verRow->valor === self::$schemaVersion) {
            if (! is_file(vitrine_cache_roteamento_path())) {
                vitrine_gravar_cache_roteamento($this->getConfig());
            }

            return;
        }

        // Garante suporte UTF-8 completo em configuracoes para textos, templates e CSS/JS
        if ($this->db->table_exists('configuracoes')) {
            $tblInfo = $this->db->query("SHOW TABLE STATUS LIKE 'configuracoes'")->row();
            if ($tblInfo && isset($tblInfo->Collation) && stripos((string) $tblInfo->Collation, 'utf8mb4') !== 0) {
                $this->db->query("ALTER TABLE `configuracoes` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
        }

        // Colunas da Vitrine em `produtos`
        if ($this->db->table_exists('produtos')) {
            $pFields = $this->db->list_fields('produtos');
            $pCols = [
                'vitrine_ativo' => "ADD COLUMN `vitrine_ativo` TINYINT(1) NOT NULL DEFAULT 1",
                'vitrine_destaque' => "ADD COLUMN `vitrine_destaque` TINYINT(1) NOT NULL DEFAULT 0",
                'vitrine_preco' => "ADD COLUMN `vitrine_preco` DECIMAL(10,2) NULL DEFAULT NULL",
                'vitrine_preco_antigo' => "ADD COLUMN `vitrine_preco_antigo` DECIMAL(10,2) NULL DEFAULT NULL",
                'vitrine_sob_consulta' => "ADD COLUMN `vitrine_sob_consulta` TINYINT(1) NOT NULL DEFAULT 0",
                'vitrine_ordem' => "ADD COLUMN `vitrine_ordem` INT NOT NULL DEFAULT 0",
            ];
            foreach ($pCols as $col => $ddl) {
                if (! in_array($col, $pFields, true)) {
                    $this->db->query("ALTER TABLE `produtos` {$ddl}");
                }
            }
        }

        // Colunas da Vitrine em `servicos`
        if ($this->db->table_exists('servicos')) {
            $sFields = $this->db->list_fields('servicos');
            $sCols = [
                'vitrine_ativo' => "ADD COLUMN `vitrine_ativo` TINYINT(1) NOT NULL DEFAULT 1",
                'vitrine_destaque' => "ADD COLUMN `vitrine_destaque` TINYINT(1) NOT NULL DEFAULT 0",
                'vitrine_preco' => "ADD COLUMN `vitrine_preco` DECIMAL(10,2) NULL DEFAULT NULL",
                'vitrine_preco_antigo' => "ADD COLUMN `vitrine_preco_antigo` DECIMAL(10,2) NULL DEFAULT NULL",
                'vitrine_sob_consulta' => "ADD COLUMN `vitrine_sob_consulta` TINYINT(1) NOT NULL DEFAULT 0",
                'vitrine_categoria' => "ADD COLUMN `vitrine_categoria` VARCHAR(100) NULL DEFAULT NULL",
                'vitrine_prazo' => "ADD COLUMN `vitrine_prazo` VARCHAR(80) NULL DEFAULT NULL",
                'vitrine_imagem' => "ADD COLUMN `vitrine_imagem` VARCHAR(255) NULL DEFAULT NULL",
                'vitrine_ordem' => "ADD COLUMN `vitrine_ordem` INT NOT NULL DEFAULT 0",
            ];
            foreach ($sCols as $col => $ddl) {
                if (! in_array($col, $sFields, true)) {
                    $this->db->query("ALTER TABLE `servicos` {$ddl}");
                }
            }
        }

        // Tabela de galeria de fotos de produtos
        if (! $this->db->table_exists('produtos_fotos')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `produtos_fotos` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `produtos_id` INT NOT NULL DEFAULT 0,
                `temp_token` VARCHAR(64) NULL DEFAULT NULL,
                `arquivo` VARCHAR(255) NOT NULL,
                `principal` TINYINT(1) NOT NULL DEFAULT 0,
                `ordem` INT NOT NULL DEFAULT 0,
                `criado_em` DATETIME NULL DEFAULT NULL,
                INDEX `idx_pf_prod` (`produtos_id`, `principal`, `ordem`),
                INDEX `idx_pf_token` (`temp_token`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $this->db->query("ALTER TABLE `produtos_fotos` MODIFY COLUMN `criado_em` DATETIME NULL DEFAULT CURRENT_TIMESTAMP");
        }

        // Tabela de banners da vitrine
        $createdNewTable = false;
        if (! $this->db->table_exists('vitrine_banners')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `vitrine_banners` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `titulo` VARCHAR(160) NOT NULL DEFAULT '',
                `subtitulo` VARCHAR(255) NOT NULL DEFAULT '',
                `texto_botao` VARCHAR(60) NOT NULL DEFAULT 'Ver Catálogo',
                `link_botao` VARCHAR(255) NOT NULL DEFAULT '#catalogo',
                `imagem` VARCHAR(255) NULL DEFAULT NULL,
                `cor_fundo` VARCHAR(40) NOT NULL DEFAULT '#0f172a',
                `cor_destaque` VARCHAR(40) NOT NULL DEFAULT '#14b8a6',
                `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                `ordem` INT NOT NULL DEFAULT 0,
                `criado_em` DATETIME NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $createdNewTable = true;

            if ((int) $this->db->count_all('vitrine_banners') === 0) {
                $this->db->insert('vitrine_banners', [
                    'titulo' => 'Produtos Selecionados e Assistência Especializada',
                    'subtitulo' => 'Confira nossos itens disponíveis com atendimento rápido e direto pelo WhatsApp.',
                    'texto_botao' => 'Explorar Catálogo',
                    'link_botao' => '#catalogo',
                    'cor_fundo' => '#0f172a',
                    'cor_destaque' => '#0f766e',
                    'ativo' => 1,
                    'ordem' => 1,
                ]);
            }
        }

        // Tabela de páginas customizadas da vitrine
        if (! $this->db->table_exists('vitrine_paginas')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `vitrine_paginas` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `titulo` VARCHAR(160) NOT NULL,
                `slug` VARCHAR(120) NOT NULL,
                `resumo` VARCHAR(255) NOT NULL DEFAULT '',
                `template_chave` VARCHAR(60) NOT NULL DEFAULT 'personalizado',
                `layout_modo` VARCHAR(20) NOT NULL DEFAULT 'container',
                `conteudo_html` MEDIUMTEXT NULL,
                `conteudo_css` MEDIUMTEXT NULL,
                `conteudo_js` MEDIUMTEXT NULL,
                `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                `ordem` INT NOT NULL DEFAULT 0,
                `criado_em` DATETIME NULL DEFAULT NULL,
                `atualizado_em` DATETIME NULL DEFAULT NULL,
                UNIQUE KEY `uq_vp_slug` (`slug`),
                INDEX `idx_vp_ativo_ordem` (`ativo`, `ordem`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $createdNewTable = true;
        }

        // Colunas SEO individuais por página (vitrine_schema_v3)
        if ($this->db->table_exists('vitrine_paginas')) {
            $vpFields = $this->db->list_fields('vitrine_paginas');
            $vpCols = [
                'meta_title' => "ADD COLUMN `meta_title` VARCHAR(180) NOT NULL DEFAULT ''",
                'meta_description' => "ADD COLUMN `meta_description` VARCHAR(300) NOT NULL DEFAULT ''",
                'og_image' => "ADD COLUMN `og_image` VARCHAR(255) NOT NULL DEFAULT ''",
            ];
            foreach ($vpCols as $col => $ddl) {
                if (! in_array($col, $vpFields, true)) {
                    $this->db->query("ALTER TABLE `vitrine_paginas` {$ddl}");
                }
            }
        }

        // Tabela de menus dinâmicos da vitrine (topo e rodapé)
        if (! $this->db->table_exists('vitrine_menus')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `vitrine_menus` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `titulo` VARCHAR(80) NOT NULL,
                `localizacao` VARCHAR(20) NOT NULL DEFAULT 'header',
                `tipo` VARCHAR(24) NOT NULL DEFAULT 'url',
                `destino` VARCHAR(255) NOT NULL DEFAULT '',
                `pagina_id` INT NULL DEFAULT NULL,
                `icone` VARCHAR(60) NOT NULL DEFAULT '',
                `nova_aba` TINYINT(1) NOT NULL DEFAULT 0,
                `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                `ordem` INT NOT NULL DEFAULT 0,
                `criado_em` DATETIME NULL DEFAULT NULL,
                INDEX `idx_vm_loc_ativo` (`localizacao`, `ativo`, `ordem`, `id`),
                INDEX `idx_vm_pagina` (`pagina_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $createdNewTable = true;
        }

        // Coluna imagem em produtos_variacoes (vitrine_schema_v4 - foto por variação)
        if ($this->db->table_exists('produtos_variacoes')) {
            $pvFields = $this->db->list_fields('produtos_variacoes');
            if (! in_array('imagem', $pvFields, true)) {
                $this->db->query("ALTER TABLE `produtos_variacoes` ADD COLUMN `imagem` VARCHAR(255) DEFAULT NULL AFTER `estoqueMinimo`");
            }
        }

        // Tabela de blocos deslocáveis da página inicial (vitrine_schema_v4 - estilo Shopify)
        if (! $this->db->table_exists('vitrine_blocos')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `vitrine_blocos` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `tipo` VARCHAR(40) NOT NULL DEFAULT 'html',
                `titulo` VARCHAR(160) NOT NULL DEFAULT '',
                `subtitulo` VARCHAR(255) NOT NULL DEFAULT '',
                `config_json` LONGTEXT NULL,
                `ativo` TINYINT(1) NOT NULL DEFAULT 1,
                `ordem` INT NOT NULL DEFAULT 0,
                `criado_em` DATETIME NULL DEFAULT NULL,
                `atualizado_em` DATETIME NULL DEFAULT NULL,
                INDEX `idx_vb_ativo_ordem` (`ativo`, `ordem`, `id`),
                INDEX `idx_vb_tipo` (`tipo`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $createdNewTable = true;
        }

        if ($createdNewTable) {
            $this->db->data_cache = [];
            $this->db->list_tables(true);
        }

        if ($this->db->table_exists('vitrine_blocos') && (int) $this->db->count_all('vitrine_blocos') === 0) {
            $this->garantirBlocosSeed();
        }

        if ($this->db->table_exists('vitrine_menus') && (int) $this->db->count_all('vitrine_menus') === 0) {
            $agora = date('Y-m-d H:i:s');
            $this->db->insert_batch('vitrine_menus', [
                [
                    'titulo' => 'Início',
                    'localizacao' => 'header',
                    'tipo' => 'inicio',
                    'destino' => '',
                    'pagina_id' => null,
                    'icone' => 'bx-home-alt',
                    'nova_aba' => 0,
                    'ativo' => 1,
                    'ordem' => 1,
                    'criado_em' => $agora,
                ],
                [
                    'titulo' => 'Catálogo',
                    'localizacao' => 'header',
                    'tipo' => 'catalogo',
                    'destino' => '',
                    'pagina_id' => null,
                    'icone' => 'bx-store',
                    'nova_aba' => 0,
                    'ativo' => 1,
                    'ordem' => 2,
                    'criado_em' => $agora,
                ],
                [
                    'titulo' => 'Serviços',
                    'localizacao' => 'header',
                    'tipo' => 'servicos',
                    'destino' => '',
                    'pagina_id' => null,
                    'icone' => 'bx-wrench',
                    'nova_aba' => 0,
                    'ativo' => 1,
                    'ordem' => 3,
                    'criado_em' => $agora,
                ],
                [
                    'titulo' => 'Contato',
                    'localizacao' => 'ambos',
                    'tipo' => 'contato',
                    'destino' => '',
                    'pagina_id' => null,
                    'icone' => 'bx-phone',
                    'nova_aba' => 0,
                    'ativo' => 1,
                    'ordem' => 4,
                    'criado_em' => $agora,
                ],
            ]);
        } elseif ($this->db->table_exists('vitrine_menus')) {
            // Migração suave v5: adiciona item "Início" (/loja) antes de "Catálogo" (/loja/produtos)
            $temInicio = (int) $this->db->where('tipo', 'inicio')->count_all_results('vitrine_menus');
            $temCatalogo = (int) $this->db->where('tipo', 'catalogo')->count_all_results('vitrine_menus');
            if ($temInicio === 0 && $temCatalogo > 0) {
                $this->db->query('UPDATE `vitrine_menus` SET `ordem` = `ordem` + 1');
                $this->db->insert('vitrine_menus', [
                    'titulo' => 'Início',
                    'localizacao' => 'header',
                    'tipo' => 'inicio',
                    'destino' => '',
                    'pagina_id' => null,
                    'icone' => 'bx-home-alt',
                    'nova_aba' => 0,
                    'ativo' => 1,
                    'ordem' => 1,
                    'criado_em' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        if ($this->db->table_exists('configuracoes')) {
            $existsCfg = $this->db->where('config', 'vitrine_config_json')->count_all_results('configuracoes') > 0;
            if (! $existsCfg) {
                $this->db->insert('configuracoes', [
                    'config' => 'vitrine_config_json',
                    'valor' => json_encode($this->getDefaults(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            }

            if ($verRow) {
                $this->db->where('config', 'vitrine_schema_ver')->update('configuracoes', ['valor' => self::$schemaVersion]);
            } else {
                $this->db->insert('configuracoes', [
                    'config' => 'vitrine_schema_ver',
                    'valor' => self::$schemaVersion,
                ]);
            }
        }

        vitrine_gravar_cache_roteamento($this->getConfig());
    }

    public function garantirDiretoriosMidia(): void
    {
        $root = rtrim((string) FCPATH, "/\\");
        $upRel = multilojas_asset_rel_dir('uploads');
        $dirs = [
            $root . '/' . $upRel . '/produtos',
            $root . '/' . $upRel . '/vitrine',
            $root . '/' . $upRel . '/temp',
        ];
        $htaccessContent = "<FilesMatch \"\\.(?i:php|phtml|php\\d+|phar|pl|py|cgi|sh)$\">\n    Order allow,deny\n    Deny from all\n</FilesMatch>\n";

        foreach ($dirs as $dir) {
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if ($dir !== $root . '/' . $upRel . '/temp' && is_dir($dir)) {
                $ht = $dir . '/.htaccess';
                if (! is_file($ht)) {
                    @file_put_contents($ht, $htaccessContent);
                }
            }
        }
    }

    public function getEmitente()
    {
        if (! $this->db->table_exists('emitente')) {
            return null;
        }

        return $this->db->order_by('id', 'ASC')->limit(1)->get('emitente')->row();
    }

    public static function catalogoFormasPagamento(): array
    {
        return [
            'pix' => ['label' => 'PIX', 'icon' => 'bx-qr'],
            'credito' => ['label' => 'Cartão de Crédito', 'icon' => 'bx-credit-card'],
            'debito' => ['label' => 'Cartão de Débito', 'icon' => 'bx-credit-card-alt'],
            'dinheiro' => ['label' => 'Dinheiro', 'icon' => 'bx-money'],
            'boleto' => ['label' => 'Boleto', 'icon' => 'bx-barcode'],
            'link_pagamento' => ['label' => 'Link de Pagamento', 'icon' => 'bx-link'],
            'transferencia' => ['label' => 'Transferência', 'icon' => 'bx-transfer'],
        ];
    }

    public function getDefaults($emitente = null): array
    {
        if ($emitente === null) {
            $emitente = $this->getEmitente();
        }

        $nomeEmitente = ($emitente && ! empty($emitente->nome)) ? trim((string) $emitente->nome) : '';
        if ($nomeEmitente === '') {
            $appRow = $this->db->table_exists('configuracoes')
                ? $this->db->select('valor')->where('config', 'app_name')->limit(1)->get('configuracoes')->row()
                : null;
            $nomeEmitente = ($appRow && trim((string) $appRow->valor) !== '') ? trim((string) $appRow->valor) : 'Vitrine Online';
        }

        $telEmitente = ($emitente && ! empty($emitente->telefone)) ? preg_replace('/\D+/', '', (string) $emitente->telefone) : '';
        $endParts = [];
        if ($emitente) {
            foreach (['rua', 'numero', 'bairro', 'cidade', 'uf'] as $k) {
                if (! empty($emitente->{$k})) {
                    $endParts[] = trim((string) $emitente->{$k});
                }
            }
        }

        $hostAtual = vitrine_normalizar_host($_SERVER['HTTP_HOST'] ?? '');
        if (vitrine_host_ja_e_subdominio($hostAtual)) {
            $dominioSug = preg_replace('/^www\./', '', $hostAtual);
        } else {
            $dominioSug = preg_replace('/^(www|painel|loja|app)\./', '', $hostAtual);
        }
        if (in_array($dominioSug, ['localhost', '127.0.0.1'], true)) {
            $dominioSug = '';
        }

        return [
            'vitrine_ativa' => 1,
            'nome_loja' => $nomeEmitente,
            'slogan' => 'Qualidade, transparência e atendimento direto no WhatsApp',
            'aviso_topo' => 'Atendimento rápido pelo WhatsApp • Consulte disponibilidade e prazos',
            'logo_custom' => '',
            'cor_primaria' => '#0f766e',
            'cor_secundaria' => '#0f172a',
            'tema_vitrine' => 'light',
            'estilo_card' => 'modern',
            'apenas_com_foto' => 0,
            'apenas_com_estoque' => 0,
            'exibir_servicos' => 1,
            'mostrar_preco' => 1,
            'mostrar_estoque_qtd' => 0,
            'mostrar_codigo' => 0,
            'produtos_por_pagina' => 12,
            'servicos_por_pagina' => 12,
            'texto_parcelamento' => 'Consulte condições no PIX e cartão',
            'exibir_formas_pagamento' => 1,
            'formas_pagamento' => ['pix', 'credito', 'debito', 'dinheiro'],
            'formas_pagamento_extra' => '',
            'whatsapp_numero' => $telEmitente,
            'habilitar_sacola' => 1,
            'registrar_orcamento_vendas' => 1,
            'msg_produto_tpl' => "Olá! Tenho interesse neste item da vitrine:\n• *{item}*{variacao}\n• Valor: *{preco}*\n{link}\nPode confirmar disponibilidade?",
            'msg_servico_tpl' => "Olá! Gostaria de solicitar atendimento para o serviço:\n• *{item}*\n• Valor: *{preco}*\n{link}\nQual o prazo e disponibilidade?",
            'msg_sacola_tpl' => "Olá! Segue meu pedido montado na vitrine *{loja}*:\n{itens}\n• Total estimado: *{total}*\n{cliente}{link_pedido}",
            'horario_atendimento' => 'Segunda a Sexta: 08h às 18h • Sábado: 08h às 12h',
            'endereco_custom' => implode(', ', $endParts),
            'maps_url' => '',
            'email_contato' => ($emitente && ! empty($emitente->email)) ? trim((string) $emitente->email) : '',
            'instagram_url' => '',
            'facebook_url' => '',
            'sobre_loja' => 'Trabalhamos com peças, acessórios e serviços especializados com garantia e suporte direto pelo nosso WhatsApp.',
            'removebg_api_key' => '',
            'serper_api_key' => '',
            'google_cse_api_key' => '',
            'google_cse_cx' => '',
            'routing_mode' => 'erp_root',
            'dominio_principal' => $dominioSug,
            'subdominio_painel' => '',
            'subdominio_loja' => '',
            'aceitar_subdominios' => 1,
            'urls_amigaveis' => 1,
            'custom_css' => '',
            'custom_head_html' => '',
            'custom_body_js' => '',
        ];
    }

    public function getConfig(): array
    {
        $emitente = $this->getEmitente();
        $defaults = $this->getDefaults($emitente);

        if (! $this->db->table_exists('configuracoes')) {
            return $defaults;
        }

        $row = $this->db->select('valor')->where('config', 'vitrine_config_json')->limit(1)->get('configuracoes')->row();
        if (! $row || trim((string) $row->valor) === '') {
            return $defaults;
        }

        $saved = @json_decode((string) $row->valor, true);
        if (! is_array($saved)) {
            return $defaults;
        }

        $cfg = array_merge($defaults, $saved);

        // Fallbacks dinâmicos se usuário deixou nome/whatsapp/endereço em branco
        if (trim((string) $cfg['nome_loja']) === '') {
            $cfg['nome_loja'] = $defaults['nome_loja'];
        }
        if (trim((string) $cfg['whatsapp_numero']) === '' && $defaults['whatsapp_numero'] !== '') {
            $cfg['whatsapp_numero'] = $defaults['whatsapp_numero'];
        }
        if (trim((string) $cfg['endereco_custom']) === '' && $defaults['endereco_custom'] !== '') {
            $cfg['endereco_custom'] = $defaults['endereco_custom'];
        }
        if (trim((string) $cfg['email_contato']) === '' && $defaults['email_contato'] !== '') {
            $cfg['email_contato'] = $defaults['email_contato'];
        }

        return $cfg;
    }

    public function salvarConfig(array $partial): array
    {
        $atual = $this->getConfig();
        $novo = array_merge($atual, $partial);

        $novo['vitrine_ativa'] = ! empty($novo['vitrine_ativa']) ? 1 : 0;
        $novo['apenas_com_foto'] = ! empty($novo['apenas_com_foto']) ? 1 : 0;
        $novo['apenas_com_estoque'] = ! empty($novo['apenas_com_estoque']) ? 1 : 0;
        $novo['exibir_servicos'] = ! empty($novo['exibir_servicos']) ? 1 : 0;
        $novo['mostrar_preco'] = ! empty($novo['mostrar_preco']) ? 1 : 0;
        $novo['mostrar_estoque_qtd'] = ! empty($novo['mostrar_estoque_qtd']) ? 1 : 0;
        $novo['mostrar_codigo'] = ! empty($novo['mostrar_codigo']) ? 1 : 0;
        $novo['exibir_formas_pagamento'] = ! empty($novo['exibir_formas_pagamento']) ? 1 : 0;
        $catalogoPag = array_keys(self::catalogoFormasPagamento());
        $formasRaw = is_array($novo['formas_pagamento'] ?? null) ? $novo['formas_pagamento'] : [];
        $novo['formas_pagamento'] = array_values(array_intersect($catalogoPag, array_map('strval', $formasRaw)));
        $novo['formas_pagamento_extra'] = mb_substr(trim((string) ($novo['formas_pagamento_extra'] ?? '')), 0, 180);
        $novo['habilitar_sacola'] = ! empty($novo['habilitar_sacola']) ? 1 : 0;
        $novo['registrar_orcamento_vendas'] = ! empty($novo['registrar_orcamento_vendas']) ? 1 : 0;
        $novo['aceitar_subdominios'] = ! empty($novo['aceitar_subdominios']) ? 1 : 0;
        $novo['urls_amigaveis'] = ! isset($novo['urls_amigaveis']) || ! empty($novo['urls_amigaveis']) ? 1 : 0;
        $novo['routing_mode'] = ($novo['routing_mode'] ?? 'erp_root') === 'vitrine_root' ? 'vitrine_root' : 'erp_root';
        $novo['tema_vitrine'] = in_array($novo['tema_vitrine'] ?? 'light', ['light', 'dark', 'auto'], true) ? $novo['tema_vitrine'] : 'light';
        $novo['estilo_card'] = in_array($novo['estilo_card'] ?? 'modern', ['modern', 'minimal', 'bordered'], true) ? $novo['estilo_card'] : 'modern';
        $pppAllowed = [8, 12, 16, 24, 32, 48];
        $pppVal = (int) ($novo['produtos_por_pagina'] ?? 12);
        $novo['produtos_por_pagina'] = in_array($pppVal, $pppAllowed, true) ? $pppVal : 12;
        $sppVal = (int) ($novo['servicos_por_pagina'] ?? 12);
        $novo['servicos_por_pagina'] = in_array($sppVal, $pppAllowed, true) ? $sppVal : 12;

        foreach (['cor_primaria', 'cor_secundaria'] as $colorKey) {
            if (! preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($novo[$colorKey] ?? ''))) {
                $novo[$colorKey] = $colorKey === 'cor_primaria' ? '#0f766e' : '#0f172a';
            }
        }

        $novo['dominio_principal'] = vitrine_normalizar_host($novo['dominio_principal'] ?? '');
        $novo['subdominio_painel'] = vitrine_normalizar_host($novo['subdominio_painel'] ?? '');
        $novo['subdominio_loja'] = vitrine_normalizar_host($novo['subdominio_loja'] ?? '');
        $novo['whatsapp_numero'] = preg_replace('/\D+/', '', (string) ($novo['whatsapp_numero'] ?? ''));

        $json = json_encode($novo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $exists = $this->db->where('config', 'vitrine_config_json')->count_all_results('configuracoes') > 0;
        if ($exists) {
            $this->db->where('config', 'vitrine_config_json')->update('configuracoes', ['valor' => $json]);
        } else {
            $this->db->insert('configuracoes', ['config' => 'vitrine_config_json', 'valor' => $json]);
        }

        vitrine_gravar_cache_roteamento($novo);

        return $novo;
    }

    public static function slugify(string $text): string
    {
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $map = [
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
        $text = strtolower(strtr($text, $map));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim((string) $text, '-');

        return $text !== '' ? substr($text, 0, 70) : 'item';
    }

    public static function urlVitrineBase(array $cfg): string
    {
        $papelAtual = vitrine_resolver_papel_host($_SERVER ?? []);
        if ($papelAtual === 'vitrine') {
            return rtrim(base_url(), '/') . '/';
        }

        $subLoja = vitrine_normalizar_host($cfg['subdominio_loja'] ?? '');
        $dom = vitrine_normalizar_host($cfg['dominio_principal'] ?? '');
        $hostAtual = vitrine_normalizar_host($_SERVER['HTTP_HOST'] ?? '');
        $aceitarSub = ! empty($cfg['aceitar_subdominios']);

        if ($subLoja !== '' && $aceitarSub && vitrine_resolver_papel_host(['HTTP_HOST' => $subLoja]) === 'vitrine') {
            $hostFull = strpos($subLoja, '.') !== false ? $subLoja : ($dom !== '' ? ($subLoja . '.' . $dom) : '');
            $scheme = parse_url(base_url(), PHP_URL_SCHEME) ?: 'http';
            if ($hostFull !== '' && $hostAtual !== '' && ! in_array($hostAtual, ['localhost', '127.0.0.1'], true) && $hostFull !== $hostAtual) {
                return $scheme . '://' . $hostFull . '/';
            }
        }

        if (($cfg['routing_mode'] ?? 'erp_root') === 'vitrine_root' && $subLoja === '') {
            return rtrim(base_url(), '/') . '/';
        }

        return vitrine_construir_url_limpa('loja', $cfg);
    }

    public function urlPainel(?array $cfg = null): string
    {
        $cfg = $cfg ?? $this->getConfig();
        $subPainel = vitrine_normalizar_host($cfg['subdominio_painel'] ?? '');
        $dom = vitrine_normalizar_host($cfg['dominio_principal'] ?? '');
        $hostAtual = vitrine_normalizar_host($_SERVER['HTTP_HOST'] ?? '');
        $aceitarSub = ! empty($cfg['aceitar_subdominios']);

        if ($subPainel !== '' && $aceitarSub && $hostAtual !== '' && ! in_array($hostAtual, ['localhost', '127.0.0.1'], true)) {
            $hostFull = strpos($subPainel, '.') !== false ? $subPainel : ($dom !== '' ? ($subPainel . '.' . $dom) : '');
            if ($hostFull !== '' && $hostFull !== $hostAtual) {
                $scheme = parse_url(base_url(), PHP_URL_SCHEME) ?: 'http';

                return $scheme . '://' . $hostFull . '/';
            }
        }

        return vitrine_construir_url_limpa('painel', $cfg);
    }

    public function urlProduto(int $id, string $nome, ?array $cfg = null): string
    {
        $cfg = $cfg ?? $this->getConfig();
        $slug = $id . '-' . self::slugify($nome);
        $papelAtual = vitrine_resolver_papel_host($_SERVER ?? []);

        $url = $papelAtual === 'vitrine'
            ? vitrine_construir_url_limpa('p/' . $slug, $cfg)
            : vitrine_construir_url_limpa('loja/p/' . $slug, $cfg);

        return multilojas_anexar_param_publico($url);
    }

    public function urlServico(int $id, string $nome, ?array $cfg = null): string
    {
        $cfg = $cfg ?? $this->getConfig();
        $slug = $id . '-' . self::slugify($nome);
        $papelAtual = vitrine_resolver_papel_host($_SERVER ?? []);

        $url = $papelAtual === 'vitrine'
            ? vitrine_construir_url_limpa('s/' . $slug, $cfg)
            : vitrine_construir_url_limpa('loja/s/' . $slug, $cfg);

        return multilojas_anexar_param_publico($url);
    }

    public function urlPagina(string $slug, ?array $cfg = null): string
    {
        $cfg = $cfg ?? $this->getConfig();
        $cleanSlug = self::slugify($slug);
        $papelAtual = vitrine_resolver_papel_host($_SERVER ?? []);

        $url = $papelAtual === 'vitrine'
            ? vitrine_construir_url_limpa('pagina/' . $cleanSlug, $cfg)
            : vitrine_construir_url_limpa('loja/pagina/' . $cleanSlug, $cfg);

        return multilojas_anexar_param_publico($url);
    }

    public function urlProdutos(?array $cfg = null): string
    {
        $cfg = $cfg ?? $this->getConfig();

        $url = vitrine_resolver_papel_host($_SERVER ?? []) === 'vitrine'
            ? vitrine_construir_url_limpa('produtos', $cfg)
            : vitrine_construir_url_limpa('loja/produtos', $cfg);

        return multilojas_anexar_param_publico($url);
    }

    public function urlServicos(?array $cfg = null): string
    {
        $cfg = $cfg ?? $this->getConfig();

        $url = vitrine_resolver_papel_host($_SERVER ?? []) === 'vitrine'
            ? vitrine_construir_url_limpa('servicos', $cfg)
            : vitrine_construir_url_limpa('loja/servicos', $cfg);

        return multilojas_anexar_param_publico($url);
    }

    public function urlContato(?array $cfg = null): string
    {
        $cfg = $cfg ?? $this->getConfig();

        $url = vitrine_resolver_papel_host($_SERVER ?? []) === 'vitrine'
            ? vitrine_construir_url_limpa('contato', $cfg)
            : vitrine_construir_url_limpa('loja/contato', $cfg);

        return multilojas_anexar_param_publico($url);
    }

    public function urlHomeVitrine(?array $cfg = null): string
    {
        $cfg = $cfg ?? $this->getConfig();

        return multilojas_anexar_param_publico(vitrine_resolver_papel_host($_SERVER ?? []) === 'vitrine'
            ? rtrim(base_url(), '/') . '/'
            : vitrine_construir_url_limpa('loja', $cfg));
    }

    public static function urlMidia(?string $arquivo): string
    {
        $clean = ltrim(str_replace('\\', '/', trim((string) $arquivo)), '/');
        if ($clean === '') {
            return '';
        }
        if (strpos($clean, 'assets/uploads/') === 0) {
            return base_url($clean);
        }

        return base_url('assets/uploads/produtos/' . $clean);
    }

    public function fotoUrl(?string $arquivo): string
    {
        return self::urlMidia($arquivo);
    }

    public function normalizarWhatsapp(string $fone): string
    {
        $digits = preg_replace('/\D+/', '', $fone);
        if (strlen($digits) === 10 || strlen($digits) === 11) {
            return '55' . $digits;
        }

        return $digits;
    }

    public function montarWhatsappUrl(string $fone, string $mensagem): string
    {
        $num = $this->normalizarWhatsapp($fone);
        $params = ['text' => $mensagem];
        if (strlen($num) >= 12) {
            $params['phone'] = $num;
        }

        return 'https://api.whatsapp.com/send?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function getLogoUrl(array $cfg, $emitente = null): string
    {
        $custom = trim((string) ($cfg['logo_custom'] ?? ''));
        if ($custom !== '') {
            return self::urlMidia($custom);
        }
        if ($emitente && ! empty($emitente->url_logo)) {
            return (string) $emitente->url_logo;
        }

        return base_url('assets/img/logo-mapos.png');
    }

    // ==================== FOTOS DE PRODUTOS ====================

    public function getFotosProduto(int $produtoId): array
    {
        if ($produtoId <= 0 || ! $this->db->table_exists('produtos_fotos')) {
            return [];
        }

        $rows = $this->db
            ->where('produtos_id', $produtoId)
            ->order_by('principal', 'DESC')
            ->order_by('ordem', 'ASC')
            ->order_by('id', 'ASC')
            ->get('produtos_fotos')
            ->result_array();

        foreach ($rows as &$r) {
            $r['url'] = self::urlMidia($r['arquivo']);
        }

        return $rows;
    }

    /**
     * Retorna um mapa [produto_id => url_foto_principal] para vários produtos em uma única query.
     */
    public function getFotosPrincipaisPorProdutos(array $ids): array
    {
        $cleanIds = [];
        foreach ($ids as $id) {
            $pid = (int) $id;
            if ($pid > 0) {
                $cleanIds[$pid] = $pid;
            }
        }
        $cleanIds = array_values($cleanIds);

        if (empty($cleanIds) || ! $this->db->table_exists('produtos_fotos')) {
            return [];
        }

        $rows = $this->db
            ->select('produtos_id, arquivo')
            ->where_in('produtos_id', $cleanIds)
            ->order_by('principal', 'DESC')
            ->order_by('ordem', 'ASC')
            ->order_by('id', 'ASC')
            ->get('produtos_fotos')
            ->result_array();

        $root = rtrim((string) FCPATH, "/\\");
        $map = [];
        foreach ($rows as $row) {
            $pid = (int) ($row['produtos_id'] ?? 0);
            if ($pid <= 0 || isset($map[$pid])) {
                continue;
            }
            $clean = ltrim(str_replace('\\', '/', trim((string) ($row['arquivo'] ?? ''))), '/');
            if ($clean === '') {
                continue;
            }
            $rel = strpos($clean, 'assets/uploads/') === 0 ? $clean : ('assets/uploads/produtos/' . $clean);
            if (! is_file($root . '/' . $rel)) {
                continue;
            }
            $map[$pid] = self::urlMidia($row['arquivo']);
        }

        return $map;
    }

    public function getFotosPorTempToken(string $tempToken): array
    {
        $token = trim($tempToken);
        if ($token === '' || ! $this->db->table_exists('produtos_fotos')) {
            return [];
        }

        $rows = $this->db
            ->where('produtos_id', 0)
            ->where('temp_token', $token)
            ->order_by('principal', 'DESC')
            ->order_by('ordem', 'ASC')
            ->order_by('id', 'ASC')
            ->get('produtos_fotos')
            ->result_array();

        foreach ($rows as &$r) {
            $r['url'] = self::urlMidia($r['arquivo']);
        }

        return $rows;
    }

    public function vincularFotosTemp(string $tempToken, int $produtoId): void
    {
        $token = trim($tempToken);
        if ($token === '' || $produtoId <= 0 || ! $this->db->table_exists('produtos_fotos')) {
            return;
        }

        $this->db
            ->where('produtos_id', 0)
            ->where('temp_token', $token)
            ->update('produtos_fotos', [
                'produtos_id' => $produtoId,
                'temp_token' => null,
            ]);

        // Limpa fotos temporárias órfãs com mais de 48h
        $expiradas = $this->db
            ->select('id, arquivo')
            ->where('produtos_id', 0)
            ->where('criado_em <', date('Y-m-d H:i:s', strtotime('-2 days')))
            ->get('produtos_fotos')
            ->result_array();

        foreach ($expiradas as $exp) {
            $this->removerArquivoMidia((string) ($exp['arquivo'] ?? ''));
            $this->db->where('id', (int) $exp['id'])->delete('produtos_fotos');
        }
    }

    public function registrarFotoProduto(int $produtoId, string $tempToken, string $arquivoRel, bool $forcarPrincipal = false): int
    {
        $where = $produtoId > 0 ? ['produtos_id' => $produtoId] : ['produtos_id' => 0, 'temp_token' => $tempToken];
        $existentes = $this->db->where($where)->count_all_results('produtos_fotos');
        $principal = ($existentes === 0 || $forcarPrincipal) ? 1 : 0;

        if ($principal === 1 && $existentes > 0) {
            $this->db->where($where)->update('produtos_fotos', ['principal' => 0]);
        }

        $this->db->insert('produtos_fotos', [
            'produtos_id' => $produtoId > 0 ? $produtoId : 0,
            'temp_token' => $produtoId > 0 ? null : $tempToken,
            'arquivo' => $arquivoRel,
            'principal' => $principal,
            'ordem' => $existentes + 1,
        ]);

        return (int) $this->db->insert_id();
    }

    public function definirFotoPrincipal(int $fotoId): bool
    {
        $row = $this->db->where('id', $fotoId)->limit(1)->get('produtos_fotos')->row_array();
        if (! $row) {
            return false;
        }

        if ((int) $row['produtos_id'] > 0) {
            $this->db->where('produtos_id', (int) $row['produtos_id'])->update('produtos_fotos', ['principal' => 0]);
        } elseif (! empty($row['temp_token'])) {
            $this->db->where('produtos_id', 0)->where('temp_token', $row['temp_token'])->update('produtos_fotos', ['principal' => 0]);
        }

        $this->db->where('id', $fotoId)->update('produtos_fotos', ['principal' => 1]);

        return true;
    }

    public function excluirFotoProduto(int $fotoId): bool
    {
        $row = $this->db->where('id', $fotoId)->limit(1)->get('produtos_fotos')->row_array();
        if (! $row) {
            return false;
        }

        $this->db->where('id', $fotoId)->delete('produtos_fotos');
        $this->removerArquivoMidia((string) ($row['arquivo'] ?? ''));

        if ((int) $row['principal'] === 1) {
            if ((int) $row['produtos_id'] > 0) {
                $next = $this->db->where('produtos_id', (int) $row['produtos_id'])->order_by('ordem', 'ASC')->order_by('id', 'ASC')->limit(1)->get('produtos_fotos')->row_array();
            } elseif (! empty($row['temp_token'])) {
                $next = $this->db->where('produtos_id', 0)->where('temp_token', $row['temp_token'])->order_by('ordem', 'ASC')->order_by('id', 'ASC')->limit(1)->get('produtos_fotos')->row_array();
            } else {
                $next = null;
            }
            if ($next) {
                $this->db->where('id', (int) $next['id'])->update('produtos_fotos', ['principal' => 1]);
            }
        }

        return true;
    }

    public function removerArquivoMidia(string $arquivoRel): void
    {
        $clean = ltrim(str_replace(['\\', '..'], ['/', ''], $arquivoRel), '/');
        if ($clean === '') {
            return;
        }
        $upRel = multilojas_asset_rel_dir('uploads');
        $allowedPrefixes = [$upRel . '/produtos/', $upRel . '/vitrine/'];
        $ok = false;
        foreach ($allowedPrefixes as $p) {
            if (strpos($clean, $p) === 0) {
                $ok = true;
                break;
            }
        }
        if (! $ok) {
            return;
        }

        $full = rtrim((string) FCPATH, "/\\") . '/' . $clean;
        if (is_file($full)) {
            @unlink($full);
        }
    }

    public function salvarImagemBase64EmDisco(string $rawBase64, string $pastaTipo = 'produtos', string $prefixo = 'prod'): array
    {
        $this->garantirDiretoriosMidia();

        if (! preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/is', trim($rawBase64), $m)) {
            return ['ok' => false, 'erro' => 'Formato de imagem inválido. Utilize PNG, JPEG ou WebP.'];
        }

        $b64 = preg_replace('/\s+/', '', $m[2]);
        $binary = base64_decode($b64, true);
        if ($binary === false || strlen($binary) < 64 || strlen($binary) > 10 * 1024 * 1024) {
            return ['ok' => false, 'erro' => 'Imagem vazia ou acima do limite permitido (10 MB).'];
        }

        $info = @getimagesizefromstring($binary);
        $allowedImgTypes = defined('IMAGETYPE_WEBP')
            ? [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP]
            : [IMAGETYPE_PNG, IMAGETYPE_JPEG];
        if (! $info || empty($info[0]) || empty($info[1]) || ! in_array((int) ($info[2] ?? 0), $allowedImgTypes, true)) {
            return ['ok' => false, 'erro' => 'O arquivo enviado não é uma imagem válida (use PNG, JPEG ou WebP).'];
        }

        $subDir = $pastaTipo === 'vitrine' ? 'vitrine' : 'produtos';
        $relDir = multilojas_asset_rel_dir('uploads') . '/' . $subDir;
        $absDir = rtrim((string) FCPATH, "/\\") . '/' . $relDir;
        $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefixo) . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4));

        if (function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($binary);
            if ($img) {
                $w = imagesx($img);
                $h = imagesy($img);
                $maxDim = $subDir === 'vitrine' ? 1600 : 1100;
                if ($w > $maxDim || $h > $maxDim) {
                    $ratio = min($maxDim / max(1, $w), $maxDim / max(1, $h));
                    $nw = max(1, (int) round($w * $ratio));
                    $nh = max(1, (int) round($h * $ratio));
                } else {
                    $nw = $w;
                    $nh = $h;
                }

                $canvas = imagecreatetruecolor($nw, $nh);
                // Garante fundo branco sólido para transparências
                $white = imagecolorallocate($canvas, 255, 255, 255);
                imagefill($canvas, 0, 0, $white);
                imagealphablending($canvas, true);
                imagecopyresampled($canvas, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($img);

                if (function_exists('imagewebp')) {
                    $fileName = $baseName . '.webp';
                    $saved = @imagewebp($canvas, $absDir . '/' . $fileName, 88);
                } else {
                    $fileName = $baseName . '.jpg';
                    $saved = @imagejpeg($canvas, $absDir . '/' . $fileName, 88);
                }
                imagedestroy($canvas);

                if ($saved && is_file($absDir . '/' . $fileName)) {
                    $relPath = $relDir . '/' . $fileName;

                    return ['ok' => true, 'arquivo' => $relPath, 'url' => base_url($relPath)];
                }
            }
        }

        // Fallback direto se GD não disponível (extensão derivada do tipo real detectado)
        $extMap = [
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_JPEG => 'jpg',
        ];
        if (defined('IMAGETYPE_WEBP')) {
            $extMap[IMAGETYPE_WEBP] = 'webp';
        }
        $ext = $extMap[(int) ($info[2] ?? 0)] ?? 'jpg';
        $fileName = $baseName . '.' . $ext;
        if (@file_put_contents($absDir . '/' . $fileName, $binary) === false) {
            return ['ok' => false, 'erro' => 'Sem permissão de escrita em ' . $relDir . '.'];
        }

        $relPath = $relDir . '/' . $fileName;

        return ['ok' => true, 'arquivo' => $relPath, 'url' => base_url($relPath)];
    }

    // ==================== BANNERS ====================

    public function getBanners(bool $somenteAtivos = false): array
    {
        if (! $this->db->table_exists('vitrine_banners')) {
            return [];
        }
        if ($somenteAtivos) {
            $this->db->where('ativo', 1);
        }
        $rows = $this->db->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('vitrine_banners')->result_array();
        foreach ($rows as &$r) {
            $r['imagem_url'] = ! empty($r['imagem']) ? self::urlMidia($r['imagem']) : '';
        }

        return $rows;
    }

    public function salvarBanner(array $data, int $id = 0): int
    {
        $payload = [
            'titulo' => mb_substr(trim((string) ($data['titulo'] ?? '')), 0, 160),
            'subtitulo' => mb_substr(trim((string) ($data['subtitulo'] ?? '')), 0, 255),
            'texto_botao' => mb_substr(trim((string) ($data['texto_botao'] ?? 'Ver Catálogo')), 0, 60),
            'link_botao' => mb_substr(trim((string) ($data['link_botao'] ?? '#catalogo')), 0, 255),
            'cor_fundo' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($data['cor_fundo'] ?? '')) ? $data['cor_fundo'] : '#0f172a',
            'cor_destaque' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($data['cor_destaque'] ?? '')) ? $data['cor_destaque'] : '#0f766e',
            'ativo' => ! empty($data['ativo']) ? 1 : 0,
            'ordem' => (int) ($data['ordem'] ?? 0),
        ];

        if (array_key_exists('imagem', $data)) {
            $payload['imagem'] = $data['imagem'] !== '' ? $data['imagem'] : null;
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('vitrine_banners', $payload);

            return $id;
        }

        $this->db->insert('vitrine_banners', $payload);

        return (int) $this->db->insert_id();
    }

    public function excluirBanner(int $id): bool
    {
        $row = $this->db->where('id', $id)->limit(1)->get('vitrine_banners')->row_array();
        if (! $row) {
            return false;
        }
        $this->db->where('id', $id)->delete('vitrine_banners');
        if (! empty($row['imagem'])) {
            $this->removerArquivoMidia((string) $row['imagem']);
        }

        return true;
    }

    // ==================== CATÁLOGO ADMIN E PÚBLICO ====================

    private function hidratarProduto($p, array $cfg, array $fotosMap, array $varsMap): array
    {
        $id = (int) $p->idProdutos;
        $fotos = $fotosMap[$id] ?? [];
        $vars = $varsMap[$id] ?? [];
        $temVars = ! empty($p->tem_variacoes) && ! empty($vars);

        $precoBase = (float) ($p->precoVenda ?? 0);
        $precoMinVar = null;
        $precoMaxVar = null;
        $estoqueEfetivo = (int) ($p->estoque ?? 0);
        $controlaEst = ! isset($p->controla_estoque) || (int) $p->controla_estoque === 1;

        if ($temVars) {
            $estoqueEfetivo = 0;
            $algumSempreEmEstoque = false;
            $precoMinVarDisp = null;
            $precoMaxVarDisp = null;
            foreach ($vars as &$v) {
                $vp = (float) ($v['precoVenda'] ?? 0);
                if ($vp > 0) {
                    $precoMinVar = $precoMinVar === null ? $vp : min($precoMinVar, $vp);
                    $precoMaxVar = $precoMaxVar === null ? $vp : max($precoMaxVar, $vp);
                }
                $vAtivo = ! isset($v['ativo']) || (int) $v['ativo'] === 1;
                $vCtrl = ! isset($v['controla_estoque']) || (int) $v['controla_estoque'] === 1;
                $vQtd = (int) ($v['estoque'] ?? 0);
                $vDisp = $vAtivo && (! $vCtrl || $vQtd > 0);
                $v['disponivel'] = $vDisp;
                if ($vDisp) {
                    if (! $vCtrl) {
                        $algumSempreEmEstoque = true;
                    } else {
                        $estoqueEfetivo += max(0, $vQtd);
                    }
                    if ($vp > 0) {
                        $precoMinVarDisp = $precoMinVarDisp === null ? $vp : min($precoMinVarDisp, $vp);
                        $precoMaxVarDisp = $precoMaxVarDisp === null ? $vp : max($precoMaxVarDisp, $vp);
                    }
                }
            }
            unset($v);
            if ($precoMinVarDisp !== null) {
                $precoMinVar = $precoMinVarDisp;
                $precoMaxVar = $precoMaxVarDisp;
            }
            if ($algumSempreEmEstoque) {
                $controlaEst = false;
            }
        }

        $vitPreco = isset($p->vitrine_preco) && $p->vitrine_preco !== null && (float) $p->vitrine_preco > 0
            ? (float) $p->vitrine_preco
            : null;
        $precoEfetivo = $vitPreco ?? ($temVars && $precoMinVar !== null ? $precoMinVar : $precoBase);
        $precoAntigo = (isset($p->vitrine_preco_antigo) && (float) $p->vitrine_preco_antigo > $precoEfetivo)
            ? (float) $p->vitrine_preco_antigo
            : null;
        $descontoPct = ($precoAntigo && $precoEfetivo > 0)
            ? (int) round((1 - ($precoEfetivo / $precoAntigo)) * 100)
            : 0;

        $capa = ! empty($fotos) ? $fotos[0]['url'] : '';
        $disponivel = ! $controlaEst || $estoqueEfetivo > 0;
        $sobConsulta = ! empty($p->vitrine_sob_consulta);

        return [
            'tipo' => 'produto',
            'id' => $id,
            'codigo' => trim((string) ($p->codDeBarra ?? '')),
            'nome' => html_entity_decode((string) ($p->descricao ?? ''), ENT_QUOTES, 'UTF-8'),
            'descricao_detalhada' => html_entity_decode((string) ($p->descricao_detalhada ?? ''), ENT_QUOTES, 'UTF-8'),
            'categoria' => trim((string) ($p->categoria ?? '')),
            'unidade' => trim((string) ($p->unidade ?? 'UN')),
            'ativo' => isset($p->ativo) ? (int) $p->ativo : 1,
            'vitrine_ativo' => isset($p->vitrine_ativo) ? (int) $p->vitrine_ativo : 1,
            'vitrine_destaque' => ! empty($p->vitrine_destaque) ? 1 : 0,
            'vitrine_sob_consulta' => $sobConsulta ? 1 : 0,
            'preco_padrao' => $precoBase,
            'vitrine_preco' => $vitPreco,
            'preco_efetivo' => $precoEfetivo,
            'preco_min_var' => $precoMinVar,
            'preco_max_var' => $precoMaxVar,
            'preco_antigo' => $precoAntigo,
            'desconto_pct' => $descontoPct,
            'tem_variacoes' => $temVars ? 1 : 0,
            'variacoes' => $vars,
            'controla_estoque' => $controlaEst ? 1 : 0,
            'estoque' => $estoqueEfetivo,
            'disponivel' => $disponivel,
            'foto_capa' => $capa,
            'fotos' => $fotos,
            'qtd_fotos' => count($fotos),
            'url' => $this->urlProduto($id, (string) ($p->descricao ?? ''), $cfg),
        ];
    }

    private function carregarFotosEVarsMapa(array $ids): array
    {
        $fotosMap = [];
        $varsMap = [];
        if (empty($ids)) {
            return [$fotosMap, $varsMap];
        }

        if ($this->db->table_exists('produtos_fotos')) {
            $fotosRows = $this->db
                ->where_in('produtos_id', $ids)
                ->order_by('principal', 'DESC')
                ->order_by('ordem', 'ASC')
                ->order_by('id', 'ASC')
                ->get('produtos_fotos')
                ->result_array();
            foreach ($fotosRows as $fr) {
                $fr['url'] = self::urlMidia($fr['arquivo']);
                $fotosMap[(int) $fr['produtos_id']][] = $fr;
            }
        }

        if ($this->db->table_exists('produtos_variacoes')) {
            $varsRows = $this->db
                ->where_in('produtos_id', $ids)
                ->order_by('ordem', 'ASC')
                ->order_by('id', 'ASC')
                ->get('produtos_variacoes')
                ->result_array();
            foreach ($varsRows as $vr) {
                $vr['imagem_url'] = ! empty($vr['imagem']) ? self::urlMidia((string) $vr['imagem']) : '';
                $varsMap[(int) $vr['produtos_id']][] = $vr;
            }
        }

        return [$fotosMap, $varsMap];
    }

    public function getKpisAdmin(): array
    {
        $prodTotal = $this->db->table_exists('produtos') ? (int) $this->db->count_all('produtos') : 0;
        $prodPub = $this->db->table_exists('produtos')
            ? (int) $this->db->where('ativo', 1)->where('vitrine_ativo', 1)->count_all_results('produtos')
            : 0;
        $prodComFoto = 0;
        if ($this->db->table_exists('produtos_fotos')) {
            $r = $this->db->query("SELECT COUNT(DISTINCT produtos_id) AS c FROM produtos_fotos WHERE produtos_id > 0")->row();
            $prodComFoto = $r ? (int) $r->c : 0;
        }
        $servTotal = $this->db->table_exists('servicos') ? (int) $this->db->count_all('servicos') : 0;
        $servPub = $this->db->table_exists('servicos')
            ? (int) $this->db->where('vitrine_ativo', 1)->count_all_results('servicos')
            : 0;
        $bannersAtivos = $this->db->table_exists('vitrine_banners')
            ? (int) $this->db->where('ativo', 1)->count_all_results('vitrine_banners')
            : 0;
        $paginasTotal = $this->db->table_exists('vitrine_paginas')
            ? (int) $this->db->count_all('vitrine_paginas')
            : 0;
        $paginasAtivas = $this->db->table_exists('vitrine_paginas')
            ? (int) $this->db->where('ativo', 1)->count_all_results('vitrine_paginas')
            : 0;
        $menusAtivos = $this->db->table_exists('vitrine_menus')
            ? (int) $this->db->where('ativo', 1)->count_all_results('vitrine_menus')
            : 0;
        $blocosTotal = $this->db->table_exists('vitrine_blocos')
            ? (int) $this->db->count_all('vitrine_blocos')
            : 0;
        $blocosAtivos = $this->db->table_exists('vitrine_blocos')
            ? (int) $this->db->where('ativo', 1)->count_all_results('vitrine_blocos')
            : 0;

        return [
            'produtos_publicados' => $prodPub,
            'produtos_total' => $prodTotal,
            'produtos_com_foto' => $prodComFoto,
            'servicos_publicados' => $servPub,
            'servicos_total' => $servTotal,
            'banners_ativos' => $bannersAtivos,
            'paginas_ativas' => $paginasAtivas,
            'paginas_total' => $paginasTotal,
            'menus_ativos' => $menusAtivos,
            'blocos_ativos' => $blocosAtivos,
            'blocos_total' => $blocosTotal,
        ];
    }

    public function listarProdutosAdmin(array $filtros = [], int $limit = 0, int $offset = 0, ?int &$totalMatching = null): array
    {
        $cfg = $this->getConfig();
        $aplicar = function () use ($filtros) {
            $this->db->from('produtos p');
            if (! empty($filtros['q'])) {
                $q = trim((string) $filtros['q']);
                $this->db->group_start()
                    ->like('p.descricao', $q)
                    ->or_like('p.codDeBarra', $q)
                    ->or_like('p.categoria', $q)
                    ->group_end();
            }
            if (! empty($filtros['categoria'])) {
                $this->db->where('p.categoria', trim((string) $filtros['categoria']));
            }
            $pf = (string) ($filtros['pfilter'] ?? 'todos');
            if ($pf === 'publicados') {
                $this->db->where('p.ativo', 1)->where('p.vitrine_ativo', 1);
            } elseif ($pf === 'ocultos') {
                $this->db->group_start()->where('p.ativo', 0)->or_where('p.vitrine_ativo', 0)->group_end();
            } elseif ($pf === 'destaques') {
                $this->db->where('p.vitrine_destaque', 1);
            } elseif ($pf === 'sem_foto') {
                $this->db->where('NOT EXISTS (SELECT 1 FROM produtos_fotos pf WHERE pf.produtos_id = p.idProdutos)', null, false);
            }
        };

        $aplicar();
        $totalMatching = (int) $this->db->count_all_results();

        $aplicar();
        $this->db->select('p.*');
        $this->db->order_by('p.vitrine_destaque', 'DESC')->order_by('p.idProdutos', 'DESC');
        if ($limit > 0) {
            $this->db->limit($limit, max(0, $offset));
        }
        $rows = $this->db->get()->result();

        $ids = array_map(static function ($r) {
            return (int) $r->idProdutos;
        }, $rows);
        [$fotosMap, $varsMap] = $this->carregarFotosEVarsMapa($ids);

        $out = [];
        foreach ($rows as $p) {
            $out[] = $this->hidratarProduto($p, $cfg, $fotosMap, $varsMap);
        }

        return $out;
    }

    public function listarProdutosVitrine(array $filtros = [], ?array $cfg = null): array
    {
        $cfg = $cfg ?? $this->getConfig();
        $this->db->from('produtos')->where('ativo', 1)->where('vitrine_ativo', 1);

        if (! empty($filtros['q'])) {
            $q = trim((string) $filtros['q']);
            $this->db->group_start()
                ->like('descricao', $q)
                ->or_like('descricao_detalhada', $q)
                ->or_like('categoria', $q)
                ->or_like('codDeBarra', $q)
                ->group_end();
        }
        if (! empty($filtros['categoria'])) {
            $this->db->where('categoria', trim((string) $filtros['categoria']));
        }
        if (! empty($filtros['destaque'])) {
            $this->db->where('vitrine_destaque', 1);
        }

        $ordem = $filtros['ordem'] ?? 'destaque';
        if ($ordem === 'menor_preco') {
            $this->db->order_by('COALESCE(NULLIF(vitrine_preco, 0), precoVenda)', 'ASC', false);
        } elseif ($ordem === 'maior_preco') {
            $this->db->order_by('COALESCE(NULLIF(vitrine_preco, 0), precoVenda)', 'DESC', false);
        } elseif ($ordem === 'az') {
            $this->db->order_by('descricao', 'ASC');
        } else {
            $this->db->order_by('vitrine_destaque', 'DESC')->order_by('vitrine_ordem', 'ASC')->order_by('idProdutos', 'DESC');
        }

        $rows = $this->db->get()->result();
        $ids = array_map(static function ($r) {
            return (int) $r->idProdutos;
        }, $rows);
        [$fotosMap, $varsMap] = $this->carregarFotosEVarsMapa($ids);

        $somenteFoto = ! empty($cfg['apenas_com_foto']);
        $somenteEstoque = ! empty($cfg['apenas_com_estoque']) || ! empty($filtros['somente_estoque']);
        $precoMin = isset($filtros['preco_min']) && $filtros['preco_min'] !== null && (float) $filtros['preco_min'] > 0
            ? (float) $filtros['preco_min']
            : null;
        $precoMax = isset($filtros['preco_max']) && $filtros['preco_max'] !== null && (float) $filtros['preco_max'] > 0
            ? (float) $filtros['preco_max']
            : null;
        $out = [];

        foreach ($rows as $p) {
            $item = $this->hidratarProduto($p, $cfg, $fotosMap, $varsMap);
            if ($somenteFoto && $item['foto_capa'] === '') {
                continue;
            }
            if ($somenteEstoque && ! $item['disponivel']) {
                continue;
            }
            if ($precoMin !== null || $precoMax !== null) {
                if (! empty($item['vitrine_sob_consulta'])) {
                    continue;
                }
                if ($precoMin !== null && $item['preco_efetivo'] < $precoMin) {
                    continue;
                }
                if ($precoMax !== null && $item['preco_efetivo'] > $precoMax) {
                    continue;
                }
            }
            $out[] = $item;
        }

        return $out;
    }

    /**
     * Paginação otimizada da vitrine pública: evita carregar fotos/variações de todos os 400+ produtos
     * quando apenas a fatia da página atual será renderizada.
     */
    public function listarProdutosVitrinePaginado(array $filtros, int $page, int $perPage, ?array $cfg = null): array
    {
        $cfg = $cfg ?? $this->getConfig();
        $perPage = max(4, min(60, $perPage));
        $page = max(1, $page);

        $somenteFoto = ! empty($cfg['apenas_com_foto']);
        $somenteEstoque = ! empty($cfg['apenas_com_estoque']) || ! empty($filtros['somente_estoque']);
        $precoMin = isset($filtros['preco_min']) && $filtros['preco_min'] !== null && (float) $filtros['preco_min'] > 0
            ? (float) $filtros['preco_min']
            : null;
        $precoMax = isset($filtros['preco_max']) && $filtros['preco_max'] !== null && (float) $filtros['preco_max'] > 0
            ? (float) $filtros['preco_max']
            : null;
        $needsMemFilter = $somenteEstoque || $precoMin !== null || $precoMax !== null;

        $applyBaseFilters = function () use ($filtros, $somenteFoto) {
            $this->db->from('produtos')->where('ativo', 1)->where('vitrine_ativo', 1);
            if (! empty($filtros['q'])) {
                $q = trim((string) $filtros['q']);
                $this->db->group_start()
                    ->like('descricao', $q)
                    ->or_like('descricao_detalhada', $q)
                    ->or_like('categoria', $q)
                    ->or_like('codDeBarra', $q)
                    ->group_end();
            }
            if (! empty($filtros['categoria'])) {
                $this->db->where('categoria', trim((string) $filtros['categoria']));
            }
            if (! empty($filtros['destaque'])) {
                $this->db->where('vitrine_destaque', 1);
            }
            if ($somenteFoto && $this->db->table_exists('produtos_fotos')) {
                $this->db->where('EXISTS (SELECT 1 FROM produtos_fotos pf WHERE pf.produtos_id = produtos.idProdutos)', null, false);
            }
        };

        $applyOrder = function () use ($filtros) {
            $ordem = $filtros['ordem'] ?? 'destaque';
            if ($ordem === 'menor_preco') {
                $this->db->order_by('COALESCE(NULLIF(vitrine_preco, 0), precoVenda)', 'ASC', false);
            } elseif ($ordem === 'maior_preco') {
                $this->db->order_by('COALESCE(NULLIF(vitrine_preco, 0), precoVenda)', 'DESC', false);
            } elseif ($ordem === 'az') {
                $this->db->order_by('descricao', 'ASC');
            } else {
                $this->db->order_by('vitrine_destaque', 'DESC')->order_by('vitrine_ordem', 'ASC')->order_by('idProdutos', 'DESC');
            }
        };

        // Caminho rápido SQL puro: COUNT + LIMIT/OFFSET direto no banco
        if (! $needsMemFilter) {
            $applyBaseFilters();
            $total = (int) $this->db->count_all_results();
            $totalPages = max(1, (int) ceil($total / $perPage));
            $page = max(1, min($page, $totalPages));
            $offset = ($page - 1) * $perPage;

            if ($total === 0) {
                return [
                    'items' => [],
                    'total' => 0,
                    'page' => 1,
                    'per_page' => $perPage,
                    'total_pages' => 1,
                ];
            }

            $applyBaseFilters();
            $applyOrder();
            $rows = $this->db->limit($perPage, $offset)->get()->result();
            $pageIds = array_map(static function ($r) {
                return (int) $r->idProdutos;
            }, $rows);
            [$fotosMap, $varsMap] = $this->carregarFotosEVarsMapa($pageIds);
            $items = [];
            foreach ($rows as $p) {
                $items[] = $this->hidratarProduto($p, $cfg, $fotosMap, $varsMap);
            }

            return [
                'items' => $items,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
            ];
        }

        // Caminho com filtro dependente de variação/estoque/faixa de preço:
        // consulta colunas leves primeiro e hidrata fotos/URLs somente para a página atual!
        $this->db->select('idProdutos, precoVenda, vitrine_preco, vitrine_sob_consulta, controla_estoque, estoque, tem_variacoes');
        $applyBaseFilters();
        $applyOrder();
        $lightRows = $this->db->get()->result();
        $allIds = array_map(static function ($r) {
            return (int) $r->idProdutos;
        }, $lightRows);

        $varsResumo = [];
        if (! empty($allIds) && $this->db->table_exists('produtos_variacoes')) {
            $hasAtivoCol = in_array('ativo', $this->db->list_fields('produtos_variacoes'), true);
            $selCols = 'produtos_id, precoVenda, controla_estoque, estoque' . ($hasAtivoCol ? ', ativo' : '');
            $vrAll = $this->db->select($selCols)->where_in('produtos_id', $allIds)->get('produtos_variacoes')->result_array();
            foreach ($vrAll as $vr) {
                $varsResumo[(int) $vr['produtos_id']][] = $vr;
            }
        }

        $matchedIds = [];
        foreach ($lightRows as $r) {
            $pid = (int) $r->idProdutos;
            $temVars = ! empty($r->tem_variacoes) && ! empty($varsResumo[$pid]);
            $ctrlEst = ! isset($r->controla_estoque) || (int) $r->controla_estoque === 1;
            $estEf = (int) ($r->estoque ?? 0);
            $precoMinVar = null;
            $precoMinVarDisp = null;

            if ($temVars) {
                $estEf = 0;
                $algumLivre = false;
                foreach ($varsResumo[$pid] as $vr) {
                    $vp = (float) ($vr['precoVenda'] ?? 0);
                    if ($vp > 0) {
                        $precoMinVar = $precoMinVar === null ? $vp : min($precoMinVar, $vp);
                    }
                    $vAtivo = ! isset($vr['ativo']) || (int) $vr['ativo'] === 1;
                    $vCtrl = ! isset($vr['controla_estoque']) || (int) $vr['controla_estoque'] === 1;
                    $vQtd = (int) ($vr['estoque'] ?? 0);
                    if ($vAtivo && (! $vCtrl || $vQtd > 0)) {
                        if (! $vCtrl) {
                            $algumLivre = true;
                        } else {
                            $estEf += max(0, $vQtd);
                        }
                        if ($vp > 0) {
                            $precoMinVarDisp = $precoMinVarDisp === null ? $vp : min($precoMinVarDisp, $vp);
                        }
                    }
                }
                if ($precoMinVarDisp !== null) {
                    $precoMinVar = $precoMinVarDisp;
                }
                if ($algumLivre) {
                    $ctrlEst = false;
                }
            }

            $disp = ! $ctrlEst || $estEf > 0;
            if ($somenteEstoque && ! $disp) {
                continue;
            }
            if ($precoMin !== null || $precoMax !== null) {
                if (! empty($r->vitrine_sob_consulta)) {
                    continue;
                }
                $vitPreco = isset($r->vitrine_preco) && $r->vitrine_preco !== null && (float) $r->vitrine_preco > 0
                    ? (float) $r->vitrine_preco
                    : null;
                $precoEf = $vitPreco ?? ($temVars && $precoMinVar !== null ? $precoMinVar : (float) ($r->precoVenda ?? 0));
                if ($precoMin !== null && $precoEf < $precoMin) {
                    continue;
                }
                if ($precoMax !== null && $precoEf > $precoMax) {
                    continue;
                }
            }
            $matchedIds[] = $pid;
        }

        $total = count($matchedIds);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $pageIds = array_slice($matchedIds, ($page - 1) * $perPage, $perPage);

        if (empty($pageIds)) {
            return [
                'items' => [],
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
            ];
        }

        $rows = $this->db->where_in('idProdutos', $pageIds)->get('produtos')->result();
        $rowById = [];
        foreach ($rows as $row) {
            $rowById[(int) $row->idProdutos] = $row;
        }
        [$fotosMap, $varsMap] = $this->carregarFotosEVarsMapa($pageIds);
        $items = [];
        foreach ($pageIds as $pid) {
            if (isset($rowById[$pid])) {
                $items[] = $this->hidratarProduto($rowById[$pid], $cfg, $fotosMap, $varsMap);
            }
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public function getProdutoVitrine(int $id, bool $apenasPublicado = true, ?array $cfg = null): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $cfg = $cfg ?? $this->getConfig();
        $this->db->from('produtos')->where('idProdutos', $id);
        if ($apenasPublicado) {
            $this->db->where('ativo', 1)->where('vitrine_ativo', 1);
        }
        $row = $this->db->limit(1)->get()->row();
        if (! $row) {
            return null;
        }

        [$fotosMap, $varsMap] = $this->carregarFotosEVarsMapa([$id]);

        return $this->hidratarProduto($row, $cfg, $fotosMap, $varsMap);
    }

    public function listarServicosVitrine(array $filtros = [], ?array $cfg = null, bool $apenasPublicados = true): array
    {
        $cfg = $cfg ?? $this->getConfig();
        if (! $this->db->table_exists('servicos')) {
            return [];
        }

        $this->db->from('servicos');
        if ($apenasPublicados) {
            $this->db->where('vitrine_ativo', 1);
        }
        if (! empty($filtros['q'])) {
            $q = trim((string) $filtros['q']);
            $this->db->group_start()
                ->like('nome', $q)
                ->or_like('descricao', $q)
                ->or_like('vitrine_categoria', $q)
                ->group_end();
        }
        if (! empty($filtros['categoria'])) {
            $this->db->where('vitrine_categoria', trim((string) $filtros['categoria']));
        }
        if (! empty($filtros['destaque'])) {
            $this->db->where('vitrine_destaque', 1);
        }

        $this->db->order_by('vitrine_destaque', 'DESC')->order_by('vitrine_ordem', 'ASC')->order_by('idServicos', 'DESC');
        $rows = $this->db->get()->result();
        $somenteFoto = $apenasPublicados && ! empty($cfg['apenas_com_foto']);
        $precoMin = ($apenasPublicados && isset($filtros['preco_min']) && $filtros['preco_min'] !== null && (float) $filtros['preco_min'] > 0)
            ? (float) $filtros['preco_min']
            : null;
        $precoMax = ($apenasPublicados && isset($filtros['preco_max']) && $filtros['preco_max'] !== null && (float) $filtros['preco_max'] > 0)
            ? (float) $filtros['preco_max']
            : null;
        $out = [];

        foreach ($rows as $s) {
            $id = (int) $s->idServicos;
            $precoPadrao = (float) ($s->preco ?? 0);
            $vitPreco = isset($s->vitrine_preco) && $s->vitrine_preco !== null && (float) $s->vitrine_preco > 0 ? (float) $s->vitrine_preco : null;
            $precoEfetivo = $vitPreco ?? $precoPadrao;
            $precoAntigo = isset($s->vitrine_preco_antigo) && (float) $s->vitrine_preco_antigo > $precoEfetivo ? (float) $s->vitrine_preco_antigo : null;
            $imgUrl = ! empty($s->vitrine_imagem) ? self::urlMidia((string) $s->vitrine_imagem) : '';
            $sobConsulta = ! empty($s->vitrine_sob_consulta) ? 1 : 0;

            if ($somenteFoto && $imgUrl === '') {
                continue;
            }
            if ($precoMin !== null || $precoMax !== null) {
                if ($sobConsulta === 1) {
                    continue;
                }
                if ($precoMin !== null && $precoEfetivo < $precoMin) {
                    continue;
                }
                if ($precoMax !== null && $precoEfetivo > $precoMax) {
                    continue;
                }
            }

            $out[] = [
                'tipo' => 'servico',
                'id' => $id,
                'nome' => html_entity_decode((string) ($s->nome ?? ''), ENT_QUOTES, 'UTF-8'),
                'descricao' => html_entity_decode((string) ($s->descricao ?? ''), ENT_QUOTES, 'UTF-8'),
                'categoria' => trim((string) ($s->vitrine_categoria ?? '')),
                'prazo' => trim((string) ($s->vitrine_prazo ?? '')),
                'vitrine_ativo' => isset($s->vitrine_ativo) ? (int) $s->vitrine_ativo : 1,
                'vitrine_destaque' => ! empty($s->vitrine_destaque) ? 1 : 0,
                'vitrine_sob_consulta' => $sobConsulta,
                'preco_padrao' => $precoPadrao,
                'vitrine_preco' => $vitPreco,
                'preco_efetivo' => $precoEfetivo,
                'preco_antigo' => $precoAntigo,
                'desconto_pct' => ($precoAntigo && $precoEfetivo > 0) ? (int) round((1 - ($precoEfetivo / $precoAntigo)) * 100) : 0,
                'foto_capa' => $imgUrl,
                'imagem_rel' => trim((string) ($s->vitrine_imagem ?? '')),
                'url' => $this->urlServico($id, (string) ($s->nome ?? ''), $cfg),
            ];
        }

        return $out;
    }

    /**
     * Paginação de serviços publicados na vitrine (usada na Home e na página dedicada /loja/servicos).
     */
    public function listarServicosVitrinePaginado(array $filtros, int $page, int $perPage, ?array $cfg = null): array
    {
        $cfg = $cfg ?? $this->getConfig();
        $perPage = max(4, min(48, $perPage));
        $page = max(1, $page);

        $all = $this->listarServicosVitrine($filtros, $cfg, true);
        $ordem = (string) ($filtros['ordem'] ?? 'destaque');
        if ($ordem === 'menor_preco') {
            usort($all, static function ($a, $b) {
                return ((float) $a['preco_efetivo']) <=> ((float) $b['preco_efetivo']);
            });
        } elseif ($ordem === 'maior_preco') {
            usort($all, static function ($a, $b) {
                return ((float) $b['preco_efetivo']) <=> ((float) $a['preco_efetivo']);
            });
        } elseif ($ordem === 'az') {
            usort($all, static function ($a, $b) {
                return strcasecmp((string) $a['nome'], (string) $b['nome']);
            });
        }

        $total = count($all);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;
        $items = array_slice($all, $offset, $perPage);
        $itemInicio = $total > 0 ? $offset + 1 : 0;
        $itemFim = $total > 0 ? min($total, $offset + count($items)) : 0;

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'item_inicio' => $itemInicio,
            'item_fim' => $itemFim,
        ];
    }

    public function getServicoVitrine(int $id, bool $apenasPublicado = true, ?array $cfg = null): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $cfg = $cfg ?? $this->getConfig();
        $all = $this->listarServicosVitrine([], $cfg, $apenasPublicado);
        foreach ($all as $item) {
            if ($item['id'] === $id) {
                return $item;
            }
        }

        return null;
    }

    public function getCategoriasVitrine(array $produtos, array $servicos): array
    {
        $cats = [];
        foreach ($produtos as $p) {
            if ($p['categoria'] !== '') {
                $cats[$p['categoria']] = ($cats[$p['categoria']] ?? 0) + 1;
            }
        }
        foreach ($servicos as $s) {
            if ($s['categoria'] !== '') {
                $cats[$s['categoria']] = ($cats[$s['categoria']] ?? 0) + 1;
            }
        }
        ksort($cats, SORT_LOCALE_STRING);

        return $cats;
    }

    /**
     * Consulta SQL agregada leve de categorias sem hidratar produtos, fotos nem variações.
     */
    public function getCategoriasVitrineRapido(array $cfg, array $servicos = []): array
    {
        $cats = [];
        if ($this->db->table_exists('produtos')) {
            $this->db->select('TRIM(categoria) AS cat_nome, COUNT(*) AS total', false)
                ->from('produtos')
                ->where('ativo', 1)
                ->where('vitrine_ativo', 1)
                ->where('categoria IS NOT NULL', null, false)
                ->where("TRIM(categoria) <> ''", null, false);
            if (! empty($cfg['apenas_com_foto']) && $this->db->table_exists('produtos_fotos')) {
                $this->db->where('EXISTS (SELECT 1 FROM produtos_fotos pf WHERE pf.produtos_id = produtos.idProdutos)', null, false);
            }
            if (! empty($cfg['apenas_com_estoque'])) {
                $this->db->group_start()
                    ->where('controla_estoque', 0)
                    ->or_where('estoque >', 0)
                    ->group_end();
            }
            $rows = $this->db->group_by('TRIM(categoria)', false)->get()->result_array();
            foreach ($rows as $r) {
                $c = trim((string) ($r['cat_nome'] ?? ''));
                if ($c !== '') {
                    $cats[$c] = ($cats[$c] ?? 0) + (int) ($r['total'] ?? 0);
                }
            }
        }
        foreach ($servicos as $s) {
            $c = trim((string) ($s['categoria'] ?? ''));
            if ($c !== '') {
                $cats[$c] = ($cats[$c] ?? 0) + 1;
            }
        }
        ksort($cats, SORT_LOCALE_STRING);

        return $cats;
    }

    // ==================== DIAGNÓSTICO DE HOSPEDAGEM E DOMÍNIO ====================

    public function diagnosticarHospedagem(): array
    {
        $host = vitrine_normalizar_host($_SERVER['HTTP_HOST'] ?? '');
        $serverSoftware = (string) ($_SERVER['SERVER_SOFTWARE'] ?? '');
        $docRoot = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
        $openBasedir = (string) ini_get('open_basedir');
        $hasAesCookie = isset($_COOKIE['__test']);

        $freePatterns = [
            '.free.nf' => 'InfinityFree (free.nf)',
            '.rf.gd' => 'InfinityFree (rf.gd)',
            '.epizy.com' => 'InfinityFree / Epizy',
            '.infinityfreeapp.com' => 'InfinityFree',
            '.42web.io' => 'Byet / InfinityFree (42web.io)',
            '.kesug.com' => 'InfinityFree (kesug.com)',
            '.lovestoblog.com' => 'InfinityFree (lovestoblog.com)',
            '.000webhostapp.com' => '000webhost',
            '.byethost' => 'ByetHost Gratuita',
        ];

        $providerDetectado = '';
        $isGratuita = false;
        foreach ($freePatterns as $suffix => $label) {
            if ($host !== '' && (stripos($host, $suffix) !== false || stripos($docRoot, $suffix) !== false)) {
                $isGratuita = true;
                $providerDetectado = $label;
                break;
            }
        }
        if (! $isGratuita && ($hasAesCookie || preg_match('#/home/vol\d+_\d+/#i', $docRoot))) {
            $isGratuita = true;
            $providerDetectado = 'Hospedagem Compartilhada Gratuita (iFastNet / Byet / aes.js)';
        }

        $isLocal = in_array($host, ['localhost', '127.0.0.1', ''], true);
        if ($isLocal) {
            $tipo = 'local';
            $titulo = 'Ambiente Local / Desenvolvimento';
            $resumo = 'Sistema rodando localmente (' . ($host ?: 'CLI') . '). Todas as rotas (/loja, /painel e parâmetros ?i=1) estão prontas para testes.';
        } elseif ($isGratuita) {
            $tipo = 'gratuita';
            $titulo = 'Hospedagem Gratuita Detectada (' . $providerDetectado . ')';
            $resumo = 'Você já está em uma hospedagem gratuita. Mantenha os campos de subdomínio em branco para usar tudo na mesma pasta: Vitrine em ' . ($host ?: 'seusite') . '/loja com o ERP na raiz, ou Vitrine na raiz ' . ($host ?: 'seusite') . '/ com o ERP em /painel.';
        } else {
            $tipo = 'dedicada';
            $titulo = 'Domínio Próprio / Hospedagem Padrão ou VPS';
            $resumo = 'Ambiente apto tanto para rotas na mesma pasta quanto para subdomínios dedicados (painel.' . preg_replace('/^www\./', '', $host) . ' e loja.' . preg_replace('/^www\./', '', $host) . ').';
        }

        $httpsAtivo = (! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

        $root = rtrim((string) FCPATH, "/\\");

        $upRel = multilojas_asset_rel_dir('uploads');
        return [
            'tipo' => $tipo,
            'titulo' => $titulo,
            'resumo' => $resumo,
            'host_atual' => $host,
            'ja_em_subdominio' => $host !== '' ? vitrine_host_ja_e_subdominio($host) : false,
            'urls_limpas_htaccess' => vitrine_htaccess_suporta_urls_limpas(),
            'https_ativo' => $httpsAtivo,
            'php_versao' => PHP_VERSION,
            'servidor' => $serverSoftware !== '' ? $serverSoftware : 'PHP',
            'gd_ok' => function_exists('imagecreatefromstring'),
            'webp_ok' => function_exists('imagewebp'),
            'curl_ok' => function_exists('curl_init'),
            'uploads_produtos_ok' => is_writable($root . '/' . $upRel . '/produtos'),
            'uploads_vitrine_ok' => is_writable($root . '/' . $upRel . '/vitrine'),
            'cache_rotas_ok' => is_writable($root . '/' . $upRel . '/temp'),
            'open_basedir' => $openBasedir !== '' ? 'Ativo' : 'Livre',
            'upload_max' => (string) ini_get('upload_max_filesize'),
            'memory_limit' => (string) ini_get('memory_limit'),
        ];
    }

    // ==================== PÁGINAS CUSTOMIZADAS ====================

    public function listarPaginas(bool $somenteAtivas = false): array
    {
        if (! $this->db->table_exists('vitrine_paginas')) {
            return [];
        }
        $cfg = $this->getConfig();
        $this->db->from('vitrine_paginas');
        if ($somenteAtivas) {
            $this->db->where('ativo', 1);
        }
        $rows = $this->db->order_by('ordem', 'ASC')->order_by('id', 'DESC')->get()->result_array();
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['ativo'] = (int) ($r['ativo'] ?? 0);
            $r['ordem'] = (int) ($r['ordem'] ?? 0);
            $r['url'] = $this->urlPagina((string) ($r['slug'] ?? ''), $cfg);
        }
        unset($r);

        return $rows;
    }

    public function getPaginaPorId(int $id): ?array
    {
        if ($id <= 0 || ! $this->db->table_exists('vitrine_paginas')) {
            return null;
        }
        $row = $this->db->where('id', $id)->limit(1)->get('vitrine_paginas')->row_array();
        if (! $row) {
            return null;
        }
        $cfg = $this->getConfig();
        $row['id'] = (int) $row['id'];
        $row['ativo'] = (int) ($row['ativo'] ?? 0);
        $row['ordem'] = (int) ($row['ordem'] ?? 0);
        $row['url'] = $this->urlPagina((string) ($row['slug'] ?? ''), $cfg);
        $row['codigo_completo'] = $this->combinarCodigoPagina($row);

        return $row;
    }

    public function combinarCodigoPagina(array $pg): string
    {
        $html = (string) ($pg['conteudo_html'] ?? '');
        $css = trim((string) ($pg['conteudo_css'] ?? ''));
        $js = trim((string) ($pg['conteudo_js'] ?? ''));

        $parts = [];
        if ($css !== '') {
            $parts[] = stripos($css, '<style') !== false ? $css : "<style>\n" . $css . "\n</style>";
        }
        if (trim($html) !== '') {
            $parts[] = $html;
        }
        if ($js !== '') {
            $parts[] = stripos($js, '<script') !== false ? $js : "<script>\n" . $js . "\n</script>";
        }

        return implode("\n\n", $parts);
    }

    public function getPaginaPorSlug(string $slug, bool $somenteAtiva = true): ?array
    {
        $clean = strtolower(trim($slug));
        if ($clean === '' || ! $this->db->table_exists('vitrine_paginas')) {
            return null;
        }
        $this->db->from('vitrine_paginas')->where('slug', $clean);
        if ($somenteAtiva) {
            $this->db->where('ativo', 1);
        }
        $row = $this->db->limit(1)->get()->row_array();
        if (! $row) {
            return null;
        }
        $cfg = $this->getConfig();
        $row['id'] = (int) $row['id'];
        $row['ativo'] = (int) ($row['ativo'] ?? 0);
        $row['ordem'] = (int) ($row['ordem'] ?? 0);
        $row['url'] = $this->urlPagina((string) ($row['slug'] ?? ''), $cfg);

        return $row;
    }

    public function gerarSlugUnicoPagina(string $rawSlug, string $tituloFallback, int $ignoreId = 0): string
    {
        $base = self::slugify(trim($rawSlug) !== '' ? $rawSlug : $tituloFallback);
        if ($base === 'item' && trim($tituloFallback) === '' && trim($rawSlug) === '') {
            $base = 'pagina';
        }
        $base = substr($base, 0, 100);
        $reservados = ['loja', 'p', 's', 'contato', 'pagina', 'pg', 'painel', 'buscar', 'pedido_whatsapp', 'pedido-whatsapp'];
        if (in_array($base, $reservados, true)) {
            $base .= '-info';
        }

        $candidato = $base;
        $seq = 2;
        while (true) {
            $this->db->from('vitrine_paginas')->where('slug', $candidato);
            if ($ignoreId > 0) {
                $this->db->where('id !=', $ignoreId);
            }
            if ((int) $this->db->count_all_results() === 0) {
                return $candidato;
            }
            $candidato = substr($base, 0, 95) . '-' . $seq;
            $seq++;
        }
    }

    public function salvarPagina(array $data, int $id = 0): array
    {
        $titulo = mb_substr(trim((string) ($data['titulo'] ?? '')), 0, 160);
        $slug = $this->gerarSlugUnicoPagina((string) ($data['slug'] ?? ''), $titulo, $id);
        $layoutModo = ($data['layout_modo'] ?? 'container') === 'full' ? 'full' : 'container';
        $templates = array_keys($this->catalogoTemplatesPaginas());
        $tplChave = trim((string) ($data['template_chave'] ?? 'personalizado'));
        if (! in_array($tplChave, $templates, true)) {
            $tplChave = 'personalizado';
        }

        $agora = date('Y-m-d H:i:s');
        $ogImage = $this->sanitizarDestinoMenu((string) ($data['og_image'] ?? ''));

        if (array_key_exists('conteudo_codigo', $data)) {
            $conteudoHtml = (string) $data['conteudo_codigo'];
            $conteudoCss = '';
            $conteudoJs = '';
        } else {
            $conteudoHtml = (string) ($data['conteudo_html'] ?? '');
            $conteudoCss = (string) ($data['conteudo_css'] ?? '');
            $conteudoJs = (string) ($data['conteudo_js'] ?? '');
        }

        $payload = [
            'titulo' => $titulo,
            'slug' => $slug,
            'resumo' => mb_substr(trim((string) ($data['resumo'] ?? '')), 0, 255),
            'meta_title' => mb_substr(trim((string) ($data['meta_title'] ?? '')), 0, 180),
            'meta_description' => mb_substr(trim((string) ($data['meta_description'] ?? '')), 0, 300),
            'og_image' => mb_substr($ogImage, 0, 255),
            'template_chave' => $tplChave,
            'layout_modo' => $layoutModo,
            'conteudo_html' => $conteudoHtml,
            'conteudo_css' => $conteudoCss,
            'conteudo_js' => $conteudoJs,
            'ativo' => ! empty($data['ativo']) ? 1 : 0,
            'ordem' => (int) ($data['ordem'] ?? 0),
            'atualizado_em' => $agora,
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('vitrine_paginas', $payload);
            $savedId = $id;
        } else {
            $payload['criado_em'] = $agora;
            $this->db->insert('vitrine_paginas', $payload);
            $savedId = (int) $this->db->insert_id();
        }

        return ['id' => $savedId, 'slug' => $slug];
    }

    public function togglePagina(int $id, int $ativo): bool
    {
        if ($id <= 0 || ! $this->db->table_exists('vitrine_paginas')) {
            return false;
        }

        return (bool) $this->db->where('id', $id)->update('vitrine_paginas', [
            'ativo' => $ativo ? 1 : 0,
            'atualizado_em' => date('Y-m-d H:i:s'),
        ]);
    }

    public function excluirPagina(int $id): bool
    {
        if ($id <= 0 || ! $this->db->table_exists('vitrine_paginas')) {
            return false;
        }
        if ($this->db->table_exists('vitrine_menus')) {
            $this->db->where('tipo', 'pagina')->where('pagina_id', $id)->delete('vitrine_menus');
        }

        return (bool) $this->db->where('id', $id)->delete('vitrine_paginas');
    }

    public function duplicarPagina(int $id): ?array
    {
        $orig = $this->getPaginaPorId($id);
        if (! $orig) {
            return null;
        }

        $novoTitulo = mb_substr((string) ($orig['titulo'] ?? 'Página'), 0, 150) . ' - Cópia';
        $saved = $this->salvarPagina([
            'titulo' => $novoTitulo,
            'slug' => '',
            'resumo' => (string) ($orig['resumo'] ?? ''),
            'meta_title' => (string) ($orig['meta_title'] ?? ''),
            'meta_description' => (string) ($orig['meta_description'] ?? ''),
            'og_image' => (string) ($orig['og_image'] ?? ''),
            'template_chave' => (string) ($orig['template_chave'] ?? 'personalizado'),
            'layout_modo' => (string) ($orig['layout_modo'] ?? 'container'),
            'conteudo_html' => (string) ($orig['conteudo_html'] ?? ''),
            'conteudo_css' => (string) ($orig['conteudo_css'] ?? ''),
            'conteudo_js' => (string) ($orig['conteudo_js'] ?? ''),
            'ativo' => 0,
            'ordem' => (int) ($orig['ordem'] ?? 0),
        ], 0);

        return $this->getPaginaPorId((int) $saved['id']);
    }

    public function catalogoTemplatesPaginas(?array $cfg = null): array
    {
        $cfg = $cfg ?? $this->getConfig();
        $nomeLojaRaw = (string) ($cfg['nome_loja'] ?? 'Nossa Loja');
        $nomeLoja = htmlspecialchars($nomeLojaRaw, ENT_QUOTES, 'UTF-8');
        $whatsNumClean = preg_replace('/\D+/', '', (string) ($cfg['whatsapp_numero'] ?? ''));
        if ($whatsNumClean !== '' && strlen($whatsNumClean) <= 11) {
            $whatsNumClean = '55' . $whatsNumClean;
        }
        $whatsNumJs = json_encode($whatsNumClean);
        $nomeLojaJs = json_encode($nomeLojaRaw);
        $whatsUrl = htmlspecialchars($this->montarWhatsappUrl(
            (string) ($cfg['whatsapp_numero'] ?? ''),
            'Olá! Estava lendo uma página da vitrine *' . $nomeLojaRaw . '* e gostaria de falar com a equipe.'
        ), ENT_QUOTES, 'UTF-8');
        $homeUrl = htmlspecialchars($this->urlHomeVitrine($cfg), ENT_QUOTES, 'UTF-8');

        $vars = [
            '{{NOME_LOJA}}' => $nomeLoja,
            '{{NOME_LOJA_JS}}' => $nomeLojaJs,
            '{{WHATS_URL}}' => $whatsUrl,
            '{{WHATS_NUM_JS}}' => $whatsNumJs,
            '{{HOME_URL}}' => $homeUrl,
        ];

        $tplBlank = <<<'HTML'
<style>
  .vp-blank-hero {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 18px;
    padding: 40px 28px;
    margin-bottom: 18px;
    text-align: center;
  }
  .vp-blank-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    background: rgba(15, 118, 110, 0.12);
    color: var(--vit-primary);
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 12px;
  }
  .vp-blank-hero h1 {
    margin: 0 0 10px;
    font-size: clamp(24px, 3.6vw, 36px);
    line-height: 1.15;
  }
  .vp-blank-hero p {
    margin: 0 auto;
    max-width: 600px;
    color: var(--vit-muted);
    font-size: 15px;
    line-height: 1.65;
  }
  .vp-blank-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
  }
  .vp-blank-card {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 14px;
    padding: 24px 20px;
  }
  .vp-blank-card h2 {
    margin: 0 0 8px;
    font-size: 18px;
  }
  .vp-blank-card p {
    margin: 0;
    color: var(--vit-muted);
    font-size: 14px;
    line-height: 1.6;
  }
  @media (max-width: 700px) {
    .vp-blank-hero { padding: 28px 18px; }
    .vp-blank-grid { grid-template-columns: minmax(0, 1fr); }
  }
</style>

<section class="vp-blank-hero">
  <span class="vp-blank-eyebrow"><i class="bx bx-code-alt"></i> Página Personalizada</span>
  <h1>Título da Sua Página</h1>
  <p>Edite o HTML, CSS e JavaScript neste mesmo arquivo para criar conteúdos exclusivos na vitrine da {{NOME_LOJA}}.</p>
</section>

<section class="vp-blank-grid">
  <article class="vp-blank-card">
    <h2>Bloco de Conteúdo 1</h2>
    <p>Adicione textos, listas, imagens, botões ou links diretos para produtos e serviços da sua loja.</p>
  </article>
  <article class="vp-blank-card">
    <h2>Bloco de Conteúdo 2</h2>
    <p>Use as variáveis <code>--vit-primary</code> e <code>--vit-surface</code> para manter o visual alinhado ao tema da vitrine.</p>
  </article>
</section>

<script>
  // Adicione interatividade opcional aqui (este script roda automaticamente na página).
</script>
HTML;

        $tplQuemSomos = <<<'HTML'
<style>
  .vp-qs-wrap { display: flex; flex-direction: column; gap: 18px; }
  .vp-qs-hero {
    background: linear-gradient(135deg, var(--vit-secondary) 0%, var(--vit-primary) 100%);
    color: #ffffff;
    border-radius: 20px;
    padding: 52px 28px;
    text-align: center;
    position: relative;
    overflow: hidden;
  }
  .vp-qs-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 14px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.25);
    font-size: 11.5px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    margin-bottom: 14px;
  }
  .vp-qs-hero h1 {
    margin: 0 0 12px;
    font-size: clamp(26px, 4vw, 42px);
    line-height: 1.15;
    font-weight: 800;
  }
  .vp-qs-hero p {
    margin: 0 auto 24px;
    max-width: 640px;
    font-size: 15.5px;
    line-height: 1.65;
    color: rgba(255, 255, 255, 0.92);
  }
  .vp-qs-actions {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 10px;
  }
  .vp-qs-btn-wa, .vp-qs-btn-ghost {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    height: 44px;
    padding: 0 22px;
    border-radius: 999px;
    font-size: 14px;
    font-weight: 700;
    transition: transform .15s ease, opacity .15s ease;
  }
  .vp-qs-btn-wa { background: #16a34a; color: #ffffff; box-shadow: 0 8px 20px rgba(22, 163, 74, 0.3); }
  .vp-qs-btn-ghost { background: rgba(255, 255, 255, 0.14); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.35); }
  .vp-qs-btn-wa:hover, .vp-qs-btn-ghost:hover { transform: translateY(-1px); opacity: 0.95; }

  .vp-qs-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
  }
  .vp-qs-stat {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 14px;
    padding: 20px 16px;
    text-align: center;
  }
  .vp-qs-stat strong {
    display: block;
    font-size: clamp(22px, 2.8vw, 28px);
    color: var(--vit-primary);
    line-height: 1.1;
    margin-bottom: 4px;
  }
  .vp-qs-stat span { font-size: 13px; color: var(--vit-muted); font-weight: 600; }

  .vp-qs-pillars {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
  }
  .vp-qs-card {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 16px;
    padding: 24px 20px;
  }
  .vp-qs-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: rgba(15, 118, 110, 0.12);
    color: var(--vit-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    margin-bottom: 12px;
  }
  .vp-qs-card h3 { margin: 0 0 8px; font-size: 17px; }
  .vp-qs-card p { margin: 0; font-size: 14px; color: var(--vit-muted); line-height: 1.6; }

  .vp-qs-split {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
    gap: 14px;
  }
  .vp-qs-story, .vp-qs-values {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 16px;
    padding: 26px 24px;
  }
  .vp-qs-story h2, .vp-qs-values h2 { margin: 0 0 12px; font-size: 21px; }
  .vp-qs-story p { margin: 0 0 12px; font-size: 14.5px; color: var(--vit-muted); line-height: 1.72; }
  .vp-qs-story p:last-child { margin-bottom: 0; }
  .vp-qs-checklist { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 11px; }
  .vp-qs-checklist li { display: flex; align-items: flex-start; gap: 9px; font-size: 14px; line-height: 1.45; }
  .vp-qs-checklist i { color: #16a34a; font-size: 20px; flex-shrink: 0; margin-top: 1px; }

  .vp-qs-cta {
    background: var(--vit-surface-soft);
    border: 1px solid var(--vit-border);
    border-radius: 16px;
    padding: 26px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
  }
  .vp-qs-cta h3 { margin: 0 0 4px; font-size: 19px; }
  .vp-qs-cta p { margin: 0; font-size: 14px; color: var(--vit-muted); }

  @media (max-width: 860px) {
    .vp-qs-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .vp-qs-pillars, .vp-qs-split { grid-template-columns: minmax(0, 1fr); }
    .vp-qs-hero { padding: 36px 20px; }
  }
  @media (max-width: 480px) {
    .vp-qs-actions { flex-direction: column; }
    .vp-qs-btn-wa, .vp-qs-btn-ghost { width: 100%; }
  }
</style>

<div class="vp-qs-wrap">
  <section class="vp-qs-hero">
    <span class="vp-qs-eyebrow"><i class="bx bx-store"></i> Institucional</span>
    <h1>Conheça a {{NOME_LOJA}}</h1>
    <p>Unimos qualidade comprovada, transparência em cada orçamento e atendimento próximo para entregar confiança antes, durante e depois da sua compra.</p>
    <div class="vp-qs-actions">
      <a href="{{WHATS_URL}}" target="_blank" rel="noopener" class="vp-qs-btn-wa"><i class="bx bxl-whatsapp"></i> Falar com a Equipe</a>
      <a href="{{HOME_URL}}" class="vp-qs-btn-ghost"><i class="bx bx-grid-alt"></i> Explorar Catálogo</a>
    </div>
  </section>

  <section class="vp-qs-stats">
    <div class="vp-qs-stat"><strong>+1.500</strong><span>Clientes atendidos</span></div>
    <div class="vp-qs-stat"><strong>99%</strong><span>Satisfação avaliada</span></div>
    <div class="vp-qs-stat"><strong>Garantia</strong><span>Em produtos e serviços</span></div>
    <div class="vp-qs-stat"><strong>Direto</strong><span>Atendimento no WhatsApp</span></div>
  </section>

  <section class="vp-qs-pillars">
    <article class="vp-qs-card">
      <span class="vp-qs-icon"><i class="bx bx-badge-check"></i></span>
      <h3>Qualidade Selecionada</h3>
      <p>Trabalhamos apenas com fornecedores confiáveis e itens revisados para garantir durabilidade e segurança no uso diário.</p>
    </article>
    <article class="vp-qs-card">
      <span class="vp-qs-icon"><i class="bx bx-time-five"></i></span>
      <h3>Agilidade Real</h3>
      <p>Confirmação rápida de disponibilidade, prazos realistas e acompanhamento claro em todas as etapas do seu pedido.</p>
    </article>
    <article class="vp-qs-card">
      <span class="vp-qs-icon"><i class="bx bx-headphone"></i></span>
      <h3>Suporte Pós-Venda</h3>
      <p>Nosso relacionamento não termina na entrega. Estamos sempre disponíveis para dúvidas, orientações e garantia.</p>
    </article>
  </section>

  <section class="vp-qs-split">
    <article class="vp-qs-story">
      <h2>Nossa História</h2>
      <p>A {{NOME_LOJA}} nasceu com um propósito simples: oferecer soluções confiáveis com atendimento humano, direto e sem complicação.</p>
      <p>Ao longo da nossa trajetória, construímos uma reputação sólida baseada em honestidade técnica, preço justo e cuidado genuíno com cada cliente que confia em nosso trabalho.</p>
    </article>
    <article class="vp-qs-values">
      <h2>Nossos Compromissos</h2>
      <ul class="vp-qs-checklist">
        <li><i class="bx bx-check-circle"></i><span>Transparência total em valores, prazos e condições.</span></li>
        <li><i class="bx bx-check-circle"></i><span>Produtos de procedência garantida e revisados.</span></li>
        <li><i class="bx bx-check-circle"></i><span>Atendimento consultivo antes de fechar o pedido.</span></li>
        <li><i class="bx bx-check-circle"></i><span>Respeito ao consumidor e suporte ágil na garantia.</span></li>
      </ul>
    </article>
  </section>

  <section class="vp-qs-cta">
    <div>
      <h3>Pronto para ser atendido?</h3>
      <p>Converse agora com nossa equipe e tire qualquer dúvida em poucos minutos.</p>
    </div>
    <a href="{{WHATS_URL}}" target="_blank" rel="noopener" class="vp-qs-btn-wa"><i class="bx bxl-whatsapp"></i> Chamar no WhatsApp</a>
  </section>
</div>
HTML;

        $tplGarantia = <<<'HTML'
<style>
  .vp-gp-wrap { display: flex; flex-direction: column; gap: 18px; }
  .vp-gp-head {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 18px;
    padding: 34px 26px;
  }
  .vp-gp-head h1 { margin: 0 0 8px; font-size: clamp(24px, 3.4vw, 34px); }
  .vp-gp-head p { margin: 0 0 18px; max-width: 660px; color: var(--vit-muted); font-size: 15px; line-height: 1.6; }
  .vp-gp-chips { display: flex; flex-wrap: wrap; gap: 8px; }
  .vp-gp-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 13px;
    border-radius: 999px;
    background: var(--vit-surface-soft);
    border: 1px solid var(--vit-border);
    font-size: 12.5px;
    font-weight: 700;
  }
  .vp-gp-chip i { color: var(--vit-primary); font-size: 16px; }

  .vp-gp-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
  }
  .vp-gp-card {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 16px;
    padding: 24px 22px;
  }
  .vp-gp-card-head { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
  .vp-gp-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: rgba(15, 118, 110, 0.12);
    color: var(--vit-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
  }
  .vp-gp-card h3 { margin: 0; font-size: 17px; }
  .vp-gp-card p { margin: 0 0 12px; font-size: 14px; color: var(--vit-muted); line-height: 1.6; }
  .vp-gp-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 7px; }
  .vp-gp-list li { display: flex; align-items: flex-start; gap: 7px; font-size: 13.5px; line-height: 1.45; }
  .vp-gp-list i { color: var(--vit-primary); font-size: 16px; margin-top: 2px; flex-shrink: 0; }

  .vp-gp-flow {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 16px;
    padding: 24px 22px;
  }
  .vp-gp-flow h2 { margin: 0 0 16px; font-size: 19px; }
  .vp-gp-steps {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
  }
  .vp-gp-step {
    background: var(--vit-surface-soft);
    border: 1px solid var(--vit-border);
    border-radius: 12px;
    padding: 16px;
  }
  .vp-gp-step-num {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--vit-primary);
    color: #fff;
    font-weight: 800;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 8px;
  }
  .vp-gp-step strong { display: block; font-size: 14.5px; margin-bottom: 4px; }
  .vp-gp-step span { display: block; font-size: 13px; color: var(--vit-muted); line-height: 1.5; }

  .vp-gp-cta {
    background: linear-gradient(135deg, var(--vit-secondary), var(--vit-primary));
    color: #ffffff;
    border-radius: 16px;
    padding: 24px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
  }
  .vp-gp-cta h3 { margin: 0 0 4px; font-size: 18px; }
  .vp-gp-cta p { margin: 0; font-size: 13.5px; opacity: 0.9; }
  .vp-gp-cta a {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    height: 42px;
    padding: 0 20px;
    border-radius: 999px;
    background: #16a34a;
    color: #fff;
    font-weight: 700;
    font-size: 14px;
  }

  @media (max-width: 780px) {
    .vp-gp-grid, .vp-gp-steps { grid-template-columns: minmax(0, 1fr); }
    .vp-gp-head { padding: 24px 18px; }
  }
</style>

<div class="vp-gp-wrap">
  <section class="vp-gp-head">
    <h1>Garantia e Políticas</h1>
    <p>Tudo o que você precisa saber sobre cobertura de garantia, trocas, pagamentos e entregas na {{NOME_LOJA}}, explicado de forma clara e direta.</p>
    <div class="vp-gp-chips">
      <span class="vp-gp-chip"><i class="bx bx-shield-quarter"></i> Garantia legal e contratual</span>
      <span class="vp-gp-chip"><i class="bx bx-lock-alt"></i> Compra e atendimento seguros</span>
      <span class="vp-gp-chip"><i class="bx bx-support"></i> Suporte ágil no WhatsApp</span>
    </div>
  </section>

  <section class="vp-gp-grid">
    <article class="vp-gp-card">
      <div class="vp-gp-card-head">
        <span class="vp-gp-icon"><i class="bx bx-shield-quarter"></i></span>
        <h3>Garantia de Produtos e Serviços</h3>
      </div>
      <p>Cobertura contra defeitos de fabricação ou execução técnica conforme registrado no comprovante.</p>
      <ul class="vp-gp-list">
        <li><i class="bx bx-check"></i><span>Prazo especificado na nota, recibo ou ordem de serviço.</span></li>
        <li><i class="bx bx-check"></i><span>Avaliação técnica transparente e sem taxas ocultas.</span></li>
        <li><i class="bx bx-check"></i><span>Não cobre danos por queda, líquidos ou mau uso.</span></li>
      </ul>
    </article>

    <article class="vp-gp-card">
      <div class="vp-gp-card-head">
        <span class="vp-gp-icon"><i class="bx bx-package"></i></span>
        <h3>Trocas e Devoluções</h3>
      </div>
      <p>Facilitamos trocas para garantir que você tenha exatamente o produto ideal.</p>
      <ul class="vp-gp-list">
        <li><i class="bx bx-check"></i><span>Mantenha a embalagem original e todos os acessórios.</span></li>
        <li><i class="bx bx-check"></i><span>Apresente o comprovante de compra no contato.</span></li>
        <li><i class="bx bx-check"></i><span>Troca sujeita à conferência do estado de conservação.</span></li>
      </ul>
    </article>

    <article class="vp-gp-card">
      <div class="vp-gp-card-head">
        <span class="vp-gp-icon"><i class="bx bx-credit-card"></i></span>
        <h3>Pagamentos Seguros</h3>
      </div>
      <p>Condições claras e confirmadas diretamente em nossos canais oficiais.</p>
      <ul class="vp-gp-list">
        <li><i class="bx bx-check"></i><span>Aceitamos PIX, cartões de crédito, débito e dinheiro.</span></li>
        <li><i class="bx bx-check"></i><span>Parcelamento confirmado na finalização do atendimento.</span></li>
        <li><i class="bx bx-check"></i><span>Emissão de comprovante em todos os pedidos.</span></li>
      </ul>
    </article>

    <article class="vp-gp-card">
      <div class="vp-gp-card-head">
        <span class="vp-gp-icon"><i class="bx bx-map"></i></span>
        <h3>Retirada e Entrega</h3>
      </div>
      <p>Escolha receber no seu endereço ou retirar rapidamente em nossa unidade.</p>
      <ul class="vp-gp-list">
        <li><i class="bx bx-check"></i><span>Retirada ágil após confirmação de disponibilidade.</span></li>
        <li><i class="bx bx-check"></i><span>Entrega sob consulta de prazo e taxa para sua região.</span></li>
        <li><i class="bx bx-check"></i><span>Conferência do item realizada no ato da entrega.</span></li>
      </ul>
    </article>
  </section>

  <section class="vp-gp-flow">
    <h2>Como acionar sua garantia em 3 passos</h2>
    <div class="vp-gp-steps">
      <div class="vp-gp-step">
        <span class="vp-gp-step-num">1</span>
        <strong>Envie o comprovante</strong>
        <span>Chame no WhatsApp com o número do pedido ou ordem de serviço e uma foto ou breve relato.</span>
      </div>
      <div class="vp-gp-step">
        <span class="vp-gp-step-num">2</span>
        <strong>Análise rápida</strong>
        <span>Nossa equipe verifica os dados da cobertura e informa o prazo exato de atendimento.</span>
      </div>
      <div class="vp-gp-step">
        <span class="vp-gp-step-num">3</span>
        <strong>Solução garantida</strong>
        <span>Realizamos o reparo, substituição ou orientação necessária com total transparência.</span>
      </div>
    </div>
  </section>

  <section class="vp-gp-cta">
    <div>
      <h3>Precisa acionar garantia ou tirar uma dúvida?</h3>
      <p>Fale diretamente com o suporte oficial da {{NOME_LOJA}}.</p>
    </div>
    <a href="{{WHATS_URL}}" target="_blank" rel="noopener"><i class="bx bxl-whatsapp"></i> Chamar no Suporte</a>
  </section>
</div>
HTML;

        $tplFaq = <<<'HTML'
<style>
  .vp-faq-wrap { max-width: 860px; margin: 0 auto; display: flex; flex-direction: column; gap: 16px; }
  .vp-faq-hero {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 18px;
    padding: 34px 24px 26px;
    text-align: center;
  }
  .vp-faq-hero h1 { margin: 0 0 8px; font-size: clamp(24px, 3.4vw, 34px); }
  .vp-faq-hero p { margin: 0 auto 18px; max-width: 560px; color: var(--vit-muted); font-size: 14.5px; }
  .vp-faq-search-box {
    position: relative;
    max-width: 480px;
    margin: 0 auto 14px;
  }
  .vp-faq-search-box i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--vit-muted);
    font-size: 19px;
    pointer-events: none;
  }
  #vpFaqSearch {
    width: 100%;
    height: 44px;
    border-radius: 999px;
    border: 1.5px solid var(--vit-border);
    background: var(--vit-bg);
    color: var(--vit-text);
    padding: 0 18px 0 42px;
    font-size: 14px;
    outline: none;
    transition: border-color .15s ease;
  }
  #vpFaqSearch:focus { border-color: var(--vit-primary); }
  .vp-faq-cats {
    display: flex;
    justify-content: center;
    flex-wrap: nowrap;
    overflow-x: auto;
    gap: 7px;
    padding-bottom: 4px;
    scrollbar-width: none;
  }
  .vp-faq-cats::-webkit-scrollbar { display: none; }
  .vp-faq-cat {
    flex: 0 0 auto;
    white-space: nowrap;
    height: 32px;
    padding: 0 14px;
    border-radius: 999px;
    border: 1px solid var(--vit-border);
    background: var(--vit-surface-soft);
    color: var(--vit-text);
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all .15s ease;
  }
  .vp-faq-cat.is-active {
    background: var(--vit-primary);
    border-color: var(--vit-primary);
    color: #ffffff;
  }
  .vp-faq-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--vit-muted);
    padding: 0 4px;
  }
  .vp-faq-list { display: flex; flex-direction: column; gap: 10px; }
  .vp-faq-item {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 14px;
    overflow: hidden;
    transition: border-color .15s ease;
  }
  .vp-faq-item.is-open { border-color: var(--vit-primary); }
  .vp-faq-q {
    width: 100%;
    background: transparent;
    border: none;
    color: var(--vit-text);
    font-size: 15px;
    font-weight: 700;
    text-align: left;
    padding: 16px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    cursor: pointer;
  }
  .vp-faq-q-left { display: inline-flex; align-items: center; gap: 9px; flex-wrap: wrap; }
  .vp-faq-tag {
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(15, 118, 110, 0.12);
    color: var(--vit-primary);
  }
  .vp-faq-q i {
    font-size: 20px;
    width: 24px;
    height: 24px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    transform-origin: center center;
    transition: transform .2s ease;
    flex-shrink: 0;
  }
  .vp-faq-item.is-open .vp-faq-q i { transform: rotate(180deg); color: var(--vit-primary); }
  .vp-faq-a {
    display: none;
    padding: 0 18px 16px;
    color: var(--vit-muted);
    font-size: 14px;
    line-height: 1.65;
  }
  .vp-faq-item.is-open .vp-faq-a { display: block; }
  #vpFaqEmpty {
    display: none;
    text-align: center;
    padding: 28px 18px;
    background: var(--vit-surface);
    border: 1px dashed var(--vit-border);
    border-radius: 14px;
    color: var(--vit-muted);
    font-size: 14px;
  }
  .vp-faq-cta {
    background: var(--vit-surface-soft);
    border: 1px solid var(--vit-border);
    border-radius: 16px;
    padding: 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
  }
  .vp-faq-cta strong { display: block; font-size: 16px; margin-bottom: 2px; }
  .vp-faq-cta span { font-size: 13.5px; color: var(--vit-muted); }
  .vp-faq-cta a {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 40px;
    padding: 0 18px;
    border-radius: 999px;
    background: #16a34a;
    color: #ffffff;
    font-weight: 700;
    font-size: 13.5px;
  }
  @media (max-width: 600px) {
    .vp-faq-cats { justify-content: flex-start; }
    .vp-faq-hero { padding: 24px 16px 20px; }
  }
</style>

<section class="vp-faq-wrap">
  <div class="vp-faq-hero">
    <h1>Perguntas Frequentes</h1>
    <p>Respostas rápidas sobre pedidos, pagamentos, garantia e entrega na {{NOME_LOJA}}.</p>
    <div class="vp-faq-search-box">
      <i class="bx bx-search"></i>
      <input type="search" id="vpFaqSearch" placeholder="Busque por PIX, garantia, entrega, pedido...">
    </div>
    <div class="vp-faq-cats" id="vpFaqCats">
      <button type="button" class="vp-faq-cat is-active" data-cat="todas">Todas</button>
      <button type="button" class="vp-faq-cat" data-cat="pedidos">Pedidos</button>
      <button type="button" class="vp-faq-cat" data-cat="pagamentos">Pagamentos</button>
      <button type="button" class="vp-faq-cat" data-cat="garantia">Garantia</button>
      <button type="button" class="vp-faq-cat" data-cat="entrega">Entrega</button>
    </div>
  </div>

  <div class="vp-faq-meta">
    <span id="vpFaqCount">8 perguntas encontradas</span>
  </div>

  <div class="vp-faq-list" id="vpFaqList">
    <div class="vp-faq-item is-open" data-cat="pedidos">
      <button type="button" class="vp-faq-q">
        <span class="vp-faq-q-left"><span class="vp-faq-tag">Pedidos</span><span>Como faço um pedido pela vitrine?</span></span>
        <i class="bx bx-chevron-down"></i>
      </button>
      <div class="vp-faq-a">Escolha os produtos ou serviços desejados, clique em Comprar ou adicione na Sacola e finalize enviando o resumo diretamente para o WhatsApp da {{NOME_LOJA}}. Nossa equipe confirma disponibilidade na hora.</div>
    </div>

    <div class="vp-faq-item" data-cat="pedidos">
      <button type="button" class="vp-faq-q">
        <span class="vp-faq-q-left"><span class="vp-faq-tag">Pedidos</span><span>Preciso criar conta para comprar ou pedir orçamento?</span></span>
        <i class="bx bx-chevron-down"></i>
      </button>
      <div class="vp-faq-a">Não precisa! Você pode navegar livremente pela vitrine, montar sua sacola e enviar seu pedido sem cadastro obrigatório.</div>
    </div>

    <div class="vp-faq-item" data-cat="pagamentos">
      <button type="button" class="vp-faq-q">
        <span class="vp-faq-q-left"><span class="vp-faq-tag">Pagamentos</span><span>Quais formas de pagamento vocês aceitam?</span></span>
        <i class="bx bx-chevron-down"></i>
      </button>
      <div class="vp-faq-a">Aceitamos PIX, cartão de crédito, débito e dinheiro. Consulte condições de parcelamento e descontos à vista durante o atendimento.</div>
    </div>

    <div class="vp-faq-item" data-cat="pagamentos">
      <button type="button" class="vp-faq-q">
        <span class="vp-faq-q-left"><span class="vp-faq-tag">Pagamentos</span><span>Consigo parcelar minhas compras no cartão?</span></span>
        <i class="bx bx-chevron-down"></i>
      </button>
      <div class="vp-faq-a">Sim! Informe o número de parcelas desejado ao falar conosco pelo WhatsApp que enviamos a simulação completa antes de fechar o pedido.</div>
    </div>

    <div class="vp-faq-item" data-cat="garantia">
      <button type="button" class="vp-faq-q">
        <span class="vp-faq-q-left"><span class="vp-faq-tag">Garantia</span><span>Os produtos e serviços têm garantia?</span></span>
        <i class="bx bx-chevron-down"></i>
      </button>
      <div class="vp-faq-a">Sim. Todos os produtos e serviços contam com garantia legal e suporte pós-venda da nossa equipe conforme detalhado no comprovante ou ordem de serviço.</div>
    </div>

    <div class="vp-faq-item" data-cat="garantia">
      <button type="button" class="vp-faq-q">
        <span class="vp-faq-q-left"><span class="vp-faq-tag">Garantia</span><span>Como funciona troca ou devolução?</span></span>
        <i class="bx bx-chevron-down"></i>
      </button>
      <div class="vp-faq-a">Basta guardar a embalagem original, acessórios e comprovante de compra e entrar em contato pelo WhatsApp para realizarmos a análise rápida da troca.</div>
    </div>

    <div class="vp-faq-item" data-cat="entrega">
      <button type="button" class="vp-faq-q">
        <span class="vp-faq-q-left"><span class="vp-faq-tag">Entrega</span><span>Vocês fazem entrega ou apenas retirada na loja?</span></span>
        <i class="bx bx-chevron-down"></i>
      </button>
      <div class="vp-faq-a">Oferecemos retirada expressa na loja e opções de entrega conforme sua região. Consulte prazo e taxa antes de confirmar o pedido.</div>
    </div>

    <div class="vp-faq-item" data-cat="entrega">
      <button type="button" class="vp-faq-q">
        <span class="vp-faq-q-left"><span class="vp-faq-tag">Entrega</span><span>Qual o prazo médio de atendimento para serviços?</span></span>
        <i class="bx bx-chevron-down"></i>
      </button>
      <div class="vp-faq-a">Muitos serviços são realizados no mesmo dia após aprovação do orçamento. Prazos específicos são informados logo no diagnóstico inicial.</div>
    </div>
  </div>

  <div id="vpFaqEmpty">Nenhuma pergunta encontrada para essa busca. Experimente outro termo ou fale com nossa equipe.</div>

  <div class="vp-faq-cta">
    <div>
      <strong>Ainda ficou com alguma dúvida?</strong>
      <span>Atendimento rápido e direto pelo nosso WhatsApp oficial.</span>
    </div>
    <a href="{{WHATS_URL}}" target="_blank" rel="noopener"><i class="bx bxl-whatsapp"></i> Perguntar Agora</a>
  </div>
</section>

<script>
  (function () {
    var activeCat = 'todas';
    var searchEl = document.getElementById('vpFaqSearch');
    var countEl = document.getElementById('vpFaqCount');
    var emptyEl = document.getElementById('vpFaqEmpty');
    var items = Array.prototype.slice.call(document.querySelectorAll('.vp-faq-item'));

    function filterFaq() {
      var q = searchEl ? searchEl.value.trim().toLowerCase() : '';
      var visible = 0;
      items.forEach(function (el) {
        var cat = el.getAttribute('data-cat') || 'todas';
        var catOk = activeCat === 'todas' || cat === activeCat;
        var textOk = !q || el.textContent.toLowerCase().indexOf(q) !== -1;
        var show = catOk && textOk;
        el.style.display = show ? '' : 'none';
        if (show) visible++;
      });
      if (countEl) {
        countEl.textContent = visible + (visible === 1 ? ' pergunta encontrada' : ' perguntas encontradas');
      }
      if (emptyEl) {
        emptyEl.style.display = visible === 0 ? 'block' : 'none';
      }
    }

    document.querySelectorAll('.vp-faq-q').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var item = btn.closest('.vp-faq-item');
        if (item) item.classList.toggle('is-open');
      });
    });

    document.querySelectorAll('.vp-faq-cat').forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeCat = btn.getAttribute('data-cat') || 'todas';
        document.querySelectorAll('.vp-faq-cat').forEach(function (c) {
          c.classList.toggle('is-active', c === btn);
        });
        filterFaq();
      });
    });

    if (searchEl) searchEl.addEventListener('input', filterFaq);
    filterFaq();
  })();
</script>
HTML;

        $tplAssistencia = <<<'HTML'
<style>
  .vp-as-wrap { display: flex; flex-direction: column; gap: 18px; }
  .vp-as-hero {
    background: linear-gradient(135deg, var(--vit-secondary) 0%, var(--vit-primary) 100%);
    color: #ffffff;
    border-radius: 20px;
    padding: 44px 26px;
    text-align: center;
  }
  .vp-as-hero h1 { margin: 0 0 10px; font-size: clamp(24px, 3.8vw, 38px); line-height: 1.15; }
  .vp-as-hero p { margin: 0 auto 18px; max-width: 600px; font-size: 15px; opacity: 0.92; line-height: 1.6; }
  .vp-as-badges { display: flex; justify-content: center; flex-wrap: wrap; gap: 8px; }
  .vp-as-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 13px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.28);
    font-size: 12.5px;
    font-weight: 700;
  }

  .vp-as-steps {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
  }
  .vp-as-step {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 14px;
    padding: 20px 16px;
    text-align: center;
  }
  .vp-as-step-num {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--vit-primary);
    color: #ffffff;
    font-weight: 800;
    font-size: 15px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 10px;
  }
  .vp-as-step h3 { margin: 0 0 6px; font-size: 15.5px; }
  .vp-as-step p { margin: 0; font-size: 13px; color: var(--vit-muted); line-height: 1.5; }

  .vp-as-main {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
    gap: 16px;
    align-items: start;
  }
  .vp-as-highlights { display: flex; flex-direction: column; gap: 12px; }
  .vp-as-hl {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 14px;
    padding: 18px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
  }
  .vp-as-hl-icon {
    width: 40px;
    height: 40px;
    border-radius: 11px;
    background: rgba(15, 118, 110, 0.12);
    color: var(--vit-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
    flex-shrink: 0;
  }
  .vp-as-hl h4 { margin: 0 0 4px; font-size: 15px; }
  .vp-as-hl p { margin: 0; font-size: 13.5px; color: var(--vit-muted); line-height: 1.5; }

  .vp-as-form-card {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 16px;
    padding: 24px 22px;
  }
  .vp-as-form-card h2 { margin: 0 0 4px; font-size: 20px; }
  .vp-as-form-card .vp-as-sub { margin: 0 0 16px; font-size: 13.5px; color: var(--vit-muted); }
  .vp-as-field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 12px; }
  .vp-as-field label { font-size: 12.5px; font-weight: 700; }
  .vp-as-field input, .vp-as-field textarea {
    width: 100%;
    border-radius: 10px;
    border: 1.5px solid var(--vit-border);
    background: var(--vit-bg);
    color: var(--vit-text);
    padding: 10px 12px;
    font-size: 14px;
    font-family: inherit;
    outline: none;
  }
  .vp-as-field input { height: 42px; padding: 0 12px; }
  .vp-as-field input:focus, .vp-as-field textarea:focus { border-color: var(--vit-primary); }
  .vp-as-submit {
    width: 100%;
    height: 44px;
    border-radius: 10px;
    border: none;
    background: #16a34a;
    color: #ffffff;
    font-size: 14.5px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
  }
  .vp-as-submit:hover { filter: brightness(0.95); }
  #vpOrcFeedback {
    display: none;
    margin-top: 10px;
    padding: 10px 12px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    background: rgba(15, 118, 110, 0.12);
    color: var(--vit-primary);
  }
  #vpOrcFeedback.is-err {
    background: rgba(220, 38, 38, 0.12);
    color: #dc2626;
  }

  @media (max-width: 900px) {
    .vp-as-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .vp-as-main { grid-template-columns: minmax(0, 1fr); }
  }
  @media (max-width: 480px) {
    .vp-as-steps { grid-template-columns: minmax(0, 1fr); }
    .vp-as-hero { padding: 30px 18px; }
  }
</style>

<div class="vp-as-wrap">
  <section class="vp-as-hero">
    <h1>Assistência Especializada {{NOME_LOJA}}</h1>
    <p>Diagnóstico técnico honesto, aprovação prévia antes de qualquer serviço e garantia real na entrega.</p>
    <div class="vp-as-badges">
      <span class="vp-as-badge"><i class="bx bx-search-alt"></i> Avaliação transparente</span>
      <span class="vp-as-badge"><i class="bx bx-time-five"></i> Agilidade no prazo</span>
      <span class="vp-as-badge"><i class="bx bx-shield-quarter"></i> Serviço com garantia</span>
    </div>
  </section>

  <section class="vp-as-steps">
    <div class="vp-as-step">
      <span class="vp-as-step-num">1</span>
      <h3>Contato</h3>
      <p>Envie os detalhes do seu equipamento ou serviço pelo formulário abaixo.</p>
    </div>
    <div class="vp-as-step">
      <span class="vp-as-step-num">2</span>
      <h3>Diagnóstico</h3>
      <p>Avaliamos a necessidade técnica e identificamos a melhor solução.</p>
    </div>
    <div class="vp-as-step">
      <span class="vp-as-step-num">3</span>
      <h3>Aprovação</h3>
      <p>Você recebe valor e prazo claros antes de iniciarmos a execução.</p>
    </div>
    <div class="vp-as-step">
      <span class="vp-as-step-num">4</span>
      <h3>Entrega</h3>
      <p>Execução testada, revisão final e entrega com garantia registrada.</p>
    </div>
  </section>

  <section class="vp-as-main">
    <div class="vp-as-highlights">
      <div class="vp-as-hl">
        <span class="vp-as-hl-icon"><i class="bx bx-check-shield"></i></span>
        <div>
          <h4>Peças e Procedência Confiável</h4>
          <p>Priorizamos componentes testados para garantir durabilidade e desempenho após o reparo.</p>
        </div>
      </div>
      <div class="vp-as-hl">
        <span class="vp-as-hl-icon"><i class="bx bx-message-rounded-dots"></i></span>
        <div>
          <h4>Acompanhamento Direto</h4>
          <p>Mantemos você informado pelo WhatsApp em cada etapa, sem surpresas no orçamento.</p>
        </div>
      </div>
      <div class="vp-as-hl">
        <span class="vp-as-hl-icon"><i class="bx bx-award"></i></span>
        <div>
          <h4>Compromisso com a Qualidade</h4>
          <p>Cada ordem de serviço passa por conferência final antes de retornar às suas mãos.</p>
        </div>
      </div>
    </div>

    <div class="vp-as-form-card">
      <h2>Solicitar Pré-Orçamento</h2>
      <p class="vp-as-sub">Preencha os dados para abrir a mensagem pronta no WhatsApp.</p>
      <form id="vpOrcForm" novalidate>
        <div class="vp-as-field">
          <label for="vpOrcNome">Seu nome</label>
          <input type="text" id="vpOrcNome" placeholder="Ex: Carlos Silva" required>
        </div>
        <div class="vp-as-field">
          <label for="vpOrcItem">Equipamento ou serviço</label>
          <input type="text" id="vpOrcItem" placeholder="Ex: Troca de tela, manutenção, instalação..." required>
        </div>
        <div class="vp-as-field">
          <label for="vpOrcDesc">Descreva o problema ou necessidade</label>
          <textarea id="vpOrcDesc" rows="3" placeholder="Conte brevemente o que está acontecendo..." required></textarea>
        </div>
        <button type="submit" class="vp-as-submit"><i class="bx bxl-whatsapp"></i> Enviar Pré-Orçamento</button>
        <div id="vpOrcFeedback" role="status"></div>
      </form>
    </div>
  </section>
</div>

<script>
  (function () {
    var form = document.getElementById('vpOrcForm');
    var fb = document.getElementById('vpOrcFeedback');
    var whatsNum = {{WHATS_NUM_JS}};
    var nomeLoja = {{NOME_LOJA_JS}};
    if (!form) return;

    function showFb(msg, isErr) {
      if (!fb) return;
      fb.textContent = msg;
      fb.className = isErr ? 'is-err' : '';
      fb.style.display = 'block';
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var nome = (document.getElementById('vpOrcNome').value || '').trim();
      var item = (document.getElementById('vpOrcItem').value || '').trim();
      var desc = (document.getElementById('vpOrcDesc').value || '').trim();

      if (!nome || !item || !desc) {
        showFb('Preencha nome, equipamento/serviço e a descrição para enviar.', true);
        return;
      }

      var msg = 'Olá, equipe ' + nomeLoja + '! Gostaria de solicitar um pré-orçamento:\n'
        + '• Nome: ' + nome + '\n'
        + '• Equipamento/Serviço: ' + item + '\n'
        + '• Detalhes: ' + desc;

      if (whatsNum) {
        var waUrl = 'https://wa.me/' + whatsNum + '?text=' + encodeURIComponent(msg);
        form.setAttribute('data-last-wa', waUrl);
        showFb('Mensagem pronta! Abrindo seu WhatsApp...', false);
        try { window.open(waUrl, '_blank', 'noopener'); } catch (err) {}
      } else {
        form.setAttribute('data-last-wa', '');
        showFb('Pré-orçamento registrado! Configure o WhatsApp da loja em Contato para envio direto.', false);
      }
    });
  })();
</script>
HTML;

        $tplLanding = <<<'HTML'
<style>
  .vp-lp-hero {
    background: linear-gradient(135deg, #0b1120 0%, var(--vit-secondary) 48%, var(--vit-primary) 100%);
    color: #ffffff;
    padding: 64px 20px 58px;
    text-align: center;
  }
  .vp-lp-inner { max-width: 1120px; margin: 0 auto; }
  .vp-lp-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.25);
    padding: 5px 15px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    margin-bottom: 16px;
  }
  .vp-lp-hero h1 {
    margin: 0 auto 12px;
    max-width: 780px;
    font-size: clamp(28px, 4.4vw, 48px);
    line-height: 1.12;
    font-weight: 800;
  }
  .vp-lp-hero p {
    margin: 0 auto 26px;
    max-width: 600px;
    font-size: 16px;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.9);
  }
  .vp-lp-timer {
    display: inline-flex;
    gap: 10px;
    margin-bottom: 28px;
  }
  .vp-lp-timer div {
    min-width: 74px;
    padding: 12px 14px;
    border-radius: 14px;
    background: rgba(15, 23, 42, 0.45);
    border: 1px solid rgba(255, 255, 255, 0.22);
    backdrop-filter: blur(8px);
  }
  .vp-lp-timer strong { display: block; font-size: 26px; line-height: 1.08; }
  .vp-lp-timer span { font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; opacity: 0.85; }
  .vp-lp-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; }
  .vp-lp-btn-light, .vp-lp-btn-wa {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    height: 46px;
    padding: 0 24px;
    border-radius: 999px;
    font-size: 14.5px;
    font-weight: 800;
  }
  .vp-lp-btn-light { background: #ffffff; color: #0f172a; }
  .vp-lp-btn-wa { background: #16a34a; color: #ffffff; box-shadow: 0 10px 24px rgba(22, 163, 74, 0.32); }

  .vp-lp-section { max-width: 1120px; margin: 0 auto; padding: 34px 18px 0; }
  .vp-lp-sec-title { text-align: center; margin: 0 0 22px; }
  .vp-lp-sec-title h2 { margin: 0 0 6px; font-size: clamp(22px, 3vw, 28px); }
  .vp-lp-sec-title p { margin: 0; font-size: 14.5px; color: var(--vit-muted); }

  .vp-lp-offers {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
  }
  .vp-lp-offer {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 16px;
    padding: 24px 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .vp-lp-offer.is-featured {
    border-color: var(--vit-primary);
    box-shadow: 0 10px 28px rgba(15, 118, 110, 0.14);
  }
  .vp-lp-offer-badge {
    align-self: flex-start;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(15, 118, 110, 0.12);
    color: var(--vit-primary);
  }
  .vp-lp-offer h3 { margin: 0; font-size: 18px; }
  .vp-lp-offer p { margin: 0; font-size: 13.5px; color: var(--vit-muted); line-height: 1.55; }
  .vp-lp-offer ul { list-style: none; margin: 4px 0 8px; padding: 0; display: flex; flex-direction: column; gap: 7px; font-size: 13.5px; }
  .vp-lp-offer ul li { display: flex; align-items: center; gap: 6px; }
  .vp-lp-offer ul i { color: #16a34a; font-size: 17px; flex-shrink: 0; }
  .vp-lp-offer a {
    margin-top: auto;
    height: 40px;
    border-radius: 10px;
    background: var(--vit-primary);
    color: #ffffff;
    font-weight: 700;
    font-size: 13.5px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
  }

  .vp-lp-reviews {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
  }
  .vp-lp-review {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 14px;
    padding: 20px;
  }
  .vp-lp-stars { color: #f59e0b; font-size: 16px; margin-bottom: 8px; display: flex; gap: 2px; }
  .vp-lp-review p { margin: 0 0 10px; font-size: 13.5px; color: var(--vit-muted); line-height: 1.55; font-style: italic; }
  .vp-lp-review strong { font-size: 13px; }

  .vp-lp-benefits {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    padding-bottom: 24px;
  }
  .vp-lp-benefit {
    background: var(--vit-surface);
    border: 1px solid var(--vit-border);
    border-radius: 12px;
    padding: 16px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 700;
    font-size: 13.5px;
  }
  .vp-lp-benefit i { font-size: 22px; color: var(--vit-primary); flex-shrink: 0; }

  @media (max-width: 860px) {
    .vp-lp-offers, .vp-lp-reviews, .vp-lp-benefits { grid-template-columns: minmax(0, 1fr); }
    .vp-lp-hero { padding: 44px 18px 40px; }
  }
  @media (max-width: 480px) {
    .vp-lp-actions { flex-direction: column; }
    .vp-lp-btn-light, .vp-lp-btn-wa { width: 100%; }
  }
</style>

<section class="vp-lp-hero">
  <div class="vp-lp-inner">
    <span class="vp-lp-tag"><i class="bx bx-bolt-circle"></i> Oferta por Tempo Limitado</span>
    <h1>Condições Especiais na {{NOME_LOJA}}</h1>
    <p>Aproveite condições exclusivas em produtos e serviços selecionados com atendimento prioritário pelo WhatsApp.</p>
    <div class="vp-lp-timer" id="vpPromoTimer">
      <div><strong id="vpTimerH">12</strong><span>Horas</span></div>
      <div><strong id="vpTimerM">34</strong><span>Min</span></div>
      <div><strong id="vpTimerS">50</strong><span>Seg</span></div>
    </div>
    <div class="vp-lp-actions">
      <a href="{{HOME_URL}}" class="vp-lp-btn-light"><i class="bx bx-grid-alt"></i> Explorar Catálogo</a>
      <a href="{{WHATS_URL}}" target="_blank" rel="noopener" class="vp-lp-btn-wa"><i class="bx bxl-whatsapp"></i> Garantir Agora</a>
    </div>
  </div>
</section>

<section class="vp-lp-section">
  <div class="vp-lp-sec-title">
    <h2>Destaques da Campanha</h2>
    <p>Edite os títulos, benefícios e links diretamente no código para adaptar à sua promoção.</p>
  </div>
  <div class="vp-lp-offers">
    <article class="vp-lp-offer">
      <span class="vp-lp-offer-badge">Mais Procurado</span>
      <h3>Linha Essencial</h3>
      <p>Os itens mais vendidos com disponibilidade imediata para retirada ou entrega.</p>
      <ul>
        <li><i class="bx bx-check-circle"></i><span>Desconto especial no PIX</span></li>
        <li><i class="bx bx-check-circle"></i><span>Garantia e procedência</span></li>
        <li><i class="bx bx-check-circle"></i><span>Atendimento rápido</span></li>
      </ul>
      <a href="{{WHATS_URL}}" target="_blank" rel="noopener">Consultar Condição</a>
    </article>

    <article class="vp-lp-offer is-featured">
      <span class="vp-lp-offer-badge">Melhor Custo-Benefício</span>
      <h3>Combo Completo</h3>
      <p>Combine produtos ou serviços e aproveite condições exclusivas no pacote.</p>
      <ul>
        <li><i class="bx bx-check-circle"></i><span>Condição diferenciada no combo</span></li>
        <li><i class="bx bx-check-circle"></i><span>Prioridade no atendimento</span></li>
        <li><i class="bx bx-check-circle"></i><span>Suporte pós-venda dedicado</span></li>
      </ul>
      <a href="{{WHATS_URL}}" target="_blank" rel="noopener"><i class="bx bxl-whatsapp"></i> Garantir Combo</a>
    </article>

    <article class="vp-lp-offer">
      <span class="vp-lp-offer-badge">Serviços</span>
      <h3>Atendimento Express</h3>
      <p>Diagnóstico claro e execução ágil para você não perder tempo.</p>
      <ul>
        <li><i class="bx bx-check-circle"></i><span>Orçamento transparente</span></li>
        <li><i class="bx bx-check-circle"></i><span>Revisão completa inclusa</span></li>
        <li><i class="bx bx-check-circle"></i><span>Garantia registrada</span></li>
      </ul>
      <a href="{{WHATS_URL}}" target="_blank" rel="noopener">Agendar Agora</a>
    </article>
  </div>
</section>

<section class="vp-lp-section">
  <div class="vp-lp-sec-title">
    <h2>O que nossos clientes dizem</h2>
  </div>
  <div class="vp-lp-reviews">
    <article class="vp-lp-review">
      <div class="vp-stars vp-lp-stars"><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i></div>
      <p>"Atendimento muito rápido e transparente. Recebi todas as opções pelo WhatsApp e fechei em minutos."</p>
      <strong>Mariana S.</strong>
    </article>
    <article class="vp-lp-review">
      <div class="vp-stars vp-lp-stars"><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i></div>
      <p>"Excelente qualidade e preço justo. Cumpriram exatamente o prazo combinado."</p>
      <strong>Ricardo M.</strong>
    </article>
    <article class="vp-lp-review">
      <div class="vp-stars vp-lp-stars"><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i></div>
      <p>"Loja de confiança! Já é minha terceira compra e recomendo para todos os amigos."</p>
      <strong>Fernanda L.</strong>
    </article>
  </div>
</section>

<section class="vp-lp-section">
  <div class="vp-lp-benefits">
    <div class="vp-lp-benefit"><i class="bx bx-check-circle"></i> Atendimento direto sem filas</div>
    <div class="vp-lp-benefit"><i class="bx bx-bolt-circle"></i> Confirmação rápida de disponibilidade</div>
    <div class="vp-lp-benefit"><i class="bx bx-shield-quarter"></i> Garantia e procedência garantida</div>
  </div>
</section>

<script>
  (function () {
    var endAt = Date.now() + (12 * 3600 + 34 * 60 + 50) * 1000;
    function tickPromo() {
      var diff = Math.max(0, Math.floor((endAt - Date.now()) / 1000));
      var h = Math.floor(diff / 3600);
      var m = Math.floor((diff % 3600) / 60);
      var s = diff % 60;
      var elH = document.getElementById('vpTimerH');
      var elM = document.getElementById('vpTimerM');
      var elS = document.getElementById('vpTimerS');
      if (elH) elH.textContent = String(h).padStart(2, '0');
      if (elM) elM.textContent = String(m).padStart(2, '0');
      if (elS) elS.textContent = String(s).padStart(2, '0');
    }
    tickPromo();
    setInterval(tickPromo, 1000);
  })();
</script>
HTML;

        return [
            'personalizado' => [
                'chave' => 'personalizado',
                'nome' => 'Página em Branco',
                'descricao' => 'Estrutura limpa em arquivo único para escrever HTML, CSS e JS livres.',
                'icone' => 'bx-code-alt',
                'layout_modo' => 'container',
                'resumo' => 'Página personalizada da vitrine.',
                'codigo' => strtr($tplBlank, $vars),
            ],
            'quem_somos' => [
                'chave' => 'quem_somos',
                'nome' => 'Quem Somos',
                'descricao' => 'Hero institucional, faixa de números, 3 pilares, história e CTA.',
                'icone' => 'bx-store',
                'layout_modo' => 'container',
                'resumo' => 'Conheça a história e os diferenciais de ' . $nomeLojaRaw . '.',
                'codigo' => strtr($tplQuemSomos, $vars),
            ],
            'garantia_politicas' => [
                'chave' => 'garantia_politicas',
                'nome' => 'Garantia e Políticas',
                'descricao' => 'Regras claras de garantia, trocas, pagamentos, entregas e acionamento.',
                'icone' => 'bx-shield-quarter',
                'layout_modo' => 'container',
                'resumo' => 'Regras de garantia, trocas e atendimento da nossa loja.',
                'codigo' => strtr($tplGarantia, $vars),
            ],
            'faq' => [
                'chave' => 'faq',
                'nome' => 'Perguntas Frequentes',
                'descricao' => 'Busca instantânea, filtros por categoria e 8 acordeões interativos.',
                'icone' => 'bx-help-circle',
                'layout_modo' => 'container',
                'resumo' => 'Respostas rápidas para as dúvidas mais comuns dos clientes.',
                'codigo' => strtr($tplFaq, $vars),
            ],
            'servicos_assistencia' => [
                'chave' => 'servicos_assistencia',
                'nome' => 'Assistência e Serviços',
                'descricao' => 'Etapas do atendimento e formulário interativo de pré-orçamento.',
                'icone' => 'bx-wrench',
                'layout_modo' => 'container',
                'resumo' => 'Veja como funciona nosso processo de diagnóstico, aprovação e execução.',
                'codigo' => strtr($tplAssistencia, $vars),
            ],
            'landing_promo' => [
                'chave' => 'landing_promo',
                'nome' => 'Landing Promocional',
                'descricao' => 'Página completa com contador regressivo, 3 ofertas e avaliações.',
                'icone' => 'bx-rocket',
                'layout_modo' => 'full',
                'resumo' => 'Campanha especial com condições exclusivas por tempo limitado.',
                'codigo' => strtr($tplLanding, $vars),
            ],
        ];
    }

    // ==================== MENUS DINÂMICOS ====================

    public function listarMenusAdmin(): array
    {
        if (! $this->db->table_exists('vitrine_menus')) {
            return [];
        }
        $rows = $this->db
            ->select('m.*, p.titulo AS pagina_titulo, p.slug AS pagina_slug, p.ativo AS pagina_ativa')
            ->from('vitrine_menus m')
            ->join('vitrine_paginas p', 'p.id = m.pagina_id', 'left')
            ->order_by('m.ordem', 'ASC')
            ->order_by('m.id', 'ASC')
            ->get()
            ->result_array();

        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['pagina_id'] = ! empty($r['pagina_id']) ? (int) $r['pagina_id'] : 0;
            $r['pagina_ativa'] = isset($r['pagina_ativa']) ? (int) $r['pagina_ativa'] : 0;
            $r['nova_aba'] = (int) ($r['nova_aba'] ?? 0);
            $r['ativo'] = (int) ($r['ativo'] ?? 0);
            $r['ordem'] = (int) ($r['ordem'] ?? 0);
        }
        unset($r);

        return $rows;
    }

    public function sanitizarDestinoMenu(string $raw): string
    {
        $val = trim($raw);
        if ($val === '') {
            return '';
        }
        if (preg_match('/^(https?:\/\/|\/|#)/i', $val)) {
            return mb_substr($val, 0, 255);
        }
        if (preg_match('/^[a-z0-9.\-]+\.[a-z]{2,}(\/.*)?$/i', $val)) {
            return mb_substr('https://' . $val, 0, 255);
        }

        return '';
    }

    public function getMenusPublicos(string $localizacao, ?array $cfg = null): array
    {
        $cfg = $cfg ?? $this->getConfig();
        $urlHome = $this->urlHomeVitrine($cfg);
        $urlContato = $this->urlContato($cfg);
        $sep = strpos($urlHome, '?') !== false ? '&' : '?';

        if (! $this->db->table_exists('vitrine_menus')) {
            return $localizacao === 'footer'
                ? [['titulo' => 'Contato e Localização', 'href' => $urlContato, 'icone' => 'bx-phone', 'nova_aba' => false, 'match_key' => 'contato', 'match_val' => '']]
                : [
                    ['titulo' => 'Catálogo', 'href' => $urlHome, 'icone' => 'bx-store', 'nova_aba' => false, 'match_key' => 'catalogo', 'match_val' => ''],
                    ['titulo' => 'Contato', 'href' => $urlContato, 'icone' => 'bx-phone', 'nova_aba' => false, 'match_key' => 'contato', 'match_val' => ''],
                ];
        }

        $loc = $localizacao === 'footer' ? 'footer' : 'header';
        $rows = $this->db
            ->select('m.*, p.slug AS pagina_slug, p.ativo AS pagina_ativa')
            ->from('vitrine_menus m')
            ->join('vitrine_paginas p', 'p.id = m.pagina_id', 'left')
            ->where_in('m.localizacao', [$loc, 'ambos'])
            ->where('m.ativo', 1)
            ->order_by('m.ordem', 'ASC')
            ->order_by('m.id', 'ASC')
            ->get()
            ->result_array();

        $out = [];
        foreach ($rows as $r) {
            $tipo = (string) ($r['tipo'] ?? 'url');
            $href = '';
            $matchKey = $tipo;
            $matchVal = '';

            if ($tipo === 'inicio') {
                $href = $urlHome;
            } elseif ($tipo === 'catalogo') {
                $href = $this->urlProdutos($cfg);
            } elseif ($tipo === 'servicos') {
                if (empty($cfg['exibir_servicos'])) {
                    continue;
                }
                $href = $this->urlServicos($cfg);
            } elseif ($tipo === 'contato') {
                $href = $urlContato;
            } elseif ($tipo === 'pagina') {
                if (empty($r['pagina_slug']) || empty($r['pagina_ativa'])) {
                    continue;
                }
                $href = $this->urlPagina((string) $r['pagina_slug'], $cfg);
                $matchVal = (string) $r['pagina_slug'];
            } elseif ($tipo === 'categoria') {
                $cat = trim((string) ($r['destino'] ?? ''));
                if ($cat === '') {
                    continue;
                }
                $urlProd = $this->urlProdutos($cfg);
                $sepProd = strpos($urlProd, '?') !== false ? '&' : '?';
                $href = $urlProd . $sepProd . http_build_query(['cat' => $cat]);
                $matchVal = $cat;
            } elseif ($tipo === 'url') {
                $href = $this->sanitizarDestinoMenu((string) ($r['destino'] ?? ''));
                if ($href === '') {
                    continue;
                }
            } else {
                continue;
            }

            $out[] = [
                'id' => (int) $r['id'],
                'titulo' => trim((string) ($r['titulo'] ?? '')),
                'href' => $href,
                'icone' => preg_replace('/[^a-z0-9\-]/i', '', (string) ($r['icone'] ?? '')),
                'nova_aba' => ! empty($r['nova_aba']),
                'match_key' => $matchKey,
                'match_val' => $matchVal,
            ];
        }

        return $out;
    }

    public function salvarMenu(array $data, int $id = 0): int
    {
        $titulo = mb_substr(trim((string) ($data['titulo'] ?? '')), 0, 80);
        $loc = trim((string) ($data['localizacao'] ?? 'header'));
        if (! in_array($loc, ['header', 'footer', 'ambos'], true)) {
            $loc = 'header';
        }
        $tipo = trim((string) ($data['tipo'] ?? 'url'));
        if (! in_array($tipo, ['inicio', 'catalogo', 'servicos', 'contato', 'pagina', 'categoria', 'url'], true)) {
            $tipo = 'url';
        }
        $paginaId = $tipo === 'pagina' ? (int) ($data['pagina_id'] ?? 0) : 0;
        $destino = '';
        if ($tipo === 'url') {
            $destino = $this->sanitizarDestinoMenu((string) ($data['destino'] ?? ''));
        } elseif ($tipo === 'categoria') {
            $destino = mb_substr(trim((string) ($data['destino'] ?? '')), 0, 120);
        }
        $icone = preg_replace('/[^a-z0-9\-]/i', '', trim((string) ($data['icone'] ?? '')));
        $icone = substr((string) $icone, 0, 60);

        $ordem = isset($data['ordem']) ? (int) $data['ordem'] : 0;
        if ($id <= 0 && $ordem <= 0) {
            $maxRow = $this->db->select_max('ordem', 'm')->get('vitrine_menus')->row();
            $ordem = $maxRow ? ((int) $maxRow->m + 1) : 1;
        }

        $payload = [
            'titulo' => $titulo,
            'localizacao' => $loc,
            'tipo' => $tipo,
            'destino' => $destino,
            'pagina_id' => $paginaId > 0 ? $paginaId : null,
            'icone' => $icone,
            'nova_aba' => ! empty($data['nova_aba']) ? 1 : 0,
            'ativo' => ! empty($data['ativo']) ? 1 : 0,
            'ordem' => $ordem,
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('vitrine_menus', $payload);

            return $id;
        }

        $payload['criado_em'] = date('Y-m-d H:i:s');
        $this->db->insert('vitrine_menus', $payload);

        return (int) $this->db->insert_id();
    }

    public function toggleMenu(int $id, int $ativo): bool
    {
        if ($id <= 0 || ! $this->db->table_exists('vitrine_menus')) {
            return false;
        }

        return (bool) $this->db->where('id', $id)->update('vitrine_menus', ['ativo' => $ativo ? 1 : 0]);
    }

    public function reordenarMenu(int $id, string $direcao): bool
    {
        if ($id <= 0 || ! in_array($direcao, ['up', 'down'], true) || ! $this->db->table_exists('vitrine_menus')) {
            return false;
        }
        $rows = $this->db->select('id, ordem')->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('vitrine_menus')->result_array();
        $ids = array_map(static function ($r) {
            return (int) $r['id'];
        }, $rows);
        $pos = array_search($id, $ids, true);
        if ($pos === false) {
            return false;
        }
        $swapPos = $direcao === 'up' ? $pos - 1 : $pos + 1;
        if ($swapPos < 0 || $swapPos >= count($ids)) {
            return true;
        }
        $tmp = $ids[$pos];
        $ids[$pos] = $ids[$swapPos];
        $ids[$swapPos] = $tmp;

        foreach ($ids as $idx => $menuId) {
            $this->db->where('id', $menuId)->update('vitrine_menus', ['ordem' => $idx + 1]);
        }

        return true;
    }

    public function excluirMenu(int $id): bool
    {
        if ($id <= 0 || ! $this->db->table_exists('vitrine_menus')) {
            return false;
        }

        return (bool) $this->db->where('id', $id)->delete('vitrine_menus');
    }

    // ==================== BLOCOS DESLOCÁVEIS DA HOME (ESTILO SHOPIFY) ====================

    public static function catalogoTiposBlocos(): array
    {
        return [
            'banners' => [
                'label' => 'Banners Principais',
                'icon' => 'bx-slideshow',
                'color' => '#0f766e',
                'descricao' => 'Carrossel ou banner principal gerenciado em Aparência.',
                'core' => true,
            ],
            'catalogo' => [
                'label' => 'Catálogo de Produtos',
                'icon' => 'bx-store-alt',
                'color' => '#1d4ed8',
                'descricao' => 'Busca, filtros de categoria e grade paginada de produtos.',
                'core' => true,
            ],
            'servicos' => [
                'label' => 'Serviços Especializados',
                'icon' => 'bx-wrench',
                'color' => '#7c3aed',
                'descricao' => 'Grade dos serviços publicados na aba Serviços.',
                'core' => true,
            ],
            'banner_promo' => [
                'label' => 'Banner Promocional',
                'icon' => 'bx-image-alt',
                'color' => '#d97706',
                'descricao' => 'Banner intermediário ou de topo com imagem, gradiente e botão.',
                'core' => false,
            ],
            'galeria' => [
                'label' => 'Galeria de Fotos',
                'icon' => 'bx-images',
                'color' => '#0891b2',
                'descricao' => 'Grade ou carrossel arrastável de fotos com legendas e links.',
                'core' => false,
            ],
            'mapa' => [
                'label' => 'Mapa e Localização',
                'icon' => 'bx-map-pin',
                'color' => '#059669',
                'descricao' => 'Google Maps interativo com endereço, horário e rota.',
                'core' => false,
            ],
            'instagram' => [
                'label' => 'Postagens do Instagram',
                'icon' => 'bxl-instagram',
                'color' => '#db2777',
                'descricao' => 'Feed visual de posts/reels do Instagram ou embed oficial.',
                'core' => false,
            ],
            'html' => [
                'label' => 'Código Personalizado',
                'icon' => 'bx-code-alt',
                'color' => '#334155',
                'descricao' => 'Bloco livre com HTML, CSS e JavaScript em arquivo único.',
                'core' => false,
            ],
        ];
    }

    public function garantirBlocosSeed(): void
    {
        if (! $this->db->table_exists('vitrine_blocos')) {
            return;
        }
        if ((int) $this->db->count_all('vitrine_blocos') > 0) {
            return;
        }
        $agora = date('Y-m-d H:i:s');
        $this->db->insert_batch('vitrine_blocos', [
            [
                'tipo' => 'banners',
                'titulo' => 'Banners Principais',
                'subtitulo' => '',
                'config_json' => json_encode(['autoplay_seg' => 6], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ativo' => 1,
                'ordem' => 1,
                'criado_em' => $agora,
                'atualizado_em' => $agora,
            ],
            [
                'tipo' => 'catalogo',
                'titulo' => 'Catálogo de Produtos',
                'subtitulo' => '',
                'config_json' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ativo' => 1,
                'ordem' => 2,
                'criado_em' => $agora,
                'atualizado_em' => $agora,
            ],
            [
                'tipo' => 'servicos',
                'titulo' => 'Serviços Especializados',
                'subtitulo' => '',
                'config_json' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ativo' => 1,
                'ordem' => 3,
                'criado_em' => $agora,
                'atualizado_em' => $agora,
            ],
        ]);
    }

    private static function resolverUrlMidiaOuExterna(string $raw): string
    {
        $val = trim($raw);
        if ($val === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $val) || strpos($val, '//') === 0) {
            return $val;
        }

        return self::urlMidia($val);
    }

    private static function sanitizarLinkSeguro(string $raw): string
    {
        $val = trim($raw);
        if ($val === '') {
            return '';
        }
        if (preg_match('~^(https?://|/|#|mailto:|tel:)~i', $val)) {
            return mb_substr($val, 0, 500);
        }

        return '';
    }

    private function sanitizarConfigBloco(string $tipo, array $raw): array
    {
        switch ($tipo) {
            case 'banners':
                $ap = (int) ($raw['autoplay_seg'] ?? 6);
                if (! in_array($ap, [0, 4, 6, 8, 12], true)) {
                    $ap = 6;
                }

                return ['autoplay_seg' => $ap];

            case 'banner_promo':
                $corIni = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($raw['cor_inicio'] ?? '')) ? (string) ($raw['cor_inicio'] ?? '#0f172a') : '#0f172a';
                $corFim = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($raw['cor_fim'] ?? '')) ? (string) ($raw['cor_fim'] ?? '#0f766e') : '#0f766e';
                $alin = in_array($raw['alinhamento'] ?? 'left', ['left', 'center'], true) ? (string) ($raw['alinhamento'] ?? 'left') : 'left';
                $alt = in_array($raw['altura'] ?? 'normal', ['compact', 'normal', 'tall'], true) ? (string) ($raw['altura'] ?? 'normal') : 'normal';
                $img = trim((string) ($raw['imagem'] ?? ''));
                if ($img !== '' && ! preg_match('#^https?://#i', $img)) {
                    $img = ltrim(str_replace(['\\', '..'], ['/', ''], $img), '/');
                }

                return [
                    'texto_botao' => mb_substr(trim((string) ($raw['texto_botao'] ?? '')), 0, 60),
                    'link_botao' => self::sanitizarLinkSeguro((string) ($raw['link_botao'] ?? '#catalogo')),
                    'cor_inicio' => $corIni,
                    'cor_fim' => $corFim,
                    'alinhamento' => $alin,
                    'altura' => $alt,
                    'imagem' => mb_substr($img, 0, 500),
                ];

            case 'galeria':
                $layout = in_array($raw['layout'] ?? 'grid-3', ['grid-2', 'grid-3', 'grid-4', 'carousel'], true) ? (string) ($raw['layout'] ?? 'grid-3') : 'grid-3';
                $itens = [];
                if (! empty($raw['itens']) && is_array($raw['itens'])) {
                    foreach (array_slice($raw['itens'], 0, 24) as $it) {
                        if (! is_array($it)) {
                            continue;
                        }
                        $img = trim((string) ($it['img'] ?? ''));
                        if ($img === '') {
                            continue;
                        }
                        if (! preg_match('#^https?://#i', $img)) {
                            $img = ltrim(str_replace(['\\', '..'], ['/', ''], $img), '/');
                        }
                        $itens[] = [
                            'img' => mb_substr($img, 0, 500),
                            'titulo' => mb_substr(trim((string) ($it['titulo'] ?? '')), 0, 120),
                            'link' => self::sanitizarLinkSeguro((string) ($it['link'] ?? '')),
                        ];
                    }
                }

                return ['layout' => $layout, 'itens' => $itens];

            case 'mapa':
                $altPx = (int) ($raw['altura_px'] ?? 340);
                if (! in_array($altPx, [260, 340, 420], true)) {
                    $altPx = 340;
                }

                return [
                    'endereco' => mb_substr(trim((string) ($raw['endereco'] ?? '')), 0, 300),
                    'maps_url' => mb_substr(trim((string) ($raw['maps_url'] ?? '')), 0, 1000),
                    'horario' => mb_substr(trim((string) ($raw['horario'] ?? '')), 0, 200),
                    'altura_px' => $altPx,
                    'exibir_card' => ! isset($raw['exibir_card']) || ! empty($raw['exibir_card']) ? 1 : 0,
                    'exibir_whatsapp' => ! isset($raw['exibir_whatsapp']) || ! empty($raw['exibir_whatsapp']) ? 1 : 0,
                ];

            case 'instagram':
                $layout = in_array($raw['layout'] ?? 'grid-4', ['grid-3', 'grid-4', 'carousel'], true) ? (string) ($raw['layout'] ?? 'grid-4') : 'grid-4';
                $handle = ltrim(trim((string) ($raw['handle'] ?? '')), '@');
                $posts = [];
                if (! empty($raw['posts']) && is_array($raw['posts'])) {
                    foreach (array_slice($raw['posts'], 0, 16) as $pt) {
                        if (! is_array($pt)) {
                            continue;
                        }
                        $img = trim((string) ($pt['img'] ?? ''));
                        if ($img === '') {
                            continue;
                        }
                        if (! preg_match('#^https?://#i', $img)) {
                            $img = ltrim(str_replace(['\\', '..'], ['/', ''], $img), '/');
                        }
                        $posts[] = [
                            'img' => mb_substr($img, 0, 500),
                            'legenda' => mb_substr(trim((string) ($pt['legenda'] ?? '')), 0, 180),
                            'url' => self::sanitizarLinkSeguro((string) ($pt['url'] ?? '')),
                        ];
                    }
                }

                return [
                    'handle' => mb_substr($handle, 0, 80),
                    'perfil_url' => self::sanitizarLinkSeguro((string) ($raw['perfil_url'] ?? '')),
                    'texto_botao' => mb_substr(trim((string) ($raw['texto_botao'] ?? 'Seguir no Instagram')), 0, 50),
                    'layout' => $layout,
                    'posts' => $posts,
                    'embed_html' => (string) ($raw['embed_html'] ?? ''),
                ];

            case 'html':
                $largura = in_array($raw['largura'] ?? 'container', ['container', 'full'], true) ? (string) ($raw['largura'] ?? 'container') : 'container';

                return [
                    'largura' => $largura,
                    'codigo' => (string) ($raw['codigo'] ?? ''),
                ];

            case 'catalogo':
                $layout = in_array($raw['layout'] ?? 'grid', ['grid', 'carousel'], true) ? (string) ($raw['layout'] ?? 'grid') : 'grid';
                $limRaw = (int) ($raw['limite_home'] ?? 0);
                $lim = in_array($limRaw, [0, 4, 6, 8, 12, 16, 24, 32, 48], true) ? $limRaw : 0;

                return [
                    'layout' => $layout,
                    'limite_home' => $lim,
                    'mostrar_busca' => ! isset($raw['mostrar_busca']) || ! empty($raw['mostrar_busca']) ? 1 : 0,
                    'mostrar_paginacao' => ! isset($raw['mostrar_paginacao']) || ! empty($raw['mostrar_paginacao']) ? 1 : 0,
                    'mostrar_ver_todos' => ! isset($raw['mostrar_ver_todos']) || ! empty($raw['mostrar_ver_todos']) ? 1 : 0,
                    'enquadrado' => ! isset($raw['enquadrado']) || ! empty($raw['enquadrado']) ? 1 : 0,
                ];

            case 'servicos':
                $layout = in_array($raw['layout'] ?? 'grid', ['grid', 'carousel'], true) ? (string) ($raw['layout'] ?? 'grid') : 'grid';
                $limRaw = (int) ($raw['limite_home'] ?? 4);
                $lim = in_array($limRaw, [4, 6, 8, 12], true) ? $limRaw : 4;

                return [
                    'layout' => $layout,
                    'limite_home' => $lim,
                    'mostrar_paginacao' => ! isset($raw['mostrar_paginacao']) || ! empty($raw['mostrar_paginacao']) ? 1 : 0,
                    'mostrar_ver_todos' => ! isset($raw['mostrar_ver_todos']) || ! empty($raw['mostrar_ver_todos']) ? 1 : 0,
                    'enquadrado' => ! isset($raw['enquadrado']) || ! empty($raw['enquadrado']) ? 1 : 0,
                ];

            default:
                return [];
        }
    }

    private function gerarResumoBlocoAdmin(string $tipo, array $cfg, ?array $vitCfg = null): string
    {
        switch ($tipo) {
            case 'banners':
                $ap = (int) ($cfg['autoplay_seg'] ?? 6);
                return $ap > 0 ? "Carrossel automático ({$ap}s)" : 'Troca manual';
            case 'catalogo':
                $ly = ($cfg['layout'] ?? 'grid') === 'carousel' ? 'Carrossel horizontal' : 'Grade paginada';
                $lim = (int) ($cfg['limite_home'] ?? 0);
                $limTxt = $lim > 0 ? "{$lim} itens" : ((int) ($vitCfg['produtos_por_pagina'] ?? 12) . ' itens');
                $enq = ! isset($cfg['enquadrado']) || ! empty($cfg['enquadrado']) ? ' • Enquadrado' : '';
                return "{$ly} • {$limTxt}{$enq}";
            case 'servicos':
                if ($vitCfg !== null && empty($vitCfg['exibir_servicos'])) {
                    return 'Serviços ocultos nas regras da vitrine';
                }
                $ly = ($cfg['layout'] ?? 'grid') === 'carousel' ? 'Carrossel horizontal' : 'Grade paginada';
                $lim = (int) ($cfg['limite_home'] ?? 4);
                $ver = ! isset($cfg['mostrar_ver_todos']) || ! empty($cfg['mostrar_ver_todos']) ? ' • Ver todos' : '';
                return "{$ly} • {$lim} itens{$ver}";
            case 'banner_promo':
                $btn = trim((string) ($cfg['texto_botao'] ?? ''));
                $hasImg = ! empty($cfg['imagem']);
                return ($hasImg ? 'Com imagem' : 'Gradiente') . ($btn !== '' ? " • Botão: {$btn}" : '');
            case 'galeria':
                $n = count($cfg['itens'] ?? []);
                $ly = ($cfg['layout'] ?? 'grid-3') === 'carousel' ? 'Carrossel' : 'Grade';
                return "{$n} " . ($n === 1 ? 'foto' : 'fotos') . " • {$ly}";
            case 'mapa':
                $end = trim((string) ($cfg['endereco'] ?? ''));
                return $end !== '' ? mb_substr($end, 0, 55) : 'Localização da loja';
            case 'instagram':
                $handle = trim((string) ($cfg['handle'] ?? ''));
                $n = count($cfg['posts'] ?? []);
                $prefix = $handle !== '' ? "@{$handle} • " : '';
                if ($n > 0) {
                    return $prefix . "{$n} " . ($n === 1 ? 'postagem' : 'postagens');
                }
                return $prefix . (! empty($cfg['embed_html']) ? 'Embed oficial configurado' : 'Sem postagens ainda');
            case 'html':
                $len = mb_strlen(trim((string) ($cfg['codigo'] ?? '')));
                $larg = ($cfg['largura'] ?? 'container') === 'full' ? 'Largura total' : 'Container';
                return $len > 0 ? "{$larg} • {$len} caracteres" : 'Código vazio';
        }

        return '';
    }

    private function hidratarBlocoRow(array $row, bool $resolverUrls = false, ?array $vitCfg = null): array
    {
        $tipos = self::catalogoTiposBlocos();
        $tipo = isset($tipos[$row['tipo'] ?? '']) ? (string) $row['tipo'] : 'html';
        $meta = $tipos[$tipo];
        $cfg = @json_decode((string) ($row['config_json'] ?? '{}'), true);
        if (! is_array($cfg)) {
            $cfg = [];
        }
        $cfg = $this->sanitizarConfigBloco($tipo, $cfg);

        if ($resolverUrls) {
            if ($tipo === 'banner_promo' && ! empty($cfg['imagem'])) {
                $cfg['imagem_url'] = self::resolverUrlMidiaOuExterna((string) $cfg['imagem']);
            } elseif ($tipo === 'banner_promo') {
                $cfg['imagem_url'] = '';
            }
            if ($tipo === 'galeria' && ! empty($cfg['itens'])) {
                foreach ($cfg['itens'] as &$it) {
                    $it['img_url'] = self::resolverUrlMidiaOuExterna((string) ($it['img'] ?? ''));
                }
                unset($it);
            }
            if ($tipo === 'instagram' && ! empty($cfg['posts'])) {
                foreach ($cfg['posts'] as &$pt) {
                    $pt['img_url'] = self::resolverUrlMidiaOuExterna((string) ($pt['img'] ?? ''));
                }
                unset($pt);
            }
        } else {
            // Para o modal admin mostrar miniaturas sem perder o valor relativo original
            if ($tipo === 'banner_promo') {
                $cfg['imagem_url'] = ! empty($cfg['imagem']) ? self::resolverUrlMidiaOuExterna((string) $cfg['imagem']) : '';
            }
            if ($tipo === 'galeria' && ! empty($cfg['itens'])) {
                foreach ($cfg['itens'] as &$it) {
                    $it['img_url'] = self::resolverUrlMidiaOuExterna((string) ($it['img'] ?? ''));
                }
                unset($it);
            }
            if ($tipo === 'instagram' && ! empty($cfg['posts'])) {
                foreach ($cfg['posts'] as &$pt) {
                    $pt['img_url'] = self::resolverUrlMidiaOuExterna((string) ($pt['img'] ?? ''));
                }
                unset($pt);
            }
        }

        return [
            'id' => (int) ($row['id'] ?? 0),
            'tipo' => $tipo,
            'tipo_label' => $meta['label'],
            'tipo_icon' => $meta['icon'],
            'tipo_color' => $meta['color'],
            'is_core' => ! empty($meta['core']),
            'titulo' => html_entity_decode((string) ($row['titulo'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'subtitulo' => html_entity_decode((string) ($row['subtitulo'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'config' => $cfg,
            'resumo_admin' => $this->gerarResumoBlocoAdmin($tipo, $cfg, $vitCfg),
            'ativo' => ! empty($row['ativo']) ? 1 : 0,
            'ordem' => (int) ($row['ordem'] ?? 0),
        ];
    }

    public function listarBlocosAdmin(): array
    {
        if (! $this->db->table_exists('vitrine_blocos')) {
            return [];
        }
        $this->garantirBlocosSeed();
        $vitCfg = $this->getConfig();
        $rows = $this->db->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('vitrine_blocos')->result_array();

        return array_map(function ($r) use ($vitCfg) {
            return $this->hidratarBlocoRow($r, false, $vitCfg);
        }, $rows);
    }

    public function getBlocosPublicos(): array
    {
        if (! $this->db->table_exists('vitrine_blocos')) {
            return [];
        }
        $this->garantirBlocosSeed();
        $rows = $this->db->where('ativo', 1)->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('vitrine_blocos')->result_array();

        return array_map(function ($r) {
            return $this->hidratarBlocoRow($r, true);
        }, $rows);
    }

    public function getBlocoPorId(int $id): ?array
    {
        if ($id <= 0 || ! $this->db->table_exists('vitrine_blocos')) {
            return null;
        }
        $row = $this->db->where('id', $id)->limit(1)->get('vitrine_blocos')->row_array();

        return $row ? $this->hidratarBlocoRow($row, false) : null;
    }

    public function salvarBloco(array $dados): array
    {
        if (! $this->db->table_exists('vitrine_blocos')) {
            return ['ok' => false, 'erro' => 'Tabela de blocos indisponível.'];
        }
        $tipos = self::catalogoTiposBlocos();
        $id = (int) ($dados['id'] ?? 0);
        $tipo = trim((string) ($dados['tipo'] ?? ''));
        if (! isset($tipos[$tipo])) {
            return ['ok' => false, 'erro' => 'Tipo de bloco inválido.'];
        }

        $titulo = mb_substr(trim((string) ($dados['titulo'] ?? '')), 0, 160);
        if ($titulo === '') {
            $titulo = $tipos[$tipo]['label'];
        }
        $subtitulo = mb_substr(trim((string) ($dados['subtitulo'] ?? '')), 0, 255);
        $ativo = ! empty($dados['ativo']) ? 1 : 0;
        $cfgRaw = is_array($dados['config'] ?? null) ? $dados['config'] : [];
        $cfgSanitizado = $this->sanitizarConfigBloco($tipo, $cfgRaw);
        $agora = date('Y-m-d H:i:s');

        $payload = [
            'tipo' => $tipo,
            'titulo' => $titulo,
            'subtitulo' => $subtitulo,
            'config_json' => json_encode($cfgSanitizado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ativo' => $ativo,
            'atualizado_em' => $agora,
        ];

        if ($id > 0) {
            $existente = $this->db->select('id, tipo')->where('id', $id)->limit(1)->get('vitrine_blocos')->row_array();
            if (! $existente) {
                return ['ok' => false, 'erro' => 'Bloco não encontrado.'];
            }
            $payload['tipo'] = $existente['tipo'];
            $payload['config_json'] = json_encode($this->sanitizarConfigBloco((string) $existente['tipo'], $cfgRaw), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $this->db->where('id', $id)->update('vitrine_blocos', $payload);
        } else {
            $maxOrdem = $this->db->select_max('ordem')->get('vitrine_blocos')->row();
            $payload['ordem'] = (int) ($maxOrdem->ordem ?? 0) + 1;
            $payload['criado_em'] = $agora;
            $this->db->insert('vitrine_blocos', $payload);
            $id = (int) $this->db->insert_id();
        }

        return [
            'ok' => true,
            'bloco' => $this->getBlocoPorId($id),
            'blocos' => $this->listarBlocosAdmin(),
        ];
    }

    public function toggleBloco(int $id, int $ativo): array
    {
        if ($id <= 0 || ! $this->db->table_exists('vitrine_blocos')) {
            return ['ok' => false, 'erro' => 'Bloco inválido.'];
        }
        $this->db->where('id', $id)->update('vitrine_blocos', [
            'ativo' => $ativo ? 1 : 0,
            'atualizado_em' => date('Y-m-d H:i:s'),
        ]);

        return [
            'ok' => true,
            'ativo' => $ativo ? 1 : 0,
            'blocos' => $this->listarBlocosAdmin(),
        ];
    }

    public function reordenarBlocos(array $orderedIds): array
    {
        if (! $this->db->table_exists('vitrine_blocos')) {
            return ['ok' => false, 'erro' => 'Tabela de blocos indisponível.'];
        }
        $existentes = $this->db->select('id')->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('vitrine_blocos')->result_array();
        $validMap = [];
        foreach ($existentes as $r) {
            $validMap[(int) $r['id']] = true;
        }

        $finalIds = [];
        foreach ($orderedIds as $rawId) {
            $iid = (int) $rawId;
            if ($iid > 0 && isset($validMap[$iid]) && ! in_array($iid, $finalIds, true)) {
                $finalIds[] = $iid;
            }
        }
        foreach (array_keys($validMap) as $restId) {
            if (! in_array($restId, $finalIds, true)) {
                $finalIds[] = $restId;
            }
        }

        $agora = date('Y-m-d H:i:s');
        $this->db->trans_start();
        foreach ($finalIds as $idx => $bid) {
            $this->db->where('id', $bid)->update('vitrine_blocos', [
                'ordem' => $idx + 1,
                'atualizado_em' => $agora,
            ]);
        }
        $this->db->trans_complete();

        return [
            'ok' => true,
            'blocos' => $this->listarBlocosAdmin(),
        ];
    }

    public function moverBlocoDirecao(int $id, string $direcao): array
    {
        if ($id <= 0 || ! in_array($direcao, ['up', 'down'], true) || ! $this->db->table_exists('vitrine_blocos')) {
            return ['ok' => false, 'erro' => 'Parâmetros inválidos.'];
        }
        $rows = $this->db->select('id')->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('vitrine_blocos')->result_array();
        $ids = array_map(static function ($r) {
            return (int) $r['id'];
        }, $rows);
        $pos = array_search($id, $ids, true);
        if ($pos === false) {
            return ['ok' => false, 'erro' => 'Bloco não encontrado.'];
        }
        $swap = $direcao === 'up' ? $pos - 1 : $pos + 1;
        if ($swap < 0 || $swap >= count($ids)) {
            return ['ok' => true, 'blocos' => $this->listarBlocosAdmin()];
        }
        $tmp = $ids[$pos];
        $ids[$pos] = $ids[$swap];
        $ids[$swap] = $tmp;

        return $this->reordenarBlocos($ids);
    }

    public function duplicarBloco(int $id): array
    {
        if ($id <= 0 || ! $this->db->table_exists('vitrine_blocos')) {
            return ['ok' => false, 'erro' => 'Bloco inválido.'];
        }
        $orig = $this->db->where('id', $id)->limit(1)->get('vitrine_blocos')->row_array();
        if (! $orig) {
            return ['ok' => false, 'erro' => 'Bloco não encontrado.'];
        }
        $tipos = self::catalogoTiposBlocos();
        if (! empty($tipos[$orig['tipo']]['core'])) {
            return ['ok' => false, 'erro' => 'Blocos principais não podem ser duplicados.'];
        }

        $agora = date('Y-m-d H:i:s');
        $this->db->insert('vitrine_blocos', [
            'tipo' => $orig['tipo'],
            'titulo' => mb_substr((string) $orig['titulo'] . ' (Cópia)', 0, 160),
            'subtitulo' => (string) ($orig['subtitulo'] ?? ''),
            'config_json' => (string) ($orig['config_json'] ?? '{}'),
            'ativo' => 0,
            'ordem' => (int) $orig['ordem'] + 1,
            'criado_em' => $agora,
            'atualizado_em' => $agora,
        ]);
        $newId = (int) $this->db->insert_id();

        // Posiciona logo após o original
        $rows = $this->db->select('id')->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('vitrine_blocos')->result_array();
        $ids = [];
        foreach ($rows as $r) {
            $rid = (int) $r['id'];
            if ($rid === $newId) {
                continue;
            }
            $ids[] = $rid;
            if ($rid === $id) {
                $ids[] = $newId;
            }
        }
        if (! in_array($newId, $ids, true)) {
            $ids[] = $newId;
        }
        $this->reordenarBlocos($ids);

        return [
            'ok' => true,
            'bloco' => $this->getBlocoPorId($newId),
            'blocos' => $this->listarBlocosAdmin(),
        ];
    }

    public function excluirBloco(int $id): array
    {
        if ($id <= 0 || ! $this->db->table_exists('vitrine_blocos')) {
            return ['ok' => false, 'erro' => 'Bloco inválido.'];
        }
        $row = $this->db->select('id, tipo')->where('id', $id)->limit(1)->get('vitrine_blocos')->row_array();
        if (! $row) {
            return ['ok' => false, 'erro' => 'Bloco não encontrado.'];
        }
        if (($row['tipo'] ?? '') === 'catalogo') {
            return ['ok' => false, 'erro' => 'O bloco Catálogo de Produtos não pode ser excluído; desative a chave para ocultá-lo.'];
        }
        $this->db->where('id', $id)->delete('vitrine_blocos');
        $rows = $this->db->select('id')->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('vitrine_blocos')->result_array();
        $ids = array_map(static function ($r) {
            return (int) $r['id'];
        }, $rows);
        $this->reordenarBlocos($ids);

        return [
            'ok' => true,
            'blocos' => $this->listarBlocosAdmin(),
        ];
    }
}
