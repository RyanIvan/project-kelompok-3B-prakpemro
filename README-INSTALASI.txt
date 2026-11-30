FITUR PRESENSI SIAKAD - PATCH UNTUK PROJECT LARAVEL YANG DIKIRIM

Isi folder ini adalah file baru dan file pengganti. Salin folder/file sesuai struktur ke root project Laravel kamu dan izinkan Windows/VS Code menimpa file yang diminta.

FILE BARU:
1. app/Http/Controllers/Dosen/AttendanceController.php
2. database/migrations/2026_11_30_000000_create_attendances_table.php
3. resources/views/dosen/attendance/index.blade.php
4. resources/views/dosen/attendance/show.blade.php

FILE PENGGANTI:
1. routes/web.php
2. resources/views/layouts/app.blade.php
3. app/Http/Controllers/Mahasiswa/MahasiswaController.php
4. resources/views/mahasiswa/presensi.blade.php

CARA MEMASANG:
1. Backup project terlebih dahulu.
2. Ekstrak ZIP ini.
3. Salin seluruh isi folder hasil ekstrak ke folder utama project (folder yang berisi artisan), lalu pilih Replace/Timpa jika diminta.
4. Buka terminal VS Code pada folder project.
5. Jalankan:
   php artisan migrate
   php artisan optimize:clear
6. Jika server belum berjalan, jalankan:
   php artisan serve
7. Login sebagai dosen, buka menu Presensi, pilih kelas, pilih pertemuan, atur tanggal, isi status mahasiswa, lalu klik Simpan Presensi.
8. Login sebagai mahasiswa untuk melihat rekap. Mahasiswa hanya memiliki akses GET dan tidak mempunyai route untuk mengubah presensi.

CATATAN PENTING:
- Presensi hanya dapat dikelola oleh dosen pemilik kelas.
- Daftar mahasiswa yang ditampilkan dosen hanya KRS berstatus Approved.
- Satu mahasiswa hanya memiliki satu catatan untuk setiap nomor pertemuan pada satu enrollment. Menyimpan ulang pertemuan yang sama akan memperbarui catatannya.
- Rentang pertemuan dibatasi 1 sampai 16.
- Total pertemuan pada rekap mahasiswa dihitung berdasarkan nomor pertemuan yang sudah pernah diisi pada kelas tersebut.
- Pastikan setiap kelas memiliki nama kelas (kolom name) seperti yang dipakai project saat ini. Jika migrasi project kamu belum menambahkan kolom name pada classes, jalankan/cek migrasi struktur akademik yang sudah ada sebelum memakai halaman ini.
\nPEMBARUAN INPUT DOSEN:\nSetiap mahasiswa memiliki switch Hadir. Jika switch dimatikan, pilih Sakit, Izin, atau Alfa. Status dikirim melalui input tersembunyi saat tombol Simpan Presensi ditekan.\n