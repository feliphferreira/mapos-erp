<div class="row-fluid" style="margin-top: 0">
    <div class="span12" style="margin-left: 0">
        <div class="widget-box">
            <div class="widget-title">
                <span class="icon">
                    <i class="fas fa-calculator"></i>
                </span>
                <h5>Filtros e Resumo</h5>
            </div>
            <div class="widget-content">
                <form method="get" action="<?php echo current_url(); ?>" class="form-horizontal">
                    <div class="row-fluid">
                        <div class="span3">
                            <label>Status</label>
                            <select name="baixado" class="span12">
                                <option value="">Todos</option>
                                <option value="0" <?php echo $this->input->get('baixado') === '0' ? 'selected' : ''; ?>>Pendente</option>
                                <option value="1" <?php echo $this->input->get('baixado') === '1' ? 'selected' : ''; ?>>Pago</option>
                            </select>
                        </div>
                        <div class="span3">
                            <label>Vencimento De</label>
                            <input type="date" name="dataInicial" class="span12" value="<?php echo $this->input->get('dataInicial'); ?>">
                        </div>
                        <div class="span3">
                            <label>Vencimento Até</label>
                            <input type="date" name="dataFinal" class="span12" value="<?php echo $this->input->get('dataFinal'); ?>">
                        </div>
                        <div class="span3" style="padding-top: 25px">
                            <button class="btn btn-primary" type="submit"><i class="bx bx-search"></i> Filtrar</button>
                            <a href="<?php echo base_url('index.php/mine/financeiro'); ?>" class="btn btn-default">Limpar</a>
                        </div>
                    </div>
                </form>

                <div class="row-fluid" style="margin-top: 15px">
                    <div class="span12">
                        <div class="total-card" style="background: linear-gradient(135deg, #2D335B 0%, #436eee 100%); color: white; padding: 15px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
                            <h4 style="margin: 0; font-weight: 300;"><i class="bx bx-calculator"></i> Total da Busca</h4>
                            <div class="amount" style="font-size: 24px; font-weight: bold;">R$ <?php echo number_format($totalSoma, 2, ',', '.'); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="widget-box">
    <div class="widget-title">
        <span class="icon">
            <i class="fas fa-calculator"></i>
        </span>
        <h5>Lançamentos Financeiros</h5>
    </div>
    <div class="widget-content nopadding tab-content">
        <div class="table-responsive">
            <table class="table table-bordered table-custom">
                <thead>
                    <tr>
                        <th class="col-id">#</th>
                        <th class="col-nome">Descrição</th>
                        <th>Vencimento</th>
                        <th>Valor</th>
                        <th>Forma de Pgto</th>
                        <th>Status</th>
                        <th class="col-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$results) : ?>
                        <tr>
                            <td colspan="7">Nenhum lançamento encontrado</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($results as $r) {
                            $vencimento = date(('d/m/Y'), strtotime($r->data_vencimento));
                            $status = ($r->baixado == 1) ? 'Pago' : 'Pendente';
                            $corStatus = ($r->baixado == 1) ? '#4d9c79' : '#f24c6f';
                            // Usar valor com desconto quando disponível
                            $valorExibir = ($r->valor_desconto > 0) ? $r->valor_desconto : $r->valor;
                            
                            echo '<tr class="table-row">';
                            echo '<td class="col-id">' . $r->idLancamentos . '</td>';
                            echo '<td class="col-nome">' . htmlspecialchars($r->descricao ?? '') . '</td>';
                            echo '<td>' . $vencimento . '</td>';
                            echo '<td>R$ ' . number_format($valorExibir, 2, ',', '.') . '</td>';
                            echo '<td>' . htmlspecialchars($r->forma_pgto ?? '-') . '</td>';
                            echo '<td><span class="badge" style="background-color: ' . $corStatus . '; border-color: ' . $corStatus . '">' . $status . '</span></td>';
                            echo '<td class="col-acoes">';
                            $vendaId = !empty($r->vendas_id) ? $r->vendas_id : (!empty($r->vendas_id_link) ? $r->vendas_id_link : null);
                            $osId = !empty($r->os_id) ? $r->os_id : (!empty($r->os_id_link) ? $r->os_id_link : null);

                            if (!empty($vendaId)) {
                                echo '<a href="' . base_url() . 'index.php/mine/visualizarCompra/' . $vendaId . '" class="btn-nwe" title="Visualizar Compra"><i class="bx bx-show"></i></a> ';
                            }
                            if (!empty($osId)) {
                                echo '<a href="' . base_url() . 'index.php/mine/visualizarOs/' . $osId . '" class="btn-nwe" title="Visualizar OS"><i class="bx bx-show"></i></a> ';
                            }
                            echo '</td>';
                            echo '</tr>';
                        } ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php echo $this->pagination->create_links(); ?>
