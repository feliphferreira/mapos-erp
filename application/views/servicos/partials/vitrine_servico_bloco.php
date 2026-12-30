<?php
$vitServId = isset($result->idServicos) ? (int) $result->idServicos : 0;
$vitServAtivo = $this->input->post('vitrine_ativo') !== null
    ? (int) $this->input->post('vitrine_ativo')
    : (isset($result->vitrine_ativo) ? (int) $result->vitrine_ativo : 1);
$vitServDestaque = $this->input->post('vitrine_destaque') !== null
    ? (int) $this->input->post('vitrine_destaque')
    : (! empty($result->vitrine_destaque) ? 1 : 0);
$vitServSobConsulta = $this->input->post('vitrine_sob_consulta') !== null
    ? (int) $this->input->post('vitrine_sob_consulta')
    : (! empty($result->vitrine_sob_consulta) ? 1 : 0);
$vitServPreco = $this->input->post('vitrine_preco') !== null
    ? (string) $this->input->post('vitrine_preco')
    : (isset($result->vitrine_preco) && $result->vitrine_preco !== null ? (string) $result->vitrine_preco : '');
$vitServPrecoAntigo = $this->input->post('vitrine_preco_antigo') !== null
    ? (string) $this->input->post('vitrine_preco_antigo')
    : (isset($result->vitrine_preco_antigo) && $result->vitrine_preco_antigo !== null ? (string) $result->vitrine_preco_antigo : '');
$vitServCat = $this->input->post('vitrine_categoria') !== null
    ? (string) $this->input->post('vitrine_categoria')
    : (string) ($result->vitrine_categoria ?? '');
$vitServPrazo = $this->input->post('vitrine_prazo') !== null
    ? (string) $this->input->post('vitrine_prazo')
    : (string) ($result->vitrine_prazo ?? '');
$vitServImagem = trim((string) ($this->input->post('vitrine_imagem') !== null ? $this->input->post('vitrine_imagem') : ($result->vitrine_imagem ?? '')));
$vitServImagemUrl = $vitServImagem !== '' ? Vitrine_model::urlMidia($vitServImagem) : '';
$isDarkVitServ = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
?>
<style>
    .vit-serv-box {
        margin-top: 14px;
        padding: 14px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        box-sizing: border-box;
    }
    .vit-serv-box.is-dark {
        background: #1a202c;
        border-color: #334155;
        color: #f1f5f9;
    }
    .vit-serv-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin: 0 0 12px 0;
        padding-bottom: 6px;
        border-bottom: 2px solid rgba(72, 192, 192, 0.35);
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .vit-serv-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 12px;
    }
    .vit-serv-field {
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .vit-serv-field label {
        font-size: 12px;
        font-weight: 700;
        margin: 0 !important;
    }
    .vit-serv-field input,
    .vit-serv-field select {
        width: 100% !important;
        max-width: 100% !important;
        height: 36px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }
    .vit-serv-field select {
        display: block !important;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        line-height: 34px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        padding: 0 30px 0 10px !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 10px center !important;
        background-size: 12px 12px !important;
    }
    .vit-serv-field select::picker-icon {
        display: none !important;
    }
    .vit-serv-box.is-dark input,
    .vit-serv-box.is-dark select {
        background-color: #141925 !important;
        border-color: #3b4761 !important;
        color: #f1f5f9 !important;
    }
    .vit-serv-box.is-dark select {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
    }
    .vit-serv-img-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding-top: 8px;
        border-top: 1px solid rgba(148, 163, 184, 0.25);
    }
    .vit-serv-preview {
        width: 84px;
        height: 84px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }
    .vit-serv-preview img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
    .vit-serv-img-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        flex: 1 1 220px;
    }
    .vit-serv-img-actions .button.btn {
        height: 34px !important;
        min-height: 34px !important;
        margin: 0 !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        max-width: none !important;
    }
    .vit-serv-img-actions .button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100%;
        padding: 0 9px;
    }
    .vit-serv-img-actions .button.btn .button__text2 {
        flex: 1 1 auto !important;
        height: 100%;
        padding: 0 11px;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    @media (max-width: 720px) {
        .vit-serv-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 520px) {
        .vit-serv-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .vit-serv-img-actions .button.btn {
            width: 100% !important;
        }
    }
</style>

<div class="vit-serv-box<?= $isDarkVitServ ? ' is-dark' : '' ?>">
    <div class="vit-serv-title"><i class="bx bx-shopping-bag"></i> Vitrine Online do Serviço</div>
    <input type="hidden" name="vitrine_imagem" id="vitServImagemInput" value="<?= htmlspecialchars($vitServImagem, ENT_QUOTES, 'UTF-8') ?>">

    <div class="vit-serv-grid">
        <div class="vit-serv-field">
            <label for="vitrine_ativo">Exibir na Vitrine</label>
            <select id="vitrine_ativo" name="vitrine_ativo">
                <option value="1" <?= $vitServAtivo === 1 ? 'selected' : '' ?>>Sim</option>
                <option value="0" <?= $vitServAtivo === 0 ? 'selected' : '' ?>>Não</option>
            </select>
        </div>
        <div class="vit-serv-field">
            <label for="vitrine_destaque">Destaque na Vitrine</label>
            <select id="vitrine_destaque" name="vitrine_destaque">
                <option value="0" <?= $vitServDestaque === 0 ? 'selected' : '' ?>>Não</option>
                <option value="1" <?= $vitServDestaque === 1 ? 'selected' : '' ?>>Sim</option>
            </select>
        </div>
        <div class="vit-serv-field">
            <label for="vitrine_sob_consulta">Preço Sob Consulta</label>
            <select id="vitrine_sob_consulta" name="vitrine_sob_consulta">
                <option value="0" <?= $vitServSobConsulta === 0 ? 'selected' : '' ?>>Não</option>
                <option value="1" <?= $vitServSobConsulta === 1 ? 'selected' : '' ?>>Sim</option>
            </select>
        </div>
        <div class="vit-serv-field">
            <label for="vitrine_categoria">Categoria na Vitrine</label>
            <input id="vitrine_categoria" type="text" name="vitrine_categoria" maxlength="100" placeholder="Ex: Manutenção de Celulares" value="<?= htmlspecialchars($vitServCat, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="vit-serv-field">
            <label for="vitrine_prazo">Prazo Estimado</label>
            <input id="vitrine_prazo" type="text" name="vitrine_prazo" maxlength="80" placeholder="Ex: No mesmo dia / 2h" value="<?= htmlspecialchars($vitServPrazo, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="vit-serv-field">
            <label for="vitrine_preco">Preço na Vitrine</label>
            <input id="vitrine_preco" class="money" inputmode="numeric" type="text" name="vitrine_preco" placeholder="Padrão: Preço do Serviço" value="<?= htmlspecialchars($vitServPreco, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="vit-serv-field">
            <label for="vitrine_preco_antigo">Preço Anterior Riscado</label>
            <input id="vitrine_preco_antigo" class="money" inputmode="numeric" type="text" name="vitrine_preco_antigo" placeholder="Ex: 199,90" value="<?= htmlspecialchars($vitServPrecoAntigo, ENT_QUOTES, 'UTF-8') ?>">
        </div>
    </div>

    <div class="vit-serv-img-row">
        <div class="vit-serv-preview" id="vitServPreviewBox">
            <?php if ($vitServImagemUrl !== '') : ?>
                <img src="<?= htmlspecialchars($vitServImagemUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
            <?php else : ?>
                <i class="bx bx-wrench" style="font-size: 28px; color: #94a3b8;"></i>
            <?php endif; ?>
        </div>
        <div class="vit-serv-img-actions">
            <button type="button" class="button btn btn-info vit-serv-open-estudio" data-aba="upload">
                <span class="button__icon"><i class="bx bx-upload"></i></span>
                <span class="button__text2">Enviar / Fundo Branco</span>
            </button>
            <button type="button" class="button btn btn-primary vit-serv-open-estudio" data-aba="pesquisa">
                <span class="button__icon"><i class="bx bx-search-alt"></i></span>
                <span class="button__text2">Pesquisar Online</span>
            </button>
            <button type="button" class="button btn btn-success vit-serv-open-estudio" data-aba="ia">
                <span class="button__icon"><i class="bx bxs-magic-wand"></i></span>
                <span class="button__text2">Gerar Imagem IA</span>
            </button>
            <button type="button" class="button btn btn-danger" id="vitServRemoverImgBtn" <?= $vitServImagemUrl === '' ? 'style="display:none;"' : '' ?>>
                <span class="button__icon"><i class="bx bx-trash"></i></span>
                <span class="button__text2">Remover Imagem</span>
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var servId = <?= (int) $vitServId ?>;
    document.querySelectorAll('.vit-serv-open-estudio').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!window.VitrineEstudio) return;
            var nomeInp = document.getElementById('nome');
            window.VitrineEstudio.abrir({
                targetType: 'servico',
                targetId: servId,
                titulo: nomeInp ? nomeInp.value.trim() : '',
                abaInicial: btn.getAttribute('data-aba') || 'upload',
                onSaved: function (res) {
                    if (res && res.arquivo) {
                        var inp = document.getElementById('vitServImagemInput');
                        if (inp) inp.value = res.arquivo;
                        var box = document.getElementById('vitServPreviewBox');
                        if (box) box.innerHTML = '<img src="' + res.url + '" alt="">';
                        var rmBtn = document.getElementById('vitServRemoverImgBtn');
                        if (rmBtn) rmBtn.style.display = 'inline-flex';
                    }
                }
            });
        });
    });

    var rmBtn = document.getElementById('vitServRemoverImgBtn');
    if (rmBtn) {
        rmBtn.addEventListener('click', function () {
            var inp = document.getElementById('vitServImagemInput');
            if (inp) inp.value = '';
            var box = document.getElementById('vitServPreviewBox');
            if (box) box.innerHTML = '<i class="bx bx-wrench" style="font-size: 28px; color: #94a3b8;"></i>';
            rmBtn.style.display = 'none';
            if (servId > 0) {
                var tm = document.querySelector('meta[name="csrf-token-name"]');
                var cm = document.querySelector('meta[name="csrf-cookie-name"]');
                var payload = { id: servId };
                if (tm && cm) {
                    var m = document.cookie.match(new RegExp('(?:^|; )' + cm.content.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
                    if (m) payload[tm.content] = decodeURIComponent(m[1]);
                }
                $.post('<?= site_url('vitrine_admin/excluir_imagem_servico') ?>', payload);
            }
        });
    }
});
</script>
