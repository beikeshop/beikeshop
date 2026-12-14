<?php

/**
 * address.php
 *
 * @copyright  2022 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2022-08-22 18:18:59
 * @modified   2022-08-22 18:18:59
 */

return [
    'order_success'                => 'Pesanan berhasil dikirim',
    'order_update'                 => 'Pembaruan Status Pesanan',
    'order_success_info'           => 'Pesanan Anda telah berhasil dikirim, berikut adalah detail pesanan',
    'order_success'                => 'Pesanan Anda telah berhasil dikirim',
    'not_oneself'                  => 'Tindakan non-pribadi dapat diabaikan. ',
    'customer_name'                => 'hormat :name Halo pengguna!',
    'sincerely'                    => 'Hormat kami',
    'team'                         => 'Tim',
    'order_update_status'          => 'Pesanan Anda :number Status diperbarui menjadi',
    'welcome_register'             => 'Selamat Datang untuk Mendaftar',
    'new_register'                 => 'Registrasi Pengguna Baru',
    'customer_name_line'           => 'Nama Pengguna',
    'register_end'                 => 'Untuk menyelesaikan pendaftaran, silakan klik tombol di bawah ini untuk kembali ke toko. ',
    'btn_buy_now'                  => 'Beli Sekarang',
    'retrieve_password_title'      => 'Ambil kata sandi',
    'retrieve_password_text'       => 'Anda memulihkan kata sandi Anda, silakan klik tombol di bawah ini untuk menyelesaikan. ',
    'retrieve_password_btn'        => 'Klik di sini untuk mengatur ulang kata sandi',
    'rma_success'                  => 'Layanan purna jual berhasil diajukan',
    'rma_success_admin'            => 'Ada pesanan layanan purna jual baru',
    'rma_update'                   => 'Update status purna jual',
    'rma_update_status'            => 'Status permintaan purna jual Anda diperbarui menjadi',
    'rma_customer_shipped_comment' => 'Pelanggan mengirim info pengiriman pengembalian: :express_com / :express_no',
    'rma_shipped_admin'            => 'Pelanggan mengirim pengiriman pengembalian purna jual',
    'rma_shipped_info'             => 'Info pengiriman dari pelanggan :name',
    'admin_name'                   => 'Kepada administrator yang terhormat, halo',
    'rma_product'                  => 'Informasi produk',
    'new_order'                    => 'Pesanan baru',
    'order_update_admin'           => 'Status pesanan :number telah diperbarui',

    // Pesan kesalahan transport email SendCloud
    'sendcloud_invalid_message_type'         => 'Pesan harus berupa instance dari Symfony\Component\Mime\Email',
    'sendcloud_send_failed'                  => 'Pengiriman email SendCloud gagal',
    'sendcloud_from_address_empty'           => 'Alamat pengirim SendCloud tidak boleh kosong',
    'sendcloud_from_address_invalid'         => 'Format alamat pengirim SendCloud tidak valid: :address',
    'sendcloud_example_domain_not_supported' => 'SendCloud tidak mendukung alamat domain contoh: :address. Silakan konfigurasi alamat email pengirim yang nyata di pengaturan backend.',
    'sendcloud_to_address_empty'             => 'Alamat penerima SendCloud tidak boleh kosong',
    'sendcloud_to_address_invalid'           => 'Format alamat penerima SendCloud tidak valid: :address',
    'sendcloud_api_call_failed'              => 'Panggilan API SendCloud gagal',
    'sendcloud_api_error'                    => 'Kesalahan SendCloud [:status_code]: :message',
    'sendcloud_send_success'                 => 'Email SendCloud berhasil dikirim',
];
