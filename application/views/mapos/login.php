<!DOCTYPE html>
<html lang="pt-br">

<head>
  <title><?= $this->config->item('app_name') ?> </title>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="<?= base_url() ?>assets/css/bootstrap.min.css" />
  <link rel="stylesheet" href="<?= base_url() ?>assets/css/bootstrap-responsive.min.css" />
  <link rel="stylesheet" href="<?= base_url() ?>assets/css/matrix-login.css" />
  <link href="<?= base_url(); ?>assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
  <link rel="shortcut icon" type="image/png" href="<?= base_url(); ?>assets/img/favicon.png" />
  <style>
    .ml-login-store {
      position: relative;
      display: inline-flex;
      justify-content: center;
      margin: 6px 0 12px;
      z-index: 40;
      max-width: 100%;
    }
    .container .card .content .ml-login-pill,
    .container .card .content button.ml-login-pill {
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
      gap: 7px !important;
      width: auto !important;
      height: 30px !important;
      padding: 0 13px !important;
      margin: 0 !important;
      border-radius: 999px !important;
      background: rgba(255, 255, 255, 0.10) !important;
      border: 1px solid rgba(255, 255, 255, 0.24) !important;
      color: #f8fafc !important;
      font-family: "Roboto", sans-serif !important;
      font-size: 12.5px !important;
      font-weight: 600 !important;
      line-height: 1 !important;
      text-transform: none !important;
      letter-spacing: 0.1px !important;
      box-shadow: none !important;
      max-width: 100%;
      box-sizing: border-box !important;
      white-space: nowrap !important;
      cursor: default;
      transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease !important;
    }
    .container .card .content button.ml-login-pill {
      cursor: pointer !important;
    }
    .container .card .content button.ml-login-pill:hover,
    .container .card .content button.ml-login-pill:focus {
      background: rgba(255, 255, 255, 0.19) !important;
      border-color: rgba(255, 255, 255, 0.42) !important;
      color: #ffffff !important;
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.22) !important;
      font-weight: 600 !important;
      outline: none !important;
    }
    .container .card .content button.ml-login-pill:focus-visible {
      outline: 2px solid rgba(147, 197, 253, 0.85) !important;
      outline-offset: 2px !important;
    }
    .ml-login-dot {
      width: 8px;
      height: 8px;
      border-radius: 999px;
      flex: 0 0 auto;
      box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.22);
    }
    .ml-login-manut {
      width: 6px;
      height: 6px;
      border-radius: 999px;
      background: #f59e0b;
      flex: 0 0 auto;
    }
    .ml-login-manut-lbl {
      color: #fbbf24;
      font-weight: 600;
    }
    .ml-login-name {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      max-width: 190px;
    }
    .ml-login-caret {
      font-size: 11px;
      opacity: 0.9;
      flex: 0 0 auto;
      transition: transform 0.15s ease;
    }
    .ml-login-store.is-open .ml-login-caret {
      transform: rotate(180deg);
    }
    .container .card .content .ml-login-menu {
      display: none;
      position: absolute;
      top: calc(100% + 7px);
      left: 50%;
      transform: translateX(-50%);
      min-width: 232px;
      max-width: min(300px, calc(100vw - 24px));
      background: #1c2233;
      border: 1px solid rgba(255, 255, 255, 0.10);
      border-radius: 12px;
      box-shadow: 0 14px 32px rgba(0, 0, 0, 0.42), 0 0 0 1px rgba(15, 23, 42, 0.28);
      padding: 6px;
      z-index: 9999;
      box-sizing: border-box;
      text-align: left;
    }
    .container .card .content .ml-login-store.is-open .ml-login-menu {
      display: block;
    }
    .ml-login-menu-title {
      padding: 6px 10px 5px;
      font-size: 10.5px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #94a3b8;
    }
    .container .card .content div a.ml-login-opt {
      display: flex !important;
      align-items: center !important;
      justify-content: space-between !important;
      gap: 8px;
      padding: 9px 10px;
      border-radius: 8px;
      border: 1px solid transparent;
      color: #f1f5f9 !important;
      text-decoration: none !important;
      font-size: 12.5px !important;
      box-sizing: border-box;
      transition: background-color 0.12s ease, border-color 0.12s ease;
    }
    .container .card .content div a.ml-login-opt + a.ml-login-opt {
      margin-top: 2px;
    }
    .container .card .content div a.ml-login-opt:hover {
      background: rgba(255, 255, 255, 0.08) !important;
      color: #ffffff !important;
    }
    .container .card .content div a.ml-login-opt:focus-visible {
      outline: 2px solid rgba(147, 197, 253, 0.85) !important;
      outline-offset: -2px !important;
      background: rgba(255, 255, 255, 0.08) !important;
      color: #ffffff !important;
    }
    .container .card .content div a.ml-login-opt.is-current {
      background: rgba(59, 130, 246, 0.24) !important;
      border: 1px solid rgba(96, 165, 250, 0.28);
      font-weight: 700;
    }
    .ml-login-opt-left {
      display: flex;
      align-items: center;
      gap: 8px;
      min-width: 0;
    }
    .ml-login-opt-txt {
      display: flex;
      flex-direction: column;
      min-width: 0;
    }
    .ml-login-opt-name {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      font-weight: 600;
      color: #f8fafc;
    }
    .ml-login-opt-sub {
      font-size: 10.5px;
      color: #94a3b8;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  </style>
</head>

<body>
  <div class="main-login">
    <div class="left-login">
      <!-- Saudação -->
      <h1 class="h-one">
        <?php
        function saudacao($nome = '')
        {
            $hora = date('H');
            if ($hora >= 00 && $hora < 12) {
                return 'Olá! Bom dia' . (empty($nome) ? '' : ', ' . $nome);
            } elseif ($hora >= 12 && $hora < 18) {
                return 'Olá! Boa tarde' . (empty($nome) ? '' : ', ' . $nome);
            } else {
                return 'Olá! Boa noite' . (empty($nome) ? '' : ', ' . $nome);
            }
        }
        $login = 'bem-vindo';
        echo saudacao($login);
        // Irá retornar conforme o horário:
        ?>
      </h1>
      <h2 class="h-two"> Ao Sistema de Controle de Ordens de Serviço</h2>
      <img src="<?php echo base_url() ?>assets/img/dashboard-animate.svg" class="left-login-image" alt="Map-OS - Versão: <?= $this->config->item('app_version'); ?>">
    </div>
    <form class="form-vertical" id="formLogin" method="post" action="<?= site_url('login/verificarLogin') ?>">
      <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
      <input type="hidden" name="redirect_to" value="<?= htmlspecialchars((string) ($redirect_to ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
      <?php
      $loginMsgErro = $this->session->flashdata('error');
      if (empty($loginMsgErro) && ! empty($ml_erro_fixo)) {
          $loginMsgErro = $ml_erro_fixo;
      }
      if ($loginMsgErro != null) { ?>
        <div id="loginbox">
          <div class="alert alert-danger">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <?= $loginMsgErro; ?>
          </div>
        </div>
      <?php } ?>
      <div class="d-flex flex-column">
        <div class="right-login">
          <div class="container">
            <div class="card">
              <div class="content">
                <div id="newlog">
                  <div class="icon2">
                    <img src="<?php echo base_url() ?>assets/img/logo-two.png">
                  </div>
                  <div class="title01">
                    <?= '<img src="' . base_url() . 'assets/img/logo-mapos-branco.png">'; ?>
                  </div>
                </div>
                <div id="mcell">Versão: <?= $this->config->item('app_version'); ?></div>
                <?php if (! empty($multilojas_ativo) && ! empty($multilojas_loja_ativa)) :
                  $mlLoginLojas = is_array($multilojas_lojas_ativas ?? null) ? $multilojas_lojas_ativas : [];
                  $mlLoginPodeTrocar = count($mlLoginLojas) >= 2 && ($multilojas_loja_ativa['resolved_by'] ?? '') !== 'host';
                  $mlLoginCor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($multilojas_loja_ativa['cor'] ?? '')) ? (string) $multilojas_loja_ativa['cor'] : '#2563eb';
                  $mlLoginNome = (string) ($multilojas_loja_ativa['nome'] ?? 'Matriz');
                  $mlLoginAtualId = (int) ($multilojas_loja_ativa['id'] ?? 1);
                  $mlLoginManut = ! empty($multilojas_loja_ativa['em_manutencao']);
                ?>
                  <div style="display:flex;justify-content:center;width:100%;">
                    <div class="ml-login-store" id="mlLoginStoreWrap">
                      <?php if ($mlLoginPodeTrocar) : ?>
                        <button type="button" class="ml-login-pill" id="btnMlLoginToggle" aria-haspopup="true" aria-expanded="false">
                          <span class="ml-login-dot" style="background:<?= htmlspecialchars($mlLoginCor, ENT_QUOTES, 'UTF-8') ?>;"></span>
                          <span class="ml-login-name"><?= htmlspecialchars($mlLoginNome, ENT_QUOTES, 'UTF-8') ?></span>
                          <?php if ($mlLoginManut) : ?><span class="ml-login-manut" title="Em manutenção"></span><?php endif; ?>
                          <i class="fas fa-chevron-down ml-login-caret" aria-hidden="true"></i>
                        </button>
                        <div class="ml-login-menu" id="mlLoginMenu" role="menu">
                          <div class="ml-login-menu-title">Selecionar Unidade</div>
                          <?php foreach ($mlLoginLojas as $mlOpt) :
                            $optId = (int) ($mlOpt['id'] ?? 1);
                            $optCor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($mlOpt['cor'] ?? '')) ? (string) $mlOpt['cor'] : '#2563eb';
                            $optAtual = $optId === $mlLoginAtualId;
                          ?>
                            <a href="<?= htmlspecialchars((string) ($mlOpt['url_selecionar'] ?? site_url('login/selecionarLoja/' . $optId)), ENT_QUOTES, 'UTF-8') ?>" class="ml-login-opt<?= $optAtual ? ' is-current' : '' ?>" role="menuitem">
                              <span class="ml-login-opt-left">
                                <span class="ml-login-dot" style="background:<?= htmlspecialchars($optCor, ENT_QUOTES, 'UTF-8') ?>;"></span>
                                <span class="ml-login-opt-txt">
                                  <span class="ml-login-opt-name"><?= htmlspecialchars((string) $mlOpt['nome'], ENT_QUOTES, 'UTF-8') ?></span>
                                  <?php if (! empty($mlOpt['em_manutencao'])) : ?>
                                    <span class="ml-login-opt-sub"><span class="ml-login-manut-lbl">Manutenção</span></span>
                                  <?php endif; ?>
                                </span>
                              </span>
                              <?php if ($optAtual) : ?>
                                <i class="fas fa-check" style="color:#60a5fa;font-size:12px;flex:0 0 auto;"></i>
                              <?php endif; ?>
                            </a>
                          <?php endforeach; ?>
                        </div>
                      <?php else : ?>
                        <span class="ml-login-pill">
                          <span class="ml-login-dot" style="background:<?= htmlspecialchars($mlLoginCor, ENT_QUOTES, 'UTF-8') ?>;"></span>
                          <span class="ml-login-name"><?= htmlspecialchars($mlLoginNome, ENT_QUOTES, 'UTF-8') ?></span>
                          <?php if ($mlLoginManut) : ?><span class="ml-login-manut" title="Em manutenção"></span><?php endif; ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endif; ?>
                <div class="input-field">
                  <label class="fas fa-user" for="nome"></label>
                  <input id="email" name="email" type="text" placeholder="Email">
                </div>
                <div class="input-field">
                  <label class="fas fa-lock" for="senha"></label>
                  <input name="senha" type="password" placeholder="Senha">
                </div>
                <div class="center">
                  <button id="btn-acessar">Acessar</button>
                </div>
                <div class="links-uteis"><a href="https://github.com/RamonSilva20/mapos">
                    <p><?= date('Y'); ?> &copy; Ramon Silva</p>
                  </a>
                </div>
                <a href="#notification" id="call-modal" role="button" class="btn" data-toggle="modal" style="display: none ">notification</a>
                <div id="notification" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                  <div class="modal-header">
                    <h4 id="myModalLabel">Map-OS</h4>
                  </div>
                  <div class="modal-body">
                    <h5 style="text-align: center" id="message">Os dados de acesso estão incorretos, por favor tente novamente!</h5>
                  </div>
                  <div class="modal-footer">
                    <button class="btn btn-primary" data-dismiss="modal" aria-hidden="true">Fechar</button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <a href="#notification" id="call-modal" role="button" class="btn" data-toggle="modal" style="display: none ">notification</a>
      <div id="notification" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
        <div class="modal-header">
          <h4 id="myModalLabel">Map-OS</h4>
        </div>
        <div class="modal-body">
          <h5 style="text-align: center" id="message">Os dados de acesso estão incorretos, por favor tente novamente!</h5>
        </div>
        <div class="modal-footer">
          <button class="btn btn-primary" data-dismiss="modal" aria-hidden="true">Fechar</button>
        </div>
      </div>
    </form>
  </div>

  <script src="<?= base_url() ?>assets/js/jquery-1.12.4.min.js"></script>
  <script src="<?= base_url() ?>assets/js/bootstrap.min.js"></script>
  <script src="<?= base_url() ?>assets/js/validate.js"></script>
  <script type="text/javascript">
    $(document).ready(function() {
      var $mlWrap = $('#mlLoginStoreWrap');
      var $mlBtn = $('#btnMlLoginToggle');
      if ($mlWrap.length && $mlBtn.length) {
        $mlBtn.on('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          var open = !$mlWrap.hasClass('is-open');
          $mlWrap.toggleClass('is-open', open);
          $mlBtn.attr('aria-expanded', open ? 'true' : 'false');
        });
        $(document).on('click', function(e) {
          if (!$mlWrap.is(e.target) && $mlWrap.has(e.target).length === 0) {
            $mlWrap.removeClass('is-open');
            $mlBtn.attr('aria-expanded', 'false');
          }
        });
        $(document).on('focusin', function(e) {
          if ($mlWrap.hasClass('is-open') && !$mlWrap.is(e.target) && $mlWrap.has(e.target).length === 0) {
            $mlWrap.removeClass('is-open');
            $mlBtn.attr('aria-expanded', 'false');
          }
        });
        $(document).on('keydown', function(e) {
          if (e.key === 'Escape' && $mlWrap.hasClass('is-open')) {
            $mlWrap.removeClass('is-open');
            $mlBtn.attr('aria-expanded', 'false');
            $mlBtn.focus();
          }
        });
      }

      $('#email').focus();
      $("#formLogin").validate({
        rules: {
          email: {
            required: true,
            email: true
          },
          senha: {
            required: true
          }
        },
        messages: {
          email: {
            required: '',
            email: 'Insira Email válido'
          },
          senha: {
            required: 'Campos Requeridos.'
          }
        },
        submitHandler: function(form) {
          var dados = $(form).serialize();
          $('#btn-acessar').addClass('disabled');
          $('#progress-acessar').removeClass('hide');

          $.ajax({
            type: "POST",
            url: "<?= site_url('login/verificarLogin?ajax=true'); ?>",
            data: dados,
            dataType: 'json',
            success: function(data) {
                if (data.result == true) {
                    window.location.href = data.redirect ? data.redirect : "<?= site_url('mapos'); ?>";
                } else {
                    $('#btn-acessar').removeClass('disabled');
                    $('#progress-acessar').addClass('hide');
                    $('#message').text(data.message || 'Os dados de acesso estão incorretos, por favor tente novamente!');
                    $('#call-modal').trigger('click');

                    // Atualiza o token a cada requisição
                    var newCsrfToken = data.MAPOS_TOKEN; 
                    $("input[name='<?= $this->security->get_csrf_token_name(); ?>']").val(newCsrfToken);
                    
                }
            }
          });

          return false;
        },

        errorClass: "help-inline",
        errorElement: "span",
        highlight: function(element, errorClass, validClass) {
          $(element).parents('.control-group').addClass('error');
        },
        unhighlight: function(element, errorClass, validClass) {
          $(element).parents('.control-group').removeClass('error');
          $(element).parents('.control-group').addClass('success');
        }
      });
    });
  </script>
</body>

</html>
