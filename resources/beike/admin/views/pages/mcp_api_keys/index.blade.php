@extends('admin::layouts.master')

@section('title', __('admin/common.settings.mcp_api_key'))

@section('page-title-back', admin_route('settings.index', http_build_query(request()->query())))

@section('content')
  <div id="mcp-api-keys-app" class="card" v-cloak>
    <div class="card-body h-min-600">
      @hook('admin.mcp_api_keys.index.content.before')

      <div class="d-flex justify-content-between mb-4">
        @hook('admin.mcp_api_keys.index.content.top_buttons.before')
        <a href="{{ admin_route('ai.mcp-keys.create') }}" class="btn btn-primary">{{ __('admin/common.text_create') }}</a>
        @hook('admin.mcp_api_keys.index.content.top_buttons.after')
      </div>

      <div class="alert alert-info mb-4" role="alert">
        <h6 class="alert-heading mb-2"><i class="bi bi-info-circle me-1"></i>{{ __('admin/setting.mcp_what_is') }}</h6>
        <p class="mb-2 text-sm">{{ __('admin/setting.mcp_what_is_desc') }}</p>
        <p class="mb-2 text-sm"><strong>{{ __('admin/setting.mcp_what_can_do') }}</strong></p>
        <ul class="mb-2 text-sm">
          <li>{{ __('admin/setting.mcp_what_can_do_item1') }}</li>
          <li>{{ __('admin/setting.mcp_what_can_do_item2') }}</li>
          <li>{{ __('admin/setting.mcp_what_can_do_item3') }}</li>
        </ul>
        <p class="mb-0 text-sm"><strong>{{ __('admin/setting.mcp_how_to_config') }}</strong>{{ __('admin/setting.mcp_how_to_config_desc') }}</p>
      </div>

      <div v-if="apiKeys && apiKeys.length > 0" class="table-push">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>ID</th>
              <th>{{ __('common.name') }}</th>
              <th>{{ __('admin/setting.api_key') }}</th>
              <th>{{ __('common.status') }}</th>
              <th>{{ __('admin/setting.rate_limit') }}</th>
              <th>{{ __('common.expires_at') }}</th>
              <th>{{ __('common.created_at') }}</th>
              @hook('admin.mcp_api_keys.index.table.headers')
              <th class="text-end">{{ __('common.action') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="key, index in apiKeys" :key="key.id">
              <td>@{{ key.id }}</td>
              <td>@{{ key.name }}</td>
              <td>@{{ maskApiKey(key.key) }}</td>
              <td>
                <span :class="key.is_active ? 'badge bg-success' : 'badge bg-danger'">
                  @{{ key.is_active ? labels.enabled : labels.disabled }}
                </span>
              </td>
              <td>@{{ key.rate_limit || '-' }}</td>
              <td>@{{ key.expires_at || '-' }}</td>
              <td>@{{ key.created_at }}</td>
              @hook('admin.mcp_api_keys.index.table.body')
              <td class="text-end">
                @hook('admin.mcp_api_keys.index.table.body.actions.before')
                <a :href="'{{ admin_route('ai.mcp-keys.edit', ['id' => '__ID__']) }}'.replace('__ID__', key.id)" class="btn btn-outline-primary btn-sm">{{ __('common.edit') }}</a>
                <button v-if="key.is_active" class="btn btn-outline-warning btn-sm ml-1" type="button" @click="deactivateKey(key.id, index)">{{ __('common.disable') }}</button>
                <button v-else class="btn btn-outline-success btn-sm ml-1" type="button" @click="activateKey(key.id, index)">{{ __('common.enable') }}</button>
                <button class="btn btn-outline-danger btn-sm ml-1" type="button" @click="deleteKey(key.id, index)">{{ __('common.delete') }}</button>
                @hook('admin.mcp_api_keys.index.table.body.actions.after')
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else class="text-center py-10">
        <i class="bi bi-key text-gray-300" style="font-size: 48px;"></i>
        <p class="text-gray-500 mt-3">{{ __('admin/setting.mcp_api_key_empty') }}</p>
        <a href="{{ admin_route('ai.mcp-keys.create') }}" class="btn btn-primary mt-3">{{ __('admin/common.text_create') }}</a>
      </div>

      @hook('admin.mcp_api_keys.index.content.after')
    </div>
  </div>
@endsection

@push('footer')
  <script>
    @hook('admin.mcp_api_keys.index.script.before')

    var app = new Vue({
      el: '#mcp-api-keys-app',

      data: {
        apiKeys: @json($keys ?? []),

        labels: {
          enabled: '{{ __('common.enabled') }}',
          disabled: '{{ __('common.disabled') }}',
        },
      },

      mounted() {},

      methods: {
        maskApiKey(apiKey) {
          if (!apiKey) return '-';
          return apiKey.substring(0, 8) + '********************' + apiKey.substring(apiKey.length - 4);
        },

        deactivateKey(id, index) {
          event.stopPropagation();
          const self = this;
          this.$confirm('{{ __('common.confirm_disable') }}', '{{ __('common.text_hint') }}', {
            confirmButtonText: '{{ __('common.confirm') }}',
            cancelButtonText: '{{ __('common.cancel') }}',
            type: 'warning'
          }).then(() => {
            $http.post('{{ admin_route('ai.mcp-keys.deactivate', ['id' => '__ID__']) }}'.replace('__ID__', id)).then((res) => {
              this.$message.success(res.message);
              self.apiKeys[index].is_active = false;
            });
          }).catch(() => {});
        },

        activateKey(id, index) {
          event.stopPropagation();
          const self = this;
          $http.put('{{ admin_route('ai.mcp-keys.update', ['id' => '__ID__']) }}'.replace('__ID__', id), { is_active: true }).then((res) => {
            this.$message.success(res.message);
            self.apiKeys[index].is_active = true;
          });
        },

        deleteKey(id, index) {
          event.stopPropagation();
          const self = this;
          this.$confirm('{{ __('common.confirm_delete') }}', '{{ __('common.text_hint') }}', {
            confirmButtonText: '{{ __('common.confirm') }}',
            cancelButtonText: '{{ __('common.cancel') }}',
            type: 'warning'
          }).then(() => {
            $http.delete('{{ admin_route('ai.mcp-keys.destroy', ['id' => '__ID__']) }}'.replace('__ID__', id)).then((res) => {
              this.$message.success(res.message);
              self.apiKeys.splice(index, 1);
            });
          }).catch(() => {});
        },
      },

      @hook('admin.mcp_api_keys.index.vue.options')
    })

    @hook('admin.mcp_api_keys.index.script.after')
  </script>
@endpush