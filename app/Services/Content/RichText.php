<?php

declare(strict_types=1);

namespace App\Services\Content;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Parser\NativeParser;

/**
 * The only formatting that people can use in the texts of the site. It follows the toolbar of the editor in
 * resources/js/components/Promo/PromoDescriptionBlock.vue and App\Filament\Components\RichTextEditor.
 *
 * Normalizing a text that is already normalized does not change it.
 */
final readonly class RichText
{
    public const array LINK_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    private const array BLOCKS = ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'li'];

    private const array LISTS = ['ul', 'ol'];

    private const array INLINE = ['br', 'strong', 'em'];

    /** Tags with the same meaning as a supported one. */
    private const array REPLACEMENTS = ['h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'b' => 'strong', 'i' => 'em'];

    /** Blocks whose text becomes paragraphs, otherwise the words of neighbouring blocks would stick together. */
    private const array OTHER_BLOCKS = [
        'address', 'article', 'aside', 'blockquote', 'caption', 'center', 'dd', 'details', 'dialog', 'div', 'dl', 'dt',
        'fieldset', 'figcaption', 'figure', 'footer', 'form', 'header', 'hgroup', 'hr', 'main', 'menu', 'nav', 'pre',
        'search', 'section', 'summary', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr',
    ];

    /** Elements that are removed with everything inside. All others that are not supported leave their text. */
    private const array REMOVED = [
        'audio', 'base', 'canvas', 'embed', 'frame', 'frameset', 'iframe', 'img', 'input', 'link', 'math', 'meta',
        'noembed', 'noframes', 'noscript', 'object', 'picture', 'script', 'select', 'style', 'svg', 'template', 'textarea',
        'title', 'video', 'xmp',
    ];

    /** The size of a text column in MySQL, which refuses a longer text. */
    private const int MAX_BYTES = 65535;

    /** Spaces that a browser does not show, unlike a non-breaking one. */
    private const string SPACES = " \t\n\r";

    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = new HtmlSanitizerConfig()
            ->defaultAction(HtmlSanitizerAction::Block)
            ->allowElement('a', ['href'])
            ->allowLinkSchemes(self::LINK_SCHEMES)
            // The library cuts a longer text silently.
            ->withMaxInputLength(-1);

        foreach ([...self::BLOCKS, ...self::INLINE] as $tag) {
            $config = $config->allowElement($tag);
        }

        $this->sanitizer = new HtmlSanitizer($config);
    }

    /**
     * Turns any stored or submitted text into paragraphs, headings and lists that are safe to show as HTML.
     */
    public function normalize(string $text): string
    {
        $body = $this->parse($text);

        if ($body === null) {
            return '';
        }

        foreach ($body->querySelectorAll(implode(',', self::REMOVED)) as $element) {
            $element->remove();
        }

        $this->replaceOtherTags($body);
        $this->wrapLooseText($body);

        return mb_trim($this->sanitizer->sanitize($body->innerHTML), self::SPACES);
    }

    /**
     * The words of a text in one line, for places without formatting.
     */
    public function toPlainText(string $text): string
    {
        $body = $this->parse($this->normalize($text));

        if ($body === null) {
            return '';
        }

        foreach ($body->querySelectorAll(implode(',', [...self::BLOCKS, 'br'])) as $element) {
            // A nested list follows the text of its item without a space.
            $element->before(' ');
            $element->after(' ');
        }

        return Str::squish($body->textContent ?? '');
    }

    /**
     * Whether a text does not fit into its column. The formatting takes a part of the space too.
     */
    public function isTooLong(string $text): bool
    {
        return mb_strlen($text, '8bit') > self::MAX_BYTES || mb_strlen($this->normalize($text), '8bit') > self::MAX_BYTES;
    }

    /**
     * Uses the parser of the library, because a short text with unclosed tags takes all the memory in the usual one.
     */
    private function parse(string $html): ?Element
    {
        $body = new NativeParser()->parse($html);

        return $body instanceof Element ? $body : null;
    }

    /**
     * Goes from the inner elements to the outer ones, so a block inside an element is always its direct child.
     */
    private function replaceOtherTags(Element $body): void
    {
        foreach (array_reverse(iterator_to_array($body->querySelectorAll('*'))) as $element) {
            $tag = $element->localName;

            // An item outside a list is a block like any other.
            if (in_array($tag === 'li' ? $element->parentElement?->localName : $tag, self::LISTS, true)) {
                continue;
            }

            $replacement = in_array($tag, ['li', ...self::OTHER_BLOCKS], true) ? 'p' : self::REPLACEMENTS[$tag] ?? null;

            if (array_any(iterator_to_array($element->childNodes), $this->isBlock(...))) {
                // The words next to a nested block must not stick to the words outside.
                if (in_array($replacement ?? $tag, self::BLOCKS, true)) {
                    $this->wrapLooseText($element);
                }

                $element->replaceWith(...$element->childNodes);
            } elseif ($replacement !== null) {
                $element->rename($element->namespaceURI, $replacement);
            }
        }
    }

    /**
     * A text from a plain text field has no paragraphs, only line breaks.
     */
    private function wrapLooseText(Element $parent): void
    {
        $paragraph = null;

        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($this->isBlock($node)) {
                $paragraph = null;

                continue;
            }

            $isShown = $node instanceof Element || ($node instanceof Text && mb_trim($node->data, self::SPACES) !== '');

            if ($paragraph === null && ! $isShown) {
                continue;
            }

            $paragraph ??= $parent->insertBefore($this->createElement($parent, 'p'), $node);
            $paragraph->appendChild($node);

            if ($node instanceof Text) {
                $this->showLineBreaks($node);
            }
        }
    }

    private function showLineBreaks(Text $text): void
    {
        $lines = explode("\n", $text->data);

        foreach ($lines as $number => $line) {
            if ($number > 0) {
                $text->before($this->createElement($text, 'br'));
            }

            $text->before($line);
        }

        $text->remove();
    }

    private function createElement(Node $owner, string $tag): Element
    {
        $document = $owner->ownerDocument;
        assert($document instanceof HTMLDocument);

        return $document->createElement($tag);
    }

    private function isBlock(Node $node): bool
    {
        return $node instanceof Element && in_array($node->localName, self::BLOCKS, true);
    }
}
