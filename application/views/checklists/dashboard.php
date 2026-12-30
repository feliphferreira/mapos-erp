<style>
    .chk-dash-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }
    .chk-dash-pills {
        display: flex;
        flex-wrap: nowrap !important;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        gap: 6px;
        min-width: 0;
        flex: 1 1 240px;
        cursor: grab;
    }
    .chk-dash-pills::-webkit-scrollbar {
        display: none;
    }
    .chk-dash-search {
        width: 300px;
        max-width: 100%;
    }
    .chk-mobile-view {
        display: none;
        padding: 12px;
        gap: 12px;
    }
    .chk-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    }
    .chk-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
    }
    .chk-card-client {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        word-break: break-word;
    }
    .chk-card-meta {
        font-size: 12px;
        color: #64748b;
        word-break: break-word;
    }
    .chk-card-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding-top: 8px;
        border-top: 1px solid #f1f5f9;
    }
    .checklist-module-wrapper.is-dark .chk-card-client {
        color: #f1f5f9;
    }
    .checklist-module-wrapper.is-dark .chk-card-meta {
        color: #cbd5e1;
    }
    .checklist-module-wrapper.is-dark .chk-card-foot {
        border-top-color: #2f384c;
    }
    @media (max-width: 960px) {
        .chk-desktop-view {
            display: none;
        }
        .chk-mobile-view {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 680px) {
        .chk-mobile-view {
            grid-template-columns: minmax(0, 1fr);
        }
        .chk-dash-search {
            width: 100%;
        }
    }
</style>

<div class="widget-box">
    <div class="widget-title">
        <span class="icon">
            <i class="bx bx-check-shield"></i>
        </span>
        <h5>Histórico de Checklists</h5>
    </div>

    <div class="widget-content" style="padding: 12px;">
        <div class="chk-dash-header">
            <div class="chk-dash-pills" role="tablist" aria-label="Filtrar por etapa">
                <button type="button" class="chk-filter-pill is-active js-chk-dash-pill" data-stage="all">Todos</button>
                <button type="button" class="chk-filter-pill js-chk-dash-pill" data-stage="only-in">Somente Entrada</button>
                <button type="button" class="chk-filter-pill js-chk-dash-pill" data-stage="done">Concluídos</button>
            </div>
            <div class="chk-dash-search">
                <input type="text" id="searchInput" class="form-control" style="margin-bottom: 0;" placeholder="Buscar por Nº OS, Cliente ou Modelo...">
            </div>
        </div>

        <?php
        $grouped = [];
        foreach ($checklists as $item) {
            $os = $item['os_id'];
            if (! isset($grouped[$os])) {
                $grouped[$os] = [
                    'os_id' => $os,
                    'client_name' => $item['client_name'],
                    'device_model' => $item['device_model'],
                    'created_at' => $item['created_at'],
                    'entrada' => null,
                    'saida' => null,
                ];
            }
            if ($item['type'] == 'entrada') {
                $grouped[$os]['entrada'] = $item;
            } elseif ($item['type'] == 'saida') {
                $grouped[$os]['saida'] = $item;
            }
        }

        $renderDotsMenu = function ($group) {
            $mainItem = $group['entrada'] ?? $group['saida'];
            $pdfId = $mainItem['id'] ?? null;
            $osIdInt = (int) $group['os_id'];
            ?>
            <div class="mapos-dots-wrap">
                <button type="button" class="btn-mapos-dots" title="Ações do Checklist" aria-label="Ações do Checklist OS #<?= $osIdInt ?>" aria-expanded="false">
                    <i class="bx bx-dots-vertical-rounded"></i>
                </button>
                <div class="mapos-dots-menu" role="menu">
                    <a href="<?= site_url('os/editar/' . $osIdInt . '#tabChecklist') ?>" class="mapos-dots-item is-view" role="menuitem">
                        <i class="bx bx-show"></i><span class="mapos-dots-label">Abrir na O.S.</span>
                    </a>
                    <?php if ($pdfId): ?>
                        <a href="<?= site_url('checklists/pdf?os_id=' . $osIdInt) ?>" target="_blank" class="mapos-dots-item is-a4" role="menuitem">
                            <i class="bx bx-printer"></i><span class="mapos-dots-label">Imprimir PDF</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($group['entrada']): ?>
                        <a href="<?= site_url('checklists/entrada?id=' . (int) $group['entrada']['id']) ?>" class="mapos-dots-item is-edit" role="menuitem">
                            <i class="bx bx-edit"></i><span class="mapos-dots-label">Editar Entrada</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($group['saida']): ?>
                        <a href="<?= site_url('checklists/saida?id=' . (int) $group['saida']['id']) ?>" class="mapos-dots-item is-extra" role="menuitem">
                            <i class="bx bx-log-out-circle"></i><span class="mapos-dots-label">Editar Saída</span>
                        </a>
                    <?php elseif ($group['entrada']): ?>
                        <a href="<?= site_url('checklists/saida?os_id=' . $osIdInt) ?>" class="mapos-dots-item is-alt" role="menuitem">
                            <i class="bx bx-plus-circle"></i><span class="mapos-dots-label">Iniciar Saída</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($pdfId): ?>
                        <a href="<?= site_url('checklists/delete?os_id=' . $osIdInt) ?>" class="mapos-dots-item is-del" role="menuitem" onclick="return confirm('Tem certeza que deseja remover este checklist?')">
                            <i class="bx bx-trash-alt"></i><span class="mapos-dots-label">Excluir</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php
        };
        ?>

        <div class="chk-desktop-view">
            <div class="table-responsive">
                <table class="table table-bordered table-custom" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th class="col-id">Nº OS</th>
                            <th class="col-nome">Cliente</th>
                            <th>Modelo</th>
                            <th>Etapas</th>
                            <th>Data</th>
                            <th class="col-acoes">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="checklist-tbody">
                        <?php if (empty($grouped)): ?>
                            <tr>
                                <td colspan="6">Nenhum checklist cadastrado até o momento. Os checklists são criados diretamente dentro de cada Ordem de Serviço.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($grouped as $group):
                                $stageKey = ($group['entrada'] && $group['saida']) ? 'done' : ($group['entrada'] ? 'only-in' : 'only-out');
                                ?>
                                <tr class="chk-search-item" data-stage="<?= $stageKey ?>">
                                    <td style="white-space: nowrap;">
                                        <a href="<?= site_url('os/editar/' . (int) $group['os_id'] . '#tabChecklist') ?>" style="font-weight: bold;" title="Abrir OS #<?= (int) $group['os_id'] ?>">
                                            #<?= (int) $group['os_id'] ?>
                                        </a>
                                    </td>
                                    <td class="col-nome" style="white-space: nowrap;">
                                        <?= htmlspecialchars((string) ($group['client_name'] ?: '—'), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <?= htmlspecialchars((string) ($group['device_model'] ?: '—'), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <?php if ($group['entrada']): ?>
                                            <span class="label label-info" style="margin-right: 4px;">Entrada</span>
                                        <?php endif; ?>
                                        <?php if ($group['saida']): ?>
                                            <span class="label label-success">Saída</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <?= ! empty($group['created_at']) ? date('d/m/Y H:i', strtotime($group['created_at'])) : '—' ?>
                                    </td>
                                    <td class="mapos-dots-cell" style="text-align: center;">
                                        <?php $renderDotsMenu($group); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="chk-mobile-view" id="checklist-cards-grid">
            <?php if (empty($grouped)): ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 18px; color: #64748b;">
                    Nenhum checklist cadastrado até o momento.
                </div>
            <?php else: ?>
                <?php foreach ($grouped as $group):
                    $stageKey = ($group['entrada'] && $group['saida']) ? 'done' : ($group['entrada'] ? 'only-in' : 'only-out');
                    ?>
                    <div class="chk-card chk-search-card" data-stage="<?= $stageKey ?>">
                        <div class="chk-card-head">
                            <div style="min-width: 0;">
                                <a href="<?= site_url('os/editar/' . (int) $group['os_id'] . '#tabChecklist') ?>" style="font-weight: 700; font-size: 12px;">
                                    OS #<?= (int) $group['os_id'] ?>
                                </a>
                                <div class="chk-card-client"><?= htmlspecialchars((string) ($group['client_name'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                <?php if ($group['entrada']): ?>
                                    <span class="label label-info">Entrada</span>
                                <?php endif; ?>
                                <?php if ($group['saida']): ?>
                                    <span class="label label-success">Saída</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="chk-card-meta">
                            <div><strong>Modelo:</strong> <?= htmlspecialchars((string) ($group['device_model'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div><strong>Data:</strong> <?= ! empty($group['created_at']) ? date('d/m/Y H:i', strtotime($group['created_at'])) : '—' ?></div>
                        </div>
                        <div class="chk-card-foot">
                            <a href="<?= site_url('os/editar/' . (int) $group['os_id'] . '#tabChecklist') ?>" style="font-size: 12px; font-weight: 700;">
                                Abrir na O.S. →
                            </a>
                            <?php $renderDotsMenu($group); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var searchInput = document.getElementById('searchInput');
    var activeStage = 'all';

    function filterChecklists() {
        var filter = searchInput ? searchInput.value.toLowerCase() : '';
        document.querySelectorAll('#checklist-tbody tr.chk-search-item').forEach(function(row) {
            var text = (row.innerText || '').toLowerCase();
            var stage = row.getAttribute('data-stage') || '';
            var matchText = text.indexOf(filter) !== -1;
            var matchStage = (activeStage === 'all') || (stage === activeStage);
            row.style.display = (matchText && matchStage) ? '' : 'none';
        });
        document.querySelectorAll('#checklist-cards-grid .chk-search-card').forEach(function(card) {
            var text = (card.innerText || '').toLowerCase();
            var stage = card.getAttribute('data-stage') || '';
            var matchText = text.indexOf(filter) !== -1;
            var matchStage = (activeStage === 'all') || (stage === activeStage);
            card.style.display = (matchText && matchStage) ? '' : 'none';
        });
    }

    if (searchInput) {
        searchInput.addEventListener('keyup', filterChecklists);
        searchInput.addEventListener('input', filterChecklists);
    }

    document.querySelectorAll('.js-chk-dash-pill').forEach(function(pill) {
        pill.addEventListener('click', function() {
            document.querySelectorAll('.js-chk-dash-pill').forEach(function(p) { p.classList.remove('is-active'); });
            this.classList.add('is-active');
            activeStage = this.getAttribute('data-stage') || 'all';
            filterChecklists();
        });
    });
});
</script>
