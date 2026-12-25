<?php

namespace Spatie\Robots\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Robots\RobotsMeta;

class RobotsMetaTest extends TestCase
{
    #[Test]
    public function test_noindex()
    {
        $this->assertFalse(RobotsMeta::readFrom(__DIR__.'/data/noindex-nofollow.html')->mayIndex());

        $this->assertFalse(RobotsMeta::readFrom(__DIR__.'/data/noindex.html')->mayIndex());

        $this->assertFalse(RobotsMeta::readFrom(__DIR__.'/data/noindex-minified.html')->mayIndex());

        $this->assertTrue(RobotsMeta::readFrom(__DIR__.'/data/nofollow.html')->mayIndex());

        $this->assertTrue(RobotsMeta::readFrom(__DIR__.'/data/all-allowed.html')->mayIndex());
    }

    #[Test]
    public function it_throws_exception_on_reading_from_source()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Could not read from source `invalid_source`');

        $robots = RobotsMeta::readFrom('invalid_source');
    }

    #[Test]
    public function it_can_create_new_from_source_string()
    {
        $this->assertTrue(RobotsMeta::create('<html></html>')->mayIndex());
    }

    #[Test]
    public function test_nofollow()
    {
        $this->assertFalse(RobotsMeta::readFrom(__DIR__.'/data/noindex-nofollow.html')->mayFollow());

        $this->assertFalse(RobotsMeta::readFrom(__DIR__.'/data/nofollow.html')->mayFollow());

        $this->assertTrue(RobotsMeta::readFrom(__DIR__.'/data/noindex.html')->mayFollow());

        $this->assertTrue(RobotsMeta::readFrom(__DIR__.'/data/all-allowed.html')->mayFollow());
    }

    #[Test]
    public function none_is_the_same_as_noindex_and_nofollow(): void
    {
        foreach (['none', 'NONE', ' none ', 'none, noarchive', 'noarchive,none', 'all, none, noarchive', "all,\nnone"] as $content) {
            $robots = RobotsMeta::create("<meta name=\"robots\" content=\"{$content}\">");

            $this->assertTrue($robots->none(), $content);
            $this->assertFalse($robots->mayIndex(), $content);
            $this->assertFalse($robots->mayFollow(), $content);
            $this->assertFalse($robots->noindex(), $content);
            $this->assertFalse($robots->nofollow(), $content);
        }

        $this->assertFalse(RobotsMeta::create("<meta name='robots' content='none' />")->mayIndex());
        $this->assertFalse(RobotsMeta::create('<meta name="robots" content=none class="example">')->mayIndex());
        $this->assertFalse(RobotsMeta::create('<meta name="robots" content=none>')->mayFollow());
    }

    #[Test]
    public function a_rule_with_the_value_none_does_not_forbid_indexing(): void
    {
        foreach (['max-image-preview:none', 'index, max-image-preview: none', 'nonexistent', 'all'] as $content) {
            $robots = RobotsMeta::create("<meta name=\"robots\" content=\"{$content}\">");

            $this->assertFalse($robots->none(), $content);
            $this->assertTrue($robots->mayIndex(), $content);
            $this->assertTrue($robots->mayFollow(), $content);
        }

        $this->assertFalse(RobotsMeta::create('<meta name="description" content="none">')->none());
    }

    #[Test]
    public function none_must_be_in_the_content_attribute(): void
    {
        foreach ([
            '<meta name="robots" content="all" data-content="none">',
            '<meta name="robots" data-content="none" content="all">',
            '<meta name="robots" title=\'content="none"\' content="all">',
            '<meta name="robots" content="all" title="none">',
            '<meta name="robots" data-content="none">',
        ] as $html) {
            $robots = RobotsMeta::create($html);

            $this->assertFalse($robots->none(), $html);
            $this->assertTrue($robots->mayIndex(), $html);
            $this->assertTrue($robots->mayFollow(), $html);
        }
    }

    #[Test]
    #[DataProvider('robotsMetaTags')]
    public function it_finds_robots_meta_tags_however_they_are_written(string $html, bool $mayIndex, bool $mayFollow): void
    {
        $robots = RobotsMeta::create($html);

        $this->assertSame($mayIndex, $robots->mayIndex());
        $this->assertSame($mayFollow, $robots->mayFollow());
    }

    public static function robotsMetaTags(): array
    {
        return [
            'content before name' => ['<meta content="noindex" name="robots">', false, true],
            'another attribute before name' => ['<meta data-rh="true" name="robots" content="noindex, nofollow">', false, false],
            'unquoted attributes' => ['<meta name=robots content=noindex>', false, true],
            'spaces around the equals sign' => ['<meta name = "robots" content = "nofollow">', true, false],
            'more than one space' => ['<meta  name="robots"  content="noindex">', false, true],
            'attributes on their own lines' => ["<meta\n  name=\"robots\"\n  content=\"noindex\"\n/>", false, true],
            'uppercase' => ['<META CONTENT="NOINDEX" NAME="ROBOTS">', false, true],
            'greater-than sign in a value' => ['<meta title="a > b" name="robots" content="noindex">', false, true],
            'more than one robots tag' => ['<meta name="robots" content="nofollow"><meta name="robots" content="noindex">', false, false],
            'stray quote in an earlier tag' => ['<meta name="description" content="5"" ><meta name="robots" content="noindex">', false, true],
            'after another meta tag' => ['<meta charset="utf-8"><meta content="none" name="robots">', false, false],
            'another name' => ['<meta content="noindex" name="description">', true, true],
            'other crawler' => ['<meta name="googlebot" content="noindex">', true, true],
            'robots in another attribute' => ['<meta data-name="robots" content="noindex">', true, true],
            'rule in another attribute' => ['<meta name="robots" title="noindex" content="all">', true, true],
            'no content' => ['<meta name="robots">', true, true],
            'other element' => ['<metadata name="robots" content="noindex">', true, true],
        ];
    }
}
