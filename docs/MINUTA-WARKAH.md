# Manajemen Minuta Notaris dan Warkah PPAT

Modul berada di **Minuta & Warkah** (`/arsip-minuta`). Data akta tetap bersumber dari buku repertorium yang sudah ada. Tidak ada penomoran ulang atau pemindahan file lama.

## Persiapan

1. Pada pengelolaan User, pilih satu atau beberapa role. Asisten + Arsip tetap memakai Asisten sebagai level utama; hak Arsip ditambahkan khusus pengelolaan arsip. Super Admin/Admin tetap menjadi level utama apabila dipilih.
2. Hanya Super Admin dapat memberikan atau mencabut role Admin/Super Admin. Perubahan role dicatat di `role_changes`. Edit akun dari client lama mempertahankan role tambahan jika level utama tidak berubah.
3. Admin membuka pengaturan **Urutan nomor punggung** untuk masing-masing jenis. Isi nomor berikutnya berdasarkan arsip fisik sebenarnya. Sistem tidak mengasumsikan nomor contoh 599 sebagai nomor awal.
4. Penghitung Minuta Notaris dan Warkah PPAT terpisah, berlanjut lintas tahun, tidak boleh mundur. Nomor bundel yang dibubarkan tetap dicadangkan.

## Serah terima dan arsip awal

- Pilih jenis serta bulan/tahun, lalu centang akta. Asisten menyerahkan akta miliknya; Admin dapat menyerahkan semua.
- Arsip/Admin memeriksa fisik dan memilih Terima fisik atau Perlu dilengkapi dengan catatan. Asisten + Arsip boleh menerima miliknya sendiri sesuai keputusan kantor.
- Untuk dokumen lama yang memang sudah tersimpan, Arsip menggunakan Catat arsip awal. Tindakan ini langsung mencatat penerimaan dan pelakunya.
- Pengajuan yang belum diterima dapat dibatalkan pengirim/Admin. Arsip diterima tidak dapat dihapus melalui buku akta, untuk menjaga riwayat fisik.
- Batch dijalankan dalam transaksi: satu pilihan tidak valid menggagalkan seluruh batch.

## Bundel

- Pilih akta yang sudah diterima dan belum dibundel. Satu bundel hanya satu jenis, bulan, dan tahun; satu akta hanya satu bundel aktif.
- Nomor punggung otomatis mengikuti penghitung jenis tersebut. Nomor fisik lama boleh dimasukkan hanya jika semua anggota berasal dari pencatatan arsip awal.
- Nomor akta yang berlompatan memerlukan konfirmasi; label menampilkan daftar nomor sebenarnya, bukan rentang yang menyiratkan nomor hilang turut tersimpan.
- Periksa isi, tentukan lokasi lemari/rak, kemudian Tetapkan isi bundel. Hanya bundel yang ditetapkan dapat dicetak.
- Perubahan anggota menambah versi, mengembalikan bundel ke draft, dan menandai label versi lama perlu dibuat ulang. Perubahan lokasi saja mempertahankan versi isi.
- Akta dalam bundel tidak dapat dipindahkan ke bulan/tahun lain melalui edit buku. Keluarkan dahulu dari bundel. Nomor akta asli tidak diubah oleh modul ini.
- Pembubaran melepas anggota, menyimpan UUID serta riwayat, dan tidak menggunakan ulang nomor punggung.

## Label dan QR

PDF A4 landscape menyediakan label isi, nomor punggung + QR, dan label gabungan. Ukuran mm dan salinan per bundel dapat diatur; maksimal 200 label per PDF. Gunakan Actual size / 100% saat mencetak. Ukuran yang terlalu kecil ditolak agar isi tidak terpotong.

QR menyimpan URL stabil `/arsip-minuta/{uuid}`. URL berasal dari `ARCHIVE_FRONTEND_URL`, default `http://192.168.0.12`. Login diperlukan dan diarahkan kembali ke bundel setelah login. Pengguna harus terhubung ke jaringan kantor untuk mengakses IP lokal tersebut.

Halaman detail menampilkan repertorium, penghadap/kedudukan, transaksi PPAT, pekerjaan terkait, dokumen akta, dan dokumen client/pihak yang diwakili. File tetap memakai mekanisme persetujuan akses dokumen SIMANIS; QR tidak berisi token atau URL file sementara. PDF dibuat dicatat sebagai **PDF sudah dibuat**, bukan bukti kertas benar-benar sudah dicetak.

## Peminjaman

Detail akta menyediakan pencatatan peminjaman fisik yang terhubung ke modul Peminjaman Minuta. Satu arsip tidak dapat memiliki dua peminjaman aktif. Pengembalian harus dikonfirmasi Arsip/Admin; tindakan lama tidak dapat mengubah identitas atau membuka ulang peminjaman arsip terhubung. Selesaikan peminjaman sebelum mengeluarkan anggota, membubarkan, atau menetapkan bundel.

## Teknis dan rollout

Migrasi tambahan: `2026_12_08_160000_create_archive_management_and_user_roles.php`. Jalankan migrasi ini saja dengan `artisan migrate --path=database/migrations/2026_12_08_160000_create_archive_management_and_user_roles.php --force` setelah backup database. Migrasi membuat tabel role, audit, penghitung, bundel, arsip, serta kolom nullable pada peminjaman. Tidak mengganti data repertorium atau penyimpanan MinIO.

Pada pasangan server database replikasi, jalankan migrasi pada primary saja dan verifikasi schema telah direplikasi sebelum memasang aplikasi standby. Simpan backup backend, frontend, dan database di `/var/backups/simanis/`. Rollback aplikasi dapat memakai berkas sebelumnya sementara schema tambahan tetap dipertahankan. Jangan menjalankan down migration setelah ada transaksi arsip tanpa backup dan rencana pemulihan data.

Validasi: `ArchiveManagementTest` mencakup multi-role, pembatasan privilege, penerimaan sendiri, transaksi batch, periode/jenis bundel, urutan terpisah lintas tahun, inventaris awal, revisi, peminjaman, autentikasi, detail PPAT, dan pembatasan cetak. Regresi hak edit nomor/tanggal tetap dijalankan. UI serah terima diuji dengan data tiruan; PDF dirender dan diperiksa pada ketiga format.