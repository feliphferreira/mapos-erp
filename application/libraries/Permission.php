<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Permission Class
 *
 * Biblioteca para controle granular de permissões por perfil.
 */
class Permission
{
    private $permissionsById = [];

    private $userOverridesById = [];

    private $hasCustomCol = null;

    private $table = 'permissoes';

    private $pk = 'idPermissao';

    private $select = 'permissoes';

    private $CI;

    /**
     * Retrocompatibilidade para perfis salvos antes da criação das chaves granulares.
     * Aplicada somente quando a chave ainda NÃO existe no registro gravado.
     */
    private const LEGACY_FALLBACKS = [
        'vPdv' => ['vVenda'],
        'vPedidoCompra' => ['vProduto'],
        'vVitrine' => ['vProduto', 'vServico', 'cSistema'],
        'vAgenda' => ['vOs'],
        'vPosServico' => ['vOs'],
        'vChecklist' => ['vOs'],
        'vVendedores' => ['vVenda', 'cUsuario'],
        'cancelarOs' => ['eOs'],
        'cancelarVenda' => ['eVenda'],
        'faturarOs' => ['eOs'],
        'faturarVenda' => ['eVenda', 'aVenda'],
        'darDesconto' => ['eVenda', 'eOs', 'aVenda'],
        'editarCusto' => ['eProduto', 'eVenda', 'eOs'],
        'pagarCarteira' => ['cUsuario', 'cSistema'],
        'rDesempenho' => ['rFinanceiro', 'rVenda', 'rOs'],
    ];

    public function __construct()
    {
        log_message('debug', 'Permission Class Initialized');
        $this->CI = &get_instance();
        $this->CI->load->database();
    }

    public function clearCache(?int $idPermissao = null, ?int $idUsuario = null): void
    {
        if ($idPermissao === null && $idUsuario === null) {
            $this->permissionsById = [];
            $this->userOverridesById = [];
        } else {
            if ($idPermissao !== null) {
                unset($this->permissionsById[$idPermissao]);
            }
            if ($idUsuario !== null) {
                unset($this->userOverridesById[$idUsuario]);
            }
        }
    }

    public function checkPermission($idPermissao = null, $atividade = null, ?int $idUsuarioOverride = null)
    {
        if ($idPermissao === null || $idPermissao === '' || $atividade === null || $atividade === '') {
            return false;
        }

        $id = (int) $idPermissao;
        if ($id <= 0) {
            return false;
        }

        $sessUid = (int) $this->CI->session->userdata('id_admin');
        $sessPerm = (int) $this->CI->session->userdata('permissao');
        $uid = $idUsuarioOverride !== null ? (int) $idUsuarioOverride : $sessUid;

        if ($uid > 0 && ($idUsuarioOverride !== null || $id === $sessPerm)) {
            $overrides = $this->loadUserOverrides($uid);
            if (array_key_exists($atividade, $overrides)) {
                if ($uid === 1 && ($atividade === 'cUsuario' || $atividade === 'cPermissao')) {
                    return true;
                }

                return (int) $overrides[$atividade] === 1;
            }
        }

        if (! array_key_exists($id, $this->permissionsById)) {
            $this->loadPermission($id);
        }

        $perms = $this->permissionsById[$id] ?? [];
        if (! is_array($perms) || empty($perms)) {
            return false;
        }

        if (array_key_exists($atividade, $perms)) {
            return (string) $perms[$atividade] === '1' || $perms[$atividade] === 1 || $perms[$atividade] === true;
        }

        if (isset(self::LEGACY_FALLBACKS[$atividade])) {
            foreach (self::LEGACY_FALLBACKS[$atividade] as $legacyKey) {
                if (array_key_exists($legacyKey, $perms) && ((string) $perms[$legacyKey] === '1' || $perms[$legacyKey] === 1 || $perms[$legacyKey] === true)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function loadPermission(int $id): bool
    {
        $this->CI->db->select($this->table . '.' . $this->select . ', ' . $this->table . '.situacao');
        $this->CI->db->where($this->pk, $id);
        $this->CI->db->limit(1);
        $row = $this->CI->db->get($this->table)->row_array();

        if (! is_array($row) || empty($row)) {
            $this->permissionsById[$id] = [];

            return false;
        }

        if ($id !== 1 && isset($row['situacao']) && (int) $row['situacao'] !== 1) {
            $this->permissionsById[$id] = [];

            return false;
        }

        $decoded = self::decodePermissions((string) ($row[$this->select] ?? ''));
        $this->permissionsById[$id] = $decoded;

        return ! empty($decoded);
    }

    private function loadUserOverrides(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        if (array_key_exists($userId, $this->userOverridesById)) {
            return $this->userOverridesById[$userId];
        }
        if ($this->hasCustomCol === null) {
            $this->hasCustomCol = $this->CI->db->table_exists('usuarios')
                && $this->CI->db->field_exists('permissoes_custom', 'usuarios');
        }
        if (! $this->hasCustomCol) {
            $this->userOverridesById[$userId] = [];

            return [];
        }

        $row = $this->CI->db->select('permissoes_custom')
            ->where('idUsuarios', $userId)
            ->limit(1)
            ->get('usuarios')
            ->row_array();

        $overrides = self::decodeUserOverrides((string) ($row['permissoes_custom'] ?? ''));
        $this->userOverridesById[$userId] = $overrides;

        return $overrides;
    }

    public static function decodeUserOverrides(?string $raw): array
    {
        $raw = trim((string) ($raw ?? ''));
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }
        $validKeys = array_flip(self::getAllKeys());
        $clean = [];
        foreach ($decoded as $k => $v) {
            if (! isset($validKeys[$k])) {
                continue;
            }
            if ((string) $v === '1' || $v === 1 || $v === true) {
                $clean[$k] = 1;
            } elseif ((string) $v === '0' || $v === 0 || $v === false) {
                $clean[$k] = 0;
            }
        }

        return $clean;
    }

    public static function extractMaxDescontoPct(array $decoded): ?float
    {
        if (! array_key_exists('max_desconto_pct', $decoded) || $decoded['max_desconto_pct'] === null || $decoded['max_desconto_pct'] === '') {
            return null;
        }
        $raw = trim((string) $decoded['max_desconto_pct']);
        if ($raw === '') {
            return null;
        }
        $val = (float) (strpos($raw, ',') !== false ? str_replace(['.', ','], ['', '.'], $raw) : $raw);
        if ($val < 0) {
            $val = 0.0;
        } elseif ($val > 100) {
            $val = 100.0;
        }

        return round($val, 2);
    }

    public function getMaxDescontoPct($idPermissao = null): ?float
    {
        $id = (int) ($idPermissao ?? $this->CI->session->userdata('permissao'));
        if ($id <= 0) {
            return null;
        }
        if (! array_key_exists($id, $this->permissionsById)) {
            $this->loadPermission($id);
        }
        $perms = $this->permissionsById[$id] ?? [];
        if (! is_array($perms) || empty($perms)) {
            return null;
        }

        return self::extractMaxDescontoPct($perms);
    }

    public function validarLimiteDesconto(?float $pctEfetivo, $idPermissao = null): ?string
    {
        if ($pctEfetivo === null || $pctEfetivo <= 0) {
            return null;
        }
        $max = $this->getMaxDescontoPct($idPermissao);
        if ($max === null) {
            return null;
        }
        if ($pctEfetivo > $max + 0.01) {
            return sprintf(
                'Desconto de %s%% excede o limite de %s%% permitido para seu perfil.',
                number_format($pctEfetivo, 1, ',', '.'),
                number_format($max, 1, ',', '.')
            );
        }

        return null;
    }

    public static function decodePermissions(?string $raw): array
    {
        $raw = (string) ($raw ?? '');
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            $decoded = @unserialize($raw, ['allowed_classes' => false]);
        }

        return is_array($decoded) ? $decoded : [];
    }

    public static function getCatalog(): array
    {
        return [
            'crud' => [
                'titulo' => 'Operação e Cadastros',
                'icon' => 'bx-grid-alt',
                'itens' => [
                    'Cliente' => [
                        'label' => 'Clientes',
                        'icon' => 'bx-user',
                        'keys' => ['v' => 'vCliente', 'a' => 'aCliente', 'e' => 'eCliente', 'd' => 'dCliente'],
                    ],
                    'Produto' => [
                        'label' => 'Produtos',
                        'icon' => 'bx-basket',
                        'keys' => ['v' => 'vProduto', 'a' => 'aProduto', 'e' => 'eProduto', 'd' => 'dProduto'],
                    ],
                    'Servico' => [
                        'label' => 'Serviços',
                        'icon' => 'bx-wrench',
                        'keys' => ['v' => 'vServico', 'a' => 'aServico', 'e' => 'eServico', 'd' => 'dServico'],
                    ],
                    'Os' => [
                        'label' => 'Ordens de Serviço',
                        'icon' => 'bx-file',
                        'keys' => ['v' => 'vOs', 'a' => 'aOs', 'e' => 'eOs', 'd' => 'dOs'],
                    ],
                    'Venda' => [
                        'label' => 'Vendas',
                        'icon' => 'bx-cart-alt',
                        'keys' => ['v' => 'vVenda', 'a' => 'aVenda', 'e' => 'eVenda', 'd' => 'dVenda'],
                    ],
                    'Garantia' => [
                        'label' => 'Garantias',
                        'icon' => 'bx-receipt',
                        'keys' => ['v' => 'vGarantia', 'a' => 'aGarantia', 'e' => 'eGarantia', 'd' => 'dGarantia'],
                    ],
                    'Arquivo' => [
                        'label' => 'Arquivos',
                        'icon' => 'bx-folder',
                        'keys' => ['v' => 'vArquivo', 'a' => 'aArquivo', 'e' => 'eArquivo', 'd' => 'dArquivo'],
                    ],
                    'Lancamento' => [
                        'label' => 'Financeiro',
                        'icon' => 'bx-bar-chart-alt-2',
                        'keys' => ['v' => 'vLancamento', 'a' => 'aLancamento', 'e' => 'eLancamento', 'd' => 'dLancamento'],
                    ],
                    'Cobranca' => [
                        'label' => 'Cobranças',
                        'icon' => 'bx-dollar-circle',
                        'keys' => ['v' => 'vCobranca', 'a' => 'aCobranca', 'e' => 'eCobranca', 'd' => 'dCobranca'],
                    ],
                ],
            ],
            'modulos' => [
                'titulo' => 'Módulos Adicionais',
                'icon' => 'bx-extension',
                'itens' => [
                    'vPdv' => ['label' => 'Frente de Caixa', 'icon' => 'bx-store-alt'],
                    'vPedidoCompra' => ['label' => 'Pedido de Compra', 'icon' => 'bx-notepad'],
                    'vVitrine' => ['label' => 'Vitrine Online', 'icon' => 'bx-shopping-bag'],
                    'vAgenda' => ['label' => 'Agenda & Fluxos', 'icon' => 'bx-calendar-event'],
                    'vPosServico' => ['label' => 'Pós-Serviço', 'icon' => 'bx-heart-circle'],
                    'vChecklist' => ['label' => 'Checklists', 'icon' => 'bx-check-shield'],
                    'vVendedores' => ['label' => 'Vendedores & Comissões', 'icon' => 'bx-user-check'],
                ],
            ],
            'criticas' => [
                'titulo' => 'Ações Críticas',
                'icon' => 'bx-shield-quarter',
                'itens' => [
                    'cancelarOs' => ['label' => 'Cancelar O.S. e Itens', 'icon' => 'bx-x-circle'],
                    'cancelarVenda' => ['label' => 'Cancelar Vendas e Itens', 'icon' => 'bx-block'],
                    'faturarOs' => ['label' => 'Faturar O.S.', 'icon' => 'bx-money'],
                    'faturarVenda' => ['label' => 'Faturar Vendas e PDV', 'icon' => 'bx-credit-card'],
                    'darDesconto' => ['label' => 'Aplicar Descontos', 'icon' => 'bx-purchase-tag'],
                    'editarCusto' => ['label' => 'Alterar Preço de Custo', 'icon' => 'bx-edit-alt'],
                    'pagarCarteira' => ['label' => 'Pagar Carteira de Vendedores', 'icon' => 'bx-wallet'],
                ],
            ],
            'relatorios' => [
                'titulo' => 'Relatórios',
                'icon' => 'bx-pie-chart-alt-2',
                'itens' => [
                    'rCliente' => ['label' => 'Clientes', 'icon' => 'bx-user'],
                    'rProduto' => ['label' => 'Produtos e Estoque', 'icon' => 'bx-basket'],
                    'rServico' => ['label' => 'Serviços', 'icon' => 'bx-wrench'],
                    'rOs' => ['label' => 'Ordens de Serviço', 'icon' => 'bx-file'],
                    'rVenda' => ['label' => 'Vendas', 'icon' => 'bx-cart-alt'],
                    'rFinanceiro' => ['label' => 'Financeiro e MEI', 'icon' => 'bx-wallet'],
                    'rDesempenho' => ['label' => 'Desempenho e Comissões', 'icon' => 'bx-trending-up'],
                ],
            ],
            'sistema' => [
                'titulo' => 'Administração e Sistema',
                'icon' => 'bx-cog',
                'itens' => [
                    'cUsuario' => ['label' => 'Gerenciar Usuários', 'icon' => 'bx-group'],
                    'cPermissao' => ['label' => 'Gerenciar Permissões', 'icon' => 'bx-lock-alt'],
                    'cEmitente' => ['label' => 'Dados do Emitente', 'icon' => 'bx-buildings'],
                    'cSistema' => ['label' => 'Configurações do Sistema', 'icon' => 'bx-slider-alt'],
                    'cAuditoria' => ['label' => 'Auditoria e Logs', 'icon' => 'bx-history'],
                    'cEmail' => ['label' => 'Fila de E-mails', 'icon' => 'bx-envelope'],
                    'cBackup' => ['label' => 'Backup de Dados', 'icon' => 'bx-data'],
                ],
            ],
        ];
    }

    public static function getAllKeys(): array
    {
        $catalog = self::getCatalog();
        $keys = [];
        foreach ($catalog['crud']['itens'] as $item) {
            foreach ($item['keys'] as $k) {
                $keys[] = $k;
            }
        }
        foreach (['modulos', 'criticas', 'relatorios', 'sistema'] as $grp) {
            foreach (array_keys($catalog[$grp]['itens']) as $k) {
                $keys[] = $k;
            }
        }

        return $keys;
    }

    public static function getReadOnlyKeys(): array
    {
        $catalog = self::getCatalog();
        $keys = [];
        foreach ($catalog['crud']['itens'] as $item) {
            $keys[] = $item['keys']['v'];
        }
        foreach (array_keys($catalog['modulos']['itens']) as $k) {
            $keys[] = $k;
        }
        foreach (array_keys($catalog['relatorios']['itens']) as $k) {
            $keys[] = $k;
        }
        $keys[] = 'cAuditoria';

        return $keys;
    }

    public static function resolveEffectiveMap(array $stored): array
    {
        $map = [];
        foreach (self::getAllKeys() as $key) {
            if (array_key_exists($key, $stored)) {
                $map[$key] = ((string) $stored[$key] === '1' || $stored[$key] === 1 || $stored[$key] === true);
                continue;
            }
            $granted = false;
            if (isset(self::LEGACY_FALLBACKS[$key])) {
                foreach (self::LEGACY_FALLBACKS[$key] as $legacyKey) {
                    if (array_key_exists($legacyKey, $stored) && ((string) $stored[$legacyKey] === '1' || $stored[$legacyKey] === 1 || $stored[$legacyKey] === true)) {
                        $granted = true;
                        break;
                    }
                }
            }
            $map[$key] = $granted;
        }

        return $map;
    }

    public static function getPresets(): array
    {
        $all = self::getAllKeys();

        return [
            'admin' => [
                'label' => 'Acesso Total',
                'icon' => 'bx-shield',
                'keys' => $all,
            ],
            'gerente' => [
                'label' => 'Gerente',
                'icon' => 'bx-briefcase',
                'keys' => array_values(array_diff($all, ['cSistema', 'cBackup', 'cPermissao'])),
            ],
            'vendedor' => [
                'label' => 'Vendedor',
                'icon' => 'bx-cart',
                'keys' => [
                    'vCliente', 'aCliente', 'eCliente',
                    'vProduto', 'vServico',
                    'vVenda', 'aVenda', 'eVenda',
                    'vPdv', 'faturarVenda', 'darDesconto',
                    'vGarantia', 'vVendedores',
                ],
            ],
            'tecnico' => [
                'label' => 'Técnico O.S.',
                'icon' => 'bx-wrench',
                'keys' => [
                    'vCliente', 'aCliente', 'eCliente',
                    'vProduto', 'vServico',
                    'vOs', 'aOs', 'eOs',
                    'vAgenda', 'vChecklist', 'vPosServico',
                    'vGarantia', 'aGarantia', 'eGarantia',
                    'vArquivo', 'aArquivo',
                ],
            ],
            'financeiro' => [
                'label' => 'Financeiro',
                'icon' => 'bx-wallet',
                'keys' => [
                    'vCliente', 'vVenda', 'vOs',
                    'vLancamento', 'aLancamento', 'eLancamento', 'dLancamento',
                    'vCobranca', 'aCobranca', 'eCobranca', 'dCobranca',
                    'faturarOs', 'faturarVenda', 'pagarCarteira',
                    'rFinanceiro', 'rVenda', 'rOs', 'rDesempenho',
                ],
            ],
            'contador' => [
                'label' => 'Contador',
                'icon' => 'bx-book-open',
                'keys' => [
                    'vCliente', 'vProduto', 'vServico', 'vOs', 'vVenda',
                    'vLancamento', 'vCobranca', 'vGarantia', 'vArquivo',
                    'rCliente', 'rProduto', 'rServico', 'rOs', 'rVenda', 'rFinanceiro', 'rDesempenho',
                    'cAuditoria',
                ],
            ],
            'limpar' => [
                'label' => 'Limpar',
                'icon' => 'bx-eraser',
                'keys' => [],
            ],
        ];
    }

    public static function classificarPerfil(array $effective): string
    {
        $all = self::getAllKeys();
        $total = count($all);
        $ativas = 0;
        $readOnlySet = array_flip(self::getReadOnlyKeys());
        $temEscrita = false;

        foreach ($all as $k) {
            if (! empty($effective[$k])) {
                $ativas++;
                if (! isset($readOnlySet[$k])) {
                    $temEscrita = true;
                }
            }
        }

        if ($ativas >= $total) {
            return 'Acesso Total';
        }
        if ($ativas > 0 && ! $temEscrita) {
            return 'Somente Leitura';
        }
        if ($ativas === 0) {
            return 'Sem Acesso';
        }

        return 'Personalizado';
    }
}
