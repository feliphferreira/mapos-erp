<?php if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

$historicoLista = isset($historico_status) && is_array($historico_status) ? $historico_status : [];
$statusAtualOs = isset($result->status) ? trim((string) $result->status) : '';

$corStatus = static function ($st) {
    switch (mb_strtolower(trim((string) $st), 'UTF-8')) {
        case 'aberto':
            return '#00cd00';
        case 'orçamento':
        case 'orcamento':
            return '#CDB380';
        case 'negociação':
        case 'negociacao':
            return '#AEB404';
        case 'aprovado':
            return '#808080';
        case 'aguardando peças':
        case 'aguardando pecas':
            return '#FF7F00';
        case 'em andamento':
            return '#436eee';
        case 'finalizado':
            return '#256';
        case 'faturado':
            return '#B266FF';
        case 'cancelado':
            return '#CD0000';
        default:
            return '#64748b';
    }
};
?>
<style>
    .os-hist-wrap,
    .os-hist-wrap * {
        box-sizing: border-box;
    }

    .os-hist-wrap {
        padding: 16px 18px;
        width: 100%;
    }

    .os-hist-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }

    .os-hist-header h4 {
        margin: 0;
        font-size: 14.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .os-hist-timeline {
        list-style: none;
        margin: 0;
        padding: 0;
        position: relative;
    }

    .os-hist-timeline::before {
        content: '';
        position: absolute;
        left: 9px;
        top: 8px;
        bottom: 8px;
        width: 2px;
        background: rgba(148, 163, 184, 0.35);
    }

    .os-hist-item {
        position: relative;
        padding-left: 30px;
        padding-bottom: 14px;
    }

    .os-hist-item:last-child {
        padding-bottom: 2px;
    }

    .os-hist-dot {
        position: absolute;
        left: 2px;
        top: 4px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        border: 3px solid #ffffff;
        box-shadow: 0 0 0 2px rgba(148, 163, 184, 0.35);
    }

    .os-hist-card {
        border: 1px solid rgba(148, 163, 184, 0.28);
        border-radius: 10px;
        padding: 10px 12px;
        background: rgba(148, 163, 184, 0.06);
    }

    .os-hist-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px 10px;
        margin-bottom: 4px;
    }

    .os-hist-status-line {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 13px;
        font-weight: 700;
    }

    .os-hist-pill {
        display: inline-block;
        padding: 2px 9px;
        border-radius: 999px;
        color: #ffffff;
        font-size: 11.5px;
        font-weight: 700;
        line-height: 1.4;
    }

    .os-hist-badge-atual {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 5px;
        background: rgba(14, 165, 233, 0.16);
        color: #0284c7;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .os-hist-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        font-size: 12px;
        opacity: 0.82;
    }

    @media (max-width: 560px) {
        .os-hist-wrap {
            padding: 12px;
        }
    }
</style>

<div class="os-hist-wrap">
    <div class="os-hist-header">
        <h4><i class="bx bx-history"></i> Histórico de Status da O.S.</h4>
        <?php if ($statusAtualOs !== '') : ?>
            <span class="os-hist-pill" style="background: <?= htmlspecialchars($corStatus($statusAtualOs), ENT_QUOTES, 'UTF-8'); ?>;">
                Atual: <?= htmlspecialchars($statusAtualOs, ENT_QUOTES, 'UTF-8'); ?>
            </span>
        <?php endif; ?>
    </div>

    <?php if (empty($historicoLista)) : ?>
        <div class="alert alert-info" style="margin-bottom: 0;">
            Status atual registrado: <strong><?= htmlspecialchars($statusAtualOs ?: '—', ENT_QUOTES, 'UTF-8'); ?></strong>.
            As próximas alterações de status desta O.S. aparecerão aqui em ordem cronológica.
        </div>
    <?php else : ?>
        <ul class="os-hist-timeline">
            <?php foreach ($historicoLista as $idx => $h) :
                $corNovo = $corStatus($h->status_novo);
                $anterior = ! empty($h->status_anterior) ? trim((string) $h->status_anterior) : null;
                $usuarioNome = ! empty($h->usuario_nome) ? html_entity_decode((string) $h->usuario_nome, ENT_QUOTES, 'UTF-8') : 'Sistema';
                $dataFmt = ! empty($h->data_hora) ? date('d/m/Y H:i', strtotime($h->data_hora)) : '—';
                ?>
                <li class="os-hist-item">
                    <span class="os-hist-dot" style="background: <?= htmlspecialchars($corNovo, ENT_QUOTES, 'UTF-8'); ?>;"></span>
                    <div class="os-hist-card">
                        <div class="os-hist-top">
                            <div class="os-hist-status-line">
                                <?php if ($anterior !== null) : ?>
                                    <span style="opacity: 0.72; font-weight: 600;"><?= htmlspecialchars($anterior, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span style="opacity: 0.55;">&rarr;</span>
                                <?php else : ?>
                                    <span style="opacity: 0.72; font-weight: 600;">Abertura &rarr;</span>
                                <?php endif; ?>
                                <span class="os-hist-pill" style="background: <?= htmlspecialchars($corNovo, ENT_QUOTES, 'UTF-8'); ?>;">
                                    <?= htmlspecialchars((string) $h->status_novo, ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <?php if ($idx === 0) : ?>
                                    <span class="os-hist-badge-atual">Status atual</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="os-hist-meta">
                            <span><i class="bx bx-user"></i> <?= htmlspecialchars($usuarioNome, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span><i class="bx bx-time-five"></i> <?= htmlspecialchars($dataFmt, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
