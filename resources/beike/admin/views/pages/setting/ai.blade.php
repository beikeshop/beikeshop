@extends('admin::layouts.master')

@section('title', __('admin/common.settings.ai'))

@section('submit-form', 'ai-settings-form')

@section('content-area-class', 'w-max-1200')

@section('page-title-back', admin_route('settings.index'))

@section('head-form-btns', true)

@section('content')
  @if (session('success'))
    <x-admin-alert type="success" msg="{{ session('success') }}" class="mt-4"/>
  @endif
  @if (session('error'))
    <div class="alert alert-danger">
      {!! session('error') !!}
    </div>
  @endif

  <form action="{{ admin_route('settings.store') }}" method="POST" id="ai-settings-form" class="needs-validation" novalidate>
    @csrf
    <input type="hidden" name="return_url" value="{{ url()->full() }}"/>

    @hook('admin.setting.ai.before')

    <div class="card h-min-600">
      <div class="card-body">
        @hook('admin.setting.ai.content.before')

        {{-- Section: 基础设置 --}}
        <h5 class="mb-3">{{ __('admin/setting.ai_basic_settings') }}</h5>
        <p class="text-muted mb-4 font-size-12">配置 AI 助手的基本信息，如名称和图标</p>

        <x-admin-form-input name="ai_agent_name" title="{{ __('admin/setting.ai_agent_name') }}" value="{{ old('ai_agent_name', system_setting('base.ai_agent_name', 'Beike AI')) }}">
          <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ai_agent_name_help') }}</div>
        </x-admin-form-input>

        {{-- AI Agent 图标上传 --}}
        <div class="mb-4">
          <label class="form-label">AI Agent 图标</label>
          <div class="d-flex align-items-center gap-3">
            <x-admin-form-image :is-remove="true" name="ai_agent_icon" title=""
              :value="old('ai_agent_icon', system_setting('base.ai_agent_icon', ''))">
            </x-admin-form-image>
          </div>
          <div class="help-text font-size-12 lh-base mt-1">上传 AI Agent 图标，将显示在浮动按钮、侧边栏和聊天界面中。建议尺寸 128×128，PNG/SVG 格式。</div>
        </div>

        <hr class="my-4">

        {{-- Section: 功能开关 --}}
        <h5 class="mb-3">{{ __('admin/setting.ai_feature_toggles') }}</h5>
        <p class="text-muted mb-4 font-size-12">{{ __('admin/setting.ai_feature_toggles_desc') }}</p>

        <x-admin-form-switch name="ai_enabled_admin" title="{{ __('admin/setting.ai_enabled_admin') }}" value="{{ old('ai_enabled_admin', system_setting('base.ai_enabled_admin', 1)) }}">
          <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ai_enabled_admin_help') }}</div>
        </x-admin-form-switch>

        <x-admin-form-switch name="ai_suggest_enabled" title="{{ __('admin/setting.ai_suggest_enabled') }}" value="{{ old('ai_suggest_enabled', system_setting('base.ai_suggest_enabled', 1)) }}">
          <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ai_suggest_enabled_help') }}</div>
        </x-admin-form-switch>

        <hr class="my-4">

        {{-- Section: 模型配置 --}}
        <h5 class="mb-3">{{ __('admin/setting.ai_model_settings') }}</h5>
        <p class="text-muted mb-3 font-size-12 ai-section-desc">{{ __('admin/setting.ai_model_settings_desc') }}</p>
        <div class="alert alert-info py-3 px-3 mb-4 ai-section-desc">
          <div>自定义提供商协议为 <strong>OpenAI Chat Completions API</strong>，请求地址应填写 API Base URL。</div>
        </div>

        @php
          $currentProvider = old('ai_provider', system_setting('base.ai_provider', ''));
        @endphp

        <x-admin-form-select title="{{ __('admin/setting.ai_provider') }}" name="ai_provider" id="ai-provider"
          :value="$currentProvider"
          :options="[]"
          key="value" label="label">
          <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ai_provider_help') }}</div>
        </x-admin-form-select>

        <x-admin-form-input name="ai_api_key" title="{{ __('admin/setting.ai_api_key') }}" value="{{ old('ai_api_key', system_setting('base.ai_api_key', '')) }}" id="ai-api-key">
          <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ai_api_key_help') }}</div>
        </x-admin-form-input>

        <div id="ai-custom-provider-fields" style="display:none;">
          <x-admin-form-input name="ai_custom_name" title="{{ __('admin/setting.ai_custom_name') }}" value="{{ old('ai_custom_name', system_setting('base.ai_custom_name', '')) }}">
            <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ai_custom_name_help') }}</div>
          </x-admin-form-input>
        </div>

        @php($aiTestButton = '<button type="button" class="btn btn-outline-secondary" id="ai-test-connection" onclick="testAiConnection()">' . e(__('admin/setting.ai_connection_test')) . '</button>')
        <x-admin-form-input name="ai_model" title="AI 模型 ID" value="{{ old('ai_model', system_setting('base.ai_model', '')) }}" id="ai-model-input" :group-right="$aiTestButton" groupContentIsHtml="true">
          <div class="help-text font-size-12 lh-base">请直接填写当前提供商要使用的单个模型 ID，例如 qwen-plus、deepseek-chat。模型 ID 将原样发送给 OpenAI Chat Completions API。</div>
        </x-admin-form-input>

        {{-- API 端点地址 --}}
        <div id="ai-endpoint-row" class="ai-endpoint-row" style="display:none;">
          <x-admin-form-input name="ai_api_endpoint" title="{{ __('admin/setting.ai_api_endpoint') }}" value="{{ old('ai_api_endpoint', system_setting('base.ai_api_endpoint', '')) }}">
            <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ai_api_endpoint_help') }}</div>
          </x-admin-form-input>
        </div>

        {{-- Section: 限制设置 --}}
        <h5 class="mb-3">{{ __('admin/setting.ai_limit_settings') }}</h5>
        <p class="text-muted mb-4 font-size-12">{{ __('admin/setting.ai_limit_settings_desc') }}</p>

        <x-admin-form-input name="ai_message_max_length" title="{{ __('admin/setting.ai_message_max_length') }}" value="{{ old('ai_message_max_length', system_setting('base.ai_message_max_length', 500)) }}" type="number">
          <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ai_message_max_length_help') }}</div>
        </x-admin-form-input>

        @hook('admin.setting.ai.content.after')

        <button type="submit" class="btn btn-primary d-none mt-4">{{ __('common.submit') }}</button>
      </div>
    </div>

    @hook('admin.setting.ai.after')
  </form>

  <script>
    // 提供商模型列表（从 API 动态加载）
    let providerModels = {};
    let providerUrls = {};
    let allProviders = [];

    function normalizeProviderModels(models) {
      if (Array.isArray(models)) {
        return models
          .map(model => {
            if (typeof model === 'string') {
              return {
                value: model,
                label: model,
              };
            }

            if (model && typeof model === 'object') {
              const value = model.value || model.id || model.name || '';
              const label = model.label || model.name || value;

              if (!value) {
                return null;
              }

              return { value, label };
            }

            return null;
          })
          .filter(Boolean);
      }

      if (models && typeof models === 'object') {
        return Object.entries(models).map(([value, label]) => ({
          value,
          label: label || value,
        }));
      }

      return [];
    }

    function replaceSelectOptions(select, options) {
      if (!select) {
        return;
      }

      select.replaceChildren();

      options.forEach(option => {
        const value = String(option.value ?? '');
        const label = String(option.label ?? value);
        select.add(new Option(label, value));
      });
    }

    // 从 API 加载提供商列表
    function loadProviders() {
      fetch('{{ admin_route('ai.providers.index') }}')
        .then(res => res.json())
        .then(res => {
          if (res.success && res.data) {
            allProviders = Object.entries(res.data).map(([key, val]) => ({
              value: key,
              label: val.name,
              url: val.url || '',
              models: normalizeProviderModels(val.models),
            }));

            allProviders.forEach(p => {
              providerModels[p.value] = p.models;
              providerUrls[p.value] = p.url || '';
            });

            // 更新下拉选项
            const providerSelect = document.getElementById('ai-provider');
            if (providerSelect) {
              replaceSelectOptions(providerSelect, allProviders);

              // 恢复当前选中的提供商
              const currentProvider = '{{ $currentProvider }}';
              if (currentProvider && allProviders.some(p => p.value === currentProvider)) {
                providerSelect.value = currentProvider;
              } else if (allProviders.length > 0) {
                // 如果当前值不在列表中，选中第一个
                providerSelect.value = allProviders[0].value;
              }

              updateModelOptions();
            }
          }
        })
        .catch(err => {
          console.warn('加载提供商列表失败:', err);
        });
    }

    function updateModelOptions() {
      const provider = document.getElementById('ai-provider').value;
      const endpointRow = document.getElementById('ai-endpoint-row');
      const customProviderFields = document.getElementById('ai-custom-provider-fields');

      // 自定义提供商需要额外的名称和 endpoint；模型列表对所有提供商开放
      if (provider === 'custom') {
        endpointRow.style.display = 'block';
        customProviderFields.style.display = 'block';
      } else {
        endpointRow.style.display = 'none';
        customProviderFields.style.display = 'none';
        const endpointInput = endpointRow.querySelector('input[name="ai_api_endpoint"]');
        if (endpointInput) {
          endpointInput.value = '';
        }
      }

      // 模型由客户直接填写，不再根据 Provider 渲染预设下拉选项。
    }

    function toggleApiKeyVisibility() {
      const input = document.querySelector('input[name="ai_api_key"]');
      const icon = document.getElementById('api-key-toggle-icon');
      if (!input || !icon) return;
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
      }
    }

    async function testAiConnection() {
      const button = document.getElementById('ai-test-connection');
      const provider = document.getElementById('ai-provider')?.value || '';
      const model = document.getElementById('ai-model-input')?.value.trim() || '';
      const apiKey = document.querySelector('input[name="ai_api_key"]')?.value || '';
      const apiEndpoint = document.querySelector('input[name="ai_api_endpoint"]')?.value || '';

      if (!provider || !model) {
        layer.msg('{{ __('admin/setting.ai_connection_select_model') }}', {icon: 0});
        return;
      }

      button.disabled = true;
      const originalText = button.textContent;
      button.textContent = '{{ __('admin/setting.ai_connection_testing') }}';

      try {
        const response = await fetch('{{ admin_route('ai.providers.test') }}', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
          },
          body: JSON.stringify({
            provider,
            model,
            api_key: apiKey,
            api_endpoint: provider === 'custom' ? apiEndpoint : ''
          })
        });
        const data = await response.json();
        layer.msg(data.message || (data.success ? '{{ __('admin/setting.ai_connection_success') }}' : '{{ __('admin/setting.ai_connection_failed') }}'), {maxWidth: 400});
      } catch (error) {
        layer.msg('{{ __('admin/setting.ai_connection_failed') }}', {maxWidth: 400});
      } finally {
        button.disabled = false;
        button.textContent = originalText;
      }
    }

    document.getElementById('ai-provider').addEventListener('change', updateModelOptions);

    document.addEventListener('DOMContentLoaded', function() {
      loadProviders();
    });
  </script>
@endsection
