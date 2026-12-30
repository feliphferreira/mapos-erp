<!DOCTYPE html>
<html lang="pt-br">

<head>
  <title><?= ($this->config->item('app_name') ?: 'Map-OS') . ' - Verificação em Duas Etapas' ?></title>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="<?= base_url() ?>assets/css/bootstrap.min.css" />
  <link rel="stylesheet" href="<?= base_url() ?>assets/css/bootstrap-responsive.min.css" />
  <link rel="stylesheet" href="<?= base_url() ?>assets/css/matrix-login.css" />
  <link href="<?= base_url(); ?>assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
  <link rel="shortcut icon" type="image/png" href="<?= base_url(); ?>assets/img/favicon.png" />
  <style>
    .tfa-login-wrap {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 16px;
      box-sizing: border-box;
    }
    .tfa-login-card {
      width: min(420px, 100%);
      background: #1f2430;
      color: #f8fafc;
      border-radius: 14px;
      padding: 24px 22px;
      box-sizing: border-box;
      border: 1px solid rgba(148, 163, 184, 0.25);
      box-shadow: 0 20px 48px rgba(0, 0, 0, 0.35);
    }
    .tfa-login-card h3 {
      margin: 0 0 8px 0;
      font-size: 18px;
      color: #ffffff;
    }
    .tfa-login-card p {
      font-size: 13px;
      color: #cbd5e1;
      line-height: 1.45;
      margin: 0 0 14px 0;
    }
    .tfa-login-card input[type="text"] {
      width: 100%;
      box-sizing: border-box;
      height: 42px;
      font-size: 16px;
      letter-spacing: 0.14em;
      text-align: center;
      font-weight: 700;
      border-radius: 8px;
      margin-bottom: 12px;
    }
  </style>
</head>

<body>
  <div class="tfa-login-wrap">
    <div class="tfa-login-card">
      <h3>Verificação em Duas Etapas</h3>
      <p>Informe o código de 6 dígitos do seu aplicativo autenticador (ou um código de recuperação) para acessar <strong><?= htmlspecialchars((string) ($email ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>.</p>

      <?php if (! empty($erro)) : ?>
        <div class="alert alert-danger" style="margin-bottom: 12px;">
          <?= htmlspecialchars((string) $erro, ENT_QUOTES, 'UTF-8'); ?>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= site_url('login/verificarDoisFatores'); ?>" style="margin: 0;">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" />
        <input type="text" name="codigo" autocomplete="one-time-code" placeholder="000000 ou abcd-efgh-ijkl" maxlength="20" autofocus required />
        <button type="submit" class="btn btn-info btn-block" style="height: 40px; font-weight: 700; margin-bottom: 10px;">
          Confirmar Acesso
        </button>
      </form>

      <div style="text-align: center;">
        <a href="<?= site_url('login/cancelarDoisFatores'); ?>" style="color: #93c5fd; font-size: 12.5px;">&larr; Voltar e usar outra conta</a>
      </div>
    </div>
  </div>
</body>

</html>
