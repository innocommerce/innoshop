<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'Serviço MCP',
    'mcp_service_desc'       => 'Expõe dados da loja (produtos, encomendas, stock, estatísticas de vendas) a clientes MCP como Claude e Cursor. Apenas leitura por predefinição, requer um token de administrador.',
    'enable_mcp'             => 'Ativar endpoint MCP',
    'enable_mcp_write'       => 'Permitir operações de escrita',
    'write_hint'             => 'Quando desativado, a IA externa só pode consultar. Quando ativado, são expostas ferramentas de escrita (criar/atualizar produtos, alterar estado de encomendas, expedir).',
    'endpoint_url'           => 'URL do endpoint',
    'auth_header'            => 'Autenticação',
    'token_hint'             => 'Abra <a href=":url">Conta → Token API</a> para copiar o seu token e depois passe-o como token Bearer.',
    'usage_title'            => 'Como utilizar',
    'usage_cursor'           => 'Cursor: adicione isto a ~/.cursor/mcp.json (ou Definições → MCP → Adicionar novo servidor):',
    'usage_claude_code'      => 'Claude Code: execute este comando:',
    'enable_mcp_hint'        => 'O endpoint /mcp do painel para o assistente de administração. Expõe toda a loja.',
    'enable_mcp_seller'      => 'Ativar o endpoint MCP do comerciante',
    'enable_mcp_seller_hint' => 'Permite ao proprietário da loja aceder aos seus próprios dados com um token MCP dedicado. Desativado por predefinição; quando não alterado, segue o interruptor acima.',
    'admin_endpoint_url'     => 'URL do endpoint de administração',
    'seller_endpoint_url'    => 'URL do endpoint do comerciante',
    'seller_endpoint_hint'   => 'O proprietário da loja emite o token na página "Acesso MCP" do centro do comerciante.',
];
