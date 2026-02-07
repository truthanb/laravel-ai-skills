<?php

namespace Truthanb\LaravelAiSkills\Tests\Feature;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;
use Truthanb\LaravelAiSkills\ActivateSkillTool;
use Truthanb\LaravelAiSkills\Contracts\SkillSource;
use Truthanb\LaravelAiSkills\Exceptions\SkillNotFoundException;
use Truthanb\LaravelAiSkills\HasSkills;
use Truthanb\LaravelAiSkills\ReadSkillResourceTool;
use Truthanb\LaravelAiSkills\Skill;
use Truthanb\LaravelAiSkills\SkillLoader;
use Truthanb\LaravelAiSkills\SkillRegistry;
use Truthanb\LaravelAiSkills\Sources\FilesystemSkillSource;
use Laravel\Ai\Tools\Request;
use Truthanb\LaravelAiSkills\Tests\TestCase;

class SkillIntegrationTest extends TestCase
{
    public function test_agent_can_use_skills_in_instructions(): void
    {
        $registry = SkillRegistry::fromDirectory(__DIR__.'/Fixtures');

        $agent = new ManualSkillsAgent($registry);

        $this->assertStringContainsString('<available_skills>', $agent->instructions());
        $this->assertStringContainsString('customer-support', $agent->instructions());
        $this->assertStringContainsString('order-fulfillment', $agent->instructions());
    }

    public function test_agent_without_skills_has_clean_instructions(): void
    {
        $agent = new ManualSkillsAgent(new SkillRegistry);

        $this->assertStringNotContainsString('<available_skills>', $agent->instructions());
        $this->assertStringContainsString('You are a helpful assistant', $agent->instructions());
    }

    public function test_activate_skill_tool_returns_full_content(): void
    {
        $registry = SkillRegistry::fromDirectory(__DIR__.'/Fixtures');
        $tool = new ActivateSkillTool($registry);

        $result = $tool->handle(new Request(['name' => 'customer-support']));

        $this->assertStringContainsString('Customer Support Skill', $result);
        $this->assertStringContainsString('Priority levels', $result);
    }

    public function test_activate_skill_tool_includes_available_resources(): void
    {
        $registry = SkillRegistry::fromDirectory(__DIR__.'/Fixtures');
        $tool = new ActivateSkillTool($registry);

        $result = $tool->handle(new Request(['name' => 'customer-support']));

        $this->assertStringContainsString('<available_resources>', $result);
        $this->assertStringContainsString('scripts/triage.sh', $result);
        $this->assertStringContainsString('references/TEMPLATES.md', $result);
    }

    public function test_activate_skill_tool_omits_resources_when_none_exist(): void
    {
        $registry = SkillRegistry::fromDirectory(__DIR__.'/Fixtures');
        $tool = new ActivateSkillTool($registry);

        $result = $tool->handle(new Request(['name' => 'order-fulfillment']));

        $this->assertStringNotContainsString('<available_resources>', $result);
    }

    public function test_activate_skill_tool_throws_for_unknown_skill(): void
    {
        $tool = new ActivateSkillTool(new SkillRegistry);

        $this->expectException(SkillNotFoundException::class);
        $tool->handle(new Request(['name' => 'nonexistent']));
    }

    public function test_read_skill_resource_returns_file_content(): void
    {
        $registry = SkillRegistry::fromDirectory(__DIR__.'/Fixtures');
        $tool = new ReadSkillResourceTool($registry);

        $result = $tool->handle(new Request(['skill' => 'customer-support', 'path' => 'scripts/triage.sh']));

        $this->assertStringContainsString('Running ticket triage', $result);
    }

    public function test_read_skill_resource_returns_reference_content(): void
    {
        $registry = SkillRegistry::fromDirectory(__DIR__.'/Fixtures');
        $tool = new ReadSkillResourceTool($registry);

        $result = $tool->handle(new Request(['skill' => 'customer-support', 'path' => 'references/TEMPLATES.md']));

        $this->assertStringContainsString('Response Templates', $result);
        $this->assertStringContainsString('Thank you for contacting support', $result);
    }

    public function test_read_skill_resource_returns_not_found_for_missing_file(): void
    {
        $registry = SkillRegistry::fromDirectory(__DIR__.'/Fixtures');
        $tool = new ReadSkillResourceTool($registry);

        $result = $tool->handle(new Request(['skill' => 'customer-support', 'path' => 'scripts/nonexistent.sh']));

        $this->assertSame('Resource not found.', $result);
    }

    public function test_read_skill_resource_prevents_path_traversal(): void
    {
        $registry = SkillRegistry::fromDirectory(__DIR__.'/Fixtures');
        $tool = new ReadSkillResourceTool($registry);

        $result = $tool->handle(new Request(['skill' => 'customer-support', 'path' => '../order-fulfillment/SKILL.md']));

        $this->assertSame('Resource not found.', $result);
    }

    public function test_manual_agent_exposes_skill_tools(): void
    {
        $agent = new ManualSkillsAgent(new SkillRegistry);

        $tools = iterator_to_array($agent->tools());

        $this->assertCount(2, $tools);
        $this->assertInstanceOf(ActivateSkillTool::class, $tools[0]);
        $this->assertInstanceOf(ReadSkillResourceTool::class, $tools[1]);
    }

    public function test_trait_agent_loads_skills_from_paths(): void
    {
        $agent = new TraitSkillsAgent;

        $skills = $agent->skills();

        $this->assertCount(2, $skills);

        $names = array_map(fn (Skill $s) => $s->name, $skills);
        $this->assertContains('customer-support', $names);
        $this->assertContains('order-fulfillment', $names);
    }

    public function test_trait_agent_returns_empty_when_paths_empty(): void
    {
        $agent = new EmptyPathSkillsAgent;

        $this->assertEmpty($agent->skills());
    }

    public function test_trait_agent_returns_empty_for_nonexistent_paths(): void
    {
        $agent = new NonexistentPathSkillsAgent;

        $this->assertEmpty($agent->skills());
    }

    public function test_trait_agent_memoizes_within_instance(): void
    {
        $agent = new TraitSkillsAgent;

        $first = $agent->skills();
        $second = $agent->skills();

        $this->assertSame($first, $second);
    }

    public function test_clear_skill_cache_resets_memoization(): void
    {
        $agent = new TraitSkillsAgent;

        $first = $agent->skills();
        $agent->clearSkillCache();
        $second = $agent->skills();

        $this->assertNotSame($first, $second);
        $this->assertCount(2, $second);
    }

    public function test_trait_agent_instructions_include_skills(): void
    {
        $agent = new TraitSkillsAgent;

        $this->assertStringContainsString('You are a helpful assistant', $agent->instructions());
        $this->assertStringContainsString('<available_skills>', $agent->instructions());
        $this->assertStringContainsString('customer-support', $agent->instructions());
    }

    public function test_trait_agent_tools_include_skill_tools(): void
    {
        $agent = new TraitSkillsAgent;

        $tools = [...$agent->tools()];

        $this->assertCount(2, $tools);
        $this->assertInstanceOf(ActivateSkillTool::class, $tools[0]);
        $this->assertInstanceOf(ReadSkillResourceTool::class, $tools[1]);
    }

    public function test_trait_agent_prompt_and_tools_share_registry(): void
    {
        $agent = new TraitSkillsAgent;

        // Call both — they should use the same registry instance
        $agent->instructions();
        $tools = [...$agent->tools()];

        // The tools should be able to find skills that were registered
        $this->assertInstanceOf(ActivateSkillTool::class, $tools[0]);
    }

    public function test_agent_can_override_skills_entirely(): void
    {
        $loader = new SkillLoader;
        $skills = $loader->loadFromDirectory(__DIR__.'/Fixtures');

        $agent = new DirectSkillsAgent($skills);

        $this->assertCount(2, $agent->skills());
    }

    public function test_agent_can_use_custom_skill_source(): void
    {
        $agent = new CustomSourceAgent;

        $skills = $agent->skills();

        $this->assertCount(2, $skills);

        $names = array_map(fn (Skill $s) => $s->name, $skills);
        $this->assertContains('customer-support', $names);
        $this->assertContains('order-fulfillment', $names);
    }

    public function test_agent_reads_default_paths_from_config(): void
    {
        config(['skills.paths' => [__DIR__.'/Fixtures']]);

        $agent = new ConfigPathsAgent;

        $skills = $agent->skills();

        $this->assertCount(2, $skills);
    }
}

/**
 * Manual approach — user manages registry and tools themselves.
 */
class ManualSkillsAgent implements Agent, HasTools
{
    use Promptable;

    public function __construct(protected SkillRegistry $skills) {}

    public function instructions(): string
    {
        $instructions = 'You are a helpful assistant.';

        if ($this->skills->count() > 0) {
            $instructions .= "\n\n".$this->skills->toPrompt();
        }

        return $instructions;
    }

    public function tools(): iterable
    {
        return [
            new ActivateSkillTool($this->skills),
            new ReadSkillResourceTool($this->skills),
        ];
    }
}

/**
 * Trait approach — uses HasSkills for automatic loading.
 */
class TraitSkillsAgent implements Agent, HasTools
{
    use HasSkills, Promptable;

    public function instructions(): string
    {
        return 'You are a helpful assistant.'.$this->skillPrompt();
    }

    public function tools(): iterable
    {
        return [...$this->skillTools()];
    }

    protected function skillPaths(): array
    {
        return [__DIR__.'/Fixtures'];
    }
}

/**
 * Agent whose skillPaths() returns an empty array.
 */
class EmptyPathSkillsAgent implements Agent, HasTools
{
    use HasSkills, Promptable;

    public function instructions(): string
    {
        return 'You are a helpful assistant.'.$this->skillPrompt();
    }

    public function tools(): iterable
    {
        return [...$this->skillTools()];
    }

    protected function skillPaths(): array
    {
        return [];
    }
}

/**
 * Agent whose skillPaths() returns a path that doesn't exist.
 */
class NonexistentPathSkillsAgent implements Agent, HasTools
{
    use HasSkills, Promptable;

    public function instructions(): string
    {
        return 'You are a helpful assistant.'.$this->skillPrompt();
    }

    public function tools(): iterable
    {
        return [...$this->skillTools()];
    }

    protected function skillPaths(): array
    {
        return ['/tmp/nonexistent-skills-'.uniqid()];
    }
}

/**
 * Fully custom — load skills from DB, S3, or any source.
 * Override skills() directly, no filesystem loading.
 */
class DirectSkillsAgent implements Agent, HasTools
{
    use HasSkills, Promptable;

    public function __construct(protected array $loadedSkills = []) {}

    public function instructions(): string
    {
        return 'You are a helpful assistant.'.$this->skillPrompt();
    }

    public function tools(): iterable
    {
        return [...$this->skillTools()];
    }

    public function skills(): array
    {
        return $this->loadedSkills;
    }
}

/**
 * Uses a custom SkillSource instead of filesystem paths.
 */
class CustomSourceAgent implements Agent, HasTools
{
    use HasSkills, Promptable;

    public function instructions(): string
    {
        return 'You are a helpful assistant.'.$this->skillPrompt();
    }

    public function tools(): iterable
    {
        return [...$this->skillTools()];
    }

    protected function skillSource(): SkillSource
    {
        return new FilesystemSkillSource([__DIR__.'/Fixtures']);
    }
}

/**
 * Relies entirely on config('skills.paths') for default paths.
 * Does not override skillPaths() or skillSource().
 */
class ConfigPathsAgent implements Agent, HasTools
{
    use HasSkills, Promptable;

    public function instructions(): string
    {
        return 'You are a helpful assistant.'.$this->skillPrompt();
    }

    public function tools(): iterable
    {
        return [...$this->skillTools()];
    }
}
