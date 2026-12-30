<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'Dịch vụ MCP',
    'mcp_service_desc'       => 'Chia sẻ dữ liệu cửa hàng (sản phẩm, đơn hàng, tồn kho, thống kê bán hàng) cho các ứng dụng MCP như Claude và Cursor. Mặc định chỉ đọc, yêu cầu token quản trị.',
    'enable_mcp'             => 'Bật endpoint MCP',
    'enable_mcp_write'       => 'Cho phép thao tác ghi',
    'write_hint'             => 'Khi tắt, AI bên ngoài chỉ có thể truy vấn. Khi bật, các công cụ ghi (tạo/cập nhật sản phẩm, đổi trạng thái đơn hàng, gửi hàng) sẽ được mở.',
    'endpoint_url'           => 'URL endpoint',
    'auth_header'            => 'Xác thực',
    'token_hint'             => 'Mở <a href=":url">Account → API Token</a> để sao chép token, sau đó truyền nó dưới dạng Bearer token.',
    'usage_title'            => 'Cách sử dụng',
    'usage_cursor'           => 'Cursor: thêm nội dung sau vào ~/.cursor/mcp.json (hoặc Settings → MCP → Add new server):',
    'usage_claude_code'      => 'Claude Code: chạy lệnh sau:',
    'enable_mcp_hint'        => 'Endpoint /mcp của trang quản trị dành cho trợ lý quản trị. Nó mở toàn bộ cửa hàng.',
    'enable_mcp_seller'      => 'Bật endpoint MCP cho người bán',
    'enable_mcp_seller_hint' => 'Cho phép chủ cửa hàng truy cập dữ liệu của chính họ bằng token MCP riêng. Mặc định tắt; nếu không thay đổi sẽ theo công tắc ở trên.',
    'admin_endpoint_url'     => 'URL endpoint quản trị',
    'seller_endpoint_url'    => 'URL endpoint người bán',
    'seller_endpoint_hint'   => 'Chủ cửa hàng tạo token tại trang "MCP access" trong trung tâm người bán.',
];
