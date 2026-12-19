# Battle Log — tahap kedua
Baseline: website c33cc91 + MediClash-Card-Management.zip (patch 12 file). Tidak memakai patch gameplay besar.

- Admin lokal dapat melihat daftar (10/page), mencari ID/kode/username/stage, memfilter mode, status, source, dan membuka detail hit (20/page).
- Data battle/log bersifat read-only pada website. Status dan winner adalah laporan dari klien, belum diverifikasi server.
- Nama pemain/lawan/kartu adalah snapshot; relasi akun nullable dengan ON DELETE SET NULL. Penghapusan pemain tidak menghilangkan battle. Untuk data kompetitif, kebijakan penyimpanan dan privasi perlu ditentukan sebelum publikasi.
- Dua tabel baru: battles, battle_logs. ID turn unik per battle. Skema ini merupakan dasar untuk API lanjutan; disconnect/reconnect/checkpoint, validasi transaksi dan autentikasi laporan Unity belum diimplementasikan.
- Tidak mengubah routes/api.php, data cards, database praktikum, atau kode Unity.
- Contoh lokal: php artisan mediclash:battle-demo menambahkan hingga 12 battle simulasi berlabel Demo, tanpa akun dummy. Tidak ditampilkan dalam statistik Unity. Tidak menimpa battle yang sudah ada. php artisan mediclash:battle-demo --clear hanya menghapus source demo dengan kode fixture yang ditetapkan; log terkait dibersihkan oleh FK. Command hanya bisa dijalankan pada APP_ENV=local, MySQL game_backend_local.
- Jalankan php artisan test. 7 test baru untuk Battle Log, 78 sebelumnya. Runtime PHP tidak tersedia di lingkungan pembuatan patch; uji di PC wajib.
