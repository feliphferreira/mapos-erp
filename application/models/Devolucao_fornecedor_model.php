<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Gerenciamento da fila de peças avariadas para devolução ao fornecedor e lotes confirmados.
 *
 * @property CI_DB_mysqli_driver $db
 */
class Devolucao_fornecedor_model extends CI_Model
{
    private static $schemaChecked = false;

    public function __construct()
    {
        parent::__construct();
    }

    public function ensureSchema()
    {
        if (self::$schemaChecked) {
            return;
        }

        if (! $this->db->table_exists('avarias_fornecedor_itens')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `avarias_fornecedor_itens` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `origem_tipo` VARCHAR(20) NOT NULL DEFAULT 'venda',
                    `origem_id` INT(11) NULL DEFAULT NULL,
                    `item_cancelado_id` INT(11) NULL DEFAULT NULL,
                    `produtos_id` INT(11) NULL DEFAULT NULL,
                    `produto_descricao` VARCHAR(255) NOT NULL,
                    `variacao_nome` VARCHAR(120) NULL DEFAULT NULL,
                    `fornecedor` VARCHAR(160) NULL DEFAULT NULL,
                    `quantidade_total` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
                    `quantidade_devolvida` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `quantidade_pendente` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
                    `custo_unitario` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `observacao` VARCHAR(255) NULL DEFAULT NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'pendente',
                    `usuarios_id` INT(11) NULL DEFAULT NULL,
                    `usuario_nome` VARCHAR(120) NULL DEFAULT NULL,
                    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `atualizado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_afi_status` (`status`, `quantidade_pendente`),
                    KEY `idx_afi_fornecedor` (`fornecedor`),
                    KEY `idx_afi_produto` (`produtos_id`),
                    KEY `idx_afi_item_cancel` (`item_cancelado_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (! $this->db->table_exists('devolucoes_fornecedor_lotes')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `devolucoes_fornecedor_lotes` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `fornecedor` VARCHAR(160) NOT NULL,
                    `data_devolucao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `total_itens` INT(11) NOT NULL DEFAULT 0,
                    `total_quantidade` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `total_custo` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `observacao` VARCHAR(500) NULL DEFAULT NULL,
                    `usuarios_id` INT(11) NULL DEFAULT NULL,
                    `usuario_nome` VARCHAR(120) NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_dfl_fornecedor` (`fornecedor`, `data_devolucao`),
                    KEY `idx_dfl_data` (`data_devolucao`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (! $this->db->table_exists('devolucoes_fornecedor_lote_itens')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `devolucoes_fornecedor_lote_itens` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `lote_id` INT(11) NOT NULL,
                    `avaria_item_id` INT(11) NULL DEFAULT NULL,
                    `produtos_id` INT(11) NULL DEFAULT NULL,
                    `produto_descricao` VARCHAR(255) NOT NULL,
                    `variacao_nome` VARCHAR(120) NULL DEFAULT NULL,
                    `origem_tipo` VARCHAR(20) NOT NULL DEFAULT 'venda',
                    `origem_id` INT(11) NULL DEFAULT NULL,
                    `quantidade` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
                    `custo_unitario` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `custo_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    `observacao` VARCHAR(255) NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_dfli_lote` (`lote_id`),
                    KEY `idx_dfli_avaria` (`avaria_item_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        self::$schemaChecked = true;
    }

    private function limparTexto($texto): string
    {
        $txt = trim(strip_tags((string) $texto));
        if ($txt === '') {
            return '';
        }

        return trim(html_entity_decode($txt, ENT_QUOTES, 'UTF-8'));
    }

    public function listarSugestoesFornecedores(): array
    {
        $this->ensureSchema();
        $mapa = [];

        $adicionar = function ($valor) use (&$mapa) {
            $limpo = mb_substr($this->limparTexto($valor), 0, 160);
            if ($limpo === '') {
                return;
            }
            $chave = mb_strtolower($limpo, 'UTF-8');
            if (! isset($mapa[$chave])) {
                $mapa[$chave] = $limpo;
            }
        };

        $rows1 = $this->db->select('DISTINCT fornecedor', false)
            ->from('avarias_fornecedor_itens')
            ->where('fornecedor IS NOT NULL', null, false)
            ->where('fornecedor !=', '')
            ->get()
            ->result();
        foreach ($rows1 as $r) {
            $adicionar($r->fornecedor ?? '');
        }

        $rows2 = $this->db->select('DISTINCT fornecedor', false)
            ->from('devolucoes_fornecedor_lotes')
            ->where('fornecedor !=', '')
            ->get()
            ->result();
        foreach ($rows2 as $r) {
            $adicionar($r->fornecedor ?? '');
        }

        if ($this->db->table_exists('pedido_compra_comprados') && $this->db->field_exists('fornecedor_obs', 'pedido_compra_comprados')) {
            $rows3 = $this->db->select('DISTINCT fornecedor_obs', false)
                ->from('pedido_compra_comprados')
                ->where('fornecedor_obs IS NOT NULL', null, false)
                ->where('fornecedor_obs !=', '')
                ->limit(150)
                ->get()
                ->result();
            foreach ($rows3 as $r) {
                $adicionar($r->fornecedor_obs ?? '');
            }
        }

        if ($this->db->table_exists('clientes') && $this->db->field_exists('fornecedor', 'clientes')) {
            $rows4 = $this->db->select('nomeCliente')
                ->from('clientes')
                ->where('fornecedor', 1)
                ->limit(150)
                ->get()
                ->result();
            foreach ($rows4 as $r) {
                $adicionar($r->nomeCliente ?? '');
            }
        }

        $lista = array_values($mapa);
        natcasesort($lista);

        return array_values($lista);
    }

    public function registrarAvaria(array $dados): int
    {
        $this->ensureSchema();

        $qtd = round(max(0.01, (float) ($dados['quantidade'] ?? 1)), 2);
        $origemTipo = trim((string) ($dados['origem_tipo'] ?? 'venda'));
        if (! in_array($origemTipo, ['venda', 'os', 'avulsa'], true)) {
            $origemTipo = 'avulsa';
        }

        $fornecedor = mb_substr($this->limparTexto($dados['fornecedor'] ?? ''), 0, 160);
        $row = [
            'origem_tipo' => $origemTipo,
            'origem_id' => ! empty($dados['origem_id']) ? (int) $dados['origem_id'] : null,
            'item_cancelado_id' => ! empty($dados['item_cancelado_id']) ? (int) $dados['item_cancelado_id'] : null,
            'produtos_id' => ! empty($dados['produtos_id']) ? (int) $dados['produtos_id'] : null,
            'produto_descricao' => mb_substr($this->limparTexto($dados['produto_descricao'] ?? 'Peça avariada') ?: 'Peça avariada', 0, 255),
            'variacao_nome' => ! empty($dados['variacao_nome']) ? mb_substr($this->limparTexto($dados['variacao_nome']), 0, 120) : null,
            'fornecedor' => $fornecedor !== '' ? $fornecedor : null,
            'quantidade_total' => $qtd,
            'quantidade_devolvida' => 0.00,
            'quantidade_pendente' => $qtd,
            'custo_unitario' => round(max(0.0, (float) ($dados['custo_unitario'] ?? 0)), 2),
            'observacao' => ! empty($dados['observacao']) ? mb_substr($this->limparTexto($dados['observacao']), 0, 255) : null,
            'status' => 'pendente',
            'usuarios_id' => ! empty($dados['usuarios_id']) ? (int) $dados['usuarios_id'] : null,
            'usuario_nome' => ! empty($dados['usuario_nome']) ? mb_substr($this->limparTexto($dados['usuario_nome']), 0, 120) : null,
        ];

        $this->db->insert('avarias_fornecedor_itens', $row);

        return (int) $this->db->insert_id();
    }

    public function atualizarFornecedorAvaria($id, $fornecedor, $observacao = null): bool
    {
        $this->ensureSchema();
        $id = (int) $id;
        if ($id <= 0) {
            return false;
        }

        $row = $this->db->where('id', $id)->limit(1)->get('avarias_fornecedor_itens')->row();
        if (! $row) {
            return false;
        }

        $fornLimpo = mb_substr($this->limparTexto($fornecedor), 0, 160);
        $upd = [
            'fornecedor' => $fornLimpo !== '' ? $fornLimpo : null,
        ];
        if ($observacao !== null) {
            $obsLimpa = mb_substr($this->limparTexto($observacao), 0, 255);
            $upd['observacao'] = $obsLimpa !== '' ? $obsLimpa : null;
        }

        $this->db->where('id', $id)->update('avarias_fornecedor_itens', $upd);

        if (! empty($row->item_cancelado_id) && $this->db->field_exists('fornecedor', 'vendas_itens_cancelados')) {
            $this->db->where('id', (int) $row->item_cancelado_id)->update('vendas_itens_cancelados', [
                'fornecedor' => $upd['fornecedor'],
            ]);
        }

        return true;
    }

    public function excluirAvariaPendente($id): array
    {
        $this->ensureSchema();
        $id = (int) $id;
        $row = $this->db->where('id', $id)->limit(1)->get('avarias_fornecedor_itens')->row();
        if (! $row) {
            return ['ok' => false, 'msg' => 'Registro de avaria não encontrado.'];
        }
        if ((string) $row->origem_tipo !== 'avulsa') {
            return ['ok' => false, 'msg' => 'Avarias originadas de Venda ou O.S. não podem ser excluídas aqui.'];
        }
        if ((float) $row->quantidade_devolvida > 0.004) {
            return ['ok' => false, 'msg' => 'Esta avaria já possui quantidade devolvida ao fornecedor.'];
        }

        $this->db->where('id', $id)->delete('avarias_fornecedor_itens');

        return ['ok' => true];
    }

    private function resolverTipoOcorrencia(?string $motivoCancelado, ?string $observacao): string
    {
        $motivo = strtolower(trim((string) $motivoCancelado));
        if (in_array($motivo, ['troca', 'devolucao', 'avaria'], true)) {
            return $motivo;
        }
        $obs = mb_strtolower(trim((string) $observacao), 'UTF-8');
        if (mb_strpos($obs, 'troca de peça') === 0 || mb_strpos($obs, 'troca de peca') === 0) {
            return 'troca';
        }
        if (mb_strpos($obs, 'devolução') === 0 || mb_strpos($obs, 'devolucao') === 0) {
            return 'devolucao';
        }

        return 'avaria';
    }

    private function limparPrefixoObservacao(?string $observacao, string $tipo): string
    {
        $obs = trim((string) $observacao);
        if ($obs === '') {
            return '';
        }
        if ($tipo === 'troca') {
            $obs = preg_replace('/^Troca de pe[çc]a(?:\s+com\s+defeito)?(?:\s*[-–|:]\s*)?/iu', '', $obs);
        } elseif ($tipo === 'devolucao') {
            $obs = preg_replace('/^Devolu[çc][ãa]o(?:\s+do\s+cliente)?(?:\s*[-–|:]\s*)?/iu', '', $obs);
        }

        return trim((string) $obs);
    }

    public function contarPendentes(): int
    {
        $this->ensureSchema();
        $this->db->where('quantidade_pendente >', 0.004);

        return (int) $this->db->count_all_results('avarias_fornecedor_itens');
    }

    public function registrarOuSomarAvariaAvulsa(array $dados): array
    {
        $this->ensureSchema();

        $qtd = round(max(0.01, (float) ($dados['quantidade'] ?? 1)), 2);
        $produtosId = ! empty($dados['produtos_id']) ? (int) $dados['produtos_id'] : 0;
        $descLimpa = mb_substr($this->limparTexto($dados['produto_descricao'] ?? 'Peça avariada') ?: 'Peça avariada', 0, 255);
        $varLimpa = ! empty($dados['variacao_nome']) ? mb_substr($this->limparTexto($dados['variacao_nome']), 0, 120) : '';
        $fornLimpo = mb_substr($this->limparTexto($dados['fornecedor'] ?? ''), 0, 160);
        $obsLimpa = mb_substr($this->limparTexto($dados['observacao'] ?? ''), 0, 255);
        $custoUn = round(max(0.0, (float) ($dados['custo_unitario'] ?? 0)), 2);

        $this->db->from('avarias_fornecedor_itens')
            ->where('origem_tipo', 'avulsa')
            ->where('quantidade_pendente >', 0.004);
        if ($produtosId > 0) {
            $this->db->where('produtos_id', $produtosId);
        } else {
            $this->db->where('produtos_id IS NULL', null, false);
        }
        $candidatos = $this->db->order_by('id', 'DESC')->get()->result() ?: [];

        foreach ($candidatos as $c) {
            if ($produtosId <= 0 && mb_strtolower(trim((string) $c->produto_descricao), 'UTF-8') !== mb_strtolower($descLimpa, 'UTF-8')) {
                continue;
            }
            if (mb_strtolower(trim((string) ($c->variacao_nome ?? '')), 'UTF-8') !== mb_strtolower($varLimpa, 'UTF-8')) {
                continue;
            }
            if (mb_strtolower(trim((string) ($c->fornecedor ?? '')), 'UTF-8') !== mb_strtolower($fornLimpo, 'UTF-8')) {
                continue;
            }

            $novaTotal = round((float) $c->quantidade_total + $qtd, 2);
            $novaPend = round((float) $c->quantidade_pendente + $qtd, 2);
            $upd = [
                'quantidade_total' => $novaTotal,
                'quantidade_pendente' => $novaPend,
                'status' => ((float) $c->quantidade_devolvida > 0.004) ? 'parcial' : 'pendente',
            ];
            if ((float) ($c->custo_unitario ?? 0) <= 0.004 && $custoUn > 0) {
                $upd['custo_unitario'] = $custoUn;
            }
            if ($obsLimpa !== '') {
                $obsAtual = trim((string) ($c->observacao ?? ''));
                if ($obsAtual === '') {
                    $upd['observacao'] = $obsLimpa;
                } elseif (mb_stripos($obsAtual, $obsLimpa, 0, 'UTF-8') === false) {
                    $upd['observacao'] = mb_substr($obsAtual . ' | ' . $obsLimpa, 0, 255);
                }
            }
            $this->db->where('id', (int) $c->id)->update('avarias_fornecedor_itens', $upd);

            return [
                'id' => (int) $c->id,
                'somado' => true,
                'quantidade_pendente' => $novaPend,
            ];
        }

        $novoId = $this->registrarAvaria($dados);

        return [
            'id' => $novoId,
            'somado' => false,
            'quantidade_pendente' => $qtd,
        ];
    }

    public function incrementarAvariaPendente(int $id, float $delta = 1.0): array
    {
        $this->ensureSchema();
        if ($id <= 0) {
            return ['ok' => false, 'msg' => 'Item de avaria inválido.'];
        }
        $delta = round(max(-999.0, min(999.0, $delta)), 2);
        if (abs($delta) < 0.01) {
            return ['ok' => false, 'msg' => 'Variação de quantidade inválida.'];
        }

        $row = $this->db->where('id', $id)->limit(1)->get('avarias_fornecedor_itens')->row();
        if (! $row || (float) $row->quantidade_pendente <= 0.004) {
            return ['ok' => false, 'msg' => 'Peça pendente não encontrada.'];
        }

        $novaTotal = round((float) $row->quantidade_total + $delta, 2);
        $novaPend = round((float) $row->quantidade_pendente + $delta, 2);
        if ($delta < 0 && ($novaPend < 0.996 || $novaTotal < ((float) $row->quantidade_devolvida + 1.0 - 0.004))) {
            return ['ok' => false, 'msg' => 'Quantidade mínima pendente é 1 unidade.'];
        }
        $novoStatus = ((float) $row->quantidade_devolvida > 0.004) ? 'parcial' : 'pendente';

        $this->db->where('id', $id)->update('avarias_fornecedor_itens', [
            'quantidade_total' => $novaTotal,
            'quantidade_pendente' => $novaPend,
            'status' => $novoStatus,
        ]);

        return [
            'ok' => true,
            'id' => $id,
            'quantidade_total' => $novaTotal,
            'quantidade_pendente' => $novaPend,
            'pendentes_cnt' => $this->contarPendentes(),
        ];
    }

    public function listarPendentes(array $filtros = []): array
    {
        $this->ensureSchema();
        $fornecedor = trim((string) ($filtros['fornecedor'] ?? ''));
        $pesquisa = trim((string) ($filtros['pesquisa'] ?? ''));
        $tipoFiltro = strtolower(trim((string) ($filtros['tipo'] ?? '')));
        if (! in_array($tipoFiltro, ['avaria', 'troca', 'devolucao'], true)) {
            $tipoFiltro = '';
        }
        $idsFiltro = isset($filtros['ids']) && is_array($filtros['ids'])
            ? array_values(array_unique(array_filter(array_map('intval', $filtros['ids']), static function ($v) {
                return $v > 0;
            })))
            : [];

        $hasVic = $this->db->table_exists('vendas_itens_cancelados');
        $this->db->select('afi.*' . ($hasVic ? ', vic.motivo AS motivo_cancelado' : ''))
            ->from('avarias_fornecedor_itens AS afi');
        if ($hasVic) {
            $this->db->join('vendas_itens_cancelados AS vic', 'vic.id = afi.item_cancelado_id', 'left');
        }
        $todas = $this->db->where('afi.quantidade_pendente >', 0.004)
            ->order_by('afi.id', 'DESC')
            ->get()
            ->result() ?: [];

        $porFornecedorMap = [];
        $semFornecedorQtd = 0;
        $semFornecedorUn = 0.0;
        foreach ($todas as $r) {
            $f = trim((string) ($r->fornecedor ?? ''));
            $qPend = round((float) $r->quantidade_pendente, 2);
            if ($f === '') {
                $semFornecedorQtd++;
                $semFornecedorUn += $qPend;
            } else {
                $key = mb_strtolower($f, 'UTF-8');
                if (! isset($porFornecedorMap[$key])) {
                    $porFornecedorMap[$key] = [
                        'fornecedor' => $f,
                        'itens' => 0,
                        'unidades' => 0.0,
                    ];
                }
                $porFornecedorMap[$key]['itens']++;
                $porFornecedorMap[$key]['unidades'] = round($porFornecedorMap[$key]['unidades'] + $qPend, 2);
            }
        }

        uasort($porFornecedorMap, static function ($a, $b) {
            return strnatcasecmp($a['fornecedor'], $b['fornecedor']);
        });
        $porFornecedor = array_values($porFornecedorMap);
        if ($semFornecedorQtd > 0) {
            $porFornecedor[] = [
                'fornecedor' => '__sem_fornecedor__',
                'label' => 'Sem fornecedor',
                'itens' => $semFornecedorQtd,
                'unidades' => round($semFornecedorUn, 2),
            ];
        }

        $palavrasBusca = $pesquisa !== '' ? (preg_split('/\s+/', mb_strtolower($pesquisa, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: []) : [];
        $idsLookup = ! empty($idsFiltro) ? array_flip($idsFiltro) : null;

        $itens = [];
        $totalUnidades = 0.0;
        foreach ($todas as $r) {
            if ($idsLookup !== null && ! isset($idsLookup[(int) $r->id])) {
                continue;
            }

            $f = trim((string) ($r->fornecedor ?? ''));
            if ($fornecedor === '__sem_fornecedor__' && $f !== '') {
                continue;
            }
            if ($fornecedor !== '' && $fornecedor !== '__sem_fornecedor__' && mb_strtolower($f, 'UTF-8') !== mb_strtolower($fornecedor, 'UTF-8')) {
                continue;
            }

            $obsRaw = (string) ($r->observacao ?? '');
            $tipoOc = $this->resolverTipoOcorrencia($r->motivo_cancelado ?? '', $obsRaw);
            if ($tipoFiltro !== '' && $tipoOc !== $tipoFiltro) {
                continue;
            }

            if (! empty($palavrasBusca)) {
                $hay = mb_strtolower(
                    implode(' ', [
                        (string) $r->produto_descricao,
                        (string) ($r->variacao_nome ?? ''),
                        (string) ($r->fornecedor ?? ''),
                        $obsRaw,
                        (string) $r->origem_tipo,
                        (string) ($r->origem_id ?? ''),
                        $tipoOc,
                    ]),
                    'UTF-8'
                );
                $casouTodas = true;
                foreach ($palavrasBusca as $palavra) {
                    if (mb_strpos($hay, $palavra) === false) {
                        $casouTodas = false;
                        break;
                    }
                }
                if (! $casouTodas) {
                    continue;
                }
            }

            $qPend = round((float) $r->quantidade_pendente, 2);
            $custoUn = round((float) $r->custo_unitario, 2);
            $totalUnidades = round($totalUnidades + $qPend, 2);
            $obsExib = $this->limparPrefixoObservacao($obsRaw, $tipoOc);

            $itens[] = [
                'id' => (int) $r->id,
                'origem_tipo' => (string) $r->origem_tipo,
                'origem_id' => $r->origem_id ? (int) $r->origem_id : null,
                'tipo_ocorrencia' => $tipoOc,
                'produtos_id' => $r->produtos_id ? (int) $r->produtos_id : null,
                'produto_descricao' => (string) $r->produto_descricao,
                'variacao_nome' => (string) ($r->variacao_nome ?? ''),
                'fornecedor' => $f,
                'quantidade_total' => round((float) $r->quantidade_total, 2),
                'quantidade_devolvida' => round((float) $r->quantidade_devolvida, 2),
                'quantidade_pendente' => $qPend,
                'custo_unitario' => $custoUn,
                'custo_pendente' => round($custoUn * $qPend, 2),
                'observacao' => $obsRaw,
                'observacao_exibicao' => $obsExib,
                'status' => (string) $r->status,
                'usuario_nome' => (string) ($r->usuario_nome ?? ''),
                'criado_em' => (string) $r->criado_em,
                'criado_em_br' => ! empty($r->criado_em) ? date('d/m/Y H:i', strtotime($r->criado_em)) : '',
                'pode_excluir' => ((string) $r->origem_tipo === 'avulsa' && (float) $r->quantidade_devolvida <= 0.004),
            ];
        }

        return [
            'itens' => $itens,
            'por_fornecedor' => $porFornecedor,
            'total_registros' => count($itens),
            'total_geral' => count($todas),
            'total_unidades' => $totalUnidades,
        ];
    }

    public function confirmarDevolucao($fornecedor, array $itensSelecionados, $observacao = '', $usuarioId = null, $usuarioNome = ''): array
    {
        $this->ensureSchema();

        $fornecedor = mb_substr($this->limparTexto($fornecedor), 0, 160);
        if ($fornecedor === '') {
            return ['ok' => false, 'msg' => 'Informe o fornecedor da devolução.'];
        }
        if (empty($itensSelecionados)) {
            return ['ok' => false, 'msg' => 'Selecione ao menos uma peça para confirmar a devolução.'];
        }

        $obsLote = mb_substr($this->limparTexto($observacao), 0, 500);
        $userNome = mb_substr($this->limparTexto($usuarioNome), 0, 120);

        $this->db->trans_start();

        $linhasValidas = [];
        $totalQuantidade = 0.0;
        $totalCusto = 0.0;

        foreach ($itensSelecionados as $sel) {
            $idAvaria = (int) ($sel['id'] ?? 0);
            $qtdDevolver = round((float) ($sel['quantidade'] ?? 0), 2);
            if ($idAvaria <= 0 || $qtdDevolver <= 0.004) {
                $this->db->trans_rollback();
                return ['ok' => false, 'msg' => 'Quantidade inválida em um dos itens selecionados.'];
            }

            $row = $this->db->where('id', $idAvaria)->limit(1)->get('avarias_fornecedor_itens')->row();
            if (! $row) {
                $this->db->trans_rollback();
                return ['ok' => false, 'msg' => 'Item avariado #' . $idAvaria . ' não encontrado.'];
            }

            $qtdPendente = round((float) $row->quantidade_pendente, 2);
            if ($qtdDevolver > $qtdPendente + 0.004) {
                $this->db->trans_rollback();
                return [
                    'ok' => false,
                    'msg' => 'A quantidade informada para "' . $row->produto_descricao . '" excede o saldo pendente.',
                ];
            }

            $fornItem = trim((string) ($row->fornecedor ?? ''));
            if ($fornItem !== '' && mb_strtolower($fornItem, 'UTF-8') !== mb_strtolower($fornecedor, 'UTF-8')) {
                $this->db->trans_rollback();
                return [
                    'ok' => false,
                    'msg' => 'Todos os itens selecionados devem pertencer ao mesmo fornecedor ("' . $fornecedor . '").',
                ];
            }

            $custoUn = round((float) $row->custo_unitario, 2);
            $custoLinha = round($custoUn * $qtdDevolver, 2);
            $totalQuantidade = round($totalQuantidade + $qtdDevolver, 2);
            $totalCusto = round($totalCusto + $custoLinha, 2);

            $linhasValidas[] = [
                'row' => $row,
                'qtd' => $qtdDevolver,
                'custo_un' => $custoUn,
                'custo_total' => $custoLinha,
            ];
        }

        $agora = date('Y-m-d H:i:s');
        $this->db->insert('devolucoes_fornecedor_lotes', [
            'fornecedor' => $fornecedor,
            'data_devolucao' => $agora,
            'total_itens' => count($linhasValidas),
            'total_quantidade' => $totalQuantidade,
            'total_custo' => $totalCusto,
            'observacao' => $obsLote !== '' ? $obsLote : null,
            'usuarios_id' => $usuarioId ? (int) $usuarioId : null,
            'usuario_nome' => $userNome !== '' ? $userNome : null,
        ]);
        $loteId = (int) $this->db->insert_id();

        foreach ($linhasValidas as $lv) {
            $r = $lv['row'];
            $qtdDev = $lv['qtd'];

            $this->db->insert('devolucoes_fornecedor_lote_itens', [
                'lote_id' => $loteId,
                'avaria_item_id' => (int) $r->id,
                'produtos_id' => $r->produtos_id ? (int) $r->produtos_id : null,
                'produto_descricao' => (string) $r->produto_descricao,
                'variacao_nome' => $r->variacao_nome ?: null,
                'origem_tipo' => (string) $r->origem_tipo,
                'origem_id' => $r->origem_id ? (int) $r->origem_id : null,
                'quantidade' => $qtdDev,
                'custo_unitario' => $lv['custo_un'],
                'custo_total' => $lv['custo_total'],
                'observacao' => $r->observacao ?: null,
            ]);

            $novaDevolvida = round((float) $r->quantidade_devolvida + $qtdDev, 2);
            $novaPendente = round(max(0.0, (float) $r->quantidade_total - $novaDevolvida), 2);
            $novoStatus = $novaPendente <= 0.004 ? 'devolvido' : 'parcial';

            $updItem = [
                'quantidade_devolvida' => $novaDevolvida,
                'quantidade_pendente' => $novaPendente,
                'status' => $novoStatus,
            ];
            if (trim((string) ($r->fornecedor ?? '')) === '') {
                $updItem['fornecedor'] = $fornecedor;
                if (! empty($r->item_cancelado_id) && $this->db->field_exists('fornecedor', 'vendas_itens_cancelados')) {
                    $this->db->where('id', (int) $r->item_cancelado_id)->update('vendas_itens_cancelados', [
                        'fornecedor' => $fornecedor,
                    ]);
                }
            }
            $this->db->where('id', (int) $r->id)->update('avarias_fornecedor_itens', $updItem);
        }

        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            return ['ok' => false, 'msg' => 'Erro ao confirmar a devolução ao fornecedor.'];
        }

        return [
            'ok' => true,
            'lote_id' => $loteId,
            'fornecedor' => $fornecedor,
            'total_itens' => count($linhasValidas),
            'total_quantidade' => $totalQuantidade,
            'total_custo' => $totalCusto,
        ];
    }

    public function listarHistoricoLotes(array $filtros = []): array
    {
        $this->ensureSchema();
        $fornecedor = trim((string) ($filtros['fornecedor'] ?? ''));
        $pesquisa = trim((string) ($filtros['pesquisa'] ?? ''));
        $tipoFiltro = strtolower(trim((string) ($filtros['tipo'] ?? '')));
        if (! in_array($tipoFiltro, ['avaria', 'troca', 'devolucao'], true)) {
            $tipoFiltro = '';
        }

        $this->db->from('devolucoes_fornecedor_lotes');
        if ($fornecedor !== '') {
            $this->db->where('fornecedor', $fornecedor);
        }
        $this->db->order_by('data_devolucao', 'DESC');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(150);
        $lotes = $this->db->get()->result() ?: [];

        if (empty($lotes)) {
            return [];
        }

        $loteIds = array_map(static function ($l) {
            return (int) $l->id;
        }, $lotes);

        $hasVic = $this->db->table_exists('vendas_itens_cancelados');
        $this->db->select('dfli.*' . ($hasVic ? ', vic.motivo AS motivo_cancelado' : ''))
            ->from('devolucoes_fornecedor_lote_itens AS dfli')
            ->join('avarias_fornecedor_itens AS afi', 'afi.id = dfli.avaria_item_id', 'left');
        if ($hasVic) {
            $this->db->join('vendas_itens_cancelados AS vic', 'vic.id = afi.item_cancelado_id', 'left');
        }
        $itensRows = $this->db->where_in('dfli.lote_id', $loteIds)
            ->order_by('dfli.id', 'ASC')
            ->get()
            ->result() ?: [];

        $itensPorLote = [];
        foreach ($itensRows as $ir) {
            $obsItem = (string) ($ir->observacao ?? '');
            $tipoOcItem = $this->resolverTipoOcorrencia($ir->motivo_cancelado ?? '', $obsItem);
            $itensPorLote[(int) $ir->lote_id][] = [
                'id' => (int) $ir->id,
                'produtos_id' => $ir->produtos_id ? (int) $ir->produtos_id : null,
                'produto_descricao' => (string) $ir->produto_descricao,
                'variacao_nome' => (string) ($ir->variacao_nome ?? ''),
                'origem_tipo' => (string) $ir->origem_tipo,
                'origem_id' => $ir->origem_id ? (int) $ir->origem_id : null,
                'tipo_ocorrencia' => $tipoOcItem,
                'quantidade' => round((float) $ir->quantidade, 2),
                'custo_unitario' => round((float) $ir->custo_unitario, 2),
                'custo_total' => round((float) $ir->custo_total, 2),
                'observacao' => $this->limparPrefixoObservacao($obsItem, $tipoOcItem),
            ];
        }

        $palavrasBusca = $pesquisa !== '' ? (preg_split('/\s+/', mb_strtolower($pesquisa, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: []) : [];

        $saida = [];
        foreach ($lotes as $l) {
            $lid = (int) $l->id;
            $itensDoLote = $itensPorLote[$lid] ?? [];
            if ($tipoFiltro !== '') {
                $itensDoLote = array_values(array_filter($itensDoLote, static function ($it) use ($tipoFiltro) {
                    return (string) ($it['tipo_ocorrencia'] ?? 'avaria') === $tipoFiltro;
                }));
                if (empty($itensDoLote)) {
                    continue;
                }
            }

            if (! empty($palavrasBusca)) {
                $txtLote = $l->fornecedor . ' ' . ($l->observacao ?? '') . ' #' . $lid;
                foreach ($itensDoLote as $it) {
                    $txtLote .= ' ' . $it['produto_descricao'] . ' ' . $it['variacao_nome'] . ' ' . ($it['observacao'] ?? '') . ' ' . ($it['tipo_ocorrencia'] ?? '');
                }
                $hayLote = mb_strtolower($txtLote, 'UTF-8');
                $casouTodas = true;
                foreach ($palavrasBusca as $palavra) {
                    if (mb_strpos($hayLote, $palavra) === false) {
                        $casouTodas = false;
                        break;
                    }
                }
                if (! $casouTodas) {
                    continue;
                }
            }

            $saida[] = [
                'id' => $lid,
                'fornecedor' => (string) $l->fornecedor,
                'data_devolucao' => (string) $l->data_devolucao,
                'data_devolucao_br' => ! empty($l->data_devolucao) ? date('d/m/Y H:i', strtotime($l->data_devolucao)) : '',
                'total_itens' => (int) $l->total_itens,
                'total_quantidade' => round((float) $l->total_quantidade, 2),
                'total_custo' => round((float) $l->total_custo, 2),
                'observacao' => (string) ($l->observacao ?? ''),
                'usuario_nome' => (string) ($l->usuario_nome ?? ''),
                'pdf_url' => site_url('pedido_compra/pdf_devolucao/' . $lid),
                'itens' => $itensDoLote,
            ];
        }

        return $saida;
    }

    public function getLoteCompleto($loteId): ?array
    {
        $this->ensureSchema();
        $loteId = (int) $loteId;
        if ($loteId <= 0) {
            return null;
        }

        $lote = $this->db->where('id', $loteId)->limit(1)->get('devolucoes_fornecedor_lotes')->row();
        if (! $lote) {
            return null;
        }

        $itens = $this->db->from('devolucoes_fornecedor_lote_itens')
            ->where('lote_id', $loteId)
            ->order_by('id', 'ASC')
            ->get()
            ->result() ?: [];

        return [
            'lote' => $lote,
            'itens' => $itens,
        ];
    }
}
