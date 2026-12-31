<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_create_ci_sessions_table extends CI_Migration {

    public function up()
    {
        // Bancos criados a partir de dumps antigos (ex.: exportados de uma
        // hospedagem anterior) podem nao ter a tabela de sessoes. Sem ela,
        // com sess_driver = 'database' (padrao do sistema), o login chega a
        // autenticar, mas a sessao nao e gravada e o usuario e devolvido
        // para a tela de login.
        if (! $this->db->table_exists('ci_sessions')) {
            $this->dbforge->add_field(array(
                'id' => array(
                    'type' => 'VARCHAR',
                    'constraint' => '128',
                    'null' => false,
                ),
                'ip_address' => array(
                    'type' => 'VARCHAR',
                    'constraint' => '45',
                    'null' => false,
                ),
                'timestamp' => array(
                    'type' => 'INT',
                    'constraint' => '10',
                    'unsigned' => true,
                    'default' => 0,
                    'null' => false,
                ),
                'data' => array(
                    'type' => 'BLOB',
                    'null' => false,
                ),
            ));
            $this->dbforge->add_key('id', true);
            $this->dbforge->add_key('timestamp');
            $this->dbforge->create_table('ci_sessions');
        }
    }

    public function down()
    {
        $this->dbforge->drop_table('ci_sessions', true);
    }
}
