@extends('admin::layouts.master')

@section('title', $type != 'trashed' ? __('admin/common.product') : __('admin/common.products_trashed'))

@section('body-class', 'page-product-list')

@section('content')
  @if ($errors->has('error'))
    <x-admin-alert type="danger" msg="{{ $errors->first('error') }}" class="mt-4"/>
  @endif

  @if (session()->has('success'))
    <x-admin-alert type="success" msg="{{ session('success') }}" class="mt-4"/>
  @endif

  <div id="product-app" v-cloak>
    <div class="card h-min-600">
      <div class="card-body">
        <div class="bg-light rounded-3 p-4">
          <div class="row">
            <div class="col-xxl-20 col-xl-3 col-lg-4 col-md-4 d-flex align-items-center mb-3">
              <label class="filter-title">{{ __('product.name') }}</label>
              <input @keyup.enter="search" type="text" v-model="filter.name" class="form-control"
                     placeholder="{{ __('product.name') }}">
            </div>
            <div class="col-xxl-20 col-xl-3 col-lg-4 col-md-4 d-flex align-items-center mb-3">
              <label class="filter-title">{{ __('product.sku') }}</label>
              <input @keyup.enter="search" type="text" v-model="filter.sku" class="form-control"
                     placeholder="{{ __('product.sku') }}">
            </div>

            <div class="col-xxl-20 col-xl-3 col-lg-4 col-md-4 d-flex align-items-center mb-3">
              <label class="filter-title">{{ __('product.model') }}</label>
              <input @keyup.enter="search" type="text" v-model="filter.model" class="form-control"
                     placeholder="{{ __('product.model') }}">
            </div>

            <div class="col-xxl-20 col-xl-3 col-lg-4 col-md-4 d-flex align-items-center mb-3">
              <label class="filter-title">{{ __('product.category') }}</label>
              <select v-model="filter.category_id" class="form-select">
                <option value="">{{ __('common.all') }}</option>
                @foreach ($categories as $_category)
                  <option :value="{{ $_category->id }}">{{ $_category->name }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-xxl-20 col-xl-3 col-lg-4 col-md-4 d-flex align-items-center mb-3">
              <label class="filter-title">{{ __('common.status') }}</label>
              <select v-model="filter.active" class="form-select">
                <option value="">{{ __('common.all') }}</option>
                <option value="1">{{ __('product.active') }}</option>
                <option value="0">{{ __('product.inactive') }}</option>
              </select>
            </div>

            <div class="col-xxl-40 col-xl-6 col-lg-8 col-md-8 d-flex align-items-center mb-3">
              <label class="filter-title">{{ __('common.sales') }}</label>
              <div class="d-flex align-items-center flex-nowrap">
                <el-date-picker
                  format="yyyy-MM-dd"
                  value-format="yyyy-MM-dd"
                  type="date"
                  size="small"
                  placeholder="{{ __('common.pick_datetime') }}"
                  v-model="filter.sales_start">
                </el-date-picker>
                <span class="mx-2">~</span>
                <el-date-picker
                  format="yyyy-MM-dd"
                  value-format="yyyy-MM-dd"
                  type="date"
                  size="small"
                  placeholder="{{ __('common.pick_datetime') }}"
                  v-model="filter.sales_end">
                </el-date-picker>
              </div>
            </div>

            @hook('admin.product.list.filter')
          </div>

          <div class="row">
            <label class="filter-title"></label>
            <div class="col-auto">
              <button type="button" @click="search"
                      class="btn btn-outline-primary btn-sm">{{ __('common.filter') }}</button>
              <button type="button" @click="resetSearch"
                      class="btn btn-default btn-sm">{{ __('common.reset') }}</button>
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-between my-4">
          <div>
            @if ($type != 'trashed')
              <a href="{{ admin_route('products.create') }}" class="me-1 nowrap">
                <button class="btn btn-primary">{{ __('admin/product.products_create') }}</button>
              </a>
            @else
              @if ($products->total())
                <button class="btn btn-primary" @click="clearRestore">{{ __('admin/product.clear_restore') }}</button>
              @endif
            @endif

            @if ($type != 'trashed' && $products->total())
              @hook('admin.product.batch_btns.before')
              <button class="btn btn-outline-danger ms-3" :disabled="!selectedIds.length"
                      @click="batchDelete">{{ __('admin/product.batch_delete')  }}</button>
              <button class="btn btn-default ms-1" :disabled="!selectedIds.length"
                      @click="batchActive(true)">{{ __('admin/product.batch_active') }}</button>
              <button class="btn btn-default ms-1" :disabled="!selectedIds.length"
                      @click="batchActive(false)">{{ __('admin/product.batch_inactive') }}</button>
              @hook('admin.product.batch_btns.after')
            @endif
          </div>

          @if ($type != 'trashed' && $products->total())
            <div class="right nowrap">
              @hook('admin.product.batch_btns.before')

              @hook('admin.product.batch_btns.after')
            </div>
          @endif
        </div>

        @if ($products->total())
          <div class="table-push">
            <table class="table table-hover">
              <thead>
              <tr>
                <th><input type="checkbox" class="form-check-input" v-model="allSelected"/></th>
                <th>{{ __('common.id') }}</th>
                <th>{{ __('product.image') }}</th>
                <th>{{ __('product.name') }}</th>
                <th>
                  <div class="d-flex align-items-center">
                    {{ __('common.sales') }}
                    <div class="d-flex flex-column ml-1 order-by-wrap">
                      <i class="el-icon-caret-top" @click="checkedOrderBy('sales:asc')"></i>
                      <i class="el-icon-caret-bottom" @click="checkedOrderBy('sales:desc')"></i>
                    </div>
                  </div>
                </th>
                <th>{{ __('product.price') }}</th>
                <th>{{ __('product.quantity') }}</th>
                <th>
                  <div class="d-flex align-items-center">
                    {{ __('common.created_at') }}
                    <div class="d-flex flex-column ml-1 order-by-wrap">
                      <i class="el-icon-caret-top" @click="checkedOrderBy('created_at:asc')"></i>
                      <i class="el-icon-caret-bottom" @click="checkedOrderBy('created_at:desc')"></i>
                    </div>
                  </div>
                </th>

                @if ($type != 'trashed')
                  <th>{{ __('common.status') }}</th>
                @endif
                @hook('admin.product.list.column')
                <th class="text-center">{{ __('common.action') }}</th>
              </tr>
              </thead>
              <tbody>
              @foreach ($products_format as $product)
                <tr class="{{ $type != 'trashed' ? 'cursor-pointer row-link' : '' }}" data-to-url="{{ admin_route('products.edit', [$product['id'], http_build_query(request()->query())]) }}">
                  <td @click.stop><input type="checkbox" class="form-check-input" :value="{{ $product['id'] }}" v-model="selectedIds"/></td>
                  <td>{{ $product['id'] }}</td>
                  <td>
                    <el-tooltip class="item" effect="light" placement="right" popper-class="product-image-tooltip">
                      <div slot="content" class="w-max-300">
                        <a href="{{ admin_route('products.edit', [$product['id'], http_build_query(request()->query())]) }}">
                          <img src="{{ $product['images'][0] ?? system_setting('base.placeholder') ?? 'image/placeholder.png' }}" class="img-fluid max-h-100">
                        </a>
                      </div>
                      <div class="wh-60 border overflow-hidden d-flex rounded-2 justify-content-center align-items-center cursor-pointer image-wrap"><img
                          src="{{ $product['images'][0] ?? (system_setting('base.placeholder') ?? 'image/placeholder.png') }}" class="img-fluid max-h-100"></div>
                    </el-tooltip>
                  </td>
                  <td>
                    <div class="text-break">
                      <p title="{{ $product['name'] }}" class="mb-1">{{ $product['name'] }}</p>
                    </div>
                  </td>
                  <td>{{ $product['sales'] }}</td>
                  <td>{{ $product['price_formatted'] }}</td>
                  <td>{{ $product['quantity'] }}</td>
                  <td>{{ $product['created_at'] }}</td>
                  @if ($type != 'trashed')
                    <td @click.stop>
                      <div class="form-check form-switch">
                        @php
                          $checked = $product['active'] ? 'checked' : '';
                          $active =  $product['active'] ? true : false;
                        @endphp
                        <input class="form-check-input cursor-pointer" type="checkbox" role="switch"
                               data-active="{{ $active }}" data-id="{{ $product['id'] }}"
                               @change="turnOnOff($event)" {{ $checked }}>
                      </div>
                    </td>
                  @endif
                  @hook('admin.product.list.column_value', $product)
                  <td class="text-center text-nowrap">
                    @if ($product['deleted_at'] == '')
                      <a class="btn btn-default btn-sm" @click.stop data-bs-toggle="tooltip" href="{{ $product['url'] }}" target="_blank" title="{{ __('admin/product.view_more') }}" class="viewProduct"><i class="bi bi-eye"></i></a>
                      @hook('admin.product.list.action', $product)
                    @else
                      <a href="javascript:void(0)" @click.stop class="btn btn-default btn-sm"
                         @click.prevent="restoreProduct({{ $loop->index }})">{{ __('common.restore') }}</a>
                      @hook('admin.products.trashed.action', $product)
                    @endif
                  </td>
                </tr>
              @endforeach
              </tbody>
            </table>
          </div>

          {{ $products->withQueryString()->links('admin::vendor/pagination/bootstrap-4') }}
        @else
          <x-admin-no-data/>
        @endif
      </div>
    </div>
  </div>

  @hook('admin.product.list.content.footer')
@endsection

@push('footer')
  <script>
    @hook('product.detail.script.before')
    let app = new Vue({
      el: '#product-app',
      data: {
        url: '{{ $type == 'trashed' ? admin_route("products.trashed") : admin_route("products.index") }}',
        type: @json($type),
        filter: {
          name: bk.getQueryString('name'),
          page: bk.getQueryString('page'),
          category_id: bk.getQueryString('category_id'),
          sku: bk.getQueryString('sku'),
          model: bk.getQueryString('model'),
          active: bk.getQueryString('active'),
          sales_start: bk.getQueryString('sales_start'),
          sales_end: bk.getQueryString('sales_end'),
          sort: bk.getQueryString('sort', ''),
          order: bk.getQueryString('order', ''),
        },
        selectedIds: [],
        productIds: @json($products->pluck('id')),
        @hook('admin.product.list.vue.data')
      },

      computed: {
        allSelected: {
          get(e) {
            return this.selectedIds.length == this.productIds.length;
          },
          set(val) {
            return val ? this.selectedIds = this.productIds : this.selectedIds = [];
          }
        },
        @hook('admin.product.list.vue.computed')
      },

      created() {
        bk.addFilterCondition(this);
        @hook('admin.product.list.vue.created')
      },

      methods: {
        toProductEdit(url) {
          if (this.type != 'trashed') {
            window.location.href = url;
          }
        },

        turnOnOff(event) {
          let id = event.currentTarget.getAttribute("data-id");
          let checked = event.currentTarget.getAttribute("data-active");
          let type = true;
          if (checked) type = false;
          $http.post('products/status', {ids: [id], status: type}).then((res) => {
            layer.msg(res.message)
          })
        },

        batchDelete() {
          this.$confirm('{{ __('admin/product.confirm_batch_product') }}', '{{ __('common.text_hint') }}', {
            confirmButtonText: '{{ __('common.confirm') }}',
            cancelButtonText: '{{ __('common.cancel') }}',
            type: 'warning'
          }).then(() => {
            $http.delete('products/delete', {ids: this.selectedIds}).then((res) => {
              layer.msg(res.message)
              location.reload();
            })
          }).catch(() => {
          });
        },

        batchActive(type) {
          this.$confirm('{{ __('admin/product.confirm_batch_status') }}', '{{ __('common.text_hint') }}', {
            confirmButtonText: '{{ __('common.confirm') }}',
            cancelButtonText: '{{ __('common.cancel') }}',
            type: 'warning'
          }).then(() => {
            $http.post('products/status', {ids: this.selectedIds, status: type}).then((res) => {
              layer.msg(res.message)
              location.reload();
            })
          }).catch(() => {
          });
        },

        search() {
          this.filter.page = '';
          location = bk.objectToUrlParams(this.filter, this.url)
        },

        checkedOrderBy(orderBy) {
          this.filter.sort = orderBy.split(':')[0];
          this.filter.order = orderBy.split(':')[1];
          location = bk.objectToUrlParams(this.filter, this.url)
        },

        resetSearch() {
          this.filter = bk.clearObjectValue(this.filter)
          location = bk.objectToUrlParams(this.filter, this.url)
        },

        deleteProduct(index) {
          const id = this.productIds[index];

          this.$confirm('{{ __('common.confirm_delete') }}', '{{ __('common.text_hint') }}', {
            type: 'warning'
          }).then(() => {
            $http.delete('products/' + id).then((res) => {
              this.$message.success(res.message);
              location.reload();
            })
          }).catch(() => {
          });
          ;
        },

        restoreProduct(index) {
          const id = this.productIds[index];

          this.$confirm('{{ __('admin/product.confirm_batch_restore') }}', '{{ __('common.text_hint') }}', {
            type: 'warning'
          }).then(() => {
            $http.put('products/restore', {id: id}).then((res) => {
              location.reload();
            })
          }).catch(() => {
          });
          ;
        },

        clearRestore() {
          this.$confirm('{{ __('admin/product.confirm_delete_restore') }}', '{{ __('common.text_hint') }}', {
            type: 'warning'
          }).then(() => {
            $http.post('products/trashed/clear').then((res) => {
              location.reload();
            })
          }).catch(() => {
          });
          ;
        },

        @hook('admin.product.list.vue.methods')
      },

      @hook('admin.product.list.vue.options')
    });

    @hook('admin.product.list.script.after')
  </script>
@endpush
