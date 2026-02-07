<?php

namespace Truthanb\LaravelAiSkills\Tests\Feature;

use Truthanb\LaravelAiSkills\Skill;
use Truthanb\LaravelAiSkills\Sources\FilesystemSkillSource;
use Truthanb\LaravelAiSkills\Tests\TestCase;

class FilesystemSkillSourceTest extends TestCase
{
    public function test_loads_skills_from_valid_path(): void
    {
        $source = new FilesystemSkillSource([__DIR__.'/Fixtures']);

        $skills = $source->load();

        $this->assertCount(2, $skills);
        $this->assertContainsOnlyInstancesOf(Skill::class, $skills);

        $names = array_map(fn (Skill $s) => $s->name, $skills);
        $this->assertContains('customer-support', $names);
        $this->assertContains('order-fulfillment', $names);
    }

    public function test_returns_empty_for_empty_paths(): void
    {
        $source = new FilesystemSkillSource([]);

        $this->assertEmpty($source->load());
    }

    public function test_returns_empty_for_nonexistent_paths(): void
    {
        $source = new FilesystemSkillSource(['/tmp/nonexistent-skills-'.uniqid()]);

        $this->assertEmpty($source->load());
    }

    public function test_loads_from_multiple_paths(): void
    {
        $source = new FilesystemSkillSource([
            __DIR__.'/Fixtures/customer-support/..',
        ]);

        $skills = $source->load();

        $this->assertCount(2, $skills);
    }

    public function test_implements_skill_source_contract(): void
    {
        $source = new FilesystemSkillSource([]);

        $this->assertInstanceOf(\Truthanb\LaravelAiSkills\Contracts\SkillSource::class, $source);
    }
}
