<?php

namespace Truthanb\LaravelAiSkills;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Truthanb\LaravelAiSkills\Contracts\SkillSource;
use Truthanb\LaravelAiSkills\Sources\FilesystemSkillSource;

trait HasSkills
{
    protected ?array $resolvedSkills = null;

    protected ?SkillRegistry $resolvedRegistry = null;

    /**
     * Get the skill registry (shared between prompt and tools).
     */
    protected function skillRegistry(): SkillRegistry
    {
        if ($this->resolvedRegistry !== null) {
            return $this->resolvedRegistry;
        }

        $registry = new SkillRegistry;

        foreach ($this->skills() as $skill) {
            $registry->register($skill);
        }

        return $this->resolvedRegistry = $registry;
    }

    /**
     * Get the skill descriptions formatted for injection into instructions.
     * Call this in your instructions() method.
     */
    protected function skillPrompt(): string
    {
        $registry = $this->skillRegistry();

        if ($registry->count() === 0) {
            return '';
        }

        return "\n\n".$registry->toPrompt();
    }

    /**
     * Get the skill tools (activate + read resource).
     * Spread this into your tools() return array.
     *
     * @return array<\Laravel\Ai\Contracts\Tool>
     */
    protected function skillTools(): array
    {
        $registry = $this->skillRegistry();

        if ($registry->count() === 0) {
            return [];
        }

        return [
            new ActivateSkillTool($registry),
            new ReadSkillResourceTool($registry),
        ];
    }

    /**
     * Get the loaded skills. Uses the skill source with optional caching.
     *
     * @return array<Skill>
     */
    public function skills(): array
    {
        if ($this->resolvedSkills !== null) {
            return $this->resolvedSkills;
        }

        $source = $this->skillSource();
        $cacheKey = 'laravel_ai_skills:'.md5(static::class.'|'.get_class($source));

        try {
            return $this->resolvedSkills = Cache::remember(
                $cacheKey,
                $this->skillCacheTtl(),
                fn () => $source->load(),
            );
        } catch (\Throwable) {
            return $this->resolvedSkills = $source->load();
        }
    }

    /**
     * Get the skill source. Override to use a custom source (S3, database, etc).
     */
    protected function skillSource(): SkillSource
    {
        return new FilesystemSkillSource($this->skillPaths());
    }

    /**
     * Get the filesystem paths to load skills from.
     * Reads from config by default. Override to customize per-agent.
     *
     * @return array<string>
     */
    protected function skillPaths(): array
    {
        return Config::get('skills.paths', [base_path('skills')]);
    }

    /**
     * Get the cache TTL for skills in seconds.
     */
    protected function skillCacheTtl(): int
    {
        return 3600;
    }

    /**
     * Clear the resolved skills cache (both in-memory and persistent).
     */
    public function clearSkillCache(): void
    {
        $this->resolvedSkills = null;
        $this->resolvedRegistry = null;

        $source = $this->skillSource();
        $cacheKey = 'laravel_ai_skills:'.md5(static::class.'|'.get_class($source));

        try {
            Cache::forget($cacheKey);
        } catch (\Throwable) {
            //
        }
    }
}
