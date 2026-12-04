# ERD - YeneRo (Keripik Mentari)

Diagram hubungan entitas (Entity Relationship Diagram) untuk sistem e-commerce YeneRo.

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email
        string password
        string role
        datetime email_verified_at
        datetime created_at
        datetime updated_at
    }

    KERIPIKS {
        bigint id PK
        string nama
        string kategori
        decimal harga
        int stok
        string berat
        text deskripsi
        string gambar_url
        boolean is_active
        datetime created_at
        datetime updated_at
    }

    KATEGORIS {
        bigint id PK
        string nama
        datetime created_at
        datetime updated_at
    }

    PESANANS {
        bigint id PK
        bigint user_id FK
        bigint keripik_id FK
        string nama_pembeli
        string no_hp
        text alamat
        string patokan
        int jumlah
        bigint total_harga
        string metode_pembayaran
        string status
        string nomor_resi
        date tanggal_dikirim
        date tanggal_diterima
        date estimasi_tiba
        string midtrans_order_id
        text snap_token
        string payment_type
        string transaction_status
        datetime created_at
        datetime updated_at
    }

    ULASANS {
        bigint id PK
        bigint keripik_id FK
        bigint user_id FK
        tinyint rating
        text komentar
        datetime created_at
        datetime updated_at
    }

    BANNERS {
        bigint id PK
        string nama
        string judul
        string title
        string name
        string gambar_url
        string image_url
        string image
        string gambar
        text deskripsi
        text description
        string subtitle
        string subjudul
        string tautan
        string link
        string link_url
        string url
        int urutan
        int order
        int position
        boolean is_active
        boolean active
        string badge
        string judul_highlight
        string teks_tombol
        string label_gambar
        string tema
        string bg_start
        string bg_mid
        string bg_end
        string text_color
        string highlight_color
        string button_color
        string badge_bg
        datetime created_at
        datetime updated_at
    }

    CHAT_SESSIONS {
        bigint id PK
        string customer_name
        bigint user_id FK
        datetime created_at
        datetime updated_at
    }

    CHAT_MESSAGES {
        bigint id PK
        bigint chat_session_id FK
        bigint user_id FK
        text message
        boolean is_admin
        datetime created_at
        datetime updated_at
    }

    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string description
        string subject_type
        bigint subject_id
        string ip_address
        text user_agent
        json properties
        datetime created_at
        datetime updated_at
    }

    USERS ||--o{ PESANANS : "memiliki"
    KERIPIKS ||--o{ PESANANS : "dipesan pada"
    USERS ||--o{ ULASANS : "menulis"
    KERIPIKS ||--o{ ULASANS : "memiliki"
    USERS ||--o{ CHAT_SESSIONS : "admin terkait"
    CHAT_SESSIONS ||--o{ CHAT_MESSAGES : "memiliki"
    USERS ||--o{ CHAT_MESSAGES : "mengirim"
    USERS ||--o{ ACTIVITY_LOGS : "melakukan"
```

Catatan:
- `KATEGORIS.nama` disimpan sebagai string pada `KERIPIKS.kategori` (relasi logis, bukan FK).
- `PESANANS.status`: `pending, dibayar, diproses, dikirim, selesai, batal`.
- `ULASANS` memiliki unique constraint `(keripik_id, user_id)`.
- Tabel teknis Laravel (`password_reset_tokens`, `sessions`, `cache`, `jobs`, `migrations`) tidak ditampilkan.
```

The user asked "buatkan erd baru untuk saya dengan design seperti erd yan kamu buat sebelumnya". Since no previous ERD, I provided a Mermaid ERD. Maybe they want an image? I could generate an image using generate_image? But ERD as diagram image would be nice. However generate_image may not render mermaid accurately. Better keep markdown. But "design seperti erd yang kamu buat sebelumnya" implies they saw an ERD before — maybe in a previous chat not in repo. I can't know. I'll provide both markdown and maybe a generated image of ERD? Let me generate an image using the mermaid-like description? Image generation may not produce clean ERD. I'll stick to markdown Mermaid; it's standard and renders in GitHub/VS Code.

Maybe also create a PDF? Not needed.

I'll finalize.<|end|><|start|>start<|channel|>final<|message|>ERD baru sudah dibuat di `docs/ERD.md` dalam format Mermaid (bisa dirender di GitHub/VS Code/Markdown viewer). Berisi entitas: Users, Keripiks, Kategoris, Pesanans, Ulasans, Banners, ChatSessions, ChatMessages, ActivityLogs beserta relasi dan kolom utamanya.

Jika Anda ingin saya juga mengekspor ERD sebagai gambar (PNG) atau PDF, beri tahu. Semua tests tetap lulus. (Tidak ada perubahan kode aplikasi pada langkah ini.)>|tool_call_begin|><<|start|>assistant to=grep<|channel|>analysis <|constrain|>xml<|message|><rfl:parameter name="pattern">
pending|dibayar|diproses|dikirim|selesai|batal