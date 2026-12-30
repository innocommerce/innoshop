@extends('panel::layouts.app')
@section('body-class', '')

@section('title', __('panel/menu.locales'))

@section('content')
<div class="card h-min-600" id="app">
  <div class="card-body">

    <x-panel-data-data-search
      :action="panel_route('locales.index')"
      :searchFields="$searchFields ?? []"
      :filters="$filterButtons ?? []"
      :enableDateRange="false"
    />

    @if ($locales)
    {{-- 可用语言总数：含已安装与仅提供安装包的语种 --}}
    <div class="mb-2 text-muted small">
      {{ __('panel/common.total_languages', [
        'total'  => count($locales),
        'active' => collect($locales)->where('id', '>', 0)->where('active', 1)->count(),
      ]) }}
    </div>
    @endif

    @if ($locales)
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <td>{{ __('common/base.id') }}</td>
            <td>{{ __('panel/common.logo') }}</td>
            <td>{{ __('common/base.name') }}</td>
            <td>{{ __('panel/currency.code') }}</td>
            <td>{{ __('common/base.position') }}</td>
            <td>{{ __('common/base.status') }}</td>
            <td>{{ __('panel/common.actions') }}</td>
          </tr>
        </thead>
        <tbody>
          @foreach($locales as $item)
          <tr>
            <td>{{ $item['id'] }}</td>
            <td><img src="{{ image_resize($item['image'], 90, 60) }}" class="border" style="width: 30px;"></td>
            <td>{{ $item['name'] }}
              @if($item['code'] === system_setting('front_locale'))
              <span class="badge bg-success">{{ __('common/base.default') }}</span>
              @endif
            </td>
            <td>{{ $item['code'] }}</td>
            <td>{{ $item['position'] }}</td>
            <td>
              @if ($item['id'])
              @include('panel::shared.list_switch', ['value' => $item['active'], 'url' => panel_route('locales.active',
              $item['id'])])
              @endif
            </td>
            <td>
              @if ($item['id'])
              <div class="d-flex gap-1">
                <a href="{{ panel_route('locales.edit', [$item['id']]) }}">
                  <el-button size="small" plain type="primary">{{ __('common/base.edit') }}</el-button>
                </a>
                <el-button size="small" plain type="danger" type="button" @click="open('{{ $item['code'] }}')">
                  {{ __('panel/common.uninstall') }}
                </el-button>
              </div>
              @else
              <button style="min-width: 47.48px; height: 23.99px; line-height: 12px;" type="button"
                class="btn btn-sm btn-outline-primary locale-install" data-code="{{ $item['code'] }}">{{
                __('panel/common.install') }}</button>
              @endif
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @else
    <x-common-no-data />
    @endif
  </div>
</div>
@endsection

@push('footer')
<script>
  $(function () {
      $('.locale-install').click(function () {
        axios.post('{{ panel_name() }}/locales/install', {code: $(this).data('code')}).then(function (res) {
          window.location.reload()
        }).catch(function (err) {
          inno.msg(err.message, {icon: 2})
        })
      });

      $('.locale-unload').click(function () {
        axios.post(`{{ panel_name() }}/locales/${$(this).data('code')}/uninstall`).then(function (res) {
          window.location.reload()
        }).catch(function (err) {
          inno.msg(err.message, {icon: 2})
        })
      });
    });

    const {createApp, ref} = Vue;
    const {ElMessageBox, ElMessage} = ElementPlus;

    const app = createApp({
      setup() {
        const open = (itemId) => {
          ElMessageBox.confirm(
            '{{ __("common/base.hint_unload") }}',
            '{{ __("common/base.cancel") }}',
            {
              confirmButtonText: '{{ __("common/base.confirm")}}',
              cancelButtonText: '{{ __("common/base.cancel")}}',
              type: 'warning',
            }
          ).then(() => {
            axios.post(`{{ panel_name() }}/locales/${itemId}/uninstall`)
              .then(() => {
                setTimeout(() => {
                  window.location.reload();
                }, 1000);
              })
          }).catch(() => {
          });
        };

        return {open};
      }
    });

    app.use(ElementPlus);
    app.mount('#app');
</script>
@endpush
