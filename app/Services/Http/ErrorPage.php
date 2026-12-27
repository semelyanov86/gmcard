<?php

declare(strict_types=1);

namespace App\Services\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Pages of the site about errors. They need neither the database nor the built frontend, because either of them can be
 * the reason of the error. The admin panel and the answers for scripts stay as the framework makes them.
 */
final readonly class ErrorPage
{
    /**
     * @var array<int, array{title: string, text: string, hasSearch: bool}>
     */
    private const array PAGES = [
        Response::HTTP_FORBIDDEN => [
            'title' => 'Нет доступа',
            'text' => 'Эта страница открыта не для всех. Если вы вошли под другим именем, войдите под нужным и попробуйте ещё раз.',
            'hasSearch' => true,
        ],
        Response::HTTP_NOT_FOUND => [
            'title' => 'Страница не найдена',
            'text' => 'Возможно, акция уже завершилась или в адресе опечатка. Найдите то, что нужно, через поиск.',
            'hasSearch' => true,
        ],
        419 => [
            'title' => 'Страница устарела',
            'text' => 'Вы долго не отправляли форму. Вернитесь назад, обновите страницу и отправьте форму ещё раз.',
            'hasSearch' => false,
        ],
        Response::HTTP_TOO_MANY_REQUESTS => [
            'title' => 'Слишком много запросов',
            'text' => 'Подождите минуту и обновите страницу.',
            'hasSearch' => false,
        ],
        Response::HTTP_INTERNAL_SERVER_ERROR => [
            'title' => 'Что-то сломалось',
            'text' => 'Ошибка на нашей стороне, мы уже о ней знаем. Попробуйте обновить страницу через несколько минут.',
            'hasSearch' => false,
        ],
        Response::HTTP_SERVICE_UNAVAILABLE => [
            'title' => 'Сайт обновляется',
            'text' => 'Это займёт несколько минут. Обновите страницу чуть позже.',
            'hasSearch' => false,
        ],
    ];

    public function replace(SymfonyResponse $response, Request $request): SymfonyResponse
    {
        $status = $response->getStatusCode();
        $page = self::PAGES[$status] ?? null;

        if ($page === null || ! $response instanceof Response || $this->isKept($status, $request)) {
            return $response;
        }

        if ($request->inertia()) {
            if ($status === 419) {
                // The form keeps everything entered only when the answer has errors. The next try has a new token.
                $message = 'Страница устарела. Отправьте форму ещё раз.';

                return back(Response::HTTP_SEE_OTHER)->withErrors(['page' => $message])->with('error', $message);
            }

            if ($this->isWholePageVisit($request)) {
                return Inertia::location($request->fullUrl());
            }
        }

        $response->setContent(view('errors.page', ['status' => $status, ...$page])->render());
        $response->headers->set('Content-Type', 'text/html; charset=UTF-8');

        return $response;
    }

    private function isKept(int $status, Request $request): bool
    {
        return $request->expectsJson()
            || $request->is('admin', 'admin/*')
            || $request->hasHeader('X-Livewire')
            // Developers see the reason instead.
            || ($status === Response::HTTP_INTERNAL_SERVER_ERROR && config('app.debug') === true);
    }

    /**
     * Whether the browser asks for another page. The error then takes its place, and otherwise it is shown over the
     * current one.
     */
    private function isWholePageVisit(Request $request): bool
    {
        return $request->isMethod('GET')
            && ! $request->prefetch()
            && ! $request->hasHeader('X-Inertia-Partial-Component')
            && ! $request->hasHeader('X-InertiaUI-Modal');
    }
}
