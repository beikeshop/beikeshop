@extends('admin::layouts.master')

@section('title', __('admin/common.continent'))

@section('page-title-back', true)

@section('content')
  <div id="continents-app" class="card" v-cloak>
    <div class="card-body h-min-600">
      <div class="bg-light p-4 mb-2">
        <div class="row">
          <div class="col-xl-3 col-lg-4 d-flex align-items-center mb-3">
            <label class="filter-title">{{ __('common.name') }}</label>
            <input @keyup.enter="search" type="text" v-model="filter.name" class="form-control" placeholder="{{ __('admin/continent.name') }}">
          </div>
          <div class="col-xl-3 col-lg-4 d-flex align-items-center mb-3">
            <label class="filter-title">{{ __('currency.code') }}</label>
            <input @keyup.enter="search" type="text" v-model="filter.code" class="form-control" placeholder="{{ __('admin/continent.code') }}">
          </div>
          <div class="col-xl-3 col-lg-4 d-flex align-items-center mb-3">
            <label class="filter-title">{{ __('common.status') }}</label>
            <select v-model="filter.active" class="form-select">
              <option value="">{{ __('common.all') }}</option>
              <option value="1">{{ __('common.enable') }}</option>
              <option value="0">{{ __('common.disable') }}</option>
            </select>
          </div>
        </div>
        <button type="button" @click="search" class="btn btn-outline-primary btn-sm">{{ __('common.filter') }}</button>
        <button type="button" @click="resetSearch" class="btn btn-outline-secondary btn-sm">{{ __('common.reset') }}</button>
      </div>

      <div class="d-flex justify-content-between mb-4">
        <button type="button" class="btn btn-primary" @click="openForm('add')">{{ __('common.add') }}</button>
      </div>

      <div class="table-push" v-if="continents.data.length">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>ID</th>
              <th>{{ __('common.name') }}</th>
              <th>{{ __('currency.code') }}</th>
              <th>{{ __('common.sort_order') }}</th>
              <th>{{ __('common.status') }}</th>
              <th class="text-end">{{ __('common.action') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item, index in continents.data" :key="item.id">
              <td>@{{ item.id }}</td>
              <td>@{{ item.name }}</td>
              <td>@{{ item.code }}</td>
              <td>@{{ item.sort_order }}</td>
              <td><span :class="item.active ? 'text-success' : 'text-secondary'">@{{ item.active ? activeText : inactiveText }}</span></td>
              <td class="text-end">
                <button class="btn btn-outline-secondary btn-sm" @click="openForm('edit', index)">{{ __('common.edit') }}</button>
                <button class="btn btn-outline-danger btn-sm ml-1" @click="remove(item.id)">{{ __('common.delete') }}</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else><x-admin-no-data /></div>

      <el-pagination v-if="continents.data.length" layout="total, prev, pager, next" background :page-size="continents.per_page" :current-page.sync="page" :total="continents.total"></el-pagination>
    </div>

    <el-dialog title="{{ __('admin/common.continent') }}" :visible.sync="dialog.show" width="620px" :close-on-click-modal="false">
      <el-form ref="form" :rules="rules" :model="dialog.form" label-width="148px">
        <el-form-item label="{{ __('admin/continent.name') }}" prop="name">
          <el-input v-model="dialog.form.name"></el-input>
        </el-form-item>
        <el-form-item label="{{ __('admin/continent.code') }}" prop="code">
          <el-input v-model="dialog.form.code"></el-input>
        </el-form-item>
        <el-form-item label="{{ __('common.sort_order') }}">
          <el-input v-model="dialog.form.sort_order"></el-input>
        </el-form-item>
        <el-form-item label="{{ __('common.status') }}">
          <el-switch v-model="dialog.form.active" :active-value="1" :inactive-value="0"></el-switch>
        </el-form-item>
        <el-form-item class="mt-5">
          <el-button type="primary" @click="submit('form')">{{ __('common.save') }}</el-button>
          <el-button @click="dialog.show = false">{{ __('common.cancel') }}</el-button>
        </el-form-item>
      </el-form>
    </el-dialog>
  </div>
@endsection

@push('footer')
  <script>
    new Vue({
      el: '#continents-app',
      data: {
        continents: @json($continents ?? []),
        activeText: @json(__('common.enable')),
        inactiveText: @json(__('common.disable')),
        page: 1,
        filter: {
          name: bk.getQueryString('name'),
          code: bk.getQueryString('code'),
          active: bk.getQueryString('active'),
        },
        dialog: {
          show: false,
          type: 'add',
          index: null,
          form: {id: null, name: '', code: '', sort_order: 0, active: 1},
        },
        rules: {
          name: [{required: true, message: '{{ __('common.error_required', ['name' => __('admin/continent.name')]) }}', trigger: 'blur'}],
          code: [{required: true, message: '{{ __('common.error_required', ['name' => __('admin/continent.code')]) }}', trigger: 'blur'}],
        },
      },
      watch: {page() { this.loadData(); }},
      methods: {
        loadData() {
          $http.get(`continents?page=${this.page}`, this.filter).then((res) => { this.continents = res.data.continents; });
        },
        openForm(type, index = null) {
          this.dialog.show = true;
          this.dialog.type = type;
          this.dialog.index = index;
          this.dialog.form = type === 'edit'
            ? JSON.parse(JSON.stringify(this.continents.data[index]))
            : {id: null, name: '', code: '', sort_order: 0, active: 1};
        },
        search() { location = bk.objectToUrlParams(this.filter, '{{ admin_route("continents.index") }}'); },
        resetSearch() { this.filter = bk.clearObjectValue(this.filter); this.search(); },
        submit(form) {
          this.$refs[form].validate((valid) => {
            if (!valid) return;
            const method = this.dialog.type === 'add' ? 'post' : 'put';
            const url = this.dialog.type === 'add' ? 'continents' : `continents/${this.dialog.form.id}`;
            $http[method](url, this.dialog.form).then((res) => {
              this.$message.success(res.message);
              this.dialog.show = false;
              this.loadData();
            });
          });
        },
        remove(id) {
          this.$confirm('{{ __('common.confirm_delete') }}', '{{ __('common.text_hint') }}', {
            confirmButtonText: '{{ __('common.confirm') }}', cancelButtonText: '{{ __('common.cancel') }}', type: 'warning'
          }).then(() => $http.delete(`continents/${id}`).then((res) => { this.$message.success(res.message); this.loadData(); })).catch(() => {});
        },
      },
    });
  </script>
@endpush
