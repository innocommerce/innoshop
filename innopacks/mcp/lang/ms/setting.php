<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'Perkhidmatan MCP',
    'mcp_service_desc'       => 'Dedahkan data kedai (produk, pesanan, stok, statistik jualan) kepada klien MCP seperti Claude dan Cursor. Baca sahaja secara lalai, memerlukan token pentadbir.',
    'enable_mcp'             => 'Dayakan titik akhir MCP',
    'enable_mcp_write'       => 'Benarkan operasi tulis',
    'write_hint'             => 'Apabila dimatikan, AI luaran hanya boleh membuat pertanyaan. Apabila dihidupkan, alat tulis (cipta/kemas kini produk, tukar status pesanan, hantar) didedahkan.',
    'endpoint_url'           => 'URL Endpoint',
    'auth_header'            => 'Pengesahan',
    'token_hint'             => 'Buka <a href=":url">Akaun → Token API</a> untuk menyalin token anda, kemudian hantar sebagai token Bearer.',
    'usage_title'            => 'Cara guna',
    'usage_cursor'           => 'Cursor: tambah ini ke ~/.cursor/mcp.json (atau Tetapan → MCP → Tambah pelayan baharu):',
    'usage_claude_code'      => 'Claude Code: jalankan arahan ini:',
    'enable_mcp_hint'        => 'Titik akhir panel /mcp untuk pembantu pentadbir. Ia mendedahkan keseluruhan kedai.',
    'enable_mcp_seller'      => 'Dayakan titik akhir MCP peniaga',
    'enable_mcp_seller_hint' => 'Membolehkan pemilik kedai mengakses data mereka sendiri dengan token MCP khusus. Dimatikan secara lalai; jika tidak diubah ia mengikut suis di atas.',
    'admin_endpoint_url'     => 'URL titik akhir pentadbir',
    'seller_endpoint_url'    => 'URL titik akhir peniaga',
    'seller_endpoint_hint'   => 'Pemilik kedai mengeluarkan token pada halaman "MCP access" pusat peniaga.',
];
