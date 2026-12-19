<?php

declare(strict_types=1);

namespace App\Modules\Goals2027\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Goals2027\Services\GoalBoardArchiveService;
use App\Modules\Goals2027\Services\GoalBoardService;
use App\Modules\MovieTierList\Services\MovieTierListEditorAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class Goals2027Controller extends Controller
{
    public function show(Request $request, GoalBoardService $service, MovieTierListEditorAccess $access): View
    {
        $board = $service->get();

        return view('goals-2027', [
            'payload' => $board->payload,
            'revision' => $board->revision,
            'canEdit' => $access->canEdit($request),
        ]);
    }

    public function update(Request $request, GoalBoardService $service): JsonResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:1'],
            'categories' => ['present', 'array', 'max:20'],
            'categories.*.id' => ['required', 'string', 'max:80'],
            'categories.*.name' => ['required', 'string', 'max:80'],
            'categories.*.color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'goals' => ['present', 'array', 'max:100'],
            'goals.*.id' => ['required', 'string', 'max:80'],
            'goals.*.category_id' => ['required', 'string', 'max:80'],
            'goals.*.title' => ['required', 'string', 'max:180'],
            'goals.*.description' => ['nullable', 'string', 'max:10000'],
            'goals.*.type' => ['required', 'in:short,long'],
            'goals.*.status' => ['required', 'in:idea,active,paused,done'],
            'goals.*.progress' => ['required', 'integer', 'between:0,100'],
            'goals.*.deadline' => ['nullable', 'date_format:Y-m-d'],
            'goals.*.cover_url' => ['nullable', 'string', 'max:2048'],
            'goals.*.links' => ['present', 'array', 'max:30'],
            'goals.*.links.*' => ['url:http,https', 'max:2048'],
            'goals.*.comments' => ['present', 'array', 'max:100'],
            'goals.*.comments.*' => ['string', 'max:2000'],
            'goals.*.steps' => ['present', 'array', 'max:50'],
            'goals.*.steps.*.id' => ['required', 'string', 'max:80'],
            'goals.*.steps.*.title' => ['required', 'string', 'max:300'],
            'goals.*.steps.*.done' => ['required', 'boolean'],
            'goals.*.attachments' => ['present', 'array', 'max:30'],
            'goals.*.attachments.*.name' => ['required', 'string', 'max:255'],
            'goals.*.attachments.*.url' => ['required', 'string', 'max:2048'],
            'goals.*.attachments.*.type' => ['required', 'in:image,audio,video,file'],
        ]);

        try {
            $board = $service->replace([
                'categories' => $data['categories'],
                'goals' => $data['goals'],
            ], (int) $data['revision']);
        } catch (RuntimeException) {
            return response()->json(['message' => 'Карта уже изменена в другой вкладке. Обнови страницу.'], Response::HTTP_CONFLICT);
        }

        return response()->json(['message' => 'Сохранено', 'revision' => $board->revision]);
    }

    public function upload(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:102400', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,audio/mpeg,audio/mp4,audio/ogg,audio/webm,video/mp4,video/webm,video/quicktime,application/pdf,text/plain'],
        ]);

        $file = $data['file'];
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin';
        $path = $file->storeAs('goals-2027', Str::uuid().'.'.$extension, 'public');
        $mime = (string) $file->getMimeType();
        $type = str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'audio/') ? 'audio' : (str_starts_with($mime, 'video/') ? 'video' : 'file'));

        return response()->json([
            'attachment' => [
                'name' => $file->getClientOriginalName(),
                'url' => asset('storage/'.$path),
                'type' => $type,
            ],
        ], Response::HTTP_CREATED);
    }

    public function export(GoalBoardService $service, GoalBoardArchiveService $archive): BinaryFileResponse
    {
        $path = $archive->build($service->get());

        return response()->download($path, 'goals-2027.zip')->deleteFileAfterSend(true);
    }

    public function import(Request $request, GoalBoardService $service, GoalBoardArchiveService $archive): JsonResponse
    {
        $data = $request->validate([
            'archive' => ['required', 'file', 'max:524288'],
        ]);

        try {
            $payload = $archive->read($data['archive']);
            $validated = validator($payload, $this->payloadRules())->validate();
            $current = $service->get();
            $board = $service->replace($validated, $current->revision);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Карта и вложения импортированы.',
            'revision' => $board->revision,
            'payload' => $board->payload,
        ]);
    }

    /** @return array<string, list<string>> */
    private function payloadRules(): array
    {
        return [
            'categories' => ['present', 'array', 'max:20'],
            'categories.*.id' => ['required', 'string', 'max:80'],
            'categories.*.name' => ['required', 'string', 'max:80'],
            'categories.*.color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'goals' => ['present', 'array', 'max:100'],
            'goals.*.id' => ['required', 'string', 'max:80'],
            'goals.*.category_id' => ['required', 'string', 'max:80'],
            'goals.*.title' => ['required', 'string', 'max:180'],
            'goals.*.description' => ['nullable', 'string', 'max:10000'],
            'goals.*.type' => ['required', 'in:short,long'],
            'goals.*.status' => ['required', 'in:idea,active,paused,done'],
            'goals.*.progress' => ['required', 'integer', 'between:0,100'],
            'goals.*.deadline' => ['nullable', 'date_format:Y-m-d'],
            'goals.*.cover_url' => ['nullable', 'string', 'max:2048'],
            'goals.*.links' => ['present', 'array', 'max:30'],
            'goals.*.links.*' => ['url:http,https', 'max:2048'],
            'goals.*.comments' => ['present', 'array', 'max:100'],
            'goals.*.comments.*' => ['string', 'max:2000'],
            'goals.*.steps' => ['present', 'array', 'max:50'],
            'goals.*.steps.*.id' => ['required', 'string', 'max:80'],
            'goals.*.steps.*.title' => ['required', 'string', 'max:300'],
            'goals.*.steps.*.done' => ['required', 'boolean'],
            'goals.*.attachments' => ['present', 'array', 'max:30'],
            'goals.*.attachments.*.name' => ['required', 'string', 'max:255'],
            'goals.*.attachments.*.url' => ['required', 'string', 'max:2048'],
            'goals.*.attachments.*.type' => ['required', 'in:image,audio,video,file'],
        ];
    }
}
