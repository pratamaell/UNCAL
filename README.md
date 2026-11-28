# UNCAL — UMKM Navigator Culinary and Local Tourism

UNCAL adalah aplikasi mobile-first untuk menemukan wisata lokal dan usaha warga. Aplikasi memakai PHP Native 8.1+, PostgreSQL, MVC, dan Service Layer tanpa Laravel atau Composer. Untuk deployment publik, gunakan PHP 8.2+ bila tersedia.

## Kebutuhan

- PHP 8.1+ dengan ekstensi `pdo_pgsql`, `mbstring`, `fileinfo`, dan `openssl`.
- PostgreSQL 14+.
- Apache `mod_rewrite` untuk deployment; document root harus diarahkan ke `public/`.

## Instalasi baru

1. Salin `.env.example` menjadi `.env`, buat `APP_KEY` acak yang panjang, lalu isi kredensial PostgreSQL, domain HTTPS, dan SMTP.
2. Buat database: `php database/create_database.php` (user PostgreSQL harus punya hak membuat database).
3. Jalankan `php database/migrate.php` untuk membuat skema dan kategori awal.
   Migrations `009_admin_listing_archive.sql` dan `010_umkm_coordinates.sql` menambahkan arsip listing serta koordinat untuk listing UMKM. Jalankan ulang perintah migrate setelah mengambil pembaruan ini.
4. Buat admin pertama dengan `php database/create_admin.php`; seed contoh tempat dengan `php database/seed.php`.
5. Jalankan server lokal: `php -S 127.0.0.1:8000 -t public public/index.php`.
6. Buka `http://127.0.0.1:8000`.

Di Windows dengan Laragon pada `C:\laragon`, Anda juga bisa membuka `jalankan-uncal.bat` dengan klik dua kali. File ini memilih PHP dari `C:\laragon\bin\php\php-*` dan mengaktifkan ekstensi PostgreSQL. Biarkan jendela hitamnya tetap terbuka selama menggunakan web. Jika port 8000 sedang dipakai, tutup server lama atau ganti port pada file BAT tersebut. Pastikan PostgreSQL sudah dijalankan dari menu Laragon atau layanan Windows.

Untuk mengirim tautan reset kata sandi admin ke driver email yang aktif, jalankan `php database/create_admin_reset.php admin@uncal.id`.

Jika `PDO::getAvailableDrivers()` belum menampilkan `pgsql`, aktifkan `extension=pdo_pgsql` dan `extension=pgsql` di `php.ini`, lalu restart PHP/Apache. Pada XAMPP yang menyediakan ekstensi tetapi belum mengaktifkannya, tambahkan `-d extension=pdo_pgsql` ke setiap perintah PHP, misalnya `php -d extension=pdo_pgsql database/create_database.php`, `php -d extension=pdo_pgsql database/migrate.php`, dan `php -d extension=pdo_pgsql -S 127.0.0.1:8000 -t public public/index.php`.

Untuk konfigurasi XAMPP produksi/staging, buat nilai rahasia dengan `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` dan salin ke `APP_KEY`. Mulai PostgreSQL dari panel/service hosting sebelum menjalankan migration atau membuka halaman yang mengambil data.

File `database/migrations/001_initial_schema.sql` mengikuti ERD yang dikirim: `users`, `admin`, `kategori`, `tempat_wisata`, `umkm`, `ulasan`, dan `favorit`. Migrations `002` dan `003` menambahkan kolom dan fitur UNCAL. Jika database sudah lebih dulu dibuat dari SQL ERD tersebut, jalankan `php database/migrate.php`; runner mengenali tabel ERD sebagai baseline dan melanjutkan migrations berikutnya.

## Panduan deployment publik (Render + Supabase)

Panduan ini memakai **Render untuk menjalankan PHP** dan **Supabase untuk PostgreSQL**. Ini lebih cocok untuk aplikasi PHP Native daripada meng-host seluruh aplikasi di Vercel: PHP di Vercel menggunakan runtime komunitas dan filesystem Function hanya dapat ditulis sementara, sedangkan aplikasi UNCAL memakai front controller Apache, session, dan upload file lokal. Hosting gratis ini cocok untuk demo/tugas dan uji coba, belum setara hosting produksi dengan uptime serta backup terjamin.

### Batas paket gratis yang perlu diketahui

- Render Free dapat menghentikan layanan setelah 15 menit tanpa trafik; permintaan selanjutnya menunggu proses bangun kembali (cold start). Paket gratis memberi batas jam layanan dan layanan dapat restart. Disk lokalnya tidak persisten.
- Supabase Free memberi kuota database terbatas (saat panduan ini ditulis 500 MB/project), dapat menjeda project yang sangat sepi selama 7 hari, dan tidak menyertakan backup database otomatis yang dapat diunduh. Buat backup SQL sendiri secara berkala.
- **Penting untuk foto:** saat ini foto listing, ulasan, profil dan bukti akses disimpan oleh `Uploader` ke filesystem aplikasi. File tersebut dapat hilang pada restart/redeploy Render. Sebelum menerima upload sungguhan dari publik, pindahkan penyimpanan foto publik ke object storage (mis. Supabase Storage) dan bukti sensitif ke bucket privat dengan akses terkontrol, atau gunakan host/disk persisten. Deploy gratis di bawah ini paling aman untuk demo tanpa upload data penting.

Baca batas yang terbaru di [Render Free](https://render.com/docs/free), [Supabase Free project pausing](https://supabase.com/docs/guides/platform/free-project-pausing), dan [Supabase backups](https://supabase.com/docs/guides/platform/backups).

### Yang disiapkan

1. Akun GitHub dan repository **private** untuk kode UNCAL.
2. Akun Render dan Supabase.
3. PHP 8.1+ CLI lokal dengan `pdo_pgsql`, `mbstring`, `fileinfo`, dan PostgreSQL client (`psql` opsional). Deployment publik disarankan memakai PHP 8.2+.
4. SMTP dari penyedia email untuk verifikasi akun dan reset password. Gunakan kredensial SMTP khusus aplikasi, bukan password akun email pribadi.
5. (Opsional) Domain sendiri. Untuk percobaan, gunakan URL `*.onrender.com` dahulu.

### 1. Siapkan kode GitHub

Jadikan folder `uncal-web-public-index-php-front` sebagai root repository: di root harus ada `Dockerfile`, `docker-entrypoint.sh`, `README.md`, `.env.example`, `public/`, `app/`, dan `database/`.

```powershell
cd C:\lokasi\ke\uncal-web-public-index-php-front
git init
git add .
git status
git commit -m "Siapkan UNCAL untuk deployment"
git branch -M main
git remote add origin https://github.com/USERNAME/uncal-web.git
git push -u origin main
```

Buat repository GitHub terlebih dahulu, lalu ganti `USERNAME` dengan nama akunmu. Sebelum `git add`, pastikan `.env` **tidak** masuk daftar file. `.gitignore` proyek sudah mengecualikannya; jangan pernah commit password database, SMTP, OAuth, atau `APP_KEY`.

### 2. Buat PostgreSQL di Supabase

1. Buat project baru di Supabase, pilih region yang dekat dengan server Render yang nanti dipilih, simpan password database di password manager.
2. Setelah project siap, buka **Project Settings → Database → Connect**. Pilih **Session pooler** jika koneksi direct tidak dapat dijangkau dari host (pooler session menyediakan opsi IPv4).
3. Catat host, port, nama database, username, dan password dari connection details. Bentuk username pooler umumnya `postgres.<project-ref>`; ikuti nilai yang ditampilkan dashboard, jangan menebak.
4. Jangan membuat tabel dari `database.sql`/seed lama secara manual bila menggunakan migration proyek ini. Skema aktif dibuat oleh `database/migrate.php`.

### 3. Jalankan migration ke database online

Buat `.env` lokal dari template:

```powershell
Copy-Item .env.example .env
```

Isi `.env` lokal sementara dengan detail pooler Supabase. Atur `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan `DB_SSLMODE=require`. Jangan kirim isi `.env` ke chat atau commit ke Git.

Pastikan PHP CLI yang dipakai memiliki driver PostgreSQL:

```powershell
php -m | Select-String 'PDO|pgsql|mbstring'
```

Kemudian jalankan migration satu kali:

```powershell
php database/migrate.php
```

Perintah harus berakhir dengan pesan `Berhasil: ...` untuk setiap migration dan tanpa pesan `Gagal`. Jika PHP-mu ada di Laragon, jalankan perintah memakai executable PHP Laragon yang sudah terverifikasi memiliki `pdo_pgsql`. Pastikan database terlihat melalui Supabase **Table Editor**.

Buat admin pertama terhadap database Supabase yang sama:

```powershell
php database/create_admin.php
```

Masukkan nama, email admin, dan password kuat saat diminta. Jalankan dari terminal pribadi, bukan dari browser. Hindari `database/seed.php` di database publik kecuali memang ingin mempublikasikan data contoh.

### 4. Deploy aplikasi ke Render

1. Pastikan file `Dockerfile` dan `docker-entrypoint.sh` dari proyek ikut ter-push ke GitHub.
2. Di Render pilih **New → Web Service**, hubungkan GitHub, pilih repository dan branch `main`.
3. Pilih **Docker** sebagai runtime/environment, region dekat Supabase, lalu paket **Free** untuk demo. Root directory biarkan kosong jika repository berisi proyek langsung di root.
4. Di bagian **Environment** tambahkan variable berikut (isi nilai rahasia di dashboard Render, tidak di file kode):

| Key | Nilai |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | String acak minimal 64 karakter hex; buat dengan `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` |
| `APP_URL` | URL service Render, contoh `https://uncal-bogor.onrender.com` |
| `DB_HOST` | Host session pooler dari Supabase |
| `DB_PORT` | Port session pooler dari Supabase |
| `DB_DATABASE` | Biasanya `postgres`, periksa connection details |
| `DB_USERNAME` | Username persis dari Supabase |
| `DB_PASSWORD` | Password database Supabase |
| `DB_SSLMODE` | `require` |
| `MAIL_DRIVER` | `smtp` |
| `MAIL_HOST` | Host SMTP penyedia email |
| `MAIL_PORT` | Biasanya `587` untuk TLS, ikuti provider |
| `MAIL_ENCRYPTION` | `tls` (sesuaikan dengan provider) |
| `MAIL_USERNAME` | Username SMTP |
| `MAIL_PASSWORD` | Password/token SMTP |
| `MAIL_FROM_ADDRESS` | Alamat pengirim yang diizinkan provider |
| `MAIL_FROM_NAME` | `UNCAL` |

`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI` hanya diisi bila fitur Google OAuth memang diaktifkan. Callback harus memakai URL publik final dan path callback yang sama dengan route aplikasi. `APP_URL` harus URL HTTPS Render, bukan `localhost`.

5. Klik **Create Web Service** dan pantau tab **Events/Logs** sampai status deploy sukses. Build awal mungkin beberapa menit.
6. Buka URL publik Render melalui HTTPS. Karena service gratis tidur saat idle, buka ulang/beri waktu bila permintaan pertama lambat.

### 5. Tes setelah deploy

- Beranda, aset CSS/JS, gambar, dan URL bersih (contoh `/jelajah`) terbuka tanpa 404 server.
- Login admin dengan akun yang dibuat di langkah 3, lalu logout. Hapus/ganti password sementara yang dipakai saat setup jika dibutuhkan.
- Daftar akun wisatawan/pengelola, pastikan email verifikasi benar-benar sampai dan tautannya kembali ke domain Render.
- Coba pencarian, detail, favorit, ulasan dan satu alur moderasi di akun uji. Jangan gunakan akun/data pribadi orang lain untuk uji coba.
- Pastikan halaman error tidak menampilkan stack trace, `APP_DEBUG=false`, dan koneksi database memakai SSL.
- Periksa Render Logs dan Supabase Table Editor jika ada kegagalan. Hapus akun/data uji yang tidak diperlukan sebelum membagikan tautan.

### 6. Domain sendiri (opsional)

Tambahkan domain dari **Settings → Custom Domains** service Render, ikuti record DNS yang ditampilkan Render di panel penyedia domain, tunggu validasi/TLS selesai, kemudian ubah `APP_URL` menjadi `https://domainkamu`. Perbarui callback Google OAuth dan daftar URL SMTP/provider apabila digunakan. Jangan aktifkan HSTS manual sebelum HTTPS domain sudah valid.

### 7. Backup dan pemeliharaan

Free plan Supabase tidak menyediakan backup database otomatis yang dapat diunduh. Simpan dump di lokasi privat di komputermu (jangan masukkan ke repository):

```powershell
pg_dump "host=HOST port=PORT dbname=postgres user=USERNAME sslmode=require" --format=custom --file="uncal-backup.dump"
```

`pg_dump` akan meminta password bila tidak disediakan lewat environment. Jangan menaruh password di command history. Simpan backup terenkripsi di tempat lain dan sesekali uji pemulihan ke database kosong. Pantau kuota Supabase, status pause, Render logs, SMTP deliverability, serta foto storage. Ubah password/secret jika pernah tidak sengaja masuk Git.

### Catatan mengenai Vercel

Vercel dapat menjalankan PHP melalui runtime komunitas, tetapi bukan runtime PHP resmi dan function filesystem bersifat read-only kecuali area sementara. Karena itu Vercel bukan jalur pertama yang direkomendasikan untuk aplikasi ini. Referensi: [Vercel supported runtimes](https://vercel.com/docs/functions/runtimes).

## Fitur yang tersedia

- Pendaftaran wisatawan dan pengelola, masuk/keluar, kata sandi ter-hash, token verifikasi email, serta driver email log atau SMTP.
- Jelajah listing terverifikasi dengan pencarian dan filter jenis, kategori, kecamatan, dan batas budget.
- Halaman detail, rating dan ulasan dengan satu ulasan per pengguna per tempat, pelaporan ulasan, favorit, serta tautan rute Google Maps.
- Pembuatan listing oleh pengelola dan antrean persetujuan admin.
- Admin dapat mengelola nama kategori, meninjau katalog dan detail listing, serta mengarsipkan/memulihkan listing. Kategori yang sudah dipakai listing tidak dapat dihapus.
- Laporan agregat memuat sebaran listing per kecamatan, tren ulasan terbit dan kunjungan selama enam bulan, kategori, serta listing populer; laporan dapat diekspor sebagai CSV.
- Preferensi kategori/budget/lokasi dan pemeringkatan rekomendasi (+40 kategori, +30 budget, +20 kecamatan, +10 rating minimal 4).
- Status keramaian dengan batas kesegaran 24 jam, maksimal tiga alternatif saat tempat berstatus Padat, dan penghitung Dilihat/Rute dibuka yang mengabaikan bot, pemilik, admin, serta deduplikasi Dilihat 30 menit per sesi.
- Kriteria ekowisata dihitung oleh PostgreSQL; label hanya terbit jika kelima kriteria bernilai benar.
- Validasi CSRF pada mutasi, prepared statement PDO, escape output HTML, session cookie HttpOnly/SameSite, dan upload gambar JPG/PNG/WebP maksimal 5 MB melalui `Uploader`.

## Antarmuka dan data contoh

- Antarmuka mobile-first memakai palet, tipografi Plus Jakarta Sans, ikon, ilustrasi masuk, dan pola navigasi dari `UNCAL.zip` melalui `public/assets/css/uncal-reference.css` dan `public/assets/css/uncal-compat.css`.
- Ikon navigasi menggunakan SVG lokal dari Lucide Icons; atribusi dan lisensi ISC disertakan di `public/assets/img/LUCIDE-LICENSE.txt`. Sumber: https://lucide.dev/.
- Jalankan `php database/seed.php` untuk menambahkan contoh tempat serta foto dari `public/uploads/listing/`. Seed aman dijalankan ulang dan tidak menghapus data pengguna.
- Navigasi beradaptasi dengan lebar layar: bilah bawah pada ponsel, rail yang bisa diperlebar di tablet, dan sidebar terbuka yang dapat diciutkan di laptop. Preferensi collapse disimpan di browser.
- Jelajah menyediakan filter melalui bottom sheet agar form tetap mudah dipakai di layar ponsel.
- Dasbor admin merangkum katalog dan memisahkan antrean listing, ulasan lama yang masih menunggu moderasi, revisi, permintaan akses, serta laporan. Ulasan baru yang lolos blocklist langsung tayang; kata yang terblokir ditolak saat dikirim.
- Ruang pengelola hanya menampilkan listing yang sudah ditautkan ke akun tersebut, beserta statistik, pengelolaan operasional/produk, dan pembaruan info keramaian. Listing baru otomatis ditautkan ke akun pembuatnya dan menunggu persetujuan admin sebelum diterbitkan. Untuk listing katalog yang sudah ada, pengelola dapat meminta akses dengan mengunggah foto bukti lokasi dan kontak aktif; admin memverifikasi permintaan sebelum menautkan listing ke akun. Ini tidak memindahkan hak milik usaha.
- Aksi tulis wisatawan (favorit, ulasan, dan laporan) serta onboarding memerlukan email terverifikasi. Membaca katalog dan detail tetap terbuka.
- Admin hanya dapat menerbitkan listing yang memiliki koordinat latitude/longitude dan minimal satu foto. Aksi hapus admin adalah arsip yang dapat dipulihkan, untuk menjaga ulasan dan jejak data.
- Jalankan `php database/migrate.php` agar seluruh migrasi fitur pengelola diterapkan.

### Batasan integrasi

- Notifikasi badge diperbarui dengan polling saat aplikasi terbuka (bukan push notification/WebSocket).
- Email SMTP dan Google OAuth memerlukan kredensial serta callback URL dari penyedia masing-masing; keberhasilan pengiriman/login harus diuji pada domain publik.
- Admin dapat membuat dan mengubah informasi listing katalog secara langsung; tindakan tersebut dicatat di riwayat keputusan. Listing yang dibuat admin tidak otomatis ditautkan ke akun pengelola.

## Email

Default `MAIL_DRIVER=log` menulis tautan verifikasi ke `storage/logs/mail.log`. Untuk SMTP, atur `MAIL_DRIVER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION` (`tls` atau `ssl`), username, password, dan alamat pengirim di `.env`.

## Mode maintenance

Set `MAINTENANCE_MODE=true` di `.env` lokal atau environment variables hosting untuk menampilkan halaman maintenance UNCAL dan mengirim status HTTP 503. Set kembali ke `false` setelah pemeliharaan selesai. Asset statis tetap dapat dimuat agar ilustrasi dan gaya halaman tampil. Route `/maintenance` juga tersedia untuk melihat desain saat mode sedang nonaktif.

## Sebelum dibuka untuk umum

Kode lokal tidak bisa menjamin “100% siap” tanpa uji pada domain, TLS, konfigurasi PHP, database, email, dan beban hosting yang akan dipakai. Selesaikan daftar ini di lingkungan staging/produksi:

- Atur document root tepat ke `public/`, aktifkan Apache `mod_rewrite`, PHP 8.2+ beserta ekstensi yang tercantum, dan pasang sertifikat TLS aktif. Jalankan di PHP-FPM/Apache produksi, bukan server bawaan `php -S`.
- Isi `APP_KEY` dengan rahasia acak minimal 32 byte; gunakan `APP_DEBUG=false`, URL HTTPS final, password database kuat, dan akun PostgreSQL dengan hak minimum. Jangan gunakan akun superuser `postgres` untuk aplikasi produksi.
- Konfigurasikan SMTP dan uji email verifikasi, reset kata sandi, serta deliverability. `MAIL_DRIVER=log` hanya untuk pengembangan.
- Buat backup database terjadwal dan lakukan uji pemulihan. Pantau `storage/logs/php-error.log`, kapasitas disk, dan kegagalan pengiriman email.
- Pastikan direktori `storage/logs`, `storage/cache`, dan `public/uploads` dapat ditulis oleh user PHP.
- Uji seluruh alur sebagai pengunjung, wisatawan, pengelola, dan admin di staging: pendaftaran/verifikasi, lupa sandi, pencarian/filter, favorit, ulasan/laporan, pembuatan/perubahan listing, moderasi, status keramaian, serta tampilan ponsel/tablet/desktop.
- Sahkan kebijakan privasi, syarat penggunaan, kontak bantuan, dasar pemrosesan data, dan masa retensi sebelum publikasi.

Login membatasi 5 kegagalan per alamat IP dalam jendela 15 menit menggunakan file di `storage/cache`; untuk beberapa server aplikasi, pindahkan penyimpanan pembatas ke cache bersama (misalnya Redis) atau gateway rate limit.

## Keamanan deployment

- Jangan commit `.env` atau menaruh kredensial di source control.
- Arahkan web server hanya ke folder `public/`; jangan mengekspos `app/`, `bootstrap/`, `config/`, `database/`, atau `storage/`.
- Pastikan user web dapat menulis ke `storage/logs` serta `public/uploads` dan subfoldernya.
- Atur proxy agar meneruskan koneksi HTTPS dengan benar sehingga cookie sesi memiliki flag `Secure`; aktifkan HSTS pada web server hanya setelah HTTPS dipastikan berjalan.
- `database/create_admin.php` hanya untuk dijalankan lewat CLI.

## Struktur

- `public/`: front controller, rewrite, aset, dan folder upload.
- `bootstrap/`, `config/`: inisialisasi, `.env`, konfigurasi app/database/mail.
- `app/Core`, `app/Contracts`, `app/Middleware`: mini-framework dan kontrol akses.
- `app/Models`, `app/Services`, `app/Controllers`, `app/Mail`: lapisan data, business rules, HTTP, dan pengiriman email.
- `views/`: halaman dan komponen antarmuka.
- `database/migrations/`: skema PostgreSQL berurutan; `database/migrate.php` menjalankannya satu kali.
