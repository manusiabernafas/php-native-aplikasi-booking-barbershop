# Aplikasi Booking & Antrean Barbershop (PHP Native + MySQL)

Aplikasi Booking dan Antrean Barbershop berbasis PHP Native dan MySQL untuk barbershop, salon, nail art, klinik kecantikan, atau usaha jasa apa pun yang melayani pelanggan per jadwal. Pelanggan booking sendiri dari HP: pilih layanan, pilih kapster, pilih tanggal, lalu sistem hanya menampilkan jam yang benar-benar masih kosong sesuai durasi layanan dan jam kerja kapster. Tidak ada lagi jadwal bentrok atau pelanggan menunggu lama.

Di meja kasir, panel antrean live di sisi kiri layar selalu menunjukkan siapa yang sedang dicukur di setiap kursi dan siapa berikutnya. Walk-in bisa langsung dimasukkan ke kapster yang paling cepat kosong, pembayaran bisa sekaligus menjual produk seperti pomade, dan komisi kapster dihitung otomatis. Tampilannya bergaya vintage barber yang maskulin dan nyaman dilihat seharian.

## Fitur

- Booking online pelanggan: pilih layanan, kapster, tanggal, lalu jam yang masih kosong
- Slot jam otomatis berdasarkan durasi layanan, jam kerja, dan hari libur kapster
- Anti jadwal bentrok dengan cek tumpang tindih + penguncian database
- Batas 2 booking aktif per nomor WhatsApp, dan batas jumlah hari booking ke depan
- Cek dan batalkan booking sendiri (maksimal 1 jam sebelum jadwal)
- Panel antrean live: tiap kursi kapster, siapa yang dilayani dan antrean berikutnya
- Alur antrean: Booking, Menunggu, Dilayani, Selesai, Tidak datang
- Satu kapster hanya bisa melayani satu pelanggan pada saat yang sama
- Walk-in otomatis ke kapster yang paling cepat kosong
- Pengingat booking ke pelanggan via WhatsApp
- Kasir: layanan + produk (pomade, hair tonic) + diskon + Tunai/QRIS/Transfer
- Stok produk berkurang otomatis dan aman dari stok minus
- Komisi kapster otomatis (persen per kapster) dari harga layanan
- Nota thermal siap cetak
- Timeline jadwal harian per kapster dengan penanda jam sekarang
- Laporan omzet, layanan, produk, komisi per kapster (ekspor CSV), booking vs walk-in vs tidak datang
- Pengaturan kapster (jam kerja, hari libur, komisi), layanan (durasi & harga), produk & stok
- 2 peran: Admin (owner) dan Kasir
- Data contoh 2 bulan (1.600+ transaksi) dan antrean hari ini yang menyesuaikan jam import
- Tampilan vintage barber dengan layar terbagi, responsif di HP

## Instalasi

**Kebutuhan:** PHP 8.0+ dan MySQL/MariaDB (XAMPP atau Laragon).

1. Ekstrak ZIP, lalu pindahkan folder `barbershop` ke:
   - XAMPP: `C:\xampp\htdocs\barbershop`
   - Laragon: `C:\laragon\www\barbershop`

2. Jalankan **Apache** dan **MySQL**.

3. Buka `http://localhost/phpmyadmin` → **Import** → pilih `database/barbershop.sql` → **Import**.

   Atau lewat terminal:
   ```bash
   mysql -u root -p < database/barbershop.sql
   ```
   Data antrean hari ini otomatis menyesuaikan jam saat import.

4. Sesuaikan `config/database.php` jika user/password MySQL kamu berbeda:
   ```php
   return [
       'host'     => 'localhost',
       'port'     => 3306,
       'database' => 'barbershop',
       'username' => 'root',
       'password' => '',
   ];
   ```

5. **Halaman booking pelanggan:** `http://localhost/barbershop` (bagikan link ini di Instagram / WhatsApp)

6. **Panel kasir:** `http://localhost/barbershop/index.php?page=login`
   - Owner: `admin` / `admin123`
   - Kasir: `kasir` / `admin123`

7. Atur kapster, jam kerja, hari libur, komisi, layanan, dan produk di menu **Pengaturan**.

**Catatan:** judul memakai font Oswald dari Google Fonts; bila offline, otomatis memakai font pengganti.

---
Source code ini dibagikan gratis oleh **Papicode** — https://papicode.id
