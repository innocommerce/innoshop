<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'MCP Hizmeti',
    'mcp_service_desc'       => 'Mağaza verilerini (ürünler, siparişler, stok, satış istatistikleri) Claude ve Cursor gibi MCP istemcilerine açar. Varsayılan olarak salt okunurdur, yönetici belirteci gerektirir.',
    'enable_mcp'             => 'MCP uç noktasını etkinleştir',
    'enable_mcp_write'       => 'Yazma işlemlerine izin ver',
    'write_hint'             => 'Kapalıyken harici AI yalnızca sorgulayabilir. Açıkken yazma araçları (ürün oluşturma/güncelleme, sipariş durumu değiştirme, kargolama) açılır.',
    'endpoint_url'           => 'Uç Nokta URL\'si',
    'auth_header'            => 'Kimlik Doğrulama',
    'token_hint'             => 'Belirtecinizi kopyalamak için <a href=":url">Hesap → API Belirteci</a> sayfasını açın, ardından Bearer belirteci olarak iletin.',
    'usage_title'            => 'Nasıl kullanılır',
    'usage_cursor'           => 'Cursor: bunu ~/.cursor/mcp.json dosyasına ekleyin (veya Ayarlar → MCP → Yeni sunucu ekle):',
    'usage_claude_code'      => 'Claude Code: bu komutu çalıştırın:',
    'enable_mcp_hint'        => 'Yönetici asistanı için panel uç noktası /mcp. Tüm mağazayı erişime açar.',
    'enable_mcp_seller'      => 'Satıcı MCP uç noktasını etkinleştir',
    'enable_mcp_seller_hint' => 'Mağaza sahibinin özel bir MCP belirteciyle kendi verilerine erişmesini sağlar. Varsayılan olarak kapalıdır; dokunulmazsa yukarıdaki anahtarı izler.',
    'admin_endpoint_url'     => 'Yönetici uç noktası URL\'si',
    'seller_endpoint_url'    => 'Satıcı uç noktası URL\'si',
    'seller_endpoint_hint'   => 'Mağaza sahibi belirteci satıcı merkezindeki "MCP erişimi" sayfasında oluşturur.',
];
