<?php
/**
 * Renderização modular dos blocos deslocáveis da página inicial (estilo Shopify).
 * Variáveis esperadas: $bloco, $banners, $cfg, $temQualquerFiltro, $safe_mode, $whatsapp_url_geral
 */
$bTipo = (string) ($bloco['tipo'] ?? '');
$bTitulo = trim((string) ($bloco['titulo'] ?? ''));
$bSub = trim((string) ($bloco['subtitulo'] ?? ''));
$bCfg = is_array($bloco['config'] ?? null) ? $bloco['config'] : [];
$hideStyle = ! empty($temQualquerFiltro) ? ' style="display:none;"' : '';
$safeModeOn = ! empty($safe_mode);
?>

<?php if ($bTipo === 'banners') : ?>
    <?php if (! empty($banners)) :
        $autoplaySec = (int) ($bCfg['autoplay_seg'] ?? 6);
        $hasCarousel = count($banners) > 1;
    ?>
        <section class="vit-hero-section" id="vitHeroBannerSection" data-vit-hide-on-filter="1" data-vit-block-tipo="banners" data-vit-block-id="<?= (int) $bloco['id'] ?>"<?= $hideStyle ?>>
            <?php if ($hasCarousel) : ?>
                <div class="vit-hero-carousel" data-autoplay="<?= $autoplaySec ?>">
                    <div class="vit-hero-slides">
                        <?php foreach ($banners as $bi => $banner) :
                            $bgStyle = $banner['imagem_url'] !== ''
                                ? "background-image: linear-gradient(90deg, rgba(15,23,42,0.82), rgba(15,23,42,0.35)), url('" . htmlspecialchars($banner['imagem_url'], ENT_QUOTES, 'UTF-8') . "');"
                                : "background: linear-gradient(135deg, " . htmlspecialchars($banner['cor_fundo'], ENT_QUOTES, 'UTF-8') . ", " . htmlspecialchars($banner['cor_destaque'], ENT_QUOTES, 'UTF-8') . ");";
                            $headingTag = $bi === 0 ? 'h1' : 'h2';
                        ?>
                            <div class="vit-hero-banner vit-hero-slide<?= $bi === 0 ? ' is-active' : '' ?>" style="<?= $bgStyle ?>">
                                <<?= $headingTag ?>><?= htmlspecialchars($banner['titulo'], ENT_QUOTES, 'UTF-8') ?></<?= $headingTag ?>>
                                <?php if ($banner['subtitulo'] !== '') : ?>
                                    <p><?= htmlspecialchars($banner['subtitulo'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                                <?php if ($banner['texto_botao'] !== '') : ?>
                                    <a href="<?= htmlspecialchars($banner['link_botao'] ?: '#catalogo', ENT_QUOTES, 'UTF-8') ?>" class="vit-hero-cta">
                                        <?= htmlspecialchars($banner['texto_botao'], ENT_QUOTES, 'UTF-8') ?> <i class="bx bx-right-arrow-alt"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="vit-hero-arrow is-prev" aria-label="Banner anterior"><i class="bx bx-chevron-left"></i></button>
                    <button type="button" class="vit-hero-arrow is-next" aria-label="Próximo banner"><i class="bx bx-chevron-right"></i></button>
                    <div class="vit-hero-dots" role="tablist">
                        <?php foreach ($banners as $bi => $unused) : ?>
                            <button type="button" class="vit-hero-dot<?= $bi === 0 ? ' is-active' : '' ?>" data-slide="<?= (int) $bi ?>" aria-label="Ir para banner <?= (int) $bi + 1 ?>"></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else :
                $banner = $banners[0];
                $bgStyle = $banner['imagem_url'] !== ''
                    ? "background-image: linear-gradient(90deg, rgba(15,23,42,0.82), rgba(15,23,42,0.35)), url('" . htmlspecialchars($banner['imagem_url'], ENT_QUOTES, 'UTF-8') . "');"
                    : "background: linear-gradient(135deg, " . htmlspecialchars($banner['cor_fundo'], ENT_QUOTES, 'UTF-8') . ", " . htmlspecialchars($banner['cor_destaque'], ENT_QUOTES, 'UTF-8') . ");";
            ?>
                <div class="vit-hero-banner" style="<?= $bgStyle ?>">
                    <h1><?= htmlspecialchars($banner['titulo'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <?php if ($banner['subtitulo'] !== '') : ?>
                        <p><?= htmlspecialchars($banner['subtitulo'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if ($banner['texto_botao'] !== '') : ?>
                        <a href="<?= htmlspecialchars($banner['link_botao'] ?: '#catalogo', ENT_QUOTES, 'UTF-8') ?>" class="vit-hero-cta">
                            <?= htmlspecialchars($banner['texto_botao'], ENT_QUOTES, 'UTF-8') ?> <i class="bx bx-right-arrow-alt"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

<?php elseif ($bTipo === 'banner_promo') :
    $pImgUrl = trim((string) ($bCfg['imagem_url'] ?? ''));
    $cIni = htmlspecialchars((string) ($bCfg['cor_inicio'] ?? '#0f172a'), ENT_QUOTES, 'UTF-8');
    $cFim = htmlspecialchars((string) ($bCfg['cor_fim'] ?? '#0f766e'), ENT_QUOTES, 'UTF-8');
    $pAlign = ($bCfg['alinhamento'] ?? 'left') === 'center' ? 'is-center' : 'is-left';
    $pHeight = in_array($bCfg['altura'] ?? 'normal', ['compact', 'normal', 'tall'], true) ? $bCfg['altura'] : 'normal';
    $pBtnTxt = trim((string) ($bCfg['texto_botao'] ?? ''));
    $pBtnLink = trim((string) ($bCfg['link_botao'] ?? '#catalogo'));
    $promoBg = $pImgUrl !== ''
        ? "background-image: linear-gradient(90deg, rgba(15,23,42,0.82), rgba(15,23,42,0.38)), url('" . htmlspecialchars($pImgUrl, ENT_QUOTES, 'UTF-8') . "');"
        : "background: linear-gradient(135deg, {$cIni}, {$cFim});";
?>
    <section class="vit-block-section vit-block-promo" data-vit-hide-on-filter="1" data-vit-block-tipo="banner_promo" data-vit-block-id="<?= (int) $bloco['id'] ?>"<?= $hideStyle ?>>
        <div class="vit-promo-banner <?= $pAlign ?> is-<?= $pHeight ?>" style="<?= $promoBg ?>">
            <?php if ($bTitulo !== '') : ?>
                <h2><?= htmlspecialchars($bTitulo, ENT_QUOTES, 'UTF-8') ?></h2>
            <?php endif; ?>
            <?php if ($bSub !== '') : ?>
                <p><?= htmlspecialchars($bSub, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($pBtnTxt !== '') : ?>
                <a href="<?= htmlspecialchars($pBtnLink !== '' ? $pBtnLink : '#catalogo', ENT_QUOTES, 'UTF-8') ?>" class="vit-hero-cta">
                    <?= htmlspecialchars($pBtnTxt, ENT_QUOTES, 'UTF-8') ?> <i class="bx bx-right-arrow-alt"></i>
                </a>
            <?php endif; ?>
        </div>
    </section>

<?php elseif ($bTipo === 'galeria') :
    $gItens = is_array($bCfg['itens'] ?? null) ? $bCfg['itens'] : [];
    $gLayout = (string) ($bCfg['layout'] ?? 'grid-3');
    if (! empty($gItens)) :
        $isCarousel = ($gLayout === 'carousel');
        $gridCls = $isCarousel ? 'vit-galeria-carousel' : ('vit-galeria-grid ' . htmlspecialchars($gLayout, ENT_QUOTES, 'UTF-8'));
?>
    <section class="vit-block-section vit-block-galeria" data-vit-hide-on-filter="1" data-vit-block-tipo="galeria" data-vit-block-id="<?= (int) $bloco['id'] ?>"<?= $hideStyle ?>>
        <?php if ($bTitulo !== '' || $bSub !== '') : ?>
            <div class="vit-block-head">
                <?php if ($bTitulo !== '') : ?><h2><?= htmlspecialchars($bTitulo, ENT_QUOTES, 'UTF-8') ?></h2><?php endif; ?>
                <?php if ($bSub !== '') : ?><p><?= htmlspecialchars($bSub, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($isCarousel) : ?>
            <div class="mapos-scroll-hint-wrap vit-block-scroll-wrap">
                <div class="<?= $gridCls ?>" data-mapos-scroll-hint="1" data-msh-cue="1" data-msh-distance="-24px">
        <?php else : ?>
            <div class="<?= $gridCls ?>">
        <?php endif; ?>
            <?php foreach ($gItens as $gIt) :
                $gImgUrl = (string) ($gIt['img_url'] ?? '');
                if ($gImgUrl === '') {
                    continue;
                }
                $gTit = trim((string) ($gIt['titulo'] ?? ''));
                $gLink = trim((string) ($gIt['link'] ?? ''));
                $isExt = preg_match('#^https?://#i', $gLink);
            ?>
                <?php if ($gLink !== '') : ?>
                    <a href="<?= htmlspecialchars($gLink, ENT_QUOTES, 'UTF-8') ?>" class="vit-galeria-card"<?= $isExt ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                <?php else : ?>
                    <div class="vit-galeria-card">
                <?php endif; ?>
                    <img src="<?= htmlspecialchars($gImgUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($gTit, ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                    <?php if ($gTit !== '') : ?>
                        <div class="vit-galeria-caption"><?= htmlspecialchars($gTit, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                <?php if ($gLink !== '') : ?>
                    </a>
                <?php else : ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($isCarousel) : ?>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

<?php elseif ($bTipo === 'mapa') :
    $mEnd = trim((string) ($bCfg['endereco'] ?? ($cfg['endereco_custom'] ?? '')));
    $mUrlRaw = trim((string) ($bCfg['maps_url'] ?? ($cfg['maps_url'] ?? '')));
    $mHor = trim((string) ($bCfg['horario'] ?? ($cfg['horario_atendimento'] ?? '')));
    $mAlt = (int) ($bCfg['altura_px'] ?? 340);
    $mShowCard = ! empty($bCfg['exibir_card']);
    $mShowWhats = ! empty($bCfg['exibir_whatsapp']);

    $mEmbed = '';
    if ($mUrlRaw !== '' && stripos($mUrlRaw, '<iframe') !== false && preg_match('/src=["\']([^"\']+)["\']/i', $mUrlRaw, $mm)) {
        $mUrlRaw = html_entity_decode($mm[1], ENT_QUOTES, 'UTF-8');
    }
    if ($mUrlRaw !== '' && (stripos($mUrlRaw, '/maps/embed') !== false || stripos($mUrlRaw, 'output=embed') !== false)) {
        $mEmbed = $mUrlRaw;
    } elseif ($mEnd !== '') {
        $mEmbed = 'https://maps.google.com/maps?q=' . rawurlencode($mEnd) . '&t=&z=15&ie=UTF8&iwloc=&output=embed';
    } elseif ($mUrlRaw !== '') {
        $mEmbed = 'https://maps.google.com/maps?q=' . rawurlencode($mUrlRaw) . '&t=&z=15&ie=UTF8&iwloc=&output=embed';
    }
    $mRotaLink = preg_match('#^https?://#i', $mUrlRaw) && stripos($mUrlRaw, 'output=embed') === false
        ? $mUrlRaw
        : ($mEnd !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mEnd) : '');
    if ($mEmbed !== '') :
?>
    <section class="vit-block-section vit-block-mapa" data-vit-hide-on-filter="1" data-vit-block-tipo="mapa" data-vit-block-id="<?= (int) $bloco['id'] ?>"<?= $hideStyle ?>>
        <?php if ($bTitulo !== '' || $bSub !== '') : ?>
            <div class="vit-block-head">
                <?php if ($bTitulo !== '') : ?><h2><?= htmlspecialchars($bTitulo, ENT_QUOTES, 'UTF-8') ?></h2><?php endif; ?>
                <?php if ($bSub !== '') : ?><p><?= htmlspecialchars($bSub, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="vit-mapa-grid<?= $mShowCard ? '' : ' is-single' ?>">
            <div class="vit-mapa-frame" style="height: <?= $mAlt ?>px;">
                <iframe src="<?= htmlspecialchars($mEmbed, ENT_QUOTES, 'UTF-8') ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen title="<?= htmlspecialchars($bTitulo ?: 'Mapa da Loja', ENT_QUOTES, 'UTF-8') ?>"></iframe>
            </div>
            <?php if ($mShowCard) : ?>
                <div class="vit-mapa-info-card">
                    <div class="vit-mapa-ic-head"><i class="bx bx-map-pin"></i> Como chegar</div>
                    <?php if ($mEnd !== '') : ?>
                        <div class="vit-mapa-info-row">
                            <i class="bx bx-buildings"></i>
                            <span><?= htmlspecialchars($mEnd, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($mHor !== '') : ?>
                        <div class="vit-mapa-info-row">
                            <i class="bx bx-time-five"></i>
                            <span><?= htmlspecialchars($mHor, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="vit-mapa-cta-stack">
                        <?php if ($mRotaLink !== '') : ?>
                            <a href="<?= htmlspecialchars($mRotaLink, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="vit-mapa-btn is-primary">
                                <i class="bx bx-navigation"></i> Traçar Rota
                            </a>
                        <?php endif; ?>
                        <?php if ($mShowWhats && ! empty($whatsapp_url_geral)) : ?>
                            <a href="<?= htmlspecialchars($whatsapp_url_geral, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="vit-mapa-btn is-whats">
                                <i class="bx bxl-whatsapp"></i> Chamar no WhatsApp
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

<?php elseif ($bTipo === 'instagram') :
    $iHandle = trim((string) ($bCfg['handle'] ?? ''));
    $iPerfil = trim((string) ($bCfg['perfil_url'] ?? ''));
    if ($iPerfil === '' && $iHandle !== '') {
        $iPerfil = 'https://instagram.com/' . rawurlencode($iHandle);
    }
    $iBtnTxt = trim((string) ($bCfg['texto_botao'] ?? 'Seguir no Instagram'));
    $iLayout = (string) ($bCfg['layout'] ?? 'grid-4');
    $iPosts = is_array($bCfg['posts'] ?? null) ? $bCfg['posts'] : [];
    $iEmbed = trim((string) ($bCfg['embed_html'] ?? ''));
    $isInstCarousel = ($iLayout === 'carousel');
    if (! empty($iPosts) || $iEmbed !== '' || $iPerfil !== '') :
?>
    <section class="vit-block-section vit-block-instagram" data-vit-hide-on-filter="1" data-vit-block-tipo="instagram" data-vit-block-id="<?= (int) $bloco['id'] ?>"<?= $hideStyle ?>>
        <div class="vit-insta-head">
            <div class="vit-insta-brand">
                <span class="vit-insta-avatar"><i class="bx bxl-instagram"></i></span>
                <div>
                    <h2><?= htmlspecialchars($bTitulo ?: 'Siga no Instagram', ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($iHandle !== '' || $bSub !== '') : ?>
                        <p><?= $iHandle !== '' ? '@' . htmlspecialchars($iHandle, ENT_QUOTES, 'UTF-8') : htmlspecialchars($bSub, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($iPerfil !== '') : ?>
                <a href="<?= htmlspecialchars($iPerfil, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="vit-insta-follow-btn">
                    <i class="bx bxl-instagram"></i> <?= htmlspecialchars($iBtnTxt, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if (! empty($iPosts)) : ?>
            <?php if ($isInstCarousel) : ?>
                <div class="mapos-scroll-hint-wrap vit-block-scroll-wrap">
                    <div class="vit-insta-carousel" data-mapos-scroll-hint="1" data-msh-cue="1" data-msh-distance="-24px">
            <?php else : ?>
                <div class="vit-insta-grid <?= htmlspecialchars($iLayout, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
                <?php foreach ($iPosts as $pt) :
                    $pImg = (string) ($pt['img_url'] ?? '');
                    if ($pImg === '') {
                        continue;
                    }
                    $pLeg = trim((string) ($pt['legenda'] ?? ''));
                    $pUrl = trim((string) ($pt['url'] ?? '')) ?: $iPerfil;
                ?>
                    <a href="<?= htmlspecialchars($pUrl ?: '#', ENT_QUOTES, 'UTF-8') ?>" class="vit-insta-card"<?= $pUrl !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <img src="<?= htmlspecialchars($pImg, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($pLeg ?: ('Post ' . $iHandle), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        <span class="vit-insta-badge"><i class="bx bxl-instagram"></i></span>
                        <?php if ($pLeg !== '') : ?>
                            <div class="vit-insta-overlay"><span><?= htmlspecialchars($pLeg, ENT_QUOTES, 'UTF-8') ?></span></div>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($isInstCarousel) : ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($iEmbed !== '') : ?>
            <?php if ($safeModeOn) : ?>
                <div class="vit-blk-safe-notice">Embed do Instagram pausado pelo modo seguro.</div>
            <?php else : ?>
                <div class="vit-insta-embed-wrap"><?= $iEmbed ?></div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    <?php endif; ?>

<?php elseif ($bTipo === 'html') :
    $hCode = (string) ($bCfg['codigo'] ?? '');
    $hFull = ($bCfg['largura'] ?? 'container') === 'full';
    if (trim($hCode) !== '') :
?>
    <section class="vit-block-section vit-block-html<?= $hFull ? ' is-full' : '' ?>" data-vit-hide-on-filter="1" data-vit-block-tipo="html" data-vit-block-id="<?= (int) $bloco['id'] ?>"<?= $hideStyle ?>>
        <?php if ($safeModeOn) : ?>
            <div class="vit-blk-safe-notice">Bloco de código personalizado pausado pelo modo seguro.</div>
        <?php else : ?>
            <div class="vit-custom-page-body"><?= $hCode ?></div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
<?php endif; ?>
