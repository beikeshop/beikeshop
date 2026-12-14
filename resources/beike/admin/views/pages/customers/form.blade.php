@extends('admin::layouts.master')

@section('title', __('admin/common.customer'))

@section('content-area-class', 'w-max-1200')

@section('page-title-back', true)

@section('content')
  <div id="customer-app-form" v-cloak>
    <div class="row">
      @hook('admin.customer.form.content.before')
      <div class="col-12 col-lg-5">
        @hook('admin.customer.form.main.before')

        <div class="card h-min-700">
          <div class="card-body">
            <h5 class="mb-3">{{ __('admin/customer.user_info') }}</h5>

            @hook('admin.customer.form.main.card.user_info.before')

            <el-form :model="form" :rules="rules" ref="form" label-width="140px" label-position="top">
              <div class="">
                @hook('admin.customer.form.tabs.customer.before')
                <el-form-item label="{{ __('admin/customer.user_name') }}" prop="name">
                  <el-input v-model="form.name" placeholder="{{ __('admin/customer.user_name') }}"></el-input>
                </el-form-item>
                <el-form-item label="{{ __('common.email') }}" prop="email">
                  <el-input v-model="form.email" placeholder="{{ __('common.email') }}"></el-input>
                </el-form-item>
                <el-form-item label="{{ __('shop/login.password') }}" prop="password">
                  <el-input v-model="form.password" placeholder="{{ __('admin/customer.password_info') }}"></el-input>
                </el-form-item>
                @hookwrapper('admin.customer.form.from.customer_group')
                <el-form-item label="{{ __('admin/customer_group.index') }}">
                  <el-select v-model="form.customer_group_id" placeholder="" class="w-100">
                    <el-option v-for="item in source.customer_group" :key="item.id" :label="item.name"
                      :value="item.id">
                    </el-option>
                  </el-select>
                </el-form-item>
                @endhookwrapper
                <el-form-item label="{{ __('common.status') }}" prop="active">
                  <el-switch v-model="form.active" :active-value="1" :inactive-value="0"></el-switch>
                </el-form-item>
                <el-form-item label="{{ __('common.examine') }}" prop="examine">
                  <el-select v-model="form.status" placeholder="" class="w-100">
                    <el-option v-for="item in source.statuses" :key="item.code" :label="item.label"
                      :value="item.code">
                    </el-option>
                  </el-select>
                </el-form-item>
                @hook('admin.customer.form.from.customer.after')
                <el-form-item>
                  @hook('admin.customer.form.from.customer.submit')
                  <el-button type="primary" class="w-100" @click="submitForm('form')">{{ __('common.submit') }}</el-button>
                  @hook('admin.customer.form.from.customer.submit.after')
                </el-form-item>
              </div>
            </el-form>

            @hook('admin.customer.form.main.card.user_info.after')
          </div>
        </div>

        @hook('admin.customer.form.main.after')
      </div>

      <div class="col-12 col-lg-7">
        @hook('admin.customer.form.sidebar.before')

        <div class="card h-min-700">
          <div class="card-body">
            <h5 class="mb-3">{{ __('admin/customer.address_management') }}</h5>

            @hook('admin.customer.form.sidebar.card.addresses.before')

            <button class="btn btn-primary mb-3" type="button" @click="editAddress">{{ __('common.add') }}</button>
            <div class="table-push">
              <table class="table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>{{ __('address.name') }}</th>
                    <th>{{ __('common.phone') }}</th>
                    <th>{{ __('common.created_at') }}</th>
                    @hook('admin.customer.form.from.addresses.headers')
                    <th>{{ __('common.action') }}</th>
                  </tr>
                </thead>
                <tbody v-if="addresses.length">
                  <tr v-for="address, index in addresses" :key="index">
                    <td>@{{ index + 1}}</td>
                    <td>@{{ address.name }}</td>
                    <td>@{{ address.phone }}</td>
                    <td>@{{ address.created_at }}</td>
                    @hook('admin.customer.form.from.addresses.body')
                    <td>
                      @hook('admin.customer.form.from.addresses.body.after')
                      <button class="btn btn-outline-secondary btn-sm" type="button"
                        @click="editAddress(index)">{{ __('common.edit') }}</button>
                      <button class="btn btn-outline-danger btn-sm ml-1" type="button"
                        @click="deleteAddress(address.id, index)">{{ __('common.delete') }}</button>
                      @hook('admin.customer.form.from.addresses.body.after')
                    </td>
                  </tr>
                </tbody>
                <tbody v-else>
                  <tr>
                    <td colspan="6" class="text-center">
                      @hook('admin.customer.form.from.addresses.no_data.before')
                      <span class="me-2">{{ __('admin/customer.no_address') }}</span>
                      <el-link type="primary" @click="editAddress">{{ __('admin/customer.add_address') }}</el-link>
                      @hook('admin.customer.form.from.addresses.no_data.after')
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            @hook('admin.customer.form.sidebar.card.addresses.after')
          </div>
        </div>

        @hook('admin.customer.form.sidebar.after')
      </div>
      @hook('admin.customer.form.content.after')
    </div>

    <div class="card mt-4">
      <div class="card-body">
        <div class="mb-3">
          <div class="fw-bold mb-1">{{ __('customer.ip') }}</div>
          <div class="text-secondary">@{{ form.ip || text_no_data }}</div>
        </div>
        <div>
          <div class="fw-bold mb-1">{{ __('admin/customer.user_agent') }}</div>
          <div class="text-secondary">@{{ form.user_agent || text_no_data }}</div>
        </div>
      </div>
    </div>

    <el-dialog title="{{ __('admin/customer.edit_address') }}" :visible.sync="dialogAddress.show" width="650px"
      @close="closeAddressDialog('addressForm')">
      <el-form ref="addressForm" :rules="addressRules" :model="dialogAddress.form" label-width="100px">
        @hook('admin.customer.form.from.addresses.dialog.before')
        <el-form-item label="{{ __('address.name') }}" prop="name">
          <el-input v-model="dialogAddress.form.name"></el-input>
        </el-form-item>
        <el-form-item label="{{ __('admin/customer.address') }}" required>
          <div class="row">
            <div class="col-4">
              <el-form-item>
                <el-select v-model="dialogAddress.form.country_id" filterable placeholder="{{ __('admin/customer.choose_country') }}" @change="countryChange">
                  <el-option v-for="item in source.countries" :key="item.id" :label="item.name"
                    :value="item.id">
                  </el-option>
                </el-select>
              </el-form-item>
            </div>
            <div class="col-4">
              <el-form-item prop="zone_id">
                <el-select v-model="dialogAddress.form.zone_id" filterable placeholder="{{ __('admin/customer.choose_zones') }}">
                  <el-option v-for="item in source.zones" :key="item.id" :label="item.name"
                    :value="item.id">
                  </el-option>
                </el-select>
              </el-form-item>
            </div>
            <div class="col-4">
              <el-form-item prop="city">
                <el-input v-model="dialogAddress.form.city" placeholder="{{ __('admin/customer.enter_city') }}"></el-input>
              </el-form-item>
            </div>
          </div>
        </el-form-item>
        <el-form-item label="{{ __('admin/customer.zipcode') }}" prop="zipcode">
          <el-input v-model="dialogAddress.form.zipcode"></el-input>
        </el-form-item>
        <el-form-item label="{{ __('common.phone') }}">
          <el-input v-model="dialogAddress.form.phone"></el-input>
        </el-form-item>
        <el-form-item label="{{ __('admin/customer.address_1') }}" prop="address_1">
          <el-input v-model="dialogAddress.form.address_1"></el-input>
        </el-form-item>
        <el-form-item label="{{ __('admin/customer.address_2') }}">
          <el-input v-model="dialogAddress.form.address_2"></el-input>
        </el-form-item>
        @hook('admin.customer.form.from.addresses.dialog.after')
        <el-form-item>
          @hook('admin.customer.form.from.addresses.dialog.submit_buttons.before')
          <el-button type="primary" @click="addressFormSubmit('addressForm')">{{ __('common.save') }}</el-button>
          <el-button @click="closeAddressDialog('addressForm')">{{ __('common.cancel') }}</el-button>
          @hook('admin.customer.form.from.addresses.dialog.submit_buttons.after')
        </el-form-item>
      </el-form>
    </el-dialog>
  </div>

  @hook('admin.customer.form.footer')
@endsection

@push('footer')
  <script>
    @hook('admin.customer.form.script.before')

    let app = new Vue({
      el: '#customer-app-form',
      data: {
        customerTab: 'customer',
        form: {
          id: @json($customer['id'] ?? null),
          name: @json($customer['name']),
          email: @json($customer['email']),
          password: '',
          customer_group_id: @json($customer['customer_group_id']),
          active: @json($customer['active']),
          status: @json($customer['status']),
          ip: @json($customer['ip'] ?? ''),
          user_agent: @json($customer['user_agent'] ?? ''),
        },

        addresses: @json($customer['addresses'] ?? []),

        source: {
          customer_group: @json($customer_groups ?? []),
          countries: @json($countries ?? []),
          statuses: @json($statuses ?? []),
          zones: []
        },

        dialogAddress: {
          show: false,
          index: null,
          form: {
            name: '',
            phone: '',
            country_id: @json((int)system_setting('base.country_id')),
            zipcode: '',
            zone_id: '',
            city: '',
            city_id: '',
            address_1: '',
            address_2: '',
          }
        },

        rules: {
          name: [{required: true, message: "{{ __('common.error_required', ['name' => __('admin/customer.user_name')] ) }}", trigger: 'blur'}, ],
          email: [
            {required: true, message: '{{ __('common.error_required', ['name' => __('common.email')] ) }}', trigger: 'blur'},
            {type: 'email', message: '{{ __('common.error_required', ['name' => __('admin/customer.error_email')] ) }}' ,trigger: 'blur'},
          ],
        },

        addressRules: {
          name: [{
            required: true,
            message: '{{ __('common.error_required', ['name' => __('admin/customer.user_name')] ) }}',
            trigger: 'blur'
          }, ],
          address_1: [{
            required: true,
            message: '{{ __('common.error_required', ['name' => __('admin/customer.address_1')] ) }}',
            trigger: 'blur'
          }, ],
          zone_id: [{
            required: true,
            message: '{{ __('common.error_required', ['name' => __('admin/customer.zones')] ) }}',
            trigger: 'blur'
          }, ],
          city: [{
            required: true,
            message: '{{ __('common.error_required', ['name' => __('admin/customer.city')] ) }}',
            trigger: 'blur'
          }, ],
        },

        text_no_data: '{{__('common.no_data')}}',

        @hook('admin.customer.form.vue.data')
      },

      // 在挂载开始之前被调用:相关的 render 函数首次被调用
      beforeMount() {
        this.countryChange(this.dialogAddress.form.country_id);

        @hook('admin.customer.form.vue.beforeMount')
      },

      methods: {
        submitForm(form) {
          const self = this;

          this.$refs[form].validate((valid) => {
            if (!valid) {
              this.$message.error('{{__('common.error_form')}}');
              return;
            }

            $http.put(`customers/{{ $customer['id'] }}`, self.form).then((res) => {
              const alertDiv = document.createElement('div');
              alertDiv.innerHTML = `<x-admin-alert type="success" msg="${res.message}" class="mt-4"/>`;
              document.querySelector('.container-fluid').insertBefore(alertDiv, document.querySelector('.container-fluid').firstChild);

            }).catch(error => {
              const errorDiv = document.createElement('div');
              if (error.response && error.response.data) {
                errorDiv.innerHTML = `<div class="alert alert-danger">${error.response.data.message || '{{__('common.error_form')}}'}</div>`;
              } else {
                errorDiv.innerHTML = '<div class="alert alert-danger">{{__('common.error_form')}}</div>';
              }
              document.querySelector('.container-fluid').insertBefore(errorDiv, document.querySelector('.container-fluid').firstChild);

            });
          });
        },

        editAddress(index) {
          if (typeof index == 'number') {
            this.dialogAddress.index = index;
            this.dialogAddress.form = JSON.parse(JSON.stringify(this.addresses[index]))
            this.countryChange(this.dialogAddress.form.country_id);
          }

          this.countryChange(this.dialogAddress.form.country_id);
          this.dialogAddress.show = true
        },

        countryChange(e) {
          const self = this;

          $http.get(`countries/${e}/zones`, null, {
            hload: true
          }).then((res) => {
            this.source.zones = res.data.zones;

            if (!res.data.zones.some(e => e.id == this.form.zone_id)) {
              this.form.zone_id = '';
            }
          })
        },

        deleteAddress(id, index) {
          this.$confirm('{{ __('admin/customer.confirm_delete_address') }}', '{{__('common.text_hint')}}', {
            confirmButtonText: '{{__('common.confirm')}}',
            cancelButtonText: '{{__('common.cancel')}}',
            type: 'warning'
          }).then(() => {
            $http.delete(`customers/{{ $customer['id'] }}/addresses/${id}`).then((res) => {
              this.$message.success(res.message);
              this.addresses.splice(index, 1)
            })
          }).catch(()=>{})
        },

        addressFormSubmit(form) {
          const self = this;

          this.$refs[form].validate((valid) => {
            if (!valid) {
              this.$message.error('{{__('common.error_form')}}');
              return;
            }

            const type = this.dialogAddress.form.id ? 'put' : 'post';

            $.ajax({
              url: `/admin/customers/{{ $customer['id'] }}/addresses${type == 'put' ? '/' + this.dialogAddress.form.id : ''}`,
              data: self.dialogAddress.form,
              type: type,
              success: function(res) {
                if (type == 'post') {
                  self.addresses.push(res.data)
                } else {
                  self.addresses[self.dialogAddress.index] = res.data
                }
                self.$message.success(res.message);
                self.$refs[form].resetFields();
                self.dialogAddress.show = false
                self.dialogAddress.index = null;
              }
            })
          });
        },

        closeAddressDialog(form) {
          this.$refs[form].resetFields();
          Object.keys(this.dialogAddress.form).forEach(key => this.dialogAddress.form[key] = '')
          this.dialogAddress.form.country_id = @json((int)system_setting('base.country_id'));
          this.dialogAddress.show = false
          this.dialogAddress.index = null;
        },

        countryChange(e) {
          $http.get(`countries/${e}/zones`).then((res) => {
            this.source.zones = res.data.zones;
          })
        },

        @hook('admin.customer.form.vue.methods')
      },

      @hook('admin.customer.form.vue.options')
    });

    @hook('admin.customer.form.js.after')
  </script>
@endpush
