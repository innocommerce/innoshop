<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'sandbox_client_id'         => '沙盒客户端ID',
    'sandbox_secret'            => '沙盒密钥',
    'live_client_id'            => '生产客户端ID',
    'live_secret'               => '生产密钥',
    'currency'                  => '货币',
    'sandbox_mode'              => '沙盒模式',
    'enabled'                   => '启用',
    'disabled'                  => '禁用',
    'sale'                      => '即时付款',
    'authorize'                 => '授权付款',
    'payment_action'            => '付款操作',
    'payment_failed'            => '支付失败，请稍后重试或联系商家',
    'instrument_declined'       => '银行卡被拒绝，请更换银行卡或支付方式。',
    'missing_order_id'          => '缺少 PayPal 订单号。',
    'order_mismatch'            => '支付信息与订单不匹配。',
    'already_paid'              => '该订单已支付。',
    'unauthorized'              => '无权支付该订单。',
    'text_hint'                 => '提示',
    'confirm'                   => '确定',
    'mode_sandbox'              => '沙箱',
    'mode_live'                 => '正式',
    'error_missing_credentials' => 'PayPal 收款密钥未填写完整（当前模式：:mode）。请联系商家或平台客服检查 PayPal 支付配置。',
    'error_auth_failed'         => 'PayPal 商户密钥鉴权失败（当前模式：:mode；原因：:reason）。通常是 Client ID / Secret 不正确，或密钥所属环境与沙箱开关不一致，请联系商家核对支付配置。',
    'error_token_failed'        => '连接 PayPal 服务器获取访问令牌失败（当前模式：:mode；原因：:reason）。请稍后重试或联系商家。',
    'capture_not_completed'     => 'PayPal 扣款未完成（当前状态：:status），订单尚未支付。请重试或更换付款方式。',
];
