<?php

namespace Spatie\Robots;

class RobotsTxt
{
    protected static array $robotsCache = [];

    protected array $disallowsPerUserAgent = [];

    protected array $allowsPerUserAgent = [];

    protected array $crawlDelaysPerUserAgent = [];

    protected bool $matchExactly = true;

    protected bool $includeGlobalGroup = true;

    public function ignoreGlobalGroup(): self
    {
        $this->includeGlobalGroup = false;

        return $this;
    }

    public function includeGlobalGroup(): self
    {
        $this->includeGlobalGroup = true;

        return $this;
    }

    public function withPartialMatches(): self
    {
        $this->matchExactly = false;

        return $this;
    }

    public function exactMatchesOnly(): self
    {
        $this->matchExactly = true;

        return $this;
    }

    public static function readFrom(string $source): self
    {
        $context = stream_context_create([
            'http' => [
                'user_agent' => 'spatie/robots-txt',
            ],
        ]);

        $content = @file_get_contents($source, false, $context);

        return new self($content !== false ? $content : '');
    }

    public function __construct(public string $content)
    {
        $this->disallowsPerUserAgent = $this->getDisallowsPerUserAgent($content);
        $this->allowsPerUserAgent = $this->getAllowsPerUserAgent($content);
        $this->crawlDelaysPerUserAgent = $this->getCrawlDelaysPerUserAgent($content);
    }

    public static function create(string $source): self
    {
        // A source of more than one line is the text of a robots.txt, even when a comment in it holds a URL.
        $isSingleLine = preg_match('/[\r\n]/', trim($source)) === 0;

        if (
            $isSingleLine
            && strpos($source, 'http') !== false
            && strpos($source, 'robots.txt') !== false
        ) {
            return self::readFrom($source);
        }

        return new self($source);
    }

    public function allows(string $url, ?string $userAgent = '*'): bool
    {
        $requestUri = $this->requestUri($url);

        $disallowsPerUserAgent = $this->includeGlobalGroup
            ? $this->disallowsPerUserAgent
            : array_filter($this->disallowsPerUserAgent, fn ($key) => $key !== '*', ARRAY_FILTER_USE_KEY);

        $allowsPerUserAgent = $this->includeGlobalGroup
            ? $this->allowsPerUserAgent
            : array_filter($this->allowsPerUserAgent, fn ($key) => $key !== '*', ARRAY_FILTER_USE_KEY);

        $normalizedUserAgent = strtolower(trim($userAgent ?? ''));

        $disallows = $this->matchExactly
            ? $this->getDisallowsExactly($normalizedUserAgent, $disallowsPerUserAgent)
            : $this->getDisallowsContaining($normalizedUserAgent, $disallowsPerUserAgent);

        $allows = $this->matchExactly
            ? $this->getDisallowsExactly($normalizedUserAgent, $allowsPerUserAgent)
            : $this->getDisallowsContaining($normalizedUserAgent, $allowsPerUserAgent);

        if ($this->pathIsExplicitAllowed($url, $allows)) {
            return true;
        }

        $isDenied = $this->pathIsDenied($requestUri, $disallows);
        if ($isDenied) {
            $isAllowedWeight = $this->pathMatchWeight($requestUri, $allows);
            if ($isAllowedWeight === 0) {
                return false;
            }
            $isDisallowedWeight = $this->pathMatchWeight($requestUri, $disallows);

            // the longest matching rule wins; on a tie the allow rule wins (RFC 9309, section 2.2.2)
            return $isAllowedWeight >= $isDisallowedWeight;
        }

        return ! $isDenied;
    }

    /**
     * @return Disallow[]|null Null if path is allowed, or a list of reasons if path is disallowed
     */
    public function whyDisallows(string $path, string $userAgent): ?array
    {
        if ($this->allows($path, $userAgent)) {
            return null;
        }

        $userAgent = $this->groupFor(strtolower(trim($userAgent)));
        $requestUri = $this->requestUri($path);

        $reasons = $this->getDisallows($requestUri, $userAgent);
        if ($userAgent !== '*') {
            $newDisallows = $this->getDisallows($requestUri, '*');
            $reasons = array_merge($reasons, $newDisallows);
        }

        return $reasons;
    }

    protected function requestUri(string $url): string
    {
        $parts = parse_url($url);

        if ($parts === false && str_starts_with($url, '/')) {
            // parse_url() takes the end of a path like `/page:1` for a port, unless there is a host.
            $parts = parse_url('http://localhost'.$url);
        }

        if ($parts === false) {
            return '';
        }

        // A URL without a path, like `https://example.com`, points to the root path.
        $requestUri = ($parts['path'] ?? '') !== '' ? $parts['path'] : '/';

        if (isset($parts['query'])) {
            $requestUri .= '?'.$parts['query'];
        } elseif ($this->hasEmptyQueryString($url)) {
            $requestUri .= '?';
        }

        return $this->encodePath($requestUri);
    }

    /**
     * @return Disallow[]
     */
    protected function getDisallows(string $path, string $userAgent): array
    {
        $reasons = [];
        foreach (array_keys($this->disallowsPerUserAgent[$userAgent] ?? []) as $disallowedPath) {
            if ($this->pathMatches($path, $disallowedPath)) {
                $reasons[] = new Disallow($userAgent, $disallowedPath);
            }
        }

        return $reasons;
    }

    public function crawlDelay(string $userAgent = '*'): ?string
    {
        $crawlDelaysPerUserAgent = $this->includeGlobalGroup
            ? $this->crawlDelaysPerUserAgent
            : array_filter($this->crawlDelaysPerUserAgent, fn ($key) => $key !== '*', ARRAY_FILTER_USE_KEY);

        $normalizedUserAgent = $this->productToken(strtolower(trim($userAgent ?? '')));

        if (isset($crawlDelaysPerUserAgent[$normalizedUserAgent])) {
            return $crawlDelaysPerUserAgent[$normalizedUserAgent];
        } elseif (isset($crawlDelaysPerUserAgent['*'])) {
            return $crawlDelaysPerUserAgent['*'];
        }

        return null;
    }

    protected function pathMatchWeight(string $requestUri, array $itemsPerUseragent): int
    {
        $weight = 0;
        foreach ($itemsPerUseragent as $item => $strlen) {
            if ($strlen > $weight && $this->pathMatches($requestUri, $item)) {
                $weight = (int) $strlen;
            }
        }

        return $weight;
    }

    protected function getDisallowsExactly(string $userAgent, array $disallowsPerUserAgent): array
    {
        return $disallowsPerUserAgent[$this->groupFor($userAgent)] ?? [];
    }

    /**
     * The group named after the product token of the user agent, else `*`. See RFC 9309, section 2.2.1.
     */
    protected function groupFor(string $userAgent): string
    {
        $productToken = $this->productToken($userAgent);

        return array_key_exists($productToken, $this->disallowsPerUserAgent) ? $productToken : '*';
    }

    /**
     * `mybot/1.0 (+https://example.com)` becomes `mybot`.
     */
    protected function productToken(string $userAgent): string
    {
        return preg_match('~^[^/\s]+~', $userAgent, $matches) ? $matches[0] : $userAgent;
    }

    protected function getDisallowsContaining(string $userAgent, array $disallowsPerUserAgent): array
    {
        $disallows = [];

        foreach ($disallowsPerUserAgent as $userAgentKey => $disallowsPerUserAgentKey) {
            $contains = strpos($userAgent, $userAgentKey) !== false;

            if ($contains || $userAgentKey === '*') {
                $disallows = [...$disallows, ...$disallowsPerUserAgentKey];
            }
        }

        return $disallows;
    }

    protected function pathIsExplicitAllowed(string $requestUri, array $allows): bool
    {
        return in_array($requestUri, array_keys($allows));
    }

    protected function pathIsDenied(string $requestUri, array $disallows): bool
    {
        foreach (array_keys($disallows) as $disallow) {
            if ($this->pathMatches($requestUri, $disallow)) {
                return true;
            }
        }

        return false;
    }

    protected function pathMatches(string $requestUri, string $rule): bool
    {
        if ($rule === '') {
            return false;
        }

        $stopAtEndOfString = false;

        if ($rule[-1] === '$') {
            // if the pattern ends with a dollar sign, the string must end there
            $rule = substr($rule, 0, -1);
            $stopAtEndOfString = true;
        }

        // convert to regexp
        $ruleRegexp = preg_quote($rule, '/');

        // the pattern must start at the beginning of the string...
        $ruleRegexp = '^'.$ruleRegexp;

        // ...and optionally stop at the end of the string
        if ($stopAtEndOfString) {
            $ruleRegexp .= '$';
        }

        // replace (preg_quote'd) stars with an eager match
        $ruleRegexp = str_replace('\\*', '.*', $ruleRegexp);

        // enclose in delimiters
        $ruleRegexp = '/'.$ruleRegexp.'/';

        return preg_match($ruleRegexp, $requestUri) === 1;
    }

    /**
     * Checks for an empty query string.
     *
     * This works around the fact that parse_url() will not set the 'query' key when the query string is empty.
     * See: https://bugs.php.net/bug.php?id=78385
     */
    protected function hasEmptyQueryString(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        if ($url[-1] === '?') { // ends with ?
            return true;
        }

        if (strpos($url, '?#') !== false) { // empty query string, followed by a fragment
            return true;
        }

        return false;
    }

    protected function getDisallowsPerUserAgent(string $content): array
    {
        $lines = $this->splitLines($content);

        $lines = array_filter($lines);

        $disallowsPerUserAgent = [];

        $currentUserAgents = [];

        $treatAllowDisallowLine = false;

        foreach ($lines as $line) {
            if ($this->isComment($line)) {
                continue;
            }

            if ($this->isEmptyLine($line)) {
                continue;
            }

            if ($this->isUserAgentLine($line)) {
                if ($treatAllowDisallowLine) {
                    $treatAllowDisallowLine = false;
                    $currentUserAgents = [];
                }
                $disallowsPerUserAgent[$this->parseUserAgent($line)] ??= [];

                $currentUserAgents[] = &$disallowsPerUserAgent[$this->parseUserAgent($line)];

                continue;
            }

            if ($this->isAllowLine($line)) {
                $treatAllowDisallowLine = true;

                continue;
            }

            if (! $this->isDisallowLine($line)) {
                continue;
            }

            $treatAllowDisallowLine = true;

            $disallowUrl = $this->parseDisallow($line);

            foreach ($currentUserAgents as &$currentUserAgent) {
                $currentUserAgent[$disallowUrl] = strlen($disallowUrl);
            }
        }

        return $disallowsPerUserAgent;
    }

    protected function getAllowsPerUserAgent(string $content): array
    {
        $lines = $this->splitLines($content);

        $lines = array_filter($lines);

        $allowsPerUserAgent = [];

        $currentUserAgents = [];

        $treatAllowDisallowLine = false;

        foreach ($lines as $line) {
            if ($this->isComment($line)) {
                continue;
            }

            if ($this->isEmptyLine($line)) {
                continue;
            }

            if ($this->isUserAgentLine($line)) {
                if ($treatAllowDisallowLine) {
                    $treatAllowDisallowLine = false;
                    $currentUserAgents = [];
                }
                $allowsPerUserAgent[$this->parseUserAgent($line)] ??= [];

                $currentUserAgents[] = &$allowsPerUserAgent[$this->parseUserAgent($line)];

                continue;
            }

            if ($this->isDisallowLine($line)) {
                $treatAllowDisallowLine = true;

                continue;
            }

            if (! $this->isAllowLine($line)) {
                continue;
            }

            $treatAllowDisallowLine = true;

            $allowUrl = $this->parseAllow($line);

            foreach ($currentUserAgents as &$currentUserAgent) {
                $currentUserAgent[$allowUrl] = strlen($allowUrl);
            }
        }
        $allowsPerUserAgent = array_filter($allowsPerUserAgent, function ($item) {
            return count($item) > 0;
        });

        return $allowsPerUserAgent;
    }

    protected function getCrawlDelaysPerUserAgent(string $content): array
    {
        $lines = $this->splitLines($content);

        $lines = array_filter($lines);

        $crawlDelaysPerUserAgent = [];

        $currentUserAgents = [];
        $isUserAgentListGoing = false;

        foreach ($lines as $line) {
            if ($this->isComment($line)) {
                continue;
            }

            if ($this->isEmptyLine($line)) {
                continue;
            }

            if ($this->isUserAgentLine($line)) {
                if (! $isUserAgentListGoing) {
                    $isUserAgentListGoing = true;
                    $currentUserAgents = [];
                }
                $userAgent = $this->parseUserAgent($line);

                $currentUserAgents[] = $userAgent;

                continue;
            }
            $isUserAgentListGoing = false;

            if ($this->isCrawlDelayLine($line)) {
                $crawlDelay = $this->parseCrawlDelay($line);
                foreach ($currentUserAgents as $currentUserAgent) {
                    $crawlDelaysPerUserAgent[$currentUserAgent] = $crawlDelay;
                }
            }

        }

        return $crawlDelaysPerUserAgent;
    }

    /**
     * @return array<int, string>
     */
    protected function splitLines(string $content): array
    {
        return array_map(
            fn (string $line): string => explode('#', $line, 2)[0],
            preg_split('/\r\n|\r|\n/', preg_replace('/^\xEF\xBB\xBF/', '', $content)),
        );
    }

    protected function isComment(string $line): bool
    {
        return strpos(trim($line), '#') === 0;
    }

    protected function isEmptyLine(string $line): bool
    {
        return trim($line) === '';
    }

    protected function isUserAgentLine(string $line): bool
    {
        return strpos(trim(strtolower($line)), 'user-agent') === 0;
    }

    protected function parseUserAgent(string $line): string
    {
        return $this->productToken(trim(str_replace('user-agent', '', strtolower(trim($line))), ": \t"));
    }

    protected function parseDisallow(string $line): string
    {
        return $this->encodePath(ltrim(substr_replace(trim($line), '', 0, 8), ": \t"));
    }

    protected function parseAllow(string $line): string
    {
        return $this->encodePath(ltrim(substr_replace(trim($line), '', 0, 6), ": \t"));
    }

    /**
     * Percent-encodes bytes outside the ASCII range and uppercases percent-encoded bytes,
     * so `/café`, `/caf%C3%A9` and `/caf%c3%a9` are the same path. See RFC 9309, section 2.2.2.
     */
    protected function encodePath(string $path): string
    {
        return preg_replace_callback(
            '/%[0-9A-Fa-f]{2}|[\x80-\xFF]/',
            fn (array $match): string => $match[0][0] === '%' ? strtoupper($match[0]) : '%'.strtoupper(bin2hex($match[0])),
            $path,
        ) ?? $path;
    }

    protected function parseCrawlDelay(string $line): string
    {
        return trim(substr_replace(trim($line), '', 0, 11), ": \t");
    }

    protected function isDisallowLine(string $line): string
    {
        return trim(substr(str_replace(' ', '', strtolower(trim($line))), 0, 8), ': ') === 'disallow';
    }

    protected function isAllowLine(string $line): string
    {
        return trim(substr(str_replace(' ', '', strtolower(trim($line))), 0, 6), ': ') === 'allow';
    }

    protected function isCrawlDelayLine(string $line): string
    {
        return trim(substr(str_replace(' ', '', strtolower(trim($line))), 0, 11), ': ') === 'crawl-delay';
    }
}
