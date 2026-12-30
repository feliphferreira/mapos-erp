<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

if (! function_exists('render_produto_dots_menu')) {
    /**
     * Renderiza o menu unificado de ações ([⋮]) compartilhado entre Produtos e Pedido de Compra.
     */
    function render_produto_dots_menu(array $prod, array $perms, $context = 'produtos')
    {
        $id = (int) ($prod['id'] ?? 0);
        $estoque = (int) ($prod['estoque'] ?? 0);
        $estoqueMin = (int) ($prod['estoqueMinimo'] ?? 0);
        $ctrlEst = ! isset($prod['controla_estoque']) || (int) $prod['controla_estoque'] === 1;
        $isAtivo = ! isset($prod['ativo']) || (int) $prod['ativo'] === 1;
        $arqStatus = ! empty($prod['pc_arquivado']) ? 1 : 0;
        $arqTipo = htmlspecialchars((string) ($prod['pc_arquivado_tipo'] ?? 'permanente'), ENT_QUOTES, 'UTF-8');
        $arqDias = max(1, (int) ($prod['pc_arquivado_dias'] ?? 7));
        $descEsc = htmlspecialchars((string) ($prod['descricao'] ?? ''), ENT_QUOTES, 'UTF-8');

        $isPC = ($context === 'pedido_compra');
        $retParam = $isPC ? '?return_to=pedido_compra' : '';
        $histRetParam = $isPC ? '&return_to=pedido_compra' : '';

        $html = '<div class="prod-dots-menu">';

        if (! empty($perms['vProduto'])) {
            $html .= '<a href="' . site_url('produtos/visualizar/' . $id) . $retParam . '" class="btn-nwe prod-dots-item" title="Visualizar Produto">'
                . '<i class="bx bx-show bx-xs"></i><span class="prod-dots-label">Visualizar</span></a>';
            $html .= '<a href="' . site_url('produtos/visualizar/' . $id) . '?tab=historico' . $histRetParam . '" class="btn-nwe2 prod-dots-item" title="Histórico do Estoque">'
                . '<i class="bx bx-history bx-xs"></i><span class="prod-dots-label">Histórico do Estoque</span></a>';
        }

        if (! empty($perms['eProduto'])) {
            $html .= '<a href="' . site_url('produtos/editar/' . $id) . $retParam . '" class="btn-nwe3 prod-dots-item" title="Editar Produto">'
                . '<i class="bx bx-edit bx-xs"></i><span class="prod-dots-label">Editar</span></a>';

            if (! $isPC) {
                if (! empty($perms['aProduto'])) {
                    $html .= '<a href="javascript:void(0);" class="prod-dots-item btn-prod-copiar"'
                        . ' data-produto="' . $id . '" data-nome="' . $descEsc . '" title="Copiar Produto">'
                        . '<i class="bx bx-copy bx-xs"></i><span class="prod-dots-label">Copiar</span></a>';
                } else {
                    $html .= '<button type="button" class="prod-dots-item btn-prod-copiar is-disabled-action" disabled aria-disabled="true" title="Sem permissão para adicionar produtos">'
                        . '<i class="bx bx-copy bx-xs"></i><span class="prod-dots-label">Copiar</span></button>';
                }
            }

            if ($ctrlEst) {
                $html .= '<a href="#atualizar-estoque" role="button" data-toggle="modal"'
                    . ' produto="' . $id . '" estoque="' . $estoque . '" data-min="' . $estoqueMin . '" data-nome="' . $descEsc . '"'
                    . ' class="btn-nwe5 prod-dots-item" title="Atualizar Estoque">'
                    . '<i class="bx bx-transfer-alt bx-xs"></i><span class="prod-dots-label">Atualizar Estoque</span></a>';
            } else {
                $html .= '<a href="javascript:void(0);" class="btn-nwe5 prod-dots-item btn-estoque-disabled" title="Sempre em Estoque (Não Contado)">'
                    . '<i class="bx bx-transfer-alt bx-xs"></i><span class="prod-dots-label">Sempre em Estoque</span></a>';
            }

            if ($isAtivo) {
                $html .= '<a href="javascript:void(0);" class="prod-dots-item btn-prod-toggle-ativo btn-prod-inativar"'
                    . ' data-produto="' . $id . '" data-ativo="1" data-nome="' . $descEsc . '" title="Inativar Produto">'
                    . '<i class="bx bx-block bx-xs"></i><span class="prod-dots-label">Inativar</span></a>';
            } else {
                $html .= '<a href="javascript:void(0);" class="prod-dots-item btn-prod-toggle-ativo btn-prod-ativar"'
                    . ' data-produto="' . $id . '" data-ativo="0" data-nome="' . $descEsc . '" title="Ativar Produto">'
                    . '<i class="bx bx-check-circle bx-xs"></i><span class="prod-dots-label">Ativar</span></a>';
            }
        }

        if ($isPC && ! empty($perms['vProduto'])) {
            $precoCompraAttr = number_format((float) ($prod['precoCompra'] ?? 0), 2, '.', '');
            $precoVendaAttr = number_format((float) ($prod['precoVenda'] ?? 0), 2, '.', '');
            $temVarAttr = ! empty($prod['tem_variacoes']) ? 1 : 0;
            $html .= '<a href="javascript:void(0);" class="prod-dots-item btn-pc-marcar-comprado"'
                . ' data-produto="' . $id . '"'
                . ' data-estoque="' . $estoque . '"'
                . ' data-preco-compra="' . $precoCompraAttr . '"'
                . ' data-preco-venda="' . $precoVendaAttr . '"'
                . ' data-tem-variacoes="' . $temVarAttr . '"'
                . ' data-nome="' . $descEsc . '" title="Marcar Peça como Comprada (Enviar para Conferência)">'
                . '<i class="bx bx-cart-alt bx-xs"></i><span class="prod-dots-label">Peça Comprada</span></a>';

            if ($arqStatus === 1) {
                $html .= '<a href="javascript:void(0);" class="prod-dots-item btn-pc-desarquivar-item"'
                    . ' data-produto="' . $id . '" data-nome="' . $descEsc . '" title="Desarquivar no Pedido de Compra">'
                    . '<i class="bx bx-archive-out bx-xs"></i><span class="prod-dots-label">Desarquivar</span></a>';
                $html .= '<a href="javascript:void(0);" class="prod-dots-item btn-pc-arquivar-item"'
                    . ' data-produto="' . $id . '" data-estoque="' . $estoque . '" data-nome="' . $descEsc . '"'
                    . ' data-arq-status="1" data-arq-tipo="' . $arqTipo . '" data-arq-dias="' . $arqDias . '" title="Alterar Regra de Arquivamento">'
                    . '<i class="bx bx-time-five bx-xs"></i><span class="prod-dots-label">Regra de Arquivo</span></a>';
            } else {
                $html .= '<a href="javascript:void(0);" class="prod-dots-item btn-pc-arquivar-item"'
                    . ' data-produto="' . $id . '" data-estoque="' . $estoque . '" data-nome="' . $descEsc . '"'
                    . ' data-arq-status="0" data-arq-tipo="permanente" data-arq-dias="7" title="Arquivar no Pedido de Compra">'
                    . '<i class="bx bx-archive-in bx-xs"></i><span class="prod-dots-label">Arquivar</span></a>';
            }
        }

        if (! empty($perms['dProduto'])) {
            $html .= '<a href="#modal-excluir" role="button" data-toggle="modal"'
                . ' produto="' . $id . '" data-nome="' . $descEsc . '"'
                . ' class="btn-nwe4 prod-dots-item" title="Excluir Produto">'
                . '<i class="bx bx-trash-alt bx-xs"></i><span class="prod-dots-label">Excluir</span></a>';
        }

        $html .= '</div>';

        return $html;
    }
}
