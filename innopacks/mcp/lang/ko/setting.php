<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'MCP 서비스',
    'mcp_service_desc'       => '스토어 데이터(상품, 주문, 재고, 매출 통계)를 MCP 프로토콜로 Claude, Cursor 등 클라이언트에 공개합니다. 기본은 읽기 전용이며 관리자 토큰이 필요합니다.',
    'enable_mcp'             => 'MCP 엔드포인트 활성화',
    'enable_mcp_write'       => '쓰기 작업 허용',
    'write_hint'             => '끄면 외부 AI가 조회만 가능합니다. 켜면 상품 생성/수정, 주문 상태 변경, 발송 등 쓰기 도구가 노출됩니다.',
    'endpoint_url'           => '엔드포인트 URL',
    'auth_header'            => '인증 방식',
    'token_hint'             => '관리자 계정으로 :url에 POST하여 Token을 받아 Bearer로 전송합니다.',
    'usage_title'            => '사용 방법',
    'usage_cursor'           => 'Cursor: 다음 설정을 ~/.cursor/mcp.json에 추가합니다(또는 설정 → MCP → 서버 추가):',
    'usage_claude_code'      => 'Claude Code: 다음 명령을 실행합니다:',
    'enable_mcp_hint'        => '관리자 어시스턴트를 위한 패널 엔드포인트 /mcp입니다. 스토어 전체를 공개합니다.',
    'enable_mcp_seller'      => '판매자 MCP 엔드포인트 활성화',
    'enable_mcp_seller_hint' => '스토어 소유자가 전용 MCP 토큰으로 자신의 데이터에 접근할 수 있게 합니다. 기본은 꺼짐이며, 변경하지 않으면 위 스위치를 따릅니다.',
    'admin_endpoint_url'     => '관리자 엔드포인트 URL',
    'seller_endpoint_url'    => '판매자 엔드포인트 URL',
    'seller_endpoint_hint'   => '스토어 소유자가 판매자 센터의 「MCP 액세스」 페이지에서 토큰을 발급합니다.',
];
