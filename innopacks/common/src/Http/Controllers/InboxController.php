<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Common\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;
use InnoShop\Common\Services\Inbox\InboxService;
use Throwable;

/**
 * Cross-portal inbox endpoints. Ownership is always derived from the current
 * authenticated principal of the portal (Admin for panel, current_supplier()
 * for supplier, Customer for front) — never from a user-supplied id.
 */
class InboxController
{
    public function index(Request $request, InboxService $inbox): View|JsonResponse
    {
        $portal     = $this->portal($request);
        $notifiable = $this->notifiable($portal);
        $filter     = (string) $request->query('filter', '');
        $perPage    = (int) $request->query('per_page', 20);
        $items      = $inbox->paginate($notifiable, max(1, min(50, $perPage)), $filter !== 'all' ? $filter : null);

        if ($portal === 'front') {
            return response()->json([
                'unread_count' => $inbox->unreadCount($notifiable),
                'data'         => $items->getCollection()->map(fn ($n) => $this->formatItem($n, $portal, $inbox))->values(),
                'total'        => $items->total(),
                'last_page'    => $items->lastPage(),
            ]);
        }

        $openUrls = [];
        foreach ($items->items() as $n) {
            $openUrls[$n->getKey()] = $this->openUrl($portal, (string) $n->getKey());
        }

        return view('common::inbox.index', [
            'portal'        => $portal,
            'layout'        => $portal === 'supplier' ? 'supplier::supplier.layouts.app' : 'panel::layouts.app',
            'notifications' => $items,
            'openUrls'      => $openUrls,
            'filter'        => $filter !== '' ? $filter : 'all',
            'unreadCount'   => $inbox->unreadCount($notifiable),
            'indexUrl'      => $this->routeUrl($portal, 'index'),
            'markAllUrl'    => $this->routeUrl($portal, 'read_all'),
            'homeUrl'       => $this->homeUrl($portal),
        ]);
    }

    public function unreadCount(Request $request, InboxService $inbox): JsonResponse
    {
        $notifiable = $this->notifiable($this->portal($request));

        return response()->json(['unread_count' => $inbox->unreadCount($notifiable)]);
    }

    public function latest(Request $request, InboxService $inbox): JsonResponse
    {
        $portal     = $this->portal($request);
        $notifiable = $this->notifiable($portal);

        return response()->json([
            'unread_count' => $inbox->unreadCount($notifiable),
            'items'        => $inbox->latest($notifiable, 15)->map(fn ($n) => $this->formatItem($n, $portal, $inbox))->values(),
        ]);
    }

    public function markRead(Request $request, InboxService $inbox, string $id): JsonResponse|RedirectResponse
    {
        $portal = $this->portal($request);
        $inbox->markRead($this->notifiable($portal), $id);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'unread_count' => $inbox->unreadCount($this->notifiable($portal))]);
        }

        return redirect()->back();
    }

    public function markAllRead(Request $request, InboxService $inbox): JsonResponse|RedirectResponse
    {
        $portal = $this->portal($request);
        $inbox->markAllRead($this->notifiable($portal));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'unread_count' => 0]);
        }

        return redirect()->to($this->routeUrl($portal, 'index'));
    }

    public function open(Request $request, InboxService $inbox, string $id): RedirectResponse
    {
        $portal = $this->portal($request);
        $item   = $inbox->findOwned($this->notifiable($portal), $id);
        if (! $item) {
            abort(404);
        }

        if (is_null($item->read_at)) {
            $item->markAsRead();
        }

        $data = is_array($item->data) ? $item->data : [];
        $url  = $inbox->urlFor($data, $portal);
        if (! $this->isSafeInternalUrl($url, $request)) {
            $url = $this->homeUrl($portal);
        }

        return redirect()->to($url);
    }

    private function portal(Request $request): string
    {
        $name = (string) ($request->route()?->getName() ?? '');
        if (str_starts_with($name, 'panel.inbox.')) {
            return 'panel';
        }
        if (str_starts_with($name, 'supplier.inbox.')) {
            return 'supplier';
        }
        if (str_starts_with($name, 'front.inbox.')) {
            return 'front';
        }

        return 'panel';
    }

    private function notifiable(string $portal): mixed
    {
        if ($portal === 'supplier') {
            $supplier = function_exists('current_supplier') ? current_supplier() : null;
            if (! $supplier) {
                abort(403);
            }

            return $supplier;
        }
        if ($portal === 'front') {
            $customer = auth('customer')->user();
            if (! $customer) {
                abort(401);
            }

            return $customer;
        }

        $admin = auth('admin')->user();
        if (! $admin) {
            abort(401);
        }

        return $admin;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatItem(DatabaseNotification $n, string $portal, InboxService $inbox): array
    {
        $data = is_array($n->data) ? $n->data : [];

        return [
            'id'      => (string) $n->getKey(),
            'title'   => (string) ($data['title'] ?? ''),
            'summary' => (string) ($data['summary'] ?? ''),
            'level'   => (string) ($data['level'] ?? 'info'),
            'event'   => (string) ($data['event'] ?? ''),
            'read'    => ! is_null($n->read_at),
            'time'    => (string) ($n->created_at?->diffForHumans() ?? ''),
            'url'     => $this->openUrl($portal, (string) $n->getKey()),
        ];
    }

    private function openUrl(string $portal, string $id): string
    {
        $name = $portal.'.inbox.open';
        try {
            if (function_exists('panel_route') && $portal === 'panel') {
                return route('panel.inbox.open', ['id' => $id]);
            }

            return route($name, ['id' => $id]);
        } catch (Throwable) {
            return $this->homeUrl($portal);
        }
    }

    private function homeUrl(string $portal): string
    {
        if ($portal === 'supplier' && function_exists('supplier_route')) {
            return supplier_route('dashboard.index');
        }
        if ($portal === 'panel' && function_exists('panel_route')) {
            return panel_route('home.index');
        }

        return url($portal === 'supplier' ? '/supplier' : '/');
    }

    private function routeUrl(string $portal, string $action): string
    {
        try {
            return route($portal.'.inbox.'.$action);
        } catch (Throwable) {
            return $this->homeUrl($portal);
        }
    }

    private function isSafeInternalUrl(string $url, Request $request): bool
    {
        if ($url === '' || str_starts_with($url, '/')) {
            return $url !== '' && ! str_starts_with($url, '//');
        }
        $host   = parse_url($url, PHP_URL_HOST);
        $scheme = (string) parse_url($url, PHP_URL_SCHEME);

        return is_string($host) && $host === $request->getHost() && in_array($scheme, ['http', 'https'], true);
    }
}
