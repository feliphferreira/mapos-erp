<?php
$vitProdId = isset($result->idProdutos) ? (int) $result->idProdutos : 0;
$vitTempToken = isset($vitrine_temp_token) ? (string) $vitrine_temp_token : '';
$vitFotos = isset($fotos_produto) && is_array($fotos_produto) ? $fotos_produto : [];
$isDarkVitFoto = in_array((string) ($configuration['app_theme'] ?? ''), ['puredark', 'darkviolet', 'darkorange'], true);
?>
<style>
    .produto-top-layout {
        display: grid;
        grid-template-columns: 186px minmax(0, 1fr);
        gap: 18px;
        align-items: start;
        width: 100%;
        box-sizing: border-box;
    }
    .produto-top-fields {
        min-width: 0;
        width: 100%;
    }
    .prod-foto-topo {
        display: flex;
        flex-direction: column;
        gap: 8px;
        width: 186px;
        max-width: 100%;
        box-sizing: border-box;
    }
    .prod-foto-frame {
        position: relative;
        width: 100%;
        aspect-ratio: 1 / 1;
        border-radius: 12px;
        border: 1.5px dashed #cbd5e1;
        background: #f8fafc;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        box-sizing: border-box;
        transition: border-color .15s ease, box-shadow .15s ease, background-color .15s ease;
    }
    .prod-foto-frame.has-photo {
        border-style: solid;
        border-color: #cbd5e1;
        background: #ffffff;
    }
    .prod-foto-frame:hover {
        border-color: #0284c7;
        box-shadow: 0 4px 14px rgba(2, 132, 199, 0.14);
    }
    .prod-foto-topo.is-dark .prod-foto-frame,
    html.mapos-theme-dark .prod-foto-frame {
        background: #141925;
        border-color: #3b4761;
    }
    .prod-foto-topo.is-dark .prod-foto-frame.has-photo,
    html.mapos-theme-dark .prod-foto-frame.has-photo {
        background: #ffffff;
        border-color: #475569;
    }
    .prod-foto-frame img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 6px;
        box-sizing: border-box;
        display: block;
    }
    .prod-foto-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        text-align: center;
        padding: 12px;
    }
    .prod-foto-empty i {
        font-size: 32px;
        opacity: 0.55;
    }
    .prod-foto-count {
        position: absolute;
        top: 6px;
        right: 6px;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.78);
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .prod-foto-thumbs {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 8px;
        overflow-x: auto;
        scrollbar-width: none;
        padding: 8px 8px 4px 2px;
        box-sizing: border-box;
    }
    .prod-foto-thumbs::-webkit-scrollbar {
        display: none;
    }
    .prod-foto-thumb {
        position: relative;
        flex: 0 0 46px;
        width: 46px;
        height: 46px;
        border-radius: 8px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        padding: 3px;
        overflow: visible;
        cursor: pointer;
        box-sizing: border-box;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .prod-foto-thumb.is-capa {
        border-color: #0f766e;
        box-shadow: 0 0 0 1px #0f766e;
    }
    .prod-foto-thumb img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 5px;
        display: block;
    }
    .prod-foto-thumb-del {
        position: absolute;
        top: -6px;
        right: -6px;
        width: 17px;
        height: 17px;
        border-radius: 999px;
        border: 1.5px solid #ffffff;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.28);
        background: #dc2626;
        color: #ffffff;
        font-size: 11px;
        line-height: 1;
        padding: 0;
        cursor: pointer;
        z-index: 2;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .prod-foto-topo.is-dark .prod-foto-thumb-del,
    html.mapos-theme-dark .prod-foto-thumb-del {
        border-color: #1e2433;
    }
    #formProduto .prod-foto-btn.button.btn {
        width: 100% !important;
        max-width: 100% !important;
        height: 36px !important;
        min-height: 36px !important;
        margin: 0 !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        overflow: hidden;
    }
    #formProduto .prod-foto-btn.button.btn .button__icon {
        flex: 0 0 auto !important;
        height: 100%;
        padding: 0 10px;
    }
    #formProduto .prod-foto-btn.button.btn .button__text2 {
        flex: 1 1 auto !important;
        min-width: 0;
        height: 100%;
        padding: 0 10px;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        white-space: nowrap;
    }
    @media (max-width: 760px) {
        .produto-top-layout {
            grid-template-columns: minmax(0, 1fr);
            gap: 14px;
        }
        .prod-foto-topo {
            width: 100%;
            max-width: 220px;
            margin: 0 auto;
        }
    }
</style>

<input type="hidden" name="vitrine_temp_token" id="vitrineTempToken" value="<?= htmlspecialchars($vitTempToken, ENT_QUOTES, 'UTF-8') ?>">

<div class="prod-foto-topo<?= $isDarkVitFoto ? ' is-dark' : '' ?>" id="prodFotoTopo">
    <button type="button" class="prod-foto-frame vit-btn-abrir-estudio" id="prodFotoCapaBtn" data-aba="pesquisa" title="Abrir gerenciador de fotos">
        <span class="prod-foto-empty" id="prodFotoEmpty">
            <i class="bx bx-image-add"></i>
            <span>Sem foto</span>
        </span>
    </button>
    <div class="prod-foto-thumbs" id="prodFotoThumbs" style="display: none;"></div>
    <button type="button" class="button btn btn-primary prod-foto-btn vit-btn-abrir-estudio" id="prodFotoMainBtn" data-aba="pesquisa">
        <span class="button__icon"><i class="bx bx-images"></i></span>
        <span class="button__text2" id="prodFotoBtnLbl">Adicionar Foto</span>
    </button>
</div>

<script>
(function () {
    var prodId = <?= (int) $vitProdId ?>;
    var tempToken = <?= json_encode($vitTempToken) ?>;
    var fotosIniciais = <?= json_encode($vitFotos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var adminBase = <?= json_encode(site_url('vitrine_admin'), JSON_UNESCAPED_SLASHES) ?>;

    function escHtml(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function getCsrfObj() {
        var out = {};
        var tm = document.querySelector('meta[name="csrf-token-name"]');
        var cm = document.querySelector('meta[name="csrf-cookie-name"]');
        if (tm && cm) {
            var m = document.cookie.match(new RegExp('(?:^|; )' + cm.content.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
            if (m) {
                out[tm.content] = decodeURIComponent(m[1]);
                return out;
            }
        }
        var h = document.querySelector('input[type="hidden"][name*="csrf" i]');
        if (h) out[h.name] = h.value;
        return out;
    }

    function renderGaleria(fotos) {
        var frame = document.getElementById('prodFotoCapaBtn');
        var thumbs = document.getElementById('prodFotoThumbs');
        var lbl = document.getElementById('prodFotoBtnLbl');
        if (!frame || !thumbs) return;

        var lista = Array.isArray(fotos) ? fotos : [];
        if (!lista.length) {
            frame.classList.remove('has-photo');
            frame.innerHTML = '<span class="prod-foto-empty"><i class="bx bx-image-add"></i><span>Sem foto</span></span>';
            thumbs.style.display = 'none';
            thumbs.innerHTML = '';
            if (lbl) lbl.textContent = 'Adicionar Foto';
            return;
        }

        var capa = lista.find(function (f) { return parseInt(f.principal, 10) === 1; }) || lista[0];
        frame.classList.add('has-photo');
        frame.innerHTML = '<img src="' + escHtml(capa.url) + '" alt="Foto do produto">'
            + (lista.length > 1 ? '<span class="prod-foto-count">' + lista.length + '</span>' : '');
        if (lbl) lbl.textContent = 'Gerenciar Fotos';

        if (lista.length >= 1) {
            thumbs.style.display = 'flex';
            thumbs.innerHTML = lista.map(function (f) {
                var isCapa = parseInt(f.id, 10) === parseInt(capa.id, 10);
                return '<div class="prod-foto-thumb' + (isCapa ? ' is-capa' : '') + '" data-id="' + f.id + '" title="' + (isCapa ? 'Foto principal' : 'Definir como capa') + '">'
                    + '<img src="' + escHtml(f.url) + '" alt="">'
                    + '<button type="button" class="prod-foto-thumb-del" data-id="' + f.id + '" title="Excluir">&times;</button>'
                    + '</div>';
            }).join('');
        }
    }

    window.VitrineProdutoGaleriaRefresh = function (fotos) {
        if (Array.isArray(fotos)) {
            renderGaleria(fotos);
            return;
        }
        $.getJSON(adminBase + '/listar_fotos_produto', { produtos_id: prodId, temp_token: tempToken })
            .done(function (res) {
                if (res && res.ok) renderGaleria(res.fotos || []);
            });
    };

    document.addEventListener('DOMContentLoaded', function () {
        renderGaleria(fotosIniciais);

        document.querySelectorAll('.vit-btn-abrir-estudio').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!window.VitrineEstudio) return;
                var descInp = document.getElementById('descricao');
                var titulo = descInp ? descInp.value.trim() : '';
                window.VitrineEstudio.abrir({
                    targetType: 'produto',
                    targetId: prodId,
                    tempToken: tempToken,
                    titulo: titulo,
                    abaInicial: btn.getAttribute('data-aba') || 'pesquisa',
                    onSaved: function (res) {
                        if (res && Array.isArray(res.fotos)) {
                            renderGaleria(res.fotos);
                        } else {
                            window.VitrineProdutoGaleriaRefresh();
                        }
                    }
                });
            });
        });

        var thumbsEl = document.getElementById('prodFotoThumbs');
        if (thumbsEl) {
            thumbsEl.addEventListener('click', function (e) {
                var delBtn = e.target.closest('.prod-foto-thumb-del');
                if (delBtn) {
                    e.stopPropagation();
                    var did = delBtn.getAttribute('data-id');
                    $.post(adminBase + '/excluir_foto_produto', Object.assign({ foto_id: did, produtos_id: prodId, temp_token: tempToken }, getCsrfObj()), function (res) {
                        if (res && res.ok) renderGaleria(res.fotos || []);
                    }, 'json');
                    return;
                }
                var thumb = e.target.closest('.prod-foto-thumb');
                if (thumb && !thumb.classList.contains('is-capa')) {
                    var fid = thumb.getAttribute('data-id');
                    $.post(adminBase + '/definir_foto_principal', Object.assign({ foto_id: fid, produtos_id: prodId, temp_token: tempToken }, getCsrfObj()), function (res) {
                        if (res && res.ok) renderGaleria(res.fotos || []);
                    }, 'json');
                }
            });
        }
    });
})();
</script>
