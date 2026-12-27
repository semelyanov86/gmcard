<?php

declare(strict_types=1);

namespace App\Models;

use Override;
use App\Casts\RichTextCast;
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

    #[Override]
    protected function casts(): array
    {
        return [
            'content' => RichTextCast::class,
        ];
    }
}
