# Guía de Instalación Local (Laragon) y Despliegue en Producción (VPS Linux) — FAMILY VALENTIN SULCA

Esta guía documenta paso a paso la instalación local en **Laragon (Windows)** y el despliegue profesional en un servidor **VPS Linux (Ubuntu 24.04 LTS)** para la plataforma **FAMILY VALENTIN SULCA** (SaaS Multi-Familia de Árbol Genealógico, Eventos Navideños y Amigo Secreto Inteligente).

---

## Parte 1: Instalación Paso a Paso desde Cero en Laragon (Desarrollo Local)

### 1. Requisitos del Entorno en Laragon
Asegúrese de contar con las siguientes herramientas activas en Laragon:
- **PHP**: `8.3.x` (`php-8.3.30-Win32-vs16-x64`) con extensiones habilitadas: `pdo_mysql`, `mbstring`, `openssl`, `gd`, `intl`, `zip`, `bcmath`, `curl`, `fileinfo`.
- **MySQL**: `8.4.x` (o `8.0+`) con soporte `utf8mb4_unicode_ci`.
- **Composer**: `2.x`.
- **Node.js & NPM**: `20 LTS` o `22 LTS`.
- **Servidor Web**: Apache o Nginx integrado en Laragon.

En PowerShell, configure el `PATH` de Laragon antes de ejecutar comandos:
```powershell
$env:Path = "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64;C:\laragon\bin\composer;C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin;C:\laragon\bin\git\bin;" + $env:Path
```

### 2. Ubicación del Proyecto y Configuración de `.env`
1. Ubique el proyecto en `C:\laragon\www\Navidad`.
2. Copie el archivo de entorno base si aún no existe:
   ```powershell
   Copy-Item .env.example .env
   ```
3. Configure las variables principales en `.env`:
   ```dotenv
   APP_NAME="FAMILY VALENTIN SULCA"
   APP_ENV=local
   APP_DEBUG=true
   APP_TIMEZONE=America/Lima
   APP_URL=http://navidad.test
   APP_LOCALE=es

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=family_valentin_sulca
   DB_USERNAME=root
   DB_PASSWORD=

   FILESYSTEM_DISK=local
   QUEUE_CONNECTION=database
   SESSION_DRIVER=database
   CACHE_STORE=database

   # Integración opcional con WhatsApp Cloud API (dejar en false para usar compartición manual wa.me)
   WHATSAPP_ENABLED=false
   WHATSAPP_API_URL=https://graph.facebook.com/v20.0
   WHATSAPP_PHONE_NUMBER_ID=
   WHATSAPP_ACCESS_TOKEN=
   ```

### 3. Creación de las Bases de Datos en MySQL (Desarrollo y Pruebas)
Ejecute desde la terminal de Laragon:
```powershell
mysql -u root -e "CREATE DATABASE IF NOT EXISTS family_valentin_sulca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE DATABASE IF NOT EXISTS family_valentin_sulca_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 4. Instalación de Dependencias Backend y Frontend
```powershell
composer install
npm install
```

### 5. Generación de Clave Criptográfica y Enlace de Almacenamiento
```powershell
php artisan key:generate
php artisan storage:link
```
> **Nota de Privacidad:** Los archivos privados de cada familia (`families/{family_id}/...`) se almacenan en `storage/app/private` (`local` disk) y nunca quedan expuestos públicamente sin validación de sesión.

### 6. Ejecución de Migraciones y Seeders de Demostración
Ejecute las migraciones junto con los datos de demostración de la **"Familia Valentín Sulca"** (12 integrantes en 3 generaciones, árbol genealógico, evento navideño 2026 en Soles `PEN`, listas de deseos, códigos secretos `FVS-XXXX-XXXX` y sorteo inicial):
```powershell
php artisan migrate:fresh --seed
```

#### Credenciales de Acceso Inicial (Modo Demo)
- **URL Panel Administrativo**: `http://navidad.test/login` (o `http://127.0.0.1:8000/login`)
- **Correo Administrador**: `admin@valentinsulca.pe`
- **Contraseña**: `Navidad2026!`
- **Portal de Participantes**: `http://navidad.test/portal/ingresar` (los códigos individuales `FVS-XXXX-XXXX` pueden consultarse y compartirse por WhatsApp desde el panel administrativo del evento).

### 7. Compilación de Assets (Vite + Tailwind CSS v4) y Ejecución Local
Para compilar los assets listos para usar:
```powershell
npm run build
```
O para levantar el entorno interactivo de desarrollo:
```powershell
php artisan serve
# En otra terminal:
npm run dev
```

### 8. Ejecución de la Suite de Pruebas Automatizadas (PHPUnit)
Para verificar los 20 escenarios críticos de negocio, seguridad, privacidad y algoritmo de sorteo:
```powershell
php artisan test --compact
```

### 9. Limpieza de Datos de Demostración antes de Producción
Cuando desee eliminar todos los datos ficticios de demostración de la Familia Valentín Sulca:
```powershell
php artisan app:purge-demo-data --force
```
*(Puede añadir `--keep-admin` si desea conservar la cuenta `admin@valentinsulca.pe` sin datos de demostración).*

---

## Parte 2: Despliegue en Producción en VPS Linux (Ubuntu 24.04 LTS)

### 1. Preparación del Servidor y Paquetes del Sistema
Conectado por SSH a su VPS Ubuntu 24.04 LTS:
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server redis-server supervisor unzip git curl ufw certbot python3-certbot-nginx
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-gd php8.3-intl php8.3-zip php8.3-bcmath php8.3-redis
```

Instale Composer y Node.js 22 LTS:
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
```

### 2. Configuración de Base de Datos MySQL 8 en Producción
```bash
sudo mysql
```
Dentro del monitor SQL:
```sql
CREATE DATABASE family_valentin_sulca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'fvs_prod'@'localhost' IDENTIFIED BY ' ReemplaceConPasswordFuerte2026! ';
GRANT ALL PRIVILEGES ON family_valentin_sulca.* TO 'fvs_prod'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. Clonación del Repositorio y Permisos de Directorios
```bash
sudo mkdir -p /var/www/family-valentin-sulca
sudo chown -R $USER:www-data /var/www/family-valentin-sulca
cd /var/www/family-valentin-sulca

git clone <URL_DEL_REPOSITORIO_PRIVADO> .
composer install --no-dev --optimize-autoloader
npm ci && npm run build
```

Ajuste permisos seguros para `storage` y `bootstrap/cache`:
```bash
sudo chown -R www-data:www-data /var/www/family-valentin-sulca/storage /var/www/family-valentin-sulca/bootstrap/cache
sudo chmod -R 775 /var/www/family-valentin-sulca/storage /var/www/family-valentin-sulca/bootstrap/cache
```

### 4. Variables de Entorno de Producción (`.env`)
```bash
cp .env.example .env
nano .env
```
Configure:
```dotenv
APP_NAME="FAMILY VALENTIN SULCA"
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=America/Lima
APP_URL=https://navidad.valentinsulca.pe
APP_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=family_valentin_sulca
DB_USERNAME=fvs_prod
DB_PASSWORD=ReemplaceConPasswordFuerte2026!

CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
SESSION_SECURE_COOKIE=true
```

Inicialice la aplicación:
```bash
php artisan key:generate --force
php artisan storage:link
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 5. Configuración de Nginx (`/etc/nginx/sites-available/family-valentin-sulca`)
```nginx
server {
    listen 80;
    server_name navidad.valentinsulca.pe;
    root /var/www/family-valentin-sulca/public;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    index index.php;
    charset utf-8;
    client_max_body_size 12M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
Habilite el sitio y recargue Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/family-valentin-sulca /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

### 6. Certificado SSL Gratuito con Let's Encrypt (Certbot)
```bash
sudo certbot --nginx -d navidad.valentinsulca.pe --redirect --agree-tos -m admin@valentinsulca.pe
```

### 7. Configuración de Colas con Supervisor (`/etc/supervisor/conf.d/fvs-worker.conf`)
```ini
[program:fvs-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/family-valentin-sulca/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/family-valentin-sulca/storage/logs/worker.log
stopwaitsecs=3600
```
Active los workers:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start fvs-worker:*
```

### 8. Programador de Tareas (Laravel Scheduler vía Cron)
Edite el crontab de `www-data`:
```bash
sudo crontab -u www-data -e
```
Agregue la línea:
```cron
* * * * * cd /var/www/family-valentin-sulca && php artisan schedule:run >> /dev/null 2>&1
```

### 9. Estrategia de Copias de Seguridad (Backups Automatizados)
Cree `/usr/local/bin/backup-fvs.sh`:
```bash
#!/usr/bin/env bash
set -e
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
BACKUP_DIR="/var/backups/family-valentin-sulca"
mkdir -p "$BACKUP_DIR"

mysqldump --single-transaction -u fvs_prod -p'ReemplaceConPasswordFuerte2026!' family_valentin_sulca | gzip > "$BACKUP_DIR/db_$TIMESTAMP.sql.gz"
tar -czf "$BACKUP_DIR/storage_$TIMESTAMP.tar.gz" -C /var/www/family-valentin-sulca/storage/app private

# Retener últimos 14 días
find "$BACKUP_DIR" -type f -mtime +14 -delete
```
 Otorgue permisos de ejecución (`sudo chmod 700 /usr/local/bin/backup-fvs.sh`) y prográmelo diariamente a las 03:00 AM en cron (`0 3 * * * /usr/local/bin/backup-fvs.sh`).
