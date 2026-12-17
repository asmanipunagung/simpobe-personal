# Panduan Deploy Produksi SimpOBE (VPS)

Panduan singkat ini ditujukan untuk menjalankan SimpOBE di VPS produksi dengan container terpisah untuk **web**, **queue worker**, **scheduler**, dan **MariaDB** di belakang reverse proxy TLS.

## 1. Arsitektur & Alasan Pilihan Compose

Orkestrasi produksi menggunakan satu file [`compose.prod.yaml`](../compose.prod.yaml) alih-alih unit systemd/Quadlet terpisah karena:

- **Satu berkas deklaratif** yang memuat 4 layanan (`web`, `worker`, `scheduler`, `db`), jaringan internal, volume persisten, dan healthcheck.
- **Kompatibel langsung** dengan `podman compose -f compose.prod.yaml` maupun `docker compose -f compose.prod.yaml`.
- **Rollback dan operasional lebih ringkas** (ganti tag `SIMPOBE_IMAGE` dan `up -d`) dibanding memelihara banyak file `.container`/`.network`/`.volume` Quadlet.

Container `web` menjalankan Apache sebagai user non-root (`www-data`) pada port `8080`, hanya di-bind ke `127.0.0.1:8080` agar semua trafik publik melewati reverse proxy TLS. Cache Laravel (`config:cache`, `route:cache`, `view:cache`) dibangun otomatis saat container startup menggunakan variabel `.env` runtime (bukan saat build image).

## 2. Variabel `.env` Wajib

Salin `.env.example` menjadi `.env` (hak akses `chmod 600 .env`, **jangan pernah commit `.env`**), lalu isi variabel berikut:

| Kelompok | Variabel | Keterangan |
|---|---|---|
| Aplikasi | `APP_ENV=production`, `APP_DEBUG=false` | Mode produksi aman. |
| Kunci | `APP_KEY` | Wajib diisi. Buat lewat `podman run --rm localhost/simpobe-prod:latest php artisan key:generate --show`. |
| URL & Proxy | `APP_URL=https://domain-anda` | URL publik HTTPS. |
| | `TRUSTED_PROXIES=127.0.0.1` | IP/CIDR reverse proxy TLS yang dipercaya (ganti ke IP/CIDR proxy jika proxy berada di container/host terpisah). |
| Sesi | `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_LIFETIME=120`, `SESSION_DOMAIN=null` | Cookie hanya dikirim via HTTPS dan terenkripsi. |
| Antrean | `QUEUE_CONNECTION=database` | Diproses oleh container `worker`. |
| Database | `DB_CONNECTION=mysql`, `DB_HOST=db`, `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Gunakan password kuat. `DB_HOST=db` mengarah ke service MariaDB di `compose.prod.yaml`. |
| Pemilik (Mode Personal) | `SIMPOBE_OWNER_NAME`, `SIMPOBE_OWNER_EMAIL`, `SIMPOBE_OWNER_PASSWORD`, `SIMPOBE_OWNER_NUPTK` | Wajib diisi bila `SIMPOBE_PERSONAL_MODE=true`; jika kosong aplikasi menolak berjalan. |
| Kompatibilitas Pengampu | `SIMPOBE_LEGACY_UNMAPPED_MK_VISIBLE` | Awal `true` selama migrasi data lama; **ubah ke `false`** setelah impor pengampu selesai (bagian 4). |

## 3. Build Image, Reverse Proxy TLS, dan Jalankan Stack

### Satu perintah build image produksi

Gunakan tag versi/tanggal agar rollback mudah:

```bash
RELEASE_TAG="$(date +%Y%m%d-%H%M)"
podman build --format docker -f docker/Containerfile.prod -t "localhost/simpobe-prod:${RELEASE_TAG}" -t localhost/simpobe-prod:latest .
```

### Reverse proxy TLS

Pilih salah satu contoh konfigurasi di `docker/proxy/` (sertifikat TLS dikelola di VPS oleh Pak Andy):

- Caddy: [`docker/proxy/Caddyfile.example`](../docker/proxy/Caddyfile.example)
- Nginx: [`docker/proxy/nginx.conf.example`](../docker/proxy/nginx.conf.example)

Pastikan header `X-Forwarded-Proto`, `X-Forwarded-For`, dan `X-Forwarded-Host` diteruskan ke `127.0.0.1:8080`, serta nilai `TRUSTED_PROXIES` di `.env` sesuai dengan IP proxy.

### Jalankan layanan

```bash
SIMPOBE_IMAGE="localhost/simpobe-prod:${RELEASE_TAG}" podman compose -f compose.prod.yaml up -d
podman compose -f compose.prod.yaml ps
curl -fsS -i http://127.0.0.1:8080/up
```

*(Jika VPS memakai Docker, ganti `podman compose` dengan `docker compose` dan `podman` dengan `docker`.)*

## 4. Urutan Migrasi & Audit Data Awal

Jalankan secara berurutan di container `web` (selalu ambil backup DB terlebih dahulu bila menaikkan database lama):

1. **Migrasi skema database:**
   ```bash
   podman compose -f compose.prod.yaml exec web php artisan migrate --force
   ```
2. **Impor pemetaan pengampu MK (simulasi dulu, lalu eksekusi):**
   ```bash
   podman compose -f compose.prod.yaml exec web php artisan obe:import-mk-pengampu --dry-run
   # Tinjau daftar nama tidak cocok / ambigu, lalu jalankan impor nyata:
   podman compose -f compose.prod.yaml exec web php artisan obe:import-mk-pengampu
   ```
3. **Audit & netralisasi akun placeholder dosen lama (`*@dosen.local`):**
   ```bash
   podman compose -f compose.prod.yaml exec web php artisan obe:audit-placeholder-dosen --dry-run
   # Tinjau daftar akun, lalu netralkan akun berpassword lemah/placeholder:
   podman compose -f compose.prod.yaml exec web php artisan obe:audit-placeholder-dosen --neutralize
   ```
4. **Matikan mode visibilitas MK lama tanpa pemetaan pengampu:**
   Setelah verifikasi pemetaan `mk_pengampu` lengkap, ubah di `.env`:
   ```dotenv
   SIMPOBE_LEGACY_UNMAPPED_MK_VISIBLE=false
   ```
   Lalu muat ulang container aplikasi agar cache config dibangun ulang:
   ```bash
   podman compose -f compose.prod.yaml up -d --force-recreate web worker scheduler
   ```

## 5. Backup & Restore Database

### Backup

Gunakan [`scripts/backup-db.sh`](../scripts/backup-db.sh) dengan menunjuk container DB produksi:

```bash
SIMPOBE_DB_CONTAINER=simpobe-prod-db ./scripts/backup-db.sh /var/backups/simpobe
```

*(Tambahkan `SIMPOBE_CONTAINER_ENGINE=docker` bila VPS menggunakan Docker. Password dikirim via env `MYSQL_PWD`, tidak muncul di daftar proses.)*

### Restore

```bash
set -a && source .env && set +a
export MYSQL_PWD="${DB_PASSWORD}"
gunzip -c /var/backups/simpobe/simpobe_personal_YYYYMMDD_HHMMSS.sql.gz \
  | podman exec -i -e MYSQL_PWD simpobe-prod-db mariadb -u"${DB_USERNAME}" "${DB_DATABASE}"
unset MYSQL_PWD
```

## 6. Rollback

1. Selalu simpan backup DB dan catat tag image sebelumnya (`RELEASE_TAG` lama) sebelum rilis baru.
2. Untuk kembali ke image sebelumnya:
   ```bash
   SIMPOBE_IMAGE="localhost/simpobe-prod:<TAG_LAMA>" podman compose -f compose.prod.yaml up -d
   ```
3. Jika rilis baru mengubah skema DB dan perlu dikembalikan penuh, hentikan `web`, `worker`, `scheduler`, lakukan restore dari file `.sql.gz` prarilis (bagian 5), lalu jalankan ulang stack dengan `<TAG_LAMA>`.

## 7. Peringatan Volume DB Lama (`ALTER USER`)

Variabel `MARIADB_PASSWORD` dan `MARIADB_ROOT_PASSWORD` pada image MariaDB **hanya berlaku saat volume `simpobe_db_data` dibuat pertama kali**. Jika volume DB lama dipakai ulang dan Anda mengganti `DB_PASSWORD` di `.env`, autentikasi DB akan gagal sampai password diperbarui manual di MariaDB:

```bash
podman exec -it simpobe-prod-db mariadb -uroot -p -e \
  "ALTER USER '<DB_USERNAME>'@'%' IDENTIFIED BY '<password-baru>'; FLUSH PRIVILEGES;"
```

Sesuaikan `<DB_USERNAME>` dan `<password-baru>` dengan nilai di `.env`, lalu restart container `web`, `worker`, dan `scheduler`.
