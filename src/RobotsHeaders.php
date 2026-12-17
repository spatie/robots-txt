<?php

namespace Spatie\Robots;

use InvalidArgumentException;

class RobotsHeaders
{
    /**
     * Rules written as `name: value`, see https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag#directives
     */
    protected const RULES_WITH_VALUES = ['max-snippet', 'max-image-preview', 'max-video-preview', 'unavailable_after'];

    protected array $robotHeadersProperties = [];

    public static function readFrom(string $source): self
    {
        $content = @file_get_contents($source);

        if ($content === false) {
            throw new InvalidArgumentException("Could not read from source `{$source}`");
        }

        return new self($http_response_header ?? []);
    }

    public static function create(array $headers): self
    {
        return new self($headers);
    }

    public function __construct(array $headers)
    {
        $this->robotHeadersProperties = $this->parseHeaders($headers);
    }

    public function mayIndex(string $userAgent = '*'): bool
    {
        return $this->none($userAgent) ? false : ! $this->noindex($userAgent);
    }

    public function mayFollow(string $userAgent = '*'): bool
    {
        return $this->none($userAgent) ? false : ! $this->nofollow($userAgent);
    }

    public function noindex(string $userAgent = '*'): bool
    {
        return
            $this->robotHeadersProperties[$userAgent]['noindex']
            ?? $this->robotHeadersProperties['*']['noindex']
            ?? false;
    }

    public function nofollow(string $userAgent = '*'): bool
    {
        return
            $this->robotHeadersProperties[$userAgent]['nofollow']
            ?? $this->robotHeadersProperties['*']['nofollow']
            ?? false;
    }

    public function none(string $userAgent = '*'): bool
    {
        return
            $this->robotHeadersProperties[$userAgent]['none']
            ?? $this->robotHeadersProperties['*']['none']
            ?? false;
    }

    protected function parseHeaders(array $headers): array
    {
        $robotHeaders = $this->filterRobotHeaders($headers);

        return array_reduce($robotHeaders, function (array $parsedHeaders, $header) {
            $header = preg_replace('/^\s*x-robots-tag\s*:/i', '', $this->normalizeHeaders($header));

            [$userAgent, $rules] = $this->splitUserAgent($header);

            $ruleNames = $this->ruleNames($rules);

            $parsedHeaders[$userAgent] = [
                'noindex' => in_array('noindex', $ruleNames, true),
                'nofollow' => in_array('nofollow', $ruleNames, true),
                'none' => in_array('none', $ruleNames, true),
            ];

            return $parsedHeaders;
        }, []);
    }

    /**
     * `googlebot: noindex` applies to googlebot, `noindex` and `max-snippet: 0` to every crawler.
     */
    protected function splitUserAgent(string $header): array
    {
        if (
            preg_match('/^\s*([^\s,:]+)\s*:(.*)$/s', $header, $matches)
            && ! in_array(strtolower($matches[1]), self::RULES_WITH_VALUES, true)
        ) {
            return [$matches[1], $matches[2]];
        }

        return ['*', $header];
    }

    /**
     * The names of the comma-separated rules, without values like the date of `unavailable_after: 25 Jun 2010 15:00:00 PST`.
     */
    protected function ruleNames(string $rules): array
    {
        $names = [];

        foreach (explode(',', $rules) as $rule) {
            $name = explode(':', $rule, 2)[0];

            foreach (preg_split('/\s+/', strtolower(trim($name))) as $word) {
                $names[] = $word;
            }
        }

        return $names;
    }

    protected function filterRobotHeaders(array $headers): array
    {
        return array_filter($headers, function ($header) use ($headers) {
            $headerContent = $this->normalizeHeaders($headers[$header] ?? []);

            return strpos(strtolower($header), 'x-robots-tag') === 0
                || strpos(strtolower($headerContent), 'x-robots-tag') === 0;
        }, ARRAY_FILTER_USE_KEY);
    }

    protected function normalizeHeaders($headers): string
    {
        return implode(',', (array) $headers);
    }
}
