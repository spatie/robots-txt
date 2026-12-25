<?php

namespace Spatie\Robots;

use InvalidArgumentException;
use JetBrains\PhpStorm\ArrayShape;

class RobotsMeta
{
    protected array $robotsMetaTagProperties = [];

    public static function readFrom(string $source): self
    {
        $content = @file_get_contents($source);

        if ($content === false) {
            throw new InvalidArgumentException("Could not read from source `{$source}`");
        }

        return new self($content);
    }

    public static function create(string $source): self
    {
        return new self($source);
    }

    public function __construct(string $html)
    {
        $this->robotsMetaTagProperties = $this->findRobotsMetaTagProperties($html);
    }

    public function mayIndex(): bool
    {
        return ! $this->none() && ! $this->noindex();
    }

    public function mayFollow(): bool
    {
        return ! $this->none() && ! $this->nofollow();
    }

    public function noindex(): bool
    {
        return $this->robotsMetaTagProperties['noindex'] ?? false;
    }

    public function nofollow(): bool
    {
        return $this->robotsMetaTagProperties['nofollow'] ?? false;
    }

    public function none(): bool
    {
        return $this->robotsMetaTagProperties['none'] ?? false;
    }

    #[ArrayShape(['noindex' => 'bool', 'nofollow' => 'bool', 'none' => 'bool'])]
    protected function findRobotsMetaTagProperties(string $html): array
    {
        $content = strtolower($this->findRobotsMetaTagContent($html));

        return [
            'noindex' => strpos($content, 'noindex') !== false,

            'nofollow' => strpos($content, 'nofollow') !== false,

            'none' => preg_match('/(?:^|,)\s*none\s*(?:,|$)/', $content) === 1,
        ];
    }

    /**
     * The rules of all robots meta tags, separated by commas.
     */
    protected function findRobotsMetaTagContent(string $html): string
    {
        // A `>` in a quoted attribute value does not end the tag.
        preg_match_all('/<meta(?=[\s\/])((?:=\s*+(?:"[^"]*+"|\'[^\']*+\')|[^>])*+)>/i', $html, $matches);

        $contents = [];

        foreach ($matches[1] as $attributeString) {
            $attributes = $this->parseAttributes($attributeString);

            if (strtolower(trim($attributes['name'] ?? '')) === 'robots') {
                $contents[] = $attributes['content'] ?? '';
            }
        }

        return implode(',', $contents);
    }

    /**
     * @return array<string, string>
     */
    protected function parseAttributes(string $attributeString): array
    {
        preg_match_all(
            '/([^\s\/=]++)(?:\s*+=\s*+(?:"([^"]*+)"|\'([^\']*+)\'|(\S++)))?+/',
            $attributeString,
            $matches,
            PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL
        );

        $attributes = [];

        foreach ($matches as $match) {
            // When an attribute is repeated, HTML uses the first one.
            $attributes[strtolower($match[1])] ??= $match[2] ?? $match[3] ?? $match[4] ?? '';
        }

        return $attributes;
    }
}
