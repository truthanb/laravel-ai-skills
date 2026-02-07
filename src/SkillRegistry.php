<?php

namespace Truthanb\LaravelAiSkills;

use Truthanb\LaravelAiSkills\Exceptions\SkillNotFoundException;

class SkillRegistry
{
    protected array $skills = [];

    public static function fromDirectory(string $directory): static
    {
        $registry = new static;

        foreach ((new SkillLoader)->loadFromDirectory($directory) as $skill) {
            $registry->register($skill);
        }

        return $registry;
    }

    public function register(Skill $skill): void
    {
        $this->skills[$skill->name] = $skill;
    }

    public function all(): array
    {
        return array_values($this->skills);
    }

    public function find(string $name): ?Skill
    {
        return $this->skills[$name] ?? null;
    }

    public function findOrFail(string $name): Skill
    {
        $skill = $this->find($name);

        if (! $skill) {
            throw SkillNotFoundException::forName($name);
        }

        return $skill;
    }

    public function has(string $name): bool
    {
        return isset($this->skills[$name]);
    }

    public function count(): int
    {
        return count($this->skills);
    }

    public function toPrompt(): string
    {
        if (empty($this->skills)) {
            return '';
        }

        $xml = "<available_skills>\n";

        foreach ($this->skills as $skill) {
            $xml .= $skill->toXml()."\n";
        }

        $xml .= '</available_skills>';

        return $xml;
    }
}
