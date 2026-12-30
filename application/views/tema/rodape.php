<div class="row-fluid mapos-footer-row">
    <div id="footer" class="span12">
        <a class="pecolor" href="https://github.com/RamonSilva20/mapos" target="_blank">
            <?= date('Y') ?> &copy; Ramon Silva - Map-OS - Versão: <?= $this->config->item('app_version') ?>
        </a>
    </div>
</div>
<!--end-Footer-part-->
<?php
$notifPerm = $this->session->userdata('permissao');
$isPdvSeg = strtolower((string) $this->uri->segment(1)) === 'pdv';
$podeVerCentralNotif = ! $isPdvSeg && $this->session->userdata('logado') && (
    $this->permission->checkPermission($notifPerm, 'vAgenda')
    || $this->permission->checkPermission($notifPerm, 'vPosServico')
    || $this->permission->checkPermission($notifPerm, 'vLancamento')
    || $this->permission->checkPermission($notifPerm, 'vProduto')
    || $this->permission->checkPermission($notifPerm, 'vOs')
    || $this->permission->checkPermission($notifPerm, 'vPedidoCompra')
);
?>
<?php if ($podeVerCentralNotif) : ?>
    <?php $this->load->view('tema/partials/notificacoes_hub'); ?>
<?php endif; ?>
<?php $this->load->view('tema/busca_rapida'); ?>
<?php if (! empty($multilojas_header['ver_estoque_rede'])) : ?>
<?php $this->load->view('tema/partials/multilojas_estoque_rede_modal'); ?>
<?php endif; ?>
<script src="<?= base_url() ?>assets/js/bootstrap.min.js"></script>
<script src="<?= base_url() ?>assets/js/matrix.js?v=<?= @filemtime(FCPATH . 'assets/js/matrix.js') ?: '1'; ?>"></script>
<script src="<?= base_url() ?>assets/js/mapos-dots-menu.js?v=<?= @filemtime(FCPATH . 'assets/js/mapos-dots-menu.js') ?: '1'; ?>"></script>
<script src="<?= base_url() ?>assets/js/mapos-pill-tabs.js?v=<?= @filemtime(FCPATH . 'assets/js/mapos-pill-tabs.js') ?: '1'; ?>"></script>
<?php
$podeBackupAuto = ! $isPdvSeg && $this->session->userdata('logado') && (
    $this->permission->checkPermission($notifPerm, 'cBackup')
    || $this->permission->checkPermission($notifPerm, 'cSistema')
);
?>
<?php if ($podeBackupAuto) : ?>
<script>
    window.MaposBackupBridgeCfg = {
        configUrl: <?= json_encode(site_url('mapos/backupAutoConfig')) ?>,
        downloadUrl: <?= json_encode(site_url('mapos/backupAutoDownload')) ?>,
        lojaSlug: <?= json_encode(multilojas_esta_ativo() ? multilojas_loja_atual_slug() : 'matriz') ?>
    };
</script>
<script src="<?= base_url() ?>assets/js/mapos-backup-bridge.js?v=<?= @filemtime(FCPATH . 'assets/js/mapos-backup-bridge.js') ?: '1'; ?>"></script>
<?php endif; ?>
<?php if ($podeVerCentralNotif) : ?>
<script src="<?= base_url() ?>assets/js/mapos-notif-hub.js?v=<?= @filemtime(FCPATH . 'assets/js/mapos-notif-hub.js') ?: '1'; ?>"></script>
<?php endif; ?>
</body>
<script type="text/javascript">
    // Logout automático à meia-noite
    (function() {
        function calcMsAteMeiaNoite() {
            var agora = new Date();
            var meiaNoite = new Date(agora.getFullYear(), agora.getMonth(), agora.getDate() + 1, 0, 0, 0);
            return meiaNoite.getTime() - agora.getTime();
        }
        setTimeout(function() {
            window.location.href = '<?= site_url("login/sair"); ?>';
        }, calcMsAteMeiaNoite());
    })();
</script>
<script type="text/javascript">
    $(document).ready(function() {
        // DataTables desativado globalmente — cada view agora gerencia seu próprio layout
    } );
</script>
</html>
