<?php

/**
 * AI Chat widget UI copy (admin.ai.ui.*)
 *
 * 插件扩展：plugins/{PluginCode}/Lang/{locale}/admin/ai_ui.php
 *          或在 plugins/.../admin/ai.php 中返回 ['ui' => [...]]。
 */

return [
    'common' => [
        'home'        => 'Beranda',
        'yes'         => 'Ya',
        'no'          => 'Tidak',
        'copy'        => 'Salin',
        'confirm'     => 'Konfirmasi',
        'cancel'      => 'Batal',
        'loading'     => 'Memuat...',
        'processing'  => 'Memproses...',
        'field'       => 'Bidang',
        'result'      => 'Hasil',
        'action'      => 'Aksi',
        'empty_dash'  => '-',
        'no_data'     => 'Tidak ada data',
        'confirmed'   => 'Terkonfirmasi',
        'cancelled'   => 'Dibatalkan',
        'submit'      => 'Kirim',
        'no_desc'     => 'Tidak ada deskripsi',
        'optional'    => 'Opsional',
    ],

    'aria' => [
        'drawer'           => 'Asisten AI',
        'show_menu'        => 'Tampilkan menu',
        'hide_menu'        => 'Sembunyikan menu',
        'new_chat'         => 'Chat Baru',
        'close'            => 'Tutup',
        'close_preview'    => 'Tutup pratinjau',
        'open_assistant'   => 'Buka :name',
        'assistant_suffix' => 'Asisten Cerdas',
        'new_messages'     => 'Pesan baru',
    ],

    'navigation' => [
        'groups' => [
            'feature' => 'Fitur',
            'system'  => 'Sistem',
        ],
        'dashboard' => [
            'title'       => 'Beranda',
            'description' => 'Ruang kerja AI',
        ],
        'chat' => [
            'title'       => 'Chat Baru',
            'description' => 'Mulai percakapan baru dengan cepat',
        ],
        'orders' => [
            'title'       => 'Pesanan',
            'description' => 'Keranjang dan manajemen pesanan',
        ],
        'customers' => [
            'title'       => 'Wawasan Pelanggan',
            'description' => 'Pencarian pelanggan dan layanan pasca penjualan',
        ],
        'products' => [
            'title'       => 'Produk',
            'description' => 'Pemeliharaan dan stok produk',
        ],
        'tools' => [
            'title'       => 'Alat',
            'description' => 'Lihat semua alat yang tersedia',
        ],
        'history' => [
            'title'       => 'Riwayat',
            'description' => 'Lihat percakapan sebelumnya',
        ],
        'settings' => [
            'title'       => 'Pengaturan',
            'description' => 'Preferensi asisten AI',
        ],
    ],

    'scenes' => [
        'dashboard' => [
            'title'   => 'Beranda',
            'welcome' => 'Halo! Saya Asisten AI Beike. Saya dapat membantu dengan pesanan, pelanggan, dan produk. Beritahu saya apa yang Anda butuhkan.',
        ],
        'chat' => [
            'title'   => 'Chat Baru',
            'welcome' => 'Halo! Bagaimana saya bisa membantu? Misalnya: status pesanan, pencarian pelanggan, atau pembaruan produk.',
        ],
        'orders' => [
            'title'   => 'Pesanan',
            'welcome' => 'Halo! Saya asisten pesanan Anda. Saya dapat mencari pesanan, memperbarui status, dan melacak kemajuan. Pesanan mana yang harus kami tangani?',
        ],
        'customers' => [
            'title'   => 'Wawasan Pelanggan',
            'welcome' => 'Halo! Saya asisten pelanggan Anda. Saya dapat mencari profil dan menangani layanan pasca penjualan atau pengembalian. Pelanggan mana yang harus kami tangani?',
        ],
        'products' => [
            'title'   => 'Produk',
            'welcome' => 'Halo! Saya asisten produk Anda. Saya dapat mencari, membuat, memperbarui produk dan memeriksa stok. Produk mana yang harus kami tangani?',
        ],
        'default_welcome'     => 'Halo! Bagaimana saya bisa membantu Anda?',
        'default_ready_title' => 'Asisten AI siap',
        'default_ready_hint'  => 'Ketik pertanyaan Anda atau pilih aksi cepat di bawah',
    ],

    'agents' => [
        'admin'            => 'Asisten Cerdas',
        'order-analysis'   => 'Analisis Pesanan',
        'customer-insight' => 'Wawasan Pelanggan',
        'product-catalog'  => 'Katalog Produk',
    ],

    'dashboard' => [
        'welcome_title'      => 'Apa yang bisa saya bantu<br><span class="highlight">hari ini?</span>',
        'welcome_subtitle'   => 'Pesanan, wawasan pelanggan, pemeriksaan produk - semua melalui percakapan alami.',
        'search_placeholder' => 'Tanyakan sesuatu tentang toko Anda...',
        'insight_label'      => 'Wawasan',
        'cards'              => [
            'orders_process' => [
                'title'  => 'Penanganan Pesanan',
                'desc'   => 'Lihat pesanan tertunda hari ini',
                'prompt' => 'Tampilkan pesanan tertunda hari ini',
            ],
            'orders_analysis' => [
                'title'  => 'Analisis Pesanan',
                'desc'   => 'Lihat tren pesanan 7 hari terakhir',
                'prompt' => 'Analisis tren pesanan 7 hari terakhir',
            ],
            'customers' => [
                'title'  => 'Wawasan Pelanggan',
                'desc'   => 'Lihat pelanggan baru-baru ini',
                'prompt' => 'Tampilkan pelanggan baru-baru ini',
            ],
            'products' => [
                'title'  => 'Pemeriksaan Produk',
                'desc'   => 'Lihat produk stok rendah',
                'prompt' => 'Tampilkan produk stok rendah',
            ],
        ],
    ],

    'chat' => [
        'input_placeholder'         => 'Ketik pertanyaan Anda... (Shift+Enter untuk baris baru)',
        'quick_prompts_label'       => 'Anda dapat bertanya seperti ini',
        'pending_confirmation_hint' => 'Ada konfirmasi tertunda. Gunakan tombol di atas atau ketik confirm/cancel.',
    ],

    'quick_prompts' => [
        'chat' => [
            'sales-overview'      => 'Tampilkan data penjualan hari ini',
            'inventory-overview'  => 'Tampilkan peringatan stok rendah',
            'customer-overview'   => 'Analisis perilaku pelanggan',
            'product-overview'    => 'Tampilkan produk terlaris',
        ],
        'products' => [
            'product-detail'           => 'Cari produk',
            'best-selling-products'    => 'Tampilkan produk terlaris',
            'inventory-alert-products' => 'Tampilkan produk stok rendah',
            'optimize-product-copy'    => 'Optimalkan judul dan poin penjualan produk',
        ],
        'orders' => [
            'order-detail' => 'Cari pesanan',
            'today-sales'  => 'Tampilkan statistik penjualan hari ini',
            'order-trend'  => 'Tampilkan tren pesanan terbaru',
            'ship-order'   => 'Tandai pesanan sebagai dikirim',
        ],
        'customers' => [
            'customer-profile'         => 'Cari profil pelanggan',
            'top-customers'            => 'Tampilkan pelanggan teratas',
            'recent-customer-behavior' => 'Tampilkan perilaku pembelian baru-baru ini',
            'refund-request'           => 'Proses permintaan pengembalian',
        ],
    ],

    'history' => [
        'clear_all'       => 'Hapus semua riwayat',
        'clearing'        => 'Menghapus...',
        'empty'           => 'Belum ada riwayat percakapan',
        'confirm_title'   => 'Konfirmasi Aksi',
        'confirm_message' => 'Hapus semua riwayat percakapan? Ini tidak dapat dibatalkan.',
        'clear_failed'    => 'Gagal menghapus riwayat',
        'clear_retry'     => 'Gagal menghapus riwayat. Silakan coba lagi.',
    ],

    'settings' => [
        'response_style'      => 'Gaya Respons',
        'response_style_desc' => 'Mempengaruhi panjang dan detail jawaban untuk akun Anda saja, bukan model dasar.',
        'concise'             => 'Singkat',
        'concise_desc'        => 'Titik kunci pertama, jawaban cepat',
        'balanced'            => 'Seimbang',
        'balanced_desc'       => 'Jelas dan lengkap, efisien',
        'detailed'            => 'Rinci',
        'detailed_desc'       => 'Jawaban diperluas dengan contoh',
        'saved'               => 'Tersimpan',
        'save_failed'         => 'Gagal menyimpan',
    ],

    'tools' => [
        'empty' => 'Belum ada alat terdaftar',
    ],

    'confirmation' => [
        'title'                 => 'Aksi menunggu konfirmasi',
        'subtitle'              => 'Tinjau aksi di bawah ini sebelum mengeksekusi',
        'default_message'       => 'Aksi ini membutuhkan konfirmasi.',
        'confirm_execute'       => 'Konfirmasi',
        'pending_write'         => 'Penulisan tertunda',
        'write_summary'         => 'Konfirmasi konten akhir untuk ditulis.',
        'value_label'           => 'Konten Dioptimalkan',
        'candidates_label'      => 'Kandidat (pilih satu)',
        'manual_input_label'    => 'Input Manual (disarankan)',
        'manual_placeholder'    => 'Masukkan konten akhir untuk ditulis',
        'no_candidates'         => 'Tidak ada kandidat tersedia',
        'form_title'            => 'Isi detail',
        'apply_to_product'      => 'Terapkan ke produk',
        'cancel_this'           => 'Batalkan aksi ini',
        'confirm_write_product' => 'Konfirmasi sebelum menulis ke produk',
    ],

    'errors' => [
        'request_timeout'                => 'Permintaan timeout. Silakan coba lagi.',
        'request_failed'                 => 'Permintaan gagal: :message',
        'network_failed'                 => 'Kesalahan jaringan. Silakan coba lagi.',
        'stream_unavailable'             => 'Streaming tidak tersedia. Silakan coba lagi.',
        'generic_failed'                 => 'Maaf, terjadi kesalahan saat memproses permintaan Anda.',
        'operation_failed'               => 'Operasi gagal. Silakan coba lagi.',
        'no_data_found'                  => 'Tidak ada data ditemukan.',
        'form_config_missing'            => 'Konfigurasi formulir hilang. Silakan mulai pembuatan lagi.',
        'product_name_required'          => 'Silakan masukkan nama produk.',
        'required_fields_missing'        => 'Silakan isi semua bidang wajib.',
        'write_config_missing'           => 'Konfigurasi penulisan hilang. Hasil optimasi regenerasi dan coba lagi.',
        'product_id_missing'             => 'ID produk hilang. Hasil optimasi regenerasi dan coba lagi.',
        'write_content_required'         => 'Pilih kandidat atau masukkan konten manual terlebih dahulu.',
        'history_scene_mismatch'         => 'Percakapan ini milik adegan lain dan tidak dapat dipulihkan di sini.',
        'history_not_found'              => 'Percakapan tidak ditemukan atau dihapus.',
        'history_forbidden'              => 'Anda tidak memiliki akses ke percakapan ini.',
        'history_unauthenticated'        => 'Sesi kedaluwarsa. Segarkan halaman dan coba lagi.',
        'history_load_failed'            => 'Gagal memuat riwayat percakapan. Silakan coba lagi.',
        'history_unknown_scene'          => 'Tidak dapat mengidentifikasi adegan untuk percakapan ini.',
        'history_invalid_format'         => 'Format data percakapan tidak valid. Silakan coba lagi.',
        'load_scene_config_failed'       => 'Gagal memuat konfigurasi adegan',
        'load_history_failed'            => 'Gagal memuat riwayat',
        'load_tools_failed'              => 'Gagal memuat alat',
        'load_settings_failed'           => 'Gagal memuat pengaturan',
        'save_settings_failed'           => 'Gagal menyimpan pengaturan ke server',
        'confirmation_pending_snippet'   => 'Operasi penulisan menunggu konfirmasi',
        'confirmation_not_found_snippet' => 'Tidak ada aksi konfirmasi valid yang ditemukan',
        'confirmation_expired_snippet'   => 'Konfirmasi telah kedaluwarsa',
        'confirmation_retry_snippet'     => 'Silakan mulai permintaan baru',
    ],

    'empty' => [
        'raw_content'       => 'Tidak ada konten asli',
        'rich_text_hint'    => 'Konten asli sebagian besar teks kaya dan gambar',
        'rich_text_badge'   => 'Teks Kaya',
        'image_count'       => ':count gambar',
        'view_raw_html'     => 'Lihat HTML mentah',
        'image_unavailable' => 'Gambar tidak tersedia',
        'image_load_failed' => 'Gagal memuat gambar',
        'no_content'        => 'Tidak ada konten',
        'address_fallback'  => 'Alamat :index',
    ],

    'forms' => [
        'product_create' => [
            'title'   => 'Buat Produk',
            'summary' => 'Isi detail produk dan kirim untuk membuat.',
            'submit'  => 'Buat Produk',
            'fields'  => [
                'name'        => 'Nama Produk',
                'description' => 'Deskripsi',
                'price'       => 'Harga',
                'quantity'    => 'Jumlah Stok',
                'active'      => 'Daftarkan segera',
            ],
            'placeholders' => [
                'name'        => 'Masukkan nama produk',
                'description' => 'Opsional',
            ],
            'suffix' => [
                'price'    => 'CNY',
                'quantity' => 'pcs',
            ],
        ],
    ],

    'insight' => [
        'unavailable'       => 'Data konversi minggu ini tidak tersedia.',
        'no_data'           => 'Tidak ada data konversi untuk minggu ini.',
        'rate_prefix'       => 'Tingkat konversi minggu ini adalah',
        'no_previous'       => ', tidak ada minggu sebelumnya untuk dibandingkan.',
        'flat_prefix'       => 'Tingkat konversi Anda stabil minggu ke minggu di',
        'flat_suffix'       => '. Tetap terus!',
        'up_prefix'         => 'Tingkat konversi Anda naik',
        'up_suffix'         => ' vs minggu lalu. Bagus!',
        'down_prefix'       => 'Tingkat konversi Anda turun',
        'down_suffix'       => ' vs minggu lalu. Pertimbangkan untuk mengoptimalkan funnel Anda.',
    ],
];
