<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'mcp_service'            => 'خدمة MCP',
    'mcp_service_desc'       => 'عرّض بيانات المتجر (المنتجات، الطلبات، المخزون، إحصاءات المبيعات) لعملاء MCP مثل Claude وCursor. للقراءة فقط افتراضياً، ويتطلب رمز مسؤول.',
    'enable_mcp'             => 'تفعيل نقطة نهاية MCP',
    'enable_mcp_write'       => 'السماح بعمليات الكتابة',
    'write_hint'             => 'عند التعطيل، يمكن للذكاء الاصطناعي الخارجي الاستعلام فقط. عند التفعيل، تُتاح أدوات الكتابة (إنشاء/تحديث المنتجات، تغيير حالة الطلب، الشحن).',
    'endpoint_url'           => 'عنوان URL لنقطة النهاية',
    'auth_header'            => 'المصادقة',
    'token_hint'             => 'افتح <a href=":url">الحساب ← رمز API</a> لنسخ رمزك، ثم مرّره كـ Bearer token.',
    'usage_title'            => 'كيفية الاستخدام',
    'usage_cursor'           => 'Cursor: أضف هذا إلى ~/.cursor/mcp.json (أو الإعدادات ← MCP ← إضافة خادم جديد):',
    'usage_claude_code'      => 'Claude Code: شغّل هذا الأمر:',
    'enable_mcp_hint'        => 'نقطة نهاية لوحة الإدارة /mcp لمساعد المسؤول. تُعرّض المتجر بأكمله.',
    'enable_mcp_seller'      => 'تفعيل نقطة نهاية MCP للتاجر',
    'enable_mcp_seller_hint' => 'يتيح لصاحب المتجر الوصول إلى بياناته برمز MCP مخصص. معطّل افتراضياً؛ إذا تُرك دون تغيير فإنه يتبع المفتاح أعلاه.',
    'admin_endpoint_url'     => 'عنوان URL لنقطة نهاية المسؤول',
    'seller_endpoint_url'    => 'عنوان URL لنقطة نهاية التاجر',
    'seller_endpoint_hint'   => 'يُصدر صاحب المتجر الرمز في صفحة "وصول MCP" بمركز التاجر.',
];
