# Changelog

All notable changes to `robots-txt` will be documented in this file

## 2.7.4 - 2026-12-24

### What changed

- Parse multiline robots.txt content as text even when it mentions both a URL and `robots.txt` (#109). Comments such as Wikipedia's header no longer cause the content to be fetched as a URL and silently replaced with an empty ruleset. Single-line source handling is unchanged.
- Interpret the standalone robots meta directive `none` as `noindex, nofollow` when checking `mayIndex()` and `mayFollow()` (#110). `max-image-preview:none` and unrelated HTML attributes do not forbid indexing or following.
- Cover line endings, directive boundaries, quoted and unquoted content, and unrelated attributes with regression tests.

`RobotsMeta::none()` reports the explicit directive. The existing `noindex()` and `nofollow()` accessors still report only their explicit directives. PHP requirements and dependencies are unchanged.

Thanks to @tathankochi for both fixes.

Since 2.7.3, this release contains only #109, #110 with its review improvements, and a changelog update.

**Full changelog**: https://github.com/spatie/robots-txt/compare/2.7.3...2.7.4

## 2.7.3 - 2026-12-23

### What changed

- Preserve trailing colons in `Allow` and `Disallow` paths (#107, fixes #106). For example, `Disallow: /wiki/Special:` no longer blocks `/wiki/Special_relativity`, and `Allow: /help/Public:` no longer allows `/help/Publications`.
- Keep the full colon-terminated rule in `whyDisallows()` explanations.
- Add regression coverage for both rule types and exact path boundaries (#107, #108).

No public API, dependency, or PHP requirement changes. Existing whitespace and comment handling remains unchanged.

Thanks to @bardrop for the report and fix.

Since 2.7.2, this release contains only #107, its tests-only review follow-up #108, and changelog/README changes.

**Full changelog**: https://github.com/spatie/robots-txt/compare/2.7.2...2.7.3

## 2.7.2 - 2026-12-17

### What changed

- Fix `X-Robots-Tag` parsing when directives contain values, including `max-snippet`, `max-image-preview`, `max-video-preview`, and `unavailable_after` (#104).
- Preserve `noindex`, `nofollow`, and `none` alongside valued directives, and keep real prefixes such as `googlebot: noindex` scoped to their crawler. A value such as `max-image-preview: none` no longer acts as the standalone `none` directive.
- Add coverage for crawler scope, date formats, case-insensitive directives, and associative header inputs.

### Compatibility

No public API, dependency, or PHP requirement changes. The robots.txt fixes released in 2.7.1, including #103, are preserved.

This fixes directive recognition; it does not add expiry-date evaluation or new APIs for directive values. Existing behavior for combining global and crawler-specific headers, and repeated headers for the same crawler, remains unchanged.

Thanks to @codemaster844 for the fix.

Since 2.7.1, this release contains only #104, its review improvements, and a changelog update.

**Full changelog**: https://github.com/spatie/robots-txt/compare/2.7.1...2.7.2

## 2.7.1 - 2026-12-17

### What changed

- Ignore unrelated robots.txt records when collecting Allow and Disallow rules (#103). Records such as `Noindex:`, `Nofollow:`, and `Sitemap:` no longer accidentally block paths, and unrelated records no longer create accidental Allow rules.
- Add regression coverage for both kinds of crawl-decision error, shared and repeated user-agent groups, wildcard fallback, percent-encoded paths, and disallow explanations.

### Compatibility

No public API, dependency, or PHP requirement changes.

Crawl decisions can change where the parser previously mistook an unrelated record for an Allow or Disallow rule. Unrelated records do not end groups, as required by RFC 9309 section 2.2.4. Crawl-delay support remains unchanged.

This patch preserves the encoding and explanation fixes released in 2.7.0 through #99, #101, and #102. Existing directive-recognition leniency and other RFC compliance limitations remain unchanged.

Thanks to @codemaster844 for the fix.

**Full changelog**: https://github.com/spatie/robots-txt/compare/2.7.0...2.7.1

## 2.7.0 - 2026-12-16

### What changed

- Fix `whyDisallows()` explanations for wildcard (`*`) and end-anchor (`$`) rules, full URLs, root URLs, and query strings. Empty `Disallow:` entries no longer appear as reasons (#99).
- Share URL parsing and percent normalization between crawl decisions and explanations, preserving root-path fallback, empty queries, and fragment exclusion.
- Match non-ASCII paths and percent-encoded equivalents by encoding non-ASCII bytes and uppercasing existing percent escapes in Allow/Disallow rules and request paths (#101).
- Add regression coverage for encoding boundaries, reserved characters, wildcard precedence, and explanations (#99, #102).

### Compatibility

No public method signatures, PHP requirements, or dependencies changed.

#99 leaves `allows()` decisions unchanged and preserves existing explanation group selection and ordering. It corrects missing or spurious explanation entries.

#101 corrects matching for encoded URLs, so crawl decisions can change for those URLs. `Disallow::$basePath` now contains the normalized percent-encoded rule: for example, `/café/` and `/caf%c3%a9/` are returned as `/caf%C3%A9/`. This observable output change is called out in this minor release.

Existing percent-decoding and group-selection limitations are unchanged; this release does not claim full RFC 9309 compliance.

Thanks to @taufan759 for #99 and @bardrop for #101.

The release contains only #99, #101, tests-only #102, and the previous release's changelog update since 2.6.4. The merged code passed CI on PHP 8.4, 8.5, and 8.6 and the local suite passed 98 tests with 370 assertions.

**Full changelog**: https://github.com/spatie/robots-txt/compare/2.6.4...2.7.0

## 2.6.4 - 2026-12-15

### What changed

- Ignore a UTF-8 byte order mark at the start of robots.txt so the first User-agent group and its rules are parsed correctly. Fixes #96 via #97.
- Cover LF and CRLF files with and without a BOM, including Allow, Disallow, crawl delay, and preservation of the original content.

Thanks to @MohannadElemary for the fix.

No public API, dependency, or PHP requirement changes.

**Full changelog**: https://github.com/spatie/robots-txt/compare/2.6.3...2.6.4

## 2.6.3 - 2026-12-15

### What changed

- Apply root robots.txt rules to domain URLs without an explicit path, such as `https://example.com`. This also fixes matching when the URL has a query string or fragment (#98).
- Add regression coverage for bare-domain and explicit-root equivalence, root-only Allow rules, empty queries, query-specific Disallow rules, fragment exclusion, and non-root paths (#100).

Thanks to @bardrop for the fix in #98.

No public API, dependency, or PHP requirement changes. Existing non-empty paths and query-string matching are preserved. The BOM fix in #97 is not included.

**Full changelog**: https://github.com/spatie/robots-txt/compare/2.6.2...2.6.3

## 2.6.2 - 2026-12-09

### What changed

- Select named user-agent groups case-insensitively without inheriting Allow rules from the wildcard group. Fall back to the wildcard group only when no named group exists, including for empty named groups.
- Match leading product names in versioned user-agent strings and versioned group names. For example, GPTBot/1.1 (+https://openai.com/gptbot) matches GPTBot, and User-agent: GPTBot/1.0 applies to GPTBot.
- Combine Allow and Disallow rules from repeated groups, including shared user-agent lists and repeated wildcard groups.
- Look up crawl delays and disallow explanations using normalized product names while preserving existing names containing punctuation, such as Bot.One and Bot.Two.

Thanks to @mattiasgeniar for #94 and @prakash for testing and reporting the reverse versioned-group case.

No public API, dependency, or PHP requirement changes. Existing partial-match opt-in and crawl-delay fallback behavior are preserved.

**Full changelog**: https://github.com/spatie/robots-txt/compare/2.6.1...2.6.2

## 2.6.1 - 2026-12-07

### What's changed

- Fix trailing `#` comments in user-agent, Allow, Disallow, and Crawl-delay records. Percent-encoded `%23` remains part of a path.
- Accept tabs after directive colons and parse CR, LF, CRLF, and mixed line endings independently of the host platform.
- Simplify comment stripping and add regression coverage for empty commented rules, comment-only lines between user agents, and mixed whitespace.

Thanks to @bardrop for the parsing fixes in #93. Review follow-up and regression tests are in #95.

No public API, dependency, or PHP requirement changes. Group selection is unchanged; #94 is not included.

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.6.0...2.6.1

## 2.6.0 - 2026-11-06

### Compatibility

- Requires PHP **8.4.1 or higher** (`^8.4.1`). Support for PHP 8.1, 8.2, 8.3, and 8.4.0 has been dropped.
- Development and contribution tooling now uses PHPUnit **13.4.5 or higher**, replacing PHPUnit 11.
- No changes to public APIs, runtime dependencies other than the PHP floor, or robots.txt, meta-tag, and header parsing behavior.

### What's changed

- Upgrade PHPUnit to 13, migrate its XML configuration, align the PHP CI matrix with the supported floor, and document local HTTP test setup (#90).
- Reuse PHPUnit test attributes and PHP 8.6 CI coverage already merged in #91; isolate the source-string test from a live external website using the local HTTP fixture (#92).
- Preserve the Spatie-hosted README advertisement assets.

### Verification

- Corrected PR head passed all eight checks, including push and pull-request test runs on PHP 8.4, 8.5, and 8.6.
- Full local suite on PHP 8.4.27: **57 tests, 172 assertions**, no skips or PHPUnit deprecations, with both PHPUnit 13.4.5 and 13.4.6.
- Composer strict validation, platform requirements, and security audit passed.

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.5.5...2.6.0

## 2.5.5 - 2026-10-17

### Fixed

- Allow rules containing wildcards (`*`) or end anchors (`$`) can now override less-specific Disallow rules. Fixes #88.
- Allow and Disallow specificity now use the same pattern matching, so a longer matching wildcard Disallow also correctly overrides a shorter Allow.
- Allow wins when matching Allow and Disallow rules have equal lengths, following RFC 9309 section 2.2.2.

### Compatibility note

These corrections can change crawl decisions in either direction: some previously denied URLs become allowed, and some previously allowed URLs become denied. There are no public API or dependency changes.

### Verification

- Full local suite: 57 tests, 172 assertions, no skips or failures.
- GitHub CI passed on PHP 8.2, 8.3, 8.4, and 8.5.

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.5.4...2.5.5

## 2.5.4 - 2026-02-25

Send user agent header with file_get_contents requests to prevent Cloudflare and similar WAFs from blocking requests

## 2.5.3 - 2025-11-20

### What's Changed

* Bump stefanzweifel/git-auto-commit-action from 6 to 7 by @dependabot\[bot\] in https://github.com/spatie/robots-txt/pull/78
* Revert meta content change by @Nathanw in https://github.com/spatie/robots-txt/pull/80

### New Contributors

* @Nathanw made their first contribution in https://github.com/spatie/robots-txt/pull/80

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.5.2...2.5.3

## 2.5.2 - 2025-09-19

### What's Changed

* Bump aglipanci/laravel-pint-action from 2.5 to 2.6 by @dependabot\[bot\] in https://github.com/spatie/robots-txt/pull/73
* Bump actions/checkout from 4 to 5 by @dependabot\[bot\] in https://github.com/spatie/robots-txt/pull/72
* Update issue template by @AlexVanderbist in https://github.com/spatie/robots-txt/pull/77
* fix(#75) : fix an issue that subsequence file_get_contents calls can cause 429 status error by @sebestenyb in https://github.com/spatie/robots-txt/pull/76

### New Contributors

* @AlexVanderbist made their first contribution in https://github.com/spatie/robots-txt/pull/77
* @sebestenyb made their first contribution in https://github.com/spatie/robots-txt/pull/76

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.5.1...2.5.2

## 2.5.1 - 2025-07-01

### What's Changed

* Bump stefanzweifel/git-auto-commit-action from 5 to 6 by @dependabot in https://github.com/spatie/robots-txt/pull/68
* fix: fix warnings and avoid unused variables by @chapeupreto in https://github.com/spatie/robots-txt/pull/71

### New Contributors

* @chapeupreto made their first contribution in https://github.com/spatie/robots-txt/pull/71

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.5.0...2.5.1

## 2.5.0 - 2025-05-23

### What's Changed

* Implement RobotsTxt->whyDisallows($path, $userAgent) to find why a path was disallowed by @gvlasov in https://github.com/spatie/robots-txt/pull/66

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.4.0...2.5.0

## 2.4.0 - 2025-05-22

### What's Changed

* Bump aglipanci/laravel-pint-action from 2.4 to 2.5 by @dependabot in https://github.com/spatie/robots-txt/pull/63
* Bump dependabot/fetch-metadata from 2.3.0 to 2.4.0 by @dependabot in https://github.com/spatie/robots-txt/pull/64
* Implement crawl-delay directive for robots.txt by @gvlasov in https://github.com/spatie/robots-txt/pull/65

### New Contributors

* @gvlasov made their first contribution in https://github.com/spatie/robots-txt/pull/65

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.3.1...2.4.0

## 2.3.1 - 2025-01-31

### What's Changed

* Bump dependabot/fetch-metadata from 2.2.0 to 2.3.0 by @dependabot in https://github.com/spatie/robots-txt/pull/62
* RobotsTxt: add missing class property - allowsPerUserAgent by @DavidGoodwin in https://github.com/spatie/robots-txt/pull/61

### New Contributors

* @DavidGoodwin made their first contribution in https://github.com/spatie/robots-txt/pull/61

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.3.0...2.3.1

## 2.3.0 - 2025-01-27

### What's Changed

* Update phpunit/phpunit requirement from ^9.0|^10.0 to ^11.5.2 by @dependabot in https://github.com/spatie/robots-txt/pull/59
* "Allow" Handling by @Dwarfex in https://github.com/spatie/robots-txt/pull/60

### New Contributors

* @Dwarfex made their first contribution in https://github.com/spatie/robots-txt/pull/60

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.2.3...2.3.0

## 2.2.3 - 2024-10-22

### What's Changed

* avoid expensive queries that do not change certain results by @elcapo in https://github.com/spatie/robots-txt/pull/53

### New Contributors

* @elcapo made their first contribution in https://github.com/spatie/robots-txt/pull/53

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.2.2...2.2.3

## 2.2.2 - 2024-09-25

### What's Changed

* Bump actions/checkout from 2 to 4 by @dependabot in https://github.com/spatie/robots-txt/pull/47
* Bump stefanzweifel/git-auto-commit-action from 4 to 5 by @dependabot in https://github.com/spatie/robots-txt/pull/48
* Fixes "case-sensitive" URI matching for Disallow rules in robots.txt by @mattfo0 in https://github.com/spatie/robots-txt/pull/46

### New Contributors

* @dependabot made their first contribution in https://github.com/spatie/robots-txt/pull/47
* @mattfo0 made their first contribution in https://github.com/spatie/robots-txt/pull/46

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.2.1...2.2.2

## 2.2.1 - 2024-08-09

### What's Changed

* Add missing use statement for InvalidArgumentException by @remcom in https://github.com/spatie/robots-txt/pull/44

### New Contributors

* @remcom made their first contribution in https://github.com/spatie/robots-txt/pull/44

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.2.0...2.2.1

## 2.2.0 - 2024-04-22

### What's Changed

* optionally allow partial matches and global groups by @resohead in https://github.com/spatie/robots-txt/pull/43

### New Contributors

* @resohead made their first contribution in https://github.com/spatie/robots-txt/pull/43

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.1.0...2.2.0

## 2.1.0 - 2024-04-19

### What's Changed

* Add some efficiencies to prevent unnecessary requests by @tsjason in https://github.com/spatie/robots-txt/pull/42

### New Contributors

* @tsjason made their first contribution in https://github.com/spatie/robots-txt/pull/42

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.0.3...2.1.0

## 2.0.3 - 2023-11-22

### What's Changed

- Update .gitattributes and ignore php_cs cache by @angeljqv in https://github.com/spatie/robots-txt/pull/36
- Update PHPUnit config to latest schema by @patinthehat in https://github.com/spatie/robots-txt/pull/39
- Add PHP 8.2 Support by @patinthehat in https://github.com/spatie/robots-txt/pull/38
- Fix deprecation message by @buismaarten in https://github.com/spatie/robots-txt/pull/41

### New Contributors

- @angeljqv made their first contribution in https://github.com/spatie/robots-txt/pull/36
- @buismaarten made their first contribution in https://github.com/spatie/robots-txt/pull/41

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.0.2...2.0.3

## 2.0.2 - 2022-05-18

## What's Changed

- Match meta tag for single quotes, often used by Wordpress sites by @gjportegies in https://github.com/spatie/robots-txt/pull/35

## New Contributors

- @gjportegies made their first contribution in https://github.com/spatie/robots-txt/pull/35

**Full Changelog**: https://github.com/spatie/robots-txt/compare/2.0.1...2.0.2

## 2.0.1 - 2021-05-06

- added x-robots-tag: none (#32)

## 2.0.0 - 2021-03-28

- require PHP 8+
- drop support for PHP 7.x
- convert syntax to PHP 8
- remove deprecated methods
- use php-cs-fixer & github workflow

## 1.0.10 - 2020-12-08

- handle multiple user-agent (#29)

## 1.0.9 - 2020-11-27

- add support for PHP 8.0 + move to GitHub actions (#27)

## 1.0.8 - 2020-09-12

- make user agent checks case-insensitive

## 1.0.7 - 2020-04-29

- fix find robots meta tag line if minified code (#23)

## 1.0.6 - 2020-04-07

- fix headers checking (nofollow, noindex) for custom userAgent (#21)

## 1.0.5 - 2019-08-08

- improvements around handling of wildcards, end-of-string, query string

## 1.0.4 - 2019-08-07

- improve readability

## 1.0.3 - 2019-03-11

- fix parsing robotstxt urls with keywords (#14)

## 1.0.2 - 2019-01-11

- make robots.txt check case insensitive

## 1.0.1 - 2018-05-07

- prevent exception if the domain has no robots.txt

## 1.0.0 - 2018-05-07

- initial release
