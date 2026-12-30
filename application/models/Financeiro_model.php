<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * @property CI_DB_mysqli_driver $db
 * @method int affected_rows()
 */
class Financeiro_model extends CI_Model
{

    public function __construct()
    {
        parent::__construct();
    }

    private function getOrigemCondicaoSql(string $tipo): string
    {
        if ($tipo === 'venda') {
            $conds = [
                'lancamentos.vendas_id > 0',
                "lancamentos.descricao LIKE '%Fatura de Venda%'",
                "lancamentos.descricao LIKE 'Venda Nº %'",
                "lancamentos.descricao LIKE 'Venda #%'",
            ];
            if ($this->db->table_exists('vendas') && $this->db->field_exists('lancamentos_id', 'vendas')) {
                $conds[] = 'EXISTS (SELECT 1 FROM vendas v_orig WHERE v_orig.lancamentos_id = lancamentos.idLancamentos)';
            }

            return implode(' OR ', $conds);
        }

        $conds = [
            "lancamentos.descricao LIKE '%Fatura de OS%'",
            "lancamentos.descricao LIKE 'OS Nº %'",
            "lancamentos.descricao LIKE 'O.S. Nº %'",
            "lancamentos.descricao LIKE 'OS #%'",
            "lancamentos.descricao LIKE 'O.S. #%'",
        ];
        if ($this->db->field_exists('os_id', 'lancamentos')) {
            array_unshift($conds, 'lancamentos.os_id > 0');
        }

        return implode(' OR ', $conds);
    }

    private function aplicarWhere($where)
    {
        if (empty($where)) {
            return;
        }

        if (is_array($where)) {
            if (! empty($where['vencimento_de'])) {
                $this->db->where('data_vencimento >=', $where['vencimento_de']);
            }
            if (! empty($where['vencimento_ate'])) {
                $this->db->where('data_vencimento <=', $where['vencimento_ate']);
            }
            if (isset($where['baixado']) && $where['baixado'] !== '') {
                $this->db->where('baixado', (int) $where['baixado']);
            }
            if (! empty($where['vencido']) && (string) $where['vencido'] === '1') {
                $this->db->where('baixado', 0);
                $this->db->where('data_vencimento <', date('Y-m-d'));
            }
            if (! empty($where['cliente'])) {
                $this->db->like('cliente_fornecedor', (string) $where['cliente']);
            }
            if (! empty($where['tipo'])) {
                $this->db->where('tipo', (string) $where['tipo']);
            }
            if (! empty($where['avaria']) && (string) $where['avaria'] === '1') {
                $this->db->where('tipo', 'despesa');
                $this->db->group_start();
                if ($this->db->field_exists('valor_avaria', 'lancamentos')) {
                    $this->db->where('valor_avaria >', 0);
                    $this->db->or_like('observacoes', 'avaria');
                } else {
                    $this->db->like('observacoes', 'avaria');
                }
                $this->db->group_end();
            }
            if (! empty($where['origem'])) {
                $origem = (string) $where['origem'];
                if ($origem === 'venda') {
                    $this->db->where('(' . $this->getOrigemCondicaoSql('venda') . ')', null, false);
                } elseif ($origem === 'os') {
                    $this->db->where('(' . $this->getOrigemCondicaoSql('os') . ')', null, false);
                } elseif ($origem === 'manual') {
                    $condVenda = $this->getOrigemCondicaoSql('venda');
                    $condOs = $this->getOrigemCondicaoSql('os');
                    $this->db->where('(NOT (' . $condVenda . ') AND NOT (' . $condOs . '))', null, false);
                }
            }

            return;
        }

        $this->db->where($where);
    }

    public function get($table, $fields, $where = '', $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $this->db->select($fields . ', usuarios.*');
        $this->db->from($table);
        $this->db->join('usuarios', 'usuarios.idUsuarios = usuarios_id', 'left');
        $this->db->order_by('data_vencimento', 'asc');
        $this->db->limit($perpage, $start);
        $this->aplicarWhere($where);

        $query = $this->db->get();

        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    public function ensureMaquininhaSchema()
    {
        if (! class_exists('Faturamento_lib', false)) {
            $this->load->library('Faturamento_lib');
        }
        Faturamento_lib::ensureMaquininhaSchema($this->db);
    }

    public function getTotals($where = '')
    {
        $selectAvaria = $this->db->field_exists('valor_avaria', 'lancamentos')
            ? ", SUM(case when tipo = 'despesa' then COALESCE(valor_avaria, 0) else 0 end) as total_avarias"
            : ", 0 as total_avarias";
        $selectTaxa = $this->db->field_exists('taxa_maquininha_valor', 'lancamentos')
            ? ", SUM(case when tipo = 'receita' then COALESCE(taxa_maquininha_valor, 0) else 0 end) as total_taxas_maquininha"
            : ", 0 as total_taxas_maquininha";
        $this->db->select("
            SUM(case when tipo = 'despesa' then valor - desconto end) as despesas,
            SUM(case when tipo = 'receita' then (IF(valor_desconto = 0, valor, valor_desconto)) end) as receitas{$selectAvaria}{$selectTaxa}
        ");
        $this->db->from('lancamentos');

        $this->aplicarWhere($where);

        return (array) $this->db->get()->row();
    }

    public function getEstatisticasFinanceiro2()
    {
        $selectTaxa = $this->db->field_exists('taxa_maquininha_valor', 'lancamentos')
            ? ", SUM(CASE WHEN baixado = 1 AND tipo = 'receita' THEN COALESCE(taxa_maquininha_valor, 0) ELSE 0 END) as total_taxa_maquininha"
            : ", 0 as total_taxa_maquininha";
        $sql = "SELECT SUM(CASE WHEN baixado = 1 AND tipo = 'receita' THEN IF(valor_desconto = 0, valor, valor_desconto) END) as total_receita,
                       SUM(CASE WHEN baixado = 1 AND tipo = 'despesa' THEN valor - desconto END) as total_despesa,
                       SUM(CASE WHEN baixado = 1 THEN desconto END) as total_valor_desconto,
                       SUM(CASE WHEN baixado = 0 THEN valor - valor_desconto END) as total_valor_desconto_pendente,
                       SUM(CASE WHEN tipo = 'receita' THEN valor END) as total_receita_sem_desconto,
                       SUM(CASE WHEN tipo = 'despesa' THEN valor END) as total_despesa_sem_desconto,
                       SUM(CASE WHEN baixado = 0 AND tipo = 'receita' THEN valor_desconto END) as total_receita_pendente,
                       SUM(CASE WHEN baixado = 0 AND tipo = 'despesa' THEN valor_desconto END) as total_despesa_pendente{$selectTaxa} FROM lancamentos";

        return $this->db->query($sql)->row();
    }

    public function getById($id)
    {
        $this->db->where('idClientes', $id);
        $this->db->limit(1);

        return $this->db->get('clientes')->row();
    }

    public function add($table, $data)
    {
        /** @var CI_DB_mysqli_driver $db */
        $db = $this->db;
        $db->insert($table, $data);
        if ($db->affected_rows() == '1') {
            return true;
        }

        return false;
    }

    public function add1($table, $data1)
    {
        /** @var CI_DB_mysqli_driver $db */
        $db = $this->db;
        $db->insert($table, $data1);
        if ($db->affected_rows() == '1') {
            return true;
        }

        return false;
    }

    public function edit($table, $data, $fieldID, $ID)
    {
        /** @var CI_DB_mysqli_driver $db */
        $db = $this->db;
        $db->where($fieldID, $ID);
        $db->update($table, $data);

        if ($db->affected_rows() >= 0) {
            return true;
        }

        return false;
    }

    public function delete($table, $fieldID, $ID)
    {
        /** @var CI_DB_mysqli_driver $db */
        $db = $this->db;
        $db->where($fieldID, $ID);
        $db->delete($table);
        if ($db->affected_rows() == '1') {
            return true;
        }

        return false;
    }

    public function count($table, $where)
    {
        $this->db->from($table);
        $this->aplicarWhere($where);

        return $this->db->count_all_results();
    }

    public function autoCompleteClienteFornecedor($q)
    {
        $this->db->select('DISTINCT(cliente_fornecedor) as cliente_fornecedor');
        $this->db->limit(5);
        $this->db->like('cliente_fornecedor', $q);
        $query = $this->db->get('lancamentos');
        if ($query->num_rows() > 0) {
            foreach ($query->result_array() as $row) {
                $row_set[] = ['label' => $row['cliente_fornecedor'], 'id' => $row['cliente_fornecedor']];
            }
            echo json_encode($row_set);
        }
    }

    public function autoCompleteClienteReceita($q)
    {
        $this->db->select('idClientes, nomeCliente');
        $this->db->limit(5);
        $this->db->like('nomeCliente', $q);
        $query = $this->db->get('clientes');
        if ($query->num_rows() > 0) {
            foreach ($query->result_array() as $row) {
                $row_set[] = ['label' => $row['nomeCliente'], 'id' => $row['idClientes']];
            }
            echo json_encode($row_set);
        }
    }
}
