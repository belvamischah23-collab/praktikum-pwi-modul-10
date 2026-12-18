# Card Management – MediClash v0.8.2 (tahap pengembangan)

Tahap ini berasal dari commit `c33cc91` branch `website` dan hanya menambahkan pengelolaan master kartu oleh admin. Kode Laravel ditulis untuk struktur website yang sudah ada. Belum dianggap rilis sebelum pengujian selesai.

## Fitur dan keputusan

- Admin lokal yang terautentikasi dapat melihat, mencari, memfilter, menambah, mengedit, menonaktifkan, dan mengaktifkan kembali kartu.
- Kode kartu harus unik, stabil, huruf kecil/angka/underscore. Nama, tipe, damage dasar, efek, jumlah penggunaan, energy cost, deskripsi, dan status dapat diatur. Batas nilai diperiksa di server.
- Deactivation mengganti status, bukan menghapus data. Ketik kode kartu untuk konfirmasi. Data tidak hilang dan dapat diaktifkan kembali melalui Edit Card.
- Halaman mengikuti shared layout, sidebar, warna, pagination dan komponen website v0.8.2. Rute dilindungi `GameAdminAccess`; form memakai CSRF token.
- Database `cards` dibuat oleh satu migrasi baru. Jika tabel sudah ada, migrasi berhenti. `db_pwi9` dilarang. API kartu, battle, story, leaderboard dan script Unity belum ditambahkan pada tahap ini.
- Master kartu bersifat data katalog. Edit damage di website belum mengubah gameplay Unity. Integrasi dengan Unity dibahas setelah API siap bersama teman yang mengurus Unity.

## Data Unity

`UNITY-CARD-CATALOG.csv` mencatat 36 nama skill dari scene aktif `SampleScene.unity`. Seeder opsional `UnityCatalogSeeder` menambahkan 32 kartu dengan nilai baseDamage yang konsisten, tanpa menimpa entri yang telah dibuat admin. Empat skill memiliki nilai berbeda pada scene dan sengaja tidak diimpor otomatis:

- Gut Sanitization Flush: 0/15
- Oral Rehydration Jet: 12/15
- Antiviral Dart: 0/15
- Capsid Disruption Field: 0/15

Klasifikasi passive/defense berdasarkan pengecekan nama pada script game; sisanya attack. Energy cost tidak ditentukan oleh data scene, sehingga default katalog 0, dan efek yang tidak diketahui dibiarkan kosong. Konfirmasi aturan gameplay kepada tim Unity sebelum dipakai sebagai konfigurasi inti.

## Validasi

`CardManagementTest` menguji akses guest, create/edit/deactivation/reactivation, validasi kode/nilai dan konfirmasi, pencarian/filter/pagination, serta seeder yang tidak menimpa data. Semua tes menggunakan SQLite in-memory. PHP executable tidak tersedia di lingkungan pembuat patch sehingga tes belum dijalankan. Jalankan `php artisan test` pada komputer pengembangan sebelum migrasi ke database gameplay.
