<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Lapor Sampah: React dan Laravel

Seluruh halaman aplikasi menggunakan React melalui Inertia. Laravel 12 tetap menangani
autentikasi, kebijakan akses, validasi, SQLite, serta penyimpanan foto privat.
Tailwind CSS dan stylesheet bersama mempertahankan tampilan aplikasi.

### Tempat mengedit tampilan

Semua lokasi di bawah relatif terhadap folder proyek. Buka file JSX untuk mengubah tampilan.

| Halaman | File di resources/js/Pages |
| --- | --- |
| Beranda | Home.jsx |
| Login dan pendaftaran | Auth/Login.jsx, Auth/Register.jsx |
| Daftar, pencarian, filter, dan pagination | Reports/Index.jsx |
| Detail, foto bukti, peta, dan perubahan status | Reports/Show.jsx |
| Tambah dan edit laporan | Reports/Editor.jsx |
| Profil, avatar, dan lima bahasa | Settings/Edit.jsx |
| Dashboard pengelola | Admin/Dashboard.jsx |
| Akses dibatasi | Errors/Forbidden.jsx |

- resources/js/Layouts/AppLayout.jsx: navbar, sidebar admin, footer, dan navigasi akun.
- resources/js/Layouts/AuthLayout.jsx: tata letak login dan pendaftaran.
- resources/js/Components: komponen peta, pemilih foto, status, dan formulir yang digunakan bersama.
- resources/js/react.jsx: titik masuk React, dengan halaman dimuat sesuai kebutuhan.
- resources/css/app.css: stylesheet utama, termasuk Tailwind.
- app/Http/Middleware/HandleInertiaRequests.php: data bahasa, akun, notifikasi, dan URL untuk React.

resources/views/react.blade.php hanya menyediakan dokumen HTML dan tempat React dipasang.
Desain halaman tidak ditulis di file itu. Template halaman Blade lama tetap tersedia sebagai
referensi belajar dan sudah tidak dipanggil oleh rute aplikasi.

### Menjalankan di PowerShell

Dari folder lapor-sampah, setelah dependensi terpasang:

```powershell
npm run build
& 'C:\xampp\php\php.exe' artisan serve
```

Buka http://127.0.0.1:8000 di browser. Setelah mengubah JSX/CSS, build kembali,
atau gunakan npm run dev di terminal terpisah selama mengembangkan tampilan.

### Perilaku yang dipertahankan

Pengguna hanya melihat laporannya sendiri. Admin dapat meninjau semua laporan dan
mengubah status dari Baru ke Ditangani lalu Selesai. Hak akses selalu diperiksa Laravel.
Foto profil dan foto bukti disimpan privat; tidak perlu storage:link.
Foto JPG, PNG, atau WebP maksimal 2 MB. Peta OpenStreetMap membutuhkan koneksi internet;
alamat dan koordinat manual tetap tersedia. Akses lokasi perangkat diminta hanya saat tombolnya diklik.

Navigasi fitur, login, pendaftaran, dan keluar menggunakan Inertia. Animasi mengikuti
pengaturan kurangi gerakan. Bahasa Indonesia, Inggris, Melayu, Jepang, dan Mandarin
disimpan per akun; isi laporan pengguna tidak diterjemahkan.

### Pemeriksaan dan commit

```powershell
& 'C:\xampp\php\php.exe' artisan test
npm run build
```

Pisahkan commit berdasarkan fitur. Pada sesi migrasi, patch berurutan disimpan di
folder ../commit-react, di luar repositori aplikasi. Siapkan satu patch melalui
Siapkan-Commit.ps1, periksa daftar file, lalu jalankan git commit sendiri.
Script tersebut hanya menyiapkan index Git; tidak membuat commit, mengirim push,
atau mengganti isi file kerja. Jangan gunakan git add . bila ingin mempertahankan
pemisahan tahap migrasi ini. Folder latihan-laravel bukan bagian fitur aplikasi.

## Tagihan layanan sampah

Menu Tagihan memakai React. Admin dapat menerbitkan iuran bulanan atau biaya
penjemputan, memilih akun warga, nominal rupiah, dan jatuh tempo. Pengguna hanya
dapat melihat tagihannya sendiri. Tagihan bulanan aktif tidak boleh ganda untuk
pengguna dan bulan yang sama. Tagihan dapat dibatalkan admin sebelum dibayar.
Laporan sampah tetap dapat dibuat tanpa membuat atau membayar tagihan.

Jalankan php artisan migrate untuk menambahkan tabel tagihan tanpa menghapus
akun atau laporan yang sudah tersimpan.

### Pembayaran Midtrans

Integrasi memakai Snap Redirect (checkout di halaman Midtrans), dengan sandbox
sebagai nilai awal. Tidak ada SDK tambahan dan tidak ada kunci rahasia di React.
Konfigurasi berikut ditambahkan sendiri ke .env lokal, bukan ke kode atau GitHub:

```dotenv
APP_URL=http://127.0.0.1:8000
MIDTRANS_ENABLED=true
MIDTRANS_ENVIRONMENT=sandbox
MIDTRANS_MERCHANT_ID=
MIDTRANS_SERVER_KEY=
MIDTRANS_SIGNATURE_SECRET_KEY=
```

Isi kunci sandbox dari Settings > Access Keys di dashboard merchant Midtrans,
lalu jalankan php artisan config:clear dan php artisan migrate. Jangan kirim kunci
ke chat atau commit .env. Integrasi tidak mengaktifkan checkout sebelum semua
konfigurasi tersedia. Kunci API dan Signature Secret Key dapat berbeda; gunakan
field yang sesuai, mengikuti [Access Keys Midtrans](https://docs.midtrans.com/docs/access-keys).

Set Payment Notification URL di dashboard Midtrans ke:
https://domain-aplikasi/api/payments/midtrans/notification

Notifikasi otomatis memerlukan URL publik HTTPS; Midtrans tidak bisa menghubungi
127.0.0.1. Selama belajar di localhost, tombol Periksa pembayaran mengambil status
langsung dari API Midtrans. Checkout uji coba menggunakan simulator sandbox.
Jangan beralih ke production sebelum aktivasi merchant selesai dan konfigurasi
HTTPS, kunci produksi, metode pembayaran, tarif, dan notifikasi sudah diuji.

Nominal dan pemilik tagihan ditentukan server. Redirect browser atau query
transaction_status tidak dapat membuat tagihan lunas. Webhook harus memiliki
signature yang valid dan statusnya diverifikasi lagi melalui GET Status API.
Klik ulang memakai usaha pembayaran aktif yang sama. Bila koneksi terputus,
order dipertahankan sampai hasilnya jelas, sehingga tidak membuat order ganda.
Tagihan dengan pembayaran aktif tidak bisa dibatalkan sebelum status diperiksa.
Pembayaran sandbox dan production tidak dapat dicampur pada tagihan yang sama.
Refund, chargeback, atau dua pembayaran terverifikasi untuk satu tagihan akan
ditandai Perlu ditinjau, bukan otomatis diterbitkan bukti lunas baru.

Pengujian otomatis memakai Http::fake dengan kunci palsu. Tidak ada uang asli
atau transaksi merchant yang dikirim selama pengujian.

### Bukti pembayaran dan rekap

Bukti pembayaran React hanya tersedia bagi pemilik tagihan dan admin setelah
konfirmasi terverifikasi. Tombol Cetak / simpan PDF menggunakan dialog cetak
browser. Bukti sandbox selalu diberi label simulasi dan bukan bukti uang asli.
Nama dan email pembayar disalin saat checkout agar arsip pembayaran baru tidak
berubah ketika profil akun diedit. Tagihan berstatus Perlu ditinjau tidak
menerbitkan bukti lunas.

Rekap membedakan pembayaran produksi dan sandbox. Admin dapat mengekspor semua
tagihan yang sesuai filter ke CSV. Ekspor tidak berisi kunci/token pembayaran,
dan nilai teks yang berpotensi menjadi formula spreadsheet dinetralkan.

## Pengajuan penjemputan

Menu Penjemputan terpisah dari laporan lingkungan. Warga mengajukan jenis, jumlah, alamat, koordinat opsional, dan foto privat maksimal 2 MB. Admin dapat meninjau semua pengajuan; warga hanya miliknya. Pengajuan awal tidak membuat tagihan. Jalankan php artisan migrate untuk tabel baru.

Biaya penjemputan ditawarkan admin beserta rinciannya. Hanya pemilik pengajuan yang dapat menyetujui versi penawaran terbaru. Persetujuan membuat satu tagihan yang terhubung; penolakan membatalkan tanpa tagihan. Penawaran yang sudah disetujui tidak dapat diubah. Tagihan penjemputan terhubung tidak dapat dibatalkan lewat menu tagihan umum.

Jadwal ditentukan dalam WITA setelah pembayaran terverifikasi. Admin mengelola daftar petugas (tanpa akun login petugas), memilih jadwal, lalu memperbarui Terjadwal > Dalam penjemputan > Penjemputan selesai dengan catatan. Sistem menolak waktu lampau, petugas nonaktif, bentrok tepat pada jam yang sama, dan perubahan dari halaman lama. Riwayat tersimpan. Pembayaran sandbox diberi label latihan.

Notifikasi disimpan per akun di menu Notifikasi. Pengajuan, penawaran, persetujuan, tagihan, konfirmasi pembayaran, penjadwalan, dan progres menghasilkan pemberitahuan. Tersedia filter belum dibaca dan tandai semua dibaca. Notifikasi dimuat ulang saat navigasi; tidak mengirim email/WhatsApp dan belum memakai push realtime.

Menu Pengaturan tarif hanya untuk admin. Tarif awal kosong, bukan harga buatan sistem. Tarif iuran menjadi isian awal tagihan bulanan; acuan per jenis sampah dapat diterapkan pada penawaran dengan tombol. Perubahan tarif hanya berlaku untuk pengisian berikutnya dan tidak mengubah penawaran/tagihan lama. Penagihan bulanan masih diterbitkan admin, bukan otomatis.

## Akun petugas

Admin membuka Petugas penjemputan, menambahkan nama, lalu memilih Buat akun login
untuk mengisi email baru dan password minimal 8 karakter beserta konfirmasi.
Akun warga yang sudah ada tidak otomatis diubah menjadi petugas. Pendaftaran umum
selalu membuat akun warga. Petugas masuk melalui /masuk dan diarahkan ke /petugas.

Petugas hanya melihat tugas yang ditugaskan kepadanya, lokasi, foto sampah,
catatan jadwal, dan proses penjemputan. Penawaran biaya dan tagihan tetap dikelola
admin dan warga. Progres tetap memerlukan pembayaran terverifikasi dan urutan
status yang benar. Admin juga dapat memperbarui proses bila diperlukan.
Menonaktifkan petugas menghentikan akses akun pada permintaan berikutnya.
Pengalihan tugas mencabut akses petugas lama. Password tidak ditampilkan kembali.

## Bukti penyelesaian penjemputan

Petugas yang ditugaskan atau admin menyelesaikan penjemputan dengan catatan dan
foto JPG, PNG, atau WebP maksimal 2 MB. Foto akhir terpisah dari foto pengajuan.
Status hanya menjadi selesai setelah pembayaran terverifikasi, urutan status,
versi penugasan, dan foto lolos pemeriksaan. Pengiriman ulang tidak mengganti bukti.
File disimpan privat dan hanya dapat dibuka pemilik pengajuan, admin, atau petugas
aktif yang ditugaskan. Pengajuan lama tetap terbaca walaupun belum memiliki foto
akhir. Tidak perlu menjalankan storage:link untuk bukti ini.
