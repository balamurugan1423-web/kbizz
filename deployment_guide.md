# KBizz Production Deployment Guide

This guide details the steps and configuration required to deploy the KBizz SaaS ERP platform in a production environment (Ubuntu 22.04 LTS recommended).

---

## 1. System Requirements

* **PHP 8.2+** with extensions: `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `curl`, `zip`.
* **MySQL 8.0+** or **MariaDB 10.6+**.
* **Nginx** (recommended) or **Apache 2.4**.
* **Redis** (optional, recommended for production queue/cache).
* **Node.js 18+ & npm 9+** (required for building the frontend assets).

---

## 2. Directory Structure Setup

Recommended layout on the server:
* Backend API: `/var/www/kbizz`
* Frontend Client: `/var/www/kbizz-frontend`

---

## 3. Backend Deployment (Laravel)

### Step 1: Clone and Configure Environment
1. Clone the project to `/var/www/kbizz`.
2. Copy `.env.example` to `.env`.
3. Generate application key:
   ```bash
   php artisan key:generate
   ```
4. Configure database, SMS MSG91, and Razorpay parameters in `.env`:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://api.kbizz.in

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kbizz_prod
   DB_USERNAME=kbizz_user
   DB_PASSWORD=your_secure_password

   QUEUE_CONNECTION=database # or redis if installed

   RAZORPAY_KEY_ID=rzp_live_xxxxxxxx
   RAZORPAY_KEY_SECRET=your_razorpay_secret
   ```

### Step 2: Permissions
Ensure storage and cache directories are writable by the web server user (`www-data`):
```bash
sudo chown -R www-data:www-data /var/www/kbizz/storage
sudo chown -R www-data:www-data /var/www/kbizz/bootstrap/cache
sudo chmod -R 775 /var/www/kbizz/storage
sudo chmod -R 775 /var/www/kbizz/bootstrap/cache
```

### Step 3: Run Deployment Script
Run the automated deployment script to fetch, optimize, and migrate:
```bash
./deploy.sh
```

---

## 4. Web Server Configurations

### Option A: Nginx (Recommended)

Create Nginx server blocks for both API and Frontend Client.

#### 1. Frontend Client Configuration (`/etc/nginx/sites-available/kbizz.in`)
Serves React static assets with client-side SPA routing fallback:
```nginx
server {
    listen 80;
    listen [::]:80;
    server_name kbizz.in www.kbizz.in;
    root /var/www/kbizz-frontend/dist;

    index index.html;

    location / {
        try_files $uri $uri/ /index.html;
    }

    # Proxy API calls directly to backend if wanted under same domain (e.g. /api)
    location /api {
        proxy_pass http://127.0.0.1:8000; # or fastcgi pass to PHP-FPM
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header Host $http_host;
    }

    error_log  /var/log/nginx/kbizz_frontend_error.log;
    access_log /var/log/nginx/kbizz_frontend_access.log;
}
```

#### 2. Backend API Configuration (`/etc/nginx/sites-available/api.kbizz.in`)
Serves Laravel PHP-FPM application:
```nginx
server {
    listen 80;
    listen [::]:80;
    server_name api.kbizz.in;
    root /var/www/kbizz/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    error_log  /var/log/nginx/kbizz_api_error.log;
    access_log /var/log/nginx/kbizz_api_access.log;
}
```

---

### Option B: Apache 2.4

Ensure `mod_rewrite` is enabled. Create a VirtualHost config:

```apache
<VirtualHost *:80>
    ServerName api.kbizz.in
    DocumentRoot /var/www/kbizz/public

    <Directory /var/www/kbizz/public>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/kbizz_api_error.log
    CustomLog ${APACHE_LOG_DIR}/kbizz_api_access.log combined
</VirtualHost>
```

---

## 5. Queue Worker Configuration (Systemd)

To ensure background queue workers run persistently in the background to send MSG91 SMS notifications, configure a Systemd service.

1. Create a service file `/etc/systemd/system/kbizz-worker.service`:
```ini
[Unit]
Description=KBizz Queue Worker
After=network.target

[Service]
User=www-data
Group=www-data
Restart=always
RestartSec=5
ExecStart=/usr/bin/php /var/www/kbizz/artisan queue:work --sleep=3 --tries=3 --max-time=3600

[Install]
WantedBy=multi-user.target
```

2. Enable and start the worker service:
```bash
sudo systemctl daemon-reload
sudo systemctl enable kbizz-worker.service
sudo systemctl start kbizz-worker.service
```

---

## 6. Cron Scheduler Configuration

The Laravel scheduler executes daily alerts for gold loans, subscription status adjustments, and cleanup:

Open server crontab for `www-data`:
```bash
sudo crontab -u www-data -e
```

Add the following line:
```cron
* * * * * cd /var/www/kbizz && php artisan schedule:run >> /dev/null 2>&1
```

---

## 7. Frontend Deployment (React client)

### Step 1: Install Dependencies
Navigate to `/var/www/kbizz-frontend` and run npm install:
```bash
npm install
```

### Step 2: Configure Environment
Create a `.env` file containing:
```env
VITE_API_BASE_URL=https://api.kbizz.in/api
```

### Step 3: Build Production Assets
Run the build script to compile assets into `/var/www/kbizz-frontend/dist`:
```bash
npm run build
```
Vite will minify and bundle the Javascript and CSS assets. Ensure your webserver's root is pointing to `/var/www/kbizz-frontend/dist`.
