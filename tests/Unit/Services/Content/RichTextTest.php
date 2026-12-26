<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Content;

use App\Services\Content\RichText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RichTextTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function supportedFormatting(): array
    {
        return [
            'paragraphs and a line break' => ['<p>Первый</p><p>Второй<br>абзац</p>', '<p>Первый</p><p>Второй<br />абзац</p>'],
            'empty line of the editor' => ["<p>\u{a0}</p>", "<p>\u{a0}</p>"],
            'headings' => ['<h2>А</h2><h3>Б</h3><h4>В</h4>', '<h2>А</h2><h3>Б</h3><h4>В</h4>'],
            'nested lists' => ['<ul><li>А<ol><li>Б</li></ol></li></ul>', '<ul><li>А<ol><li>Б</li></ol></li></ul>'],
            'item of the panel editor' => ['<ul><li><p>А</p></li></ul>', '<ul><li><p>А</p></li></ul>'],
            'bold and italic of the site editor' => ['<p><strong>А</strong> <i>Б</i></p>', '<p><strong>А</strong> <em>Б</em></p>'],
            'bold and italic of the panel editor' => ['<p><strong>А</strong> <em>Б</em></p>', '<p><strong>А</strong> <em>Б</em></p>'],
            'web link' => ['<p><a href="https://shop.example/скидки">А</a></p>', '<p><a href="https://shop.example/скидки">А</a></p>'],
            'mail link' => ['<p><a href="mailto:shop">А</a></p>', '<p><a href="mailto:shop">А</a></p>'],
            'phone link' => ['<p><a href="tel:88000000000">А</a></p>', '<p><a href="tel:88000000000">А</a></p>'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function plainTexts(): array
    {
        return [
            'one line' => ['Скидка на бизнес-ланч по будням.', '<p>Скидка на бизнес-ланч по будням.</p>'],
            'line breaks' => ["Первая\r\nВторая\n\nТретья", '<p>Первая<br />Вторая<br /><br />Третья</p>'],
            'signs that HTML uses' => ['Чай & кофе, если сумма < 1000', '<p>Чай &amp; кофе, если сумма &lt; 1000</p>'],
            'already escaped text' => ['Чай &amp; кофе &lt;b&gt;', '<p>Чай &amp; кофе &lt;b&gt;</p>'],
            'line breaks around a tag' => ["<b>Важно</b>\nтолько сегодня", '<p><strong>Важно</strong><br />только сегодня</p>'],
            'nothing but spaces' => [" \n ", ''],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function otherMarkup(): array
    {
        return [
            'other headings' => ['<h1>А</h1><h5>Б</h5><h6>В</h6>', '<h2>А</h2><h4>Б</h4><h4>В</h4>'],
            'neighbouring blocks' => ['<div>А</div><blockquote>Б</blockquote>', '<p>А</p><p>Б</p>'],
            'nested blocks' => ['<div>А<section><p>Б</p></section>В</div>', '<p>А</p><p>Б</p><p>В</p>'],
            'words next to nested blocks' => ['<div><p>А</p>Б</div><div>В<ul><li>Г</li></ul></div>', '<p>А</p><p>Б</p><p>В</p><ul><li>Г</li></ul>'],
            'table' => ['<table><tr><td>А</td><td>Б</td></tr></table>', '<p>А</p><p>Б</p>'],
            'paragraphs inside a style tag' => ['<b><p>А</p><p>Б</p></b>', '<p>А</p><p>Б</p>'],
            'item without a list' => ['<li>А</li><li>Б</li>', '<p>А</p><p>Б</p>'],
            'colours, sizes and classes' => ['<p style="color:red" class="big" id="x"><span style="font-size:9em">А</span> <u>Б</u></p>', '<p>А Б</p>'],
            'pictures and videos' => ['<p>А<img src="https://shop.example/1.png"></p><iframe src="https://shop.example"></iframe><video src="1.mp4"></video>', '<p>А</p>'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function dangerousMarkup(): array
    {
        return [
            'script' => ['<p>А</p><script>alert(1)</script>', '<p>А</p>'],
            'script in a picture' => ['<svg><script>alert(1)</script></svg><p>А</p>', '<p>А</p>'],
            'event handler' => ['<p onclick="alert(1)">А</p>', '<p>А</p>'],
            'broken picture' => ['<img src=x onerror=alert(1)>', ''],
            'script link' => ['<p><a href="javascript:alert(1)">А</a></p>', '<p><a>А</a></p>'],
            'hidden script link' => ['<p><a href=" java&#10;script:alert(1)">А</a></p>', '<p><a>А</a></p>'],
            'data link' => ['<p><a href="data:text/html,x">А</a></p>', '<p><a>А</a></p>'],
            'link without a scheme' => ['<p><a href="shop.example">А</a></p>', '<p><a>А</a></p>'],
            'link that opens a window' => ['<p><a href="https://shop.example" target="_blank" onclick="x()">А</a></p>', '<p><a href="https://shop.example">А</a></p>'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function everyText(): array
    {
        return [...self::supportedFormatting(), ...self::plainTexts(), ...self::otherMarkup(), ...self::dangerousMarkup()];
    }

    #[DataProvider('everyText')]
    public function test_brings_a_text_to_the_supported_formatting(string $text, string $expected): void
    {
        $this->assertSame($expected, new RichText()->normalize($text));
    }

    #[DataProvider('everyText')]
    public function test_does_not_change_a_normalized_text(string $text, string $normalized): void
    {
        $this->assertSame($normalized, new RichText()->normalize($normalized));
    }

    public function test_keeps_a_long_text_whole(): void
    {
        $text = str_repeat('<p>Скидка на всё</p>', 3000);

        $this->assertSame($text, new RichText()->normalize($text));
    }

    public function test_unclosed_tags_do_not_multiply(): void
    {
        $tags = implode('', array_map(static fn (int $id): string => "<b id={$id}>", range(1, 100)));
        $text = "<p>{$tags}</p>" . str_repeat('<p>А</p>', 200);

        // A usual parser opens all the tags again in every paragraph, which makes the text a hundred times longer.
        $this->assertLessThan(2 * mb_strlen($text), mb_strlen(new RichText()->normalize($text)));
    }

    public function test_plain_text_separates_the_words_of_blocks_and_shows_no_tags(): void
    {
        $text = '<h2>Скидка</h2><p>Чай &amp; кофе<br>весь <b>день</b></p><ul><li>будни<ul><li>утро</li></ul></li><li>выходные</li></ul>';

        $this->assertSame('Скидка Чай & кофе весь день будни утро выходные', new RichText()->toPlainText($text));
    }
}
