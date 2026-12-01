# Audit Hak Akses (B-05)

Tujuan: memastikan setiap endpoint hanya bisa dipakai peran yang berhak, dan rute baru yang lupa dijaga langsung
ketahuan. Bagian otomatis berjalan di CI pada setiap push; bagian manual dilakukan sebelum data nyata dimasukkan
(lihat [SECURITY.md](../architecture/SECURITY.md) §9).

## 1. Pemeriksaan otomatis

Berkas: `backend/tests/Feature/Security/RouteAuthorizationAuditTest.php`. Tes ini membaca **seluruh rute `/api/v1`**
dari router (bukan daftar tulisan tangan), lalu memeriksa:

| Pemeriksaan | Arti |
|---|---|
| Semua rute kecuali `POST auth/login` wajib autentikasi | Tidak ada endpoint terbuka tanpa disengaja |
| Semua rute belum login menjawab **401** | Penjagaan benar-benar bekerja, bukan hanya terdaftar |
| Setiap rute terautentikasi punya middleware `can:` **atau** terdaftar sebagai pengecualian beralasan | Rute baru tanpa izin membuat tes gagal |
| Daftar pengecualian tidak basi | Entri yang rutenya sudah hilang harus dibuang |
| Rute ber-`can:` menjawab **403** untuk peran tanpa izin (pada semua rute, termasuk yang ber-parameter) | Diuji untuk ketiga peran (superadmin, admin TU & keuangan, guru) |
| Peran berizin tidak ditolak (bukan 401/403/429) pada rute yang menjadi haknya | Memastikan izin tidak salah kunci |
| Guru tidak memegang izin keuangan, laporan, akun, audit, template, staf, inventaris | Batas peran guru |

### Pengecualian yang disengaja (tanpa `can:`)

| Rute | Alasan |
|---|---|
| `POST auth/login` | Satu-satunya rute publik; dibatasi throttle dan penguncian akun |
| `POST auth/logout`, `GET auth/me`, `PUT auth/password` | Tindakan atas akun sendiri |
| `GET dashboard` | Isi disaring menurut izin di controller (`overview` untuk `reports.view`, `homerooms` untuk wali kelas) |
| `GET school-profile` | Profil sekolah dibaca semua pengguna yang masuk; mengubahnya wajib izin |
| `report-cards/*` | Izin diperiksa per rapor dan per rombel di controller dan policy; dijaga `ReportCardTest` |

Menambah rute baru: beri middleware `can:<izin>`. Bila memang tidak bisa (otorisasi per data), tambahkan ke daftar
pengecualian di tes **dengan alasan tertulis** dan tulis tes perilakunya.

### Catatan: 404 sebelum 403
Laravel memproses pengikatan model sebelum pemeriksaan izin. Karena itu pengguna yang login tetapi **tidak berizin** menerima
**404** (bukan 403) bila memanggil rute ber-parameter dengan id yang tidak ada, dan 403 bila id-nya ada. Tidak ada data yang
terbuka; yang bocor hanya fakta "id ini ada atau tidak", dan id di aplikasi ini berurutan sehingga risikonya rendah.
Tes memeriksa izinnya dengan mematikan pengikatan model sementara supaya hasilnya selalu 403.

### Menjalankan
```
cd backend
php artisan test --filter=RouteAuthorizationAuditTest
```

## 2. Audit dependensi

| Pemeriksaan | Perintah | Hasil terakhir |
|---|---|---|
| Frontend | `cd frontend && npm audit` | 11 temuan (2 tinggi) sebelum perbaikan; **0 temuan** setelah `npm audit fix` (hanya `package-lock.json` berubah; lint dan build tetap lulus) |
| Backend | `cd backend && composer audit` | **Belum dijalankan** (butuh akses Packagist); jalankan sebelum rilis |

Dua temuan tinggi di frontend adalah `zod` (kehabisan memori pada koleksi sangat besar) dan `follow-redirects` (dipakai
`axios` hanya di Node, bukan di peramban). Keduanya berdampak kecil pada aplikasi ini, tetapi tetap diperbarui.

## 3. Penelusuran manual per peran (di antarmuka)

Lakukan dengan tiga akun uji (superadmin, TU, guru) pada data dummy. Centang hasilnya.

| # | Langkah | Admin TU | Guru | Superadmin | Hasil |
|---|---|---|---|---|---|
| 1 | Menu yang tampil | Beranda, Siswa, Staf, Data Master, Keuangan, Inventaris, Rapor, Template Rapor | Beranda, Siswa, Rapor | Beranda, Siswa, Staf, Keuangan, Inventaris, Template Rapor, Akun dan Peran, Audit Log, Profil Sekolah (tanpa Data Master dan Rapor) | ☐ |
| 2 | Buka `/keuangan` lewat alamat langsung | Bisa | Ditolak | Bisa (hanya baca) | ☐ |
| 3 | Tombol tulis di Keuangan (Catat Pembayaran, dst.) | Ada | — | **Tidak ada** | ☐ |
| 4 | Buka `/akun`, `/audit`, `/profil-sekolah` lewat alamat langsung | Ditolak | Ditolak | Bisa | ☐ |
| 5 | Daftar siswa | Semua | Hanya rombel yang diwalikan | Semua | ☐ |
| 6 | Buka rapor siswa di rombel lain | Bisa | **Ditolak** | — | ☐ |
| 7 | Membuka kunci rapor final | Bisa (wajib alasan) | **Tidak bisa** | — | ☐ |
| 8 | Beranda | Ringkasan unit + keuangan | Hanya progres rapor rombelnya | Ringkasan unit + keuangan | ☐ |
| 9 | Ubah profil sekolah | Tidak bisa | Tidak bisa | Bisa | ☐ |
| 10 | Reset password akun sendiri | — | — | **Ditolak** | ☐ |

Catatan temuan dan tindak lanjut:

| Tanggal | Peran | Temuan | Tindak lanjut |
|---|---|---|---|
| | | | |
