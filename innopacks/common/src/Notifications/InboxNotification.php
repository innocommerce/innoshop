<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Unified cross-portal inbox notification stored in the notifications table.
 *
 * DatabaseChannel prefers toDatabase() over toArray(); both return only the
 * clean, flat scalar payload below (never model instances or sensitive fields).
 */
class InboxNotification extends Notification
{
    public function __construct(private readonly array $payload = []) {}

    /**
     * @param  mixed  $notifiable
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ['database'];
    }

    /**
     * @param  mixed  $notifiable
     * @return array<string, mixed>
     */
    public function toDatabase($notifiable): array
    {
        return self::normalizePayload($this->payload);
    }

    /**
     * @param  mixed  $notifiable
     * @return array<string, mixed>
     */
    public function toArray($notifiable): array
    {
        return $this->toDatabase($notifiable);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function normalizePayload(array $payload): array
    {
        $level = (string) ($payload['level'] ?? 'info');
        if (! in_array($level, ['info', 'success', 'warning', 'danger'], true)) {
            $level = 'info';
        }

        return [
            'title'        => mb_substr(trim(strip_tags((string) ($payload['title'] ?? ''))), 0, 255),
            'summary'      => mb_substr(trim(strip_tags((string) ($payload['summary'] ?? ''))), 0, 1000),
            'level'        => $level,
            'event'        => mb_substr((string) ($payload['event'] ?? 'custom'), 0, 100),
            'biz'          => self::scalarMap($payload['biz'] ?? []),
            'route'        => mb_substr((string) ($payload['route'] ?? ''), 0, 100),
            'route_params' => self::scalarMap($payload['route_params'] ?? []),
        ];
    }

    /**
     * @param  mixed  $value
     * @return array<string, mixed>
     */
    private static function scalarMap(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $clean = [];
        foreach ($value as $key => $item) {
            if (is_string($key) && (is_scalar($item) || $item === null)) {
                $clean[$key] = is_string($item) ? mb_substr($item, 0, 255) : $item;
            }
        }

        return $clean;
    }
}
