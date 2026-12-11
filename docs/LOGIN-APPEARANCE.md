# Kolase login dan ulang tahun karyawan

## Pengaturan kolase

Admin/Super Admin membuka **Pengaturan → Tampilan Login** (`/settings-tampilan-login`). Tambahkan foto tanpa batas jumlah, atur urutan dengan tombol panah, lalu pilih fokus atas/tengah/bawah pada setiap foto. Preview mengikuti perubahan sebelum disimpan. Satu foto tetap ditampilkan utuh; tanpa pilihan foto, gambar bawaan dipakai.

Setiap foto menerima JPG, PNG, atau WebP maksimal 2 MB dan 6000 × 6000 piksel. Foto baru diunggah bertahap dengan indikator progres. Foto tersimpan dapat dipertahankan tanpa diunggah ulang. Setiap unggahan aman untuk diulang; penghapusan dan urutan akhir disimpan dalam satu transaksi setelah unggahan selesai.

Foto tunggal yang sudah disimpan sebelum pembaruan otomatis menjadi foto pertama kolase. Teks judul, deskripsi, pesan penutup, dan preview penuh tanpa logout tetap tersedia.

## Tanggal lahir dan foto karyawan

Buka **Account Settings / Data User** (`/pages/account-settings`). Admin/Super Admin dapat:

- Mengisi tanggal lahir langsung pada baris karyawan, lalu klik **Simpan tanggal**. Jalur ini juga berlaku untuk level lama/Notaris tanpa mengubah role mereka.
- Mengisi atau mengubah tanggal lahir melalui dialog Tambah/Edit User.
- Mengosongkan tanggal untuk menghentikan ucapan ulang tahun pengguna tersebut.
- Menggunakan **Upload Foto** pada data karyawan untuk memasang foto profil yang dipakai dalam ucapan.

Tanggal lahir opsional, harus tanggal kalender valid dan tidak boleh di masa depan. Akun lama tidak diberi tanggal lahir perkiraan. Asisten/Arsip tidak dapat mengubah tanggal lahir, termasuk miliknya sendiri dan termasuk melalui request langsung. Request akun dari client lama yang tidak menyertakan tanggal lahir mempertahankan nilai tersimpan.

Tanggal lahir lengkap disembunyikan dari serialisasi User biasa. Hanya daftar karyawan untuk Admin/Super Admin yang memuatnya untuk keperluan pengisian. API pengubahan tanggal khusus tidak mengubah nama, role, atau atribut akun lainnya.

## Perayaan di login

Login menampilkan ucapan **Selamat ulang tahun**, nama, foto profil, dan konfeti yang terus berulang selama ucapan tampil untuk seluruh karyawan aktif yang tanggal/bulan lahirnya sama dengan hari ini. Semua level dicakup, termasuk Notaris. Jika lebih dari satu orang berulang tahun, semuanya ditampilkan; jika foto belum ada, inisial menjadi pengganti.

Pemilihan hari menggunakan **Asia/Jakarta**. API publik hanya mengirim nama dan URL foto orang yang berulang tahun hari itu; tidak mengirim tahun lahir, usia, email, ID akun, atau tanggal lahir lengkap. Token URL foto berlaku untuk tanggal berjalan. Pada hari lain, endpoint foto tersebut mengembalikan 404.

Halaman mengecek perubahan setiap menit ketika tab terlihat, saat kembali ke tab, dan pada pergantian hari. Ucapan lama dihapus saat kedaluwarsa, termasuk bila API sedang tidak tersedia. Kegagalan fitur ulang tahun tidak menghalangi login/OTP. Konfeti berjalan satu kali dan dinonaktifkan untuk perangkat dengan preferensi reduced motion. Tanggal 29 Februari dicocokkan tepat pada 29 Februari; tidak digeser ke 28 Februari pada tahun biasa.

## Teknis dan deployment

Migrasi tambahan: `2026_12_09_120000_add_employee_birthdays_and_login_collage.php`. Migrasi menambahkan `users.birth_date` nullable dan tabel `login_appearance_photos`, serta menyalin foto login lama jika tersedia. `login_appearances` tetap menyimpan pengaturan typography.

Foto kolase disimpan per baris dalam database untuk mengikuti replikasi HA. Ukuran per foto dibatasi agar payload base64 berada di bawah batas paket MySQL kantor. Foto ulang tahun menggunakan file profil existing di `public/foto`; endpoint tidak menerima nama file dari pengguna dan memvalidasi MIME gambar. Penyimpanan dokumen dan MinIO tidak diubah.

Endpoint:

- `GET /api/public/login-appearance`: metadata kolase dan teks, tanpa payload gambar/identitas admin.
- `GET /api/public/login-appearance/photo/{hash}`: foto kolase dengan cache berdasarkan hash.
- `POST /api/auth/login-appearance`: pengaturan teks dan kolase, khusus Admin/Super Admin.
- `GET /api/public/birthdays`: nama dan foto ulang tahun hari berjalan.
- `GET /api/public/birthdays/photo/{token}`: foto profil peserta ulang tahun hari berjalan.
- `POST /api/auth/user/UpdateBirthDate`: pengisian tanggal lahir saja, khusus Admin/Super Admin.
- `POST /api/auth/user/SaveAccount`: pengisian tanggal lahir melalui formulir akun; aturan akses yang sama diterapkan.

Backup database serta aplikasi sebelum migrasi. Pada HA, jalankan migrasi pada primary saja dan pastikan schema direplikasi sebelum rilis standby. Rollback aplikasi dapat mempertahankan schema tambahan. Jangan menghapus tabel foto/tanggal lahir setelah ada pengisian tanpa backup.

Validasi meliputi migrasi foto lama, multi-upload/urutan/penghapusan/rollback, pembatasan role, kerahasiaan payload tanggal lahir, pergantian hari Jakarta, 29 Februari, token foto harian, serta regresi manajemen arsip/nomor/tanggal. Uji browser memakai data tiruan, mencakup desktop/mobile, beberapa ulang tahun, konfeti/reduced motion, input tanggal admin, dan kedaluwarsa otomatis.

## Kalender dan ucapan WhatsApp ulang tahun

Kalender internal SIMANIS menampilkan ulang tahun tahunan seluruh karyawan aktif dari Data User, tanpa usia/tahun lahir. Penanda berwarna merah muda dan tidak dapat diedit/dihapus sebagai agenda biasa; perbarui tanggal lahir di Data User. Kelahiran 29 Februari hanya muncul pada tahun kabisat. Kalender publik tidak memuat daftar ulang tahun.

Scheduler menjalankan `birthdays:send-greetings` setiap lima menit antara 07.00 dan 10.59 WIB. Ucapan pertama dikirim mulai 07.00, dengan kesempatan mengejar jika server sempat mati pada pagi itu. Hanya MySQL primary writable yang mengirim. Penerima adalah karyawan aktif yang berulang tahun hari itu dan memiliki nomor WA. Tidak ada pengiriman ke grup/admin lain.

Tabel `birthday_greetings` memiliki kunci unik user/tahun. Pengiriman diklaim sebelum menghubungi gateway, sehingga proses bersamaan/failover tidak mengulang pesan. Status `sent`, `failed`, atau `processing` dapat diperiksa petugas. Kegagalan/timeout tidak diulang otomatis karena gateway mungkin sudah menerima pesan; periksa riwayat WhatsApp sebelum penanganan manual. Pemeriksaan aman: `php artisan birthdays:send-greetings --dry-run` (tidak mengirim dan tidak mencatat klaim).


## Latar login layar penuh

Foto kantor menjadi latar utama seluruh layar, dengan form login di atasnya. Beberapa foto tampil bersamaan dalam kolase fullscreen, dengan petak bergaya Microsoft Live Tiles: campuran kotak dan vertikal berukuran berbeda. Foto di setiap petak berganti posisi secara halus setiap 8 detik. Tombol penanda memungkinkan pilihan susunan manual. Pergantian otomatis berhenti saat tab tidak aktif atau pengguna memilih reduced motion. Foto tunggal menjadi latar tetap; urutan, fokus, unggahan lama, dan banner ulang tahun tetap digunakan. Pada ponsel, banner muncul di atas form dengan latar foto memenuhi layar.


Kartu login menggunakan putih 50% dengan blur ringan 3px agar kolase terlihat jelas. Panel kalender memakai lapisan transparan dan blur ringan; sel tanggal tidak lagi memakai latar pekat. Jadwal Notaris Publik memakai kolase, urutan, fokus, dan pergantian foto yang sama dari Tampilan Login. Kalender tetap di atas lapisan foto; data agenda dan akses publik tidak berubah. Mode latar tidak memuat atau menampilkan banner ulang tahun.


## Mode foto saat tidak aktif

Login dan kalender publik memudarkan isi halaman setelah 10 detik tanpa aktivitas. Kolase tetap berganti otomatis. Gerakan mouse, sentuhan, scroll, keyboard, atau fokus kembali ke tab langsung menampilkan UI. Form yang sedang difokuskan, proses login/OTP, pesan gagal login, dialog scan, menu tema, dan keyboard virtual mencegah mode foto. Nilai isian dan data agenda tetap dipertahankan. Timer dan listener dibersihkan saat berpindah halaman.

Pada kalender publik, mode foto mempertahankan kalender pada opacity 32% agar jadwal masih tampak samar. Interaksi mengembalikannya ke 100%. Halaman login tetap memudarkan form sepenuhnya ketika tidak aktif.


## Koleksi foto tanpa batas jumlah

Batas enam foto pada koleksi dihapus. Kolase tetap menampilkan enam petak, yang bergantian mengambil foto dari seluruh koleksi. Untuk koleksi besar, navigasi susunan memakai tombol sebelumnya/berikutnya dan penghitung. Thumbnail pengaturan dimuat lazy di daftar yang bisa digulir.

Foto baru diunggah satu per permintaan dengan progres, maksimal 2 MB per foto. Batas 6 MB per permintaan backend tetap melindungi server, tanpa membatasi total koleksi. Setiap unggahan memiliki UUID tetap agar pengulangan setelah timeout tidak menggandakan foto. Foto yang berhasil diunggah tetap tersimpan jika proses berikutnya gagal. Penghapusan dan urutan akhir disimpan sebagai JSON setelah unggahan selesai. Kolom urutan diperluas menjadi unsigned integer agar koleksi lebih dari 255 foto tetap terurut.


Urutan pemutaran foto pada login dan kalender publik diacak saat halaman dibuka dan diacak kembali setelah satu putaran. Foto dalam satu kolase tidak digandakan. Pengaturan koleksi dan preview admin mempertahankan urutan tersimpan; pemutaran acak tidak menulis perubahan ke database.


Kolase memakai mosaik asimetris: petak utama besar, portrait, landscape, dan kotak dengan proporsi berbeda. Ada tiga variasi susunan desktop/mobile, dipilih acak saat dibuka dan berubah setiap pergantian foto, termasuk navigasi manual, dengan pola acak yang selalu berbeda dari pola sebelumnya. Pada reduced motion, susunan tetap stabil. Susunan admin preview juga tetap stabil. Semua pola mendukung 1?6 petak tanpa tumpang tindih atau area kosong.
