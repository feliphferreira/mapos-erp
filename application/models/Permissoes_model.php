<?php

class Permissoes_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function get($table, $fields, $where = '', $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $this->db->select($fields);
        $this->db->from($table);
        $this->db->order_by('idPermissao', 'desc');
        if ((int) $perpage > 0) {
            $this->db->limit((int) $perpage, (int) $start);
        }
        if ($where) {
            $this->db->where($where);
        }

        $query = $this->db->get();

        return ! $one ? $query->result() : $query->row();
    }

    public function getFiltered(string $pesquisa = '', string $situacao = '', int $perpage = 20, int $start = 0): array
    {
        $sub = '(SELECT permissoes_id, COUNT(*) AS total_usuarios, '
            . 'SUM(CASE WHEN situacao = 1 THEN 1 ELSE 0 END) AS usuarios_ativos '
            . 'FROM usuarios GROUP BY permissoes_id) u';

        $this->db->select('p.idPermissao, p.nome, p.data, p.situacao, p.permissoes, '
            . 'COALESCE(u.total_usuarios, 0) AS total_usuarios, '
            . 'COALESCE(u.usuarios_ativos, 0) AS usuarios_ativos', false);
        $this->db->from('permissoes p');
        $this->db->join($sub, 'u.permissoes_id = p.idPermissao', 'left', false);

        if ($pesquisa !== '') {
            $this->db->like('p.nome', $pesquisa);
        }
        if ($situacao === 'ativos') {
            $this->db->where('p.situacao', 1);
        } elseif ($situacao === 'inativos') {
            $this->db->where('p.situacao', 0);
        }

        $this->db->order_by('p.idPermissao', 'ASC');
        if ($perpage > 0) {
            $this->db->limit($perpage, max(0, $start));
        }

        return $this->db->get()->result();
    }

    public function countFiltered(string $pesquisa = '', string $situacao = ''): int
    {
        $this->db->from('permissoes p');
        if ($pesquisa !== '') {
            $this->db->like('p.nome', $pesquisa);
        }
        if ($situacao === 'ativos') {
            $this->db->where('p.situacao', 1);
        } elseif ($situacao === 'inativos') {
            $this->db->where('p.situacao', 0);
        }

        return (int) $this->db->count_all_results();
    }

    public function getResumoStats(): array
    {
        $row = $this->db->select(
            'COUNT(*) AS total, '
            . 'SUM(CASE WHEN situacao = 1 THEN 1 ELSE 0 END) AS ativos, '
            . 'SUM(CASE WHEN situacao = 0 THEN 1 ELSE 0 END) AS inativos',
            false
        )->from('permissoes')->get()->row();

        $totalUsuarios = (int) $this->db->count_all('usuarios');

        return [
            'total' => (int) ($row->total ?? 0),
            'ativos' => (int) ($row->ativos ?? 0),
            'inativos' => (int) ($row->inativos ?? 0),
            'usuarios' => $totalUsuarios,
        ];
    }

    public function countUsuariosVinculados(int $idPermissao, bool $somenteAtivos = false): int
    {
        $this->db->where('permissoes_id', $idPermissao);
        if ($somenteAtivos) {
            $this->db->where('situacao', 1);
        }

        return (int) $this->db->count_all_results('usuarios');
    }

    public function nomeEmUso(string $nome, ?int $ignoreId = null): bool
    {
        $nome = mb_strtolower(trim($nome));
        if ($nome === '') {
            return false;
        }
        $this->db->where('LOWER(TRIM(nome)) =', $nome);
        if ($ignoreId !== null && $ignoreId > 0) {
            $this->db->where('idPermissao !=', $ignoreId);
        }

        return $this->db->count_all_results('permissoes') > 0;
    }

    public function getActive($table, $fields)
    {
        $this->db->select($fields);
        $this->db->from($table);
        $this->db->where('situacao', 1);
        $this->db->order_by('idPermissao', 'ASC');

        return $this->db->get()->result();
    }

    public function getAllForSelect(?int $incluirId = null): array
    {
        $this->db->select('idPermissao, nome, situacao');
        $this->db->from('permissoes');
        $this->db->group_start();
        $this->db->where('situacao', 1);
        if ($incluirId !== null && $incluirId > 0) {
            $this->db->or_where('idPermissao', $incluirId);
        }
        $this->db->group_end();
        $this->db->order_by('situacao', 'DESC');
        $this->db->order_by('idPermissao', 'ASC');

        return $this->db->get()->result();
    }

    public function getById($id)
    {
        $this->db->where('idPermissao', (int) $id);
        $this->db->limit(1);

        return $this->db->get('permissoes')->row();
    }

    public function add($table, $data)
    {
        $this->db->insert($table, $data);

        return $this->db->affected_rows() == '1';
    }

    public function edit($table, $data, $fieldID, $ID)
    {
        $this->db->where($fieldID, $ID);
        $this->db->update($table, $data);

        return $this->db->affected_rows() >= 0;
    }

    public function delete($table, $fieldID, $ID)
    {
        $this->db->where($fieldID, $ID);
        $this->db->delete($table);

        return $this->db->affected_rows() == '1';
    }

    public function count($table)
    {
        return $this->db->count_all($table);
    }
}
