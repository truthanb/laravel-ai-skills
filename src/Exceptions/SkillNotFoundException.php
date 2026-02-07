<?php

namespace Truthanb\LaravelAiSkills\Exceptions;

class SkillNotFoundException extends SkillException
{
    public static function forName(string $name): self
    {
        return new self("Skill [{$name}] not found.");
    }
}
