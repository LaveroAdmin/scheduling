<?php

namespace LaveroAdmin\Admin\Scheduling;

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Support\Str;
use LaveroAdmin\Admin\Admin;
use LaveroAdmin\Admin\Extension;

class Scheduling extends Extension
{
    /**
     * @var string out put file for command.
     */
    protected $sendOutputTo;

    /**
     * Get all events in console kernel.
     *
     * @return array
     */
    protected function getKernelEvents()
    {
        app()->make('Illuminate\Contracts\Console\Kernel');
        $events = app()->make('Illuminate\Console\Scheduling\Schedule')->events();

        return $events;
    }

    /**
     * Get all formatted tasks.
     *
     * @throws \Exception
     *
     * @return array
     */
    public function getTasks()
    {
        $tasks = [];

        foreach ($this->getKernelEvents() as $event) {
            $tasks[] = [
                'task'          => $this->formatTask($event),
                'expression'    => $event->expression,
                'nextRunDate'   => $event->nextRunDate()->format('Y-m-d H:i:s'),
                'description'   => $event->description,
                'readable'      => CronSchedule::fromCronString($event->expression)->asNaturalLanguage(),
            ];
        }

        return $tasks;
    }

    /**
     * Format a giving task.
     *
     * @param $event
     *
     * @return array
     */
    protected function formatTask($event)
    {
        if ($event instanceof CallbackEvent) {
            return [
                'type' => 'closure',
                'name' => 'Closure',
            ];
        }

        //$event->command = str_replace("'", "", $event->command);

        if (Str::contains($event->command, '\'artisan\'')) {
            $exploded = explode(' ', $event->command);

            return [
                'type' => 'artisan',
                'name' => 'artisan '.implode(' ', array_slice($exploded, 2)),
            ];
        }

        if (PHP_OS_FAMILY === 'Windows' && Str::contains($event->command, '"artisan"')) {
            $exploded = explode(' ', $event->command);

            return [
                'type' => 'artisan',
                'name' => 'artisan '.implode(' ', array_slice($exploded, 2)),
            ];
        }

        return [
            'type' => 'command',
            'name' => $event->command,
        ];
    }

    /**
     * Run specific task.
     *
     * @param int $id
     *
     * @return string
     */
    public function runTask($id)
    {
        $index = filter_var($id, FILTER_VALIDATE_INT);
        if ($index === false || $index < 1) {
            throw new \InvalidArgumentException('Invalid task identifier.');
        }

        $events = $this->getKernelEvents();
        if (!isset($events[$index - 1])) {
            throw new \OutOfBoundsException("Task [{$index}] not found.");
        }

        /** @var \Illuminate\Console\Scheduling\Event $event */
        $event = $events[$index - 1];

        $disabled = \Illuminate\Support\Facades\Cache::get('lavero_scheduling_disabled', []);
        $formatted = $this->formatTask($event);
        $taskName = (string) ($formatted['name'] ?? '');
        if (is_array($disabled) && (in_array((string) $index, $disabled, true) || ($taskName !== '' && in_array($taskName, $disabled, true)))) {
            throw new \RuntimeException('This task is currently disabled.');
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $event->command = Str::of($event->command)->replace('php-cgi.exe', 'php.exe');
        }

        $outputFile = tempnam(sys_get_temp_dir(), 'lavero_sched_');
        if ($outputFile === false) {
            throw new \RuntimeException('Unable to create temporary output file.');
        }

        $this->sendOutputTo = $outputFile;
        $event->sendOutputTo($outputFile);

        try {
            $event->run(app());

            return $this->readOutput();
        } finally {
            if (is_file($outputFile)) {
                @unlink($outputFile);
            }
            $this->sendOutputTo = null;
        }
    }

    /**
     * @return string
     */
    protected function getOutputTo()
    {
        if (!$this->sendOutputTo) {
            $this->sendOutputTo = storage_path('app/task-schedule.output');
        }

        return $this->sendOutputTo;
    }

    /**
     * Read output info from output file.
     *
     * @return string
     */
    protected function readOutput()
    {
        return file_get_contents($this->getOutputTo());
    }

    /**
     * Bootstrap this package.
     *
     * @return void
     */
    public static function boot()
    {
        static::registerRoutes();

        Admin::extend('scheduling', __CLASS__);
    }

    /**
     * Register routes for LaveroAdmin.
     *
     * @return void
     */
    protected static function registerRoutes()
    {
        parent::routes(function ($router) {
            /* @var \Illuminate\Routing\Router $router */
            $router->get('scheduling', 'LaveroAdmin\Admin\Scheduling\SchedulingController@index')->name('scheduling-index');
            $router->post('scheduling/run', 'LaveroAdmin\Admin\Scheduling\SchedulingController@runEvent')->name('scheduling-run');
            $router->post('scheduling/toggle', 'LaveroAdmin\Admin\Scheduling\SchedulingController@toggle')->name('scheduling-toggle');
        });
    }

    /**
     * {@inheritdoc}
     */
    public static function import()
    {
        parent::createMenu('Scheduling', 'scheduling', 'icon-clock');

        parent::createPermission('Scheduling', 'ext.scheduling', 'scheduling*');
    }
}
