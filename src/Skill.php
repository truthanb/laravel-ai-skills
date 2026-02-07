<?php

namespace Truthanb\LaravelAiSkills;

use Illuminate\Support\Facades\File;
use Stringable;

class Skill implements Stringable
{
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly string $content,
        public readonly string $path,
        public readonly ?string $license = null,
        public readonly ?string $compatibility = null,
        public readonly ?string $allowedTools = null,
        public readonly array $metadata = [],
    ) {}

    public function resources(): array
    {
        $resources = [];

        foreach (['scripts', 'references', 'assets'] as $directory) {
            $directoryPath = $this->path.'/'.$directory;

            if (! File::isDirectory($directoryPath)) {
                continue;
            }

            foreach (File::allFiles($directoryPath) as $file) {
                $resources[] = $directory.'/'.$file->getRelativePathname();
            }
        }

        sort($resources);

        return $resources;
    }

    public function resource(string $relativePath): ?string
    {
        $fullPath = $this->path.'/'.$relativePath;

        if (! File::exists($fullPath) || ! str_starts_with(realpath($fullPath), realpath($this->path))) {
            return null;
        }

        return File::get($fullPath);
    }

    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'description' => $this->description,
            'license' => $this->license,
            'compatibility' => $this->compatibility,
            'allowed_tools' => $this->allowedTools,
            'metadata' => ! empty($this->metadata) ? $this->metadata : null,
        ], fn ($value) => $value !== null);
    }

    public function toXml(): string
    {
        $xml = "<skill>\n";
        $xml .= "<name>\n{$this->name}\n</name>\n";
        $xml .= "<description>\n{$this->description}\n</description>\n";
        $xml .= "</skill>";

        return $xml;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
