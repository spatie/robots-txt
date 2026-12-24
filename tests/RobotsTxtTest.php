<?php

namespace Spatie\Robots\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Robots\RobotsTxt;

class RobotsTxtTest extends TestCase
{
    #[Test]
    public function it_can_parse_content()
    {
        $robots = RobotsTxt::create(file_get_contents(__DIR__.'/data/robots.txt'));

        $this->assertInstanceOf(RobotsTxt::class, $robots);
    }

    #[Test]
    public function it_can_be_created_from_text_that_mentions_a_url_and_robots_txt(): void
    {
        foreach (["\n", "\r\n", "\r"] as $lineEnding) {
            $content = implode($lineEnding, [
                '# robots.txt for http://www.example.com/ and friends',
                'User-agent: *',
                'Disallow: /private',
            ]);

            $robots = RobotsTxt::create($content);

            $this->assertSame($content, $robots->content);
            $this->assertFalse($robots->allows('/private', 'foobot'));
            $this->assertTrue($robots->allows('/public', 'foobot'));
        }
    }

    #[Test]
    public function it_can_parse_content_from_a_source()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertInstanceOf(RobotsTxt::class, $robots);
    }

    #[Test]
    public function test_allowed_link_for_default_user_agent()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertTrue($robots->allows('/'));
    }

    #[Test]
    public function test_disallow_keyword_in_url_is_correctly_disallowed()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertFalse($robots->allows('/es/admin-disallow/', '*'));
    }

    #[Test]
    public function test_disallowed_link_for_default_user_agent()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertFalse($robots->allows('/en/admin/'));
    }

    #[Test]
    public function test_allowed_link_for_custom_user_agent()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertFalse($robots->allows('/test', 'google'));

        $this->assertTrue($robots
            ->exactMatchesOnly()
            ->allows('/no-agents', 'Mozilla/5.0 (compatible; UserAgent007/1.1)')
        );
        $this->assertFalse($robots
            ->withPartialMatches()
            ->allows('/no-agents', 'Mozilla/5.0 (compatible; UserAgent007/1.1)')
        );

        $this->assertTrue($robots
            ->ignoreGlobalGroup()
            ->withPartialMatches()
            ->allows('/nl/admin/', 'Mozilla/5.0 (compatible; UserAgent007/1.1)')
        );
        $this->assertFalse($robots
            ->includeGlobalGroup()
            ->withPartialMatches()
            ->allows('/nl/admin/', 'Mozilla/5.0 (compatible; UserAgent007/1.1)')
        );
    }

    #[Test]
    public function test_disallowed_link_for_custom_user_agent()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertFalse($robots->allows('/', 'google'));
    }

    #[Test]
    public function it_can_handle_an_invalid_robots_txt()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/invalid-robots.txt');

        $this->assertTrue($robots->allows('/'));
    }

    #[Test]
    public function it_can_handle_an_empty_robots_txt()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/empty-robots.txt');

        $this->assertTrue($robots->allows('/'));
    }

    #[Test]
    public function it_can_handle_star_in_pattern()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertTrue($robots->allows('/en/admin'));
        $this->assertFalse($robots->allows('/en/admin/'));
        $this->assertFalse($robots->allows('/en/admin/users'));
    }

    #[Test]
    public function it_can_handle_dollar_in_pattern()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertTrue($robots->allows('/fr/ad'));
        $this->assertFalse($robots->allows('/fr/admin'));
        $this->assertTrue($robots->allows('/fr/admin/'));
        $this->assertTrue($robots->allows('/fr/admin?'));
        $this->assertTrue($robots->allows('/fr/admin?test'));
    }

    #[Test]
    public function it_can_handle_query_strings()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertTrue($robots->allows('/en/admin'));
        $this->assertTrue($robots->allows('/en/admin?id=123'));
        $this->assertFalse($robots->allows('/en/admin?print'));
        $this->assertFalse($robots->allows('/en/admin?print=true'));
    }

    #[Test]
    public function a_path_that_ends_with_a_colon_and_digits_is_matched(): void
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /tag/\nAllow: /tag/php:8\nDisallow: /list?page:\n");

        foreach (['', 'https://example.com', 'https://example.com:8080'] as $host) {
            $this->assertFalse($robots->allows($host.'/tag/page:1', 'foobot'));
            $this->assertFalse($robots->allows($host.'/tag/a:1/b:2', 'foobot'));
            $this->assertFalse($robots->allows($host.'/list?page:2', 'foobot'));
            $this->assertTrue($robots->allows($host.'/tag/php:8', 'foobot'));
            $this->assertTrue($robots->allows($host.'/tags:1', 'foobot'));
        }

        $this->assertSame('/tag/', $robots->whyDisallows('/tag/page:1', 'foobot')[0]->basePath);
    }

    #[Test]
    public function a_url_without_a_path_is_matched_as_the_root_path(): void
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /\n");

        $this->assertFalse($robots->allows('https://example.com'));
        $this->assertFalse($robots->allows('https://example.com/'));
        $this->assertFalse($robots->allows('https://example.com?page=2'));
        $this->assertFalse($robots->allows('https://example.com#top'));
        $this->assertFalse($robots->allows('https://example.com?page=2#top'));
        $this->assertFalse($robots->allows('https://example.com?'));

        $robots = new RobotsTxt("User-agent: *\nAllow: /$\nDisallow: /\n");

        $this->assertTrue($robots->allows('https://example.com'));
        $this->assertTrue($robots->allows('https://example.com/'));
        $this->assertTrue($robots->allows('https://example.com#top'));
        $this->assertFalse($robots->allows('https://example.com?page=2'));
        $this->assertFalse($robots->allows('https://example.com?page=2#top'));
        $this->assertFalse($robots->allows('https://example.com?'));
        $this->assertFalse($robots->allows('https://example.com?#top'));
        $this->assertFalse($robots->allows('https://example.com/other'));
    }

    #[Test]
    public function a_query_rule_matches_a_url_without_a_path_and_ignores_its_fragment(): void
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /?page=2$\n");

        $this->assertFalse($robots->allows('https://example.com?page=2'));
        $this->assertFalse($robots->allows('https://example.com?page=2#top'));
        $this->assertFalse($robots->allows('https://example.com/?page=2'));
        $this->assertTrue($robots->allows('https://example.com?page=3'));
        $this->assertTrue($robots->allows('https://example.com#page=2'));
        $this->assertTrue($robots->allows('https://example.com/other?page=2'));
    }

    #[Test]
    public function the_allows_user_agent_check_is_case_insensitive()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertTrue($robots->allows('/', 'UserAgent007'));
        $this->assertTrue($robots->allows('/', strtolower('UserAgent007')));
    }

    #[Test]
    public function the_disallows_user_agent_check_is_case_insensitive()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertFalse($robots->allows('/no-agents', 'UserAgent007'));
        $this->assertFalse($robots->allows('/no-agents', strtolower('UserAgent007')));
    }

    #[Test]
    public function the_disallows_uri_check_is_case_sensitive()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertFalse($robots->allows('/Case-Sensitive/Disallow'));
        $this->assertTrue($robots->allows(strtolower('/Case-Sensitive/Disallow')));
    }

    #[Test]
    public function it_can_handle_multiple_user_agent_query_strings()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertFalse($robots->allows('/en/admin?print=true', 'UserAgent010'));
        $this->assertFalse($robots->allows('/en/admin?print=true', 'UserAgent011'));
        $this->assertTrue($robots->allows('/en/admin?print=true', 'UserAgent012'));
        $this->assertTrue($robots->allows('/en/admin?print=true', 'UserAgent013'));
    }

    #[Test]
    public function it_can_handle_multiple_user_agent_root_path()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertTrue($robots->allows('/', 'UserAgent010'));
        $this->assertTrue($robots->allows('/', 'UserAgent011'));
        $this->assertTrue($robots->allows('/', 'UserAgent012'));
        $this->assertTrue($robots->allows('/', 'UserAgent013'));
    }

    #[Test]
    public function it_can_handle_multiple_user_agent_first_in_list()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertTrue($robots->allows('/fr/ad', 'UserAgent010'));
        $this->assertFalse($robots->allows('/fr/admin', 'UserAgent010'));
        $this->assertTrue($robots->allows('/fr/admin/', 'UserAgent010'));
        $this->assertTrue($robots->allows('/fr/admin?', 'UserAgent010'));
        $this->assertTrue($robots->allows('/fr/admin?test', 'UserAgent010'));
    }

    #[Test]
    public function it_can_handle_multiple_user_agent_last_in_list()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertTrue($robots->allows('/fr/ad', 'UserAgent011'));
        $this->assertFalse($robots->allows('/fr/admin', 'UserAgent011'));
        $this->assertTrue($robots->allows('/fr/admin/', 'UserAgent011'));
        $this->assertTrue($robots->allows('/fr/admin?', 'UserAgent011'));
        $this->assertTrue($robots->allows('/fr/admin?test', 'UserAgent011'));
    }

    #[Test]
    public function it_can_handle_multiple_user_agent_first_in_list_with_empty_and_comment_lines()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertTrue($robots->allows('/fr/ad', 'UserAgent012'));
        $this->assertTrue($robots->allows('/fr/admin', 'UserAgent012'));
        $this->assertTrue($robots->allows('/fr/admin/', 'UserAgent012'));
        $this->assertTrue($robots->allows('/fr/admin?', 'UserAgent012'));
        $this->assertTrue($robots->allows('/fr/admin?test', 'UserAgent012'));
        $this->assertFalse($robots->allows('/es/admin-disallow/', 'UserAgent013'));
    }

    #[Test]
    public function it_can_handle_multiple_user_agent_last_in_list_with_empty_and_comment_line()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');

        $this->assertTrue($robots->allows('/fr/ad', 'UserAgent013'));
        $this->assertTrue($robots->allows('/fr/admin', 'UserAgent013'));
        $this->assertTrue($robots->allows('/fr/admin/', 'UserAgent013'));
        $this->assertTrue($robots->allows('/fr/admin?', 'UserAgent013'));
        $this->assertTrue($robots->allows('/fr/admin?test', 'UserAgent013'));
        $this->assertFalse($robots->allows('/es/admin-disallow/', 'UserAgent013'));
    }

    #[Test]
    public function it_can_handle_explicit_multiple_allows_after_generic_deny()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');
        $this->assertTrue($robots->allows('/abc/1234/explicit.html'));
        $this->assertFalse($robots->allows('/abc/1234'));
        $this->assertFalse($robots->allows('/abc/1234/not_mentioned.html'));
        $this->assertFalse($robots->allows('/abc/1234/folder/not_mentioned.html'));
        $this->assertFalse($robots->allows('/abc/1235/folder/not_mentioned.html'));
    }

    #[Test]
    public function it_can_handle_explicit_multiple_allows_after_generic_deny_for_only_me()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots.txt');
        $this->assertTrue($robots->allows('/xyz/1234/explicit.html', 'only-me'));
        $this->assertFalse($robots->allows('/xyz/1234', 'only-me'));
        $this->assertFalse($robots->allows('/xyz/1234/not_mentioned.html', 'only-me'));
        $this->assertFalse($robots->allows('/xyz/1234/folder/not_mentioned.html', 'only-me'));
        $this->assertFalse($robots->allows('/xyz/1235/folder/not_mentioned.html', 'only-me'));
    }

    #[Test]
    public function it_can_handle_weighted_allow()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots_weight.txt');
        $this->assertTrue($robots->allows('/nb/reindrift/', 'only-me'));
        $this->assertTrue($robots->allows('/sitemap.xml', 'only-me'));
        $this->assertFalse($robots->allows('/some_random/sub/site', 'only-me'));
    }

    #[Test]
    public function a_longer_allow_with_wildcards_overrides_a_disallow()
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /policies/\nAllow: /*/shipping-policy\nAllow: */policies/terms-of-service\n");

        $this->assertTrue($robots->allows('https://example.com/policies/shipping-policy'));
        $this->assertTrue($robots->allows('/policies/terms-of-service'));
        $this->assertFalse($robots->allows('/policies/refund-policy'));
    }

    #[Test]
    public function an_allow_with_an_end_anchor_overrides_a_disallow_only_at_the_end_of_the_path()
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /files/\nAllow: /files/*.html$\n");

        $this->assertTrue($robots->allows('/files/report.html'));
        $this->assertFalse($robots->allows('/files/report.html?download=1'));
        $this->assertFalse($robots->allows('/files/report.pdf'));
    }

    #[Test]
    public function a_longer_disallow_with_wildcards_overrides_an_allow()
    {
        $robots = new RobotsTxt("User-agent: *\nAllow: /shop/\nDisallow: /shop/*/checkout\n");

        $this->assertTrue($robots->allows('/shop/shoes'));
        $this->assertFalse($robots->allows('/shop/shoes/checkout'));
    }

    #[Test]
    public function an_allow_wins_over_an_equally_long_disallow()
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /abc\nAllow: /abc\nDisallow: /def/\nAllow: /de*/\n");

        $this->assertTrue($robots->allows('/abcd'));
        $this->assertTrue($robots->allows('/def/page'));
    }

    #[Test]
    public function a_full_user_agent_header_matches_the_group_of_its_product_token()
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /admin/\n\nUser-agent: MyBot\nDisallow: /private/\n");

        $this->assertFalse($robots->allows('/private/page', 'MyBot/1.0 (+https://example.com/bot)'));
        $this->assertTrue($robots->allows('/admin/page', 'MyBot/1.0 (+https://example.com/bot)'));
    }

    #[Test]
    public function a_group_named_with_a_version_matches_its_product_token()
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /admin/\n\nUser-agent: MyBot/1.0\nDisallow: /private/\nCrawl-delay: 10\n");

        $this->assertFalse($robots->allows('/private/page', 'MyBot'));
        $this->assertFalse($robots->allows('/private/page', 'MyBot/2.0 (+https://example.com/bot)'));
        $this->assertTrue($robots->allows('/admin/page', 'MyBot'));
        $this->assertSame('10', $robots->crawlDelay('MyBot/1.0'));
        $this->assertCount(1, $robots->withPartialMatches()->whyDisallows('/private/page', 'MyBot/1.0'));
    }

    #[Test]
    public function a_group_without_allow_rules_does_not_get_the_allow_rules_of_the_global_group()
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /\nAllow: /public/products/\n\nUser-agent: mybot\nDisallow: /public/\n");

        $this->assertFalse($robots->allows('/public/products/shoes', 'mybot'));
        $this->assertTrue($robots->allows('/public/products/shoes'));
    }

    #[Test]
    public function groups_for_the_same_user_agent_are_combined()
    {
        $robots = new RobotsTxt("User-agent: mybot\nDisallow: /a/\nAllow: /a/public\n\nUser-agent: *\nDisallow: /private/\n\nUser-agent: mybot\nDisallow: /b/\n");

        $this->assertFalse($robots->allows('/a/page', 'mybot'));
        $this->assertTrue($robots->allows('/a/public', 'mybot'));
        $this->assertFalse($robots->allows('/b/page', 'mybot'));
        $this->assertTrue($robots->allows('/private/page', 'mybot'));
    }

    #[Test]
    public function product_tokens_preserve_existing_user_agent_names_with_punctuation(): void
    {
        $robots = new RobotsTxt("User-agent: Bot.One\nDisallow: /one/\nCrawl-delay: 3\n\nUser-agent: Bot.Two\nDisallow: /two/\nCrawl-delay: 7\n");

        foreach (['Bot.One', 'BOT.ONE/1.0 (+https://example.com)'] as $userAgent) {
            $this->assertFalse($robots->allows('/one/page', $userAgent));
            $this->assertTrue($robots->allows('/two/page', $userAgent));
            $this->assertSame('3', $robots->crawlDelay($userAgent));
            $this->assertSame('bot.one', $robots->whyDisallows('/one/page', $userAgent)[0]->userAgent);
        }

        $this->assertTrue($robots->withPartialMatches()->allows('/two/page', 'Bot.One'));
        $this->assertFalse($robots->allows('/two/page', 'Bot.Two'));
    }

    #[Test]
    public function an_empty_named_group_does_not_use_global_rules(): void
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /\n\nUser-agent: MyBot\n");

        $this->assertTrue($robots->allows('/private', 'mybot'));
        $this->assertNull($robots->whyDisallows('/private', 'MyBot/1.0'));
        $this->assertFalse($robots->allows('/private', 'OtherBot'));
        $this->assertTrue($robots->ignoreGlobalGroup()->allows('/private', 'OtherBot'));
    }

    #[Test]
    public function repeated_groups_combine_allows_for_shared_agents_and_global_rules(): void
    {
        $robots = new RobotsTxt("User-agent: MyBot\nUser-agent: OtherBot\nDisallow: /private/\n\nUser-agent: *\nDisallow: /global/\n\nUser-agent: MYBOT/1.0\nAllow: /private/public/\n\nUser-agent: *\nDisallow: /other/\n");

        $this->assertFalse($robots->allows('/private/page', 'MyBot'));
        $this->assertTrue($robots->allows('/private/public/page', 'MyBot'));
        $this->assertFalse($robots->allows('/private/public/page', 'OtherBot'));
        $this->assertFalse($robots->allows('/global/page', 'UnknownBot'));
        $this->assertFalse($robots->allows('/other/page', 'UnknownBot'));
        $this->assertTrue($robots->allows('/global/page', 'MyBot'));
        $this->assertTrue($robots->allows('/other/page', 'MyBot'));
    }

    #[Test]
    public function it_can_parse_common_crawl_delay()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots_crawl_delay.txt');
        $crawlDelay = $robots->crawlDelay('only-me');
        $this->assertEquals('10', $crawlDelay);
    }

    #[Test]
    public function it_can_parse_individual_user_agent_crawl_delay()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots_crawl_delay.txt');
        $crawlDelay = $robots->crawlDelay('google');
        $this->assertEquals('5', $crawlDelay);
    }

    #[Test]
    public function it_can_parse_fractional_crawl_delay()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots_crawl_delay.txt');
        $crawlDelay = $robots->crawlDelay('bing');
        $this->assertEquals('1.5', $crawlDelay);
    }

    #[Test]
    public function it_can_apply_crawl_delay_to_multiple_user_agents()
    {
        $robots = RobotsTxt::readFrom(__DIR__.'/data/robots_crawl_delay.txt');
        $this->assertEquals('1.5', $robots->crawlDelay('bing'));
        $this->assertEquals('1.5', $robots->crawlDelay('yandex'));
    }

    #[Test]
    public function it_parses_crawl_delay_directive_case_insensitive()
    {
        $robots = new RobotsTxt('
            User-agent: *
            CrAwL-dElAy: 2
        ');
        $this->assertEquals(2, $robots->crawlDelay('bing'));
    }

    #[Test]
    public function it_has_crawl_delay_for_default_user_agent_if_it_is_defined()
    {
        $robots = new RobotsTxt('
            User-agent: *
            CrAwL-dElAy: 2
        ');
        $this->assertEquals(2, $robots->crawlDelay('*'));
    }

    #[Test]
    public function it_has_null_crawl_delay_for_default_user_agent_if_it_is_not_defined()
    {
        $robots = new RobotsTxt('
            User-agent: bing
            CrAwL-dElAy: 2
        ');
        $this->assertNull($robots->crawlDelay('*'));
    }

    #[Test]
    public function it_can_tell_why_path_is_disallowed_for_user_agent()
    {
        $robots = new RobotsTxt(
            '
            User-agent: *
            Disallow: /hello
        '
        );
        $reasons = $robots->whyDisallows('/hello', 'google');
        $this->assertNotNull($reasons);
        $this->assertCount(1, $reasons);
        $this->assertEquals('*', $reasons[0]->userAgent);
        $this->assertEquals('/hello', $reasons[0]->basePath);
    }

    #[Test]
    public function it_can_tell_why_path_is_disallowed_for_a_full_user_agent_header()
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /admin/\n\nUser-agent: MyBot\nDisallow: /private/\n");

        $reasons = $robots->whyDisallows('/private/page', 'MyBot/1.0 (+https://example.com/bot)');

        $this->assertCount(1, $reasons);
        $this->assertEquals('mybot', $reasons[0]->userAgent);
        $this->assertEquals('/private/', $reasons[0]->basePath);
    }

    #[Test]
    public function it_returns_null_for_disallow_reasons_if_path_is_allowed()
    {
        $robots = new RobotsTxt(
            '
            User-agent: *
            Disallow: /hello
        '
        );
        $reasons = $robots->whyDisallows('/goodbye', 'google');
        $this->assertNull($reasons);
    }

    #[Test]
    public function it_can_return_multiple_reasons_for_disallow()
    {
        $robots = new RobotsTxt(
            '
            User-agent: *
            Disallow: /hello
            
            User-agent: google
            Disallow: /hello
            
            User-agent: bing
            Disallow: /hello-world
        '
        );
        $reasons = $robots->whyDisallows('/hello-world', 'google');
        $this->assertNotNull($reasons);
        $this->assertCount(2, $reasons);
        $this->assertEquals('google', $reasons[0]->userAgent);
        $this->assertEquals('/hello', $reasons[0]->basePath);
        $this->assertEquals('*', $reasons[1]->userAgent);
        $this->assertEquals('/hello', $reasons[1]->basePath);
    }

    #[Test]
    public function it_has_disallow_overridden_by_allow_in_reasons()
    {
        $robots = new RobotsTxt(
            '
            User-agent: *
            Disallow: /hello
            
            User-agent: google
            Disallow: /hello
            
            User-agent: google
            Allow: /hello-world
        '
        );
        $reasons = $robots->whyDisallows('/hello-world', 'google');
        $this->assertNull($reasons);
    }

    #[Test]
    public function it_finds_disallow_reasons_for_default_user_agent()
    {
        $robots = new RobotsTxt(
            '
            User-agent: *
            Disallow: /hello
            
            User-agent: google
            Disallow: /hello
            
            User-agent: google
            Allow: /hello-world
        '
        );
        $reasons = $robots->whyDisallows('/hello-world', '*');
        $this->assertNotNull($reasons);
        $this->assertCount(1, $reasons);
        $this->assertEquals('*', $reasons[0]->userAgent);
        $this->assertEquals('/hello', $reasons[0]->basePath);
    }

    #[Test]
    public function it_can_find_multiple_disallow_reasons_per_user_agent()
    {
        $robots = new RobotsTxt(
            '
            User-agent: *
            Disallow: /hello
            Disallow: /hello-world
            Disallow: /goodbye
            
            User-agent: google
            Disallow: /hello
            Disallow: /hello-world
            Disallow: /hello-kitty
        '
        );
        $reasons = $robots->whyDisallows('/hello-world', 'google');
        $this->assertNotNull($reasons);
        $this->assertCount(4, $reasons);
        $this->assertEquals('google', $reasons[0]->userAgent);
        $this->assertEquals('/hello', $reasons[0]->basePath);
        $this->assertEquals('google', $reasons[1]->userAgent);
        $this->assertEquals('/hello-world', $reasons[1]->basePath);
        $this->assertEquals('*', $reasons[2]->userAgent);
        $this->assertEquals('/hello', $reasons[2]->basePath);
        $this->assertEquals('*', $reasons[3]->userAgent);
        $this->assertEquals('/hello-world', $reasons[3]->basePath);
    }

    #[Test]
    public function it_can_tell_why_path_is_disallowed_by_a_wildcard_rule(): void
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /*?add-to-cart=\nDisallow: /*.pdf$\n");

        $this->assertSame('/*?add-to-cart=', $robots->whyDisallows('/shop?add-to-cart=12', 'google')[0]->basePath);
        $this->assertSame('/*.pdf$', $robots->whyDisallows('/files/report.pdf', 'google')[0]->basePath);
        $this->assertNull($robots->whyDisallows('/files/report.pdf/preview', 'google'));
        $this->assertNull($robots->whyDisallows('/shop?other=12', 'google'));
    }

    #[Test]
    #[TestWith(['https://example.com/private/page', '/private', '/private'])]
    #[TestWith(['https://example.com', '/$', '/$'])]
    #[TestWith(['https://example.com?cart=12#fragment', '/?cart=', '/?cart='])]
    #[TestWith(['https://example.com?#fragment', '/?$', '/?$'])]
    #[TestWith(['https://example.com/private#fragment', '/private$', '/private$'])]
    #[TestWith(['https://example.com/private/preview', '/private$', '/'])]
    #[TestWith(['https://example.com/caf%c3%a9/menu', '/café/*', '/caf%C3%A9/*'])]
    #[TestWith(['https://example.com/café/menu', '/caf%c3%a9/*', '/caf%C3%A9/*'])]
    public function it_can_tell_why_a_full_url_is_disallowed(string $url, string $rule, string $expectedRule): void
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: {$rule}\nDisallow: /\n");

        $reasons = $robots->whyDisallows($url, 'google');

        $this->assertFalse($robots->allows($url, 'google'));
        $this->assertSame($expectedRule, $reasons[0]->basePath);
        $this->assertCount($expectedRule === '/' ? 1 : 2, $reasons);
        $this->assertSame('*', $reasons[0]->userAgent);
    }

    #[Test]
    public function it_does_not_give_an_empty_disallow_as_a_reason(): void
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow:\n\nUser-agent: google\nDisallow: /hello\n");

        $reasons = $robots->whyDisallows('/hello', 'google');

        $this->assertCount(1, $reasons);
        $this->assertSame('google', $reasons[0]->userAgent);
    }

    #[Test]
    public function it_ignores_comments_at_the_end_of_a_line(): void
    {
        $robots = RobotsTxt::create("# full-line comment\nUser-agent: foobot # our crawler\nDisallow: /private # keep out\nAllow: /private/public#ok\nCrawl-delay: 2.5 # seconds\n");

        $this->assertFalse($robots->allows('/private', 'foobot'));
        $this->assertTrue($robots->allows('/private/public', 'foobot'));
        $this->assertTrue($robots->allows('/other', 'foobot'));
        $this->assertSame('2.5', $robots->crawlDelay('foobot'));
        $this->assertSame('/private', $robots->whyDisallows('/private/page', 'foobot')[0]->basePath);
    }

    #[Test]
    public function it_preserves_percent_encoded_hashes_in_rules(): void
    {
        $robots = RobotsTxt::create("User-agent: *\nDisallow: /private%23part#comment\nAllow: /private%23part/public#comment\n");

        $this->assertFalse($robots->allows('/private%23part'));
        $this->assertTrue($robots->allows('/private'));
        $this->assertTrue($robots->allows('/private%23part/public'));
    }

    #[Test]
    public function non_ascii_characters_in_rules_match_percent_encoded_urls(): void
    {
        $robots = RobotsTxt::create("User-agent: *\nDisallow: /café/\nAllow: /café/menu\nDisallow: /%e3%83%84\n");

        $this->assertFalse($robots->allows('https://example.com/caf%C3%A9/'));
        $this->assertTrue($robots->allows('https://example.com/caf%C3%A9/menu'));
        $this->assertFalse($robots->allows('https://example.com/%E3%83%84'));
        $this->assertCount(1, $robots->whyDisallows('/caf%C3%A9/', 'mybot'));

        $this->assertFalse($robots->allows('/café/'));
        $this->assertTrue($robots->allows('/café/menu'));
        $this->assertFalse($robots->allows('/caf%c3%a9/'));
    }

    #[Test]
    #[TestWith(['/café/', '/caf%C3%A9/'])]
    #[TestWith(['/caf%c3%a9/', '/café/'])]
    #[TestWith(['/ツ/😀/', '/%e3%83%84/%f0%9f%98%80/'])]
    #[TestWith(['/search?q=café', '/search?q=caf%c3%a9'])]
    public function encoded_and_unencoded_paths_match_the_same_rules(string $rule, string $path): void
    {
        $robots = RobotsTxt::create("User-agent: *\nDisallow: {$rule}\nAllow: {$rule}public\n");

        $this->assertFalse($robots->allows($path));
        $this->assertFalse($robots->allows('https://example.com'.$path));
        $this->assertTrue($robots->allows($path.'public'));
        $this->assertTrue($robots->allows('/unrelated'));

        $reasons = $robots->whyDisallows($path, 'mybot');

        $this->assertCount(1, $reasons);
        $this->assertSame('*', $reasons[0]->userAgent);
    }

    #[Test]
    public function encoding_preserves_wildcards_anchors_and_rule_precedence(): void
    {
        $robots = RobotsTxt::create("User-agent: *\nDisallow: /café/*$\nAllow: /caf%c3%a9/public\nDisallow: /café/public/private\n");

        $this->assertFalse($robots->allows('/caf%C3%A9/menu'));
        $this->assertTrue($robots->allows('/café/public/page'));
        $this->assertFalse($robots->allows('/caf%c3%a9/public/private/page'));
        $this->assertTrue($robots->allows('/caf%C3%A9'));
        $this->assertTrue($robots->allows('/prefix/caf%C3%A9/menu'));

        $robots = RobotsTxt::create("User-agent: *\nDisallow: /café\nAllow: /caf%c3%a9\n");

        $this->assertTrue($robots->allows('/café/menu'));

        $robots = RobotsTxt::create("User-agent: *\nDisallow: /café$\n");

        $this->assertFalse($robots->allows('/caf%C3%A9'));
        $this->assertTrue($robots->allows('/caf%C3%A9/menu'));
        $this->assertTrue($robots->allows('/CAF%C3%A9'));
    }

    #[Test]
    #[TestWith(['/café%2fsecret', '/caf%C3%A9%2Fsecret', '/café/secret'])]
    #[TestWith(['/café%2A', '/caf%C3%A9%2a', '/caféX'])]
    #[TestWith(['/café%24', '/caf%C3%A9%24', '/café'])]
    #[TestWith(['/café%252F', '/caf%C3%A9%252F', '/café%2F'])]
    #[TestWith(['/café%zz', '/caf%C3%A9%zz', '/café%ZZ'])]
    public function encoding_preserves_reserved_double_encoded_and_invalid_escapes(string $rule, string $matchingPath, string $differentPath): void
    {
        $robots = RobotsTxt::create("User-agent: *\nDisallow: {$rule}\n");

        $this->assertFalse($robots->allows($matchingPath));
        $this->assertTrue($robots->allows($differentPath));
    }

    #[Test]
    public function comment_lines_do_not_separate_user_agents_or_create_rules(): void
    {
        $robots = RobotsTxt::create("User-agent: foobot\n \t# comment\n\nUser-agent: barbot\nDisallow: # empty rule\nAllow: # empty rule\nCrawl-delay: 1.5\n");

        foreach (['foobot', 'barbot'] as $userAgent) {
            $this->assertTrue($robots->allows('/anything', $userAgent));
            $this->assertSame('1.5', $robots->crawlDelay($userAgent));
        }
    }

    #[Test]
    public function it_allows_tabs_after_the_colon(): void
    {
        $robots = RobotsTxt::create("User-agent:\t foobot\t\nDisallow: \t/private\t\nAllow:\t/private/public\t\nCrawl-delay:\t5\t\n");

        $this->assertFalse($robots->allows('/private', 'foobot'));
        $this->assertTrue($robots->allows('/private/public', 'foobot'));
        $this->assertTrue($robots->allows('/other', 'foobot'));
        $this->assertSame('5', $robots->crawlDelay('foobot'));
    }

    #[Test]
    public function it_splits_lines_on_any_line_ending(): void
    {
        foreach (["\n", "\r\n", "\r"] as $lineEnding) {
            $robots = RobotsTxt::create(implode($lineEnding, ['User-agent: foobot', 'Disallow: /private', 'Allow: /private/public', 'Crawl-delay: 2.5', 'User-agent: barbot', 'Disallow: /', 'Crawl-delay: 7']));

            $this->assertFalse($robots->allows('/private', 'foobot'), json_encode($lineEnding));
            $this->assertTrue($robots->allows('/private/public', 'foobot'), json_encode($lineEnding));
            $this->assertTrue($robots->allows('/other', 'foobot'), json_encode($lineEnding));
            $this->assertFalse($robots->allows('/other', 'barbot'), json_encode($lineEnding));
            $this->assertSame('2.5', $robots->crawlDelay('foobot'));
            $this->assertSame('7', $robots->crawlDelay('barbot'));
        }
    }

    #[Test]
    public function it_splits_mixed_line_endings(): void
    {
        $robots = RobotsTxt::create("User-agent: foobot\rDisallow: /private\r\nAllow: /private/public\nCrawl-delay: 3\r");

        $this->assertFalse($robots->allows('/private', 'foobot'));
        $this->assertTrue($robots->allows('/private/public', 'foobot'));
        $this->assertSame('3', $robots->crawlDelay('foobot'));
    }

    #[Test]
    public function it_ignores_records_other_than_allow_and_disallow(): void
    {
        $robots = RobotsTxt::create(implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Noindex: /drafts',
            'Nofollow: /',
            'Sitemap: /sitemap.xml',
            'Hostname: /private',
        ]));

        $this->assertFalse($robots->allows('/admin', 'foobot'));
        $this->assertTrue($robots->allows('/drafts', 'foobot'));
        $this->assertTrue($robots->allows('/', 'foobot'));
        $this->assertTrue($robots->allows('/sitemap.xml', 'foobot'));
        $this->assertTrue($robots->allows('/private', 'foobot'));
        $this->assertNull($robots->whyDisallows('/drafts', 'foobot'));
    }

    #[Test]
    public function other_records_cannot_allow_a_disallowed_path(): void
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /café/\nOther: /café/public\n");

        $this->assertFalse($robots->allows('/caf%C3%A9/public', 'foobot'));
        $this->assertFalse($robots->allows('https://example.com/caf%c3%a9/public/page', 'foobot'));

        $reasons = $robots->whyDisallows('https://example.com/caf%C3%A9/public', 'foobot');

        $this->assertCount(1, $reasons);
        $this->assertSame('/caf%C3%A9/', $reasons[0]->basePath);
        $this->assertSame('*', $reasons[0]->userAgent);
    }

    #[Test]
    public function other_records_do_not_split_user_agent_lists_or_terminate_groups(): void
    {
        $robots = new RobotsTxt(implode("\n", [
            'User-agent: foobot',
            'Sitemap: /sitemap.xml',
            'User-agent: barbot',
            'Noindex: /drafts',
            'Disallow: /private',
            'Other: /private/public',
            'Allow: /private/public/manual',
            'Crawl-delay: 3',
            'User-agent: bazbot',
            'Allow: /baz',
            'Sitemap: /another.xml',
            'Disallow: /baz/private',
            'User-agent: foobot',
            'Disallow: /repeated',
            'User-agent: *',
            'Disallow: /fallback',
        ]));

        foreach (['foobot', 'barbot'] as $userAgent) {
            $this->assertFalse($robots->allows('/private', $userAgent));
            $this->assertFalse($robots->allows('/private/public', $userAgent));
            $this->assertTrue($robots->allows('/private/public/manual', $userAgent));
            $this->assertTrue($robots->allows('/drafts', $userAgent));
            $this->assertTrue($robots->allows('/sitemap.xml', $userAgent));
            $this->assertTrue($robots->allows('/fallback', $userAgent));
        }

        $this->assertSame('3', $robots->crawlDelay('barbot'));
        $this->assertFalse($robots->allows('/repeated', 'foobot'));
        $this->assertTrue($robots->allows('/repeated', 'barbot'));
        $this->assertTrue($robots->allows('/private', 'bazbot'));
        $this->assertFalse($robots->allows('/baz/private', 'bazbot'));
        $this->assertTrue($robots->allows('/fallback', 'bazbot'));
        $this->assertFalse($robots->allows('/fallback', 'unknownbot'));
    }

    #[Test]
    public function a_group_with_only_other_records_does_not_inherit_wildcard_rules(): void
    {
        $robots = new RobotsTxt("User-agent: *\nDisallow: /\nUser-agent: foobot\nNoindex: /drafts\nOther: /public\n");

        $this->assertTrue($robots->allows('/', 'foobot'));
        $this->assertTrue($robots->allows('/drafts', 'foobot'));
        $this->assertNull($robots->whyDisallows('/drafts', 'foobot'));
        $this->assertFalse($robots->allows('/', 'unknownbot'));
    }

    #[Test]
    #[TestWith(["\n", ''])]
    #[TestWith(["\r\n", ''])]
    #[TestWith(["\n", "\xEF\xBB\xBF"])]
    #[TestWith(["\r\n", "\xEF\xBB\xBF"])]
    public function it_parses_rules_with_or_without_a_utf8_byte_order_mark(string $lineEnding, string $prefix): void
    {
        $content = $prefix.implode($lineEnding, ['User-agent: *', 'Disallow: /', 'Allow: /public', 'Crawl-delay: 4', '']);
        $robots = RobotsTxt::create($content);

        $this->assertFalse($robots->allows('/', 'foobot'));
        $this->assertTrue($robots->allows('/public', 'foobot'));
        $this->assertSame('4', $robots->crawlDelay('foobot'));
        $this->assertSame($content, $robots->content);
    }

    #[Test]
    public function a_colon_at_the_end_of_a_rule_is_part_of_the_path(): void
    {
        $robots = new RobotsTxt(implode("\n", [
            'User-agent: *',
            'Disallow: /wiki/Special:',
            'Disallow : /help/',
            "Allow:\t/help/Public: # comment",
        ]));

        $this->assertFalse($robots->allows('/wiki/Special:', 'foobot'));
        $this->assertFalse($robots->allows('/wiki/Special:Search', 'foobot'));
        $this->assertTrue($robots->allows('/wiki/Special', 'foobot'));
        $this->assertTrue($robots->allows('/wiki/Special_relativity', 'foobot'));
        $this->assertTrue($robots->allows('/help/Public:', 'foobot'));
        $this->assertTrue($robots->allows('/help/Public:Contents', 'foobot'));
        $this->assertFalse($robots->allows('/help/Public', 'foobot'));
        $this->assertFalse($robots->allows('/help/Publications', 'foobot'));

        $reasons = $robots->whyDisallows('/wiki/Special:Search', 'foobot');

        $this->assertCount(1, $reasons);
        $this->assertSame('/wiki/Special:', $reasons[0]->basePath);
    }
}
