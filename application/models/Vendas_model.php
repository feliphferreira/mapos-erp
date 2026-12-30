<?php

use Piggly\Pix\StaticPayload;

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Vendas_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function ensureDescontoItensColumns()
    {
        $ci = &get_instance();
        $ci->load->model('os_model');
        $ci->os_model->ensureDescontoItensColumns();
    }

    public function get($table, $fields, $where = [], $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $lista_clientes = [];
        $pesquisaTrim = ($where && array_key_exists('pesquisa', $where)) ? trim((string) $where['pesquisa']) : '';
        if ($pesquisaTrim !== '') {
            $this->db->select('idClientes');
            $this->db->like('nomeCliente', $pesquisaTrim);
            $this->db->limit(25);
            $clientes = $this->db->get('clientes')->result();

            foreach ($clientes as $c) {
                array_push($lista_clientes, $c->idClientes);
            }
        }
        $temVend = $this->db->table_exists('vendedores') && $this->db->field_exists('vendedores_id', 'vendas');
        $selectVend = $temVend ? ', vendedores.nome AS vendedor_nome' : '';
        $this->db->select($fields . ', clientes.nomeCliente, clientes.idClientes, clientes.celular as celular_cliente, clientes.telefone as telefone_cliente' . $selectVend);
        $this->db->from($table);
        $this->db->limit($perpage, $start);
        $this->db->join('clientes', 'clientes.idClientes = ' . $table . '.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = ' . $table . '.usuarios_id');
        if ($temVend) {
            $this->db->join('vendedores', 'vendedores.id = ' . $table . '.vendedores_id', 'left');
        }
        $this->db->order_by('idVendas', 'desc');
        
        // condicionais da pesquisa
        if ($where) {
            // condicional de status
            if (array_key_exists('status', $where) && ! empty($where['status'])) {
                $statusFocusId = ! empty($where['status_focus_id']) ? (int) $where['status_focus_id'] : 0;
                if ($statusFocusId > 0) {
                    $this->db->group_start();
                    $this->db->where_in('vendas.status', $where['status']);
                    $this->db->or_where('vendas.idVendas', $statusFocusId);
                    $this->db->group_end();
                } else {
                    $this->db->where_in('vendas.status', $where['status']);
                }
            }

            // condicional de clientes ou nº da venda
            if ($pesquisaTrim !== '') {
                $isNum = ctype_digit($pesquisaTrim);
                if (! empty($lista_clientes) && $isNum) {
                    $this->db->group_start()
                        ->where('vendas.idVendas', (int) $pesquisaTrim)
                        ->or_where_in('vendas.clientes_id', $lista_clientes)
                        ->group_end();
                } elseif (! empty($lista_clientes)) {
                    $this->db->where_in('vendas.clientes_id', $lista_clientes);
                } elseif ($isNum) {
                    $this->db->where('vendas.idVendas', (int) $pesquisaTrim);
                } else {
                    $this->db->where('1 = 0', null, false);
                }
            }

            // condicional data Venda
            if (array_key_exists('de', $where)) {
                $this->db->where('vendas.dataVenda >=', $where['de']);
            }
            // condicional data final
            if (array_key_exists('ate', $where)) {
                $this->db->where('vendas.dataVenda <=', $where['ate']);
            }
        }
        $query = $this->db->get();

        $result = !$one ? $query->result() : $query->row();

        return $result;
    }

    private function aplicarFiltrosVendas($where, array $listaClientes)
    {
        $this->db->from('vendas');
        $this->db->join('clientes', 'clientes.idClientes = vendas.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = vendas.usuarios_id');

        if ($where) {
            if (array_key_exists('status', $where) && ! empty($where['status'])) {
                $statusFocusId = ! empty($where['status_focus_id']) ? (int) $where['status_focus_id'] : 0;
                if ($statusFocusId > 0) {
                    $this->db->group_start();
                    $this->db->where_in('vendas.status', $where['status']);
                    $this->db->or_where('vendas.idVendas', $statusFocusId);
                    $this->db->group_end();
                } else {
                    $this->db->where_in('vendas.status', $where['status']);
                }
            }
            $pesq = array_key_exists('pesquisa', $where) ? trim((string) $where['pesquisa']) : '';
            if ($pesq !== '') {
                $isNum = ctype_digit($pesq);
                if (! empty($listaClientes) && $isNum) {
                    $this->db->group_start()
                        ->where('vendas.idVendas', (int) $pesq)
                        ->or_where_in('vendas.clientes_id', $listaClientes)
                        ->group_end();
                } elseif (! empty($listaClientes)) {
                    $this->db->where_in('vendas.clientes_id', $listaClientes);
                } elseif ($isNum) {
                    $this->db->where('vendas.idVendas', (int) $pesq);
                } else {
                    $this->db->where('1 = 0', null, false);
                }
            }
            if (array_key_exists('de', $where)) {
                $this->db->where('vendas.dataVenda >=', $where['de']);
            }
            if (array_key_exists('ate', $where)) {
                $this->db->where('vendas.dataVenda <=', $where['ate']);
            }
        }
    }

    /**
     * Retorna a posição sequencial (0-based) de uma venda na listagem ordenada por idVendas DESC.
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
            $this->db->limit(25);
            $clientes = $this->db->get('clientes')->result();
            foreach ($clientes as $c) {
                $listaClientes[] = $c->idClientes;
            }
        }

        $this->aplicarFiltrosVendas($where, $listaClientes);
        $this->db->where('vendas.idVendas', $focusId);
        if ((int) $this->db->count_all_results() === 0) {
            return null;
        }

        $this->aplicarFiltrosVendas($where, $listaClientes);
        $this->db->where('vendas.idVendas >', $focusId);
        $rank = (int) $this->db->count_all_results();

        $this->aplicarFiltrosVendas($where, $listaClientes);
        $total = (int) $this->db->count_all_results();

        return [
            'rank' => $rank,
            'total' => $total,
        ];
    }

    public function getVendas($table, $fields, $where = [], $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $lista_clientes = [];
        if ($where) {
            if (array_key_exists('pesquisa', $where)) {
                $this->db->select('idClientes');
                $this->db->like('nomeCliente', $where['pesquisa']);
                $this->db->limit(25);
                $clientes = $this->db->get('clientes')->result();

                foreach ($clientes as $c) {
                    array_push($lista_clientes, $c->idClientes);
                }
            }
        }

        $this->db->select($fields . ',clientes.idClientes, clientes.nomeCliente, clientes.celular as celular_cliente, usuarios.nome, garantias.*');
        $this->db->from($table);
        $this->db->join('clientes', 'clientes.idClientes = vendas.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = vendas.usuarios_id');
        $this->db->join('garantias', 'garantias.idGarantias = vendas.garantias_id', 'left');
        $this->db->join('produtos_vendas', 'produtos_vendas.vendas_id = vendas.idVendas', 'left');
        $this->db->join('servicos_vendas', 'servicos_vendas.vendas_id = vendas.idVendas', 'left');

        // condicionais da pesquisa

        // condicional de status
        if (array_key_exists('status', $where)) {
            $this->db->where_in('status', $where['status']);
        }

        // condicional de clientes
        if (array_key_exists('pesquisa', $where)) {
            if ($lista_clientes != null) {
                $this->db->where_in('vendas.clientes_id', $lista_clientes);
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
        $this->db->order_by('vendas.idVendas', 'desc');
        $this->db->group_by('vendas.idVendas');

        $query = $this->db->get();

        $result = !$one ? $query->result() : $query->row();

        return $result;
    }

    public function getById($id)
    {
        $this->db->select('vendas.*, clientes.*, clientes.contato as contato_cliente, clientes.email as emailCliente, lancamentos.data_vencimento, usuarios.telefone as telefone_usuario, usuarios.email as email_usuario, usuarios.nome as nome');
        $this->db->from('vendas');
        $this->db->join('clientes', 'clientes.idClientes = vendas.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = vendas.usuarios_id');
        $this->db->join('lancamentos', "vendas.idVendas = lancamentos.vendas_id AND lancamentos.tipo = 'receita'", 'LEFT');
        $this->db->where('vendas.idVendas', $id);
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    public function isEditable($id = null)
    {
        if ($vendas = $this->getById($id)) {
            if ($vendas->faturado) {
                return $this->data['configuration']['control_edit_vendas'] == '1';
            }
        }

        return true;
    }

    public function getByIdCobrancas($id)
    {
        $this->db->select('vendas.*, clientes.*, clientes.email as emailCliente, lancamentos.data_vencimento, usuarios.telefone as telefone_usuario, usuarios.email as email_usuario, usuarios.nome, usuarios.nome, cobrancas.vendas_id,cobrancas.idCobranca,cobrancas.status');
        $this->db->from('vendas');
        $this->db->join('clientes', 'clientes.idClientes = vendas.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = vendas.usuarios_id');
        $this->db->join('cobrancas', 'cobrancas.vendas_id = vendas.idVendas');
        $this->db->join('lancamentos', "vendas.idVendas = lancamentos.vendas_id AND lancamentos.tipo = 'receita'", 'LEFT');
        $this->db->where('vendas.idVendas', $id);
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    public function getProdutos($id = null)
    {
        $this->ensureDescontoItensColumns();

        if (! $this->db->field_exists('variacao_nome', 'itens_de_vendas')) {
            $ci = &get_instance();
            $ci->load->model('produtos_model');
            $ci->produtos_model->ensureColumns();
        }

        $this->db->select('itens_de_vendas.*, itens_de_vendas.preco_compra AS item_preco_compra, produtos.*');
        $this->db->from('itens_de_vendas');
        $this->db->join('produtos', 'produtos.idProdutos = itens_de_vendas.produtos_id');
        $this->db->where('vendas_id', $id);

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

    public function getCobrancas($id = null)
    {
        $this->db->select('cobrancas.*');
        $this->db->from('cobrancas');
        $this->db->where('vendas_id', $id);

        return $this->db->get()->result();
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
        $pesq = ($where && array_key_exists('pesquisa', $where)) ? trim((string) $where['pesquisa']) : '';
        if ($pesq !== '') {
            $this->db->select('idClientes');
            $this->db->like('nomeCliente', $pesq);
            $this->db->limit(25);
            $clientes = $this->db->get('clientes')->result();
            foreach ($clientes as $c) {
                $listaClientes[] = $c->idClientes;
            }
        }

        $this->aplicarFiltrosVendas($where, $listaClientes);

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
                $row_set[] = [
                    'label' => $row['nomeCliente'] . ' | Telefone: ' . $row['telefone'] . ' | Celular: ' . $row['celular'] . ' | Documento: ' . $row['documento'],
                    'value' => $row['nomeCliente'],
                    'id' => $row['idClientes'],
                ];
            }
            echo json_encode($row_set);
        } else {
            echo json_encode([]);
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

    private function buildPixPayload($id, $pixKey, $emitente, ?float $customAmount = null)
    {
        $pixKey = trim((string) $pixKey);
        if (empty($id) || $pixKey === '' || empty($emitente)) {
            return null;
        }

        $produtos = $this->getProdutos($id);
        $valorDesconto = $this->getById($id);
        $totalProdutos = array_reduce(
            $produtos,
            function ($carry, $produto) {
                return $carry + item_valor_liquido($produto);
            },
            0
        );
        if ($customAmount !== null && $customAmount > 0) {
            $amount = round($customAmount, 2);
        } else {
            $amount = ($valorDesconto && (float) $valorDesconto->valor_desconto != 0)
                ? round(floatval($valorDesconto->valor_desconto), 2)
                : round(floatval($totalProdutos), 2);
        }

        if ($amount <= 0) {
            return null;
        }

        $keyType = getPixKeyType($pixKey);
        if (! $keyType) {
            return null;
        }

        $merchantName = trim((string) ($emitente->nome ?? 'Loja')) ?: 'Loja';
        $merchantCity = trim((string) ($emitente->cidade ?? 'Brasil')) ?: 'Brasil';

        try {
            return (new StaticPayload())
                ->setAmount($amount)
                ->setTid((string) $id)
                ->setDescription(sprintf('%s Venda %s', substr($merchantName, 0, 18), $id), true)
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

    public function gerarTokenPublico($vendaId, $clientesId = 0): string
    {
        $ci = &get_instance();
        $secret = (string) ($ci->config->item('encryption_key') ?: ($_ENV['APP_ENCRYPTION_KEY'] ?? 'mapos-pedido-secret'));
        $payload = 'venda_publica|' . (int) $vendaId;

        return substr(hash_hmac('sha256', $payload, $secret), 0, 16);
    }

    public function validarTokenPublico($venda, string $token): bool
    {
        if (! $venda || empty($venda->idVendas)) {
            return false;
        }
        $token = trim($token);
        if ($token === '') {
            return false;
        }
        $id = (int) $venda->idVendas;
        $esperadoNovo = $this->gerarTokenPublico($id);
        if (hash_equals($esperadoNovo, $token)) {
            return true;
        }

        $ci = &get_instance();
        $secret = (string) ($ci->config->item('encryption_key') ?: ($_ENV['APP_ENCRYPTION_KEY'] ?? 'mapos-pedido-secret'));
        $legado = substr(hash_hmac('sha256', 'venda_publica|' . $id . '|' . (int) ($venda->clientes_id ?? 0), $secret), 0, 16);

        return hash_equals($legado, $token);
    }

    public function getUrlPublicaVenda($vendaId, $clientesId = 0): string
    {
        return multilojas_anexar_param_publico(site_url('pedido/v/' . (int) $vendaId . '/' . $this->gerarTokenPublico((int) $vendaId)));
    }

    public function getWhatsappLinkPublicoVenda($vendaId, $celular = '', $telefone = ''): string
    {
        $urlPublica = $this->getUrlPublicaVenda((int) $vendaId);
        $mensagem = "Olá! Segue o link do seu pedido para conferência:\n" . $urlPublica;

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

    public function formatarChavePix($chave): string
    {
        $chave = trim((string) $chave);
        if ($chave === '') {
            return '';
        }
        $digits = preg_replace('/\D/', '', $chave);
        if ($digits === $chave && strlen($digits) === 11) {
            // CPF ou celular
            $sum = 0;
            for ($t = 9; $t < 11; $t++) {
                $d = 0;
                for ($c = 0; $c < $t; $c++) {
                    $d += (int) $digits[$c] * (($t + 1) - $c);
                }
                $d = ((10 * $d) % 11) % 10;
                if ((int) $digits[$c] !== $d) {
                    $sum = -1;
                    break;
                }
            }
            if ($sum === 0 && ! preg_match('/^(\d)\1{10}$/', $digits)) {
                return substr($digits, 0, 3) . '.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-' . substr($digits, 9);
            }

            return '(' . substr($digits, 0, 2) . ') ' . substr($digits, 2, 5) . '-' . substr($digits, 7);
        }
        if ($digits === $chave && strlen($digits) === 14) {
            return substr($digits, 0, 2) . '.' . substr($digits, 2, 3) . '.' . substr($digits, 5, 3) . '/' . substr($digits, 8, 4) . '-' . substr($digits, 12);
        }

        return $chave;
    }

    private function limparTextoPublico($valor): string
    {
        return trim(html_entity_decode(strip_tags((string) $valor), ENT_QUOTES, 'UTF-8'));
    }

    public function getResumoPublicoVenda($id, $pixKey = '', $emitente = null): ?array
    {
        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }

        $venda = $this->getById($id);
        if (! $venda) {
            return null;
        }

        $ci = &get_instance();
        $ci->load->helper('general');

        $rawProdutos = $this->getProdutos($id) ?: [];
        $itens = [];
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

            $itens[] = [
                'descricao' => $this->limparTextoPublico($p->descricao ?? 'Produto'),
                'codbar' => $this->limparTextoPublico($p->codDeBarra ?? ''),
                'quantidade' => $qtd,
                'preco_unitario' => round($precoUnit, 2),
                'valor_bruto' => round($brutoItem, 2),
                'valor_liquido' => round($liquidoItem, 2),
                'desconto_real' => $descItemReal,
                'desconto_texto' => $descItemTexto,
            ];
        }

        $subtotalBruto = round($subtotalBruto, 2);
        $descontoItens = round($descontoItens, 2);
        $subtotalPosItens = round($subtotalPosItens, 2);

        $valorDescontoCol = round((float) ($venda->valor_desconto ?? 0), 2);
        $totalFinal = ($subtotalPosItens > 0 && $valorDescontoCol > 0) ? $valorDescontoCol : $subtotalPosItens;
        $descontoGeral = $totalFinal < $subtotalPosItens ? round($subtotalPosItens - $totalFinal, 2) : 0.0;
        $acrescimoGeral = $totalFinal > $subtotalPosItens ? round($totalFinal - $subtotalPosItens, 2) : 0.0;
        $totalDescontos = round($descontoItens + $descontoGeral, 2);

        // Lançamentos financeiros de receita vinculados à venda
        $lancRows = $this->db->select('valor, desconto, valor_desconto, baixado, forma_pgto, data_vencimento')
            ->from('lancamentos')
            ->where('vendas_id', $id)
            ->where('tipo', 'receita')
            ->get()
            ->result();

        if (empty($lancRows) && ! empty($venda->lancamentos_id)) {
            $lancRows = $this->db->select('valor, desconto, valor_desconto, baixado, forma_pgto, data_vencimento')
                ->from('lancamentos')
                ->where('idLancamentos', (int) $venda->lancamentos_id)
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

        $statusRaw = trim((string) ($venda->status ?? 'Aberto'));
        $isCancelado = strcasecmp($statusRaw, 'Cancelado') === 0;
        $faturadoFlag = (int) ($venda->faturado ?? 0) === 1;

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

        $nomeCliente = $this->limparTextoPublico($venda->nomeCliente ?? 'Consumidor Final') ?: 'Consumidor Final';
        $nomeLoja = ($emitente && ! empty($emitente->nome)) ? $this->limparTextoPublico($emitente->nome) : 'Loja';
        $zapClienteRaw = preg_replace('/\D/', '', (string) (! empty($venda->celular) ? $venda->celular : ($venda->telefone ?? '')));
        if (strlen($zapClienteRaw) >= 12 && substr($zapClienteRaw, 0, 2) === '55') {
            $zapClienteRaw = substr($zapClienteRaw, 2);
        }

        $urlPublica = $this->getUrlPublicaVenda($id, (int) ($venda->clientes_id ?? 0));

        $fmt = function ($v) {
            return 'R$ ' . number_format((float) $v, 2, ',', '.');
        };

        $linhas = [
            'Olá! Segue o link do seu pedido para conferência:',
            $urlPublica,
        ];

        return [
            'tipo_documento' => 'venda',
            'numero_documento' => $id,
            'venda_id' => $id,
            'clientes_id' => (int) ($venda->clientes_id ?? 0),
            'cliente' => $nomeCliente,
            'telefone' => $zapClienteRaw,
            'data_venda' => ! empty($venda->dataVenda) ? date('d/m/Y', strtotime((string) $venda->dataVenda)) : date('d/m/Y'),
            'status' => $statusRaw,
            'faturado' => $faturadoFlag,
            'is_pago' => $isPago,
            'is_cancelado' => $isCancelado,
            'garantia' => $this->limparTextoPublico($venda->garantia ?? ''),
            'observacoes_cliente' => trim((string) ($venda->observacoes_cliente ?? '')),
            'itens' => $itens,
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
            'pix_chave_formatada' => $this->formatarChavePix($pixKeyClean),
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

    public function getItensCancelados($idVendas): array
    {
        $ci = &get_instance();
        $ci->load->model('cliente_saldo_model');

        return $ci->cliente_saldo_model->getItensCanceladosPorVenda($idVendas);
    }

    public function getTotalVendas($idVendas)
    {
        $produtos = $this->getProdutos($idVendas);
        $total = 0;

        foreach ($produtos as $produto) {
            $total += item_valor_liquido($produto);
        }

        return $total;
    }

    public function valorTotalCustoVenda($id = null)
    {
        $totalCustoProdutos = 0;
        if ($produtos = $this->getProdutos($id)) {
            foreach ($produtos as $p) {
                $custo = isset($p->precoCompra) ? $p->precoCompra : 0;
                $totalCustoProdutos += ($custo * ($p->quantidade ?: 1));
            }
        }
        return $totalCustoProdutos;
    }
}

/* End of file vendas_model.php */
/* Location: ./application/models/vendas_model.php */
