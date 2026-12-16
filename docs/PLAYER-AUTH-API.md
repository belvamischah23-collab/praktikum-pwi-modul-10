# MediClash v0.7 — Player Authentication REST API

Kontrak API untuk programmer Unity. Backend memakai tabel `players` yang
sudah digunakan oleh admin portal. Admin portal tetap local-only dan memakai
guard `game_admin`, terpisah dari autentikasi Bearer token pemain.

## Base URL

- Laravel lokal (uji di laptop): `http://127.0.0.1:8000/api/v1`.
- Uji HP satu Wi-Fi membutuhkan alamat LAN laptop yang menjalankan Laravel,
  misalnya `http://<IP-LAN-LAPTOP>:8000/api/v1`, bukan 127.0.0.1.
  Gunakan hanya jaringan pengembangan tepercaya dan akun dummy; HTTP tidak
  mengenkripsi password atau token.
- Deployment VPS: URL HTTPS final harus disepakati setelah deployment.
  Jangan kirim password atau token asli melalui HTTP publik.
- Header: `Accept: application/json`. Untuk POST JSON tambahkan
  `Content-Type: application/json`. Endpoint terlindungi memerlukan
  `Authorization: Bearer <token>`.

## Endpoint

| Method | Path relatif base URL | Auth | Hasil sukses |
|---|---|---|---|
| POST | /register | Tidak | 201 |
| POST | /login | Tidak | 200 |
| GET | /me | Bearer | 200 |
| POST | /logout | Bearer | 200 |

Tidak ada endpoint publik untuk melihat daftar pemain, mengubah status, mengubah
password, atau menghapus akun pemain di versi ini.

## Register

```json
{
  "username": "DemoPlayer",
  "password": "DummyPassword123!",
  "password_confirmation": "DummyPassword123!",
  "device_name": "unity-phone"
}
```

Username: 3–20 karakter ASCII (huruf, angka, underscore), unik sesuai aturan
collation database yang sama dengan fitur CRUD admin.
Password minimal 8 karakter, maksimal 72 byte UTF-8, tanpa null byte.
Konfirmasi password harus sama. Device name opsional, maksimal 100 karakter.

Registrasi berhasil langsung menghasilkan sesi login dan mengisi last_login_at.
Akun dibuat aktif. Tidak ada data password dalam respons.

## Login

```json
{
  "username": "DemoPlayer",
  "password": "DummyPassword123!",
  "device_name": "unity-phone"
}
```

Response register / login memakai envelope yang serupa dengan client versi
backup teman (success, message, data). Contoh data respons fiktif:

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "player": {
      "id": 1,
      "username": "DemoPlayer",
      "display_name": "DemoPlayer",
      "status": "active",
      "last_login_at": "2026-12-16T12:00:00+00:00",
      "created_at": "2026-12-16T12:00:00+00:00"
    },
    "token": "<token-dari-server>",
    "token_type": "Bearer",
    "expires_at": "2026-12-23T12:00:00+00:00"
  }
}
```

ID adalah identitas pemain yang dirujuk oleh fitur game berikutnya, bukan
username yang bisa berubah melalui admin. display_name saat ini sama dengan
username (bukan kolom terpisah).

## Profil dan logout

GET /me mengembalikan envelope success, message, data. Field data langsung
berisi objek player seperti di atas, bukan objek berisi field player/token.
Server mengambil identitas dari Bearer token, bukan player_id dari client.

POST /logout tidak memerlukan request body. Mengembalikan success=true,
message, data=null. Token sesi tersebut dicabut; token device lain tetap aktif.

## Status dan error

| HTTP | Makna |
|---|---|
| 401 | Kredensial salah atau token hilang, tidak valid, kedaluwarsa, dicabut, atau jenis token salah |
| 403 | Pemain sedang diblokir atau tidak aktif |
| 422 | Payload tidak valid (termasuk username duplikat dan konfirmasi password) |
| 429 | Terlalu banyak request; tunggu sesuai header Retry-After bila tersedia |
| 500 | Kesalahan server; jangan tampilkan detail internal ke pemain |

Untuk kesalahan autentikasi yang dihasilkan controller, body memakai success,
message, data. Error dari middleware autentikasi Laravel bisa hanya memiliki
message. Error validasi Laravel memiliki message dan objek errors. Unity harus
menangani status HTTP terlebih dahulu, bukan mengasumsikan selalu ada data.

Setelah password cocok, 403 login memberi data.status (temporary, permanent,
atau unknown) dan data.banned_until (ISO 8601 atau null). Alasan ban admin
tidak dikirimkan oleh API ini. Temporary ban yang telah berakhir dihitung aktif.
Ban dari admin mencabut semua token pemain. Unban atau habis masa ban tidak
menghidupkan kembali token yang telah dicabut; pemain harus login ulang.
Penghapusan akun juga mencabut semua token dan mempertahankan admin activity log.

Token berlaku paling lama tujuh hari sejak dibuat. Setiap login membuat token
baru. Simpan token di memori atau penyimpanan kredensial aman perangkat, bukan
PlayerPrefs plaintext, file log, atau GitHub. Jangan menyimpan password di client.
Token di database disimpan dalam bentuk hash oleh Sanctum.

Batas register: 5 request/menit per IP. Batas login: 30 request/menit per IP
dan 5 request/menit untuk kombinasi username+IP. Endpoint me/logout: throttle
60 request/menit dengan limit standar Laravel. Deployment memerlukan cache
limiter yang persisten dan konfigurasi trusted proxy yang benar bila ada proxy.

## Catatan integrasi Unity dari branch backup

Client lama menggunakan base URL /api dan path /auth/register, /auth/login,
serta /auth/logout. Kontrak v0.7 memakai /api/v1 dan /register, /login,
/me, /logout. Ubah endpoint di Unity; jangan merge branch backup seluruhnya.

- Tambahkan password_confirmation pada model request register C#.
- Gunakan ID player dari response. display_name tetap ada sebagai alias.
- wins, losses, card CRUD, battle, story progress belum bagian dari kontrak v0.7.
- Penanganan 401: hapus token yang tidak valid dari client dan tampilkan login.
  Untuk 403 tampilkan status akun, jangan mencoba login otomatis terus-menerus.
- Token aplikasi bukan pengganti otoritas gameplay, reconnect, atau verifikasi
  hasil battle. Fitur tersebut akan dirancang terpisah.

Waktu pada contoh respons di atas adalah contoh, bukan data dari game sungguhan.

## Operasional

Jalankan pengujian feature dengan SQLite :memory: (jangan menjalankannya
pada database produksi). Jalankan migration biasa pada database MediClash
yang telah diverifikasi; jangan memakai migrate:fresh. Nama migration token
dipertahankan sama dengan branch backup untuk kompatibilitas histori migrasi.
Bila migration sudah tercatat, periksa struktur tabel dan jangan membuat
migration duplikat.

Pada deployment, gunakan HTTPS, APP_DEBUG=false, konfigurasi cache persisten,
dan jadwalkan pembersihan token kadaluwarsa (misalnya command Artisan
sanctum:prune-expired --hours=24). Admin portal tetap local-only sampai
konfigurasi keamanan deployment disepakati.
