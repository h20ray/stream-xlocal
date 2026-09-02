# Redis Setup

The radio player's SSE endpoint reads metadata from the cache layer every second per connected listener. Redis is required — the `database` cache driver would issue a SQL query per tick, which doesn't scale.

## Quick check

```bash
php artisan cache:clear   # should succeed without connection errors
redis-cli ping            # should return PONG
```

---

## macOS (local dev)

```bash
brew install redis
brew services start redis
```

Verify:

```bash
redis-cli ping   # → PONG
```

---

## Plesk

### 1. Install Redis via Plesk UI

- Log in to Plesk
- Go to **Tools & Settings** → **Updates** (or **Extensions** depending on version)
- Search for **Redis** in the extensions catalog
- Install the **Redis** extension

If the extension isn't available, install via SSH:

```bash
# Debian/Ubuntu
apt update && apt install redis-server -y

# RHEL/CentOS/AlmaLinux
dnf install redis -y
```

### 2. Start and enable Redis

```bash
systemctl enable redis-server
systemctl start redis-server
systemctl status redis-server   # confirm "active (running)"
```

### 3. Install the PHP Redis extension

**Option A — via Plesk UI (recommended):**

- Go to **Tools & Settings** → **PHP Settings** (or **Server Components**)
- Select your PHP version (8.2+)
- Click **Extensions** or **Manage Extensions**
- Enable **redis** and click **Apply**

**Option B — via SSH:**

```bash
# Debian/Ubuntu with Plesk PHP
/opt/plesk/php/8.2/bin/pecl install redis
echo "extension=redis.so" > /opt/plesk/php/8.2/etc/php.d/redis.ini
systemctl restart plesk-php82-fpm
```

### 4. Secure Redis (production)

Edit `/etc/redis/redis.conf`:

```conf
# Bind to localhost only (unless app is on a separate server)
bind 127.0.0.1

# Set a password
requirepass YOUR_STRONG_PASSWORD_HERE

# Disable dangerous commands
rename-command FLUSHDB ""
rename-command FLUSHALL ""
rename-command CONFIG ""
```

Restart:

```bash
systemctl restart redis-server
```

### 5. Update your `.env`

```env
CACHE_STORE=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=YOUR_STRONG_PASSWORD_HERE
```

---

## cPanel

### 1. Install Redis via SSH

cPanel doesn't offer Redis through its UI. Install via SSH:

```bash
# AlmaLinux / RHEL / CentOS
dnf install redis -y

# CloudLinux (common with cPanel)
yum install redis -y
```

### 2. Start and enable Redis

```bash
systemctl enable redis
systemctl start redis
systemctl status redis   # confirm "active (running)"
```

### 3. Install the PHP Redis extension

cPanel uses the `ea-php*` (EasyApache) PHP packages:

```bash
# List installed PHP versions
ls /opt/cpanel/ea-php*/

# Install redis extension for PHP 8.2 (adjust version as needed)
yum install ea-php82-php-redis -y

# Restart PHP-FPM
systemctl restart ea-php82-php-fpm
```

If you're using a custom PHP version via cPanel's **MultiPHP Manager**, use the matching `ea-php` package.

### 4. Secure Redis (production)

Edit `/etc/redis/redis.conf`:

```conf
bind 127.0.0.1
requirepass YOUR_STRONG_PASSWORD_HERE
rename-command FLUSHDB ""
rename-command FLUSHALL ""
rename-command CONFIG ""
```

Restart:

```bash
systemctl restart redis
```

### 5. Update your `.env`

```env
CACHE_STORE=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=YOUR_STRONG_PASSWORD_HERE
```

---

## Verify it works

Run these commands from the project root after updating `.env`:

```bash
php artisan cache:clear
php artisan tinker --execute 'Cache::put("redis-test", "ok", 30); echo Cache::get("redis-test");'
```

Expected output: `ok`

## Troubleshooting

| Symptom                          | Fix                                                                      |
| -------------------------------- | ------------------------------------------------------------------------ |
| `Connection refused`             | Redis server isn't running — `systemctl start redis` (or `redis-server`) |
| `NOAUTH Authentication required` | Redis has a password — set `REDIS_PASSWORD` in `.env`                    |
| `Class "Redis" not found`        | PHP extension not loaded — install `phpredis` per instructions above     |
| `READONLY You can't write`       | Connected to a replica — check `REDIS_HOST` points to the primary node   |
