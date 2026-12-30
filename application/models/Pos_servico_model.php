<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Pos_servico_model extends CI_Model
{
    /** @var bool */
    private static $tablesVerified = false;

    /** @var bool */
    private static $modeloColChecked = false;

    /** @var bool */
    private static $osSynced = false;

    /** @var array|null */
    private static $configsCache = null;

    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    /**
     * Modelos padrão de mensagens do Pós-Serviço (limpos, cordiais e compatíveis com qualquer charset/UTF-8)
     */
    public function getDefaultTemplates(): array
    {
        return [
            'pos_msg_feedback' => "Olá, *{CLIENTE_NOME}*! Tudo bem?\n\nPassando após *{DIAS_CONCLUIDO} dias* da conclusão da sua O.S. *#{NUMERO_OS}* ({APARELHO}) para saber se está tudo funcionando perfeitamente como você esperava.\n\nSe precisar de qualquer suporte ou tiver alguma dúvida, é só chamar por aqui!\n\nAbraço,\n*{EMITENTE}*",
            'pos_msg_google' => "Olá, *{CLIENTE_NOME}*! Que ótimo saber que deu tudo certo com o seu *{APARELHO}* (O.S. #{NUMERO_OS})! ★\n\nSua opinião ajuda muito o nosso trabalho. Se puder dedicar 30 segundinhos para nos avaliar no *Google Maps*, ficaremos muito gratos:\n→ {LINK_GOOGLE}\n\nE se quiser compartilhar uma foto ou story marcando o nosso Instagram (*{LINK_INSTAGRAM}*), vamos adorar repostar!\n\nMuito obrigado pela confiança,\n*{EMITENTE}*",
            'pos_msg_cupom' => "Olá, *{CLIENTE_NOME}*!\n\nComo agradecimento pela confiança na O.S. *#{NUMERO_OS}*, preparamos um cupom exclusivo para o seu próximo atendimento ou compra (você também pode presentear um amigo):\n\n• *Cupom:* {CUPOM_CODIGO}\n• *Desconto:* {CUPOM_DESCONTO}\n• *Válido até:* {CUPOM_VALIDADE}\n\nBasta informar este código no atendimento na *{EMITENTE}*. Até breve!",
        ];
    }

    /**
     * Garante a estrutura automática de banco de dados para o Pós-Serviço e Cupons
     * (Executa as queries de DDL apenas quando ainda não instaladas para evitar overhead a cada requisição)
     */
    public function ensureTables()
    {
        if (self::$tablesVerified) {
            return;
        }

        // Fast-path: verifica nas configurações já carregadas ou com 1 query leve se a tabela e a v2 já foram instaladas
        $CI = &get_instance();
        if (isset($CI->data['configuration']['pos_dias_apos'], $CI->data['configuration']['pos_msg_v2'])
            && $CI->data['configuration']['pos_msg_v2'] === '1'
        ) {
            self::$tablesVerified = true;
            return;
        }

        if ($this->db->table_exists('pos_servico')) {
            $jaInstalado = $this->db->where('config', 'pos_dias_apos')->count_all_results('configuracoes');
            if ($jaInstalado > 0) {
                $this->ensureMsgTemplatesV2();
                self::$tablesVerified = true;
                return;
            }
        }

        // 1. Garante coluna data_faturamento na tabela os
        if ($this->db->table_exists('os')) {
            $osFields = $this->db->list_fields('os');
            if (! in_array('data_faturamento', $osFields)) {
                $this->db->query("ALTER TABLE `os` ADD COLUMN `data_faturamento` DATE DEFAULT NULL AFTER `faturado`");
                // Preenche retroativamente para OS já faturadas
                $this->db->query("
                    UPDATE `os`
                    LEFT JOIN `lancamentos` ON `lancamentos`.`idLancamentos` = `os`.`lancamento`
                    SET `os`.`data_faturamento` = COALESCE(`lancamentos`.`data_pagamento`, `lancamentos`.`data_vencimento`, `os`.`dataFinal`, `os`.`dataInicial`)
                    WHERE `os`.`faturado` = 1 AND `os`.`data_faturamento` IS NULL
                ");
            }
        }

        // 2. Tabela principal de acompanhamento pós-serviço
        $sqlPos = "CREATE TABLE IF NOT EXISTS `pos_servico` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `os_id` INT NOT NULL,
            `clientes_id` INT NOT NULL,
            `status` ENUM('pendente', 'verificado', 'ignorado') NOT NULL DEFAULT 'pendente',
            `avaliacao_nota` TINYINT DEFAULT NULL,
            `avaliacao_comentario` TEXT DEFAULT NULL,
            `anotacoes_internas` TEXT DEFAULT NULL,
            `enviado_feedback_em` DATETIME DEFAULT NULL,
            `enviado_google_em` DATETIME DEFAULT NULL,
            `enviado_insta_em` DATETIME DEFAULT NULL,
            `enviado_cupom_em` DATETIME DEFAULT NULL,
            `cupom_codigo` VARCHAR(50) DEFAULT NULL,
            `cupom_tipo` VARCHAR(15) DEFAULT 'porcento',
            `cupom_valor` DECIMAL(10,2) DEFAULT 0.00,
            `cupom_validade` DATE DEFAULT NULL,
            `cupom_utilizado` TINYINT(1) DEFAULT 0,
            `cupom_utilizado_em` DATETIME DEFAULT NULL,
            `retorno_agendado_data` DATE DEFAULT NULL,
            `retorno_agendado_motivo` VARCHAR(255) DEFAULT NULL,
            `verificado_em` DATETIME DEFAULT NULL,
            `verificado_por` INT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uk_os_id` (`os_id`),
            INDEX `idx_status` (`status`),
            INDEX `idx_clientes_id` (`clientes_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $this->db->query($sqlPos);

        // 3. Configurações padrão na tabela configuracoes (sem quebrar se config for varchar(20))
        if ($this->db->table_exists('configuracoes')) {
            // Amplia coluna config para varchar(60) caso ainda seja varchar(20)
            $colQuery = $this->db->query("SHOW COLUMNS FROM `configuracoes` LIKE 'config'");
            if ($colQuery && ($colRow = $colQuery->row())) {
                if (stripos($colRow->Type, 'varchar(20)') !== false) {
                    $this->db->query("ALTER TABLE `configuracoes` MODIFY COLUMN `config` VARCHAR(60) NOT NULL");
                }
            }

            $templatesPadrao = $this->getDefaultTemplates();
            $defaults = [
                'pos_dias_apos' => '7',
                'pos_dias_maximo' => '30',
                'pos_popup_ativo' => '1',
                'pos_google_maps_url' => '',
                'pos_instagram_url' => '',
                'pos_cupom_padrao_tipo' => 'porcento',
                'pos_cupom_padrao_valor' => '10',
                'pos_cupom_padrao_dias' => '30',
                'pos_msg_feedback' => $templatesPadrao['pos_msg_feedback'],
                'pos_msg_google' => $templatesPadrao['pos_msg_google'],
                'pos_msg_cupom' => $templatesPadrao['pos_msg_cupom'],
            ];

            foreach ($defaults as $key => $val) {
                $exists = $this->db->where('config', $key)->count_all_results('configuracoes');
                if ($exists == 0) {
                    $this->db->insert('configuracoes', [
                        'config' => $key,
                        'valor' => $val,
                    ]);
                }
            }

            $this->ensureMsgTemplatesV2();
        }

        self::$tablesVerified = true;
    }

    /**
     * Migração idempotente v2: garante utf8mb4 em configuracoes e limpa templates antigos com '???'
     */
    private function ensureMsgTemplatesV2(): void
    {
        if (! $this->db->table_exists('configuracoes')) {
            return;
        }

        $v2 = $this->db->where('config', 'pos_msg_v2')->where('valor', '1')->count_all_results('configuracoes');
        if ($v2 > 0) {
            return;
        }

        $statusQuery = $this->db->query("SHOW TABLE STATUS LIKE 'configuracoes'");
        $statusRow = $statusQuery ? $statusQuery->row() : null;
        if ($statusRow && isset($statusRow->Collation) && stripos((string) $statusRow->Collation, 'utf8mb4') !== 0) {
            @$this->db->query("ALTER TABLE `configuracoes` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }

        $templates = $this->getDefaultTemplates();
        foreach ($templates as $key => $novoTexto) {
            $row = $this->db->where('config', $key)->get('configuracoes')->row();
            if (! $row) {
                $this->db->insert('configuracoes', ['config' => $key, 'valor' => $novoTexto]);
            } else {
                $atual = trim((string) ($row->valor ?? ''));
                if ($atual === '' || strpos($atual, '???') !== false) {
                    $this->db->where('config', $key)->update('configuracoes', ['valor' => $novoTexto]);
                }
            }
        }

        $existsV2 = $this->db->where('config', 'pos_msg_v2')->count_all_results('configuracoes');
        if ($existsV2 > 0) {
            $this->db->where('config', 'pos_msg_v2')->update('configuracoes', ['valor' => '1']);
        } else {
            $this->db->insert('configuracoes', ['config' => 'pos_msg_v2', 'valor' => '1']);
        }

        self::$configsCache = null;
    }

    /**
     * Retorna configurações de pós-serviço
     */
    public function getConfigs()
    {
        if (self::$configsCache !== null) {
            return self::$configsCache;
        }

        $rows = $this->db->like('config', 'pos_', 'after')->get('configuracoes')->result();
        $configs = [];
        foreach ($rows as $r) {
            $configs[$r->config] = $r->valor;
        }

        $templates = $this->getDefaultTemplates();

        self::$configsCache = [
            'pos_dias_apos' => isset($configs['pos_dias_apos']) && is_numeric($configs['pos_dias_apos']) ? (int) $configs['pos_dias_apos'] : 7,
            'pos_dias_maximo' => isset($configs['pos_dias_maximo']) && is_numeric($configs['pos_dias_maximo']) ? (int) $configs['pos_dias_maximo'] : 30,
            'pos_popup_ativo' => $configs['pos_popup_ativo'] ?? '1',
            'pos_google_maps_url' => $configs['pos_google_maps_url'] ?? '',
            'pos_instagram_url' => $configs['pos_instagram_url'] ?? '',
            'pos_cupom_padrao_tipo' => $configs['pos_cupom_padrao_tipo'] ?? 'porcento',
            'pos_cupom_padrao_valor' => $configs['pos_cupom_padrao_valor'] ?? '10',
            'pos_cupom_padrao_dias' => isset($configs['pos_cupom_padrao_dias']) ? (int) $configs['pos_cupom_padrao_dias'] : 30,
            'pos_msg_feedback' => ! empty($configs['pos_msg_feedback']) ? $configs['pos_msg_feedback'] : $templates['pos_msg_feedback'],
            'pos_msg_google' => ! empty($configs['pos_msg_google']) ? $configs['pos_msg_google'] : $templates['pos_msg_google'],
            'pos_msg_cupom' => ! empty($configs['pos_msg_cupom']) ? $configs['pos_msg_cupom'] : $templates['pos_msg_cupom'],
        ];

        return self::$configsCache;
    }

    /**
     * Salva configurações personalizadas de pós-serviço
     */
    public function saveConfigs(array $data)
    {
        self::$configsCache = null;
        foreach ($data as $key => $val) {
            if (strpos($key, 'pos_') !== 0) {
                continue;
            }
            $exists = $this->db->where('config', $key)->count_all_results('configuracoes');
            if ($exists > 0) {
                $this->db->where('config', $key)->update('configuracoes', ['valor' => $val]);
            } else {
                $this->db->insert('configuracoes', ['config' => $key, 'valor' => $val]);
            }
        }

        return true;
    }

    /**
     * Sincroniza automaticamente as OS faturadas recentes (últimos 30 dias) na tabela pos_servico
     */
    public function sincronizarOsFaturadas()
    {
        if (self::$osSynced) {
            return;
        }
        self::$osSynced = true;

        $configs = $this->getConfigs();
        $diasMaximo = max(1, (int) ($configs['pos_dias_maximo'] ?? 30));

        $sql = "
            INSERT IGNORE INTO `pos_servico` (`os_id`, `clientes_id`, `status`, `created_at`)
            SELECT `os`.`idOs`, `os`.`clientes_id`, 'pendente', NOW()
            FROM `os`
            LEFT JOIN `lancamentos` ON `lancamentos`.`idLancamentos` = `os`.`lancamento`
            LEFT JOIN `pos_servico` `ps` ON `ps`.`os_id` = `os`.`idOs`
            WHERE (`os`.`faturado` = 1 OR `os`.`status` = 'Faturado')
              AND DATEDIFF(CURDATE(), COALESCE(`os`.`data_faturamento`, `lancamentos`.`data_pagamento`, `lancamentos`.`data_vencimento`, `os`.`dataFinal`, `os`.`dataInicial`)) <= {$diasMaximo}
              AND `ps`.`os_id` IS NULL
        ";
        $this->db->query($sql);
    }

    /**
     * Busca lista completa de acompanhamentos pós-serviço com dados da OS, cliente, técnico, serviços, produtos e checklist
     */
    public function getListaPosServico(array $filters = [])
    {
        $this->sincronizarOsFaturadas();
        if (! self::$modeloColChecked) {
            self::$modeloColChecked = true;
            $this->load->model('os_model');
            $this->os_model->ensureModeloAparelhoColumn();
        }
        $configs = $this->getConfigs();
        $diasMinimos = isset($filters['dias_minimos']) ? (int) $filters['dias_minimos'] : $configs['pos_dias_apos'];
        $diasMaximo = isset($filters['dias_maximo']) ? (int) $filters['dias_maximo'] : (int) ($configs['pos_dias_maximo'] ?? 30);

        $dataRefExpr = "COALESCE(os.data_faturamento, lancamentos.data_pagamento, lancamentos.data_vencimento, os.dataFinal, os.dataInicial)";
        $diasDiffExpr = "DATEDIFF(CURDATE(), {$dataRefExpr})";

        $this->db->select("
            pos_servico.*,
            os.idOs,
            os.dataInicial,
            os.dataFinal,
            os.data_faturamento,
            os.garantia,
            os.modelo_aparelho,
            os.descricaoProduto,
            os.defeito,
            os.laudoTecnico,
            os.observacoes,
            os.valorTotal,
            os.desconto,
            os.valor_desconto,
            os.tipo_desconto,
            os.faturado,
            os.status as os_status,
            {$dataRefExpr} as data_conclusao,
            {$diasDiffExpr} as dias_faturado,
            clientes.idClientes,
            clientes.nomeCliente,
            clientes.telefone as telefone_cliente,
            clientes.celular as celular_cliente,
            clientes.email as email_cliente,
            clientes.contato as contato_cliente,
            usuarios.nome as nome_tecnico
        ", false);

        $this->db->from('pos_servico');
        $this->db->join('os', 'os.idOs = pos_servico.os_id');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id', 'left');
        $this->db->join('lancamentos', 'lancamentos.idLancamentos = os.lancamento', 'left');

        // Filtro por ID específico da OS
        if (! empty($filters['os_id'])) {
            $this->db->where('os.idOs', (int) $filters['os_id']);
        } else {
            // Apenas OS faturadas e dentro do limite máximo de dias (ex: até 30 dias para trás)
            $this->db->group_start();
            $this->db->where('os.faturado', 1);
            $this->db->or_where('os.status', 'Faturado');
            $this->db->group_end();

            if ($diasMaximo > 0) {
                $this->db->where("{$diasDiffExpr} >=", 0);
                $this->db->where("{$diasDiffExpr} <=", $diasMaximo);
            }
        }

        // Filtro de janela de dias
        $janela = $filters['janela'] ?? 'elegiveis';
        if ($janela === 'elegiveis') {
            $this->db->where("{$diasDiffExpr} >=", $diasMinimos);
        } elseif ($janela === 'exato_7') {
            $this->db->where("{$diasDiffExpr}", $diasMinimos);
        } elseif ($janela === 'recentes') {
            $this->db->where("{$diasDiffExpr} <", $diasMinimos);
        }

        // Filtro de status de acompanhamento
        if (! empty($filters['status']) && $filters['status'] !== 'todos') {
            if ($filters['status'] === 'com_cupom') {
                $this->db->where('pos_servico.cupom_codigo IS NOT NULL', null, false);
                $this->db->where('pos_servico.cupom_codigo !=', '');
            } elseif ($filters['status'] === 'com_retorno') {
                $this->db->where('pos_servico.retorno_agendado_data IS NOT NULL', null, false);
            } elseif ($filters['status'] === 'sem_telefone') {
                $this->db->where("(TRIM(COALESCE(clientes.celular, '')) = '' AND TRIM(COALESCE(clientes.telefone, '')) = '')", null, false);
            } else {
                $this->db->where('pos_servico.status', $filters['status']);
            }
        }

        // Busca por termo (nome do cliente, celular, nº OS, aparelho, cupom)
        if (! empty($filters['pesquisa'])) {
            $termo = trim($filters['pesquisa']);
            $this->db->group_start();
            $this->db->like('clientes.nomeCliente', $termo);
            $this->db->or_like('clientes.celular', $termo);
            $this->db->or_like('clientes.telefone', $termo);
            $this->db->or_like('os.idOs', $termo);
            $this->db->or_like('os.modelo_aparelho', $termo);
            $this->db->or_like('os.descricaoProduto', $termo);
            $this->db->or_like('pos_servico.cupom_codigo', $termo);
            $this->db->group_end();
        }

        $this->db->order_by("CASE WHEN pos_servico.status = 'pendente' THEN 0 WHEN pos_servico.status = 'verificado' THEN 1 ELSE 2 END", 'ASC', false);
        $this->db->order_by('os.idOs', 'DESC');

        if (! empty($filters['limit'])) {
            $this->db->limit((int) $filters['limit']);
        } else {
            $this->db->limit(150);
        }

        $query = $this->db->get();
        $results = $query ? $query->result() : [];

        if (! empty($results)) {
            $osIds = array_map(function ($r) {
                return (int) $r->idOs;
            }, $results);

            // 1. Busca em lote os serviços das OS retornadas (muito mais rápido que subqueries por linha)
            $servMap = [];
            $servTotMap = [];
            $servCols = 'so.os_id, s.nome, so.preco, so.quantidade';
            if ($this->db->field_exists('subTotal', 'servicos_os')) {
                $servCols .= ', so.subTotal';
            }
            if ($this->db->field_exists('desconto', 'servicos_os')) {
                $servCols .= ', so.desconto';
            }
            $servRows = $this->db->select($servCols)
                ->from('servicos_os so')
                ->join('servicos s', 's.idServicos = so.servicos_id', 'left')
                ->where_in('so.os_id', $osIds)
                ->get();
            if ($servRows) {
                foreach ($servRows->result() as $sr) {
                    $oid = (int) $sr->os_id;
                    if (! empty($sr->nome)) {
                        $servMap[$oid][] = $this->limparTexto($sr->nome);
                    }
                    $liq = function_exists('item_valor_liquido')
                        ? item_valor_liquido($sr)
                        : ((isset($sr->subTotal) && (float) $sr->subTotal > 0)
                            ? (float) $sr->subTotal
                            : ((float) $sr->preco * max(1, (float) $sr->quantidade)));
                    $servTotMap[$oid] = ($servTotMap[$oid] ?? 0.0) + $liq;
                }
            }

            // 2. Busca em lote os produtos das OS retornadas
            $prodMap = [];
            $prodTotMap = [];
            $prodCols = 'po.os_id, p.descricao, po.preco, po.quantidade';
            if ($this->db->field_exists('subTotal', 'produtos_os')) {
                $prodCols .= ', po.subTotal';
            }
            if ($this->db->field_exists('desconto', 'produtos_os')) {
                $prodCols .= ', po.desconto';
            }
            $prodRows = $this->db->select($prodCols)
                ->from('produtos_os po')
                ->join('produtos p', 'p.idProdutos = po.produtos_id', 'left')
                ->where_in('po.os_id', $osIds)
                ->get();
            if ($prodRows) {
                foreach ($prodRows->result() as $pr) {
                    $oid = (int) $pr->os_id;
                    if (! empty($pr->descricao)) {
                        $prodMap[$oid][] = $this->limparTexto($pr->descricao);
                    }
                    $liq = function_exists('item_valor_liquido')
                        ? item_valor_liquido($pr)
                        : ((isset($pr->subTotal) && (float) $pr->subTotal > 0)
                            ? (float) $pr->subTotal
                            : ((float) $pr->preco * max(1, (float) $pr->quantidade)));
                    $prodTotMap[$oid] = ($prodTotMap[$oid] ?? 0.0) + $liq;
                }
            }

            // 3. Busca em lote dados do checklist se a tabela existir
            $chkMap = [];
            if ($this->db->table_exists('checklists')) {
                $chkQuery = $this->db->select('os_id, type, device_model, battery_health, observations, imei_entry')
                    ->where_in('os_id', $osIds)
                    ->get('checklists');
                if ($chkQuery) {
                    foreach ($chkQuery->result() as $c) {
                        if (! isset($chkMap[$c->os_id]) || $c->type === 'saida') {
                            $chkMap[$c->os_id] = $c;
                        }
                    }
                }
            }

            // 4. Busca em lote se já existe evento de retorno lançado na Agenda
            $agendaRetornoMap = $this->getAgendaEventosRetornoMap($osIds);

            foreach ($results as &$r) {
                $oid = (int) $r->idOs;
                $r->nomeCliente = $this->limparTexto($r->nomeCliente ?? '');
                $r->lista_servicos = isset($servMap[$oid]) ? implode(', ', $servMap[$oid]) : '';
                $r->lista_produtos = isset($prodMap[$oid]) ? implode(', ', $prodMap[$oid]) : '';
                $r->totalServicos = $servTotMap[$oid] ?? 0.0;
                $r->totalProdutos = $prodTotMap[$oid] ?? 0.0;

                $chk = $chkMap[$oid] ?? null;
                $r->modelo_aparelho = $this->limparTexto($r->modelo_aparelho ?? '');
                $chkModelClean = $chk && ! empty($chk->device_model) ? $this->limparTexto($chk->device_model) : '';
                $r->checklist_modelo = $r->modelo_aparelho !== '' ? $r->modelo_aparelho : $chkModelClean;
                $r->checklist_bateria = $chk && ! empty($chk->battery_health) ? $this->limparTexto($chk->battery_health) : '';
                $r->checklist_imei = $chk && ! empty($chk->imei_entry) ? $this->limparTexto($chk->imei_entry) : '';
                $r->retorno_agenda_evento_id = (int) ($agendaRetornoMap[$oid] ?? 0);
            }
            unset($r);
        }

        return $results;
    }

    /**
     * Retorna contadores e estatísticas para os cards do topo e o popup de rodapé (respeitando o limite de até 30 dias para trás)
     */
    public function getEstatisticas()
    {
        $this->sincronizarOsFaturadas();
        if (! self::$modeloColChecked) {
            self::$modeloColChecked = true;
            $this->load->model('os_model');
            $this->os_model->ensureModeloAparelhoColumn();
        }
        $configs = $this->getConfigs();
        $diasMinimos = (int) $configs['pos_dias_apos'];
        $diasMaximo = max(1, (int) ($configs['pos_dias_maximo'] ?? 30));

        $dataRefExpr = "COALESCE(os.data_faturamento, lancamentos.data_pagamento, lancamentos.data_vencimento, os.dataFinal, os.dataInicial)";
        $diasDiffExpr = "DATEDIFF(CURDATE(), {$dataRefExpr})";

        $sql = "
            SELECT
                SUM(CASE WHEN pos_servico.status = 'pendente' AND {$diasDiffExpr} >= {$diasMinimos} AND {$diasDiffExpr} <= {$diasMaximo} THEN 1 ELSE 0 END) as pendentes_7dias,
                SUM(CASE WHEN pos_servico.status = 'pendente' AND {$diasDiffExpr} >= 0 AND {$diasDiffExpr} < {$diasMinimos} THEN 1 ELSE 0 END) as aguardando_prazo,
                SUM(CASE WHEN pos_servico.status = 'verificado' AND {$diasDiffExpr} >= 0 AND {$diasDiffExpr} <= {$diasMaximo} THEN 1 ELSE 0 END) as verificados,
                SUM(CASE WHEN pos_servico.status = 'ignorado' AND {$diasDiffExpr} >= 0 AND {$diasDiffExpr} <= {$diasMaximo} THEN 1 ELSE 0 END) as arquivados,
                SUM(CASE WHEN pos_servico.cupom_codigo IS NOT NULL AND pos_servico.cupom_codigo != '' AND {$diasDiffExpr} >= 0 AND {$diasDiffExpr} <= {$diasMaximo} THEN 1 ELSE 0 END) as total_cupons,
                SUM(CASE WHEN pos_servico.cupom_utilizado = 1 AND {$diasDiffExpr} >= 0 AND {$diasDiffExpr} <= {$diasMaximo} THEN 1 ELSE 0 END) as cupons_resgatados,
                SUM(CASE WHEN TRIM(COALESCE(clientes.celular, '')) = '' AND TRIM(COALESCE(clientes.telefone, '')) = '' AND {$diasDiffExpr} >= 0 AND {$diasDiffExpr} <= {$diasMaximo} THEN 1 ELSE 0 END) as sem_telefone,
                SUM(CASE WHEN pos_servico.retorno_agendado_data IS NOT NULL AND {$diasDiffExpr} >= 0 AND {$diasDiffExpr} <= {$diasMaximo} THEN 1 ELSE 0 END) as com_retorno,
                AVG(CASE WHEN pos_servico.avaliacao_nota > 0 AND {$diasDiffExpr} >= 0 AND {$diasDiffExpr} <= {$diasMaximo} THEN pos_servico.avaliacao_nota ELSE NULL END) as media_avaliacao,
                COUNT(CASE WHEN pos_servico.avaliacao_nota > 0 AND {$diasDiffExpr} >= 0 AND {$diasDiffExpr} <= {$diasMaximo} THEN 1 ELSE NULL END) as total_avaliacoes
            FROM pos_servico
            JOIN os ON os.idOs = pos_servico.os_id
            JOIN clientes ON clientes.idClientes = os.clientes_id
            LEFT JOIN lancamentos ON lancamentos.idLancamentos = os.lancamento
            WHERE (os.faturado = 1 OR os.status = 'Faturado')
              AND {$diasDiffExpr} >= 0
              AND {$diasDiffExpr} <= {$diasMaximo}
        ";

        $query = $this->db->query($sql);
        $row = $query ? $query->row() : null;

        return [
            'pendentes_7dias' => (int) ($row->pendentes_7dias ?? 0),
            'aguardando_prazo' => (int) ($row->aguardando_prazo ?? 0),
            'verificados' => (int) ($row->verificados ?? 0),
            'arquivados' => (int) ($row->arquivados ?? 0),
            'total_cupons' => (int) ($row->total_cupons ?? 0),
            'cupons_resgatados' => (int) ($row->cupons_resgatados ?? 0),
            'sem_telefone' => (int) ($row->sem_telefone ?? 0),
            'com_retorno' => (int) ($row->com_retorno ?? 0),
            'media_avaliacao' => $row && $row->media_avaliacao ? round((float) $row->media_avaliacao, 1) : 0.0,
            'total_avaliacoes' => (int) ($row->total_avaliacoes ?? 0),
            'dias_configurados' => $diasMinimos,
            'dias_maximo' => $diasMaximo,
        ];
    }

    /**
     * Busca um registro completo pelo ID da OS (direto pelo ID, sem carregar a tabela inteira)
     */
    public function getByOsId($os_id)
    {
        $os_id = (int) $os_id;
        if ($os_id <= 0) {
            return null;
        }

        // Garante que essa OS tenha linha em pos_servico mesmo se ainda não sincronizada
        $exists = $this->db->where('os_id', $os_id)->count_all_results('pos_servico');
        if ($exists == 0) {
            $osRow = $this->db->select('idOs, clientes_id')->where('idOs', $os_id)->get('os')->row();
            if ($osRow) {
                $this->db->query(
                    "INSERT IGNORE INTO `pos_servico` (`os_id`, `clientes_id`, `status`, `created_at`) VALUES (?, ?, 'pendente', NOW())",
                    [(int) $osRow->idOs, (int) $osRow->clientes_id]
                );
            }
        }

        $lista = $this->getListaPosServico([
            'os_id' => $os_id,
            'janela' => 'todas',
            'status' => 'todos',
            'limit' => 1,
        ]);

        return ! empty($lista) ? $lista[0] : null;
    }

    /**
     * Atualiza dados de acompanhamento pós-serviço de uma OS
     */
    public function atualizarPosServico($os_id, array $data)
    {
        $this->sincronizarOsFaturadas();
        if (! self::$modeloColChecked) {
            self::$modeloColChecked = true;
            $this->load->model('os_model');
            $this->os_model->ensureModeloAparelhoColumn();
        }
        $exists = $this->db->where('os_id', (int) $os_id)->get('pos_servico')->row();
        if (! $exists) {
            $osRow = $this->db->where('idOs', (int) $os_id)->get('os')->row();
            if (! $osRow) {
                return false;
            }
            $data['os_id'] = (int) $os_id;
            $data['clientes_id'] = (int) $osRow->clientes_id;
            return $this->db->insert('pos_servico', $data);
        }

        return $this->db->where('os_id', (int) $os_id)->update('pos_servico', $data);
    }

    /**
     * Remove tags HTML e decodifica entidades para evitar dupla codificação na UI/JSON
     */
    public function limparTexto($valor): string
    {
        return trim(html_entity_decode(strip_tags((string) $valor), ENT_QUOTES, 'UTF-8'));
    }

    /**
     * Atualiza o número de celular/WhatsApp diretamente no cadastro do cliente
     */
    public function atualizarTelefoneCliente(int $clienteId, string $telefoneFormatado): bool
    {
        if ($clienteId <= 0 || trim($telefoneFormatado) === '') {
            return false;
        }

        $valor = mb_substr(trim($telefoneFormatado), 0, 20);

        return (bool) $this->db
            ->where('idClientes', $clienteId)
            ->update('clientes', ['celular' => $valor]);
    }

    /**
     * Mapeia em lote eventos de retorno já lançados na tabela agenda_eventos para as OS listadas
     */
    public function getAgendaEventosRetornoMap(array $osIds): array
    {
        if (empty($osIds) || ! $this->db->table_exists('agenda_eventos')) {
            return [];
        }

        $uids = [];
        $uidToOs = [];
        foreach ($osIds as $oid) {
            $oid = (int) $oid;
            if ($oid > 0) {
                $uid = 'pos_retorno_os_' . $oid;
                $uids[] = $uid;
                $uidToOs[$uid] = $oid;
            }
        }
        if (empty($uids)) {
            return [];
        }

        $rows = $this->db->select('id, uid_externo')
            ->from('agenda_eventos')
            ->where('ativo', 1)
            ->where_in('uid_externo', $uids)
            ->get();

        $map = [];
        if ($rows) {
            foreach ($rows->result() as $row) {
                if (isset($uidToOs[$row->uid_externo])) {
                    $map[$uidToOs[$row->uid_externo]] = (int) $row->id;
                }
            }
        }

        return $map;
    }

    /**
     * Retorna revisões/retornos preventivos próximos ou vencidos recentemente para o popup de rodapé
     */
    public function getRetornosProximos(int $diasAntecedencia = 7, int $diasAtraso = 14, int $limit = 10): array
    {
        $this->sincronizarOsFaturadas();
        if (! self::$modeloColChecked) {
            self::$modeloColChecked = true;
            $this->load->model('os_model');
            $this->os_model->ensureModeloAparelhoColumn();
        }
        $diasAntecedencia = max(0, $diasAntecedencia);
        $diasAtraso = max(0, $diasAtraso);
        $limit = max(1, min(50, $limit));

        if (! self::$modeloColChecked) {
            self::$modeloColChecked = true;
            $this->load->model('os_model');
            $this->os_model->ensureModeloAparelhoColumn();
        }

        $rows = $this->db->select("
                pos_servico.*,
                os.idOs,
                os.modelo_aparelho,
                os.descricaoProduto,
                clientes.idClientes,
                clientes.nomeCliente,
                clientes.telefone as telefone_cliente,
                clientes.celular as celular_cliente,
                DATEDIFF(pos_servico.retorno_agendado_data, CURDATE()) as dias_para_retorno
            ", false)
            ->from('pos_servico')
            ->join('os', 'os.idOs = pos_servico.os_id')
            ->join('clientes', 'clientes.idClientes = os.clientes_id')
            ->where('pos_servico.retorno_agendado_data IS NOT NULL', null, false)
            ->where('pos_servico.status !=', 'ignorado')
            ->where("pos_servico.retorno_agendado_data BETWEEN DATE_SUB(CURDATE(), INTERVAL {$diasAtraso} DAY) AND DATE_ADD(CURDATE(), INTERVAL {$diasAntecedencia} DAY)", null, false)
            ->order_by('pos_servico.retorno_agendado_data', 'ASC')
            ->order_by('os.idOs', 'DESC')
            ->limit($limit)
            ->get();

        $lista = $rows ? $rows->result() : [];
        foreach ($lista as &$r) {
            $r->nomeCliente = $this->limparTexto($r->nomeCliente ?? '');
            $r->retorno_agendado_motivo = $this->limparTexto($r->retorno_agendado_motivo ?? '');
            $r->modelo_aparelho = $this->limparTexto($r->modelo_aparelho ?? '');
            $r->descricaoProduto = $this->limparTexto($r->descricaoProduto ?? '');
        }
        unset($r);

        return $lista;
    }

    /**
     * Busca um cupom emitido no Pós-Serviço pelo código exato
     */
    public function buscarCupomPorCodigo(string $codigo)
    {
        $codigo = strtoupper(trim($codigo));
        if ($codigo === '') {
            return null;
        }

        $row = $this->db->select('pos_servico.*, clientes.nomeCliente')
            ->from('pos_servico')
            ->join('clientes', 'clientes.idClientes = pos_servico.clientes_id', 'left')
            ->where('UPPER(pos_servico.cupom_codigo) =', $codigo)
            ->limit(1)
            ->get()
            ->row();

        if ($row) {
            $row->nomeCliente = $this->limparTexto($row->nomeCliente ?? '');
        }

        return $row;
    }

    /**
     * Consolida dados analíticos de Satisfação, Taxa de Contato, Cupons e Desempenho por Técnico
     */
    public function getRelatorioSatisfacao(int $periodoDias = 30): array
    {
        $this->sincronizarOsFaturadas();
        if (! self::$modeloColChecked) {
            self::$modeloColChecked = true;
            $this->load->model('os_model');
            $this->os_model->ensureModeloAparelhoColumn();
        }
        $dataRefExpr = "COALESCE(os.data_faturamento, lancamentos.data_pagamento, lancamentos.data_vencimento, os.dataFinal, os.dataInicial)";
        $diasDiffExpr = "DATEDIFF(CURDATE(), {$dataRefExpr})";
        $wherePeriodo = $periodoDias > 0 ? "AND {$diasDiffExpr} BETWEEN 0 AND " . (int) $periodoDias : '';

        $sqlResumo = "
            SELECT
                COUNT(*) as total_os,
                SUM(CASE WHEN pos_servico.status = 'verificado' THEN 1 ELSE 0 END) as verificados,
                SUM(CASE WHEN pos_servico.status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
                SUM(CASE WHEN pos_servico.status = 'ignorado' THEN 1 ELSE 0 END) as arquivados,
                SUM(CASE WHEN pos_servico.enviado_feedback_em IS NOT NULL THEN 1 ELSE 0 END) as feedbacks_enviados,
                SUM(CASE WHEN pos_servico.retorno_agendado_data IS NOT NULL THEN 1 ELSE 0 END) as retornos_agendados,
                COUNT(CASE WHEN pos_servico.avaliacao_nota BETWEEN 1 AND 5 THEN 1 ELSE NULL END) as total_avaliacoes,
                AVG(CASE WHEN pos_servico.avaliacao_nota BETWEEN 1 AND 5 THEN pos_servico.avaliacao_nota ELSE NULL END) as media_geral,
                SUM(CASE WHEN pos_servico.avaliacao_nota >= 4 THEN 1 ELSE 0 END) as promotores,
                SUM(CASE WHEN pos_servico.avaliacao_nota = 3 THEN 1 ELSE 0 END) as neutros,
                SUM(CASE WHEN pos_servico.avaliacao_nota BETWEEN 1 AND 2 THEN 1 ELSE 0 END) as detratores,
                SUM(CASE WHEN pos_servico.avaliacao_nota = 5 THEN 1 ELSE 0 END) as nota_5,
                SUM(CASE WHEN pos_servico.avaliacao_nota = 4 THEN 1 ELSE 0 END) as nota_4,
                SUM(CASE WHEN pos_servico.avaliacao_nota = 3 THEN 1 ELSE 0 END) as nota_3,
                SUM(CASE WHEN pos_servico.avaliacao_nota = 2 THEN 1 ELSE 0 END) as nota_2,
                SUM(CASE WHEN pos_servico.avaliacao_nota = 1 THEN 1 ELSE 0 END) as nota_1,
                SUM(CASE WHEN pos_servico.cupom_codigo IS NOT NULL AND pos_servico.cupom_codigo != '' THEN 1 ELSE 0 END) as total_cupons,
                SUM(CASE WHEN pos_servico.cupom_utilizado = 1 THEN 1 ELSE 0 END) as cupons_resgatados
            FROM pos_servico
            JOIN os ON os.idOs = pos_servico.os_id
            LEFT JOIN lancamentos ON lancamentos.idLancamentos = os.lancamento
            WHERE (os.faturado = 1 OR os.status = 'Faturado')
              {$wherePeriodo}
        ";
        $resRow = $this->db->query($sqlResumo)->row();

        $totalOs = (int) ($resRow->total_os ?? 0);
        $verificados = (int) ($resRow->verificados ?? 0);
        $totalCupons = (int) ($resRow->total_cupons ?? 0);
        $cuponsResgatados = (int) ($resRow->cupons_resgatados ?? 0);

        $resumo = [
            'total_os' => $totalOs,
            'verificados' => $verificados,
            'pendentes' => (int) ($resRow->pendentes ?? 0),
            'arquivados' => (int) ($resRow->arquivados ?? 0),
            'taxa_verificacao' => $totalOs > 0 ? round(($verificados / $totalOs) * 100, 1) : 0.0,
            'feedbacks_enviados' => (int) ($resRow->feedbacks_enviados ?? 0),
            'retornos_agendados' => (int) ($resRow->retornos_agendados ?? 0),
            'total_avaliacoes' => (int) ($resRow->total_avaliacoes ?? 0),
            'media_geral' => $resRow && $resRow->media_geral ? round((float) $resRow->media_geral, 1) : 0.0,
            'promotores' => (int) ($resRow->promotores ?? 0),
            'neutros' => (int) ($resRow->neutros ?? 0),
            'detratores' => (int) ($resRow->detratores ?? 0),
            'total_cupons' => $totalCupons,
            'cupons_resgatados' => $cuponsResgatados,
            'taxa_resgate' => $totalCupons > 0 ? round(($cuponsResgatados / $totalCupons) * 100, 1) : 0.0,
        ];

        $distribuicao = [
            5 => (int) ($resRow->nota_5 ?? 0),
            4 => (int) ($resRow->nota_4 ?? 0),
            3 => (int) ($resRow->nota_3 ?? 0),
            2 => (int) ($resRow->nota_2 ?? 0),
            1 => (int) ($resRow->nota_1 ?? 0),
        ];

        $sqlTecnicos = "
            SELECT
                COALESCE(usuarios.idUsuarios, 0) as tecnico_id,
                COALESCE(NULLIF(TRIM(usuarios.nome), ''), 'Não informado') as tecnico_nome,
                COUNT(*) as total_os,
                SUM(CASE WHEN pos_servico.status = 'verificado' THEN 1 ELSE 0 END) as verificados,
                COUNT(CASE WHEN pos_servico.avaliacao_nota BETWEEN 1 AND 5 THEN 1 ELSE NULL END) as total_avaliacoes,
                AVG(CASE WHEN pos_servico.avaliacao_nota BETWEEN 1 AND 5 THEN pos_servico.avaliacao_nota ELSE NULL END) as media_nota,
                SUM(CASE WHEN pos_servico.cupom_codigo IS NOT NULL AND pos_servico.cupom_codigo != '' THEN 1 ELSE 0 END) as cupons_gerados,
                SUM(CASE WHEN pos_servico.cupom_utilizado = 1 THEN 1 ELSE 0 END) as cupons_resgatados
            FROM pos_servico
            JOIN os ON os.idOs = pos_servico.os_id
            LEFT JOIN usuarios ON usuarios.idUsuarios = os.usuarios_id
            LEFT JOIN lancamentos ON lancamentos.idLancamentos = os.lancamento
            WHERE (os.faturado = 1 OR os.status = 'Faturado')
              {$wherePeriodo}
            GROUP BY COALESCE(usuarios.idUsuarios, 0), COALESCE(NULLIF(TRIM(usuarios.nome), ''), 'Não informado')
            ORDER BY total_os DESC, media_nota DESC
        ";
        $tecRows = $this->db->query($sqlTecnicos)->result();
        $porTecnico = [];
        foreach ($tecRows as $tr) {
            $tOs = (int) $tr->total_os;
            $tVerif = (int) $tr->verificados;
            $porTecnico[] = [
                'tecnico_id' => (int) $tr->tecnico_id,
                'tecnico_nome' => $this->limparTexto($tr->tecnico_nome),
                'total_os' => $tOs,
                'verificados' => $tVerif,
                'taxa_verificacao' => $tOs > 0 ? round(($tVerif / $tOs) * 100, 1) : 0.0,
                'total_avaliacoes' => (int) $tr->total_avaliacoes,
                'media_nota' => $tr->media_nota ? round((float) $tr->media_nota, 1) : 0.0,
                'cupons_gerados' => (int) $tr->cupons_gerados,
                'cupons_resgatados' => (int) $tr->cupons_resgatados,
            ];
        }

        $sqlRecentes = "
            SELECT
                os.idOs as os_id,
                clientes.nomeCliente as cliente,
                COALESCE(NULLIF(TRIM(usuarios.nome), ''), 'Não informado') as tecnico,
                pos_servico.avaliacao_nota as nota,
                pos_servico.avaliacao_comentario as comentario,
                {$dataRefExpr} as data_conclusao,
                pos_servico.cupom_codigo,
                pos_servico.cupom_utilizado
            FROM pos_servico
            JOIN os ON os.idOs = pos_servico.os_id
            JOIN clientes ON clientes.idClientes = os.clientes_id
            LEFT JOIN usuarios ON usuarios.idUsuarios = os.usuarios_id
            LEFT JOIN lancamentos ON lancamentos.idLancamentos = os.lancamento
            WHERE (os.faturado = 1 OR os.status = 'Faturado')
              AND pos_servico.avaliacao_nota BETWEEN 1 AND 5
              {$wherePeriodo}
            ORDER BY pos_servico.updated_at DESC, os.idOs DESC
            LIMIT 25
        ";
        $recRows = $this->db->query($sqlRecentes)->result();
        $recentes = [];
        foreach ($recRows as $rr) {
            $recentes[] = [
                'os_id' => (int) $rr->os_id,
                'cliente' => $this->limparTexto($rr->cliente ?? ''),
                'tecnico' => $this->limparTexto($rr->tecnico ?? ''),
                'nota' => (int) $rr->nota,
                'comentario' => $this->limparTexto($rr->comentario ?? ''),
                'data_conclusao' => ! empty($rr->data_conclusao) ? date('d/m/Y', strtotime($rr->data_conclusao)) : '—',
                'cupom_codigo' => (string) ($rr->cupom_codigo ?? ''),
                'cupom_utilizado' => (int) ($rr->cupom_utilizado ?? 0),
            ];
        }

        return [
            'resumo' => $resumo,
            'distribuicao' => $distribuicao,
            'por_tecnico' => $porTecnico,
            'avaliacoes_recentes' => $recentes,
        ];
    }

    /**
     * Gera um código de cupom único e amigável para o cliente
     */
    public function gerarCodigoCupom($os_id, $nomeCliente = '')
    {
        $prefix = 'VIP';
        if (! empty($nomeCliente)) {
            $clean = preg_replace('/[^A-Za-z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nomeCliente));
            if (strlen($clean) >= 3) {
                $prefix = strtoupper(substr($clean, 0, 3));
            }
        }
        $rand = strtoupper(substr(md5(uniqid((string) $os_id, true)), 0, 3));

        return "{$prefix}-OS{$os_id}-{$rand}";
    }
}
