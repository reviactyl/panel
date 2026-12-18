<?php

namespace App\Providers;

use BladeUI\Icons\Components\Svg;
use BladeUI\Icons\Factory;
use BladeUI\Icons\IconsManifest;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class BladeServiceProvider extends ServiceProvider
{
    private bool $iconsRegistered = false;

    public function register(): void
    {
        // Compiled views and JSON responses need no scan of the installed SVG sets.
        if (($this->app->runningInConsole() && ! $this->app->runningUnitTests()) || config('blade-icons.components.disabled')) {
            return;
        }

        config(['blade-icons.components.disabled' => true]);
        $this->app->afterResolving(Factory::class, static fn () => config(['blade-icons.components.disabled' => false]));
        $this->app->make('blade.compiler')->prepareStringsForCompilationUsing(function (string $template) {
            if (str_contains($template, '<x-') || str_contains($template, '<x:')) {
                $this->registerIconComponents();
            }

            return $template;
        });

        // Dynamic components resolve their alias at render time, even in cached views.
        $this->callAfterResolving('view', function ($views) {
            $views->creator('*', function (View $view) {
                if (! str_starts_with($view->name(), 'templates.') && $view->name() !== 'layouts.scripts') {
                    $this->registerIconComponents();
                }
            });
        });
    }

    private function registerIconComponents(): void
    {
        if ($this->iconsRegistered) {
            return;
        }

        $sets = $this->app->make(Factory::class)->all();
        $compiler = $this->app->make('blade.compiler');
        foreach ($this->app->make(IconsManifest::class)->getManifest($sets) as $set => $paths) {
            foreach ($paths as $icons) {
                foreach ($icons as $icon) {
                    $compiler->component(Svg::class, $icon, $sets[$set]['prefix'] ?? '');
                }
            }
        }

        $this->iconsRegistered = true;
    }

    /**
     * Perform post-registration booting of services.
     */
    public function boot(): void
    {
        $this->app->make('blade.compiler')
            ->directive('datetimeHuman', function ($expression) {
                return "<?php echo \Carbon\CarbonImmutable::createFromFormat(\Carbon\CarbonImmutable::DEFAULT_TO_STRING_FORMAT, $expression)->setTimezone(config('app.timezone'))->toDateTimeString(); ?>";
            });
    }
}
