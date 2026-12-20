<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'Gambar mengisi warna latar belakang',
    'image_pad_color_desc'                => 'Warna latar belakang saat menggunakan mode pengisian (warna hex misalnya # fffek untuk warna putih)',
    'image_resize_mode'                   => 'Mode skala gambar',
    'image_resize_mode_contain'           => 'Berisi pola (terikat)',
    'image_resize_mode_contain_desc'      => 'Gunakan gascope lebar dengan zoom dalam ukuran sasaran',
    'image_resize_mode_cover'             => 'Mode tertutup (penutup)',
    'image_resize_mode_cover_desc'        => 'Jaga tinggi2 lebar dengan zoom untuk mengisi ukuran target secara penuh mungkin memotong bagian dari gambar',
    'image_resize_mode_height_cover'      => 'Penutup Height',
    'image_resize_mode_height_cover_desc' => 'Regangkan ke ketinggian tujuan, tetap tinggi dan lebar memotong atau mengisi untuk mencocokkan',
    'image_resize_mode_pad'               => 'Mode pengisi (Pad)',
    'image_resize_mode_pad_desc'          => 'Tinggi tetap lebar dan zoom untuk dimensi yang cocok dan mengisi ruang sisa dengan warna latar belakang yang dikonfigurasi - sangat cocok untuk gambar produk',
    'image_resize_mode_resize'            => 'Peniruan langsung',
    'image_resize_mode_resize_desc'       => 'Tanpa menahan gatabi lebar, zoom ke ukuran sasaran, bisa berubah',
    'image_resize_mode_width_cover'       => 'Width menimpa (Width Cover)',
    'image_resize_mode_width_cover_desc'  => 'Regangkan ke lebar tujuan, tetap tinggi, potong atau mengisi untuk mencocokkan',
    'image_settings'                      => 'Pengaturan gambar',
    'image_settings_desc'                 => 'Atur pengaturan skala gambar dan gambar lainnya',
    'upload_max_file_size'                => 'Batas ukuran file unggahan',
    'upload_max_file_size_desc'           => 'Ukuran maksimum file yang dapat diunggah pengguna biasa (dalam KB), default 2048 (2MB). Catatan: unggahan aktual juga dibatasi oleh konfigurasi PHP (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'Ganti nama otomatis menjadi hash saat mengunggah',
    'upload_rename_to_md5_desc'           => 'Jika diaktifkan, file yang diunggah melalui pustaka media atau editor akan otomatis menggunakan hash SHA-256 sebagai nama file (misalnya 8e2c4f1d...jpg), menghindari masalah nama file non-ASCII yang rusak atau tertimpa karena nama sama.',
];
