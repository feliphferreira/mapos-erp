# Guia de Instalação no InfinityFree (Hospedagem Gratuita)

Este guia mostra como colocar o **Map-OS ERP** no ar gratuitamente no [InfinityFree](https://www.infinityfree.com/) sem precisar usar Composer ou linha de comando.

---

## 1. Baixar o pacote pronto (com `vendor/` incluso)

1. Acesse a página de Releases do repositório:  
   `https://github.com/feliphferreira/mapos-erp/releases/latest`
2. Baixe o arquivo **`mapos-erp-vX.Y.Z-release.zip`** (NÃO baixe o *Source code*, pois ele não contém a pasta `application/vendor/`).
3. Extraia o arquivo no seu computador. Você verá uma pasta chamada **`htdocs/`** contendo todo o sistema pronto.

---

## 2. Criar conta e site no InfinityFree

1. Crie uma conta gratuita em `https://www.infinityfree.com/`.
2. No painel, clique em **Create Account**.
3. Escolha um subdomínio gratuito (ex.: `suaassistencia.rf.gd` ou `.free.nf`) ou conecte seu domínio próprio.
4. Aguarde a ativação (costuma levar poucos minutos) e clique em **Manage** na sua conta de hospedagem.

---

## 3. Criar o banco de dados MySQL

1. Dentro da conta no InfinityFree, abra **MySQL Databases** (ou **Control Panel → MySQL Databases**).
2. Crie um novo banco (ex.: `mapos`).
3. Anote exatamente os **4 dados** exibidos na tela:
   - **MySQL Hostname** (ex.: `sql123.infinityfree.com`)
   - **MySQL Database Name** (ex.: `if0_12345678_mapos`)
   - **MySQL Username** (ex.: `if0_12345678`)
   - **MySQL Password** (sua senha da conta de hospedagem — clique no olho para ver)

---

## 4. Enviar os arquivos via FTP (FileZilla)

> **Dica:** para milhares de arquivos PHP (incluindo `vendor/`), o **FileZilla** é muito mais confiável do que o gerenciador web.

1. No painel do InfinityFree, clique em **FTP Details** e anote: Host, Username e Password (porta `21`).
2. Abra o [FileZilla](https://filezilla-project.org/), preencha os dados e conecte.
3. No painel direito (**Servidor remoto**), entre na pasta **`htdocs/`**.
4. Se existir um arquivo `index2.html` de boas-vindas, pode apagá-lo.
5. No painel esquerdo (**Seu computador**), entre dentro da pasta **`htdocs/`** que você extraiu no Passo 1, selecione **todos os arquivos e pastas** (inclusive arquivos ocultos como `.htaccess` e `application/.env.example`) e arraste para o `htdocs/` remoto.
   - Confirme no FileZilla em *Servidor → Forçar exibição de arquivos ocultos* para garantir que `.htaccess` e `.env.example` sejam enviados!

---

## 5. Executar o Instalador Automático (`/install`)

1. Acesse no navegador:  
   `https://seudominio.rf.gd/install`
2. Na tela de pré-instalação, verifique se todos os requisitos estão verdes e clique em **Próximo**.
3. Preencha os dados do Passo 3:
   - **Host do banco:** o `MySQL Hostname` do InfinityFree (NÃO use `localhost`!)
   - **Usuário / Senha / Nome do banco:** conforme anotado no Passo 3
   - **URL base:** `https://seudominio.rf.gd/` (com a barra `/` no final!)
   - **Nome, E-mail e Senha do Administrador**
4. Clique em **Instalar**.
5. Ao finalizar, o instalador importa o `banco.sql` e cria automaticamente o arquivo `application/.env`.
6. **Segurança obrigatória:** após conseguir fazer login no painel, apague (ou renomeie) a pasta **`htdocs/install/`** pelo FileZilla.

---

## 6. Ajustes importantes para o InfinityFree

- **PHP 8.3:** no painel de controle (*Select PHP Version*), confirme que a versão selecionada é **PHP 8.2 ou 8.3**.
- **SSL (HTTPS gratuito):** no painel do InfinityFree, ative **Free SSL Certificates** (ZeroSSL/Let's Encrypt) e adicione o redirecionamento HTTPS depois que o certificado estiver ativo.
- **Arquivos `.htaccess`:** já vão prontos no pacote. Caso alguma rota dê erro 404, confirme que o arquivo `htdocs/.htaccess` foi enviado corretamente.

---

## 7. Como atualizar depois no InfinityFree

- Como planos gratuitos podem limitar requisições externas (`curl`) ou tamanho de upload PHP (`10 MB`):
  1. Vá em **Configurações → Atualizações** para ver se há nova versão disponível.
  2. Se a atualização online direta for bloqueada pelo InfinityFree, clique em **Baixar ZIP do GitHub** no aviso de fallback.
  3. Clique em **Atualizar via ZIP** e envie o arquivo — o próprio navegador fatia automaticamente pacotes grandes em mini-lotes sem estourar o limite do servidor!
  4. Suas configurações `.env`, `database.php`, `.htaccess` e todas as mídias de usuário permanecem **100% preservadas**.
