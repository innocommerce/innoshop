<div class="sidebar">
  <div class="accordion accordion-flush" id="sidebar-parent">
    @foreach($menuLinks as $index => $menuLink)
      @if(isset($menuLink['type']) && $menuLink['type'] == 'divider')
        <div class="px-3 mt-4 sidebar-divider">
          <div class="text-secondary small opacity-75 mb-2 menu-text">{{ $menuLink['title'] }}</div>
          <hr class="dropdown-divider mt-0 mb-2">
        </div>
      @else
        <div class="accordion-item" @if(isset($menuLink['has_children']) && $menuLink['has_children']) data-has-children="true" @endif>
          @if(!isset($menuLink['has_children']) || !$menuLink['has_children'])
            @if(($menuLink['url'] ?? ''))
              <a class="accordion-button {{ $menuLink['active'] ? '' : 'collapsed' }}" href="{{ $menuLink['url'] }}">
                <span class="icon"><i class="bi {{ $menuLink['icon'] ?? 'bi-house' }}"></i></span>
                <span class="menu-text">{{ $menuLink['title'] }}</span>
                @if(!empty($menuLink['badge']))
                  <span class="badge bg-danger rounded-pill ms-auto">{{ $menuLink['badge'] }}</span>
                @endif
              </a>
            @endif
          @else
            <h2 class="accordion-header">
              <button
                class="accordion-button {{ $menuLink['active'] ? '' : (system_setting('expand') ? '' : 'collapsed') }}"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#flush-collapseOne-{{ $index }}"
                aria-expanded="{{ $menuLink['active'] ? 'true' : 'false' }}"
                aria-controls="flush-collapseOne-{{ $index }}">
                <span class="icon"><i class="bi {{ $menuLink['icon'] ?? 'bi-house' }}"></i></span>
                <span class="menu-text">{{ $menuLink['title'] }}</span>
                <i class="bi bi-chevron-right submenu-arrow"></i>
              </button>
            </h2>
            <div id="flush-collapseOne-{{ $index }}"
                 class="accordion-collapse collapse {{ $menuLink['active'] ? 'show' : (system_setting('expand') ? 'show' : '') }}"
                 data-bs-parent="#sidebar-parent">
              <div class="accordion-body p-0">
                <ul class="nav flex-column">
                  @foreach($menuLink['children'] as $child)
                    <li class="nav-item">
                      <a href="{{ $child['url'] }}" @if($child['blank'] ?? false) target="_blank" @endif
                      class="nav-link {{ $child['active'] ? 'active' : '' }}">{{ $child['title'] }}</a>
                    </li>
                  @endforeach
                </ul>
              </div>
            </div>
          @endif
        </div>
      @endif
    @endforeach
  </div>
  <div class="sidebar-footer">
    <div class="sidebar-toggle" id="sidebar-toggle" title="{{ __('panel/common.collapse_sidebar') }}">
      <i class="bi bi-chevron-left"></i>
      <span class="menu-text">{{ __('panel/common.collapse') }}</span>
    </div>
  </div>
</div>
