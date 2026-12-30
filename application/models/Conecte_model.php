<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

use Piggly\Pix\StaticPayload;

class Conecte_model extends CI_Model
{
    public function add($table, $data, $returnId = false)
    {
        $this->db->insert($table, $data);
        if ($this->db->affected_rows() == '1') {
            if ($returnId == true) {
                return $this->db->insert_id($table);
            }

            return true;
        }

        return false;
    }

    public function getLastOs($cliente)
    {
        $this->db->from('os');
        $this->db->join('usuarios', 'os.usuarios_id = usuarios.idUsuarios', 'left');
        $this->db->where('clientes_id', $cliente);
        $this->db->limit(10);
        $this->db->order_by('idOs', 'desc');

        return $this->db->get()->result();
    }

    public function getLastCompras($cliente)
    {
        $this->db->select('vendas.*,usuarios.nome');
        $this->db->from('vendas');
        $this->db->join('usuarios', 'usuarios.idUsuarios = vendas.usuarios_id');
        $this->db->order_by('idVendas', 'desc');
        $this->db->where('clientes_id', $cliente);
        $this->db->limit(10);
        $this->db->order_by('idVendas', 'desc');

        return $this->db->get()->result();
    }

    public function getCompras($table, $fields, $where, $perpage, $start, $one, $array, $cliente, $filters = [])
    {
        $this->db->select($fields . ', usuarios.nome');
        $this->db->from($table);
        $this->db->join('usuarios', 'vendas.usuarios_id = usuarios.idUsuarios', 'left');
        $this->db->where('clientes_id', $cliente);

        if (!empty($filters['status'])) {
            $this->db->where('vendas.status', $filters['status']);
        }
        if (!empty($filters['dataInicial'])) {
            $this->db->where('vendas.dataVenda >=', $filters['dataInicial']);
        }
        if (!empty($filters['dataFinal'])) {
            $this->db->where('vendas.dataVenda <=', $filters['dataFinal']);
        }

        $this->db->limit($perpage, $start);
        $this->db->order_by('idVendas', 'desc');
        if ($where) {
            $this->db->where($where);
        }

        $query = $this->db->get();
        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    public function sumVendas($cliente, $filters = [])
    {
        $this->db->select_sum('valorTotal');
        $this->db->from('vendas');
        $this->db->where('clientes_id', $cliente);

        if (!empty($filters['status'])) {
            $this->db->where('status', $filters['status']);
        }
        if (!empty($filters['dataInicial'])) {
            $this->db->where('dataVenda >=', $filters['dataInicial']);
        }
        if (!empty($filters['dataFinal'])) {
            $this->db->where('dataVenda <=', $filters['dataFinal']);
        }

        return $this->db->get()->row()->valorTotal ?: 0;
    }

    public function getCobrancas($table, $fields, $where, $perpage, $start, $one, $array, $cliente)
    {
        $this->db->select($fields);
        $this->db->from($table);
        $this->db->join('clientes', 'cobrancas.clientes_id = clientes.idClientes', 'left');
        $this->db->where('clientes_id', $cliente);
        $this->db->order_by('expire_at', 'desc');
        $this->db->limit($perpage, $start);
        $this->db->order_by('idCobranca', 'desc');
        if ($where) {
            $this->db->where($where);
        }

        $query = $this->db->get();

        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    public function getOs($table, $fields, $where, $perpage, $start, $one, $array, $cliente, $filters = [])
    {
        $this->db->select($fields . ', usuarios.nome');
        $this->db->from($table);
        $this->db->join('usuarios', 'os.usuarios_id = usuarios.idUsuarios', 'left');
        $this->db->where('clientes_id', $cliente);

        if (!empty($filters['status'])) {
            $this->db->where('os.status', $filters['status']);
        }
        if (!empty($filters['dataInicial'])) {
            $this->db->where('os.dataInicial >=', $filters['dataInicial']);
        }
        if (!empty($filters['dataFinal'])) {
            $this->db->where('os.dataFinal <=', $filters['dataFinal']);
        }

        $this->db->limit($perpage, $start);
        $this->db->order_by('idOs', 'desc');
        if ($where) {
            $this->db->where($where);
        }

        $query = $this->db->get();
        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    public function sumOs($cliente, $filters = [])
    {
        $this->db->select('os.idOs, os.valor_desconto');
        $this->db->from('os');
        $this->db->where('clientes_id', $cliente);

        if (!empty($filters['status'])) {
            $this->db->where('status', $filters['status']);
        }
        if (!empty($filters['dataInicial'])) {
            $this->db->where('dataInicial >=', $filters['dataInicial']);
        }
        if (!empty($filters['dataFinal'])) {
            $this->db->where('dataFinal <=', $filters['dataFinal']);
        }

        $os_list = $this->db->get()->result();
        $total = 0;

        $this->load->model('Os_model');
        foreach ($os_list as $os) {
            $totals = $this->Os_model->valorTotalOS($os->idOs);
            $total += ($totals['valor_desconto'] != 0 ? $totals['valor_desconto'] : ($totals['totalServico'] + $totals['totalProdutos']));
        }

        return $total;
    }

    public function getLancamentos($perpage, $start, $cliente, $filters = [])
    {
        $clienteInt = (int) $cliente;

        // Subconsulta: IDs de lançamentos vinculados ao cliente via vendas
        $sql_vendas = "SELECT lancamentos_id FROM vendas WHERE clientes_id = $clienteInt AND lancamentos_id IS NOT NULL AND lancamentos_id > 0";
        // Subconsulta: IDs de lançamentos vinculados ao cliente via OS
        $sql_os = "SELECT lancamento FROM os WHERE clientes_id = $clienteInt AND lancamento IS NOT NULL AND lancamento > 0";
        // Subconsulta: vendas_id do cliente para busca direta no lançamento
        $sql_vendas_id = "SELECT idVendas FROM vendas WHERE clientes_id = $clienteInt";
        // Subconsulta: OS ids do cliente para busca pelo os_id no lançamento via join
        $sql_os_id = "SELECT idOs FROM os WHERE clientes_id = $clienteInt";

        $this->db->select('lancamentos.*, vendas.idVendas as vendas_id_link, os.idOs as os_id_link');
        $this->db->from('lancamentos');
        $this->db->join('vendas', 'vendas.idVendas = lancamentos.vendas_id', 'left');
        $this->db->join('os', 'os.lancamento = lancamentos.idLancamentos', 'left');
        $this->db->join('clientes', 'clientes.idClientes = ' . $clienteInt, 'left');

        $this->db->group_start();
        // 1. Lançamento diretamente vinculado ao cliente via clientes_id
        $this->db->where('lancamentos.clientes_id', $clienteInt);
        // 2. Lançamento referenciado por uma venda deste cliente
        $this->db->or_where("lancamentos.idLancamentos IN ($sql_vendas)", null, false);
        // 3. Lançamento referenciado por uma OS deste cliente
        $this->db->or_where("lancamentos.idLancamentos IN ($sql_os)", null, false);
        // 4. Lançamento com vendas_id de uma venda deste cliente
        $this->db->or_where("lancamentos.vendas_id IN ($sql_vendas_id)", null, false);
        // 5. Lançamento com os_id de uma OS deste cliente
        $this->db->or_where("os.idOs IN ($sql_os_id)", null, false);
        // 6. Lançamento manual cujo cliente_fornecedor coincide com o nome do cliente (LIKE bidirecional)
        $this->db->or_where("(lancamentos.clientes_id IS NULL AND (LOWER(TRIM(lancamentos.cliente_fornecedor)) LIKE LOWER(CONCAT('%', TRIM(clientes.nomeCliente), '%')) OR LOWER(TRIM(clientes.nomeCliente)) LIKE LOWER(CONCAT('%', TRIM(lancamentos.cliente_fornecedor), '%'))))", null, false);
        $this->db->group_end();

        $this->db->where('lancamentos.tipo', 'receita');

        if (!empty($filters['dataInicial'])) {
            $this->db->where('lancamentos.data_vencimento >=', $filters['dataInicial']);
        }
        if (!empty($filters['dataFinal'])) {
            $this->db->where('lancamentos.data_vencimento <=', $filters['dataFinal']);
        }
        if (isset($filters['baixado']) && $filters['baixado'] !== '') {
            $this->db->where('lancamentos.baixado', $filters['baixado']);
        }

        $this->db->group_by('lancamentos.idLancamentos');
        $this->db->limit($perpage, $start);
        $this->db->order_by('lancamentos.data_vencimento', 'desc');

        $results = $this->db->get()->result();

        // Fallback: extrair ID da OS pela descrição
        foreach ($results as $r) {
            if (empty($r->os_id_link) && preg_match('/OS[^\d]*(\d+)/i', $r->descricao ?? '', $matches)) {
                $r->os_id_link = $matches[1];
            }
            if (empty($r->vendas_id_link) && preg_match('/Venda[^\d]*(\d+)/i', $r->descricao ?? '', $matches)) {
                $r->vendas_id_link = $matches[1];
            }
        }

        return $results;
    }

    public function countLancamentos($cliente, $filters = [])
    {
        $clienteInt = (int) $cliente;

        $sql_vendas    = "SELECT lancamentos_id FROM vendas WHERE clientes_id = $clienteInt AND lancamentos_id IS NOT NULL AND lancamentos_id > 0";
        $sql_os        = "SELECT lancamento FROM os WHERE clientes_id = $clienteInt AND lancamento IS NOT NULL AND lancamento > 0";
        $sql_vendas_id = "SELECT idVendas FROM vendas WHERE clientes_id = $clienteInt";
        $sql_os_id     = "SELECT idOs FROM os WHERE clientes_id = $clienteInt";

        $this->db->from('lancamentos');
        $this->db->join('os', 'os.lancamento = lancamentos.idLancamentos', 'left');
        $this->db->join('clientes', 'clientes.idClientes = ' . $clienteInt, 'left');

        $this->db->group_start();
        $this->db->where('lancamentos.clientes_id', $clienteInt);
        $this->db->or_where("lancamentos.idLancamentos IN ($sql_vendas)", null, false);
        $this->db->or_where("lancamentos.idLancamentos IN ($sql_os)", null, false);
        $this->db->or_where("lancamentos.vendas_id IN ($sql_vendas_id)", null, false);
        $this->db->or_where("os.idOs IN ($sql_os_id)", null, false);
        $this->db->or_where("(lancamentos.clientes_id IS NULL AND (LOWER(TRIM(lancamentos.cliente_fornecedor)) LIKE LOWER(CONCAT('%', TRIM(clientes.nomeCliente), '%')) OR LOWER(TRIM(clientes.nomeCliente)) LIKE LOWER(CONCAT('%', TRIM(lancamentos.cliente_fornecedor), '%'))))", null, false);
        $this->db->group_end();

        $this->db->where('lancamentos.tipo', 'receita');

        if (!empty($filters['dataInicial'])) {
            $this->db->where('lancamentos.data_vencimento >=', $filters['dataInicial']);
        }
        if (!empty($filters['dataFinal'])) {
            $this->db->where('lancamentos.data_vencimento <=', $filters['dataFinal']);
        }
        if (isset($filters['baixado']) && $filters['baixado'] !== '') {
            $this->db->where('lancamentos.baixado', $filters['baixado']);
        }

        $this->db->select('lancamentos.idLancamentos');
        $this->db->group_by('lancamentos.idLancamentos');

        $subquery = $this->db->get_compiled_select();
        $result   = $this->db->query("SELECT COUNT(*) as total FROM ($subquery) as sub_count");
        $row      = $result->row();
        return $row ? (int) $row->total : 0;
    }

    public function sumLancamentos($cliente, $filters = [])
    {
        $clienteInt = (int) $cliente;

        $sql_vendas    = "SELECT lancamentos_id FROM vendas WHERE clientes_id = $clienteInt AND lancamentos_id IS NOT NULL AND lancamentos_id > 0";
        $sql_os        = "SELECT lancamento FROM os WHERE clientes_id = $clienteInt AND lancamento IS NOT NULL AND lancamento > 0";
        $sql_vendas_id = "SELECT idVendas FROM vendas WHERE clientes_id = $clienteInt";
        $sql_os_id     = "SELECT idOs FROM os WHERE clientes_id = $clienteInt";

        $this->db->select('SUM(CASE WHEN lancamentos.valor_desconto > 0 THEN lancamentos.valor_desconto ELSE lancamentos.valor END) as total', false);
        $this->db->from('lancamentos');
        $this->db->join('os', 'os.lancamento = lancamentos.idLancamentos', 'left');
        $this->db->join('clientes', 'clientes.idClientes = ' . $clienteInt, 'left');

        $this->db->group_start();
        $this->db->where('lancamentos.clientes_id', $clienteInt);
        $this->db->or_where("lancamentos.idLancamentos IN ($sql_vendas)", null, false);
        $this->db->or_where("lancamentos.idLancamentos IN ($sql_os)", null, false);
        $this->db->or_where("lancamentos.vendas_id IN ($sql_vendas_id)", null, false);
        $this->db->or_where("os.idOs IN ($sql_os_id)", null, false);
        $this->db->or_where("(lancamentos.clientes_id IS NULL AND (LOWER(TRIM(lancamentos.cliente_fornecedor)) LIKE LOWER(CONCAT('%', TRIM(clientes.nomeCliente), '%')) OR LOWER(TRIM(clientes.nomeCliente)) LIKE LOWER(CONCAT('%', TRIM(lancamentos.cliente_fornecedor), '%'))))", null, false);
        $this->db->group_end();

        $this->db->where('lancamentos.tipo', 'receita');

        if (!empty($filters['dataInicial'])) {
            $this->db->where('lancamentos.data_vencimento >=', $filters['dataInicial']);
        }
        if (!empty($filters['dataFinal'])) {
            $this->db->where('lancamentos.data_vencimento <=', $filters['dataFinal']);
        }
        if (isset($filters['baixado']) && $filters['baixado'] !== '') {
            $this->db->where('lancamentos.baixado', $filters['baixado']);
        }

        $row = $this->db->get()->row();
        return $row ? ($row->total ?: 0) : 0;
    }

    public function getById($id)
    {
        $this->db->select('os.*, clientes.*, clientes.celular as celular_cliente, clientes.telefone as telefone_cliente, clientes.contato as contato_cliente, garantias.refGarantia, garantias.textoGarantia, usuarios.telefone as telefone_usuario, usuarios.email as email_usuario, usuarios.nome');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id');
        $this->db->join('garantias', 'garantias.idGarantias = os.garantias_id', 'left');
        $this->db->where('os.idOs', $id);
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    public function count($table, $cliente, $filters = [])
    {
        $this->db->where('clientes_id', $cliente);

        if (!empty($filters['status'])) {
            $this->db->where('status', $filters['status']);
        }
        if ($table == 'vendas') {
            if (!empty($filters['dataInicial'])) {
                $this->db->where('dataVenda >=', $filters['dataInicial']);
            }
            if (!empty($filters['dataFinal'])) {
                $this->db->where('dataVenda <=', $filters['dataFinal']);
            }
        } elseif ($table == 'os') {
            if (!empty($filters['dataInicial'])) {
                $this->db->where('dataInicial >=', $filters['dataInicial']);
            }
            if (!empty($filters['dataFinal'])) {
                $this->db->where('dataFinal <=', $filters['dataFinal']);
            }
        }

        return $this->db->count_all_results($table);
    }

    public function getDados()
    {
        $this->db->where('idclientes', $this->session->userdata('cliente_id'));
        $this->db->limit(1);

        return $this->db->get('clientes')->row();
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

    public function getProdutos($id = null)
    {
        $this->db->select('produtos_os.*, produtos.*');
        $this->db->from('produtos_os');
        $this->db->join('produtos', 'produtos.idProdutos = produtos_os.produtos_id');
        $this->db->where('os_id', $id);

        return $this->db->get()->result();
    }

    public function getServicos($id = null)
    {
        $this->db->select('servicos_os.*, servicos.nome, servicos.preco as precoVenda, servicos.precoCusto');
        $this->db->from('servicos_os');
        $this->db->join('servicos', 'servicos.idServicos = servicos_os.servicos_id');
        $this->db->where('os_id', $id);

        return $this->db->get()->result();
    }

    public function valorTotalOS($id = null)
    {
        $totalServico = 0;
        $totalProdutos = 0;
        $valorDesconto = 0;
        if ($servicos = $this->getServicos($id)) {
            foreach ($servicos as $s) {
                $preco = $s->preco ?: $s->precoVenda;
                $totalServico = $totalServico + ($preco * ($s->quantidade ?: 1));
            }
        }
        if ($produtos = $this->getProdutos($id)) {
            foreach ($produtos as $p) {
                $totalProdutos = $totalProdutos + $p->subTotal;
            }
        }
        
        $this->db->where('idOs', $id);
        $valorDescontoBD = $this->db->get('os')->row();
        if ($valorDescontoBD) {
            $valorDesconto = $valorDescontoBD->valor_desconto;
        }

        return ['totalServico' => $totalServico, 'totalProdutos' => $totalProdutos, 'valor_desconto' => $valorDesconto];
    }



    public function getQrCode($id, $pixKey, $emitente)
    {
        if (empty($id) || empty($pixKey) || empty($emitente)) {
            return;
        }

        $result = $this->valorTotalOS($id);
        $amount = $result['valor_desconto'] != 0 ? round(floatval($result['valor_desconto']), 2) : round(floatval($result['totalServico'] + $result['totalProdutos']), 2);

        if ($amount <= 0) {
            return;
        }

        $pix = (new StaticPayload())
            ->setAmount($amount)
            ->setTid($id)
            ->setDescription(sprintf('%s OS %s', substr($emitente->nome, 0, 18), $id))
            ->setPixKey(getPixKeyType($pixKey), $pixKey)
            ->setMerchantName($emitente->nome)
            ->setMerchantCity($emitente->cidade);

        return $pix->getQRCode();
    }
}

/* End of file conecte_model.php */
/* Location: ./application/models/conecte_model.php */
