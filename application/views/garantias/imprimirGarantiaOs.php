<!DOCTYPE html>
<html lang="pt-br">

<head>
    <title>Map OS</title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/matrix-style.css" />
    <link href="<?php echo base_url(); ?>assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
    <link href="<?= base_url('assets/css/custom.css'); ?>" rel="stylesheet">
    <link href='http://fonts.googleapis.com/css?family=Open+Sans:400,700,800' rel='stylesheet' type='text/css'>
    <style>
        body {
            width: 100%;
            height: auto;
            margin: 0;
            padding: 0;
            background-color: #FAFAFA;
        }

        * {
            box-sizing: border-box;
            -moz-box-sizing: border-box;
        }

        .page {
            width: 210mm;
            min-height: 297mm;
            height: auto;
            padding: 8mm 10mm;
            margin: 5mm auto;
            border: 1px #D3D3D3 solid;
            border-radius: 5px;
            background: white;
            box-shadow: 0 0 5px rgba(0, 0, 0, 0.1);
        }

        .subpage {
            padding: 0;
            border: 0;
            height: auto;
            outline: none;
        }

        .garantia-texto {
            width: 100%;
            word-wrap: break-word;
            overflow-wrap: break-word;
            white-space: normal;
            text-align: justify;
            line-height: 1.5;
        }

        .garantia-texto p,
        .garantia-texto div,
        .garantia-texto span,
        .garantia-texto li {
            max-width: 100%;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        @page {
            size: A4;
            margin: 10mm;
        }

        @media print {

            html,
            body {
                width: 100%;
                height: auto;
                background: white;
            }

            .page {
                margin: 0;
                padding: 0;
                border: none;
                border-radius: 0;
                width: 100%;
                min-height: auto;
                height: auto;
                box-shadow: none;
                background: transparent;
                page-break-after: auto;
            }

            .subpage {
                padding: 0;
                height: auto;
                outline: none;
            }
        }
    </style>
</head>

<body>

    <div class="container-fluid page" id="viaCliente">
        <div class="subpage">
            <div class="row-fluid">
                <div class="span12">
                    <div class="invoice-content">
                        <div class="invoice-head" style="margin-bottom: 0">

                            <table class="table table-condensed">
                                <tbody>
                                    <?php if ($emitente == null) { ?>
                                        <tr>
                                            <td colspan="3" class="alert">Você precisa configurar os dados do emitente. >>><a href="<?php echo base_url(); ?>index.php/mapos/emitente">Configurar</a>
                                                <<<</td> </tr> <?php
                                    } else { ?> <tr>
                                            <td style="width: 25%"><img src=" <?php echo $emitente->url_logo; ?> "></td>
                                            <td> <span style="font-size: 20px; ">
                                                    <?php echo $emitente->nome; ?></span> <br />
                                                <span>
                                                    <?php echo $emitente->cnpj; ?> <br />
                                                    <?php echo $emitente->rua . ', nº:' . $emitente->numero . ', ' . $emitente->bairro . ' - ' . $emitente->cidade . ' - ' . $emitente->uf; ?> </span> </br> <span> E-mail:
                                                    <?php echo $emitente->email . ' - Fone: ' . $emitente->telefone; ?>
                                                </span>
                                            </td>
                                            <td style="width: 20%; text-align: center">
                                                <br />
                                                <span>Garantia OS: <?= $osGarantia->idOs ? $osGarantia->idOs : ""?>
                                                </span>
                                                <br />
                                                <span>Emissão:
                                                    <?= $osGarantia->osDataFinal ? date('d/m/Y', strtotime($osGarantia->osDataFinal)) : "" ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php
                                    } ?>
                                </tbody>
                            </table>
                            <div style="border-top: 1px solid #ddd; padding: 8px 0; margin-bottom: 8px;">
                                <h5 class="text-center" style="margin: 4px 0;">Termo de Garantia</h5>
                            </div>
                            <div class="garantia-texto" style="margin-bottom: 20px;">
                                <?php echo htmlspecialchars_decode($osGarantia->textoGarantia) ?>
                            </div>
                            <table class="table table-bordered table-condensed">
                                <tbody>
                                    <tr>
                                        <td>Data
                                            <hr>
                                        </td>
                                        <td>Assinatura do Cliente
                                            <hr>
                                            
                                        </td>
                                        <td>Assinatura do Técnico Responsável
                                            <hr>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>


                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="<?php echo base_url(); ?>assets/js/bootstrap.min.js"></script>
    <script src="<?php echo base_url(); ?>assets/js/matrix.js"></script>
    <script>
        window.print();
    </script>
</body>

</html>
