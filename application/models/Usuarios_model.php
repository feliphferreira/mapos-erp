<?php

class Usuarios_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function get($perpage = 0, $start = 0, $one = false)
    {
        $this->db->from('usuarios');
        $this->db->select('usuarios.*, permissoes.nome as permissao');
        if ((int) $perpage > 0) {
            $this->db->limit((int) $perpage, (int) $start);
        }
        $this->db->join('permissoes', 'usuarios.permissoes_id = permissoes.idPermissao', 'left');

        $query = $this->db->get();

        return ! $one ? $query->result() : $query->row();
    }

    public function ensurePermissoesCustomColumn(): bool
    {
        if (! $this->db->table_exists('usuarios')) {
            return false;
        }
        if ($this->db->field_exists('permissoes_custom', 'usuarios')) {
            return true;
        }
        $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `permissoes_custom` TEXT NULL DEFAULT NULL');
        if (isset($this->db->data_cache)) {
            $this->db->data_cache = [];
        }

        return $this->db->field_exists('permissoes_custom', 'usuarios');
    }

    public function ensureAuditLoginColumns(): void
    {
        if (! $this->db->table_exists('usuarios')) {
            return;
        }
        $changed = false;
        if (! $this->db->field_exists('ultimo_login', 'usuarios')) {
            $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `ultimo_login` DATETIME NULL DEFAULT NULL');
            $changed = true;
        }
        if (! $this->db->field_exists('ultimo_ip', 'usuarios')) {
            $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `ultimo_ip` VARCHAR(45) NULL DEFAULT NULL');
            $changed = true;
        }
        if ($changed && isset($this->db->data_cache)) {
            $this->db->data_cache = [];
        }
    }

    public function getOutrosComOverrides(int $ignoreId = 0): array
    {
        if (! $this->ensurePermissoesCustomColumn()) {
            return [];
        }
        $this->db->select('idUsuarios, nome, permissoes_custom');
        $this->db->from('usuarios');
        $this->db->where('permissoes_custom IS NOT NULL', null, false);
        $this->db->where('permissoes_custom !=', '');
        if ($ignoreId > 0) {
            $this->db->where('idUsuarios !=', $ignoreId);
        }
        $this->db->order_by('nome', 'ASC');

        return $this->db->get()->result();
    }

    public function getFiltered(string $pesquisa = '', int $permissaoId = 0, string $situacao = '', int $perpage = 20, int $start = 0): array
    {
        $this->db->select('usuarios.*, permissoes.nome AS permissao, permissoes.situacao AS permissao_situacao');
        $this->db->from('usuarios');
        $this->db->join('permissoes', 'usuarios.permissoes_id = permissoes.idPermissao', 'left');
        $this->aplicarFiltros($pesquisa, $permissaoId, $situacao);
        $this->db->order_by('usuarios.idUsuarios', 'ASC');
        if ($perpage > 0) {
            $this->db->limit($perpage, max(0, $start));
        }

        return $this->db->get()->result();
    }

    public function countFiltered(string $pesquisa = '', int $permissaoId = 0, string $situacao = ''): int
    {
        $this->db->from('usuarios');
        $this->aplicarFiltros($pesquisa, $permissaoId, $situacao);

        return (int) $this->db->count_all_results();
    }

    private function aplicarFiltros(string $pesquisa, int $permissaoId, string $situacao): void
    {
        if ($pesquisa !== '') {
            $this->db->group_start();
            $this->db->like('usuarios.nome', $pesquisa);
            $this->db->or_like('usuarios.email', $pesquisa);
            $this->db->or_like('usuarios.cpf', $pesquisa);
            $this->db->or_like('usuarios.telefone', $pesquisa);
            $this->db->or_like('usuarios.celular', $pesquisa);
            $this->db->group_end();
        }
        if ($permissaoId > 0) {
            $this->db->where('usuarios.permissoes_id', $permissaoId);
        }
        $hoje = date('Y-m-d');
        if ($situacao === 'ativos') {
            $this->db->where('usuarios.situacao', 1);
            $this->db->group_start();
            $this->db->where('usuarios.dataExpiracao IS NULL', null, false);
            $this->db->or_where('usuarios.dataExpiracao', '0000-00-00');
            $this->db->or_where('usuarios.dataExpiracao >=', $hoje);
            $this->db->group_end();
        } elseif ($situacao === 'inativos') {
            $this->db->where('usuarios.situacao', 0);
        } elseif ($situacao === 'expirados') {
            $this->db->where('usuarios.dataExpiracao IS NOT NULL', null, false);
            $this->db->where('usuarios.dataExpiracao !=', '0000-00-00');
            $this->db->where('usuarios.dataExpiracao <', $hoje);
        }
    }

    public function getResumoStats(): array
    {
        $hoje = $this->db->escape(date('Y-m-d'));
        $temTotp = $this->db->field_exists('totp_secreto', 'usuarios');
        $totpSql = $temTotp
            ? "SUM(CASE WHEN totp_secreto IS NOT NULL AND totp_secreto != '' THEN 1 ELSE 0 END) AS com_2fa"
            : '0 AS com_2fa';

        $row = $this->db->select(
            'COUNT(*) AS total, '
            . 'SUM(CASE WHEN situacao = 1 THEN 1 ELSE 0 END) AS ativos, '
            . 'SUM(CASE WHEN situacao = 0 THEN 1 ELSE 0 END) AS inativos, '
            . "SUM(CASE WHEN dataExpiracao IS NOT NULL AND dataExpiracao != '0000-00-00' AND dataExpiracao < {$hoje} THEN 1 ELSE 0 END) AS expirados, "
            . $totpSql,
            false
        )->from('usuarios')->get()->row();

        return [
            'total' => (int) ($row->total ?? 0),
            'ativos' => (int) ($row->ativos ?? 0),
            'inativos' => (int) ($row->inativos ?? 0),
            'expirados' => (int) ($row->expirados ?? 0),
            'com_2fa' => (int) ($row->com_2fa ?? 0),
        ];
    }

    public function getLinkedRecordsSummary(int $idUsuario): array
    {
        $vinculos = [];
        $tabelas = [
            'os' => ['col' => 'usuarios_id', 'label' => 'O.S.'],
            'vendas' => ['col' => 'usuarios_id', 'label' => 'vendas'],
            'lancamentos' => ['col' => 'usuarios_id', 'label' => 'lançamentos'],
            'garantias' => ['col' => 'usuarios_id', 'label' => 'garantias'],
        ];
        foreach ($tabelas as $tb => $meta) {
            if ($this->db->table_exists($tb) && $this->db->field_exists($meta['col'], $tb)) {
                $qtd = (int) $this->db->where($meta['col'], $idUsuario)->count_all_results($tb);
                if ($qtd > 0) {
                    $vinculos[$meta['label']] = $qtd;
                }
            }
        }

        return $vinculos;
    }

    public function hasLinkedRecords(int $idUsuario): bool
    {
        return ! empty($this->getLinkedRecordsSummary($idUsuario));
    }

    public function getAllTipos()
    {
        $this->db->where('situacao', 1);

        return $this->db->get('tiposUsuario')->result();
    }

    public function getById($id)
    {
        $this->db->where('idUsuarios', (int) $id);
        $this->db->limit(1);

        return $this->db->get('usuarios')->row();
    }

    public function getAll()
    {
        return $this->db->get('usuarios')->result();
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

    public function emailEmUso($email, $ignoreId = null)
    {
        $email = mb_strtolower(trim((string) $email));
        if ($email === '') {
            return false;
        }

        $this->db->where('LOWER(TRIM(email)) =', $email);
        if ($ignoreId !== null && (int) $ignoreId > 0) {
            $this->db->where('idUsuarios !=', (int) $ignoreId);
        }

        return $this->db->count_all_results('usuarios') > 0;
    }

    public function cpfEmUso($cpf, $ignoreId = null)
    {
        $digits = preg_replace('/\D/', '', (string) $cpf);
        if ($digits === '') {
            return false;
        }

        $this->db->where("REPLACE(REPLACE(REPLACE(TRIM(cpf), '.', ''), '-', ''), '/', '') =", $digits);
        if ($ignoreId !== null && (int) $ignoreId > 0) {
            $this->db->where('idUsuarios !=', (int) $ignoreId);
        }

        return $this->db->count_all_results('usuarios') > 0;
    }
}
