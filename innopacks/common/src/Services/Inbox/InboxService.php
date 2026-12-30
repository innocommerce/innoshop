<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Services\Inbox;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use InnoShop\Common\Notifications\InboxNotification;
use RuntimeException;
use Throwable;

/**
 * Cross-portal recipient inbox backed by Laravel's database notification channel.
 *
 * Every query filters on `type = InboxNotification::class` because the shared
 * notifications table also stores unrelated notifications (registration, order
 * emails, password resets) that must never appear in or be marked read by inbox.
 */
class InboxService
{
    /**
     * Deliver an inbox notification to one or many notifiables.
     * Writes synchronously after commit (immediately when no transaction is open).
     *
     * @param  iterable<int, mixed>|Model  $notifiables
     * @param  array<string, mixed>  $payload
     */
    public function send(iterable|Model $notifiables, array $payload): void
    {
        $recipients = $this->uniqueNotifiables($notifiables);
        if ($recipients->isEmpty()) {
            return;
        }

        $notification = new InboxNotification($payload);
        $runner       = static function () use ($recipients, $notification): void {
            Notification::send($recipients, $notification);
        };

        try {
            DB::connection()->afterCommit($runner);
        } catch (RuntimeException) {
            // Minimal unit-test connections without a transactions manager.
            $runner();
        }
    }

    public function unreadCount($notifiable): int
    {
        return $this->baseQuery($notifiable)->whereNull('read_at')->count();
    }

    /**
     * @return Collection<int, DatabaseNotification>
     */
    public function latest($notifiable, int $limit = 15): Collection
    {
        return $this->baseQuery($notifiable)->latest('created_at')->limit(max(1, $limit))->get();
    }

    /**
     * @param  string|null  $filter  'unread', event group ('order', 'inquiry') or an exact event key
     */
    public function paginate($notifiable, int $perPage = 20, ?string $filter = null): LengthAwarePaginator
    {
        $query  = $this->baseQuery($notifiable)->latest('created_at');
        $filter = is_string($filter) ? trim($filter) : '';
        if ($filter === 'unread') {
            $query->whereNull('read_at');
        } elseif (in_array($filter, ['order', 'inquiry'], true)) {
            $query->where('data->event', 'like', $filter.'.%');
        } elseif ($filter !== '' && str_contains($filter, '.')) {
            $query->where('data->event', $filter);
        }

        return $query->paginate(max(1, $perPage));
    }

    public function markRead($notifiable, string $id): void
    {
        $item = $this->baseQuery($notifiable)->whereKey($id)->first();
        if ($item && is_null($item->read_at)) {
            $item->markAsRead();
        }
    }

    public function markAllRead($notifiable): void
    {
        $this->baseQuery($notifiable)->whereNull('read_at')->update(['read_at' => now()]);
    }

    /**
     * Fetch one inbox notification only when owned by $notifiable.
     */
    public function findOwned($notifiable, string $id): ?DatabaseNotification
    {
        return $this->baseQuery($notifiable)->whereKey($id)->first();
    }

    /**
     * Resolve a stored logical route into a concrete URL for the given portal.
     *
     * @param  array<string, mixed>  $data
     */
    public function urlFor(array $data, string $portal): string
    {
        $portal = $portal === 'account' ? 'front' : $portal;
        if (! in_array($portal, ['panel', 'supplier', 'front'], true)) {
            $portal = 'panel';
        }

        try {
            $route   = (string) ($data['route'] ?? '');
            $params  = is_array($data['route_params'] ?? null) ? $data['route_params'] : [];
            $biz     = is_array($data['biz'] ?? null) ? $data['biz'] : [];
            $bizId   = (int) ($biz['id'] ?? 0);
            $bizType = (string) ($biz['type'] ?? '');
            if ($route === '') {
                if ($bizType === 'order') {
                    $route = 'orders.show';
                } elseif ($bizType === 'inquiry') {
                    $route = 'inquiries.show';
                }
            }

            if ($portal === 'panel') {
                return $this->resolvePortalRoute('panel', $route, $params, $bizId);
            }
            if ($portal === 'supplier') {
                return $this->resolvePortalRoute('supplier', $route, $params, $bizId);
            }

            return $this->resolveFrontRoute($route, $params, $biz);
        } catch (Throwable) {
            return $portal === 'supplier' ? url('supplier') : ($portal === 'panel' ? url(panel_name()) : url('/'));
        }
    }

    /**
     * @return Relation
     */
    private function baseQuery($notifiable)
    {
        return $notifiable->notifications()->where('type', InboxNotification::class);
    }

    /**
     * @param  iterable<int, mixed>|Model  $notifiables
     * @return Collection<int, Model>
     */
    private function uniqueNotifiables(iterable|Model $notifiables): Collection
    {
        $items  = $notifiables instanceof Model ? [$notifiables] : $notifiables;
        $unique = [];
        foreach ($items as $item) {
            if (! $item instanceof Model || ! $item->exists) {
                continue;
            }
            $traits = class_uses_recursive($item);
            if (! in_array(Notifiable::class, $traits, true) && ! method_exists($item, 'notifications')) {
                continue;
            }
            $key          = $item->getMorphClass().'#'.$item->getKey();
            $unique[$key] = $item;
        }

        return collect(array_values($unique));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function resolvePortalRoute(string $portal, string $route, array $params, int $bizId): string
    {
        $objectId          = $params['id'] ?? $params['order'] ?? $params['inquiry'] ?? ($bizId ?: null);
        $candidates        = [];
        $categoryFallbacks = [];

        $cleanParams = $params;
        if ($portal === 'panel') {
            if ($route === 'orders.show') {
                $candidates[] = ['panel.orders.show', ['order' => $params['order'] ?? $objectId]];
            } elseif ($route === 'inquiries.show') {
                $candidates[] = ['panel.inquiries.show', ['id' => $params['id'] ?? $objectId]];
            }
            $candidates[] = [$this->normalizeNamedRoute('panel', $route), $cleanParams];

            if ($route === 'inquiries.show') {
                $categoryFallbacks[] = ['panel.inquiries.index', []];
            } else {
                $categoryFallbacks[] = ['panel.orders.index', []];
            }
            $categoryFallbacks[] = ['panel.dashboard.index', []];
        } else {
            if ($route === 'orders.show') {
                $candidates[] = ['supplier.orders.show', ['order' => $params['order'] ?? $objectId]];
            } elseif ($route === 'inquiries.show') {
                $candidates[] = ['supplier.inquiries.show', ['id' => $params['id'] ?? $objectId]];
            }
            $candidates[] = [$this->normalizeNamedRoute('supplier', $route), $cleanParams];

            if ($route === 'inquiries.show') {
                $categoryFallbacks[] = ['supplier.inquiries.index', []];
            } else {
                $categoryFallbacks[] = ['supplier.orders.index', []];
            }
            $categoryFallbacks[] = ['supplier.dashboard.index', []];
        }

        foreach (array_merge($candidates, $categoryFallbacks) as [$name, $routeParams]) {
            if ($name === '' || ! Route::has($name)) {
                continue;
            }
            try {
                return route($name, array_filter($routeParams, static fn ($v) => $v !== null), true);
            } catch (Throwable) {
                continue;
            }
        }

        return $portal === 'supplier' ? url('supplier') : url(panel_name());
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $biz
     */
    private function resolveFrontRoute(string $route, array $params, array $biz): string
    {
        $frontCandidates = [];
        $number          = (string) ($params['number'] ?? $biz['number'] ?? '');
        if ($route === 'orders.show' || $route === 'orders.number_show') {
            if ($number !== '') {
                $frontCandidates[] = ['account.orders.number_show', ['number' => $number]];
            }
            $frontCandidates[] = ['account.orders.index', []];
        } elseif ($route === 'inquiries.show') {
            $id = $params['id'] ?? $params['inquiry'] ?? ($biz['id'] ?? null);
            if ($id) {
                $frontCandidates[] = ['account.my_inquiries.show', ['id' => $id]];
            }
            $frontCandidates[] = ['account.my_inquiries.index', []];
            $frontCandidates[] = ['account.orders.index', []];
        }

        foreach ($frontCandidates as [$shortName, $routeParams]) {
            $url = $this->tryFrontNamedRoute($shortName, $routeParams);
            if ($url !== null) {
                return $url;
            }
        }

        foreach (['account.my_inquiries.index', 'account.orders.index', 'home.index'] as $shortName) {
            $url = $this->tryFrontNamedRoute($shortName, []);
            if ($url !== null) {
                return $url;
            }
        }

        return url('/');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function tryFrontNamedRoute(string $shortName, array $params): ?string
    {
        $names = [];
        try {
            $localeCode = front_locale_code();
            if (is_string($localeCode) && $localeCode !== '' && ! hide_url_locale()) {
                $names[] = $localeCode.'.front.'.$shortName;
            }
        } catch (Throwable) {
            // Locales table unavailable: try unprefixed route below.
        }
        $names[] = 'front.'.$shortName;

        foreach ($names as $name) {
            if (! Route::has($name)) {
                continue;
            }
            try {
                return route($name, $params, true);
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    private function normalizeNamedRoute(string $portal, string $route): string
    {
        if ($route === '') {
            return '';
        }
        if (str_starts_with($route, $portal.'.')) {
            return $route;
        }

        return $portal.'.'.ltrim($route, '.');
    }
}
