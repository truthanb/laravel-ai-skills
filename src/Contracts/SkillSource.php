<?php

namespace Truthanb\LaravelAiSkills\Contracts;

use Truthanb\LaravelAiSkills\Skill;

interface SkillSource
{
    /**
     * Load skills from this source.
     *
     * @return array<Skill>
     */
    public function load(): array;
}
