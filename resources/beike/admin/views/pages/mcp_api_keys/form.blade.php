@extends('admin::layouts.master')

@section('title', $pageTitle)

@section('page-title-back', admin_route('ai.mcp-keys.index'))

@section('content')
  <div id="mcp-api-key-form-app" class="card" v-cloak>
    <div class="card-body">

      <!-- API Key 创建成功提示 -->
      <el-dialog title="{{ __('common.success') }}" :visible.sync="showApiKeyDialog" width="500px" :close-on-click-modal="false" :close-on-press-escape="false">
        <div class="mb-4">
          <p class="text-gray-600">{{ __('admin/setting.mcp_api_key_created') }}</p>
          <div class="mt-3 p-3 bg-gray-50 rounded">
            <p class="text-sm text-gray-500">{{ __('admin/setting.api_key') }}:</p>
            <p class="font-mono text-lg mt-1" style="word-break: break-all;">@{{ generatedApiKey }}</p>
          </div>
          <p class="text-danger text-sm mt-3">{{ __('admin/setting.mcp_api_key_warning') }}</p>
        </div>
        <div class="mb-4">
          <p class="text-sm text-gray-600 mb-2">{{ __('admin/setting.mcp_access_package_title') }}</p>
          <div class="bg-gray-50 border rounded p-3">
            <pre class="mb-0 font-mono text-sm" style="white-space: pre-wrap; word-break: break-all;">@{{ accessPackageConfig }}</pre>
          </div>
        </div>
        <div class="d-flex justify-content-end gap-2">
          <el-button @click="copyAccessPackage">{{ __('admin/setting.mcp_copy_access_package') }}</el-button>
          <el-button type="primary" @click="showApiKeyDialog = false; goBack()">{{ __('common.confirm') }}</el-button>
        </div>
      </el-dialog>

      <el-form ref="form" :rules="rules" :model="form" label-width="120px">
        <el-form-item label="{{ __('common.name') }}" prop="name">
          <el-input v-model="form.name" size="small" class="w-max-400" placeholder="{{ __('common.name') }}"></el-input>
        </el-form-item>

        <el-form-item label="{{ __('admin/setting.rate_limit') }}" prop="rate_limit">
          <el-input v-model.number="form.rate_limit" size="small" class="w-max-400" type="number" placeholder="100" min="1"></el-input>
          <div class="help-text font-size-12 lh-base mt-1">{{ __('admin/setting.rate_limit_help') }}</div>
        </el-form-item>

        <el-form-item label="{{ __('common.expires_at') }}">
          <el-date-picker v-model="form.expires_at" size="small" type="date" placeholder="{{ __('common.expires_at') }}"></el-date-picker>
        </el-form-item>

        <el-form-item label="{{ __('admin/setting.allowed_tools') }}">
          <div class="allowed-tools-selector">
            <!-- 搜索框 + 全选 -->
            <div class="d-flex align-items-center justify-between mb-3">
              <div style="flex:1;max-width:300px;">
                <el-input
                  v-model="toolSearch"
                  placeholder="{{ __('admin/setting.search_tools_placeholder') }}"
                  size="small"
                  clearable
                ></el-input>
              </div>
              <button
                type="button"
                class="btn btn-link text-gray-600 p-0"
                style="font-size: 13px; text-decoration: none;"
                @click="toggleSelectAllTools"
              >
                <i class="bi" :class="selectedAllTools ? 'bi-check2-square' : 'bi-square'"></i>
                @{{ selectedAllTools ? labels.deselect_all : labels.select_all }}
              </button>
            </div>

            <!-- 已选数量徽标 -->
            <div class="mb-3">
              <span class="badge" :class="form.allowed_tools.length > 0 ? 'bg-primary' : 'bg-light text-dark'">
                @{{ form.allowed_tools.length }} / @{{ totalToolsCount }} {{ __('admin/setting.selected') }}
              </span>
              <span class="text-xs text-gray-400 ml-2">{{ __('admin/setting.allowed_tools_help') }}</span>
            </div>

            <!-- 分组工具列表 -->
            <div class="tool-groups" style="max-height:400px;overflow-y:auto;border:1px solid #e5e7eb;border-radius:6px;">
              <div v-if="filteredToolGroups.length === 0" class="text-center py-8 text-gray-400">
                <i class="bi bi-search" style="font-size:24px;"></i>
                <p class="mt-2 mb-0">{{ __('admin/setting.no_tools_found') }}</p>
              </div>
              <div v-for="group in filteredToolGroups" :key="group.id" class="tool-group">
                <!-- 分组标题 -->
                <div class="tool-group-header">
                  <div class="d-flex align-items-center gap-2" style="flex:1;">
                    <input
                      type="checkbox"
                      class="group-checkbox"
                      :checked="group.selectedCount === group.tools.length && group.tools.length > 0"
                      @click.stop="toggleSelectGroup(group)"
                    >
                    <span class="tool-group-name" @click="toggleGroup(group.id)" style="cursor:pointer;flex:1;">@{{ group.name }}</span>
                    <span class="badge bg-light text-dark">@{{ group.selectedCount }}/@{{ group.tools.length }}</span>
                  </div>
                  <i class="bi ml-2" :class="collapsedGroups[group.id] ? 'bi-chevron-right' : 'bi-chevron-down'" @click="toggleGroup(group.id)" style="cursor:pointer;"></i>
                </div>
                <!-- 分组工具列表 -->
                <div v-show="!collapsedGroups[group.id]" class="tool-group-body">
                  <label
                    v-for="tool in group.tools"
                    :key="tool.id"
                    class="tool-item"
                    :class="{ 'tool-item-selected': form.allowed_tools.includes(tool.id) }"
                  >
                    <input
                      type="checkbox"
                      :value="tool.id"
                      v-model="form.allowed_tools"
                      class="tool-checkbox"
                    >
                    <div class="tool-info">
                      <span class="tool-name">@{{ tool.name }}</span>
                      <span v-if="tool.description" class="tool-desc">@{{ tool.description }}</span>
                    </div>
                  </label>
                </div>
              </div>
            </div>
          </div>
        </el-form-item>

        <el-form-item class="mt-5">
          <el-button type="primary" @click="submitForm" :loading="submitting">{{ __('common.save') }}</el-button>
          <el-button @click="goBack">{{ __('common.cancel') }}</el-button>
        </el-form-item>
      </el-form>
    </div>
  </div>
@endsection

@push('footer')
  <style>
    .allowed-tools-selector .tool-groups { background: #fafbfc; }
    .allowed-tools-selector .tool-group-header {
      display: flex; align-items: center; gap: 6px;
      padding: 8px 12px; cursor: pointer; user-select: none;
      background: #f3f4f6; border-bottom: 1px solid #e5e7eb;
      font-weight: 600; font-size: 13px; color: #374151;
      transition: background 0.15s;
    }
    .allowed-tools-selector .tool-group-header:hover { background: #e5e7eb; }
    .allowed-tools-selector .group-checkbox { flex-shrink: 0; cursor: pointer; width: 16px; height: 16px; }
    .allowed-tools-selector .tool-group-name { flex: 1; }
    .allowed-tools-selector .tool-group-body { padding: 4px 0; }
    .allowed-tools-selector .tool-item {
      display: flex; align-items: flex-start; gap: 8px;
      padding: 6px 12px 6px 16px; cursor: pointer;
      transition: background 0.12s; border-radius: 4px; margin: 2px 8px;
    }
    .allowed-tools-selector .tool-item:hover { background: #e8f0fe; }
    .allowed-tools-selector .tool-item-selected { background: #dbeafe; }
    .allowed-tools-selector .tool-checkbox { margin-top: 2px; flex-shrink: 0; cursor: pointer; }
    .allowed-tools-selector .tool-info { flex: 1; min-width: 0; }
    .allowed-tools-selector .tool-name { font-size: 13px; font-weight: 500; color: #1f2937; display: block; }
    .allowed-tools-selector .tool-desc { font-size: 11px; color: #6b7280; display: block; margin-top: 1px;
      overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  </style>
  <script>
    var app = new Vue({
      el: '#mcp-api-key-form-app',

      data: {
        apiKeyData: @json($apiKeyData),
        toolGroups: [],
        toolSearch: '',
        collapsedGroups: {},
        submitting: false,
        showApiKeyDialog: false,
        generatedApiKey: '',
        accessPackageConfig: '',
        form: {
          name: '',
          rate_limit: 100,
          expires_at: '',
          allowed_tools: [],
        },

        labels: {
          select_all: '{{ __('common.select_all') }}',
          deselect_all: '{{ __('common.deselect_all') }}',
        },

        rules: {
          name: [{required: true, message: '{{ __('common.error_required', ['name' => __('common.name')]) }}', trigger: 'blur'}],
        },
      },

      computed: {
        totalToolsCount() {
          return this.toolGroups.reduce((sum, g) => sum + g.tools.length, 0);
        },
        selectedAllTools() {
          const total = this.totalToolsCount;
          if (total === 0 || this.form.allowed_tools.length === 0) return false;
          return this.form.allowed_tools.length >= total;
        },
        filteredToolGroups() {
          const keyword = this.toolSearch.trim().toLowerCase();
          if (!keyword) {
            return this.toolGroups.map(g => ({
              ...g,
              tools: g.tools,
              selectedCount: g.tools.filter(t => this.form.allowed_tools.includes(t.id)).length,
            }));
          }
          return this.toolGroups
            .map(g => ({
              ...g,
              tools: g.tools.filter(t =>
                t.name.toLowerCase().includes(keyword) ||
                (t.description && t.description.toLowerCase().includes(keyword))
              ),
            }))
            .filter(g => g.tools.length > 0)
            .map(g => ({
              ...g,
              selectedCount: g.tools.filter(t => this.form.allowed_tools.includes(t.id)).length,
            }));
        },
      },

      mounted() {
        this.loadAvailableTools().then(() => {
          this.initForm();
        }).catch((err) => {
          console.error('Failed to load tools:', err);
          this.initForm();
        });
      },

      methods: {
        initForm() {
          if (this.apiKeyData) {
            this.form.id = this.apiKeyData.id;
            this.form.name = this.apiKeyData.name;
            this.form.rate_limit = this.apiKeyData.rate_limit || 100;
            this.form.expires_at = this.apiKeyData.expires_at || '';
            if (this.apiKeyData.allowed_tools === null) {
              this.form.allowed_tools = this.toolGroups.flatMap(g => g.tools.map(t => t.id));
            } else {
              this.form.allowed_tools = Array.isArray(this.apiKeyData.allowed_tools) ? this.apiKeyData.allowed_tools : [];
            }
          }
        },

        async loadAvailableTools() {
          try {
            const res = await $http.get('{{ admin_route('ai.mcp-keys.tools') }}');
            const data = res.data.data || res.data || [];
            this.toolGroups = data.map(g => ({
              ...g,
              selectedCount: 0,
            }));
            if (!this.apiKeyData) {
              this.form.allowed_tools = this.toolGroups.flatMap(g => g.tools.map(t => t.id));
            }
          } catch (e) {
            this.toolGroups = [];
          }
        },

        toggleGroup(groupId) {
          this.$set(this.collapsedGroups, groupId, !this.collapsedGroups[groupId]);
        },

        toggleSelectGroup(group) {
          const allSelected = group.selectedCount === group.tools.length;
          const toolIds = group.tools.map(t => t.id);
          if (allSelected) {
            this.form.allowed_tools = this.form.allowed_tools.filter(id => !toolIds.includes(id));
          } else {
            toolIds.forEach(id => {
              if (!this.form.allowed_tools.includes(id)) {
                this.form.allowed_tools.push(id);
              }
            });
          }
        },

        toggleSelectAllTools() {
          if (this.selectedAllTools) {
            this.form.allowed_tools = [];
          } else {
            this.form.allowed_tools = this.toolGroups.flatMap(g => g.tools.map(t => t.id));
          }
        },

        submitForm() {
          const self = this;
          this.$refs.form.validate((valid) => {
            if (!valid) {
              this.$message.error('{{ __('common.error_form') }}');
              return;
            }

            this.submitting = true;

            const type = this.apiKeyData ? 'put' : 'post';
            const url = this.apiKeyData
              ? '{{ admin_route('ai.mcp-keys.update', ['id' => '__ID__']) }}'.replace('__ID__', this.form.id)
              : '{{ admin_route('ai.mcp-keys.store') }}';

            $http[type](url, this.form).then((res) => {
              this.$message.success(res.message);
              if (!this.apiKeyData && res.data.api_key) {
                this.generatedApiKey = res.data.api_key;
                this.accessPackageConfig = this.buildAccessPackageConfig();
                this.showApiKeyDialog = true;
                this.submitting = false;
              } else {
                setTimeout(() => {
                  window.location.href = '{{ admin_route('ai.mcp-keys.index') }}';
                }, 500);
              }
            }).catch(() => {
              this.submitting = false;
            });
          });
        },

        goBack() {
          window.history.back();
        },

        buildAccessPackageConfig() {
          const url = window.location.origin.replace(/\/$/, '') + '/ai/mcp';
          return JSON.stringify({
            mcpServers: {
              beikeshop: {
                url: url,
                headers: {
                  'X-MCP-API-Key': this.generatedApiKey,
                },
              },
            },
          }, null, 2);
        },

        copyAccessPackage() {
          const text = this.accessPackageConfig || this.buildAccessPackageConfig();
          const fallbackCopy = () => {
            const input = document.createElement('textarea');
            input.value = text;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            document.body.removeChild(input);
            this.$message.success('{{ __('admin/file_manager.copy_success') }}');
          };

          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
              this.$message.success('{{ __('admin/file_manager.copy_success') }}');
            }).catch(() => {
              fallbackCopy();
            });
            return;
          }

          fallbackCopy();
        },
      },
    })
  </script>
@endpush
