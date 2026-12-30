# Como Lançar Atualizações e Usar os Canais Estável / Beta / Canary

O **Map-OS ERP** usa **GitHub Releases** + **GitHub Actions** para distribuir atualizações automaticamente para todas as instalações conectadas (InfinityFree, Oracle Cloud, Windows ou Linux).

---

## 1. Como funciona cada canal

| Canal | Exemplo de tag | Quem recebe |
| :--- | :--- | :--- |
| **Estável** (padrão) | `v5.0.0`, `v5.0.1`, `v5.1.0` | Todas as instalações em produção |
| **Beta** | `v5.1.0-beta.1`, `v5.1.0-rc.1` | Apenas instalações que ativaram o canal **Beta** ou **Canary** |
| **Canary** | `v5.1.0-canary.1`, `v5.1.0-alpha.1` | Apenas instalações que ativaram o canal **Canary** |

---

## 2. Como publicar uma nova versão

Sempre que você quiser lançar uma atualização:

1. Atualize `$config['app_version']` em `application/config/config.php` (ex.: `'5.0.1'`, `'5.1.0-beta.1'` ou `'5.1.0-canary.1'`).
2. Faça commit e push na branch `main`:
   ```bash
   git add -A
   git commit -m "Release v5.0.1: descrição das melhorias"
   git push origin main
   ```
3. Crie e envie a tag correspondente:
   ```bash
   git tag v5.0.1
   git push origin v5.0.1
   ```
4. O **GitHub Actions** (`.github/workflows/release.yml`) executa automaticamente:
   - Instala as dependências do Composer para PHP 8.3 (`application/vendor/`);
   - Gera o pacote limpo `mapos-erp-v5.0.1-release.zip` com raiz `htdocs/`;
   - Marca automaticamente como *Pre-release* se a tag tiver `-canary`, `-alpha`, `-beta` ou `-rc`;
   - Publica a Release com notas geradas automaticamente.
5. Todas as instalações configuradas para aquele canal receberão a notificação (pontinho vermelho na engrenagem + aviso superior + banner no Dashboard) automaticamente!

---

## 3. Easter Egg — Como desbloquear os canais Beta e Canary

Por padrão, as instalações mostram **apenas o canal Estável** para proteger ambientes de produção.  
Para liberar os canais de teste em uma instalação (ex.: seu ambiente de homologação):

1. Acesse **Configurações → Atualizações** (como administrador com permissão `cSistema`).
2. Use **um dos 3 métodos secretos**:
   - **Método 1 (mais rápido):** clique **7 vezes seguidas** na badge da versão atual (ex.: `v5.0.0`).
   - **Método 2:** com a aba *Atualizações* aberta (fora de campos de texto), digite a palavra **`canary`**.
   - **Método 3:** com a aba *Atualizações* aberta, digite o código Konami: `↑ ↑ ↓ ↓ ← → ← → B A`.
3. O painel **Configurar repositório** abrirá automaticamente com os 3 cartões de canal: **Estável**, **Beta** e **Canary**.
4. Escolha o canal desejado e clique em **Salvar configurações**.
5. Quando terminar os testes, clique em **Ocultar canais de teste** para voltar ao modo **Estável** padrão.
