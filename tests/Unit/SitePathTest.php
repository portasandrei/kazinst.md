<?php

namespace Tests\Unit;

use Tests\TestCase;

class SitePathTest extends TestCase
{
    public function test_paths_follow_the_app_folder(): void
    {
        config(['app.url' => 'https://kazinst.md/nou']);

        $this->assertSame('/nou/storage/a.png', site_path('/storage/a.png'));
        $this->assertSame('/nou/storage/a.png', site_path('/nou/storage/a.png'));
        $this->assertSame('https://x.md/a.png', site_path('https://x.md/a.png'));
        $this->assertSame('//cdn.x/a.png', site_path('//cdn.x/a.png'));
        $this->assertSame(
            '<img src="/nou/storage/a.png" alt=""><a href="/nou/contacte">C</a><a href="https://x.md/">X</a><a href="#top">T</a>',
            rich_html('<img src="/storage/a.png" alt=""><a href="/contacte">C</a><a href="https://x.md/">X</a><a href="#top">T</a>'),
        );
    }

    public function test_root_install_leaves_html_untouched(): void
    {
        config(['app.url' => 'https://kazinst.md']);

        $this->assertSame('<img src="/storage/a.png">', rich_html('<img src="/storage/a.png">'));
        $this->assertSame('/storage/a.png', site_path('/storage/a.png'));
    }

    public function test_noindex_flag_blocks_robots(): void
    {
        config(['shop.noindex' => true]);
        $this->get('/robots.txt')->assertSee('Disallow: /');
    }
}
