{{-- Shared top tab bar for merged setting list pages (links to original routes). --}}
@php
    $adminUser = current_admin();
@endphp
<div class="card-header">
  <ul class="nav nav-tabs card-header-tabs" role="tablist">
    @foreach ($tabs as $tab)
      @php
          $permission = str_replace('.', '_', $tab['route']);
          $allowed = true;
          try {
              $allowed = (bool) $adminUser?->can($permission);
          } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist $e) {
              $allowed = false;
          }
          $routePrefix = 'panel.' . explode('.', $tab['route'])[0] . '.';
          $isActive = str_starts_with((string) request()->route()?->getName(), $routePrefix);
      @endphp
      @if ($allowed)
        <li class="nav-item" role="presentation">
          <a class="nav-link {{ $isActive ? 'active' : '' }}" href="{{ panel_route($tab['route']) }}" @if($isActive) aria-current="page" @endif>
            {{ $tab['title'] }}
          </a>
        </li>
      @endif
    @endforeach
  </ul>
</div>
