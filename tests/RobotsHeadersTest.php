<?php

namespace Spatie\Robots\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Robots\RobotsHeaders;

class RobotsHeadersTest extends TestCase
{
    #[Test]
    public function it_can_parse_headers()
    {
        $robots = RobotsHeaders::create([
            'X-custom: test',
            'X-Robots-Tag: nofollow',
            'X-Robots-Tag: google: noindex, nofollow',
        ]);

        $this->assertTrue($robots->mayIndex());
        $this->assertFalse($robots->mayFollow());

        $this->assertFalse($robots->mayIndex('google'));
        $this->assertFalse($robots->mayFollow('google'));

        $this->assertFalse($robots->mayFollow('other-bot'));
    }

    #[Test]
    public function it_can_parse_headers_with_none()
    {
        $robots = RobotsHeaders::create([
            'X-custom: test',
            'X-Robots-Tag: google: none',
        ]);

        $this->assertTrue($robots->mayIndex());
        $this->assertTrue($robots->mayFollow());

        $this->assertFalse($robots->mayIndex('google'));
        $this->assertFalse($robots->mayFollow('google'));

        $this->assertTrue($robots->mayIndex('other-bot'));
        $this->assertTrue($robots->mayFollow('other-bot'));

        $robots = RobotsHeaders::create([
            'X-custom: test',
            'X-Robots-Tag: none',
        ]);

        $this->assertFalse($robots->mayIndex());
        $this->assertFalse($robots->mayFollow());

        $this->assertFalse($robots->mayIndex('google'));
        $this->assertFalse($robots->mayFollow('google'));

        $this->assertFalse($robots->mayIndex('other-bot'));
        $this->assertFalse($robots->mayFollow('other-bot'));
    }

    #[Test]
    public function it_can_parse_headers_with_rules_that_have_values()
    {
        $robots = RobotsHeaders::create(['X-Robots-Tag: noindex, unavailable_after: 25 Jun 2010 15:00:00 PST']);

        $this->assertFalse($robots->mayIndex());
        $this->assertTrue($robots->mayFollow());

        $robots = RobotsHeaders::create(['X-Robots-Tag: max-snippet: 0, noindex']);

        $this->assertFalse($robots->mayIndex());
        $this->assertTrue($robots->mayFollow());

        $robots = RobotsHeaders::create(['X-Robots-Tag: google: nofollow, max-image-preview: none']);

        $this->assertTrue($robots->mayIndex());
        $this->assertTrue($robots->mayFollow());

        $this->assertTrue($robots->mayIndex('google'));
        $this->assertFalse($robots->mayFollow('google'));

        $robots = RobotsHeaders::create(['X-Robots-Tag: bingbot: max-image-preview:none']);

        $this->assertTrue($robots->mayIndex('bingbot'));
        $this->assertTrue($robots->mayFollow('bingbot'));
    }

    #[Test]
    #[DataProvider('headerDirectives')]
    public function it_preserves_directives_and_crawler_scope(array $headers, string $userAgent, bool $mayIndex, bool $mayFollow)
    {
        $robots = RobotsHeaders::create($headers);

        $this->assertSame($mayIndex, $robots->mayIndex($userAgent));
        $this->assertSame($mayFollow, $robots->mayFollow($userAgent));
    }

    public static function headerDirectives(): array
    {
        return [
            'snippet before nofollow' => [['X-Robots-Tag: max-snippet: 20, nofollow'], '*', true, false],
            'video before noindex' => [['X-Robots-Tag: max-video-preview: -1, noindex'], '*', false, true],
            'image before noindex' => [['X-Robots-Tag: max-image-preview: none, noindex'], '*', false, true],
            'image value is not a directive' => [['X-Robots-Tag: max-image-preview: none'], '*', true, true],
            'date before none' => [['X-Robots-Tag: unavailable_after: Wed, 03 Dec 2025 13:09:53 GMT, none'], '*', false, false],
            'ISO date before nofollow' => [['X-Robots-Tag: unavailable_after: 2025-12-03T13:09:53Z, nofollow'], '*', true, false],
            'case insensitive directives' => [['x-rObOtS-tAg: MAX-SNIPPET: 20, NOINDEX, NOFOLLOW'], '*', false, false],
            'crawler prefix' => [['X-Robots-Tag: googlebot: noindex'], 'googlebot', false, true],
            'crawler prefix excludes other crawlers' => [['X-Robots-Tag: googlebot: noindex'], 'bingbot', true, true],
            'crawler with date' => [['X-Robots-Tag: googlebot: noindex, unavailable_after: 25 Jun 2010 15:00:00 PST'], 'googlebot', false, true],
            'crawler with date excludes wildcard' => [['X-Robots-Tag: googlebot: noindex, unavailable_after: 25 Jun 2010 15:00:00 PST'], '*', true, true],
            'crawler with image and none' => [['X-Robots-Tag: bingbot: max-image-preview: none, none'], 'bingbot', false, false],
            'whitespace separated directives' => [["X-Robots-Tag: noindex\tNOFOLLOW"], '*', false, false],
            'associative string header' => [['X-Robots-Tag' => 'noindex, nofollow'], '*', false, false],
            'associative array header' => [['X-Robots-Tag' => ['noindex', 'nofollow']], '*', false, false],
            'associative valued header' => [['X-Robots-Tag' => ['max-image-preview: none', 'noindex']], '*', false, true],
            'global and crawler headers' => [['X-Robots-Tag: noindex', 'X-Robots-Tag: googlebot: nofollow'], 'googlebot', true, false],
            'global header still applies to others' => [['X-Robots-Tag: noindex', 'X-Robots-Tag: googlebot: nofollow'], 'bingbot', false, true],
            'repeated header' => [['X-Robots-Tag: noindex', 'X-Robots-Tag: nofollow'], '*', false, false],
            'repeated header with none' => [['X-Robots-Tag: none', 'X-Robots-Tag: max-snippet: 50'], '*', false, false],
            'repeated crawler header' => [['X-Robots-Tag: googlebot: noindex', 'X-Robots-Tag: googlebot: nofollow'], 'googlebot', false, false],
            'header of a redirect' => [['HTTP/1.1 301 Moved Permanently', 'X-Robots-Tag: noindex', 'Location: /new', 'HTTP/1.1 200 OK', 'X-Robots-Tag: nofollow'], '*', true, false],
            'header of a redirect only' => [['HTTP/1.1 301 Moved Permanently', 'X-Robots-Tag: noindex', 'Location: /new', 'HTTP/1.1 200 OK'], '*', true, true],
            'associative headers with status lines' => [['HTTP/1.1 301 Moved Permanently', 'X-Robots-Tag' => ['noindex', 'nofollow'], 'HTTP/1.1 302 Found', 'HTTP/1.1 200 OK'], '*', false, false],
        ];
    }

    #[Test]
    public function it_throws_exception_on_reading_source()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Could not read from source `invalid_source`');

        $robots = RobotsHeaders::readFrom('invalid_source');
    }

    #[Test]
    public function it_can_read_response_headers_from_a_server()
    {
        $this->markAsSkippedUnlessLocalTestServerIsRunning();

        $robots = RobotsHeaders::readFrom($this->getLocalTestServerUrl('/nofollow'));

        $this->assertTrue($robots->mayIndex());
        $this->assertFalse($robots->mayFollow());
    }

    #[Test]
    public function it_can_read_response_headers_from_a_server_for_a_user_agent()
    {
        $this->markAsSkippedUnlessLocalTestServerIsRunning();

        $robots = RobotsHeaders::readFrom($this->getLocalTestServerUrl('/nofollow-noindex-google'));

        $this->assertFalse($robots->mayIndex('google'));
        $this->assertFalse($robots->mayFollow('google'));

        $robots = RobotsHeaders::readFrom($this->getLocalTestServerUrl('/nofollow-noindex'));

        $this->assertFalse($robots->mayIndex('google'));
        $this->assertFalse($robots->mayFollow('google'));

        $robots = RobotsHeaders::readFrom($this->getLocalTestServerUrl('/none'));

        $this->assertFalse($robots->mayIndex());
        $this->assertFalse($robots->mayFollow());

        $this->assertFalse($robots->mayIndex('google'));
        $this->assertFalse($robots->mayFollow('google'));

        $robots = RobotsHeaders::readFrom($this->getLocalTestServerUrl('/none-google'));

        $this->assertFalse($robots->mayIndex('google'));
        $this->assertFalse($robots->mayFollow('google'));

        $this->assertTrue($robots->mayIndex());
        $this->assertTrue($robots->mayFollow());
    }
}
