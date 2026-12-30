<?php
$pg = $pagina ?? [];
$layoutFull = (($pg['layout_modo'] ?? 'container') === 'full');
$pgCss = trim((string) ($pg['conteudo_css'] ?? ''));
$pgHtml = (string) ($pg['conteudo_html'] ?? '');
$pgJs = trim((string) ($pg['conteudo_js'] ?? ''));
$isSafe = ! empty($safe_mode);

// Suporte a documento HTML completo colado pelo usuário (<!DOCTYPE html>...<head><style>...</style></head><body>...</body>)
$extractedStyles = '';
if (stripos($pgHtml, '<body') !== false) {
    if (preg_match('/<head\b[^>]*>([\s\S]*?)<\/head>/i', $pgHtml, $mHead)) {
        if (preg_match_all('/<style\b[^>]*>[\s\S]*?<\/style>/i', $mHead[1], $mStyles)) {
            $extractedStyles = implode("\n", $mStyles[0]);
        }
    }
    if (preg_match('/<body\b[^>]*>([\s\S]*?)<\/body>/i', $pgHtml, $mBody)) {
        $pgHtml = $mBody[1];
    }
}

if ($isSafe) {
    $extractedStyles = '';
    $pgHtml = (string) preg_replace('/<style\b[^>]*>[\s\S]*?<\/style>/i', '', $pgHtml);
    $pgHtml = (string) preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $pgHtml);
}
?>
<?php if (empty($pg['ativo']) && ! empty($is_admin_logado)) : ?>
    <div class="vit-admin-preview-bar" style="background:#b45309;">
        <span>Pré-visualização administrativa: esta página está salva como rascunho e oculta para visitantes.</span>
        <a href="<?= htmlspecialchars($url_painel . '?aba=paginas', ENT_QUOTES, 'UTF-8') ?>">Voltar para Páginas</a>
    </div>
<?php endif; ?>

<?php if (! $isSafe && $extractedStyles !== '') : ?>
    <?= $extractedStyles ?>
<?php endif; ?>

<?php if (! $isSafe && $pgCss !== '') : ?>
    <?php if (stripos($pgCss, '<style') !== false) : ?>
        <?= $pgCss ?>
    <?php else : ?>
        <style id="vit-page-custom-css"><?= $pgCss ?></style>
    <?php endif; ?>
<?php endif; ?>

<div class="vit-custom-page <?= $layoutFull ? 'is-full' : 'is-container' ?>">
    <?php if (! $layoutFull) : ?>
        <div class="vit-container">
            <nav class="vit-breadcrumb">
                <a href="<?= htmlspecialchars($url_home, ENT_QUOTES, 'UTF-8') ?>">Início</a>
                <span>/</span>
                <strong><?= htmlspecialchars((string) ($pg['titulo'] ?? 'Página'), ENT_QUOTES, 'UTF-8') ?></strong>
            </nav>
            <div class="vit-custom-page-body"><?= $pgHtml ?></div>
        </div>
    <?php else : ?>
        <div class="vit-custom-page-body"><?= $pgHtml ?></div>
    <?php endif; ?>
</div>

<?php if (! $isSafe && $pgJs !== '') : ?>
    <?php if (stripos($pgJs, '<script') !== false) : ?>
        <?= $pgJs ?>
    <?php else : ?>
        <script>
            (function () {
                try {
                    <?= $pgJs ?>
                } catch (err) {
                    if (window.console && console.error) console.error('Erro no script da página:', err);
                }
            })();
        </script>
    <?php endif; ?>
<?php endif; ?>
