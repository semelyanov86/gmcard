<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Data\CurrentUserData;
use App\Data\PageMetaData;
use App\Models\HelpPost;
use Closure;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;
use Override;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * The next portion of a list is added to the opened page, so the address of the page stays without the cursor.
     * A refresh or a shared link then starts from the beginning of the list.
     */
    private static function pageUrl(Request $request): string
    {
        return $request->query->has('cursor') ? $request->fullUrlWithoutQuery('cursor') : $request->fullUrl();
    }

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    #[Override]
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return Closure(Request): string
     */
    #[Override]
    public function urlResolver(): Closure
    {
        return static fn (Request $request): string => Str::start(Str::after(self::pageUrl($request), $request->getSchemeAndHttpHost()), '/');
    }

    /**
     * After a release the browser loads the whole page again, and there is no list to add the next portion to.
     */
    #[Override]
    public function onVersionChange(Request $request, Response $response): Response
    {
        $response = parent::onVersionChange($request, $response);
        $response->headers->set('X-Inertia-Location', self::pageUrl($request));

        return $response;
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function share(Request $request): array
    {
        /** @var string $str */
        $str = Inspiring::quotes()->random();
        [$message, $author] = str($str)->explode('-');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => mb_trim((string) $message), 'author' => mb_trim((string) $author)],
            'auth' => [
                // Read when the page is rendered, so a sign-in or a sign-out during the request is already seen.
                'user' => static fn (): ?CurrentUserData => ($user = $request->user()) === null ? null : CurrentUserData::fromModel($user),
            ],
            'ziggy' => [
                ...(new Ziggy())->toArray(),
                'location' => $request->url(),
            ],
            'meta' => static fn (): PageMetaData => PageMetaData::forRoute($request->route()?->getName()),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'hasPrivacyPolicy' => static fn (): bool => HelpPost::hasText('privacy-policy'),
        ];
    }
}
