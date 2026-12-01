# ASSUMPTIONS — Asumsi yang menunggu review sekolah

Cara pakai: setiap asumsi punya status. Ubah status setelah review dan catat tanggalnya.
Status: `BELUM` (belum dikonfirmasi) · `BENAR` · `SALAH` · `REVISI`.

| ID | Area | Asumsi | Dampak jika salah | Status | Catatan/Tgl |
|---|---|---|---|---|---|
| A-01 | Struktur | Ada **tiga unit: TK, SD, SMP**, masing-masing punya tahun ajaran; SD/SMP memakai semester Ganjil/Genap | Skema master berubah | REVISI | 2026-10-07: tiga tingkat dikonfirmasi; detail TK belum |
| A-02 | Struktur | TK kelompok A/B (asumsi), SD kelas 1–6, SMP kelas 7–9; rombel dibuat ulang tiap tahun ajaran | Desain kelas/rombel | BELUM | |
| A-03 | Siswa | Field buku induk standar: NIS, NISN, nama, tempat/tgl lahir, JK, agama, alamat, data orang tua/wali | Tabel dan form siswa | BELUM | |
| A-04 | Siswa | Status siswa: aktif, pindah, keluar, lulus; ada riwayat mutasi | Alur mutasi | BELUM | |
| A-05 | Staf | Guru/staf punya jabatan, status kepegawaian, unit penugasan; satu orang bisa bertugas di dua unit | Relasi staf–unit | BELUM | |
| A-06 | Staf | Wali kelas adalah guru dengan tanggung jawab tambahan atas satu rombel (bukan peran); satu wali kelas per rombel | Relasi rombel–wali | REVISI | 2026-10-07: "bukan peran" dikonfirmasi; jumlah per rombel (mis. pendamping) belum |
| A-07 | Keuangan | Biaya: SPP bulanan per siswa + biaya lain (pangkal, seragam, kegiatan); tarif bisa berbeda per unit/tingkat | Struktur tarif | BELUM | |
| A-08 | Keuangan | Pembayaran dicatat manual (tunai/transfer) dan menghasilkan kwitansi; tanpa payment gateway | Cakupan modul | BELUM | |
| A-09 | Keuangan | Kas masuk/keluar dengan kategori; **TU dan keuangan terpusat untuk TK/SD/SMP** | Hak akses dan laporan | BENAR | 2026-10-07: dikonfirmasi bahwa TU & keuangan satu |
| A-10 | Inventaris | Aset: kode, nama, kategori, kondisi, lokasi, penanggung jawab; tanpa penyusutan | Struktur aset | BELUM | |
| A-11 | Rapor | Rapor per siswa per semester; diisi wali kelas; template SD dan SMP bisa berbeda | Skema template | BELUM | |
| A-12 | Rapor | Tidak ada hitung nilai otomatis; semua isian manual | Cakupan M4 | BELUM | |
| A-13 | Rapor | Keluaran cukup PDF (tidak wajib file Word) | Teknologi ekspor | BELUM | |
| A-14 | Rapor | Alur status: draft → final (persetujuan kepala sekolah opsional) | Alur dan peran | BELUM | |
| A-15 | Peran | Tiga peran: superadmin, admin TU & keuangan (lintas unit), guru (wali kelas = penugasan). Tanpa peran hanya-lihat | Hak akses | REVISI | 2026-10-07: tanpa peran view-only; butuh pengelola akun (lihat `docs/architecture/DECISIONS.md` §2) |
| A-16 | Data awal | Data awal ada di buku induk/Excel dan perlu diimpor | Fitur impor | BELUM | |
| A-17 | Operasional | Dipakai lewat browser desktop; hosting belum diketahui (prototype dijalankan lokal/demo) | Deployment | BELUM | |
| A-18 | Integrasi | Tidak ada integrasi Dapodik/e-Rapor di versi awal | Cakupan | BELUM | |
| A-19 | Rapor | TK **tidak** memakai workspace rapor; rapor hanya untuk SD dan SMP | Cakupan M4 | BENAR | 2026-10-07: akademik hanya SD dan SMP |
| A-20 | Rapor | Demo memakai template rapor **generik**; template asli diberikan setelah sekolah melihat hasil | Bentuk template di demo | BENAR | 2026-10-07: sekolah belum bisa memberi template |
| A-21 | Demo | Demo = prototype dengan data dummy, bukan versi final | Ekspektasi sekolah | BELUM | Sampaikan jelas ke sekolah |
| A-22 | Akun | Akun dibuat superadmin, tanpa registrasi publik, satu akun per orang (bukan akun bersama per peran) | Alur akun dan audit | BELUM | Usulan PM, menunggu konfirmasi |
| A-23 | Rapor | Kertas rapor perlu opsi cetak dan PDF dengan ukuran berbeda-beda; belum diketahui apakah kertas polos berkop atau formulir tercetak | Kalibrasi cetak (offset) | BELUM | Tanyakan ke sekolah |
| A-24 | Data | Tidak mengumpulkan NIK/No. KK di versi awal | Skema siswa | BELUM | Tanyakan apakah sekolah mewajibkan |
| A-25 | Akun | Saat ini hanya guru yang menjadi wali kelas SD/SMP yang butuh akun (mengisi rapor); guru lain belum, karena tidak ada modul nilai/jadwal/presensi | Jumlah akun, cakupan peran guru | BELUM | Tanyakan ke sekolah |
| A-26 | Keuangan | Tarif ditentukan per jenis biaya, unit, tingkat, dan tahun ajaran; tarif tingkat spesifik menang atas tarif "semua tingkat"; tanpa tarif berarti tagihan dilewati, bukan Rp 0 | Skema penentuan tarif & tagihan | BELUM | Usulan PM, menunggu review sekolah |
| A-27 | Keuangan | Diskon per siswa per tahun ajaran, nominal tetap atau persen; tidak ditumpuk (diskon spesifik jenis biaya menang atas diskon "semua jenis biaya"); persen dibulatkan ke bawah ke rupiah penuh | Skema kalkulasi potongan tagihan | BELUM | Usulan PM, menunggu review sekolah |
| A-28 | Keuangan | Tanpa denda keterlambatan dan tanpa saldo lebih/deposit; tahun ajaran Juli–Juni; jatuh tempo SPP tanggal 10 | Kebijakan tagihan & jatuh tempo | BELUM | Usulan PM, menunggu review sekolah |
| A-29 | Keuangan | Tarif dan diskon yang diubah hanya memengaruhi tagihan yang dibuat sesudahnya | Konsistensi data historis tagihan | BELUM | Usulan PM, menunggu review sekolah |
| A-30 | Keuangan | Satu siswa satu tagihan bulanan per bulan; isinya semua jenis biaya bulanan aktif yang punya tarif. Hanya siswa berstatus aktif dengan rombel aktif di tahun ajaran itu yang ditagih | Isi tagihan bulanan dan siapa yang ditagih | BELUM | Usulan PM, menunggu review sekolah |
| A-31 | Keuangan | Diskon nominal "semua jenis biaya" dipotongkan sekali per tagihan (dihabiskan berurutan antarbaris); tagihan bertotal Rp 0 (diskon penuh) otomatis berstatus lunas | Perhitungan diskon dan status lunas | BELUM | Usulan PM, menunggu review sekolah |
| A-32 | Keuangan | Biaya sekali bayar/tahunan (uang pangkal, seragam, kegiatan) hanya satu per siswa per tahun ajaran selama belum di-void; biaya bulanan tidak lewat tagihan manual | Aturan tagihan manual | BELUM | Usulan PM, menunggu review sekolah |
| A-33 | Keuangan | Satu pembayaran milik satu siswa dan harus teralokasi penuh ke tagihannya; tidak ada kelebihan bayar atau deposit. Pembayaran sebagian per tagihan diperbolehkan | Alur pembayaran dan penanganan kelebihan bayar | BELUM | Usulan PM, menunggu review sekolah |
| A-34 | Keuangan | Tanpa pilihan tagihan, pembayaran dialokasikan otomatis ke tagihan terlama (jatuh tempo paling lama dulu; tanpa jatuh tempo paling akhir) | Urutan alokasi pembayaran | BELUM | Usulan PM, menunggu review sekolah |
| A-35 | Keuangan | Metode bayar Tunai/Transfer/Lainnya; transfer wajib mencatat nomor referensi/bukti; tanggal bayar boleh mundur tetapi tidak boleh melewati hari ini | Validasi pencatatan pembayaran | BELUM | Usulan PM, menunggu review sekolah |
| A-36 | Keuangan | Kwitansi bernomor `KWT/TTTT/BB/NNNN`; pembayaran yang salah dibatalkan (void) dan dicatat ulang, nomor kwitansi lama tidak dipakai lagi; kwitansi void tetap bisa dibuka dan ditandai "Dibatalkan" | Alur koreksi dan penomoran kwitansi | BELUM | Usulan PM, menunggu review sekolah |
| A-37 | Keuangan | Transaksi kas tidak dapat diubah setelah dicatat; kesalahan dikoreksi dengan membatalkan (void, wajib alasan) lalu mencatat ulang | Alur koreksi transaksi | BELUM | Usulan PM, menunggu review sekolah |
| A-38 | Keuangan | Tanggal kas tidak boleh melewati hari ini (WIB); jenis kategori kas (masuk/keluar) tetap setelah dibuat; kategori nonaktif tidak dapat dipakai untuk transaksi baru | Validasi dan integritas kategori | BELUM | Usulan PM, menunggu review sekolah |
| A-39 | Keuangan | Kas masuk/keluar hanya untuk transaksi di luar pembayaran siswa; lampiran bukti belum tersedia (nomor nota boleh ditulis di keterangan) | Cakupan modul kas | BELUM | Usulan PM, menunggu review sekolah |
| A-40 | Keuangan | Laporan tunggakan menghitung tagihan terbuka (belum lunas) yang jatuh tempo sebelum tanggal acuan (bawaan hari ini); tagihan tanpa jatuh tempo dianggap sudah jatuh tempo; tersedia opsi menyertakan yang belum jatuh tempo | Isi dan angka laporan tunggakan | BELUM | Usulan PM, menunggu review sekolah |
| A-41 | Keuangan | Laporan keuangan menggabungkan pembayaran siswa (per unit menurut tagihan) dan kas masuk/keluar (per unit transaksi; tanpa unit = "Umum"); transaksi void tidak dihitung; pembayaran siswa tidak masuk ganda ke kas | Cara menghitung ringkasan dan buku kas | BELUM | Usulan PM, menunggu review sekolah |
| A-42 | Keuangan | Saldo awal buku kas dihitung dari seluruh transaksi valid di sistem sebelum periode; saldo kas sebelum sistem dipakai harus dicatat sebagai kas masuk (mis. kategori "Saldo Awal") agar ikut terhitung. Pada hari yang sama penerimaan didahulukan dari pengeluaran | Saldo awal dan urutan buku kas | BELUM | Usulan PM, menunggu review sekolah |
| A-43 | Keuangan | Rentang periode laporan maksimal 366 hari dan maksimal 5.000 baris per laporan (persempit dengan filter unit atau periode) | Batas ukuran laporan | BELUM | Usulan PM, menunggu review sekolah |
| A-44 | Operasional | Dashboard: siswa aktif = siswa berstatus aktif dengan penempatan aktif di tahun ajaran aktif; staf = staf aktif dengan penugasan unit yang berlaku hari ini; aset = aset berstatus aktif; keuangan "bulan ini" = tanggal 1 sampai hari ini (WIB), memakai perhitungan yang sama dengan halaman laporan | Angka di Beranda | BELUM | Usulan PM, menunggu review sekolah |
| A-45 | Operasional | Progres rapor dihitung per unit yang memiliki rapor (SD dan SMP) untuk semester aktif: belum dimulai = siswa aktif dikurangi rapor draft dan final | Progres rapor di Beranda | BELUM | Usulan PM, menunggu review sekolah |
| A-46 | Operasional | Cadangan basis data dan berkas unggahan harian terenkripsi (retensi 14 harian, 8 mingguan, 6 bulanan), wajib ada salinan di luar server, dan diuji pulih tiap bulan; lokasi salinan luar server menunggu keputusan pemilik dan sekolah | Operasional dan keamanan data | BELUM | Usulan PM, menunggu review sekolah |
