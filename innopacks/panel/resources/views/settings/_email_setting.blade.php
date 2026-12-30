<!-- Email Settings -->
<div class="tab-pane fade" id="tab-setting-email">
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="card-title mb-0">{{ __('panel/setting_email.mail_appearance') }}</h5>
      <p class="text-muted small mb-0">{{ __('panel/setting_email.mail_appearance_desc') }}</p>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6">
          <label class="form-label">{{ __('panel/setting_email.mail_accent_color') }}</label>
          <div class="d-flex align-items-center gap-2">
            <input type="color" id="mail-accent-picker" class="form-control form-control-color"
                   value="{{ mail_accent_color() }}" title="{{ __('panel/setting_email.mail_accent_color') }}">
            <input type="text" name="mail_accent_color" class="form-control"
                   value="{{ old('mail_accent_color', mail_accent_color()) }}"
                   placeholder="#944FE8" maxlength="7">
          </div>
          <p class="text-muted small mb-0 mt-1">{{ __('panel/setting_email.mail_accent_color_desc') }}</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Email Engine Settings -->
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="card-title mb-0">{{ __('panel/setting_email.email_settings') }}</h5>
      <p class="text-muted small mb-0">{{ __('panel/setting_email.email_settings_desc') }}</p>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-12">
          <x-common-form-select title="{{ __('panel/setting_email.email_engine') }}" name="email_engine"
                              :options="$mail_engines" key="code" label="name" :emptyOption="false"
                              value="{{ old('email_engine', system_setting('email_engine')) }}" required
                              placeholder="{{ __('panel/setting_email.email_engine') }}"/>
        </div>
      </div>

      <div class="engine smtp d-none">
        <div class="row">
          <div class="col-md-6">
            <x-common-form-input title="{{ __('panel/setting_email.smtp_host') }}" name="smtp_host"
                               value="{{ old('smtp_host', system_setting('smtp_host')) }}"
                               placeholder="{{ __('panel/setting_email.smtp_host') }}"/>
          </div>
          <div class="col-md-6">
            <x-common-form-input title="{{ __('panel/setting_email.smtp_port') }}" name="smtp_port"
                               value="{{ old('smtp_port', system_setting('smtp_port')) }}"
                               placeholder="{{ __('panel/setting_email.smtp_port') }}"/>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6">
            <x-common-form-input title="{{ __('panel/setting_email.smtp_username') }}"
                               name="smtp_username"
                               value="{{ old('smtp_username', system_setting('smtp_username')) }}"
                               placeholder="{{ __('panel/setting_email.smtp_username') }}"/>
          </div>
          <div class="col-md-6">
            <x-common-form-input type="password" title="{{ __('panel/setting_email.smtp_password') }}"
                               name="smtp_password"
                               value="{{ old('smtp_password', system_setting('smtp_password')) }}"
                               placeholder="{{ __('panel/setting_email.smtp_password') }}"/>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6">
            <x-common-form-input title="{{ __('panel/setting_email.mail_from_address') }}" name="mail_from_address"
                               value="{{ old('mail_from_address', system_setting('mail_from_address')) }}"
                               placeholder="{{ __('panel/setting_email.mail_from_address_placeholder') }}"/>
            <p class="text-muted small mb-0 mt-1">{{ __('panel/setting_email.mail_from_address_desc') }}</p>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6">
            @php($emailEncryptionType=[["code"=>"SSL","name"=>"SSL","value"=>"SSL"],["code"=>"TLS","name"=>"TLS","value"=>"TLS"],])
            <x-common-form-select title="{{ __('panel/setting_email.smtp_encryption') }}"
                                name="smtp_encryption" :options="$emailEncryptionType" key="code"
                                label="name"
                                value="{{ old('smtp_encryption', system_setting('smtp_encryption')) }}"
                                placeholder="{{ __('panel/setting_email.smtp_encryption') }}"/>
          </div>
          <div class="col-md-6">
            <x-common-form-input title="{{ __('panel/setting_email.smtp_timeout') }}" name="smtp_timeout"
                               value="{{ old('smtp_timeout', system_setting('smtp_timeout', 5)) }}"
                               placeholder="{{ __('panel/setting_email.smtp_timeout') }}"/>
          </div>
        </div>

        <!-- Email Test Section -->
        <div class="card mt-4">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
              <i class="bi bi-send"></i> {{ __('panel/setting_email.email_test') }}
            </h5>
            <button type="button" class="btn btn-primary btn-sm" id="email-test-btn" onclick="testEmail()">
              <i class="bi bi-send"></i> {{ __('panel/setting_email.email_test_send') }}
            </button>
          </div>
          <div class="card-body">
            <div class="row align-items-end">
              <div class="col-md-6">
                <label class="form-label">{{ __('panel/setting_email.email_test_recipient') }}</label>
                <input type="text" class="form-control" id="email-test-email"
                       placeholder="{{ __('panel/setting_email.email_test_recipient_placeholder') }}" maxlength="100">
                <p class="text-muted small mb-0 mt-1">{{ __('panel/setting_email.email_test_desc') }}</p>
              </div>
            </div>
            <div class="row mt-3">
              <div class="col-md-12">
                <div id="email-test-result"></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="engine log d-none">
        {{ __('panel/setting_email.log_description') }}
      </div>

      @hookinsert('panel.settings.mail_engines')
    </div>
  </div>

  <!-- Email Notifications -->
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="card-title mb-0">{{ __('panel/setting_email.email_notifications') }}</h5>
      <p class="text-muted small mb-0">{{ __('panel/setting_email.email_notifications_desc') }}</p>
    </div>
    <div class="card-body">
      <input type="hidden" name="email_notifications[]" value="">
      <div class="row">
        <div class="col-md-6">
          <div class="mb-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="email_notifications[]" value="registration" id="registration" {{ in_array('registration', old('email_notifications', system_setting('email_notifications', []))) ? 'checked' : '' }}>
              <label class="form-check-label" for="registration">{{ __('panel/setting_email.registration') }}</label>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="mb-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="email_notifications[]" value="password_reset" id="password_reset" {{ in_array('password_reset', old('email_notifications', system_setting('email_notifications', []))) ? 'checked' : '' }}>
              <label class="form-check-label" for="password_reset">{{ __('panel/setting_email.password_reset') }}</label>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-md-6">
          <div class="mb-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="email_notifications[]" value="new_order" id="new_order" {{ in_array('new_order', old('email_notifications', system_setting('email_notifications', []))) ? 'checked' : '' }}>
              <label class="form-check-label" for="new_order">{{ __('panel/setting_email.new_order') }}</label>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="mb-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="email_notifications[]" value="order_status_update" id="order_status_update" {{ in_array('order_status_update', old('email_notifications', system_setting('email_notifications', []))) ? 'checked' : '' }}>
              <label class="form-check-label" for="order_status_update">{{ __('panel/setting_email.order_status_update') }}</label>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Newsletter Settings -->
  <div class="card">
    <div class="card-header">
      <h5 class="card-title mb-0">{{ __('panel/setting.newsletter_settings') }}</h5>
      <p class="text-muted small mb-0">{{ __('panel/setting.newsletter_settings_desc') }}</p>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-4">
          <div class="mb-4">
            <x-common-form-switch-radio title="{{ __('panel/setting.newsletter_location_footer') }}" name="newsletter_footer_enabled" required
                                    value="{{ old('newsletter_footer_enabled', system_setting('newsletter_footer_enabled', true)) }}"/>
          </div>
        </div>
        <div class="col-md-4">
          <div class="mb-4">
            <x-common-form-switch-radio title="{{ __('panel/setting.newsletter_location_popup') }}" name="newsletter_popup_enabled" required
                                    value="{{ old('newsletter_popup_enabled', system_setting('newsletter_popup_enabled', false)) }}"/>
          </div>
        </div>
        <div class="col-md-4">
          <div class="mb-4">
            <x-common-form-switch-radio title="{{ __('panel/setting.newsletter_location_checkout') }}" name="newsletter_checkout_enabled" required
                                    value="{{ old('newsletter_checkout_enabled', system_setting('newsletter_checkout_enabled', false)) }}"/>
          </div>
        </div>
      </div>

      <h6 class="border-top pt-3 mb-3">{{ __('panel/setting.newsletter_popup_text') }}</h6>
      <div class="row mb-3">
        <div class="col-md-6">
          <x-common-form-switch-radio title="{{ __('panel/setting.newsletter_popup_custom_enabled') }}" name="newsletter_popup_custom_enabled" required
                                  value="{{ old('newsletter_popup_custom_enabled', system_setting('newsletter_popup_custom_enabled', false)) }}"/>
        </div>
      </div>
      <p class="text-muted small mb-3">{{ __('panel/setting.newsletter_popup_content_desc') }}</p>
      <div class="row">
        <div class="col-md-6">
          <x-common-form-input title="{{ __('panel/setting.newsletter_popup_title') }}" name="newsletter_popup_title"
                             :value="old('newsletter_popup_title', system_setting('newsletter_popup_title'))"
                             :multiple="true"
                             placeholder="{{ __('front/newsletter.newsletter') }}"/>
        </div>
        <div class="col-12">
          <x-common-form-textarea title="{{ __('panel/setting.newsletter_popup_content') }}" name="newsletter_popup_content"
                               :value="old('newsletter_popup_content', system_setting('newsletter_popup_content'))"
                               :multiple="true"
                               placeholder="{{ __('front/newsletter.newsletter_desc') }}"/>
        </div>
      </div>

      <h6 class="border-top pt-3 mb-3">{{ __('panel/setting.newsletter_footer_style') }}</h6>
      <div class="row">
        <div class="col-md-4">
          <x-panel::form.row :title="__('panel/setting.newsletter_bg_color')">
            <div class="d-flex align-items-center">
              <input type="color"
                     name="newsletter_bg_color"
                     value="{{ old('newsletter_bg_color', system_setting('newsletter_bg_color', '#667eea')) }}"
                     class="form-control form-control-color me-2"
                     style="width: 60px; height: 38px; cursor: pointer;"
                     oninput="this.nextElementSibling.value = this.value">
              <input type="text"
                     name="newsletter_bg_color_display"
                     value="{{ old('newsletter_bg_color', system_setting('newsletter_bg_color', '#667eea')) }}"
                     class="form-control"
                     style="max-width: 120px;"
                     oninput="this.previousElementSibling.value = this.value"
                     pattern="^#[0-9A-Fa-f]{6}$">
            </div>
          </x-panel::form.row>
        </div>
        <div class="col-md-4">
          <x-panel::form.row :title="__('panel/setting.newsletter_bg_color_end')">
            <div class="d-flex align-items-center">
              <input type="color"
                     name="newsletter_bg_color_end"
                     value="{{ old('newsletter_bg_color_end', system_setting('newsletter_bg_color_end', '#764ba2')) }}"
                     class="form-control form-control-color me-2"
                     style="width: 60px; height: 38px; cursor: pointer;"
                     oninput="this.nextElementSibling.value = this.value">
              <input type="text"
                     name="newsletter_bg_color_end_display"
                     value="{{ old('newsletter_bg_color_end', system_setting('newsletter_bg_color_end', '#764ba2')) }}"
                     class="form-control"
                     style="max-width: 120px;"
                     oninput="this.previousElementSibling.value = this.value"
                     pattern="^#[0-9A-Fa-f]{6}$">
            </div>
          </x-panel::form.row>
        </div>
        <div class="col-md-4">
          <x-panel::form.row :title="__('panel/setting.newsletter_text_color')">
            <div class="d-flex align-items-center">
              <input type="color"
                     name="newsletter_text_color"
                     value="{{ old('newsletter_text_color', system_setting('newsletter_text_color', '#ffffff')) }}"
                     class="form-control form-control-color me-2"
                     style="width: 60px; height: 38px; cursor: pointer;"
                     oninput="this.nextElementSibling.value = this.value">
              <input type="text"
                     name="newsletter_text_color_display"
                     value="{{ old('newsletter_text_color', system_setting('newsletter_text_color', '#ffffff')) }}"
                     class="form-control"
                     style="max-width: 120px;"
                     oninput="this.previousElementSibling.value = this.value"
                     pattern="^#[0-9A-Fa-f]{6}$">
            </div>
          </x-panel::form.row>
        </div>
      </div>
    </div>
  </div>
</div>

@push('footer')
<script>
  $(document).ready(function () {
    let elm = $('select[name="email_engine"]');
    elm.change(function () {
      let selectedValue = $(this).val();
      $('.engine').addClass('d-none');
      if (selectedValue) {
       $('.'+selectedValue).removeClass('d-none');
      }
    });
    elm.trigger('change');

    // Toggle newsletter popup custom title/content fields
    let popupCustomSwitch = $('input[type="checkbox"][name="newsletter_popup_custom_enabled"]');
    function togglePopupCustomFields() {
      let enabled = popupCustomSwitch.prop('checked');
      $('input[name^="newsletter_popup_title"]').prop('disabled', !enabled);
      $('textarea[name^="newsletter_popup_content"]').prop('disabled', !enabled);
    }
    popupCustomSwitch.on('change', togglePopupCustomFields);
    togglePopupCustomFields();
  });

  // Email Test Function — tries the SMTP settings currently on screen
  function testEmail() {
    const $btn = $('#email-test-btn');
    const $result = $('#email-test-result');
    const email = $('#email-test-email').val().trim();

    if (!email) {
      $result.html('<div class="alert alert-danger mb-0"><i class="bi bi-exclamation-circle"></i> {{ __('panel/setting_email.email_test_recipient_required') }}</div>');
      return;
    }

    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> {{ __('panel/setting_email.email_test_sending') }}');
    $result.html('');

    $.ajax({
      url: '{{ panel_route("settings.test_email") }}',
      method: 'POST',
      data: {
        email: email,
        smtp_host: $('input[name="smtp_host"]').val(),
        smtp_port: $('input[name="smtp_port"]').val(),
        smtp_username: $('input[name="smtp_username"]').val(),
        smtp_password: $('input[name="smtp_password"]').val(),
        smtp_encryption: $('select[name="smtp_encryption"]').val(),
        smtp_timeout: $('input[name="smtp_timeout"]').val(),
        mail_from_address: $('input[name="mail_from_address"]').val(),
        _token: '{{ csrf_token() }}'
      },
      success: function(response) {
        if (response.success) {
          $result.html('<div class="alert alert-success mb-0"><i class="bi bi-check-circle"></i> ' + response.message + '</div>');
        } else {
          $result.html('<div class="alert alert-danger mb-0"><i class="bi bi-exclamation-circle"></i> ' + response.message + '</div>');
        }
      },
      error: function(xhr) {
        let message = '{{ __('panel/setting_email.email_test_failed', ['message' => '']) }}';
        if (xhr.responseJSON && xhr.responseJSON.message) {
          message = xhr.responseJSON.message;
        }
        $result.html('<div class="alert alert-danger mb-0"><i class="bi bi-exclamation-circle"></i> ' + message + '</div>');
      },
      complete: function() {
        $btn.prop('disabled', false).html('<i class="bi bi-send"></i> {{ __('panel/setting_email.email_test_send') }}');
      }
    });
  }
</script>
@endpush