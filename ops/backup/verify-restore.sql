-- Pemeriksaan sesudah pemulihan. Jalankan pada basis data hasil pulih DAN pada produksi, lalu bandingkan angkanya:
--   mysql --defaults-extra-file=... NAMA_DB < verify-restore.sql
-- Selisih kecil wajar bila ada transaksi setelah waktu cadangan; selisih besar berarti cadangan bermasalah.

SELECT 'siswa aktif'            AS pemeriksaan, COUNT(*) AS nilai FROM students WHERE deleted_at IS NULL AND status = 'active'
UNION ALL SELECT 'staf aktif',                    COUNT(*) FROM staff WHERE deleted_at IS NULL AND is_active = 1
UNION ALL SELECT 'tagihan (tidak void)',          COUNT(*) FROM invoices WHERE status <> 'void'
UNION ALL SELECT 'total tagihan (Rp)',            COALESCE(SUM(total_amount), 0) FROM invoices WHERE status <> 'void'
UNION ALL SELECT 'pembayaran valid',              COUNT(*) FROM payments WHERE status = 'valid'
UNION ALL SELECT 'total pembayaran valid (Rp)',   COALESCE(SUM(amount), 0) FROM payments WHERE status = 'valid'
UNION ALL SELECT 'transaksi kas valid',           COUNT(*) FROM cash_transactions WHERE status = 'valid'
UNION ALL SELECT 'rapor final',                   COUNT(*) FROM report_cards WHERE status = 'final'
UNION ALL SELECT 'entri audit log',               COUNT(*) FROM audit_logs;
