<link rel="stylesheet" href="<?= base_url() ?>assets/css/table-custom.css">
<style>
  select {
    width: 70px;
  }
</style>
<div class="new122">
    <div class="widget-title" style="margin: -20px 0 0">
        <span class="icon">
            <i class="fas fa-wrench"></i>
        </span>
        <h5>Serviços</h5>
    </div>
    <div class="span12" style="margin-left: 0">
        <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aServico')) : ?>
            <div class="span3 flexxn" style="display: flex;">
                <a href="<?= base_url() ?>index.php/servicos/adicionar" class="button btn btn-mini btn-success" style="max-width: 160px">
                    <span class="button__icon"><i class='bx bx-plus-circle'></i></span><span class="button__text2"> Serviços</span>
                </a>
            </div>
        <?php endif; ?>
        <form class="span9" method="get" action="<?= base_url() ?>index.php/servicos" style="display: flex; justify-content: flex-end;">
            <div class="span3">
                <input type="text" name="pesquisa" id="pesquisa" placeholder="Buscar por Nome ou Descrição..." class="span12" value="<?=$this->input->get('pesquisa')?>">
            </div>
            <div class="span1">
                <button class="button btn btn-mini btn-warning" style="min-width: 30px">
                    <span class="button__icon"><i class='bx bx-search-alt'></i></span></button>
            </div>
        </form>
    </div>
    <div class="widget-box">
        <h5 style="padding: 3px 0"></h5>
        <div class="widget-content nopadding tab-content">
            <div class="table-responsive">
            <table class="table table-bordered table-custom">
                <thead>
                    <tr>
                        <th>Cod.</th>
                        <th class="col-nome">Nome</th>
                        <th>Preço</th>
                        <th>Descrição</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody id="tabela-corpo">
                    <?php
                        if (!$results) {
                            echo '<tr>
                                    <td colspan="5">Nenhum Serviço Cadastrado</td>
                                </tr>';
                        }
                        foreach ($results as $r) {
                            echo '<tr>';
                            echo '<td>' . $r->idServicos . '</td>';
                            echo '<td class="col-nome">' . $r->nome . '</td>';
                            echo '<td>' . number_format($r->preco, 2, ',', '.') . '</td>';
                            echo '<td>' . $r->descricao . '</td>';
                            echo '<td>';
                            if ($this->permission->checkPermission($this->session->userdata('permissao'), 'eServico')) {
                                echo '<a style="margin-right: 1%" href="' . base_url() . 'index.php/servicos/editar/' . $r->idServicos . '" class="btn-nwe3" title="Editar Serviço"><i class="bx bx-edit bx-xs"></i></a>';
                            }
                            if ($this->permission->checkPermission($this->session->userdata('permissao'), 'dServico')) {
                                echo '<a href="#modal-excluir" role="button" data-toggle="modal" servico="' . $r->idServicos . '" class="btn-nwe4" title="Excluir Serviço"><i class="bx bx-trash-alt bx-xs"></i></a>  ';
                            }
                            echo '</td>';
                            echo '</tr>';
                        } ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>
<?php echo $this->pagination->create_links(); ?>

<!-- Modal -->
<div id="modal-excluir" class="modal hide fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <form action="<?php echo base_url() ?>index.php/servicos/excluir" method="post">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            <h5 id="myModalLabel">Excluir Serviço</h5>
        </div>
        <div class="modal-body">
            <input type="hidden" id="idServico" name="id" value="" />
            <h5 style="text-align: center">Deseja realmente excluir este serviço?</h5>
        </div>
        <div class="modal-footer" style="display:flex;justify-content: center">
          <button class="button btn btn-warning" data-dismiss="modal" aria-hidden="true"><span class="button__icon"><i class="bx bx-x"></i></span><span class="button__text2">Cancelar</span></button>
          <button class="button btn btn-danger"><span class="button__icon"><i class='bx bx-trash'></i></span> <span class="button__text2">Excluir</span></button>
        </div>
    </form>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $(document).on('click', 'a', function(event) {
            var servico = $(this).attr('servico');
            $('#idServico').val(servico);
        });

        function escapeHtml(text) {
            return String(text === undefined || text === null ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        // Busca inteligente em tempo real
        var debounceTimer;
        var servSearchXhr = null;
        var servSearchSeq = 0;

        function executarBuscaServicos(q) {
            if (servSearchXhr && servSearchXhr.readyState !== 4) {
                servSearchXhr.abort();
            }
            var mySeq = ++servSearchSeq;
            servSearchXhr = $.ajax({
                url: '<?= site_url('servicos/pesquisar') ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 15000,
                data: { q: q, _: Date.now() }
            }).done(function(data) {
                servSearchXhr = null;
                if (mySeq !== servSearchSeq) return;
                var tbody = $('#tabela-corpo');
                tbody.empty();
                var itens = (data && Array.isArray(data.result)) ? data.result : [];
                if (itens.length === 0) {
                    tbody.append('<tr><td colspan="5">Nenhum resultado encontrado</td></tr>');
                    return;
                }
                $.each(itens, function(i, r) {
                    var acoes = '';
                    <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'eServico')) : ?>
                    acoes += '<a style="margin-right: 1%" href="<?= site_url('servicos/editar/') ?>' + encodeURIComponent(r.id) + '" class="btn-nwe3" title="Editar Serviço"><i class="bx bx-edit bx-xs"></i></a>';
                    <?php endif; ?>
                    <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'dServico')) : ?>
                    acoes += '<a href="#modal-excluir" role="button" data-toggle="modal" servico="' + escapeHtml(r.id) + '" class="btn-nwe4" title="Excluir Serviço"><i class="bx bx-trash-alt bx-xs"></i></a>  ';
                    <?php endif; ?>

                    var row = '<tr>' +
                        '<td>' + escapeHtml(r.id) + '</td>' +
                        '<td class="col-nome">' + escapeHtml(r.nome) + '</td>' +
                        '<td>' + escapeHtml(r.preco) + '</td>' +
                        '<td>' + escapeHtml(r.descricao || '') + '</td>' +
                        '<td>' + acoes + '</td></tr>';
                    tbody.append(row);
                });
                if (window.MaposDotsMenu) {
                    window.MaposDotsMenu.enhance(tbody[0]);
                }
            }).fail(function(xhr, status) {
                if (servSearchXhr === xhr) servSearchXhr = null;
                if (status === 'abort' || (xhr && xhr.status === 401)) return;
                if (mySeq !== servSearchSeq) return;
                if (window.showMaposToast) {
                    window.showMaposToast('Falha ao pesquisar serviços. Tente novamente.', 'error', 2600);
                }
            });
        }

        $('#pesquisa').on('input search', function() {
            clearTimeout(debounceTimer);
            var q = $(this).val().trim();
            if (q.length > 0 && q.length < 2 && !/^\d+$/.test(q)) {
                return;
            }
            debounceTimer = setTimeout(function() {
                executarBuscaServicos(q);
            }, 300);
        });

        $(window).on('pageshow', function(e) {
            if (e.originalEvent && e.originalEvent.persisted) {
                clearTimeout(debounceTimer);
                if (servSearchXhr && servSearchXhr.readyState !== 4) {
                    servSearchXhr.abort();
                }
                servSearchXhr = null;
            }
        });
    });
</script>
