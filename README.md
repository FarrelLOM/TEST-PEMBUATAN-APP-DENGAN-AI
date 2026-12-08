# Inventaris RT

Aplikasi pencatatan barang untuk tim Rumah Tangga (RT). Foto barang, isi nama, simpan. Tidak perlu spreadsheet atau Google Drive lagi.

https://testapppembuatandenganai.vercel.app/

**username: admin**

**password: merdeka1945**

**Stack:** Laravel 12 · PHP 8.3 · MySQL · Blade + Alpine.js + Tailwind (CDN) · anime.js · Cloudinary (foto) · Azure OpenAI (opsional, isi otomatis dari foto)

## Menjalankan (5 menit)

Prasyarat: PHP 8.3 (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`), Composer 2, dan sebuah database MySQL kosong.

1. Ekstrak zip, buka terminal di folder `inventaris-rt`.
2. Buka `.env`, ganti semua nilai `ISI_...` (MySQL dan Cloudinary). `APP_KEY` sudah terisi. Untuk MySQL cloud yang mewajibkan TLS, arahkan `MYSQL_ATTR_SSL_CA` ke sertifikat CA; path relatif dibaca dari folder proyek. Jika aplikasi berada di belakang reverse proxy, isi `TRUSTED_PROXIES` dengan IP/CIDR proxy tepercaya, dipisahkan koma.
3. Jalankan:

```bash
composer install
php artisan app:setup
php artisan serve
```

`php artisan app:setup` membuat database (jika belum ada), seluruh tabel, kategori/lokasi awal, barang contoh, dan akun login dari `.env`. Aman dijalankan ulang (data tidak dihapus). Opsi: `--no-demo` (tanpa barang contoh), `--fresh` (hapus semua lalu bangun ulang), `--akun` (hanya sinkronkan akun login).

4. Buka http://localhost:8000

Login memakai **username dan password dari `.env`** (`ADMIN_USERNAME`, `ADMIN_PASSWORD`, dan opsional `STAF_USERNAME`, `STAF_PASSWORD`). Nilai bawaan: admin / `GantiSandi123` dan staf / `GantiSandiStaf123`. Setelah mengubahnya di `.env`, jalankan `php artisan app:setup --akun`. Sandi disimpan ter-hash di database, bukan teks biasa.

Jika muncul galat "table ... doesn't exist", jalankan `php artisan app:setup` (atau `php artisan app:setup --fresh` bila tabelnya setengah jadi).

Jika `APP_KEY` perlu dibuat ulang: `php artisan key:generate` (catatan di barang yang sudah terenkripsi tidak terbaca lagi dengan kunci baru).

## Skenario demo singkat

1. Masuk dengan akun staf dari `.env`. Dashboard menampilkan ringkasan dan stok menipis.
2. Tap **Tambah**, ambil foto barang. Nama dan kategori terisi otomatis jika `AZURE_OPENAI_*` diisi. Tap **Simpan barang**.
3. Buka **Barang**, cari dengan kata kunci, filter kategori/lokasi, atau centang **Stok menipis**.
4. Buka sebuah barang, pilih **Keluar**, atur jumlah, simpan. Riwayat dan stok langsung berubah.
5. Tap **Unduh Excel (CSV)**.
6. Masuk sebagai Admin untuk mengelola kategori, lokasi, pengguna, dan menghapus barang.

## AI dari foto (Azure OpenAI)

1. Di portal Azure buat resource **Azure OpenAI** (atau proyek di Azure AI Foundry), lalu **deploy** model bervisi, misalnya `gpt-4o-mini` (paling hemat kredit).
2. Salin **Endpoint**, **Key**, dan **nama deployment** ke `.env` (`AZURE_OPENAI_ENDPOINT`, `AZURE_OPENAI_API_KEY`, `AZURE_OPENAI_DEPLOYMENT`).
3. Selesai. Tanpa isian ini, form tetap bisa diisi manual. Setiap foto memakai mode `detail=low` sehingga biayanya sangat kecil.

Opsi lain: `AI_PROVIDER=anthropic` (butuh `ANTHROPIC_API_KEY`) atau `AI_PROVIDER=none`.

Saat fitur ini aktif, foto yang dipilih untuk analisis dikirim ke penyedia AI yang dikonfigurasi. Jangan kirim foto yang memuat informasi sensitif atau pribadi.

## Keamanan

- Kata sandi di-hash bcrypt (`BCRYPT_ROUNDS=12`), dengan aturan minimal 8 karakter berisi huruf dan angka untuk pengguna baru.
- Kolom catatan barang dienkripsi (AES-256 lewat `APP_KEY`), sesi juga dienkripsi (`SESSION_ENCRYPT=true`).
- CSRF di semua form, validasi server-side, pembatasan percobaan masuk (6x/menit), regenerasi sesi saat masuk.
- Hak akses: hanya admin yang boleh menghapus barang dan membuka Pengaturan.
- Kunci Cloudinary dan layanan AI hanya dipakai di server; upload memakai tanda tangan (signed upload). Browser tidak pernah melihat rahasia API.
- Ekspor CSV menetralkan teks yang dapat ditafsirkan aplikasi spreadsheet sebagai formula.
- Header keamanan (nosniff, X-Frame-Options, HSTS saat HTTPS), `.env` tidak ikut repositori (`.gitignore`).

## Kecepatan dan skalabilitas

- Foto dikecilkan di browser sebelum diunggah, lalu disajikan lewat CDN Cloudinary dengan `f_auto,q_auto` dan thumbnail kotak.
- Index database untuk pencarian, filter, dan stok; eager loading di semua daftar; pagination 12 per halaman.
- Ringkasan dashboard di-cache dan otomatis dibuang saat data berubah.
- Stok masuk/keluar memakai transaksi dengan kunci baris, jadi dua petugas bersamaan tidak membuat stok salah.
- Ekspor CSV streaming (hemat memori). Sesi dan cache memakai file; saat pengguna bertambah atau memakai beberapa server, ganti ke `database` atau Redis lewat `.env`.

## Untuk produksi

Atur `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, jalankan lewat HTTPS, lalu `php artisan config:cache route:cache view:cache`. Ganti `ADMIN_PASSWORD` dan `STAF_PASSWORD` (di produksi, `app:setup` menolak sandi bawaan).

## Deployment Sementara

https://testapppembuatandenganai.vercel.app/
