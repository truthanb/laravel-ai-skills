<?php

namespace Truthanb\LaravelAiSkills;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class ReadSkillResourceTool implements Tool
{
    public function __construct(protected SkillRegistry $registry) {}

    public function name(): string
    {
        return 'read_skill_resource';
    }

    public function description(): string
    {
        return 'Read a resource file from an activated skill. Resources include scripts, references, and assets referenced in the skill instructions.';
    }

    public function handle(Request $request): string
    {
        $skill = $this->registry->findOrFail($request->string('skill'));

        $content = $skill->resource($request->string('path'));

        if ($content === null) {
            return 'Resource not found.';
        }

        return $content;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'skill' => $schema->string()->description('The name of the skill.')->required(),
            'path' => $schema->string()->description('The relative path to the resource file, e.g. scripts/lint.sh or references/STYLE_GUIDE.md.')->required(),
        ];
    }
}
