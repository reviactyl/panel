<?php

use App\Facades\Activity;
use App\Facades\LogBatch;
use App\Facades\LogTarget;
use Illuminate\Support\Facades\Facade;
use Laracasts\Utilities\JavaScript\JavaScriptFacade;
use Prologue\Alerts\Facades\Alert;

return [
    /*
    |--------------------------------------------------------------------------
    | Application Version
    |--------------------------------------------------------------------------
    | This value is set when creating a Reviactyl release. You should not
    | change this value if you are not maintaining your own internal versions.
    */

    'version' => '26.11.01',

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Reviactyl'),

    /*
    |--------------------------------------------------------------------------
    | Application Logo
    |--------------------------------------------------------------------------
    |
    | This value is the logo of your application. This value is used when the
    | framework needs to place the application's logo in a notification or
    | any other location as required by the application or its packages.
    |
    */

    'logo' => env('APP_LOGO', '/reviactyl/logo.png'),

    /*
    |--------------------------------------------------------------------------
    | Application Icon
    |--------------------------------------------------------------------------
    |
    | This value is the icon of your application. This value is used when the
    | framework needs to place the application's icon in a notification or
    | any other location as required by the application or its packages.
    */

    'icon' => env('APP_ICON', '/favicons/favicon.ico'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    // Keep generated asset URLs pinned to the public app URL in proxied environments.
    'asset_url' => env('ASSET_URL', env('APP_URL', 'http://localhost')),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    'fileEditor' => 'mo',

    /*
    |--------------------------------------------------------------------------
    | Application PWA Configuration
    |--------------------------------------------------------------------------
    |
    | Enables or Disables Progressive Web App.
    |
    */

    'pwa' => env('PWA_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | API Docs Configuration
    |--------------------------------------------------------------------------
    |
    | Enables or Disables API Docs Pages.
    |
    */

    'disable_api_docs' => env('DISABLE_API_DOCS', false),

    /*
    |--------------------------------------------------------------------------
    | Application User Avatars
    |--------------------------------------------------------------------------
    |
    | Default Avatar to use for user profile, logs, etc.
    |
    */

    'avatar' => 'gravatar',

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Exception Reporter Configuration
    |--------------------------------------------------------------------------
    |
    | If you're encountering weird behavior with the Panel and no exceptions
    | are being logged try changing the environment variable below to be true.
    | This will override the default "don't report" behavior of the Panel and log
    | all exceptions. This will be quite noisy.
    |
    */

    'exceptions' => [
        'report_all' => env('APP_REPORT_ALL_EXCEPTIONS', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Class Aliases
    |--------------------------------------------------------------------------
    |
    | This array of class aliases will be registered when this application
    | is started. However, feel free to register as many as you wish as
    | the aliases are "lazy" loaded, so they don't hinder performance.
    |
    */

    'aliases' => Facade::defaultAliases()->merge([
        'Alert' => Alert::class,
        'Carbon' => Carbon\Carbon::class,
        'JavaScript' => JavaScriptFacade::class,

        // Custom Facades
        'Activity' => Activity::class,
        'LogBatch' => LogBatch::class,
        'LogTarget' => LogTarget::class,
    ])->toArray(),
];
