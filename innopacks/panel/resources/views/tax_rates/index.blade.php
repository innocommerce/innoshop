@extends('panel::layouts.app')
@section('body-class', '')

@section('title', __('panel/menu.tax_rates'))

@push('header')
@endpush

@section('page-title-right')
<button type="button" class="btn btn-primary btn-add" onclick="app.create()"><i class="bi bi-plus-square"></i> {{
  __('common/base.create') }}</button>
@endsection

@section('content')
<div class="card h-min-600" id="app">
  @include('panel::setting-group-tabs', ['tabs' => [
      ['title' => __('panel/menu.tax_rates'), 'route' => 'tax_rates.index'],
      ['title' => __('panel/menu.tax_classes'), 'route' => 'tax_classes.index']
  ]])
  <div class="card-body">

    <x-panel-data-data-search
      :action="panel_route('tax_rates.index')"
      :searchFields="$searchFields ?? []"
      :filters="$filterButtons ?? []"
      :enableDateRange="true"
    />

    @if ($tax_rates->count())
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <td>{{ __('common/base.id') }}</td>
            <td>{{ __('panel/menu.regions') }}</td>
            <td>{{ __('panel/tax_classes.taxes') }}</td>
            <td>{{ __('panel/tax_classes.type') }}</td>
            <td>{{ __('panel/tax_classes.tax_rate') }}</td>
            <td>{{ __('common/base.created_at') }}</td>
            <td>{{ __('panel/common.actions') }}</td>
          </tr>
        </thead>
        <tbody>
          @foreach($tax_rates as $item)
          <tr>
            <td>{{ $item->id }}</td>
            <td>{{ $item->region->name ?? '-' }}</td>
            <td>{{ $item->name }}</td>
            <td>{{ $item->type }}</td>
            <td>{{ $item->rate }}</td>
            <td>{{ $item->created_at }}</td>
            <td>
              <div class="d-flex gap-1">
                <el-button size="small" plain type="primary" @click="edit({{ $item->id }})">{{ __('common/base.edit')}}
                </el-button>
                <form ref="deleteForm" action="{{ panel_route('tax_rates.destroy', [$item->id]) }}" method="POST"
                  class="d-inline">
                  @csrf
                  @method('DELETE')
                  <el-button size="small" type="danger" plain @click="open({{$item->id}})">{{
                    __('common/base.delete')}}</el-button>
                </form>
              </div>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    {{ $tax_rates->withQueryString()->links('panel::vendor/pagination/bootstrap-4') }}
    @else
    <x-common-no-data />
    @endif
  </div>

  <el-drawer v-model="drawer" size="500" @close="close">
    <template #header>
      <div class="text-dark fs-4">{{ __('panel/menu.regions') }}</div>
    </template>
    <el-form ref="formRef" label-position="top" :model="form" :rules="rules" label-width="auto" status-icon>
      <el-form-item label="{{ __('panel/tax_classes.taxes') }}" prop="name">
        <el-input size="large" v-model="form.name"></el-input>
      </el-form-item>

      <el-form-item label="{{ __('panel/tax_classes.type') }}" prop="type">
        <select v-model="form.type" class="form-control">
          <option v-for="item in source.types" :value="item . value">@{{ item.label }}</option>
        </select>
      </el-form-item>

      <el-form-item label="{{ __('panel/tax_classes.tax_rate') }}" prop="rate">
        <el-input size="large" v-model="form.rate">
          <template #append v-if="form.type == 'percent'">%</template>
        </el-input>
      </el-form-item>

      <el-form-item label="{{ __('panel/menu.regions') }}" prop="region_id">
        <select v-model="form.region_id" class="form-control">
          <option v-for="item in source.regions" :value="item . id">@{{ item.name }}</option>
        </select>
      </el-form-item>
    </el-form>

    <template #footer>
      <div style="flex: auto">
        <el-button @click="drawer = false">{{ __('common/base.close') }}</el-button>
        <el-button type="primary" @click="submit">{{ __('panel/common.btn_save') }}</el-button>
      </div>
    </template>
  </el-drawer>
</div>
@endsection

@push('footer')
<script>
  const { createApp, ref, reactive, onMounted, getCurrentInstance } = Vue;
  const { ElMessageBox, ElMessage } = ElementPlus;
  const api = @json(panel_route('tax_rates.index'));
  const listApp = createApp({
  setup() {
  const drawer = ref(false)
  const { proxy } = getCurrentInstance();
  const source = reactive({
  regions: @json($regions ?? []),
  types: @json($types ?? []),
  })

  const form = reactive({
  id: 0,
  name: '',
  type: source.types[0]?.value ?? '',
  rate: '',
  region_id: source.regions[0]?.id ?? '',
  })

  const rules = {

  }

  const edit = (id) => {
  drawer.value = true
  axios.get(`${api}/${id}`).then((res) => {
  Object.keys(res).forEach(key => form.hasOwnProperty(key) && (form[key] = res[key]));
  })
  }

  const submit = () => {
  const url = form.id ? `${api}/${form.id}` : api
  const method = form.id ? 'put' : 'post'
  axios[method](url, form).then((res) => {
  drawer.value = false
  inno.msg(res.message)
  window.location.reload()
  })
  }

  const close = () => {
  proxy.$refs.formRef.resetFields()
  }

  const create = () => {
  drawer.value = true
  }
   const deleteForm = ref(null);
  const open = (itemId) => {
  ElMessageBox.confirm(
    '{{ __("common/base.hint_delete") }}',
    '{{ __("common/base.cancel") }}',
    {
      confirmButtonText: '{{ __("common/base.confirm")}}',
      cancelButtonText: '{{ __("common/base.cancel")}}',
      type: 'warning',
    }
    )
  .then(() => {
  const deletUrl = urls.panel_base + '/tax_rates/' + itemId;
  deleteForm.value.action = deletUrl;
  deleteForm.value.submit();
  })
  .catch(() => {

  });
  };

  const exportFuns = {
  drawer,
  form,
  edit,
  rules,
  source,
  close,
  submit,
  create,
  deleteForm,
  open
  }

  window.app = exportFuns
  return exportFuns;
  }
  })

  listApp.use(ElementPlus);
  listApp.mount('#app');

  $(function () {
  $('.btn-add').click(function () {
  app.drawer.value = true
  })
  })
</script>
@endpush
