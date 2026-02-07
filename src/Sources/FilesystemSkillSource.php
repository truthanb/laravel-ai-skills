<?php

namespace Truthanb\LaravelAiSkills\Sources;

use Truthanb\LaravelAiSkills\Contracts\SkillSource;
use Truthanb\LaravelAiSkills\SkillLoader;

class FilesystemSkillSource implements SkillSource
{
    public function __construct(
        protected array $paths,
        protected ?SkillLoader $loader = null,
    ) {
        $this->loader ??= new SkillLoader;
    }

    public function load(): array
    {
        $skills = [];

        foreach ($this->paths as $path) {
            foreach ($this->loader->loadFromDirectory($path) as $skill) {
                $skills[] = $skill;
            }
        }

        return $skills;
    }
}
