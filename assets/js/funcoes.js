(function (window, $) {
    'use strict';

    function capitalLetter(str) {
        if (!str || typeof str !== 'string') {
            return '';
        }
        return str
            .trim()
            .toLocaleLowerCase()
            .split(/\s+/)
            .map(function (w) {
                return w ? w.charAt(0).toUpperCase() + w.slice(1) : '';
            })
            .join(' ');
    }

    function limparCnpjAlnum(valor) {
        return String(valor || '')
            .toUpperCase()
            .replace(/[^0-9A-Z]/g, '');
    }

    /**
     * Valida CNPJ numérico tradicional ou novo padrão alfanumérico (12 alfanuméricos + 2 DVs).
     */
    function validarCNPJ(cnpjRaw) {
        var cnpj = limparCnpjAlnum(cnpjRaw);
        if (!cnpj || cnpj.length !== 14) {
            return false;
        }
        if (!/^[0-9A-Z]{12}[0-9]{2}$/.test(cnpj)) {
            return false;
        }
        if (/^([0-9A-Z])\1{13}$/.test(cnpj)) {
            return false;
        }

        var soma = 0;
        var pos = 5;
        for (var i = 0; i < 12; i++) {
            soma += (cnpj.charCodeAt(i) - 48) * pos--;
            if (pos < 2) {
                pos = 9;
            }
        }
        var dv1 = soma % 11 < 2 ? 0 : 11 - (soma % 11);
        if (dv1 !== parseInt(cnpj.charAt(12), 10)) {
            return false;
        }

        soma = 0;
        pos = 6;
        for (var j = 0; j < 13; j++) {
            soma += (cnpj.charCodeAt(j) - 48) * pos--;
            if (pos < 2) {
                pos = 9;
            }
        }
        var dv2 = soma % 11 < 2 ? 0 : 11 - (soma % 11);
        return dv2 === parseInt(cnpj.charAt(13), 10);
    }

    function fetchJsonTimeout(url, timeoutMs) {
        var ms = timeoutMs || 8000;
        if (typeof window.fetch !== 'function') {
            return Promise.reject(new Error('Navegador sem suporte a fetch.'));
        }
        var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        var timer = controller ? setTimeout(function () { controller.abort(); }, ms) : null;

        return fetch(url, {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            signal: controller ? controller.signal : undefined,
        }).then(function (resp) {
            if (timer) clearTimeout(timer);
            return resp.json().catch(function () {
                return {};
            }).then(function (json) {
                return { status: resp.status, ok: resp.ok, data: json };
            });
        }).catch(function (err) {
            if (timer) clearTimeout(timer);
            throw err;
        });
    }

    function formatarCep(cep) {
        var digits = String(cep || '').replace(/\D/g, '');
        if (digits.length === 8) {
            return digits.slice(0, 5) + '-' + digits.slice(5);
        }
        return digits;
    }

    function normalizarBrasilApi(d) {
        var fone = d.ddd_telefone_1 || d.ddd_telefone_2 || '';
        return {
            nome: capitalLetter(d.razao_social || d.nome_fantasia || ''),
            email: (d.email || '').toLowerCase(),
            telefone: String(fone).replace(/\D/g, ''),
            cep: formatarCep(d.cep),
            rua: capitalLetter(d.logradouro || ''),
            numero: d.numero || '',
            complemento: d.complemento ? capitalLetter(d.complemento) : '',
            bairro: capitalLetter(d.bairro || ''),
            cidade: capitalLetter(d.municipio || ''),
            estado: (d.uf || '').toUpperCase(),
        };
    }

    function normalizarCnpjWs(d) {
        var est = d.estabelecimento || {};
        var fone = (est.ddd1 && est.telefone1) ? (est.ddd1 + est.telefone1) : '';
        return {
            nome: capitalLetter(d.razao_social || est.nome_fantasia || ''),
            email: (est.email || '').toLowerCase(),
            telefone: String(fone).replace(/\D/g, ''),
            cep: formatarCep(est.cep),
            rua: capitalLetter(((est.tipo_logradouro || '') + ' ' + (est.logradouro || '')).trim()),
            numero: est.numero || '',
            complemento: est.complemento ? capitalLetter(est.complemento) : '',
            bairro: capitalLetter(est.bairro || ''),
            cidade: capitalLetter((est.cidade && est.cidade.nome) || ''),
            estado: ((est.estado && est.estado.sigla) || '').toUpperCase(),
        };
    }

    /**
     * Consulta CNPJ em cascata: BrasilAPI -> Minha Receita -> CNPJ.ws (timeout 8s).
     */
    function buscarCnpjComFallback(cnpjRaw) {
        var cnpj = limparCnpjAlnum(cnpjRaw);
        if (!validarCNPJ(cnpj)) {
            return Promise.reject({ notFound: false, message: 'CNPJ inválido!' });
        }

        var provedores = [
            {
                nome: 'BrasilAPI',
                url: 'https://brasilapi.com.br/api/cnpj/v1/' + encodeURIComponent(cnpj),
                map: normalizarBrasilApi,
            },
            {
                nome: 'Minha Receita',
                url: 'https://minhareceita.org/' + encodeURIComponent(cnpj),
                map: normalizarBrasilApi,
            },
            {
                nome: 'CNPJ.ws',
                url: 'https://publica.cnpj.ws/cnpj/' + encodeURIComponent(cnpj),
                map: normalizarCnpjWs,
            },
        ];

        function tentar(idx) {
            if (idx >= provedores.length) {
                return Promise.reject({
                    notFound: false,
                    message: 'Não foi possível consultar o CNPJ nos provedores disponíveis.',
                });
            }
            var prov = provedores[idx];
            return fetchJsonTimeout(prov.url, 8000).then(function (res) {
                if (res.ok && res.data && !res.data.erro) {
                    return prov.map(res.data);
                }
                if (res.status === 400 || res.status === 404) {
                    return Promise.reject({ notFound: true, message: 'CNPJ não encontrado ou inválido.' });
                }
                return tentar(idx + 1);
            }).catch(function (err) {
                if (err && err.notFound) {
                    return Promise.reject(err);
                }
                return tentar(idx + 1);
            });
        }

        return tentar(0);
    }

    /**
     * Consulta CEP com fallback: ViaCEP -> BrasilAPI CEP (timeout 8s).
     */
    function buscarCepComFallback(cepRaw) {
        var cep = String(cepRaw || '').replace(/\D/g, '');
        if (!/^[0-9]{8}$/.test(cep)) {
            return Promise.reject({ notFound: false, message: 'Formato de CEP inválido.' });
        }

        return fetchJsonTimeout('https://viacep.com.br/ws/' + cep + '/json/', 8000)
            .then(function (res) {
                if (res.ok && res.data && !res.data.erro) {
                    return {
                        rua: res.data.logradouro || '',
                        bairro: res.data.bairro || '',
                        cidade: res.data.localidade || '',
                        estado: (res.data.uf || '').toUpperCase(),
                    };
                }
                if (res.data && res.data.erro === true) {
                    return Promise.reject({ notFound: true, message: 'CEP não encontrado.' });
                }
                throw new Error('ViaCEP indisponível');
            })
            .catch(function (err) {
                if (err && err.notFound) {
                    return Promise.reject(err);
                }
                return fetchJsonTimeout('https://brasilapi.com.br/api/cep/v1/' + cep, 8000)
                    .then(function (res) {
                        if (res.ok && res.data && !res.data.errors) {
                            return {
                                rua: res.data.street || '',
                                bairro: res.data.neighborhood || '',
                                cidade: res.data.city || '',
                                estado: (res.data.state || '').toUpperCase(),
                            };
                        }
                        if (res.status === 404) {
                            return Promise.reject({ notFound: true, message: 'CEP não encontrado.' });
                        }
                        return Promise.reject({ notFound: false, message: 'CEP não encontrado.' });
                    });
            });
    }

    function avisarUsuario(titulo, texto, tipo) {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                type: tipo || 'warning',
                icon: tipo || 'warning',
                title: titulo || 'Atenção',
                text: texto || '',
            });
        } else if (typeof window.swal === 'function') {
            window.swal(titulo || 'Atenção', texto || '', tipo || 'warning');
        } else if (typeof window.showMaposToast === 'function') {
            window.showMaposToast(texto || titulo, tipo || 'warning', 3000);
        } else {
            window.alert(texto || titulo);
        }
    }

    window.maposValidarCNPJ = validarCNPJ;
    window.maposBuscarCnpj = buscarCnpjComFallback;
    window.maposBuscarCep = buscarCepComFallback;

    function formatarDocumentoDinamico(val) {
        var clean = limparCnpjAlnum(val).slice(0, 14);
        if (!clean) {
            return '';
        }
        var temLetra = /[A-Z]/.test(clean);
        if (!temLetra && clean.length <= 11) {
            var p1 = clean.slice(0, 3);
            var p2 = clean.slice(3, 6);
            var p3 = clean.slice(6, 9);
            var p4 = clean.slice(9, 11);
            var cpfFmt = p1;
            if (p2) cpfFmt += '.' + p2;
            if (p3) cpfFmt += '.' + p3;
            if (p4) cpfFmt += '-' + p4;
            return cpfFmt;
        }
        var c1 = clean.slice(0, 2);
        var c2 = clean.slice(2, 5);
        var c3 = clean.slice(5, 8);
        var c4 = clean.slice(8, 12);
        var c5 = clean.slice(12, 14);
        var cnpjFmt = c1;
        if (c2) cnpjFmt += '.' + c2;
        if (c3) cnpjFmt += '.' + c3;
        if (c4) cnpjFmt += '/' + c4;
        if (c5) cnpjFmt += '-' + c5;
        return cnpjFmt;
    }

    function aplicarMascaraDocumento($els) {
        if (!$els || !$els.length) {
            return;
        }
        $els.attr('maxlength', '18');
        $els.each(function () {
            if (this.value) {
                this.value = formatarDocumentoDinamico(this.value);
            }
        });
        $els.off('.maposdoc').on('input.maposdoc paste.maposdoc blur.maposdoc', function (e) {
            var el = this;
            var aplicar = function () {
                var formatted = formatarDocumentoDinamico(el.value);
                if (el.value !== formatted) {
                    el.value = formatted;
                }
            };
            if (e.type === 'paste') {
                setTimeout(aplicar, 0);
            } else {
                aplicar();
            }
        });
    }

    $(function () {
        if ($.fn && typeof $.fn.mask === 'function') {
            $('#cep').mask('00000-000');
            $('#cpfUser').mask('000.000.000-00', { reverse: true });

            var foneDinamico = function (val) {
                return val.replace(/\D/g, '').length > 10 ? '(00) 00000-0000' : '(00) 0000-00009';
            };
            var foneOpts = {
                onKeyPress: function (val, e, field, options) {
                    field.mask(foneDinamico.apply({}, arguments), options);
                },
            };
            $('#telefone').mask(foneDinamico, foneOpts);
            $('#celular').mask(foneDinamico, foneOpts);
            $('#telefone').on('paste', function (e) {
                e.preventDefault();
                var clipboardCurrentData = (e.originalEvent || e).clipboardData.getData('text/plain');
                $('#telefone').val(clipboardCurrentData).trigger('input');
            });
        }

        aplicarMascaraDocumento($('.cpfcnpj, .cnpjEmitente, #cr_documento'));

        if ($('.cpfcnpjmine').val()) {
            $('.cpfcnpjmine').prop('readonly', true);
        }
        if ($('.cpfUser').val() && $('.cpfUser').val().length == '14') {
            $('.cpfUser').prop('readonly', true);
        }
    });

    $(document).ready(function () {
        if ($("[name='idClientes']").val()) {
            $('#nomeCliente').focus();
        } else if ($('#documento').length) {
            $('#documento').focus();
        }

        function preencherCampoExplicito($el, valor) {
            if (!$el || !$el.length) return;
            $el.prop('readonly', false).removeAttr('readonly').attr('data-user-edited', '1').val(valor).trigger('change');
        }

        function obterSnapshotCampos(seletores) {
            var snap = {};
            seletores.forEach(function (sel) {
                var $el = $(sel);
                if ($el.length) {
                    snap[sel] = $el.val();
                }
            });
            return snap;
        }

        function restaurarSnapshotCampos(snap) {
            Object.keys(snap).forEach(function (sel) {
                var $el = $(sel);
                if ($el.length) {
                    $el.val(snap[sel]);
                }
            });
        }

        $('#buscar_info_cnpj').on('click', function () {
            var ndocumento = limparCnpjAlnum($('#documento').val());
            if (!validarCNPJ(ndocumento)) {
                avisarUsuario('Atenção', 'CNPJ inválido!', 'warning');
                return;
            }

            var camposCnpj = ['#nomeCliente', '#nomeEmitente', '#email', '#cep', '#rua', '#numero', '#bairro', '#cidade', '#estado', '#complemento', '#telefone'];
            var snapAnterior = obterSnapshotCampos(camposCnpj);

            camposCnpj.forEach(function (sel) {
                var $el = $(sel);
                if ($el.length && !$el.is('select')) {
                    $el.prop('readonly', false).removeAttr('readonly').val('...');
                }
            });

            buscarCnpjComFallback(ndocumento)
                .then(function (dados) {
                    restaurarSnapshotCampos(snapAnterior);
                    if (dados.nome) {
                        preencherCampoExplicito($('#nomeCliente'), dados.nome);
                        preencherCampoExplicito($('#nomeEmitente'), dados.nome);
                    }
                    if (dados.cep) preencherCampoExplicito($('#cep'), dados.cep);
                    if (dados.email) preencherCampoExplicito($('#email'), dados.email);
                    if (dados.telefone) preencherCampoExplicito($('#telefone'), dados.telefone);
                    if (dados.rua) preencherCampoExplicito($('#rua'), dados.rua);
                    if (dados.numero) preencherCampoExplicito($('#numero'), dados.numero);
                    if (dados.bairro) preencherCampoExplicito($('#bairro'), dados.bairro);
                    if (dados.cidade) preencherCampoExplicito($('#cidade'), dados.cidade);
                    if (dados.estado) preencherCampoExplicito($('#estado'), dados.estado);
                    if (dados.complemento) preencherCampoExplicito($('#complemento'), dados.complemento);

                    if ($('#nomeCliente').length) {
                        $('#nomeCliente').focus();
                    } else if ($('#nomeEmitente').length) {
                        $('#nomeEmitente').focus();
                    }
                })
                .catch(function (err) {
                    restaurarSnapshotCampos(snapAnterior);
                    avisarUsuario('Atenção', (err && err.message) ? err.message : 'CNPJ não encontrado.', 'warning');
                });
        });

        var ultimoCepConsultado = $('#cep').length ? String($('#cep').val() || '').replace(/\D/g, '') : '';

        function consultarCepAtual(forcarBusca) {
            var cep = String($('#cep').val() || '').replace(/\D/g, '');
            if (cep === '') {
                ultimoCepConsultado = '';
                if (forcarBusca) {
                    avisarUsuario('Atenção', 'Informe o CEP para consultar.', 'warning');
                }
                return;
            }
            if (!/^[0-9]{8}$/.test(cep)) {
                avisarUsuario('Atenção', 'Formato de CEP inválido.', 'error');
                return;
            }
            if (!forcarBusca && cep === ultimoCepConsultado && ($('#rua').val() || $('#cidade').val())) {
                return;
            }

            var camposCep = ['#rua', '#bairro', '#cidade', '#estado'];
            var snapCep = obterSnapshotCampos(camposCep);
            $('#rua, #bairro, #cidade').prop('readonly', false).removeAttr('readonly').val('...');

            // Atualiza endereço preservando número e complemento já preenchidos pelo usuário
            buscarCepComFallback(cep)
                .then(function (dados) {
                    ultimoCepConsultado = cep;
                    restaurarSnapshotCampos(snapCep);
                    if (dados.rua) preencherCampoExplicito($('#rua'), dados.rua);
                    if (dados.bairro) preencherCampoExplicito($('#bairro'), dados.bairro);
                    if (dados.cidade) preencherCampoExplicito($('#cidade'), dados.cidade);
                    if (dados.estado) preencherCampoExplicito($('#estado'), dados.estado);
                })
                .catch(function (err) {
                    restaurarSnapshotCampos(snapCep);
                    avisarUsuario('Atenção', (err && err.message) ? err.message : 'CEP não encontrado.', 'warning');
                });
        }

        $('#cep').on('blur', function () {
            consultarCepAtual(false);
        });
        $('#buscar_info_cep').on('click', function () {
            consultarCepAtual(true);
        });
    });
})(window, window.jQuery);
