# Guia de Instalação em Notebook / PC Windows

Você pode rodar o **Map-OS ERP** localmente no Windows usando **Laragon** (mais simples e moderno), **XAMPP** ou **Docker Desktop**.

> **Precisa instalar o Composer?** **Não!** Ao baixar o pacote pronto **`mapos-erp-vX.Y.Z-release.zip`** nas Releases do GitHub, a pasta `application/vendor/` já vem completa e pronta para uso. O Composer só é necessário para quem clona o repositório via `git clone` para desenvolver ou alterar dependências do `composer.json`.

---

## Opção A — Laragon com PHP 8.3 *(Recomendada)*

1. Baixe e instale o [Laragon](https://laragon.org/download/) (Full).
2. Abra o Laragon e confirme a versão do PHP em **Menu → PHP → Version** (selecione **PHP 8.3**).
   - Se não aparecer PHP 8.3, baixe o ZIP *Thread Safe (x64)* em `https://windows.php.net/download/` e extraia em `C:\laragon\bin\php\php-8.3\`.
3. Baixe o **`mapos-erp-vX.Y.Z-release.zip`** em:  
   `https://github.com/feliphferreira/mapos-erp/releases/latest`
4. Extraia a pasta **`htdocs/`** para dentro de `C:\laragon\www\` e renomeie-a para **`mapos-erp`** (ficando `C:\laragon\www\mapos-erp\index.php`).
5. No Laragon, clique em **Start All**.
6. Clique em **Database** (HeidiSQL) e crie um novo banco chamado **`mapos_erp`** com collation `utf8mb4_unicode_ci`.
7. Abra o navegador em:  
   `http://localhost/mapos-erp/install`
8. Preencha:
   - **Host:** `127.0.0.1`
   - **Usuário:** `root`
   - **Senha:** *(deixe em branco no Laragon padrão)*
   - **Banco:** `mapos_erp`
   - **URL base:** `http://localhost/mapos-erp/`
9. Clique em **Instalar** e depois apague a pasta `C:\laragon\www\mapos-erp\install`.

---

## Opção B — XAMPP com PHP 8.3

1. Baixe e instale o [XAMPP](https://www.apachefriends.org/) com **PHP 8.2/8.3**.
2. Abra o painel do XAMPP e inicie **Apache** e **MySQL**.
3. Baixe o **`mapos-erp-vX.Y.Z-release.zip`** nas [Releases](https://github.com/feliphferreira/mapos-erp/releases/latest).
4. Extraia o conteúdo de `htdocs/` para `C:\xampp\htdocs\mapos-erp\`.
5. No `C:\xampp\php\php.ini`, verifique se estas extensões estão sem `;` no início:
   - `extension=curl`
   - `extension=gd`
   - `extension=intl`
   - `extension=mbstring`
   - `extension=mysqli`
   - `extension=zip`
   Reinicie o Apache se alterou algo.
6. Acesse `http://localhost/phpmyadmin`, clique em **Novo** e crie o banco **`mapos_erp`** (`utf8mb4_unicode_ci`).
7. Acesse `http://localhost/mapos-erp/install` e conclua a instalação:
   - **Host:** `127.0.0.1` | **Usuário:** `root` | **Senha:** *(vazia)* | **Banco:** `mapos_erp`
   - **URL base:** `http://localhost/mapos-erp/`
8. Após o primeiro login, apague `C:\xampp\htdocs\mapos-erp\install`.

---

## Opção C — Docker Desktop (Windows + WSL2)

1. Instale o [Docker Desktop](https://www.docker.com/products/docker-desktop/).
2. No PowerShell:
   ```powershell
   git clone https://github.com/feliphferreira/mapos-erp.git
   cd mapos-erp\docker
   docker compose up -d --build
   ```
3. Acesse `http://localhost:8080/install` (ou a porta configurada no `docker\.env`).

---

## Acessar pelo celular ou outro PC na mesma rede Wi-Fi

1. Descubra o IP do notebook rodando `ipconfig` no Prompt de Comando (ex.: `192.168.1.50`).
2. Libere a porta `80` no Firewall do Windows (se solicitado).
3. Nos outros aparelhos do Wi-Fi, acesse `http://192.168.1.50/mapos-erp/`.
4. Para atualizar o sistema depois, basta entrar em **Configurações → Atualizações → Atualizar via GitHub**!

---

## Agendar envio automático de e-mails no Windows *(Opcional)*

Se você usa fila de e-mails SMTP, crie duas tarefas no **Agendador de Tarefas do Windows**:

1. Abra o menu Iniciar → **Agendador de Tarefas** → **Criar Tarefa**.
2. Em **Disparadores → Novo**, configure para repetir a cada **2 minutos** indefinidamente.
3. Em **Ações → Novo**, selecione **Iniciar um programa**:
   - **Programa/Script:** caminho do `php.exe` (ex.: `C:\xampp\php\php.exe` ou `C:\laragon\bin\php\php-8.3\php.exe`)
   - **Argumentos:** `index.php email/process`
   - **Iniciar em:** pasta do sistema (ex.: `C:\xampp\htdocs\mapos-erp` ou `C:\laragon\www\mapos-erp`)
4. Repita o processo com intervalo de **5 minutos** e argumentos `index.php email/retry` para reenvio automático de falhas.
