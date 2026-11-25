# 🚀 Put Rien English on the real server

This guide is for the **first launch** and for **updates**. Do the steps in order.
When you finish, run the launch check. It tells you what is still missing:

```bash
cd API && php artisan app:launch-check
```

✓ = good · ! = check it · ✗ = must fix before launch.

---

## 1. What the server needs

- A Linux server (Ubuntu 22.04 or 24.04 is fine) with a domain name. For example:
  - `example.com` → the website (WEB)
  - `api.example.com` → the API (Laravel)
- **PHP 8.2 or newer** with the extensions: `mbstring`, `xml`, `curl`, `mysql`, `zip`, `bcmath`, `intl`, `gd` (with WebP).
- **MySQL 8** (and the `mysqldump` program, used for backups).
- **Composer**, and **Node.js LTS + npm** (only to build the website; this can also be done on your computer).
- **Nginx** (the web server) and **Certbot** (free HTTPS certificates).

## 2. Get the code

```bash
git clone <your repository> /var/www/rien
cd /var/www/rien
```

## 3. The API (Laravel)

```bash
cd /var/www/rien/API
composer install --no-dev --optimize-autoloader
cp .env.production.example .env
nano .env            # fill every empty value (the file explains each one)
php artisan key:generate
```

First install only. In `.env`, fill `PASSPORT_CLIENT_ID`, `PASSPORT_CLIENT_SECRET` and `CUSTOM_ENCRYPTION_KEY` **before** you run the next commands. The file shows how to make each value.

```bash
php artisan passport:keys
php artisan migrate --force --seed          # tables, roles, login client, first admin (ADMIN_EMAIL), levels, placement test, sample lessons (drafts)
php artisan storage:link
```

Let the web server write to the folders it needs:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
```

Make everything fast (run this again after **every** change of `.env` or code):

```bash
php artisan optimize
```

## 4. The website (Vue)

```bash
cd /var/www/rien/WEB
cp .env.production.example .env
nano .env            # VITE_API_URL, VITE_BASE_URL, VITE_CLIENT_ID (= PASSPORT_CLIENT_ID), VITE_ENCRYPTION_SECRET, VITE_CONTACT_EMAIL
npm ci
npm run build        # the website is now in WEB/dist
```

`VITE_ALLOW_INDEXING=true` lets Google list the public pages. Set it **only** for the real website.

## 5. Nginx

`/etc/nginx/sites-available/rien` (change the domains and paths):

```nginx
# Website: every page is index.html (the Vue app opens the right page)
server {
    server_name example.com;
    root /var/www/rien/WEB/dist;
    index index.html;

    location / {
        try_files $uri $uri/ /index.html;
    }

    # Files with a version in their name can be kept by browsers for a long time
    location /assets/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}

# API
server {
    server_name api.example.com;
    root /var/www/rien/API/public;
    index index.php;
    client_max_body_size 12M;   # uploads: audio up to 10 MB

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # your PHP version
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/rien /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

## 6. HTTPS (free)

```bash
sudo certbot --nginx -d example.com -d api.example.com
```

Certbot renews the certificates by itself.

## 7. Scheduled tasks: backups, clean-up, background jobs

Add **one** cron line (`sudo crontab -u www-data -e`):

```
* * * * * cd /var/www/rien/API && php artisan schedule:run >> /dev/null 2>&1
```

It runs:
- **Every night at 02:00:** a database backup in `API/storage/app/private/backups`. Backups are kept for 14 days.
- **Every day:** deleting old login tokens.
- **Every minute:** background jobs (the AI writing check).
- **Every 5 minutes:** the daily Telegram reminder checks if its time has come (it sends once a day).

Check the list with `php artisan schedule:list`.

⚠️ A backup on the same server is lost if the server is lost. Copy the `backups` folder to another place (your computer or a cloud drive) **every week**. Also try a restore once:

```bash
gunzip < db-2026-11-20-020000.sql.gz | mysql -u USER -p learning_english_restore_test
```

## 7b. Live connection: Reverb (Typing Fight with a friend)

Playing Typing Fight **with a friend** needs a live connection: **Laravel Reverb**, one more program that must **keep running**. Everything else works without it. If it stops, only "play with a friend" stops.

**1. Values.** Make random values once (`php artisan reverb:install` makes them, or any long random text) and put them in `API/.env`:

```
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=…
REVERB_APP_KEY=…
REVERB_APP_SECRET=…        # secret: never in WEB/.env
REVERB_HOST=api.example.com
REVERB_PORT=443
REVERB_SCHEME=https
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080
```

…and the public part in `WEB/.env` (then `npm run build`):

```
VITE_REVERB_APP_KEY=…      # the same as REVERB_APP_KEY
VITE_REVERB_HOST=api.example.com
VITE_REVERB_PORT=443
VITE_REVERB_SCHEME=https
```

**2. Keep it running** with Supervisor (`sudo apt install supervisor`), file `/etc/supervisor/conf.d/rien-reverb.conf`:

```ini
[program:rien-reverb]
command=php /var/www/rien/API/artisan reverb:start
user=www-data
autostart=true
autorestart=true
stdout_logfile=/var/www/rien/API/storage/logs/reverb.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl status
```

**3. Nginx:** in the **API** `server { … }` block (step 5), add these lines **before** `location / {`, then `sudo nginx -t && sudo systemctl reload nginx`:

```nginx
    # Live connection (Reverb): the browser connects to wss://api.example.com/app/…
    location ~ ^/(app|apps)/ {
        proxy_http_version 1.1;
        proxy_set_header Host $http_host;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "Upgrade";
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_read_timeout 120s;
        proxy_pass http://127.0.0.1:8080;
    }
```

**Check:** `sudo supervisorctl status rien-reverb` says `RUNNING`.

## 8. Errors and logs

- Errors are written to `API/storage/logs/laravel-YYYY-MM-DD.log` (one file per day, kept 14 days).
- To read the newest errors: `tail -n 100 API/storage/logs/laravel-$(date +%F).log`
- Who changed what in the app: **Admin → Activity Log**.
- Visitors never see error details, because `APP_DEBUG=false`.

## 9. After launch

1. Run `php artisan app:launch-check` again. There should be no ✗.
2. Open the website on your phone. Sign up as a student, read a lesson, take a quiz.
3. Log in as admin. Check that **Reports**, **Writing Review** and **Lessons** open.
4. Publish your lessons. The sample lessons are drafts until a teacher checks them.
5. **Google:** open [Google Search Console](https://search.google.com/search-console), add your website, then submit `https://api.example.com/sitemap.xml`. Use "URL Inspection" on one lesson page to check that Google can read it.
6. **Telegram bot (reminders):** in `API/.env` set `TELEGRAM_STUDENT_BOT_TOKEN`, `TELEGRAM_STUDENT_BOT_USERNAME` and `TELEGRAM_STUDENT_WEBHOOK_SECRET` (any long random text). Then run this **once**, so Telegram sends the bot's messages to the server:

   ```bash
   php artisan config:cache
   php artisan telegram:set-webhook
   ```

   It needs the `https://` APP_URL. Test it: in the website, **Me → Telegram → Connect**, press **Start** in Telegram, and Me shows "Connected".
   (On your own computer there is no https: run `php artisan telegram:poll` while you test instead.)

   **Daily reminder:** sent by the scheduler (step 7) at the time in **Admin → Settings → Student reminder time** (Cambodia time, 19:00 at first), only to students who have not learned yet that day, at most once a day. Turn it off for everyone with **Student reminders on Telegram**. To try it now: `php artisan reminders:telegram --test=USERNAME`.

## Updating the website later

```bash
cd /var/www/rien && git pull
cd API && composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan optimize
php artisan reverb:restart   # the live connection (step 7b) uses the new code
cd ../WEB && npm ci && npm run build
```
