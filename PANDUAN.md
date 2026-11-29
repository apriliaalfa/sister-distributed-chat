# Panduan Proyek Sistem Terdistribusi - Chat App (Adaptasi WhatsApp)

Aplikasi ini dibuat khusus untuk memenuhi seluruh spesifikasi tugas Sistem Terdistribusi:
1. **Arsitektur Client-Server & P2P-like Local Application Server**: Setiap anggota menjalankan server aplikasi lokal (XAMPP / Laragon).
2. **Cloud Database Terpusat**: Semua node/server lokal terhubung ke satu Cloud Database bersama.
3. **Sinkronisasi Waktu Server Cloud**: Waktu pesan dan acuan jam sistem mengikuti `NOW()` dari Cloud Database.
4. **Keamanan & Privasi Data**: User hanya dapat melihat chat antara dirinya dan lawan bicaranya (tidak bisa membaca chat user lain).
5. **Backup Storage Lokal (PC)**: Mekanisme cadangan berkala disimpan di komputer anggota (tanpa Google Drive) lengkap dengan fitur restore.

---

## 📁 Struktur File Proyek

Folder proyek berada di:
`C:\Users\Aprilia Alfa Gusasti\.gemini\antigravity\scratch\distributed-chat-app`

* [database.sql](file:///C:/Users/Aprilia%20Alfa%20Gusasti/.gemini/antigravity/scratch/distributed-chat-app/database.sql): Skema database, tabel `users` dan `messages`, serta akun dummy untuk tim.
* [config.php](file:///C:/Users/Aprilia%20Alfa%20Gusasti/.gemini/antigravity/scratch/distributed-chat-app/config.php): File konfigurasi koneksi ke Cloud Database.
* [api.php](file:///C:/Users/Aprilia%20Alfa%20Gusasti/.gemini/antigravity/scratch/distributed-chat-app/api.php): Backend RESTful handler untuk login, chat, sinkronisasi waktu cloud, backup dan restore.
* [index.html](file:///C:/Users/Aprilia%20Alfa%20Gusasti/.gemini/antigravity/scratch/distributed-chat-app/index.html): Tampilan antarmuka chat lengkap, modern, dan responsif.
* `backups/`: Folder penyimpanan file backup `.sql` lokal di PC pengelola backup.

---

## 👥 Pembagian Tugas 6 Anggota Tim

| Anggota | Peran | Tanggung Jawab Praktis |
| :--- | :--- | :--- |
| **Anggota 1** | **Pengelola Cloud Database** | 1. Membuat MySQL Cloud gratis di [Aiven.io](https://aiven.io) atau [Clever Cloud](https://www.clever-cloud.com).<br>2. Mengimpor file `database.sql`.<br>3. Membagikan host, user, password, dan port ke seluruh tim. |
| **Anggota 2** | **Pengelola Backup Storage** | 1. Bertanggung jawab atas laptop/PC yang menampung file backup di folder `/backups/`.<br>2. Melakukan klik tombol **"Backup Sekarang"** saat sesi demo untuk mendemonstrasikan backup lokal.<br>3. Melakukan simulasi **"Restore"** data jika database cloud error. |
| **Anggota 3** | **Client / User 1 + App Server** | Menjalankan XAMPP/Laragon, login sebagai `user1`, kirim pesan ke User 2/3/4. |
| **Anggota 4** | **Client / User 2 + App Server** | Menjalankan XAMPP/Laragon, login sebagai `user2`, membalas pesan secara real-time. |
| **Anggota 5** | **Client / User 3 + App Server** | Menjalankan XAMPP/Laragon, login sebagai `user3`. |
| **Anggota 6** | **Client / User 4 + App Server** | Menjalankan XAMPP/Laragon, login sebagai `user4`. |

---

## 🚀 Langkah Menjalankan Aplikasi

### Langkah 1: Setup Cloud Database (Oleh Anggota 1)
1. Buka [Aiven.io](https://aiven.io/) atau penyedia MySQL Cloud gratis lainnya, buat layanan MySQL gratis.
2. Buka phpMyAdmin / DBeaver / terminal MySQL cloud tersebut, lalu eksekusi seluruh isi [database.sql](file:///C:/Users/Aprilia%20Alfa%20Gusasti/.gemini/antigravity/scratch/distributed-chat-app/database.sql).
3. Catat rincian koneksi:
   * Host
   * Port
   * User
   * Password
   * Database Name

### Langkah 2: Sebarkan Kode ke Laptop Masing-Masing Anggota
1. Salin seluruh isi folder `distributed-chat-app` ke folder server masing-masing:
   * Jika pakai **XAMPP**: `C:\xampp\htdocs\chat-app\`
   * Jika pakai **Laragon**: `C:\laragon\www\chat-app\`
2. Buka file [config.php](file:///C:/Users/Aprilia%20Alfa%20Gusasti/.gemini/antigravity/scratch/distributed-chat-app/config.php) di setiap laptop, lalu masukkan rincian Cloud Database yang telah dibuat di Langkah 1.
3. Jalankan Apache di XAMPP / Laragon masing-masing laptop.

### Langkah 3: Menjalankan Aplikasi & Demo Presentasi
1. Buka browser: `http://localhost/chat-app/` (atau port sesuai XAMPP kalian).
2. Login menggunakan akun masing-masing:
   * **Anggota 3**: username `user1`, password `password123`
   * **Anggota 4**: username `user2`, password `password123`
   * **Anggota 5**: username `user3`, password `password123`
   * **Anggota 6**: username `user4`, password `password123`
3. Pilih kontak teman dan kirim pesan. Pesan akan terkirim ke Cloud Database dan otomatis muncul di layar teman dalam 3 detik via HTTP polling!
4. Di laptop Anggota 2 (Pengelola Backup), klik **"Backup Sekarang"** untuk membuktikan file cadangan `.sql` tersimpan di storage komputernya.
