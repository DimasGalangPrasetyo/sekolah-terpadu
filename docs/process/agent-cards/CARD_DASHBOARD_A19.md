# KARTU: A-19 — Dashboard (Beranda)

**Pelaksana:** Antigravity · **Commit:** `feat(dashboard): beranda berisi ringkasan unit, keuangan, dan progres rapor`
**Baca dulu:** `AGENTS.md`, `docs/guides/MODULE_GUIDE.md`, `docs/guides/UI_GUIDE.md`, `docs/architecture/API.md` (baris `/dashboard`), contoh `features/finance/ReportSummary.tsx` dan `PaymentTab.tsx`
**Syarat:** backend `GET /dashboard` sudah terpasang dan ter-commit.

## Tujuan
Mengganti isi Beranda yang masih kosong dengan ringkasan yang berguna dan **sesuai peran**, serta merapikan satu menu yang usang.
**Hanya frontend.** Jangan mengubah backend, jangan menambah endpoint atau paket npm.

## Lingkup file
- Baru di `frontend/src/features/dashboard/`: `types.ts`, `api.ts`, `OverviewSection.tsx`, `UnitCards.tsx`, `FinanceSnapshot.tsx`, `ReportCardProgress.tsx`, `HomeroomSection.tsx`
- Ubah: `DashboardPage.tsx`
- Ubah kecil (merapikan menu usang): `frontend/src/app/navigation.tsx` dan `frontend/src/app/router.tsx` (lihat "Merapikan menu Laporan")
- Dokumen: satu baris `docs/process/PROGRESS.md` (`A-19 frontend | Selesai | <tanggal> | Antigravity | Beranda berisi ringkasan`)

## Kontrak API (`GET /api/v1/dashboard`, respons `{ data }`, tanpa parameter)
Nominal bilangan bulat rupiah. Bagian `overview` hanya ada untuk pengguna dengan izin `reports.view` (superadmin dan admin TU & keuangan); `homerooms` hanya ada untuk guru yang terhubung ke data staf (daftarnya bisa kosong). Salah satu bisa tidak ada: **tampilkan hanya bagian yang dikirim server**.

```ts
interface DashboardData {
  academic: { year: { id: number; name: string } | null; semester: { id: number; name: string } | null }
  overview?: {
    units: { code: string; name: string; students: number; classrooms: number; staff: number; assets: number }[]
    assets_general: number                               // aset tanpa unit
    report_cards: { unit: string; students: number; draft: number; final: number; not_started: number }[] | null  // null bila tidak ada semester aktif
    finance: {
      period: { from: string; to: string }               // awal bulan ini sampai hari ini (WIB)
      student_payments: number; other_income: number; total_income: number; expense: number; balance: number
      arrears: { students: number; invoices: number; outstanding: number } | null   // null bila terlalu banyak data
      today: { date: string; count: number; total: number }
    }
  }
  homerooms?: {
    id: number; name: string; unit: string | null; has_report_card: boolean; students: number
    draft: number | null; final: number | null; not_started: number | null          // null bila tidak ada semester aktif
  }[]
  generated_at: string
}
```
Tambahkan `getDashboard()` di `api.ts` dengan TanStack Query (`staleTime` 60 detik) dan tombol **Muat ulang**.

## Perilaku UI

### Kepala halaman
Sapaan singkat, lalu baris "Tahun ajaran **{year.name}** · **{semester.name}**" dan waktu pembaruan (`generated_at` dalam WIB). Bila `academic.year` kosong, tampilkan `Alert` kuning "Belum ada tahun ajaran aktif" (untuk TU/superadmin arahkan ke menu **Data Master**; untuk guru cukup informasi).

### `overview` (superadmin, admin TU & keuangan)
1. **Kartu per unit** (`UnitCards`): satu kartu untuk tiap unit (TK, SD, SMP) berisi `Statistic` besar **Siswa aktif**, dan baris kecil **Rombel · Staf · Aset**. Di bawah deretan kartu tampilkan "Aset tanpa unit: N" bila `assets_general > 0`.
2. **Keuangan bulan ini** (`FinanceSnapshot`): empat `Statistic`: **Penerimaan** (`total_income`, rincian kecil: pembayaran siswa dan kas masuk), **Pengeluaran**, **Saldo** (merah bila negatif), **Pembayaran hari ini** (`today.total`, "N pembayaran"). Satu kartu **Tunggakan jatuh tempo**: nominal `arrears.outstanding` dengan "N siswa · M tagihan" dan tombol **Lihat laporan** yang membuka `/keuangan`. Bila `arrears` null tampilkan "Terlalu banyak untuk diringkas, lihat laporan Tunggakan". Teks periode: "1 – {tanggal hari ini} {bulan}".
3. **Progres rapor** (`ReportCardProgress`, hanya bila `report_cards` tidak null dan tidak kosong): per unit satu baris `Progress` bertumpuk (Final hijau, Draft kuning, Belum dimulai abu) dengan angka di sampingnya. Untuk `null` tampilkan "Belum ada semester aktif".

### `homerooms` (guru wali kelas)
Satu kartu per rombel: nama rombel + unit, jumlah siswa, progres rapor (Final / Draft / Belum dimulai; sembunyikan progres bila `has_report_card` false), dan tombol **Buka Rapor** menuju `/rapor`. Daftar kosong: "Anda belum menjadi wali kelas pada tahun ajaran ini."

### Pintasan menu
Pertahankan kartu pintasan menu yang sudah ada, tetapi letakkan **di bawah** ringkasan dan pastikan ia hanya menampilkan menu yang boleh diakses pengguna seperti sekarang.

### Merapikan menu Laporan
Item menu **Laporan** (`/laporan`, key `reports`) hanya menampilkan halaman "sedang disiapkan", padahal laporan keuangan sudah ada di **Keuangan → tab Laporan**. Hapus item `reports` dari `NAV_ITEMS` di `navigation.tsx` dan entri `reports` pada peta `planned` di `router.tsx`. Jangan menyentuh entri lain di peta itu.

## Aturan umum
- Teks Indonesia; responsif sesuai `docs/guides/UI_GUIDE.md` (uji 375/768/1280): kartu `Col xs=24 sm=12 lg=8`, tanpa gulir ke samping.
- Nominal dengan `formatRupiah`. Tampilkan `Skeleton` saat memuat dan `Alert` bila gagal (pakai `getErrorMessage`).
- Jangan menyentuh berkas di luar lingkup. Jangan menambah paket npm. Jangan mengubah backend.

## Selesai bila
`npm run lint` dan `npm run build` lulus. Uji manual:
1. Sebagai `tu`: jumlah siswa, staf, dan aset per unit cocok dengan daftar di menu Siswa, Staf, dan Inventaris; Penerimaan, Pengeluaran, dan Saldo bulan ini cocok dengan **Keuangan → Laporan → Ringkasan** untuk periode yang sama; Tunggakan cocok dengan **Laporan → Tunggakan**.
2. Progres rapor: angka Final dan Draft berubah setelah satu rapor difinalkan lalu Beranda dimuat ulang.
3. Sebagai `guru1` yang menjadi wali kelas: hanya kartu rombel dan progres rapornya yang tampil, tanpa keuangan.
4. Sebagai superadmin: ringkasan tampil tanpa tombol tulis apa pun.
5. Tanpa tahun ajaran aktif: peringatan tampil dan halaman tidak error.
6. Menu **Laporan** sudah tidak ada; tampilan rapi di lebar 375 px.

## Berhenti dan laporkan jika
Kontrak API di atas tidak cocok dengan respons nyata, perlu menyentuh backend, atau instruksi ambigu. Jangan `git push`.
