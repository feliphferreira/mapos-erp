<?php

class Relatorios_model extends CI_Model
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

    public function clientesCustom($dataInicial = null, $dataFinal = null, $tipo = null)
    {
        $whereParts = ['1=1'];
        $binds = [];
        if ($dataInicial !== null && trim((string) $dataInicial) !== '') {
            $whereParts[] = 'dataCadastro >= ?';
            $binds[] = trim((string) $dataInicial);
        }
        if ($dataFinal !== null && trim((string) $dataFinal) !== '') {
            $whereParts[] = 'dataCadastro <= ?';
            $binds[] = trim((string) $dataFinal);
        }
        if ($tipo !== null && $tipo !== '' && $tipo !== 'todos') {
            $whereParts[] = 'fornecedor = ?';
            $binds[] = (int) $tipo;
        }
        $query = 'SELECT idClientes, nomeCliente, sexo, pessoa_fisica,
        documento, telefone, celular, contato, email, fornecedor,
        dataCadastro, rua, numero, complemento, bairro, cidade, estado,
        cep FROM clientes WHERE ' . implode(' AND ', $whereParts) . ' ORDER BY nomeCliente ASC';

        return $this->db->query($query, $binds)->result();
    }

    public function clientesRapid($array = false)
    {
        $this->db->select('idClientes, nomeCliente, sexo, pessoa_fisica,
        documento, telefone, celular, contato, email, fornecedor,
        dataCadastro, rua, numero, complemento, bairro, cidade, estado,
        cep');
        $this->db->order_by('nomeCliente', 'asc');

        $result = $this->db->get('clientes');
        if ($array) {
            return $result->result_array();
        }

        return $result->result();
    }

    public function produtosRapid()
    {
        $where = $this->db->field_exists('ativo', 'produtos') ? 'WHERE COALESCE(produtos.ativo, 1) = 1' : '';
        $query = "
            SELECT produtos.*,
            (produtos.estoque * produtos.precoVenda) as valorEstoque,
            (produtos.estoque * produtos.precoCompra) as valorEstoqueR
            FROM produtos
            {$where}
            ORDER BY descricao ASC
        ";

        return $this->db->query($query)->result();
    }

    public function produtosRapidMin()
    {
        $whereParts = [];
        if ($this->db->field_exists('ativo', 'produtos')) {
            $whereParts[] = 'COALESCE(produtos.ativo, 1) = 1';
        }
        $hasCtrlEst = $this->db->field_exists('controla_estoque', 'produtos');
        if ($hasCtrlEst) {
            $whereParts[] = 'COALESCE(produtos.controla_estoque, 1) = 1';
        }
        $hasVarTable = $this->db->table_exists('produtos_variacoes') && $this->db->field_exists('tem_variacoes', 'produtos');
        if ($hasVarTable) {
            $whereParts[] = '(
                (COALESCE(produtos.tem_variacoes, 0) = 0 AND produtos.estoque <= produtos.estoqueMinimo)
                OR (COALESCE(produtos.tem_variacoes, 0) = 1 AND EXISTS (
                    SELECT 1 FROM produtos_variacoes pv
                    WHERE pv.produtos_id = produtos.idProdutos
                    AND COALESCE(pv.controla_estoque, 1) = 1
                    AND pv.estoque <= pv.estoqueMinimo
                ))
            )';
        } else {
            $whereParts[] = 'produtos.estoque <= produtos.estoqueMinimo';
        }
        $where = 'WHERE ' . implode(' AND ', $whereParts);
        $query = "
            SELECT produtos.*,
            (produtos.estoque * produtos.precoVenda) as valorEstoque,
            (produtos.estoque * produtos.precoCompra) as valorEstoqueR
            FROM produtos
            {$where}
            ORDER BY descricao ASC
        ";

        return $this->db->query($query)->result();
    }

    public function produtosCustom($precoInicial = null, $precoFinal = null, $estoqueInicial = null, $estoqueFinal = null, $descricao = null)
    {
        $hasVarTable = $this->db->table_exists('produtos_variacoes');
        $descClean = trim((string) ($descricao ?? ''));
        $hasPMin = ($precoInicial !== null && trim((string) $precoInicial) !== '');
        $hasPMax = ($precoFinal !== null && trim((string) $precoFinal) !== '');
        $hasEMin = ($estoqueInicial !== null && trim((string) $estoqueInicial) !== '');
        $hasEMax = ($estoqueFinal !== null && trim((string) $estoqueFinal) !== '');
        $pMin = $hasPMin ? (float) $precoInicial : null;
        $pMax = $hasPMax ? (float) $precoFinal : null;
        $eMin = $hasEMin ? (int) $estoqueInicial : null;
        $eMax = $hasEMax ? (int) $estoqueFinal : null;

        $whereParts = ['1=1'];
        if (! $hasVarTable) {
            if ($pMin !== null) {
                $whereParts[] = 'precoVenda >= ' . $this->db->escape($pMin);
            }
            if ($pMax !== null) {
                $whereParts[] = 'precoVenda <= ' . $this->db->escape($pMax);
            }
            if ($eMin !== null) {
                $whereParts[] = 'estoque >= ' . $this->db->escape($eMin);
            } else {
                $whereParts[] = 'estoque >= 0';
            }
            if ($eMax !== null) {
                $whereParts[] = 'estoque <= ' . $this->db->escape($eMax);
            }
        }

        $wordsNorm = [];
        $normFn = static function ($str) {
            $map = [
                'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
                'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
                'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
                'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
                'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
                'ç' => 'c', 'ñ' => 'n',
            ];
            $s = mb_strtolower(trim(html_entity_decode((string) $str, ENT_QUOTES, 'UTF-8')), 'UTF-8');

            return strtr($s, $map);
        };

        if ($descClean !== '') {
            $rawWords = preg_split('/\s+/', $descClean) ?: [];
            foreach ($rawWords as $w) {
                $wn = $normFn($w);
                if ($wn === '') {
                    continue;
                }
                $wordsNorm[] = $wn;
                $like = $this->db->escape('%' . $w . '%');
                $sub = "(codDeBarra LIKE {$like} OR descricao LIKE {$like} OR descricao_detalhada LIKE {$like} OR categoria LIKE {$like}";
                if ($hasVarTable) {
                    $sub .= " OR EXISTS (SELECT 1 FROM produtos_variacoes pv WHERE pv.produtos_id = produtos.idProdutos AND pv.nome LIKE {$like})";
                }
                $sub .= ')';
                $whereParts[] = $sub;
            }
        }

        $query = 'SELECT produtos.*, (produtos.estoque * produtos.precoVenda) AS valorEstoque, (produtos.estoque * produtos.precoCompra) AS valorEstoqueR FROM produtos WHERE ' . implode(' AND ', $whereParts) . ' ORDER BY descricao ASC';
        $rows = $this->db->query($query)->result();

        if (! $hasVarTable || empty($rows)) {
            return $rows;
        }

        $prodIds = [];
        foreach ($rows as $r) {
            if (! empty($r->tem_variacoes)) {
                $prodIds[] = (int) $r->idProdutos;
            }
        }
        $varsMap = [];
        if (! empty($prodIds)) {
            $vRows = $this->db->where_in('produtos_id', $prodIds)->order_by('ordem', 'ASC')->order_by('id', 'ASC')->get('produtos_variacoes')->result();
            foreach ($vRows as $vr) {
                $varsMap[(int) $vr->produtos_id][] = $vr;
            }
        }

        $resultado = [];

        foreach ($rows as $r) {
            $pid = (int) $r->idProdutos;
            $vars = (! empty($r->tem_variacoes) && ! empty($varsMap[$pid])) ? $varsMap[$pid] : [];
            if (empty($vars)) {
                $pv = (float) ($r->precoVenda ?? 0);
                $es = (int) ($r->estoque ?? 0);
                if (($pMin !== null && $pv < $pMin) || ($pMax !== null && $pv > $pMax)) {
                    continue;
                }
                if (($eMin !== null && $es < $eMin) || ($eMin === null && $es < 0) || ($eMax !== null && $es > $eMax)) {
                    continue;
                }
                $resultado[] = $r;
                continue;
            }

            if (! empty($wordsNorm)) {
                $baseNorm = $normFn(($r->codDeBarra ?? '') . ' ' . ($r->descricao ?? '') . ' ' . ($r->descricao_detalhada ?? '') . ' ' . ($r->categoria ?? ''));
                $matched = [];
                foreach ($vars as $v) {
                    $vn = $baseNorm . ' ' . $normFn($v->nome ?? '');
                    $allOk = true;
                    foreach ($wordsNorm as $wn) {
                        if (mb_strpos($vn, $wn) === false) {
                            $allOk = false;
                            break;
                        }
                    }
                    if ($allOk) {
                        $matched[] = $v;
                    }
                }
                if (! empty($matched)) {
                    $vars = $matched;
                } else {
                    $varOnly = array_values(array_filter($wordsNorm, static function ($wn) use ($baseNorm) {
                        return mb_strpos($baseNorm, $wn) === false;
                    }));
                    if (! empty($varOnly)) {
                        $partial = array_values(array_filter($vars, static function ($v) use ($varOnly, $normFn) {
                            $vn = $normFn($v->nome ?? '');
                            foreach ($varOnly as $wn) {
                                if (mb_strpos($vn, $wn) !== false) {
                                    return true;
                                }
                            }

                            return false;
                        }));
                        if (! empty($partial)) {
                            $vars = $partial;
                        }
                    }
                }
            }

            foreach ($vars as $v) {
                $vc = ($v->precoCompra !== null && $v->precoCompra !== '') ? (float) $v->precoCompra : (float) ($r->precoCompra ?? 0);
                $vv = (float) ($v->precoVenda ?? 0);
                $ve = (int) ($v->estoque ?? 0);
                if (($pMin !== null && $vv < $pMin) || ($pMax !== null && $vv > $pMax)) {
                    continue;
                }
                if (($eMin !== null && $ve < $eMin) || ($eMin === null && $ve < 0) || ($eMax !== null && $ve > $eMax)) {
                    continue;
                }
                $clone = clone $r;
                $vNome = trim((string) ($v->nome ?? ''));
                $clone->descricao = $vNome !== '' ? ($r->descricao . ' - ' . $vNome) : $r->descricao;
                $clone->precoCompra = number_format($vc, 2, '.', '');
                $clone->precoVenda = number_format($vv, 2, '.', '');
                $clone->estoque = $ve;
                $clone->valorEstoque = round($ve * $vv, 2);
                $clone->valorEstoqueR = round($ve * $vc, 2);
                $resultado[] = $clone;
            }
        }

        return $resultado;
    }

    public function produtosEtiquetas($de, $ate)
    {
        $query = 'SELECT * FROM produtos WHERE idProdutos BETWEEN ? AND ? ORDER BY descricao ASC, idProdutos ASC';

        return $this->db->query($query, [(int) $de, (int) $ate])->result();
    }

    public function skuRapid($array = false)
    {
        $hasVarVenda = $this->db->field_exists('variacao_nome', 'itens_de_vendas');
        $hasVarOs = $this->db->field_exists('variacao_nome', 'produtos_os');
        $descVenda = $hasVarVenda
            ? "CASE WHEN NULLIF(TRIM(COALESCE(itens_de_vendas.variacao_nome, '')), '') IS NOT NULL THEN CONCAT(produtos.descricao, ' - ', itens_de_vendas.variacao_nome) ELSE produtos.descricao END"
            : 'produtos.descricao';
        $descOs = $hasVarOs
            ? "CASE WHEN NULLIF(TRIM(COALESCE(produtos_os.variacao_nome, '')), '') IS NOT NULL THEN CONCAT(produtos.descricao, ' - ', produtos_os.variacao_nome) ELSE produtos.descricao END"
            : 'produtos.descricao';

        $this->db->select("clientes.idClientes, clientes.nomeCliente, produtos.idProdutos, {$descVenda} as descricao, itens_de_vendas.quantidade, vendas.idVendas as idRelacionado, vendas.dataVenda as dataOcorrencia, itens_de_vendas.preco, COALESCE(NULLIF(itens_de_vendas.subTotal, 0), itens_de_vendas.preco * itens_de_vendas.quantidade) as precoTotal, \"venda\" as origem", false);
        $this->db->from('vendas');
        $this->db->join('itens_de_vendas', 'vendas.idVendas = itens_de_vendas.vendas_id');
        $this->db->join('clientes', 'clientes.idClientes = vendas.clientes_id', 'left');
        $this->db->join('produtos', 'produtos.idProdutos = itens_de_vendas.produtos_id');
        $this->db->where("LOWER(COALESCE(vendas.status, '')) !=", 'cancelado');
        $subQuery1 = $this->db->get_compiled_select();
        $this->db->reset_query();

        $this->db->select("clientes.idClientes, clientes.nomeCliente, produtos.idProdutos, {$descOs} as descricao, produtos_os.quantidade, os.idOs as idRelacionado, os.dataInicial as dataOcorrencia, produtos_os.preco, COALESCE(NULLIF(produtos_os.subTotal, 0), produtos_os.preco * produtos_os.quantidade) as precoTotal, \"os\" as origem", false);
        $this->db->from('os');
        $this->db->join('produtos_os', 'produtos_os.os_id = os.idOs');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id', 'left');
        $this->db->join('produtos', 'produtos.idProdutos = produtos_os.produtos_id');
        $this->db->where("LOWER(COALESCE(os.status, '')) !=", 'cancelado');
        $subQuery2 = $this->db->get_compiled_select();
        $this->db->reset_query();

        $query = $this->db->query("SELECT * FROM ($subQuery1 UNION ALL $subQuery2) as result ORDER BY dataOcorrencia DESC, idRelacionado DESC");
        if ($array) {
            return $query->result_array();
        }

        return $query->result();
    }

    public function skuCustom($dataInicial = null, $dataFinal = null, $cliente = null, $origem = null, $array = false, $produto = null)
    {
        $hasVarVenda = $this->db->field_exists('variacao_nome', 'itens_de_vendas');
        $hasVarOs = $this->db->field_exists('variacao_nome', 'produtos_os');
        $descVenda = $hasVarVenda
            ? "CASE WHEN NULLIF(TRIM(COALESCE(itens_de_vendas.variacao_nome, '')), '') IS NOT NULL THEN CONCAT(produtos.descricao, ' - ', itens_de_vendas.variacao_nome) ELSE produtos.descricao END"
            : 'produtos.descricao';
        $descOs = $hasVarOs
            ? "CASE WHEN NULLIF(TRIM(COALESCE(produtos_os.variacao_nome, '')), '') IS NOT NULL THEN CONCAT(produtos.descricao, ' - ', produtos_os.variacao_nome) ELSE produtos.descricao END"
            : 'produtos.descricao';

        $this->db->select("clientes.idClientes, clientes.nomeCliente, produtos.idProdutos, {$descVenda} as descricao, itens_de_vendas.quantidade, vendas.idVendas as idRelacionado, vendas.dataVenda as dataOcorrencia, itens_de_vendas.preco, COALESCE(NULLIF(itens_de_vendas.subTotal, 0), itens_de_vendas.preco * itens_de_vendas.quantidade) as precoTotal, \"venda\" as origem", false);
        $this->db->from('vendas');
        $this->db->join('itens_de_vendas', 'vendas.idVendas = itens_de_vendas.vendas_id');
        $this->db->join('clientes', 'clientes.idClientes = vendas.clientes_id', 'left');
        $this->db->join('produtos', 'produtos.idProdutos = itens_de_vendas.produtos_id');
        $this->db->where("LOWER(COALESCE(vendas.status, '')) !=", 'cancelado');
        $subQuery1 = $this->db->get_compiled_select();
        $this->db->reset_query();

        $this->db->select("clientes.idClientes, clientes.nomeCliente, produtos.idProdutos, {$descOs} as descricao, produtos_os.quantidade, os.idOs as idRelacionado, os.dataInicial as dataOcorrencia, produtos_os.preco, COALESCE(NULLIF(produtos_os.subTotal, 0), produtos_os.preco * produtos_os.quantidade) as precoTotal, \"os\" as origem", false);
        $this->db->from('os');
        $this->db->join('produtos_os', 'produtos_os.os_id = os.idOs');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id', 'left');
        $this->db->join('produtos', 'produtos.idProdutos = produtos_os.produtos_id');
        $this->db->where("LOWER(COALESCE(os.status, '')) !=", 'cancelado');
        $subQuery2 = $this->db->get_compiled_select();
        $this->db->reset_query();

        $whereParts = ['1=1'];
        $binds = [];
        if ($dataInicial) {
            $whereParts[] = 'DATE(dataOcorrencia) >= ?';
            $binds[] = $dataInicial;
        }
        if ($dataFinal) {
            $whereParts[] = 'DATE(dataOcorrencia) <= ?';
            $binds[] = $dataFinal;
        }
        if ($cliente !== null && trim((string) $cliente) !== '') {
            $cliTrim = trim((string) $cliente);
            if (ctype_digit($cliTrim)) {
                $whereParts[] = 'idClientes = ?';
                $binds[] = (int) $cliTrim;
            } else {
                $whereParts[] = 'nomeCliente LIKE ?';
                $binds[] = '%' . $cliTrim . '%';
            }
        }
        if ($origem) {
            $whereParts[] = 'origem = ?';
            $binds[] = $origem;
        }
        if ($produto !== null && trim((string) $produto) !== '') {
            $prodTrim = trim((string) $produto);
            if (ctype_digit($prodTrim)) {
                $whereParts[] = 'idProdutos = ?';
                $binds[] = (int) $prodTrim;
            } else {
                $whereParts[] = 'descricao LIKE ?';
                $binds[] = '%' . $prodTrim . '%';
            }
        }

        $sql = "SELECT * FROM ($subQuery1 UNION ALL $subQuery2) as unionTable WHERE " . implode(' AND ', $whereParts) . ' ORDER BY dataOcorrencia DESC, idRelacionado DESC';
        $result = $this->db->query($sql, $binds);
        if ($result === false) {
            return [];
        }
        if ($array) {
            return $result->result_array();
        }

        return $result->result();
    }

    public function servicosRapid()
    {
        $this->db->order_by('nome', 'asc');

        return $this->db->get('servicos')->result();
    }

    public function servicosCustom($precoInicial = null, $precoFinal = null)
    {
        $whereParts = ['1=1'];
        $binds = [];
        if ($precoInicial !== null && trim((string) $precoInicial) !== '') {
            $whereParts[] = 'preco >= ?';
            $binds[] = (float) $precoInicial;
        }
        if ($precoFinal !== null && trim((string) $precoFinal) !== '') {
            $whereParts[] = 'preco <= ?';
            $binds[] = (float) $precoFinal;
        }
        $query = 'SELECT * FROM servicos WHERE ' . implode(' AND ', $whereParts) . ' ORDER BY nome ASC';

        return $this->db->query($query, $binds)->result();
    }

    public function osRapid($array = false)
    {
        $hasServDesc = $this->db->field_exists('desconto', 'servicos_os');
        $exprServ = $hasServDesc
            ? 'CASE WHEN COALESCE(desconto, 0) > 0 THEN subTotal ELSE COALESCE(NULLIF(subTotal, 0), preco * COALESCE(NULLIF(quantidade, 0), 1)) END'
            : 'COALESCE(NULLIF(subTotal, 0), preco * COALESCE(NULLIF(quantidade, 0), 1))';

        $sql = "SELECT os.*, clientes.nomeCliente, usuarios.nome, tp.total_produto, ts.total_servico
                FROM os
                LEFT JOIN clientes ON clientes.idClientes = os.clientes_id
                LEFT JOIN usuarios ON usuarios.idUsuarios = os.usuarios_id
                LEFT JOIN (
                    SELECT os_id, SUM(COALESCE(NULLIF(subTotal, 0), preco * COALESCE(NULLIF(quantidade, 0), 1))) AS total_produto
                    FROM produtos_os
                    GROUP BY os_id
                ) tp ON tp.os_id = os.idOs
                LEFT JOIN (
                    SELECT os_id, SUM({$exprServ}) AS total_servico
                    FROM servicos_os
                    GROUP BY os_id
                ) ts ON ts.os_id = os.idOs
                ORDER BY os.dataInicial DESC, os.idOs DESC";

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }
        if ($array) {
            return $result->result_array();
        }

        return $result->result();
    }

    public function osCustom($dataInicial = null, $dataFinal = null, $cliente = null, $responsavel = null, $status = null, $array = false, $produto = null, $servico = null)
    {
        $whereParts = ['os.idOs != 0'];
        if ($dataInicial !== null && trim((string) $dataInicial) !== '') {
            $whereParts[] = 'DATE(os.dataInicial) >= ' . $this->db->escape(trim((string) $dataInicial));
        }
        if ($dataFinal !== null && trim((string) $dataFinal) !== '') {
            $whereParts[] = 'DATE(os.dataInicial) <= ' . $this->db->escape(trim((string) $dataFinal));
        }
        if ($cliente !== null && trim((string) $cliente) !== '') {
            $cliTrim = trim((string) $cliente);
            if (ctype_digit($cliTrim)) {
                $whereParts[] = 'os.clientes_id = ' . (int) $cliTrim;
            } else {
                $likeCli = $this->db->escape('%' . $cliTrim . '%');
                $whereParts[] = "clientes.nomeCliente LIKE {$likeCli}";
            }
        }
        if ($responsavel !== null && trim((string) $responsavel) !== '') {
            $respTrim = trim((string) $responsavel);
            if (ctype_digit($respTrim)) {
                $whereParts[] = 'os.usuarios_id = ' . (int) $respTrim;
            } else {
                $likeResp = $this->db->escape('%' . $respTrim . '%');
                $whereParts[] = "usuarios.nome LIKE {$likeResp}";
            }
        }
        if ($status !== null && trim((string) $status) !== '') {
            $whereParts[] = 'os.status = ' . $this->db->escape(trim((string) $status));
        }
        if ($produto !== null && trim((string) $produto) !== '') {
            $prodTrim = trim((string) $produto);
            if (ctype_digit($prodTrim)) {
                $whereParts[] = 'EXISTS (SELECT 1 FROM produtos_os po WHERE po.os_id = os.idOs AND po.produtos_id = ' . (int) $prodTrim . ')';
            } else {
                $likeProd = $this->db->escape('%' . $prodTrim . '%');
                $whereParts[] = "EXISTS (SELECT 1 FROM produtos_os po LEFT JOIN produtos p ON p.idProdutos = po.produtos_id WHERE po.os_id = os.idOs AND (p.descricao LIKE {$likeProd} OR po.descricao LIKE {$likeProd}))";
            }
        }
        if ($servico !== null && trim((string) $servico) !== '') {
            $servTrim = trim((string) $servico);
            if (ctype_digit($servTrim)) {
                $whereParts[] = 'EXISTS (SELECT 1 FROM servicos_os so WHERE so.os_id = os.idOs AND so.servicos_id = ' . (int) $servTrim . ')';
            } else {
                $likeServ = $this->db->escape('%' . $servTrim . '%');
                $whereParts[] = "EXISTS (SELECT 1 FROM servicos_os so LEFT JOIN servicos s ON s.idServicos = so.servicos_id WHERE so.os_id = os.idOs AND (s.nome LIKE {$likeServ} OR so.servico LIKE {$likeServ}))";
            }
        }

        $hasServDesc = $this->db->field_exists('desconto', 'servicos_os');
        $exprServ = $hasServDesc
            ? 'CASE WHEN COALESCE(desconto, 0) > 0 THEN subTotal ELSE COALESCE(NULLIF(subTotal, 0), preco * COALESCE(NULLIF(quantidade, 0), 1)) END'
            : 'COALESCE(NULLIF(subTotal, 0), preco * COALESCE(NULLIF(quantidade, 0), 1))';

        $query = "SELECT os.*, clientes.nomeCliente, usuarios.nome, ts.total_servico, tp.total_produto
                  FROM os
                  LEFT JOIN (
                      SELECT os_id, SUM(COALESCE(NULLIF(subTotal, 0), preco * COALESCE(NULLIF(quantidade, 0), 1))) AS total_produto
                      FROM produtos_os
                      GROUP BY os_id
                  ) tp ON tp.os_id = os.idOs
                  LEFT JOIN (
                      SELECT os_id, SUM({$exprServ}) AS total_servico
                      FROM servicos_os
                      GROUP BY os_id
                  ) ts ON ts.os_id = os.idOs
                  LEFT JOIN clientes ON os.clientes_id = clientes.idClientes
                  LEFT JOIN usuarios ON os.usuarios_id = usuarios.idUsuarios
                  WHERE " . implode(' AND ', $whereParts) . '
                  ORDER BY os.dataInicial DESC, os.idOs DESC';

        $result = $this->db->query($query);
        if ($result === false) {
            return [];
        }
        if ($array) {
            return $result->result_array();
        }

        return $result->result();
    }

    public function getFormasPagamentoDistintas()
    {
        $padroes = [
            'Dinheiro',
            'Pix',
            'Cartão de Crédito',
            'Cartão de Débito',
            'Boleto',
            'Transferência Bancária',
            'Cheque',
        ];

        $rows = $this->db->select('DISTINCT(forma_pgto) AS forma_pgto', false)
            ->from('lancamentos')
            ->where('forma_pgto IS NOT NULL', null, false)
            ->where('TRIM(forma_pgto) !=', '')
            ->get()
            ->result();

        $mapa = [];
        foreach ($padroes as $p) {
            $mapa[mb_strtolower($p, 'UTF-8')] = $p;
        }
        foreach ($rows as $r) {
            $val = trim((string) html_entity_decode((string) $r->forma_pgto, ENT_QUOTES, 'UTF-8'));
            if ($val !== '' && ! isset($mapa[mb_strtolower($val, 'UTF-8')])) {
                $mapa[mb_strtolower($val, 'UTF-8')] = $val;
            }
        }

        return array_values($mapa);
    }

    public function financeiroRapid($array = false)
    {
        $primeiroDiaMes = new \DateTime('first day of this month');
        $ultimodiaMes = new DateTime('last day of this month');

        $this->db->where('data_vencimento >=', $primeiroDiaMes->format('Y-m-d'));
        $this->db->where('data_vencimento <=', $ultimodiaMes->format('Y-m-d'));
        $this->db->order_by('data_vencimento', 'asc');
        $result = $this->db->get('lancamentos');
        if ($array) {
            return $result->result_array();
        }

        return $result->result();
    }

    public function financeiroCustom($dataInicial = null, $dataFinal = null, $tipo = null, $situacao = null, $array = false, $formaPgto = null, $cliente = null, $somenteAvaria = false)
    {
        if ($dataInicial) {
            $this->db->where('data_vencimento >=', $dataInicial);
        }

        if ($dataFinal) {
            $this->db->where('data_vencimento <=', $dataFinal);
        }

        if ($tipo !== 'todos' && $tipo) {
            $this->db->where('tipo', $tipo);
        }

        if ($somenteAvaria) {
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

        if ($situacao !== 'todos' && $situacao) {
            if ($situacao === 'pendente') {
                $this->db->where('baixado', 0);
            }
            if ($situacao === 'pago') {
                $this->db->where('baixado', 1);
            }
        }

        if ($formaPgto !== null && $formaPgto !== '' && $formaPgto !== 'todos') {
            $this->db->where('forma_pgto', $formaPgto);
        }

        if ($cliente !== null && trim((string) $cliente) !== '') {
            $cliTrim = trim((string) $cliente);
            if (ctype_digit($cliTrim)) {
                $this->db->where('clientes_id', (int) $cliTrim);
            } else {
                $this->db->like('cliente_fornecedor', $cliTrim);
            }
        }

        $this->db->order_by('data_vencimento', 'asc');
        $result = $this->db->get('lancamentos');
        if ($array) {
            return $result->result_array();
        }

        return $result->result();
    }

    public function vendasRapid($array = false)
    {
        $this->db->select('vendas.*, COALESCE(NULLIF(vendas.valorTotal, 0), (SELECT COALESCE(SUM(COALESCE(NULLIF(iv.subTotal, 0), iv.preco * iv.quantidade)), 0) FROM itens_de_vendas iv WHERE iv.vendas_id = vendas.idVendas)) as valorTotal, clientes.nomeCliente, usuarios.nome', false);
        $this->db->from('vendas');
        $this->db->join('clientes', 'clientes.idClientes = vendas.clientes_id', 'left');
        $this->db->join('usuarios', 'usuarios.idUsuarios = vendas.usuarios_id', 'left');
        $this->db->order_by('vendas.idVendas', 'DESC');

        $result = $this->db->get();
        if ($array) {
            return $result->result_array();
        }

        return $result->result();
    }

    public function vendasCustom($dataInicial = null, $dataFinal = null, $cliente = null, $responsavel = null, $array = false, $produto = null, $status = null)
    {
        $whereParts = ['vendas.idVendas != 0'];
        if ($dataInicial !== null && trim((string) $dataInicial) !== '') {
            $whereParts[] = 'DATE(vendas.dataVenda) >= ' . $this->db->escape(trim((string) $dataInicial));
        }
        if ($dataFinal !== null && trim((string) $dataFinal) !== '') {
            $whereParts[] = 'DATE(vendas.dataVenda) <= ' . $this->db->escape(trim((string) $dataFinal));
        }
        if ($cliente !== null && trim((string) $cliente) !== '') {
            $cliTrim = trim((string) $cliente);
            if (ctype_digit($cliTrim)) {
                $whereParts[] = 'vendas.clientes_id = ' . (int) $cliTrim;
            } else {
                $likeCli = $this->db->escape('%' . $cliTrim . '%');
                $whereParts[] = "clientes.nomeCliente LIKE {$likeCli}";
            }
        }
        if ($responsavel !== null && trim((string) $responsavel) !== '') {
            $respTrim = trim((string) $responsavel);
            if (ctype_digit($respTrim)) {
                $whereParts[] = 'vendas.usuarios_id = ' . (int) $respTrim;
            } else {
                $likeResp = $this->db->escape('%' . $respTrim . '%');
                $whereParts[] = "usuarios.nome LIKE {$likeResp}";
            }
        }
        if ($produto !== null && trim((string) $produto) !== '') {
            $prodTrim = trim((string) $produto);
            if (ctype_digit($prodTrim)) {
                $whereParts[] = 'EXISTS (SELECT 1 FROM itens_de_vendas iv WHERE iv.vendas_id = vendas.idVendas AND iv.produtos_id = ' . (int) $prodTrim . ')';
            } else {
                $likeProd = $this->db->escape('%' . $prodTrim . '%');
                $whereParts[] = "EXISTS (SELECT 1 FROM itens_de_vendas iv LEFT JOIN produtos p ON p.idProdutos = iv.produtos_id WHERE iv.vendas_id = vendas.idVendas AND p.descricao LIKE {$likeProd})";
            }
        }
        if ($status !== null && trim((string) $status) !== '') {
            $whereParts[] = 'vendas.status = ' . $this->db->escape(trim((string) $status));
        }

        $query = 'SELECT vendas.*, COALESCE(NULLIF(vendas.valorTotal, 0), (SELECT COALESCE(SUM(COALESCE(NULLIF(iv.subTotal, 0), iv.preco * iv.quantidade)), 0) FROM itens_de_vendas iv WHERE iv.vendas_id = vendas.idVendas)) as valorTotal, clientes.nomeCliente, usuarios.nome FROM vendas
        LEFT JOIN clientes ON vendas.clientes_id = clientes.idClientes
        LEFT JOIN usuarios ON vendas.usuarios_id = usuarios.idUsuarios
        WHERE ' . implode(' AND ', $whereParts) . ' ORDER BY vendas.idVendas DESC';

        $result = $this->db->query($query);
        if ($result === false) {
            return [];
        }
        if ($array) {
            return $result->result_array();
        }

        return $result->result();
    }

    private function montarReceitasBrutasMei(?string $dataInicial, ?string $dataFinal): array
    {
        $emitente = $this->db->query('SELECT * FROM emitente LIMIT 1')->row_array() ?: [];
        try {
            $inicio = ($dataInicial !== null && trim($dataInicial) !== '')
                ? new DateTime(trim($dataInicial))
                : (new DateTime())->modify('first day of this month');
        } catch (Throwable $e) {
            $inicio = (new DateTime())->modify('first day of this month');
        }
        try {
            $fim = ($dataFinal !== null && trim($dataFinal) !== '')
                ? new DateTime(trim($dataFinal))
                : (new DateTime())->modify('last day of this month');
        } catch (Throwable $e) {
            $fim = (new DateTime())->modify('last day of this month');
        }

        $hasOsId = $this->db->field_exists('os_id', 'lancamentos');
        $hasVendasId = $this->db->field_exists('vendas_id', 'lancamentos');
        $condOs = $hasOsId
            ? "(os_id IS NOT NULL AND os_id > 0) OR descricao LIKE 'OS Nº%' OR descricao LIKE '%Fatura de OS%'"
            : "descricao LIKE 'OS Nº%' OR descricao LIKE '%Fatura de OS%'";
        $condVenda = $hasVendasId
            ? "(vendas_id IS NOT NULL AND vendas_id > 0) OR descricao LIKE 'Venda Nº%' OR descricao LIKE '%Fatura de Venda%'"
            : "descricao LIKE 'Venda Nº%' OR descricao LIKE '%Fatura de Venda%'";
        $exprLiquido = 'CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END';

        $dtPagSafe = "CASE WHEN data_pagamento IS NOT NULL AND CAST(data_pagamento AS CHAR) <> '0000-00-00' AND CAST(data_pagamento AS CHAR) <> '' THEN DATE(data_pagamento) ELSE DATE(data_vencimento) END";
        $query = "
            SELECT
                SUM({$exprLiquido}) as total,
                SUM(CASE WHEN ({$condOs}) THEN {$exprLiquido} ELSE 0 END) as totalServicos,
                SUM(CASE WHEN NOT ({$condOs}) AND ({$condVenda}) THEN {$exprLiquido} ELSE 0 END) as totalVendas
            FROM lancamentos
            WHERE baixado = 1
              AND tipo = 'receita'
              AND {$dtPagSafe} >= ?
              AND {$dtPagSafe} <= ?
        ";

        $relatorio = $this->db->query($query, [$inicio->format('Y-m-d'), $fim->format('Y-m-d')])->row_array() ?: [];

        $mercadoriasTotalSemNf = (float) ($relatorio['totalVendas'] ?? 0);
        $mercadoriasTotalComNf = 0.0;
        $mercadoriasTotal = $mercadoriasTotalSemNf + $mercadoriasTotalComNf;

        $industriaTotalSemNf = 0.0;
        $industriaTotalComNf = 0.0;
        $industriaTotal = $industriaTotalSemNf + $industriaTotalComNf;

        $servicosTotalSemNf = (float) ($relatorio['totalServicos'] ?? 0);
        $servicosTotalComNf = 0.0;
        $servicosTotal = $servicosTotalSemNf + $servicosTotalComNf;

        $totalMes = $mercadoriasTotal + $industriaTotal + $servicosTotal;
        $periodo = sprintf('%s à %s', $inicio->format('d/m/Y'), $fim->format('d/m/Y'));
        $cidadeEmit = trim((string) ($emitente['cidade'] ?? '')) ?: 'Brasil';

        return [
            'cnpj' => (string) ($emitente['cnpj'] ?? ''),
            'emitente' => (string) ($emitente['nome'] ?? 'Emitente não cadastrado'),
            'periodo' => $periodo,
            'mercadoriasTotalSemNf' => number_format($mercadoriasTotalSemNf, 2, ',', '.'),
            'mercadoriasTotalComNf' => number_format($mercadoriasTotalComNf, 2, ',', '.'),
            'mercadoriasTotal' => number_format($mercadoriasTotal, 2, ',', '.'),
            'industriaTotalSemNf' => number_format($industriaTotalSemNf, 2, ',', '.'),
            'industriaTotalComNf' => number_format($industriaTotalComNf, 2, ',', '.'),
            'industriaTotal' => number_format($industriaTotal, 2, ',', '.'),
            'servicosTotalSemNf' => number_format($servicosTotalSemNf, 2, ',', '.'),
            'servicosTotalComNf' => number_format($servicosTotalComNf, 2, ',', '.'),
            'servicosTotal' => number_format($servicosTotal, 2, ',', '.'),
            'totalMes' => number_format($totalMes, 2, ',', '.'),
            'localEdata' => sprintf('%s, %s', $cidadeEmit, (new DateTime())->format('d/m/Y')),
        ];
    }

    public function receitasBrutasRapid()
    {
        return $this->montarReceitasBrutasMei(null, null);
    }

    public function receitasBrutasCustom($dataInicial = null, $dataFinal = null)
    {
        return $this->montarReceitasBrutasMei($dataInicial, $dataFinal);
    }

    /**
     * Calcula lucratividade detalhada por item, descontos, avarias e comissão devida ao vendedor.
     */
    public function lucroComissoesRelatorio(array $filtros): array
    {
        $this->load->model('vendedores_model');
        $this->load->model('os_model');
        $this->vendedores_model->ensureSchema();
        $this->os_model->ensureDescontoItensColumns();

        $dataInicial = (string) ($filtros['dataInicial'] ?? $filtros['data_inicial'] ?? date('Y-m-01'));
        $dataFinal = (string) ($filtros['dataFinal'] ?? $filtros['data_final'] ?? date('Y-m-d'));
        $vendedorFiltroRaw = (string) ($filtros['vendedor_id'] ?? '');
        $origemFiltro = in_array((string) ($filtros['origem'] ?? ''), ['venda', 'os'], true) ? (string) $filtros['origem'] : '';
        $tipoItemFiltro = in_array((string) ($filtros['tipo_item'] ?? ''), ['produto', 'servico'], true) ? (string) $filtros['tipo_item'] : '';
        $situacaoFiltro = in_array((string) ($filtros['situacao'] ?? ''), ['faturados', 'finalizados_faturados', 'todos_validos'], true)
            ? (string) $filtros['situacao']
            : 'faturados';
        $buscaFiltro = mb_strtolower(trim((string) ($filtros['busca'] ?? '')), 'UTF-8');
        $abaterLucroComissao = array_key_exists('abater_lucro_comissao', $filtros) ? ! empty($filtros['abater_lucro_comissao']) : true;
        $metasAtivo = array_key_exists('metas_ativo', $filtros) ? ! empty($filtros['metas_ativo']) : true;

        $todosVendedores = $this->vendedores_model->getTodos();
        $vendedoresPorId = [];
        $vendedoresPorUsuario = [];
        $mapaUsuarioPadrao = $this->vendedores_model->getMapaVendedorPadraoPorUsuario();
        foreach ($todosVendedores as $vd) {
            $vendedoresPorId[(int) $vd->id] = $vd;
            if (! empty($vd->usuario_id) && (int) $vd->situacao === 1 && ! isset($vendedoresPorUsuario[(int) $vd->usuario_id])) {
                $vendedoresPorUsuario[(int) $vd->usuario_id] = $vd;
            }
        }

        $resolverVendedor = static function ($vendedorIdDoc, $usuarioIdDoc) use ($vendedoresPorId, $vendedoresPorUsuario, $mapaUsuarioPadrao): ?object {
            $vid = (int) ($vendedorIdDoc ?? 0);
            if ($vid > 0 && isset($vendedoresPorId[$vid])) {
                return $vendedoresPorId[$vid];
            }
            $uid = (int) ($usuarioIdDoc ?? 0);
            if ($uid > 0 && isset($mapaUsuarioPadrao[$uid]) && isset($vendedoresPorId[$mapaUsuarioPadrao[$uid]])) {
                $vPadrao = $vendedoresPorId[$mapaUsuarioPadrao[$uid]];
                if ((int) ($vPadrao->situacao ?? 0) === 1) {
                    return $vPadrao;
                }
            }
            if ($uid > 0 && isset($vendedoresPorUsuario[$uid])) {
                return $vendedoresPorUsuario[$uid];
            }
            return null;
        };

        $passaFiltroVendedor = static function (?object $vendedor) use ($vendedorFiltroRaw): bool {
            if ($vendedorFiltroRaw === '') {
                return true;
            }
            if ($vendedorFiltroRaw === '0') {
                return $vendedor === null;
            }
            return $vendedor !== null && (int) $vendedor->id === (int) $vendedorFiltroRaw;
        };

        $hasPvTable = $this->db->table_exists('produtos_variacoes');
        $hasIvVarId = $this->db->field_exists('variacao_id', 'itens_de_vendas');
        $hasIvVarNome = $this->db->field_exists('variacao_nome', 'itens_de_vendas');
        $hasIvPrecoCompra = $this->db->field_exists('preco_compra', 'itens_de_vendas');
        $hasPoVarId = $this->db->field_exists('variacao_id', 'produtos_os');
        $hasPoVarNome = $this->db->field_exists('variacao_nome', 'produtos_os');
        $hasPoPrecoCompra = $this->db->field_exists('preco_compra', 'produtos_os');
        $hasSoPrecoCusto = $this->db->field_exists('preco_custo', 'servicos_os');
        $hasVendasDataFat = $this->db->field_exists('data_faturamento', 'vendas');
        $hasOsDataFat = $this->db->field_exists('data_faturamento', 'os');

        $itensResultado = [];
        $avariasResultado = [];
        $porVendedor = [];
        $docsUnicos = [];

        $garantirGrupoVendedor = static function (?object $vendedor) use (&$porVendedor): int {
            $chave = $vendedor ? (int) $vendedor->id : 0;
            if (! isset($porVendedor[$chave])) {
                $porVendedor[$chave] = [
                    'vendedor_id' => $chave,
                    'nome' => $vendedor ? (string) $vendedor->nome : 'Sem vendedor vinculado',
                    'regra' => $vendedor ? Vendedores_model::formatarRegraComissao($vendedor) : 'Sem comissão',
                    'descontar_avarias' => $vendedor ? ! empty($vendedor->descontar_avarias) : false,
                    'docs' => [],
                    'qtd_docs' => 0,
                    'qtd_itens' => 0,
                    'faturamento_bruto' => 0.0,
                    'descontos' => 0.0,
                    'faturamento_liquido' => 0.0,
                    'custo_total' => 0.0,
                    'lucro_itens' => 0.0,
                    'avarias_total' => 0.0,
                    'avarias_qtd' => 0,
                    'comissao_bruta' => 0.0,
                    'abatimento_avarias' => 0.0,
                    'comissao_devida' => 0.0,
                    'lucro_liquido_loja' => 0.0,
                    'meta_tipo' => $vendedor ? (($vendedor->meta_tipo ?? 'faturamento') === 'lucro' ? 'lucro' : 'faturamento') : 'faturamento',
                    'meta_valor' => $vendedor ? round(max(0.0, (float) ($vendedor->meta_valor ?? 0)), 2) : 0.0,
                    'meta_realizado' => 0.0,
                    'meta_pct' => 0.0,
                    'lancamento_financeiro_id' => 0,
                    'lancamento_financeiro_valor' => 0.0,
                ];
            }
            return $chave;
        };

        $calcDocLiquido = static function (object $doc, float $somaItensLiquido): float {
            $valDesc = isset($doc->valor_desconto) ? (float) $doc->valor_desconto : 0.0;
            $desc = isset($doc->desconto) ? (float) $doc->desconto : 0.0;
            if ($valDesc > 0.004) {
                return round($valDesc, 2);
            }
            if ($desc > 0.004) {
                if (($doc->tipo_desconto ?? '') === 'porcento') {
                    return round(max(0.0, $somaItensLiquido * (1.0 - ($desc / 100.0))), 2);
                }
                return round(max(0.0, $somaItensLiquido - $desc), 2);
            }
            return round($somaItensLiquido, 2);
        };

        // 1. VENDAS
        if ($origemFiltro === '' || $origemFiltro === 'venda') {
            $exprDataVenda = $hasVendasDataFat
                ? 'COALESCE(NULLIF(DATE(vendas.data_faturamento), "0000-00-00"), DATE(vendas.dataVenda))'
                : 'DATE(vendas.dataVenda)';

            $this->db->select('vendas.idVendas, vendas.dataVenda, vendas.status, vendas.faturado, vendas.valorTotal, vendas.desconto, vendas.valor_desconto, vendas.tipo_desconto, vendas.usuarios_id, vendas.vendedores_id, vendas.comissao_tipo, vendas.comissao_base, vendas.comissao_valor, vendas.comissao_obs, clientes.nomeCliente, ' . $exprDataVenda . ' AS data_ref', false);
            $this->db->from('vendas');
            $this->db->join('clientes', 'clientes.idClientes = vendas.clientes_id', 'left');
            $this->db->where($exprDataVenda . ' >=', $dataInicial);
            $this->db->where($exprDataVenda . ' <=', $dataFinal);

            if ($situacaoFiltro === 'faturados') {
                $this->db->where('vendas.faturado', 1);
                $this->db->where('LOWER(COALESCE(vendas.status, "")) !=', 'cancelado');
            } elseif ($situacaoFiltro === 'finalizados_faturados') {
                $this->db->group_start();
                $this->db->where('vendas.faturado', 1);
                $this->db->or_where_in('vendas.status', ['Finalizado', 'Faturado']);
                $this->db->group_end();
                $this->db->where('LOWER(COALESCE(vendas.status, "")) !=', 'cancelado');
            } else {
                $this->db->where('LOWER(COALESCE(vendas.status, "")) !=', 'cancelado');
            }
            $this->db->order_by('data_ref', 'DESC');
            $this->db->order_by('vendas.idVendas', 'DESC');
            $vendas = $this->db->get()->result();

            if (! empty($vendas)) {
                $vendasMap = [];
                foreach ($vendas as $v) {
                    $vd = $resolverVendedor($v->vendedores_id ?? null, $v->usuarios_id ?? null);
                    if (! $passaFiltroVendedor($vd)) {
                        continue;
                    }
                    $v->_vendedor = $vd;
                    $vendasMap[(int) $v->idVendas] = $v;
                }

                if (! empty($vendasMap)) {
                    $selectIv = 'iv.vendas_id, iv.produtos_id, iv.quantidade, iv.preco, iv.subTotal, iv.desconto, iv.tipo_desconto, p.descricao, p.precoCompra AS prod_preco_compra';
                    if ($hasIvVarNome) {
                        $selectIv .= ', iv.variacao_nome';
                    }
                    if ($hasIvPrecoCompra) {
                        $selectIv .= ', iv.preco_compra AS item_preco_compra';
                    }
                    if ($hasPvTable && $hasIvVarId) {
                        $selectIv .= ', pv.precoCompra AS var_preco_compra';
                    }

                    $this->db->select($selectIv);
                    $this->db->from('itens_de_vendas iv');
                    $this->db->join('produtos p', 'p.idProdutos = iv.produtos_id', 'left');
                    if ($hasPvTable && $hasIvVarId) {
                        $this->db->join('produtos_variacoes pv', 'pv.id = iv.variacao_id', 'left');
                    }
                    $this->db->where_in('iv.vendas_id', array_keys($vendasMap));
                    $rowsIv = $this->db->get()->result();

                    $itensPorVenda = [];
                    foreach ($rowsIv as $iv) {
                        $itensPorVenda[(int) $iv->vendas_id][] = $iv;
                    }

                    foreach ($vendasMap as $vid => $venda) {
                        $listaIv = $itensPorVenda[$vid] ?? [];
                        if (empty($listaIv)) {
                            continue;
                        }
                        $somaLiqItens = 0.0;
                        foreach ($listaIv as $iv) {
                            $somaLiqItens += item_valor_liquido($iv);
                        }
                        $totalDocLiq = $calcDocLiquido($venda, $somaLiqItens);
                        $descGeralDoc = max(0.0, round($somaLiqItens - $totalDocLiq, 2));
                        $vd = $venda->_vendedor;
                        $regraVenda = Vendedores_model::resolverRegraMovimento($vd, $venda);
                        $cliNome = html_entity_decode((string) ($venda->nomeCliente ?: 'Consumidor Final'), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                        foreach ($listaIv as $iv) {
                            if ($tipoItemFiltro !== '' && $tipoItemFiltro !== 'produto') {
                                continue;
                            }
                            $qtd = max(0.0, (float) ($iv->quantidade ?: 1));
                            $brutoItem = item_valor_bruto($iv);
                            $liqItemSemGeral = item_valor_liquido($iv);
                            $descItem = max(0.0, round($brutoItem - $liqItemSemGeral, 2));
                            $rateioDescGeral = ($somaLiqItens > 0.004 && $descGeralDoc > 0.004)
                                ? round($descGeralDoc * ($liqItemSemGeral / $somaLiqItens), 2)
                                : 0.0;
                            $descTotalItem = round($descItem + $rateioDescGeral, 2);
                            $vendaLiquida = max(0.0, round($liqItemSemGeral - $rateioDescGeral, 2));

                            $custoUnit = 0.0;
                            if ($hasIvPrecoCompra && isset($iv->item_preco_compra) && (float) $iv->item_preco_compra > 0) {
                                $custoUnit = (float) $iv->item_preco_compra;
                            } elseif ($hasPvTable && $hasIvVarId && isset($iv->var_preco_compra) && (float) $iv->var_preco_compra > 0) {
                                $custoUnit = (float) $iv->var_preco_compra;
                            } elseif (isset($iv->prod_preco_compra) && (float) $iv->prod_preco_compra > 0) {
                                $custoUnit = (float) $iv->prod_preco_compra;
                            }
                            $custoTotal = round($custoUnit * $qtd, 2);
                            $lucroItem = round($vendaLiquida - $custoTotal, 2);
                            $margemPct = $vendaLiquida > 0.004 ? round(($lucroItem / $vendaLiquida) * 100.0, 2) : 0.0;
                            $custoPct = $vendaLiquida > 0.004 ? round(($custoTotal / $vendaLiquida) * 100.0, 2) : 0.0;
                            $comissaoItem = Vendedores_model::calcularComissaoItem($regraVenda, 'produto', $vendaLiquida, $lucroItem, $qtd);

                            $nomeItem = html_entity_decode((string) ($iv->descricao ?: 'Produto #' . (int) $iv->produtos_id), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            if ($hasIvVarNome && ! empty($iv->variacao_nome)) {
                                $nomeItem .= ' - ' . html_entity_decode((string) $iv->variacao_nome, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            }

                            if ($buscaFiltro !== '') {
                                $hay = mb_strtolower($nomeItem . ' ' . $cliNome . ' venda #' . $vid . ' ' . ($vd ? $vd->nome : ''), 'UTF-8');
                                if (strpos($hay, $buscaFiltro) === false) {
                                    continue;
                                }
                            }

                            $docKey = 'venda_' . $vid;
                            $docsUnicos[$docKey] = true;
                            $vChave = $garantirGrupoVendedor($vd);
                            $porVendedor[$vChave]['docs'][$docKey] = true;
                            $porVendedor[$vChave]['qtd_itens']++;
                            $porVendedor[$vChave]['faturamento_bruto'] += $brutoItem;
                            $porVendedor[$vChave]['descontos'] += $descTotalItem;
                            $porVendedor[$vChave]['faturamento_liquido'] += $vendaLiquida;
                            $porVendedor[$vChave]['custo_total'] += $custoTotal;
                            $porVendedor[$vChave]['lucro_itens'] += $lucroItem;
                            $porVendedor[$vChave]['comissao_bruta'] += $comissaoItem;

                            $itensResultado[] = [
                                'data' => (string) $venda->data_ref,
                                'origem' => 'venda',
                                'doc_id' => $vid,
                                'doc_label' => 'Venda #' . $vid,
                                'doc_url' => site_url('vendas/visualizar/' . $vid),
                                'cliente' => $cliNome,
                                'vendedor_id' => $vd ? (int) $vd->id : 0,
                                'vendedor_nome' => $vd ? (string) $vd->nome : 'Sem vendedor',
                                'tipo_item' => 'produto',
                                'item' => $nomeItem,
                                'quantidade' => $qtd,
                                'bruto' => round($brutoItem, 2),
                                'desconto' => $descTotalItem,
                                'liquido' => $vendaLiquida,
                                'custo' => $custoTotal,
                                'custo_pct' => $custoPct,
                                'lucro' => $lucroItem,
                                'margem_pct' => $margemPct,
                                'comissao' => $comissaoItem,
                                'comissao_obs' => trim((string) ($venda->comissao_obs ?? '')),
                                'regra_personalizada' => $regraVenda ? ! empty($regraVenda->_regra_personalizada) : false,
                            ];
                        }
                    }
                }
            }
        }

        // 2. ORDENS DE SERVIÇO
        if ($origemFiltro === '' || $origemFiltro === 'os') {
            $exprDataOs = $hasOsDataFat
                ? 'COALESCE(NULLIF(DATE(os.data_faturamento), "0000-00-00"), DATE(os.dataInicial))'
                : 'DATE(os.dataInicial)';

            $this->db->select('os.idOs, os.dataInicial, os.status, os.faturado, os.valorTotal, os.desconto, os.valor_desconto, os.tipo_desconto, os.usuarios_id, os.vendedores_id, os.comissao_tipo, os.comissao_base, os.comissao_valor, os.comissao_obs, clientes.nomeCliente, ' . $exprDataOs . ' AS data_ref', false);
            $this->db->from('os');
            $this->db->join('clientes', 'clientes.idClientes = os.clientes_id', 'left');
            $this->db->where($exprDataOs . ' >=', $dataInicial);
            $this->db->where($exprDataOs . ' <=', $dataFinal);

            if ($situacaoFiltro === 'faturados') {
                $this->db->where('os.faturado', 1);
                $this->db->where('LOWER(COALESCE(os.status, "")) !=', 'cancelado');
            } elseif ($situacaoFiltro === 'finalizados_faturados') {
                $this->db->group_start();
                $this->db->where('os.faturado', 1);
                $this->db->or_where_in('os.status', ['Finalizado', 'Faturado']);
                $this->db->group_end();
                $this->db->where('LOWER(COALESCE(os.status, "")) !=', 'cancelado');
            } else {
                $this->db->where('LOWER(COALESCE(os.status, "")) !=', 'cancelado');
            }
            $this->db->order_by('data_ref', 'DESC');
            $this->db->order_by('os.idOs', 'DESC');
            $ordens = $this->db->get()->result();

            if (! empty($ordens)) {
                $osMap = [];
                foreach ($ordens as $o) {
                    $vd = $resolverVendedor($o->vendedores_id ?? null, $o->usuarios_id ?? null);
                    if (! $passaFiltroVendedor($vd)) {
                        continue;
                    }
                    $o->_vendedor = $vd;
                    $osMap[(int) $o->idOs] = $o;
                }

                if (! empty($osMap)) {
                    $osIds = array_keys($osMap);

                    $selectPo = 'po.os_id, po.produtos_id, po.quantidade, po.preco, po.subTotal, po.desconto, po.tipo_desconto, p.descricao, p.precoCompra AS prod_preco_compra';
                    if ($hasPoVarNome) {
                        $selectPo .= ', po.variacao_nome';
                    }
                    if ($hasPoPrecoCompra) {
                        $selectPo .= ', po.preco_compra AS item_preco_compra';
                    }
                    if ($hasPvTable && $hasPoVarId) {
                        $selectPo .= ', pv.precoCompra AS var_preco_compra';
                    }
                    $this->db->select($selectPo);
                    $this->db->from('produtos_os po');
                    $this->db->join('produtos p', 'p.idProdutos = po.produtos_id', 'left');
                    if ($hasPvTable && $hasPoVarId) {
                        $this->db->join('produtos_variacoes pv', 'pv.id = po.variacao_id', 'left');
                    }
                    $this->db->where_in('po.os_id', $osIds);
                    $rowsPo = $this->db->get()->result();

                    $selectSo = 'so.os_id, so.servicos_id, so.quantidade, so.preco, so.subTotal, so.desconto, so.tipo_desconto, s.nome AS serv_nome, s.precoCusto AS serv_preco_custo';
                    if ($hasSoPrecoCusto) {
                        $selectSo .= ', so.preco_custo AS item_preco_custo';
                    }
                    $this->db->select($selectSo);
                    $this->db->from('servicos_os so');
                    $this->db->join('servicos s', 's.idServicos = so.servicos_id', 'left');
                    $this->db->where_in('so.os_id', $osIds);
                    $rowsSo = $this->db->get()->result();

                    $poPorOs = [];
                    foreach ($rowsPo as $po) {
                        $poPorOs[(int) $po->os_id][] = $po;
                    }
                    $soPorOs = [];
                    foreach ($rowsSo as $so) {
                        $soPorOs[(int) $so->os_id][] = $so;
                    }

                    foreach ($osMap as $oid => $os) {
                        $listaPo = $poPorOs[$oid] ?? [];
                        $listaSo = $soPorOs[$oid] ?? [];
                        if (empty($listaPo) && empty($listaSo)) {
                            continue;
                        }

                        $somaLiqItens = 0.0;
                        foreach ($listaPo as $po) {
                            $somaLiqItens += item_valor_liquido($po);
                        }
                        foreach ($listaSo as $so) {
                            $somaLiqItens += item_valor_liquido($so);
                        }
                        $totalDocLiq = $calcDocLiquido($os, $somaLiqItens);
                        $descGeralDoc = max(0.0, round($somaLiqItens - $totalDocLiq, 2));
                        $vd = $os->_vendedor;
                        $regraOs = Vendedores_model::resolverRegraMovimento($vd, $os);
                        $cliNome = html_entity_decode((string) ($os->nomeCliente ?: 'Consumidor Final'), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                        foreach ($listaPo as $po) {
                            if ($tipoItemFiltro !== '' && $tipoItemFiltro !== 'produto') {
                                continue;
                            }
                            $qtd = max(0.0, (float) ($po->quantidade ?: 1));
                            $brutoItem = item_valor_bruto($po);
                            $liqItemSemGeral = item_valor_liquido($po);
                            $descItem = max(0.0, round($brutoItem - $liqItemSemGeral, 2));
                            $rateioDescGeral = ($somaLiqItens > 0.004 && $descGeralDoc > 0.004)
                                ? round($descGeralDoc * ($liqItemSemGeral / $somaLiqItens), 2)
                                : 0.0;
                            $descTotalItem = round($descItem + $rateioDescGeral, 2);
                            $vendaLiquida = max(0.0, round($liqItemSemGeral - $rateioDescGeral, 2));

                            $custoUnit = 0.0;
                            if ($hasPoPrecoCompra && isset($po->item_preco_compra) && (float) $po->item_preco_compra > 0) {
                                $custoUnit = (float) $po->item_preco_compra;
                            } elseif ($hasPvTable && $hasPoVarId && isset($po->var_preco_compra) && (float) $po->var_preco_compra > 0) {
                                $custoUnit = (float) $po->var_preco_compra;
                            } elseif (isset($po->prod_preco_compra) && (float) $po->prod_preco_compra > 0) {
                                $custoUnit = (float) $po->prod_preco_compra;
                            }
                            $custoTotal = round($custoUnit * $qtd, 2);
                            $lucroItem = round($vendaLiquida - $custoTotal, 2);
                            $margemPct = $vendaLiquida > 0.004 ? round(($lucroItem / $vendaLiquida) * 100.0, 2) : 0.0;
                            $custoPct = $vendaLiquida > 0.004 ? round(($custoTotal / $vendaLiquida) * 100.0, 2) : 0.0;
                            $comissaoItem = Vendedores_model::calcularComissaoItem($regraOs, 'produto', $vendaLiquida, $lucroItem, $qtd);

                            $nomeItem = html_entity_decode((string) ($po->descricao ?: 'Produto #' . (int) $po->produtos_id), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            if ($hasPoVarNome && ! empty($po->variacao_nome)) {
                                $nomeItem .= ' - ' . html_entity_decode((string) $po->variacao_nome, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            }

                            if ($buscaFiltro !== '') {
                                $hay = mb_strtolower($nomeItem . ' ' . $cliNome . ' os #' . $oid . ' ' . ($vd ? $vd->nome : ''), 'UTF-8');
                                if (strpos($hay, $buscaFiltro) === false) {
                                    continue;
                                }
                            }

                            $docKey = 'os_' . $oid;
                            $docsUnicos[$docKey] = true;
                            $vChave = $garantirGrupoVendedor($vd);
                            $porVendedor[$vChave]['docs'][$docKey] = true;
                            $porVendedor[$vChave]['qtd_itens']++;
                            $porVendedor[$vChave]['faturamento_bruto'] += $brutoItem;
                            $porVendedor[$vChave]['descontos'] += $descTotalItem;
                            $porVendedor[$vChave]['faturamento_liquido'] += $vendaLiquida;
                            $porVendedor[$vChave]['custo_total'] += $custoTotal;
                            $porVendedor[$vChave]['lucro_itens'] += $lucroItem;
                            $porVendedor[$vChave]['comissao_bruta'] += $comissaoItem;

                            $itensResultado[] = [
                                'data' => (string) $os->data_ref,
                                'origem' => 'os',
                                'doc_id' => $oid,
                                'doc_label' => 'O.S. #' . $oid,
                                'doc_url' => site_url('os/visualizar/' . $oid),
                                'cliente' => $cliNome,
                                'vendedor_id' => $vd ? (int) $vd->id : 0,
                                'vendedor_nome' => $vd ? (string) $vd->nome : 'Sem vendedor',
                                'tipo_item' => 'produto',
                                'item' => $nomeItem,
                                'quantidade' => $qtd,
                                'bruto' => round($brutoItem, 2),
                                'desconto' => $descTotalItem,
                                'liquido' => $vendaLiquida,
                                'custo' => $custoTotal,
                                'custo_pct' => $custoPct,
                                'lucro' => $lucroItem,
                                'margem_pct' => $margemPct,
                                'comissao' => $comissaoItem,
                                'comissao_obs' => trim((string) ($os->comissao_obs ?? '')),
                                'regra_personalizada' => $regraOs ? ! empty($regraOs->_regra_personalizada) : false,
                            ];
                        }

                        foreach ($listaSo as $so) {
                            if ($tipoItemFiltro !== '' && $tipoItemFiltro !== 'servico') {
                                continue;
                            }
                            $qtd = max(0.0, (float) ($so->quantidade ?: 1));
                            $brutoItem = item_valor_bruto($so);
                            $liqItemSemGeral = item_valor_liquido($so);
                            $descItem = max(0.0, round($brutoItem - $liqItemSemGeral, 2));
                            $rateioDescGeral = ($somaLiqItens > 0.004 && $descGeralDoc > 0.004)
                                ? round($descGeralDoc * ($liqItemSemGeral / $somaLiqItens), 2)
                                : 0.0;
                            $descTotalItem = round($descItem + $rateioDescGeral, 2);
                            $vendaLiquida = max(0.0, round($liqItemSemGeral - $rateioDescGeral, 2));

                            $custoUnit = 0.0;
                            if ($hasSoPrecoCusto && isset($so->item_preco_custo) && (float) $so->item_preco_custo > 0) {
                                $custoUnit = (float) $so->item_preco_custo;
                            } elseif (isset($so->serv_preco_custo) && (float) $so->serv_preco_custo > 0) {
                                $custoUnit = (float) $so->serv_preco_custo;
                            }
                            $custoTotal = round($custoUnit * $qtd, 2);
                            $lucroItem = round($vendaLiquida - $custoTotal, 2);
                            $margemPct = $vendaLiquida > 0.004 ? round(($lucroItem / $vendaLiquida) * 100.0, 2) : 0.0;
                            $custoPct = $vendaLiquida > 0.004 ? round(($custoTotal / $vendaLiquida) * 100.0, 2) : 0.0;
                            $comissaoItem = Vendedores_model::calcularComissaoItem($regraOs, 'servico', $vendaLiquida, $lucroItem, $qtd);

                            $nomeItem = html_entity_decode((string) ($so->serv_nome ?: 'Serviço #' . (int) $so->servicos_id), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                            if ($buscaFiltro !== '') {
                                $hay = mb_strtolower($nomeItem . ' ' . $cliNome . ' os #' . $oid . ' ' . ($vd ? $vd->nome : ''), 'UTF-8');
                                if (strpos($hay, $buscaFiltro) === false) {
                                    continue;
                                }
                            }

                            $docKey = 'os_' . $oid;
                            $docsUnicos[$docKey] = true;
                            $vChave = $garantirGrupoVendedor($vd);
                            $porVendedor[$vChave]['docs'][$docKey] = true;
                            $porVendedor[$vChave]['qtd_itens']++;
                            $porVendedor[$vChave]['faturamento_bruto'] += $brutoItem;
                            $porVendedor[$vChave]['descontos'] += $descTotalItem;
                            $porVendedor[$vChave]['faturamento_liquido'] += $vendaLiquida;
                            $porVendedor[$vChave]['custo_total'] += $custoTotal;
                            $porVendedor[$vChave]['lucro_itens'] += $lucroItem;
                            $porVendedor[$vChave]['comissao_bruta'] += $comissaoItem;

                            $itensResultado[] = [
                                'data' => (string) $os->data_ref,
                                'origem' => 'os',
                                'doc_id' => $oid,
                                'doc_label' => 'O.S. #' . $oid,
                                'doc_url' => site_url('os/visualizar/' . $oid),
                                'cliente' => $cliNome,
                                'vendedor_id' => $vd ? (int) $vd->id : 0,
                                'vendedor_nome' => $vd ? (string) $vd->nome : 'Sem vendedor',
                                'tipo_item' => 'servico',
                                'item' => $nomeItem,
                                'quantidade' => $qtd,
                                'bruto' => round($brutoItem, 2),
                                'desconto' => $descTotalItem,
                                'liquido' => $vendaLiquida,
                                'custo' => $custoTotal,
                                'custo_pct' => $custoPct,
                                'lucro' => $lucroItem,
                                'margem_pct' => $margemPct,
                                'comissao' => $comissaoItem,
                                'comissao_obs' => trim((string) ($os->comissao_obs ?? '')),
                                'regra_personalizada' => $regraOs ? ! empty($regraOs->_regra_personalizada) : false,
                            ];
                        }
                    }
                }
            }
        }

        // 3. AVARIAS (perdas sem retorno ao estoque)
        if ($this->db->table_exists('vendas_itens_cancelados') && ($tipoItemFiltro === '' || $tipoItemFiltro === 'produto')) {
            $this->db->select('vic.*, p.descricao AS produto_descricao, v.vendedores_id AS v_vendedor_id, v.usuarios_id AS v_usuario_id, o.vendedores_id AS o_vendedor_id, o.usuarios_id AS o_usuario_id');
            $this->db->from('vendas_itens_cancelados vic');
            $this->db->join('produtos p', 'p.idProdutos = vic.produtos_id', 'left');
            $this->db->join('vendas v', 'v.idVendas = vic.vendas_id', 'left');
            $this->db->join('os o', 'o.idOs = vic.os_id', 'left');
            $this->db->where('vic.retornou_estoque', 0);
            $this->db->where('DATE(vic.criado_em) >=', $dataInicial);
            $this->db->where('DATE(vic.criado_em) <=', $dataFinal);
            $this->db->order_by('vic.criado_em', 'DESC');
            $rowsAv = $this->db->get()->result();

            foreach ($rowsAv as $av) {
                $isOsAv = ! empty($av->os_id) && empty($av->vendas_id);
                if ($origemFiltro === 'venda' && $isOsAv) {
                    continue;
                }
                if ($origemFiltro === 'os' && ! $isOsAv) {
                    continue;
                }

                $vdAv = $isOsAv
                    ? $resolverVendedor($av->o_vendedor_id ?? null, $av->o_usuario_id ?? null)
                    : $resolverVendedor($av->v_vendedor_id ?? null, $av->v_usuario_id ?? null);
                if (! $passaFiltroVendedor($vdAv)) {
                    continue;
                }

                $prodAv = html_entity_decode((string) ($av->produto_descricao ?? 'Produto'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (! empty($av->variacao_nome)) {
                    $prodAv .= ' - ' . html_entity_decode((string) $av->variacao_nome, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
                $docIdAv = $isOsAv ? (int) $av->os_id : (int) $av->vendas_id;
                $docLabelAv = $docIdAv > 0 ? (($isOsAv ? 'O.S. #' : 'Venda #') . $docIdAv) : '—';

                if ($buscaFiltro !== '') {
                    $hayAv = mb_strtolower($prodAv . ' ' . $docLabelAv . ' ' . ($vdAv ? $vdAv->nome : '') . ' ' . ($av->observacao ?? ''), 'UTF-8');
                    if (strpos($hayAv, $buscaFiltro) === false) {
                        continue;
                    }
                }

                $custoAv = round(max(0.0, (float) ($av->custo_total ?? 0)), 2);
                $vChave = $garantirGrupoVendedor($vdAv);
                $porVendedor[$vChave]['avarias_total'] += $custoAv;
                $porVendedor[$vChave]['avarias_qtd']++;

                $avariasResultado[] = [
                    'data' => ! empty($av->criado_em) ? date('Y-m-d', strtotime((string) $av->criado_em)) : '',
                    'origem' => $isOsAv ? 'os' : 'venda',
                    'doc_id' => $docIdAv,
                    'doc_label' => $docLabelAv,
                    'doc_url' => $docIdAv > 0 ? site_url(($isOsAv ? 'os/visualizar/' : 'vendas/visualizar/') . $docIdAv) : '',
                    'vendedor_id' => $vdAv ? (int) $vdAv->id : 0,
                    'vendedor_nome' => $vdAv ? (string) $vdAv->nome : 'Sem vendedor',
                    'produto' => $prodAv,
                    'quantidade' => (float) ($av->quantidade ?? 0),
                    'motivo' => (string) ($av->motivo ?? 'avaria'),
                    'custo_total' => $custoAv,
                    'observacao' => trim((string) ($av->observacao ?? '')),
                ];
            }
        }

        // Consolida resumo por vendedor e global
        $resumo = [
            'faturamento_bruto' => 0.0,
            'descontos_total' => 0.0,
            'desconto_pct' => 0.0,
            'faturamento_liquido' => 0.0,
            'custo_total' => 0.0,
            'custo_pct' => 0.0,
            'lucro_itens' => 0.0,
            'margem_itens_pct' => 0.0,
            'avarias_total' => 0.0,
            'avarias_qtd' => count($avariasResultado),
            'comissao_total' => 0.0,
            'abater_lucro_comissao' => $abaterLucroComissao,
            'metas_ativo' => $metasAtivo,
            'lucro_liquido_loja' => 0.0,
            'margem_final_pct' => 0.0,
            'qtd_docs' => count($docsUnicos),
            'qtd_itens' => count($itensResultado),
        ];

        $lancamentosPorVendedor = [];
        if ($this->db->table_exists('comissoes_lancamentos') && $this->db->table_exists('lancamentos')) {
            $clRows = $this->db->select('cl.vendedores_id, cl.lancamentos_id, cl.valor')
                ->from('comissoes_lancamentos cl')
                ->join('lancamentos l', 'l.idLancamentos = cl.lancamentos_id', 'inner')
                ->where('cl.data_inicial', $dataInicial)
                ->where('cl.data_final', $dataFinal)
                ->order_by('cl.id', 'DESC')
                ->get()
                ->result();
            foreach ($clRows as $clr) {
                $vIdCl = (int) $clr->vendedores_id;
                if (! isset($lancamentosPorVendedor[$vIdCl])) {
                    $lancamentosPorVendedor[$vIdCl] = [
                        'id' => (int) $clr->lancamentos_id,
                        'valor' => round((float) $clr->valor, 2),
                    ];
                }
            }
        }

        $porVendedorFinal = [];
        foreach ($porVendedor as $pv) {
            $pv['qtd_docs'] = count($pv['docs']);
            unset($pv['docs']);

            $pv['faturamento_bruto'] = round($pv['faturamento_bruto'], 2);
            $pv['descontos'] = round($pv['descontos'], 2);
            $pv['faturamento_liquido'] = round($pv['faturamento_liquido'], 2);
            $pv['custo_total'] = round($pv['custo_total'], 2);
            $pv['lucro_itens'] = round($pv['lucro_itens'], 2);
            $pv['avarias_total'] = round($pv['avarias_total'], 2);
            $pv['comissao_bruta'] = round($pv['comissao_bruta'], 2);

            $abatimento = (! empty($pv['descontar_avarias']) && $pv['avarias_total'] > 0.004)
                ? min($pv['comissao_bruta'], $pv['avarias_total'])
                : 0.0;
            $pv['abatimento_avarias'] = round($abatimento, 2);
            $pv['comissao_devida'] = round(max(0.0, $pv['comissao_bruta'] - $pv['abatimento_avarias']), 2);
            $pv['lucro_liquido_loja'] = $abaterLucroComissao
                ? round($pv['lucro_itens'] - $pv['avarias_total'] - $pv['comissao_devida'], 2)
                : round($pv['lucro_itens'] - $pv['avarias_total'], 2);
            $pv['margem_pct'] = $pv['faturamento_liquido'] > 0.004
                ? round(($pv['lucro_itens'] / $pv['faturamento_liquido']) * 100.0, 2)
                : 0.0;
            $metaBaseVal = ($pv['meta_tipo'] === 'lucro') ? $pv['lucro_itens'] : $pv['faturamento_liquido'];
            $pv['meta_realizado'] = round($metaBaseVal, 2);
            $pv['meta_pct'] = ($pv['meta_valor'] > 0.004)
                ? round(($metaBaseVal / $pv['meta_valor']) * 100.0, 1)
                : 0.0;
            if (isset($lancamentosPorVendedor[(int) $pv['vendedor_id']])) {
                $pv['lancamento_financeiro_id'] = $lancamentosPorVendedor[(int) $pv['vendedor_id']]['id'];
                $pv['lancamento_financeiro_valor'] = $lancamentosPorVendedor[(int) $pv['vendedor_id']]['valor'];
            }

            $resumo['faturamento_bruto'] += $pv['faturamento_bruto'];
            $resumo['descontos_total'] += $pv['descontos'];
            $resumo['faturamento_liquido'] += $pv['faturamento_liquido'];
            $resumo['custo_total'] += $pv['custo_total'];
            $resumo['lucro_itens'] += $pv['lucro_itens'];
            $resumo['avarias_total'] += $pv['avarias_total'];
            $resumo['comissao_total'] += $pv['comissao_devida'];

            $porVendedorFinal[] = $pv;
        }

        usort($porVendedorFinal, static function ($a, $b) {
            if ($b['faturamento_liquido'] != $a['faturamento_liquido']) {
                return $b['faturamento_liquido'] <=> $a['faturamento_liquido'];
            }
            return strcmp($a['nome'], $b['nome']);
        });

        usort($itensResultado, static function ($a, $b) {
            $cmp = strcmp($b['data'], $a['data']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return $b['doc_id'] <=> $a['doc_id'];
        });

        $resumo['faturamento_bruto'] = round($resumo['faturamento_bruto'], 2);
        $resumo['descontos_total'] = round($resumo['descontos_total'], 2);
        $resumo['faturamento_liquido'] = round($resumo['faturamento_liquido'], 2);
        $resumo['custo_total'] = round($resumo['custo_total'], 2);
        $resumo['lucro_itens'] = round($resumo['lucro_itens'], 2);
        $resumo['avarias_total'] = round($resumo['avarias_total'], 2);
        $resumo['comissao_total'] = round($resumo['comissao_total'], 2);
        $resumo['desconto_pct'] = $resumo['faturamento_bruto'] > 0.004
            ? round(($resumo['descontos_total'] / $resumo['faturamento_bruto']) * 100.0, 2)
            : 0.0;
        $resumo['custo_pct'] = $resumo['faturamento_liquido'] > 0.004
            ? round(($resumo['custo_total'] / $resumo['faturamento_liquido']) * 100.0, 2)
            : 0.0;
        $resumo['margem_itens_pct'] = $resumo['faturamento_liquido'] > 0.004
            ? round(($resumo['lucro_itens'] / $resumo['faturamento_liquido']) * 100.0, 2)
            : 0.0;
        $resumo['lucro_liquido_loja'] = $abaterLucroComissao
            ? round($resumo['lucro_itens'] - $resumo['avarias_total'] - $resumo['comissao_total'], 2)
            : round($resumo['lucro_itens'] - $resumo['avarias_total'], 2);
        $resumo['margem_final_pct'] = $resumo['faturamento_liquido'] > 0.004
            ? round(($resumo['lucro_liquido_loja'] / $resumo['faturamento_liquido']) * 100.0, 2)
            : 0.0;

        return [
            'resumo' => $resumo,
            'por_vendedor' => $porVendedorFinal,
            'itens' => $itensResultado,
            'avarias' => $avariasResultado,
            'vendedores_lista' => $todosVendedores,
        ];
    }

    /**
     * Resumo executivo rápido para a Central de Relatórios.
     */
    public function resumoCentralRelatorios(string $mesInicio, string $mesFim, array $perms): array
    {
        $out = [
            'faturamento_mes' => 0.0,
            'lucro_mes' => 0.0,
            'margem_mes_pct' => 0.0,
            'qtd_docs_mes' => 0,
            'ticket_medio' => 0.0,
            'estoque_minimo' => 0,
            'estoque_parado' => 0,
            'capital_parado' => 0.0,
            'a_receber_mes' => 0.0,
            'a_pagar_mes' => 0.0,
        ];

        $podeDesempenho = ! empty($perms['rVenda']) || ! empty($perms['rOs']) || ! empty($perms['rProduto']) || ! empty($perms['rFinanceiro']);
        if ($podeDesempenho) {
            $erp = $this->desempenhoErpRelatorio([
                'dataInicial' => $mesInicio,
                'dataFinal' => $mesFim,
                'situacao' => 'todos_ativos',
                'dias_parado' => 30,
            ]);
            $r = $erp['resumo'] ?? [];
            $out['faturamento_mes'] = (float) ($r['faturamento_liquido'] ?? 0);
            $out['lucro_mes'] = (float) ($r['lucro_bruto'] ?? 0);
            $out['margem_mes_pct'] = (float) ($r['margem_bruta_pct'] ?? 0);
            $out['qtd_docs_mes'] = (int) ($r['qtd_documentos'] ?? 0);
            $out['ticket_medio'] = (float) ($r['ticket_medio'] ?? 0);
            $out['estoque_parado'] = (int) ($r['qtd_produtos_parados'] ?? 0);
            $out['capital_parado'] = (float) ($r['capital_parado_total'] ?? 0);
        }

        if (! empty($perms['rProduto'])) {
            $out['estoque_minimo'] = count($this->produtosRapidMin());
        }

        if (! empty($perms['rFinanceiro']) && $this->db->table_exists('lancamentos')) {
            $exprLiq = 'CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END';
            $rowFin = $this->db->query(
                "SELECT
                    SUM(CASE WHEN tipo = 'receita' AND baixado = 0 THEN {$exprLiq} ELSE 0 END) AS a_receber,
                    SUM(CASE WHEN tipo = 'despesa' AND baixado = 0 AND COALESCE(cliente_fornecedor, '') != 'Custo Automático' THEN {$exprLiq} ELSE 0 END) AS a_pagar
                 FROM lancamentos
                 WHERE data_vencimento >= ? AND data_vencimento <= ?",
                [$mesInicio, $mesFim]
            )->row_array() ?: [];
            $out['a_receber_mes'] = round((float) ($rowFin['a_receber'] ?? 0), 2);
            $out['a_pagar_mes'] = round((float) ($rowFin['a_pagar'] ?? 0), 2);
        }

        return $out;
    }

    /**
     * Relatório gerencial ERP: Mais Vendidos, Mais Lucrativos, Curva ABC,
     * Estoque Parado, Top Clientes, Formas de Pagamento, Evolução Diária e DRE.
     */
    public function desempenhoErpRelatorio(array $filtros): array
    {
        $dataInicial = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filtros['dataInicial'] ?? ''))
            ? (string) $filtros['dataInicial']
            : date('Y-m-01');
        $dataFinal = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filtros['dataFinal'] ?? ''))
            ? (string) $filtros['dataFinal']
            : date('Y-m-d');
        if ($dataFinal < $dataInicial) {
            [$dataInicial, $dataFinal] = [$dataFinal, $dataInicial];
        }

        $origem = in_array((string) ($filtros['origem'] ?? ''), ['venda', 'os'], true) ? (string) $filtros['origem'] : '';
        $situacao = in_array((string) ($filtros['situacao'] ?? ''), ['faturados', 'todos_ativos'], true) ? (string) $filtros['situacao'] : 'todos_ativos';
        $categoria = trim((string) ($filtros['categoria'] ?? ''));
        $diasParado = max(7, min(365, (int) ($filtros['dias_parado'] ?? 30)));
        $busca = mb_strtolower(trim((string) ($filtros['busca'] ?? '')), 'UTF-8');

        $hasVarTable = $this->db->table_exists('produtos_variacoes');
        $hasVarVenda = $this->db->field_exists('variacao_id', 'itens_de_vendas');
        $hasVarNomeVenda = $this->db->field_exists('variacao_nome', 'itens_de_vendas');
        $hasCustoVenda = $this->db->field_exists('preco_compra', 'itens_de_vendas');
        $hasVarOs = $this->db->field_exists('variacao_id', 'produtos_os');
        $hasVarNomeOs = $this->db->field_exists('variacao_nome', 'produtos_os');
        $hasCustoOs = $this->db->field_exists('preco_compra', 'produtos_os');
        $hasCatProd = $this->db->field_exists('categoria', 'produtos');
        $hasAtivoProd = $this->db->field_exists('ativo', 'produtos');
        $hasCtrlEstProd = $this->db->field_exists('controla_estoque', 'produtos');
        $hasTemVarProd = $this->db->field_exists('tem_variacoes', 'produtos');
        $hasDataFatOs = $this->db->field_exists('data_faturamento', 'os');
        $hasCustoServOs = $this->db->field_exists('preco_custo', 'servicos_os');
        $hasCustoServ = $this->db->field_exists('precoCusto', 'servicos');

        $categoriasLista = [];
        if ($hasCatProd) {
            $catRows = $this->db->query(
                "SELECT DISTINCT TRIM(categoria) AS cat FROM produtos WHERE categoria IS NOT NULL AND TRIM(categoria) != '' ORDER BY cat ASC"
            )->result_array();
            foreach ($catRows as $cr) {
                $categoriasLista[] = (string) $cr['cat'];
            }
        }

        $prodSelect = 'idProdutos, descricao, precoCompra, precoVenda, estoque'
            . ($hasCatProd ? ', categoria' : ", '' AS categoria")
            . ($hasAtivoProd ? ', COALESCE(ativo, 1) AS ativo' : ', 1 AS ativo')
            . ($hasCtrlEstProd ? ', COALESCE(controla_estoque, 1) AS controla_estoque' : ', 1 AS controla_estoque')
            . ($hasTemVarProd ? ', COALESCE(tem_variacoes, 0) AS tem_variacoes' : ', 0 AS tem_variacoes');
        $prodsRaw = $this->db->select($prodSelect, false)->get('produtos')->result_array();
        $prodsMap = [];
        foreach ($prodsRaw as $pr) {
            $prodsMap[(int) $pr['idProdutos']] = $pr;
        }

        $varsMap = [];
        $varsByProd = [];
        if ($hasVarTable) {
            $varsRaw = $this->db->get('produtos_variacoes')->result_array();
            foreach ($varsRaw as $vr) {
                $vid = (int) $vr['id'];
                $pid = (int) $vr['produtos_id'];
                $varsMap[$vid] = $vr;
                $varsByProd[$pid][] = $vr;
            }
        }

        $produtosAgg = [];
        $clientesAgg = [];
        $evolucaoAgg = [];
        $docsContados = [];

        $faturamentoBrutoProd = 0.0;
        $faturamentoBrutoServ = 0.0;
        $descontosTotal = 0.0;
        $faturamentoLiquidoProd = 0.0;
        $faturamentoLiquidoServ = 0.0;
        $custoTotalProd = 0.0;
        $custoTotalServ = 0.0;
        $qtdItensTotal = 0.0;

        $addEvolucao = static function (string $dia, float $fat, float $lucro) use (&$evolucaoAgg) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dia)) {
                return;
            }
            if (! isset($evolucaoAgg[$dia])) {
                $evolucaoAgg[$dia] = ['data' => $dia, 'faturamento' => 0.0, 'lucro' => 0.0];
            }
            $evolucaoAgg[$dia]['faturamento'] += $fat;
            $evolucaoAgg[$dia]['lucro'] += $lucro;
        };

        $addCliente = static function (int $cid, string $nome, string $docKey, string $dia, float $fat, float $custo) use (&$clientesAgg) {
            $key = $cid > 0 ? ('c:' . $cid) : ('n:' . mb_strtolower(trim($nome ?: 'Avulso'), 'UTF-8'));
            if (! isset($clientesAgg[$key])) {
                $clientesAgg[$key] = [
                    'clientes_id' => $cid,
                    'nome' => trim($nome) !== '' ? trim($nome) : 'Consumidor / Avulso',
                    'docs' => [],
                    'faturamento' => 0.0,
                    'custo' => 0.0,
                    'lucro' => 0.0,
                    'ultima_compra' => $dia,
                ];
            }
            $clientesAgg[$key]['docs'][$docKey] = true;
            $clientesAgg[$key]['faturamento'] += $fat;
            $clientesAgg[$key]['custo'] += $custo;
            $clientesAgg[$key]['lucro'] += ($fat - $custo);
            if ($dia > $clientesAgg[$key]['ultima_compra']) {
                $clientesAgg[$key]['ultima_compra'] = $dia;
            }
        };

        if ($origem === '' || $origem === 'venda') {
            $condSitVenda = $situacao === 'faturados' ? 'AND v.faturado = 1' : '';
            $selVarV = ($hasVarVenda ? 'iv.variacao_id' : '0') . ' AS variacao_id';
            $selVarNomeV = ($hasVarNomeVenda ? "COALESCE(iv.variacao_nome, '')" : "''") . ' AS variacao_nome';
            $selCustoV = ($hasCustoVenda ? 'iv.preco_compra' : 'NULL') . ' AS item_custo';
            $vendasRows = $this->db->query(
                "SELECT
                    v.idVendas AS doc_id,
                    v.dataVenda AS data_doc,
                    v.clientes_id,
                    COALESCE(c.nomeCliente, '') AS nome_cliente,
                    v.valorTotal AS doc_bruto,
                    v.valor_desconto AS doc_liq,
                    iv.produtos_id,
                    iv.quantidade,
                    iv.preco,
                    iv.subTotal,
                    {$selVarV},
                    {$selVarNomeV},
                    {$selCustoV}
                 FROM vendas v
                 INNER JOIN itens_de_vendas iv ON iv.vendas_id = v.idVendas
                 LEFT JOIN clientes c ON c.idClientes = v.clientes_id
                 WHERE v.dataVenda >= ?
                   AND v.dataVenda <= ?
                   AND LOWER(COALESCE(v.status, '')) != 'cancelado'
                   {$condSitVenda}
                 ORDER BY v.idVendas ASC",
                [$dataInicial, $dataFinal]
            )->result_array();

            $byVenda = [];
            foreach ($vendasRows as $r) {
                $byVenda[(int) $r['doc_id']][] = $r;
            }
            foreach ($byVenda as $docId => $linhas) {
                $somaItens = 0.0;
                foreach ($linhas as $ln) {
                    $qtd = max(0.0, (float) ($ln['quantidade'] ?? 0));
                    $sub = (float) ($ln['subTotal'] ?? 0);
                    $somaItens += $sub > 0 ? $sub : ((float) ($ln['preco'] ?? 0) * $qtd);
                }
                $docLiqRaw = (float) ($linhas[0]['doc_liq'] ?? 0);
                $fatorDesc = ($docLiqRaw > 0 && $somaItens > 0.004 && $docLiqRaw < $somaItens) ? ($docLiqRaw / $somaItens) : 1.0;

                foreach ($linhas as $ln) {
                    $pid = (int) ($ln['produtos_id'] ?? 0);
                    $vid = (int) ($ln['variacao_id'] ?? 0);
                    $pInfo = $prodsMap[$pid] ?? null;
                    $vInfo = ($vid > 0 && isset($varsMap[$vid])) ? $varsMap[$vid] : null;
                    $catItem = trim((string) ($pInfo['categoria'] ?? ''));
                    if ($categoria !== '' && strcasecmp($catItem, $categoria) !== 0) {
                        continue;
                    }
                    $descBase = (string) ($pInfo['descricao'] ?? ('Produto #' . $pid));
                    $vNome = trim((string) ($ln['variacao_nome'] ?: ($vInfo['nome'] ?? '')));
                    $labelBusca = mb_strtolower($descBase . ' ' . $vNome . ' ' . $catItem, 'UTF-8');
                    if ($busca !== '' && mb_strpos($labelBusca, $busca) === false) {
                        continue;
                    }

                    $qtd = max(0.0, (float) ($ln['quantidade'] ?? 0));
                    $brutoItem = (float) ($ln['subTotal'] ?? 0);
                    if ($brutoItem <= 0) {
                        $brutoItem = (float) ($ln['preco'] ?? 0) * $qtd;
                    }
                    $liqItem = $brutoItem * $fatorDesc;
                    $descItem = max(0.0, $brutoItem - $liqItem);

                    $custoUnit = 0.0;
                    if ($ln['item_custo'] !== null && (float) $ln['item_custo'] > 0) {
                        $custoUnit = (float) $ln['item_custo'];
                    } elseif ($vInfo && (float) ($vInfo['precoCompra'] ?? 0) > 0) {
                        $custoUnit = (float) $vInfo['precoCompra'];
                    } elseif ($pInfo) {
                        $custoUnit = (float) ($pInfo['precoCompra'] ?? 0);
                    }
                    $custoItem = $custoUnit * $qtd;
                    $lucroItem = $liqItem - $custoItem;
                    $dataDoc = (string) ($ln['data_doc'] ?? '');
                    $docKey = 'V:' . $docId;

                    $docsContados[$docKey] = true;
                    $faturamentoBrutoProd += $brutoItem;
                    $descontosTotal += $descItem;
                    $faturamentoLiquidoProd += $liqItem;
                    $custoTotalProd += $custoItem;
                    $qtdItensTotal += $qtd;

                    $addEvolucao($dataDoc, $liqItem, $lucroItem);
                    $addCliente((int) ($ln['clientes_id'] ?? 0), (string) ($ln['nome_cliente'] ?? ''), $docKey, $dataDoc, $liqItem, $custoItem);

                    $pKey = $pid . ':' . ($vid > 0 ? $vid : ($vNome !== '' ? mb_strtolower($vNome, 'UTF-8') : '0'));
                    if (! isset($produtosAgg[$pKey])) {
                        $estAtual = $vInfo ? (int) ($vInfo['estoque'] ?? 0) : (int) ($pInfo['estoque'] ?? 0);
                        $produtosAgg[$pKey] = [
                            'produtos_id' => $pid,
                            'variacao_id' => $vid,
                            'descricao' => $descBase,
                            'variacao_nome' => $vNome,
                            'categoria' => $catItem !== '' ? $catItem : 'Sem categoria',
                            'qtd_vendida' => 0.0,
                            'faturamento_liquido' => 0.0,
                            'custo_total' => 0.0,
                            'lucro' => 0.0,
                            'estoque_atual' => $estAtual,
                            'origem_vendas' => 0.0,
                            'origem_os' => 0.0,
                        ];
                    }
                    $produtosAgg[$pKey]['qtd_vendida'] += $qtd;
                    $produtosAgg[$pKey]['origem_vendas'] += $qtd;
                    $produtosAgg[$pKey]['faturamento_liquido'] += $liqItem;
                    $produtosAgg[$pKey]['custo_total'] += $custoItem;
                    $produtosAgg[$pKey]['lucro'] += $lucroItem;
                }
            }
        }

        if ($origem === '' || $origem === 'os') {
            $condSitOs = $situacao === 'faturados' ? 'AND o.faturado = 1' : '';
            $dataExprOs = $hasDataFatOs ? 'COALESCE(o.data_faturamento, o.dataFinal, o.dataInicial)' : 'COALESCE(o.dataFinal, o.dataInicial)';
            $selVarO = ($hasVarOs ? 'po.variacao_id' : '0') . ' AS variacao_id';
            $selVarNomeO = ($hasVarNomeOs ? "COALESCE(po.variacao_nome, '')" : "''") . ' AS variacao_nome';
            $selCustoO = ($hasCustoOs ? 'po.preco_compra' : 'NULL') . ' AS item_custo';

            $osProds = $this->db->query(
                "SELECT
                    o.idOs AS doc_id,
                    {$dataExprOs} AS data_doc,
                    o.clientes_id,
                    COALESCE(c.nomeCliente, '') AS nome_cliente,
                    o.valorTotal AS doc_bruto,
                    o.valor_desconto AS doc_liq,
                    po.produtos_id,
                    po.quantidade,
                    po.preco,
                    po.subTotal,
                    {$selVarO},
                    {$selVarNomeO},
                    {$selCustoO}
                 FROM os o
                 INNER JOIN produtos_os po ON po.os_id = o.idOs
                 LEFT JOIN clientes c ON c.idClientes = o.clientes_id
                 WHERE {$dataExprOs} >= ?
                   AND {$dataExprOs} <= ?
                   AND LOWER(COALESCE(o.status, '')) != 'cancelado'
                   {$condSitOs}",
                [$dataInicial, $dataFinal]
            )->result_array();

            $selCustoServ = $hasCustoServOs
                ? ($hasCustoServ ? 'COALESCE(NULLIF(so.preco_custo, 0), s.precoCusto, 0)' : 'COALESCE(so.preco_custo, 0)')
                : ($hasCustoServ ? 'COALESCE(s.precoCusto, 0)' : '0');

            $osServs = $this->db->query(
                "SELECT
                    o.idOs AS doc_id,
                    {$dataExprOs} AS data_doc,
                    o.clientes_id,
                    COALESCE(c.nomeCliente, '') AS nome_cliente,
                    o.valorTotal AS doc_bruto,
                    o.valor_desconto AS doc_liq,
                    so.quantidade,
                    so.preco,
                    CASE WHEN COALESCE(so.desconto, 0) > 0 THEN so.subTotal ELSE COALESCE(NULLIF(so.subTotal, 0), so.preco * COALESCE(NULLIF(so.quantidade, 0), 1)) END AS sub_calc,
                    {$selCustoServ} AS custo_unit
                 FROM os o
                 INNER JOIN servicos_os so ON so.os_id = o.idOs
                 LEFT JOIN servicos s ON s.idServicos = so.servicos_id
                 LEFT JOIN clientes c ON c.idClientes = o.clientes_id
                 WHERE {$dataExprOs} >= ?
                   AND {$dataExprOs} <= ?
                   AND LOWER(COALESCE(o.status, '')) != 'cancelado'
                   {$condSitOs}",
                [$dataInicial, $dataFinal]
            )->result_array();

            $osSomaItens = [];
            foreach ($osProds as $r) {
                $did = (int) $r['doc_id'];
                $qtd = max(0.0, (float) ($r['quantidade'] ?? 0));
                $sub = (float) ($r['subTotal'] ?? 0);
                $osSomaItens[$did] = ($osSomaItens[$did] ?? 0.0) + ($sub > 0 ? $sub : ((float) ($r['preco'] ?? 0) * $qtd));
            }
            foreach ($osServs as $r) {
                $did = (int) $r['doc_id'];
                $osSomaItens[$did] = ($osSomaItens[$did] ?? 0.0) + (float) ($r['sub_calc'] ?? 0);
            }

            foreach ($osProds as $ln) {
                $docId = (int) $ln['doc_id'];
                $somaDoc = (float) ($osSomaItens[$docId] ?? 0);
                $docLiqRaw = (float) ($ln['doc_liq'] ?? 0);
                $fatorDesc = ($docLiqRaw > 0 && $somaDoc > 0.004 && $docLiqRaw < $somaDoc) ? ($docLiqRaw / $somaDoc) : 1.0;

                $pid = (int) ($ln['produtos_id'] ?? 0);
                $vid = (int) ($ln['variacao_id'] ?? 0);
                $pInfo = $prodsMap[$pid] ?? null;
                $vInfo = ($vid > 0 && isset($varsMap[$vid])) ? $varsMap[$vid] : null;
                $catItem = trim((string) ($pInfo['categoria'] ?? ''));
                if ($categoria !== '' && strcasecmp($catItem, $categoria) !== 0) {
                    continue;
                }
                $descBase = (string) ($pInfo['descricao'] ?? ('Produto #' . $pid));
                $vNome = trim((string) ($ln['variacao_nome'] ?: ($vInfo['nome'] ?? '')));
                $labelBusca = mb_strtolower($descBase . ' ' . $vNome . ' ' . $catItem, 'UTF-8');
                if ($busca !== '' && mb_strpos($labelBusca, $busca) === false) {
                    continue;
                }

                $qtd = max(0.0, (float) ($ln['quantidade'] ?? 0));
                $brutoItem = (float) ($ln['subTotal'] ?? 0);
                if ($brutoItem <= 0) {
                    $brutoItem = (float) ($ln['preco'] ?? 0) * $qtd;
                }
                $liqItem = $brutoItem * $fatorDesc;
                $descItem = max(0.0, $brutoItem - $liqItem);

                $custoUnit = 0.0;
                if ($ln['item_custo'] !== null && (float) $ln['item_custo'] > 0) {
                    $custoUnit = (float) $ln['item_custo'];
                } elseif ($vInfo && (float) ($vInfo['precoCompra'] ?? 0) > 0) {
                    $custoUnit = (float) $vInfo['precoCompra'];
                } elseif ($pInfo) {
                    $custoUnit = (float) ($pInfo['precoCompra'] ?? 0);
                }
                $custoItem = $custoUnit * $qtd;
                $lucroItem = $liqItem - $custoItem;
                $dataDoc = (string) ($ln['data_doc'] ?? '');
                $docKey = 'O:' . $docId;

                $docsContados[$docKey] = true;
                $faturamentoBrutoProd += $brutoItem;
                $descontosTotal += $descItem;
                $faturamentoLiquidoProd += $liqItem;
                $custoTotalProd += $custoItem;
                $qtdItensTotal += $qtd;

                $addEvolucao($dataDoc, $liqItem, $lucroItem);
                $addCliente((int) ($ln['clientes_id'] ?? 0), (string) ($ln['nome_cliente'] ?? ''), $docKey, $dataDoc, $liqItem, $custoItem);

                $pKey = $pid . ':' . ($vid > 0 ? $vid : ($vNome !== '' ? mb_strtolower($vNome, 'UTF-8') : '0'));
                if (! isset($produtosAgg[$pKey])) {
                    $estAtual = $vInfo ? (int) ($vInfo['estoque'] ?? 0) : (int) ($pInfo['estoque'] ?? 0);
                    $produtosAgg[$pKey] = [
                        'produtos_id' => $pid,
                        'variacao_id' => $vid,
                        'descricao' => $descBase,
                        'variacao_nome' => $vNome,
                        'categoria' => $catItem !== '' ? $catItem : 'Sem categoria',
                        'qtd_vendida' => 0.0,
                        'faturamento_liquido' => 0.0,
                        'custo_total' => 0.0,
                        'lucro' => 0.0,
                        'estoque_atual' => $estAtual,
                        'origem_vendas' => 0.0,
                        'origem_os' => 0.0,
                    ];
                }
                $produtosAgg[$pKey]['qtd_vendida'] += $qtd;
                $produtosAgg[$pKey]['origem_os'] += $qtd;
                $produtosAgg[$pKey]['faturamento_liquido'] += $liqItem;
                $produtosAgg[$pKey]['custo_total'] += $custoItem;
                $produtosAgg[$pKey]['lucro'] += $lucroItem;
            }

            if ($categoria === '' && $busca === '') {
                foreach ($osServs as $ln) {
                    $docId = (int) $ln['doc_id'];
                    $somaDoc = (float) ($osSomaItens[$docId] ?? 0);
                    $docLiqRaw = (float) ($ln['doc_liq'] ?? 0);
                    $fatorDesc = ($docLiqRaw > 0 && $somaDoc > 0.004 && $docLiqRaw < $somaDoc) ? ($docLiqRaw / $somaDoc) : 1.0;

                    $qtd = max(0.0, (float) ($ln['quantidade'] ?? 1));
                    $brutoItem = (float) ($ln['sub_calc'] ?? 0);
                    $liqItem = $brutoItem * $fatorDesc;
                    $descItem = max(0.0, $brutoItem - $liqItem);
                    $custoItem = (float) ($ln['custo_unit'] ?? 0) * ($qtd > 0 ? $qtd : 1);
                    $lucroItem = $liqItem - $custoItem;
                    $dataDoc = (string) ($ln['data_doc'] ?? '');
                    $docKey = 'O:' . $docId;

                    $docsContados[$docKey] = true;
                    $faturamentoBrutoServ += $brutoItem;
                    $descontosTotal += $descItem;
                    $faturamentoLiquidoServ += $liqItem;
                    $custoTotalServ += $custoItem;
                    $addEvolucao($dataDoc, $liqItem, $lucroItem);
                    $addCliente((int) ($ln['clientes_id'] ?? 0), (string) ($ln['nome_cliente'] ?? ''), $docKey, $dataDoc, $liqItem, $custoItem);
                }
            }
        }

        $despesasOperacionais = 0.0;
        $avariasTotal = 0.0;
        $formasPagamento = [];
        if ($this->db->table_exists('lancamentos')) {
            $exprLiq = 'CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto ELSE valor END';
            $hasAvariaCol = $this->db->field_exists('valor_avaria', 'lancamentos');
            $condAvaria = $hasAvariaCol
                ? "(COALESCE(valor_avaria, 0) > 0 OR LOWER(COALESCE(observacoes, '')) LIKE '%avaria%')"
                : "LOWER(COALESCE(observacoes, '')) LIKE '%avaria%'";

            $despRow = $this->db->query(
                "SELECT
                    SUM(CASE WHEN NOT ({$condAvaria}) THEN {$exprLiq} ELSE 0 END) AS despesas_op,
                    SUM(CASE WHEN ({$condAvaria}) THEN " . ($hasAvariaCol ? "COALESCE(NULLIF(valor_avaria, 0), {$exprLiq})" : $exprLiq) . " ELSE 0 END) AS avarias
                 FROM lancamentos
                 WHERE tipo = 'despesa'
                   AND COALESCE(cliente_fornecedor, '') != 'Custo Automático'
                   AND COALESCE(data_pagamento, data_vencimento) >= ?
                   AND COALESCE(data_pagamento, data_vencimento) <= ?",
                [$dataInicial, $dataFinal]
            )->row_array() ?: [];
            $despesasOperacionais = round((float) ($despRow['despesas_op'] ?? 0), 2);
            $avariasTotal = round((float) ($despRow['avarias'] ?? 0), 2);

            $fpRows = $this->db->query(
                "SELECT
                    COALESCE(NULLIF(TRIM(forma_pgto), ''), 'Não informado') AS forma,
                    COUNT(*) AS qtd,
                    SUM({$exprLiq}) AS total
                 FROM lancamentos
                 WHERE tipo = 'receita'
                   AND baixado = 1
                   AND COALESCE(data_pagamento, data_vencimento) >= ?
                   AND COALESCE(data_pagamento, data_vencimento) <= ?
                 GROUP BY forma
                 ORDER BY total DESC",
                [$dataInicial, $dataFinal]
            )->result_array();
            $fpSoma = 0.0;
            foreach ($fpRows as $fp) {
                $fpSoma += (float) ($fp['total'] ?? 0);
            }
            foreach ($fpRows as $fp) {
                $tot = round((float) ($fp['total'] ?? 0), 2);
                $formasPagamento[] = [
                    'forma' => html_entity_decode((string) $fp['forma'], ENT_QUOTES, 'UTF-8'),
                    'qtd' => (int) ($fp['qtd'] ?? 0),
                    'valor_total' => $tot,
                    'participacao_pct' => $fpSoma > 0.004 ? round(($tot / $fpSoma) * 100.0, 2) : 0.0,
                ];
            }
        }

        $fatProdTotal = $faturamentoLiquidoProd;
        $produtosLista = [];
        foreach ($produtosAgg as $p) {
            $p['qtd_vendida'] = round($p['qtd_vendida'], 2);
            $p['faturamento_liquido'] = round($p['faturamento_liquido'], 2);
            $p['custo_total'] = round($p['custo_total'], 2);
            $p['lucro'] = round($p['lucro'], 2);
            $p['preco_medio'] = $p['qtd_vendida'] > 0 ? round($p['faturamento_liquido'] / $p['qtd_vendida'], 2) : 0.0;
            $p['margem_pct'] = $p['faturamento_liquido'] > 0.004 ? round(($p['lucro'] / $p['faturamento_liquido']) * 100.0, 2) : 0.0;
            $p['participacao_pct'] = $fatProdTotal > 0.004 ? round(($p['faturamento_liquido'] / $fatProdTotal) * 100.0, 2) : 0.0;
            $produtosLista[] = $p;
        }

        $maisVendidos = $produtosLista;
        usort($maisVendidos, static function ($a, $b) {
            if ($b['qtd_vendida'] != $a['qtd_vendida']) {
                return $b['qtd_vendida'] <=> $a['qtd_vendida'];
            }
            return $b['faturamento_liquido'] <=> $a['faturamento_liquido'];
        });

        $maisLucrativos = $produtosLista;
        usort($maisLucrativos, static function ($a, $b) {
            if ($b['lucro'] != $a['lucro']) {
                return $b['lucro'] <=> $a['lucro'];
            }
            return $b['margem_pct'] <=> $a['margem_pct'];
        });

        $curvaAbc = $produtosLista;
        usort($curvaAbc, static function ($a, $b) {
            return $b['faturamento_liquido'] <=> $a['faturamento_liquido'];
        });
        $acum = 0.0;
        $abcResumo = [
            'A' => ['qtd' => 0, 'faturamento' => 0.0, 'pct' => 0.0],
            'B' => ['qtd' => 0, 'faturamento' => 0.0, 'pct' => 0.0],
            'C' => ['qtd' => 0, 'faturamento' => 0.0, 'pct' => 0.0],
        ];
        foreach ($curvaAbc as &$itemAbc) {
            $acum += $itemAbc['faturamento_liquido'];
            $acumPct = $fatProdTotal > 0.004 ? ($acum / $fatProdTotal) * 100.0 : 100.0;
            $classe = $acumPct <= 80.0 ? 'A' : ($acumPct <= 95.0 ? 'B' : 'C');
            if ($abcResumo['A']['qtd'] === 0 && $itemAbc['faturamento_liquido'] > 0) {
                $classe = 'A';
            }
            $itemAbc['acumulado_pct'] = round(min(100.0, $acumPct), 2);
            $itemAbc['classe_abc'] = $classe;
            $abcResumo[$classe]['qtd']++;
            $abcResumo[$classe]['faturamento'] += $itemAbc['faturamento_liquido'];
        }
        unset($itemAbc);
        foreach (['A', 'B', 'C'] as $cl) {
            $abcResumo[$cl]['faturamento'] = round($abcResumo[$cl]['faturamento'], 2);
            $abcResumo[$cl]['pct'] = $fatProdTotal > 0.004 ? round(($abcResumo[$cl]['faturamento'] / $fatProdTotal) * 100.0, 2) : 0.0;
        }

        $corteParado = date('Y-m-d', strtotime("-{$diasParado} days"));
        $ultimaSaidaVenda = [];
        $uvRows = $this->db->query(
            "SELECT iv.produtos_id, " . ($hasVarVenda ? 'COALESCE(iv.variacao_id, 0)' : '0') . " AS vid, MAX(v.dataVenda) AS ult
             FROM itens_de_vendas iv
             INNER JOIN vendas v ON v.idVendas = iv.vendas_id
             WHERE LOWER(COALESCE(v.status, '')) != 'cancelado'
             GROUP BY iv.produtos_id, vid"
        )->result_array();
        foreach ($uvRows as $ur) {
            $ultimaSaidaVenda[(int) $ur['produtos_id'] . ':' . (int) $ur['vid']] = (string) $ur['ult'];
        }
        $dataExprOsUlt = $hasDataFatOs ? 'COALESCE(o.data_faturamento, o.dataFinal, o.dataInicial)' : 'COALESCE(o.dataFinal, o.dataInicial)';
        $uoRows = $this->db->query(
            "SELECT po.produtos_id, " . ($hasVarOs ? 'COALESCE(po.variacao_id, 0)' : '0') . " AS vid, MAX({$dataExprOsUlt}) AS ult
             FROM produtos_os po
             INNER JOIN os o ON o.idOs = po.os_id
             WHERE LOWER(COALESCE(o.status, '')) != 'cancelado'
             GROUP BY po.produtos_id, vid"
        )->result_array();
        foreach ($uoRows as $ur) {
            $k = (int) $ur['produtos_id'] . ':' . (int) $ur['vid'];
            $u = (string) $ur['ult'];
            if (! isset($ultimaSaidaVenda[$k]) || $u > $ultimaSaidaVenda[$k]) {
                $ultimaSaidaVenda[$k] = $u;
            }
        }

        $estoqueParado = [];
        $capitalParadoTotal = 0.0;
        $hojeTs = strtotime(date('Y-m-d'));
        foreach ($prodsMap as $pid => $pr) {
            if ((int) ($pr['ativo'] ?? 1) !== 1) {
                continue;
            }
            $catP = trim((string) ($pr['categoria'] ?? ''));
            if ($categoria !== '' && strcasecmp($catP, $categoria) !== 0) {
                continue;
            }
            $varsP = (! empty($pr['tem_variacoes']) && ! empty($varsByProd[$pid])) ? $varsByProd[$pid] : [];
            if (empty($varsP)) {
                if ((int) ($pr['controla_estoque'] ?? 1) !== 1 || (int) ($pr['estoque'] ?? 0) <= 0) {
                    continue;
                }
                $ult = $ultimaSaidaVenda[$pid . ':0'] ?? '';
                if ($ult !== '' && $ult >= $corteParado) {
                    continue;
                }
                $labelBusca = mb_strtolower($pr['descricao'] . ' ' . $catP, 'UTF-8');
                if ($busca !== '' && mb_strpos($labelBusca, $busca) === false) {
                    continue;
                }
                $est = (int) $pr['estoque'];
                $cUnit = (float) ($pr['precoCompra'] ?? 0);
                $vUnit = (float) ($pr['precoVenda'] ?? 0);
                $cap = round($est * $cUnit, 2);
                $capitalParadoTotal += $cap;
                $estoqueParado[] = [
                    'produtos_id' => $pid,
                    'descricao' => (string) $pr['descricao'],
                    'variacao_nome' => '',
                    'categoria' => $catP !== '' ? $catP : 'Sem categoria',
                    'estoque' => $est,
                    'custo_unitario' => round($cUnit, 2),
                    'capital_imobilizado' => $cap,
                    'valor_venda_potencial' => round($est * $vUnit, 2),
                    'ultima_saida' => $ult,
                    'dias_parado' => $ult !== '' ? max(0, (int) floor(($hojeTs - strtotime($ult)) / 86400)) : null,
                ];
            } else {
                foreach ($varsP as $vr) {
                    if ((int) ($vr['controla_estoque'] ?? 1) !== 1 || (int) ($vr['estoque'] ?? 0) <= 0) {
                        continue;
                    }
                    $vid = (int) $vr['id'];
                    $ult = $ultimaSaidaVenda[$pid . ':' . $vid] ?? '';
                    if ($ult !== '' && $ult >= $corteParado) {
                        continue;
                    }
                    $vNome = trim((string) ($vr['nome'] ?? ''));
                    $labelBusca = mb_strtolower($pr['descricao'] . ' ' . $vNome . ' ' . $catP, 'UTF-8');
                    if ($busca !== '' && mb_strpos($labelBusca, $busca) === false) {
                        continue;
                    }
                    $est = (int) $vr['estoque'];
                    $cUnit = (float) ($vr['precoCompra'] ?? 0) > 0 ? (float) $vr['precoCompra'] : (float) ($pr['precoCompra'] ?? 0);
                    $vUnit = (float) ($vr['precoVenda'] ?? 0) > 0 ? (float) $vr['precoVenda'] : (float) ($pr['precoVenda'] ?? 0);
                    $cap = round($est * $cUnit, 2);
                    $capitalParadoTotal += $cap;
                    $estoqueParado[] = [
                        'produtos_id' => $pid,
                        'descricao' => (string) $pr['descricao'],
                        'variacao_nome' => $vNome,
                        'categoria' => $catP !== '' ? $catP : 'Sem categoria',
                        'estoque' => $est,
                        'custo_unitario' => round($cUnit, 2),
                        'capital_imobilizado' => $cap,
                        'valor_venda_potencial' => round($est * $vUnit, 2),
                        'ultima_saida' => $ult,
                        'dias_parado' => $ult !== '' ? max(0, (int) floor(($hojeTs - strtotime($ult)) / 86400)) : null,
                    ];
                }
            }
        }
        usort($estoqueParado, static function ($a, $b) {
            return $b['capital_imobilizado'] <=> $a['capital_imobilizado'];
        });

        $topClientes = [];
        foreach ($clientesAgg as $ca) {
            $qtdDocsCli = count($ca['docs']);
            $topClientes[] = [
                'clientes_id' => $ca['clientes_id'],
                'nome' => $ca['nome'],
                'qtd_compras' => $qtdDocsCli,
                'faturamento_liquido' => round($ca['faturamento'], 2),
                'custo_total' => round($ca['custo'], 2),
                'lucro' => round($ca['lucro'], 2),
                'ticket_medio' => $qtdDocsCli > 0 ? round($ca['faturamento'] / $qtdDocsCli, 2) : 0.0,
                'ultima_compra' => $ca['ultima_compra'],
            ];
        }
        usort($topClientes, static function ($a, $b) {
            return $b['faturamento_liquido'] <=> $a['faturamento_liquido'];
        });

        ksort($evolucaoAgg);
        $evolucaoDiaria = [];
        foreach ($evolucaoAgg as $ev) {
            $evolucaoDiaria[] = [
                'data' => $ev['data'],
                'faturamento' => round($ev['faturamento'], 2),
                'lucro' => round($ev['lucro'], 2),
            ];
        }

        $faturamentoBruto = round($faturamentoBrutoProd + $faturamentoBrutoServ, 2);
        $descontosTotal = round($descontosTotal, 2);
        $faturamentoLiquido = round($faturamentoLiquidoProd + $faturamentoLiquidoServ, 2);
        $custoTotal = round($custoTotalProd + $custoTotalServ, 2);
        $lucroBruto = round($faturamentoLiquido - $custoTotal, 2);
        $resultadoLiquido = round($lucroBruto - $despesasOperacionais - $avariasTotal, 2);
        $qtdDocs = count($docsContados);

        $resumo = [
            'faturamento_bruto' => $faturamentoBruto,
            'descontos' => $descontosTotal,
            'faturamento_liquido' => $faturamentoLiquido,
            'faturamento_produtos' => round($faturamentoLiquidoProd, 2),
            'faturamento_servicos' => round($faturamentoLiquidoServ, 2),
            'custo_total' => $custoTotal,
            'custo_produtos' => round($custoTotalProd, 2),
            'custo_servicos' => round($custoTotalServ, 2),
            'lucro_bruto' => $lucroBruto,
            'margem_bruta_pct' => $faturamentoLiquido > 0.004 ? round(($lucroBruto / $faturamentoLiquido) * 100.0, 2) : 0.0,
            'despesas_operacionais' => $despesasOperacionais,
            'avarias_total' => $avariasTotal,
            'resultado_liquido' => $resultadoLiquido,
            'margem_liquida_pct' => $faturamentoLiquido > 0.004 ? round(($resultadoLiquido / $faturamentoLiquido) * 100.0, 2) : 0.0,
            'qtd_documentos' => $qtdDocs,
            'qtd_itens' => round($qtdItensTotal, 2),
            'ticket_medio' => $qtdDocs > 0 ? round($faturamentoLiquido / $qtdDocs, 2) : 0.0,
            'capital_parado_total' => round($capitalParadoTotal, 2),
            'qtd_produtos_parados' => count($estoqueParado),
        ];

        $dre = [
            ['label' => 'Receita Bruta de Produtos', 'valor' => round($faturamentoBrutoProd, 2), 'tipo' => 'pos'],
            ['label' => 'Receita Bruta de Serviços', 'valor' => round($faturamentoBrutoServ, 2), 'tipo' => 'pos'],
            ['label' => '(-) Descontos Concedidos', 'valor' => -$descontosTotal, 'tipo' => 'neg'],
            ['label' => '(=) Receita Operacional Líquida', 'valor' => $faturamentoLiquido, 'tipo' => 'subtotal'],
            ['label' => '(-) Custo das Mercadorias (CMV)', 'valor' => -round($custoTotalProd, 2), 'tipo' => 'neg'],
            ['label' => '(-) Custo de Serviços', 'valor' => -round($custoTotalServ, 2), 'tipo' => 'neg'],
            ['label' => '(=) Lucro Bruto', 'valor' => $lucroBruto, 'tipo' => 'subtotal'],
            ['label' => '(-) Despesas Operacionais', 'valor' => -$despesasOperacionais, 'tipo' => 'neg'],
            ['label' => '(-) Avarias e Perdas', 'valor' => -$avariasTotal, 'tipo' => 'neg'],
            ['label' => '(=) Resultado Líquido Gerencial', 'valor' => $resultadoLiquido, 'tipo' => 'total'],
        ];

        return [
            'resumo' => $resumo,
            'mais_vendidos' => $maisVendidos,
            'mais_lucrativos' => $maisLucrativos,
            'curva_abc' => $curvaAbc,
            'abc_resumo' => $abcResumo,
            'estoque_parado' => $estoqueParado,
            'top_clientes' => $topClientes,
            'formas_pagamento' => $formasPagamento,
            'evolucao_diaria' => $evolucaoDiaria,
            'dre' => $dre,
            'categorias_lista' => $categoriasLista,
        ];
    }

    // ==================== RELATÓRIOS INTERATIVOS ERP (COM RAIO-X E LINKS) ====================

    private function limparTextoRel(?string $s): string
    {
        $txt = strip_tags((string) $s);
        $txt = html_entity_decode($txt, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $txt = html_entity_decode($txt, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim($txt);
    }

    private function sqlLiquidoLancRel(): string
    {
        return "CASE WHEN COALESCE(valor_desconto, 0) > 0 THEN valor_desconto WHEN COALESCE(desconto, 0) > 0 THEN GREATEST(0, valor - IF(tipo_desconto = 'porcento', (COALESCE(desconto, 0) * valor) / 100, COALESCE(desconto, 0))) ELSE valor END";
    }

    private function calcItemLiquidoRel($row): float
    {
        $qtd = (float) ($row['quantidade'] ?? 0);
        $preco = (float) ($row['preco'] ?? 0);
        $sub = (float) ($row['subTotal'] ?? 0);
        $bruto = $sub > 0 ? $sub : ($qtd * $preco);
        $desc = (float) ($row['desconto'] ?? 0);
        $tipo = (string) ($row['tipo_desconto'] ?? 'real');
        if ($desc > 0) {
            if ($tipo === 'porcento') {
                $bruto = max(0.0, $bruto - ($bruto * $desc / 100.0));
            } else {
                $bruto = max(0.0, $bruto - $desc);
            }
        }

        return round($bruto, 2);
    }

    public function resolverPeriodoFiltro(array $filtros, string $padrao = '30dias'): array
    {
        $hoje = date('Y-m-d');
        $periodo = trim((string) ($filtros['periodo'] ?? ''));
        $ini = trim((string) ($filtros['dataInicial'] ?? ''));
        $fim = trim((string) ($filtros['dataFinal'] ?? ''));

        if ($ini !== '' || $fim !== '') {
            $periodo = 'personalizado';
        } elseif ($periodo === '') {
            $periodo = $padrao;
        }

        switch ($periodo) {
            case 'hoje':
                $ini = $hoje;
                $fim = $hoje;
                $label = 'Hoje';
                break;
            case 'ontem':
                $ont = date('Y-m-d', strtotime('-1 day'));
                $ini = $ont;
                $fim = $ont;
                $label = 'Ontem';
                break;
            case '7dias':
                $ini = date('Y-m-d', strtotime('-6 days'));
                $fim = $hoje;
                $label = 'Últimos 7 dias';
                break;
            case '30dias':
                $ini = date('Y-m-d', strtotime('-29 days'));
                $fim = $hoje;
                $label = 'Últimos 30 dias';
                break;
            case '90dias':
                $ini = date('Y-m-d', strtotime('-89 days'));
                $fim = $hoje;
                $label = 'Últimos 90 dias';
                break;
            case 'mes':
                $ini = date('Y-m-01');
                $fim = date('Y-m-t');
                $label = 'Este mês';
                break;
            case 'mes_anterior':
                $ts = strtotime('first day of last month');
                $ini = date('Y-m-01', $ts);
                $fim = date('Y-m-t', $ts);
                $label = 'Mês anterior';
                break;
            case '12meses':
                $ini = date('Y-m-01', strtotime('-11 months'));
                $fim = $hoje;
                $label = 'Últimos 12 meses';
                break;
            case 'ano':
                $ini = date('Y-01-01');
                $fim = date('Y-12-31');
                $label = 'Este ano';
                break;
            case 'todos':
                $ini = '';
                $fim = '';
                $label = 'Todo o período';
                break;
            case 'personalizado':
            default:
                $periodo = 'personalizado';
                $label = 'Período personalizado';
                break;
        }

        return [
            'periodo' => $periodo,
            'dataInicial' => $ini,
            'dataFinal' => $fim,
            'label' => $label,
        ];
    }

    private function ordenarItensRelatorio(array &$itens, string $sort, string $dir, array $camposTexto = [], array $camposData = []): void
    {
        $mult = ($dir === 'asc') ? 1 : -1;
        $isTexto = in_array($sort, $camposTexto, true);
        $isData = in_array($sort, $camposData, true);
        usort($itens, static function ($a, $b) use ($sort, $mult, $isTexto, $isData) {
            if ($isTexto) {
                $cmp = strcasecmp((string) ($a[$sort] ?? ''), (string) ($b[$sort] ?? ''));
            } elseif ($isData) {
                $da = (string) ($a[$sort] ?? '');
                $db = (string) ($b[$sort] ?? '');
                if ($da === $db) {
                    $cmp = 0;
                } elseif ($da === '') {
                    return 1;
                } elseif ($db === '') {
                    return -1;
                } else {
                    $cmp = strcmp($da, $db);
                }
            } else {
                $cmp = ((float) ($a[$sort] ?? 0)) <=> ((float) ($b[$sort] ?? 0));
            }
            return $cmp * $mult;
        });
    }

    public function relatorioProdutosErp(array $filtros): array
    {
        $per = $this->resolverPeriodoFiltro($filtros, '30dias');
        $ini = $per['dataInicial'];
        $fim = $per['dataFinal'];
        $produtoId = (int) ($filtros['produto_id'] ?? 0);
        $busca = trim((string) ($filtros['busca'] ?? ''));
        $categoria = trim((string) ($filtros['categoria'] ?? ''));
        $estoqueStatus = trim((string) ($filtros['estoque_status'] ?? 'todos'));
        $sortAllowed = ['descricao', 'estoque', 'precoVenda', 'qtd_vendida', 'faturamento', 'lucro', 'margem_pct', 'ultima_saida'];
        $sort = trim((string) ($filtros['sort'] ?? 'faturamento'));
        if (! in_array($sort, $sortAllowed, true)) {
            $sort = 'faturamento';
        }
        $dir = strtolower(trim((string) ($filtros['dir'] ?? 'desc'))) === 'asc' ? 'asc' : 'desc';
        $precoIni = isset($filtros['precoInicial']) && $filtros['precoInicial'] !== null && $filtros['precoInicial'] !== '' ? (float) $filtros['precoInicial'] : null;
        $precoFim = isset($filtros['precoFinal']) && $filtros['precoFinal'] !== null && $filtros['precoFinal'] !== '' ? (float) $filtros['precoFinal'] : null;
        $estIni = isset($filtros['estoqueInicial']) && $filtros['estoqueInicial'] !== null && $filtros['estoqueInicial'] !== '' ? (float) $filtros['estoqueInicial'] : null;
        $estFim = isset($filtros['estoqueFinal']) && $filtros['estoqueFinal'] !== null && $filtros['estoqueFinal'] !== '' ? (float) $filtros['estoqueFinal'] : null;

        $hasAtivo = $this->db->field_exists('ativo', 'produtos');
        $hasCodBarra = $this->db->field_exists('codDeBarra', 'produtos');
        $hasCat = $this->db->field_exists('categoria', 'produtos');
        $hasCtrlEst = $this->db->field_exists('controla_estoque', 'produtos');
        $hasVarTable = $this->db->table_exists('produtos_variacoes') && $this->db->field_exists('tem_variacoes', 'produtos');
        $hasVarVenda = $this->db->field_exists('variacao_nome', 'itens_de_vendas');
        $hasVarIdVenda = $this->db->field_exists('variacao_id', 'itens_de_vendas');
        $hasVarOs = $this->db->field_exists('variacao_nome', 'produtos_os');
        $hasVarIdOs = $this->db->field_exists('variacao_id', 'produtos_os');
        $hasCompraVenda = $this->db->field_exists('preco_compra', 'itens_de_vendas');
        $hasCustoVenda = $this->db->field_exists('preco_custo', 'itens_de_vendas');
        $hasCompraOs = $this->db->field_exists('preco_compra', 'produtos_os');
        $hasCustoOs = $this->db->field_exists('preco_custo', 'produtos_os');
        $hasDescVenda = $this->db->field_exists('desconto', 'itens_de_vendas');
        $hasTipoDescVenda = $this->db->field_exists('tipo_desconto', 'itens_de_vendas');
        $hasDescOs = $this->db->field_exists('desconto', 'produtos_os');
        $hasTipoDescOs = $this->db->field_exists('tipo_desconto', 'produtos_os');

        $varsAgg = [];
        $varsCustoMap = [];
        if ($hasVarTable) {
            $hasVarCtrl = $this->db->field_exists('controla_estoque', 'produtos_variacoes');
            $qVars = $this->db->query(
                'SELECT id, produtos_id, precoCompra, estoque, estoqueMinimo'
                . ($hasVarCtrl ? ', COALESCE(controla_estoque, 1) AS controla_estoque' : ', 1 AS controla_estoque')
                . ' FROM produtos_variacoes'
            );
            if ($qVars !== false) {
                foreach ($qVars->result_array() as $vr) {
                    $vid = (int) $vr['id'];
                    $pidV = (int) $vr['produtos_id'];
                    $varsCustoMap[$vid] = (float) ($vr['precoCompra'] ?? 0);
                    if (! isset($varsAgg[$pidV])) {
                        $varsAgg[$pidV] = ['total_vars' => 0, 'vars_contadas' => 0, 'estoque_contado' => 0.0, 'tem_critica' => false];
                    }
                    $varsAgg[$pidV]['total_vars']++;
                    if ((int) ($vr['controla_estoque'] ?? 1) === 1) {
                        $varsAgg[$pidV]['vars_contadas']++;
                        $vEst = (float) ($vr['estoque'] ?? 0);
                        $varsAgg[$pidV]['estoque_contado'] += $vEst;
                        if ($vEst <= (float) ($vr['estoqueMinimo'] ?? 0)) {
                            $varsAgg[$pidV]['tem_critica'] = true;
                        }
                    }
                }
            }
        }

        $prodsMap = [];
        $categoriasSet = [];
        $selectCols = 'idProdutos, descricao, precoCompra, precoVenda, estoque, estoqueMinimo'
            . ($hasCodBarra ? ', codDeBarra' : ', "" AS codDeBarra')
            . ($hasCat ? ', categoria' : ', "" AS categoria')
            . ($hasCtrlEst ? ', COALESCE(controla_estoque, 1) AS controla_estoque' : ', 1 AS controla_estoque')
            . ($hasVarTable ? ', COALESCE(tem_variacoes, 0) AS tem_variacoes' : ', 0 AS tem_variacoes')
            . ($hasAtivo ? ', COALESCE(ativo, 1) AS ativo' : ', 1 AS ativo');
        $qProds = $this->db->select($selectCols, false)->from('produtos')->order_by('descricao', 'ASC')->get();
        if ($qProds !== false) {
            foreach ($qProds->result_array() as $pr) {
                $pid = (int) $pr['idProdutos'];
                $pr['descricao'] = $this->limparTextoRel($pr['descricao'] ?? '');
                $cat = trim($this->limparTextoRel($pr['categoria'] ?? ''));
                $pr['categoria'] = $cat;
                if ($cat !== '') {
                    $categoriasSet[$cat] = $cat;
                }
                $temVar = ((int) ($pr['tem_variacoes'] ?? 0) === 1 && isset($varsAgg[$pid]) && $varsAgg[$pid]['total_vars'] > 0);
                if ($temVar) {
                    $pr['sempre_estoque'] = ($varsAgg[$pid]['vars_contadas'] === 0);
                    $pr['estoque_exib'] = (float) $varsAgg[$pid]['estoque_contado'];
                    $pr['estoque_critico_calc'] = (! $pr['sempre_estoque'] && $varsAgg[$pid]['tem_critica']);
                } else {
                    $pr['sempre_estoque'] = ((int) ($pr['controla_estoque'] ?? 1) === 0);
                    $pr['estoque_exib'] = (float) ($pr['estoque'] ?? 0);
                    $pr['estoque_critico_calc'] = (! $pr['sempre_estoque'] && $pr['estoque_exib'] <= (float) ($pr['estoqueMinimo'] ?? 0));
                }
                $prodsMap[$pid] = $pr;
            }
        }
        $categoriasLista = array_values($categoriasSet);
        sort($categoriasLista, SORT_NATURAL | SORT_FLAG_CASE);

        // Busca agregada de saídas (vendas + O.S.) no período
        $agg = [];
        $movs = [];
        $prodUnico = ($produtoId > 0 && isset($prodsMap[$produtoId]));

        $dtCondVenda = "LOWER(COALESCE(v.status, '')) <> 'cancelado'";
        $bindsV = [];
        if ($ini !== '') {
            $dtCondVenda .= ' AND DATE(v.dataVenda) >= ?';
            $bindsV[] = $ini;
        }
        if ($fim !== '') {
            $dtCondVenda .= ' AND DATE(v.dataVenda) <= ?';
            $bindsV[] = $fim;
        }
        if ($prodUnico) {
            $dtCondVenda .= ' AND iv.produtos_id = ?';
            $bindsV[] = $produtoId;
        }
        $selV = 'iv.produtos_id, iv.vendas_id AS doc_id, DATE(v.dataVenda) AS data_doc, v.clientes_id, c.nomeCliente AS cliente_nome, iv.quantidade, iv.preco, iv.subTotal'
            . ($hasDescVenda ? ', iv.desconto' : ', 0 AS desconto')
            . ($hasTipoDescVenda ? ', iv.tipo_desconto' : ', "real" AS tipo_desconto')
            . ($hasCompraVenda ? ', iv.preco_compra' : ($hasCustoVenda ? ', iv.preco_custo AS preco_compra' : ', 0 AS preco_compra'))
            . ($hasVarIdVenda ? ', COALESCE(iv.variacao_id, 0) AS variacao_id' : ', 0 AS variacao_id')
            . ($hasVarVenda ? ', iv.variacao_nome' : ', "" AS variacao_nome');
        $qV = $this->db->query(
            "SELECT {$selV} FROM itens_de_vendas iv
             INNER JOIN vendas v ON v.idVendas = iv.vendas_id
             LEFT JOIN clientes c ON c.idClientes = v.clientes_id
             WHERE {$dtCondVenda}
             ORDER BY v.dataVenda DESC, iv.vendas_id DESC",
            $bindsV
        );

        $dtCondOs = "LOWER(COALESCE(o.status, '')) <> 'cancelado'";
        $bindsO = [];
        if ($ini !== '') {
            $dtCondOs .= ' AND DATE(o.dataInicial) >= ?';
            $bindsO[] = $ini;
        }
        if ($fim !== '') {
            $dtCondOs .= ' AND DATE(o.dataInicial) <= ?';
            $bindsO[] = $fim;
        }
        if ($prodUnico) {
            $dtCondOs .= ' AND po.produtos_id = ?';
            $bindsO[] = $produtoId;
        }
        $selO = 'po.produtos_id, po.os_id AS doc_id, DATE(o.dataInicial) AS data_doc, o.clientes_id, c.nomeCliente AS cliente_nome, po.quantidade, po.preco, po.subTotal'
            . ($hasDescOs ? ', po.desconto' : ', 0 AS desconto')
            . ($hasTipoDescOs ? ', po.tipo_desconto' : ', "real" AS tipo_desconto')
            . ($hasCompraOs ? ', po.preco_compra' : ($hasCustoOs ? ', po.preco_custo AS preco_compra' : ', 0 AS preco_compra'))
            . ($hasVarIdOs ? ', COALESCE(po.variacao_id, 0) AS variacao_id' : ', 0 AS variacao_id')
            . ($hasVarOs ? ', po.variacao_nome' : ', "" AS variacao_nome');
        $qO = $this->db->query(
            "SELECT {$selO} FROM produtos_os po
             INNER JOIN os o ON o.idOs = po.os_id
             LEFT JOIN clientes c ON c.idClientes = o.clientes_id
             WHERE {$dtCondOs}
             ORDER BY o.dataInicial DESC, po.os_id DESC",
            $bindsO
        );

        $processarLinhas = function ($res, string $origem) use (&$agg, &$movs, $prodsMap, $varsCustoMap, $prodUnico): void {
            if ($res === false) {
                return;
            }
            foreach ($res->result_array() as $r) {
                $pid = (int) ($r['produtos_id'] ?? 0);
                if ($pid <= 0) {
                    continue;
                }
                $qtd = (float) ($r['quantidade'] ?? 0);
                $liq = $this->calcItemLiquidoRel($r);
                $varId = (int) ($r['variacao_id'] ?? 0);
                $custoUnit = (float) ($r['preco_compra'] ?? 0);
                if ($custoUnit <= 0 && $varId > 0 && isset($varsCustoMap[$varId]) && $varsCustoMap[$varId] > 0) {
                    $custoUnit = $varsCustoMap[$varId];
                }
                if ($custoUnit <= 0 && isset($prodsMap[$pid])) {
                    $custoUnit = (float) ($prodsMap[$pid]['precoCompra'] ?? 0);
                }
                $custoTot = round($custoUnit * $qtd, 2);
                $lucro = round($liq - $custoTot, 2);
                $dataDoc = (string) ($r['data_doc'] ?? '');

                if (! isset($agg[$pid])) {
                    $agg[$pid] = [
                        'qtd_vendida' => 0.0,
                        'qtd_saidas' => 0,
                        'qtd_vendas' => 0,
                        'qtd_os' => 0,
                        'faturamento' => 0.0,
                        'custo_total' => 0.0,
                        'lucro' => 0.0,
                        'ultima_saida' => '',
                    ];
                }
                $agg[$pid]['qtd_vendida'] += $qtd;
                $agg[$pid]['qtd_saidas']++;
                if ($origem === 'venda') {
                    $agg[$pid]['qtd_vendas']++;
                } else {
                    $agg[$pid]['qtd_os']++;
                }
                $agg[$pid]['faturamento'] += $liq;
                $agg[$pid]['custo_total'] += $custoTot;
                $agg[$pid]['lucro'] += $lucro;
                if ($dataDoc !== '' && $dataDoc > $agg[$pid]['ultima_saida']) {
                    $agg[$pid]['ultima_saida'] = $dataDoc;
                }

                if ($prodUnico && $pid === (int) $r['produtos_id']) {
                    $movs[] = [
                        'data' => $dataDoc,
                        'origem' => $origem,
                        'doc_id' => (int) ($r['doc_id'] ?? 0),
                        'clientes_id' => (int) ($r['clientes_id'] ?? 0),
                        'cliente_nome' => $this->limparTextoRel($r['cliente_nome'] ?? 'Consumidor Final') ?: 'Consumidor Final',
                        'variacao_nome' => $this->limparTextoRel($r['variacao_nome'] ?? ''),
                        'quantidade' => round($qtd, 2),
                        'preco_unit' => $qtd > 0 ? round($liq / $qtd, 2) : 0.0,
                        'total_liquido' => $liq,
                        'custo_total' => $custoTot,
                        'lucro' => $lucro,
                        'margem_pct' => $liq > 0 ? round(($lucro / $liq) * 100, 1) : 0.0,
                    ];
                }
            }
        };

        $processarLinhas($qV, 'venda');
        $processarLinhas($qO, 'os');

        if ($prodUnico) {
            usort($movs, static function ($a, $b) {
                $cmp = strcmp($b['data'], $a['data']);
                return $cmp !== 0 ? $cmp : ($b['doc_id'] <=> $a['doc_id']);
            });
            $p = $prodsMap[$produtoId];
            $a = $agg[$produtoId] ?? ['qtd_vendida' => 0, 'qtd_saidas' => 0, 'qtd_vendas' => 0, 'qtd_os' => 0, 'faturamento' => 0, 'custo_total' => 0, 'lucro' => 0, 'ultima_saida' => ''];
            $fat = round((float) $a['faturamento'], 2);
            $cst = round((float) $a['custo_total'], 2);
            $luc = round((float) $a['lucro'], 2);
            $qtdV = round((float) $a['qtd_vendida'], 2);
            $pv = (float) ($p['precoVenda'] ?? 0);
            $pc = (float) ($p['precoCompra'] ?? 0);

            // Evolução para gráfico (por dia se <= 62 dias, por mês caso contrário)
            $useMonth = ($ini === '' || $fim === '' || (strtotime($fim) - strtotime($ini)) > 62 * 86400);
            $serieMap = [];
            foreach ($movs as $mv) {
                if ($mv['data'] === '') {
                    continue;
                }
                $key = $useMonth ? substr($mv['data'], 0, 7) : $mv['data'];
                if (! isset($serieMap[$key])) {
                    $serieMap[$key] = ['label' => $useMonth ? (substr($key, 5, 2) . '/' . substr($key, 2, 2)) : date('d/m', strtotime($key)), 'faturamento' => 0.0, 'lucro' => 0.0, 'qtd' => 0.0];
                }
                $serieMap[$key]['faturamento'] += $mv['total_liquido'];
                $serieMap[$key]['lucro'] += $mv['lucro'];
                $serieMap[$key]['qtd'] += $mv['quantidade'];
            }
            ksort($serieMap);
            $evolucao = [];
            foreach ($serieMap as $sk => $sv) {
                $evolucao[] = [
                    'key' => $sk,
                    'label' => $sv['label'],
                    'faturamento' => round($sv['faturamento'], 2),
                    'lucro' => round($sv['lucro'], 2),
                    'qtd' => round($sv['qtd'], 2),
                ];
            }

            $totalMovs = count($movs);

            return [
                'modo' => 'produto_unico',
                'periodo' => $per,
                'produto' => [
                    'idProdutos' => $produtoId,
                    'descricao' => $p['descricao'],
                    'codDeBarra' => (string) ($p['codDeBarra'] ?? ''),
                    'categoria' => (string) ($p['categoria'] ?? ''),
                    'estoque' => (float) ($p['estoque_exib'] ?? ($p['estoque'] ?? 0)),
                    'estoqueMinimo' => (float) ($p['estoqueMinimo'] ?? 0),
                    'sempre_estoque' => ! empty($p['sempre_estoque']),
                    'precoCompra' => $pc,
                    'precoVenda' => $pv,
                    'margem_cadastro_pct' => $pv > 0 ? round((($pv - $pc) / $pv) * 100, 1) : 0.0,
                ],
                'kpis' => [
                    'qtd_vendida' => $qtdV,
                    'qtd_saidas' => (int) $a['qtd_saidas'],
                    'qtd_vendas' => (int) $a['qtd_vendas'],
                    'qtd_os' => (int) $a['qtd_os'],
                    'faturamento' => $fat,
                    'custo_total' => $cst,
                    'lucro' => $luc,
                    'margem_pct' => $fat > 0 ? round(($luc / $fat) * 100, 1) : 0.0,
                    'preco_medio' => $qtdV > 0 ? round($fat / $qtdV, 2) : 0.0,
                    'ultima_saida' => $a['ultima_saida'],
                ],
                'evolucao' => $evolucao,
                'categorias_lista' => $categoriasLista,
                'total_registros' => $totalMovs,
                'movimentacoes' => array_slice($movs, 0, 250),
            ];
        }

        // Modo Lista
        $buscaLower = mb_strtolower($busca, 'UTF-8');
        $itens = [];
        $kTotalProd = 0;
        $kEstCritico = 0;
        $kCapEstoque = 0.0;
        $kQtdVend = 0.0;
        $kFat = 0.0;
        $kLuc = 0.0;

        foreach ($prodsMap as $pid => $p) {
            if ($categoria !== '' && mb_strtolower(trim((string) ($p['categoria'] ?? '')), 'UTF-8') !== mb_strtolower($categoria, 'UTF-8')) {
                continue;
            }
            if ($buscaLower !== '') {
                $hay = mb_strtolower($p['descricao'] . ' ' . ($p['codDeBarra'] ?? ''), 'UTF-8');
                if (mb_strpos($hay, $buscaLower) === false) {
                    continue;
                }
            }
            $pv = (float) ($p['precoVenda'] ?? 0);
            $pc = (float) ($p['precoCompra'] ?? 0);
            $sempreEst = ! empty($p['sempre_estoque']);
            $est = (float) ($p['estoque_exib'] ?? ($p['estoque'] ?? 0));
            $estMin = (float) ($p['estoqueMinimo'] ?? 0);
            if ($precoIni !== null && $pv < $precoIni) {
                continue;
            }
            if ($precoFim !== null && $pv > $precoFim) {
                continue;
            }
            if (! $sempreEst && $estIni !== null && $est < $estIni) {
                continue;
            }
            if (! $sempreEst && $estFim !== null && $est > $estFim) {
                continue;
            }
            $a = $agg[$pid] ?? ['qtd_vendida' => 0.0, 'qtd_saidas' => 0, 'qtd_vendas' => 0, 'qtd_os' => 0, 'faturamento' => 0.0, 'custo_total' => 0.0, 'lucro' => 0.0, 'ultima_saida' => ''];
            $isMin = ! empty($p['estoque_critico_calc']);
            if ($estoqueStatus === 'minimo' && ! $isMin) {
                continue;
            }
            if ($estoqueStatus === 'com_saida' && $a['qtd_saidas'] === 0) {
                continue;
            }
            if ($estoqueStatus === 'sem_saida' && $a['qtd_saidas'] > 0) {
                continue;
            }

            $fat = round($a['faturamento'], 2);
            $luc = round($a['lucro'], 2);
            $qtdV = round($a['qtd_vendida'], 2);
            $kTotalProd++;
            if ($isMin) {
                $kEstCritico++;
            }
            if (! $sempreEst && $est > 0) {
                $kCapEstoque += $est * $pc;
            }
            $kQtdVend += $qtdV;
            $kFat += $fat;
            $kLuc += $luc;

            $itens[] = [
                'idProdutos' => $pid,
                'descricao' => $p['descricao'],
                'codDeBarra' => (string) ($p['codDeBarra'] ?? ''),
                'categoria' => (string) ($p['categoria'] ?? ''),
                'estoque' => $est,
                'estoqueMinimo' => $estMin,
                'sempre_estoque' => $sempreEst,
                'estoque_critico' => $isMin,
                'precoCompra' => $pc,
                'precoVenda' => $pv,
                'qtd_vendida' => $qtdV,
                'qtd_saidas' => (int) $a['qtd_saidas'],
                'faturamento' => $fat,
                'lucro' => $luc,
                'margem_pct' => $fat > 0 ? round(($luc / $fat) * 100, 1) : 0.0,
                'ultima_saida' => $a['ultima_saida'],
            ];
        }

        usort($itens, static function ($a, $b) use ($sort, $dir) {
            $mult = ($dir === 'asc') ? 1 : -1;
            if ($sort === 'descricao') {
                $cmp = strcasecmp($a['descricao'], $b['descricao']);
            } elseif ($sort === 'estoque') {
                $ea = ! empty($a['sempre_estoque']) ? 999999999.0 : (float) $a['estoque'];
                $eb = ! empty($b['sempre_estoque']) ? 999999999.0 : (float) $b['estoque'];
                $cmp = $ea <=> $eb;
            } elseif ($sort === 'ultima_saida') {
                $da = (string) ($a['ultima_saida'] ?? '');
                $db = (string) ($b['ultima_saida'] ?? '');
                if ($da === $db) {
                    $cmp = 0;
                } elseif ($da === '') {
                    return 1;
                } elseif ($db === '') {
                    return -1;
                } else {
                    $cmp = strcmp($da, $db);
                }
            } else {
                $cmp = ((float) ($a[$sort] ?? 0)) <=> ((float) ($b[$sort] ?? 0));
            }
            if ($cmp === 0) {
                return strcasecmp($a['descricao'], $b['descricao']);
            }
            return $cmp * $mult;
        });

        $totalItens = count($itens);

        return [
            'modo' => 'lista',
            'periodo' => $per,
            'sort' => $sort,
            'dir' => $dir,
            'categorias_lista' => $categoriasLista,
            'kpis' => [
                'total_produtos' => $kTotalProd,
                'estoque_critico' => $kEstCritico,
                'capital_estoque' => round($kCapEstoque, 2),
                'qtd_vendida_periodo' => round($kQtdVend, 2),
                'faturamento_periodo' => round($kFat, 2),
                'lucro_periodo' => round($kLuc, 2),
            ],
            'total_registros' => $totalItens,
            'itens' => array_slice($itens, 0, 250),
        ];
    }

    public function relatorioClientesErp(array $filtros): array
    {
        $per = $this->resolverPeriodoFiltro($filtros, '90dias');
        $ini = $per['dataInicial'];
        $fim = $per['dataFinal'];
        $clienteId = (int) ($filtros['cliente_id'] ?? 0);
        $busca = trim((string) ($filtros['busca'] ?? ''));
        $tipoCli = (string) ($filtros['tipocliente'] ?? 'todos');
        $situacao = (string) ($filtros['situacao'] ?? 'todos');
        $liq = $this->sqlLiquidoLancRel();

        $clisMap = [];
        $qCli = $this->db->select('idClientes, nomeCliente, documento, telefone, celular, email, cidade, estado, fornecedor', false)
            ->from('clientes')
            ->order_by('nomeCliente', 'ASC')
            ->get();
        if ($qCli !== false) {
            foreach ($qCli->result_array() as $cr) {
                $cid = (int) $cr['idClientes'];
                $cr['nomeCliente'] = $this->limparTextoRel($cr['nomeCliente'] ?? '');
                $clisMap[$cid] = $cr;
            }
        }

        $cliUnico = ($clienteId > 0 && isset($clisMap[$clienteId]));
        $agg = [];
        $docs = [];
        $prodsCli = [];
        $lancsCli = [];

        $whereV = "LOWER(COALESCE(v.status, '')) <> 'cancelado'";
        $bindsV = [];
        if ($ini !== '') {
            $whereV .= ' AND DATE(v.dataVenda) >= ?';
            $bindsV[] = $ini;
        }
        if ($fim !== '') {
            $whereV .= ' AND DATE(v.dataVenda) <= ?';
            $bindsV[] = $fim;
        }
        if ($cliUnico) {
            $whereV .= ' AND v.clientes_id = ?';
            $bindsV[] = $clienteId;
        }
        $qV = $this->db->query(
            "SELECT v.idVendas AS doc_id, DATE(v.dataVenda) AS data_doc, v.clientes_id, v.status, v.faturado,
                    CASE WHEN COALESCE(v.valor_desconto, 0) > 0 THEN v.valor_desconto ELSE COALESCE(v.valorTotal, 0) END AS total_doc
             FROM vendas v WHERE {$whereV} ORDER BY v.dataVenda DESC, v.idVendas DESC",
            $bindsV
        );
        if ($qV !== false) {
            foreach ($qV->result_array() as $r) {
                $cid = (int) ($r['clientes_id'] ?? 0);
                if ($cid <= 0) {
                    continue;
                }
                $tot = round((float) ($r['total_doc'] ?? 0), 2);
                $d = (string) ($r['data_doc'] ?? '');
                if (! isset($agg[$cid])) {
                    $agg[$cid] = ['qtd_docs' => 0, 'qtd_vendas' => 0, 'qtd_os' => 0, 'total_gasto' => 0.0, 'em_aberto' => 0.0, 'atrasado' => 0.0, 'ultima_compra' => ''];
                }
                $agg[$cid]['qtd_docs']++;
                $agg[$cid]['qtd_vendas']++;
                $agg[$cid]['total_gasto'] += $tot;
                if ($d > $agg[$cid]['ultima_compra']) {
                    $agg[$cid]['ultima_compra'] = $d;
                }
                if ($cliUnico) {
                    $docs[] = ['origem' => 'venda', 'doc_id' => (int) $r['doc_id'], 'data' => $d, 'status' => (string) ($r['status'] ?? ''), 'faturado' => (int) ($r['faturado'] ?? 0), 'total' => $tot];
                }
            }
        }

        $whereO = "LOWER(COALESCE(o.status, '')) <> 'cancelado'";
        $bindsO = [];
        if ($ini !== '') {
            $whereO .= ' AND DATE(o.dataInicial) >= ?';
            $bindsO[] = $ini;
        }
        if ($fim !== '') {
            $whereO .= ' AND DATE(o.dataInicial) <= ?';
            $bindsO[] = $fim;
        }
        if ($cliUnico) {
            $whereO .= ' AND o.clientes_id = ?';
            $bindsO[] = $clienteId;
        }
        $qO = $this->db->query(
            "SELECT o.idOs AS doc_id, DATE(o.dataInicial) AS data_doc, o.clientes_id, o.status, o.faturado,
                    CASE WHEN COALESCE(o.valor_desconto, 0) > 0 THEN o.valor_desconto ELSE COALESCE(o.valorTotal, 0) END AS total_doc
             FROM os o WHERE {$whereO} ORDER BY o.dataInicial DESC, o.idOs DESC",
            $bindsO
        );
        if ($qO !== false) {
            foreach ($qO->result_array() as $r) {
                $cid = (int) ($r['clientes_id'] ?? 0);
                if ($cid <= 0) {
                    continue;
                }
                $tot = round((float) ($r['total_doc'] ?? 0), 2);
                $d = (string) ($r['data_doc'] ?? '');
                if (! isset($agg[$cid])) {
                    $agg[$cid] = ['qtd_docs' => 0, 'qtd_vendas' => 0, 'qtd_os' => 0, 'total_gasto' => 0.0, 'em_aberto' => 0.0, 'atrasado' => 0.0, 'ultima_compra' => ''];
                }
                $agg[$cid]['qtd_docs']++;
                $agg[$cid]['qtd_os']++;
                $agg[$cid]['total_gasto'] += $tot;
                if ($d > $agg[$cid]['ultima_compra']) {
                    $agg[$cid]['ultima_compra'] = $d;
                }
                if ($cliUnico) {
                    $docs[] = ['origem' => 'os', 'doc_id' => (int) $r['doc_id'], 'data' => $d, 'status' => (string) ($r['status'] ?? ''), 'faturado' => (int) ($r['faturado'] ?? 0), 'total' => $tot];
                }
            }
        }

        // Pendências financeiras (independente do período quando em lista, para mostrar inadimplência real)
        $hoje = date('Y-m-d');
        $sqlPend = "SELECT clientes_id,
                           COALESCE(SUM({$liq}), 0) AS em_aberto,
                           COALESCE(SUM(CASE WHEN DATE(data_vencimento) < ? THEN {$liq} ELSE 0 END), 0) AS atrasado
                    FROM lancamentos
                    WHERE baixado = 0 AND LOWER(TRIM(tipo)) = 'receita' AND clientes_id > 0"
            . ($cliUnico ? ' AND clientes_id = ?' : '')
            . ' GROUP BY clientes_id';
        $qPend = $this->db->query($sqlPend, $cliUnico ? [$hoje, $clienteId] : [$hoje]);
        if ($qPend !== false) {
            foreach ($qPend->result_array() as $rp) {
                $cid = (int) $rp['clientes_id'];
                if (! isset($agg[$cid])) {
                    $agg[$cid] = ['qtd_docs' => 0, 'qtd_vendas' => 0, 'qtd_os' => 0, 'total_gasto' => 0.0, 'em_aberto' => 0.0, 'atrasado' => 0.0, 'ultima_compra' => ''];
                }
                $agg[$cid]['em_aberto'] = round((float) $rp['em_aberto'], 2);
                $agg[$cid]['atrasado'] = round((float) $rp['atrasado'], 2);
            }
        }

        if ($cliUnico) {
            usort($docs, static fn ($a, $b) => strcmp($b['data'], $a['data']));

            // Produtos comprados pelo cliente (Vendas + O.S.)
            $pAgg = [];
            $qPv = $this->db->query(
                "SELECT iv.produtos_id, p.descricao, SUM(iv.quantidade) AS qtd, SUM(COALESCE(NULLIF(iv.subTotal, 0), iv.preco * iv.quantidade)) AS total
                 FROM itens_de_vendas iv
                 INNER JOIN vendas v ON v.idVendas = iv.vendas_id
                 LEFT JOIN produtos p ON p.idProdutos = iv.produtos_id
                 WHERE {$whereV}
                 GROUP BY iv.produtos_id, p.descricao",
                $bindsV
            );
            if ($qPv !== false) {
                foreach ($qPv->result_array() as $r) {
                    $pid = (int) $r['produtos_id'];
                    if (! isset($pAgg[$pid])) {
                        $pAgg[$pid] = ['produtos_id' => $pid, 'descricao' => $this->limparTextoRel($r['descricao'] ?? ('Produto #' . $pid)), 'qtd' => 0.0, 'total' => 0.0];
                    }
                    $pAgg[$pid]['qtd'] += (float) $r['qtd'];
                    $pAgg[$pid]['total'] += (float) $r['total'];
                }
            }
            $qPo = $this->db->query(
                "SELECT po.produtos_id, p.descricao, SUM(po.quantidade) AS qtd, SUM(COALESCE(NULLIF(po.subTotal, 0), po.preco * po.quantidade)) AS total
                 FROM produtos_os po
                 INNER JOIN os o ON o.idOs = po.os_id
                 LEFT JOIN produtos p ON p.idProdutos = po.produtos_id
                 WHERE {$whereO}
                 GROUP BY po.produtos_id, p.descricao",
                $bindsO
            );
            if ($qPo !== false) {
                foreach ($qPo->result_array() as $r) {
                    $pid = (int) $r['produtos_id'];
                    if (! isset($pAgg[$pid])) {
                        $pAgg[$pid] = ['produtos_id' => $pid, 'descricao' => $this->limparTextoRel($r['descricao'] ?? ('Produto #' . $pid)), 'qtd' => 0.0, 'total' => 0.0];
                    }
                    $pAgg[$pid]['qtd'] += (float) $r['qtd'];
                    $pAgg[$pid]['total'] += (float) $r['total'];
                }
            }
            $prodsCli = array_values($pAgg);
            usort($prodsCli, static fn ($a, $b) => $b['total'] <=> $a['total']);

            // Histórico financeiro do cliente
            $qLan = $this->db->query(
                "SELECT idLancamentos, DATE(data_vencimento) AS data_vencimento, descricao, tipo, forma_pgto, baixado, ({$liq}) AS valor_liquido
                 FROM lancamentos WHERE clientes_id = ? ORDER BY data_vencimento DESC, idLancamentos DESC LIMIT 120",
                [$clienteId]
            );
            if ($qLan !== false) {
                foreach ($qLan->result_array() as $rl) {
                    $rl['descricao'] = $this->limparTextoRel($rl['descricao'] ?? '');
                    $rl['vencido'] = ((int) $rl['baixado'] === 0 && $rl['data_vencimento'] !== '' && $rl['data_vencimento'] < $hoje);
                    $lancsCli[] = $rl;
                }
            }

            $a = $agg[$clienteId] ?? ['qtd_docs' => 0, 'qtd_vendas' => 0, 'qtd_os' => 0, 'total_gasto' => 0.0, 'em_aberto' => 0.0, 'atrasado' => 0.0, 'ultima_compra' => ''];
            $totG = round((float) $a['total_gasto'], 2);

            $useMonthCli = ($ini === '' || $fim === '' || (strtotime($fim) - strtotime($ini)) > 62 * 86400);
            $serieCliMap = [];
            foreach ($docs as $dc) {
                if (($dc['data'] ?? '') === '') {
                    continue;
                }
                $key = $useMonthCli ? substr($dc['data'], 0, 7) : $dc['data'];
                if (! isset($serieCliMap[$key])) {
                    $serieCliMap[$key] = ['label' => $useMonthCli ? (substr($key, 5, 2) . '/' . substr($key, 2, 2)) : date('d/m', strtotime($key)), 'total' => 0.0, 'qtd' => 0];
                }
                $serieCliMap[$key]['total'] += (float) ($dc['total'] ?? 0);
                $serieCliMap[$key]['qtd']++;
            }
            ksort($serieCliMap);
            $evolucaoCli = [];
            foreach ($serieCliMap as $sk => $sv) {
                $evolucaoCli[] = [
                    'key' => $sk,
                    'label' => $sv['label'],
                    'total' => round($sv['total'], 2),
                    'qtd' => (int) $sv['qtd'],
                ];
            }

            return [
                'modo' => 'cliente_unico',
                'periodo' => $per,
                'cliente' => $clisMap[$clienteId],
                'evolucao' => $evolucaoCli,
                'kpis' => [
                    'total_gasto' => $totG,
                    'qtd_docs' => (int) $a['qtd_docs'],
                    'qtd_vendas' => (int) $a['qtd_vendas'],
                    'qtd_os' => (int) $a['qtd_os'],
                    'ticket_medio' => $a['qtd_docs'] > 0 ? round($totG / $a['qtd_docs'], 2) : 0.0,
                    'em_aberto' => (float) $a['em_aberto'],
                    'atrasado' => (float) $a['atrasado'],
                    'ultima_compra' => $a['ultima_compra'],
                ],
                'documentos' => array_slice($docs, 0, 200),
                'produtos_comprados' => array_slice($prodsCli, 0, 100),
                'lancamentos' => $lancsCli,
            ];
        }

        // Lista de clientes
        $buscaLower = mb_strtolower($busca, 'UTF-8');
        $itens = [];
        $kTotal = 0;
        $kAtivos = 0;
        $kFat = 0.0;
        $kAberto = 0.0;
        $kAtraso = 0.0;

        foreach ($clisMap as $cid => $c) {
            if ($tipoCli !== 'todos' && $tipoCli !== '' && (string) ((int) ($c['fornecedor'] ?? 0)) !== $tipoCli) {
                continue;
            }
            if ($buscaLower !== '') {
                $hay = mb_strtolower($c['nomeCliente'] . ' ' . ($c['documento'] ?? '') . ' ' . ($c['email'] ?? '') . ' ' . ($c['celular'] ?? ''), 'UTF-8');
                if (mb_strpos($hay, $buscaLower) === false) {
                    continue;
                }
            }
            $a = $agg[$cid] ?? ['qtd_docs' => 0, 'qtd_vendas' => 0, 'qtd_os' => 0, 'total_gasto' => 0.0, 'em_aberto' => 0.0, 'atrasado' => 0.0, 'ultima_compra' => ''];
            if ($situacao === 'com_compras' && $a['qtd_docs'] === 0) {
                continue;
            }
            if ($situacao === 'sem_compras' && $a['qtd_docs'] > 0) {
                continue;
            }
            if ($situacao === 'com_pendencia' && $a['em_aberto'] <= 0.004) {
                continue;
            }
            $totG = round((float) $a['total_gasto'], 2);
            $kTotal++;
            if ($a['qtd_docs'] > 0) {
                $kAtivos++;
            }
            $kFat += $totG;
            $kAberto += (float) $a['em_aberto'];
            $kAtraso += (float) $a['atrasado'];
            $itens[] = [
                'idClientes' => $cid,
                'nomeCliente' => $c['nomeCliente'],
                'documento' => (string) ($c['documento'] ?? ''),
                'celular' => (string) ($c['celular'] ?: ($c['telefone'] ?? '')),
                'fornecedor' => (int) ($c['fornecedor'] ?? 0),
                'qtd_docs' => (int) $a['qtd_docs'],
                'total_gasto' => $totG,
                'ticket_medio' => $a['qtd_docs'] > 0 ? round($totG / $a['qtd_docs'], 2) : 0.0,
                'em_aberto' => (float) $a['em_aberto'],
                'atrasado' => (float) $a['atrasado'],
                'ultima_compra' => $a['ultima_compra'],
            ];
        }

        $sortCliAllowed = ['nomeCliente', 'fornecedor', 'qtd_docs', 'total_gasto', 'ticket_medio', 'em_aberto', 'ultima_compra'];
        $sortCli = trim((string) ($filtros['sort'] ?? 'total_gasto'));
        if (! in_array($sortCli, $sortCliAllowed, true)) {
            $sortCli = 'total_gasto';
        }
        $dirCli = strtolower(trim((string) ($filtros['dir'] ?? 'desc'))) === 'asc' ? 'asc' : 'desc';
        $this->ordenarItensRelatorio($itens, $sortCli, $dirCli, ['nomeCliente'], ['ultima_compra']);

        return [
            'modo' => 'lista',
            'periodo' => $per,
            'sort' => $sortCli,
            'dir' => $dirCli,
            'kpis' => [
                'total_clientes' => $kTotal,
                'clientes_ativos' => $kAtivos,
                'faturamento_periodo' => round($kFat, 2),
                'em_aberto_total' => round($kAberto, 2),
                'atrasado_total' => round($kAtraso, 2),
            ],
            'total_registros' => count($itens),
            'itens' => array_slice($itens, 0, 250),
        ];
    }

    public function relatorioVendasErp(array $filtros): array
    {
        $per = $this->resolverPeriodoFiltro($filtros, '30dias');
        $rows = $this->vendasCustom(
            $per['dataInicial'] ?: null,
            $per['dataFinal'] ?: null,
            ($filtros['cliente'] ?? '') !== '' ? $filtros['cliente'] : ($filtros['cliente_nome'] ?? null),
            ($filtros['responsavel'] ?? '') !== '' ? $filtros['responsavel'] : ($filtros['responsavel_nome'] ?? null),
            true,
            ($filtros['produto'] ?? '') !== '' ? $filtros['produto'] : ($filtros['produto_nome'] ?? null),
            $filtros['status'] ?? null
        );
        $ids = [];
        foreach ($rows as $r) {
            $ids[] = (int) $r['idVendas'];
        }
        $metaItens = [];
        if (! empty($ids)) {
            $hasCompra = $this->db->field_exists('preco_compra', 'itens_de_vendas');
            $hasCusto = $this->db->field_exists('preco_custo', 'itens_de_vendas');
            $hasVarId = $this->db->field_exists('variacao_id', 'itens_de_vendas') && $this->db->table_exists('produtos_variacoes');
            $varJoin = $hasVarId ? ' LEFT JOIN produtos_variacoes pv ON pv.id = iv.variacao_id' : '';
            $varFallback = $hasVarId ? 'WHEN COALESCE(pv.precoCompra, 0) > 0 THEN pv.precoCompra ' : '';
            if ($hasCompra) {
                $cExpr = "CASE WHEN COALESCE(iv.preco_compra, 0) > 0 THEN iv.preco_compra {$varFallback}ELSE COALESCE(p.precoCompra, 0) END";
            } elseif ($hasCusto) {
                $cExpr = "CASE WHEN COALESCE(iv.preco_custo, 0) > 0 THEN iv.preco_custo {$varFallback}ELSE COALESCE(p.precoCompra, 0) END";
            } else {
                $cExpr = $hasVarId ? 'CASE WHEN COALESCE(pv.precoCompra, 0) > 0 THEN pv.precoCompra ELSE COALESCE(p.precoCompra, 0) END' : 'COALESCE(p.precoCompra, 0)';
            }
            $qIt = $this->db->query(
                'SELECT iv.vendas_id, COUNT(*) AS qtd_itens, COALESCE(SUM(iv.quantidade * ' . $cExpr . '), 0) AS custo_total
                 FROM itens_de_vendas iv LEFT JOIN produtos p ON p.idProdutos = iv.produtos_id' . $varJoin . '
                 WHERE iv.vendas_id IN (' . implode(',', array_map('intval', $ids)) . ') GROUP BY iv.vendas_id'
            );
            if ($qIt !== false) {
                foreach ($qIt->result_array() as $mi) {
                    $metaItens[(int) $mi['vendas_id']] = ['qtd_itens' => (int) $mi['qtd_itens'], 'custo_total' => round((float) $mi['custo_total'], 2)];
                }
            }
        }

        $kFat = 0.0;
        $kDesc = 0.0;
        $kCusto = 0.0;
        $kFaturadas = 0;
        $itens = [];
        foreach ($rows as $r) {
            $vid = (int) $r['idVendas'];
            $bruto = (float) ($r['valorTotal'] ?? 0);
            $vd = (float) ($r['valor_desconto'] ?? 0);
            $liq = $vd > 0 ? $vd : $bruto;
            $desc = max(0.0, round($bruto - $liq, 2));
            $mi = $metaItens[$vid] ?? ['qtd_itens' => 0, 'custo_total' => 0.0];
            $luc = round($liq - $mi['custo_total'], 2);
            $kFat += $liq;
            $kDesc += $desc;
            $kCusto += $mi['custo_total'];
            if ((int) ($r['faturado'] ?? 0) === 1) {
                $kFaturadas++;
            }
            $itens[] = [
                'idVendas' => $vid,
                'dataVenda' => (string) ($r['dataVenda'] ?? ''),
                'clientes_id' => (int) ($r['clientes_id'] ?? 0),
                'nomeCliente' => $this->limparTextoRel($r['nomeCliente'] ?? 'Consumidor Final') ?: 'Consumidor Final',
                'vendedor' => $this->limparTextoRel($r['nome'] ?? '—') ?: '—',
                'status' => (string) ($r['status'] ?? ''),
                'faturado' => (int) ($r['faturado'] ?? 0),
                'qtd_itens' => $mi['qtd_itens'],
                'valor_liquido' => round($liq, 2),
                'desconto' => $desc,
                'lucro' => $luc,
            ];
        }
        $qtdV = count($itens);
        $kLuc = round($kFat - $kCusto, 2);
        $sortVAllowed = ['idVendas', 'dataVenda', 'nomeCliente', 'vendedor', 'status', 'qtd_itens', 'valor_liquido', 'lucro'];
        $sortV = trim((string) ($filtros['sort'] ?? 'idVendas'));
        if (! in_array($sortV, $sortVAllowed, true)) {
            $sortV = 'idVendas';
        }
        $dirV = strtolower(trim((string) ($filtros['dir'] ?? 'desc'))) === 'asc' ? 'asc' : 'desc';
        $this->ordenarItensRelatorio($itens, $sortV, $dirV, ['nomeCliente', 'vendedor', 'status'], ['dataVenda']);

        return [
            'periodo' => $per,
            'sort' => $sortV,
            'dir' => $dirV,
            'kpis' => [
                'qtd_vendas' => $qtdV,
                'faturadas' => $kFaturadas,
                'faturamento' => round($kFat, 2),
                'descontos' => round($kDesc, 2),
                'custo_total' => round($kCusto, 2),
                'lucro' => $kLuc,
                'margem_pct' => $kFat > 0 ? round(($kLuc / $kFat) * 100, 1) : 0.0,
                'ticket_medio' => $qtdV > 0 ? round($kFat / $qtdV, 2) : 0.0,
            ],
            'total_registros' => $qtdV,
            'itens' => array_slice($itens, 0, 250),
        ];
    }

    public function relatorioOsErp(array $filtros): array
    {
        $per = $this->resolverPeriodoFiltro($filtros, '30dias');
        $filtroStatus = trim((string) ($filtros['status'] ?? ''));
        $rows = $this->osCustom(
            $per['dataInicial'] ?: null,
            $per['dataFinal'] ?: null,
            ($filtros['cliente'] ?? '') !== '' ? $filtros['cliente'] : ($filtros['cliente_nome'] ?? null),
            ($filtros['responsavel'] ?? '') !== '' ? $filtros['responsavel'] : ($filtros['responsavel_nome'] ?? null),
            $filtroStatus !== '' ? $filtroStatus : null,
            true,
            ($filtros['produto'] ?? '') !== '' ? $filtros['produto'] : ($filtros['produto_nome'] ?? null),
            ($filtros['servico'] ?? '') !== '' ? $filtros['servico'] : ($filtros['servico_nome'] ?? null)
        );

        $incluirCanceladasKpi = (mb_strtolower($filtroStatus, 'UTF-8') === 'cancelado');
        $hoje = date('Y-m-d');
        $kFat = 0.0;
        $kPecas = 0.0;
        $kServ = 0.0;
        $kValidos = 0;
        $kAbertas = 0;
        $kAtrasadas = 0;
        $itens = [];
        foreach ($rows as $r) {
            $oid = (int) $r['idOs'];
            $tp = round((float) ($r['total_produto'] ?? 0), 2);
            $ts = round((float) ($r['total_servico'] ?? 0), 2);
            $bruto = (float) ($r['valorTotal'] ?? 0) ?: ($tp + $ts);
            $vd = (float) ($r['valor_desconto'] ?? 0);
            $liq = $vd > 0 ? $vd : $bruto;
            $st = (string) ($r['status'] ?? '');
            $stLow = mb_strtolower($st, 'UTF-8');
            $df = (string) ($r['dataFinal'] ?? '');
            $isOpen = ! in_array($stLow, ['finalizado', 'faturado', 'cancelado'], true);
            $isLate = ($isOpen && $df !== '' && $df !== '0000-00-00' && substr($df, 0, 10) < $hoje);
            if ($incluirCanceladasKpi || $stLow !== 'cancelado') {
                $kFat += $liq;
                $kPecas += $tp;
                $kServ += $ts;
                $kValidos++;
            }
            if ($isOpen) {
                $kAbertas++;
            }
            if ($isLate) {
                $kAtrasadas++;
            }
            $itens[] = [
                'idOs' => $oid,
                'dataInicial' => (string) ($r['dataInicial'] ?? ''),
                'dataFinal' => ($df && $df !== '0000-00-00') ? $df : '',
                'clientes_id' => (int) ($r['clientes_id'] ?? 0),
                'nomeCliente' => $this->limparTextoRel($r['nomeCliente'] ?? '—') ?: '—',
                'tecnico' => $this->limparTextoRel($r['nome'] ?? '—') ?: '—',
                'status' => $st,
                'faturado' => (int) ($r['faturado'] ?? 0),
                'atrasada' => $isLate,
                'total_pecas' => $tp,
                'total_servicos' => $ts,
                'valor_liquido' => round($liq, 2),
            ];
        }
        $qtdOs = count($itens);
        $sortOsAllowed = ['idOs', 'dataInicial', 'dataFinal', 'nomeCliente', 'tecnico', 'status', 'total_pecas', 'total_servicos', 'valor_liquido'];
        $sortOs = trim((string) ($filtros['sort'] ?? 'dataInicial'));
        if (! in_array($sortOs, $sortOsAllowed, true)) {
            $sortOs = 'dataInicial';
        }
        $dirOs = strtolower(trim((string) ($filtros['dir'] ?? 'desc'))) === 'asc' ? 'asc' : 'desc';
        $this->ordenarItensRelatorio($itens, $sortOs, $dirOs, ['nomeCliente', 'tecnico', 'status'], ['dataInicial', 'dataFinal']);

        return [
            'periodo' => $per,
            'sort' => $sortOs,
            'dir' => $dirOs,
            'kpis' => [
                'qtd_os' => $qtdOs,
                'faturamento' => round($kFat, 2),
                'total_pecas' => round($kPecas, 2),
                'total_servicos' => round($kServ, 2),
                'em_aberto' => $kAbertas,
                'atrasadas' => $kAtrasadas,
                'ticket_medio' => $kValidos > 0 ? round($kFat / $kValidos, 2) : 0.0,
            ],
            'total_registros' => $qtdOs,
            'itens' => array_slice($itens, 0, 250),
        ];
    }

    public function relatorioFinanceiroErp(array $filtros): array
    {
        $per = $this->resolverPeriodoFiltro($filtros, 'mes');
        $tipo = (string) ($filtros['tipo'] ?? 'todos');
        $situacao = (string) ($filtros['situacao'] ?? 'todos');
        $forma = trim((string) ($filtros['forma_pgto'] ?? 'todos'));
        $cliente = trim((string) ($filtros['cliente'] ?? ''));
        $somenteAvaria = ! empty($filtros['somente_avaria']);
        $hoje = date('Y-m-d');
        $hasAvaria = $this->db->field_exists('valor_avaria', 'lancamentos');
        $hasOsId = $this->db->field_exists('os_id', 'lancamentos');
        $hasVendasId = $this->db->field_exists('vendas_id', 'lancamentos');

        $where = ['1=1'];
        $binds = [];
        if ($per['dataInicial'] !== '') {
            $where[] = 'DATE(data_vencimento) >= ?';
            $binds[] = $per['dataInicial'];
        }
        if ($per['dataFinal'] !== '') {
            $where[] = 'DATE(data_vencimento) <= ?';
            $binds[] = $per['dataFinal'];
        }
        if ($tipo === 'receita' || $tipo === 'despesa') {
            $where[] = 'LOWER(TRIM(tipo)) = ?';
            $binds[] = $tipo;
        }
        if ($situacao === 'pago') {
            $where[] = 'baixado = 1';
        } elseif ($situacao === 'pendente') {
            $where[] = 'baixado = 0';
        } elseif ($situacao === 'vencido') {
            $where[] = 'baixado = 0 AND DATE(data_vencimento) < ?';
            $binds[] = $hoje;
        }
        if ($forma !== '' && $forma !== 'todos') {
            $where[] = 'forma_pgto = ?';
            $binds[] = $forma;
        }
        if ($cliente !== '') {
            if (ctype_digit($cliente)) {
                $where[] = 'clientes_id = ?';
                $binds[] = (int) $cliente;
            } else {
                $where[] = 'cliente_fornecedor LIKE ?';
                $binds[] = '%' . $cliente . '%';
            }
        }
        if ($somenteAvaria) {
            $where[] = "LOWER(TRIM(tipo)) = 'despesa' AND (" . ($hasAvaria ? 'COALESCE(valor_avaria, 0) > 0 OR ' : '') . "observacoes LIKE '%avaria%')";
        }

        $liq = $this->sqlLiquidoLancRel();
        $sel = 'idLancamentos, DATE(data_vencimento) AS data_vencimento, descricao, cliente_fornecedor, clientes_id, tipo, forma_pgto, baixado, '
            . "({$liq}) AS valor_liquido"
            . ($hasAvaria ? ', COALESCE(valor_avaria, 0) AS valor_avaria' : ', 0 AS valor_avaria')
            . ($hasOsId ? ', COALESCE(os_id, 0) AS os_id' : ', 0 AS os_id')
            . ($hasVendasId ? ', COALESCE(vendas_id, 0) AS vendas_id' : ', 0 AS vendas_id');

        $q = $this->db->query(
            "SELECT {$sel} FROM lancamentos WHERE " . implode(' AND ', $where) . ' ORDER BY data_vencimento ASC, idLancamentos ASC',
            $binds
        );

        $kRec = 0.0;
        $kDes = 0.0;
        $kPago = 0.0;
        $kPend = 0.0;
        $kVenc = 0.0;
        $kAvaria = 0.0;
        $itens = [];
        if ($q !== false) {
            foreach ($q->result_array() as $r) {
                $val = round((float) ($r['valor_liquido'] ?? 0), 2);
                $tp = strtolower(trim((string) ($r['tipo'] ?? '')));
                $bx = (int) ($r['baixado'] ?? 0);
                $dv = (string) ($r['data_vencimento'] ?? '');
                $isLate = ($bx === 0 && $dv !== '' && $dv < $hoje);
                if ($tp === 'receita') {
                    $kRec += $val;
                } else {
                    $kDes += $val;
                }
                if ($bx === 1) {
                    $kPago += ($tp === 'receita' ? $val : -$val);
                } else {
                    $kPend += ($tp === 'receita' ? $val : -$val);
                }
                if ($isLate && $tp === 'receita') {
                    $kVenc += $val;
                }
                $kAvaria += (float) ($r['valor_avaria'] ?? 0);

                $oTipo = '';
                $oId = 0;
                if ((int) ($r['os_id'] ?? 0) > 0) {
                    $oTipo = 'os';
                    $oId = (int) $r['os_id'];
                } elseif ((int) ($r['vendas_id'] ?? 0) > 0) {
                    $oTipo = 'venda';
                    $oId = (int) $r['vendas_id'];
                }

                $itens[] = [
                    'idLancamentos' => (int) $r['idLancamentos'],
                    'data_vencimento' => $dv,
                    'descricao' => $this->limparTextoRel($r['descricao'] ?? ''),
                    'clientes_id' => (int) ($r['clientes_id'] ?? 0),
                    'cliente_fornecedor' => $this->limparTextoRel($r['cliente_fornecedor'] ?? ''),
                    'tipo' => $tp,
                    'forma_pgto' => $this->limparTextoRel($r['forma_pgto'] ?? ''),
                    'baixado' => $bx,
                    'vencido' => $isLate,
                    'situacao_ord' => $bx ? 2 : ($isLate ? 0 : 1),
                    'valor_liquido' => $val,
                    'origem_tipo' => $oTipo,
                    'origem_id' => $oId,
                ];
            }
        }

        $sortFinAllowed = ['data_vencimento', 'descricao', 'cliente_fornecedor', 'forma_pgto', 'situacao_ord', 'valor_liquido'];
        $sortFin = trim((string) ($filtros['sort'] ?? 'data_vencimento'));
        if (! in_array($sortFin, $sortFinAllowed, true)) {
            $sortFin = 'data_vencimento';
        }
        $dirFin = strtolower(trim((string) ($filtros['dir'] ?? 'asc'))) === 'desc' ? 'desc' : 'asc';
        $this->ordenarItensRelatorio($itens, $sortFin, $dirFin, ['descricao', 'cliente_fornecedor', 'forma_pgto'], ['data_vencimento']);

        return [
            'periodo' => $per,
            'sort' => $sortFin,
            'dir' => $dirFin,
            'kpis' => [
                'qtd_lancamentos' => count($itens),
                'receitas' => round($kRec, 2),
                'despesas' => round($kDes, 2),
                'resultado' => round($kRec - $kDes, 2),
                'recebido_pago' => round($kPago, 2),
                'pendente' => round($kPend, 2),
                'vencido' => round($kVenc, 2),
                'total_avarias' => round($kAvaria, 2),
            ],
            'total_registros' => count($itens),
            'itens' => array_slice($itens, 0, 250),
        ];
    }

    public function relatorioServicosErp(array $filtros): array
    {
        $per = $this->resolverPeriodoFiltro($filtros, '30dias');
        $servicoId = (int) ($filtros['servico_id'] ?? 0);
        $busca = trim((string) ($filtros['busca'] ?? ''));
        $pIni = isset($filtros['precoInicial']) && $filtros['precoInicial'] !== null && $filtros['precoInicial'] !== '' ? (float) $filtros['precoInicial'] : null;
        $pFim = isset($filtros['precoFinal']) && $filtros['precoFinal'] !== null && $filtros['precoFinal'] !== '' ? (float) $filtros['precoFinal'] : null;

        $servMap = [];
        $qS = $this->db->select('idServicos, nome, preco', false)->from('servicos')->order_by('nome', 'ASC')->get();
        if ($qS !== false) {
            foreach ($qS->result_array() as $sr) {
                $sid = (int) $sr['idServicos'];
                $sr['nome'] = $this->limparTextoRel($sr['nome'] ?? '');
                $servMap[$sid] = $sr;
            }
        }

        $servUnico = ($servicoId > 0 && isset($servMap[$servicoId]));
        $where = "LOWER(COALESCE(o.status, '')) <> 'cancelado'";
        $binds = [];
        if ($per['dataInicial'] !== '') {
            $where .= ' AND DATE(o.dataInicial) >= ?';
            $binds[] = $per['dataInicial'];
        }
        if ($per['dataFinal'] !== '') {
            $where .= ' AND DATE(o.dataInicial) <= ?';
            $binds[] = $per['dataFinal'];
        }
        if ($servUnico) {
            $where .= ' AND so.servicos_id = ?';
            $binds[] = $servicoId;
        }
        $qSo = $this->db->query(
            "SELECT so.servicos_id, so.os_id, DATE(o.dataInicial) AS data_doc, o.clientes_id, c.nomeCliente AS cliente_nome, o.status,
                    so.quantidade, so.preco, so.subTotal
             FROM servicos_os so
             INNER JOIN os o ON o.idOs = so.os_id
             LEFT JOIN clientes c ON c.idClientes = o.clientes_id
             WHERE {$where}
             ORDER BY o.dataInicial DESC, so.os_id DESC",
            $binds
        );

        $agg = [];
        $execs = [];
        if ($qSo !== false) {
            foreach ($qSo->result_array() as $r) {
                $sid = (int) ($r['servicos_id'] ?? 0);
                if ($sid <= 0) {
                    continue;
                }
                $qtd = (float) ($r['quantidade'] ?? 1);
                $tot = round((float) ($r['subTotal'] ?? 0) ?: ($qtd * (float) ($r['preco'] ?? 0)), 2);
                $dt = (string) ($r['data_doc'] ?? '');
                if (! isset($agg[$sid])) {
                    $agg[$sid] = ['qtd_exec' => 0.0, 'faturamento' => 0.0, 'ultima' => ''];
                }
                $agg[$sid]['qtd_exec'] += $qtd;
                $agg[$sid]['faturamento'] += $tot;
                if ($dt > $agg[$sid]['ultima']) {
                    $agg[$sid]['ultima'] = $dt;
                }
                if ($servUnico) {
                    $execs[] = [
                        'os_id' => (int) $r['os_id'],
                        'data' => $dt,
                        'clientes_id' => (int) ($r['clientes_id'] ?? 0),
                        'cliente_nome' => $this->limparTextoRel($r['cliente_nome'] ?? '—') ?: '—',
                        'status' => (string) ($r['status'] ?? ''),
                        'quantidade' => round($qtd, 2),
                        'total' => $tot,
                    ];
                }
            }
        }

        if ($servUnico) {
            $a = $agg[$servicoId] ?? ['qtd_exec' => 0.0, 'faturamento' => 0.0, 'ultima' => ''];
            $iniS = $per['dataInicial'];
            $fimS = $per['dataFinal'];
            $useMonthSrv = ($iniS === '' || $fimS === '' || (strtotime($fimS) - strtotime($iniS)) > 62 * 86400);
            $serieSrvMap = [];
            foreach ($execs as $ex) {
                if (($ex['data'] ?? '') === '') {
                    continue;
                }
                $key = $useMonthSrv ? substr($ex['data'], 0, 7) : $ex['data'];
                if (! isset($serieSrvMap[$key])) {
                    $serieSrvMap[$key] = ['label' => $useMonthSrv ? (substr($key, 5, 2) . '/' . substr($key, 2, 2)) : date('d/m', strtotime($key)), 'faturamento' => 0.0, 'qtd' => 0.0];
                }
                $serieSrvMap[$key]['faturamento'] += (float) ($ex['total'] ?? 0);
                $serieSrvMap[$key]['qtd'] += (float) ($ex['quantidade'] ?? 0);
            }
            ksort($serieSrvMap);
            $evolucaoSrv = [];
            foreach ($serieSrvMap as $sk => $sv) {
                $evolucaoSrv[] = [
                    'key' => $sk,
                    'label' => $sv['label'],
                    'faturamento' => round($sv['faturamento'], 2),
                    'qtd' => round($sv['qtd'], 2),
                ];
            }
            return [
                'modo' => 'servico_unico',
                'periodo' => $per,
                'servico' => $servMap[$servicoId],
                'evolucao' => $evolucaoSrv,
                'kpis' => [
                    'qtd_exec' => round($a['qtd_exec'], 2),
                    'faturamento' => round($a['faturamento'], 2),
                    'ticket_medio' => $a['qtd_exec'] > 0 ? round($a['faturamento'] / $a['qtd_exec'], 2) : 0.0,
                    'ultima' => $a['ultima'],
                ],
                'total_registros' => count($execs),
                'execucoes' => array_slice($execs, 0, 250),
            ];
        }

        $bLow = mb_strtolower($busca, 'UTF-8');
        $itens = [];
        $kExec = 0.0;
        $kFat = 0.0;
        foreach ($servMap as $sid => $s) {
            if ($bLow !== '' && mb_strpos(mb_strtolower($s['nome'], 'UTF-8'), $bLow) === false) {
                continue;
            }
            $pr = (float) ($s['preco'] ?? 0);
            if ($pIni !== null && $pr < $pIni) {
                continue;
            }
            if ($pFim !== null && $pr > $pFim) {
                continue;
            }
            $a = $agg[$sid] ?? ['qtd_exec' => 0.0, 'faturamento' => 0.0, 'ultima' => ''];
            $kExec += $a['qtd_exec'];
            $kFat += $a['faturamento'];
            $itens[] = [
                'idServicos' => $sid,
                'nome' => $s['nome'],
                'preco' => $pr,
                'qtd_exec' => round($a['qtd_exec'], 2),
                'faturamento' => round($a['faturamento'], 2),
                'ultima' => $a['ultima'],
            ];
        }
        $sortSrvAllowed = ['nome', 'preco', 'qtd_exec', 'faturamento', 'ultima'];
        $sortSrv = trim((string) ($filtros['sort'] ?? 'faturamento'));
        if (! in_array($sortSrv, $sortSrvAllowed, true)) {
            $sortSrv = 'faturamento';
        }
        $dirSrv = strtolower(trim((string) ($filtros['dir'] ?? 'desc'))) === 'asc' ? 'asc' : 'desc';
        $this->ordenarItensRelatorio($itens, $sortSrv, $dirSrv, ['nome'], ['ultima']);

        return [
            'modo' => 'lista',
            'periodo' => $per,
            'sort' => $sortSrv,
            'dir' => $dirSrv,
            'kpis' => [
                'total_servicos' => count($itens),
                'qtd_exec' => round($kExec, 2),
                'faturamento' => round($kFat, 2),
            ],
            'total_registros' => count($itens),
            'itens' => array_slice($itens, 0, 250),
        ];
    }

    public function relatorioSkuErp(array $filtros): array
    {
        $per = $this->resolverPeriodoFiltro($filtros, '30dias');
        $rows = $this->skuCustom(
            $per['dataInicial'] ?: null,
            $per['dataFinal'] ?: null,
            ($filtros['clientes_id'] ?? '') !== '' ? $filtros['clientes_id'] : ($filtros['cliente'] ?? null),
            $filtros['origem'] ?? null,
            true,
            ($filtros['produto'] ?? '') !== '' ? $filtros['produto'] : ($filtros['produto_nome'] ?? null)
        );
        $kUnid = 0.0;
        $kFat = 0.0;
        $kVendas = 0;
        $kOs = 0;
        $itens = [];
        foreach ($rows as $r) {
            $qtd = (float) ($r['quantidade'] ?? 0);
            $tot = round((float) ($r['precoTotal'] ?? 0), 2);
            $orig = (string) ($r['origem'] ?? '');
            $kUnid += $qtd;
            $kFat += $tot;
            if ($orig === 'venda') {
                $kVendas++;
            } else {
                $kOs++;
            }
            $itens[] = [
                'dataOcorrencia' => (string) ($r['dataOcorrencia'] ?? ''),
                'idProdutos' => (int) ($r['idProdutos'] ?? 0),
                'descricao' => $this->limparTextoRel($r['descricao'] ?? ''),
                'origem' => $orig,
                'idRelacionado' => (int) ($r['idRelacionado'] ?? 0),
                'idClientes' => (int) ($r['idClientes'] ?? 0),
                'nomeCliente' => $this->limparTextoRel($r['nomeCliente'] ?? 'Consumidor Final') ?: 'Consumidor Final',
                'quantidade' => round($qtd, 2),
                'preco' => round((float) ($r['preco'] ?? 0), 2),
                'precoTotal' => $tot,
            ];
        }

        return [
            'periodo' => $per,
            'kpis' => [
                'total_movimentos' => count($itens),
                'qtd_unidades' => round($kUnid, 2),
                'faturamento' => round($kFat, 2),
                'qtd_vendas' => $kVendas,
                'qtd_os' => $kOs,
            ],
            'total_registros' => count($itens),
            'itens' => array_slice($itens, 0, 250),
        ];
    }
}
