<?php

namespace Truthanb\LaravelAiSkills\Exceptions;

class SkillParseException extends SkillException
{
    public static function missingSkillFile(string $path): self
    {
        return new self("SKILL.md not found in [{$path}].");
    }

    public static function invalidFrontmatter(string $message): self
    {
        return new self("Invalid SKILL.md frontmatter: {$message}");
    }

    public static function missingRequiredField(string $field): self
    {
        return new self("Missing required field in SKILL.md frontmatter: {$field}");
    }
}
