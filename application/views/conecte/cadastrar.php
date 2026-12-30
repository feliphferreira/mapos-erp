<!DOCTYPE html>
<html lang="pt-br">

<head>
    <title>Área do Cliente - <?= $this->config->item('app_name') ?></title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="<?= $this->config->item('app_name') . ' - ' . $this->config->item('app_subname') ?>">
    <meta name="csrf-token-name" content="<?= config_item("csrf_token_name") ?>">
    <meta name="csrf-cookie-name" content="<?= config_item("csrf_cookie_name") ?>">
    <link rel="shortcut icon" type="image/png" href="<?= base_url(); ?>assets/img/favicon.png" />
    <link rel="stylesheet" href="<?= base_url() ?>assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="<?= base_url() ?>assets/css/bootstrap-responsive.min.css" />
    <link rel="stylesheet" href="<?= base_url() ?>assets/css/matrix-style.css" />
    <link rel="stylesheet" href="<?= base_url() ?>assets/css/matrix-media.css" />
    <link rel="stylesheet" href="<?= base_url() ?>assets/font-awesome/css/font-awesome.css" />
    <link rel="stylesheet" href="<?= base_url() ?>assets/css/bootstrap-responsive.min.css">
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.1/css/boxicons.min.css">
    <script type="text/javascript" src="<?= base_url(); ?>assets/js/funcoesGlobal.js"></script>
    <script type="text/javascript" src="<?= base_url(); ?>assets/js/csrf.js"></script>
</head>

<body>
    <style>
        #imgSenha {
            width: 18px;
            cursor: pointer;
        }

        .control-group.error .help-inline {
            display: flex;
        }

        .form-horizontal .control-group {
            border-bottom: none;
            margin-bottom: 0px;
        }

        .form-horizontal .controls {
            margin-left: 0 !important;
            width: 100%;
        }

        .form-horizontal .control-label {
            display: none !important;
        }

        .nopadding {
            padding: 0 10px !important;
            margin-right: 0;
        }

        .widget-title h5 {
            padding-bottom: 15px;
            text-align-last: center;
            font-size: 1.5em;
            font-weight: 500;
        }

        .control-group input[type="text"],
        .control-group input[type="password"],
        .control-group select {
            width: 100%;
            height: 38px;
            box-sizing: border-box;
            border-radius: 4px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .input-wrapper input {
            padding-right: 40px !important;
        }

        .input-wrapper .input-icon-btn {
            position: absolute;
            right: 10px;
            background: none;
            border: none;
            padding: 0;
            color: #666;
            cursor: pointer;
            outline: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .input-wrapper .input-icon-btn:hover {
            color: #333;
        }

        .widget-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            column-gap: 15px;
            row-gap: 4px;
            padding: 20px;
        }

        @media (max-width: 480px) {
            .row-fluid {
                display: block;
            }
            
            form {
                display: block !important;
            }

            .form-horizontal .control-label {
                margin-bottom: -6px;
            }

            .btn-xs {
                position: initial !important;
            }
            .controls {
                margin-left: 50%;
            }

            .btn {
                position: absolute; /* Reposiciona o botão na posição absoluta */
                width: auto; /* Define a largura automática do botão */
            }
        }

        @media (max-width: 767px) {
            .widget-content {
                display: block; /* Exibe os campos em bloco */
            }

            .control-group {
                margin-bottom: 15px; /* Espaçamento entre os campos */
            }

            .controls {
                margin-left: 0; /* Remove o deslocamento à esquerda */
            }

            .control-group input[type="text"],
            .control-group input[type="password"],
            .control-group select {
                width: 100%; /* Faz os inputs ocuparem toda a largura disponível */
            }

            .btn {
                position: static; /* Remove a posição absoluta do botão */
                width: 100%; /* Faz o botão ocupar a largura total do campo */
                margin-top: 10px; /* Adiciona espaçamento acima do botão */
            }

            .form-actions {
                display: flex;
                flex-direction: column;
                align-items: center;
            }

            .form-actions .span12 {
                display: flex;
                justify-content: center;
            }
        }
    </style>

    <div class="row-fluid" style="width: 100vw;height: 96%;display: grid;align-items: center;justify-content: center">
        <div class="widget-box">
            <div class="widget-title" style="margin-bottom: 15px;">
                <h5>Cadastre-se no Sistema</h5>
                <div style="text-align: center; color: #666; margin-top: -10px; padding-bottom: 10px;">
                    Com esse cadastro acompanhe seus pedidos, gerencie seus gastos e solicitações.<br>
                    <hr style="margin: 10px auto; width: 80%; border-top: 1px solid #e0e0e0;" />
                    <div style="display: flex; align-items: center; justify-content: center; color: #28a745; font-weight: 500; font-size: 14px; margin-top: 5px;">
                        <i class="fas fa-shield-alt" style="margin-right: 8px; font-size: 16px;"></i> Ambiente seguro
                    </div>
                </div>
            </div>
            <form action="<?= current_url() ?>" id="formCliente" method="post" class="form-horizontal">
                <div class="widget-content nopadding tab-content">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
                    <div class="control-group">
                        <label for="nomeCliente" class="control-label"><span class="required"></span></label>
                        <div class="controls">
                            <input id="nomeCliente" type="text" placeholder="Nome*" name="nomeCliente" value="<?= set_value('nomeCliente') ?>" />
                        </div>
                    </div>
                    
                    <div class="control-group">
                        <label for="documento" class="control-label"><span class="required"></span></label>
                        <div class="controls" style="position: relative;">
                            <div class="input-wrapper">
                                <input id="documento" class="cpfcnpj" type="text" placeholder="CPF/CNPJ" name="documento" value="<?= set_value('documento') ?>" />
                                <button id="buscar_info_cnpj" class="input-icon-btn" type="button"><i class="fas fa-search"></i></button>
                            </div>
                            <?php if (isset($custom_error) && $custom_error != '') {
                                echo '<div style="color: #dc3545; font-size: 12px; position: absolute; top: 100%; left: 0; margin-top: 2px; line-height: 1.2;">' . $custom_error . '</div>';
                            } ?>
                        </div>
                    </div>

                    <div class="control-group">
                        <label for="email" class="control-label"><span class="required"></span></label>
                        <div class="controls">
                            <input id="email" type="text" placeholder="Email*" name="email" value="<?= set_value('email') ?>" />
                        </div>
                    </div>

                    <div class="control-group">
                        <label for="senha" class="control-label"><span class="required"></span></label>
                        <div class="controls">
                            <div class="input-wrapper">
                                <input id="senha" type="password" placeholder="Senha*" name="senha" value="<?= set_value('senha') ?>" />
                                <img id="imgSenha" class="input-icon-btn" src="<?= base_url() ?>assets/img/eye.svg" alt="Mostrar Senha">
                            </div>
                        </div>
                    </div>

                    <div class="control-group">
                        <label for="celular" class="control-label"><span class="required"></span></label>
                        <div class="controls">
                            <input id="celular" type="text" placeholder="Celular*" name="celular" value="<?= set_value('celular') ?>" />
                        </div>
                    </div>
                    
                    <div class="control-group" class="control-label">
                        <label for="contato" class="control-label"></label>
                        <div class="controls">
                            <input id="contato" type="text" placeholder="Contato" name="contato" value="<?= set_value('contato') ?>" />
                        </div>
                    </div>

                    <div class="control-group" class="control-label">
                        <label for="cep" class="control-label"><span class="required"></span></label>
                        <div class="controls">
                            <input id="cep" type="text" placeholder="CEP" name="cep" value="<?= set_value('cep') ?>" />
                        </div>
                    </div>

                    <div class="control-group" class="control-label">
                        <label for="estado" class="control-label"><span class="required"></span></label>
                        <div class="controls">
                            <select id="estado" name="estado">
                                <option value="">Selecione Seu Estado...</option>
                            </select>
                        </div>
                    </div>

                    <div class="control-group" class="control-label">
                        <label for="rua" class="control-label"><span class="required"></span></label>
                        <div class="controls">
                            <input id="rua" type="text" placeholder="Rua*" name="rua" value="<?= set_value('rua') ?>" />
                        </div>
                    </div>

                    <div class="control-group">
                        <label for="numero" class="control-label"><span class="required"></span></label>
                        <div class="controls">
                            <input id="numero" type="text" placeholder="Número*" name="numero" value="<?= set_value('numero') ?>" />
                        </div>
                    </div>

                    <div class="control-group">
                        <label for="complemento" class="control-label"></label>
                        <div class="controls">
                            <input id="complemento" type="text" placeholder="Complemento" name="complemento" value="<?= set_value('complemento') ?>" />
                        </div>
                    </div>

                    <div class="control-group" class="control-label">
                        <label for="bairro" class="control-label"><span class="required"></span></label>
                        <div class="controls">
                            <input id="bairro" type="text" placeholder="Bairro*" name="bairro" value="<?= set_value('bairro') ?>" />
                        </div>
                    </div>

                    <div class="control-group" class="control-label">
                        <label for="cidade" class="control-label"><span class="required"></span></label>
                        <div class="controls">
                            <input id="cidade" type="text" placeholder="Cidade*" name="cidade" value="<?= set_value('cidade') ?>" />
                        </div>
                    </div>

                    <!-- Filler group to keep the 2-column grid balanced -->
                    <div class="control-group"></div>
                </div>



                <div class="form-actions" style="background-color:transparent;border:none;padding: 10px;margin-bottom: 0">
                    <div class="span12">
                        <p style="margin:0 0 10px; text-align:center; font-size:12px; color:#64748b; line-height:1.4;">Seus dados são utilizados exclusivamente para atendimento, garantias e acompanhamento de suas ordens de serviço e compras (LGPD).</p>
                        <div class="span6 offset3" style="display:flex;justify-content: center">
                            <button type="submit" class="button btn btn-success btn-large"><span class="button__icon"><i class='bx bx-user-plus'></i></span><span class="button__text2">Cadastrar</span></button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <script type="text/javascript" src="<?= base_url() ?>assets/js/jquery-1.12.4.min.js"></script>
    <script type="text/javascript" src="<?= base_url() ?>assets/js/jquery.mask.min.js"></script>
    <script type="text/javascript" src="<?= base_url() ?>assets/js/sweetalert2.all.min.js"></script>
    <script type="text/javascript" src="<?= base_url() ?>assets/js/funcoes.js"></script>
    <script type="text/javascript" src="<?= base_url() ?>assets/js/jquery.validate.js"></script>
    <script type="text/javascript" src="<?= base_url() ?>assets/js/bootstrap.min.js"></script>
    <script type="text/javascript">
        <?php if ($this->session->flashdata('error') != null) { ?>
            console.log('Erro');
            Swal.fire({
                position: 'center',
                icon: 'error',
                title: '<?= $this->session->flashdata('error') ?>',
                showConfirmButton: false,
                timer: 4000
            });
        <?php } ?>

        $(document).ready(function() {
            $.getJSON('<?= base_url() ?>assets/json/estados.json', function(data) {
                for (i in data.estados) {
                    $('#estado').append(new Option(data.estados[i].nome, data.estados[i].sigla));
                    var curState = '<?= set_value('estado'); ?>';
                    if (curState) {
                        $("#estado option[value=" + curState + "]").prop("selected", true);
                    }
                }
            });

            let container = document.querySelector('div');
            let input = document.querySelector('#senha');
            let icon = document.querySelector('#imgSenha');

            icon.addEventListener('click', function() {
                container.classList.toggle('visible');
                if (container.classList.contains('visible')) {
                    icon.src = '<?= base_url() ?>assets/img/eye-off.svg';
                    input.type = 'text';
                } else {
                    icon.src = '<?= base_url() ?>assets/img/eye.svg'
                    input.type = 'password';
                }
            });
            $('#formCliente').validate({
                rules: {
                    nomeCliente: {
                        required: true
                    },
                    email: {
                        required: true
                    },
                    senha: {
                        required: true
                    },
                    celular: {
                        required: true
                    },
                    rua: {
                        required: true
                    },
                    numero: {
                        required: true
                    },
                    bairro: {
                        required: true
                    },
                    cidade: {
                        required: true
                    },
                    estado: {
                        required: true
                    }
                },
                messages: {
                    nomeCliente: {
                        required: 'Campo Requerido.'
                    },
                    email: {
                        required: 'Campo Requerido.'
                    },
                    senha: {
                        required: 'Campo Requerido.'
                    },
                    celular: {
                        required: 'Campo Requerido.'
                    },
                    rua: {
                        required: 'Campo Requerido.'
                    },
                    numero: {
                        required: 'Campo Requerido.'
                    },
                    bairro: {
                        required: 'Campo Requerido.'
                    },
                    cidade: {
                        required: 'Campo Requerido.'
                    },
                    estado: {
                        required: 'Campo Requerido.'
                    }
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


    <!--Footer-part-->
    <div class="row-fluid">
        <div id="footer" class="span12" style="padding: 10px">
            <a class="pecolor" href="https://github.com/RamonSilva20/mapos" target="_blank">
                <?= date('Y') ?> &copy; Ramon Silva - <?= $this->config->item('app_name') ?> - Versão: <?= $this->config->item('app_version'); ?>
            </a>
        </div>
    </div>

</body>

</html>
