<?php
// alterar para permissão de o cliente adicionar ou não a ordem de serviço
?>

<div class="row-fluid" style="margin-top: 0">
    <div class="span12" style="margin-left: 0">
        <div class="widget-box">
            <div class="widget-title">
                <span class="icon">
                    <i class="fas fa-diagnoses"></i>
                </span>
                <h5>Filtros e Resumo</h5>
            </div>
            <div class="widget-content">
                <form method="get" action="<?php echo current_url(); ?>" class="form-horizontal">
                    <div class="row-fluid">
                        <div class="span3">
                            <label>Status</label>
                            <select name="status" class="span12">
                                <option value="">Todos</option>
                                <option value="Aberto" <?php echo $this->input->get('status') == 'Aberto' ? 'selected' : ''; ?>>Aberto</option>
                                <option value="Em Andamento" <?php echo $this->input->get('status') == 'Em Andamento' ? 'selected' : ''; ?>>Em Andamento</option>
                                <option value="Orçamento" <?php echo $this->input->get('status') == 'Orçamento' ? 'selected' : ''; ?>>Orçamento</option>
                                <option value="Negociação" <?php echo $this->input->get('status') == 'Negociação' ? 'selected' : ''; ?>>Negociação</option>
                                <option value="Aprovado" <?php echo $this->input->get('status') == 'Aprovado' ? 'selected' : ''; ?>>Aprovado</option>
                                <option value="Aguardando Peças" <?php echo $this->input->get('status') == 'Aguardando Peças' ? 'selected' : ''; ?>>Aguardando Peças</option>
                                <option value="Faturado" <?php echo $this->input->get('status') == 'Faturado' ? 'selected' : ''; ?>>Faturado</option>
                                <option value="Finalizado" <?php echo $this->input->get('status') == 'Finalizado' ? 'selected' : ''; ?>>Finalizado</option>
                                <option value="Cancelado" <?php echo $this->input->get('status') == 'Cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                            </select>
                        </div>
                        <div class="span2">
                            <label>De (Data Inicial)</label>
                            <input type="date" name="dataInicial" class="span12" value="<?php echo $this->input->get('dataInicial'); ?>">
                        </div>
                        <div class="span2">
                            <label>Até (Data Inicial)</label>
                            <input type="date" name="dataFinal" class="span12" value="<?php echo $this->input->get('dataFinal'); ?>">
                        </div>
                        <div class="span3" style="padding-top: 25px">
                            <button class="btn btn-primary" type="submit"><i class="bx bx-search"></i> Filtrar</button>
                            <a href="<?php echo base_url('index.php/mine/os'); ?>" class="btn btn-default">Limpar</a>
                        </div>
                        <?php if ($this->session->userdata('cadastra_os')) : ?>
                            <div class="span2" style="padding-top: 25px; text-align: right;">
                                <a href="<?php echo base_url(); ?>index.php/mine/adicionarOs" class="btn btn-success">
                                    <i class='bx bx-plus-circle'></i> Adicionar</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </form>


            </div>
        </div>
    </div>
</div>

<?php 

if (!$results) {
    ?>
    <div class="span12" style="margin-left: 0">
        <div class="widget-box">
            <div class="widget-title" style="margin: -20px 0 0">
                <span class="icon">
                    <i class="fas fa-diagnoses"></i>
                </span>
                <h5>Ordens de Serviço</h5>

            </div>

            <div class="widget-content nopadding tab-content">
                <div class="table-responsive">
                <table class="table table-bordered table-custom">
                    <thead>
                        <tr>
                            <th>Nº</th>
                            <th>Responsável</th>
                            <th>Data Inicial</th>
                            <th>Data Final</th>
                            <th>Venc. Garantia</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>

                        <tr>
                            <td colspan="7">Nenhuma OS Cadastrada</td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

    </div>

    <?php
} else { ?>

    <div class="span12" style="margin-left: 0">
        <div class="widget-box">
            <div class="widget-title">
                <span class="icon">
                    <i class="fas fa-diagnoses"></i>
                </span>
                <h5>Ordens de Serviço</h5>

            </div>

            <div class="widget-content nopadding tab-content">
                <div class="table-responsive">
                <table class="table table-bordered table-custom">
                    <thead>
                        <tr>
                            <th class="col-id">Nº</th>
                            <th class="col-nome">Responsável</th>
                            <th>Data Inicial</th>
                            <th>Data Final</th>
                            <th>Venc. Garantia</th>
                            <th>Status</th>
                            <th class="col-acoes">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $this->load->model('os_model');
                        foreach ($results as $r) {
                            $dataInicial = date(('d/m/Y'), strtotime($r->dataInicial));
                            $dataFinal = date(('d/m/Y'), strtotime($r->dataFinal));
                            switch ($r->status) {
                                case 'Aberto':
                                    $cor = '#00cd00';
                                    break;
                                case 'Em Andamento':
                                    $cor = '#436eee';
                                    break;
                                case 'Orçamento':
                                    $cor = '#CDB380';
                                    break;
                                case 'Negociação':
                                    $cor = '#AEB404';
                                    break;
                                case 'Cancelado':
                                    $cor = '#CD0000';
                                    break;
                                case 'Finalizado':
                                    $cor = '#256';
                                    break;
                                case 'Faturado':
                                    $cor = '#B266FF';
                                    break;
                                case 'Aguardando Peças':
                                    $cor = '#FF7F00';
                                    break;
                                case 'Aprovado':
                                    $cor = '#808080';
                                    break;
                                default:
                                    $cor = '#E0E4CC';
                                    break;
                            }

                            $vencGarantia = '';
                            if ($r->garantia && is_numeric($r->garantia)) {
                                $vencGarantia = dateInterval($r->dataFinal, $r->garantia);
                            }
                            $corGarantia = '';
                            if (!empty($vencGarantia)) {
                                $dataGarantia = explode('/', $vencGarantia);
                                $dataGarantiaFormatada = $dataGarantia[2] . '-' . $dataGarantia[1] . '-' . $dataGarantia[0];
                                if (strtotime($dataGarantiaFormatada) >= strtotime(date('d-m-Y'))) {
                                    $corGarantia = '#4d9c79';
                                } else {
                                    $corGarantia = '#f24c6f';
                                }
                            } elseif ($r->garantia == "0") {
                                $vencGarantia = 'Sem Garantia';
                                $corGarantia = '';
                            } else {
                                $vencGarantia = '';
                                $corGarantia = '';
                            }

                            echo '<tr>';
                            echo '<td class="col-id">' . $r->idOs . '</td>';
                            echo '<td class="col-nome">' . $r->nome . '</td>';
                            echo '<td>' . $dataInicial . '</td>';
                            echo '<td>' . $dataFinal . '</td>';
                            echo '<td><span class="badge" style="background-color: ' . $corGarantia . '; border-color: ' . $corGarantia . '">' . $vencGarantia . '</span> </td>';
                            echo '<td><span class="badge" style="background-color: ' . $cor . '; border-color: ' . $cor . '">' . $r->status . '</span> </td>';

                             echo '<td class="col-acoes"><a href="' . base_url() . 'index.php/mine/visualizarOs/' . $r->idOs . '" class="btn-nwe" title="Visualizar e Imprimir"><i class="bx bx-show"></i></a>
                                  <a href="' . base_url() . 'index.php/mine/imprimirOs/' . $r->idOs . '" class="btn-nwe3" title="Imprimir" target="_blank"><i class="bx bx-printer"></i></a>
                                  </td>';
                            echo '</tr>';
                        } ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
    <?php echo $this->pagination->create_links();
} ?>