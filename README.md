# Map-OS ERP

Sistema completo de gestão para assistências técnicas, lojas e prestadores de serviço — baseado no CodeIgniter 3 + PHP 8.3, com evolução contínua mantida por **Felipe Ferreira** (`feliphferreira/mapos-erp`).

> **Versão atual:** `v5.1.12`  
> **Compatibilidade:** PHP 8.3 • MySQL 8+ / MariaDB 10.6+

---

## Principais Recursos

- **Frente de Caixa (PDV)** ágil em tela única com leitura de código de barras por câmera, atalhos de teclado, carrinho responsivo e faturamento integrado.
- **Ordens de Serviço (O.S.) e Checklists** com histórico de status, padrão de desbloqueio, fotos, laudo técnico, PDF e cálculo automático de custos/comissões.
- **Vendas, Estoque e Variações de Produto** com baixa/estorno automático, controle de avarias/trocas e movimentações auditáveis.
- **Raio-X de Produtos** com análise gerencial completa de vendas, faturamento, custo médio, margem e lucro real por item e período.
- **Histórico de Produtos e Estoque** com linha do tempo auditável por produto reunindo entradas, saídas, O.S., vendas, devoluções, ajustes manuais e transferências entre filiais.
- **Central de Notificações Flutuante ERP** no canto inferior direito com bolinhas animadas por assunto (**Agenda**, **Pós-Serviço**, **Financeiro**, **Ordens de Serviço**, **Estoque Crítico** e **Pedidos de Clientes**), mini popup paginado, triagem rápida (**Adiar 2h** / **Visto hoje**), botão **WhatsApp de cobrança** no Financeiro, **preferências por usuário** (módulos visíveis, som discreto, alerta do navegador e atualização automática inteligente em segundo plano).
- **Pedido de Compra & Conferência** com gestão de prioridades, pedidos de clientes, itens comprados e devoluções ao fornecedor.
- **Contas a Pagar** com leitura de linha digitável/boleto, parcelamento, despesas fixas recorrentes automáticas, baixa parcial com juros/multa/desconto, estorno auditado, anexos seguros, plano de contas, centros de custo, modal Zero-Scroll com abas e alertas na Central de Notificações.
- **Caixa & Bancos (Tesouraria)** com carteiras bancárias e saldo real, transferências neutras no DRE, turnos de caixa no PDV (sangria/suprimento com motivo obrigatório, conferência cega e comprovante térmico/A4), taxas de maquininha MDR por bandeira/parcela/prazo, conciliação bancária OFX/CSV com anti-duplicidade e regras inteligentes, e fluxo de caixa projetado 30/60/90 dias.
- **Agenda & Fluxos** com visão mensal e timeline diária responsiva, modal de agendamento Zero-Scroll com abas pílula, seletor de data/hora estilo Google Calendar (também na O.S.), recorrências e sincronização ICS.
- **Pós-Serviço** com acompanhamento de satisfação e avaliação no Google.
- **Vitrine Online** integrada ao catálogo de produtos/serviços com suporte a subdomínio e Estúdio de Fotos.
- **Multi-Lojas e Filiais** com troca rápida de unidade e transferência segura de estoque entre bancos.
- **Carteira de Vendedores e Comissões** com liberação por recebimento/parcela, relatórios de lucro e exportação `.xlsx` / PDF.
- **Segurança reforçada**: 2FA (TOTP), rate limit de login, CSRF rotativo, cabeçalhos HTTP de segurança e permissões granulares por usuário.
- **Atualização dupla (Online via GitHub + Offline via ZIP)**:
  - Notificações automáticas (pontinho vermelho na engrenagem, aviso superior e banner no Dashboard) exclusivas para administradores (`cSistema`).
  - Atualização em 1 clique preservando `.env`, `database.php`, `.multilojas.json`, mídias de usuário e `.htaccess`.
  - Fallback automático para download manual e envio via ZIP em lotes para hospedagens compartilhadas restritas.
  - Suporte a canais **Estável**, **Beta** e **Canary** (detalhes em [`docs/COMO_LANCAR_ATUALIZACAO.md`](docs/COMO_LANCAR_ATUALIZACAO.md)).

---

## Capturas de Tela do Sistema

| Dashboard + Central de Notificações | Frente de Caixa (PDV) |
| :---: | :---: |
| ![Dashboard com Central de Notificações Flutuante](docs/screenshots/dashboard-notificacoes.png) | ![Frente de Caixa PDV](docs/screenshots/pdv.png) |

| Raio-X de Produtos | Histórico de Estoque do Produto |
| :---: | :---: |
| ![Raio-X de Produtos](docs/screenshots/produto-raio-x.png) | ![Histórico de Estoque do Produto](docs/screenshots/produto-historico.png) |

| Agenda & Fluxos | Configurações → Atualizações |
| :---: | :---: |
| ![Agenda e Fluxos](docs/screenshots/agenda.png) | ![Atualizações Online GitHub e Local ZIP](docs/screenshots/atualizacoes-github.png) |

---

## Guias de Instalação Passo a Passo

Escolha o ambiente onde você vai rodar o Map-OS ERP:

| Ambiente | Guia Completo |
| :--- | :--- |
| **InfinityFree (Hospedagem Gratuita)** | [`docs/INSTALACAO_INFINITYFREE.md`](docs/INSTALACAO_INFINITYFREE.md) |
| **Oracle Cloud VM (Ubuntu Always Free)** | [`docs/INSTALACAO_ORACLE_VM.md`](docs/INSTALACAO_ORACLE_VM.md) |
| **Notebook / PC Windows (Laragon, XAMPP ou Docker)** | [`docs/INSTALACAO_WINDOWS.md`](docs/INSTALACAO_WINDOWS.md) |
| **Notebook / PC Linux (Apache/PHP ou Docker)** | [`docs/INSTALACAO_LINUX.md`](docs/INSTALACAO_LINUX.md) |
| **Como lançar novas atualizações no GitHub** | [`docs/COMO_LANCAR_ATUALIZACAO.md`](docs/COMO_LANCAR_ATUALIZACAO.md) |

---

## Requisitos do Servidor

- **PHP 8.3** com extensões: `mysqli`, `mbstring`, `gd`, `curl`, `zip`, `intl`, `xml`, `openssl`
- **MySQL 8.0+** ou **MariaDB 10.6+**
- **Apache** (com `mod_rewrite`) ou **Nginx**
- **Composer** apenas se for clonar o repositório via Git (nas **Releases** do GitHub, o `.zip` já vem pronto com `application/vendor/` incluso!)

---

## O que já vem ativado por padrão

Para facilitar a instalação por pessoas leigas, o sistema já sai pronto de fábrica com:

- **Banco e acentuação/emojis:** `utf8mb4` / `utf8mb4_unicode_ci` configurado em `application/.env.example`.
- **Segurança web:** proteção CSRF rotativa, cookies `HttpOnly`, filtro XSS e sessão de 24 horas (sem queda por inatividade no expediente).
- **URLs amigáveis (`.htaccess`):** já pronto para o painel e a Vitrine Online.
- **Interface moderna:** menu lateral organizado em submenus, controle de estoque e edição de O.S./Vendas ativos.
- **Comissões e metas:** painéis, coluna nas listagens e abatimento no lucro já habilitados.
- **Atualizações online via GitHub:** conectado ao canal **Estável** (`feliphferreira/mapos-erp`) com verificação automática em segundo plano e backup automático do banco antes de atualizar.
- **Instalador inteligente (`/install`):** já pré-preenche `localhost` e detecta automaticamente a URL do sistema.

### O que fica desativado por padrão por segurança

Você só precisa ativar em **Configurações** quando realmente for usar:

- **API REST** (para integração com apps externos)
- **E-mail SMTP** (para envio automático de e-mails aos clientes)
- **Gateways de pagamento** (Mercado Pago, Efí e Asaas)
- **Multi-Lojas / Filiais** (gestão de múltiplas unidades)
- **Autenticação em Dois Fatores (2FA)** (ativada individualmente em *Meu Perfil*)
- **Canais Beta e Canary** (ocultos por padrão; apenas o canal **Estável** vem ativo)

---

## Como Atualizar um Sistema Já Instalado

1. Acesse o sistema com uma conta administradora (`cSistema`).
2. Quando uma nova versão for lançada no GitHub, um **pontinho vermelho** aparecerá na engrenagem do topo, além de um aviso no **Dashboard**.
3. Clique em **Configurações → Atualizações**.
4. Escolha uma das opções:
   - **Atualização Online via GitHub:** clique em **Atualizar via GitHub**, revise as opções de preservação (todas marcadas por padrão) e confirme.
   - **Atualização Local via ZIP:** envie o arquivo `.zip` baixado da página de [Releases](https://github.com/feliphferreira/mapos-erp/releases) ou um pacote OTA parcial (funciona até em hospedagens com limite baixo de upload, pois o envio é fatiado em lotes pelo navegador).

---

## Créditos e Licença

Projeto baseado no [Map-OS](https://github.com/RamonSilva20/mapos) criado por Ramon Silva e comunidade.  
Customizações e empacotamento ERP mantidos por **Felipe Ferreira** (`feliphferreira`).  
Distribuído sob os termos da licença contida em [`LICENSE.txt`](LICENSE.txt).
