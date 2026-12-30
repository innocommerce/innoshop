<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'Usługa MCP',
    'mcp_service_desc'       => 'Udostępnia dane sklepu (produkty, zamówienia, stany magazynowe, statystyki sprzedaży) klientom MCP, takim jak Claude i Cursor. Domyślnie tylko do odczytu, wymaga tokena administratora.',
    'enable_mcp'             => 'Włącz punkt końcowy MCP',
    'enable_mcp_write'       => 'Zezwól na operacje zapisu',
    'write_hint'             => 'Gdy wyłączone, zewnętrzne AI może tylko odpytywać. Gdy włączone, udostępniane są narzędzia zapisu (tworzenie/aktualizacja produktów, zmiana statusu zamówienia, wysyłka).',
    'endpoint_url'           => 'Adres URL punktu końcowego',
    'auth_header'            => 'Uwierzytelnianie',
    'token_hint'             => 'Otwórz <a href=":url">Konto → Token API</a>, aby skopiować swój token, a następnie przekaż go jako token Bearer.',
    'usage_title'            => 'Jak używać',
    'usage_cursor'           => 'Cursor: dodaj to do ~/.cursor/mcp.json (lub Ustawienia → MCP → Add new server):',
    'usage_claude_code'      => 'Claude Code: uruchom to polecenie:',
    'enable_mcp_hint'        => 'Punkt końcowy panelu /mcp dla asystenta administratora. Udostępnia cały sklep.',
    'enable_mcp_seller'      => 'Włącz punkt końcowy MCP sprzedawcy',
    'enable_mcp_seller_hint' => 'Pozwala właścicielowi sklepu uzyskać dostęp do własnych danych za pomocą dedykowanego tokena MCP. Domyślnie wyłączone; gdy pozostawione bez zmian, następuje po przełączniku powyżej.',
    'admin_endpoint_url'     => 'Adres URL punktu końcowego administratora',
    'seller_endpoint_url'    => 'Adres URL punktu końcowego sprzedawcy',
    'seller_endpoint_hint'   => 'Właściciel sklepu wystawia token na stronie "Dostęp MCP" w centrum sprzedawcy.',
];
