@extends('layouts.mail')

@section('content')
  <tbody>
  <tr style="font-weight:300">
    <td style="width:3.2%;max-width:30px;"></td>
    <td style="max-width:480px;text-align:left;">
      <h1 style="font-size: 20px; line-height: 36px; margin: 0px 0px 22px;">
        {{ __('front/mail.retrieve_password_title') }}
      </h1>
      <p style="line-height: 24px; margin: 6px 0px 0px; overflow-wrap: break-word; word-break: break-all;">
          <span style="color: rgb(51, 51, 51); font-size: 14px;">{{ __('front/mail.retrieve_password_text') }}
          </span>
      </p>
      <p style="line-height: 24px; margin: 6px 0px 0px; overflow-wrap: break-word; word-break: break-all;">
          <span style="color: rgb(51, 51, 51); font-size: 14px;">{{ __('front/forgotten.verification_code') }}:
            <span style="font-weight: bold;">{{ $code }}</span>
          </span>
      </p>
      {{-- Build the button from the configured APP_URL, not the request:
           a forged Host header must not be able to redirect the reset link
           (carrying the one-time code) to an attacker's domain. --}}
      <p style="font-size: 14px; color: rgb(51, 51, 51); line-height: 24px; margin: 6px 0px 0px; word-wrap: break-word; word-break: break-all;">
        @php
            // Prefer the unprefixed path when it exists (hide_url_locale
            // deployments); fall back to the locale-prefixed front route.
            $resetPath = $is_admin
                ? (\Illuminate\Support\Facades\Route::has('panel.forgotten.index') ? route('panel.forgotten.index', [], false) : '/panel')
                : (\Illuminate\Support\Facades\Route::has('front.forgotten.index')
                    ? route('front.forgotten.index', [], false)
                    : front_route('forgotten.index', [], false));
        @endphp
        <a href="{{ rtrim(config('app.url'), '/').$resetPath }}?code={{ $code }}&email={{ $email }}"
           title=""
           style="font-size: 16px; line-height: 45px; display: block; background-color: {{ mail_accent_color() }}; color: rgb(255, 255, 255); text-align: center; text-decoration: none; margin-top: 20px; border-radius: 3px;">
          {{ __('front/mail.retrieve_password_btn') }}
        </a>
      </p>
      <dl style="font-size: 14px; color: rgb(51, 51, 51); line-height: 18px;">
        <dd style="margin: 0px 0px 6px; padding: 0px; font-size: 12px; line-height: 22px;">
          <p style="font-size: 14px; line-height: 26px; word-wrap: break-word; word-break: break-all; margin-top: 32px;">
            <strong>{{ front_store_name() }}</strong>
            </p>
          </dd>
        </dl>
      </td>
      <td style="width:3.2%;max-width:30px;"></td>
    </tr>
  </tbody>
@endsection