<div class="vit-container">
    <nav class="vit-breadcrumb">
        <a href="<?= htmlspecialchars($url_home, ENT_QUOTES, 'UTF-8') ?>">Início</a>
        <span>/</span>
        <strong>Contato e Atendimento</strong>
    </nav>

    <div class="vit-contact-grid">
        <div class="vit-contact-card">
            <h2 style="margin:0; font-size:22px;"><i class="bx bx-store"></i> <?= htmlspecialchars($cfg['nome_loja'], ENT_QUOTES, 'UTF-8') ?></h2>
            <?php if (! empty($cfg['sobre_loja'])) : ?>
                <p style="margin:0; color:var(--vit-muted);"><?= nl2br(htmlspecialchars($cfg['sobre_loja'], ENT_QUOTES, 'UTF-8')) ?></p>
            <?php endif; ?>

            <div style="display:flex; flex-direction:column; gap:10px; font-size:14px;">
                <?php if (! empty($cfg['whatsapp_numero'])) : ?>
                    <div><strong><i class="bx bxl-whatsapp" style="color:#16a34a;"></i> WhatsApp:</strong> <?= htmlspecialchars($cfg['whatsapp_numero'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if (! empty($cfg['email_contato'])) : ?>
                    <div><strong><i class="bx bx-envelope"></i> E-mail:</strong> <?= htmlspecialchars($cfg['email_contato'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if (! empty($cfg['horario_atendimento'])) : ?>
                    <div><strong><i class="bx bx-time-five"></i> Horário:</strong> <?= htmlspecialchars($cfg['horario_atendimento'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if (! empty($cfg['endereco_custom'])) : ?>
                    <div><strong><i class="bx bx-map"></i> Endereço:</strong> <?= htmlspecialchars($cfg['endereco_custom'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:6px;">
                <a href="<?= htmlspecialchars($whatsapp_url_geral, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="vit-btn-whats">
                    <i class="bx bxl-whatsapp"></i> Chamar no WhatsApp
                </a>
                <?php if (! empty($cfg['maps_url'])) : ?>
                    <a href="<?= htmlspecialchars($cfg['maps_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="vit-icon-btn">
                        <i class="bx bx-map-pin"></i> Ver no Mapa
                    </a>
                <?php endif; ?>
                <?php if (! empty($cfg['instagram_url'])) : ?>
                    <a href="<?= htmlspecialchars($cfg['instagram_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="vit-icon-btn">
                        <i class="bx bxl-instagram"></i> Instagram
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="vit-contact-card">
            <h3 style="margin:0; font-size:19px;">Enviar Mensagem Direta</h3>
            <p style="margin:0; font-size:13.5px; color:var(--vit-muted);">Preencha os campos abaixo para iniciar uma conversa direta no nosso WhatsApp.</p>
            <form id="vitContactForm" style="display:flex; flex-direction:column; gap:10px;">
                <input type="text" id="vitContactName" required placeholder="Seu nome">
                <input type="text" id="vitContactSubject" placeholder="Assunto desejado">
                <textarea id="vitContactMsg" rows="4" required placeholder="Escreva sua mensagem ou informe o modelo do aparelho..."></textarea>
                <button type="submit" class="vit-btn-whats" style="height:42px; padding:0 22px; align-self:flex-start; min-width:200px;">
                    <i class="bx bxl-whatsapp"></i> Enviar no WhatsApp
                </button>
            </form>
        </div>
    </div>
</div>
