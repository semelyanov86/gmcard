<?php

declare(strict_types=1);

namespace App\Http\Controllers\Help;

use App\Actions\Menu\GetSiteLayoutPropsAction;
use App\Data\HelpPostData;
use App\Data\PageMetaData;
use App\Http\Controllers\Controller;
use App\Models\HelpPost;
use Inertia\Inertia;
use Inertia\Response;

class HelpController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('help/Help', [
            ...GetSiteLayoutPropsAction::run(),
            'posts' => HelpPostData::collect(HelpPost::all(), 'array'),
        ]);
    }

    public function show(string $slug): Response
    {
        $post = HelpPost::where('slug', $slug)->firstOrFail();

        return Inertia::render('help/Post', [
            ...GetSiteLayoutPropsAction::run(),
            'post' => HelpPostData::from($post),
            'posts' => HelpPostData::collect(HelpPost::all(), 'array'),
            'meta' => PageMetaData::forHelpPost($post),
        ]);
    }
}
