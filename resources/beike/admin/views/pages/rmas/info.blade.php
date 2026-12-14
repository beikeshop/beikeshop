@extends('admin::layouts.master')

@section('title', __('admin/rma.index'))

@section('page-title-back', admin_route('rmas.index', http_build_query(request()->query())))

@section('content')
  @hook('admin.rmas.info.content.before')
  <div class="card mb-4">
    <div class="card-header"><h6 class="card-title">{{ __('admin/rma.rma_details') }}</h6></div>
    <div class="card-body">
      <div class="row">
        <div class="col-lg-4 col-12 order-top-info">
          <table class="table table-borderless">
            <tbody>
              @hook('admin.rmas.info.top.table.before')
              <tr>
                <td>ID：</td>
                <td>{{ $rma['id'] }}</td>
              </tr>
              <tr>
                  <td>{{ __('admin/rma.customers_name') }}：</td>
                  <td>{{ $rma['name'] }}</td>
              </tr>
              <tr>
                  <td>{{ __('common.phone') }}：</td>
                  <td>{{ $rma['telephone'] }}</td>
              </tr>
              <tr>
                  <td>{{ __('admin/rma.service_type') }}：</td>
                  <td>{{  $rma['type_text'] }}</td>
              </tr>
              <tr>
                  <td>{{ __('admin/rma.order_number') }}：</td>
                  <td><a href="{{ admin_route('orders.show', ['order' => $rma['order_id']]) }}">{{ $rma['order_number'] }}</a></td>
              </tr>
              <tr>
                <td>{{ __('shop/account/rma.express_company') }}：</td>
                <td>{{ $rma['express_com_format'] }}</td>
              </tr>
              <tr>
                <td>{{ __('shop/account/rma.express_number') }}：</td>
                <td>{{ $rma['express_no_format'] }}</td>
              </tr>
              @hook('admin.rmas.info.top.table.after')
            </tbody>
          </table>
        </div>
        <div class="col-lg-4 col-12 order-top-info">
          <table class="table table-borderless">
            <tbody>
              <tr>
                <td>{{ __('admin/builder.modules_product') }}：</td>
                <td>{{ $rma['product_name'] }}</td>
              </tr>
              <tr>
                <td>{{ __('product.sku') }}：</td>
                <td>{{ $rma['sku'] }}</td>
              </tr>
              <tr>
                <td>{{ __('admin/rma.quantity') }}：</td>
                <td>{{ $rma['quantity'] }}</td>
              </tr>
              <tr>
                <td>{{ __('admin/rma.reasons_return') }}：</td>
                <td>{{ $rma['reason'] }}</td>
              </tr>
              <tr>
                <td>{{ __('admin/rma.sale_price') }}：</td>
                <td>{{ $rma['price'] }}</td>
              </tr>
              <tr>
                <td>{{ __('common.image') }}：</td>
                @if ($rma['images'] && count($rma['images']) > 0)
                  <td class="d-flex align-items-center flex-wrap">
                    @foreach ($rma['images'] as $image)
                      <a class="img-item wh-60 me-2 mb-2 border rounded position-relative d-flex align-items-center justify-content-center" target="_blank" href="{{ image_origin($image) }}" data-toggle="tooltip" title="{{ __('common.quick_view') }}"><img src="{{ image_resize($image, 200, 200) }}" class="img-fluid"></a>
                    @endforeach
                  </td>
                @else
                  <td>{{ __('admin/builder.text_no') }}</td>
                @endif
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header"><h6 class="card-title">{{ __('common.status') }}</h6></div>
    <div class="card-body" id="app">
      <el-form ref="form" :model="form" :rules="rules" label-width="140px">
        @hook('admin.rmas.info.status.form.before')
        <el-form-item label="{{ __('admin/rma.current_state') }}">
          {{ $rma['status'] }}
        </el-form-item>
        <el-form-item label="{{ __('admin/rma.modify_status') }}" prop="status">
          <el-select size="small" v-model="form.status" placeholder="{{ __('common.please_choose') }}">
            <el-option
              v-for="item in statuses"
              :key="item.value"
              :label="item.label"
              :value="item.value">
            </el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="{{ __('admin/rma.remarks') }}">
          <textarea class="form-control w-max-500" v-model="form.comment"></textarea>
        </el-form-item>
        <el-form-item label="{{ __('admin/rma.notify') }}">
          <el-checkbox :true-label="1" :false-label="0" v-model="form.notify"></el-checkbox>
        </el-form-item>
        @hook('admin.rmas.info.status.form.after')
        <el-form-item>
          <el-button type="primary" @click="submitForm('form')">{{ __('admin/rma.update_status') }}</el-button>
        </el-form-item>
      </el-form>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header"><h6 class="card-title">{{ __('admin/rma.operation_history') }}</h6></div>
    <div class="card-body">
      <div class="table-push">
        <table class="table ">
          <thead class="">
            <tr>
              <th>{{ __('order.history_status') }}</th>
              <th width="60%">{{ __('order.history_comment') }}</th>
              @hook('admin.rmas.info.history.table.headers')
              <th>{{ __('order.history_created_at') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($histories as $history)
              <tr>
                <td>{{ $history['status'] }}</td>
                <td>{{ $history['comment'] }}</td>
                @hook('admin.rmas.info.history.table.body', $history)
                <td>{{ $history['created_at'] }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
  @hook('admin.rmas.info.content.after')
@endsection

@push('footer')
  <script>
    @hook('admin.rmas.info.script.before')

    var app = new Vue({
      el: '#app',

      data: {
        statuses: [],
        rma: @json($rma ?? []),
        form: {
          status: "",
          notify: 1,
          comment: '',
        },

        rules: {
          status: [{required: true, message: '{{ __('common.error_required', ['name' => __('common.status')] ) }}', trigger: 'blur'}, ],
        },

        @hook('admin.rmas.info.vue.data')
      },

      beforeMount() {
        let statuses = @json($statuses ?? []);
        this.statuses = Object.keys(statuses).map(key => {
          return {
            value: key,
            label: statuses[key]
          }
        });

        @hook('admin.rmas.info.vue.beforeMount')
      },

      methods: {
        submitForm(form) {
          this.$refs[form].validate((valid) => {
            if (!valid) {
              layer.msg('{{ __('common.error_form') }}',()=>{});
              return;
            }

            $http.post(`rmas/history/${this.rma.id}`,this.form).then((res) => {
              layer.msg(res.message, {time: 1000}, ()=> {
                window.location.reload();
              });
            })
          });
        },

        @hook('admin.rmas.info.vue.methods')
      },

      @hook('admin.rmas.info.vue.options')
    });

    @hook('admin.rmas.info.script.after')
  </script>
@endpush
