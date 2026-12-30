<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Permissoes extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cPermissao')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar as permissões no sistema.');
            redirect(base_url());
        }

        $this->load->helper(['form', 'codegen_helper']);
        $this->load->model('permissoes_model');
        $this->data['menuConfiguracoes'] = 'Permissões';
    }

    public function index()
    {
        return $this->gerenciar();
    }

    public function gerenciar()
    {
        $this->load->library('pagination');

        $pesquisa = trim((string) ($this->input->get('pesquisa', true) ?? ''));
        $situacao = trim((string) ($this->input->get('situacao', true) ?? ''));
        if (! in_array($situacao, ['', 'ativos', 'inativos'], true)) {
            $situacao = '';
        }

        $perPage = max(10, (int) ($this->data['configuration']['per_page'] ?? 20));
        $totalRows = $this->permissoes_model->countFiltered($pesquisa, $situacao);
        $offset = max(0, (int) $this->uri->segment(3));

        $config = $this->data['configuration'];
        $config['base_url'] = site_url('permissoes/gerenciar/');
        $config['total_rows'] = $totalRows;
        $config['per_page'] = $perPage;
        $config['uri_segment'] = 3;
        $config['reuse_query_string'] = true;
        $config['num_links'] = 2;
        $this->pagination->initialize($config);

        $rows = $this->permissoes_model->getFiltered($pesquisa, $situacao, $perPage, $offset);
        $totalChaves = count(Permission::getAllKeys());

        foreach ($rows as $r) {
            $decoded = Permission::decodePermissions($r->permissoes ?? '');
            $effective = Permission::resolveEffectiveMap($decoded);
            $r->qtd_ativas = count(array_filter($effective));
            $r->qtd_total = $totalChaves;
            $r->classificacao = Permission::classificarPerfil($effective);
            $r->pct_ativas = $totalChaves > 0 ? (int) round(($r->qtd_ativas / $totalChaves) * 100) : 0;
            $r->max_desconto_pct = Permission::extractMaxDescontoPct($decoded);
        }

        $this->data['results'] = $rows;
        $this->data['stats'] = $this->permissoes_model->getResumoStats();
        $this->data['filtro_pesquisa'] = $pesquisa;
        $this->data['filtro_situacao'] = $situacao;
        $this->data['perm_atual_id'] = (int) $this->session->userdata('permissao');
        $this->data['view'] = 'permissoes/permissoes';

        return $this->layout();
    }

    private function coletarPermissoesPost(): array
    {
        $permissoes = [];
        foreach (Permission::getAllKeys() as $key) {
            $val = $this->input->post($key);
            $permissoes[$key] = ((string) $val === '1' || $val === 1 || $val === true) ? '1' : '0';
        }
        $maxRaw = trim((string) ($this->input->post('max_desconto_pct') ?? ''));
        if ($maxRaw !== '') {
            $maxNorm = strpos($maxRaw, ',') !== false ? str_replace(['.', ','], ['', '.'], $maxRaw) : $maxRaw;
            $maxVal = (float) $maxNorm;
            if ($maxVal < 0) {
                $maxVal = 0.0;
            } elseif ($maxVal > 100) {
                $maxVal = 100.0;
            }
            $permissoes['max_desconto_pct'] = round($maxVal, 2);
        } else {
            $permissoes['max_desconto_pct'] = null;
        }

        return $permissoes;
    }

    public function adicionar()
    {
        $this->data['custom_error'] = '';
        $this->data['catalog'] = Permission::getCatalog();
        $this->data['presets'] = Permission::getPresets();
        $this->data['total_chaves'] = count(Permission::getAllKeys());

        if (strtolower((string) $this->input->method()) === 'post') {
            $nomePermissao = trim((string) $this->input->post('nome', true));
            $situacao = (string) $this->input->post('situacao') === '0' ? 0 : 1;
            $permissoes = $this->coletarPermissoesPost();

            if ($nomePermissao === '') {
                $this->data['custom_error'] = 'Informe o nome do perfil de permissão.';
            } elseif (mb_strlen($nomePermissao) > 80) {
                $this->data['custom_error'] = 'O nome do perfil deve ter no máximo 80 caracteres.';
            } elseif ($this->permissoes_model->nomeEmUso($nomePermissao)) {
                $this->data['custom_error'] = 'Já existe um perfil de permissão com este nome.';
            } else {
                $data = [
                    'nome' => $nomePermissao,
                    'data' => date('Y-m-d'),
                    'permissoes' => serialize($permissoes),
                    'situacao' => $situacao,
                ];

                if ($this->permissoes_model->add('permissoes', $data)) {
                    $this->session->set_flashdata('success', 'Perfil de permissão criado com sucesso.');
                    log_info('Adicionou uma permissão: ' . $nomePermissao);
                    redirect(site_url('permissoes'));
                    return;
                }
                $this->data['custom_error'] = 'Não foi possível salvar o perfil de permissão.';
            }

            $this->data['perm_map'] = array_map(static fn ($v) => $v === '1', $permissoes);
            $this->data['form_nome'] = $nomePermissao;
            $this->data['form_situacao'] = $situacao;
            $this->data['form_max_desconto'] = $permissoes['max_desconto_pct'] ?? null;
        } else {
            $presetVendedor = $this->data['presets']['vendedor']['keys'] ?? [];
            $defaultMap = [];
            foreach (Permission::getAllKeys() as $k) {
                $defaultMap[$k] = in_array($k, $presetVendedor, true);
            }
            $this->data['perm_map'] = $defaultMap;
            $this->data['form_nome'] = '';
            $this->data['form_situacao'] = 1;
            $this->data['form_max_desconto'] = null;
        }

        $this->data['is_edit'] = false;
        $this->data['view'] = 'permissoes/adicionarPermissao';

        return $this->layout();
    }

    public function editar($idParam = null)
    {
        $idSeg = $idParam !== null ? (int) $idParam : (int) $this->uri->segment(3);
        $idPost = (int) $this->input->post('idPermissao');
        $id = $idSeg > 0 ? $idSeg : $idPost;

        if ($id <= 0) {
            $this->session->set_flashdata('error', 'Perfil de permissão não encontrado.');
            redirect(site_url('permissoes'));
            return;
        }

        $result = $this->permissoes_model->getById($id);
        if (! $result) {
            $this->session->set_flashdata('error', 'Perfil de permissão não encontrado.');
            redirect(site_url('permissoes'));
            return;
        }

        $permAtualUsuario = (int) $this->session->userdata('permissao');
        $this->data['custom_error'] = '';
        $this->data['catalog'] = Permission::getCatalog();
        $this->data['presets'] = Permission::getPresets();
        $this->data['total_chaves'] = count(Permission::getAllKeys());
        $this->data['result'] = $result;
        $this->data['total_usuarios'] = $this->permissoes_model->countUsuariosVinculados($id);
        $this->data['usuarios_ativos'] = $this->permissoes_model->countUsuariosVinculados($id, true);

        if (strtolower((string) $this->input->method()) === 'post') {
            $nomePermissao = trim((string) $this->input->post('nome', true));
            $situacao = (string) $this->input->post('situacao') === '0' ? 0 : 1;
            $permissoes = $this->coletarPermissoesPost();
            $avisos = [];

            if ($id === 1) {
                $situacao = 1;
                $permissoes['cPermissao'] = '1';
                $permissoes['cUsuario'] = '1';
                $avisos[] = 'Administrador principal mantém situação ativa e gestão de usuários e permissões.';
            } elseif ($id === $permAtualUsuario) {
                if ($situacao === 0) {
                    $situacao = 1;
                    $avisos[] = 'Você não pode desativar o perfil em uso pela sua própria conta.';
                }
                if ($permissoes['cPermissao'] !== '1') {
                    $permissoes['cPermissao'] = '1';
                    $avisos[] = 'Você não pode remover Gestão de Permissões do seu próprio perfil.';
                }
            }

            if ($situacao === 0 && $this->permissoes_model->countUsuariosVinculados($id, true) > 0) {
                $this->data['custom_error'] = 'Não é possível desativar este perfil enquanto houver usuários ativos vinculados a ele.';
            } elseif ($nomePermissao === '') {
                $this->data['custom_error'] = 'Informe o nome do perfil de permissão.';
            } elseif (mb_strlen($nomePermissao) > 80) {
                $this->data['custom_error'] = 'O nome do perfil deve ter no máximo 80 caracteres.';
            } elseif ($this->permissoes_model->nomeEmUso($nomePermissao, $id)) {
                $this->data['custom_error'] = 'Já existe outro perfil de permissão com este nome.';
            } else {
                $data = [
                    'nome' => $nomePermissao,
                    'permissoes' => serialize($permissoes),
                    'situacao' => $situacao,
                ];

                if ($this->permissoes_model->edit('permissoes', $data, 'idPermissao', $id)) {
                    $this->permission->clearCache($id);
                    $msgOk = 'Perfil de permissão atualizado com sucesso.';
                    if (! empty($avisos)) {
                        $msgOk .= ' ' . implode(' ', $avisos);
                    }
                    $this->session->set_flashdata('success', $msgOk);
                    log_info('Alterou uma permissão. ID: ' . $id);
                    redirect(site_url('permissoes/editar/' . $id));
                    return;
                }
                $this->data['custom_error'] = 'Não foi possível atualizar o perfil de permissão.';
            }

            $this->data['perm_map'] = array_map(static fn ($v) => $v === '1', $permissoes);
            $this->data['form_nome'] = $nomePermissao;
            $this->data['form_situacao'] = $situacao;
            $this->data['form_max_desconto'] = $permissoes['max_desconto_pct'] ?? null;
        } else {
            $decoded = Permission::decodePermissions($result->permissoes ?? '');
            $this->data['perm_map'] = Permission::resolveEffectiveMap($decoded);
            $this->data['form_nome'] = (string) $result->nome;
            $this->data['form_situacao'] = (int) $result->situacao;
            $this->data['form_max_desconto'] = Permission::extractMaxDescontoPct($decoded);
        }

        $this->data['is_edit'] = true;
        $this->data['view'] = 'permissoes/editarPermissao';

        return $this->layout();
    }

    public function duplicar()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            redirect(site_url('permissoes'));
            return;
        }

        $id = (int) $this->input->post('id');
        $orig = $id > 0 ? $this->permissoes_model->getById($id) : null;
        if (! $orig) {
            $this->session->set_flashdata('error', 'Perfil de permissão não encontrado para duplicar.');
            redirect(site_url('permissoes'));
            return;
        }

        $base = mb_substr(trim((string) $orig->nome), 0, 68);
        $novoNome = $base . ' - Cópia';
        $n = 2;
        while ($this->permissoes_model->nomeEmUso($novoNome) && $n < 50) {
            $suf = ' - Cópia ' . $n;
            $novoNome = mb_substr(trim((string) $orig->nome), 0, 80 - mb_strlen($suf)) . $suf;
            $n++;
        }

        $decoded = Permission::decodePermissions($orig->permissoes ?? '');
        $effective = Permission::resolveEffectiveMap($decoded);
        $perms = [];
        foreach (Permission::getAllKeys() as $k) {
            $perms[$k] = ! empty($effective[$k]) ? '1' : '0';
        }
        $perms['max_desconto_pct'] = Permission::extractMaxDescontoPct($decoded);

        if ($this->permissoes_model->add('permissoes', [
            'nome' => $novoNome,
            'data' => date('Y-m-d'),
            'permissoes' => serialize($perms),
            'situacao' => 1,
        ])) {
            $novoId = (int) $this->db->insert_id();
            log_info('Duplicou perfil de permissão ID ' . $id . ' para ID ' . $novoId);
            $this->session->set_flashdata('success', 'Perfil duplicado como "' . $novoNome . '".');
            redirect(site_url('permissoes/editar/' . $novoId));
            return;
        }

        $this->session->set_flashdata('error', 'Não foi possível duplicar o perfil de permissão.');
        redirect(site_url('permissoes'));
    }

    public function desativar()
    {
        return $this->alternar_situacao(0);
    }

    public function alternar_situacao($forcado = null)
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            redirect(site_url('permissoes'));
            return;
        }

        $id = (int) $this->input->post('id');
        $row = $id > 0 ? $this->permissoes_model->getById($id) : null;
        if (! $row) {
            $this->session->set_flashdata('error', 'Perfil de permissão não encontrado.');
            redirect(site_url('permissoes'));
            return;
        }

        $novaSit = $forcado !== null ? ((int) $forcado === 1 ? 1 : 0) : ((int) $row->situacao === 1 ? 0 : 1);

        if ($novaSit === 0) {
            if ($id === 1) {
                $this->session->set_flashdata('error', 'O perfil Administrador principal não pode ser desativado.');
                redirect(site_url('permissoes'));
                return;
            }
            if ($id === (int) $this->session->userdata('permissao')) {
                $this->session->set_flashdata('error', 'Você não pode desativar o perfil vinculado à sua própria conta.');
                redirect(site_url('permissoes'));
                return;
            }
            $ativos = $this->permissoes_model->countUsuariosVinculados($id, true);
            if ($ativos > 0) {
                $this->session->set_flashdata('error', 'Não é possível desativar este perfil: há ' . $ativos . ' usuário(s) ativo(s) vinculado(s).');
                redirect(site_url('permissoes'));
                return;
            }
        }

        if ($this->permissoes_model->edit('permissoes', ['situacao' => $novaSit], 'idPermissao', $id)) {
            $this->permission->clearCache($id);
            log_info(($novaSit === 1 ? 'Ativou' : 'Desativou') . ' uma permissão. ID: ' . $id);
            $this->session->set_flashdata('success', $novaSit === 1 ? 'Perfil reativado com sucesso.' : 'Perfil desativado com sucesso.');
        } else {
            $this->session->set_flashdata('error', 'Erro ao atualizar a situação do perfil.');
        }

        redirect(site_url('permissoes'));
    }

    public function excluir()
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            redirect(site_url('permissoes'));
            return;
        }

        $id = (int) $this->input->post('id');
        $row = $id > 0 ? $this->permissoes_model->getById($id) : null;
        if (! $row) {
            $this->session->set_flashdata('error', 'Perfil de permissão não encontrado.');
            redirect(site_url('permissoes'));
            return;
        }
        if ($id === 1) {
            $this->session->set_flashdata('error', 'O perfil Administrador principal não pode ser excluído.');
            redirect(site_url('permissoes'));
            return;
        }
        if ($id === (int) $this->session->userdata('permissao')) {
            $this->session->set_flashdata('error', 'Você não pode excluir o perfil em uso pela sua própria conta.');
            redirect(site_url('permissoes'));
            return;
        }
        $vinculados = $this->permissoes_model->countUsuariosVinculados($id);
        if ($vinculados > 0) {
            $this->session->set_flashdata('error', 'Não é possível excluir este perfil: existem ' . $vinculados . ' usuário(s) vinculado(s).');
            redirect(site_url('permissoes'));
            return;
        }

        if ($this->permissoes_model->delete('permissoes', 'idPermissao', $id)) {
            $this->permission->clearCache($id);
            log_info('Excluiu perfil de permissão ID: ' . $id);
            $this->session->set_flashdata('success', 'Perfil de permissão excluído com sucesso.');
        } else {
            $this->session->set_flashdata('error', 'Não foi possível excluir o perfil de permissão.');
        }

        redirect(site_url('permissoes'));
    }
}
