<?php

namespace Truthanb\LaravelAiSkills\Tests;

use Laravel\Ai\AiServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Truthanb\LaravelAiSkills\LaravelAiSkillsServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            AiServiceProvider::class,
            LaravelAiSkillsServiceProvider::class,
        ];
    }
}
