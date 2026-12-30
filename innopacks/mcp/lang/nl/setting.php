<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'MCP-service',
    'mcp_service_desc'       => 'Stelt winkelgegevens (producten, bestellingen, voorraad, verkoopstatistieken) beschikbaar aan MCP-clients zoals Claude en Cursor. Standaard alleen-lezen, vereist een beheerderstoken.',
    'enable_mcp'             => 'MCP-endpoint inschakelen',
    'enable_mcp_write'       => 'Schrijfbewerkingen toestaan',
    'write_hint'             => 'Indien uit kan externe AI alleen opvragen. Indien aan worden schrijftools (producten aanmaken/bijwerken, bestelstatus wijzigen, verzenden) beschikbaar.',
    'endpoint_url'           => 'Endpoint-URL',
    'auth_header'            => 'Authenticatie',
    'token_hint'             => 'Open <a href=":url">Account → API-token</a> om uw token te kopiëren en geef het vervolgens door als Bearer-token.',
    'usage_title'            => 'Gebruikswijze',
    'usage_cursor'           => 'Cursor: voeg dit toe aan ~/.cursor/mcp.json (of Instellingen → MCP → Nieuwe server toevoegen):',
    'usage_claude_code'      => 'Claude Code: voer dit commando uit:',
    'enable_mcp_hint'        => 'Het paneelendpoint /mcp voor de beheerassistent. Het stelt de hele winkel bloot.',
    'enable_mcp_seller'      => 'MCP-endpoint voor verkopers inschakelen',
    'enable_mcp_seller_hint' => 'Laat een winkeleigenaar met een eigen MCP-token bij zijn eigen gegevens. Standaard uit; als niet aangepast volgt het de schakelaar hierboven.',
    'admin_endpoint_url'     => 'URL beheerder-endpoint',
    'seller_endpoint_url'    => 'URL verkoper-endpoint',
    'seller_endpoint_hint'   => 'De winkeleigenaar maakt het token aan op de pagina "MCP-toegang" in het verkoperscentrum.',
];
