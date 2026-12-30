<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Treat a blank mail accent color as unset so the default can apply.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('mail_accent_color')) {
            return;
        }

        $color = trim((string) $this->input('mail_accent_color'));
        $this->merge(['mail_accent_color' => $color === '' ? null : $color]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        $rules = [];

        // Validate panel_name if provided - can be empty (nullable), but if provided must be pure letters
        if ($this->has('panel_name')) {
            $rules['panel_name'] = 'nullable|alpha';
        }

        $rules['store_name']   = 'nullable|array';
        $rules['store_name.*'] = 'nullable|string|max:120';

        $rules['store_description']   = 'nullable|array';
        $rules['store_description.*'] = 'nullable|string';

        if ($this->has('mail_accent_color')) {
            $rules['mail_accent_color'] = ['nullable', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'];
        }

        return $rules;
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array
     */
    public function attributes(): array
    {
        return [
            'panel_name'         => panel_trans('setting.panel_name'),
            'mail_accent_color'  => panel_trans('setting_email.mail_accent_color'),
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'panel_name.required' => panel_trans('setting.panel_name_required'),
            'panel_name.alpha'           => panel_trans('setting.panel_name_alpha'),
            'mail_accent_color.regex'    => panel_trans('setting_email.mail_accent_color_invalid'),
        ];
    }
}
