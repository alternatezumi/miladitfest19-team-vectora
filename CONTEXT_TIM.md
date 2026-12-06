# CONTEXT_TIM.md — Kontrak Bersama PKL Tertata

> **Versi 1.1** · Penulis tunggal: Lead `be-core` (M. Azmi Farhan). Anggota lain **baca saja**; usul perubahan lewat grup.
> Perubahan kontrak diumumkan dengan awalan `[KONTRAK BERUBAH]` dan wajib dibalas "siap" oleh 3 anggota lain.
> Baca ulang: sebelum fitur baru, setelah `merge dev`, saat error `Route [...] not defined` / `Undefined variable` / `Unknown column`, dan sebelum menulis prompt ke AI.

---

## 1. Identitas & Stack

| Item | Nilai |
| --- | --- |
| Proyek | **PKL Tertata: Peta Lapak, Perizinan, dan Retribusi Transparan** (repo `pkl-tertata`) |
| Framework | Laravel 13 (PHP 8.3+) |
| Database | MySQL, nama `db_pkl_tertata`, collation `utf8mb4_unicode_ci` |
| Port MySQL | Beda per laptop (3306/3307). `.env` **lokal, tidak pernah di-commit / diubah orang lain / diubah AI** |
| Auth | Guard `web` (session), provider `users` → model `App\Models\Pengguna` (tabel `pengguna`) |
| Peta | Leaflet + OpenStreetMap |
| Perintah sinkron | `git merge dev` → `composer install` → `npm install` → `npm run build` → `php artisan migrate:fresh --seed` |

---

## 2. Branch, Pemilik & Zona

Semua branch dibuat dari `dev`. **Tidak ada push langsung ke `dev`/`main`**, semua lewat Pull Request (`base: dev`, metode *Create a merge commit*).

| Branch | Pemilik | Tanggung jawab |
| --- | --- | --- |
| `be-core` | M. Azmi Farhan (Lead Backend) | DB & seeder, Auth 4 peran + RBAC, API Peta Publik, Pendaftaran, Verifikasi Satpol PP, `CONTEXT_TIM.md` |
| `be-retribusi` | Ahmad Rivani | Helper Log Audit, Zona & Tarif, Tagihan & Pelunasan, Ekspor PDF |
| `fe-peta` | Muhammad Irpan Alpajri | Layout utama, CSS, Peta Publik (Leaflet), Detail Lapak |
| `fe-dashboard` | Muhammad Umar Faruq | Login, Form Pendaftaran, Dasbor Verifikasi, Dasbor Retribusi |

### Matriks Zona Hijau (boleh edit) / Terlarang (jangan sentuh)

| Lokasi | `be-core` | `be-retribusi` | `fe-peta` | `fe-dashboard` |
| --- | --- | --- | --- | --- |
| `database/migrations`, `database/seeders` | HIJAU | TERLARANG (minta lewat grup) | TERLARANG | TERLARANG |
| `app/Models` | HIJAU | HIJAU hanya `TagihanRetribusi` & `LogAudit` | TERLARANG | TERLARANG |
| Controller Auth, Lapak, Perizinan, Peta (API) | HIJAU | TERLARANG | TERLARANG | TERLARANG |
| Controller Zona, Tarif, Tagihan, Ekspor, helper Log Audit | TERLARANG (review) | HIJAU | TERLARANG | TERLARANG |
| `resources/views/layouts`, `peta`, `lapak-detail` | TERLARANG | TERLARANG | HIJAU | TERLARANG (hanya memakai layout) |
| `resources/views/auth`, `pendaftaran`, `verifikasi`, `retribusi` | TERLARANG | TERLARANG | TERLARANG | HIJAU |
| `resources/css`, `resources/js` | TERLARANG | TERLARANG | HIJAU | HIJAU hanya file berawalan `dashboard-` |
| Konfigurasi Vite/Tailwind, `composer.json`, `package.json` | HIJAU | minta ke be-core | minta ke be-core | minta ke be-core |
| `routes/web.php` | blok A & B | blok C | blok D1 | blok D2 |
| `.env` | lokal | lokal | lokal | lokal |
| `CONTEXT_TIM.md` | HIJAU (satu-satunya penulis) | baca | baca | baca |

Jika ingin mengedit Zona Terlarang: **berhenti**, kirim `[MINTA] file/folder - alasan - dibutuhkan jam berapa`.

### Sekat blok `routes/web.php`
Tiap blok dibuka/ditutup komentar `// ===== BLOK X: ... — MULAI =====` / `SELESAI =====`. **Jangan** memindah/memformat ulang baris di luar bloknya sendiri (matikan auto-format seluruh file). Tambah rute baru di **baris paling bawah blok** sendiri. Nama route wajib tercatat di seksi 4 sebelum dipakai Frontend.

---

## 3. Kamus Data (7 Entitas)

Semua nama tabel & kolom: huruf kecil, bahasa Indonesia, `snake_case`. Model di `app/Models` (namespace `App\Models`).
Nilai status **case-sensitive persis** seperti tertulis.

### 3.1 `pengguna` (model `Pengguna`)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `nama` | string | |
| `email` | string, unique | |
| `password` | string | hash (cast `hashed`) |
| `no_hp` | string(20), null | |
| `peran` | enum | `pkl`, `ketua_paguyuban`, `admin_satpol`, `admin_disperindag` (default `pkl`) |
| `paguyuban_id` | FK → `paguyuban.id`, null | |
| `remember_token`, `created_at`, `updated_at` | | |

### 3.2 `paguyuban` (model `Paguyuban`)
`id`, `nama_kelompok` (string), `kawasan` (string), `ketua_id` (FK → `pengguna.id`, null), `timestamps`.

### 3.3 `zona` (model `Zona`)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `nama_ruas` | string | |
| `kecamatan` | string | |
| `status_zona` | enum | `diizinkan`, `dilarang` |
| `jam_mulai`, `jam_selesai` | time, null | jam berjualan yang diizinkan (null = tanpa batas) |
| `tarif_resmi` | unsigned bigint | rupiah (angka simulasi) |
| `satuan_periode` | string | `harian` / `bulanan` |
| `timestamps` | | |

### 3.4 `lapak` (model `Lapak`)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `pemilik_id` | FK → `pengguna.id` | |
| `zona_id` | FK → `zona.id` | |
| `paguyuban_id` | FK → `paguyuban.id`, null | |
| `nama_usaha`, `jenis_dagangan` | string | |
| `panjang`, `lebar` | decimal(5,2) | meter |
| `latitude`, `longitude` | decimal(10,7) | |
| `foto` | string, null | path relatif di disk `public` |
| `jam_mulai`, `jam_selesai` | time | jam berjualan lapak |
| `status_peta` | enum | `hijau`, `kuning`, `merah` (default `kuning`) |
| `timestamps` | | |

### 3.5 `perizinan` (model `Perizinan`) — riwayat; **izin terakhir (id terbesar per lapak)** yang berlaku
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `lapak_id` | FK → `lapak.id` | |
| `status` | enum | `Pending`, `Approved`, `Rejected` (default `Pending`) |
| `pemeriksa_id` | FK → `pengguna.id`, null | petugas Satpol PP |
| `tanggal_keputusan` | datetime, null | |
| `catatan` | text, null | **internal**, wajib diisi bila `Rejected` |
| `masa_berlaku` | date, null | |
| `timestamps` | | |

### 3.6 `tagihan_retribusi` (model `TagihanRetribusi`)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `lapak_id` | FK → `lapak.id` | |
| `periode` | string(20) | contoh `2026-12` |
| `nominal` | unsigned bigint | rupiah |
| `status` | enum | `Belum Lunas`, `Lunas` (default `Belum Lunas`) |
| `tanggal_pelunasan` | datetime, null | |
| `petugas_id` | FK → `pengguna.id`, null | |
| `kode_referensi` | string, unique | format `RET-YYYYMM-XXXXXX` (6 huruf/angka acak kapital) |
| `timestamps` | | |

### 3.7 `log_audit` (model `LogAudit`)
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `pengguna_id` | FK → `pengguna.id`, null | |
| `aksi` | string | contoh `login`, `ajukan_lapak`, `setujui_izin`, `tolak_izin`, `ubah_zona`, `terbit_tagihan`, `tandai_lunas` |
| `jenis_objek` | enum | `lapak`, `perizinan`, `tagihan`, `zona`, `auth` |
| `objek_id` | unsigned bigint, null | |
| `waktu` | datetime | |
| `keterangan` | text | |
| `timestamps` | | |

### 3.8 Relasi Eloquent (nama persis)
- `Pengguna`: `paguyuban()`, `paguyubanDipimpin()`, `lapak()`, `logAudit()`, `perizinanDiperiksa()`, `tagihanDicatat()`; helper `punyaPeran(...$peran)`
- `Paguyuban`: `ketua()`, `anggota()`, `lapak()`
- `Zona`: `lapak()`
- `Lapak`: `pemilik()`, `zona()`, `paguyuban()`, `perizinan()`, `perizinanTerakhir()` (hasOne), `tagihan()`
- `Perizinan`: `lapak()`, `pemeriksa()`
- `TagihanRetribusi`: `lapak()`, `petugas()`
- `LogAudit`: `pengguna()`

### 3.9 Aturan 5 urutan penentuan warna marker
Dihitung oleh `Lapak::hitungStatusPeta()` (string warna), `Lapak::hitungLabelStatus()`, dan disimpan lewat `Lapak::perbaruiStatusPeta()` (panggil setiap izin/zona/jam berubah). Cek **berurutan, berhenti di kecocokan pertama**:

| Urutan | Kondisi | `status_peta` | `label_status` publik |
| --- | --- | --- | --- |
| 1 | Zona `dilarang` | `merah` | Tidak Sesuai Ketentuan |
| 2 | Izin terakhir `Rejected` **atau** belum ada izin | `merah` | Tidak Sesuai Ketentuan |
| 3 | Izin `Approved` tetapi jam berjualan di luar jam zona **atau** `masa_berlaku` sudah lewat | `merah` | Tidak Sesuai Ketentuan |
| 4 | Izin terakhir `Pending` | `kuning` | Menunggu Verifikasi |
| 5 | Izin `Approved`, zona `diizinkan`, jam & masa berlaku sesuai | `hijau` | Legal / Berizin |

Jam sesuai = `lapak.jam_mulai >= zona.jam_mulai` **dan** `lapak.jam_selesai <= zona.jam_selesai` (zona tanpa jam = bebas).

---

## 4. Kontrak Route

Status: **Aktif** = sudah ada di `dev`; **Rencana** = akan dibuat pemilik blok (nama route sudah dikunci). Middleware: `guest`, `auth`, dan pembatas peran (dibuat be-core, alias `peran:<daftar>`; contoh `peran:admin_satpol`). Peran tak berhak → HTTP 403.

| Nama route | Method | URL | Peran yang boleh | Blok / pemilik | Status |
| --- | --- | --- | --- | --- | --- |
| `beranda` | GET | `/` | publik | A / be-core | Aktif (placeholder) |
| `login` | GET | `/login` | tamu | A / be-core (view `auth.login` oleh fe-dashboard) | Aktif |
| `login.proses` | POST | `/login` | tamu | A / be-core | Aktif |
| `register` | GET | `/daftar` | tamu | A / be-core | Aktif |
| `register.store` | POST | `/daftar` | tamu | A / be-core | Aktif |
| `logout` | POST | `/logout` | semua login | A / be-core | Aktif |
| `api.peta.lapak` | GET | `/api/peta/lapak` | publik | A / be-core | Aktif |
| `pendaftaran.create` | GET | `/pendaftaran` | `pkl`, `ketua_paguyuban` | B / be-core | Aktif |
| `pendaftaran.store` | POST | `/pendaftaran` | `pkl`, `ketua_paguyuban` | B / be-core | Aktif |
| `pendaftaran.kolektif.store` | POST | `/pendaftaran/kolektif` | `ketua_paguyuban` | B / be-core | Aktif |
| `pendaftaran.saya` | GET | `/pendaftaran/saya` | `pkl` (sendiri), `ketua_paguyuban` (anggota) | B / be-core | Aktif |
| `verifikasi.index` | GET | `/verifikasi` | `admin_satpol` | B / be-core | Aktif |
| `verifikasi.show` | GET | `/verifikasi/{perizinan}` | `admin_satpol` | B / be-core | Aktif |
| `verifikasi.keputusan` | POST | `/verifikasi/{perizinan}/keputusan` | `admin_satpol` | B / be-core | Aktif |
| `zona.index` | GET | `/retribusi/zona` | `admin_disperindag` | C / be-retribusi | Aktif |
| `zona.store` | POST | `/retribusi/zona` | `admin_disperindag` | C / be-retribusi | Aktif |
| `zona.update` | PUT | `/retribusi/zona/{zona}` | `admin_disperindag` | C / be-retribusi | Aktif |
| `retribusi.index` | GET | `/retribusi` | `admin_disperindag`, `admin_satpol` (baca) | C / be-retribusi | Aktif |
| `retribusi.terbit` | POST | `/retribusi/terbit` | `admin_disperindag` | C / be-retribusi | Aktif |
| `retribusi.lunas` | POST | `/retribusi/{tagihan}/lunas` | `admin_disperindag` | C / be-retribusi | Aktif |
| `retribusi.ekspor` | GET | `/retribusi/ekspor-pdf` | `admin_disperindag` | C / be-retribusi | Aktif |
| `retribusi.riwayat` | GET | `/retribusi/riwayat` | `pkl` (sendiri), `ketua_paguyuban` (anggota) | C / be-retribusi | Aktif |
| `peta.index` | GET | `/peta` | publik | D1 / fe-peta (data dari be-core) | Rencana |
| `lapak.detail` | GET | `/lapak/{lapak}` | publik (data sensitif sesuai peran) | D1 / fe-peta (data dari be-core) | Rencana |

**5 halaman utama → route:** H1 Peta Publik = `peta.index`; H2 Form Pendaftaran = `pendaftaran.create`; H3 Verifikasi Satpol PP = `verifikasi.index`; H4 Dasbor Retribusi = `retribusi.index`; H5 Detail Lapak = `lapak.detail`.

Matriks akses halaman (RBAC): Peta/Detail publik semua; Pendaftaran mandiri `pkl` & `ketua_paguyuban`; kolektif hanya `ketua_paguyuban`; Verifikasi hanya `admin_satpol`; Retribusi kelola hanya `admin_disperindag`; data pribadi pemilik di detail: pemilik sendiri, ketua (anggota), `admin_satpol`, `admin_disperindag`; log audit di detail: hanya admin.

---

## 5. Kontrak JSON API Peta Publik

`GET /api/peta/lapak` (route `api.peta.lapak`). Query opsional: `kecamatan`, `zona_id`, `status` (`hijau`/`kuning`/`merah`, boleh dipisah koma). Tanpa login. Respons `200 application/json`:

```json
{
  "data": [
    {
      "id": 1,
      "nama_usaha": "Pecel Lele Bu Siti",
      "jenis_dagangan": "Pecel lele",
      "status_peta": "hijau",
      "label_status": "Legal / Berizin",
      "jam_mulai": "17:00",
      "jam_selesai": "22:00",
      "latitude": -0.0,
      "longitude": 0.0,
      "nama_zona": "Jl. Cut Nyak Dhien (Kawasan Kuliner)",
      "kecamatan": "Sukajadi",
      "foto_url": null
    }
  ]
}
```
(Nilai `latitude`/`longitude` dikirim sebagai **angka (float)**, contoh nyata `0.517` & `101.447`. `foto_url` = URL absolut atau `null`. `jam_*` format `HH:MM`.)

**Field BOLEH (12, tidak lebih):** `id`, `nama_usaha`, `jenis_dagangan`, `status_peta`, `label_status`, `jam_mulai`, `jam_selesai`, `latitude`, `longitude`, `nama_zona`, `kecamatan`, `foto_url`.

**Field DILARANG muncul (UU No. 27/2022 PDP — minimisasi data):**
`pemilik_id`, nama pemilik / `pemilik.*`, `no_hp`, `email`, alamat rumah, `pengguna_id`, `paguyuban_id`/data ketua, `catatan` (catatan internal verifikasi), `pemeriksa_id`, `password`/`remember_token`, `nominal`, `kode_referensi`, data `tagihan_retribusi`, data `log_audit`, `created_at`/`updated_at`, path mentah `foto`.

Wajib: tulis response lewat **whitelist field eksplisit** (bukan `->toArray()` model utuh). Sebelum merge: be-core & fe-peta cek respons mentah di browser dan cocokkan satu per satu.

---

## 6. Kontrak Variabel Blade (dikirim Backend ke Frontend)

Controller memakai `view('nama.view', compact(...))`. Frontend hanya memakai variabel di bawah; butuh tambahan → `[MINTA]` ke be-core. Selain itu semua view mendapat `auth()->user()` (objek `Pengguna`) dan flash `session('sukses')` / `session('galat')`.

| Halaman | View (pemilik fe) | Variabel & Field Form |
| --- | --- | --- |
| **Login** (`login`) | `auth.login` | `$akunDemo` (Collection array `['nama','email','peran']` untuk quick-fill non-produksi), `$passwordDemo` (string/null). Field POST `login.proses`: `email`, `password`, `ingat` (opsional bool). |
| **H1 Peta Publik** (`peta.index`) | `peta.index` | `$zonaList` (Collection `Zona`: `id`,`nama_ruas`,`kecamatan`), `$kecamatanList` (array string unik), `$urlApiPeta` (`route('api.peta.lapak')`), `$pusatPeta` (`['lat'=>0.5170,'lng'=>101.4470,'zoom'=>14]`). Data marker diambil via fetch dari API (seksi 5), **bukan** di-embed. |
| **H2 Form Pendaftaran** (`pendaftaran.create`) | `pendaftaran.create` | `$zonaList` (Collection `Zona`: `id`,`nama_ruas`,`kecamatan`,`status_zona`,`jam_mulai`,`jam_selesai`), `$bolehKolektif` (bool, true bila peran `ketua_paguyuban`), `$paguyuban` (`Paguyuban`/null + relasi `anggota`), `$pusatPeta`. Field POST `pendaftaran.store` (multipart): `nama_usaha`, `jenis_dagangan`, `panjang`, `lebar`, `zona_id`, `jam_mulai` (`HH:MM`), `jam_selesai` (`HH:MM`), `latitude`, `longitude`, `foto` (wajib, `jpg/jpeg/png/webp`, maks 2MB). Field POST `pendaftaran.kolektif.store`: `lapak[n][nama_usaha]`, `lapak[n][jenis_dagangan]`, `lapak[n][panjang]`, `lapak[n][lebar]`, `lapak[n][zona_id]`, `lapak[n][jam_mulai]`, `lapak[n][jam_selesai]`, `lapak[n][latitude]`, `lapak[n][longitude]`, `lapak[n][foto]` (wajib), serta opsional `lapak[n][pemilik_id]` (anggota existing) atau `lapak[n][nama_pemilik]`, `lapak[n][email_pemilik]`, `lapak[n][no_hp_pemilik]` (buat akun PKL baru di paguyuban ketua). |
| **Lapak Saya** (`pendaftaran.saya`) | `pendaftaran.saya` | `$lapakList` (Collection `Lapak` + `zona`, `pemilik:id,nama,no_hp`, `perizinanTerakhir`), `$bolehKolektif` (bool), `$paguyuban` (`Paguyuban`/null). |
| **H3 Verifikasi Satpol PP** (`verifikasi.index`) | `verifikasi.index` | `$antrean` (paginator `Perizinan`, eager load `lapak.zona`, `lapak.pemilik`, `lapak.paguyuban`), `$zonaList`, `$filterZona` (int/null), `$filterStatus` (string, default `Pending`; bisa `semua`/`Pending`/`Approved`/`Rejected`), `$ringkasan` (`['pending'=>int,'approved'=>int,'rejected'=>int]`). |
| **Detail Verifikasi** (`verifikasi.show`) | `verifikasi.show` | `$perizinan` (`Perizinan` + `lapak.zona`, `lapak.pemilik`, `lapak.paguyuban`, `pemeriksa`), `$fotoUrl` (string/null). Field POST `verifikasi.keputusan`: `status` (`Approved`/`Rejected`), `catatan` (wajib bila `Rejected`), `masa_berlaku` (opsional date `Y-m-d`; default `+1 tahun` bila `Approved`). |
| **H4 Dasbor Retribusi** (`retribusi.index`) | `retribusi.index` | `$tagihan` (paginator `TagihanRetribusi` + `lapak.zona`, `petugas`), `$ringkasan` (`['total'=>int,'lunas'=>int,'belum_lunas'=>int,'nominal_total'=>int,'nominal_lunas'=>int]`), `$zonaList` (tarif: `nama_ruas`,`tarif_resmi`,`satuan_periode`), `$periodeList` (array string, mis. `['2026-12','2026-11']`), `$filterPeriode`, `$filterZona`. Aksi tutup: `retribusi.lunas`, `retribusi.terbit`, `retribusi.ekspor`. |
| **H5 Detail Lapak** (`lapak.detail`) | `lapak-detail.show` | `$lapak` (`Lapak` + `zona`), `$labelStatus` (string), `$riwayatPerizinan` (Collection `Perizinan`, terbaru dulu, + `pemeriksa`; **hanya** bila `$bolehLihatPribadi`, selain itu koleksi hanya `status`+tanggal), `$bolehLihatPribadi` (bool), `$pemilik` (`Pengguna`/null — null bila tak berhak), `$riwayatTagihan` (Collection/null; hanya pemilik, ketua paguyuban terkait, admin), `$logAudit` (Collection/null; hanya admin), `$fotoUrl` (string/null). |

Catatan: privasi tetap berlaku di Blade — jangan menampilkan `$pemilik`, `$riwayatTagihan`, `$logAudit` bila bernilai `null`.

---

## 7. Akun Dummy Demo (data FIKTIF, hanya untuk demo)

Password semua akun: **`password123`**.

| Email | Peran | Keterangan |
| --- | --- | --- |
| `pkl@demo.test` | `pkl` | PKL anggota paguyuban Cut Nyak Dhien |
| `pkl2@demo.test` | `pkl` | anggota paguyuban |
| `pkl3@demo.test` | `pkl` | anggota paguyuban |
| `pkl4@demo.test` | `pkl` | anggota paguyuban |
| `pkl5@demo.test` | `pkl` | PKL mandiri (tanpa paguyuban) |
| `paguyuban@demo.test` | `ketua_paguyuban` | ketua Paguyuban PKL Kuliner Cut Nyak Dhien |
| `satpol@demo.test` | `admin_satpol` | verifikator |
| `disperindag@demo.test` | `admin_disperindag` | zona, tarif, tagihan |

Data seeder (`migrate:fresh --seed`): 8 pengguna, 1 paguyuban, 4 zona (3 `diizinkan`: Cut Nyak Dhien/Sukajadi, Arifin Ahmad/Marpoyan Damai, Taman Kota Diponegoro/Sail; 1 `dilarang`: Trotoar Protokol Jl. HR Soebrantas/Tuah Madani), 15 lapak (6 `hijau`, 4 `kuning`, 5 `merah`), 15 perizinan, 7 tagihan, 6 log audit. Tarif zona: angka simulasi, bukan ketetapan resmi Pemko.

---

## 8. Konvensi Tim

- **Commit:** `<jenis>(<branch>): <deskripsi singkat bahasa Indonesia>`; jenis: `feat`, `fix`, `style`, `chore`, `docs`, `refactor`. Contoh: `feat(be-core): login empat peran dan pembatasan akses`. Satu commit = satu hal; hindari `update`/`asdf`.
- **Cek sebelum kerja:** `git branch --show-current` (bukan `dev`/`main`). Sebelum commit: `git status` — tidak boleh ada `.env`, `*.sqlite`, `public/hot`, `vendor`, `node_modules`.
- **Status exact (case-sensitive):** `Pending`, `Approved`, `Rejected`, `Belum Lunas`, `Lunas`, `diizinkan`, `dilarang`, `hijau`, `kuning`, `merah`. Peran: `pkl`, `ketua_paguyuban`, `admin_satpol`, `admin_disperindag`.
- **Format tanggal:** simpan `Y-m-d` / `Y-m-d H:i:s`; tampil `d-m-Y` (tanggal) atau `d-m-Y H:i` (waktu), zona waktu `Asia/Jakarta`. Jam `HH:MM`. Periode tagihan `YYYY-MM`.
- **Format rupiah:** simpan integer tanpa desimal; tampil `Rp 150.000` (`'Rp '.number_format($n, 0, ',', '.')`).
- **Label publik netral:** `"Tidak Sesuai Ketentuan"` (merah), `"Menunggu Verifikasi"` (kuning), `"Legal / Berizin"` (hijau). **Dilarang** kata "Ilegal" di UI publik. Label admin boleh memakai status asli (`Rejected` dll).
- **Warna lencana:** Approved/Legal hijau; Pending kuning; Rejected/merah merah; Lunas hijau; Belum Lunas abu/oranye.
- **Tidak ada data asli:** nama & no HP di seeder fiktif. Password di-hash, CSRF aktif, validasi input, akses dibatasi per peran.
- **Jangan** mengubah nama tabel/kolom/route/variabel di dokumen ini tanpa `[KONTRAK BERUBAH]`.

---

## 9. Catatan Perubahan (Changelog)

| Versi | Waktu | Perubahan | Dampak |
| --- | --- | --- | --- |
| 1.0 | 2026-12-05 10:55 WIB | Kontrak awal: 7 entitas DB + migrasi (urutan aman relasi melingkar), 7 model + auth provider `Pengguna`, seeder Pekanbaru (8 akun, 4 zona, 15 lapak), sekat blok `routes/web.php`, kontrak route/JSON/Blade. Model `User` & factory bawaan dihapus. | **Semua anggota:** `git merge dev` lalu `php artisan migrate:fresh --seed`. Gunakan `Pengguna` (bukan `User`), tabel `pengguna` (bukan `users`). |
| 1.1 | 2026-12-05 11:32 WIB | Blok 2 (`be-core`): Middleware `peran` (`CekPeran`), `AuthController`, `PetaController` (API publik patuh UU PDP + Detail Lapak), `PendaftaranController` (mandiri & kolektif), `VerifikasiController` (Satpol PP). Status route Blok A & B menjadi **Aktif**. Detail field form & variabel Blade dilengkapi di Seksi 6 (`auth.login`, `pendaftaran.saya`, `verifikasi.show`, dan payload kolektif `lapak[n][...]`). | **`fe-dashboard` & `fe-peta`:** Route Blok A & B sudah bisa langsung dipakai. |
| 1.2 | 2026-12-05 17:45 WIB | `be-core`: Mempertahankan validasi `PendaftaranController` yang menolak pengajuan baru di zona `dilarang` (`zona_id.exists`) dan menyelaraskan `BeCoreP0Test` untuk menguji penolakan validasi tersebut serta aturan marker `merah` / `"Tidak Sesuai Ketentuan"` pada lapak zona `dilarang`. | **Semua anggota:** Pendaftaran baru hanya diizinkan pada zona `diizinkan`; marker `merah` tetap berlaku untuk data lapak di zona `dilarang`. |
| 1.3 | 2026-12-05 20:35 WIB | `be-core`: Perbaikan RBAC Blok C di `routes/web.php` (3 grup middleware tegas untuk `pkl,ketua_paguyuban`, `admin_disperindag,admin_satpol`, dan `admin_disperindag`), penguncian isolasi data `RetribusiController@riwayat` untuk `ketua_paguyuban`, penambahan `RetribusiRbacTest`, dan aktivasi status route Blok C di Seksi 4. | **Semua anggota:** Seluruh route Blok C kini berstatus **Aktif** dengan pembatasan akses sesuai peran dan isolasi data paguyuban. |
| 1.4 | 2026-12-05 20:55 WIB | `be-core`: Penambahan alur registrasi publik `/daftar` (`register`, `register.store`) di Blok A untuk peran `pkl` dan `ketua_paguyuban` (otomatis buat `Paguyuban` + `LogAudit` + login & redirect ke `pendaftaran.create`), view `auth/register.blade.php`, pembaruan tautan navbar `@guest` dan `auth/login.blade.php`, serta `RegistrasiPublikTest`. | **Semua anggota:** Tamu yang menekan "Daftar Lapak" kini diarahkan ke `/daftar` untuk membuat akun sebelum mengisi form lapak. |
