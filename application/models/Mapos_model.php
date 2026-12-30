<?php

class Mapos_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function get($table, $fields, $where = '', $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $this->db->select($fields);
        $this->db->from($table);
        $this->db->limit($perpage, $start);
        if ($where) {
            $this->db->where($where);
        }

        $query = $this->db->get();

        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    public function getById($id)
    {
        $this->db->from('usuarios');
        $this->db->select('usuarios.*, permissoes.nome as permissao');
        $this->db->join('permissoes', 'permissoes.idPermissao = usuarios.permissoes_id', 'left');
        $this->db->where('idUsuarios', $id);
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    public function ensureSessaoVersaoColumn()
    {
        static $checked = false;
        if ($checked) {
            return true;
        }

        if ($this->db->table_exists('usuarios')) {
            if (! $this->db->field_exists('sessao_versao', 'usuarios')) {
                $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `sessao_versao` INT(11) UNSIGNED NOT NULL DEFAULT 0');
            }
            $checked = true;
            return $this->db->field_exists('sessao_versao', 'usuarios');
        }

        return false;
    }

    public function alterarSenha($senha)
    {
        $temSessaoVersao = $this->ensureSessaoVersaoColumn();
        $temTokenVersao = $this->ensureTokenVersaoColumn();
        $idUsuario = (int) $this->session->userdata('id_admin');

        $this->db->set('senha', password_hash($senha, PASSWORD_DEFAULT));
        if ($temSessaoVersao) {
            $this->db->set('sessao_versao', 'COALESCE(sessao_versao, 0) + 1', false);
        }
        if ($temTokenVersao) {
            $this->db->set('token_versao', 'COALESCE(token_versao, 0) + 1', false);
        }
        $this->db->where('idUsuarios', $idUsuario);
        $this->db->update('usuarios');

        if ($this->db->affected_rows() >= 0) {
            if ($temSessaoVersao) {
                $row = $this->db->select('sessao_versao')->where('idUsuarios', $idUsuario)->limit(1)->get('usuarios')->row();
                if ($row) {
                    $this->session->set_userdata('sessao_versao', (int) $row->sessao_versao);
                }
            }
            if ($this->db->table_exists('api_refresh_tokens')) {
                $this->load->library('Refresh_token');
                $this->refresh_token->revogarDoUsuario($idUsuario);
            }
            return true;
        }

        return false;
    }

    public function emailEmUsoOutroUsuario($email, $usuarioId)
    {
        $email = mb_strtolower(trim((string) $email));
        if ($email === '') {
            return false;
        }

        $this->db->where('LOWER(email) =', $email);
        $this->db->where('idUsuarios !=', (int) $usuarioId);
        return $this->db->count_all_results('usuarios') > 0;
    }

    public function alterarEmail($usuarioId, $novoEmail)
    {
        $usuarioId = (int) $usuarioId;
        $novoEmail = mb_strtolower(trim((string) $novoEmail));
        if ($usuarioId <= 0 || $novoEmail === '') {
            return false;
        }

        $this->db->where('idUsuarios', $usuarioId);
        $this->db->update('usuarios', ['email' => $novoEmail]);

        return $this->db->affected_rows() >= 0;
    }

    public function pesquisar($termo)
    {
        $data = [];
        // buscando clientes
        $this->db->like('nomeCliente', $termo);
        $this->db->or_like('telefone', $termo);
        $this->db->or_like('celular', $termo);
        $this->db->or_like('documento', $termo);
        $this->db->limit(15);
        $data['clientes'] = $this->db->get('clientes')->result();

        // buscando os
        $this->db->like('idOs', $termo);
        $this->db->or_like('descricaoProduto', $termo);
        $this->db->limit(15);
        $data['os'] = $this->db->get('os')->result();

        // buscando produtos
        $this->db->like('codDeBarra', $termo);
        $this->db->or_like('descricao', $termo);
        if ($this->db->field_exists('descricao_detalhada', 'produtos')) {
            $this->db->or_like('descricao_detalhada', $termo);
        }
        $this->db->limit(50);
        $data['produtos'] = $this->db->get('produtos')->result();

        //buscando serviços
        $this->db->like('nome', $termo);
        $this->db->limit(15);
        $data['servicos'] = $this->db->get('servicos')->result();

        return $data;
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

    public function count($table)
    {
        return $this->db->count_all($table);
    }

    public function getOsOrcamentos()
    {
        $this->db->select('os.*, clientes.nomeCliente');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->where('os.status', 'Orçamento');
        $this->db->order_by('os.idOs', 'DESC');
        $this->db->limit(10);

        return $this->db->get()->result();
    }
    
    public function getOsAbertas()
    {
        $this->db->select('os.*, clientes.nomeCliente');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->where('os.status', 'Aberto');
        $this->db->order_by('os.idOs', 'DESC');
        $this->db->limit(10);

        return $this->db->get()->result();
    }

    public function getOsFinalizadas()
    {
        $this->db->select('os.*, clientes.nomeCliente');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->where('os.status', 'Finalizado');
        $this->db->order_by('os.idOs', 'DESC');
        $this->db->limit(10);

        return $this->db->get()->result();
    }

    public function getOsAprovadas()
    {
        $this->db->select('os.*, clientes.nomeCliente');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->where('os.status', 'Aprovado');
        $this->db->order_by('os.idOs', 'DESC');
        $this->db->limit(10);

        return $this->db->get()->result();
    }

    public function getOsAguardandoPecas()
    {
        $this->db->select('os.*, clientes.nomeCliente');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->where('os.status', 'Aguardando Peças');
        $this->db->order_by('os.idOs', 'DESC');
        $this->db->limit(10);

        return $this->db->get()->result();
    }

    public function getOsAndamento()
    {
        $this->db->select('os.*, clientes.nomeCliente');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->where('os.status', 'Em Andamento');
        $this->db->order_by('os.idOs', 'DESC');
        $this->db->limit(10);

        return $this->db->get()->result();
    }

    public function getOsStatus($status)
    {
        if (empty($status)) {
            return [];
        }
        $this->db->select('os.*, clientes.nomeCliente');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->where_in('os.status', $status);
        $this->db->order_by('os.idOs', 'DESC');
        $this->db->limit(10);

        return $this->db->get()->result();
    }
    
    public function getVendasStatus($vstatus)
    {
        if (empty($vstatus)) {
            return [];
        }
        $this->db->select('vendas.*, clientes.nomeCliente');
        $this->db->from('vendas');
        $this->db->join('clientes', 'clientes.idClientes = vendas.clientes_id');
        $this->db->where_in('vendas.status', $vstatus);
        $this->db->order_by('vendas.idVendas', 'DESC');
        $this->db->limit(10);

        return $this->db->get()->result();
    }

    public function getLancamentos()
    {
        $liq = $this->sqlValorLiquidoLancamento();
        $this->db->select("idLancamentos, tipo, cliente_fornecedor, descricao, data_vencimento, forma_pgto, valor, desconto, tipo_desconto, valor_desconto, baixado, ({$liq}) AS valor_liquido", false);
        $this->db->from('lancamentos');
        $this->db->where('baixado', 0);
        $this->db->order_by('data_vencimento', 'ASC');
        $this->db->order_by('idLancamentos', 'DESC');
        $this->db->limit(10);

        $query = $this->db->get();
        return $query !== false ? $query->result() : [];
    }

    public function calendario($start, $end, $status = null)
    {
        $ci = &get_instance();
        $ci->load->model('os_model');
        $ci->os_model->ensureDescontoItensColumns();

        $this->db->select(
            'os.*,
            clientes.nomeCliente,
            COALESCE((SELECT SUM(produtos_os.subTotal) FROM produtos_os WHERE produtos_os.os_id = os.idOs), 0) totalProdutos,
            COALESCE((SELECT SUM(CASE WHEN servicos_os.desconto > 0 THEN servicos_os.subTotal ELSE COALESCE(NULLIF(servicos_os.subTotal, 0), servicos_os.preco * COALESCE(NULLIF(servicos_os.quantidade, 0), 1)) END) FROM servicos_os WHERE servicos_os.os_id = os.idOs), 0) totalServicos'
        );
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('produtos_os', 'produtos_os.os_id = os.idOs', 'left');
        $this->db->join('servicos_os', 'servicos_os.os_id = os.idOs', 'left');
        $this->db->where('os.dataFinal >=', $start);
        $this->db->where('os.dataFinal <=', $end);
        $this->db->group_by('os.idOs');

        if (! empty($status)) {
            $this->db->where('os.status', $status);
        }

        return $this->db->get()->result();
    }

    public function getProdutosMinimo()
    {
        $whereExtra = '';
        if ($this->db->field_exists('controla_estoque', 'produtos')) {
            $whereExtra .= ' AND controla_estoque = 1';
        }
        if ($this->db->field_exists('ativo', 'produtos')) {
            $whereExtra .= ' AND ativo = 1';
        }
        $sql = 'SELECT * FROM produtos WHERE estoque <= estoqueMinimo AND estoqueMinimo > 0' . $whereExtra . ' LIMIT 10';

        return $this->db->query($sql)->result();
    }

    public function getOsEstatisticas()
    {
        $sql = 'SELECT
                    os.status,
                    COUNT(os.idOs) AS total,
                    COALESCE(SUM(
                        COALESCE(
                            NULLIF(os.valor_desconto, 0),
                            NULLIF(os.valorTotal, 0),
                            COALESCE((SELECT SUM(po.subTotal) FROM produtos_os po WHERE po.os_id = os.idOs), 0)
                            + COALESCE((SELECT SUM(so.subTotal) FROM servicos_os so WHERE so.os_id = os.idOs), 0)
                        )
                    ), 0) AS valor_total
                FROM os
                GROUP BY os.status
                ORDER BY total DESC, os.status ASC';

        return $this->db->query($sql)->result();
    }

    private function sqlValorLiquidoLancamento(): string
    {
        return "CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto WHEN COALESCE(desconto, 0) > 0 THEN GREATEST(0, valor - IF(tipo_desconto = 'porcento', (COALESCE(desconto, 0) * valor) / 100, COALESCE(desconto, 0))) ELSE valor END";
    }

    private function sqlDataEfetivaLancamento(): string
    {
        return "CASE WHEN data_pagamento IS NOT NULL AND CAST(data_pagamento AS CHAR) <> '0000-00-00' AND CAST(data_pagamento AS CHAR) <> '' THEN DATE(data_pagamento) ELSE DATE(data_vencimento) END";
    }

    public function getEstatisticasFinanceiro()
    {
        $liq = $this->sqlValorLiquidoLancamento();
        $sql = "SELECT COALESCE(SUM(CASE WHEN baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) as total_receita,
                       COALESCE(SUM(CASE WHEN baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) as total_despesa,
                       COALESCE(SUM(CASE WHEN baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) as total_receita_pendente,
                       COALESCE(SUM(CASE WHEN baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) as total_despesa_pendente FROM lancamentos";
        $query = $this->db->query($sql);
        if ($query !== false) {
            return $query->row();
        }

        return false;
    }

    public function getEstatisticasFinanceiroMes($year)
    {
        $numbersOnly = preg_replace('/[^0-9]/', '', (string) $year);

        if (! $numbersOnly) {
            $numbersOnly = date('Y');
        }

        $liq = $this->sqlValorLiquidoLancamento();
        $dt = $this->sqlDataEfetivaLancamento();

        $sql = "
            SELECT
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 1 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_JAN_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 1 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_JAN_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 2 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_FEV_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 2 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_FEV_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 3 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_MAR_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 3 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_MAR_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 4 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_ABR_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 4 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_ABR_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 5 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_MAI_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 5 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_MAI_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 6 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_JUN_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 6 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_JUN_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 7 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_JUL_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 7 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_JUL_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 8 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_AGO_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 8 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_AGO_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 9 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_SET_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 9 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_SET_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 10 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_OUT_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 10 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_OUT_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 11 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_NOV_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 11 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_NOV_DES,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 12 AND baixado = 1 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_DEZ_REC,
                COALESCE(SUM(CASE WHEN MONTH({$dt}) = 12 AND baixado = 1 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_DEZ_DES
            FROM lancamentos
            WHERE YEAR({$dt}) = ?
        ";
        $query = $this->db->query($sql, [intval($numbersOnly)]);
        if ($query !== false) {
            return $query->row();
        }

        return false;
    }

    public function getEstatisticasFinanceiroDia($year = null)
    {
        // Segue exatamente a regra de Financeiro → Lançamentos (Hoje): DATE(data_vencimento) = hoje
        $hoje = date('Y-m-d');
        $mesAlias = date('m');
        $liq = $this->sqlValorLiquidoLancamento();

        $sql = "
            SELECT
                COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'receita' THEN {$liq} END), 0) AS receita_dia,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'despesa' THEN {$liq} END), 0) AS despesa_dia,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'receita' THEN {$liq} END), 0) AS VALOR_{$mesAlias}_REC,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'despesa' THEN {$liq} END), 0) AS VALOR_{$mesAlias}_DES
            FROM lancamentos
            WHERE DATE(data_vencimento) = ?
        ";
        $query = $this->db->query($sql, [$hoje]);
        if ($query !== false) {
            return $query->row();
        }

        return false;
    }

    public function getEstatisticasFinanceiroMesInadimplencia($year)
    {
        $numbersOnly = preg_replace('/[^0-9]/', '', (string) $year);

        if (! $numbersOnly) {
            $numbersOnly = date('Y');
        }

        $liq = $this->sqlValorLiquidoLancamento();

        $sql = "
            SELECT
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 1 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_JAN_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 1 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_JAN_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 2 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_FEV_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 2 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_FEV_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 3 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_MAR_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 3 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_MAR_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 4 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_ABR_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 4 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_ABR_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 5 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_MAI_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 5 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_MAI_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 6 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_JUN_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 6 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_JUN_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 7 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_JUL_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 7 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_JUL_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 8 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_AGO_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 8 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_AGO_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 9 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_SET_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 9 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_SET_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 10 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_OUT_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 10 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_OUT_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 11 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_NOV_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 11 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_NOV_DES,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 12 AND baixado = 0 AND tipo = 'receita' THEN {$liq} END), 0) AS VALOR_DEZ_REC,
                COALESCE(SUM(CASE WHEN MONTH(data_vencimento) = 12 AND baixado = 0 AND tipo = 'despesa' THEN {$liq} END), 0) AS VALOR_DEZ_DES
            FROM lancamentos
            WHERE YEAR(data_vencimento) = ?
        ";
        $query = $this->db->query($sql, [intval($numbersOnly)]);
        if ($query !== false) {
            return $query->row();
        }

        return false;
    }

    public function getEmitente()
    {
        return $this->db->get('emitente')->row();
    }

    public function addEmitente($nome, $cnpj, $ie, $cep, $logradouro, $numero, $bairro, $cidade, $uf, $telefone, $email, $logo)
    {
        $this->db->set('nome', $nome);
        $this->db->set('cnpj', $cnpj);
        $this->db->set('ie', $ie);
        $this->db->set('cep', $cep);
        $this->db->set('rua', $logradouro);
        $this->db->set('numero', $numero);
        $this->db->set('bairro', $bairro);
        $this->db->set('cidade', $cidade);
        $this->db->set('uf', $uf);
        $this->db->set('telefone', $telefone);
        $this->db->set('email', $email);
        $this->db->set('url_logo', $logo);

        return $this->db->insert('emitente');
    }

    public function editEmitente($id, $nome, $cnpj, $ie, $cep, $logradouro, $numero, $bairro, $cidade, $uf, $telefone, $email)
    {
        $this->db->set('nome', $nome);
        $this->db->set('cnpj', $cnpj);
        $this->db->set('ie', $ie);
        $this->db->set('cep', $cep);
        $this->db->set('rua', $logradouro);
        $this->db->set('numero', $numero);
        $this->db->set('bairro', $bairro);
        $this->db->set('cidade', $cidade);
        $this->db->set('uf', $uf);
        $this->db->set('telefone', $telefone);
        $this->db->set('email', $email);
        $this->db->where('id', $id);

        return $this->db->update('emitente');
    }

    public function editLogo($id, $logo)
    {
        $this->db->set('url_logo', $logo);
        $this->db->where('id', $id);

        return $this->db->update('emitente');
    }

    public function editImageUser($id, $imageUserPath)
    {
        $this->db->set('url_image_user', $imageUserPath);
        $this->db->where('idUsuarios', $id);

        return $this->db->update('usuarios');
    }

    public function check_credentials($email)
    {
        $this->db->where('email', $email);
        $this->db->where('situacao', 1);
        $this->db->limit(1);

        return $this->db->get('usuarios')->row();
    }

    /**
     * Salvar configurações do sistema
     *
     * @param  array  $data
     * @return bool
     */
    public function saveConfiguracao($data)
    {
        try {
            foreach ($data as $key => $valor) {
                $exists = $this->db->where('config', $key)->count_all_results('configuracoes') > 0;
                if ($exists) {
                    $this->db->set('valor', $valor);
                    $this->db->where('config', $key);
                    $this->db->update('configuracoes');
                } else {
                    $this->db->insert('configuracoes', [
                        'config' => $key,
                        'valor' => $valor,
                    ]);
                }
            }
        } catch (Exception $e) {
            return false;
        }

        return true;
    }

    public function ensureTokenVersaoColumn()
    {
        static $checked = false;
        if ($checked) {
            return true;
        }

        if ($this->db->table_exists('usuarios')) {
            if (! $this->db->field_exists('token_versao', 'usuarios')) {
                $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `token_versao` INT(11) UNSIGNED NOT NULL DEFAULT 0');
            }
            $checked = true;
            return $this->db->field_exists('token_versao', 'usuarios');
        }

        return false;
    }

    public function ensureTemaModoColumn()
    {
        static $checked = false;
        if ($checked) {
            return true;
        }

        if ($this->db->table_exists('usuarios')) {
            if (! $this->db->field_exists('tema_modo', 'usuarios')) {
                $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `tema_modo` VARCHAR(30) NULL DEFAULT NULL');
            }
            $checked = true;
            return $this->db->field_exists('tema_modo', 'usuarios');
        }

        return false;
    }

    public static function temasPermitidosUsuario()
    {
        return [
            'default' => 'Padrão (Azul Escuro)',
            'white' => 'Claro (White)',
            'puredark' => 'Escuro Puro (Pure Dark)',
            'darkviolet' => 'Escuro Violeta (Dark Violet)',
            'darkorange' => 'Escuro Laranja (Dark Orange)',
            'whitegreen' => 'Claro Verde (White Green)',
            'whiteblack' => 'Claro Preto (White Black)',
        ];
    }

    public function salvarTemaUsuario($usuarioId, $tema)
    {
        if (! $this->ensureTemaModoColumn()) {
            return false;
        }

        $tema = trim((string) $tema);
        if ($tema !== '' && ! array_key_exists($tema, self::temasPermitidosUsuario())) {
            return false;
        }

        return (bool) $this->db->where('idUsuarios', (int) $usuarioId)
            ->update('usuarios', ['tema_modo' => $tema !== '' ? $tema : null]);
    }

    public function ensureTotpSchema()
    {
        static $checked = false;
        if ($checked) {
            return true;
        }

        if ($this->db->table_exists('usuarios')) {
            if (! $this->db->field_exists('totp_secreto', 'usuarios')) {
                $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `totp_secreto` TEXT NULL DEFAULT NULL');
            }
            if (! $this->db->field_exists('totp_ativado_em', 'usuarios')) {
                $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `totp_ativado_em` DATETIME NULL DEFAULT NULL');
            }
            if (! $this->db->field_exists('totp_ultimo_passo', 'usuarios')) {
                $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `totp_ultimo_passo` BIGINT NULL DEFAULT NULL');
            }
        }

        if (! $this->db->table_exists('usuarios_codigos_recuperacao')) {
            $this->db->query(
                "CREATE TABLE IF NOT EXISTS `usuarios_codigos_recuperacao` (
                    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `usuarios_id` INT(11) NOT NULL,
                    `codigo_hash` CHAR(64) NOT NULL,
                    `usado_em` DATETIME NULL DEFAULT NULL,
                    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_ucr_usuario_usado` (`usuarios_id`, `usado_em`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        $checked = true;
        return true;
    }

    public function ativarTotp($usuarioId, $segredoCifrado, array $hashes, $passo)
    {
        $this->ensureTotpSchema();
        $usuarioId = (int) $usuarioId;

        $this->db->trans_start();
        $this->db->where('idUsuarios', $usuarioId)->update('usuarios', [
            'totp_secreto' => $segredoCifrado,
            'totp_ativado_em' => date('Y-m-d H:i:s'),
            'totp_ultimo_passo' => (int) $passo,
        ]);
        $this->substituirCodigosRecuperacao($usuarioId, $hashes);
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    public function desativarTotp($usuarioId)
    {
        $this->ensureTotpSchema();
        $usuarioId = (int) $usuarioId;

        $this->db->trans_start();
        $this->db->where('idUsuarios', $usuarioId)->update('usuarios', [
            'totp_secreto' => null,
            'totp_ativado_em' => null,
            'totp_ultimo_passo' => null,
        ]);
        $this->db->where('usuarios_id', $usuarioId)->delete('usuarios_codigos_recuperacao');
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    public function substituirCodigosRecuperacao($usuarioId, array $hashes)
    {
        $this->ensureTotpSchema();
        $usuarioId = (int) $usuarioId;
        $agora = date('Y-m-d H:i:s');

        $this->db->where('usuarios_id', $usuarioId)->delete('usuarios_codigos_recuperacao');
        $lote = [];
        foreach ($hashes as $hash) {
            $lote[] = [
                'usuarios_id' => $usuarioId,
                'codigo_hash' => (string) $hash,
                'usado_em' => null,
                'criado_em' => $agora,
            ];
        }
        if (! empty($lote)) {
            $this->db->insert_batch('usuarios_codigos_recuperacao', $lote);
        }

        return true;
    }

    public function contarCodigosRecuperacaoDisponiveis($usuarioId)
    {
        $this->ensureTotpSchema();

        return (int) $this->db->where('usuarios_id', (int) $usuarioId)
            ->where('usado_em IS NULL', null, false)
            ->count_all_results('usuarios_codigos_recuperacao');
    }

    public function usarCodigoDeRecuperacao($usuarioId, $hash)
    {
        $this->ensureTotpSchema();
        $this->db->where('usuarios_id', (int) $usuarioId)
            ->where('codigo_hash', (string) $hash)
            ->where('usado_em IS NULL', null, false)
            ->limit(1)
            ->update('usuarios_codigos_recuperacao', ['usado_em' => date('Y-m-d H:i:s')]);

        return $this->db->affected_rows() === 1;
    }

    public function registrarPassoTotp($usuarioId, $passo)
    {
        $this->ensureTotpSchema();
        $this->db->where('idUsuarios', (int) $usuarioId)
            ->group_start()
            ->where('totp_ultimo_passo IS NULL', null, false)
            ->or_where('totp_ultimo_passo <', (int) $passo)
            ->group_end()
            ->update('usuarios', ['totp_ultimo_passo' => (int) $passo]);

        return $this->db->affected_rows() >= 1;
    }

    public function ensureDashboardPrefsSchema(): bool
    {
        static $checkedByDb = [];
        $dbKey = (string) ($this->db->database ?? 'default');
        if (! empty($checkedByDb[$dbKey])) {
            return true;
        }

        if (! $this->db->table_exists('dashboard_usuario_preferencias')) {
            $this->db->query(
                "CREATE TABLE IF NOT EXISTS `dashboard_usuario_preferencias` (
                    `usuario_id` INT(11) NOT NULL,
                    `config_json` LONGTEXT NULL DEFAULT NULL,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`usuario_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $this->db->data_cache = [];
            $this->db->list_tables(true);
        }

        $ok = $this->db->table_exists('dashboard_usuario_preferencias');
        if ($ok) {
            $checkedByDb[$dbKey] = true;
        }

        return $ok;
    }

    public static function getDashboardWidgetsCatalog(): array
    {
        return [
            [
                'id' => 'atalhos_rapidos',
                'titulo' => 'Atalhos Rápidos',
                'descricao' => 'Acesso direto a PDV, Clientes, Produtos, Serviços, O.S., Vendas e Lançamentos.',
                'icone' => 'bx-grid-alt',
                'categoria' => 'Geral',
                'default_enabled' => true,
                'default_order' => 1,
                'width' => 'full',
                'permissions' => [],
            ],
            [
                'id' => 'kpis_mes',
                'titulo' => 'KPIs Financeiros do Mês',
                'descricao' => 'Receita, despesas, resultado líquido e ticket médio comparados ao mês anterior.',
                'icone' => 'bx-pulse',
                'categoria' => 'Financeiro',
                'default_enabled' => true,
                'default_order' => 2,
                'width' => 'full',
                'permissions' => ['rFinanceiro'],
            ],
            [
                'id' => 'agenda_fluxos',
                'titulo' => 'Agenda & Fluxos',
                'descricao' => 'Calendário mensal e fluxo diário com trava inteligente na linha Agora.',
                'icone' => 'bx-calendar-event',
                'categoria' => 'Operacional',
                'default_enabled' => true,
                'default_order' => 3,
                'width' => 'wide',
                'permissions' => [],
            ],
            [
                'id' => 'estatisticas_sistema',
                'titulo' => 'Estatísticas do Sistema',
                'descricao' => 'Contadores rápidos de cadastros e resumo financeiro de hoje.',
                'icone' => 'bx-layer',
                'categoria' => 'Geral',
                'default_enabled' => true,
                'default_order' => 4,
                'width' => 'side',
                'permissions' => [],
            ],
            [
                'id' => 'evolucao_faturamento',
                'titulo' => 'Evolução de Faturamento',
                'descricao' => 'Gráfico de área dos últimos 12 meses ou últimos 30 dias com zoom por período.',
                'icone' => 'bx-trending-up',
                'categoria' => 'Financeiro',
                'default_enabled' => true,
                'default_order' => 5,
                'width' => 'half',
                'permissions' => ['rFinanceiro'],
            ],
            [
                'id' => 'top_produtos',
                'titulo' => 'Top Produtos',
                'descricao' => 'Ranking de produtos mais vendidos ou mais lucrativos por período.',
                'icone' => 'bx-trophy',
                'categoria' => 'Vendas',
                'default_enabled' => true,
                'default_order' => 6,
                'width' => 'half',
                'permissions' => ['vProduto', 'vVenda', 'vOs'],
            ],
            [
                'id' => 'central_pendencias',
                'titulo' => 'Central de Pendências',
                'descricao' => 'Alertas clicáveis de vencidos, O.S. atrasadas, estoque, pós-serviço e compras.',
                'icone' => 'bx-bell',
                'categoria' => 'Operacional',
                'default_enabled' => true,
                'default_order' => 7,
                'width' => 'half',
                'permissions' => [],
            ],
            [
                'id' => 'formas_pagamento',
                'titulo' => 'Formas de Pagamento',
                'descricao' => 'Distribuição mensal das receitas recebidas por meio de pagamento.',
                'icone' => 'bx-credit-card',
                'categoria' => 'Financeiro',
                'default_enabled' => true,
                'default_order' => 8,
                'width' => 'half',
                'permissions' => ['rFinanceiro'],
            ],
            [
                'id' => 'balanco_mensal',
                'titulo' => 'Balanço Mensal',
                'descricao' => 'Comparativo dos últimos 12 meses de receita líquida, bruta, despesas e inadimplência.',
                'icone' => 'bx-bar-chart-square',
                'categoria' => 'Financeiro',
                'default_enabled' => true,
                'default_order' => 9,
                'width' => 'half',
                'permissions' => ['rFinanceiro'],
            ],
            [
                'id' => 'estatisticas_financeiras',
                'titulo' => 'Resumo Financeiro Consolidado',
                'descricao' => 'Barras comparativas de recebido, a receber, pago, a pagar e saldo.',
                'icone' => 'bx-wallet',
                'categoria' => 'Financeiro',
                'default_enabled' => true,
                'default_order' => 10,
                'width' => 'half',
                'permissions' => ['rFinanceiro'],
            ],
            [
                'id' => 'ranking_vendedores',
                'titulo' => 'Metas e Ranking de Vendedores',
                'descricao' => 'Desempenho mensal, lucro gerado e progresso das metas da equipe.',
                'icone' => 'bx-medal',
                'categoria' => 'Vendas',
                'default_enabled' => true,
                'default_order' => 11,
                'width' => 'half',
                'permissions' => ['rFinanceiro'],
            ],
            [
                'id' => 'os_status',
                'titulo' => 'Ordens de Serviço por Status',
                'descricao' => 'Listagem consolidada em abas das O.S. ativas e recentes.',
                'icone' => 'bx-wrench',
                'categoria' => 'Operacional',
                'default_enabled' => true,
                'default_order' => 12,
                'width' => 'half',
                'permissions' => ['vOs'],
            ],
            [
                'id' => 'os_grafico',
                'titulo' => 'Gráfico de O.S. por Status',
                'descricao' => 'Distribuição das O.S. alternável entre quantidade e valor total.',
                'icone' => 'bx-pie-chart-alt-2',
                'categoria' => 'Operacional',
                'default_enabled' => true,
                'default_order' => 13,
                'width' => 'half',
                'permissions' => ['vOs'],
            ],
            [
                'id' => 'vendas_status',
                'titulo' => 'Status de Vendas',
                'descricao' => 'Últimas vendas abertas, em andamento ou em orçamento.',
                'icone' => 'bx-cart',
                'categoria' => 'Vendas',
                'default_enabled' => true,
                'default_order' => 14,
                'width' => 'half',
                'permissions' => ['vVenda'],
            ],
            [
                'id' => 'lancamentos_pendentes',
                'titulo' => 'Últimos Lançamentos Pendentes',
                'descricao' => 'Contas a receber e a pagar aguardando baixa.',
                'icone' => 'bx-receipt',
                'categoria' => 'Financeiro',
                'default_enabled' => true,
                'default_order' => 15,
                'width' => 'half',
                'permissions' => ['vLancamento', 'rFinanceiro'],
            ],
            [
                'id' => 'estoque_minimo',
                'titulo' => 'Produtos com Estoque Mínimo',
                'descricao' => 'Itens ativos abaixo ou no limite mínimo de reposição.',
                'icone' => 'bx-package',
                'categoria' => 'Estoque',
                'default_enabled' => true,
                'default_order' => 16,
                'width' => 'half',
                'permissions' => ['vProduto'],
            ],
            [
                'id' => 'top_clientes',
                'titulo' => 'Top Clientes',
                'descricao' => 'Clientes que mais compraram ou abriram O.S. no período.',
                'icone' => 'bx-user-check',
                'categoria' => 'Vendas',
                'default_enabled' => true,
                'default_order' => 17,
                'width' => 'half',
                'permissions' => ['vCliente', 'vVenda', 'vOs'],
            ],
            [
                'id' => 'fluxo_caixa_previsto',
                'titulo' => 'Fluxo de Caixa Previsto',
                'descricao' => 'Projeção de entradas, saídas e saldo acumulado para 7, 15 ou 30 dias.',
                'icone' => 'bx-line-chart',
                'categoria' => 'Financeiro',
                'default_enabled' => true,
                'default_order' => 18,
                'width' => 'half',
                'permissions' => ['rFinanceiro'],
            ],
            [
                'id' => 'saude_vitrine',
                'titulo' => 'Saúde da Vitrine Online',
                'descricao' => 'Status da loja, itens publicados, destaques e produtos sem foto.',
                'icone' => 'bx-store',
                'categoria' => 'Vitrine',
                'default_enabled' => true,
                'default_order' => 19,
                'width' => 'half',
                'permissions' => ['vProduto'],
            ],
        ];
    }

    public static function getDashboardShortcutsCatalog(): array
    {
        return [
            ['id' => 'pdv', 'titulo' => 'PDV', 'sub' => 'Caixa rápido', 'icone' => 'bx-store-alt', 'color' => '#0284c7', 'bg' => 'rgba(2,132,199,0.12)', 'url' => 'pdv', 'perm' => 'vVenda'],
            ['id' => 'clientes', 'titulo' => 'Clientes', 'sub' => 'F1', 'icone' => 'bx-user', 'color' => '#4f46e5', 'bg' => 'rgba(79,70,229,0.12)', 'url' => 'clientes', 'perm' => 'vCliente'],
            ['id' => 'produtos', 'titulo' => 'Produtos', 'sub' => 'F2', 'icone' => 'bx-basket', 'color' => '#d97706', 'bg' => 'rgba(217,119,6,0.12)', 'url' => 'produtos', 'perm' => 'vProduto'],
            ['id' => 'servicos', 'titulo' => 'Serviços', 'sub' => 'F3', 'icone' => 'bx-wrench', 'color' => '#0d9488', 'bg' => 'rgba(13,148,136,0.12)', 'url' => 'servicos', 'perm' => 'vServico'],
            ['id' => 'ordens', 'titulo' => 'Ordens', 'sub' => 'F4', 'icone' => 'bx-file', 'color' => '#e11d48', 'bg' => 'rgba(225,29,72,0.12)', 'url' => 'os', 'perm' => 'vOs'],
            ['id' => 'vendas', 'titulo' => 'Vendas', 'sub' => 'F6', 'icone' => 'bx-cart-alt', 'color' => '#15803d', 'bg' => 'rgba(21,128,61,0.12)', 'url' => 'vendas/', 'perm' => 'vVenda'],
            ['id' => 'lancamentos', 'titulo' => 'Lançamentos', 'sub' => 'F7', 'icone' => 'bx-bar-chart-alt-2', 'color' => '#7c3aed', 'bg' => 'rgba(124,58,237,0.12)', 'url' => 'financeiro/lancamentos', 'perm' => 'vLancamento'],
        ];
    }

    public static function getDashboardKpisCatalog(): array
    {
        return [
            ['id' => 'receita', 'titulo' => 'Receita do Mês', 'icone' => 'bx-trending-up'],
            ['id' => 'despesa', 'titulo' => 'Despesas do Mês', 'icone' => 'bx-trending-down'],
            ['id' => 'saldo', 'titulo' => 'Resultado Líquido', 'icone' => 'bx-wallet'],
            ['id' => 'ticket_medio', 'titulo' => 'Ticket Médio', 'icone' => 'bx-receipt'],
        ];
    }

    public static function getDashboardOsTabsCatalog(): array
    {
        return [
            ['id' => 'andamento', 'titulo' => 'Andamento / Peças'],
            ['id' => 'abertas', 'titulo' => 'Aberto'],
            ['id' => 'orcamentos', 'titulo' => 'Orçamento'],
            ['id' => 'aprovadas', 'titulo' => 'Aprovado'],
            ['id' => 'finalizadas', 'titulo' => 'Finalizado'],
        ];
    }

    private function normalizarListaOrdem(array $defaultOrder, $rawOrder): array
    {
        $validSet = array_flip($defaultOrder);
        $out = [];
        if (is_array($rawOrder)) {
            foreach ($rawOrder as $id) {
                $id = (string) $id;
                if (isset($validSet[$id]) && ! in_array($id, $out, true)) {
                    $out[] = $id;
                }
            }
        }
        foreach ($defaultOrder as $id) {
            if (! in_array($id, $out, true)) {
                $out[] = $id;
            }
        }
        return $out;
    }

    private function normalizarMapaBool(array $defaultEnabled, $rawEnabled): array
    {
        $out = $defaultEnabled;
        if (is_array($rawEnabled)) {
            foreach ($defaultEnabled as $id => $def) {
                if (array_key_exists($id, $rawEnabled)) {
                    $val = $rawEnabled[$id];
                    $out[$id] = ($val === true || $val === 1 || $val === '1' || $val === 'true');
                }
            }
        }
        return $out;
    }

    private function normalizarWidgetPrefs($raw): array
    {
        $defaults = [
            'evolucao_modo' => 'mes',
            'top_tipo' => 'produtos',
            'top_criterio' => 'vendidos',
            'top_periodo' => '30d',
            'resumo_fin_periodo' => 'mes',
            'clientes_periodo' => '90d',
            'fluxo_previsto_dias' => 15,
            'default_dark_cards' => true,
            'collapsed_widgets' => [],
            'evolucao_zoom_dias' => 30,
            'evolucao_zoom_range' => null,
        ];
        if (! is_array($raw)) {
            return $defaults;
        }
        $out = $defaults;
        if (isset($raw['evolucao_modo']) && in_array($raw['evolucao_modo'], ['mes', 'dias'], true)) {
            $out['evolucao_modo'] = $raw['evolucao_modo'];
        }
        if (isset($raw['top_tipo']) && in_array($raw['top_tipo'], ['produtos', 'servicos'], true)) {
            $out['top_tipo'] = $raw['top_tipo'];
        }
        if (isset($raw['top_criterio']) && in_array($raw['top_criterio'], ['vendidos', 'lucrativos'], true)) {
            $out['top_criterio'] = $raw['top_criterio'];
        }
        if (isset($raw['top_periodo']) && in_array($raw['top_periodo'], ['7d', '30d', 'mes', 'ano'], true)) {
            $out['top_periodo'] = $raw['top_periodo'];
        }
        if (isset($raw['resumo_fin_periodo']) && in_array($raw['resumo_fin_periodo'], ['mes', 'ano', 'geral'], true)) {
            $out['resumo_fin_periodo'] = $raw['resumo_fin_periodo'];
        }
        if (isset($raw['clientes_periodo']) && in_array($raw['clientes_periodo'], ['30d', '90d', 'ano'], true)) {
            $out['clientes_periodo'] = $raw['clientes_periodo'];
        }
        if (isset($raw['fluxo_previsto_dias']) && in_array((int) $raw['fluxo_previsto_dias'], [7, 15, 30], true)) {
            $out['fluxo_previsto_dias'] = (int) $raw['fluxo_previsto_dias'];
        }
        if (array_key_exists('default_dark_cards', $raw)) {
            $v = $raw['default_dark_cards'];
            $out['default_dark_cards'] = ($v === true || $v === 1 || $v === '1' || $v === 'true');
        }
        if (isset($raw['collapsed_widgets']) && is_array($raw['collapsed_widgets'])) {
            $validIds = array_column(self::getDashboardWidgetsCatalog(), 'id');
            $validSet = array_flip($validIds);
            $collapsed = [];
            foreach ($raw['collapsed_widgets'] as $cid) {
                $cid = (string) $cid;
                if (isset($validSet[$cid]) && ! in_array($cid, $collapsed, true)) {
                    $collapsed[] = $cid;
                }
            }
            $out['collapsed_widgets'] = $collapsed;
        }
        if (isset($raw['evolucao_zoom_dias'])) {
            $zd = (int) $raw['evolucao_zoom_dias'];
            if ($zd >= 2 && $zd <= 30) {
                $out['evolucao_zoom_dias'] = $zd;
            }
        }
        if (array_key_exists('evolucao_zoom_range', $raw)) {
            $zr = $raw['evolucao_zoom_range'];
            if (is_array($zr) && isset($zr['start'], $zr['end'])) {
                $zs = (string) $zr['start'];
                $ze = (string) $zr['end'];
                $validDate = static function (string $d): bool {
                    return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)
                        && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
                };
                if ($validDate($zs) && $validDate($ze) && $zs < $ze) {
                    $out['evolucao_zoom_range'] = ['start' => $zs, 'end' => $ze];
                } else {
                    $out['evolucao_zoom_range'] = null;
                }
            } else {
                $out['evolucao_zoom_range'] = null;
            }
        }
        return $out;
    }

    private function normalizarDashboardPrefs(?array $raw): array
    {
        $catalog = self::getDashboardWidgetsCatalog();
        $defaultOrder = [];
        $defaultEnabled = [];
        foreach ($catalog as $w) {
            $defaultOrder[] = $w['id'];
            $defaultEnabled[$w['id']] = ! empty($w['default_enabled']);
        }

        $defaultScOrder = array_column(self::getDashboardShortcutsCatalog(), 'id');
        $defaultScEnabled = array_fill_keys($defaultScOrder, true);
        $defaultKpiOrder = array_column(self::getDashboardKpisCatalog(), 'id');
        $defaultKpiEnabled = array_fill_keys($defaultKpiOrder, true);
        $defaultOsTabsOrder = array_column(self::getDashboardOsTabsCatalog(), 'id');

        if (! is_array($raw)) {
            return [
                'order' => $defaultOrder,
                'enabled' => $defaultEnabled,
                'shortcuts_order' => $defaultScOrder,
                'shortcuts_enabled' => $defaultScEnabled,
                'kpis_order' => $defaultKpiOrder,
                'kpis_enabled' => $defaultKpiEnabled,
                'os_tabs_order' => $defaultOsTabsOrder,
                'widget_prefs' => $this->normalizarWidgetPrefs(null),
            ];
        }

        return [
            'order' => $this->normalizarListaOrdem($defaultOrder, $raw['order'] ?? null),
            'enabled' => $this->normalizarMapaBool($defaultEnabled, $raw['enabled'] ?? null),
            'shortcuts_order' => $this->normalizarListaOrdem($defaultScOrder, $raw['shortcuts_order'] ?? null),
            'shortcuts_enabled' => $this->normalizarMapaBool($defaultScEnabled, $raw['shortcuts_enabled'] ?? null),
            'kpis_order' => $this->normalizarListaOrdem($defaultKpiOrder, $raw['kpis_order'] ?? null),
            'kpis_enabled' => $this->normalizarMapaBool($defaultKpiEnabled, $raw['kpis_enabled'] ?? null),
            'os_tabs_order' => $this->normalizarListaOrdem($defaultOsTabsOrder, $raw['os_tabs_order'] ?? null),
            'widget_prefs' => $this->normalizarWidgetPrefs($raw['widget_prefs'] ?? null),
        ];
    }

    public function getDashboardPreferenciasUsuario(int $usuarioId): array
    {
        if ($usuarioId <= 0 || ! $this->ensureDashboardPrefsSchema()) {
            return $this->normalizarDashboardPrefs(null);
        }

        $row = $this->db->where('usuario_id', $usuarioId)
            ->limit(1)
            ->get('dashboard_usuario_preferencias')
            ->row();

        if (! $row || empty($row->config_json)) {
            return $this->normalizarDashboardPrefs(null);
        }

        $decoded = json_decode((string) $row->config_json, true);
        return $this->normalizarDashboardPrefs(is_array($decoded) ? $decoded : null);
    }

    public function salvarDashboardPreferenciasUsuario(int $usuarioId, array $input): array
    {
        if ($usuarioId <= 0 || ! $this->ensureDashboardPrefsSchema()) {
            return $this->normalizarDashboardPrefs(null);
        }

        if (! empty($input['reset'])) {
            $this->db->where('usuario_id', $usuarioId)->delete('dashboard_usuario_preferencias');
            return $this->normalizarDashboardPrefs(null);
        }

        // Mescla com as preferências atuais para suportar salvamento parcial (ex.: arrastar pílula ou card)
        $atual = $this->getDashboardPreferenciasUsuario($usuarioId);
        $merged = $atual;
        foreach (['order', 'enabled', 'shortcuts_order', 'shortcuts_enabled', 'kpis_order', 'kpis_enabled', 'os_tabs_order'] as $campo) {
            if (array_key_exists($campo, $input) && is_array($input[$campo])) {
                $merged[$campo] = $input[$campo];
            }
        }
        if (array_key_exists('widget_prefs', $input) && is_array($input['widget_prefs'])) {
            $merged['widget_prefs'] = array_merge($atual['widget_prefs'] ?? [], $input['widget_prefs']);
        }

        $normalized = $this->normalizarDashboardPrefs($merged);
        $json = json_encode($normalized, JSON_UNESCAPED_UNICODE);

        $exists = $this->db->where('usuario_id', $usuarioId)
            ->count_all_results('dashboard_usuario_preferencias') > 0;

        if ($exists) {
            $this->db->where('usuario_id', $usuarioId)
                ->update('dashboard_usuario_preferencias', ['config_json' => $json]);
        } else {
            $this->db->insert('dashboard_usuario_preferencias', [
                'usuario_id' => $usuarioId,
                'config_json' => $json,
            ]);
        }

        return $normalized;
    }

    public function getContadoresSistema(): array
    {
        $tabelas = ['clientes', 'produtos', 'servicos', 'os', 'garantias', 'vendas'];
        $out = [];
        foreach ($tabelas as $t) {
            $out[$t] = $this->db->table_exists($t) ? (int) $this->db->count_all($t) : 0;
        }
        return $out;
    }

    private function calcVariacaoPct(float $atual, float $anterior): ?float
    {
        if (abs($anterior) < 0.005) {
            if (abs($atual) < 0.005) {
                return 0.0;
            }
            return null;
        }
        return round((($atual - $anterior) / abs($anterior)) * 100.0, 1);
    }

    private function limparTextoDashboard(?string $texto): string
    {
        $s = strip_tags((string) $texto);
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    private function getTotaisDocsPeriodo(string $dataIni, string $dataFim): array
    {
        $qtd = 0;
        $total = 0.0;

        if ($this->db->table_exists('vendas')) {
            $dtVenda = $this->db->field_exists('data_faturamento', 'vendas')
                ? "CASE WHEN data_faturamento IS NOT NULL AND CAST(data_faturamento AS CHAR) <> '0000-00-00' AND CAST(data_faturamento AS CHAR) <> '' THEN DATE(data_faturamento) ELSE DATE(dataVenda) END"
                : 'DATE(dataVenda)';
            $valVenda = "CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE COALESCE(valorTotal, 0) END";
            $sqlV = "SELECT COUNT(*) AS qtd, COALESCE(SUM({$valVenda}), 0) AS total
                     FROM vendas
                     WHERE {$dtVenda} >= ? AND {$dtVenda} <= ?
                       AND LOWER(COALESCE(status, '')) <> 'cancelado'
                       AND (faturado = 1 OR status IN ('Finalizado', 'Faturado'))";
            $rV = $this->db->query($sqlV, [$dataIni, $dataFim]);
            if ($rV !== false && ($rowV = $rV->row())) {
                $qtd += (int) $rowV->qtd;
                $total += (float) $rowV->total;
            }
        }

        if ($this->db->table_exists('os')) {
            $dtOs = $this->db->field_exists('data_faturamento', 'os')
                ? "CASE WHEN data_faturamento IS NOT NULL AND CAST(data_faturamento AS CHAR) <> '0000-00-00' AND CAST(data_faturamento AS CHAR) <> '' THEN DATE(data_faturamento) ELSE DATE(dataInicial) END"
                : 'DATE(dataInicial)';
            $valOs = "CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE COALESCE(valorTotal, 0) END";
            $sqlO = "SELECT COUNT(*) AS qtd, COALESCE(SUM({$valOs}), 0) AS total
                     FROM os
                     WHERE {$dtOs} >= ? AND {$dtOs} <= ?
                       AND LOWER(COALESCE(status, '')) <> 'cancelado'
                       AND (faturado = 1 OR status IN ('Finalizado', 'Faturado'))";
            $rO = $this->db->query($sqlO, [$dataIni, $dataFim]);
            if ($rO !== false && ($rowO = $rO->row())) {
                $qtd += (int) $rowO->qtd;
                $total += (float) $rowO->total;
            }
        }

        return [
            'qtd' => $qtd,
            'total' => round($total, 2),
            'ticket_medio' => $qtd > 0 ? round($total / $qtd, 2) : 0.0,
        ];
    }

    public function getKpisMes(int $ano, int $mes): array
    {
        $ano = max(2000, min(2100, $ano));
        $mes = max(1, min(12, $mes));

        $iniAtual = sprintf('%04d-%02d-01', $ano, $mes);
        $fimAtual = date('Y-m-t', strtotime($iniAtual));
        $tsAnt = strtotime('-1 month', strtotime($iniAtual));
        $iniAnt = date('Y-m-01', $tsAnt);
        $fimAnt = date('Y-m-t', $tsAnt);

        $liq = $this->sqlValorLiquidoLancamento();
        $hasTaxaCol = $this->db->field_exists('taxa_maquininha_valor', 'lancamentos');
        $taxaSelect = $hasTaxaCol
            ? "COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'receita' THEN COALESCE(taxa_maquininha_valor, 0) ELSE 0 END), 0) AS taxas_maquininha"
            : "0 AS taxas_maquininha";

        $buscarCaixa = function (string $ini, string $fim) use ($liq, $taxaSelect): array {
            $sql = "SELECT
                        COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'receita' THEN {$liq} ELSE 0 END), 0) AS receitas,
                        COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'despesa' THEN {$liq} ELSE 0 END), 0) AS despesas,
                        {$taxaSelect}
                    FROM lancamentos
                    WHERE DATE(data_vencimento) >= ? AND DATE(data_vencimento) <= ?";
            $q = $this->db->query($sql, [$ini, $fim]);
            $row = $q !== false ? $q->row() : null;
            $rec = round((float) ($row->receitas ?? 0), 2);
            $des = round((float) ($row->despesas ?? 0), 2);
            $taxa = round((float) ($row->taxas_maquininha ?? 0), 2);
            return [
                'receitas' => $rec,
                'despesas' => $des,
                'saldo' => round($rec - $des, 2),
                'taxas_maquininha' => $taxa,
            ];
        };

        $atualCaixa = $buscarCaixa($iniAtual, $fimAtual);
        $atualDocs = $this->getTotaisDocsPeriodo($iniAtual, $fimAtual);

        $hojeAno = (int) date('Y');
        $hojeMes = (int) date('m');
        $hojeDia = (int) date('d');
        $antAno = (int) date('Y', $tsAnt);
        $antMes = (int) date('m', $tsAnt);
        $ultimoDiaAnt = (int) date('t', $tsAnt);
        $nomesMes = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];

        $isMesAtual = ($ano === $hojeAno && $mes === $hojeMes);
        if ($isMesAtual) {
            $fimAtualComp = sprintf('%04d-%02d-%02d', $ano, $mes, $hojeDia);
            $diaAntComp = min($hojeDia, $ultimoDiaAnt);
            $fimAntComp = sprintf('%04d-%02d-%02d', $antAno, $antMes, $diaAntComp);

            $atualCompCaixa = ($fimAtualComp === $fimAtual) ? $atualCaixa : $buscarCaixa($iniAtual, $fimAtualComp);
            $antCompCaixa = $buscarCaixa($iniAnt, $fimAntComp);
            $atualCompDocs = ($fimAtualComp === $fimAtual) ? $atualDocs : $this->getTotaisDocsPeriodo($iniAtual, $fimAtualComp);
            $antCompDocs = $this->getTotaisDocsPeriodo($iniAnt, $fimAntComp);

            $comparativoModo = 'mesma_data';
            $comparativoLabel = 'vs até ' . sprintf('%02d/%02d', $diaAntComp, $antMes);
            $comparativoPeriodoAtual = sprintf('01/%02d a %02d/%02d', $mes, $hojeDia, $mes);
            $comparativoPeriodoAnt = sprintf('01/%02d a %02d/%02d', $antMes, $diaAntComp, $antMes);
            $comparativoTooltip = 'Comparativo: ' . $comparativoPeriodoAtual . ' vs ' . $comparativoPeriodoAnt;
        } else {
            $atualCompCaixa = $atualCaixa;
            $antCompCaixa = $buscarCaixa($iniAnt, $fimAnt);
            $atualCompDocs = $atualDocs;
            $antCompDocs = $this->getTotaisDocsPeriodo($iniAnt, $fimAnt);

            $mesAntNome = ($nomesMes[$antMes] ?? $antMes) . '/' . $antAno;
            $comparativoModo = 'mes_fechado';
            $comparativoLabel = 'vs ' . $mesAntNome;
            $comparativoPeriodoAtual = ($nomesMes[$mes] ?? $mes) . '/' . $ano;
            $comparativoPeriodoAnt = $mesAntNome;
            $comparativoTooltip = 'Comparativo: ' . $comparativoPeriodoAtual . ' vs ' . $comparativoPeriodoAnt;
        }

        return [
            'periodo_label' => ($nomesMes[$mes] ?? $mes) . '/' . $ano,
            'comparativo_modo' => $comparativoModo,
            'comparativo_label' => $comparativoLabel,
            'comparativo_periodo_atual' => $comparativoPeriodoAtual,
            'comparativo_periodo_anterior' => $comparativoPeriodoAnt,
            'comparativo_tooltip' => $comparativoTooltip,
            'receita' => [
                'valor' => $atualCaixa['receitas'],
                'taxas_maquininha' => $atualCaixa['taxas_maquininha'],
                'liquido_pos_taxa' => round($atualCaixa['receitas'] - $atualCaixa['taxas_maquininha'], 2),
                'atual_comparado' => $atualCompCaixa['receitas'],
                'anterior' => $antCompCaixa['receitas'],
                'var_pct' => $this->calcVariacaoPct($atualCompCaixa['receitas'], $antCompCaixa['receitas']),
            ],
            'despesa' => [
                'valor' => $atualCaixa['despesas'],
                'atual_comparado' => $atualCompCaixa['despesas'],
                'anterior' => $antCompCaixa['despesas'],
                'var_pct' => $this->calcVariacaoPct($atualCompCaixa['despesas'], $antCompCaixa['despesas']),
            ],
            'saldo' => [
                'valor' => $atualCaixa['saldo'],
                'taxas_maquininha' => $atualCaixa['taxas_maquininha'],
                'liquido_pos_taxa' => round($atualCaixa['saldo'] - $atualCaixa['taxas_maquininha'], 2),
                'atual_comparado' => $atualCompCaixa['saldo'],
                'anterior' => $antCompCaixa['saldo'],
                'var_pct' => $this->calcVariacaoPct($atualCompCaixa['saldo'], $antCompCaixa['saldo']),
            ],
            'ticket_medio' => [
                'valor' => $atualDocs['ticket_medio'],
                'atual_comparado' => $atualCompDocs['ticket_medio'],
                'anterior' => $antCompDocs['ticket_medio'],
                'qtd_docs' => $atualDocs['qtd'],
                'var_pct' => $this->calcVariacaoPct($atualCompDocs['ticket_medio'], $antCompDocs['ticket_medio']),
            ],
        ];
    }

    public function getEvolucaoFaturamento(string $modo = 'mes', ?string $fimYm = null, ?string $fimDia = null): array
    {
        $modo = $modo === 'dias' ? 'dias' : 'mes';
        $liq = $this->sqlValorLiquidoLancamento();
        $nomesMesCurtos = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];

        $labels = [];
        $fullLabels = [];
        $receitas = [];
        $despesas = [];
        $lucros = [];

        if ($modo === 'dias') {
            $hojeYmd = date('Y-m-d');
            if ($fimDia && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fimDia) && checkdate((int) substr($fimDia, 5, 2), (int) substr($fimDia, 8, 2), (int) substr($fimDia, 0, 4))) {
                $fimRef = $fimDia > $hojeYmd ? $hojeYmd : $fimDia;
            } else {
                $fimRef = $hojeYmd;
            }
            $tsFim = strtotime($fimRef . ' 12:00:00');
            $tsIni = strtotime('-29 days', $tsFim);
            $iniRef = date('Y-m-d', $tsIni);

            $sql = "SELECT DATE(data_vencimento) AS dia,
                           COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'receita' THEN {$liq} ELSE 0 END), 0) AS rec,
                           COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'despesa' THEN {$liq} ELSE 0 END), 0) AS des
                    FROM lancamentos
                    WHERE DATE(data_vencimento) >= ? AND DATE(data_vencimento) <= ?
                    GROUP BY DATE(data_vencimento)";
            $q = $this->db->query($sql, [$iniRef, $fimRef]);
            $map = [];
            if ($q !== false) {
                foreach ($q->result() as $r) {
                    $map[(string) $r->dia] = [
                        'rec' => round((float) $r->rec, 2),
                        'des' => round((float) $r->des, 2),
                    ];
                }
            }

            $iniAnt = date('Y-m-d', strtotime('-59 days', $tsFim));
            $fimAnt = date('Y-m-d', strtotime('-30 days', $tsFim));
            $qAnt = $this->db->query(
                "SELECT COALESCE(SUM({$liq}), 0) AS total FROM lancamentos WHERE LOWER(TRIM(tipo)) = 'receita' AND DATE(data_vencimento) >= ? AND DATE(data_vencimento) <= ?",
                [$iniAnt, $fimAnt]
            );
            $totalRecAnt = $qAnt !== false ? round((float) ($qAnt->row()->total ?? 0), 2) : 0.0;

            $dates = [];
            $melhorLabel = '';
            $melhorVal = -1.0;
            for ($i = 29; $i >= 0; $i--) {
                $ts = strtotime("-{$i} days", $tsFim);
                $dKey = date('Y-m-d', $ts);
                $rec = $map[$dKey]['rec'] ?? 0.0;
                $des = $map[$dKey]['des'] ?? 0.0;
                $luc = round($rec - $des, 2);
                $lbl = date('d/m', $ts);
                $dates[] = $dKey;
                $labels[] = $lbl;
                $fullLabels[] = date('d/m/Y', $ts);
                $receitas[] = $rec;
                $despesas[] = $des;
                $lucros[] = $luc;
                if ($rec > $melhorVal) {
                    $melhorVal = $rec;
                    $melhorLabel = $lbl;
                }
            }

            $totalRec = round(array_sum($receitas), 2);
            $totalDes = round(array_sum($despesas), 2);
            $totalLuc = round($totalRec - $totalDes, 2);
            $sameYear = date('Y', $tsIni) === date('Y', $tsFim);
            $periodoLabel = $sameYear
                ? (date('d/m', $tsIni) . ' – ' . date('d/m', $tsFim))
                : (date('d/m/y', $tsIni) . ' – ' . date('d/m/y', $tsFim));

            return [
                'modo' => 'dias',
                'fim_dia' => $fimRef,
                'fim_ym' => date('Y-m', $tsFim),
                'can_next' => ($fimRef < $hojeYmd),
                'periodo_label' => $periodoLabel,
                'labels' => $labels,
                'full_labels' => $fullLabels,
                'dates' => $dates,
                'receitas' => $receitas,
                'despesas' => $despesas,
                'lucros' => $lucros,
                'total_receita' => $totalRec,
                'total_despesa' => $totalDes,
                'total_lucro' => $totalLuc,
                'media_label' => 'Média/dia',
                'media_valor' => round($totalRec / 30, 2),
                'melhor_label' => $melhorVal > 0 ? ('Dia ' . $melhorLabel) : '—',
                'melhor_valor' => $melhorVal > 0 ? $melhorVal : 0.0,
                'var_pct' => $this->calcVariacaoPct($totalRec, $totalRecAnt),
                'comparativo_label' => 'vs 30d ant.',
            ];
        }

        // Modo 'mes': janela móvel de 12 meses sempre terminando no mês atual (ou fim_ym selecionado <= atual)
        $mesAtualYm = date('Y-m');
        if ($fimYm && preg_match('/^\d{4}-\d{2}$/', $fimYm)) {
            $mCheck = (int) substr($fimYm, 5, 2);
            $yCheck = (int) substr($fimYm, 0, 4);
            $fimYmRef = ($mCheck >= 1 && $mCheck <= 12 && $yCheck >= 2000 && $yCheck <= 2100 && $fimYm <= $mesAtualYm) ? $fimYm : $mesAtualYm;
        } else {
            $fimYmRef = $mesAtualYm;
        }
        $tsFimMes = strtotime($fimYmRef . '-01 12:00:00');
        $tsIniMes = strtotime('-11 months', $tsFimMes);
        $iniDate = date('Y-m-01', $tsIniMes);
        $fimDate = date('Y-m-t', $tsFimMes);

        $sql = "SELECT DATE_FORMAT(data_vencimento, '%Y-%m') AS ym,
                       COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'receita' THEN {$liq} ELSE 0 END), 0) AS rec,
                       COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'despesa' THEN {$liq} ELSE 0 END), 0) AS des
                FROM lancamentos
                WHERE DATE(data_vencimento) >= ? AND DATE(data_vencimento) <= ?
                GROUP BY DATE_FORMAT(data_vencimento, '%Y-%m')";
        $q = $this->db->query($sql, [$iniDate, $fimDate]);
        $map = [];
        if ($q !== false) {
            foreach ($q->result() as $r) {
                $map[(string) $r->ym] = [
                    'rec' => round((float) $r->rec, 2),
                    'des' => round((float) $r->des, 2),
                ];
            }
        }

        $iniAnt = date('Y-m-01', strtotime('-23 months', $tsFimMes));
        $fimAnt = date('Y-m-t', strtotime('-12 months', $tsFimMes));
        $qAnt = $this->db->query(
            "SELECT COALESCE(SUM({$liq}), 0) AS total FROM lancamentos WHERE LOWER(TRIM(tipo)) = 'receita' AND DATE(data_vencimento) >= ? AND DATE(data_vencimento) <= ?",
            [$iniAnt, $fimAnt]
        );
        $totalRecAnt = $qAnt !== false ? round((float) ($qAnt->row()->total ?? 0), 2) : 0.0;

        $melhorLabel = '';
        $melhorVal = -1.0;
        for ($i = 11; $i >= 0; $i--) {
            $ts = strtotime("-{$i} months", $tsFimMes);
            $ymKey = date('Y-m', $ts);
            $mNum = (int) date('n', $ts);
            $yShort = date('y', $ts);
            $lbl = ($nomesMesCurtos[$mNum] ?? $mNum) . '/' . $yShort;
            $rec = $map[$ymKey]['rec'] ?? 0.0;
            $des = $map[$ymKey]['des'] ?? 0.0;
            $luc = round($rec - $des, 2);
            $labels[] = $lbl;
            $fullLabels[] = $lbl;
            $receitas[] = $rec;
            $despesas[] = $des;
            $lucros[] = $luc;
            if ($rec > $melhorVal) {
                $melhorVal = $rec;
                $melhorLabel = $lbl;
            }
        }

        $totalRec = round(array_sum($receitas), 2);
        $totalDes = round(array_sum($despesas), 2);
        $totalLuc = round($totalRec - $totalDes, 2);

        return [
            'modo' => 'mes',
            'fim_ym' => $fimYmRef,
            'fim_dia' => date('Y-m-d'),
            'can_next' => ($fimYmRef < $mesAtualYm),
            'periodo_label' => ($labels[0] ?? '') . ' – ' . ($labels[11] ?? ''),
            'labels' => $labels,
            'full_labels' => $fullLabels,
            'receitas' => $receitas,
            'despesas' => $despesas,
            'lucros' => $lucros,
            'total_receita' => $totalRec,
            'total_despesa' => $totalDes,
            'total_lucro' => $totalLuc,
            'media_label' => 'Média/mês',
            'media_valor' => round($totalRec / 12, 2),
            'melhor_label' => $melhorVal > 0 ? $melhorLabel : '—',
            'melhor_valor' => $melhorVal > 0 ? $melhorVal : 0.0,
            'var_pct' => $this->calcVariacaoPct($totalRec, $totalRecAnt),
            'comparativo_label' => 'vs 12m ant.',
        ];
    }

    public function getBalancoMensalRolling(?string $fimYm = null): array
    {
        $mesAtualYm = date('Y-m');
        if ($fimYm && preg_match('/^\d{4}-\d{2}$/', $fimYm)) {
            $mCheck = (int) substr($fimYm, 5, 2);
            $yCheck = (int) substr($fimYm, 0, 4);
            $fimYmRef = ($mCheck >= 1 && $mCheck <= 12 && $yCheck >= 2000 && $yCheck <= 2100 && $fimYm <= $mesAtualYm) ? $fimYm : $mesAtualYm;
        } else {
            $fimYmRef = $mesAtualYm;
        }

        $liq = $this->sqlValorLiquidoLancamento();
        $nomesMesCurtos = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];

        $tsFimMes = strtotime($fimYmRef . '-01 12:00:00');
        $tsIniMes = strtotime('-11 months', $tsFimMes);
        $iniDate = date('Y-m-01', $tsIniMes);
        $fimDate = date('Y-m-t', $tsFimMes);

        $q1 = $this->db->query(
            "SELECT DATE_FORMAT(data_vencimento, '%Y-%m') AS ym,
                    COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'receita' THEN {$liq} ELSE 0 END), 0) AS rec,
                    COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'despesa' THEN {$liq} ELSE 0 END), 0) AS des
             FROM lancamentos
             WHERE DATE(data_vencimento) >= ? AND DATE(data_vencimento) <= ?
             GROUP BY DATE_FORMAT(data_vencimento, '%Y-%m')",
            [$iniDate, $fimDate]
        );
        $map = [];
        if ($q1 !== false) {
            foreach ($q1->result() as $r) {
                $map[(string) $r->ym] = [
                    'rec' => round((float) $r->rec, 2),
                    'des' => round((float) $r->des, 2),
                ];
            }
        }

        $q2 = $this->db->query(
            "SELECT DATE_FORMAT(data_vencimento, '%Y-%m') AS ym,
                    COALESCE(SUM({$liq}), 0) AS inad
             FROM lancamentos
             WHERE baixado = 0
               AND LOWER(TRIM(tipo)) = 'receita'
               AND DATE(data_vencimento) < CURDATE()
               AND DATE(data_vencimento) >= ?
               AND DATE(data_vencimento) <= ?
             GROUP BY DATE_FORMAT(data_vencimento, '%Y-%m')",
            [$iniDate, $fimDate]
        );
        $inadMap = [];
        if ($q2 !== false) {
            foreach ($q2->result() as $r) {
                $inadMap[(string) $r->ym] = round((float) $r->inad, 2);
            }
        }

        $labels = [];
        $recBruta = [];
        $recLiq = [];
        $des = [];
        $inad = [];
        for ($i = 11; $i >= 0; $i--) {
            $ts = strtotime("-{$i} months", $tsFimMes);
            $ymKey = date('Y-m', $ts);
            $mNum = (int) date('n', $ts);
            $yShort = date('y', $ts);
            $labels[] = ($nomesMesCurtos[$mNum] ?? $mNum) . '/' . $yShort;
            $r = $map[$ymKey]['rec'] ?? 0.0;
            $d = $map[$ymKey]['des'] ?? 0.0;
            $recBruta[] = $r;
            $des[] = $d;
            $recLiq[] = round($r - $d, 2);
            $inad[] = $inadMap[$ymKey] ?? 0.0;
        }

        return [
            'fim_ym' => $fimYmRef,
            'periodo_label' => ($labels[0] ?? '') . ' – ' . ($labels[11] ?? ''),
            'can_next' => ($fimYmRef < $mesAtualYm),
            'labels' => $labels,
            'receita_liquida' => $recLiq,
            'receita_bruta' => $recBruta,
            'despesas' => $des,
            'inadimplencia' => $inad,
        ];
    }

    public function getTopProdutos(string $criterio = 'vendidos', string $periodo = '30d', int $limit = 8, string $tipo = 'produtos'): array
    {
        $tipo = $tipo === 'servicos' ? 'servicos' : 'produtos';
        $criterio = $criterio === 'lucrativos' ? 'lucrativos' : 'vendidos';
        $periodosValidos = ['7d', '30d', 'mes', 'ano'];
        if (! in_array($periodo, $periodosValidos, true)) {
            $periodo = '30d';
        }
        $limit = max(3, min(20, $limit));

        $hoje = date('Y-m-d');
        switch ($periodo) {
            case '7d':
                $ini = date('Y-m-d', strtotime('-6 days'));
                $periodoLabel = 'Últimos 7 dias';
                break;
            case 'mes':
                $ini = date('Y-m-01');
                $periodoLabel = 'Este mês';
                break;
            case 'ano':
                $ini = date('Y-01-01');
                $periodoLabel = 'Este ano';
                break;
            case '30d':
            default:
                $ini = date('Y-m-d', strtotime('-29 days'));
                $periodoLabel = 'Últimos 30 dias';
                break;
        }

        $agregado = [];

        if ($tipo === 'servicos') {
            if ($this->db->table_exists('servicos_os') && $this->db->table_exists('os')) {
                $dtOs = $this->db->field_exists('data_faturamento', 'os')
                    ? "CASE WHEN o.data_faturamento IS NOT NULL AND CAST(o.data_faturamento AS CHAR) <> '0000-00-00' AND CAST(o.data_faturamento AS CHAR) <> '' THEN DATE(o.data_faturamento) ELSE DATE(o.dataInicial) END"
                    : 'DATE(o.dataInicial)';
                $hasSoQtd = $this->db->field_exists('quantidade', 'servicos_os');
                $hasSoDesc = $this->db->field_exists('desconto', 'servicos_os');
                $hasSoCusto = $this->db->field_exists('preco_custo', 'servicos_os');
                $hasSCusto = $this->db->table_exists('servicos') && $this->db->field_exists('precoCusto', 'servicos');

                $sel = 'so.servicos_id AS item_id, '
                    . ($hasSoQtd ? 'COALESCE(NULLIF(so.quantidade, 0), 1)' : '1') . ' AS quantidade, '
                    . 'so.preco, so.subTotal, '
                    . ($hasSoDesc ? 'so.desconto' : '0 AS desconto') . ', '
                    . 's.nome AS descricao, '
                    . ($hasSoCusto ? 'so.preco_custo AS item_preco_compra' : 'NULL AS item_preco_compra') . ', '
                    . ($hasSCusto ? 's.precoCusto AS prod_preco_compra' : 'NULL AS prod_preco_compra');

                $sqlSo = "SELECT {$sel}
                          FROM servicos_os so
                          INNER JOIN os o ON o.idOs = so.os_id
                          LEFT JOIN servicos s ON s.idServicos = so.servicos_id
                          WHERE {$dtOs} >= ? AND {$dtOs} <= ?
                            AND LOWER(COALESCE(o.status, '')) <> 'cancelado'
                            AND (o.faturado = 1 OR o.status IN ('Finalizado', 'Faturado'))";
                $qSo = $this->db->query($sqlSo, [$ini, $hoje]);
                if ($qSo !== false) {
                    foreach ($qSo->result() as $r) {
                        $sid = (int) ($r->item_id ?? 0);
                        if ($sid <= 0) {
                            continue;
                        }
                        $qtd = (float) ($r->quantidade ?? 1);
                        if ($qtd <= 0) {
                            continue;
                        }
                        $bruto = $qtd * (float) ($r->preco ?? 0);
                        if ((float) ($r->desconto ?? 0) > 0) {
                            $fat = max(0.0, (float) ($r->subTotal ?? 0));
                        } elseif ($r->subTotal !== null && $r->subTotal !== '' && (float) $r->subTotal > 0) {
                            $fat = (float) $r->subTotal;
                        } else {
                            $fat = $bruto;
                        }
                        $custoUn = 0.0;
                        if (isset($r->item_preco_compra) && $r->item_preco_compra !== null && (float) $r->item_preco_compra > 0) {
                            $custoUn = (float) $r->item_preco_compra;
                        } elseif (isset($r->prod_preco_compra) && $r->prod_preco_compra !== null && (float) $r->prod_preco_compra > 0) {
                            $custoUn = (float) $r->prod_preco_compra;
                        }
                        if (! isset($agregado[$sid])) {
                            $agregado[$sid] = [
                                'idProdutos' => $sid,
                                'descricao' => $this->limparTextoDashboard($r->descricao ?? ('Serviço #' . $sid)),
                                'qtd' => 0.0,
                                'faturamento' => 0.0,
                                'custo' => 0.0,
                                'lucro' => 0.0,
                                'margem_pct' => 0.0,
                            ];
                        }
                        $agregado[$sid]['qtd'] += $qtd;
                        $agregado[$sid]['faturamento'] += $fat;
                        $agregado[$sid]['custo'] += ($qtd * $custoUn);
                    }
                }
            }
        } else {
            $hasPvTable = $this->db->table_exists('produtos_variacoes');

            $acumular = function (array $rows) use (&$agregado) {
                foreach ($rows as $r) {
                    $pid = (int) ($r->produtos_id ?? 0);
                    if ($pid <= 0) {
                        continue;
                    }
                    $qtd = (float) ($r->quantidade ?? 0);
                    if ($qtd <= 0) {
                        continue;
                    }
                    $bruto = $qtd * (float) ($r->preco ?? 0);
                    if ((float) ($r->desconto ?? 0) > 0) {
                        $fat = max(0.0, (float) ($r->subTotal ?? 0));
                    } elseif ($r->subTotal !== null && $r->subTotal !== '' && (float) $r->subTotal > 0) {
                        $fat = (float) $r->subTotal;
                    } else {
                        $fat = $bruto;
                    }

                    $custoUn = 0.0;
                    if (isset($r->item_preco_compra) && $r->item_preco_compra !== null && $r->item_preco_compra !== '' && (float) $r->item_preco_compra > 0) {
                        $custoUn = (float) $r->item_preco_compra;
                    } elseif (isset($r->var_preco_compra) && $r->var_preco_compra !== null && $r->var_preco_compra !== '' && (float) $r->var_preco_compra > 0) {
                        $custoUn = (float) $r->var_preco_compra;
                    } elseif (isset($r->prod_preco_compra) && $r->prod_preco_compra !== null && $r->prod_preco_compra !== '' && (float) $r->prod_preco_compra > 0) {
                        $custoUn = (float) $r->prod_preco_compra;
                    }
                    $custo = $qtd * $custoUn;

                    if (! isset($agregado[$pid])) {
                        $agregado[$pid] = [
                            'idProdutos' => $pid,
                            'descricao' => $this->limparTextoDashboard($r->descricao ?? ('Produto #' . $pid)),
                            'qtd' => 0.0,
                            'faturamento' => 0.0,
                            'custo' => 0.0,
                            'lucro' => 0.0,
                            'margem_pct' => 0.0,
                        ];
                    }
                    $agregado[$pid]['qtd'] += $qtd;
                    $agregado[$pid]['faturamento'] += $fat;
                    $agregado[$pid]['custo'] += $custo;
                }
            };

            if ($this->db->table_exists('itens_de_vendas') && $this->db->table_exists('vendas')) {
                $dtVenda = $this->db->field_exists('data_faturamento', 'vendas')
                    ? "CASE WHEN v.data_faturamento IS NOT NULL AND CAST(v.data_faturamento AS CHAR) <> '0000-00-00' AND CAST(v.data_faturamento AS CHAR) <> '' THEN DATE(v.data_faturamento) ELSE DATE(v.dataVenda) END"
                    : 'DATE(v.dataVenda)';
                $sel = 'iv.produtos_id, iv.quantidade, iv.preco, iv.subTotal, '
                    . ($this->db->field_exists('desconto', 'itens_de_vendas') ? 'iv.desconto' : '0 AS desconto') . ', '
                    . 'p.descricao, p.precoCompra AS prod_preco_compra'
                    . ($this->db->field_exists('preco_compra', 'itens_de_vendas') ? ', iv.preco_compra AS item_preco_compra' : ', NULL AS item_preco_compra')
                    . (($hasPvTable && $this->db->field_exists('variacao_id', 'itens_de_vendas')) ? ', pv.precoCompra AS var_preco_compra' : ', NULL AS var_preco_compra');
                $joinPv = ($hasPvTable && $this->db->field_exists('variacao_id', 'itens_de_vendas'))
                    ? ' LEFT JOIN produtos_variacoes pv ON pv.id = iv.variacao_id '
                    : '';

                $sqlIv = "SELECT {$sel}
                          FROM itens_de_vendas iv
                          INNER JOIN vendas v ON v.idVendas = iv.vendas_id
                          LEFT JOIN produtos p ON p.idProdutos = iv.produtos_id
                          {$joinPv}
                          WHERE {$dtVenda} >= ? AND {$dtVenda} <= ?
                            AND LOWER(COALESCE(v.status, '')) <> 'cancelado'
                            AND (v.faturado = 1 OR v.status IN ('Finalizado', 'Faturado'))";
                $qIv = $this->db->query($sqlIv, [$ini, $hoje]);
                if ($qIv !== false) {
                    $acumular($qIv->result());
                }
            }

            if ($this->db->table_exists('produtos_os') && $this->db->table_exists('os')) {
                $dtOs = $this->db->field_exists('data_faturamento', 'os')
                    ? "CASE WHEN o.data_faturamento IS NOT NULL AND CAST(o.data_faturamento AS CHAR) <> '0000-00-00' AND CAST(o.data_faturamento AS CHAR) <> '' THEN DATE(o.data_faturamento) ELSE DATE(o.dataInicial) END"
                    : 'DATE(o.dataInicial)';
                $sel = 'po.produtos_id, po.quantidade, po.preco, po.subTotal, '
                    . ($this->db->field_exists('desconto', 'produtos_os') ? 'po.desconto' : '0 AS desconto') . ', '
                    . 'p.descricao, p.precoCompra AS prod_preco_compra'
                    . ($this->db->field_exists('preco_compra', 'produtos_os') ? ', po.preco_compra AS item_preco_compra' : ', NULL AS item_preco_compra')
                    . (($hasPvTable && $this->db->field_exists('variacao_id', 'produtos_os')) ? ', pv.precoCompra AS var_preco_compra' : ', NULL AS var_preco_compra');
                $joinPv = ($hasPvTable && $this->db->field_exists('variacao_id', 'produtos_os'))
                    ? ' LEFT JOIN produtos_variacoes pv ON pv.id = po.variacao_id '
                    : '';

                $sqlPo = "SELECT {$sel}
                          FROM produtos_os po
                          INNER JOIN os o ON o.idOs = po.os_id
                          LEFT JOIN produtos p ON p.idProdutos = po.produtos_id
                          {$joinPv}
                          WHERE {$dtOs} >= ? AND {$dtOs} <= ?
                            AND LOWER(COALESCE(o.status, '')) <> 'cancelado'
                            AND (o.faturado = 1 OR o.status IN ('Finalizado', 'Faturado'))";
                $qPo = $this->db->query($sqlPo, [$ini, $hoje]);
                if ($qPo !== false) {
                    $acumular($qPo->result());
                }
            }
        }

        $lista = [];
        foreach ($agregado as $it) {
            $fat = round($it['faturamento'], 2);
            $custo = round($it['custo'], 2);
            $lucro = round($fat - $custo, 2);
            $margem = $fat > 0.004 ? round(($lucro / $fat) * 100.0, 1) : 0.0;
            $it['qtd'] = round($it['qtd'], 2);
            $it['faturamento'] = $fat;
            $it['custo'] = $custo;
            $it['lucro'] = $lucro;
            $it['margem_pct'] = $margem;
            $lista[] = $it;
        }

        usort($lista, static function ($a, $b) use ($criterio) {
            if ($criterio === 'lucrativos') {
                if (abs($b['lucro'] - $a['lucro']) > 0.004) {
                    return $b['lucro'] <=> $a['lucro'];
                }
                return $b['faturamento'] <=> $a['faturamento'];
            }
            if (abs($b['qtd'] - $a['qtd']) > 0.004) {
                return $b['qtd'] <=> $a['qtd'];
            }
            return $b['faturamento'] <=> $a['faturamento'];
        });

        $itens = array_slice($lista, 0, $limit);
        $maxRef = 0.0;
        foreach ($itens as $it) {
            $valRef = $criterio === 'lucrativos' ? max(0.0, $it['lucro']) : $it['qtd'];
            if ($valRef > $maxRef) {
                $maxRef = $valRef;
            }
        }
        foreach ($itens as &$it) {
            $valRef = $criterio === 'lucrativos' ? max(0.0, $it['lucro']) : $it['qtd'];
            $it['barra_pct'] = $maxRef > 0 ? round(($valRef / $maxRef) * 100.0, 1) : 0.0;
        }
        unset($it);

        return [
            'tipo' => $tipo,
            'criterio' => $criterio,
            'periodo' => $periodo,
            'periodo_label' => $periodoLabel,
            'itens' => $itens,
            'total_produtos_distintos' => count($lista),
        ];
    }

    public function getFormasPagamentoMes(int $ano, int $mes): array
    {
        $ano = max(2000, min(2100, $ano));
        $mes = max(1, min(12, $mes));
        $ini = sprintf('%04d-%02d-01', $ano, $mes);
        $fim = date('Y-m-t', strtotime($ini));

        $liq = $this->sqlValorLiquidoLancamento();

        $sql = "SELECT
                    COALESCE(NULLIF(TRIM(forma_pgto), ''), 'Não informado') AS forma,
                    COUNT(*) AS qtd,
                    COALESCE(SUM({$liq}), 0) AS total
                FROM lancamentos
                WHERE LOWER(TRIM(tipo)) = 'receita'
                  AND DATE(data_vencimento) >= ? AND DATE(data_vencimento) <= ?
                GROUP BY COALESCE(NULLIF(TRIM(forma_pgto), ''), 'Não informado')
                ORDER BY total DESC";
        $q = $this->db->query($sql, [$ini, $fim]);

        $itens = [];
        $totalGeral = 0.0;
        if ($q !== false) {
            foreach ($q->result() as $r) {
                $tot = round((float) ($r->total ?? 0), 2);
                $totalGeral += $tot;
                $itens[] = [
                    'forma' => $this->limparTextoDashboard($r->forma ?? 'Não informado') ?: 'Não informado',
                    'qtd' => (int) ($r->qtd ?? 0),
                    'total' => $tot,
                    'pct' => 0.0,
                ];
            }
        }

        $totalGeral = round($totalGeral, 2);
        foreach ($itens as &$it) {
            $it['pct'] = $totalGeral > 0.004 ? round(($it['total'] / $totalGeral) * 100.0, 1) : 0.0;
        }
        unset($it);

        $nomesMesLongos = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];

        return [
            'ano' => $ano,
            'mes' => $mes,
            'periodo_label' => ($nomesMesLongos[$mes] ?? $mes) . ' ' . $ano,
            'total_geral' => $totalGeral,
            'itens' => $itens,
        ];
    }

    public function getResumoFinanceiroConsolidado(string $periodo = 'mes'): array
    {
        if (! in_array($periodo, ['mes', 'ano', 'geral'], true)) {
            $periodo = 'mes';
        }
        $liq = $this->sqlValorLiquidoLancamento();

        $paramsPago = [];
        $paramsPend = [];
        $wherePago = '';
        $wherePend = '';
        $label = 'Todo o período';

        if ($periodo === 'mes') {
            $ini = date('Y-m-01');
            $fim = date('Y-m-t');
            $wherePago = ' AND DATE(data_vencimento) >= ? AND DATE(data_vencimento) <= ?';
            $wherePend = ' AND DATE(data_vencimento) >= ? AND DATE(data_vencimento) <= ?';
            $paramsPago = [$ini, $fim];
            $paramsPend = [$ini, $fim];
            $nomesMesLongos = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];
            $label = ($nomesMesLongos[(int) date('n')] ?? date('m')) . ' ' . date('Y');
        } elseif ($periodo === 'ano') {
            $anoAtual = (int) date('Y');
            $wherePago = ' AND YEAR(data_vencimento) = ?';
            $wherePend = ' AND YEAR(data_vencimento) = ?';
            $paramsPago = [$anoAtual];
            $paramsPend = [$anoAtual];
            $label = 'Ano ' . $anoAtual;
        }

        $sqlPago = "SELECT
                        COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'receita' THEN {$liq} ELSE 0 END), 0) AS receita_paga,
                        COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'despesa' THEN {$liq} ELSE 0 END), 0) AS despesa_paga
                    FROM lancamentos
                    WHERE baixado = 1{$wherePago}";
        $qPago = $this->db->query($sqlPago, $paramsPago);
        $rPago = $qPago !== false ? $qPago->row() : null;

        $sqlPend = "SELECT
                        COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'receita' THEN {$liq} ELSE 0 END), 0) AS receita_pendente,
                        COALESCE(SUM(CASE WHEN LOWER(TRIM(tipo)) = 'despesa' THEN {$liq} ELSE 0 END), 0) AS despesa_pendente
                    FROM lancamentos
                    WHERE baixado = 0{$wherePend}";
        $qPend = $this->db->query($sqlPend, $paramsPend);
        $rPend = $qPend !== false ? $qPend->row() : null;

        $recPaga = round((float) ($rPago->receita_paga ?? 0), 2);
        $desPaga = round((float) ($rPago->despesa_paga ?? 0), 2);
        $recPend = round((float) ($rPend->receita_pendente ?? 0), 2);
        $desPend = round((float) ($rPend->despesa_pendente ?? 0), 2);

        return [
            'periodo' => $periodo,
            'periodo_label' => $label,
            'receita_paga' => $recPaga,
            'receita_pendente' => $recPend,
            'receita_total' => round($recPaga + $recPend, 2),
            'despesa_paga' => $desPaga,
            'despesa_pendente' => $desPend,
            'despesa_total' => round($desPaga + $desPend, 2),
            'saldo_realizado' => round($recPaga - $desPaga, 2),
            'saldo_pendente' => round($recPend - $desPend, 2),
            'saldo_previsto' => round(($recPaga + $recPend) - ($desPaga + $desPend), 2),
        ];
    }

    public function getCentralPendencias(array $perms): array
    {
        $itens = [];
        $hoje = date('Y-m-d');
        $liq = $this->sqlValorLiquidoLancamento();

        $podeFin = ! empty($perms['rFinanceiro']) || ! empty($perms['vLancamento']);
        $podeOs = ! empty($perms['vOs']);
        $podeProd = ! empty($perms['vProduto']);

        if ($podeFin && $this->db->table_exists('lancamentos')) {
            $qVenc = $this->db->query(
                "SELECT COUNT(*) AS qtd, COALESCE(SUM({$liq}), 0) AS total
                 FROM lancamentos
                 WHERE baixado = 0 AND DATE(data_vencimento) < ?",
                [$hoje]
            );
            if ($qVenc !== false && ($r = $qVenc->row())) {
                $qtd = (int) $r->qtd;
                $itens[] = [
                    'id' => 'contas_vencidas',
                    'titulo' => 'Contas vencidas',
                    'qtd' => $qtd,
                    'valor' => round((float) $r->total, 2),
                    'detalhe_tipo' => 'moeda',
                    'detalhe' => $qtd > 0 ? 'Atenção imediata' : 'Em dia',
                    'severidade' => $qtd > 0 ? 'danger' : 'ok',
                    'icone' => 'bx-error-circle',
                    'url' => site_url('financeiro/lancamentos?periodo=todos&status=0'),
                ];
            }

            $qHoje = $this->db->query(
                "SELECT COUNT(*) AS qtd, COALESCE(SUM({$liq}), 0) AS total
                 FROM lancamentos
                 WHERE baixado = 0 AND DATE(data_vencimento) = ?",
                [$hoje]
            );
            if ($qHoje !== false && ($r = $qHoje->row())) {
                $qtd = (int) $r->qtd;
                $itens[] = [
                    'id' => 'contas_hoje',
                    'titulo' => 'Vencendo hoje',
                    'qtd' => $qtd,
                    'valor' => round((float) $r->total, 2),
                    'detalhe_tipo' => 'moeda',
                    'detalhe' => $qtd > 0 ? 'Pendentes de baixa' : 'Nada pendente',
                    'severidade' => $qtd > 0 ? 'warning' : 'ok',
                    'icone' => 'bx-calendar-exclamation',
                    'url' => site_url('financeiro/lancamentos?periodo=hoje&status=0'),
                ];
            }
        }

        if ($podeOs && $this->db->table_exists('os')) {
            $qOsAtr = $this->db->query(
                "SELECT COUNT(*) AS qtd
                 FROM os
                 WHERE dataFinal IS NOT NULL
                   AND CAST(dataFinal AS CHAR) <> '0000-00-00'
                   AND DATE(dataFinal) < ?
                   AND status NOT IN ('Finalizado', 'Faturado', 'Cancelado')",
                [$hoje]
            );
            if ($qOsAtr !== false && ($r = $qOsAtr->row())) {
                $qtd = (int) $r->qtd;
                $itens[] = [
                    'id' => 'os_atrasadas',
                    'titulo' => 'O.S. atrasadas',
                    'qtd' => $qtd,
                    'valor' => null,
                    'detalhe_tipo' => 'texto',
                    'detalhe' => $qtd > 0 ? 'Prazo expirado' : 'Nenhuma em atraso',
                    'severidade' => $qtd > 0 ? 'danger' : 'ok',
                    'icone' => 'bx-time-five',
                    'url' => site_url('os'),
                ];
            }
        }

        if ($podeProd && $this->db->table_exists('produtos')) {
            $whereExtra = '';
            if ($this->db->field_exists('controla_estoque', 'produtos')) {
                $whereExtra .= ' AND controla_estoque = 1';
            }
            if ($this->db->field_exists('ativo', 'produtos')) {
                $whereExtra .= ' AND ativo = 1';
            }
            $qEst = $this->db->query("SELECT COUNT(*) AS qtd FROM produtos WHERE estoque <= estoqueMinimo AND estoqueMinimo > 0{$whereExtra}");
            if ($qEst !== false && ($r = $qEst->row())) {
                $qtd = (int) $r->qtd;
                $itens[] = [
                    'id' => 'estoque_baixo',
                    'titulo' => 'Estoque baixo',
                    'qtd' => $qtd,
                    'valor' => null,
                    'detalhe_tipo' => 'texto',
                    'detalhe' => $qtd > 0 ? 'Precisa reposição' : 'Estoque saudável',
                    'severidade' => $qtd > 0 ? 'warning' : 'ok',
                    'icone' => 'bx-package',
                    'url' => site_url('pedido_compra'),
                ];
            }
        }

        if ($podeOs && $this->db->table_exists('pos_servico')) {
            $qPos = $this->db->query("SELECT COUNT(*) AS qtd FROM pos_servico WHERE status = 'pendente'");
            if ($qPos !== false && ($r = $qPos->row())) {
                $qtd = (int) $r->qtd;
                $itens[] = [
                    'id' => 'pos_servico',
                    'titulo' => 'Pós-serviço',
                    'qtd' => $qtd,
                    'valor' => null,
                    'detalhe_tipo' => 'texto',
                    'detalhe' => $qtd > 0 ? 'Aguardando contato' : 'Tudo verificado',
                    'severidade' => $qtd > 0 ? 'info' : 'ok',
                    'icone' => 'bx-message-check',
                    'url' => site_url('pos_servico'),
                ];
            }
        }

        if ($podeProd && ($this->db->table_exists('pedido_compra_comprados') || $this->db->table_exists('avarias_fornecedor_itens'))) {
            $qtdComp = 0;
            $qtdDev = 0;
            if ($this->db->table_exists('pedido_compra_comprados')) {
                $qC = $this->db->query("SELECT COUNT(*) AS qtd FROM pedido_compra_comprados WHERE status = 'pendente'");
                if ($qC !== false && ($rC = $qC->row())) {
                    $qtdComp = (int) $rC->qtd;
                }
            }
            if ($this->db->table_exists('avarias_fornecedor_itens')) {
                $qD = $this->db->query('SELECT COUNT(*) AS qtd FROM avarias_fornecedor_itens WHERE quantidade_pendente > 0.004');
                if ($qD !== false && ($rD = $qD->row())) {
                    $qtdDev = (int) $rD->qtd;
                }
            }
            $qtdTotal = $qtdComp + $qtdDev;
            $det = $qtdTotal > 0 ? ($qtdComp . ' conferência • ' . $qtdDev . ' devolução') : 'Sem pendências';
            $itens[] = [
                'id' => 'compras_devolucoes',
                'titulo' => 'Compras & Devoluções',
                'qtd' => $qtdTotal,
                'valor' => null,
                'detalhe_tipo' => 'texto',
                'detalhe' => $det,
                'severidade' => $qtdTotal > 0 ? 'info' : 'ok',
                'icone' => 'bx-shopping-bag',
                'url' => site_url('pedido_compra?tab=' . ($qtdComp > 0 ? 'comprados' : 'devolucao')),
            ];
        }

        return $itens;
    }

    public function getRankingVendedoresMes(int $ano, int $mes): array
    {
        $ano = max(2000, min(2100, $ano));
        $mes = max(1, min(12, $mes));
        $ini = sprintf('%04d-%02d-01', $ano, $mes);
        $fim = date('Y-m-t', strtotime($ini));
        $nomesMesLongos = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];

        if (! $this->db->table_exists('vendedores')) {
            return [
                'ano' => $ano,
                'mes' => $mes,
                'periodo_label' => ($nomesMesLongos[$mes] ?? $mes) . ' ' . $ano,
                'itens' => [],
            ];
        }

        $ci = &get_instance();
        $ci->load->model('relatorios_model');
        try {
            $rel = $ci->relatorios_model->lucroComissoesRelatorio([
                'dataInicial' => $ini,
                'dataFinal' => $fim,
                'situacao' => 'finalizados_faturados',
            ]);
        } catch (Throwable $e) {
            return [
                'ano' => $ano,
                'mes' => $mes,
                'periodo_label' => ($nomesMesLongos[$mes] ?? $mes) . ' ' . $ano,
                'itens' => [],
            ];
        }

        $lista = [];
        $porVend = $rel['por_vendedor'] ?? [];
        foreach ($porVend as $pv) {
            $vid = (int) ($pv['vendedor_id'] ?? 0);
            $nome = $this->limparTextoDashboard($pv['nome'] ?? 'Sem vendedor');
            $fat = round((float) ($pv['faturamento_liquido'] ?? 0), 2);
            $luc = round((float) ($pv['lucro_itens'] ?? 0), 2);
            if ($vid === 0 && $fat <= 0.004 && (int) ($pv['qtd_docs'] ?? 0) === 0) {
                continue;
            }
            $lista[] = [
                'vendedor_id' => $vid,
                'nome' => $nome,
                'qtd_docs' => (int) ($pv['qtd_docs'] ?? 0),
                'faturamento' => $fat,
                'lucro' => $luc,
                'meta_tipo' => (string) ($pv['meta_tipo'] ?? 'faturamento'),
                'meta_valor' => round((float) ($pv['meta_valor'] ?? 0), 2),
                'meta_realizado' => round((float) ($pv['meta_realizado'] ?? 0), 2),
                'meta_pct' => round((float) ($pv['meta_pct'] ?? 0), 1),
            ];
        }

        usort($lista, static function ($a, $b) {
            return $b['faturamento'] <=> $a['faturamento'];
        });

        return [
            'ano' => $ano,
            'mes' => $mes,
            'periodo_label' => ($nomesMesLongos[$mes] ?? $mes) . ' ' . $ano,
            'itens' => array_slice($lista, 0, 8),
        ];
    }

    public function getTopClientes(string $periodo = '90d', int $limit = 8): array
    {
        if (! in_array($periodo, ['30d', '90d', 'ano'], true)) {
            $periodo = '90d';
        }
        $limit = max(3, min(20, $limit));
        $hoje = date('Y-m-d');
        switch ($periodo) {
            case '30d':
                $ini = date('Y-m-d', strtotime('-29 days'));
                $periodoLabel = 'Últimos 30 dias';
                break;
            case 'ano':
                $ini = date('Y-01-01');
                $periodoLabel = 'Este ano';
                break;
            case '90d':
            default:
                $ini = date('Y-m-d', strtotime('-89 days'));
                $periodoLabel = 'Últimos 90 dias';
                break;
        }

        $clientesMap = [];
        $acumularDocs = function (array $rows) use (&$clientesMap) {
            foreach ($rows as $r) {
                $cid = (int) ($r->clientes_id ?? 0);
                if ($cid <= 0) {
                    continue;
                }
                $val = round(max(0.0, (float) ($r->total_doc ?? 0)), 2);
                $dtRef = (string) ($r->data_ref ?? '');
                if (! isset($clientesMap[$cid])) {
                    $clientesMap[$cid] = [
                        'idClientes' => $cid,
                        'nome' => $this->limparTextoDashboard($r->nomeCliente ?? ('Cliente #' . $cid)),
                        'qtd_compras' => 0,
                        'total_gasto' => 0.0,
                        'ultima_data' => '',
                    ];
                }
                $clientesMap[$cid]['qtd_compras'] += 1;
                $clientesMap[$cid]['total_gasto'] += $val;
                if ($dtRef !== '' && $dtRef > $clientesMap[$cid]['ultima_data']) {
                    $clientesMap[$cid]['ultima_data'] = $dtRef;
                }
            }
        };

        if ($this->db->table_exists('vendas') && $this->db->table_exists('clientes')) {
            $dtVenda = $this->db->field_exists('data_faturamento', 'vendas')
                ? "CASE WHEN v.data_faturamento IS NOT NULL AND CAST(v.data_faturamento AS CHAR) <> '0000-00-00' AND CAST(v.data_faturamento AS CHAR) <> '' THEN DATE(v.data_faturamento) ELSE DATE(v.dataVenda) END"
                : 'DATE(v.dataVenda)';
            $valVenda = 'CASE WHEN COALESCE(v.valor_desconto, 0) > 0 THEN v.valor_desconto ELSE COALESCE(v.valorTotal, 0) END';
            $sqlV = "SELECT v.clientes_id, c.nomeCliente, {$valVenda} AS total_doc, {$dtVenda} AS data_ref
                     FROM vendas v
                     INNER JOIN clientes c ON c.idClientes = v.clientes_id
                     WHERE {$dtVenda} >= ? AND {$dtVenda} <= ?
                       AND LOWER(COALESCE(v.status, '')) <> 'cancelado'
                       AND (v.faturado = 1 OR v.status IN ('Finalizado', 'Faturado'))";
            $qV = $this->db->query($sqlV, [$ini, $hoje]);
            if ($qV !== false) {
                $acumularDocs($qV->result());
            }
        }

        if ($this->db->table_exists('os') && $this->db->table_exists('clientes')) {
            $dtOs = $this->db->field_exists('data_faturamento', 'os')
                ? "CASE WHEN o.data_faturamento IS NOT NULL AND CAST(o.data_faturamento AS CHAR) <> '0000-00-00' AND CAST(o.data_faturamento AS CHAR) <> '' THEN DATE(o.data_faturamento) ELSE DATE(o.dataInicial) END"
                : 'DATE(o.dataInicial)';
            $valOs = 'CASE WHEN COALESCE(o.valor_desconto, 0) > 0 THEN o.valor_desconto ELSE COALESCE(o.valorTotal, 0) END';
            $sqlO = "SELECT o.clientes_id, c.nomeCliente, {$valOs} AS total_doc, {$dtOs} AS data_ref
                     FROM os o
                     INNER JOIN clientes c ON c.idClientes = o.clientes_id
                     WHERE {$dtOs} >= ? AND {$dtOs} <= ?
                       AND LOWER(COALESCE(o.status, '')) <> 'cancelado'
                       AND (o.faturado = 1 OR o.status IN ('Finalizado', 'Faturado'))";
            $qO = $this->db->query($sqlO, [$ini, $hoje]);
            if ($qO !== false) {
                $acumularDocs($qO->result());
            }
        }

        $lista = array_values($clientesMap);
        usort($lista, static function ($a, $b) {
            if (abs($b['total_gasto'] - $a['total_gasto']) > 0.004) {
                return $b['total_gasto'] <=> $a['total_gasto'];
            }
            return $b['qtd_compras'] <=> $a['qtd_compras'];
        });

        $itens = array_slice($lista, 0, $limit);
        $maxVal = 0.0;
        foreach ($itens as $it) {
            if ($it['total_gasto'] > $maxVal) {
                $maxVal = $it['total_gasto'];
            }
        }
        foreach ($itens as &$it) {
            $it['total_gasto'] = round($it['total_gasto'], 2);
            $it['barra_pct'] = $maxVal > 0 ? round(($it['total_gasto'] / $maxVal) * 100.0, 1) : 0.0;
            $it['ultima_data_br'] = $it['ultima_data'] !== '' ? date('d/m/Y', strtotime($it['ultima_data'])) : '—';
        }
        unset($it);

        return [
            'periodo' => $periodo,
            'periodo_label' => $periodoLabel,
            'itens' => $itens,
        ];
    }

    public function getFluxoCaixaPrevisto(int $dias = 15): array
    {
        if (! in_array($dias, [7, 15, 30], true)) {
            $dias = 15;
        }
        $hoje = date('Y-m-d');
        $fim = date('Y-m-d', strtotime('+' . ($dias - 1) . ' days'));
        $liq = $this->sqlValorLiquidoLancamento();

        $sql = "SELECT
                    DATE(data_vencimento) AS dia,
                    LOWER(TRIM(tipo)) AS tipo,
                    COUNT(*) AS qtd,
                    COALESCE(SUM({$liq}), 0) AS total
                FROM lancamentos
                WHERE baixado = 0
                  AND DATE(data_vencimento) >= ?
                  AND DATE(data_vencimento) <= ?
                GROUP BY DATE(data_vencimento), LOWER(TRIM(tipo))";
        $q = $this->db->query($sql, [$hoje, $fim]);

        $map = [];
        $qtdEntradas = 0;
        $qtdSaidas = 0;
        if ($q !== false) {
            foreach ($q->result() as $r) {
                $dKey = (string) $r->dia;
                if ($r->tipo === 'receita') {
                    $map[$dKey]['rec'] = ($map[$dKey]['rec'] ?? 0.0) + (float) $r->total;
                    $qtdEntradas += (int) $r->qtd;
                } elseif ($r->tipo === 'despesa') {
                    $map[$dKey]['des'] = ($map[$dKey]['des'] ?? 0.0) + (float) $r->total;
                    $qtdSaidas += (int) $r->qtd;
                }
            }
        }

        $labels = [];
        $entradas = [];
        $saidas = [];
        $acumulado = [];
        $saldoRun = 0.0;
        $diasCriticos = 0;
        for ($i = 0; $i < $dias; $i++) {
            $ts = strtotime('+' . $i . ' days', strtotime($hoje));
            $dKey = date('Y-m-d', $ts);
            $rec = round((float) ($map[$dKey]['rec'] ?? 0.0), 2);
            $des = round((float) ($map[$dKey]['des'] ?? 0.0), 2);
            $saldoRun = round($saldoRun + $rec - $des, 2);
            if ($saldoRun < 0) {
                $diasCriticos++;
            }
            $labels[] = date('d/m', $ts);
            $entradas[] = $rec;
            $saidas[] = $des;
            $acumulado[] = $saldoRun;
        }

        $totalEnt = round(array_sum($entradas), 2);
        $totalSai = round(array_sum($saidas), 2);

        return [
            'dias' => $dias,
            'periodo_label' => 'Próximos ' . $dias . ' dias',
            'labels' => $labels,
            'entradas' => $entradas,
            'saidas' => $saidas,
            'saldo_acumulado' => $acumulado,
            'total_entradas' => $totalEnt,
            'total_saidas' => $totalSai,
            'saldo_projetado' => round($totalEnt - $totalSai, 2),
            'qtd_entradas' => $qtdEntradas,
            'qtd_saidas' => $qtdSaidas,
            'dias_criticos' => $diasCriticos,
        ];
    }

    public function getSaudeVitrine(): array
    {
        $ativa = false;
        if ($this->db->table_exists('configuracoes')) {
            $row = $this->db->select('valor')->where('config', 'vitrine_config_json')->limit(1)->get('configuracoes')->row();
            if ($row && ! empty($row->valor)) {
                $cfg = json_decode((string) $row->valor, true);
                $ativa = ! empty($cfg['vitrine_ativa']);
            }
        }

        $prodPub = 0;
        $prodDest = 0;
        $prodSemFoto = 0;
        if ($this->db->table_exists('produtos')) {
            $whereAtivo = $this->db->field_exists('ativo', 'produtos') ? 'ativo = 1' : '1=1';
            $whereVit = $this->db->field_exists('vitrine_ativo', 'produtos') ? 'vitrine_ativo = 1' : '1=1';
            $qP = $this->db->query("SELECT COUNT(*) AS qtd FROM produtos WHERE {$whereAtivo} AND {$whereVit}");
            if ($qP !== false && ($r = $qP->row())) {
                $prodPub = (int) $r->qtd;
            }
            if ($this->db->field_exists('vitrine_destaque', 'produtos')) {
                $qD = $this->db->query("SELECT COUNT(*) AS qtd FROM produtos WHERE {$whereAtivo} AND {$whereVit} AND vitrine_destaque = 1");
                if ($qD !== false && ($r = $qD->row())) {
                    $prodDest = (int) $r->qtd;
                }
            }
            if ($this->db->table_exists('produtos_fotos')) {
                $qSf = $this->db->query(
                    "SELECT COUNT(*) AS qtd FROM produtos p
                     WHERE {$whereAtivo} AND {$whereVit}
                       AND NOT EXISTS (SELECT 1 FROM produtos_fotos pf WHERE pf.produtos_id = p.idProdutos)"
                );
                if ($qSf !== false && ($r = $qSf->row())) {
                    $prodSemFoto = (int) $r->qtd;
                }
            }
        }

        $servPub = 0;
        if ($this->db->table_exists('servicos') && $this->db->field_exists('vitrine_ativo', 'servicos')) {
            $qS = $this->db->query('SELECT COUNT(*) AS qtd FROM servicos WHERE vitrine_ativo = 1');
            if ($qS !== false && ($r = $qS->row())) {
                $servPub = (int) $r->qtd;
            }
        }

        $bannersAtivos = 0;
        if ($this->db->table_exists('vitrine_banners')) {
            $qB = $this->db->query('SELECT COUNT(*) AS qtd FROM vitrine_banners WHERE ativo = 1');
            if ($qB !== false && ($r = $qB->row())) {
                $bannersAtivos = (int) $r->qtd;
            }
        }

        return [
            'ativa' => $ativa,
            'produtos_publicados' => $prodPub,
            'produtos_destaque' => $prodDest,
            'produtos_sem_foto' => $prodSemFoto,
            'servicos_publicados' => $servPub,
            'banners_ativos' => $bannersAtivos,
            'url_admin' => site_url('vitrine_admin'),
            'url_loja' => site_url('loja'),
        ];
    }
}
