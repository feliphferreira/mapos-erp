<?php

class Produtos_model extends CI_Model
{
    /** @var array<string, bool> */
    private static $schemaVerifiedByDb = [];

    /** @var string */
    private static $schemaVersion = '20261222_v10';

    /** @var array */
    private static $categoriasPadrao = ['Acessórios', 'Frontais', 'Baterias', 'Docks'];

    public function __construct()
    {
        parent::__construct();
        $this->ensureColumns();
    }

    /**
     * Garante automaticamente as colunas em `produtos`, configuração inicial de categorias
     * e a tabela `pedidos_compra_itens` para atualização transparente em produção (OTA).
     */
    public function ensureColumns()
    {
        $dbKey = (string) ($this->db->database ?? 'default');
        if (! empty(self::$schemaVerifiedByDb[$dbKey])) {
            return;
        }

        $ci = function_exists('get_instance') ? get_instance() : null;
        $sessionObj = ($ci && isset($ci->session) && is_object($ci->session) && method_exists($ci->session, 'userdata'))
            ? $ci->session
            : null;
        $sessionKey = '_produtos_schema_ver_' . md5($dbKey);

        if ($sessionObj && $sessionObj->userdata($sessionKey) === self::$schemaVersion) {
            self::$schemaVerifiedByDb[$dbKey] = true;

            return;
        }

        if ($this->db->table_exists('produtos')) {
            $fields = $this->db->list_fields('produtos');
            if (! in_array('descricao_detalhada', $fields)) {
                $this->db->query("ALTER TABLE `produtos` MODIFY COLUMN `descricao` VARCHAR(255) NOT NULL");
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `descricao_detalhada` LONGTEXT DEFAULT NULL AFTER `descricao`");
                if ($this->db->table_exists('produtos_os')) {
                    $this->db->query("ALTER TABLE `produtos_os` MODIFY COLUMN `descricao` VARCHAR(255) DEFAULT NULL");
                }
            }
            if (! in_array('categoria', $fields)) {
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `categoria` VARCHAR(100) DEFAULT NULL AFTER `descricao_detalhada`");
            }
            if (! in_array('ativo', $fields)) {
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `ativo` TINYINT(1) NOT NULL DEFAULT 1");
            }
            if (! in_array('controla_estoque', $fields)) {
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `controla_estoque` TINYINT(1) NOT NULL DEFAULT 1");
            }
            if (! in_array('qtd_compra', $fields)) {
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `qtd_compra` INT NOT NULL DEFAULT 0");
            }
            if (! in_array('tem_variacoes', $fields)) {
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `tem_variacoes` TINYINT(1) NOT NULL DEFAULT 0");
            }
            if (! in_array('pc_arquivado', $fields)) {
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `pc_arquivado` TINYINT(1) NOT NULL DEFAULT 0");
            }
            if (! in_array('pc_arquivado_tipo', $fields)) {
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `pc_arquivado_tipo` VARCHAR(20) DEFAULT NULL");
            }
            if (! in_array('pc_arquivado_ate', $fields)) {
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `pc_arquivado_ate` DATETIME DEFAULT NULL");
            }
            if (! in_array('pc_arquivado_estoque_ref', $fields)) {
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `pc_arquivado_estoque_ref` INT DEFAULT NULL");
            }
            if (! in_array('pc_arquivado_em', $fields)) {
                $this->db->query("ALTER TABLE `produtos` ADD COLUMN `pc_arquivado_em` DATETIME DEFAULT NULL");
            }
            $idxQuery = $this->db->query("SHOW INDEX FROM `produtos` WHERE Key_name = 'idx_prod_pc_arquivado'");
            if ($idxQuery && $idxQuery->num_rows() === 0) {
                $this->db->query("ALTER TABLE `produtos` ADD INDEX `idx_prod_pc_arquivado` (`pc_arquivado`, `pc_arquivado_tipo`)");
            }
        }

        if (! $this->db->table_exists('produtos_variacoes')) {
            $sqlVar = "CREATE TABLE IF NOT EXISTS `produtos_variacoes` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `produtos_id` INT NOT NULL,
                `nome` VARCHAR(120) NOT NULL,
                `precoCompra` DECIMAL(10,2) DEFAULT NULL,
                `precoVenda` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `controla_estoque` TINYINT(1) NOT NULL DEFAULT 1,
                `estoque` INT NOT NULL DEFAULT 0,
                `estoqueMinimo` INT NOT NULL DEFAULT 0,
                `imagem` VARCHAR(255) DEFAULT NULL,
                `ordem` INT NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_pv_produto` (`produtos_id`),
                INDEX `idx_pv_nome` (`nome`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            $this->db->query($sqlVar);
        } else {
            $pvFields = $this->db->list_fields('produtos_variacoes');
            if (! in_array('controla_estoque', $pvFields)) {
                $this->db->query("ALTER TABLE `produtos_variacoes` ADD COLUMN `controla_estoque` TINYINT(1) NOT NULL DEFAULT 1");
            }
            if (! in_array('estoque', $pvFields)) {
                $this->db->query("ALTER TABLE `produtos_variacoes` ADD COLUMN `estoque` INT NOT NULL DEFAULT 0");
            }
            if (! in_array('estoqueMinimo', $pvFields)) {
                $this->db->query("ALTER TABLE `produtos_variacoes` ADD COLUMN `estoqueMinimo` INT NOT NULL DEFAULT 0");
            }
            if (! in_array('imagem', $pvFields)) {
                $this->db->query("ALTER TABLE `produtos_variacoes` ADD COLUMN `imagem` VARCHAR(255) DEFAULT NULL AFTER `estoqueMinimo`");
            }
        }

        if ($this->db->table_exists('itens_de_vendas')) {
            $ivFields = $this->db->list_fields('itens_de_vendas');
            if (! in_array('variacao_id', $ivFields)) {
                $this->db->query("ALTER TABLE `itens_de_vendas` ADD COLUMN `variacao_id` INT DEFAULT NULL");
            }
            if (! in_array('variacao_nome', $ivFields)) {
                $this->db->query("ALTER TABLE `itens_de_vendas` ADD COLUMN `variacao_nome` VARCHAR(120) DEFAULT NULL");
            }
            if (! in_array('preco_compra', $ivFields)) {
                $this->db->query("ALTER TABLE `itens_de_vendas` ADD COLUMN `preco_compra` DECIMAL(10,2) DEFAULT NULL");
            }
            if (! in_array('criado_em', $ivFields)) {
                $this->db->query("ALTER TABLE `itens_de_vendas` ADD COLUMN `criado_em` DATETIME NULL DEFAULT NULL");
                $this->db->query("ALTER TABLE `itens_de_vendas` MODIFY COLUMN `criado_em` DATETIME NULL DEFAULT CURRENT_TIMESTAMP");
            } else {
                // Limpa timestamps preenchidos retroativamente por ALTER TABLE DEFAULT CURRENT_TIMESTAMP em registros históricos
                $this->db->query(
                    "UPDATE `itens_de_vendas` iv
                    INNER JOIN `vendas` v ON v.`idVendas` = iv.`vendas_id`
                    INNER JOIN (
                        SELECT `criado_em`
                        FROM `itens_de_vendas`
                        WHERE `criado_em` IS NOT NULL
                        GROUP BY `criado_em`
                        HAVING COUNT(DISTINCT `vendas_id`) >= 3
                    ) dup ON dup.`criado_em` = iv.`criado_em`
                    SET iv.`criado_em` = NULL
                    WHERE v.`dataVenda` IS NOT NULL
                      AND v.`dataVenda` <> '0000-00-00'
                      AND DATE(iv.`criado_em`) <> DATE(v.`dataVenda`)"
                );
            }
        }

        if ($this->db->table_exists('produtos_os')) {
            $poFields = $this->db->list_fields('produtos_os');
            if (! in_array('variacao_id', $poFields)) {
                $this->db->query("ALTER TABLE `produtos_os` ADD COLUMN `variacao_id` INT DEFAULT NULL");
            }
            if (! in_array('variacao_nome', $poFields)) {
                $this->db->query("ALTER TABLE `produtos_os` ADD COLUMN `variacao_nome` VARCHAR(120) DEFAULT NULL");
            }
            if (! in_array('preco_compra', $poFields)) {
                $this->db->query("ALTER TABLE `produtos_os` ADD COLUMN `preco_compra` DECIMAL(10,2) DEFAULT NULL");
            }
            if (! in_array('criado_em', $poFields)) {
                $this->db->query("ALTER TABLE `produtos_os` ADD COLUMN `criado_em` DATETIME NULL DEFAULT NULL");
                $this->db->query("ALTER TABLE `produtos_os` MODIFY COLUMN `criado_em` DATETIME NULL DEFAULT CURRENT_TIMESTAMP");
            } else {
                // Limpa timestamps preenchidos retroativamente por ALTER TABLE DEFAULT CURRENT_TIMESTAMP em registros históricos
                $this->db->query(
                    "UPDATE `produtos_os` po
                    INNER JOIN `os` o ON o.`idOs` = po.`os_id`
                    INNER JOIN (
                        SELECT `criado_em`
                        FROM `produtos_os`
                        WHERE `criado_em` IS NOT NULL
                        GROUP BY `criado_em`
                        HAVING COUNT(DISTINCT `os_id`) >= 3
                    ) dup ON dup.`criado_em` = po.`criado_em`
                    SET po.`criado_em` = NULL
                    WHERE o.`dataInicial` IS NOT NULL
                      AND o.`dataInicial` <> '0000-00-00'
                      AND DATE(po.`criado_em`) <> DATE(o.`dataInicial`)"
                );
            }
        }

        if ($this->db->table_exists('configuracoes')) {
            $colQuery = $this->db->query("SHOW COLUMNS FROM `configuracoes` LIKE 'config'");
            if ($colQuery && ($colRow = $colQuery->row())) {
                if (stripos((string) $colRow->Type, 'varchar(20)') !== false) {
                    $this->db->query("ALTER TABLE `configuracoes` MODIFY COLUMN `config` VARCHAR(60) NOT NULL");
                }
            }

            $jaExisteCat = $this->db->where('config', 'produtos_categorias')->count_all_results('configuracoes');
            if ($jaExisteCat == 0) {
                $this->db->insert('configuracoes', [
                    'config' => 'produtos_categorias',
                    'valor' => json_encode(self::$categoriasPadrao, JSON_UNESCAPED_UNICODE),
                ]);
            }
        }

        if (! $this->db->table_exists('pedidos_compra_itens')) {
            $sqlPedidos = "CREATE TABLE IF NOT EXISTS `pedidos_compra_itens` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `descricao` VARCHAR(255) NOT NULL,
                `categoria` VARCHAR(100) DEFAULT NULL,
                `quantidade` INT NOT NULL DEFAULT 1,
                `votos` INT NOT NULL DEFAULT 1,
                `produto_id` INT DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_pci_votos` (`votos`),
                INDEX `idx_pci_produto_id` (`produto_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            $this->db->query($sqlPedidos);
        }

        if (! $this->db->table_exists('produtos_movimentacoes')) {
            $sqlMov = "CREATE TABLE IF NOT EXISTS `produtos_movimentacoes` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `produtos_id` INT NOT NULL,
                `variacao_id` INT DEFAULT NULL,
                `variacao_nome` VARCHAR(120) DEFAULT NULL,
                `origem` VARCHAR(20) NOT NULL DEFAULT 'ajuste',
                `origem_id` INT(11) DEFAULT NULL,
                `referencia` VARCHAR(160) DEFAULT NULL,
                `tipo` VARCHAR(20) NOT NULL,
                `quantidade` INT NOT NULL,
                `estoque_anterior` INT NOT NULL DEFAULT 0,
                `estoque_novo` INT NOT NULL DEFAULT 0,
                `motivo` VARCHAR(255) DEFAULT NULL,
                `usuario` VARCHAR(100) DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_pm_produto` (`produtos_id`),
                INDEX `idx_pm_created` (`created_at`),
                INDEX `idx_pm_origem` (`origem`, `origem_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            $this->db->query($sqlMov);
        } else {
            $pmFields = $this->db->list_fields('produtos_movimentacoes');
            if (! in_array('variacao_id', $pmFields)) {
                $this->db->query("ALTER TABLE `produtos_movimentacoes` ADD COLUMN `variacao_id` INT DEFAULT NULL");
            }
            if (! in_array('variacao_nome', $pmFields)) {
                $this->db->query("ALTER TABLE `produtos_movimentacoes` ADD COLUMN `variacao_nome` VARCHAR(120) DEFAULT NULL");
            }
            if (! in_array('origem', $pmFields)) {
                $this->db->query("ALTER TABLE `produtos_movimentacoes` ADD COLUMN `origem` VARCHAR(20) NOT NULL DEFAULT 'ajuste' AFTER `produtos_id`");
            }
            if (! in_array('origem_id', $pmFields)) {
                $this->db->query("ALTER TABLE `produtos_movimentacoes` ADD COLUMN `origem_id` INT(11) DEFAULT NULL AFTER `origem`");
            }
            if (! in_array('referencia', $pmFields)) {
                $this->db->query("ALTER TABLE `produtos_movimentacoes` ADD COLUMN `referencia` VARCHAR(160) DEFAULT NULL AFTER `origem_id`");
            }
        }

        if (! $this->db->table_exists('pedido_compra_comprados')) {
            $sqlPcc = "CREATE TABLE IF NOT EXISTS `pedido_compra_comprados` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `produtos_id` INT NOT NULL,
                `nova_descricao` VARCHAR(255) DEFAULT NULL,
                `nova_categoria` VARCHAR(100) DEFAULT NULL,
                `novo_cod_barra` VARCHAR(70) DEFAULT NULL,
                `variacao_id` INT DEFAULT NULL,
                `variacao_nome` VARCHAR(120) DEFAULT NULL,
                `nova_variacao_nome` VARCHAR(120) DEFAULT NULL,
                `variacao_anterior_nome` VARCHAR(120) DEFAULT NULL,
                `quantidade_comprada` INT NOT NULL DEFAULT 1,
                `estoque_anterior` INT NOT NULL DEFAULT 0,
                `estoque_novo` INT DEFAULT NULL,
                `preco_compra_anterior` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `preco_compra` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `tipo_lucro` VARCHAR(20) NOT NULL DEFAULT 'markup',
                `lucro_percent` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `preco_venda` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `fornecedor_obs` VARCHAR(255) DEFAULT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'pendente',
                `usuario_compra` VARCHAR(100) DEFAULT NULL,
                `usuario_conferencia` VARCHAR(100) DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `conferido_em` DATETIME DEFAULT NULL,
                INDEX `idx_pcc_status` (`status`),
                INDEX `idx_pcc_produto` (`produtos_id`, `status`),
                INDEX `idx_pcc_conferido` (`conferido_em`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            $this->db->query($sqlPcc);
        } else {
            $pccFields = $this->db->list_fields('pedido_compra_comprados');
            if (! in_array('nova_descricao', $pccFields, true)) {
                $this->db->query("ALTER TABLE `pedido_compra_comprados` ADD COLUMN `nova_descricao` VARCHAR(255) DEFAULT NULL AFTER `produtos_id`");
            }
            if (! in_array('nova_categoria', $pccFields, true)) {
                $this->db->query("ALTER TABLE `pedido_compra_comprados` ADD COLUMN `nova_categoria` VARCHAR(100) DEFAULT NULL AFTER `nova_descricao`");
            }
            if (! in_array('novo_cod_barra', $pccFields, true)) {
                $this->db->query("ALTER TABLE `pedido_compra_comprados` ADD COLUMN `novo_cod_barra` VARCHAR(70) DEFAULT NULL AFTER `nova_categoria`");
            }
            if (! in_array('variacao_anterior_nome', $pccFields, true)) {
                $this->db->query("ALTER TABLE `pedido_compra_comprados` ADD COLUMN `variacao_anterior_nome` VARCHAR(120) DEFAULT NULL AFTER `nova_variacao_nome`");
            }
        }

        if (! $this->db->table_exists('produtos_usuario_preferencias')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `produtos_usuario_preferencias` (
                `usuario_id` INT NOT NULL PRIMARY KEY,
                `card_com_foto` TINYINT(1) NOT NULL DEFAULT 1,
                `modo_exibicao` VARCHAR(16) NOT NULL DEFAULT 'tabela',
                `colunas_json` TEXT NULL,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } elseif (! $this->db->field_exists('modo_exibicao', 'produtos_usuario_preferencias')) {
            $this->db->query("ALTER TABLE `produtos_usuario_preferencias` ADD COLUMN `modo_exibicao` VARCHAR(16) NOT NULL DEFAULT 'tabela' AFTER `card_com_foto`");
        }

        self::$schemaVerifiedByDb[$dbKey] = true;
        if ($sessionObj && method_exists($sessionObj, 'set_userdata')) {
            $sessionObj->set_userdata($sessionKey, self::$schemaVersion);
        }
    }

    private function aplicarFiltrosProdutos($table, $where = '', $incluirInativos = false, $categoria = '')
    {
        if ($this->db->field_exists('ativo', $table)) {
            if ($incluirInativos === 'somente') {
                $this->db->where('ativo', 0);
            } elseif (! $incluirInativos) {
                $this->db->where('ativo', 1);
            }
        }
        $cat = trim((string) $categoria);
        if ($cat !== '' && $this->db->field_exists('categoria', $table)) {
            if ($cat === '__sem_categoria__') {
                $this->db->group_start();
                $this->db->where('categoria IS NULL', null, false);
                $this->db->or_where('categoria', '');
                $this->db->group_end();
            } else {
                $this->db->where('categoria', $cat);
            }
        }
        if ($where) {
            $hasVarTable = $this->db->table_exists('produtos_variacoes');
            $words = preg_split('/\s+/', trim($where));
            $this->db->group_start();
            foreach ($words as $word) {
                $this->db->group_start();
                $this->db->like('codDeBarra', $word);
                $this->db->or_like('descricao', $word);
                $this->db->or_like('descricao_detalhada', $word);
                $this->db->or_like('categoria', $word);
                if ($hasVarTable) {
                    $this->db->or_where("EXISTS (SELECT 1 FROM produtos_variacoes pv WHERE pv.produtos_id = {$table}.idProdutos AND pv.nome LIKE " . $this->db->escape('%' . $word . '%') . ")", null, false);
                }
                $this->db->group_end();
            }
            $this->db->group_end();
        }
    }

    /**
     * Lista canônica de colunas configuráveis da listagem de produtos.
     */
    public static function getColunasPermitidasLista(): array
    {
        return ['cod', 'barra', 'categoria', 'unidade', 'estoque', 'estoque_minimo', 'custo', 'venda', 'lucro'];
    }

    /**
     * Ordem padrão das colunas da listagem de produtos (inclui nome).
     */
    public static function getOrdemColunasPadraoLista(): array
    {
        return ['cod', 'barra', 'nome', 'categoria', 'unidade', 'estoque', 'estoque_minimo', 'custo', 'venda', 'lucro'];
    }

    /**
     * Conjunto padrão inicial de colunas visíveis na listagem de produtos.
     */
    public static function getColunasPadraoLista(): array
    {
        return ['cod', 'barra', 'estoque', 'venda'];
    }

    /**
     * Normaliza lista de colunas visíveis mantendo a ordem canônica.
     */
    public static function normalizarColunasLista(array $colunas): array
    {
        $permitidas = self::getColunasPermitidasLista();
        $lookup = [];
        foreach ($colunas as $col) {
            $key = strtolower(trim((string) $col));
            if ($key !== '') {
                $lookup[$key] = true;
            }
        }

        $resultado = [];
        foreach ($permitidas as $colPermitida) {
            if (isset($lookup[$colPermitida])) {
                $resultado[] = $colPermitida;
            }
        }

        return $resultado;
    }

    /**
     * Normaliza a ordem personalizada de colunas garantindo todas as chaves válidas.
     */
    public static function normalizarOrdemColunasLista(array $ordem): array
    {
        $padrao = self::getOrdemColunasPadraoLista();
        $permitidasLookup = array_flip($padrao);
        $vistos = [];
        $resultado = [];

        foreach ($ordem as $col) {
            $key = strtolower(trim((string) $col));
            if ($key !== '' && isset($permitidasLookup[$key]) && ! isset($vistos[$key])) {
                $vistos[$key] = true;
                $resultado[] = $key;
            }
        }

        foreach ($padrao as $colPadrao) {
            if (! isset($vistos[$colPadrao])) {
                $resultado[] = $colPadrao;
            }
        }

        return $resultado;
    }

    /**
     * Retorna as preferências de exibição da lista de produtos para o usuário.
     */
    public function getPreferenciasListaUsuario(int $usuarioId): array
    {
        $padrao = [
            'card_com_foto' => 1,
            'card_com_foto_mobile' => 1,
            'card_com_foto_desktop' => 0,
            'modo_exibicao' => 'tabela',
            'colunas' => self::getColunasPadraoLista(),
            'ordem_colunas' => self::getOrdemColunasPadraoLista(),
        ];

        if ($usuarioId <= 0 || ! $this->db->table_exists('produtos_usuario_preferencias')) {
            return $padrao;
        }

        $row = $this->db
            ->where('usuario_id', $usuarioId)
            ->limit(1)
            ->get('produtos_usuario_preferencias')
            ->row();

        if (! $row) {
            return $padrao;
        }

        $modo = strtolower(trim((string) ($row->modo_exibicao ?? 'tabela'))) === 'cards' ? 'cards' : 'tabela';
        $colunas = $padrao['colunas'];
        $ordemColunas = $padrao['ordem_colunas'];
        $cardFotoMobile = ((int) ($row->card_com_foto ?? 1) === 1) ? 1 : 0;
        $cardFotoDesktop = ($modo === 'cards' && (int) ($row->card_com_foto ?? 0) === 1) ? 1 : 0;

        if (isset($row->colunas_json) && $row->colunas_json !== null && $row->colunas_json !== '') {
            $decoded = json_decode((string) $row->colunas_json, true);
            if (is_array($decoded)) {
                if (
                    array_key_exists('visiveis', $decoded)
                    || array_key_exists('ordem', $decoded)
                    || array_key_exists('card_com_foto_mobile', $decoded)
                    || array_key_exists('card_com_foto_desktop', $decoded)
                ) {
                    if (isset($decoded['visiveis']) && is_array($decoded['visiveis'])) {
                        $colunas = self::normalizarColunasLista($decoded['visiveis']);
                    }
                    if (isset($decoded['ordem']) && is_array($decoded['ordem'])) {
                        $ordemColunas = self::normalizarOrdemColunasLista($decoded['ordem']);
                    }
                    if (array_key_exists('card_com_foto_mobile', $decoded)) {
                        $cardFotoMobile = ((int) $decoded['card_com_foto_mobile'] === 1) ? 1 : 0;
                    }
                    if (array_key_exists('card_com_foto_desktop', $decoded)) {
                        $cardFotoDesktop = ((int) $decoded['card_com_foto_desktop'] === 1) ? 1 : 0;
                    }
                } else {
                    $colunas = self::normalizarColunasLista($decoded);
                }
            }
        }

        return [
            'card_com_foto' => $cardFotoMobile,
            'card_com_foto_mobile' => $cardFotoMobile,
            'card_com_foto_desktop' => $cardFotoDesktop,
            'modo_exibicao' => $modo,
            'colunas' => $colunas,
            'ordem_colunas' => $ordemColunas,
        ];
    }

    /**
     * Persiste as preferências de exibição da lista de produtos para o usuário.
     */
    public function salvarPreferenciasListaUsuario(
        int $usuarioId,
        int $cardComFoto,
        array $colunas,
        string $modoExibicao = 'tabela',
        ?array $ordemColunas = null,
        ?int $cardComFotoMobile = null,
        ?int $cardComFotoDesktop = null
    ): array {
        $cardFotoMobileNorm = $cardComFotoMobile !== null
            ? ($cardComFotoMobile === 1 ? 1 : 0)
            : ($cardComFoto === 1 ? 1 : 0);
        $cardFotoDesktopNorm = $cardComFotoDesktop !== null
            ? ($cardComFotoDesktop === 1 ? 1 : 0)
            : 0;
        $modoNorm = strtolower(trim($modoExibicao)) === 'cards' ? 'cards' : 'tabela';
        $colunasNorm = self::normalizarColunasLista($colunas);
        $ordemNorm = is_array($ordemColunas)
            ? self::normalizarOrdemColunasLista($ordemColunas)
            : self::getOrdemColunasPadraoLista();

        $resultado = [
            'card_com_foto' => $cardFotoMobileNorm,
            'card_com_foto_mobile' => $cardFotoMobileNorm,
            'card_com_foto_desktop' => $cardFotoDesktopNorm,
            'modo_exibicao' => $modoNorm,
            'colunas' => $colunasNorm,
            'ordem_colunas' => $ordemNorm,
        ];

        if ($usuarioId <= 0) {
            return $resultado;
        }

        if (! $this->db->table_exists('produtos_usuario_preferencias')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `produtos_usuario_preferencias` (
                `usuario_id` INT NOT NULL PRIMARY KEY,
                `card_com_foto` TINYINT(1) NOT NULL DEFAULT 1,
                `modo_exibicao` VARCHAR(16) NOT NULL DEFAULT 'tabela',
                `colunas_json` TEXT NULL,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } elseif (! $this->db->field_exists('modo_exibicao', 'produtos_usuario_preferencias')) {
            $this->db->query("ALTER TABLE `produtos_usuario_preferencias` ADD COLUMN `modo_exibicao` VARCHAR(16) NOT NULL DEFAULT 'tabela' AFTER `card_com_foto`");
        }

        $payload = [
            'card_com_foto' => $cardFotoMobileNorm,
            'modo_exibicao' => $modoNorm,
            'colunas_json' => json_encode([
                'visiveis' => $colunasNorm,
                'ordem' => $ordemNorm,
                'card_com_foto_mobile' => $cardFotoMobileNorm,
                'card_com_foto_desktop' => $cardFotoDesktopNorm,
            ], JSON_UNESCAPED_UNICODE),
        ];

        $existe = $this->db->where('usuario_id', $usuarioId)->count_all_results('produtos_usuario_preferencias') > 0;
        if ($existe) {
            $this->db->where('usuario_id', $usuarioId)->update('produtos_usuario_preferencias', $payload);
        } else {
            $payload['usuario_id'] = $usuarioId;
            $this->db->insert('produtos_usuario_preferencias', $payload);
        }

        return $resultado;
    }

    /**
     * Normaliza coluna e direção de ordenação permitidas para a listagem de produtos.
     */
    public function normalizarOrdenacaoProdutos($ordenarPor = 'id', $ordemDir = 'desc')
    {
        $col = strtolower(trim((string) $ordenarPor));
        if (! in_array($col, ['id', 'codbarra', 'nome', 'categoria', 'unidade', 'estoque', 'estoque_minimo', 'custo', 'preco', 'lucro'], true)) {
            $col = 'id';
        }

        $dir = strtolower(trim((string) $ordemDir));
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = ($col === 'id') ? 'desc' : 'asc';
        }

        return [
            'col' => $col,
            'dir' => $dir,
        ];
    }

    /**
     * Aplica ordenação SQL segura na consulta da tabela `produtos`.
     */
    private function aplicarOrdenacaoProdutos($ordenarPor = 'id', $ordemDir = 'desc')
    {
        $norm = $this->normalizarOrdenacaoProdutos($ordenarPor, $ordemDir);
        $dirSql = strtoupper($norm['dir']);

        switch ($norm['col']) {
            case 'nome':
                $this->db->order_by('descricao', $dirSql);
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'codbarra':
                $this->db->order_by("(CASE WHEN codDeBarra IS NULL OR codDeBarra = '' THEN 1 ELSE 0 END)", 'ASC', false);
                $this->db->order_by('codDeBarra', $dirSql);
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'categoria':
                $this->db->order_by("(CASE WHEN categoria IS NULL OR categoria = '' THEN 1 ELSE 0 END)", 'ASC', false);
                $this->db->order_by('categoria', $dirSql);
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'unidade':
                $this->db->order_by("(CASE WHEN unidade IS NULL OR unidade = '' THEN 1 ELSE 0 END)", 'ASC', false);
                $this->db->order_by('unidade', $dirSql);
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'estoque':
                $this->db->order_by('(CASE WHEN controla_estoque = 0 THEN 1 ELSE 0 END)', 'ASC', false);
                $this->db->order_by('estoque', $dirSql);
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'estoque_minimo':
                $this->db->order_by('estoqueMinimo', $dirSql);
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'custo':
                $this->db->order_by('precoCompra', $dirSql);
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'preco':
                $this->db->order_by('precoVenda', $dirSql);
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'lucro':
                $this->db->order_by('(COALESCE(precoVenda, 0) - COALESCE(precoCompra, 0))', $dirSql, false);
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'id':
            default:
                $this->db->order_by('idProdutos', $dirSql);
                break;
        }
    }

    public function get($table, $fields, $where = '', $perpage = 0, $start = 0, $one = false, $array = 'array', $incluirInativos = false, $categoria = '', $ordenarPor = 'id', $ordemDir = 'desc')
    {
        $this->db->select($fields);
        $this->db->from($table);
        if ($table === 'produtos') {
            $this->aplicarOrdenacaoProdutos($ordenarPor, $ordemDir);
        } else {
            $this->db->order_by('idProdutos', 'desc');
        }
        $this->db->limit($perpage, $start);
        $this->aplicarFiltrosProdutos($table, $where, $incluirInativos, $categoria);

        $query = $this->db->get();

        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    /**
     * Retorna a posição sequencial (0-based) de um produto na listagem conforme a ordenação ativa.
     */
    public function getFocusPosition($focusId, $where = '', $incluirInativos = false, $categoria = '', $ordenarPor = 'id', $ordemDir = 'desc')
    {
        $focusId = (int) $focusId;
        if ($focusId <= 0) {
            return null;
        }

        $norm = $this->normalizarOrdenacaoProdutos($ordenarPor, $ordemDir);
        if ($norm['col'] === 'id' && $norm['dir'] === 'desc') {
            $this->db->from('produtos');
            $this->aplicarFiltrosProdutos('produtos', $where, $incluirInativos, $categoria);
            $this->db->where('idProdutos', $focusId);
            if ((int) $this->db->count_all_results() === 0) {
                return null;
            }

            $this->db->from('produtos');
            $this->aplicarFiltrosProdutos('produtos', $where, $incluirInativos, $categoria);
            $this->db->where('idProdutos >', $focusId);
            $rank = (int) $this->db->count_all_results();

            $this->db->from('produtos');
            $this->aplicarFiltrosProdutos('produtos', $where, $incluirInativos, $categoria);
            $total = (int) $this->db->count_all_results();

            return [
                'rank' => $rank,
                'total' => $total,
            ];
        }

        $this->db->select('idProdutos');
        $this->db->from('produtos');
        $this->aplicarFiltrosProdutos('produtos', $where, $incluirInativos, $categoria);
        $this->aplicarOrdenacaoProdutos($norm['col'], $norm['dir']);
        $rows = $this->db->get()->result();
        $total = count($rows);
        foreach ($rows as $idx => $r) {
            if ((int) $r->idProdutos === $focusId) {
                return [
                    'rank' => (int) $idx,
                    'total' => $total,
                ];
            }
        }

        return null;
    }

    /**
     * Retorna o ID do produto vizinho imediatamente superior (ou adjacente) para manter o foco após exclusão/remoção do filtro.
     */
    public function getVizinhoParaFoco($deletedId, $where = '', $incluirInativos = false, $categoria = '', $ordenarPor = 'id', $ordemDir = 'desc')
    {
        $deletedId = (int) $deletedId;
        if ($deletedId <= 0) {
            return null;
        }

        $norm = $this->normalizarOrdenacaoProdutos($ordenarPor, $ordemDir);
        $preferAsc = ($norm['col'] === 'id' && $norm['dir'] === 'asc');

        $this->db->select('idProdutos');
        $this->db->from('produtos');
        $this->aplicarFiltrosProdutos('produtos', $where, $incluirInativos, $categoria);
        $this->db->where($preferAsc ? 'idProdutos <' : 'idProdutos >', $deletedId);
        $this->db->order_by('idProdutos', $preferAsc ? 'DESC' : 'ASC');
        $this->db->limit(1);
        $acima = $this->db->get()->row();
        if ($acima && ! empty($acima->idProdutos)) {
            return (int) $acima->idProdutos;
        }

        $this->db->select('idProdutos');
        $this->db->from('produtos');
        $this->aplicarFiltrosProdutos('produtos', $where, $incluirInativos, $categoria);
        $this->db->where($preferAsc ? 'idProdutos >' : 'idProdutos <', $deletedId);
        $this->db->order_by('idProdutos', $preferAsc ? 'ASC' : 'DESC');
        $this->db->limit(1);
        $abaixo = $this->db->get()->row();
        if ($abaixo && ! empty($abaixo->idProdutos)) {
            return (int) $abaixo->idProdutos;
        }

        return null;
    }

    public function getById($id)
    {
        $this->db->where('idProdutos', $id);
        $this->db->limit(1);

        return $this->db->get('produtos')->row();
    }

    public function add($table, $data)
    {
        $this->db->insert($table, $data);
        if ($this->db->affected_rows() == '1') {
            return true;
        }

        return false;
    }

    public function edit($table, $data, $fieldID, $ID)
    {
        $this->db->where($fieldID, $ID);
        $this->db->update($table, $data);

        if ($this->db->affected_rows() >= 0) {
            return true;
        }

        return false;
    }

    public function delete($table, $fieldID, $ID)
    {
        $this->db->where($fieldID, $ID);
        $this->db->delete($table);
        if ($this->db->affected_rows() == '1') {
            return true;
        }

        return false;
    }

    public function getProximoCodigoAuto(): int
    {
        $maxRow = $this->db->query('SELECT COALESCE(MAX(idProdutos), 0) AS max_id FROM produtos')->row();
        $nextByMax = ((int) ($maxRow->max_id ?? 0)) + 1;
        $statusRow = $this->db->query("SHOW TABLE STATUS LIKE 'produtos'")->row_array();
        $nextByAi = (int) ($statusRow['Auto_increment'] ?? 0);

        return max($nextByMax, $nextByAi, 1);
    }

    public function getProximoCodigoLivre(): int
    {
        $temUm = $this->db->select('idProdutos')->where('idProdutos', 1)->limit(1)->get('produtos')->row();
        if (! $temUm) {
            return 1;
        }
        $row = $this->db->query(
            'SELECT MIN(t1.idProdutos + 1) AS proximo_livre
             FROM produtos t1
             LEFT JOIN produtos t2 ON t2.idProdutos = t1.idProdutos + 1
             WHERE t2.idProdutos IS NULL'
        )->row();
        $gap = (int) ($row->proximo_livre ?? 0);

        return $gap > 0 ? $gap : $this->getProximoCodigoAuto();
    }

    public function codigoProdutoExiste(int $codigo): bool
    {
        if ($codigo <= 0) {
            return false;
        }
        $row = $this->db->select('idProdutos')->where('idProdutos', $codigo)->limit(1)->get('produtos')->row();

        return $row !== null;
    }

    public function count($table, $where = '', $incluirInativos = false, $categoria = '')
    {
        $this->db->from($table);
        $this->aplicarFiltrosProdutos($table, $where, $incluirInativos, $categoria);

        return $this->db->count_all_results();
    }

    /**
     * Lista produtos filtrados e ordenados para prévia/geração de PDF personalizável.
     */
    public function getProdutosParaPdf(array $filtros = [])
    {
        $pesquisa = trim((string) ($filtros['pesquisa'] ?? ''));
        $categoria = trim((string) ($filtros['categoria'] ?? ''));
        $marca = trim((string) ($filtros['marca'] ?? ''));
        $status = trim((string) ($filtros['status'] ?? 'ativos'));
        $estoqueFiltro = trim((string) ($filtros['estoque'] ?? 'todos'));
        $ordem = trim((string) ($filtros['ordem'] ?? 'descricao_asc'));
        $limit = max(0, (int) ($filtros['limit'] ?? 0));

        $idsRaw = $filtros['ids'] ?? [];
        $idsClean = [];
        if (is_array($idsRaw) && ! empty($idsRaw)) {
            $idsClean = array_values(array_unique(array_filter(array_map('intval', $idsRaw), function ($v) {
                return $v > 0;
            })));
        }

        if ($status === 'inativos') {
            $incluirInativos = 'somente';
        } elseif ($status === 'todos') {
            $incluirInativos = true;
        } else {
            $incluirInativos = false;
        }

        $hasVarTable = $this->db->table_exists('produtos_variacoes');
        $aplicarExtras = function () use ($idsClean, $marca, $hasVarTable, $estoqueFiltro) {
            if (! empty($idsClean)) {
                $this->db->where_in('idProdutos', $idsClean);
            }
            if ($marca !== '' && $hasVarTable) {
                $this->db->where(
                    "EXISTS (SELECT 1 FROM produtos_variacoes pv WHERE pv.produtos_id = produtos.idProdutos AND pv.nome LIKE " . $this->db->escape('%' . $marca . '%') . ')',
                    null,
                    false
                );
            }
            if ($estoqueFiltro === 'com_estoque') {
                $this->db->group_start();
                $this->db->where('controla_estoque', 0);
                $this->db->or_where('estoque >', 0);
                $this->db->group_end();
            } elseif ($estoqueFiltro === 'sem_estoque') {
                $this->db->where('controla_estoque', 1);
                $this->db->where('estoque <=', 0);
            } elseif ($estoqueFiltro === 'abaixo_minimo') {
                $this->db->where('controla_estoque', 1);
                $this->db->where('estoqueMinimo >', 0);
                $this->db->where('estoque <= estoqueMinimo', null, false);
            } elseif ($estoqueFiltro === 'sempre_estoque') {
                $this->db->where('controla_estoque', 0);
            }
        };

        $total = 0;
        if ($limit > 0) {
            $this->db->from('produtos');
            $this->aplicarFiltrosProdutos('produtos', $pesquisa, $incluirInativos, $categoria);
            $aplicarExtras();
            $total = (int) $this->db->count_all_results();
        }

        $this->db->select('idProdutos, codDeBarra, descricao, descricao_detalhada, categoria, unidade, precoCompra, precoVenda, estoque, estoqueMinimo, ativo, controla_estoque, tem_variacoes');
        $this->db->from('produtos');
        $this->aplicarFiltrosProdutos('produtos', $pesquisa, $incluirInativos, $categoria);
        $aplicarExtras();

        switch ($ordem) {
            case 'descricao_desc':
                $this->db->order_by('descricao', 'DESC');
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'id_desc':
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'id_asc':
                $this->db->order_by('idProdutos', 'ASC');
                break;

            case 'categoria_asc':
                $this->db->order_by('categoria', 'ASC');
                $this->db->order_by('descricao', 'ASC');
                $this->db->order_by('idProdutos', 'DESC');
                break;

            case 'menor_estoque':
                $this->db->order_by('controla_estoque', 'DESC');
                $this->db->order_by('estoque', 'ASC');
                $this->db->order_by('descricao', 'ASC');
                break;

            case 'maior_estoque':
                $this->db->order_by('controla_estoque', 'DESC');
                $this->db->order_by('estoque', 'DESC');
                $this->db->order_by('descricao', 'ASC');
                break;

            case 'menor_preco':
                $this->db->order_by('precoVenda', 'ASC');
                $this->db->order_by('descricao', 'ASC');
                break;

            case 'maior_preco':
                $this->db->order_by('precoVenda', 'DESC');
                $this->db->order_by('descricao', 'ASC');
                break;

            case 'descricao_asc':
            default:
                $this->db->order_by('descricao', 'ASC');
                $this->db->order_by('idProdutos', 'DESC');
                break;
        }

        if ($limit > 0) {
            $this->db->limit($limit);
        }

        $rows = $this->db->get()->result();
        if ($limit <= 0) {
            $total = count($rows);
        }

        $prodIds = [];
        foreach ($rows as $r) {
            $prodIds[] = (int) $r->idProdutos;
        }
        $varsMap = $this->getVariacoesPorProdutos($prodIds);
        $marcaNorm = $marca !== '' ? $this->normalizarTextoBusca($marca) : '';
        $wordsNorm = [];
        if ($pesquisa !== '') {
            $rawWords = preg_split('/\s+/', $pesquisa) ?: [];
            $wordsNorm = array_values(array_filter(array_map([$this, 'normalizarTextoBusca'], $rawWords), static function ($w) {
                return $w !== '';
            }));
        }

        foreach ($rows as $r) {
            $pid = (int) $r->idProdutos;
            $vars = ! empty($r->tem_variacoes) ? ($varsMap[$pid] ?? []) : [];
            if ($marcaNorm !== '' && ! empty($vars)) {
                $filtradas = array_values(array_filter($vars, function ($v) use ($marcaNorm) {
                    return mb_strpos($this->normalizarTextoBusca($v->nome ?? ''), $marcaNorm) !== false;
                }));
                if (! empty($filtradas)) {
                    $vars = $filtradas;
                }
            }
            if (! empty($wordsNorm) && ! empty($vars)) {
                $baseNorm = $this->normalizarTextoBusca(
                    ($r->codDeBarra ?? '') . ' ' .
                    ($r->descricao ?? '') . ' ' .
                    ($r->descricao_detalhada ?? '') . ' ' .
                    ($r->categoria ?? '')
                );
                $matchedVars = [];
                foreach ($vars as $v) {
                    $varNorm = $baseNorm . ' ' . $this->normalizarTextoBusca($v->nome ?? '');
                    $allMatch = true;
                    foreach ($wordsNorm as $wn) {
                        if (mb_strpos($varNorm, $wn) === false) {
                            $allMatch = false;
                            break;
                        }
                    }
                    if ($allMatch) {
                        $matchedVars[] = $v;
                    }
                }
                if (! empty($matchedVars)) {
                    $vars = $matchedVars;
                } else {
                    $varOnlyWords = array_values(array_filter($wordsNorm, static function ($wn) use ($baseNorm) {
                        return mb_strpos($baseNorm, $wn) === false;
                    }));
                    if (! empty($varOnlyWords)) {
                        $partialVars = array_values(array_filter($vars, function ($v) use ($varOnlyWords) {
                            $vn = $this->normalizarTextoBusca($v->nome ?? '');
                            foreach ($varOnlyWords as $wn) {
                                if (mb_strpos($vn, $wn) !== false) {
                                    return true;
                                }
                            }

                            return false;
                        }));
                        if (! empty($partialVars)) {
                            $vars = $partialVars;
                        }
                    }
                }
            }
            if ($estoqueFiltro !== 'todos' && ! empty($vars)) {
                $varsEst = array_values(array_filter($vars, static function ($v) use ($estoqueFiltro) {
                    $ctrl = ! isset($v->controla_estoque) || (int) $v->controla_estoque === 1;
                    $est = (int) ($v->estoque ?? 0);
                    if ($estoqueFiltro === 'com_estoque') {
                        return ! $ctrl || $est > 0;
                    }
                    if ($estoqueFiltro === 'sem_estoque') {
                        return $ctrl && $est <= 0;
                    }
                    if ($estoqueFiltro === 'sempre_estoque') {
                        return ! $ctrl;
                    }

                    return true;
                }));
                if (! empty($varsEst)) {
                    $vars = $varsEst;
                }
            }
            $r->variacoes = $vars;
        }

        return [
            'itens' => $rows,
            'total' => $total,
        ];
    }

    public function updateEstoque($produto, $quantidade, $operacao = '-', $variacaoId = 0)
    {
        $op = ($operacao === '+') ? '+' : '-';
        $produto = (int) $produto;
        $variacaoId = (int) $variacaoId;

        if ($variacaoId > 0 && $this->db->table_exists('produtos_variacoes')) {
            $var = $this->getVariacaoById($variacaoId);
            if ($var && (int) $var->produtos_id === $produto) {
                if (isset($var->controla_estoque) && (int) $var->controla_estoque === 0) {
                    return true;
                }
                $sqlVar = "UPDATE `produtos_variacoes` SET `estoque` = `estoque` {$op} ? WHERE `id` = ?";
                $this->db->query($sqlVar, [(int) $quantidade, $variacaoId]);
                $this->sincronizarResumoVariacoesProduto($produto);
                $this->desarquivarPedidoCompraSeEstoqueMudou($produto);

                return true;
            }
        }

        if ($this->db->field_exists('controla_estoque', 'produtos')) {
            $row = $this->db->select('controla_estoque')->where('idProdutos', $produto)->limit(1)->get('produtos')->row();
            if ($row && isset($row->controla_estoque) && (int) $row->controla_estoque === 0) {
                return true;
            }
        }
        $sql = "UPDATE produtos set estoque = estoque {$op} ? WHERE idProdutos = ?";
        $res = $this->db->query($sql, [$quantidade, $produto]);
        if ($res) {
            $this->desarquivarPedidoCompraSeEstoqueMudou($produto);
        }

        return $res;
    }

    /**
     * Consulta o estoque atual do produto (ou variação específica).
     */
    public function getEstoqueAtualItem($idProduto, $variacaoId = 0)
    {
        $idProduto = (int) $idProduto;
        $variacaoId = (int) $variacaoId;
        if ($variacaoId > 0 && $this->db->table_exists('produtos_variacoes')) {
            $var = $this->getVariacaoById($variacaoId);
            if ($var && (int) $var->produtos_id === $idProduto) {
                return (int) ($var->estoque ?? 0);
            }
        }
        $prod = $this->db->select('estoque')->where('idProdutos', $idProduto)->limit(1)->get('produtos')->row();

        return $prod ? (int) ($prod->estoque ?? 0) : 0;
    }

    /**
     * Registra uma movimentação de estoque (entrada ou saída) com origem, motivo e variação.
     */
    public function registrarMovimentacaoEstoque(
        $idProduto,
        $tipo,
        $quantidade,
        $estoqueAnterior,
        $estoqueNovo,
        $motivo = '',
        $usuario = '',
        $variacaoId = null,
        $variacaoNome = null,
        $origem = 'ajuste',
        $origemId = null,
        $referencia = ''
    ) {
        $idProduto = (int) $idProduto;
        if ($idProduto <= 0 || ! $this->db->table_exists('produtos_movimentacoes')) {
            return false;
        }
        $this->ensureColumns();

        $origemNorm = strtolower(trim((string) $origem));
        if (! in_array($origemNorm, ['venda', 'os', 'ajuste', 'cadastro'], true)) {
            $origemNorm = 'ajuste';
        }
        $motivoClean = mb_substr(trim((string) $motivo), 0, 255);
        $usuarioClean = mb_substr(trim((string) $usuario), 0, 100);
        $refClean = mb_substr(trim((string) $referencia), 0, 160);
        $varIdInt = ($variacaoId !== null && (int) $variacaoId > 0) ? (int) $variacaoId : null;
        $varNomeClean = $variacaoNome !== null ? mb_substr(trim((string) $variacaoNome), 0, 120) : '';
        if ($varIdInt !== null && $varNomeClean === '' && $this->db->table_exists('produtos_variacoes')) {
            $varObj = $this->getVariacaoById($varIdInt);
            if ($varObj && ! empty($varObj->nome)) {
                $varNomeClean = mb_substr(trim((string) $varObj->nome), 0, 120);
            }
        }

        $payload = [
            'produtos_id' => $idProduto,
            'tipo' => $tipo === 'saida' ? 'saida' : 'entrada',
            'quantidade' => max(0, (int) $quantidade),
            'estoque_anterior' => (int) $estoqueAnterior,
            'estoque_novo' => (int) $estoqueNovo,
            'motivo' => $motivoClean !== '' ? $motivoClean : null,
            'usuario' => $usuarioClean !== '' ? $usuarioClean : null,
        ];
        if ($this->db->field_exists('variacao_id', 'produtos_movimentacoes')) {
            $payload['variacao_id'] = $varIdInt;
        }
        if ($this->db->field_exists('variacao_nome', 'produtos_movimentacoes')) {
            $payload['variacao_nome'] = $varNomeClean !== '' ? $varNomeClean : null;
        }
        if ($this->db->field_exists('origem', 'produtos_movimentacoes')) {
            $payload['origem'] = $origemNorm;
        }
        if ($this->db->field_exists('origem_id', 'produtos_movimentacoes')) {
            $payload['origem_id'] = ($origemId !== null && (int) $origemId > 0) ? (int) $origemId : null;
        }
        if ($this->db->field_exists('referencia', 'produtos_movimentacoes')) {
            $payload['referencia'] = $refClean !== '' ? $refClean : null;
        }

        return $this->db->insert('produtos_movimentacoes', $payload);
    }

    /**
     * Lista ajustes manuais de estoque de um produto ordenados do mais recente ao mais antigo.
     */
    public function getMovimentacoesEstoque($idProduto, $limit = 100)
    {
        $idProduto = (int) $idProduto;
        if ($idProduto <= 0 || ! $this->db->table_exists('produtos_movimentacoes')) {
            return [];
        }

        $this->db->from('produtos_movimentacoes');
        $this->db->where('produtos_id', $idProduto);
        $this->db->order_by('id', 'DESC');
        if ($limit > 0) {
            $this->db->limit((int) $limit);
        }

        return $this->db->get()->result();
    }

    /**
     * Normaliza texto para comparação insensível a maiúsculas e acentos na busca de variações.
     */
    private function normalizarTextoBusca($str)
    {
        $map = [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ];
        return strtr(mb_strtolower((string) $str, 'UTF-8'), $map);
    }

    /**
     * Retorna as variações (marcas/preços) de um produto ordenadas por ordem ASC, id ASC.
     */
    public function getVariacoesProduto($idProduto)
    {
        $idProduto = (int) $idProduto;
        if ($idProduto <= 0 || ! $this->db->table_exists('produtos_variacoes')) {
            return [];
        }

        return $this->db->from('produtos_variacoes')
            ->where('produtos_id', $idProduto)
            ->order_by('ordem', 'ASC')
            ->order_by('id', 'ASC')
            ->get()
            ->result();
    }

    /**
     * Carrega em lote as variações de múltiplos produtos indexadas por produtos_id.
     */
    public function getVariacoesPorProdutos(array $productIds)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if (empty($ids) || ! $this->db->table_exists('produtos_variacoes')) {
            return [];
        }

        $rows = $this->db->from('produtos_variacoes')
            ->where_in('produtos_id', $ids)
            ->order_by('ordem', 'ASC')
            ->order_by('id', 'ASC')
            ->get()
            ->result();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row->produtos_id][] = $row;
        }

        return $grouped;
    }

    /**
     * Busca uma variação específica pelo ID.
     */
    public function getVariacaoById($variacaoId)
    {
        $variacaoId = (int) $variacaoId;
        if ($variacaoId <= 0 || ! $this->db->table_exists('produtos_variacoes')) {
            return null;
        }

        return $this->db->where('id', $variacaoId)->limit(1)->get('produtos_variacoes')->row();
    }

    /**
     * Sincroniza estoque total somado, controle de estoque e preços mínimos
     * na tabela `produtos` a partir das variações cadastradas (preservando o estoqueMinimo do produto).
     */
    public function sincronizarResumoVariacoesProduto($idProduto)
    {
        $idProduto = (int) $idProduto;
        if ($idProduto <= 0) {
            return false;
        }

        $vars = $this->getVariacoesProduto($idProduto);
        if (empty($vars)) {
            return false;
        }

        $contadas = [];
        $precosVenda = [];
        $precosCompra = [];
        foreach ($vars as $v) {
            $precosVenda[] = (float) ($v->precoVenda ?? 0);
            if ($v->precoCompra !== null && $v->precoCompra !== '') {
                $precosCompra[] = (float) $v->precoCompra;
            }
            $ctrl = ! isset($v->controla_estoque) || (int) $v->controla_estoque === 1;
            if ($ctrl) {
                $contadas[] = $v;
            }
        }

        if (! empty($contadas)) {
            $controla = 1;
            $estoqueTotal = 0;
            foreach ($contadas as $vc) {
                $estoqueTotal += (int) ($vc->estoque ?? 0);
            }
        } else {
            $controla = 0;
            $estoqueTotal = 0;
        }

        $minVenda = ! empty($precosVenda) ? round((float) min($precosVenda), 2) : 0.0;
        $minCompra = ! empty($precosCompra) ? round((float) min($precosCompra), 2) : 0.0;

        $atual = $this->db->select('estoque')->where('idProdutos', $idProduto)->limit(1)->get('produtos')->row();
        $estoqueAnterior = $atual ? (int) ($atual->estoque ?? 0) : null;

        $this->db->where('idProdutos', $idProduto)->update('produtos', [
            'controla_estoque' => $controla,
            'estoque' => $estoqueTotal,
            'precoCompra' => number_format($minCompra, 2, '.', ''),
            'precoVenda' => number_format($minVenda, 2, '.', ''),
        ]);

        if ($estoqueAnterior !== null && (int) $estoqueTotal !== $estoqueAnterior) {
            $this->desarquivarPedidoCompraSeEstoqueMudou($idProduto);
        }

        return true;
    }

    /**
     * Persiste variações de um produto preservando IDs existentes quando enviados.
     */
    public function salvarVariacoesProduto($idProduto, array $variacoes)
    {
        $idProduto = (int) $idProduto;
        if ($idProduto <= 0 || ! $this->db->table_exists('produtos_variacoes')) {
            return false;
        }

        $existentes = $this->getVariacoesProduto($idProduto);
        $idsExistentes = [];
        foreach ($existentes as $ex) {
            $idsExistentes[(int) $ex->id] = true;
        }

        $hasImagemCol = in_array('imagem', $this->db->list_fields('produtos_variacoes'), true);
        $idsMantidos = [];
        foreach (array_values($variacoes) as $ordem => $v) {
            $vid = isset($v['id']) ? (int) $v['id'] : 0;
            $nome = mb_substr(trim((string) ($v['nome'] ?? '')), 0, 120);
            if ($nome === '') {
                continue;
            }
            $precoCompra = array_key_exists('precoCompra', $v) && $v['precoCompra'] !== null && $v['precoCompra'] !== ''
                ? round((float) $v['precoCompra'], 2)
                : null;
            $precoVenda = round((float) ($v['precoVenda'] ?? 0), 2);
            $ctrlEst = array_key_exists('controla_estoque', $v) ? ((int) $v['controla_estoque'] === 0 ? 0 : 1) : 1;
            $estAtual = $ctrlEst === 0 ? 0 : (int) ($v['estoque'] ?? 0);
            $estMin = $ctrlEst === 0 ? 0 : max(0, (int) ($v['estoqueMinimo'] ?? 0));

            $payload = [
                'produtos_id' => $idProduto,
                'nome' => $nome,
                'precoCompra' => $precoCompra,
                'precoVenda' => $precoVenda,
                'controla_estoque' => $ctrlEst,
                'estoque' => $estAtual,
                'estoqueMinimo' => $estMin,
                'ordem' => (int) $ordem,
            ];
            if ($hasImagemCol && array_key_exists('imagem', $v)) {
                $imgClean = ltrim(str_replace(['\\', '..'], ['/', ''], trim((string) ($v['imagem'] ?? ''))), '/');
                $payload['imagem'] = $imgClean !== '' ? mb_substr($imgClean, 0, 255) : null;
            }

            if ($vid > 0 && isset($idsExistentes[$vid])) {
                $this->db->where('id', $vid)->where('produtos_id', $idProduto)->update('produtos_variacoes', $payload);
                $idsMantidos[] = $vid;
            } else {
                $this->db->insert('produtos_variacoes', $payload);
                $newId = (int) $this->db->insert_id();
                if ($newId > 0) {
                    $idsMantidos[] = $newId;
                }
            }
        }

        $this->db->where('produtos_id', $idProduto);
        if (! empty($idsMantidos)) {
            $this->db->where_not_in('id', $idsMantidos);
        }
        $this->db->delete('produtos_variacoes');

        if (! empty($idsMantidos)) {
            $this->sincronizarResumoVariacoesProduto($idProduto);
        }

        return true;
    }

    /**
     * Busca produtos (expandindo variações como itens individuais `Descrição - Marca`) para autocomplete de Vendas/OS/Garantias.
     */
    public function buscarParaAutocomplete($q, $somenteSaida = false)
    {
        $q = trim((string) $q);
        if ($q === '') {
            return [];
        }

        $hasVarTable = $this->db->table_exists('produtos_variacoes');
        $words = preg_split('/\s+/', $q);

        $this->db->select('*');
        $this->db->limit(25);
        if ($this->db->field_exists('ativo', 'produtos')) {
            $this->db->where('ativo', 1);
        }
        if ($somenteSaida) {
            $this->db->where('saida', 1);
        }

        $this->db->group_start();
        foreach ($words as $word) {
            $this->db->group_start();
            $this->db->like('codDeBarra', $word);
            $this->db->or_like('descricao', $word);
            if ($this->db->field_exists('descricao_detalhada', 'produtos')) {
                $this->db->or_like('descricao_detalhada', $word);
            }
            if ($hasVarTable) {
                $this->db->or_where("EXISTS (SELECT 1 FROM produtos_variacoes pv WHERE pv.produtos_id = produtos.idProdutos AND pv.nome LIKE " . $this->db->escape('%' . $word . '%') . ")", null, false);
            }
            $this->db->group_end();
        }
        $this->db->group_end();

        $query = $this->db->get('produtos');
        if ($query->num_rows() === 0) {
            return [];
        }

        $rows = $query->result_array();
        $ids = array_column($rows, 'idProdutos');
        $varsMap = $this->getVariacoesPorProdutos($ids);
        $wordsNorm = array_values(array_filter(array_map([$this, 'normalizarTextoBusca'], $words)));

        $rowSet = [];
        foreach ($rows as $row) {
            $pid = (int) $row['idProdutos'];
            $sempreEmEstoque = isset($row['controla_estoque']) && (int) $row['controla_estoque'] === 0;
            $estoqueLabel = $sempreEmEstoque ? 'Sempre em estoque' : $row['estoque'];
            $estoqueVal = $sempreEmEstoque ? 999999 : $row['estoque'];
            $codBar = (string) ($row['codDeBarra'] ?? '');
            $vars = (! empty($row['tem_variacoes']) && ! empty($varsMap[$pid])) ? $varsMap[$pid] : [];

            if (! empty($vars)) {
                $baseNorm = $this->normalizarTextoBusca(
                    $codBar . ' ' .
                    ($row['descricao'] ?? '') . ' ' .
                    ($row['descricao_detalhada'] ?? '')
                );
                $matchedVars = [];
                foreach ($vars as $v) {
                    $varNorm = $baseNorm . ' ' . $this->normalizarTextoBusca($v->nome);
                    $ok = true;
                    foreach ($wordsNorm as $wn) {
                        if (mb_strpos($varNorm, $wn) === false) {
                            $ok = false;
                            break;
                        }
                    }
                    if ($ok) {
                        $matchedVars[] = $v;
                    }
                }
                if (empty($matchedVars)) {
                    $matchedVars = $vars;
                }

                foreach ($matchedVars as $v) {
                    $nomeCompleto = $row['descricao'] . ' - ' . $v->nome;
                    $precoVendaDot = number_format((float) $v->precoVenda, 2, '.', '');
                    $precoCompraDot = ($v->precoCompra !== null && $v->precoCompra !== '')
                        ? number_format((float) $v->precoCompra, 2, '.', '')
                        : number_format((float) ($row['precoCompra'] ?? 0), 2, '.', '');
                    $varSempre = isset($v->controla_estoque) && (int) $v->controla_estoque === 0;
                    $varEstLabel = $varSempre ? 'Sempre em estoque' : (int) ($v->estoque ?? 0);
                    $varEstVal = $varSempre ? 999999 : (int) ($v->estoque ?? 0);
                    $rowSet[] = [
                        'label' => $nomeCompleto . ' | Preço: R$ ' . number_format((float) $v->precoVenda, 2, ',', '.') . ' | Estoque: ' . $varEstLabel,
                        'value' => $nomeCompleto,
                        'id' => $pid,
                        'variacao_id' => (int) $v->id,
                        'variacao_nome' => (string) $v->nome,
                        'preco' => $precoVendaDot,
                        'preco_compra' => $precoCompraDot,
                        'estoque' => $varEstVal,
                        'codbar' => $codBar,
                    ];
                    if (count($rowSet) >= 40) {
                        break 2;
                    }
                }
            } else {
                $rowSet[] = [
                    'label' => $row['descricao'] . ' | Preço: R$ ' . number_format((float) $row['precoVenda'], 2, ',', '.') . ' | Estoque: ' . $estoqueLabel,
                    'value' => $row['descricao'],
                    'id' => $pid,
                    'variacao_id' => 0,
                    'variacao_nome' => '',
                    'preco' => number_format((float) $row['precoVenda'], 2, '.', ''),
                    'preco_compra' => number_format((float) ($row['precoCompra'] ?? 0), 2, '.', ''),
                    'estoque' => $estoqueVal,
                    'codbar' => $codBar,
                ];
                if (count($rowSet) >= 40) {
                    break;
                }
            }
        }

        return $rowSet;
    }

    /**
     * Retorna o histórico de vendas de um determinado produto (ordenado da última venda para as anteriores).
     */
    public function getHistoricoVendas($idProduto, $limit = 100)
    {
        $idProduto = (int) $idProduto;
        if ($idProduto <= 0) {
            return [];
        }

        $selectCols = '
            itens_de_vendas.idItens,
            itens_de_vendas.quantidade,
            itens_de_vendas.preco,
            itens_de_vendas.subTotal,
            itens_de_vendas.produtos_id,';
        if ($this->db->field_exists('variacao_nome', 'itens_de_vendas')) {
            $selectCols .= '
            itens_de_vendas.variacao_nome,';
        }
        if ($this->db->field_exists('preco_compra', 'itens_de_vendas')) {
            $selectCols .= '
            itens_de_vendas.preco_compra AS item_preco_compra,';
        }
        if ($this->db->field_exists('criado_em', 'itens_de_vendas')) {
            $selectCols .= '
            itens_de_vendas.criado_em,';
        }
        $selectCols .= '
            vendas.idVendas,
            vendas.dataVenda,
            vendas.status,
            vendas.faturado,
            vendas.valorTotal,
            vendas.desconto,
            vendas.valor_desconto,
            vendas.tipo_desconto,
            vendas.lancamentos_id,
            vendas.clientes_id,
            clientes.nomeCliente,
            usuarios.nome AS usuario_nome
        ';
        $this->db->select($selectCols);
        $this->db->from('itens_de_vendas');
        $this->db->join('vendas', 'vendas.idVendas = itens_de_vendas.vendas_id');
        $this->db->join('clientes', 'clientes.idClientes = vendas.clientes_id', 'left');
        $this->db->join('usuarios', 'usuarios.idUsuarios = vendas.usuarios_id', 'left');
        $this->db->where('itens_de_vendas.produtos_id', $idProduto);
        $this->db->order_by('vendas.dataVenda', 'DESC');
        $this->db->order_by('vendas.idVendas', 'DESC');
        $this->db->order_by('itens_de_vendas.idItens', 'DESC');
        if ($limit > 0) {
            $this->db->limit((int) $limit);
        }

        $rows = $this->db->get()->result();
        if (empty($rows)) {
            return [];
        }

        $resumoPorVenda = [];
        foreach ($rows as $r) {
            $vid = (int) $r->idVendas;
            if (! isset($resumoPorVenda[$vid])) {
                $resumoPorVenda[$vid] = $this->getResumoLancamentosVenda($vid, $r->lancamentos_id ?? null);
            }
            $resumo = $resumoPorVenda[$vid];
            $r->despesa_valor = $resumo['despesa_total'];
            $r->despesa_pago = $resumo['despesa_pago'];
            $r->despesa_pendente = $resumo['despesa_pendente'];
            $r->despesa_baixado = $resumo['despesa_baixado'];
            $r->receita_pago = $resumo['receita_pago'];
            $r->receita_pendente = $resumo['receita_pendente'];
            $r->receita_baixado = $resumo['receita_baixado'];
        }

        return $rows;
    }

    /**
     * Busca histórico de saídas de um produto em Ordens de Serviço.
     */
    public function getHistoricoOs($idProduto, $limit = 100)
    {
        $idProduto = (int) $idProduto;
        if ($idProduto <= 0 || ! $this->db->table_exists('produtos_os')) {
            return [];
        }

        $selectCols = '
            produtos_os.idProdutos_os,
            produtos_os.quantidade,
            produtos_os.preco,
            produtos_os.subTotal,
            produtos_os.produtos_id,';
        if ($this->db->field_exists('desconto', 'produtos_os')) {
            $selectCols .= '
            produtos_os.desconto,
            produtos_os.tipo_desconto,';
        }
        if ($this->db->field_exists('variacao_id', 'produtos_os')) {
            $selectCols .= '
            produtos_os.variacao_id,';
        }
        if ($this->db->field_exists('variacao_nome', 'produtos_os')) {
            $selectCols .= '
            produtos_os.variacao_nome,';
        }
        if ($this->db->field_exists('preco_compra', 'produtos_os')) {
            $selectCols .= '
            produtos_os.preco_compra AS item_preco_compra,';
        }
        if ($this->db->field_exists('criado_em', 'produtos_os')) {
            $selectCols .= '
            produtos_os.criado_em,';
        }
        $selectCols .= '
            os.idOs,
            os.dataInicial,
            os.dataFinal,
            os.status,
            os.faturado,
            os.valorTotal,
            os.desconto AS desconto_os,
            os.valor_desconto AS valor_desconto_os,
            os.tipo_desconto AS tipo_desconto_os,
            os.lancamento,
            os.clientes_id,
            clientes.nomeCliente,
            usuarios.nome AS usuario_nome
        ';
        $this->db->select($selectCols);
        $this->db->from('produtos_os');
        $this->db->join('os', 'os.idOs = produtos_os.os_id');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id', 'left');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id', 'left');
        $this->db->where('produtos_os.produtos_id', $idProduto);
        $this->db->order_by('os.dataInicial', 'DESC');
        $this->db->order_by('os.idOs', 'DESC');
        $this->db->order_by('produtos_os.idProdutos_os', 'DESC');
        if ($limit > 0) {
            $this->db->limit((int) $limit);
        }

        $rows = $this->db->get()->result();
        if (empty($rows)) {
            return [];
        }

        $resumoPorOs = [];
        foreach ($rows as $r) {
            $oid = (int) $r->idOs;
            if (! isset($resumoPorOs[$oid])) {
                $resumoPorOs[$oid] = $this->getResumoLancamentosOs($oid, $r->lancamento ?? null);
            }
            $resumo = $resumoPorOs[$oid];
            $r->despesa_valor = $resumo['despesa_total'];
            $r->despesa_pago = $resumo['despesa_pago'];
            $r->despesa_pendente = $resumo['despesa_pendente'];
            $r->despesa_baixado = $resumo['despesa_baixado'];
            $r->receita_pago = $resumo['receita_pago'];
            $r->receita_pendente = $resumo['receita_pendente'];
            $r->receita_baixado = $resumo['receita_baixado'];
        }

        return $rows;
    }

    /**
     * Busca os lançamentos de despesa de custo de produtos associados a uma O.S.
     */
    public function getLancamentosDespesaProdutosOs($idOs)
    {
        $idOs = (int) $idOs;
        if ($idOs <= 0 || ! $this->db->table_exists('lancamentos')) {
            return [];
        }

        $this->db->from('lancamentos');
        $this->db->where('tipo', 'despesa');
        $this->db->group_start();
        if ($this->db->field_exists('os_id', 'lancamentos')) {
            $this->db->group_start();
            $this->db->where('os_id', $idOs);
            $this->db->not_like('descricao', ' - Serviços');
            $this->db->group_end();
            $this->db->or_where('descricao', 'OS Nº ' . $idOs . ' - Produtos');
        } else {
            $this->db->where('descricao', 'OS Nº ' . $idOs . ' - Produtos');
        }
        $this->db->or_like('descricao', 'OS Nº ' . $idOs . ' - Produtos (', 'after');
        $this->db->group_end();
        $this->db->order_by('baixado', 'DESC');
        $this->db->order_by('idLancamentos', 'ASC');

        return $this->db->get()->result();
    }

    /**
     * Busca os lançamentos de receita associados a uma O.S. (pendentes primeiro).
     */
    public function getLancamentosReceitaOs($idOs, $lancamentoId = null)
    {
        $idOs = (int) $idOs;
        if ($idOs <= 0 || ! $this->db->table_exists('lancamentos')) {
            return [];
        }

        $this->db->from('lancamentos');
        $this->db->where('tipo', 'receita');
        $this->db->group_start();
        if ($this->db->field_exists('os_id', 'lancamentos')) {
            $this->db->where('os_id', $idOs);
        } else {
            $this->db->where('1 = 0', null, false);
        }
        if (! empty($lancamentoId)) {
            $this->db->or_where('idLancamentos', (int) $lancamentoId);
        }
        $this->db->or_where('descricao', 'Fatura de OS - #' . $idOs);
        $this->db->or_like('descricao', 'Fatura de OS - #' . $idOs . ' (', 'after');
        $this->db->or_where('descricao', 'OS Nº ' . $idOs);
        $this->db->or_like('descricao', 'OS Nº ' . $idOs . ' Parc', 'after');
        $this->db->or_like('descricao', 'OS Nº ' . $idOs . ' - ', 'after');
        $this->db->or_like('descricao', 'OS Nº ' . $idOs . ' (', 'after');
        $this->db->group_end();
        $this->db->order_by('baixado', 'ASC');
        $this->db->order_by('idLancamentos', 'DESC');

        return $this->db->get()->result();
    }

    /**
     * Busca os lançamentos de despesa de custo associados a uma venda.
     */
    public function getLancamentosDespesaVenda($idVendas)
    {
        $idVendas = (int) $idVendas;
        if ($idVendas <= 0 || ! $this->db->table_exists('lancamentos')) {
            return [];
        }

        $this->db->from('lancamentos');
        $this->db->where('tipo', 'despesa');
        $this->db->group_start();
        $this->db->where('vendas_id', $idVendas);
        $this->db->or_where('descricao', 'Venda Nº ' . $idVendas . ' - Produtos');
        $this->db->or_like('descricao', 'Venda Nº ' . $idVendas . ' - Produtos (', 'after');
        $this->db->group_end();
        $this->db->order_by('baixado', 'DESC');
        $this->db->order_by('idLancamentos', 'ASC');

        return $this->db->get()->result();
    }

    /**
     * Busca os lançamentos de receita associados a uma venda (pendentes primeiro).
     */
    public function getLancamentosReceitaVenda($idVendas, $lancamentosId = null)
    {
        $idVendas = (int) $idVendas;
        if ($idVendas <= 0 || ! $this->db->table_exists('lancamentos')) {
            return [];
        }

        $this->db->from('lancamentos');
        $this->db->where('tipo', 'receita');
        $this->db->group_start();
        $this->db->where('vendas_id', $idVendas);
        if (! empty($lancamentosId)) {
            $this->db->or_where('idLancamentos', (int) $lancamentosId);
        }
        $this->db->or_where('descricao', 'Fatura de Venda - #' . $idVendas);
        $this->db->or_like('descricao', 'Fatura de Venda - #' . $idVendas . ' (', 'after');
        $this->db->or_where('descricao', 'Venda Nº ' . $idVendas);
        $this->db->or_like('descricao', 'Venda Nº ' . $idVendas . ' - ', 'after');
        $this->db->or_like('descricao', 'Venda Nº ' . $idVendas . ' (', 'after');
        $this->db->group_end();
        $this->db->order_by('baixado', 'ASC');
        $this->db->order_by('idLancamentos', 'DESC');

        return $this->db->get()->result();
    }

    /**
     * Calcula o valor líquido efetivo de um registro em `lancamentos`.
     */
    public function calcularLiquidoLancamento($lanc)
    {
        if (! $lanc) {
            return 0.0;
        }

        $valorDesconto = isset($lanc->valor_desconto) ? (float) $lanc->valor_desconto : 0.0;
        if ($valorDesconto > 0) {
            return round($valorDesconto, 2);
        }

        $valor = isset($lanc->valor) ? (float) $lanc->valor : 0.0;
        $desconto = isset($lanc->desconto) ? (float) $lanc->desconto : 0.0;
        if ($desconto > 0) {
            if (($lanc->tipo_desconto ?? '') === 'porcento') {
                return round(max(0.0, $valor - ($valor * $desconto / 100)), 2);
            }

            return round(max(0.0, $valor - $desconto), 2);
        }

        return round(max(0.0, $valor), 2);
    }

    private function montarResumoLancamentos(array $despesas, array $receitas)
    {
        $despPago = 0.0;
        $despPend = 0.0;
        foreach ($despesas as $d) {
            $val = $this->calcularLiquidoLancamento($d);
            if ((int) $d->baixado === 1) {
                $despPago += $val;
            } else {
                $despPend += $val;
            }
        }

        $recPago = 0.0;
        $recPend = 0.0;
        foreach ($receitas as $rec) {
            $val = $this->calcularLiquidoLancamento($rec);
            if ((int) $rec->baixado === 1) {
                $recPago += $val;
            } else {
                $recPend += $val;
            }
        }

        $despStatus = 0;
        if ($despPago > 0.004 && $despPend <= 0.004) {
            $despStatus = 1;
        } elseif ($despPago > 0.004 && $despPend > 0.004) {
            $despStatus = 2;
        }

        $recStatus = 0;
        if ($recPago > 0.004 && $recPend <= 0.004) {
            $recStatus = 1;
        } elseif ($recPago > 0.004 && $recPend > 0.004) {
            $recStatus = 2;
        }

        return [
            'despesa_total' => round($despPago + $despPend, 2),
            'despesa_pago' => round($despPago, 2),
            'despesa_pendente' => round($despPend, 2),
            'despesa_baixado' => $despStatus,
            'receita_total' => round($recPago + $recPend, 2),
            'receita_pago' => round($recPago, 2),
            'receita_pendente' => round($recPend, 2),
            'receita_baixado' => $recStatus,
        ];
    }

    /**
     * Resume valores pagos e pendentes das receitas e despesas vinculadas a uma venda.
     */
    public function getResumoLancamentosVenda($idVendas, $lancamentosId = null)
    {
        return $this->montarResumoLancamentos(
            $this->getLancamentosDespesaVenda($idVendas),
            $this->getLancamentosReceitaVenda($idVendas, $lancamentosId)
        );
    }

    /**
     * Resume valores pagos e pendentes das receitas e despesas de produtos vinculadas a uma O.S.
     */
    public function getResumoLancamentosOs($idOs, $lancamentoId = null)
    {
        return $this->montarResumoLancamentos(
            $this->getLancamentosDespesaProdutosOs($idOs),
            $this->getLancamentosReceitaOs($idOs, $lancamentoId)
        );
    }

    /**
     * Retorna a lista de categorias configuradas para os produtos.
     */
    public function getCategorias()
    {
        if (! $this->db->table_exists('configuracoes')) {
            return self::$categoriasPadrao;
        }

        $row = $this->db->where('config', 'produtos_categorias')->limit(1)->get('configuracoes')->row();
        if (! $row) {
            return self::$categoriasPadrao;
        }

        $decoded = json_decode((string) $row->valor, true);
        if (! is_array($decoded)) {
            return [];
        }

        $limpas = [];
        foreach ($decoded as $cat) {
            $nome = trim((string) $cat);
            if ($nome !== '' && ! in_array($nome, $limpas, true)) {
                $limpas[] = $nome;
            }
        }

        return $limpas;
    }

    /**
     * Persiste a lista de categorias de produtos em `configuracoes`.
     */
    public function saveCategorias(array $categorias)
    {
        $limpas = [];
        foreach ($categorias as $cat) {
            $nome = mb_substr(trim((string) $cat), 0, 100);
            if ($nome !== '' && ! in_array($nome, $limpas, true)) {
                $limpas[] = $nome;
            }
        }

        $json = json_encode(array_values($limpas), JSON_UNESCAPED_UNICODE);

        if ($this->db->table_exists('configuracoes')) {
            $exists = $this->db->where('config', 'produtos_categorias')->count_all_results('configuracoes');
            if ($exists > 0) {
                $ok = $this->db->where('config', 'produtos_categorias')->update('configuracoes', ['valor' => $json]);
            } else {
                $ok = $this->db->insert('configuracoes', ['config' => 'produtos_categorias', 'valor' => $json]);
            }

            $CI = &get_instance();
            if (isset($CI->data['configuration'])) {
                $CI->data['configuration']['produtos_categorias'] = $json;
            }

            return (bool) $ok;
        }

        return false;
    }

    /**
     * Adiciona uma categoria se ainda não existir (comparação case-insensitive).
     */
    public function adicionarCategoria($nome)
    {
        $nome = mb_substr(trim((string) $nome), 0, 100);
        $atuais = $this->getCategorias();
        if ($nome !== '') {
            $existe = false;
            foreach ($atuais as $c) {
                if (mb_strtolower($c) === mb_strtolower($nome)) {
                    $existe = true;
                    break;
                }
            }
            if (! $existe) {
                $atuais[] = $nome;
                $this->saveCategorias($atuais);
            }
        }

        return $this->getCategorias();
    }

    /**
     * Remove uma categoria existente (inclusive padrão).
     */
    public function removerCategoria($nome)
    {
        $nome = trim((string) $nome);
        $atuais = $this->getCategorias();
        $novas = [];
        foreach ($atuais as $c) {
            if ($c !== $nome) {
                $novas[] = $c;
            }
        }
        $this->saveCategorias($novas);

        return $this->getCategorias();
    }

    /**
     * Calcula a bandeira de prioridade com base no estoque atual e estoque mínimo.
     */
    public function calcularBandeiraEstoque($estoque, $estoqueMinimo, $controlaEstoque = 1)
    {
        if ((int) $controlaEstoque === 0 || (int) $estoqueMinimo <= 0) {
            return [
                'cor' => '',
                'prioridade' => 99,
                'rotulo' => '',
                'titulo' => '',
                'falta' => 0,
            ];
        }

        $min = (int) $estoqueMinimo;
        $est = (int) $estoque;

        $limiteAzul = max($min + 1, (int) round($min * 1.20, 0, PHP_ROUND_HALF_UP));
        $limiteAmarelo = ($min === 2) ? 2 : (int) round($min * 0.70, 0, PHP_ROUND_HALF_UP);

        if ($est < $limiteAmarelo) {
            $cor = 'vermelha';
            $prioridade = 1;
            $rotulo = 'Crítico';
            $titulo = "Estoque crítico ({$est} / mín. {$min})";
        } elseif ($est <= $min) {
            $cor = 'amarela';
            $prioridade = 2;
            $rotulo = 'Atenção';
            $titulo = "No limite ou abaixo do mínimo ({$est} / mín. {$min})";
        } elseif ($est <= $limiteAzul) {
            $cor = 'azul';
            $prioridade = 3;
            $rotulo = 'OK';
            $titulo = "Estoque OK: até 20% acima do mínimo ({$est} / mín. {$min})";
        } else {
            $cor = 'verde';
            $prioridade = 4;
            $rotulo = 'Bom';
            $titulo = "Estoque bom ({$est} / mín. {$min})";
        }

        return [
            'cor' => $cor,
            'prioridade' => $prioridade,
            'rotulo' => $rotulo,
            'titulo' => $titulo,
            'falta' => max(0, $min - $est),
        ];
    }

    /**
     * Desarquiva automaticamente produtos no Pedido de Compra cuja regra expirou (dias)
     * ou cujo estoque atual divergiu da referência gravada no momento do arquivamento.
     */
    public function processarDesarquivamentoAutomatico()
    {
        if (! $this->db->table_exists('produtos') || ! $this->db->field_exists('pc_arquivado', 'produtos')) {
            return false;
        }

        $agoraSql = date('Y-m-d H:i:s');

        $this->db->query(
            "UPDATE `produtos`
             SET `pc_arquivado` = 0,
                 `pc_arquivado_tipo` = NULL,
                 `pc_arquivado_ate` = NULL,
                 `pc_arquivado_estoque_ref` = NULL,
                 `pc_arquivado_em` = NULL
             WHERE `pc_arquivado` = 1
               AND `pc_arquivado_tipo` = 'dias'
               AND `pc_arquivado_ate` IS NOT NULL
               AND `pc_arquivado_ate` <= ?",
            [$agoraSql]
        );

        $this->db->query(
            "UPDATE `produtos`
             SET `pc_arquivado` = 0,
                 `pc_arquivado_tipo` = NULL,
                 `pc_arquivado_ate` = NULL,
                 `pc_arquivado_estoque_ref` = NULL,
                 `pc_arquivado_em` = NULL
             WHERE `pc_arquivado` = 1
               AND `pc_arquivado_tipo` = 'estoque'
               AND `pc_arquivado_estoque_ref` IS NOT NULL
               AND `estoque` <> `pc_arquivado_estoque_ref`"
        );

        return true;
    }

    /**
     * Desarquiva imediatamente um produto caso esteja arquivado com a regra 'estoque'.
     */
    public function desarquivarPedidoCompraSeEstoqueMudou($idProduto)
    {
        $idProduto = (int) $idProduto;
        if ($idProduto <= 0 || ! $this->db->table_exists('produtos') || ! $this->db->field_exists('pc_arquivado', 'produtos')) {
            return false;
        }

        $this->db->query(
            "UPDATE `produtos`
             SET `pc_arquivado` = 0,
                 `pc_arquivado_tipo` = NULL,
                 `pc_arquivado_ate` = NULL,
                 `pc_arquivado_estoque_ref` = NULL,
                 `pc_arquivado_em` = NULL
             WHERE `idProdutos` = ?
               AND `pc_arquivado` = 1
               AND `pc_arquivado_tipo` = 'estoque'",
            [$idProduto]
        );

        return $this->db->affected_rows() > 0;
    }

    /**
     * Monta rótulos e metadados resumidos da regra de arquivamento no Pedido de Compra.
     */
    public function formatarResumoArquivamento($row)
    {
        $arq = ($row && isset($row->pc_arquivado)) ? (int) $row->pc_arquivado : 0;
        if ($arq !== 1) {
            return [
                'pc_arquivado' => 0,
                'pc_arquivado_tipo' => '',
                'pc_arquivado_ate' => '',
                'pc_arquivado_dias' => 7,
                'pc_arquivado_estoque_ref' => null,
                'pc_arquivado_label' => '',
                'pc_arquivado_resumo' => '',
            ];
        }

        $tipoRaw = (string) ($row->pc_arquivado_tipo ?? 'permanente');
        $tipo = in_array($tipoRaw, ['permanente', 'dias', 'estoque'], true) ? $tipoRaw : 'permanente';
        $ate = (string) ($row->pc_arquivado_ate ?? '');
        $estRef = (isset($row->pc_arquivado_estoque_ref) && $row->pc_arquivado_estoque_ref !== null)
            ? (int) $row->pc_arquivado_estoque_ref
            : null;
        $dias = 7;

        if ($tipo === 'dias') {
            $tsAte = $ate !== '' ? strtotime($ate) : false;
            $dias = $tsAte ? max(1, (int) ceil(($tsAte - time()) / 86400)) : 7;
            $dataBr = $tsAte ? date('d/m', $tsAte) : '';
            $dataFull = $tsAte ? date('d/m/Y H:i', $tsAte) : '';
            $label = $dataBr !== '' ? "Até {$dataBr} ({$dias}d)" : "{$dias}d";
            $resumo = 'Desarquiva automaticamente em ' . ($dataFull !== '' ? $dataFull : "{$dias} dia(s)");
        } elseif ($tipo === 'estoque') {
            $refShow = $estRef !== null ? $estRef : (int) ($row->estoque ?? 0);
            $label = 'Mudança de est.';
            $resumo = "Desarquiva automaticamente quando o estoque mudar de {$refShow} un.";
        } else {
            $label = 'Permanente';
            $resumo = 'Permanece arquivado até você desarquivar manualmente';
        }

        return [
            'pc_arquivado' => 1,
            'pc_arquivado_tipo' => $tipo,
            'pc_arquivado_ate' => $ate,
            'pc_arquivado_dias' => $dias,
            'pc_arquivado_estoque_ref' => $estRef,
            'pc_arquivado_label' => $label,
            'pc_arquivado_resumo' => $resumo,
        ];
    }

    /**
     * Arquiva um produto no Pedido de Compra com a regra escolhida ('permanente', 'dias' ou 'estoque').
     */
    public function arquivarProdutoPedidoCompra($idProduto, $tipo = 'permanente', $dias = 0)
    {
        $idProduto = (int) $idProduto;
        $produto = $this->getById($idProduto);
        if (! $produto) {
            return false;
        }

        $tipoClean = in_array((string) $tipo, ['permanente', 'dias', 'estoque'], true) ? (string) $tipo : 'permanente';
        $ate = null;
        $estRef = null;

        if ($tipoClean === 'dias') {
            $diasClean = max(1, min(3650, (int) $dias));
            $ate = date('Y-m-d H:i:s', strtotime("+{$diasClean} days"));
        } elseif ($tipoClean === 'estoque') {
            $estRef = (int) ($produto->estoque ?? 0);
        }

        $payload = [
            'pc_arquivado' => 1,
            'pc_arquivado_tipo' => $tipoClean,
            'pc_arquivado_ate' => $ate,
            'pc_arquivado_estoque_ref' => $estRef,
            'pc_arquivado_em' => date('Y-m-d H:i:s'),
        ];

        $this->db->where('idProdutos', $idProduto)->update('produtos', $payload);
        $atualizado = $this->getById($idProduto);

        return $this->formatarResumoArquivamento($atualizado);
    }

    /**
     * Desarquiva manualmente um produto no Pedido de Compra.
     */
    public function desarquivarProdutoPedidoCompra($idProduto)
    {
        $idProduto = (int) $idProduto;
        if ($idProduto <= 0) {
            return false;
        }

        $this->db->where('idProdutos', $idProduto)->update('produtos', [
            'pc_arquivado' => 0,
            'pc_arquivado_tipo' => null,
            'pc_arquivado_ate' => null,
            'pc_arquivado_estoque_ref' => null,
            'pc_arquivado_em' => null,
        ]);

        return $this->db->affected_rows() >= 0;
    }

    /**
     * Calcula o percentual de lucro ('markup' ou 'margemLucro') a partir do preço de compra e venda.
     */
    public function calcularLucroPercentual($precoCompra, $precoVenda, $tipoLucro = 'markup')
    {
        $compra = (float) $precoCompra;
        $venda = (float) $precoVenda;
        if ($compra <= 0 || $venda <= 0) {
            return 0.0;
        }

        if ($tipoLucro === 'margemLucro') {
            return round((1 - ($compra / $venda)) * 100, 2);
        }

        return round((($venda / $compra) - 1) * 100, 2);
    }

    /**
     * Retorna contadores globais de itens comprados (pendentes e conferidos).
     */
    public function contarCompradosPedidoCompra()
    {
        if (! $this->db->table_exists('pedido_compra_comprados')) {
            return ['pendentes' => 0, 'conferidos' => 0];
        }

        $pendentes = (int) $this->db->where('status', 'pendente')->count_all_results('pedido_compra_comprados');
        $conferidos = (int) $this->db->where('status', 'conferido')->count_all_results('pedido_compra_comprados');

        return [
            'pendentes' => $pendentes,
            'conferidos' => $conferidos,
        ];
    }

    /**
     * Busca um registro da fila/histórico de peças compradas pelo ID.
     */
    public function getCompradoPedidoCompraById($id)
    {
        $id = (int) $id;
        if ($id <= 0 || ! $this->db->table_exists('pedido_compra_comprados')) {
            return null;
        }

        return $this->db->where('id', $id)->limit(1)->get('pedido_compra_comprados')->row();
    }

    /**
     * Lista peças compradas pendentes de conferência ou já conferidas, com resumo e variações do produto.
     */
    public function getCompradosPedidoCompra(array $filtros = [])
    {
        if (! $this->db->table_exists('pedido_compra_comprados')) {
            return [
                'itens' => [],
                'resumo' => ['total_itens' => 0, 'total_pecas' => 0, 'valor_total_custo' => 0.0, 'valor_total_venda' => 0.0],
                'contadores' => ['pendentes' => 0, 'conferidos' => 0],
            ];
        }

        $statusFiltro = (($filtros['status'] ?? 'pendente') === 'conferido') ? 'conferido' : 'pendente';
        $pesquisa = trim((string) ($filtros['pesquisa'] ?? ''));
        $categoria = trim((string) ($filtros['categoria'] ?? ''));
        $fornecedor = trim((string) ($filtros['fornecedor'] ?? ''));
        $dataInicio = trim((string) ($filtros['data_inicio'] ?? ''));
        $dataFim = trim((string) ($filtros['data_fim'] ?? ''));
        $ordem = trim((string) ($filtros['ordem'] ?? ''));
        $idsRaw = $filtros['ids'] ?? [];
        $idsClean = [];
        if (is_array($idsRaw) && ! empty($idsRaw)) {
            $idsClean = array_values(array_unique(array_filter(array_map('intval', $idsRaw), function ($v) {
                return $v > 0;
            })));
        }

        $this->db->select(
            'pcc.*, '
            . 'p.codDeBarra, p.descricao, p.categoria, p.estoque AS produto_estoque, '
            . 'p.estoqueMinimo AS produto_estoque_minimo, p.precoCompra AS produto_preco_compra, '
            . 'p.precoVenda AS produto_preco_venda, p.controla_estoque AS produto_controla_estoque, '
            . 'p.tem_variacoes AS produto_tem_variacoes, p.ativo AS produto_ativo, '
            . 'pv.nome AS pv_nome_atual, pv.estoque AS pv_estoque_atual, '
            . 'pv.precoCompra AS pv_preco_compra_atual, pv.precoVenda AS pv_preco_venda_atual, '
            . 'pv.controla_estoque AS pv_controla_estoque'
        );
        $this->db->from('pedido_compra_comprados pcc');
        $this->db->join('produtos p', 'p.idProdutos = pcc.produtos_id');
        $this->db->join('produtos_variacoes pv', 'pv.id = pcc.variacao_id', 'left');
        $this->db->where('pcc.status', $statusFiltro);

        if (! empty($idsClean)) {
            $this->db->where_in('pcc.id', $idsClean);
        }

        if ($categoria !== '') {
            if ($categoria === '__sem_categoria__') {
                $this->db->group_start();
                $this->db->where('p.categoria IS NULL', null, false);
                $this->db->or_where('p.categoria', '');
                $this->db->group_end();
            } else {
                $this->db->where('p.categoria', $categoria);
            }
        }

        if ($fornecedor !== '') {
            $this->db->like('pcc.fornecedor_obs', $fornecedor);
        }

        $dateCol = ($statusFiltro === 'conferido') ? 'pcc.conferido_em' : 'pcc.created_at';
        if ($dataInicio !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicio)) {
            $this->db->where($dateCol . ' >=', $dataInicio . ' 00:00:00');
        }
        if ($dataFim !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFim)) {
            $this->db->where($dateCol . ' <=', $dataFim . ' 23:59:59');
        }

        if ($pesquisa !== '') {
            $words = preg_split('/\s+/', $pesquisa);
            $this->db->group_start();
            foreach ($words as $word) {
                $this->db->group_start();
                $this->db->like('p.descricao', $word);
                $this->db->or_like('pcc.nova_descricao', $word);
                $this->db->or_like('p.codDeBarra', $word);
                $this->db->or_like('pcc.novo_cod_barra', $word);
                $this->db->or_like('p.categoria', $word);
                $this->db->or_like('pcc.nova_categoria', $word);
                $this->db->or_like('pcc.variacao_nome', $word);
                $this->db->or_like('pcc.nova_variacao_nome', $word);
                $this->db->or_like('pcc.fornecedor_obs', $word);
                $this->db->group_end();
            }
            $this->db->group_end();
        }

        if ($ordem === 'conferido_asc') {
            $this->db->order_by('pcc.conferido_em', 'ASC');
            $this->db->order_by('pcc.id', 'ASC');
        } elseif ($ordem === 'descricao_asc') {
            $this->db->order_by('p.descricao', 'ASC');
            $this->db->order_by('pcc.conferido_em', 'DESC');
            $this->db->order_by('pcc.id', 'DESC');
        } elseif ($ordem === 'descricao_desc') {
            $this->db->order_by('p.descricao', 'DESC');
            $this->db->order_by('pcc.conferido_em', 'DESC');
            $this->db->order_by('pcc.id', 'DESC');
        } elseif ($ordem === 'categoria_asc') {
            $this->db->order_by('p.categoria', 'ASC');
            $this->db->order_by('p.descricao', 'ASC');
            $this->db->order_by('pcc.conferido_em', 'DESC');
        } elseif ($statusFiltro === 'conferido') {
            $this->db->order_by('pcc.conferido_em', 'DESC');
            $this->db->order_by('pcc.id', 'DESC');
        } else {
            $this->db->order_by('pcc.id', 'DESC');
        }

        if (array_key_exists('limit', $filtros)) {
            $limitVal = (int) $filtros['limit'];
            if ($limitVal > 0) {
                $this->db->limit($limitVal);
            }
        } elseif ($statusFiltro === 'conferido') {
            $this->db->limit(200);
        }

        $rows = $this->db->get()->result();

        $prodIds = [];
        foreach ($rows as $r) {
            $prodIds[] = (int) $r->produtos_id;
        }
        $varsMap = $this->getVariacoesPorProdutos($prodIds);

        $totalPecas = 0;
        $valorTotalCusto = 0.0;
        $valorTotalVenda = 0.0;

        foreach ($rows as $r) {
            $pid = (int) $r->produtos_id;
            $r->variacoes = ! empty($r->produto_tem_variacoes) ? ($varsMap[$pid] ?? []) : [];

            $qtd = max(1, (int) ($r->quantidade_comprada ?? 1));
            $custo = (float) ($r->preco_compra ?? 0);
            $venda = (float) ($r->preco_venda ?? 0);
            $totalPecas += $qtd;
            $valorTotalCusto += ($qtd * $custo);
            $valorTotalVenda += ($qtd * $venda);

            if ($statusFiltro === 'pendente') {
                $novaVarNome = trim((string) ($r->nova_variacao_nome ?? ''));
                $vid = (int) ($r->variacao_id ?? 0);

                if ($novaVarNome !== '' && $vid <= 0) {
                    $estAtual = 0;
                    $custoRef = (float) ($r->preco_compra_anterior ?? $r->produto_preco_compra ?? 0);
                } elseif ($vid > 0 && $r->pv_estoque_atual !== null) {
                    $ctrlVar = ! isset($r->pv_controla_estoque) || (int) $r->pv_controla_estoque === 1;
                    $estAtual = $ctrlVar ? (int) $r->pv_estoque_atual : 0;
                    $custoRef = ($r->pv_preco_compra_atual !== null && $r->pv_preco_compra_atual !== '')
                        ? (float) $r->pv_preco_compra_atual
                        : (float) ($r->produto_preco_compra ?? 0);
                } else {
                    $estAtual = (int) ($r->produto_estoque ?? 0);
                    $custoRef = (float) ($r->produto_preco_compra ?? 0);
                }

                $padraoAnt = (int) ($r->estoque_anterior ?? 0) + $qtd;
                $temOverrideManual = ($r->estoque_novo !== null && (int) $r->estoque_novo !== $padraoAnt);

                $r->estoque_atual = $estAtual;
                $r->estoque_manual = $temOverrideManual ? 1 : 0;
                $r->estoque_novo_calc = $temOverrideManual ? max(0, (int) $r->estoque_novo) : ($estAtual + $qtd);
                $r->preco_compra_ref = round($custoRef, 2);
            } else {
                $r->estoque_atual = (int) ($r->estoque_anterior ?? 0);
                $r->estoque_manual = 0;
                $r->estoque_novo_calc = (int) ($r->estoque_novo ?? 0);
                $r->preco_compra_ref = round((float) ($r->preco_compra_anterior ?? 0), 2);
            }
        }

        return [
            'itens' => $rows,
            'resumo' => [
                'total_itens' => count($rows),
                'total_pecas' => $totalPecas,
                'valor_total_custo' => round($valorTotalCusto, 2),
                'valor_total_venda' => round($valorTotalVenda, 2),
            ],
            'contadores' => $this->contarCompradosPedidoCompra(),
        ];
    }

    /**
     * Remove registros já conferidos da tabela `pedido_compra_comprados` sem afetar estoque, preços ou movimentações.
     */
    public function limparCompradosConferidos(array $opcoes = [])
    {
        if (! $this->db->table_exists('pedido_compra_comprados')) {
            return 0;
        }

        $escopo = trim((string) ($opcoes['escopo'] ?? 'todos'));

        if ($escopo === 'filtrados') {
            $res = $this->getCompradosPedidoCompra([
                'status' => 'conferido',
                'pesquisa' => trim((string) ($opcoes['pesquisa'] ?? '')),
                'categoria' => trim((string) ($opcoes['categoria'] ?? '')),
                'fornecedor' => trim((string) ($opcoes['fornecedor'] ?? '')),
                'data_inicio' => trim((string) ($opcoes['data_inicio'] ?? '')),
                'data_fim' => trim((string) ($opcoes['data_fim'] ?? '')),
                'limit' => 0,
            ]);

            $ids = array_values(array_unique(array_filter(array_map(function ($it) {
                return (int) ($it->id ?? 0);
            }, $res['itens'] ?? []))));

            if (empty($ids)) {
                return 0;
            }

            $total = 0;
            foreach (array_chunk($ids, 500) as $chunk) {
                $this->db->where('status', 'conferido')
                    ->where_in('id', $chunk)
                    ->delete('pedido_compra_comprados');
                $total += max(0, (int) $this->db->affected_rows());
            }

            return $total;
        }

        if ($escopo === 'anteriores') {
            $dias = max(1, min(3650, (int) ($opcoes['dias'] ?? 30)));
            $limiteData = date('Y-m-d H:i:s', strtotime("-{$dias} days"));

            $this->db->where('status', 'conferido');
            $this->db->group_start();
            $this->db->where('conferido_em <', $limiteData);
            $this->db->or_group_start();
            $this->db->where('conferido_em IS NULL', null, false);
            $this->db->where('created_at <', $limiteData);
            $this->db->group_end();
            $this->db->group_end();
            $this->db->delete('pedido_compra_comprados');

            return max(0, (int) $this->db->affected_rows());
        }

        $this->db->where('status', 'conferido')->delete('pedido_compra_comprados');

        return max(0, (int) $this->db->affected_rows());
    }

    /**
     * Registra uma peça como comprada na fila de Conferência (Comprados).
     */
    public function adicionarCompradoPedidoCompra(array $data)
    {
        $idProduto = (int) ($data['idProdutos'] ?? $data['produtos_id'] ?? 0);
        $produto = $this->getById($idProduto);
        if (! $produto) {
            return false;
        }

        $variacaoId = (int) ($data['variacao_id'] ?? 0);
        $novaVarNome = mb_substr(trim((string) ($data['nova_variacao_nome'] ?? '')), 0, 120);
        $variacaoNome = null;
        $estAnterior = (int) ($produto->estoque ?? 0);
        $precoCompraAnt = (float) ($produto->precoCompra ?? 0);
        $precoVendaAtual = (float) ($produto->precoVenda ?? 0);

        if (! empty($produto->tem_variacoes)) {
            if ($variacaoId > 0) {
                $var = $this->getVariacaoById($variacaoId);
                if ($var && (int) $var->produtos_id === $idProduto) {
                    $variacaoNome = (string) $var->nome;
                    $ctrlVar = ! isset($var->controla_estoque) || (int) $var->controla_estoque === 1;
                    $estAnterior = $ctrlVar ? (int) ($var->estoque ?? 0) : 0;
                    if ($var->precoCompra !== null && $var->precoCompra !== '') {
                        $precoCompraAnt = (float) $var->precoCompra;
                    }
                    $precoVendaAtual = (float) ($var->precoVenda ?? 0);
                    $novaVarNome = '';
                } else {
                    $variacaoId = 0;
                }
            } elseif ($novaVarNome !== '') {
                $variacoesProd = $this->getVariacoesProduto($idProduto);
                foreach ($variacoesProd as $vp) {
                    if (mb_strtolower(trim((string) $vp->nome)) === mb_strtolower($novaVarNome)) {
                        $variacaoId = (int) $vp->id;
                        $variacaoNome = (string) $vp->nome;
                        $ctrlVar = ! isset($vp->controla_estoque) || (int) $vp->controla_estoque === 1;
                        $estAnterior = $ctrlVar ? (int) ($vp->estoque ?? 0) : 0;
                        if ($vp->precoCompra !== null && $vp->precoCompra !== '') {
                            $precoCompraAnt = (float) $vp->precoCompra;
                        }
                        $precoVendaAtual = (float) ($vp->precoVenda ?? 0);
                        $novaVarNome = '';
                        break;
                    }
                }
                if ($variacaoId <= 0) {
                    $estAnterior = 0;
                }
            }
        } else {
            $variacaoId = 0;
            $variacaoNome = null;
            if ($novaVarNome !== '') {
                $estAnterior = 0;
            } else {
                $ctrlProd = ! isset($produto->controla_estoque) || (int) $produto->controla_estoque === 1;
                $estAnterior = $ctrlProd ? (int) ($produto->estoque ?? 0) : 0;
            }
        }

        $novaDescricao = null;
        if (array_key_exists('nova_descricao', $data)) {
            $nd = mb_substr(trim((string) $data['nova_descricao']), 0, 255);
            $descOrig = html_entity_decode(trim((string) ($produto->descricao ?? '')), ENT_QUOTES, 'UTF-8');
            if ($nd !== '' && $nd !== $descOrig) {
                $novaDescricao = $nd;
            }
        }

        $qtdComprada = max(1, (int) ($data['quantidade_comprada'] ?? 1));
        $precoCompra = array_key_exists('preco_compra', $data) && $data['preco_compra'] !== null && $data['preco_compra'] !== ''
            ? max(0.0, round((float) $data['preco_compra'], 2))
            : round($precoCompraAnt, 2);

        $tipoLucro = (($data['tipo_lucro'] ?? 'markup') === 'margemLucro') ? 'margemLucro' : 'markup';
        $precoVenda = array_key_exists('preco_venda', $data) && $data['preco_venda'] !== null && $data['preco_venda'] !== ''
            ? max(0.0, round((float) $data['preco_venda'], 2))
            : round($precoVendaAtual, 2);

        $lucroPercent = $this->calcularLucroPercentual($precoCompra, $precoVenda, $tipoLucro);
        $fornecedorObs = mb_substr(trim((string) ($data['fornecedor_obs'] ?? '')), 0, 255);
        $usuarioCompra = mb_substr(trim((string) ($data['usuario_compra'] ?? '')), 0, 100);

        $payload = [
            'produtos_id' => $idProduto,
            'nova_descricao' => $novaDescricao,
            'variacao_id' => $variacaoId > 0 ? $variacaoId : null,
            'variacao_nome' => $variacaoNome,
            'nova_variacao_nome' => $novaVarNome !== '' ? $novaVarNome : null,
            'quantidade_comprada' => $qtdComprada,
            'estoque_anterior' => $estAnterior,
            'estoque_novo' => $estAnterior + $qtdComprada,
            'preco_compra_anterior' => round($precoCompraAnt, 2),
            'preco_compra' => $precoCompra,
            'tipo_lucro' => $tipoLucro,
            'lucro_percent' => $lucroPercent,
            'preco_venda' => $precoVenda,
            'fornecedor_obs' => $fornecedorObs !== '' ? $fornecedorObs : null,
            'status' => 'pendente',
            'usuario_compra' => $usuarioCompra !== '' ? $usuarioCompra : null,
        ];

        $this->db->insert('pedido_compra_comprados', $payload);

        return $this->db->affected_rows() === 1 ? (int) $this->db->insert_id() : false;
    }

    /**
     * Atualiza rascunho de conferência de um item pendente em `pedido_compra_comprados`.
     */
    public function atualizarCompradoPedidoCompra($id, array $data)
    {
        $item = $this->getCompradoPedidoCompraById($id);
        if (! $item || ($item->status ?? '') !== 'pendente') {
            return false;
        }

        $produto = $this->getById((int) $item->produtos_id);
        if (! $produto) {
            return false;
        }

        $update = [];
        $estBase = (int) ($item->estoque_anterior ?? 0);

        if (! empty($produto->tem_variacoes)) {
            if (array_key_exists('variacao_id', $data) || array_key_exists('nova_variacao_nome', $data)) {
                $vid = (int) ($data['variacao_id'] ?? 0);
                $novaNome = mb_substr(trim((string) ($data['nova_variacao_nome'] ?? '')), 0, 120);
                if ($vid > 0) {
                    $var = $this->getVariacaoById($vid);
                    if ($var && (int) $var->produtos_id === (int) $produto->idProdutos) {
                        $ctrlVar = ! isset($var->controla_estoque) || (int) $var->controla_estoque === 1;
                        $estBase = $ctrlVar ? (int) ($var->estoque ?? 0) : 0;
                        $update['variacao_id'] = $vid;
                        $update['variacao_nome'] = (string) $var->nome;
                        $update['nova_variacao_nome'] = null;
                        $update['estoque_anterior'] = $estBase;
                        $update['preco_compra_anterior'] = $var->precoCompra !== null ? round((float) $var->precoCompra, 2) : round((float) ($produto->precoCompra ?? 0), 2);
                    }
                } elseif ($novaNome !== '') {
                    $estBase = 0;
                    $update['variacao_id'] = null;
                    $update['variacao_nome'] = null;
                    $update['nova_variacao_nome'] = $novaNome;
                    $update['estoque_anterior'] = 0;
                    $update['preco_compra_anterior'] = round((float) ($produto->precoCompra ?? 0), 2);
                } else {
                    $estBase = (int) ($produto->estoque ?? 0);
                    $update['variacao_id'] = null;
                    $update['variacao_nome'] = null;
                    $update['nova_variacao_nome'] = null;
                    $update['estoque_anterior'] = $estBase;
                }
            }
        } elseif (array_key_exists('variacao_id', $data) || array_key_exists('nova_variacao_nome', $data)) {
            $novaNome = mb_substr(trim((string) ($data['nova_variacao_nome'] ?? '')), 0, 120);
            if ($novaNome !== '') {
                $estBase = 0;
                $update['variacao_id'] = null;
                $update['variacao_nome'] = null;
                $update['nova_variacao_nome'] = $novaNome;
                $update['estoque_anterior'] = 0;
                $update['preco_compra_anterior'] = round((float) ($produto->precoCompra ?? 0), 2);
            } else {
                $ctrlProd = ! isset($produto->controla_estoque) || (int) $produto->controla_estoque === 1;
                $estBase = $ctrlProd ? (int) ($produto->estoque ?? 0) : 0;
                $update['variacao_id'] = null;
                $update['variacao_nome'] = null;
                $update['nova_variacao_nome'] = null;
                $update['estoque_anterior'] = $estBase;
                $update['preco_compra_anterior'] = round((float) ($produto->precoCompra ?? 0), 2);
            }
        }

        if (array_key_exists('nova_descricao', $data)) {
            $nd = mb_substr(trim((string) $data['nova_descricao']), 0, 255);
            $descOrig = html_entity_decode(trim((string) ($produto->descricao ?? '')), ENT_QUOTES, 'UTF-8');
            $update['nova_descricao'] = ($nd !== '' && $nd !== $descOrig) ? $nd : null;
        }
        if (array_key_exists('nova_categoria', $data)) {
            $nc = trim((string) $data['nova_categoria']);
            $catOrig = html_entity_decode(trim((string) ($produto->categoria ?? '')), ENT_QUOTES, 'UTF-8');
            if ($nc === '__sem_categoria__') {
                $update['nova_categoria'] = ($catOrig !== '') ? '__sem_categoria__' : null;
            } elseif ($nc === '') {
                $update['nova_categoria'] = null;
            } else {
                $nc = mb_substr($nc, 0, 100);
                $update['nova_categoria'] = ($nc !== $catOrig) ? $nc : null;
            }
        }
        if (array_key_exists('novo_cod_barra', $data)) {
            $ncb = trim((string) $data['novo_cod_barra']);
            $codOrig = html_entity_decode(trim((string) ($produto->codDeBarra ?? '')), ENT_QUOTES, 'UTF-8');
            if ($ncb === '__limpar__') {
                $update['novo_cod_barra'] = ($codOrig !== '') ? '__limpar__' : null;
            } elseif ($ncb === '') {
                $update['novo_cod_barra'] = null;
            } else {
                $ncb = mb_substr($ncb, 0, 70);
                $update['novo_cod_barra'] = ($ncb !== $codOrig) ? $ncb : null;
            }
        }
        if (array_key_exists('variacao_anterior_nome', $data)) {
            $van = mb_substr(trim((string) $data['variacao_anterior_nome']), 0, 120);
            $novaVarEfetiva = array_key_exists('nova_variacao_nome', $update)
                ? (string) ($update['nova_variacao_nome'] ?? '')
                : (string) ($item->nova_variacao_nome ?? '');
            $update['variacao_anterior_nome'] = ($van !== '' && $novaVarEfetiva !== '') ? $van : null;
        }

        $qtdComprada = array_key_exists('quantidade_comprada', $data)
            ? max(1, (int) $data['quantidade_comprada'])
            : max(1, (int) ($item->quantidade_comprada ?? 1));
        $update['quantidade_comprada'] = $qtdComprada;

        $estManual = ! empty($data['estoque_manual']);
        if ($estManual && array_key_exists('estoque_novo', $data) && $data['estoque_novo'] !== null && $data['estoque_novo'] !== '') {
            $update['estoque_novo'] = max(0, (int) $data['estoque_novo']);
        } else {
            $update['estoque_novo'] = $estBase + $qtdComprada;
        }

        $precoCompra = array_key_exists('preco_compra', $data)
            ? max(0.0, round((float) $data['preco_compra'], 2))
            : round((float) ($item->preco_compra ?? 0), 2);
        $precoVenda = array_key_exists('preco_venda', $data)
            ? max(0.0, round((float) $data['preco_venda'], 2))
            : round((float) ($item->preco_venda ?? 0), 2);
        $tipoLucro = array_key_exists('tipo_lucro', $data)
            ? (($data['tipo_lucro'] === 'margemLucro') ? 'margemLucro' : 'markup')
            : ((($item->tipo_lucro ?? 'markup') === 'margemLucro') ? 'margemLucro' : 'markup');

        $lucroPercent = array_key_exists('lucro_percent', $data) && $data['lucro_percent'] !== null && $data['lucro_percent'] !== ''
            ? round((float) $data['lucro_percent'], 2)
            : $this->calcularLucroPercentual($precoCompra, $precoVenda, $tipoLucro);

        $update['preco_compra'] = $precoCompra;
        $update['preco_venda'] = $precoVenda;
        $update['tipo_lucro'] = $tipoLucro;
        $update['lucro_percent'] = $lucroPercent;

        if (array_key_exists('fornecedor_obs', $data)) {
            $obs = mb_substr(trim((string) $data['fornecedor_obs']), 0, 255);
            $update['fornecedor_obs'] = $obs !== '' ? $obs : null;
        }

        $this->db->where('id', (int) $id)->where('status', 'pendente')->update('pedido_compra_comprados', $update);

        return $this->db->affected_rows() >= 0;
    }

    /**
     * Remove um item pendente da lista de Comprados (fazendo o produto retornar para Prioridades).
     */
    public function removerCompradoPedidoCompra($id)
    {
        $id = (int) $id;
        if ($id <= 0 || ! $this->db->table_exists('pedido_compra_comprados')) {
            return false;
        }

        $this->db->where('id', $id)->where('status', 'pendente')->delete('pedido_compra_comprados');

        return $this->db->affected_rows() > 0;
    }

    /**
     * Confirma a entrada de uma peça comprada, atualizando estoque, preços e registrando movimentação/histórico.
     */
    public function confirmarEntradaComprado($id, array $dadosEditados = [], $usuario = '')
    {
        $id = (int) $id;
        $item = $this->getCompradoPedidoCompraById($id);
        if (! $item) {
            return ['result' => false, 'message' => 'Item comprado não encontrado.'];
        }
        if (($item->status ?? '') !== 'pendente') {
            return ['result' => false, 'message' => 'Este item já foi conferido anteriormente.'];
        }

        $produto = $this->getById((int) $item->produtos_id);
        if (! $produto) {
            return ['result' => false, 'message' => 'Produto associado não encontrado no cadastro.'];
        }

        $qtdComprada = array_key_exists('quantidade_comprada', $dadosEditados)
            ? max(1, (int) $dadosEditados['quantidade_comprada'])
            : max(1, (int) ($item->quantidade_comprada ?? 1));

        $precoCompra = array_key_exists('preco_compra', $dadosEditados)
            ? max(0.0, round((float) $dadosEditados['preco_compra'], 2))
            : round((float) ($item->preco_compra ?? 0), 2);

        $precoVenda = array_key_exists('preco_venda', $dadosEditados)
            ? max(0.0, round((float) $dadosEditados['preco_venda'], 2))
            : round((float) ($item->preco_venda ?? 0), 2);

        $tipoLucro = array_key_exists('tipo_lucro', $dadosEditados)
            ? (($dadosEditados['tipo_lucro'] === 'margemLucro') ? 'margemLucro' : 'markup')
            : ((($item->tipo_lucro ?? 'markup') === 'margemLucro') ? 'margemLucro' : 'markup');

        $lucroPercent = array_key_exists('lucro_percent', $dadosEditados) && $dadosEditados['lucro_percent'] !== null && $dadosEditados['lucro_percent'] !== ''
            ? round((float) $dadosEditados['lucro_percent'], 2)
            : $this->calcularLucroPercentual($precoCompra, $precoVenda, $tipoLucro);

        $fornecedorObs = array_key_exists('fornecedor_obs', $dadosEditados)
            ? mb_substr(trim((string) $dadosEditados['fornecedor_obs']), 0, 255)
            : trim((string) ($item->fornecedor_obs ?? ''));

        $estManual = ! empty($dadosEditados['estoque_manual']);
        $estManualVal = array_key_exists('estoque_novo', $dadosEditados) && $dadosEditados['estoque_novo'] !== null && $dadosEditados['estoque_novo'] !== ''
            ? max(0, (int) $dadosEditados['estoque_novo'])
            : null;

        $variacaoId = array_key_exists('variacao_id', $dadosEditados)
            ? (int) $dadosEditados['variacao_id']
            : (int) ($item->variacao_id ?? 0);

        $novaVarNome = array_key_exists('nova_variacao_nome', $dadosEditados)
            ? mb_substr(trim((string) $dadosEditados['nova_variacao_nome']), 0, 120)
            : trim((string) ($item->nova_variacao_nome ?? ''));

        $novaDescricao = array_key_exists('nova_descricao', $dadosEditados)
            ? mb_substr(trim((string) $dadosEditados['nova_descricao']), 0, 255)
            : trim((string) ($item->nova_descricao ?? ''));

        $novaCategoria = array_key_exists('nova_categoria', $dadosEditados)
            ? trim((string) $dadosEditados['nova_categoria'])
            : trim((string) ($item->nova_categoria ?? ''));

        $novoCodBarra = array_key_exists('novo_cod_barra', $dadosEditados)
            ? trim((string) $dadosEditados['novo_cod_barra'])
            : trim((string) ($item->novo_cod_barra ?? ''));

        $varAnteriorNome = array_key_exists('variacao_anterior_nome', $dadosEditados)
            ? mb_substr(trim((string) $dadosEditados['variacao_anterior_nome']), 0, 120)
            : mb_substr(trim((string) ($item->variacao_anterior_nome ?? '')), 0, 120);
        if ($varAnteriorNome === '') {
            $varAnteriorNome = 'Padrão';
        }

        $temVariacoes = ! empty($produto->tem_variacoes);
        $criarVariacaoEmProdSimples = (! $temVariacoes && $novaVarNome !== '');
        $varSelecionada = null;

        if ($temVariacoes) {
            if ($variacaoId <= 0 && $novaVarNome !== '') {
                $varsProd = $this->getVariacoesProduto((int) $produto->idProdutos);
                foreach ($varsProd as $vp) {
                    if (mb_strtolower(trim((string) $vp->nome)) === mb_strtolower($novaVarNome)) {
                        $variacaoId = (int) $vp->id;
                        $varSelecionada = $vp;
                        $novaVarNome = '';
                        break;
                    }
                }
            } elseif ($variacaoId > 0) {
                $varObj = $this->getVariacaoById($variacaoId);
                if (! $varObj || (int) $varObj->produtos_id !== (int) $produto->idProdutos) {
                    return ['result' => false, 'message' => 'A marca/variação selecionada não pertence a este produto.'];
                }
                $varSelecionada = $varObj;
            }

            if ($variacaoId <= 0 && $novaVarNome === '') {
                return ['result' => false, 'message' => 'Selecione a marca/variação ou informe o nome da nova marca antes de confirmar.'];
            }
        }

        $usuarioClean = mb_substr(trim((string) $usuario), 0, 100);
        $variacaoNomeFinal = '';
        $estoqueAnteriorReal = 0;
        $estoqueNovoFinal = 0;
        $precoCompraAnteriorReal = 0.0;
        $descricaoAtualizada = '';

        $this->db->trans_start();

        if ($temVariacoes) {
            if ($varSelecionada) {
                $ctrlVar = ! isset($varSelecionada->controla_estoque) || (int) $varSelecionada->controla_estoque === 1;
                $estoqueAnteriorReal = $ctrlVar ? (int) ($varSelecionada->estoque ?? 0) : 0;
                $precoCompraAnteriorReal = ($varSelecionada->precoCompra !== null && $varSelecionada->precoCompra !== '')
                    ? (float) $varSelecionada->precoCompra
                    : (float) ($produto->precoCompra ?? 0);
                $estoqueNovoFinal = ($estManual && $estManualVal !== null) ? $estManualVal : ($estoqueAnteriorReal + $qtdComprada);
                $variacaoNomeFinal = (string) $varSelecionada->nome;

                $this->db->where('id', $variacaoId)
                    ->where('produtos_id', (int) $produto->idProdutos)
                    ->update('produtos_variacoes', [
                        'controla_estoque' => 1,
                        'estoque' => $estoqueNovoFinal,
                        'precoCompra' => number_format($precoCompra, 2, '.', ''),
                        'precoVenda' => number_format($precoVenda, 2, '.', ''),
                    ]);
            } else {
                $estoqueAnteriorReal = 0;
                $precoCompraAnteriorReal = (float) ($produto->precoCompra ?? 0);
                $estoqueNovoFinal = ($estManual && $estManualVal !== null) ? $estManualVal : $qtdComprada;
                $variacaoNomeFinal = $novaVarNome;

                $maxOrdemRow = $this->db->select_max('ordem')->where('produtos_id', (int) $produto->idProdutos)->get('produtos_variacoes')->row();
                $proxOrdem = $maxOrdemRow && $maxOrdemRow->ordem !== null ? ((int) $maxOrdemRow->ordem + 1) : 0;

                $this->db->insert('produtos_variacoes', [
                    'produtos_id' => (int) $produto->idProdutos,
                    'nome' => $novaVarNome,
                    'precoCompra' => number_format($precoCompra, 2, '.', ''),
                    'precoVenda' => number_format($precoVenda, 2, '.', ''),
                    'controla_estoque' => 1,
                    'estoque' => $estoqueNovoFinal,
                    'estoqueMinimo' => 0,
                    'ordem' => $proxOrdem,
                ]);
                $variacaoId = (int) $this->db->insert_id();
            }

            $this->sincronizarResumoVariacoesProduto((int) $produto->idProdutos);
        } elseif ($criarVariacaoEmProdSimples) {
            $ctrlProd = ! isset($produto->controla_estoque) || (int) $produto->controla_estoque === 1;
            $estProdAtual = $ctrlProd ? (int) ($produto->estoque ?? 0) : 0;
            $precoCompraAnteriorReal = (float) ($produto->precoCompra ?? 0);
            $precoVendaProdAtual = (float) ($produto->precoVenda ?? 0);
            $variacaoNomeFinal = $novaVarNome;

            $varsExistentes = $this->getVariacoesProduto((int) $produto->idProdutos);
            $varJaExiste = null;
            foreach ($varsExistentes as $ve) {
                if (mb_strtolower(trim((string) $ve->nome)) === mb_strtolower($novaVarNome)) {
                    $varJaExiste = $ve;
                    break;
                }
            }

            if ($varJaExiste) {
                $variacaoId = (int) $varJaExiste->id;
                $ctrlVar = ! isset($varJaExiste->controla_estoque) || (int) $varJaExiste->controla_estoque === 1;
                $estoqueAnteriorReal = $ctrlVar ? (int) ($varJaExiste->estoque ?? 0) : 0;
                $estoqueNovoFinal = ($estManual && $estManualVal !== null) ? $estManualVal : ($estoqueAnteriorReal + $qtdComprada);
                $variacaoNomeFinal = (string) $varJaExiste->nome;
                $this->db->where('id', $variacaoId)
                    ->where('produtos_id', (int) $produto->idProdutos)
                    ->update('produtos_variacoes', [
                        'controla_estoque' => 1,
                        'estoque' => $estoqueNovoFinal,
                        'precoCompra' => number_format($precoCompra, 2, '.', ''),
                        'precoVenda' => number_format($precoVenda, 2, '.', ''),
                    ]);
            } elseif ($ctrlProd && $estProdAtual > 0) {
                if (mb_strtolower($novaVarNome) === mb_strtolower($varAnteriorNome)) {
                    $estoqueAnteriorReal = $estProdAtual;
                    $estoqueNovoFinal = ($estManual && $estManualVal !== null) ? $estManualVal : ($estProdAtual + $qtdComprada);
                    $this->db->insert('produtos_variacoes', [
                        'produtos_id' => (int) $produto->idProdutos,
                        'nome' => $novaVarNome,
                        'precoCompra' => number_format($precoCompra, 2, '.', ''),
                        'precoVenda' => number_format($precoVenda, 2, '.', ''),
                        'controla_estoque' => 1,
                        'estoque' => $estoqueNovoFinal,
                        'estoqueMinimo' => 0,
                        'ordem' => 0,
                    ]);
                    $variacaoId = (int) $this->db->insert_id();
                } else {
                    $this->db->insert('produtos_variacoes', [
                        'produtos_id' => (int) $produto->idProdutos,
                        'nome' => $varAnteriorNome,
                        'precoCompra' => number_format($precoCompraAnteriorReal, 2, '.', ''),
                        'precoVenda' => number_format($precoVendaProdAtual, 2, '.', ''),
                        'controla_estoque' => 1,
                        'estoque' => $estProdAtual,
                        'estoqueMinimo' => 0,
                        'ordem' => 0,
                    ]);
                    $estoqueAnteriorReal = 0;
                    $estoqueNovoFinal = ($estManual && $estManualVal !== null) ? $estManualVal : $qtdComprada;
                    $this->db->insert('produtos_variacoes', [
                        'produtos_id' => (int) $produto->idProdutos,
                        'nome' => $novaVarNome,
                        'precoCompra' => number_format($precoCompra, 2, '.', ''),
                        'precoVenda' => number_format($precoVenda, 2, '.', ''),
                        'controla_estoque' => 1,
                        'estoque' => $estoqueNovoFinal,
                        'estoqueMinimo' => 0,
                        'ordem' => 1,
                    ]);
                    $variacaoId = (int) $this->db->insert_id();
                }
            } else {
                $estoqueAnteriorReal = 0;
                $estoqueNovoFinal = ($estManual && $estManualVal !== null) ? $estManualVal : $qtdComprada;
                $this->db->insert('produtos_variacoes', [
                    'produtos_id' => (int) $produto->idProdutos,
                    'nome' => $novaVarNome,
                    'precoCompra' => number_format($precoCompra, 2, '.', ''),
                    'precoVenda' => number_format($precoVenda, 2, '.', ''),
                    'controla_estoque' => 1,
                    'estoque' => $estoqueNovoFinal,
                    'estoqueMinimo' => 0,
                    'ordem' => 0,
                ]);
                $variacaoId = (int) $this->db->insert_id();
            }

            $this->db->where('idProdutos', (int) $produto->idProdutos)->update('produtos', [
                'tem_variacoes' => 1,
            ]);
            $this->sincronizarResumoVariacoesProduto((int) $produto->idProdutos);
        } else {
            $variacaoId = 0;
            $ctrlProd = ! isset($produto->controla_estoque) || (int) $produto->controla_estoque === 1;
            $estoqueAnteriorReal = $ctrlProd ? (int) ($produto->estoque ?? 0) : 0;
            $precoCompraAnteriorReal = (float) ($produto->precoCompra ?? 0);
            $estoqueNovoFinal = ($estManual && $estManualVal !== null) ? $estManualVal : ($estoqueAnteriorReal + $qtdComprada);

            $this->db->where('idProdutos', (int) $produto->idProdutos)->update('produtos', [
                'controla_estoque' => 1,
                'estoque' => $estoqueNovoFinal,
                'precoCompra' => number_format($precoCompra, 2, '.', ''),
                'precoVenda' => number_format($precoVenda, 2, '.', ''),
            ]);

            if ($estoqueNovoFinal !== $estoqueAnteriorReal) {
                $this->desarquivarPedidoCompraSeEstoqueMudou((int) $produto->idProdutos);
            }
        }

        $produtoDadosUpdate = [];
        $descAtualDec = html_entity_decode(trim((string) ($produto->descricao ?? '')), ENT_QUOTES, 'UTF-8');
        if ($novaDescricao !== '' && $novaDescricao !== $descAtualDec) {
            $produtoDadosUpdate['descricao'] = $novaDescricao;
            $descricaoAtualizada = $novaDescricao;
        }
        $catAtualDec = html_entity_decode(trim((string) ($produto->categoria ?? '')), ENT_QUOTES, 'UTF-8');
        if ($novaCategoria === '__sem_categoria__') {
            if ($catAtualDec !== '') {
                $produtoDadosUpdate['categoria'] = null;
            }
        } elseif ($novaCategoria !== '') {
            $novaCatClean = mb_substr($novaCategoria, 0, 100);
            if ($novaCatClean !== $catAtualDec) {
                $produtoDadosUpdate['categoria'] = $novaCatClean;
            }
        }
        $codAtualDec = html_entity_decode(trim((string) ($produto->codDeBarra ?? '')), ENT_QUOTES, 'UTF-8');
        if ($novoCodBarra === '__limpar__') {
            if ($codAtualDec !== '') {
                $produtoDadosUpdate['codDeBarra'] = '';
            }
        } elseif ($novoCodBarra !== '') {
            $novoCodClean = mb_substr($novoCodBarra, 0, 70);
            if ($novoCodClean !== $codAtualDec) {
                $produtoDadosUpdate['codDeBarra'] = $novoCodClean;
            }
        }
        if (! empty($produtoDadosUpdate)) {
            $this->db->where('idProdutos', (int) $produto->idProdutos)->update('produtos', $produtoDadosUpdate);
        }

        if ($this->db->field_exists('qtd_compra', 'produtos')) {
            $this->db->where('idProdutos', (int) $produto->idProdutos)->update('produtos', ['qtd_compra' => 0]);
        }

        $diffEst = $estoqueNovoFinal - $estoqueAnteriorReal;
        $movTipo = $diffEst < 0 ? 'saida' : 'entrada';
        $movQtd = abs($diffEst);
        $motivoMov = 'Entrada por conferência de compra' . ($fornecedorObs !== '' ? ' (' . $fornecedorObs . ')' : '');

        $this->registrarMovimentacaoEstoque(
            (int) $produto->idProdutos,
            $movTipo,
            $movQtd,
            $estoqueAnteriorReal,
            $estoqueNovoFinal,
            $motivoMov,
            $usuarioClean,
            $variacaoId > 0 ? $variacaoId : null,
            $variacaoNomeFinal !== '' ? $variacaoNomeFinal : null,
            'ajuste'
        );

        $this->db->where('id', $id)->where('status', 'pendente')->update('pedido_compra_comprados', [
            'nova_descricao' => null,
            'nova_categoria' => null,
            'novo_cod_barra' => null,
            'variacao_id' => $variacaoId > 0 ? $variacaoId : null,
            'variacao_nome' => $variacaoNomeFinal !== '' ? $variacaoNomeFinal : null,
            'nova_variacao_nome' => null,
            'variacao_anterior_nome' => null,
            'quantidade_comprada' => $qtdComprada,
            'estoque_anterior' => $estoqueAnteriorReal,
            'estoque_novo' => $estoqueNovoFinal,
            'preco_compra_anterior' => round($precoCompraAnteriorReal, 2),
            'preco_compra' => round($precoCompra, 2),
            'tipo_lucro' => $tipoLucro,
            'lucro_percent' => $lucroPercent,
            'preco_venda' => round($precoVenda, 2),
            'fornecedor_obs' => $fornecedorObs !== '' ? $fornecedorObs : null,
            'status' => 'conferido',
            'usuario_conferencia' => $usuarioClean !== '' ? $usuarioClean : null,
            'conferido_em' => date('Y-m-d H:i:s'),
        ]);

        $this->db->trans_complete();

        if (! $this->db->trans_status()) {
            return ['result' => false, 'message' => 'Erro ao gravar confirmação de entrada no banco de dados.'];
        }

        return [
            'result' => true,
            'id' => $id,
            'produtos_id' => (int) $produto->idProdutos,
            'variacao_id' => $variacaoId,
            'variacao_nome' => $variacaoNomeFinal,
            'estoque_anterior' => $estoqueAnteriorReal,
            'estoque_novo' => $estoqueNovoFinal,
            'descricao_atualizada' => $descricaoAtualizada,
            'dados_produto_atualizados' => ! empty($produtoDadosUpdate) ? 1 : 0,
            'produto_tem_variacoes' => ($temVariacoes || $criarVariacaoEmProdSimples) ? 1 : 0,
        ];
    }

    /**
     * Lista produtos com bandeiras calculadas, contadores e ordenação para o módulo Pedido de Compra.
     * Suporta fatiamento opcional via `limit` e `offset` para carregamento progressivo mantendo os contadores globais.
     */
    public function getProdutosPedidoCompra(array $filtros = [])
    {
        $this->processarDesarquivamentoAutomatico();

        $pesquisa = trim((string) ($filtros['pesquisa'] ?? ''));
        $categoria = trim((string) ($filtros['categoria'] ?? ''));
        $bandeiraFiltro = trim((string) ($filtros['bandeira'] ?? 'todos'));
        $inativos = ! empty($filtros['inativos']);
        $somenteInativos = ! empty($filtros['somente_inativos']);
        $ordem = trim((string) ($filtros['ordem'] ?? 'prioridade'));
        $limit = max(0, (int) ($filtros['limit'] ?? 0));
        $offset = max(0, (int) ($filtros['offset'] ?? 0));
        $focusId = max(0, (int) ($filtros['focus_id'] ?? 0));
        $fallbackFocusId = max(0, (int) ($filtros['fallback_focus_id'] ?? 0));

        $this->db->select('idProdutos, codDeBarra, descricao, categoria, estoque, estoqueMinimo, qtd_compra, precoCompra, precoVenda, ativo, controla_estoque, tem_variacoes, pc_arquivado, pc_arquivado_tipo, pc_arquivado_ate, pc_arquivado_estoque_ref, pc_arquivado_em');
        $this->db->from('produtos');
        $this->db->where('estoqueMinimo >', 0);
        $this->db->where('controla_estoque', 1);

        if ($somenteInativos) {
            $this->db->where('ativo', 0);
        } elseif (! $inativos) {
            $this->db->where('ativo', 1);
        }

        if ($categoria !== '') {
            if ($categoria === '__sem_categoria__') {
                $this->db->group_start();
                $this->db->where('categoria IS NULL', null, false);
                $this->db->or_where('categoria', '');
                $this->db->group_end();
            } else {
                $this->db->where('categoria', $categoria);
            }
        }

        if ($pesquisa !== '') {
            $hasVarTablePc = $this->db->table_exists('produtos_variacoes');
            $words = preg_split('/\s+/', $pesquisa, -1, PREG_SPLIT_NO_EMPTY);
            if (! empty($words)) {
                $this->db->group_start();
                foreach ($words as $word) {
                    $this->db->group_start();
                    $this->db->like('codDeBarra', $word);
                    $this->db->or_like('descricao', $word);
                    $this->db->or_like('descricao_detalhada', $word);
                    $this->db->or_like('categoria', $word);
                    if ($hasVarTablePc) {
                        $this->db->or_where("EXISTS (SELECT 1 FROM produtos_variacoes pv WHERE pv.produtos_id = produtos.idProdutos AND pv.nome LIKE " . $this->db->escape('%' . $word . '%') . ")", null, false);
                    }
                    $this->db->group_end();
                }
                $this->db->group_end();
            }
        }

        $rows = $this->db->get()->result();

        $compradosPendentesIds = [];
        if ($this->db->table_exists('pedido_compra_comprados')) {
            $pendRows = $this->db->distinct()->select('produtos_id')->where('status', 'pendente')->get('pedido_compra_comprados')->result();
            foreach ($pendRows as $pr) {
                $compradosPendentesIds[(int) $pr->produtos_id] = true;
            }
        }
        $contComprados = $this->contarCompradosPedidoCompra();

        $contadores = [
            'todos' => 0,
            'alerta' => 0,
            'vermelha' => 0,
            'amarela' => 0,
            'azul' => 0,
            'verde' => 0,
            'arquivados' => 0,
            'comprados_pendentes' => (int) ($contComprados['pendentes'] ?? 0),
        ];

        $itens = [];
        foreach ($rows as $r) {
            $ctrlEst = isset($r->controla_estoque) ? (int) $r->controla_estoque : 1;
            $estMin = (int) ($r->estoqueMinimo ?? 0);
            $estAtual = (int) ($r->estoque ?? 0);

            if ($ctrlEst === 0 || $estMin <= 0) {
                continue;
            }

            $band = $this->calcularBandeiraEstoque($estAtual, $estMin, $ctrlEst);
            $r->bandeira = $band;
            $r->qtd_comprar = (isset($r->qtd_compra) && $r->qtd_compra !== null && $r->qtd_compra !== '')
                ? max(0, (int) $r->qtd_compra)
                : 0;

            $arqInfo = $this->formatarResumoArquivamento($r);
            foreach ($arqInfo as $ak => $av) {
                $r->{$ak} = $av;
            }

            if ((int) $arqInfo['pc_arquivado'] === 1) {
                $contadores['arquivados']++;
                if ($bandeiraFiltro === 'arquivados') {
                    $itens[] = $r;
                }
                continue;
            }

            if (! empty($compradosPendentesIds[(int) $r->idProdutos])) {
                continue;
            }

            $contadores['todos']++;
            $cor = $band['cor'];
            if (isset($contadores[$cor])) {
                $contadores[$cor]++;
            }
            if (in_array($cor, ['vermelha', 'amarela', 'azul'], true)) {
                $contadores['alerta']++;
            }

            if ($bandeiraFiltro === 'arquivados') {
                continue;
            }
            if ($bandeiraFiltro === '' || $bandeiraFiltro === 'todos') {
                $itens[] = $r;
            } elseif ($bandeiraFiltro === 'alerta') {
                if (in_array($cor, ['vermelha', 'amarela', 'azul'], true)) {
                    $itens[] = $r;
                }
            } elseif ($cor === $bandeiraFiltro) {
                $itens[] = $r;
            }
        }

        usort($itens, function ($a, $b) use ($ordem) {
            switch ($ordem) {
                case 'alfabetica_asc':
                    return strcasecmp((string) $a->descricao, (string) $b->descricao);

                case 'alfabetica_desc':
                    return strcasecmp((string) $b->descricao, (string) $a->descricao);

                case 'menor_estoque':
                    $ctrlA = isset($a->controla_estoque) ? (int) $a->controla_estoque : 1;
                    $ctrlB = isset($b->controla_estoque) ? (int) $b->controla_estoque : 1;
                    if ($ctrlA !== $ctrlB) {
                        return $ctrlB <=> $ctrlA;
                    }
                    $cmpEst = (int) $a->estoque <=> (int) $b->estoque;
                    if ($cmpEst !== 0) {
                        return $cmpEst;
                    }
                    return strcasecmp((string) $a->descricao, (string) $b->descricao);

                case 'maior_falta':
                    $cmpFalta = (int) $b->bandeira['falta'] <=> (int) $a->bandeira['falta'];
                    if ($cmpFalta !== 0) {
                        return $cmpFalta;
                    }
                    $cmpPrio = (int) $a->bandeira['prioridade'] <=> (int) $b->bandeira['prioridade'];
                    if ($cmpPrio !== 0) {
                        return $cmpPrio;
                    }
                    return strcasecmp((string) $a->descricao, (string) $b->descricao);

                case 'prioridade':
                default:
                    $cmpPrio = (int) $a->bandeira['prioridade'] <=> (int) $b->bandeira['prioridade'];
                    if ($cmpPrio !== 0) {
                        return $cmpPrio;
                    }
                    $minA = max(1, (int) $a->estoqueMinimo);
                    $minB = max(1, (int) $b->estoqueMinimo);
                    $ratioA = ((int) $a->estoqueMinimo > 0) ? ((int) $a->estoque / $minA) : 999999;
                    $ratioB = ((int) $b->estoqueMinimo > 0) ? ((int) $b->estoque / $minB) : 999999;
                    if (abs($ratioA - $ratioB) > 0.0001) {
                        return $ratioA <=> $ratioB;
                    }
                    $cmpFalta = (int) $b->bandeira['falta'] <=> (int) $a->bandeira['falta'];
                    if ($cmpFalta !== 0) {
                        return $cmpFalta;
                    }
                    return strcasecmp((string) $a->descricao, (string) $b->descricao);
            }
        });

        $totalFiltrado = count($itens);
        $resolvedFocusId = 0;
        $resolvedFocusIdx = -1;

        if ($focusId > 0 || $fallbackFocusId > 0) {
            if ($focusId > 0) {
                foreach ($itens as $idx => $itemObj) {
                    if ((int) $itemObj->idProdutos === $focusId) {
                        $resolvedFocusId = $focusId;
                        $resolvedFocusIdx = $idx;
                        break;
                    }
                }
            }
            if ($resolvedFocusIdx === -1 && $fallbackFocusId > 0) {
                foreach ($itens as $idx => $itemObj) {
                    if ((int) $itemObj->idProdutos === $fallbackFocusId) {
                        $resolvedFocusId = $fallbackFocusId;
                        $resolvedFocusIdx = $idx;
                        break;
                    }
                }
            }
            if ($resolvedFocusIdx === -1 && $focusId > 0) {
                $bestAboveDiff = PHP_INT_MAX;
                $bestAboveIdx = -1;
                $bestAboveId = 0;
                $bestBelowDiff = PHP_INT_MAX;
                $bestBelowIdx = -1;
                $bestBelowId = 0;

                foreach ($itens as $idx => $itemObj) {
                    $pid = (int) $itemObj->idProdutos;
                    if ($pid > $focusId && ($pid - $focusId) < $bestAboveDiff) {
                        $bestAboveDiff = $pid - $focusId;
                        $bestAboveIdx = $idx;
                        $bestAboveId = $pid;
                    } elseif ($pid < $focusId && ($focusId - $pid) < $bestBelowDiff) {
                        $bestBelowDiff = $focusId - $pid;
                        $bestBelowIdx = $idx;
                        $bestBelowId = $pid;
                    }
                }

                if ($bestAboveIdx !== -1) {
                    $resolvedFocusIdx = $bestAboveIdx;
                    $resolvedFocusId = $bestAboveId;
                } elseif ($bestBelowIdx !== -1) {
                    $resolvedFocusIdx = $bestBelowIdx;
                    $resolvedFocusId = $bestBelowId;
                }
            }
        }

        if ($limit > 0) {
            $sliceLength = $limit;
            if ($offset === 0 && $resolvedFocusIdx !== -1) {
                $minEnd = min($totalFiltrado, $resolvedFocusIdx + 1 + 25);
                if ($minEnd > $sliceLength) {
                    $sliceLength = min($totalFiltrado, (int) (ceil($minEnd / $limit) * $limit));
                }
            }
            $itens = array_slice($itens, $offset, $sliceLength);
            $hasMore = ($offset + count($itens)) < $totalFiltrado;
        } else {
            $hasMore = false;
        }

        $idsSlice = array_map(function ($it) {
            return (int) $it->idProdutos;
        }, $itens);
        $varsMap = $this->getVariacoesPorProdutos($idsSlice);
        foreach ($itens as $it) {
            $pid = (int) $it->idProdutos;
            $it->variacoes = ! empty($it->tem_variacoes) ? ($varsMap[$pid] ?? []) : [];
        }

        return [
            'itens' => $itens,
            'contadores' => $contadores,
            'total_filtrado' => $totalFiltrado,
            'offset' => $offset,
            'limit' => $limit,
            'has_more' => $hasMore,
            'resolved_focus_id' => $resolvedFocusId,
        ];
    }

    /**
     * Salva a quantidade planejada de compra para um produto específico.
     */
    public function salvarQtdCompraProduto($idProduto, $qtdCompra)
    {
        $idProduto = (int) $idProduto;
        if ($idProduto <= 0) {
            return false;
        }

        $valor = max(0, (int) $qtdCompra);
        $this->db->where('idProdutos', $idProduto)->update('produtos', ['qtd_compra' => $valor]);

        return $this->db->affected_rows() >= 0;
    }

    /**
     * Lista pedidos de peças/produtos solicitados por clientes (ainda não vinculados a um produto cadastrado).
     */
    public function getPedidosCompraItens($pesquisa = '', $categoria = '', $dataInicio = '', $dataFim = '')
    {
        if (! $this->db->table_exists('pedidos_compra_itens')) {
            return [];
        }

        $this->db->from('pedidos_compra_itens');
        $this->db->where('produto_id IS NULL', null, false);

        if (trim((string) $categoria) !== '') {
            $this->db->where('categoria', trim((string) $categoria));
        }
        $dataIni = trim((string) $dataInicio);
        if ($dataIni !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataIni)) {
            $this->db->where('DATE(created_at) >=', $dataIni);
        }
        $dataFinal = trim((string) $dataFim);
        if ($dataFinal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFinal)) {
            $this->db->where('DATE(created_at) <=', $dataFinal);
        }
        if (trim((string) $pesquisa) !== '') {
            $words = preg_split('/\s+/', trim((string) $pesquisa), -1, PREG_SPLIT_NO_EMPTY);
            if (! empty($words)) {
                $this->db->group_start();
                foreach ($words as $word) {
                    $this->db->group_start();
                    $this->db->like('descricao', $word);
                    $this->db->or_like('categoria', $word);
                    $this->db->group_end();
                }
                $this->db->group_end();
            }
        }

        $this->db->order_by('votos', 'DESC');
        $this->db->order_by('quantidade', 'DESC');
        $this->db->order_by('id', 'DESC');

        return $this->db->get()->result();
    }

    public function getPedidoCompraItemById($id)
    {
        return $this->db->where('id', (int) $id)->limit(1)->get('pedidos_compra_itens')->row();
    }

    public function addPedidoCompraItem(array $data)
    {
        $insert = [
            'descricao' => mb_substr(trim((string) ($data['descricao'] ?? '')), 0, 255),
            'categoria' => trim((string) ($data['categoria'] ?? '')) !== '' ? mb_substr(trim((string) $data['categoria']), 0, 100) : null,
            'quantidade' => max(1, (int) ($data['quantidade'] ?? 1)),
            'votos' => max(0, (int) ($data['votos'] ?? 1)),
            'produto_id' => ! empty($data['produto_id']) ? (int) $data['produto_id'] : null,
        ];

        $this->db->insert('pedidos_compra_itens', $insert);

        return $this->db->affected_rows() === 1 ? (int) $this->db->insert_id() : 0;
    }

    public function updatePedidoCompraItem($id, array $data)
    {
        $update = [];
        if (array_key_exists('descricao', $data)) {
            $desc = mb_substr(trim((string) $data['descricao']), 0, 255);
            if ($desc !== '') {
                $update['descricao'] = $desc;
            }
        }
        if (array_key_exists('categoria', $data)) {
            $cat = trim((string) $data['categoria']);
            $update['categoria'] = $cat !== '' ? mb_substr($cat, 0, 100) : null;
        }
        if (array_key_exists('quantidade', $data)) {
            $update['quantidade'] = max(1, (int) $data['quantidade']);
        }
        if (empty($update)) {
            return true;
        }

        $this->db->where('id', (int) $id)->update('pedidos_compra_itens', $update);

        return $this->db->affected_rows() >= 0;
    }

    public function votarPedidoCompraItem($id, $delta)
    {
        $item = $this->getPedidoCompraItemById($id);
        if (! $item) {
            return false;
        }

        $novosVotos = max(0, (int) $item->votos + (int) $delta);
        $this->db->where('id', (int) $id)->update('pedidos_compra_itens', ['votos' => $novosVotos]);

        return $novosVotos;
    }

    public function deletePedidoCompraItem($id)
    {
        $this->db->where('id', (int) $id)->delete('pedidos_compra_itens');

        return $this->db->affected_rows() >= 0;
    }

    public function vincularPedidoAoProduto($pedidoId, $idProduto)
    {
        $pedidoId = (int) $pedidoId;
        $idProduto = (int) $idProduto;
        if ($pedidoId <= 0 || $idProduto <= 0 || ! $this->db->table_exists('pedidos_compra_itens')) {
            return false;
        }

        $this->db->where('id', $pedidoId)->update('pedidos_compra_itens', ['produto_id' => $idProduto]);

        return $this->db->affected_rows() >= 0;
    }
}
