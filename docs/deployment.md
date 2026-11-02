# النشر على Production

المتطلبات: PHP 8.4 (‏8.5 غير مدعوم من phpspreadsheet) بإضافات `gd mbstring xml zip pdo_mysql intl bcmath`، MySQL 8، Nginx، Composer، Node 20+.

## أول مرة

```bash
git clone <repo> /var/www/lms && cd /var/www/lms
composer install --no-dev --optimize-autoloader
cp .env.production.example .env       # املأ القيم
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force           # محتاج OWNER_EMAIL و OWNER_PASSWORD — امسحهم من .env بعدها
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
```

`db:seed` في production بينشئ الأدوار والحالات وحساب المالك فقط. لا تشغّل `LmsDemoSeeder` أو `TeacherSeeder` يدويًا.

## التحديث

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
php artisan up
```

## Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name your-domain.com;
    root /var/www/lms/public;
    index index.php;
    client_max_body_size 25M;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Strict-Transport-Security "max-age=31536000" always;

    # مهم: الملفات المرفوعة ما تتنفذش أبدًا — لازم يكون قبل بلوك .php
    location ^~ /storage/ {
        location ~* \.(php|phtml|phar|html?|svg)$ { deny all; }
        try_files $uri =404;
    }

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ \.php$ { return 404; }
    location ~ /\.(?!well-known) { deny all; }
}
```

## الخدمات

Cron للمستخدم `www-data` — من غيره الفواتير الشهرية والتذكيرات مش هتشتغل:

```cron
* * * * * cd /var/www/lms && php artisan schedule:run >> /dev/null 2>&1
```

Queue worker في `/etc/systemd/system/lms-worker.service`:

```ini
[Service]
User=www-data
Restart=always
WorkingDirectory=/var/www/lms
ExecStart=/usr/bin/php artisan queue:work --tries=3 --max-time=3600
[Install]
WantedBy=multi-user.target
```

بوابة الواتساب (لو `WHATSAPP_PROVIDER=gateway`) في `lms-whatsapp.service`. بترفض تشتغل من غير مفتاح وبتسمع على `127.0.0.1` فقط، والـ QR بيظهر للأدمن من صفحة الواتساب في الداشبورد:

```ini
[Service]
User=www-data
Restart=always
WorkingDirectory=/var/www/lms/whatsapp-gateway
Environment=GATEWAY_API_KEY=<نفس WHATSAPP_GATEWAY_KEY>
ExecStart=/usr/bin/node gateway.js
[Install]
WantedBy=multi-user.target
```

## النسخ الاحتياطي

يومي وخارج السيرفر (S3 أو Backblaze أو ما يماثلها)، وبيانات MySQL في `~/.my.cnf`:

```cron
0 3 * * * mysqldump --single-transaction lms | gzip > /backups/lms-$(date +\%F).sql.gz
30 3 * * * tar czf /backups/storage-$(date +\%F).tgz -C /var/www/lms/storage/app public
0 4 * * * rclone sync /backups remote:lms-backups && find /backups -mtime +14 -delete
```

جرّب استرجاع نسخة فعليًا قبل الإطلاق وكل 3 شهور.

## قبل الإطلاق

- [ ] `APP_DEBUG=false` و `APP_ENV=production` و `OTP_FIXED_CODE` غير موجود
- [ ] HTTPS شغال والـ `APP_URL` بـ https
- [ ] لو فيه Cloudflare أو Load Balancer: `TRUSTED_PROXIES` مضبوط
- [ ] استعادة كلمة المرور وصلت على إيميل حقيقي
- [ ] كود OTP وصل على واتساب حقيقي
- [ ] `curl https://your-domain.com/storage/x.php` يرجّع 403 أو 404
- [ ] مراقبة uptime على `/up` ومتابعة أخطاء (Sentry أو ما يماثله)
- [ ] تجربة استرجاع النسخة الاحتياطية
