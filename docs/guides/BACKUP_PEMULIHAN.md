# Cadangan dan Pemulihan

Runbook operasional untuk server produksi. Rancangan dan target ada di
[DEPLOYMENT.md](../architecture/DEPLOYMENT.md) §6. Skrip ada di folder [`ops/backup/`](../../ops/backup/).

> Cadangan yang belum pernah diuji pulih dianggap **belum ada**.

## Target

| Ukuran | Target |
|---|---|
| Kehilangan data maksimal (RPO) | 24 jam |
| Waktu pemulihan (RTO) | 4 jam |
| Retensi | 14 harian, 8 mingguan, 6 bulanan |
| Lokasi | Di server **dan** di luar server |

## Isi cadangan

| Item | Cara |
|---|---|
| Basis data | `mysqldump --single-transaction`, dikompres, **dienkripsi** (GPG AES-256), diberi checksum SHA-256 |
| Berkas unggahan | Arsip `tar.gz` terenkripsi dari `storage/app` |
| Salinan luar server | Perintah `OFFSITE_CMD` (rsync atau rclone) setelah tiap cadangan |

## Pemasangan satu kali

1. Buat pengguna MySQL khusus cadangan dengan hak minimum (`SELECT, LOCK TABLES, SHOW VIEW, TRIGGER, EVENT`).
2. Salin `ops/backup/backup.env.example` ke `/etc/sekolah-terpadu/backup.env`, isi nilainya, lalu `chmod 600`.
3. Buat berkas opsi MySQL `/etc/sekolah-terpadu/mysql-backup.cnf` (`[client]`, `user`, `password`) dengan `chmod 600`.
4. Buat frasa sandi acak yang panjang di `/etc/sekolah-terpadu/backup.passphrase` (`chmod 600`).
   **Simpan salinan frasa sandi di tempat aman terpisah dari server** (misalnya penyimpan kata sandi pemilik). Tanpa frasa ini cadangan tidak dapat dibuka.
5. Isi `OFFSITE_CMD` agar ada salinan di luar server. Jika dikosongkan, skrip mencatat peringatan di log.
6. Jadwalkan dengan cron pengguna khusus, misalnya setiap hari 01.15:
   ```
   15 1 * * * /opt/sekolah-terpadu/ops/backup/backup-db.sh
   ```
7. Jalankan sekali secara manual dan periksa `BACKUP_DIR/backup.log`.

## Pemantauan harian (1 menit)

- Baris terakhir `backup.log` bertanggal hari ini dan berbunyi "Salinan luar server selesai".
- Ukuran berkas `db-*.sql.gz.gpg` terbaru wajar dan tidak menyusut drastis dibanding kemarin.
- Tidak ada baris "GAGAL" atau "PERINGATAN".

## Uji pemulihan bulanan

Lakukan di server uji, **bukan** di basis data produksi:

```
ops/backup/restore-db.sh /var/backups/sekolah-terpadu/daily/db-YYYYMMDD-HHMMSS.sql.gz.gpg sekolah_uji
mysql --defaults-extra-file=/etc/sekolah-terpadu/mysql-backup.cnf sekolah_uji < ops/backup/verify-restore.sql
mysql --defaults-extra-file=/etc/sekolah-terpadu/mysql-backup.cnf sekolah_terpadu < ops/backup/verify-restore.sql
```

Bandingkan kedua keluaran (jumlah siswa aktif, total tagihan, total pembayaran, rapor final, entri audit). Selisih kecil wajar bila ada transaksi setelah waktu cadangan; selisih besar berarti cadangan bermasalah dan harus diselidiki **hari itu juga**. Catat tanggal, berkas yang diuji, dan hasilnya pada tabel di bawah. Hapus basis data uji setelahnya.

| Tanggal uji | Berkas cadangan | Hasil | Penguji |
|---|---|---|---|
| | | | |

## Pemulihan saat terjadi bencana

1. Matikan aplikasi (mode pemeliharaan) agar tidak ada data baru masuk.
2. **Ambil dulu cadangan kondisi terakhir**, sekalipun rusak, sebagai bahan penyelidikan.
3. Pilih cadangan terbaru yang lolos pemeriksaan checksum. Bila server hilang, ambil dari salinan luar server.
4. Pulihkan ke basis data kosong:
   ```
   ops/backup/restore-db.sh <berkas.sql.gz.gpg> sekolah_terpadu --izinkan-timpa
   ```
   Skrip menolak menimpa basis data produksi tanpa `--izinkan-timpa`, menolak berkas yang checksum-nya tidak cocok, dan tidak mengubah apa pun bila dekripsi gagal.
5. Pulihkan berkas unggahan dari arsip `uploads-*.tar.gz.gpg` bila dipakai.
6. Jalankan `php artisan migrate --force`, lalu `verify-restore.sql`, dan login untuk memeriksa data.
7. Hidupkan aplikasi, umumkan jendela data yang hilang (sejak waktu cadangan), dan catat kejadiannya.

## Catatan keamanan

- Berkas cadangan berisi data pribadi siswa; selalu terenkripsi dan berizin `600`. Jangan menyalinnya ke komputer pribadi tanpa enkripsi.
- Rotasi frasa sandi minimal setahun sekali; simpan frasa lama selama masih ada cadangan yang memakainya.
- `OFFSITE_CMD` sebaiknya menyalin ke tujuan yang **tidak bisa dihapus oleh server aplikasi** (hak tulis saja) agar serangan pada server tidak ikut menghapus cadangan.

## Status verifikasi skrip

Skrip diuji dengan `mysqldump` dan `mysql` tiruan: enkripsi, checksum, izin berkas `600`, rotasi, salinan luar server, pemulihan, penolakan menimpa produksi, deteksi checksum rusak, dan frasa sandi salah. Pengujian itu juga menemukan dan memperbaiki satu bug (rotasi menghentikan skrip sebelum salinan luar server). **Belum diuji terhadap MySQL asli**; jalankan satu kali di server sesungguhnya dan lakukan uji pemulihan pertama sebelum data nyata dimasukkan.
