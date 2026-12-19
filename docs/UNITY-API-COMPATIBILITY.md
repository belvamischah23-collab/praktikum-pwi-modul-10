# Unity API Compatibility — tahap 1 (v0.11.1)

Source contract: Unity terbaru dari Packages.zip, Assets/Scripts/MediClashApi.cs
dan PanelAkunMenu.cs. BaseUrl ditambahkan /api oleh Unity. Client membaca
response JSON data, data.token, data.player, dan array unlocked_stages /
completed_stages.

| Method | URL Unity | Controller existing |
|---|---|---|
| POST | /api/auth/register | PlayerAuthController::registerForUnity |
| POST | /api/auth/login | PlayerAuthController::login |
| GET | /api/auth/me | PlayerAuthController::me |
| POST | /api/auth/logout | PlayerAuthController::logout |
| GET | /api/story/progress | StoryProgressController::show |
| POST | /api/story/autosave | StoryProgressController::save |

Semua endpoint /api/v1 tetap tersedia. Alias bukan auth stack baru.
Register Unity menerima satu password karena panel Unity tidak menyediakan
kolom konfirmasi. Jika confirmation dikirim, harus cocok. Minimum 8 karakter
tetap berlaku (UI Unity masih mengatakan minimal 6), hashing, validasi username,
named rate limiter bersama, Sanctum dan PlayerApiAccess tetap berlaku.
Tidak ada perubahan database, engine Unity, ataupun data produksi.
Wins dan losses belum dihitung oleh backend; Unity akan memakai fallback 0.
Story progress adalah laporan client, bukan bukti kemenangan. Client saat ini
hanya membaca daftar babak terbuka dan selesai; resume dialog tidak terbukti.
Battle API dan integrasi katalog kartu belum termasuk; jangan menganggap
seluruh integrasi sudah selesai. Gameplay masih berjalan offline jika request gagal.
Penggunaan token pada HTTP hanya untuk development loopback, gunakan HTTPS
untuk penggunaan jaringan dengan akun nyata.

## Uji lokal
- php artisan optimize:clear
- php artisan test --filter=UnityCompatibilityTest (target 6 passed)
- php artisan test (target 99 passed, tidak ada migration baru)
- php artisan route:list --path=api
- php artisan serve
- Unity Editor pada PC sama: buka scene Main Menu, panel Akun, isi alamat
  http://127.0.0.1:8000/api, jangan tambah v1.
- Gunakan akun uji baru dengan password minimal 8 karakter; cek registrasi,
  logout, login, halaman Players website. Selesaikan babak story untuk melihat
  autosave pada /website/story; restart game, login, cek babak terbuka.
- Battle belum dicakup; request battle dapat gagal 404 sampai tahap berikutnya.
- Jangan kirim token/password di screenshot. Jangan commit .env, ZIP, atau data.

Patch diperiksa secara statis pada salinan baseline c33cc91 dengan empat patch
website sebelumnya dan koreksi manual. Runtime PHP dan Unity tidak tersedia
di lingkungan pembuat. Pengujian sebenarnya wajib dilakukan pada PC pengembang.
