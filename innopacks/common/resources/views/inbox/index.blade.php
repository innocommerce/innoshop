@extends($layout)

@section('title', __('common_inbox::inbox.page_title'))

@section('content')
<div class="card inbox-page">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center flex-wrap gap-2">
      @foreach (['all' => 'filter_all', 'unread' => 'filter_unread', 'order' => 'filter_order', 'inquiry' => 'filter_inquiry'] as $key => $labelKey)
        <a href="{{ $indexUrl }}{{ $key === 'all' ? '' : '?filter='.$key }}"
           class="btn btn-sm {{ $filter === $key ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __('common_inbox::inbox.'.$labelKey) }}</a>
      @endforeach
    </div>
    <div class="d-flex align-items-center gap-3">
      <span class="text-muted small">{{ __('common_inbox::inbox.unread_count_label') }}: {{ $unreadCount }}</span>
      @if ($unreadCount > 0)
        <form action="{{ $markAllUrl }}" method="post" class="mb-0">
          @csrf
          <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('common_inbox::inbox.mark_all_read') }}</button>
        </form>
      @endif
    </div>
  </div>
  <div class="card-body p-0">
    @if ($notifications->count())
      <div class="list-group list-group-flush">
        @foreach ($notifications as $item)
          @php
            $data = is_array($item->data) ? $item->data : [];
            $isUnread = is_null($item->read_at);
            $eventKey = (string) ($data['event'] ?? '');
            $groupKey = str_starts_with($eventKey, 'order.') ? 'filter_order' : (str_starts_with($eventKey, 'inquiry.') ? 'filter_inquiry' : 'event_group_label');
          @endphp
          <div class="list-group-item d-flex align-items-start gap-3 py-3 {{ $isUnread ? 'inbox-row-unread' : '' }}">
            <div class="pt-1">
              <span class="badge bg-light text-secondary border">{{ __('common_inbox::inbox.'.$groupKey) }}</span>
            </div>
            <div class="flex-grow-1 min-width-0">
              <a href="{{ $openUrls[$item->getKey()] }}" class="text-decoration-none text-dark d-block">
                <div class="{{ $isUnread ? 'fw-bold' : 'fw-semibold' }}">{{ $data['title'] ?? '' }}</div>
              </a>
              @if (! empty($data['summary']))
                <div class="text-muted small mt-1">{{ $data['summary'] }}</div>
              @endif
              <div class="text-muted small mt-2 d-flex align-items-center flex-wrap gap-3">
                <span><i class="bi bi-clock me-1"></i>{{ $item->created_at?->format('Y-m-d H:i') }}（{{ $item->created_at?->diffForHumans() }}）</span>
                @if ($isUnread)
                  <form action="{{ route($portal.'.inbox.read', ['id' => $item->getKey()]) }}" method="post" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">{{ __('common_inbox::inbox.mark_read') }}</button>
                  </form>
                @endif
              </div>
            </div>
          </div>
        @endforeach
      </div>
      <div class="p-3 border-top">
        {{ $notifications->withQueryString()->links('panel::vendor/pagination/bootstrap-4') }}
      </div>
    @else
      <div class="p-5">
        <x-common-no-data />
      </div>
    @endif
  </div>
</div>
@endsection
