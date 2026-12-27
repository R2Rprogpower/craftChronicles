<?php

declare(strict_types=1);

namespace App\Modules\MovieTierList\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MovieTierList\Http\Requests\UpdateVvekattMovieTierListRequest;
use App\Modules\MovieTierList\Services\MovieTierListContent;
use App\Modules\MovieTierList\Services\VvekattMovieTierListEditorAccess;
use App\Modules\MovieTierList\Services\VvekattMovieTierListService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class VvekattMovieTierListController extends Controller
{
    public function show(
        Request $request,
        VvekattMovieTierListService $service,
        MovieTierListContent $content,
        VvekattMovieTierListEditorAccess $access,
    ): Response {
        $tierList = $service->get();
        $pageContent = $content->get();
        $pageContent['meta']['title'] = 'Тир-лист фильмов';

        $canEdit = $access->canEdit($request);
        $response = response()->view('vvekatt-movies', [
            'content' => $pageContent,
            'tiers' => $tierList->payload['tiers'] ?? $pageContent['tiers'] ?? [],
            'movies' => $tierList->payload['movies'] ?? [],
            'revision' => $tierList->revision,
            'canEdit' => $canEdit,
            'editorClaimed' => $access->isClaimed(),
        ]);

        $token = $request->cookie(VvekattMovieTierListEditorAccess::COOKIE);

        return $canEdit && is_string($token)
            ? $response->withCookie($access->cookie($token))
            : $response;
    }

    public function loginEditor(Request $request, VvekattMovieTierListEditorAccess $access): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'min:3', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'max:200'],
        ]);

        $token = $access->login($data['login'], $data['password']);

        if ($token === null) {
            return response()->json([
                'message' => 'Неверный логин или пароль.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json(['message' => 'Вход выполнен.'])
            ->withCookie($access->cookie($token));
    }

    public function registerEditor(Request $request, VvekattMovieTierListEditorAccess $access): JsonResponse
    {
        if ($access->isClaimed()) {
            return response()->json([
                'message' => 'Учётная запись редактора уже создана.',
            ], Response::HTTP_CONFLICT);
        }

        $data = $request->validate([
            'login' => ['required', 'string', 'min:12', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
            'password' => [
                'required',
                'string',
                'max:200',
                Password::min(16)->mixedCase()->letters()->numbers()->symbols(),
            ],
        ]);

        $token = $access->register($data['login'], $data['password']);

        if ($token === null) {
            return response()->json([
                'message' => 'Учётная запись редактора уже создана.',
            ], Response::HTTP_CONFLICT);
        }

        return response()->json(['message' => 'Учётная запись создана.'])
            ->withCookie($access->cookie($token));
    }

    public function logoutEditor(VvekattMovieTierListEditorAccess $access): JsonResponse
    {
        return response()->json(['message' => 'Вы вышли из режима редактора.'])
            ->withCookie($access->forgetCookie());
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
