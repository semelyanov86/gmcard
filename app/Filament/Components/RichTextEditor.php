<?php

declare(strict_types=1);

namespace App\Filament\Components;

use App\Services\Content\RichText;
use Closure;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichEditorDocumentNormalizer;
use Override;

/**
 * Offers the same formatting as the editor on the site.
 */
class RichTextEditor extends RichEditor
{
    #[Override]
    public static function make(?string $name = null): static
    {
        return parent::make($name)
            ->toolbarButtons([
                ['undo', 'redo'],
                ['h2', 'h3', 'h4'],
                ['bold', 'italic', 'link'],
                ['bulletList', 'orderedList'],
            ])
            ->linkProtocols(RichText::LINK_SCHEMES)
            ->fileAttachments(false)
            ->rule(static fn (self $component): Closure => $component->fitsColumn(...));
    }

    /**
     * The form holds the document of the editor, not its HTML.
     */
    private function fitsColumn(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $html = resolve(RichEditorDocumentNormalizer::class)->setEditorContent($this->getTipTapEditor(), $value)->getHTML();

        if (resolve(RichText::class)->isTooLong($html)) {
            $fail(__('promo.text_too_long'));
        }
    }
}
