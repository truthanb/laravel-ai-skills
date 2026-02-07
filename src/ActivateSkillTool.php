<?php

namespace Truthanb\LaravelAiSkills;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class ActivateSkillTool implements Tool
{
    public function __construct(protected SkillRegistry $registry) {}

    public function name(): string
    {
        return 'activate_skill';
    }

    public function description(): string
    {
        return 'Activate a skill by name to get its full instructions. Use when a task matches one of the available skills.';
    }

    public function handle(Request $request): string
    {
        $skill = $this->registry->findOrFail($request->string('name'));

        $output = $skill->content;

        $resources = $skill->resources();

        if (! empty($resources)) {
            $output .= "\n\n<available_resources>\n";
            $output .= implode("\n", $resources);
            $output .= "\n</available_resources>";
        }

        return $output;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('The name of the skill to activate.')->required(),
        ];
    }
}
