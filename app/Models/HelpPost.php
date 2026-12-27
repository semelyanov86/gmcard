<?php

declare(strict_types=1);

namespace App\Models;

use Override;
use App\Casts\RichTextCast;
use App\Services\Content\RichText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpPost extends Model
{
    /** @use HasFactory<\Database\Factories\HelpPostFactory> */
    use HasFactory;

    protected $table = 'help_posts';

    protected $fillable = [
        'title',
        'slug',
        'content',
    ];

    /** Whether there is a post with a text under the address. An empty one has nothing to link to. */
    public static function hasText(string $slug): bool
    {
        $content = self::query()->where('slug', $slug)->first(['content'])?->content;

        return resolve(RichText::class)->toPlainText((string) $content) !== '';
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'content' => RichTextCast::class,
        ];
    }
}
