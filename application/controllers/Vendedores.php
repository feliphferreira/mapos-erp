<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Vendedores extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('form');
        $this->load->model('vendedores_model');
        $this->vendedores_model->ensureSchema();
        $this->data['menuVendedores'] = 'Vendedores';
    }

    private function podeVisualizar(): bool
    {
        $perm = $this->session->userdata('permissao');
        return $this->permission->checkPermission($perm, 'vVendedores')
            || $this->permission->checkPermission($perm, 'rDesempenho')
            || $this->permission->checkPermission($perm, 'cUsuario')
            || $this->permission->checkPermission($perm, 'cSistema');
    }

    private function podeEditar(): bool
    {
        $perm = $this->session->userdata('permissao');
        return $this->permission->checkPermission($perm, 'cUsuario')
            || $this->permission->checkPermission($perm, 'cSistema');
    }

    private function podePagarCarteira(): bool
    {
        $perm = $this->session->userdata('permissao');
        return $this->permission->checkPermission($perm, 'pagarCarteira');
    }

    private function sanitizarLinhaXlsx(array $linha): array
    {
        foreach ($linha as $k => $v) {
            if (is_string($v) && $v !== '' && preg_match('/^[=+\-@\t\r]/', $v)) {
                $linha[$k] = "'" . $v;
            }
        }
        return $linha;
    }

    private function montarTextoWhatsappPagamento(object $pg, array $itens, ?object $emitente): string
    {
        $nomeLoja = trim(html_entity_decode((string) ($emitente->nome ?? 'Loja'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $vendNome = trim(html_entity_decode((string) ($pg->vendedor_nome ?? 'Vendedor'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $pagoEm = ! empty($pg->pago_em) ? date('d/m/Y H:i:s', strtotime((string) $pg->pago_em)) : '—';
        $valorFmt = 'R$ ' . number_format((float) ($pg->valor_pago ?? 0), 2, ',', '.');
        $forma = trim((string) ($pg->forma_pgto ?? 'PIX'));

        $linhas = [
            '*COMPROVANTE DE PAGAMENTO DE COMISSÃO*',
            $nomeLoja,
            '',
            '• Pagamento: *#' . (int) $pg->id . '*',
            '• Vendedor: *' . $vendNome . '*',
            '• Data e hora: ' . $pagoEm,
            '• Forma: ' . $forma,
            '• Valor pago: *' . $valorFmt . '*',
        ];
        if (! empty($pg->pago_por_nome)) {
            $linhas[] = '• Autorizado por: ' . trim(html_entity_decode((string) $pg->pago_por_nome, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        if (! empty($pg->observacoes)) {
            $linhas[] = '• Obs.: ' . trim(html_entity_decode((string) $pg->observacoes, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        if (! empty($itens)) {
            $linhas[] = '';
            $linhas[] = '*Documentos quitados (' . count($itens) . '):*';
            foreach ($itens as $it) {
                $lbl = ((string) $it->origem === 'os' ? 'O.S. #' : 'Venda #') . (int) $it->doc_id;
                $cli = trim(html_entity_decode((string) ($it->cliente_nome ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $vIt = (float) ($it->valor_comissao ?? 0);
                $vItFmt = ($vIt < 0 ? '- ' : '') . 'R$ ' . number_format(abs($vIt), 2, ',', '.');
                $tagEst = ((string) ($it->tipo_movimento ?? 'comissao') === 'estorno') ? ' [Estorno]' : '';
                $linhas[] = '• ' . $lbl . $tagEst . ($cli !== '' ? ' (' . $cli . ')' : '') . ' → ' . $vItFmt;
            }
        }
        $texto = implode("\n", $linhas);
        // Garante ausência de sequências corrompidas
        return preg_replace('/\?{3,}\x{FE0F}?\s*/u', '', $texto) ?? $texto;
    }

    private function montarUrlWhatsappPagamento(?string $telefone, string $texto): string
    {
        $digits = preg_replace('/\D+/', '', (string) ($telefone ?? ''));
        if ($digits !== '' && (strlen($digits) === 10 || strlen($digits) === 11)) {
            $digits = '55' . $digits;
        }
        $qs = ($digits !== '' ? 'phone=' . rawurlencode($digits) . '&' : '') . 'text=' . rawurlencode($texto);
        return 'https://api.whatsapp.com/send?' . $qs;
    }

    private function jsonResponse(int $status, array $payload)
    {
        return $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    private function carregarUsuariosAtivos(): array
    {
        return $this->db->select('idUsuarios, nome, email, situacao')
            ->from('usuarios')
            ->order_by('situacao', 'DESC')
            ->order_by('nome', 'ASC')
            ->get()
            ->result();
    }

    private function validarESalvar(int $id = 0): array
    {
        $nome = trim((string) $this->input->post('nome', true));
        $telefone = trim((string) $this->input->post('telefone', true));
        $email = trim((string) $this->input->post('email', true));
        $usuarioId = (int) $this->input->post('usuario_id');
        $tipoComissao = ($this->input->post('tipo_comissao') === 'valor') ? 'valor' : 'porcentagem';
        $baseComissao = ($this->input->post('base_comissao') === 'total') ? 'total' : 'lucro';
        $valorRaw = $this->input->post('valor_comissao');
        $valorComissao = Vendedores_model::parseDecimal($valorRaw);
        $aplicaProdutos = $this->input->post('aplica_produtos') ? 1 : 0;
        $aplicaServicos = $this->input->post('aplica_servicos') ? 1 : 0;
        $descontarAvarias = $this->input->post('descontar_avarias') ? 1 : 0;
        $situacao = ((string) $this->input->post('situacao') === '0') ? 0 : 1;
        $observacoes = trim((string) $this->input->post('observacoes', true));
        $metaInformada = ($this->input->post('meta_valor') !== null);
        $metaTipo = ($this->input->post('meta_tipo') === 'lucro') ? 'lucro' : 'faturamento';
        $metaValor = $metaInformada ? Vendedores_model::parseDecimal($this->input->post('meta_valor')) : null;

        $erros = [];
        if ($nome === '') {
            $erros[] = 'Informe o nome do vendedor.';
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Informe um e-mail válido.';
        }
        if ($valorComissao === null || $valorComissao < 0) {
            $erros[] = 'Informe um valor de comissão válido maior ou igual a zero.';
        } elseif ($tipoComissao === 'porcentagem' && $valorComissao > 100) {
            $erros[] = 'A comissão em porcentagem deve ser de 0% a 100%.';
        }
        if (! $aplicaProdutos && ! $aplicaServicos) {
            $erros[] = 'Selecione ao menos um tipo de item para aplicar a comissão.';
        }
        if ($metaInformada && trim((string) $this->input->post('meta_valor')) !== '' && ($metaValor === null || $metaValor < 0)) {
            $erros[] = 'Informe um valor de meta mensal válido maior ou igual a zero.';
        }

        if (! empty($erros)) {
            return ['ok' => false, 'erros' => $erros];
        }

        $payload = [
            'nome' => $nome,
            'telefone' => $telefone,
            'email' => $email,
            'usuario_id' => $usuarioId > 0 ? $usuarioId : null,
            'tipo_comissao' => $tipoComissao,
            'base_comissao' => $baseComissao,
            'valor_comissao' => $valorComissao,
            'aplica_produtos' => $aplicaProdutos,
            'aplica_servicos' => $aplicaServicos,
            'descontar_avarias' => $descontarAvarias,
            'situacao' => $situacao,
            'observacoes' => $observacoes,
        ];
        if ($metaInformada) {
            $payload['meta_tipo'] = $metaTipo;
            $payload['meta_valor'] = max(0.0, (float) ($metaValor ?? 0.0));
        }

        $savedId = $this->vendedores_model->salvar($payload, $id);

        return ['ok' => true, 'id' => $savedId];
    }

    public function index()
    {
        return $this->gerenciar();
    }

    public function gerenciar()
    {
        if (! $this->podeVisualizar()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar vendedores.');
            redirect(base_url());
        }

        $pesquisa = trim((string) ($this->input->get('pesquisa') ?? ''));
        $sitRaw = $this->input->get('situacao');
        $situacaoFiltro = ($sitRaw === '0' || $sitRaw === '1') ? (int) $sitRaw : null;

        $this->vendedores_model->sincronizarCarteiraVendedor(0);
        $carteirasResumo = $this->vendedores_model->getResumoCarteirasPorVendedor();
        $todosVendedores = $this->vendedores_model->getTodos();
        $results = $this->vendedores_model->getLista($pesquisa, $situacaoFiltro);

        $totalDisponivel = 0.0;
        $totalRetido = 0.0;
        $totalPagoMes = 0.0;
        $qtdAtivos = 0;
        foreach ($todosVendedores as $tv) {
            if ((int) $tv->situacao === 1) {
                $qtdAtivos++;
            }
            $resV = $carteirasResumo[(int) $tv->id] ?? null;
            if ($resV) {
                $totalDisponivel += (float) $resV['disponivel'];
                $totalRetido += (float) $resV['retido'];
                $totalPagoMes += (float) $resV['pago_mes'];
            }
        }

        $podeExcluirMap = [];
        foreach ($results as $r) {
            $podeExcluirMap[(int) $r->id] = $this->vendedores_model->podeExcluir((int) $r->id);
        }

        $this->data['results'] = $results;
        $this->data['carteiras_resumo'] = $carteirasResumo;
        $this->data['pode_excluir_map'] = $podeExcluirMap;
        $this->data['carteira_kpis'] = [
            'disponivel' => round($totalDisponivel, 2),
            'retido' => round($totalRetido, 2),
            'pago_mes' => round($totalPagoMes, 2),
            'ativos' => $qtdAtivos,
        ];
        $this->data['pesquisa'] = $pesquisa;
        $this->data['situacao_filtro'] = $sitRaw === null ? '' : (string) $sitRaw;
        $this->data['metasAtivo'] = ! isset($this->data['configuration']['comissao_metas_ativo']) || ! empty($this->data['configuration']['comissao_metas_ativo']);
        $this->data['podeEditar'] = $this->podeEditar();
        $this->data['podePagarCarteira'] = $this->podePagarCarteira();
        $this->data['podeRelatorio'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'rFinanceiro')
            || $this->permission->checkPermission($this->session->userdata('permissao'), 'rVenda')
            || $this->permission->checkPermission($this->session->userdata('permissao'), 'rOs');
        $this->data['view'] = 'vendedores/vendedores';

        return $this->layout();
    }

    public function adicionar()
    {
        if (! $this->podeEditar()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para cadastrar vendedores.');
            redirect(site_url('vendedores'));
        }

        $this->data['custom_error'] = '';
        if (strtolower((string) $this->input->method()) === 'post') {
            $res = $this->validarESalvar(0);
            if ($res['ok']) {
                $this->session->set_flashdata('success', 'Vendedor cadastrado com sucesso!');
                log_info('Cadastrou o vendedor ID: ' . $res['id']);
                redirect(site_url('vendedores'));
            }
            $this->data['custom_error'] = implode('<br>', array_map(static fn ($e) => htmlspecialchars($e, ENT_QUOTES, 'UTF-8'), $res['erros']));
        }

        $this->data['result'] = null;
        $this->data['usuarios'] = $this->carregarUsuariosAtivos();
        $this->data['metasAtivo'] = ! isset($this->data['configuration']['comissao_metas_ativo']) || ! empty($this->data['configuration']['comissao_metas_ativo']);
        $this->data['view'] = 'vendedores/form_vendedor';

        return $this->layout();
    }

    public function editar($id = 0)
    {
        if (! $this->podeEditar()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar vendedores.');
            redirect(site_url('vendedores'));
        }

        $id = (int) $id;
        $vendedor = $this->vendedores_model->getById($id);
        if (! $vendedor) {
            $this->session->set_flashdata('error', 'Vendedor não encontrado.');
            redirect(site_url('vendedores'));
        }

        $this->data['custom_error'] = '';
        if (strtolower((string) $this->input->method()) === 'post') {
            $res = $this->validarESalvar($id);
            if ($res['ok']) {
                $this->session->set_flashdata('success', 'Vendedor atualizado com sucesso!');
                log_info('Editou o vendedor ID: ' . $id);
                redirect(site_url('vendedores'));
            }
            $this->data['custom_error'] = implode('<br>', array_map(static fn ($e) => htmlspecialchars($e, ENT_QUOTES, 'UTF-8'), $res['erros']));
            $vendedor = (object) array_merge((array) $vendedor, [
                'nome' => (string) $this->input->post('nome'),
                'telefone' => (string) $this->input->post('telefone'),
                'email' => (string) $this->input->post('email'),
                'usuario_id' => (int) $this->input->post('usuario_id') ?: null,
                'tipo_comissao' => $this->input->post('tipo_comissao') === 'valor' ? 'valor' : 'porcentagem',
                'base_comissao' => $this->input->post('base_comissao') === 'total' ? 'total' : 'lucro',
                'valor_comissao' => Vendedores_model::parseDecimal($this->input->post('valor_comissao')) ?? 0,
                'aplica_produtos' => $this->input->post('aplica_produtos') ? 1 : 0,
                'aplica_servicos' => $this->input->post('aplica_servicos') ? 1 : 0,
                'descontar_avarias' => $this->input->post('descontar_avarias') ? 1 : 0,
                'meta_tipo' => $this->input->post('meta_tipo') === 'lucro' ? 'lucro' : 'faturamento',
                'meta_valor' => Vendedores_model::parseDecimal($this->input->post('meta_valor')) ?? 0,
                'situacao' => ((string) $this->input->post('situacao') === '0') ? 0 : 1,
                'observacoes' => (string) $this->input->post('observacoes'),
            ]);
        }

        $this->data['result'] = $vendedor;
        $this->data['usuarios'] = $this->carregarUsuariosAtivos();
        $this->data['metasAtivo'] = ! isset($this->data['configuration']['comissao_metas_ativo']) || ! empty($this->data['configuration']['comissao_metas_ativo']);
        $this->data['view'] = 'vendedores/form_vendedor';

        return $this->layout();
    }

    public function alternarSituacao($id = 0)
    {
        if (! $this->podeEditar()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para alterar vendedores.');
            redirect(site_url('vendedores'));
        }
        if (strtolower((string) $this->input->method()) !== 'post') {
            redirect(site_url('vendedores'));
        }

        $id = (int) $id;
        $vendedor = $this->vendedores_model->getById($id);
        if (! $vendedor) {
            $this->session->set_flashdata('error', 'Vendedor não encontrado.');
            redirect(site_url('vendedores'));
        }

        $novaSituacao = ((int) $vendedor->situacao === 1) ? 0 : 1;
        $this->vendedores_model->alterarSituacao($id, $novaSituacao);
        $this->session->set_flashdata('success', $novaSituacao === 1 ? 'Vendedor ativado com sucesso!' : 'Vendedor inativado com sucesso!');
        log_info(($novaSituacao === 1 ? 'Ativou' : 'Inativou') . ' o vendedor ID: ' . $id);
        redirect(site_url('vendedores'));
    }

    public function excluir()
    {
        if (! $this->podeEditar()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir vendedores.');
            redirect(site_url('vendedores'));
        }
        if (strtolower((string) $this->input->method()) !== 'post') {
            redirect(site_url('vendedores'));
        }

        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            $this->session->set_flashdata('error', 'Vendedor inválido para exclusão.');
            redirect(site_url('vendedores'));
        }

        $checkExcl = $this->vendedores_model->podeExcluir($id);
        if (! $checkExcl['ok']) {
            $this->session->set_flashdata('error', $checkExcl['motivo']);
            redirect(site_url('vendedores'));
        }

        if (! $this->vendedores_model->excluir($id)) {
            $this->session->set_flashdata('error', 'Não foi possível excluir o vendedor.');
        } else {
            $this->session->set_flashdata('success', 'Vendedor excluído com sucesso!');
            log_info('Excluiu o vendedor ID: ' . $id);
        }

        redirect(site_url('vendedores'));
    }

    public function carteira($id = 0)
    {
        if (! $this->podeVisualizar()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar a carteira de vendedores.');
            redirect(base_url());
        }

        $id = (int) $id;
        $hoje = date('Y-m-d');
        $periodo = strtolower(trim((string) ($this->input->get('periodo') ?? '')));
        $dataInicial = trim((string) ($this->input->get('dataInicial') ?? ''));
        $dataFinal = trim((string) ($this->input->get('dataFinal') ?? ''));

        if ($dataInicial === '' && $dataFinal === '') {
            switch ($periodo) {
                case 'hoje':
                    $dataInicial = $hoje;
                    $dataFinal = $hoje;
                    break;
                case '7dias':
                    $dataInicial = date('Y-m-d', strtotime('-6 days'));
                    $dataFinal = $hoje;
                    break;
                case 'mes':
                    $dataInicial = date('Y-m-01');
                    $dataFinal = $hoje;
                    break;
                case 'mes_anterior':
                    $dataInicial = date('Y-m-01', strtotime('first day of last month'));
                    $dataFinal = date('Y-m-t', strtotime('last day of last month'));
                    break;
                case 'todos':
                default:
                    $periodo = 'todos';
                    $dataInicial = '';
                    $dataFinal = '';
                    break;
            }
        } else {
            if ($periodo === '') {
                $periodo = 'personalizado';
            }
            if ($dataInicial !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicial)) {
                $dataInicial = '';
            }
            if ($dataFinal !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFinal)) {
                $dataFinal = '';
            }
        }

        $aba = strtolower(trim((string) ($this->input->get('aba') ?? '')));
        if (! in_array($aba, ['disponivel', 'retido', 'historico'], true)) {
            $aba = ($periodo !== 'todos' || $dataInicial !== '' || $dataFinal !== '') ? 'historico' : 'disponivel';
        }

        $dados = $this->vendedores_model->getDadosCarteira($id, [
            'dataInicial' => $dataInicial,
            'dataFinal' => $dataFinal,
        ]);

        if (! $dados) {
            $this->session->set_flashdata('error', 'Vendedor não encontrado.');
            redirect(site_url('vendedores'));
        }

        $format = strtolower(trim((string) ($this->input->get('format') ?? '')));
        if ($format === 'xls') {
            $vend = $dados['vendedor'];
            $res = $dados['resumo'];
            $pagamentos = $dados['pagamentos'];
            $pagIds = array_map(static fn ($p) => (int) $p->id, $pagamentos);
            $itensPagos = $this->vendedores_model->getItensPorPagamentosIds($pagIds);
            $mapaPagData = [];
            foreach ($pagamentos as $pg) {
                $mapaPagData[(int) $pg->id] = ! empty($pg->pago_em) ? date('d/m/Y H:i:s', strtotime((string) $pg->pago_em)) : '—';
            }

            if ($dataInicial !== '' && $dataFinal !== '') {
                $periodoTxt = date('d/m/Y', strtotime($dataInicial)) . ' a ' . date('d/m/Y', strtotime($dataFinal));
            } elseif ($dataInicial !== '') {
                $periodoTxt = 'A partir de ' . date('d/m/Y', strtotime($dataInicial));
            } elseif ($dataFinal !== '') {
                $periodoTxt = 'Até ' . date('d/m/Y', strtotime($dataFinal));
            } else {
                $periodoTxt = 'Todos os períodos';
            }

            $writer = new XLSXWriter();
            $writer->writeSheetHeader('Resumo', ['Indicador' => 'string', 'Valor' => 'string']);
            $resumoRows = [
                ['Vendedor', (string) $vend->nome],
                ['Regra de Comissão', Vendedores_model::formatarRegraComissao($vend)],
                ['Período Filtrado', $periodoTxt],
                ['Saldo na Carteira', 'R$ ' . number_format((float) $res['disponivel'], 2, ',', '.')],
                ['Retido Fora', 'R$ ' . number_format((float) $res['retido'], 2, ',', '.')],
                ['Pago no Período', 'R$ ' . number_format((float) $res['pago_periodo'], 2, ',', '.')],
                ['Pagamentos no Período', (string) (int) $res['pagamentos_qtd_periodo']],
                ['Total Já Pago', 'R$ ' . number_format((float) $res['total_pago_geral'], 2, ',', '.')],
            ];
            foreach ($resumoRows as $rr) {
                $writer->writeSheetRow('Resumo', $this->sanitizarLinhaXlsx($rr));
            }

            $writer->writeSheetHeader('Pagamentos', [
                'Pagamento' => 'string',
                'Data e Hora' => 'string',
                'Forma' => 'string',
                'Itens' => 'integer',
                'Autorizado por' => 'string',
                'Valor Pago' => 'price',
                'Financeiro' => 'string',
                'Observações' => 'string',
            ]);
            foreach ($pagamentos as $pg) {
                $writer->writeSheetRow('Pagamentos', $this->sanitizarLinhaXlsx([
                    '#' . (int) $pg->id,
                    ! empty($pg->pago_em) ? date('d/m/Y H:i:s', strtotime((string) $pg->pago_em)) : '—',
                    (string) ($pg->forma_pgto ?? ''),
                    (int) ($pg->qtd_itens ?? 0),
                    (string) ($pg->pago_por_nome ?? ''),
                    round((float) ($pg->valor_pago ?? 0), 2),
                    ! empty($pg->lancamentos_id) ? ('Despesa #' . (int) $pg->lancamentos_id) : '—',
                    (string) ($pg->observacoes ?? ''),
                ]));
            }

            $writer->writeSheetHeader('Documentos_Pagos', [
                'Pagamento' => 'string',
                'Data Pagamento' => 'string',
                'Documento' => 'string',
                'Cliente' => 'string',
                'Data Doc.' => 'string',
                'Tipo' => 'string',
                'Regra' => 'string',
                'Comissão' => 'price',
                'Observação' => 'string',
            ]);
            foreach ($itensPagos as $it) {
                $docLbl = ((string) $it->origem === 'os' ? 'O.S. #' : 'Venda #') . (int) $it->doc_id;
                $dtDoc = ! empty($it->data_documento) && $it->data_documento !== '0000-00-00' ? date('d/m/Y', strtotime((string) $it->data_documento)) : '—';
                $writer->writeSheetRow('Documentos_Pagos', $this->sanitizarLinhaXlsx([
                    '#' . (int) $it->pagamento_id,
                    $mapaPagData[(int) $it->pagamento_id] ?? '—',
                    $docLbl,
                    html_entity_decode((string) ($it->cliente_nome ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    $dtDoc,
                    ((string) ($it->tipo_movimento ?? 'comissao') === 'estorno') ? 'Estorno' : 'Comissão',
                    (string) ($it->regra_resumo ?? ''),
                    round((float) ($it->valor_comissao ?? 0), 2),
                    (string) ($it->observacao ?? ''),
                ]));
            }

            $arquivo = $writer->writeToString();
            $this->load->helper('download');
            force_download('carteira_pagamentos_vendedor_' . $id . '_' . date('Ymd') . '.xlsx', $arquivo);
            return;
        }

        $perm = $this->session->userdata('permissao');
        $this->data['carteira'] = $dados;
        $this->data['filtros'] = [
            'periodo' => $periodo,
            'dataInicial' => $dataInicial,
            'dataFinal' => $dataFinal,
        ];
        $this->data['aba_ativa'] = $aba;
        $this->data['carteira_proporcional'] = $this->vendedores_model->isCarteiraProporcionalAtiva();
        $this->data['podeEditar'] = $this->podeEditar();
        $this->data['podePagarCarteira'] = $this->podePagarCarteira();
        $this->data['podeLancarFinanceiro'] = $this->permission->checkPermission($perm, 'aLancamento');
        $this->data['lancarFinanceiroPadrao'] = ! empty($this->data['configuration']['comissao_lancar_financeiro']);
        $this->data['podeRelatorio'] = $this->permission->checkPermission($perm, 'rDesempenho')
            || $this->permission->checkPermission($perm, 'rFinanceiro');
        $this->data['formas_pgto'] = ['PIX', 'Dinheiro', 'Transferência', 'Cartão de Débito', 'Cartão de Crédito', 'Cheque', 'Outro'];
        $this->data['usuario_logado_nome'] = (string) ($this->session->userdata('nome_admin') ?: 'Usuário');
        $this->data['view'] = 'vendedores/carteira';

        return $this->layout();
    }

    public function pagarCarteira($id = 0)
    {
        if (strtolower((string) $this->input->method()) !== 'post') {
            return $this->jsonResponse(405, ['result' => false, 'message' => 'Método não permitido.']);
        }

        if (! $this->podePagarCarteira()) {
            return $this->jsonResponse(403, ['result' => false, 'message' => 'Você não tem permissão para pagar a carteira de vendedores.']);
        }

        $id = (int) $id;
        if ($id <= 0) {
            return $this->jsonResponse(422, ['result' => false, 'message' => 'Vendedor inválido.']);
        }

        // Rate-limit em sessão para tentativas de senha inválida (máx. 5 em 5 min)
        $agoraTs = time();
        $rateKey = 'carteira_pwd_fail';
        $rate = $this->session->userdata($rateKey);
        if (! is_array($rate) || ($rate['reset_at'] ?? 0) <= $agoraTs) {
            $rate = ['count' => 0, 'reset_at' => $agoraTs + 300];
        }
        if ((int) $rate['count'] >= 5) {
            $espera = max(1, (int) $rate['reset_at'] - $agoraTs);
            return $this->jsonResponse(429, [
                'result' => false,
                'message' => 'Muitas tentativas incorretas. Aguarde ' . $espera . ' segundo(s) para tentar novamente.',
            ]);
        }

        // Lê senha sem xss_clean (§3.6)
        $senha = (string) $this->input->post('senha', false);
        if ($senha === '') {
            return $this->jsonResponse(422, ['result' => false, 'message' => 'Informe sua senha para confirmar o pagamento.']);
        }

        $usuarioId = (int) $this->session->userdata('id_admin');
        $usuario = $this->db->select('idUsuarios, nome, senha, situacao')
            ->from('usuarios')
            ->where('idUsuarios', $usuarioId)
            ->limit(1)
            ->get()
            ->row();

        if (! $usuario || (int) ($usuario->situacao ?? 1) !== 1) {
            return $this->jsonResponse(403, ['result' => false, 'message' => 'Usuário autenticado inválido ou inativo.']);
        }

        if (! password_verify($senha, (string) $usuario->senha)) {
            $rate['count'] = ((int) $rate['count']) + 1;
            $this->session->set_userdata($rateKey, $rate);
            $restantes = max(0, 5 - (int) $rate['count']);
            log_info('Tentativa de senha incorreta ao pagar carteira do vendedor ID: ' . $id);
            return $this->jsonResponse(403, [
                'result' => false,
                'message' => $restantes > 0
                    ? 'Senha incorreta. Tentativas restantes: ' . $restantes . '.'
                    : 'Senha incorreta. Limite temporário atingido; aguarde 5 minutos.',
            ]);
        }

        $this->session->unset_userdata($rateKey);

        $formaPgto = trim((string) ($this->input->post('forma_pgto', true) ?? 'PIX'));
        $observacoes = trim((string) ($this->input->post('observacoes', true) ?? ''));
        $querLancarFin = ((string) $this->input->post('lancar_financeiro') === '1');
        $podeLancarFin = $this->permission->checkPermission($this->session->userdata('permissao'), 'aLancamento');
        $lancarFin = ($querLancarFin && $podeLancarFin);

        $res = $this->vendedores_model->pagarCarteira(
            $id,
            (int) $usuario->idUsuarios,
            (string) ($usuario->nome ?: 'Usuário'),
            $formaPgto !== '' ? $formaPgto : 'PIX',
            $observacoes,
            $lancarFin
        );

        if (! $res['ok']) {
            return $this->jsonResponse(422, ['result' => false, 'message' => $res['msg']]);
        }

        $valorFmt = 'R$ ' . number_format((float) $res['valor_pago'], 2, ',', '.');
        log_info(sprintf(
            'Pagou carteira do vendedor %s (ID %d). Pagamento #%d · Valor: %s · Forma: %s · Itens: %d%s',
            $res['vendedor_nome'],
            $id,
            (int) $res['pagamento_id'],
            $valorFmt,
            $res['forma_pgto'],
            (int) $res['qtd_itens'],
            ! empty($res['lancamentos_id']) ? ' · Lançamento Financeiro #' . (int) $res['lancamentos_id'] : ''
        ));

        return $this->jsonResponse(200, [
            'result' => true,
            'pagamento_id' => (int) $res['pagamento_id'],
            'valor_pago' => (float) $res['valor_pago'],
            'valor_pago_fmt' => $valorFmt,
            'pago_em_fmt' => (string) $res['pago_em_fmt'],
            'lancamentos_id' => $res['lancamentos_id'],
            'message' => 'Pagamento de ' . $valorFmt . ' registrado em ' . $res['pago_em_fmt'] . '. A carteira foi zerada!',
        ]);
    }

    public function detalhesPagamento($pagamentoId = 0)
    {
        if (! $this->podeVisualizar()) {
            return $this->jsonResponse(403, ['result' => false, 'message' => 'Sem permissão para visualizar detalhes do pagamento.']);
        }

        $pagamentoId = (int) $pagamentoId;
        $vendedorId = (int) $this->input->get('vendedor_id');
        $dados = $this->vendedores_model->getDetalhesPagamento($pagamentoId, $vendedorId > 0 ? $vendedorId : 0);
        if (! $dados) {
            return $this->jsonResponse(404, ['result' => false, 'message' => 'Pagamento não encontrado.']);
        }

        $pg = $dados['pagamento'];
        $itensOut = [];
        foreach ($dados['itens'] as $it) {
            $isOs = ((string) $it->origem === 'os');
            $itensOut[] = [
                'id' => (int) $it->id,
                'origem' => (string) $it->origem,
                'doc_id' => (int) $it->doc_id,
                'doc_label' => ($isOs ? 'O.S. #' : 'Venda #') . (int) $it->doc_id,
                'doc_url' => site_url(($isOs ? 'os/visualizar/' : 'vendas/visualizar/') . (int) $it->doc_id),
                'tipo_movimento' => (string) ($it->tipo_movimento ?? 'comissao'),
                'cliente_nome' => html_entity_decode((string) ($it->cliente_nome ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'data_documento_fmt' => ! empty($it->data_documento) && $it->data_documento !== '0000-00-00' ? date('d/m/Y', strtotime((string) $it->data_documento)) : '—',
                'valor_documento_fmt' => 'R$ ' . number_format((float) ($it->valor_documento ?? 0), 2, ',', '.'),
                'valor_comissao' => round((float) $it->valor_comissao, 2),
                'valor_comissao_fmt' => ((float) $it->valor_comissao < 0 ? '- ' : '') . 'R$ ' . number_format(abs((float) $it->valor_comissao), 2, ',', '.'),
                'regra_resumo' => (string) ($it->regra_resumo ?? ''),
                'observacao' => (string) ($it->observacao ?? ''),
            ];
        }

        $this->load->model('mapos_model');
        $emitente = $this->mapos_model->getEmitente();
        $txtZap = $this->montarTextoWhatsappPagamento($pg, $dados['itens'], $emitente ?: null);
        $zapUrl = $this->montarUrlWhatsappPagamento($pg->vendedor_telefone ?? '', $txtZap);
        $compUrl = site_url('vendedores/comprovantePagamento/' . (int) $pg->id . '?vendedor_id=' . (int) $pg->vendedores_id);
        $pdfUrl = $compUrl . '&format=pdf';

        return $this->jsonResponse(200, [
            'result' => true,
            'pagamento' => [
                'id' => (int) $pg->id,
                'vendedores_id' => (int) $pg->vendedores_id,
                'vendedor_nome' => html_entity_decode((string) ($pg->vendedor_nome ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'vendedor_telefone' => (string) ($pg->vendedor_telefone ?? ''),
                'valor_pago_fmt' => 'R$ ' . number_format((float) $pg->valor_pago, 2, ',', '.'),
                'qtd_itens' => (int) $pg->qtd_itens,
                'forma_pgto' => (string) ($pg->forma_pgto ?? ''),
                'observacoes' => html_entity_decode((string) ($pg->observacoes ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'lancamentos_id' => ! empty($pg->lancamentos_id) ? (int) $pg->lancamentos_id : null,
                'pago_por_nome' => html_entity_decode((string) ($pg->pago_por_nome ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'pago_em_fmt' => ! empty($pg->pago_em) ? date('d/m/Y H:i:s', strtotime((string) $pg->pago_em)) : '—',
                'comprovante_url' => $compUrl,
                'pdf_url' => $pdfUrl,
                'whatsapp_url' => $zapUrl,
            ],
            'itens' => $itensOut,
        ]);
    }

    public function comprovantePagamento($pagamentoId = 0)
    {
        if (! $this->podeVisualizar()) {
            $this->session->set_flashdata('error', 'Sem permissão para visualizar comprovante de pagamento.');
            redirect(base_url());
        }

        $pagamentoId = (int) $pagamentoId;
        $vendedorId = (int) $this->input->get('vendedor_id');
        $dados = $this->vendedores_model->getDetalhesPagamento($pagamentoId, $vendedorId > 0 ? $vendedorId : 0);
        if (! $dados) {
            $this->session->set_flashdata('error', 'Pagamento não encontrado.');
            redirect(site_url('vendedores'));
        }

        $this->load->model('mapos_model');
        $emitente = $this->mapos_model->getEmitente();
        $pg = $dados['pagamento'];
        $itens = $dados['itens'];
        $txtZap = $this->montarTextoWhatsappPagamento($pg, $itens, $emitente ?: null);
        $zapUrl = $this->montarUrlWhatsappPagamento($pg->vendedor_telefone ?? '', $txtZap);

        $viewData = [
            'pagamento' => $pg,
            'itens' => $itens,
            'emitente' => $emitente ?: null,
            'whatsapp_url' => $zapUrl,
            'pdf_url' => site_url('vendedores/comprovantePagamento/' . $pagamentoId . '?vendedor_id=' . (int) $pg->vendedores_id . '&format=pdf'),
            'voltar_url' => site_url('vendedores/carteira/' . (int) $pg->vendedores_id . '?aba=historico'),
        ];

        $format = strtolower(trim((string) ($this->input->get('format') ?? '')));
        if ($format === 'pdf') {
            $this->load->helper('mpdf');
            $html = $this->load->view('vendedores/comprovante_pagamento_pdf', $viewData, true);
            pdf_create($html, 'comprovante_carteira_' . $pagamentoId, true, false);
            return;
        }

        $this->load->view('vendedores/comprovante_pagamento', $viewData);
    }
}
