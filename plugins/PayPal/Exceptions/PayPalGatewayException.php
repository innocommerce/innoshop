<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace Plugin\PayPal\Exceptions;

use RuntimeException;
use Throwable;

/**
 * PayPal 网关初始化/鉴权失败异常：message 已本地化且包含可展示的具体原因，
 * reasonCode 供前端与日志排查归类（不含任何密钥内容）。
 */
class PayPalGatewayException extends RuntimeException
{
    public function __construct(
        public readonly string $reasonCode,
        string $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function missingCredentials(bool $sandbox): self
    {
        return new self('missing_credentials', trans('PayPal::common.error_missing_credentials', [
            'mode' => self::modeLabel($sandbox),
        ]));
    }

    public static function authFailed(bool $sandbox, string $errorCode, string $detail = ''): self
    {
        $reason = trim($errorCode.($detail !== '' ? ' - '.$detail : ''));

        return new self($errorCode !== '' ? $errorCode : 'auth_failed', trans('PayPal::common.error_auth_failed', [
            'mode'   => self::modeLabel($sandbox),
            'reason' => $reason !== '' ? $reason : 'invalid_client',
        ]));
    }

    public static function tokenRequestFailed(bool $sandbox, string $detail, ?Throwable $previous = null): self
    {
        return new self('oauth_request_failed', trans('PayPal::common.error_token_failed', [
            'mode'   => self::modeLabel($sandbox),
            'reason' => mb_substr($detail, 0, 200),
        ]), $previous);
    }

    public static function modeLabel(bool $sandbox): string
    {
        return $sandbox ? trans('PayPal::common.mode_sandbox') : trans('PayPal::common.mode_live');
    }
}
