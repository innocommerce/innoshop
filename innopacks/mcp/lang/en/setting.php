<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'MCP Service',
    'mcp_service_desc'       => 'Expose store data (products, orders, stock, sales stats) to MCP clients such as Claude and Cursor. Read-only by default, requires an admin token.',
    'enable_mcp'             => 'Enable MCP endpoint',
    'enable_mcp_write'       => 'Allow write operations',
    'write_hint'             => 'When off, external AI can only query. When on, write tools (create/update products, change order status, ship) are exposed.',
    'endpoint_url'           => 'Endpoint URL',
    'auth_header'            => 'Authentication',
    'token_hint'             => 'Open <a href=":url">Account → API Token</a> to copy your token, then pass it as a Bearer token.',
    'usage_title'            => 'How to use',
    'usage_cursor'           => 'Cursor: add this to ~/.cursor/mcp.json (or Settings → MCP → Add new server):',
    'usage_claude_code'      => 'Claude Code: run this command:',
    'enable_mcp_hint'        => 'The panel endpoint /mcp for the admin assistant. It exposes the whole store.',
    'enable_mcp_seller'      => 'Enable the merchant MCP endpoint',
    'enable_mcp_seller_hint' => 'Lets a shop owner reach their own data with a dedicated MCP token. Off by default; when left untouched it follows the switch above.',
    'admin_endpoint_url'     => 'Admin endpoint URL',
    'seller_endpoint_url'    => 'Merchant endpoint URL',
    'seller_endpoint_hint'   => 'The shop owner issues the token on the merchant center "MCP access" page.',
];
