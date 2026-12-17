<?php

namespace Spatie\Robots\Tests;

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
