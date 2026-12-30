<?php

use Piggly\Pix\StaticPayload;

class Os_model extends CI_Model
{
    private static $historicoTableChecked = false;
    private static $descontoItensCheckedByDb = [];
    private static $modeloAparelhoChecked = false;

    public function __construct()
    {
        parent::__construct();
        $this->ensureModeloAparelhoColumn();
    }

    public function ensureModeloAparelhoColumn(): void
    {
        if (self::$modeloAparelhoChecked) {
            return;
        }
        self::$modeloAparelhoChecked = true;

        if ($this->db->table_exists('os') && ! $this->db->field_exists('modelo_aparelho', 'os')) {
            $after = $this->db->field_exists('garantias_id', 'os') ? ' AFTER `garantias_id`' : '';
            $this->db->query("ALTER TABLE `os` ADD COLUMN `modelo_aparelho` VARCHAR(255) NULL DEFAULT NULL{$after}");
        }
    }

    /**
     * Garante de forma idempotente as colunas de desconto por item em produtos_os, servicos_os e itens_de_vendas.
     */
    public function ensureDescontoItensColumns()
    {
        $dbKey = (string) ($this->db->database ?? 'default');
        if (! empty(self::$descontoItensCheckedByDb[$dbKey])) {
            return;
        }

        foreach (['produtos_os', 'servicos_os', 'itens_de_vendas'] as $table) {
            if (! $this->db->table_exists($table)) {
                continue;
            }

            if (! $this->db->field_exists('desconto', $table)) {
                $after = $this->db->field_exists('subTotal', $table) ? ' AFTER `subTotal`' : '';
                $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `desconto` DECIMAL(10,2) NOT NULL DEFAULT 0{$after}");
            }

            if (! $this->db->field_exists('tipo_desconto', $table)) {
                $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `tipo_desconto` VARCHAR(8) NULL DEFAULT NULL AFTER `desconto`");
            }
        }

        foreach (['produtos_os', 'itens_de_vendas'] as $table) {
            if (! $this->db->table_exists($table)) {
                continue;
            }
            if (! $this->db->field_exists('variacao_id', $table)) {
                $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `variacao_id` INT(11) NULL DEFAULT NULL");
            }
            if (! $this->db->field_exists('variacao_nome', $table)) {
                $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `variacao_nome` VARCHAR(120) NULL DEFAULT NULL");
            }
            if (! $this->db->field_exists('preco_compra', $table)) {
                $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `preco_compra` DECIMAL(10,2) NULL DEFAULT NULL");
            }
        }

        if ($this->db->table_exists('servicos') && ! $this->db->field_exists('precoCusto', 'servicos')) {
            $after = $this->db->field_exists('preco', 'servicos') ? ' AFTER `preco`' : '';
            $this->db->query("ALTER TABLE `servicos` ADD COLUMN `precoCusto` DECIMAL(10,2) NULL DEFAULT 0.00{$after}");
        }

        if ($this->db->table_exists('servicos_os') && ! $this->db->field_exists('preco_custo', 'servicos_os')) {
            $after = $this->db->field_exists('preco', 'servicos_os') ? ' AFTER `preco`' : '';
            $this->db->query("ALTER TABLE `servicos_os` ADD COLUMN `preco_custo` DECIMAL(10,2) NULL DEFAULT NULL{$after}");
        }

        self::$descontoItensCheckedByDb[$dbKey] = true;
    }

    public function get($table, $fields, $where = '', $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $this->db->select($fields . ',clientes.nomeCliente, clientes.celular as celular_cliente, clientes.telefone as telefone_cliente');
        $this->db->from($table);
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->limit($perpage, $start);
        $this->db->order_by('idOs', 'desc');
        if ($where) {
            $this->db->where($where);
        }

        $query = $this->db->get();

        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    public function getOs($table, $fields, $where = [], $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $this->ensureModeloAparelhoColumn();

        $lista_clientes = [];
        if ($where) {
            if (array_key_exists('pesquisa', $where)) {
                $this->db->select('idClientes');
                $this->db->like('nomeCliente', $where['pesquisa']);
                $this->db->or_like('documento', $where['pesquisa']);
                $this->db->limit(25);
                $clientes = $this->db->get('clientes')->result();

                foreach ($clientes as $c) {
                    array_push($lista_clientes, $c->idClientes);
                }
            }
        }

        $temVend = $this->db->table_exists('vendedores') && $this->db->field_exists('vendedores_id', 'os');
        $selectVend = $temVend ? ', vendedores.nome AS vendedor_nome' : '';
        $this->db->select($fields . ',clientes.idClientes, clientes.nomeCliente, clientes.celular as celular_cliente, clientes.telefone as telefone_cliente, usuarios.nome, garantias.*' . $selectVend);
        $this->db->from($table);
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id');
        $this->db->join('garantias', 'garantias.idGarantias = os.garantias_id', 'left');
        if ($temVend) {
            $this->db->join('vendedores', 'vendedores.id = os.vendedores_id', 'left');
        }
        $this->db->join('produtos_os', 'produtos_os.os_id = os.idOs', 'left');
        $this->db->join('servicos_os', 'servicos_os.os_id = os.idOs', 'left');

        // condicionais da pesquisa

        // condicional de status
        if (array_key_exists('status', $where) && ! empty($where['status'])) {
            $statusFocusId = ! empty($where['status_focus_id']) ? (int) $where['status_focus_id'] : 0;
            if ($statusFocusId > 0) {
                $this->db->group_start();
                $this->db->where_in('os.status', $where['status']);
                $this->db->or_where('os.idOs', $statusFocusId);
                $this->db->group_end();
            } else {
                $this->db->where_in('os.status', $where['status']);
            }
        }

        // condicional de pesquisa (cliente, documento, modelo do aparelho ou nº da O.S.)
        if (array_key_exists('pesquisa', $where)) {
            $termo = trim((string) $where['pesquisa']);
            if ($termo !== '') {
                $this->db->group_start();
                if ($lista_clientes != null) {
                    $this->db->where_in('os.clientes_id', $lista_clientes);
                    $this->db->or_like('os.modelo_aparelho', $termo);
                } else {
                    $this->db->like('os.modelo_aparelho', $termo);
                }
                if (ctype_digit($termo)) {
                    $this->db->or_where('os.idOs', (int) $termo);
                }
                $this->db->group_end();
            }
        }

        // condicional data inicial
        if (array_key_exists('de', $where)) {
            $this->db->where('dataInicial >=', $where['de']);
        }
        // condicional data final
        if (array_key_exists('ate', $where)) {
            $this->db->where('dataFinal <=', $where['ate']);
        }

        $this->db->limit($perpage, $start);
        $this->db->order_by('os.idOs', 'desc');
        $this->db->group_by('os.idOs');

        $query = $this->db->get();

        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    private function aplicarFiltrosOs($where, array $listaClientes)
    {
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id');

        if ($where) {
            if (array_key_exists('status', $where) && ! empty($where['status'])) {
                $statusFocusId = ! empty($where['status_focus_id']) ? (int) $where['status_focus_id'] : 0;
                if ($statusFocusId > 0) {
                    $this->db->group_start();
                    $this->db->where_in('os.status', $where['status']);
                    $this->db->or_where('os.idOs', $statusFocusId);
                    $this->db->group_end();
                } else {
                    $this->db->where_in('os.status', $where['status']);
                }
            }
            if (array_key_exists('pesquisa', $where)) {
                $termo = trim((string) $where['pesquisa']);
                if ($termo !== '') {
                    $this->db->group_start();
                    if ($listaClientes != null) {
                        $this->db->where_in('os.clientes_id', $listaClientes);
                        $this->db->or_like('os.modelo_aparelho', $termo);
                    } else {
                        $this->db->like('os.modelo_aparelho', $termo);
                    }
                    if (ctype_digit($termo)) {
                        $this->db->or_where('os.idOs', (int) $termo);
                    }
                    $this->db->group_end();
                }
            }
            if (array_key_exists('de', $where)) {
                $this->db->where('dataInicial >=', $where['de']);
            }
            if (array_key_exists('ate', $where)) {
                $this->db->where('dataFinal <=', $where['ate']);
            }
        }
    }

    /**
     * Retorna a posição sequencial (0-based) de uma O.S. na listagem ordenada por os.idOs DESC.
     */
    public function getFocusPosition($focusId, $where = [])
    {
        $focusId = (int) $focusId;
        if ($focusId <= 0) {
            return null;
        }

        $listaClientes = [];
        if ($where && array_key_exists('pesquisa', $where)) {
            $this->db->select('idClientes');
            $this->db->like('nomeCliente', $where['pesquisa']);
            $this->db->or_like('documento', $where['pesquisa']);
            $this->db->limit(25);
            $clientes = $this->db->get('clientes')->result();
            foreach ($clientes as $c) {
                $listaClientes[] = $c->idClientes;
            }
        }

        $this->aplicarFiltrosOs($where, $listaClientes);
        $this->db->where('os.idOs', $focusId);
        if ((int) $this->db->count_all_results() === 0) {
            return null;
        }

        $this->aplicarFiltrosOs($where, $listaClientes);
        $this->db->where('os.idOs >', $focusId);
        $rank = (int) $this->db->count_all_results();

        $this->aplicarFiltrosOs($where, $listaClientes);
        $total = (int) $this->db->count_all_results();

        return [
            'rank' => $rank,
            'total' => $total,
        ];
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

    public function getByIdCobrancas($id)
    {
        $this->db->select('os.*, clientes.*, clientes.celular as celular_cliente, garantias.refGarantia, garantias.textoGarantia, usuarios.telefone as telefone_usuario, usuarios.email as email_usuario, usuarios.nome,cobrancas.os_id,cobrancas.idCobranca,cobrancas.status');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id');
        $this->db->join('cobrancas', 'cobrancas.os_id = os.idOs');
        $this->db->join('garantias', 'garantias.idGarantias = os.garantias_id', 'left');
        $this->db->where('os.idOs', $id);
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    public function getProdutos($id = null)
    {
        $this->ensureDescontoItensColumns();

        if (! $this->db->field_exists('variacao_nome', 'produtos_os')) {
            $ci = &get_instance();
            $ci->load->model('produtos_model');
            $ci->produtos_model->ensureColumns();
        }

        $this->db->select('produtos_os.*, produtos_os.preco_compra AS item_preco_compra, produtos.*');
        $this->db->from('produtos_os');
        $this->db->join('produtos', 'produtos.idProdutos = produtos_os.produtos_id');
        $this->db->where('os_id', $id);

        $rows = $this->db->get()->result();
        foreach ($rows as $row) {
            if (! empty($row->variacao_nome)) {
                $row->descricao = $row->descricao . ' - ' . $row->variacao_nome;
            }
            if (isset($row->item_preco_compra) && $row->item_preco_compra !== null && $row->item_preco_compra !== '') {
                $row->precoCompra = $row->item_preco_compra;
            }
        }

        return $rows;
    }

    public function getServicos($id = null)
    {
        $this->ensureDescontoItensColumns();

        $this->db->select('servicos_os.*, servicos_os.preco_custo AS item_preco_custo, servicos.nome, servicos.preco as precoVenda, servicos.precoCusto');
        $this->db->from('servicos_os');
        $this->db->join('servicos', 'servicos.idServicos = servicos_os.servicos_id');
        $this->db->where('os_id', $id);

        $rows = $this->db->get()->result();
        foreach ($rows as $row) {
            if (isset($row->item_preco_custo) && $row->item_preco_custo !== null && $row->item_preco_custo !== '') {
                $row->precoCusto = $row->item_preco_custo;
            }
        }

        return $rows;
    }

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

    public function countFiltered($where = [])
    {
        $listaClientes = [];
        if ($where && array_key_exists('pesquisa', $where)) {
            $termo = trim((string) $where['pesquisa']);
            if ($termo !== '') {
                $this->db->select('idClientes');
                $this->db->like('nomeCliente', $termo);
                $this->db->or_like('documento', $termo);
                $this->db->limit(25);
                $clientes = $this->db->get('clientes')->result();
                foreach ($clientes as $c) {
                    $listaClientes[] = $c->idClientes;
                }
            }
        }

        $this->aplicarFiltrosOs($where, $listaClientes);

        return (int) $this->db->count_all_results();
    }

    public function autoCompleteProduto($q)
    {
        $ci = &get_instance();
        $ci->load->model('produtos_model');
        $row_set = $ci->produtos_model->buscarParaAutocomplete($q, false);
        if (! empty($row_set)) {
            echo json_encode($row_set);
        }
    }

    public function autoCompleteProdutoSaida($q)
    {
        $ci = &get_instance();
        $ci->load->model('produtos_model');
        $row_set = $ci->produtos_model->buscarParaAutocomplete($q, true);
        if (! empty($row_set)) {
            echo json_encode($row_set);
        }
    }

    public function autoCompleteCliente($q)
    {
        $this->db->select('*');
        $this->db->limit(25);
        $this->db->like('nomeCliente', $q);
        $this->db->or_like('telefone', $q);
        $this->db->or_like('celular', $q);
        $this->db->or_like('documento', $q);
        $query = $this->db->get('clientes');
        if ($query->num_rows() > 0) {
            foreach ($query->result_array() as $row) {
                $row_set[] = ['label' => $row['nomeCliente'] . ' | Telefone: ' . $row['telefone'] . ' | Celular: ' . $row['celular'] . ' | Documento: ' . $row['documento'], 'id' => $row['idClientes']];
            }
            echo json_encode($row_set);
        }
    }

    public function autoCompleteUsuario($q)
    {
        $this->db->select('*');
        $this->db->limit(25);
        $this->db->like('nome', $q);
        $this->db->where('situacao', 1);
        $query = $this->db->get('usuarios');
        if ($query->num_rows() > 0) {
            foreach ($query->result_array() as $row) {
                $row_set[] = ['label' => $row['nome'] . ' | Telefone: ' . $row['telefone'], 'id' => $row['idUsuarios']];
            }
            echo json_encode($row_set);
        }
    }

    public function autoCompleteTermoGarantia($q)
    {
        $this->db->select('*');
        $this->db->limit(25);
        $this->db->like('LOWER(refGarantia)', $q);
        $query = $this->db->get('garantias');
        if ($query->num_rows() > 0) {
            foreach ($query->result_array() as $row) {
                $row_set[] = ['label' => $row['refGarantia'], 'id' => $row['idGarantias']];
            }
            echo json_encode($row_set);
        }
    }

    public function autoCompleteServico($q)
    {
        $row_set = [];
        $q = trim((string) $q);
        $this->db->select('*');
        $this->db->limit(25);
        if ($q !== '') {
            $this->db->group_start();
            $this->db->like('nome', $q);
            $this->db->or_like('descricao', $q);
            $this->db->group_end();
        }
        $query = $this->db->get('servicos');
        if ($query && $query->num_rows() > 0) {
            foreach ($query->result_array() as $row) {
                $nome = html_entity_decode((string) $row['nome'], ENT_QUOTES, 'UTF-8');
                $row_set[] = [
                    'label' => $nome . ' | Preço: R$ ' . number_format((float) $row['preco'], 2, '.', ''),
                    'value' => $nome,
                    'id' => $row['idServicos'],
                    'preco' => $row['preco'],
                ];
            }
        }
        if (! headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($row_set, JSON_UNESCAPED_UNICODE);
    }

    public function anexar($os, $anexo, $url, $thumb, $path)
    {
        $this->db->set('anexo', $anexo);
        $this->db->set('url', $url);
        $this->db->set('thumb', $thumb);
        $this->db->set('path', $path);
        $this->db->set('os_id', $os);

        return $this->db->insert('anexos');
    }

    public function getAnexos($os)
    {
        $this->db->where('os_id', $os);

        return $this->db->get('anexos')->result();
    }

    public function getAnotacoes($os)
    {
        $this->db->where('os_id', $os);
        $this->db->order_by('idAnotacoes', 'desc');

        return $this->db->get('anotacoes_os')->result();
    }

    public function getCobrancas($id = null)
    {
        $this->db->select('cobrancas.*');
        $this->db->from('cobrancas');
        $this->db->where('os_id', $id);

        return $this->db->get()->result();
    }

    public function criarTextoWhats($textoBase, $troca)
    {
        $procura = ['{CLIENTE_NOME}', '{NUMERO_OS}', '{STATUS_OS}', '{VALOR_OS}', '{DESCRI_PRODUTOS}', '{EMITENTE}', '{TELEFONE_EMITENTE}', '{OBS_OS}', '{DEFEITO_OS}', '{LAUDO_OS}', '{DATA_FINAL}', '{DATA_INICIAL}', '{DATA_GARANTIA}'];
        $textoBase = str_replace($procura, $troca, $textoBase);
        $textoBase = strip_tags($textoBase);
        $textoBase = htmlentities(urlencode($textoBase));

        return $textoBase;
    }

    public function valorTotalOS($id = null)
    {
        $totalServico = 0;
        $totalProdutos = 0;
        $valorDesconto = 0;
        if ($servicos = $this->getServicos($id)) {
            foreach ($servicos as $s) {
                $totalServico = $totalServico + item_valor_liquido($s);
            }
        }
        if ($produtos = $this->getProdutos($id)) {
            foreach ($produtos as $p) {
                $totalProdutos = $totalProdutos + item_valor_liquido($p);
            }
        }
        if ($valorDescontoBD = $this->getById($id)) {
            $valorDesconto = $valorDescontoBD->valor_desconto;
        }

        return ['totalServico' => $totalServico, 'totalProdutos' => $totalProdutos, 'valor_desconto' => $valorDesconto];
    }

    public function valorTotalCustoOS($id = null)
    {
        $totalCustoServico = 0;
        $totalCustoProdutos = 0;
        if ($servicos = $this->getServicos($id)) {
            foreach ($servicos as $s) {
                $custo = isset($s->precoCusto) ? $s->precoCusto : 0;
                $totalCustoServico += ($custo * ($s->quantidade ?: 1));
            }
        }
        if ($produtos = $this->getProdutos($id)) {
            foreach ($produtos as $p) {
                $custo = isset($p->precoCompra) ? $p->precoCompra : 0;
                $totalCustoProdutos += ($custo * ($p->quantidade ?: 1));
            }
        }

        return ['totalCustoServico' => $totalCustoServico, 'totalCustoProdutos' => $totalCustoProdutos];
    }

    public function getItensCancelados($idOs)
    {
        $ci = &get_instance();
        $ci->load->model('cliente_saldo_model');

        return $ci->cliente_saldo_model->getItensCanceladosPorOs($idOs);
    }

    public function isEditable($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            return false;
        }
        if ($os = $this->getById($id)) {
            $osT = (int) ($os->faturado == 1);
            if ($osT) {
                return $this->data['configuration']['control_editos'] == '1';
            }
        }

        return true;
    }

    private function buildPixPayload($id, $pixKey, $emitente, ?float $customAmount = null)
    {
        if (empty($id) || empty($pixKey) || empty($emitente)) {
            return null;
        }

        if ($customAmount !== null && $customAmount > 0) {
            $amount = round($customAmount, 2);
        } else {
            $result = $this->valorTotalOS($id);
            $amount = $result['valor_desconto'] != 0
                ? round(floatval($result['valor_desconto']), 2)
                : round(floatval($result['totalServico'] + $result['totalProdutos']), 2);
        }

        if ($amount <= 0) {
            return null;
        }

        $keyType = function_exists('getPixKeyType') ? getPixKeyType($pixKey) : null;
        if (! $keyType) {
            return null;
        }

        $merchantName = trim((string) ($emitente->nome ?? 'Loja')) ?: 'Loja';
        $merchantCity = trim((string) ($emitente->cidade ?? 'Brasil')) ?: 'Brasil';

        try {
            return (new StaticPayload())
                ->setAmount($amount)
                ->setTid((string) $id)
                ->setDescription(sprintf('%s OS %s', substr($merchantName, 0, 18), $id), true)
                ->setPixKey($keyType, $pixKey)
                ->setMerchantName($merchantName)
                ->setMerchantCity($merchantCity);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getQrCode($id, $pixKey, $emitente, ?float $customAmount = null)
    {
        $pix = $this->buildPixPayload($id, $pixKey, $emitente, $customAmount);

        return $pix ? $pix->getQRCode() : null;
    }

    public function getPixCode($id, $pixKey, $emitente, ?float $customAmount = null)
    {
        $pix = $this->buildPixPayload($id, $pixKey, $emitente, $customAmount);

        return $pix ? $pix->getPixCode() : null;
    }

    public function gerarTokenPublico($osId): string
    {
        $ci = &get_instance();
        $secret = (string) ($ci->config->item('encryption_key') ?: ($_ENV['APP_ENCRYPTION_KEY'] ?? 'mapos-pedido-secret'));
        $payload = 'os_publica|' . (int) $osId;

        return substr(hash_hmac('sha256', $payload, $secret), 0, 16);
    }

    public function validarTokenPublico($os, string $token): bool
    {
        if (! $os || empty($os->idOs)) {
            return false;
        }
        $token = trim($token);
        if ($token === '') {
            return false;
        }

        return hash_equals($this->gerarTokenPublico((int) $os->idOs), $token);
    }

    public function getUrlPublicaOs($osId): string
    {
        return multilojas_anexar_param_publico(site_url('pedido/os/' . (int) $osId . '/' . $this->gerarTokenPublico((int) $osId)));
    }

    public function getWhatsappLinkPublicoOs($osId, $celular = '', $telefone = ''): string
    {
        $osId = (int) $osId;
        $urlPublica = $this->getUrlPublicaOs($osId);
        $mensagem = "Olá! Segue o link da sua Ordem de Serviço #" . $osId . " para conferência:\n" . $urlPublica;

        $digits = preg_replace('/\D/', '', (string) (trim((string) $celular) !== '' ? $celular : $telefone));
        if (strlen($digits) >= 10 && strlen($digits) <= 11) {
            $digits = '55' . $digits;
        }

        $query = [];
        if (strlen($digits) >= 12) {
            $query['phone'] = $digits;
        }
        $query['text'] = $mensagem;

        return 'https://api.whatsapp.com/send?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private function limparTextoPublico($valor): string
    {
        $txt = html_entity_decode((string) $valor, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $txt = preg_replace('/<\s*br\s*\/?>/i', "\n", $txt);
        $txt = preg_replace('/<\/\s*(p|div|li|tr|h[1-6])\s*>/i', "\n", $txt);
        $txt = strip_tags($txt);
        $txt = html_entity_decode($txt, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $txt = preg_replace("/[ \t]+\n/", "\n", $txt);
        $txt = preg_replace("/\n{3,}/", "\n\n", $txt);

        return trim($txt);
    }

    public function getResumoPublicoOs($id, $pixKey = '', $emitente = null): ?array
    {
        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }

        $os = $this->getById($id);
        if (! $os) {
            return null;
        }

        $ci = &get_instance();
        $ci->load->helper('general');
        $ci->load->model('vendas_model');

        $rawProdutos = $this->getProdutos($id) ?: [];
        $rawServicos = $this->getServicos($id) ?: [];

        $produtos = [];
        $servicos = [];
        $itens = [];
        $subtotalProdutos = 0.0;
        $subtotalServicos = 0.0;
        $subtotalBruto = 0.0;
        $descontoItens = 0.0;
        $subtotalPosItens = 0.0;

        foreach ($rawProdutos as $p) {
            $precoUnit = (float) ($p->preco ?: ($p->precoVenda ?? 0));
            $qtd = (float) ($p->quantidade ?: 1);
            $brutoItem = item_valor_bruto($p);
            $liquidoItem = item_valor_liquido($p);
            $descItemReal = round(max(0.0, $brutoItem - $liquidoItem), 2);
            $descItemTexto = item_desconto_texto($p);

            $subtotalBruto += $brutoItem;
            $descontoItens += $descItemReal;
            $subtotalPosItens += $liquidoItem;
            $subtotalProdutos += $liquidoItem;

            $row = [
                'tipo' => 'Produto',
                'descricao' => $this->limparTextoPublico($p->descricao ?? 'Produto'),
                'codbar' => $this->limparTextoPublico($p->codDeBarra ?? ''),
                'quantidade' => $qtd,
                'preco_unitario' => round($precoUnit, 2),
                'valor_bruto' => round($brutoItem, 2),
                'valor_liquido' => round($liquidoItem, 2),
                'desconto_real' => $descItemReal,
                'desconto_texto' => $descItemTexto,
            ];
            $produtos[] = $row;
            $itens[] = $row;
        }

        foreach ($rawServicos as $s) {
            $precoUnit = (float) ($s->preco ?: ($s->precoVenda ?? 0));
            $qtd = (float) ($s->quantidade ?: 1);
            $brutoItem = item_valor_bruto($s);
            $liquidoItem = item_valor_liquido($s);
            $descItemReal = round(max(0.0, $brutoItem - $liquidoItem), 2);
            $descItemTexto = item_desconto_texto($s);

            $subtotalBruto += $brutoItem;
            $descontoItens += $descItemReal;
            $subtotalPosItens += $liquidoItem;
            $subtotalServicos += $liquidoItem;

            $row = [
                'tipo' => 'Serviço',
                'descricao' => $this->limparTextoPublico($s->nome ?? 'Serviço'),
                'codbar' => '',
                'quantidade' => $qtd,
                'preco_unitario' => round($precoUnit, 2),
                'valor_bruto' => round($brutoItem, 2),
                'valor_liquido' => round($liquidoItem, 2),
                'desconto_real' => $descItemReal,
                'desconto_texto' => $descItemTexto,
            ];
            $servicos[] = $row;
            $itens[] = $row;
        }

        $subtotalProdutos = round($subtotalProdutos, 2);
        $subtotalServicos = round($subtotalServicos, 2);
        $subtotalBruto = round($subtotalBruto, 2);
        $descontoItens = round($descontoItens, 2);
        $subtotalPosItens = round($subtotalPosItens, 2);

        $valorDescontoCol = round((float) ($os->valor_desconto ?? 0), 2);
        $totalFinal = ($subtotalPosItens > 0 && $valorDescontoCol > 0) ? $valorDescontoCol : $subtotalPosItens;
        $descontoGeral = $totalFinal < $subtotalPosItens ? round($subtotalPosItens - $totalFinal, 2) : 0.0;
        $acrescimoGeral = $totalFinal > $subtotalPosItens ? round($totalFinal - $subtotalPosItens, 2) : 0.0;
        $totalDescontos = round($descontoItens + $descontoGeral, 2);

        $lancRows = [];
        if ($this->db->field_exists('os_id', 'lancamentos')) {
            $lancRows = $this->db->select('valor, desconto, valor_desconto, baixado, forma_pgto, data_vencimento')
                ->from('lancamentos')
                ->where('os_id', $id)
                ->where('tipo', 'receita')
                ->get()
                ->result();
        }
        if (empty($lancRows) && ! empty($os->lancamento)) {
            $lancRows = $this->db->select('valor, desconto, valor_desconto, baixado, forma_pgto, data_vencimento')
                ->from('lancamentos')
                ->where('idLancamentos', (int) $os->lancamento)
                ->where('tipo', 'receita')
                ->get()
                ->result();
        }

        $valorPago = 0.0;
        $valorPendente = 0.0;
        $formasPagamento = [];
        foreach ($lancRows as $l) {
            $liqLanc = round((float) (($l->valor_desconto > 0 || (float) $l->desconto > 0) ? $l->valor_desconto : $l->valor), 2);
            if ((int) $l->baixado === 1) {
                $valorPago += $liqLanc;
            } else {
                $valorPendente += $liqLanc;
            }
            $forma = trim((string) ($l->forma_pgto ?? ''));
            if ($forma !== '' && ! in_array($forma, $formasPagamento, true)) {
                $formasPagamento[] = $forma;
            }
        }
        $valorPago = round($valorPago, 2);
        $valorPendente = round($valorPendente, 2);

        $statusRaw = trim((string) ($os->status ?? 'Aberto'));
        $isCancelado = strcasecmp($statusRaw, 'Cancelado') === 0;
        $faturadoFlag = (int) ($os->faturado ?? 0) === 1;

        if (! $faturadoFlag) {
            $valorPago = 0.0;
            $valorPendente = $isCancelado ? 0.0 : $totalFinal;
            $isPago = false;
        } else {
            $isPago = ! $isCancelado && $valorPendente <= 0.009 && ($valorPago > 0 || empty($lancRows));
            if ($isPago) {
                $valorPendente = 0.0;
                if ($valorPago <= 0) {
                    $valorPago = $totalFinal;
                }
            }
        }

        $valorPix = 0.0;
        if (! $isCancelado) {
            $valorPix = (! $isPago && $valorPendente > 0) ? $valorPendente : $totalFinal;
        }

        $pixKeyClean = trim((string) $pixKey);
        $pixCopiaCola = null;
        $pixQr = null;
        if ($pixKeyClean !== '' && $valorPix > 0 && $emitente) {
            $pixCopiaCola = $this->getPixCode($id, $pixKeyClean, $emitente, $valorPix);
            $pixQr = $this->getQrCode($id, $pixKeyClean, $emitente, $valorPix);
        }

        $nomeCliente = $this->limparTextoPublico($os->nomeCliente ?? 'Cliente') ?: 'Cliente';
        $zapRaw = ! empty($os->celular_cliente) ? $os->celular_cliente : ($os->telefone_cliente ?? '');
        $zapClienteRaw = preg_replace('/\D/', '', (string) $zapRaw);
        if (strlen($zapClienteRaw) >= 12 && substr($zapClienteRaw, 0, 2) === '55') {
            $zapClienteRaw = substr($zapClienteRaw, 2);
        }

        $urlPublica = $this->getUrlPublicaOs($id);
        $linhas = [
            'Olá! Segue o link da sua Ordem de Serviço #' . $id . ' para conferência:',
            $urlPublica,
        ];

        $garantiaTexto = $this->limparTextoPublico($os->refGarantia ?? '');
        if ($garantiaTexto === '' && ! empty($os->garantia)) {
            $garantiaTexto = $this->limparTextoPublico($os->garantia . ' dias');
        }

        return [
            'tipo_documento' => 'os',
            'numero_documento' => $id,
            'os_id' => $id,
            'clientes_id' => (int) ($os->clientes_id ?? 0),
            'cliente' => $nomeCliente,
            'telefone' => $zapClienteRaw,
            'data_venda' => ! empty($os->dataInicial) ? date('d/m/Y', strtotime((string) $os->dataInicial)) : date('d/m/Y'),
            'data_inicial' => ! empty($os->dataInicial) ? date('d/m/Y', strtotime((string) $os->dataInicial)) : date('d/m/Y'),
            'data_final' => ! empty($os->dataFinal) ? date('d/m/Y', strtotime((string) $os->dataFinal)) : '',
            'tecnico' => $this->limparTextoPublico($os->nome ?? ''),
            'status' => $statusRaw,
            'faturado' => $faturadoFlag,
            'is_pago' => $isPago,
            'is_cancelado' => $isCancelado,
            'garantia' => $garantiaTexto,
            'modelo_aparelho' => $this->limparTextoPublico($os->modelo_aparelho ?? ''),
            'descricao_produto' => $this->limparTextoPublico($os->descricaoProduto ?? ''),
            'defeito' => $this->limparTextoPublico($os->defeito ?? ''),
            'laudo_tecnico' => $this->limparTextoPublico($os->laudoTecnico ?? ''),
            'observacoes_cliente' => $this->limparTextoPublico($os->observacoes ?? ''),
            'produtos' => $produtos,
            'servicos' => $servicos,
            'itens' => $itens,
            'subtotal_produtos' => $subtotalProdutos,
            'subtotal_servicos' => $subtotalServicos,
            'subtotal_bruto' => $subtotalBruto,
            'desconto_itens' => $descontoItens,
            'desconto_geral' => $descontoGeral,
            'acrescimo_geral' => $acrescimoGeral,
            'total_descontos' => $totalDescontos,
            'total_final' => round($totalFinal, 2),
            'valor_pago' => $valorPago,
            'valor_pendente' => $valorPendente,
            'formas_pagamento' => $formasPagamento,
            'pix_disponivel' => ! empty($pixCopiaCola) || ($pixKeyClean !== '' && ! $isCancelado && $valorPix > 0),
            'pix_valor' => round($valorPix, 2),
            'pix_chave_raw' => $pixKeyClean,
            'pix_chave_formatada' => $ci->vendas_model->formatarChavePix($pixKeyClean),
            'pix_copia_cola' => (string) ($pixCopiaCola ?? ''),
            'pix_qr' => $pixQr,
            'url_publica' => $urlPublica,
            'mensagem_whatsapp' => implode("\n", $linhas),
            'itens_cancelados' => array_map(function ($ic) {
                return [
                    'produto' => $this->limparTextoPublico($ic->produto_descricao . (! empty($ic->variacao_nome) ? ' - ' . $ic->variacao_nome : '')),
                    'quantidade' => (float) $ic->quantidade,
                    'valor_total' => round((float) $ic->valor_total, 2),
                    'motivo' => (string) $ic->motivo,
                    'destino_financeiro' => (string) $ic->destino_financeiro,
                    'criado_em' => ! empty($ic->criado_em) ? date('d/m/Y H:i', strtotime((string) $ic->criado_em)) : '',
                ];
            }, $this->getItensCancelados($id)),
        ];
    }

    public function ensureHistoricoTable()
    {
        if (self::$historicoTableChecked) {
            return;
        }
        self::$historicoTableChecked = true;

        /** @var mixed $db */
        $db = $this->db;
        if (! $db->table_exists('os_historico')) {
            $db->query(
                "CREATE TABLE IF NOT EXISTS `os_historico` (
                    `idHistorico` INT(11) NOT NULL AUTO_INCREMENT,
                    `os_id` INT(11) NOT NULL,
                    `status_anterior` VARCHAR(60) NULL DEFAULT NULL,
                    `status_novo` VARCHAR(60) NOT NULL,
                    `usuarios_id` INT(11) NULL DEFAULT NULL,
                    `data_hora` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`idHistorico`),
                    KEY `idx_os_historico_os` (`os_id`, `data_hora`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }
    }

    public function registrarHistoricoStatus($osId, $statusAnterior, $statusNovo, $usuarioId = null)
    {
        $osId = (int) $osId;
        $statusNovo = trim((string) $statusNovo);
        $statusAnteriorNorm = $statusAnterior !== null ? trim((string) $statusAnterior) : null;

        if ($osId <= 0 || $statusNovo === '') {
            return false;
        }
        if ($statusAnteriorNorm !== null && $statusAnteriorNorm === $statusNovo) {
            return false;
        }

        $this->ensureHistoricoTable();

        $uid = $usuarioId !== null ? (int) $usuarioId : (int) $this->session->userdata('id_admin');
        /** @var mixed $db */
        $db = $this->db;

        return (bool) $db->insert('os_historico', [
            'os_id' => $osId,
            'status_anterior' => $statusAnteriorNorm !== '' ? $statusAnteriorNorm : null,
            'status_novo' => $statusNovo,
            'usuarios_id' => $uid > 0 ? $uid : null,
            'data_hora' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getHistoricoStatus($osId)
    {
        $osId = (int) $osId;
        if ($osId <= 0) {
            return [];
        }

        $this->ensureHistoricoTable();

        /** @var mixed $db */
        $db = $this->db;

        return $db->select('os_historico.*, usuarios.nome AS usuario_nome')
            ->from('os_historico')
            ->join('usuarios', 'usuarios.idUsuarios = os_historico.usuarios_id', 'left')
            ->where('os_historico.os_id', $osId)
            ->order_by('os_historico.idHistorico', 'DESC')
            ->get()
            ->result();
    }
}
