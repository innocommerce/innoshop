<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Services\Inbox;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use InnoShop\Common\Models\Customer;
use Throwable;

/**
 * Built-in inbox default rules shipped inside `common` (works in pure CE without
 * `notify` or `supplier` packages). Every rule runs through the 2-argument
 * `fire_hook_filter("inbox.rule.{eventKey}", $rule)` filter so `notify` (or any
 * module) can override or disable it without `common` knowing about `notify`.
 */
class DefaultInboxRules
{
    public const ORDER_UNPAID = 'order.unpaid';

    public const ORDER_PAID = 'order.paid';

    public const ORDER_CANCELLED = 'order.cancelled';

    public const ORDER_REFUNDED = 'order.refunded';

    public const ORDER_SHIPPED = 'order.shipped';

    public const ORDER_COMPLETED = 'order.completed';

    public const INQUIRY_CREATED = 'inquiry.created';

    public const INQUIRY_BUYER_REPLIED = 'inquiry.buyer_replied';

    public const INQUIRY_REPLIED = 'inquiry.replied';

    private const INQUIRY_MESSAGE_CLASS = 'InnoShop\\Supplier\\Models\\InquiryMessage';

    private const SUPPLIER_CLASS = 'InnoShop\\Supplier\\Models\\Supplier';

    /**
     * Event keys that `common` dispatches via `inbox.rule.{key}` filters.
     * `notify` must NOT also direct-send inbox for these (would double-write).
     *
     * @return array<int, string>
     */
    public static function bridgedEventKeys(): array
    {
        return [
            self::ORDER_UNPAID,
            self::ORDER_PAID,
            self::ORDER_CANCELLED,
            self::ORDER_REFUNDED,
            self::ORDER_SHIPPED,
            self::ORDER_COMPLETED,
            self::INQUIRY_CREATED,
            self::INQUIRY_BUYER_REPLIED,
            self::INQUIRY_REPLIED,
        ];
    }

    public static function defaultInboxEnabled(string $eventKey): bool
    {
        return match ($eventKey) {
            self::ORDER_UNPAID,
            self::ORDER_PAID,
            self::ORDER_CANCELLED,
            self::ORDER_REFUNDED,
            self::INQUIRY_CREATED,
            self::INQUIRY_BUYER_REPLIED => true,
            default                     => false,
        };
    }

    /**
     * Default audience keys aligned with the P1 specification.
     *
     * @return array<int, string>
     */
    public static function defaultAudiences(string $eventKey): array
    {
        return match ($eventKey) {
            self::ORDER_UNPAID, self::ORDER_PAID, self::ORDER_CANCELLED, self::ORDER_REFUNDED, self::INQUIRY_BUYER_REPLIED, self::INQUIRY_CREATED => ['owner_supplier', 'panel_admins'],
            self::ORDER_SHIPPED, self::ORDER_COMPLETED, self::INQUIRY_REPLIED                                                                     => ['order_customer'],
            default                                                                                                                               => ['panel_admins'],
        };
    }

    /**
     * Register built-in event/hook/blade listeners once per application container.
     * Safe to call from provider register() before schema exists.
     */
    public static function registerListeners($app): void
    {
        if ($app->bound('common.inbox.default_rules_registered')) {
            return;
        }
        $app->instance('common.inbox.default_rules_registered', true);

        if (function_exists('listen_hook_action')) {
            listen_hook_action('service.state_machine.change_status.after', static function ($data): void {
                app(self::class)->handleOrderStatus($data);
            });

            listen_hook_action('supplier.product.inquiry.submitted', static function ($inquiry): void {
                app(self::class)->handleInquiryCreated($inquiry);
            });
        }

        // String event name: avoids a direct supplier model import in `common`.
        Event::listen('eloquent.created: '.self::INQUIRY_MESSAGE_CLASS, static function ($message): void {
            app(self::class)->handleInquiryMessage($message);
        });
    }

    /**
     * @param  mixed  $data
     */
    public function handleOrderStatus($data): void
    {
        try {
            $order  = is_array($data) ? ($data['order'] ?? null) : data_get($data, 'order');
            $status = (string) (is_array($data) ? ($data['status'] ?? '') : data_get($data, 'status', ''));
            if (! is_object($order) || $status === '') {
                return;
            }

            $map = [
                'unpaid'    => self::ORDER_UNPAID,
                'paid'      => self::ORDER_PAID,
                'cancelled' => self::ORDER_CANCELLED,
                'refunded'  => self::ORDER_REFUNDED,
                'shipped'   => self::ORDER_SHIPPED,
                'completed' => self::ORDER_COMPLETED,
            ];
            if (! isset($map[$status])) {
                return;
            }

            $eventKey = $map[$status];
            $context  = ['event' => $eventKey, 'order' => $order, 'status' => $status];
            $rule     = [
                'enabled'    => self::defaultInboxEnabled($eventKey),
                'recipients' => $this->defaultRecipients($eventKey, $context),
                'payload'    => $this->defaultPayload($eventKey, $context),
            ];

            $this->dispatchRule($eventKey, $rule, $context);
        } catch (Throwable $e) {
            $this->reportFailure('order status inbox rule failed', $e);
        }
    }

    /**
     * @param  mixed  $inquiry
     */
    public function handleInquiryCreated($inquiry): void
    {
        if (! $this->supplierAvailable()) {
            return;
        }

        try {
            if (! is_object($inquiry)) {
                return;
            }
            $eventKey = self::INQUIRY_CREATED;
            $context  = ['event' => $eventKey, 'inquiry' => $inquiry];
            $rule     = [
                'enabled'    => self::defaultInboxEnabled($eventKey),
                'recipients' => $this->defaultRecipients($eventKey, $context),
                'payload'    => $this->defaultPayload($eventKey, $context),
            ];

            $this->dispatchRule($eventKey, $rule, $context);
        } catch (Throwable $e) {
            $this->reportFailure('inquiry created inbox rule failed', $e);
        }
    }

    /**
     * @param  mixed  $message
     */
    public function handleInquiryMessage($message): void
    {
        if (! $this->supplierAvailable()) {
            return;
        }

        try {
            if (! is_object($message)) {
                return;
            }
            $senderType = (string) data_get($message, 'sender_type', '');
            if ($senderType === 'customer') {
                $eventKey = self::INQUIRY_BUYER_REPLIED;
            } elseif (in_array($senderType, ['admin', 'supplier'], true)) {
                $eventKey = self::INQUIRY_REPLIED;
            } else {
                return;
            }

            $inquiry = null;
            try {
                if (method_exists($message, 'inquiry')) {
                    $inquiry = $message->inquiry;
                }
            } catch (Throwable) {
                $inquiry = null;
            }

            $context = ['event' => $eventKey, 'message' => $message, 'inquiry' => $inquiry];
            $rule    = [
                'enabled'    => self::defaultInboxEnabled($eventKey),
                'recipients' => $this->defaultRecipients($eventKey, $context),
                'payload'    => $this->defaultPayload($eventKey, $context),
            ];

            $this->dispatchRule($eventKey, $rule, $context);
        } catch (Throwable $e) {
            $this->reportFailure('inquiry message inbox rule failed', $e);
        }
    }

    /**
     * Build default recipients from `defaultAudiences()` (overridable for testing).
     */
    public function defaultRecipients(string $eventKey, array $context): Collection
    {
        $all = collect();
        foreach (self::defaultAudiences($eventKey) as $audienceKey) {
            $all = $all->concat($this->resolveAudience($audienceKey, $eventKey, $context));
        }

        return $this->uniqueModels($all);
    }

    /**
     * Resolve a built-in audience key (`owner_supplier`, `panel_admins`, `order_customer`).
     */
    public function resolveAudience(string $audienceKey, string $eventKey, array $context): Collection
    {
        return match ($audienceKey) {
            'panel_admins'                       => (new AdminRecipientResolver)->resolvePanelAdmins('panel_admins', $eventKey),
            'owner_supplier'                     => $this->resolveOwnerSupplier($eventKey, $context),
            'order_customer', 'inquiry_customer' => $this->resolveCustomer($context),
            default                              => collect(),
        };
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $context
     */
    public function dispatchRule(string $eventKey, array $rule, array $context): void
    {
        // Context travels INSIDE $rule: fire_hook_filter accepts only 2 arguments.
        $rule['context'] = $context;

        $filtered = function_exists('fire_hook_filter')
            ? fire_hook_filter("inbox.rule.{$eventKey}", $rule)
            : $rule;

        if (! is_array($filtered) || empty($filtered['enabled'])) {
            return;
        }

        $recipients = $filtered['recipients'] ?? [];
        if (! $recipients instanceof Collection) {
            $recipients = is_iterable($recipients) ? collect(is_array($recipients) ? $recipients : iterator_to_array($recipients)) : collect();
        }
        $recipients = $this->uniqueModels($recipients);
        if ($recipients->isEmpty()) {
            return;
        }

        $payload          = is_array($filtered['payload'] ?? null) ? $filtered['payload'] : (is_array($rule['payload'] ?? null) ? $rule['payload'] : []);
        $payload['event'] = $eventKey;

        app(InboxService::class)->send($recipients, $payload);
    }

    /**
     * Whether the supplier package is installed. Overridable seam so tests can
     * simulate a CE installation without `supplier` (P1b / DoD 6).
     */
    protected function supplierAvailable(): bool
    {
        return class_exists(self::SUPPLIER_CLASS);
    }

    private function resolveOwnerSupplier(string $eventKey, array $context): Collection
    {
        if (! $this->supplierAvailable()) {
            return collect();
        }

        // No-logistics orders auto-transition paid -> completed inside the state
        // machine; never notify merchants "awaiting shipment" for those.
        if ($eventKey === self::ORDER_PAID) {
            $shippingMethod = data_get($context, 'order.shipping_method_code');
            if (empty($shippingMethod)) {
                return collect();
            }
        }

        $entity = $context['order'] ?? $context['inquiry'] ?? null;
        if (! is_object($entity) && isset($context['message'])) {
            $entity = data_get($context, 'inquiry');
        }

        try {
            $supplierId = (int) data_get($entity, 'supplier_id');
            if (! $supplierId) {
                $supplierId = (int) data_get($entity, 'product.supplier_id');
            }
            if (! $supplierId) {
                return collect();
            }

            return self::SUPPLIER_CLASS::query()->whereKey($supplierId)->get();
        } catch (Throwable) {
            // `suppliers` table absent or supplier model not booted in minimal env.
            return collect();
        }
    }

    private function resolveCustomer(array $context): Collection
    {
        $customerId = (int) (data_get($context, 'order.customer_id') ?: data_get($context, 'inquiry.customer_id'));
        if (! $customerId) {
            return collect();
        }

        try {
            return Customer::query()->whereKey($customerId)->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultPayload(string $eventKey, array $context): array
    {
        if (str_starts_with($eventKey, 'order.')) {
            return $this->orderPayload($eventKey, $context['order'] ?? null);
        }

        return $this->inquiryPayload($eventKey, $context);
    }

    /**
     * @return array<string, mixed>
     */
    private function orderPayload(string $eventKey, mixed $order): array
    {
        $id     = (int) (is_object($order) ? data_get($order, 'id', 0) : 0);
        $number = (string) (is_object($order) ? data_get($order, 'number', '') : '');
        $total  = trim((string) data_get($order, 'currency_code', '').' '.(string) data_get($order, 'total', ''));

        $titleKeys = [
            self::ORDER_UNPAID    => 'order_unpaid_title',
            self::ORDER_PAID      => 'order_paid_title',
            self::ORDER_CANCELLED => 'order_cancelled_title',
            self::ORDER_REFUNDED  => 'order_refunded_title',
            self::ORDER_SHIPPED   => 'order_shipped_title',
            self::ORDER_COMPLETED => 'order_completed_title',
        ];
        $levels = [
            self::ORDER_UNPAID    => 'info',
            self::ORDER_PAID      => 'warning',
            self::ORDER_CANCELLED => 'danger',
            self::ORDER_REFUNDED  => 'danger',
            self::ORDER_SHIPPED   => 'success',
            self::ORDER_COMPLETED => 'success',
        ];

        return [
            'title'        => self::t($titleKeys[$eventKey] ?? 'event_default', ['number' => $number]),
            'summary'      => self::t('order_summary', ['total' => $total !== '' ? $total : '0']),
            'level'        => $levels[$eventKey] ?? 'info',
            'event'        => $eventKey,
            'biz'          => ['type' => 'order', 'id' => $id, 'number' => $number],
            'route'        => 'orders.show',
            'route_params' => ['order' => $id, 'id' => $id, 'number' => $number],
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function inquiryPayload(string $eventKey, array $context): array
    {
        $inquiry = $context['inquiry'] ?? null;
        $message = $context['message'] ?? null;
        $id      = (int) data_get($inquiry, 'id', 0);

        $name       = trim((string) (data_get($inquiry, 'name') ?: data_get($inquiry, 'email')));
        $rawMessage = data_get($message, 'message');
        if (! is_string($rawMessage) || trim($rawMessage) === '') {
            $rawMessage = (string) data_get($inquiry, 'message', '');
        }
        $excerpt = mb_strimwidth(trim($rawMessage), 0, 120, '...');

        $titleKeys = [
            self::INQUIRY_CREATED       => 'inquiry_created_title',
            self::INQUIRY_BUYER_REPLIED => 'inquiry_buyer_replied_title',
            self::INQUIRY_REPLIED       => 'inquiry_replied_title',
        ];
        $levels = [
            self::INQUIRY_CREATED       => 'success',
            self::INQUIRY_BUYER_REPLIED => 'warning',
            self::INQUIRY_REPLIED       => 'info',
        ];

        $summary = trim($name.' '.$excerpt);
        if ($name !== '' && $excerpt !== '') {
            $summary = self::t('inquiry_summary', ['name' => $name, 'excerpt' => $excerpt]);
        } else {
            $summary = $name !== '' ? $name : $excerpt;
        }

        return [
            'title'        => self::t($titleKeys[$eventKey] ?? 'event_default', ['id' => (string) $id]),
            'summary'      => $summary !== '' ? $summary : self::t('event_default'),
            'level'        => $levels[$eventKey] ?? 'info',
            'event'        => $eventKey,
            'biz'          => ['type' => 'inquiry', 'id' => $id],
            'route'        => 'inquiries.show',
            'route_params' => ['id' => $id],
        ];
    }

    private static function t(string $key, array $replace = []): string
    {
        try {
            $value = trans('common_inbox::inbox.'.$key, $replace);
            if (is_string($value) && $value !== '' && ! str_contains($value, 'common_inbox::')) {
                return $value;
            }
            $fallback = trans('common_inbox::inbox.'.$key, $replace, 'en');

            return is_string($fallback) ? $fallback : $key;
        } catch (Throwable) {
            return $key;
        }
    }

    private function uniqueModels(Collection $models): Collection
    {
        return $models->filter(static fn ($m) => is_object($m) && method_exists($m, 'getKey') && method_exists($m, 'notifications'))
            ->unique(static fn ($m) => (method_exists($m, 'getMorphClass') ? $m->getMorphClass() : get_class($m)).'#'.$m->getKey())
            ->values();
    }

    private function reportFailure(string $message, Throwable $e): void
    {
        try {
            logger()->warning('Inbox '.$message, ['error' => $e->getMessage()]);
        } catch (Throwable) {
            // Never let inbox logging break business flow.
        }
    }
}
