@php
  $routePrefix      = $routePrefix ?? 'panel';
  $layoutView       = $layoutView  ?? 'panel::layouts.app';
  $showBulkActions  = $showBulkActions ?? true;
  $showCopyAction   = $showCopyAction ?? true;
  // Row action menu ("更多") needs the copy URL before the product id is known.
  $copyUrlTemplate  = $showCopyAction && \Illuminate\Support\Facades\Route::has($routePrefix . '.products.copy')
    ? route($routePrefix . '.products.copy', ['__PRODUCT_ID__'])
    : null;
@endphp
@extends($layoutView)
@section('body-class', 'page-product')
@section('title', __('panel/menu.products'))

@section('page-title-right')
  <a href="{{ route($routePrefix . '.products.create') }}" class="btn btn-primary"><i class="bi bi-plus-square"></i> {{
  __('common/base.create') }}</a>
@endsection

@section('content')
  <div class="card h-min-600" id="app">
    <div class="card-body">

      <x-panel-data-data-search
        :action="route($routePrefix . '.products.index')"
        :searchFields="$searchFields ?? []"
        :filters="$filterButtons ?? []"
        :enableDateRange="true"
      />

      <div class="mb-3 p-3 bg-light rounded border" id="products-toolbar">
        <div class="d-flex d-md-flex flex-column flex-md-row justify-content-md-between align-items-start gap-3">
          @if($showBulkActions)
            @include('panel::products.bulk.actions')
          @endif

          <div class="toolbar-right d-flex flex-column flex-md-row align-items-start align-items-md-center gap-2 gap-md-3">
            <x-panel-data-info :paginator="$products ?? null"/>
            <x-panel-data-sorter :options="$sortOptions ?? []"/>
          </div>
        </div>
      </div>

      @if ($products->count())
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
            <tr>
              @if($showBulkActions)<th><input class="form-check-input" @click="checkAll" type="checkbox" ref="checkAllBox"></th>@endif
              <th>{{ __('common/base.id') }}</th>
              <th class="wp-100">{{ __('common/base.image') }}</th>
              <th>{{ __('common/base.name') }}</th>
              <th>{{ __('panel/product.price') }}</th>
              <th>{{ __('panel/product.quantity') }}</th>
              <th>{{ __('panel/common.created_and_updated') }}</th>
              <th>{{ __('panel/common.active') }}</th>
              @hookinsert('panel.product.list.table.header.after')
              <th>{{ __('panel/common.actions') }}</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($products as $product)
              <tr>
                @if($showBulkActions)<td><input class="form-check-input" type="checkbox" :value="{{ $product->id }}" v-model="checkedIds">
                </td>@endif
                <td>{{ $product->id }}</td>
                <td>
                  <div class="d-flex align-items-center justify-content-center wh-50 border product-thumb">
                    <a href="{{ $product->url }}" target="_blank">
                      <img src="{{ $product->image_url }}" class="img-fluid"
                           alt="{{ $product->fallbackName() }}">
                    </a>
                  </div>
                </td>
                <td>
                  <a href="{{ $product->url }}" class="text-decoration-none" target="_blank" data-bs-toggle="tooltip"
                     title="{{ $product->fallbackName() }}">
                    {{ sub_string($product->fallbackName(),20) }}
                  </a>
                  @if($product->isMultiple())
                    &nbsp;<span class="text-bg-success px-1">M</span>
                  @endif
                </td>
                <td>{{ currency_format($product->masterSku->price ?? 0) }}</td>
                <td>{{ $product->totalQuantity() }}</td>
                <td>
                    <div class="d-flex flex-column">
                        <div class="small">{{ \Carbon\Carbon::parse($product->created_at)->format('Y-m-d') }}</div>
                        <div class="small text-muted">{{ \Carbon\Carbon::parse($product->updated_at)->format('Y-m-d') }}</div>
                    </div>
                </td>
                <td>@include('panel::shared.list_switch', ['value' => $product->active, 'url' => route($routePrefix . '.products.active', $product->id)])</td>
                @hookinsert('panel.product.list.table.row.after', $product)
                <td>
                  <div class="d-flex gap-2">
                    <div>
                      <a href="{{ route($routePrefix . '.products.edit', [$product->id]) }}">
                        <el-button size="small" plain type="primary">{{
                        __('common/base.edit')}}</el-button>
                      </a>
                    </div>
                    <div>
                      <form ref="deleteForm" action="{{ route($routePrefix . '.products.destroy', [$product->id]) }}"
                            method="POST"
                            class="d-inline">
                        @csrf
                        @method('DELETE')
                        <el-button size="small" type="danger" plain @click="open({{$product->id}})">{{
                        __('common/base.delete')}}</el-button>
                      </form>
                    </div>
                    <div>
                      <el-dropdown trigger="click" @command="(command) => onMoreCommand(command, {{ $product->id }})">
                        <el-button size="small" plain type="info">{{
                        __('panel/common.more') }} <i class="bi bi-chevron-down"></i></el-button>
                        <template #dropdown>
                          <el-dropdown-menu>
                            @if($showCopyAction)
                              <el-dropdown-item command="copy">{{ __('common/base.copy') }}</el-dropdown-item>
                            @endif
                            @hookinsert('panel.product.list.table.row.action_items', $product)
                          </el-dropdown-menu>
                        </template>
                      </el-dropdown>
                    </div>
                  </div>
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
        {{ $products->withQueryString()->links('panel::vendor/pagination/bootstrap-4') }}
      @else
        <x-common-no-data/>
      @endif

      {{-- Bulk Actions Modals --}}
      @if($showBulkActions)
        @include('panel::products.bulk.modals')
      @endif

    </div>
  @endsection

@push('footer')

  <script>
    const {createApp, ref, reactive, watch} = Vue;
    const {ElMessageBox, ElMessage, ElLoading} = ElementPlus;

    const app = createApp({
      setup() {
        const deleteForm = ref(null);
        const checkedIds = ref([]);
        const checkAllBox = ref(null);
        const categoryCascaderOptions = ref([]);
        let categoryOptionsLoaded = false;
        let categoryOptionsLoading = null;

        const dialogVisible = ref({
          price: false,
          categories: false,
          quantity: false,
          publish: false,
          unpublish: false,
        });

        const bulkFormData = ref({
          price: {mode: 'reset', value: null},
          categories: [],
          quantity: {mode: 'reset', value: null},
        });

        const loadCategoryOptions = () => {
          if (categoryOptionsLoaded) {
            return Promise.resolve(categoryCascaderOptions.value);
          }
          if (categoryOptionsLoading) {
            return categoryOptionsLoading;
          }

          categoryOptionsLoading = axios.get("{{ route($routePrefix . '.products.category_options') }}")
            .then((response) => {
              const options = Array.isArray(response) ? response : (response?.data ?? []);
              categoryCascaderOptions.value = options;
              categoryOptionsLoaded = true;
              return options;
            })
            .catch((error) => {
              ElMessage({
                type: 'error',
                message: error.response?.data?.message || error.message || '{{ __("common/base.error") }}',
              });
              return [];
            })
            .finally(() => {
              categoryOptionsLoading = null;
            });

          return categoryOptionsLoading;
        };

        const open = (index) => {
          ElMessageBox.confirm(
            '{{ __("common/base.hint_delete") }}',
            '{{ __("common/base.cancel") }}',
            {
              confirmButtonText: '{{ __("common/base.confirm")}}',
              cancelButtonText: '{{ __("common/base.cancel")}}',
              type: 'warning',
            }
          ).then(() => {
            deleteForm.value.action = '{{ url('/') }}/' + '{{ $routePrefix }}' + '/products/' + index;
            deleteForm.value.submit();
          }).catch(() => {
          });
        };

        const deleteAll = () => {
          if (checkedIds.value.length === 0) {
            ElMessage({
              type: 'warning',
              message: '{{ __("panel/common.select_items") }}',
            });
            return;
          }

          ElMessageBox.confirm(
            `{{ __("panel/product.bulk_delete_confirm") }}（${checkedIds.value.length} {{ __("panel/product.items") }}）`,
            '{{ __("common/base.hint_delete") }}',
            {
              confirmButtonText: '{{ __("common/base.confirm")}}',
              cancelButtonText: '{{ __("common/base.cancel")}}',
              type: 'warning',
              dangerouslyUseHTMLString: true,
            }
          ).then(() => {
            const loading = ElLoading.service({
              lock: true,
              text: '{{ __("panel/product.deleting") }}',
              background: 'rgba(0, 0, 0, 0.7)'
            });

            axios.delete("{{ $showBulkActions ? route($routePrefix . '.products.destroy.batch') : '' }}", {
              data: {
                ids: checkedIds.value
              }
            }).then(response => {
              ElMessage({
                type: 'success',
                message: response.message,
              });
              setTimeout(() => {
                window.location.reload();
              }, 1000);
            }).catch(error => {
              let errorMessage = '{{ __("common/base.error") }}';
              
              // Standard axios error handling
              if (error.response?.data?.message) {
                errorMessage = error.response.data.message;
              } else if (error.message) {
                errorMessage = error.message;
              }
              
              ElMessage({
                type: 'error',
                message: errorMessage,
                duration: 5000
              });
            }).finally(() => {
              loading.close();
            });
          }).catch(() => {
            // User cancelled deletion
          });
        };

        // The "更多" menu only knows the actions the panel ships itself.
        // Everything a pack adds through the row.action_items hook is
        // dispatched as a DOM event, so the panel stays unaware of it.
        const onMoreCommand = (command, id) => {
          if (command === 'copy') {
            window.location.href = @json($copyUrlTemplate).replace('__PRODUCT_ID__', id);
            return;
          }

          document.dispatchEvent(new CustomEvent('panel:product-row-action', {
            detail: {command: command, id: id},
          }));
        };

        // Debounce function
        const debounce = (func, wait) => {
          let timeout;
          return function executedFunction(...args) {
            const later = () => {
              clearTimeout(timeout);
              func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
          };
        };

        const bulkAction = debounce((action) => {
          if (checkedIds.value.length === 0) {
            ElMessage({
              type: 'warning',
              message: '{{ __("panel/common.select_items") }}',
            });
            return;
          }

          if (!dialogVisible.value.hasOwnProperty(action)) {
            console.log('Action not implemented:', action);
            return;
          }

          if (action === 'categories') {
            const loading = ElLoading.service({
              lock: true,
              text: '{{ __("panel/product.processing") }}',
              background: 'rgba(0, 0, 0, 0.7)'
            });
            loadCategoryOptions().finally(() => {
              loading.close();
              dialogVisible.value.categories = true;
            });
            return;
          }

          dialogVisible.value[action] = true;
        }, 300);

        const submitBulkUpdate = (action) => {
          // Basic validation
          if (checkedIds.value.length === 0) {
            ElMessage({
              type: 'warning',
              message: '{{ __("panel/common.select_items") }}',
            });
            return;
          }

          // Validate operations with numeric input
          if (['price', 'quantity'].includes(action)) {
            const formData = bulkFormData.value[action];
            if (!formData.value || formData.value <= 0) {
              ElMessage({
                type: 'warning',
                message: '{{ __("panel/product.enter_valid_value") }}',
              });
              return;
            }
          }

          const payload = {
            action: action,
            ids: checkedIds.value,
            data: bulkFormData.value[action] || {}
          };

          // Show loading state
          const loading = ElLoading.service({
            lock: true,
            text: '{{ __("panel/product.processing") }}',
            background: 'rgba(0, 0, 0, 0.7)'
          });

          axios.post("{{ $showBulkActions ? route($routePrefix . '.products.bulk.update') : '' }}", payload).then(response => {
              if (response && response.success) {
                ElMessage({
                  type: 'success', 
                  message: response.message
                });
                dialogVisible.value[action] = false;
                
                // Reset form data
                if (bulkFormData.value[action] && typeof bulkFormData.value[action] === 'object') {
                  if (bulkFormData.value[action].mode) {
                    bulkFormData.value[action].mode = 'reset';
                  }
                  if (bulkFormData.value[action].value) {
                    bulkFormData.value[action].value = null;
                  }
                }
                setTimeout(() => {
                  window.location.reload();
                }, 1000);
              } else {
                throw new Error(response?.message || '响应格式错误');
              }
            }).catch(error => {
              let errorMessage = '{{ __("common/base.error") }}';
              
              // Standard axios error handling
              if (error.response?.data?.message) {
                errorMessage = error.response.data.message;
              } else if (error.message) {
                errorMessage = error.message;
              }
              
              ElMessage({
                type: 'error',
                message: errorMessage,
                duration: 5000
              });
            })
            .finally(() => {
              loading.close();
            });
        };

        const bulkAIGenerate = () => {
          if (checkedIds.value.length === 0) {
            ElMessage({ type: 'warning', message: '{{ __("panel/common.select_items") }}' });
            return;
          }
          ElMessageBox.confirm(
            '{{ __("panel/product.bulk_ai_generate") }} · ' + checkedIds.value.length,
            '{{ __("panel/product.bulk_ai_generate") }}',
            { confirmButtonText: '{{ __("common/base.confirm") }}', cancelButtonText: '{{ __("common/base.cancel") }}', type: 'warning' }
          ).then(() => {
            const loading = ElLoading.service({ lock: true, text: '{{ __("panel/product.processing") }}', background: 'rgba(0, 0, 0, 0.7)' });
            axios.post("{{ $showBulkActions ? route($routePrefix . '.products.bulk.ai_generate') : '' }}", { ids: checkedIds.value })
              .then(response => {
                ElMessage({ type: 'success', message: response?.data?.message || response?.message || 'OK' });
              })
              .catch(error => {
                ElMessage({ type: 'error', message: error.response?.data?.message || error.message || 'Error' });
              })
              .finally(() => loading.close());
          }).catch(() => {});
        };

        const checkAll = () => {
          if (checkAllBox.value.checked) {
            checkedIds.value = Array.from(document.querySelectorAll('input[type="checkbox"][value]')).map(el => parseInt(el.value));
          } else {
            checkedIds.value = [];
          }
        };

        watch(checkedIds, (newVal) => {
          const allCheckboxes = document.querySelectorAll('input[type="checkbox"][value]');
          if (!allCheckboxes.length) return;

          if (newVal.length === allCheckboxes.length) {
            checkAllBox.value.checked = true;
            checkAllBox.value.indeterminate = false;
          } else if (newVal.length > 0) {
            checkAllBox.value.indeterminate = true;
            checkAllBox.value.checked = false;
          } else {
            checkAllBox.value.indeterminate = false;
            checkAllBox.value.checked = false;
          }
        });

        return {
          open,
          deleteForm,
          checkAll,
          checkedIds,
          checkAllBox,
          deleteAll,
          bulkAction,
          dialogVisible,
          bulkFormData,
          submitBulkUpdate,
          bulkAIGenerate,
          categoryCascaderOptions,
          onMoreCommand,
        };
      }
    });
    app.use(ElementPlus);
    app.mount('#app');
    
    @hookinsert('panel.product.list.row_actions.script.after')

    // Initialize Bootstrap tooltips
    document.addEventListener('DOMContentLoaded', function() {
      const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
      tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
      });
    });
  </script>

@endpush
