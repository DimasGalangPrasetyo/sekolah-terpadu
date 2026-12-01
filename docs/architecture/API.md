# API — Daftar endpoint (v1)

Prefix `/api/v1`. Peran: **SA** superadmin · **TU** admin_tu_keuangan · **GU** guru (akses rapor hanya jika ia wali kelas rombel tersebut).
D = dibangun saat demo · P = pasca-demo. `*` = hanya rombel yang ia walikan (tahun ajaran/semester aktif).

## Auth
| Method | Path | Fungsi | Peran | Fase |
|---|---|---|---|---|
| GET | `/sanctum/csrf-cookie` | Ambil cookie CSRF (di luar prefix) | publik | D |
| POST | `/auth/login` | Login (throttle 5/menit) | publik | D |
| POST | `/auth/logout` | Logout | semua | D |
| GET | `/auth/me` | Profil + permission | semua | D |
| PUT | `/auth/password` | Ganti password (wajib saat pertama) | semua | D |

## Akun dan sistem (SA)
| Method | Path | Fungsi | Fase |
|---|---|---|---|
| GET/POST | `/users` | Daftar / buat akun (password sementara) | D |
| GET/PUT | `/users/{id}` | Detail / ubah (nama, peran, staf terkait) | D |
| POST | `/users/{id}/reset-password` | Reset ke password sementara | D |
| POST | `/users/{id}/deactivate`, `/activate` | Nonaktif/aktifkan (hapus sesi) | D |
| GET | `/roles` | Daftar peran | D |
| GET/PUT | `/school-profile` | Profil sekolah (GET: semua peran) | D |
| POST | `/school-profile/logo` | Unggah logo | D |
| GET/PUT | `/settings` | Pengaturan umum | P |
| GET | `/audit-logs` | Audit log (filter pengguna, aksi, tanggal) | D |

## Master (TU tulis; SA/GU baca)
| Method | Path | Fungsi | Fase |
|---|---|---|---|
| GET | `/units`, `/grade-levels` | Daftar | D |
| CRUD | `/academic-years` | Tahun ajaran | D |
| POST | `/academic-years/{id}/activate` | Aktifkan | D |
| CRUD | `/semesters`, POST `/semesters/{id}/activate` | Semester | D |
| CRUD | `/classrooms` | Rombel (filter unit, tahun) | D |
| CRUD | `/subjects` | Mata pelajaran | D |

## Siswa (TU tulis; SA baca; GU* baca)
| Method | Path | Fungsi | Fase |
|---|---|---|---|
| GET/POST | `/students` | Daftar (filter unit, rombel, status, `q`) / buat (termasuk `guardians[]` maks 4 dan penempatan rombel) | D |
| GET/PUT/DELETE | `/students/{id}` | Detail (memuat wali dan 20 riwayat status terakhir di `status_logs`) / ubah (sinkronisasi `guardians[]`) / soft delete | D |
| POST | `/students/{id}/photo` | Foto (belum dibangun) | P |
| POST | `/students/{id}/status` | Mutasi (pindah, keluar, lulus, nonaktif) | D |
| PUT | `/students/{id}/enrollment` | Tempatkan atau pindahkan siswa ke rombel tahun ajaran aktif | D |
| POST | `/classrooms/{id}/enroll` | Masukkan siswa ke rombel secara massal (belum dibangun; saat ini satu per satu lewat `/students/{id}/enrollment`) | P |
| POST | `/enrollments/promote` | Kenaikan kelas/lanjut jenjang massal | P |
| GET/POST | `/students/import`, `/students/import/template` | Impor CSV/Excel | P |

## Staf (TU tulis; SA baca)
| Method | Path | Fungsi | Fase |
|---|---|---|---|
| CRUD | `/staff` | Staf (filter unit, `is_teacher`) | D |
| POST/DELETE | `/staff/{id}/assignments` | Penugasan unit | D |

## Rapor (SD/SMP)
| Method | Path | Fungsi | Peran | Fase |
|---|---|---|---|---|
| CRUD | `/report-templates` | Template (edit template terpakai = versi baru) | TU, SA | D |
| POST | `/report-templates/{id}/activate`, `/duplicate` | | TU, SA | D |
| GET | `/report-cards?classroom_id=&semester_id=` | Daftar + status pengisian | TU, GU* | D |
| POST | `/report-cards` | Buat/ambil draft (siswa, semester) | TU, GU* | D |
| GET | `/report-cards/{id}` | Detail + template | TU, GU* | D |
| PUT | `/report-cards/{id}` | Simpan draft (autosave) | TU, GU* | D |
| POST | `/report-cards/{id}/finalize` | Finalkan | TU, GU* | D |
| POST | `/report-cards/{id}/unlock` | Buka kunci (alasan wajib) | TU | D |
| POST | `/report-cards/{id}/copy-from-previous` | Salin isian semester lalu | TU, GU* | P |
| GET | `/report-cards/{id}/pdf` | Unduh PDF server | TU | P |

Preview dirender di frontend dari template + data; tidak ada endpoint preview.

## Keuangan (TU tulis; SA baca)
| Method | Path | Fungsi | Fase |
|---|---|---|---|
| GET | `/fee-types?is_active=` | Daftar jenis biaya (tanpa paginasi, urut nama) | D |
| POST | `/fee-types` | Tambah jenis biaya baru | D |
| PUT | `/fee-types/{id}` | Ubah nama & kategori (kode tidak dapat diubah) | D |
| POST | `/fee-types/{id}/deactivate`, `/activate` | Nonaktif/aktifkan jenis biaya | D |
| DELETE | `/fee-types/{id}` | Hapus jenis biaya (409 bila dipakai) | D |
| GET | `/fee-rates?academic_year_id=&unit=&fee_type_id=&grade_level_id=` | Daftar tarif (tanpa paginasi, default TA aktif) | D |
| POST | `/fee-rates` | Tambah tarif | D |
| PUT | `/fee-rates/{id}` | Ubah nominal tarif | D |
| DELETE | `/fee-rates/{id}` | Hapus tarif | D |
| GET | `/student-discounts?q=&academic_year_id=&fee_type_id=&is_active=&page=&per_page=` | Daftar diskon siswa (paginasi 15) | D |
| POST | `/student-discounts` | Tambah diskon siswa | D |
| PUT | `/student-discounts/{id}` | Ubah diskon siswa (siswa & TA tetap) | D |
| POST | `/student-discounts/{id}/deactivate`, `/activate` | Nonaktif/aktifkan diskon siswa | D |
| POST | `/invoices/generate` | Generate tagihan massal (idempoten) | D |
| GET/POST | `/invoices` | Daftar (filter unit, status, periode, siswa) / manual | D |
| GET | `/invoices/{id}` | Detail | D |
| POST | `/invoices/{id}/void` | Void (alasan) | D |
| GET | `/students/{id}/billing` | Tunggakan satu siswa (belum dibangun; gunakan `/invoices?student_id=` dan `/payments/open-invoices?student_id=`) | P |
| GET/POST | `/payments` | Daftar / catat (alokasi otomatis ke tagihan terlama, atau eksplisit per tagihan; kelebihan bayar ditolak) | D |
| GET | `/payments/open-invoices?student_id=` | Tagihan terbuka siswa, urut terlama (urutan alokasi otomatis) | D |
| GET | `/payments/{id}`, `/payments/{id}/receipt` | Detail / data kwitansi | D |
| POST | `/payments/{id}/void` | Void (alasan) | D |
| GET | `/cash-categories?type=&is_active=` | Daftar kategori kas (tanpa paginasi, urut type lalu name) | D |
| POST | `/cash-categories` | Buat kategori kas (`{ name, type }`; aktif) | D |
| PUT | `/cash-categories/{id}` | Ubah nama kategori (type tidak bisa diubah → 422) | D |
| POST | `/cash-categories/{id}/deactivate`, `/activate` | Nonaktif/aktifkan kategori | D |
| DELETE | `/cash-categories/{id}` | Hapus kategori (409 bila punya transaksi) | D |
| GET | `/cash-transactions?type=&cash_category_id=&unit=&status=&date_from=&date_to=&q=&page=&per_page=` | Daftar transaksi kas (paginasi 15, maks 100; `unit`=kode/`none`) | D |
| GET | `/cash-transactions/summary` | Ringkasan kas (`{ income, expense, balance, count }`, valid saja) | D |
| GET | `/cash-transactions/{id}` | Detail transaksi kas | D |
| POST | `/cash-transactions` | Catat transaksi kas (`{ transaction_date, cash_category_id, unit_id?, amount, description }`) | D |
| POST | `/cash-transactions/{id}/void` | Void transaksi kas (`{ reason }` min 5, maks 255; 409 bila sudah void) | D |

## Inventaris (TU tulis; SA baca)
| Method | Path | Fungsi | Fase |
|---|---|---|---|
| CRUD | `/asset-categories`, `/locations`, `/assets` | | D |
| GET/POST | `/assets/{id}/movements` | Riwayat / catat perpindahan, kondisi, penghapusan | D |

## Dashboard dan laporan (SA, TU; GU hanya progres rapor rombelnya)
| Method | Path | Fungsi | Fase |
|---|---|---|---|
| GET | `/dashboard` | Ringkasan sesuai izin: `overview` (reports.view; siswa/rombel/staf/aset per unit, progres rapor, keuangan bulan ini, tunggakan, pembayaran hari ini) dan `homerooms` (wali kelas; progres rapor rombel) | D |
| GET | `/reports/students`, `/reports/staff`, `/reports/assets` | Data laporan siswa, staf, aset (belum dibangun) | P |
| GET | `/reports/finance/summary?date_from=&date_to=&unit=` | Ringkasan per unit: pembayaran siswa, kas masuk lain, pengeluaran, saldo (periode maks 366 hari) | D |
| GET | `/reports/finance/arrears?unit=&academic_year_id=&as_of=&include_not_due=` | Tunggakan per siswa (tagihan terbuka yang jatuh tempo sebelum `as_of`; tanpa jatuh tempo dihitung) dengan subtotal per unit | D |
| GET | `/reports/finance/cash-book?date_from=&date_to=&unit=` | Buku kas gabungan: pembayaran siswa + kas masuk + kas keluar, saldo awal dan saldo berjalan | D |
| GET | `/reports/finance/daily-payments?date=&unit=` | Laporan kasir harian: pembayaran pada satu tanggal, total per metode, dan pembayaran yang dibatalkan | D |
| GET | `/reports/*?format=csv` | Ekspor CSV | P |

## Throttle
Login 5/menit per IP+username; API umum 120/menit per pengguna.

## Pembaruan Pack 4 (Data Master dan Siswa)

Endpoint yang dibangun (menggantikan rincian lama di atas bila berbeda). Parameter rute memakai nama model.

| Method | Path | Izin | Keterangan |
|---|---|---|---|
| GET | `/units`, `/grade-levels?unit_id=`, `/academic-context` | master.view | Rujukan dan tahun ajaran/semester aktif |
| GET | `/academic-years` | master.view | Daftar + semester + jumlah rombel |
| POST/PUT/DELETE | `/academic-years[/{id}]` | master.manage | Buat/ubah dengan dua semester; hapus ditolak (409) bila aktif/punya rombel |
| POST | `/academic-years/{id}/activate`, `/semesters/{id}/activate` | master.manage | Satu tahun dan satu semester aktif (aktivasi semester ikut mengaktifkan tahunnya) |
| GET | `/classrooms?academic_year_id=&unit=&grade_level_id=` | master.view | Default: tahun aktif; memuat `students_count` |
| POST/PUT/DELETE | `/classrooms[/{id}]` | master.manage | Wali kelas: guru aktif, satu rombel per tahun; hapus ditolak bila ada siswa |
| GET | `/teacher-options?q=` | master.manage | Guru aktif + penanda sudah menjadi wali kelas |
| GET | `/students?q=&status=&unit=&classroom_id=&unplaced=` | students.view | Guru hanya melihat siswa rombel yang diwalikannya |
| GET | `/students/{id}` | students.view | Detail + wali + riwayat status (403 bila bukan siswanya) |
| POST/PUT/DELETE | `/students[/{id}]` | students.manage | Wali di-sinkron (id: ubah, tanpa id: tambah, hilang: hapus); hapus ditolak (409) bila ada keuangan/rapor |
| POST | `/students/{id}/status` | students.manage | Mutasi; keluar/lulus menutup enrollment tahun aktif |
| PUT | `/students/{id}/enrollment` | students.manage | Tempatkan/pindah rombel (memperbarui enrollment yang sama) |

## Pembaruan Pack 5 (Rapor dan Profil Sekolah)

Rute modul baru dimuat otomatis dari `backend/routes/v1/*.php` (lihat `docs/guides/MODULE_GUIDE.md`).

| Method | Path | Izin | Keterangan |
|---|---|---|---|
| GET | `/school-profile` | login | Profil yayasan/sekolah + nama kepala sekolah per unit |
| PUT | `/school-profile` | system.manage | Ubah profil (kop rapor, laporan, kwitansi) |
| GET | `/report-cards/classrooms` | reportcards.fill/manage | Rombel SD/SMP yang boleh dikerjakan (TU semua, guru rombel yang diwalikannya) |
| GET | `/report-cards?classroom_id=` | idem | Siswa rombel + status rapor semester aktif + hitungan |
| POST | `/report-cards` | idem | Buka rapor siswa `{student_id}`: membuat draft terisi dari template bila belum ada |
| GET | `/report-cards/{id}` | policy `view` | Rapor lengkap: isian, siswa, rombel, template (definisi + pengaturan halaman), kop sekolah, `editable` |
| PUT | `/report-cards/{id}` | policy `update` | Simpan isian `{data}` (divalidasi terhadap definisi template; kunci/kolom asing ditolak) |
| POST | `/report-cards/{id}/finalize` | policy `update` | Finalkan |
| POST | `/report-cards/{id}/unlock` | reportcards.unlock | Buka kunci `{reason}` (TU) |
| POST | `/report-cards/{id}/printed` | policy `view` | Catat pencetakan ke audit log |
| GET | `/report-cards/batch?classroom_id=` | idem | Semua rapor final satu rombel (cetak sekaligus) |

## Pembaruan Pack 6 (Modul Staf)

Rute modul staf dimuat otomatis dari `backend/routes/v1/staff.php`.

| Method | Path | Izin | Keterangan |
|---|---|---|---|
| GET | `/staff?q=&is_teacher=&is_active=&unit=&employment_status=&page=&per_page=` | staff.view | Daftar staf terpaginasi (15/hlm). `q` mencari nama/NIP/NUPTK; `unit` kode unit penugasan |
| GET | `/staff/{id}` | staff.view | Detail staf + penugasan unit + status akun pengguna + rombel perwalian aktif |
| POST | `/staff` | staff.manage | Tambah staf baru beserta penugasan unit |
| PUT | `/staff/{id}` | staff.manage | Ubah data staf dan sinkronisasi penugasan unit |
| POST | `/staff/{id}/deactivate` | staff.manage | Nonaktifkan staf (ditolak 422 bila sedang menjadi wali kelas aktif) |
| POST | `/staff/{id}/activate` | staff.manage | Aktifkan kembali staf |
| DELETE | `/staff/{id}` | staff.manage | Soft delete (ditolak 409 bila punya akun, wali kelas, penanggung jawab aset, atau kepala unit) |

## Pembaruan Pack 7 (Modul Inventaris)

Rute modul inventaris dimuat otomatis dari `backend/routes/v1/inventory.php`.

| Method | Path | Izin | Keterangan |
|---|---|---|---|
| GET | `/asset-categories` | inventory.view | Daftar semua kategori aset |
| POST | `/asset-categories` | inventory.manage | Tambah kategori baru (`code` unik) |
| PUT | `/asset-categories/{id}` | inventory.manage | Ubah data kategori |
| DELETE | `/asset-categories/{id}` | inventory.manage | Hapus kategori (ditolak 409 bila sedang digunakan aset) |
| GET | `/locations?unit=` | inventory.view | Daftar lokasi/ruang penempatan (`unit=shared` untuk fasilitas bersama) |
| POST | `/locations` | inventory.manage | Tambah lokasi/ruang baru |
| PUT | `/locations/{id}` | inventory.manage | Ubah data lokasi |
| DELETE | `/locations/{id}` | inventory.manage | Hapus lokasi (ditolak 409 bila digunakan aset atau riwayat perpindahan) |
| GET | `/assets?q=&unit=&category_id=&location_id=&item_condition=&status=&page=&per_page=` | inventory.view | Daftar aset terpaginasi (15/hlm). `q` mencari nama/kode; `unit=shared` untuk aset bersama |
| GET | `/assets/{id}` | inventory.view | Detail aset lengkap beserta relasi dan riwayat perpindahan/kondisi |
| POST | `/assets` | inventory.manage | Tambah aset baru (kode otomatis `AST-XXXX` bila dikosongkan) |
| PUT | `/assets/{id}` | inventory.manage | Ubah data aset |
| DELETE | `/assets/{id}` | inventory.manage | Hapus aset (soft delete) |
| GET | `/assets/{id}/movements` | inventory.view | Daftar riwayat perpindahan lokasi, kondisi, atau penghapusan aset |
| POST | `/assets/{id}/movements` | inventory.manage | Catat perpindahan lokasi (`move`), ubah kondisi (`condition`), atau penghapusan (`dispose`) |


