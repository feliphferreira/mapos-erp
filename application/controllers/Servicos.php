<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Servicos extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->helper('form');
        $this->load->model('servicos_model');
        $this->load->model('vitrine_model');
        $this->data['menuServicos'] = 'Serviços';
    }

    private function parseMoneyInput($raw): float
    {
        $str = str_replace(['R$', ' '], '', trim((string) $raw));
        if ($str === '') {
            return 0.0;
        }
        $hasComma = strpos($str, ',') !== false;
        $hasDot = strpos($str, '.') !== false;
        if ($hasComma && $hasDot) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif ($hasComma) {
            $str = str_replace(',', '.', $str);
        }

        return is_numeric($str) ? round((float) $str, 2) : 0.0;
    }

    private function parseVitrineNullableDecimal($raw)
    {
        $val = $this->parseMoneyInput($raw);

        return $val > 0 ? number_format($val, 2, '.', '') : null;
    }

    private function extrairDadosVitrineServicoPost(): array
    {
        $cat = mb_substr(trim((string) $this->input->post('vitrine_categoria')), 0, 100);
        $prazo = mb_substr(trim((string) $this->input->post('vitrine_prazo')), 0, 80);
        $img = mb_substr(trim((string) $this->input->post('vitrine_imagem')), 0, 255);

        return [
            'vitrine_ativo' => $this->input->post('vitrine_ativo') !== null ? ($this->input->post('vitrine_ativo') ? 1 : 0) : 1,
            'vitrine_destaque' => $this->input->post('vitrine_destaque') ? 1 : 0,
            'vitrine_sob_consulta' => $this->input->post('vitrine_sob_consulta') ? 1 : 0,
            'vitrine_categoria' => $cat !== '' ? $cat : null,
            'vitrine_prazo' => $prazo !== '' ? $prazo : null,
            'vitrine_imagem' => $img !== '' ? $img : null,
            'vitrine_preco' => $this->parseVitrineNullableDecimal($this->input->post('vitrine_preco')),
            'vitrine_preco_antigo' => $this->parseVitrineNullableDecimal($this->input->post('vitrine_preco_antigo')),
        ];
    }

    public function index()
    {
        $this->gerenciar();
    }

    public function gerenciar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vServico')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar serviços.');
            redirect(base_url());
        }

        $pesquisa = $this->input->get('pesquisa');

        $this->load->library('pagination');

        $this->data['configuration']['base_url'] = site_url('servicos/gerenciar/');
        $this->data['configuration']['total_rows'] = $this->servicos_model->count('servicos');
        if($pesquisa) {
            $this->data['configuration']['suffix'] = "?pesquisa={$pesquisa}";
            $this->data['configuration']['first_url'] = base_url("index.php/servicos")."\?pesquisa={$pesquisa}";
        }

        $this->pagination->initialize($this->data['configuration']);

        $this->data['results'] = $this->servicos_model->get('servicos', '*', $pesquisa, $this->data['configuration']['per_page'], $this->uri->segment(3));

        $this->data['view'] = 'servicos/servicos';

        return $this->layout();
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aServico')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar serviços.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';

        if ($this->form_validation->run('servicos') == false) {
            $this->data['custom_error'] = (validation_errors() ? '<div class="form_error">' . validation_errors() . '</div>' : false);
        } else {
            $this->servicos_model->ensureSchema();
            $this->vitrine_model->ensureSchema();
            $preco = number_format($this->parseMoneyInput($this->input->post('preco')), 2, '.', '');
            $precoCusto = number_format($this->parseMoneyInput($this->input->post('precoCusto')), 2, '.', '');

            $data = [
                'nome' => trim((string) $this->input->post('nome')),
                'descricao' => trim((string) $this->input->post('descricao')),
                'preco' => $preco,
                'precoCusto' => $precoCusto,
            ] + $this->extrairDadosVitrineServicoPost();

            $validFields = array_flip($this->db->list_fields('servicos'));
            $data = array_intersect_key($data, $validFields);

            if ($this->servicos_model->add('servicos', $data) == true) {
                $this->session->set_flashdata('success', 'Serviço adicionado com sucesso!');
                log_info('Adicionou um serviço');
                redirect(site_url('servicos/adicionar/'));
            } else {
                $dbErr = $this->db->error();
                log_message('error', 'Servicos::adicionar falha DB: ' . json_encode($dbErr));
                $msgErr = ! empty($dbErr['message']) ? htmlspecialchars((string) $dbErr['message'], ENT_QUOTES, 'UTF-8') : 'Não foi possível salvar o serviço.';
                $this->data['custom_error'] = '<div class="form_error"><p>Ocorreu um erro ao salvar o serviço: ' . $msgErr . '</p></div>';
            }
        }
        $vitCfg = $this->vitrine_model->getConfig();
        $this->data['vit_removebg_ativo'] = trim((string) ($vitCfg['removebg_api_key'] ?? '')) !== '';
        $this->data['view'] = 'servicos/adicionarServico';

        return $this->layout();
    }

    public function editar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eServico')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar serviços.');
            redirect(base_url());
        }
        $this->load->library('form_validation');
        $this->data['custom_error'] = '';

        if ($this->form_validation->run('servicos') == false) {
            $this->data['custom_error'] = (validation_errors() ? '<div class="form_error">' . validation_errors() . '</div>' : false);
        } else {
            $this->servicos_model->ensureSchema();
            $this->vitrine_model->ensureSchema();
            $preco = number_format($this->parseMoneyInput($this->input->post('preco')), 2, '.', '');
            $precoCusto = number_format($this->parseMoneyInput($this->input->post('precoCusto')), 2, '.', '');
            
            $data = [
                'nome' => trim((string) $this->input->post('nome')),
                'descricao' => trim((string) $this->input->post('descricao')),
                'preco' => $preco,
                'precoCusto' => $precoCusto,
            ] + $this->extrairDadosVitrineServicoPost();

            $validFields = array_flip($this->db->list_fields('servicos'));
            $data = array_intersect_key($data, $validFields);

            if ($this->servicos_model->edit('servicos', $data, 'idServicos', $this->input->post('idServicos')) == true) {
                $this->session->set_flashdata('success', 'Serviço editado com sucesso!');
                log_info('Alterou um serviço. ID: ' . $this->input->post('idServicos'));
                redirect(site_url('servicos/editar/') . $this->input->post('idServicos'));
            } else {
                $dbErr = $this->db->error();
                log_message('error', 'Servicos::editar falha DB: ' . json_encode($dbErr));
                $msgErr = ! empty($dbErr['message']) ? htmlspecialchars((string) $dbErr['message'], ENT_QUOTES, 'UTF-8') : 'Não foi possível atualizar o serviço.';
                $this->data['custom_error'] = '<div class="form_error"><p>Ocorreu um erro ao editar o serviço: ' . $msgErr . '</p></div>';
            }
        }

        $vitCfg = $this->vitrine_model->getConfig();
        $this->data['vit_removebg_ativo'] = trim((string) ($vitCfg['removebg_api_key'] ?? '')) !== '';
        $this->data['result'] = $this->servicos_model->getById($this->uri->segment(3));

        $this->data['view'] = 'servicos/editarServico';

        return $this->layout();
    }

    public function excluir()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dServico')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir serviços.');
            redirect(base_url());
        }

        $id = $this->input->post('id');
        if ($id == null) {
            $this->session->set_flashdata('error', 'Erro ao tentar excluir serviço.');
            redirect(site_url('servicos/gerenciar/'));
        }

        $this->servicos_model->delete('servicos_os', 'servicos_id', $id);
        $this->servicos_model->delete('servicos', 'idServicos', $id);

        log_info('Removeu um serviço. ID: ' . $id);

        $this->session->set_flashdata('success', 'Serviço excluido com sucesso!');
        redirect(site_url('servicos/gerenciar/'));
    }

    public function pesquisar()
    {
        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vServico')) {
            return $this->output->set_output(json_encode(['result' => []]));
        }

        $q = trim((string) $this->input->get('q'));
        $perPage = max(1, (int) ($this->data['configuration']['per_page'] ?? 50));

        $results = $q === ''
            ? $this->servicos_model->get('servicos', '*', '', $perPage, 0)
            : $this->servicos_model->get('servicos', '*', $q, 50, 0);
        $data = [];
        foreach ($results as $r) {
            $data[] = [
                'id' => $r->idServicos,
                'nome' => html_entity_decode((string) $r->nome, ENT_QUOTES, 'UTF-8'),
                'preco' => number_format((float) $r->preco, 2, ',', '.'),
                'descricao' => html_entity_decode((string) ($r->descricao ?? ''), ENT_QUOTES, 'UTF-8'),
            ];
        }

        return $this->output->set_output(json_encode(['result' => $data], JSON_UNESCAPED_UNICODE));
    }
}
