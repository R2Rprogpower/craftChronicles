<?php

declare(strict_types=1);

namespace App\Modules\MovieTierList\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MovieTierList\Http\Requests\UpdateMovieTierListRequest;
use App\Modules\MovieTierList\Services\MovieTierListContent;
use App\Modules\MovieTierList\Services\MovieTierListEditorAccess;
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
        MovieTierListEditorAccess $access,
    ): View {
        $tierList = $service->get();
        $pageContent = $content->get();

        return view('vvekatt-movies', [
            'content' => $pageContent,
            'tiers' => $tierList->payload['tiers'] ?? $pageContent['tiers'] ?? [],
            'movies' => $tierList->payload['movies'] ?? [],
            'revision' => $tierList->revision,
            'canEdit' => $access->canEdit($request),
            'clientIp' => $access->candidateIps($request)[0] ?? 'не определён',
        ]);
    }

    public function update(UpdateMovieTierListRequest $request, VvekattMovieTierListService $service): JsonResponse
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
