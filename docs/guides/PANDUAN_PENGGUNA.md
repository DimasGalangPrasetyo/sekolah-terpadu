# Panduan Pengguna Sekolah Terpadu

Panduan singkat untuk petugas sekolah. Untuk istilah teknis dan rancangan, lihat [docs/README.md](../README.md).

## 1. Peran dan apa yang bisa dilakukan

| Peran | Bisa | Tidak bisa |
|---|---|---|
| **Admin TU & Keuangan** | Mengelola data siswa, staf, master, inventaris, seluruh keuangan (tagihan, pembayaran, kas, laporan), template dan rapor (termasuk membuka kunci), dan melihat Beranda | Mengelola akun pengguna, melihat audit log, mengubah profil sekolah |
| **Guru** | Melihat siswa di rombel yang diwalikannya, mengisi dan memfinalkan rapor rombelnya | Keuangan, inventaris, staf, akun, dan rapor rombel lain |
| **Superadmin** | Mengelola akun, audit log, dan **Profil Sekolah**; membaca siswa, staf, keuangan, inventaris, dan template rapor | Mengubah data keuangan dan mengisi rapor |

Menu yang tampil mengikuti peran. Bila suatu menu tidak muncul, berarti peran Anda memang tidak mengaksesnya.

## 2. Masuk dan keamanan akun

1. Buka alamat aplikasi, isi **username** (huruf besar/kecil tidak dibedakan) dan password.
2. Akun yang baru dibuat atau baru di-reset memakai **password sementara**. Aplikasi akan meminta Anda menggantinya sebelum bisa melanjutkan. Gunakan password yang kuat; password lemah ditolak.
3. **Lima kali salah password** mengunci akun selama 15 menit. Tunggu, atau minta superadmin mereset password.
4. Lupa password: hubungi superadmin untuk reset. Anda tidak bisa mereset akun Anda sendiri.
5. Keluar dari akun setelah selesai, terutama di komputer bersama.

## 3. Beranda

Setelah masuk, Beranda menampilkan ringkasan sesuai peran: untuk TU dan superadmin berupa jumlah siswa, rombel, staf, dan aset per unit, keuangan bulan ini, tunggakan, dan progres rapor; untuk guru wali kelas berupa progres rapor rombelnya.

## 4. Data Master (awal tahun ajaran)

Lakukan berurutan di awal tahun ajaran (menu **Data Master**, oleh TU):

1. **Tambah tahun ajaran**, isi dua semester, lalu **Aktifkan**. Hanya satu tahun dan satu semester yang aktif pada satu waktu.
2. **Tambah rombel** (kelas) untuk tiap unit pada tahun ajaran aktif. **Wali kelas ditetapkan di form rombel**; seorang guru hanya bisa menjadi wali satu rombel per tahun.
3. **Profil Sekolah** (nama yayasan, alamat, kontak) diisi superadmin lewat menu **Profil Sekolah**; datanya dipakai pada kop kwitansi, laporan, dan rapor.

## 5. Siswa

- **Tambah siswa**: isi data, wali (maksimal 4), dan boleh langsung ditempatkan di rombel. NIS dan NISN tidak boleh kembar.
- **Tempatkan di rombel / Pindah rombel**: dari detail siswa. Siswa baru tanpa kelas bisa ditempatkan belakangan.
- **Mutasi** (pindah sekolah, keluar, lulus): dari detail siswa. Riwayat perubahan status tercatat. Siswa yang sudah keluar tidak bisa ditempatkan lagi.
- Siswa yang sudah punya data keuangan **tidak bisa dihapus**; ubah statusnya saja.

## 6. Staf

**Staf → Tambah Staf**, isi data dan **Tambah Penugasan Unit**. Staf yang menjadi wali kelas, kepala unit, atau penanggung jawab aset tidak bisa dihapus; nonaktifkan setelah jabatannya dialihkan.

## 7. Keuangan

Menu **Keuangan** berisi tab: **Tagihan, Pembayaran, Kas, Laporan, Tarif, Jenis Biaya, Diskon Siswa, Kategori Kas**.

### 7.1 Pengaturan awal (sekali di awal tahun ajaran)
1. **Jenis Biaya**: periksa daftar (SPP Bulanan, Uang Pangkal, Seragam, Biaya Kegiatan) dan tambah bila perlu.
2. **Tarif**: isi nominal per jenis biaya, unit, tingkat, dan tahun ajaran. Tarif tingkat tertentu didahulukan daripada tarif "semua tingkat". **Tanpa tarif, siswa tidak akan ditagih.**
3. **Diskon Siswa** (opsional): potongan nominal atau persen per siswa, boleh untuk satu jenis biaya atau semua. Diskon khusus satu jenis biaya didahulukan daripada diskon umum; keduanya tidak ditumpuk.

### 7.2 Setiap bulan: menerbitkan SPP
1. Tab **Tagihan → Buat Tagihan Bulanan**, pilih unit dan bulan.
2. Klik **Pratinjau**. Periksa jumlah tagihan yang akan dibuat dan siswa yang dilewati karena tarif belum ada.
3. Klik **Terbitkan Tagihan**. Menerbitkan ulang bulan yang sama aman: tagihan yang sudah ada tidak digandakan.

Tagihan non-bulanan (uang pangkal, seragam, kegiatan) dibuat lewat **Tagihan Manual**.

### 7.3 Mencatat pembayaran
1. Dari detail tagihan klik **Bayar**, atau tab **Pembayaran → Catat Pembayaran**.
2. Pilih siswa. Pilih **Pilih tagihan** (centang tagihan dan isi nominal per tagihan), atau **Nominal saja** (otomatis ke tagihan terlama).
3. Pilih metode (Tunai/Transfer/Lainnya). **Transfer wajib mengisi nomor referensi.** Tanggal tidak boleh melewati hari ini.
4. Simpan lalu **Cetak Kwitansi** (A5). Pembayaran sebagian diperbolehkan; **kelebihan bayar ditolak**.

### 7.4 Kas masuk dan keluar
Tab **Kas** untuk transaksi di luar pembayaran siswa (donasi, listrik, ATK, gaji). Gunakan **Catat Kas Masuk** atau **Catat Kas Keluar**; kategori diatur di tab **Kategori Kas**. Pembayaran siswa **tidak** perlu dicatat lagi di sini.
Saldo kas sebelum aplikasi dipakai dicatat sekali sebagai kas masuk (misalnya kategori "Saldo Awal") agar ikut dalam buku kas.

### 7.5 Laporan
Tab **Laporan**: **Ringkasan** (per unit), **Tunggakan** (per siswa), **Buku Kas** (gabungan dengan saldo berjalan), dan **Kasir Harian** (tutup kas harian). Semuanya bisa dicetak dengan tombol **Cetak**.

### 7.6 Mengoreksi kesalahan
Data keuangan yang sudah tersimpan **tidak diubah**. Caranya:
- Tagihan salah: **Batalkan Tagihan** (wajib alasan), lalu buat ulang. Tagihan yang sudah ada pembayarannya hanya bisa dibatalkan setelah pembayarannya dibatalkan.
- Pembayaran salah: **Batalkan Pembayaran** (wajib alasan), lalu catat ulang. Nominal kembali ke tagihan.
- Kas salah: **Batalkan Transaksi**, lalu catat ulang.

Nomor dokumen yang dibatalkan tidak dipakai lagi, dan semua pembatalan tercatat di audit log.

## 8. Rapor (SD dan SMP)

1. TU mengatur **Template Rapor** untuk tiap unit.
2. Guru wali kelas membuka **Rapor**, memilih rombel dan siswa, lalu mengisi formulir di kiri; pratinjau di kanan mengikuti isian. Isian tersimpan otomatis.
3. Setelah lengkap, klik **Finalkan rapor ini**. Rapor final **tidak bisa diubah**; hanya TU yang dapat membuka kuncinya dengan menyebut alasan.
4. **Cetak rapor** per siswa, atau **Cetak semua yang final** untuk satu rombel. TK tidak memiliki rapor.
5. Cetak uji pada kertas biasa tersedia untuk mengukur dan menyesuaikan posisi pada kertas rapor khusus.

## 9. Inventaris

**Inventaris → Tambah Aset** (kode boleh dikosongkan agar dibuat otomatis). Gunakan **Pindah Lokasi**, ubah kondisi, atau catat penghapusan aset; semuanya tercatat di riwayat aset. Aset yang sudah dihapus tidak bisa dipindah. Kategori dan lokasi dikelola di tabnya masing-masing.

## 10. Akun dan audit (superadmin)

- **Akun dan Peran → Tambah akun**: akun guru wajib ditautkan ke data staf guru, satu staf satu akun. Password sementara ditampilkan sekali; sampaikan secara aman kepada pemiliknya.
- Anda tidak bisa menonaktifkan atau mengubah peran akun Anda sendiri.
- **Audit Log** mencatat siapa mengubah apa dan kapan. Data pribadi (alamat, telepon, password) tidak disimpan di log.

## 11. Masalah yang sering muncul

| Gejala | Penyebab dan solusi |
|---|---|
| Siswa tidak ikut terbit tagihan SPP | Tarif untuk unit/tingkat dan tahun ajaran itu belum diisi, atau siswa tidak aktif/belum punya rombel |
| Pembayaran ditolak "melebihi tagihan" | Nominal lebih besar dari sisa tagihan terbuka. Kurangi nominal; kelebihan bayar tidak diterima |
| Tidak bisa membatalkan tagihan | Sudah ada pembayarannya. Batalkan pembayaran terkait dulu |
| Bulan tagihan ditolak | Bulan di luar tahun ajaran aktif |
| Tombol tulis tidak ada | Peran Anda hanya boleh membaca modul itu |
| Akun terkunci | Tunggu 15 menit atau minta reset ke superadmin |
| Angka laporan berbeda dengan harapan | Cek filter unit dan periode; transaksi yang dibatalkan memang tidak dihitung |
