# Guia de Instalação em Notebook / PC Linux (Ubuntu, Debian, Mint)

Este guia cobre a instalação local do **Map-OS ERP** em distribuições baseadas em Ubuntu/Debian usando **Apache + PHP 8.3 + MariaDB** ou **Docker Compose**.

---

## Opção A — Apache + PHP 8.3 + MariaDB

### 1. Instalar dependências

```bash
sudo apt update
sudo apt install -y apache2 mariadb-server unzip curl git software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3 php8.3-cli php8.3-mysql php8.3-curl php8.3-gd \
  php8.3-mbstring php8.3-xml php8.3-zip php8.3-intl php8.3-bcmath libapache2-mod-php8.3
sudo a2enmod rewrite headers
```

### 2. Criar o banco de dados

```bash
sudo mysql -u root <<'EOF'
CREATE DATABASE IF NOT EXISTS mapos_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'mapos'@'localhost' IDENTIFIED BY 'mapos123';
GRANT ALL PRIVILEGES ON mapos_erp.* TO 'mapos'@'localhost';
FLUSH PRIVILEGES;
EOF
```

*(Altere `mapos123` para uma senha segura se o notebook for acessado na rede.)*

### 3. Baixar e instalar a Release

```bash
cd /tmp
curl -L -o mapos.zip "https://github.com/feliphferreira/mapos-erp/releases/latest/download/mapos-erp-v5.0.0-release.zip"
unzip -q mapos.zip
sudo mv htdocs /var/www/html/mapos-erp
sudo chown -R www-data:www-data /var/www/html/mapos-erp
rm -f mapos.zip
```

### 4. Habilitar `.htaccess` no Apache

Edite `/etc/apache2/sites-available/000-default.conf` e adicione dentro de `<VirtualHost *:80>`:

```apache
<Directory /var/www/html/mapos-erp>
    AllowOverride All
    Require all granted
</Directory>
```

Ajuste limites do PHP e reinicie o Apache:

```bash
sudo sed -i 's/^upload_max_filesize.*/upload_max_filesize = 64M/' /etc/php/8.3/apache2/php.ini
sudo sed -i 's/^post_max_size.*/post_max_size = 64M/' /etc/php/8.3/apache2/php.ini
sudo systemctl restart apache2
```

### 5. Executar o instalador

1. Abra `http://localhost/mapos-erp/install`.
2. Informe Host `localhost`, banco `mapos_erp`, usuário `mapos`, senha definida e URL `http://localhost/mapos-erp/`.
3. Após finalizar e entrar no sistema, apague o instalador:
   ```bash
   sudo rm -rf /var/www/html/mapos-erp/install
   ```

---

## Opção B — Docker Compose

```bash
git clone https://github.com/feliphferreira/mapos-erp.git
cd mapos-erp/docker
docker compose up -d --build
```

Acesse `http://localhost:8080/install` para concluir a instalação.

---

## Dica para Notebooks

Para acessar de celulares na mesma rede Wi-Fi, descubra seu IP local com `hostname -I` e acesse `http://SEU_IP/mapos-erp/`.  
Sempre que uma nova versão sair no GitHub, o **pontinho vermelho** na engrenagem avisará dentro do painel — basta clicar em **Configurações → Atualizações → Atualizar via GitHub**.
