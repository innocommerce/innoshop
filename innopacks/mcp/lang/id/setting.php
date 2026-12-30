<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'Layanan MCP',
    'mcp_service_desc'       => 'Mengekspos data toko (produk, pesanan, stok, statistik penjualan) ke klien MCP seperti Claude dan Cursor. Hanya-baca secara default, membutuhkan token admin.',
    'enable_mcp'             => 'Aktifkan endpoint MCP',
    'enable_mcp_write'       => 'Izinkan operasi tulis',
    'write_hint'             => 'Saat nonaktif, AI eksternal hanya dapat membaca. Saat aktif, alat tulis (buat/ubah produk, ubah status pesanan, kirim) tersedia.',
    'endpoint_url'           => 'URL Endpoint',
    'auth_header'            => 'Autentikasi',
    'token_hint'             => 'Buka <a href=":url">Akun → Token API</a> untuk menyalin token Anda, lalu kirimkan sebagai token Bearer.',
    'usage_title'            => 'Cara menggunakan',
    'usage_cursor'           => 'Cursor: tambahkan ini ke ~/.cursor/mcp.json (atau Pengaturan → MCP → Tambah server baru):',
    'usage_claude_code'      => 'Claude Code: jalankan perintah ini:',
    'enable_mcp_hint'        => 'Endpoint panel /mcp untuk asisten admin. Ini mengekspos seluruh toko.',
    'enable_mcp_seller'      => 'Aktifkan endpoint MCP penjual',
    'enable_mcp_seller_hint' => 'Memungkinkan pemilik toko mengakses data mereka sendiri dengan token MCP khusus. Nonaktif secara default; jika tidak diubah, mengikuti sakelar di atas.',
    'admin_endpoint_url'     => 'URL endpoint admin',
    'seller_endpoint_url'    => 'URL endpoint penjual',
    'seller_endpoint_hint'   => 'Pemilik toko menerbitkan token di halaman "Akses MCP" pusat penjual.',
];
