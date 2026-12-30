<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'บริการ MCP',
    'mcp_service_desc'       => 'เปิดเผยข้อมูลร้าน (สินค้า คำสั่งซื้อ สต็อก สถิติการขาย) ให้ไคลเอนต์ MCP เช่น Claude และ Cursor อ่านอย่างเดียวเป็นค่าเริ่มต้น ต้องใช้โทเคนผู้ดูแล',
    'enable_mcp'             => 'เปิด endpoint MCP',
    'enable_mcp_write'       => 'อนุญาตการเขียนข้อมูล',
    'write_hint'             => 'เมื่อปิด AI ภายนอกทำได้เพียงสอบถาม เมื่อเปิดจะเปิดเผยเครื่องมือเขียน (สร้าง/อัปเดตสินค้า เปลี่ยนสถานะคำสั่งซื้อ จัดส่ง)',
    'endpoint_url'           => 'Endpoint URL',
    'auth_header'            => 'การยืนยันตัวตน',
    'token_hint'             => 'เปิด <a href=":url">บัญชี → API Token</a> เพื่อคัดลอกโทเคนของคุณ แล้วส่งเป็น Bearer token',
    'usage_title'            => 'วิธีใช้งาน',
    'usage_cursor'           => 'Cursor: เพิ่มสิ่งนี้ใน ~/.cursor/mcp.json (หรือ Settings → MCP → Add new server):',
    'usage_claude_code'      => 'Claude Code: รันคำสั่งนี้:',
    'enable_mcp_hint'        => 'endpoint แผงควบคุม /mcp สำหรับผู้ช่วยผู้ดูแล เปิดเผยข้อมูลทั้งร้าน',
    'enable_mcp_seller'      => 'เปิด endpoint MCP สำหรับผู้ขาย',
    'enable_mcp_seller_hint' => 'ให้เจ้าของร้านเข้าถึงข้อมูลของตนเองด้วยโทเคน MCP เฉพาะ ปิดเป็นค่าเริ่มต้น; หากไม่แตะจะตามสวิตช์ด้านบน',
    'admin_endpoint_url'     => 'URL endpoint ผู้ดูแล',
    'seller_endpoint_url'    => 'URL endpoint ผู้ขาย',
    'seller_endpoint_hint'   => 'เจ้าของร้านออกโทเคนที่หน้า "การเข้าถึง MCP" ในศูนย์ผู้ขาย',
];
