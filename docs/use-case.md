# Use Case — YeneRo (Oleh-Oleh Khas Malang)

Dokumen ini merangkum use case utama aplikasi e-commerce YeneRo berdasarkan fitur yang tersedia di `routes/web.php` dan controller.

## Aktor

| Aktor | Deskripsi |
|-------|-----------|
| **Guest** | Pengunjung belum login. |
| **Customer** | Pengguna terdaftar (role `customer`). |
| **Admin** | Pengguna dengan role `admin`. |

## Use Case — Guest

### UC-01 Melihat Landing Page & Katalog Produk
- **Aktor:** Guest, Customer
- **Deskripsi:** Menampilkan hero banner carousel, kategori, dan grid produk aktif.
- **Alur utama:** Sistem memuat banner aktif, daftar kategori, dan produk aktif → tampil di `/`.

### UC-02 Filter & Cari Produk
- **Aktor:** Guest, Customer
- **Deskripsi:** Filter produk per kategori dan pencarian nama (Alpine di client).
- **Alur utama:** Pengguna memilih kategori / mengetik kata kunci → grid terfilter.

### UC-03 Melihat Detail Produk
- **Aktor:** Guest, Customer
- **Deskripsi:** Menampilkan gambar, harga, berat, stok, dan tombol beli/keranjang.
- **Alur utama:** Pengguna klik produk → `GET /keripik/{id}` → tampil detail.

### UC-04 Chat dengan Admin
- **Aktor:** Guest, Customer
- **Deskripsi:** Mengirim pesan ke admin dan menerima balasan (polling).
- **Alur utama:** Pengguna mengetik pesan → `POST /chat/send` → sistem menyimpan dengan `chat_session_id` → polling `GET /chat/messages`.

### UC-05 Registrasi & Login
- **Aktor:** Guest
- **Deskripsi:** Mendaftar akun baru atau login.
- **Alur utama:** Guest mengisi form → `POST /register` atau `POST /login` → redirect sesuai role (admin → `admin.keripik.index`, lainnya → `home`).

## Use Case — Customer (auth)

### UC-06 Kelola Keranjang
- **Aktor:** Customer
- **Deskripsi:** Tambah produk, ubah jumlah, hapus item.
- **Alur utama:** Dari detail/landing → tambah ke keranjang → `GET /checkout/cart`.

### UC-07 Checkout & Buat Pesanan
- **Aktor:** Customer
- **Deskripsi:** Mengisi data pengiriman dan membuat pesanan.
- **Alur utama:** `GET /checkout` → isi form → `POST /checkout` → pesanan dibuat (status `pending`) → redirect sukses.

### UC-08 Pembayaran (Midtrans)
- **Aktor:** Customer
- **Deskripsi:** Webhook Midtrans memperbarui status pesanan.
- **Alur utama:** Midtrans kirim notifikasi → `POST /midtrans/notification` → status pesanan diperbarui (`dibayar`, dll).

### UC-09 Riwayat & Detail Pesanan
- **Aktor:** Customer
- **Deskripsi:** Melihat daftar pesanan dan detailnya.
- **Alur utama:** `GET /pesanan-saya` → klik pesanan → `GET /pesanan-saya/{id}`.

### UC-10 Dashboard Pengguna
- **Aktor:** Customer
- **Deskripsi:** Ringkasan akun dan pesanan.
- **Alur utama:** `GET /dashboard`.

### UC-11 Pesan via WhatsApp
- **Aktor:** Customer
- **Deskripsi:** Membuka chat WhatsApp dengan pesan otomatis berisi produk.
- **Alur utama:** Klik tombol → buka `wa.me` dengan teks produk.

### UC-12 Logout
- **Aktor:** Customer, Admin
- **Deskripsi:** Keluar dari sesi.
- **Alur utama:** `POST /logout`.

## Use Case — Admin (auth + admin)

### UC-13 Dashboard Keuangan
- **Aktor:** Admin
- **Deskripsi:** Ringkasan penjualan/pendapatan.
- **Alur utama:** `GET /admin/dashboard`.

### UC-14 Kelola Katalog Keripik (CRUD)
- **Aktor:** Admin
- **Deskripsi:** Tambah, lihat, ubah, hapus produk; upload gambar (file/URL); aktif/nonaktif.
- **Alur utama:** `GET /admin/keripik` → create/edit → `POST/PUT /admin/keripik`.

### UC-15 Kelola Kategori (CRUD)
- **Aktor:** Admin
- **Deskripsi:** Tambah, ubah, hapus kategori (tanpa create/show terpisah).
- **Alur utama:** `GET /admin/kategori` → store/update/destroy.

### UC-16 Kelola Banner Hero (CRUD)
- **Aktor:** Admin
- **Deskripsi:** Tambah, ubah, hapus banner; atur judul, badge, warna, gambar, urutan, status.
- **Alur utama:** `GET /admin/banner` → create/edit → store/update/destroy.

### UC-17 Kelola Pesanan
- **Aktor:** Admin
- **Deskripsi:** Melihat daftar & detail pesanan, ubah status (`pending → dibayar → diproses → dikirim → selesai/batal`).
- **Alur utama:** `GET /admin/pesanan` → show → update status.

### UC-18 Kelola Pengguna
- **Aktor:** Admin
- **Deskripsi:** Melihat daftar dan detail pengguna.
- **Alur utama:** `GET /admin/users`, `GET /admin/users/{id}`.

### UC-19 Kelola Chat
- **Aktor:** Admin
- **Deskripsi:** Melihat sesi chat, membalas, menghapus sesi.
- **Alur utama:** `GET /admin/chat` → show → reply / destroy.

### UC-20 Lihat Log Aktivitas
- **Aktor:** Admin
- **Deskripsi:** Melihat riwayat aktivitas admin.
- **Alur utama:** `GET /admin/aktivitas`.

## Diagram (Mermaid)

```mermaid
flowchart LR
    Guest([Guest])
    Customer([Customer])
    Admin([Admin])

    Guest --> UC01[UC-01 Landing & Katalog]
    Guest --> UC02[UC-02 Filter/Cari]
    Guest --> UC03[UC-03 Detail Produk]
    Guest --> UC04[UC-04 Chat]
    Guest --> UC05[UC-05 Register/Login]

    Customer --> UC06[UC-06 Keranjang]
    Customer --> UC07[UC-07 Checkout]
    Customer --> UC08[UC-08 Pembayaran]
    Customer --> UC09[UC-09 Riwayat Pesanan]
    Customer --> UC10[UC-10 Dashboard]
    Customer --> UC11[UC-11 WhatsApp]

    Admin --> UC13[UC-13 Dashboard Keuangan]
    Admin --> UC14[UC-14 Kelola Keripik]
    Admin --> UC15[UC-15 Kelola Kategori]
    Admin --> UC16[UC-16 Kelola Banner]
    Admin --> UC17[UC-17 Kelola Pesanan]
    Admin --> UC18[UC-18 Kelola Pengguna]
    Admin --> UC19[UC-19 Kelola Chat]
    Admin --> UC20[UC-20 Log Aktivitas]
```

## Catatan

- Status pesanan: `pending, dibayar, diproses, dikirim, selesai, batal`.
- Kategori dikelola via tabel `kategoris` (bukan enum).
- Harga dalam rupiah integer.
