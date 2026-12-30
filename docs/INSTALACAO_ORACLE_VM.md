# Guia de Instalação em VM Ubuntu na Oracle Cloud (Always Free)

Este guia ensina a instalar o **Map-OS ERP** em uma máquina virtual gratuita **Ubuntu 22.04 / 24.04** na Oracle Cloud, com PHP 8.3, MariaDB e HTTPS gratuito (Let's Encrypt).

---

## 1. Criar a VM e liberar as portas 80 e 443

1. Acesse o console da [Oracle Cloud](https://cloud.oracle.com/) → **Compute → Instances → Create Instance**.
2. Escolha a imagem **Ubuntu 22.04 ou 24.04 LTS** e um shape **Always Free** (ex.: `VM.Standard.A1.Flex` ARM ou `VM.Standard.E2.1.Micro` AMD).
3. Baixe sua chave SSH privada (`.key`) e crie a instância.
4. Na página da VM, clique em **Subnet** → **Default Security List** → **Add Ingress Rules**:
   - **Source CIDR:** `0.0.0.0/0`
   - **Protocol:** `TCP`
   - **Destination Port Range:** `80,443`
5. Conecte via SSH:
   ```bash
   ssh -i /caminho/da/sua-chave.key ubuntu@SEU_IP_PUBLICO
   ```

---

## 2. Liberar o firewall interno do Ubuntu (Oracle Cloud usa `iptables`)

```bash
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT
sudo netfilter-persistent save
```

*(Se o `netfilter-persistent` não estiver instalado: `sudo apt update && sudo apt install -y iptables-persistent`.)*

---

## Opção A — Instalação Direta (Apache + PHP 8.3 + MariaDB) *(Recomendada)*

### A.1. Instalar pacotes

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y software-properties-common unzip curl git apache2 mariadb-server
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3 php8.3-cli php8.3-mysql php8.3-curl php8.3-gd \
  php8.3-mbstring php8.3-xml php8.3-zip php8.3-intl php8.3-bcmath libapache2-mod-php8.3
sudo a2enmod rewrite headers ssl
```

### A.2. Criar o banco de dados

```bash
sudo mysql_secure_installation
sudo mysql -u root -p
```

Dentro do MariaDB:

```sql
CREATE DATABASE mapos_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'mapos_user'@'localhost' IDENTIFIED BY 'TROQUE_POR_SENHA_FORTE';
GRANT ALL PRIVILEGES ON mapos_erp.* TO 'mapos_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### A.3. Baixar e extrair a Release oficial

```bash
cd /var/www
sudo curl -L -o mapos.zip "https://github.com/feliphferreira/mapos-erp/releases/latest/download/mapos-erp-v5.0.0-release.zip"
sudo unzip -q mapos.zip -d /tmp/mapos_extract
sudo mv /tmp/mapos_extract/htdocs /var/www/mapos-erp
sudo rm -rf /tmp/mapos_extract mapos.zip
```

*(Ou clone via Git e rode `composer install --no-dev --optimize-autoloader` se preferir gerenciar por Git.)*

### A.4. Permissões

```bash
sudo chown -R www-data:www-data /var/www/mapos-erp
sudo find /var/www/mapos-erp -type d -exec chmod 755 {} \;
sudo find /var/www/mapos-erp -type f -exec chmod 644 {} \;
```

### A.5. Configurar Apache VirtualHost

Crie `/etc/apache2/sites-available/mapos-erp.conf`:

```apache
<VirtualHost *:80>
    ServerName seudominio.com.br
    DocumentRoot /var/www/mapos-erp

    <Directory /var/www/mapos-erp>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/mapos_error.log
    CustomLog ${APACHE_LOG_DIR}/mapos_access.log combined
</VirtualHost>
```

Ative o site e ajuste limites de upload do PHP:

```bash
sudo a2dissite 000-default.conf
sudo a2ensite mapos-erp.conf
sudo sed -i 's/^upload_max_filesize.*/upload_max_filesize = 64M/' /etc/php/8.3/apache2/php.ini
sudo sed -i 's/^post_max_size.*/post_max_size = 64M/' /etc/php/8.3/apache2/php.ini
sudo sed -i 's/^memory_limit.*/memory_limit = 256M/' /etc/php/8.3/apache2/php.ini
sudo systemctl restart apache2
```

### A.6. Instalar HTTPS gratuito (Let's Encrypt)

*(Antes, aponte o registro DNS `A` do seu domínio para `SEU_IP_PUBLICO`.)*

```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d seudominio.com.br
```

### A.7. Finalizar pelo navegador

1. Acesse `https://seudominio.com.br/install`.
2. Informe Host `localhost`, banco `mapos_erp`, usuário `mapos_user`, sua senha e URL `https://seudominio.com.br/`.
3. Após concluir e testar o login, remova o instalador:
   ```bash
   sudo rm -rf /var/www/mapos-erp/install
   ```

---

## Opção B — Instalação com Docker Compose

```bash
sudo apt update && sudo apt install -y docker.io docker-compose-plugin git
sudo usermod -aG docker $USER
git clone https://github.com/feliphferreira/mapos-erp.git
cd mapos-erp/docker
cp .env.example .env 2>/dev/null || true
# Edite docker/.env conforme suas portas e senhas
docker compose up -d --build
```

Acesse `http://SEU_IP_PUBLICO:PORTA/install` para concluir a instalação.

---

## Atualizações Automáticas na Oracle Cloud

Por ser uma VPS dedicada com saída HTTP livre e PHP 8.3 completo, a **Atualização Online via GitHub** funciona em **1 clique** dentro de **Configurações → Atualizações**, preservando automaticamente `.env`, `database.php`, `.htaccess` e arquivos de clientes!
