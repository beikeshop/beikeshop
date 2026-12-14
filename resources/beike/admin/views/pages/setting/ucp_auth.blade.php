@extends('admin::layouts.master')

@section('title', __('admin/setting.ucp_auth_title'))

@section('content-area-class', 'w-max-1200')

@section('page-title-back', admin_route('settings.index'))

@section('page-title-back', admin_route('settings.index'))

@section('head-form-btns', true)

@section('content')
  <form action="{{ admin_route('settings.store') }}" method="POST" id="form-app">
    @csrf
    <input type="hidden" name="return_url" value="{{ url()->full() }}">

    <div class="card h-min-600">
      <div class="card-body">
        <div class="alert alert-info mb-4">
          {{ __('admin/setting.ucp_auth_help') }}
        </div>

        <h5 class="mb-2">{{ __('admin/setting.ucp_auth_intro_title') }}</h5>
        <p class="text-muted mb-3">{{ __('admin/setting.ucp_auth_intro_body') }}</p>

        <h5 class="mb-2">{{ __('admin/setting.ucp_auth_value_title') }}</h5>
        <p class="text-muted mb-3">{{ __('admin/setting.ucp_auth_value_body') }}</p>

        <h5 class="mb-2">{{ __('admin/setting.ucp_auth_flow_title') }}</h5>
        <div class="text-muted mb-3">
          <div>{{ __('admin/setting.ucp_auth_flow_step_1') }}</div>
          <div>{{ __('admin/setting.ucp_auth_flow_step_2') }}</div>
          <div>{{ __('admin/setting.ucp_auth_flow_step_3') }}</div>
          <div>{{ __('admin/setting.ucp_auth_flow_step_4') }}</div>
        </div>

        <div class="mb-4">
          <div class="fw-bold">{{ __('admin/setting.ucp_auth_public_title') }}</div>
          <div class="text-muted">{{ __('admin/setting.ucp_auth_public_items') }}</div>
          <div class="fw-bold mt-2">{{ __('admin/setting.ucp_auth_protected_title') }}</div>
          <div class="text-muted">{{ __('admin/setting.ucp_auth_protected_items') }}</div>
        </div>

        <x-admin-form-switch name="ucp_oauth_enabled" :title="__('admin/setting.ucp_auth_enable')" :value="$ucp_oauth_enabled">
          <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ucp_auth_enable_help') }}</div>
        </x-admin-form-switch>

        <x-admin-form-input name="ucp_oauth_client_id" :title="__('admin/setting.ucp_auth_client_id')" :value="$ucp_oauth_client_id">
          <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ucp_auth_client_id_help') }}</div>
        </x-admin-form-input>

        <x-admin-form-input name="ucp_oauth_client_secret" :title="__('admin/setting.ucp_auth_client_secret')" :value="$ucp_oauth_client_secret">
          <div class="help-text font-size-12 lh-base">{{ __('admin/setting.ucp_auth_client_secret_help') }}</div>
        </x-admin-form-input>

        <div class="d-flex gap-2 mt-3">
          <button type="button" class="btn btn-outline-secondary" id="generate-client-secret">{{ __('admin/setting.ucp_auth_generate') }}</button>
        </div>

        <hr class="my-4">

        <h5 class="mb-2">{{ __('admin/setting.ucp_auth_docs_title') }}</h5>
        <ul class="mb-0">
          @foreach ($docs as $doc)
            <li><a href="{{ $doc['url'] }}" target="_blank" rel="noopener noreferrer">{{ $doc['label'] }}</a></li>
          @endforeach
        </ul>
        </div>
      </div>
    </div>
  </form>
@endsection

@push('footer')
<script>
  $(function () {
    function randomToken(length = 48) {
      const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
      let out = '';
      for (let i = 0; i < length; i++) {
        out += chars.charAt(Math.floor(Math.random() * chars.length));
      }
      return out;
    }

    $('#generate-client-secret').on('click', function () {
      $('input[name="ucp_oauth_client_secret"]').val(randomToken());
      if (!$('input[name="ucp_oauth_client_id"]').val()) {
        $('input[name="ucp_oauth_client_id"]').val('ucp_cli_' + randomToken(24).toLowerCase());
      }
    });
  });
</script>
@endpush
