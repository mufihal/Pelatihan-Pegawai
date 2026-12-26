# Kompetensi SDM

Aplikasi web untuk melihat pelatihan dan kompetensi yang masih kurang (gap) pada setiap pegawai, sesuai jabatannya. Admin mengelola seluruh data, sedangkan pegawai hanya melihat datanya sendiri dan dapat menambah pelatihan yang pernah diikuti.

Dibuat oleh [@muhammadfikryhaykhal](https://github.com/muhammadfikryhaykhal)

![Beranda](dokumentasi/beranda.png)

## Daftar isi

1. [Tentang sistem](#tentang-sistem)
2. [Instalasi](#instalasi)
3. [Mengisi data pertama kali](#mengisi-data-pertama-kali)
4. [Tampilan web](#tampilan-web)
5. [Cara kerja](#cara-kerja)
6. [Database](#database)
7. [Dipakai banyak orang](#dipakai-banyak-orang)
8. [Cadangan data](#cadangan-data)
9. [Keamanan](#keamanan)
10. [Batasan](#batasan)
11. [Mengatasi masalah](#mengatasi-masalah)
12. [Hasil audit teknis](#hasil-audit-teknis)
13. [Teknologi](#teknologi)

## Tentang sistem

Setiap jabatan punya daftar pelatihan yang harus diikuti: **Mutlak**, **Penting**, dan **Perlu**. Aplikasi membandingkan daftar itu dengan pelatihan yang sudah diikuti pegawai, lalu menampilkan kekurangannya beserta rekomendasi.

| Fitur | Keterangan |
|---|---|
| Kompetensi teknis | Pelatihan yang sudah dan belum diikuti, per kategori |
| Kompetensi mansoskul | Nilai asesmen dibandingkan standar jabatan, lengkap dengan rekomendasi pelatihan |
| Impor Excel | Kolom dicocokkan dan diperiksa dulu sebelum disimpan |
| Export Excel | Per pegawai, daftar gap, atau laporan seluruh pegawai sesuai filter |
| Verifikasi | Admin memeriksa pelatihan dan sertifikat yang diajukan pegawai |
| Akun pegawai | Dibuat sekaligus, login memakai NIP |
| Tema | Terang dan gelap |

Ada dua peran:

- **Admin** mengelola pegawai, pelatihan, asesmen, verifikasi, laporan, dan akun.
- **Pegawai** melihat gap dan rekomendasinya sendiri, lalu mengajukan pelatihan yang pernah diikuti.

Aplikasi berjalan tanpa internet. Nama dan angka pada semua gambar di sini adalah data contoh.

## Instalasi

### Yang dibutuhkan

- Windows 10 atau 11
- [XAMPP](https://www.apachefriends.org) dengan PHP 7.3 atau lebih baru. Apache dan MySQL tidak perlu dinyalakan
- Google Chrome atau Microsoft Edge versi terbaru

### Langkah pemasangan

1. **Unduh aplikasinya.** Klik **Code**, lalu **Download ZIP**, dan ekstrak. Bisa juga dengan git:

   ```
   git clone https://github.com/mufihal/Pelatihan-Pegawai.git
   ```

2. **Periksa isi folder.** Susunannya seperti ini:

   ```
   ├── Mulai.bat                        menjalankan di komputer ini
   ├── Mulai untuk jaringan kantor.bat  menjalankan untuk perangkat lain di jaringan
   ├── config.php                       pilihan database dan zona waktu
   ├── index.php                        halaman web
   ├── api.php                          pengolah data dan hak akses
   ├── router.php                       pengatur alamat
   ├── inti\                            database, rumus gap, impor, skema
   ├── aset\                            tampilan, huruf, komponen Excel
   ├── dokumentasi\                     gambar dan ERD
   └── data\                            database dan sertifikat, terisi otomatis
   ```

3. **Klik dua kali `Mulai.bat`.** Jendela hitam terbuka, lalu browser membuka `http://127.0.0.1:8090`. Biarkan jendela hitam itu terbuka selama aplikasi dipakai.

4. **Login** dengan akun awal:

   | Username | Password |
   |---|---|
   | `admin` | `admin123` |

5. **Buat password baru**, minimal 8 karakter. Aplikasi langsung memintanya setelah login pertama.

6. **Coba dulu dengan data contoh.** Klik **Isi data contoh** di Beranda. Setelah selesai, hapus lewat **Pengaturan → Kosongkan semua data**.

## Mengisi data pertama kali

Data bisa diimpor dari Excel lewat menu **Impor Excel**, atau diketik satu per satu. Ikuti urutan ini:

1. Jabatan
2. Fungsi penempatan
3. Katalog pelatihan
4. Pelatihan per jabatan (Mutlak, Penting, Perlu)
5. Pegawai
6. Riwayat pelatihan
7. Standar mansoskul per jabatan
8. Nilai mansoskul pegawai

**Cara mengimpor**

1. Pilih jenis data dan file `.xlsx`. Tombol **Contoh format** mengunduh contoh susunan kolomnya.
2. Cocokkan kolom. Aplikasi menebak dari judul kolom, dan pilihannya bisa diganti. Judul tabel tidak harus di baris pertama.
3. Klik **Periksa data**. Baris bermasalah tampil paling atas beserta alasannya.
4. Klik **Simpan**. Hanya baris yang benar yang disimpan.

![Impor Excel](dokumentasi/impor.png)

Yang perlu diperhatikan:

- **Kolom NIP harus berformat Text.** Excel hanya menyimpan 15 digit angka, sehingga NIP 18 digit akan rusak. Aplikasi menolak NIP seperti itu.
- **Periksa daftar "Akan dibuat otomatis".** Jabatan atau pelatihan yang salah ketik akan menjadi data baru.
- **Nilai dan standar mansoskul** boleh ditulis menurun (satu kompetensi per baris) atau melebar (satu kompetensi per kolom).
- **Impor ulang aman.** Data yang sama tidak menjadi ganda, hanya diperbarui.

## Tampilan web

### Login

![Login](dokumentasi/login.png)

### Beranda

Ringkasan gap mutlak, ajuan yang menunggu, dan indeks per fungsi penempatan. Klik angka atau nama fungsi untuk membuka daftar pegawainya. Gambarnya ada di bagian atas halaman ini.

### Pelatihan per Jabatan

Menentukan pelatihan Mutlak, Penting, dan Perlu untuk setiap jabatan. Daftar ini menjadi dasar perhitungan gap.

![Pelatihan per jabatan](dokumentasi/jabatan.png)

### Pegawai

Daftar pegawai dalam satu tabel. Kolom Mutlak, Penting, dan Perlu menunjukkan pelatihan yang sudah diikuti dari yang dibutuhkan, misalnya `2/4`. Tanda kecil di sampingnya mewakili satu pelatihan: hijau sudah diikuti, merah belum (mutlak), abu-abu belum (penting dan perlu).

- Klik judul kolom untuk mengurutkan. Klik sekali lagi untuk membalik urutannya.
- Saring menurut nama, jabatan, atau fungsi. Tab di atas tabel menyaring kondisi, misalnya **Gap mutlak**, lengkap dengan jumlah pegawainya.
- Klik baris pegawai untuk melihat gapnya di panel samping. Pindah pegawai dengan tombol panah atas dan bawah, tutup dengan Esc.
- **Export Excel** mengunduh daftar sesuai saringan yang aktif.
- Klik nama untuk membuka kompetensinya. Dari halaman lain, tekan `/` untuk langsung mencari pegawai.

![Daftar pegawai](dokumentasi/pegawai.png)

![Panel gap di samping tabel](dokumentasi/panel.png)

**Kompetensi Teknis** menampilkan pelatihan yang sudah dan belum diikuti, dikelompokkan menurut Mutlak, Penting, dan Perlu:

![Kompetensi teknis](dokumentasi/teknis.png)

**Kompetensi Mansoskul** menampilkan nilai, standar, gap, dan rekomendasi pelatihan:

![Kompetensi mansoskul](dokumentasi/mansoskul.png)

Keduanya punya tombol **Export Excel**. Tab **Riwayat dan Asesmen** dipakai untuk menambah atau memperbaiki pelatihan, sertifikat, dan nilai.

### Verifikasi

Memeriksa pelatihan yang ditambahkan pegawai. Admin membuka sertifikatnya, lalu menyetujui atau menolak dengan alasan. Kalau pelatihannya belum ada di katalog, tambahkan dulu di Data Induk, lalu pilih sebagai padanannya.

![Verifikasi](dokumentasi/verifikasi.png)

### Laporan

Seluruh pegawai dan pelatihan yang pernah diikuti. Filter: rentang waktu, jenis pelatihan, kategori, fungsi penempatan, dan jabatan. Hasil export mengikuti filter yang aktif.

![Laporan](dokumentasi/laporan.png)

### Data Induk

Tempat mengelola jabatan, fungsi, katalog pelatihan, daftar kompetensi, standar mansoskul, rekomendasi, dan akun login.

![Data induk](dokumentasi/induk.png)

**Membuat akun pegawai:** buka tab **Akun**, lalu klik **Buat akun untuk semua**. Username memakai NIP dan password awal dibuat acak. Unduh daftarnya saat itu juga, karena password hanya tampil sekali.

### Pengaturan

Nama instansi, bobot perhitungan, skala nilai, dan aturan verifikasi. Di bagian bawah ada catatan 50 perubahan terakhir.

![Pengaturan](dokumentasi/pengaturan.png)

### Halaman pegawai

Pegawai login dengan NIP, lalu diminta mengganti password awal.

| Kompetensi saya | Tambah pelatihan | Status ajuan |
|---|---|---|
| ![Kompetensi saya](dokumentasi/hp-kompetensi.png) | ![Tambah pelatihan](dokumentasi/hp-tambah.png) | ![Pelatihan saya](dokumentasi/hp-pelatihan.png) |

Pelatihan yang ditambahkan pegawai wajib disertai sertifikat (PDF, JPG, atau PNG, maksimal 5 MB). Statusnya **Menunggu** sampai admin memutuskan.

### Tema gelap

Tombol matahari/bulan di pojok kanan atas mengganti tema.

![Tema gelap](dokumentasi/gelap.png)

## Cara kerja

```
Pelatihan per jabatan ──┐
Riwayat pelatihan ──────┼──► inti/hitung.php ──► gap, indeks, rekomendasi
Standar dan nilai ──────┘                        (tabel, laporan, Excel)
```

Gap dihitung setiap kali halaman dibuka dan tidak disimpan. Begitu jabatan, riwayat, atau standar berubah, hasilnya langsung ikut berubah.

### Rumus gap dan rekomendasi

> Rumus ini masih sementara, sambil menunggu cara hitung resmi dari instansi.

#### Teknis

- **Terpenuhi:** ada riwayat yang disetujui dan masa berlakunya belum habis.
- **Gap:** jumlah pelatihan yang dibutuhkan jabatan tetapi belum terpenuhi.
- **Indeks:** jumlah bobot yang terpenuhi dibagi jumlah bobot yang dibutuhkan. Bobot awal: Mutlak 3, Penting 2, Perlu 1.
- **Rekomendasi:** pelatihan yang masih gap, diurutkan dari Mutlak, Penting, lalu Perlu.

Contoh: jabatan butuh 2 Mutlak, 1 Penting, dan 1 Perlu, sehingga bobotnya 3 + 3 + 2 + 1 = 9. Pegawai baru memenuhi 1 Mutlak, jadi indeksnya 3 / 9 = 33%.

#### Mansoskul

- **Gap:** standar jabatan dikurangi nilai asesmen terbaru. Nilai di atas standar dihitung tanpa gap.
- **Indeks:** rata-rata nilai dibagi standar, masing-masing paling tinggi 100%.
- **Rekomendasi:** pelatihan yang dipasangkan ke kompetensi itu di Data Induk, kalau gap mencapai batas minimalnya.
- **Sudah ikut sesudah asesmen:** pelatihan tidak disarankan ulang dan ditandai menunggu asesmen berikutnya.
- **Belum pernah asesmen:** ditandai "Belum dinilai", bukan dianggap nol.

#### Mengganti rumus

| Yang diganti | Tempatnya |
|---|---|
| Bobot, skala nilai, batas gap besar | Menu **Pengaturan** |
| Pasangan kompetensi dan pelatihan | **Data Induk → Rekomendasi** |
| Cara hitungnya | `inti/hitung.php`, seluruh rumus ada di satu berkas ini |

## Database

Ada 15 tabel dan 17 relasi. Berkas `dokumentasi/erd.dbml` bisa dibuka dan diedit di [dbdiagram.io](https://dbdiagram.io).

![ERD](dokumentasi/erd.png)

Aplikasi mendukung dua database. Tabel dibuat otomatis saat pertama dijalankan.

| Database | Kapan dipakai |
|---|---|
| SQLite (awal) | Mencoba atau dipakai sedikit orang. Datanya satu berkas di `data/kompetensi.sqlite` |
| MySQL atau MariaDB | Dipasang di server atau hosting instansi |

**Pindah ke MySQL:** nyalakan MySQL, ubah `'database' => 'sqlite'` menjadi `'mysql'` di `config.php`, lalu isi user dan password-nya. Data di SQLite tidak ikut pindah, jadi tentukan pilihan sebelum mengisi data asli.

Kalau `config.php` sudah berisi password MySQL, jangan unggah file itu ke repo publik.

## Dipakai banyak orang

**Uji coba di jaringan kantor.** Jalankan `Mulai untuk jaringan kantor.bat`, lalu buka alamat IP yang tampil dari perangkat lain, misalnya `http://192.168.1.10:8090`. Izinkan PHP kalau Windows Firewall bertanya. Lakukan ini setelah password admin diganti.

**Pemakaian tetap.** Pasang di Apache atau hosting instansi dengan MySQL dan HTTPS:

1. Salin seluruh folder ke web server. Pastikan `.htaccess` ikut tersalin dan `AllowOverride All` aktif.
2. Atur `config.php` ke MySQL.
3. Pastikan folder `data` bisa ditulis oleh web server.
4. Buka `alamat-anda/data/`. Hasilnya harus ditolak (403). Kalau isinya terlihat, jangan dipakai dulu.

## Cadangan data

- **SQLite:** aplikasi menyalin database otomatis sekali sehari ke `data/cadangan`, sebelum perubahan pertama. Yang disimpan 30 salinan terakhir. Untuk memulihkan, tutup aplikasi, lalu salin berkas cadangan menjadi `data/kompetensi.sqlite`.
- **MySQL:** belum otomatis. Export database `kompetensi_sdm` lewat phpMyAdmin secara berkala.
- **Sertifikat** ada di `data/berkas` dan tidak ikut cadangan otomatis.

Cadangan otomatis berada di komputer yang sama. Salin folder `data` ke komputer lain atau flashdisk secara rutin.

## Keamanan

- Password disimpan dalam bentuk teracak, dan password awal wajib diganti.
- Setelah 5 kali salah password, akun ditahan 5 menit.
- Sesi berakhir setelah 8 jam tidak dipakai, atau saat password direset.
- Data pegawai diambil dari sesi login, sehingga mengubah alamat halaman tidak membuka data orang lain.
- Sertifikat hanya bisa dibuka oleh pemiliknya dan admin.
- Perubahan data tercatat, dan 50 yang terakhir tampil di menu **Pengaturan**.
- Jalankan lewat HTTPS kalau dipakai di luar uji coba. Tanpa HTTPS, password bisa terbaca oleh orang lain di jaringan.

## Batasan

- Rumus gap dan rekomendasi belum memakai cara hitung resmi instansi.
- Setiap pegawai hanya punya satu jabatan. Riwayat pindah jabatan tidak disimpan.
- Cadangan otomatis hanya untuk SQLite dan tidak mencakup sertifikat.
- Pindah dari SQLite ke MySQL tidak membawa data lama.
- Tidak ada reset password lewat email. Pegawai yang lupa password menghubungi admin.

## Mengatasi masalah

| Masalah | Solusi |
|---|---|
| PHP tidak ditemukan | Pasang XAMPP. Kalau letaknya berbeda, tambahkan alamat `php.exe` di daftar pada `Mulai.bat` |
| Tidak punya ekstensi mbstring atau pdo_sqlite | Pasang ulang XAMPP |
| "Failed to listen" | Aplikasi sudah berjalan di jendela lain. Buka `http://127.0.0.1:8090` |
| "Server tidak bisa dihubungi" | Jendela hitam tertutup. Jalankan `Mulai.bat` lagi |
| NIP terpotong saat impor | Ubah format kolom NIP di Excel menjadi Text, lalu ketik ulang NIP-nya |
| File `.xls` ditolak | Buka di Excel, lalu Save As `.xlsx` |
| Pegawai lupa password | **Data Induk → Akun → Reset password** |
| Admin lupa password | Minta admin lain mereset. Karena itu, buat minimal dua akun admin |
| Data tidak bisa dihapus | Masih dipakai data lain. Nonaktifkan saja |

## Hasil audit teknis

Diperiksa pada 26 Desember 2026.

| Pemeriksaan | Hasil |
|---|---|
| Server dengan SQLite | 132 dari 132 lolos |
| Server dengan MySQL (MariaDB) | 130 dari 130 lolos |
| Browser: semua menu, impor, export, layar kecil | 138 dari 138 lolos |
| Aksesibilitas WCAG 2 A dan AA (pemeriksaan otomatis) | Tidak ada pelanggaran |
| 40 penyimpanan bersamaan | Semua tersimpan |
| Menghitung gap 1.018 pegawai | Kurang dari 0,1 detik |
| Alur `Mulai.bat` | Benar, dijalankan lewat Wine dengan PHP tiruan |
| Kode PHP di versi 7.4 dan 8.3 | Jalan di keduanya |

**Yang belum diuji:** `Mulai.bat` dengan XAMPP di Windows sungguhan, dan file Excel PPSDM yang asli.

## Teknologi

Dibuat dengan PHP, HTML, CSS, dan JavaScript, tanpa framework dan tanpa proses build.

| Komponen | Fungsi |
|---|---|
| PHP dengan PDO | Server, login, hak akses, perhitungan |
| SQLite, MySQL, atau MariaDB | Penyimpanan data |
| ExcelJS 4.4.0 | Membaca dan membuat file Excel di browser |
| Source Sans 3 | Huruf |

## Pembuat

[@muhammadfikryhaykhal](https://github.com/muhammadfikryhaykhal)
