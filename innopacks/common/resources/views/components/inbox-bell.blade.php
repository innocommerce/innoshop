@php
  /** @var string $portal */
  $portal = ($portal ?? 'panel') === 'supplier' ? 'supplier' : 'panel';
  $inboxService = app(\InnoShop\Common\Services\Inbox\InboxService::class);
  $bellNotifiable = $portal === 'supplier'
      ? (function_exists('current_supplier') ? current_supplier() : null)
      : (function_exists('current_admin') ? current_admin() : auth('admin')->user());
  $bellUnread = $bellNotifiable ? $inboxService->unreadCount($bellNotifiable) : 0;
  $bellItems = $bellNotifiable ? $inboxService->latest($bellNotifiable, 15) : collect();
  $bellRouteName = fn (string $suffix) => $portal.'.inbox.'.$suffix;
@endphp

@if ($bellNotifiable)
<div class="dropdown inbox-bell-wrap position-relative d-flex align-items-center"
     data-inbox-bell
     data-latest-url="{{ route($bellRouteName('latest')) }}"
     data-unread-url="{{ route($bellRouteName('unread_count')) }}"
     data-read-all-url="{{ route($bellRouteName('read_all')) }}"
     data-csrf="{{ csrf_token() }}">
  <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none position-relative inbox-bell-btn"
          data-inbox-toggle aria-label="{{ __('common_inbox::inbox.bell_label') }}" title="{{ __('common_inbox::inbox.bell_label') }}" aria-expanded="false">
    <span class="position-relative d-inline-block inbox-bell-icon">
      <i class="bi bi-bell"></i>
      <span class="badge rounded-pill bg-danger inbox-bell-badge {{ $bellUnread > 0 ? '' : 'd-none' }}" data-inbox-badge>{{ $bellUnread > 99 ? '99+' : $bellUnread }}</span>
    </span>
  </button>

  <div class="dropdown-menu dropdown-menu-end inbox-bell-menu" data-inbox-menu>
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
      <span class="fw-bold small">{{ __('common_inbox::inbox.bell_label') }}</span>
      <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small" data-inbox-read-all>{{ __('common_inbox::inbox.mark_all_read') }}</button>
    </div>
    <ul class="list-unstyled mb-0 inbox-bell-list" data-inbox-list>
      @foreach ($bellItems as $item)
        @php
          $itemData = is_array($item->data) ? $item->data : [];
          $itemUnread = is_null($item->read_at);
        @endphp
        <li>
          <a href="{{ route($bellRouteName('open'), ['id' => $item->getKey()]) }}"
             class="dropdown-item inbox-bell-item d-block text-wrap py-2 {{ $itemUnread ? 'inbox-bell-item--unread' : '' }}">
            <div class="d-flex align-items-start">
              <span class="inbox-bell-dot {{ $itemUnread ? 'is-unread' : '' }} mt-2 me-2 flex-shrink-0"></span>
              <div class="flex-grow-1 min-width-0">
                <div class="small fw-semibold inbox-bell-text-dark text-truncate">{{ $itemData['title'] ?? '' }}</div>
                @if (! empty($itemData['summary']))
                  <div class="text-muted small inbox-bell-summary text-truncate mt-1">{{ $itemData['summary'] }}</div>
                @endif
                <div class="text-muted mt-1 inbox-bell-time">{{ $item->created_at?->diffForHumans() }}</div>
              </div>
            </div>
          </a>
        </li>
      @endforeach
      <li class="px-3 py-4 text-center text-muted small {{ $bellItems->isEmpty() ? '' : 'd-none' }}" data-inbox-empty>
        {{ __('common_inbox::inbox.empty') }}
      </li>
    </ul>
    <div class="border-top text-center py-2">
      <a href="{{ route($bellRouteName('index')) }}" class="btn btn-link btn-sm text-decoration-none">{{ __('common_inbox::inbox.view_all') }}</a>
    </div>
  </div>
</div>
@endif

@once
<script>
  (function () {
    if (window.__inboxBellInitialized) {
      return;
    }
    window.__inboxBellInitialized = true;

    var hoverCloseTimers = new WeakMap();

    function closeBell(wrap) {
      var timer = hoverCloseTimers.get(wrap);
      if (timer) { clearTimeout(timer); hoverCloseTimers.delete(wrap); }
      var menu = wrap.querySelector('[data-inbox-menu]');
      if (menu) menu.classList.remove('show');
      wrap.classList.remove('show');
      wrap.removeAttribute('data-inbox-hover');
      wrap.removeAttribute('data-inbox-pinned');
      var btn = wrap.querySelector('[data-inbox-toggle]');
      if (btn) btn.setAttribute('aria-expanded', 'false');
    }

    function openBell(wrap) {
      closeAllBells(wrap);
      var menu = wrap.querySelector('[data-inbox-menu]');
      var btn = wrap.querySelector('[data-inbox-toggle]');
      if (menu) menu.classList.add('show');
      wrap.classList.add('show');
      if (btn) btn.setAttribute('aria-expanded', 'true');
    }

    function closeAllBells(exceptWrap) {
      document.querySelectorAll('[data-inbox-bell]').forEach(function (wrap) {
        if (wrap === exceptWrap) return;
        closeBell(wrap);
      });
    }

    function bindBellHover(wrap) {
      if (wrap.getAttribute('data-inbox-hover-bound')) return;
      wrap.setAttribute('data-inbox-hover-bound', '1');

      wrap.addEventListener('mouseenter', function () {
        var timer = hoverCloseTimers.get(wrap);
        if (timer) { clearTimeout(timer); hoverCloseTimers.delete(wrap); }
        if (wrap.getAttribute('data-inbox-pinned') !== '1') {
          openBell(wrap);
          wrap.setAttribute('data-inbox-hover', '1');
        }
      });

      wrap.addEventListener('mouseleave', function () {
        if (wrap.getAttribute('data-inbox-pinned') === '1') return;
        var old = hoverCloseTimers.get(wrap);
        if (old) clearTimeout(old);
        // Grace delay bridges diagonal paths from narrow bell to wide menu.
        hoverCloseTimers.set(wrap, setTimeout(function () {
          hoverCloseTimers.delete(wrap);
          if (wrap.matches(':hover')) return;
          closeBell(wrap);
        }, 400));
      });
    }

    function updateBadge(wrap, count) {
      count = parseInt(count, 10) || 0;
      var badge = wrap.querySelector('[data-inbox-badge]');
      if (!badge) return;
      badge.textContent = count > 99 ? '99+' : String(count);
      badge.classList.toggle('d-none', count <= 0);
    }

    function renderItems(wrap, items) {
      var list = wrap.querySelector('[data-inbox-list]');
      var empty = wrap.querySelector('[data-inbox-empty]');
      if (!list) return;
      list.querySelectorAll('li:not([data-inbox-empty])').forEach(function (li) { li.remove(); });
      items.forEach(function (item) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.href = item.url;
        a.className = 'dropdown-item inbox-bell-item d-block text-wrap py-2' + (item.read ? '' : ' inbox-bell-item--unread');

        var row = document.createElement('div');
        row.className = 'd-flex align-items-start';
        var dot = document.createElement('span');
        dot.className = 'inbox-bell-dot' + (item.read ? '' : ' is-unread') + ' mt-2 me-2 flex-shrink-0';
        row.appendChild(dot);

        var body = document.createElement('div');
        body.className = 'flex-grow-1 min-width-0';
        var title = document.createElement('div');
        title.className = 'small fw-semibold inbox-bell-text-dark text-truncate';
        title.textContent = item.title || '';
        body.appendChild(title);

        if (item.summary) {
          var summary = document.createElement('div');
          summary.className = 'text-muted small inbox-bell-summary text-truncate mt-1';
          summary.textContent = item.summary;
          body.appendChild(summary);
        }

        var time = document.createElement('div');
        time.className = 'text-muted mt-1 inbox-bell-time';
        time.textContent = item.time || '';
        body.appendChild(time);

        row.appendChild(body);
        a.appendChild(row);
        li.appendChild(a);
        if (empty) {
          list.insertBefore(li, empty);
        } else {
          list.appendChild(li);
        }
      });
      if (empty) empty.classList.toggle('d-none', items.length > 0);
    }

    document.addEventListener('click', function (e) {
      if (!(e.target instanceof Element)) return;
      var toggle = e.target.closest('[data-inbox-toggle]');
      if (toggle) {
        e.preventDefault();
        e.stopPropagation();
        var wrap = toggle.closest('[data-inbox-bell]');
        if (!wrap) return;
        var menu = wrap.querySelector('[data-inbox-menu]');
        var isOpen = menu && menu.classList.contains('show');
        closeAllBells(wrap);
        if (isOpen && wrap.getAttribute('data-inbox-hover') === '1') {
          // Hover already opened it: pin open on click instead of closing immediately.
          wrap.removeAttribute('data-inbox-hover');
          wrap.setAttribute('data-inbox-pinned', '1');
          if (menu) menu.classList.add('show');
          wrap.classList.add('show');
          toggle.setAttribute('aria-expanded', 'true');
        } else if (menu && !isOpen) {
          openBell(wrap);
          wrap.setAttribute('data-inbox-pinned', '1');
        } else {
          closeBell(wrap);
        }
        return;
      }

      var readAllBtn = e.target.closest('[data-inbox-read-all]');
      if (readAllBtn) {
        e.preventDefault();
        var bellWrap = readAllBtn.closest('[data-inbox-bell]');
        if (!bellWrap) return;
        fetch(bellWrap.getAttribute('data-read-all-url'), {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': bellWrap.getAttribute('data-csrf') || '',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: '{}'
        }).then(function (res) { return res.json(); }).then(function (data) {
          if (data && data.success) {
            document.querySelectorAll('[data-inbox-bell]').forEach(function (w) {
              updateBadge(w, 0);
              w.querySelectorAll('.inbox-bell-dot').forEach(function (d) { d.classList.remove('is-unread'); });
              w.querySelectorAll('.inbox-bell-item--unread').forEach(function (li) { li.classList.remove('inbox-bell-item--unread'); });
            });
          }
        }).catch(function () {});
        return;
      }

      if (!e.target.closest('[data-inbox-menu]')) {
        closeAllBells(null);
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeAllBells(null);
    });

    function pollAll() {
      document.querySelectorAll('[data-inbox-bell]').forEach(function (wrap) {
        var url = wrap.getAttribute('data-latest-url');
        if (!url) return;
        fetch(url, {
          method: 'GET',
          credentials: 'same-origin',
          headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
        }).then(function (res) { return res.ok ? res.json() : null; }).then(function (data) {
          if (!data) return;
          updateBadge(wrap, data.unread_count);
          var menu = wrap.querySelector('[data-inbox-menu]');
          if (Array.isArray(data.items) && !(menu && menu.classList.contains('show'))) {
            renderItems(wrap, data.items);
          }
        }).catch(function () {});
      });
    }

    document.querySelectorAll('[data-inbox-bell]').forEach(bindBellHover);
    setInterval(pollAll, 60000);
  })();
</script>
@endonce
