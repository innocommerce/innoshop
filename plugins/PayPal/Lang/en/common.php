<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'sandbox_client_id'         => 'Sandbox Client ID',
    'sandbox_secret'            => 'Sandbox Secret',
    'live_client_id'            => 'Live Client ID',
    'live_secret'               => 'Live Secret',
    'currency'                  => 'Currency',
    'sandbox_mode'              => 'Sandbox Mode',
    'enabled'                   => 'Enabled',
    'disabled'                  => 'Disabled',
    'sale'                      => 'Sale',
    'authorize'                 => 'Authorize',
    'payment_action'            => 'Payment Action',
    'payment_failed'            => 'Payment failed. Please try again later or contact the merchant.',
    'instrument_declined'       => 'Your card was declined. Please try another card or payment method.',
    'missing_order_id'          => 'Missing PayPal order ID.',
    'order_mismatch'            => 'Payment details do not match this order.',
    'already_paid'              => 'This order has already been paid.',
    'unauthorized'              => 'You are not allowed to pay this order.',
    'text_hint'                 => 'Notice',
    'confirm'                   => 'OK',
    'mode_sandbox'              => 'Sandbox',
    'mode_live'                 => 'Live',
    'error_missing_credentials' => 'PayPal merchant credentials are incomplete (current mode: :mode). Please ask the merchant or platform support to check the PayPal payment settings.',
    'error_auth_failed'         => 'PayPal merchant authentication failed (mode: :mode; reason: :reason). The Client ID / Secret pair is likely invalid or belongs to a different environment than the sandbox toggle. Please ask the merchant to verify their PayPal settings.',
    'error_token_failed'        => 'Failed to reach PayPal to obtain an access token (mode: :mode; reason: :reason). Please try again later or contact the merchant.',
    'capture_not_completed'     => 'PayPal payment capture did not complete (status: :status). Your order has not been paid. Please try again or choose another payment method.',
];
