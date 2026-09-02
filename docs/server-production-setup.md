# Panduan Konfigurasi Server Produksi (Queue Worker & Scheduler)

Dokumen ini menjelaskan langkah-langkah setup server (Plesk / VPS / Supervisor) yang wajib dijalankan agar fitur-fitur background asynchronous di **xLocal** (seperti pengunduhan otomatis MaxMind GeoIP, sinkronisasi metadata stasiun, dan health monitoring) berjalan normal tanpa tersendat.

---

## 1. Queue Worker (Wajib untuk Background Jobs)

Aplikasi xLocal menggunakan antrean database (`QUEUE_CONNECTION=database`). Semua pekerjaan berat seperti mengunduh basis data GeoIP (~32MB) dan sinkronisasi metadata stasiun radio dimasukkan ke antrean agar tidak memblokir request web browser.

### A. Konfigurasi via Supervisor (Ubuntu / Debian / Plesk VPS)

Buat file konfigurasi baru di `/etc/supervisor/conf.d/xlocal-queue.conf`:

```ini
[program:xlocal-queue-worker]
process_name=%(program_name)s_%(process_num)02d
command=/opt/plesk/php/8.4/bin/php /var/www/vhosts/xlocal.id/httpdocs/artisan queue:work database --sleep=3 --tries=3 --max-time=3600 --timeout=360
autostart=true
autorestart=true
user=xlocal.id_kcddhcv802
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/vhosts/xlocal.id/httpdocs/storage/logs/queue-worker.log
stopwaitsecs=3600
```

> **Catatan:** Sesuaikan path PHP dan direktori domain dengan konfigurasi server Anda jika berbeda.

Aktifkan konfigurasi supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start xlocal-queue-worker:*
sudo supervisorctl status xlocal-queue-worker:*
```

### B. Konfigurasi via Plesk UI (Scheduled Tasks / Background Service)

Jika tidak memiliki akses root untuk Supervisor, Anda dapat menggunakan menu **Scheduled Tasks** di Plesk:

1. Masuk ke **Plesk Panel** → Pilih Domain `xlocal.id`.
2. Buka menu **Scheduled Tasks (Cronjobs)** → Klik **Add Task**.
3. Pilih **Task Type**: `Run a PHP script` atau `Run a command`.
4. Command:
    ```bash
    /opt/plesk/php/8.4/bin/php /var/www/vhosts/xlocal.id/httpdocs/artisan queue:work database --stop-when-empty --tries=3 --timeout=360
    ```
5. Jadwalkan setiap 1-5 menit.

---

## 2. Laravel Task Scheduler (Crontab)

Laravel Scheduler mengatur seluruh jadwal rutin, termasuk:

- **Pembaruan GeoIP otomatis**: Setiap Selasa & Jumat pukul 04:00 UTC (`radio:update-geoip`).
- **Health monitoring**: Memeriksa kelangsungan stream audio radio.
- **Harvesting metadata**: Pembersihan cache metadata kadaluwarsa.

### Cara Pasang di Crontab

Jalankan perintah edit crontab untuk user website:

```bash
crontab -u xlocal.id_kcddhcv802 -e
```

Tambahkan satu baris berikut di baris paling bawah:

```bash
* * * * * /opt/plesk/php/8.4/bin/php /var/www/vhosts/xlocal.id/httpdocs/artisan schedule:run >> /dev/null 2>&1
```

### Atau via Plesk Scheduled Tasks UI:

1. Buka **Plesk** → Domain `xlocal.id` → **Scheduled Tasks**.
2. Klik **Add Task**.
3. **Task type**: `Run a PHP script` (pilih `artisan`) atau `Run a command`.
4. Masukkan parameter: `schedule:run`.
5. Frekuensi: `Every minute (* * * * *)`.

---

## 3. Fitur MaxMind GeoIP (Deteksi Lokasi Pendengar)

### Cara Kerja

1. Admin memasukkan **MaxMind License Key** pada halaman `/admin/radio/settings`.
2. Admin menekan tombol **Unduh Basis Data** (atau otomatis ter-update via Scheduler).
3. Backend memvalidasi lisensi ke MaxMind, mengunduh arsip `tar.gz` (32 MB), mengekstrak file `GeoLite2-City.mmdb`, dan memasangnya secara _atomic_ ke `storage/app/geoip/GeoLite2-City.mmdb`.
4. Sistem memiliki mekanisme **Self-Healing Lock**: jika proses unduhan terganggu atau queue worker lambat, status kunci unduhan akan otomatis kadaluwarsa dan pulih dalam 10 menit.

### Eksekusi Download Manual via CLI (Quick Win)

Jika ingin langsung mengunduh/memperbarui basis data tanpa menunggu antrean:

```bash
sudo -u xlocal.id_kcddhcv802 /opt/plesk/php/8.4/bin/php /var/www/vhosts/xlocal.id/httpdocs/artisan radio:update-geoip --force -v
```

---

## 4. Perintah Diagnostik Cepat (Troubleshooting)

| Kebutuhan                       | Perintah                                    |
| ------------------------------- | ------------------------------------------- |
| **Cek status antrean**          | `php artisan queue:monitor database`        |
| **Bersihkan antrean nyangkut**  | `php artisan queue:flush`                   |
| **Cek jadwal scheduler**        | `php artisan schedule:list`                 |
| **Jalankan scheduler langsung** | `php artisan schedule:run -v`               |
| **Uji coba update GeoIP**       | `php artisan radio:update-geoip --force -v` |
| **Cek log aplikasi**            | `tail -f storage/logs/laravel.log`          |
| **Cek log antrean**             | `tail -f storage/logs/queue-worker.log`     |
