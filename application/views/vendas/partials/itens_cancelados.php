<?php
if (empty($itens_cancelados) || ! is_array($itens_cancelados)) {
    return;
}
$modo = isset($modo) ? (string) $modo : 'tela';
$fmtBrl = static function ($v) {
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
};
$fmtQtd = static function ($q) {
    $q = (float) $q;

    return floor($q) == $q ? (string) (int) $q : rtrim(rtrim(number_format($q, 2, ',', ''), '0'), ',');
};
$destinoLabel = static function ($dest) {
    switch ((string) $dest) {
        case 'credito':
            return 'Crédito ao cliente';
        case 'devolucao_dinheiro':
            return 'Devolução em dinheiro';
        case 'abatimento_debito':
            return 'Abatimento de débito';
        case 'ajuste_pendente':
            return 'Abatido do saldo pendente';
        case 'troca_peca':
            return 'Troca de peça';
        case 'troca_credito':
            return 'Troca com crédito';
        case 'troca_debito':
            return 'Troca com débito';
        case 'troca_pago':
            return 'Troca paga';
        case 'troca_abatimento':
            return 'Troca com abatimento';
        case 'troca_devolucao':
            return 'Troca com devolução';
        case 'troca_outro':
            return 'Troca por outro produto';
        default:
            return 'Sem impacto financeiro';
    }
};
$motivoLabel = static function ($m) {
    if ($m === 'avaria') {
        return 'Avaria';
    }
    if ($m === 'troca') {
        return 'Troca';
    }

    return 'Devolução';
};
?>
<?php if ($modo === 'termica') : ?>
    <div style="margin-top: 8px; border-top: 1px dashed #999; padding-top: 6px; font-size: 11px;">
        <div style="font-weight: 700; margin-bottom: 4px; text-transform: uppercase;">Itens Cancelados / Devolvidos / Trocados</div>
        <?php foreach ($itens_cancelados as $ic) :
            $nomeIc = trim((string) ($ic->produto_descricao ?? 'Produto') . (! empty($ic->variacao_nome) ? ' - ' . $ic->variacao_nome : ''));
            $motivoTxt = $motivoLabel($ic->motivo ?? '');
            ?>
            <div style="margin-bottom: 5px; border-bottom: 1px dotted #ccc; padding-bottom: 4px;">
                <div><strong><?= htmlspecialchars($nomeIc, ENT_QUOTES, 'UTF-8') ?></strong> (<?= $fmtQtd($ic->quantidade) ?>x)</div>
                <div><?= $motivoTxt ?> • <?= $fmtBrl($ic->valor_total) ?> • <?= htmlspecialchars($destinoLabel($ic->destino_financeiro ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php elseif ($modo === 'a4') : ?>
    <div class="subtitle" style="margin-top: 10px;">ITENS CANCELADOS / DEVOLVIDOS / TROCADOS</div>
    <div class="tabela">
        <table class="table table-bordered">
            <thead>
                <tr class="table-secondary">
                    <th>PRODUTO</th>
                    <th class="text-center" width="10%">QTD</th>
                    <th class="text-center" width="14%">MOTIVO</th>
                    <th class="text-center" width="24%">DESTINO</th>
                    <th class="text-end" width="15%">VALOR</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($itens_cancelados as $ic) :
                    $nomeIc = trim((string) ($ic->produto_descricao ?? 'Produto') . (! empty($ic->variacao_nome) ? ' - ' . $ic->variacao_nome : ''));
                    $motivoTxt = $motivoLabel($ic->motivo ?? '');
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($nomeIc, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center"><?= $fmtQtd($ic->quantidade) ?></td>
                        <td class="text-center"><?= $motivoTxt ?></td>
                        <td class="text-center"><?= htmlspecialchars($destinoLabel($ic->destino_financeiro ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-end"><?= $fmtBrl($ic->valor_total) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else :
    $ci =& get_instance();
    $permAtualIc = $ci->session->userdata('permissao');
    $temTrocaLista = false;
    foreach ($itens_cancelados as $icChk) {
        if ((string) ($icChk->motivo ?? '') === 'troca') {
            $temTrocaLista = true;
            break;
        }
    }
    $mostrarColAcao = $temTrocaLista;
    ?>
    <div style="margin-top: 14px;">
        <h5 style="margin: 0 0 6px; font-size: 13.5px; font-weight: 700; color: #b45309;"><i class="bx bx-revision"></i> Itens Cancelados / Devolvidos / Trocados</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-condensed" id="tblItensCanceladosVenda">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Qtd</th>
                        <th>Motivo</th>
                        <th>Estoque</th>
                        <th>Destino Financeiro</th>
                        <th>Valor</th>
                        <th>Data</th>
                        <?php if ($mostrarColAcao) : ?>
                            <th style="text-align:center; width:96px;">Ação</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($itens_cancelados as $ic) :
                        $nomeIc = trim((string) ($ic->produto_descricao ?? 'Produto') . (! empty($ic->variacao_nome) ? ' - ' . $ic->variacao_nome : ''));
                        $motivoCode = (string) ($ic->motivo ?? 'devolucao');
                        $isAvaria = $motivoCode === 'avaria';
                        $isTroca = $motivoCode === 'troca';
                        $isOsIc = (($ic->tipo_origem ?? '') === 'os') || (! empty($ic->os_id) && empty($ic->vendas_id));
                        $podeEstornarIc = $isTroca && (
                            $isOsIc
                                ? (($ci->permission->checkPermission($permAtualIc, 'eProduto') || $ci->permission->checkPermission($permAtualIc, 'eOs')) && $ci->permission->checkPermission($permAtualIc, 'cancelarOs'))
                                : (($ci->permission->checkPermission($permAtualIc, 'eProduto') || $ci->permission->checkPermission($permAtualIc, 'eVenda')) && $ci->permission->checkPermission($permAtualIc, 'cancelarVenda'))
                        );
                        $badgeCor = $isTroca ? '#7c3aed' : ($isAvaria ? '#dc2626' : '#0284c7');
                        $estoqueTxt = $isTroca ? 'Nova peça retirada' : (! empty($ic->retornou_estoque) ? 'Retornou' : 'Descarte');
                        $dataIc = ! empty($ic->criado_em) ? date('d/m/Y H:i', strtotime((string) $ic->criado_em)) : '—';
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($nomeIc, ENT_QUOTES, 'UTF-8') ?><?php if (! empty($ic->observacao)) : ?><br><small class="muted"><?= htmlspecialchars((string) $ic->observacao, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?></td>
                            <td><?= $fmtQtd($ic->quantidade) ?></td>
                            <td>
                                <span class="badge" style="background-color: <?= $badgeCor; ?>;"><?= $motivoLabel($motivoCode) ?></span>
                                <?php if (($isAvaria || $isTroca) && ! empty($ic->fornecedor)) : ?>
                                    <br><small class="muted">Fornecedor: <?= htmlspecialchars((string) $ic->fornecedor, ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= $estoqueTxt ?></td>
                            <td>
                                <?= htmlspecialchars($destinoLabel($ic->destino_financeiro ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                <?php if (! empty($ic->detalhes_financeiros)) : ?><br><small class="muted"><?= htmlspecialchars((string) $ic->detalhes_financeiros, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                            </td>
                            <td><strong><?= $fmtBrl($ic->valor_total) ?></strong></td>
                            <td><?= $dataIc ?></td>
                            <?php if ($mostrarColAcao) : ?>
                                <td style="text-align:center; vertical-align:middle; white-space:nowrap;">
                                    <?php if ($podeEstornarIc && ! empty($ic->id)) : ?>
                                        <button type="button" class="btn btn-mini btn-warning btn-estornar-troca" data-id="<?= (int) $ic->id ?>" title="Estornar esta troca e restaurar estoque, item e financeiro">
                                            <i class="bx bx-undo"></i> Estornar
                                        </button>
                                    <?php elseif ($isTroca) : ?>
                                        <button type="button" class="btn btn-mini is-disabled-action" disabled aria-disabled="true" title="Sem permissão para estornar esta troca" style="opacity:0.42; filter:grayscale(65%); cursor:not-allowed !important; pointer-events:auto !important;">
                                            <i class="bx bx-undo"></i> Estornar
                                        </button>
                                    <?php else : ?>
                                        <span>—</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($mostrarColAcao) : ?>
        <script type="text/javascript">
            (function () {
                if (window.__maposEstornarTrocaBound) return;
                window.__maposEstornarTrocaBound = true;

                function confirmarEstorno(cb) {
                    var msg = 'Deseja estornar esta troca? O estoque, item da nota e financeiro serão restaurados.';
                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire({
                            title: 'Estornar troca?',
                            text: msg,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Sim, estornar',
                            cancelButtonText: 'Cancelar'
                        }).then(function (res) {
                            if (res && res.isConfirmed) cb();
                        });
                        return;
                    }
                    if (window.swal && typeof window.swal === 'function') {
                        var p = window.swal({
                            title: 'Estornar troca?',
                            text: msg,
                            icon: 'warning',
                            buttons: ['Cancelar', 'Sim, estornar'],
                            dangerMode: true
                        });
                        if (p && typeof p.then === 'function') {
                            p.then(function (ok) { if (ok) cb(); });
                            return;
                        }
                    }
                    if (window.confirm(msg)) cb();
                }

                function avisarErro(msg) {
                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire('Atenção', msg, 'error');
                    } else if (window.showMaposToast) {
                        window.showMaposToast(msg, 'error', 3800);
                    } else {
                        window.alert(msg);
                    }
                }

                document.addEventListener('click', function (ev) {
                    var btn = ev.target && ev.target.closest ? ev.target.closest('.btn-estornar-troca') : null;
                    if (!btn || btn.disabled) return;
                    var id = parseInt(btn.getAttribute('data-id'), 10) || 0;
                    if (id <= 0) return;

                    confirmarEstorno(function () {
                        btn.disabled = true;
                        var origHtml = btn.innerHTML;
                        btn.innerHTML = 'Estornando...';
                        var $ = window.jQuery;
                        if (!$) {
                            avisarErro('jQuery indisponível nesta página.');
                            btn.disabled = false;
                            btn.innerHTML = origHtml;
                            return;
                        }
                        $.ajax({
                            type: 'POST',
                            url: '<?= site_url('produtos/estornar_troca') ?>',
                            dataType: 'json',
                            data: { id: id }
                        }).done(function (resp) {
                            if (!resp || !resp.result) {
                                avisarErro((resp && resp.message) || 'Não foi possível estornar a troca.');
                                btn.disabled = false;
                                btn.innerHTML = origHtml;
                                return;
                            }
                            if (window.showMaposToast) {
                                window.showMaposToast(resp.message || 'Troca estornada com sucesso!', 'success', 2000);
                            }
                            setTimeout(function () {
                                window.location.reload();
                            }, 700);
                        }).fail(function (xhr) {
                            var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erro de comunicação ao estornar troca.';
                            avisarErro(msg);
                            btn.disabled = false;
                            btn.innerHTML = origHtml;
                        });
                    });
                });
            })();
        </script>
    <?php endif; ?>
<?php endif; ?>
