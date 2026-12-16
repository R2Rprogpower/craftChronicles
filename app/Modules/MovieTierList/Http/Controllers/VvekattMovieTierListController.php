<?php

declare(strict_types=1);

namespace App\Modules\MovieTierList\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MovieTierList\Http\Requests\UpdateVvekattMovieTierListRequest;
use App\Modules\MovieTierList\Services\MovieTierListContent;
use App\Modules\MovieTierList\Services\VvekattMovieTierListEditorAccess;
use App\Modules\MovieTierList\Services\VvekattMovieTierListService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class VvekattMovieTierListController extends Controller
{
    public function show(
        Request $request,
        VvekattMovieTierListService $service,
        MovieTierListContent $content,
        VvekattMovieTierListEditorAccess $access,
    ): View {
        $tierList = $service->get();
        $pageContent = $content->get();
        $pageContent['meta']['title'] = 'Тир-лист фильмов';

        return view('vvekatt-movies', [
            'content' => $pageContent,
            'tiers' => $tierList->payload['tiers'] ?? $pageContent['tiers'] ?? [],
            'movies' => $tierList->payload['movies'] ?? [],
            'revision' => $tierList->revision,
            'canEdit' => $access->canEdit($request),
            'editorClaimed' => $access->isClaimed(),
        ]);
    }

    public function claimEditor(Request $request, VvekattMovieTierListEditorAccess $access): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'min:3', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'max:200'],
        ]);

        $token = $access->claim($data['login'], $data['password']);

        if ($token === null) {
            return response()->json([
                'message' => 'Редактирование уже закреплено за другим браузером.',
            ], Response::HTTP_CONFLICT);
        }

        return response()->json(['message' => 'Доступ сохранён в этом браузере.'])
            ->withCookie($access->cookie($token));
    }

    public function resetEditor(VvekattMovieTierListEditorAccess $access): Response
    {
        $access->reset();

        return response()->view('vvekatt-movies-editor-reset')
            ->withCookie($access->forgetCookie());
    }

    public function update(UpdateVvekattMovieTierListRequest $request, VvekattMovieTierListService $service): JsonResponse
    {
        /** @var array{revision: int, tiers: list<array<string, mixed>>, movies: list<array<string, mixed>>} $data */
        $data = $request->validated();

        try {
            $tierList = $service->replace($data['tiers'], $data['movies'], $data['revision']);
        } catch (RuntimeException) {
            return response()->json([
                'message' => 'Список уже изменён в другой вкладке. Обнови страницу.',
            ], Response::HTTP_CONFLICT);
        }

        return response()->json([
            'message' => 'Сохранено',
            'revision' => $tierList->revision,
            'updated_at' => $tierList->updated_at?->toIso8601String(),
        ]);
    }
}
