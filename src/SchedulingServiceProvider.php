<?php

namespace LaveroAdmin\Admin\Scheduling;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class SchedulingServiceProvider extends ServiceProvider
{
    /**
     * {@inheritdoc}
     */
    public function boot()
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'lavero-admin-scheduling');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'lavero-admin-scheduling');

        $this->registerPublishing();

        Scheduling::boot();

        $this->app->booted(function () {
            if (!$this->app->runningInConsole()) {
                return;
            }

            try {
                $disabled = Cache::get('lavero_scheduling_disabled', []);
                if (empty($disabled) || !is_array($disabled)) {
                    return;
                }

                $schedule = $this->app->make(Schedule::class);
                foreach ($schedule->events() as $event) {
                    $key = $event->command ?? $event->description ?? '';
                    $event->when(static fn () => !in_array($key, $disabled, true));
                }
            } catch (\Throwable $e) {
            }
        });
    }

    /**
     * Register publishable resources for safe customization.
     *
     * @return void
     */
    protected function registerPublishing()
    {
        $langPath = function_exists('lang_path')
            ? lang_path('vendor/lavero-admin-scheduling')
            : resource_path('lang/vendor/lavero-admin-scheduling');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/lavero-admin-scheduling'),
        ], 'lavero-admin-scheduling-views');

        $this->publishes([
            __DIR__.'/../resources/lang' => $langPath,
        ], 'lavero-admin-scheduling-lang');
    }
}
