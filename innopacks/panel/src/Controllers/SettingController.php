<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

namespace InnoShop\Panel\Controllers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InnoShop\Aicore\Services\ProviderRegistry;
use InnoShop\Common\Repositories\CatalogRepo;
use InnoShop\Common\Repositories\CategoryRepo;
use InnoShop\Common\Repositories\CurrencyRepo;
use InnoShop\Common\Repositories\MailRepo;
use InnoShop\Common\Repositories\PageRepo;
use InnoShop\Common\Repositories\ProductRepo;
use InnoShop\Common\Repositories\SettingRepo;
use InnoShop\Common\Repositories\SmsRepo;
use InnoShop\Common\Repositories\WeightClassRepo;
use InnoShop\Common\Services\GeoLite2Service;
use InnoShop\Common\Services\SmsService;
use InnoShop\Front\Services\LlmsService;
use InnoShop\Front\Services\RobotsService;
use InnoShop\Panel\Requests\SettingRequest;
use Throwable;

class SettingController
{
    /**
     * @return mixed
     * @throws Exception
     */
    public function index(): mixed
    {
        $data = [
            'locales'               => locales()->toArray(),
            'currencies'            => CurrencyRepo::getInstance()->enabledList()->toArray(),
            'weight_classes'        => WeightClassRepo::getInstance()->withActive()->all()->toArray(),
            'categories'            => CategoryRepo::getInstance()->getTwoLevelCategories(),
            'catalogs'              => CatalogRepo::getInstance()->getTopCatalogs(),
            'pages'                 => PageRepo::getInstance()->withActive()->builder()->get(),
            'mail_engines'          => MailRepo::getInstance()->getEngines(),
            'sms_gateways'          => SmsRepo::getInstance()->getGateways(),
            'sms_repo'              => SmsRepo::getInstance(),
            'geolite2_info'         => (new GeoLite2Service)->getDatabaseInfo(),
            'product_sort_options'  => collect(ProductRepo::getSortOptions())->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->toArray(),
            'product_order_options' => [
                ['value' => 'asc', 'label' => panel_trans('setting.sort_asc')],
                ['value' => 'desc', 'label' => panel_trans('setting.sort_desc')],
            ],
        ];

        if (ai_enabled()) {
            $data['ai_providers']        = app(ProviderRegistry::class)->getUserProviders();
            $data['ai_plugin_providers'] = app(ProviderRegistry::class)->getPluginProviders();
            $data['ai_presets']          = app(ProviderRegistry::class)->getPresets();
            $data['ai_models']           = app(ProviderRegistry::class)->getConfiguredProviders();
        }

        return inno_view('panel::settings.index', $data);
    }

    /**
     * @param  SettingRequest  $request
     * @return mixed
     * @throws Throwable
     */
    public function update(SettingRequest $request): mixed
    {
        $settings = $request->all();
        $tab      = $request->get('tab'); // Get current tab from request

        try {
            // Get old panel_name before update
            $oldAdminName = panel_name();

            // Get the new panel_name from request (before update)
            $newAdminName = ! empty($settings['panel_name']) ? $settings['panel_name'] : 'panel';

            // Update settings
            SettingRepo::getInstance()->updateValues($settings);

            // Reload config so generate() reads fresh values
            load_settings();

            // Regenerate static files
            RobotsService::getInstance()->writeFile();
            LlmsService::getInstance()->writeFile();

            // Build redirect URL manually using the new panel_name
            // Since routes are registered at boot time, we need to manually construct the URL
            $baseUrl    = request()->getSchemeAndHttpHost();
            $settingUrl = $baseUrl.'/'.$newAdminName.'/settings';

            // Add tab parameter if provided
            if ($tab) {
                $settingUrl .= '?tab='.$tab;
            }

            return redirect($settingUrl)
                ->with('instance', $settings)
                ->with('success', common_trans('base.updated_success'));
        } catch (Exception $e) {
            $errorUrl = panel_route('settings.index');
            if ($tab) {
                $errorUrl .= '?tab='.$tab;
            }

            return redirect($errorUrl)->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Test email sending with the SMTP settings currently on screen.
     *
     * The submitted values win over the stored ones, so a fresh SMTP account
     * can be tried before it is saved. Nothing is persisted here.
     *
     * @param  Request  $request
     * @return mixed
     */
    public function testEmail(Request $request): mixed
    {
        $request->validate([
            'email' => 'required|email|max:100',
        ]);

        $recipient  = trim($request->input('email'));
        $host       = trim((string) $this->settingFromRequest($request, 'smtp_host', 'smtp_host'));
        $port       = (int) $this->settingFromRequest($request, 'smtp_port', 'smtp_port', 587);
        $username   = trim((string) $this->settingFromRequest($request, 'smtp_username', 'smtp_username'));
        $password   = (string) $this->settingFromRequest($request, 'smtp_password', 'smtp_password');
        $encryption = strtolower((string) $this->settingFromRequest($request, 'smtp_encryption', 'smtp_encryption'));
        $timeout    = (int) $this->settingFromRequest($request, 'smtp_timeout', 'smtp_timeout', 10);

        // The sender address is optional: fall back to the SMTP username.
        $fromAddress = trim((string) $this->settingFromRequest($request, 'mail_from_address', 'mail_from_address'));
        if ($fromAddress === '') {
            $fromAddress = $username !== '' ? $username : system_setting('email');
        }

        if ($host === '') {
            return response()->json([
                'success' => false,
                'message' => panel_trans('setting_email.email_test_no_host'),
            ], 400);
        }

        try {
            Config::set('mail.default', 'smtp');
            Config::set('mail.mailers.smtp', [
                'transport'  => 'smtp',
                'host'       => $host,
                'port'       => $port,
                'encryption' => $encryption,
                'username'   => $username,
                'password'   => $password,
                'timeout'    => $timeout,
            ]);
            Config::set('mail.from.address', $fromAddress);
            Config::set('mail.from.name', front_store_name());

            // The mailer instance is cached, drop it so the new settings apply.
            $mailManager = app('mail.manager');
            if (method_exists($mailManager, 'purge')) {
                $mailManager->purge('smtp');
            }

            $subject = panel_trans('setting_email.email_test_subject');
            $body    = panel_trans('setting_email.email_test_body', [
                'app'  => front_store_name(),
                'time' => now()->toDateTimeString(),
            ]);

            // Mailer::raw() already sends the message; it returns nothing.
            Mail::raw($body, function ($message) use ($recipient, $subject) {
                $message->to($recipient)->subject($subject);
            });

            Log::info('Email test sent', ['to' => $recipient, 'host' => $host, 'port' => $port]);

            return response()->json([
                'success' => true,
                'message' => panel_trans('setting_email.email_test_success', ['email' => $recipient]),
            ]);
        } catch (Throwable $e) {
            Log::warning('Email test failed', ['to' => $recipient, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => panel_trans('setting_email.email_test_failed', ['message' => $e->getMessage()]),
            ], 400);
        }
    }

    /**
     * Take a value from the request when the field was submitted, otherwise
     * fall back to the stored setting.
     *
     * @param  Request  $request
     * @param  string  $field
     * @param  string  $setting
     * @param  mixed  $default
     * @return mixed
     */
    private function settingFromRequest(Request $request, string $field, string $setting, mixed $default = ''): mixed
    {
        if ($request->has($field)) {
            return $request->input($field);
        }

        return system_setting($setting, $default);
    }

    /**
     * Test SMS sending
     *
     * @param  Request  $request
     * @return mixed
     * @throws Exception
     */
    public function testSms(Request $request): mixed
    {
        $request->validate([
            'calling_code' => 'required|string|max:10',
            'telephone'    => 'required|string|max:20',
            'type'         => 'required|string|in:register,login,reset',
        ]);

        try {
            $smsService = new SmsService;
            $smsService->sendVerificationCode(
                $request->input('calling_code'),
                $request->input('telephone'),
                $request->input('type')
            );

            return response()->json([
                'success' => true,
                'message' => panel_trans('setting.sms_test_success'),
            ]);
        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            // Translate error message with specific error details
            // Use __() helper which handles translation better than trans()
            $translatedMessage = __('common/sms.send_failed', ['message' => $errorMessage]);

            return response()->json([
                'success' => false,
                'message' => $translatedMessage,
            ], 400);
        }
    }

    /**
     * Download GeoLite2 database
     *
     * @param  Request  $request
     * @return mixed
     */
    public function downloadGeoLite2(): mixed
    {
        try {
            $geoLite2Service = new GeoLite2Service;
            $result          = $geoLite2Service->downloadDatabase();

            return response()->json($result);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('panel/setting_geolite2.download_failed', ['error' => $e->getMessage()]),
            ], 400);
        }
    }

    /**
     * Get GeoLite2 database info
     *
     * @return mixed
     */
    public function getGeoLite2Info(): mixed
    {
        try {
            // 清除文件系统缓存，确保获取最新信息
            clearstatcache();

            $geoLite2Service = new GeoLite2Service;
            $info            = $geoLite2Service->getDatabaseInfo();

            return response()->json([
                'success' => true,
                'data'    => $info,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Generate robots.txt or llms.txt preview content.
     *
     * @param  Request  $request
     * @return mixed
     */
    public function generateTxt(Request $request): mixed
    {
        try {
            $type = $request->get('type');
            if ($type === 'robots') {
                $content = RobotsService::getInstance()->generateDefault();
            } elseif ($type === 'llms') {
                $content = LlmsService::getInstance()->generateDefault();
            } else {
                return response()->json(['success' => false, 'message' => 'Invalid type'], 400);
            }

            return response()->json(['success' => true, 'data' => ['content' => $content]]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}
