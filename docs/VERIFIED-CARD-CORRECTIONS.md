# Empat kartu — revisi katalog yang disetujui

Deskripsi kartu dari tim (21 Desember 2026) menjadi acuan katalog, bukan bukti bahwa efek sudah diterapkan di APK. CSV hasil audit scene sebelumnya tetap merupakan rekaman historis.

| Card code | Tipe | Base damage | Effect type | Effect value | Efek tambahan |
| --- | --- | ---: | --- | ---: | --- |
| antiviral_dart | attack | 15 | attack_reduction | -3 | Pengurangan serangan permanen |
| capsid_disruption_field | defense | 0 | damage_reduction | 50 | 50%, pertahanan lawan -5 ronde berikut |
| gut_sanitization_flush | defense | 0 | damage_reduction | 50 | 50%, hambat gerakan ronde berikut jika diserang bakteri usus |
| oral_rehydration_jet | attack | 12 | heal | 15 | Pulihkan 15 HP, atasi dehidrasi |

Kode kartu dipertahankan sesuai Unity; nama Capsid (bukan Caspid).
Oral dikategorikan attack karena memberi damage langsung dan sistem katalog memakai satu tipe; efek healing disimpan terpisah. Kolom effect_value menyimpan satu nilai utama; efek lain disimpan di effect_description. Energi dan limit penggunaan belum disepakati: kartu baru memakai default energi 0 dan limit kosong; pengaturan kartu lama dipertahankan.

## Instalasi
Tidak ada migrasi baru, perubahan API, atau perubahan file Unity.
Jalankan hanya pada database MediClash lokal setelah backup dan pengujian.
Pada instalasi kosong, impor 32 kartu awal dengan `php artisan db:seed --class=UnityCatalogSeeder`, lalu jalankan `php artisan db:seed --class=VerifiedCardCorrectionSeeder`.
Seeder kedua menambah atau memperbaiki hanya empat kode di atas dan mempertahankan ID, status, energi, dan batas penggunaan entri yang sudah ada. Jalankan ulang hanya jika bermaksud menerapkan nilai yang disetujui kembali; perubahan admin pada metadata empat kartu akan tertimpa.

Battle Log tetap menyimpan damage yang dilaporkan Unity, bukan base damage katalog. Jangan mengubah log historis #15. Uji APK setelah tim Unity menyamakan data karakter dan marker serta logika efek. Pembetulan katalog tidak mengubah APK yang sudah terpasang.
