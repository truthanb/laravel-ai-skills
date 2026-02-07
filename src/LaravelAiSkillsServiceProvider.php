<?php

namespace Truthanb\LaravelAiSkills;

use Illuminate\Support\ServiceProvider;

class LaravelAiSkillsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/skills.php', 'skills');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/skills.php' => config_path('skills.php'),
        ], 'skills-config');
    }
}
