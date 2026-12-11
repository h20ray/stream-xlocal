<?php

namespace Tests\Feature\News;

use Modules\News\Services\NewsHtmlSanitizer;
use Tests\TestCase;

class NewsHtmlSanitizerTest extends TestCase
{
    private NewsHtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sanitizer = app(NewsHtmlSanitizer::class);
    }

    public function test_allowed_markup_is_kept(): void
    {
        $html = '<h2>Judul</h2><p>Teks <strong>tebal</strong>, <em>miring</em>, <u>garis</u>, <s>coret</s> dan '
            .'<a href="https://usm.ac.id/">tautan</a>.</p><ul><li>satu</li></ul><ol><li>dua</li></ol>'
            .'<blockquote><p>kutipan</p></blockquote><figure><img src="https://media.xlocal.id/a.jpg" alt="Foto">'
            .'<figcaption>Keterangan</figcaption></figure><hr><p>baris<br>baru</p>';

        $this->assertSame($html, $this->sanitizer->sanitize($html));
    }

    public function test_utf8_text_survives_unchanged(): void
    {
        $html = '<p>Semarang — “Jateng Gayeng” café ñ 日本</p>';

        $this->assertSame($html, $this->sanitizer->sanitize($html));
    }

    public function test_scripts_styles_and_event_handlers_are_removed(): void
    {
        $dirty = '<p onclick="alert(1)" style="color:red" class="x">Aman</p><script>alert(1)</script>'
            .'<style>p{}</style><img src="https://a.test/x.jpg" onerror="alert(1)" alt="x" class="wp-image-1">';

        $this->assertSame(
            '<p>Aman</p><img src="https://a.test/x.jpg" alt="x">',
            $this->sanitizer->sanitize($dirty),
        );
    }

    public function test_dangerous_urls_are_stripped(): void
    {
        $this->assertSame('<p>klik</p>', $this->sanitizer->sanitize('<p><a href="javascript:alert(1)">klik</a></p>'));
        $this->assertSame('<p>klik</p>', $this->sanitizer->sanitize('<p><a href=" JaVaScRiPt:alert(1)">klik</a></p>'));
        $this->assertSame('', $this->sanitizer->sanitize('<img src="data:image/png;base64,AAAA" alt="x">'));
        $this->assertSame(
            '<p><a href="/berita/lain">relatif</a> <a href="mailto:redaksi@usm.ac.id">surel</a></p>',
            $this->sanitizer->sanitize('<p><a href="/berita/lain" target="_blank">relatif</a> <a href="mailto:redaksi@usm.ac.id">surel</a></p>'),
        );
    }

    public function test_unknown_wrappers_are_unwrapped_and_aliases_renamed(): void
    {
        $this->assertSame(
            '<p>Halo <strong>dunia</strong> <em>miring</em></p><h2>Besar</h2><h4>Kecil</h4>',
            $this->sanitizer->sanitize('<div class="wp-block-group"><p><span>Halo</span> <b>dunia</b> <i>miring</i></p></div><h1>Besar</h1><h6>Kecil</h6>'),
        );
    }

    public function test_comments_including_gutenberg_markers_are_removed(): void
    {
        $this->assertSame(
            '<p>Isi</p>',
            $this->sanitizer->sanitize('<!-- wp:paragraph --><p>Isi</p><!-- /wp:paragraph -->'),
        );
    }

    public function test_audio_keeps_src_controls_and_sources(): void
    {
        $this->assertSame(
            '<figure><audio controls="" src="https://media.xlocal.id/a.mp3"></audio></figure>',
            $this->sanitizer->sanitize('<figure class="wp-block-audio"><audio controls="controls" autoplay src="https://media.xlocal.id/a.mp3"></audio></figure>'),
        );
        $this->assertSame(
            '<audio controls=""><source src="https://a.test/a.m4a" type="audio/mp4"></audio>',
            $this->sanitizer->sanitize('<audio controls><source src="https://a.test/a.m4a" type="audio/mp4"></audio>'),
        );
        $this->assertSame('', $this->sanitizer->sanitize('<audio controls></audio>'));
    }

    public function test_iframes_only_survive_for_allowed_embed_hosts(): void
    {
        $youtube = '<iframe src="https://www.youtube-nocookie.com/embed/abc" width="560" height="315" allowfullscreen></iframe>';

        $this->assertSame(
            '<iframe src="https://www.youtube-nocookie.com/embed/abc" width="560" height="315" allowfullscreen=""></iframe>',
            $this->sanitizer->sanitize($youtube),
        );
        $this->assertSame(
            '<iframe src="https://www.instagram.com/p/xyz/embed"></iframe>',
            $this->sanitizer->sanitize('<iframe src="https://www.instagram.com/p/xyz/embed" onload="x()"></iframe>'),
        );
        $this->assertSame('', $this->sanitizer->sanitize('<iframe src="https://evil.test/embed"></iframe>'));
        $this->assertSame('', $this->sanitizer->sanitize('<iframe src="http://www.youtube.com/embed/abc"></iframe>'));
        $this->assertSame('', $this->sanitizer->sanitize('<iframe src="https://www.youtube.com.evil.test/embed"></iframe>'));
    }

    public function test_sanitizing_is_idempotent(): void
    {
        $once = $this->sanitizer->sanitize('<div><p>Satu <b>dua</b></p><figure><img src="https://a.test/b.jpg"></figure></div>');

        $this->assertSame($once, $this->sanitizer->sanitize($once));
    }

    public function test_empty_input_returns_empty_string(): void
    {
        $this->assertSame('', $this->sanitizer->sanitize('   '));
    }
}
