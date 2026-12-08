# Kontrol pemulihan PHP-FPM

Halaman `/settings-whatsapp-gateway` menyediakan status PHP-FPM dan tombol **Aktifkan PHP-FPM** untuk Admin/Super Admin. Field status menunjukkan container aktif dan kesiapan respons API. Tombol aktif hanya saat container berhenti; tidak tersedia tindakan stop/restart atau pemilihan container.

Pemulihan memakai endpoint same-origin `/service-control/php-fpm` (GET) dan `/service-control/php-fpm/start` (POST). Apache meneruskannya ke service host `simanis-service-control` pada `127.0.0.1:8031`. Service tetap berjalan saat container PHP mati, sehingga tidak memanggil Laravel untuk autentikasi atau aktivasi.

## Autentikasi dan batas akses

- Gunakan bearer token login SIMANIS yang masih valid, bernama `token-auth`, dengan kemampuan `*` dan role Admin/Super Admin yang diperiksa ulang dari database. Cookie atau role frontend saja tidak cukup.
- Token di-hash SHA-256 sebelum diteruskan melalui stdin ke helper autentikasi. Token mentah tidak masuk argv, URL, jurnal, atau respons.
- Helper membaca `personal_access_tokens` dan `users` melalui MySQL lokal. Token yang dihapus, token kedaluwarsa jika kolom `expires_at` tersedia, token Word yang dibatasi, dan Asisten ditolak.
- Kebijakan kedaluwarsa global Sanctum saat ini `null`; helper mengikuti field kedaluwarsa token individual apabila tersedia. Bila kebijakan Sanctum berubah, sesuaikan helper juga.
- Service berjalan sebagai `www-data`, tanpa akses Docker umum. Sudo hanya mengizinkan helper autentikasi tanpa argumen dan helper kontrol dengan argumen tetap `status`/`start` untuk container `simanis-php83-fpm`.
- Listener hanya loopback; akses browser melalui Apache. Tidak ada CORS publik, permintaan lintas origin ditolak, dan rate dibatasi.
- Apache, MySQL, Docker, dan sesi login admin yang masih valid tetap dibutuhkan. Jika belum login ketika PHP mati, administrator server perlu mengaktifkan PHP lewat terminal.

## Instalasi awal

Berlaku pada server SIMANIS yang sudah memiliki `/root/.my.cnf`, database `backendnotaris`, sudo, Python 3.6+, Docker, dan vhost frontend Apache. Gunakan koneksi SSH root yang biasa digunakan untuk deploy.

1. Salin isi direktori ini ke `/var/tmp/simanis-service-control-release/`.
2. Jalankan `bash /var/tmp/simanis-service-control-release/install.sh`.
3. Pasang build frontend yang sesuai. Pengaturan endpoint memakai origin frontend, bukan port API Laravel.

Installer pertama kali menyimpan vhost lama di `/var/backups/simanis/service-control-20261208/`, mengaktifkan `proxy_http`, memvalidasi sudoers/Apache, dan memasang systemd service otomatis. Installer menolak menimpa instalasi yang sudah ada. Untuk pembaruan berikutnya, backup file terpasang dahulu, pasang hanya file yang berubah, validasi konfigurasi, lalu restart service kontrol.

Jika pemasangan gagal, installer mengembalikan vhost dan menghentikan service kontrol. Untuk rollback sesudah instalasi berhasil, hentikan/nonaktifkan `simanis-service-control`, kembalikan vhost dari backup dengan path yang dicatat pada `frontend-vhost-path`, validasi Apache, lalu reload Apache. PHP-FPM tidak perlu dihentikan. Simpan backup frontend di `/var/backups/simanis/`, bukan menambah direktori `frontendnotaris-before-*` di `/var/www`.

## Verifikasi

- `python3 -m unittest discover -s deploy/service-control -p 'test_*.py'` menjalankan tes kebijakan token dan HTTP recovery terisolasi.
- Anonymous GET/POST harus menghasilkan 401 dan tidak menjalankan kontrol.
- Admin login: status tampil, tombol dinonaktifkan ketika PHP aktif.
- Uji keadaan mati hanya pada node cadangan yang tidak memegang VIP. Siapkan `docker start simanis-php83-fpm` sebagai pemulihan otomatis. Tidak perlu menghentikan PHP server utama untuk pengujian.

Pada rollout 8 Desember 2026, tes Python dan browser komponen Vue lolos. Pada node `.10`, PHP dihentikan sebentar: endpoint kontrol dan autentikasi admin tetap tersedia, helper berhasil mengaktifkannya kembali, dan API kembali 401 untuk akses anonim. Node `.11` tetap melayani produksi. Tidak ada perubahan pada MinIO maupun datanya.
