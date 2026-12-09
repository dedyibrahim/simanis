# Tampilan login SIMANIS

Admin dan Super Admin dapat membuka **Pengaturan → Tampilan Login** (`/settings-tampilan-login`).

- Pilih foto JPG, PNG, atau WebP maksimal **2 MB**, resolusi maksimal 6000 × 6000 piksel.
- Atur fokus foto: atas, tengah, atau bawah. Preview memperlihatkan potongan foto dan typography sebelum disimpan.
- Ubah judul (Enter untuk baris baru), deskripsi, dan pesan penutup. Teks diperlakukan sebagai teks biasa, bukan HTML.
- **Preview halaman login** membuka tampilan penuh tanpa logout untuk Admin/Super Admin; form login dinonaktifkan selama preview.
- Klik **Simpan tampilan** untuk menerapkan perubahan ke halaman login semua pengguna.
- **Gunakan foto bawaan** lalu simpan untuk kembali ke foto kantor sebelumnya; **Batalkan perubahan** mengembalikan seluruh form ke pengaturan yang tersimpan.

Panel login memakai ikon dokumen, agenda, dan arsip yang sesuai dengan modul SIMANIS. Pada layar kecil, foto dan judul ditempatkan di atas form; desktop menampilkan dua panel. Pengaturan foto tidak mengubah alur autentikasi, OTP WhatsApp, atau redirect setelah login.

## Penyimpanan dan akses

Migrasi tambahan: `2026_12_09_090000_create_login_appearances_table.php`.

Tabel singleton `login_appearances` menyimpan teks, posisi foto, pelaku perubahan, serta foto branding dengan ukuran terbatas. Foto disimpan sebagai base64 di kolom longText agar otomatis mengikuti replikasi database kedua node HA; tidak bergantung pada sinkronisasi folder upload dan tidak mengubah MinIO atau dokumen client. Maksimum 2 MB menghasilkan payload penyimpanan sekitar 2,8 MB.

- `GET /api/public/login-appearance`: metadata publik tanpa payload foto, identitas admin, atau kredensial.
- `GET /api/public/login-appearance/photo/{sha256}`: gambar publik bertipe JPEG/PNG/WebP; ETag dan cache URL berdasarkan hash. Endpoint ini hanya melayani foto branding yang sedang aktif.
- `POST /api/auth/login-appearance`: multipart foto dan teks; wajib autentikasi Admin/Super Admin. Asisten dan Arsip ditolak di server. SVG serta format nonfoto ditolak.

Jika belum ada pengaturan, foto dan teks bawaan dipakai. Bila metadata API tidak tersedia, form login tetap tampil dengan branding bawaan. Foto yang dipilih memang akan tampil pada halaman masuk tanpa login.

## Validasi dan deployment

`LoginAppearanceTest` memeriksa pembatasan role, metadata publik, upload dan tipe gambar, batas ukuran/dimensi, penggantian teks tanpa kehilangan foto, ETag/304, serta pemulihan foto bawaan. Uji browser memakai API login dan save tiruan supaya tidak mengirim OTP sungguhan. Tampilan desktop/mobile serta preview admin diperiksa melalui screenshot.

Backup database dan berkas sebelum migrasi. Pada HA, jalankan migrasi hanya pada primary lalu pastikan tabel ada di standby sebelum memasang aplikasi. Rollback aplikasi dapat mempertahankan tabel tambahan; jangan menghapus tabel setelah pengguna mengunggah foto tanpa backup.