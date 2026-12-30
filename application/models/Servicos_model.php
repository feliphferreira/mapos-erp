<?php

class Servicos_model extends CI_Model
{
    /** @var array<string, bool> */
    private static $schemaCheckedByDb = [];

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function ensureSchema(): void
    {
        $dbKey = (string) ($this->db->database ?? 'default');
        if (! empty(self::$schemaCheckedByDb[$dbKey])) {
            return;
        }
        self::$schemaCheckedByDb[$dbKey] = true;

        if (! $this->db->table_exists('servicos')) {
            return;
        }

        if (! $this->db->field_exists('precoCusto', 'servicos')) {
            $after = $this->db->field_exists('preco', 'servicos') ? ' AFTER `preco`' : '';
            $this->db->query("ALTER TABLE `servicos` ADD COLUMN `precoCusto` DECIMAL(10,2) NULL DEFAULT 0.00{$after}");
        }

        $cols = $this->db->query("SHOW COLUMNS FROM `servicos`")->result();
        foreach ($cols as $c) {
            if (! in_array($c->Field, ['nome', 'descricao'], true)) {
                continue;
            }
            if (preg_match('/^varchar\((\d+)\)$/i', (string) $c->Type, $m) && (int) $m[1] < 255) {
                $nullSql = strtoupper((string) $c->Null) === 'NO' ? 'NOT NULL' : 'NULL DEFAULT NULL';
                $this->db->query("ALTER TABLE `servicos` MODIFY COLUMN `{$c->Field}` VARCHAR(255) {$nullSql}");
            }
        }
    }

    public function get($table, $fields, $where = '', $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $this->db->select($fields);
        $this->db->from($table);
        $this->db->order_by('idServicos', 'desc');
        $this->db->limit($perpage, $start);
        if ($where) {
            $words = preg_split('/\s+/', trim($where));
            $this->db->group_start();
            foreach ($words as $word) {
                $this->db->group_start();
                $this->db->like('nome', $word);
                $this->db->or_like('descricao', $word);
                $this->db->group_end();
            }
            $this->db->group_end();
        }

        $query = $this->db->get();

        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    public function getById($id)
    {
        $this->db->where('idServicos', $id);
        $this->db->limit(1);

        return $this->db->get('servicos')->row();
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
}
