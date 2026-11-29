<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Services\FamilyArchiveService;
use App\Modules\FamilyChronicles\Services\FamilyBiographyService;
use App\Modules\FamilyChronicles\Services\FamilyGedcomService;
use App\Modules\FamilyChronicles\Services\FamilyWorkspaceAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class FamilyBiographyController extends Controller
{
    public function __construct(private readonly FamilyWorkspaceAccess $workspaceAccess) {}

    public function show(
        Request $request,
        FamilyPerson $person,
        FamilyBiographyService $biography,
    ): View {
        $this->assertReadable($request, $person);

        return view('family-chronicles.biography', [
            'biography' => $biography->build((int) $person->user_id, $person, $request->user()),
        ]);
    }

    public function exportJson(
        Request $request,
        FamilyPerson $person,
        FamilyBiographyService $biography,
    ): Response {
        $this->assertExportOwner($request, $person);
        $payload = $biography->build((int) $person->user_id, $person);
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $filename = 'family-biography-'.$person->id.'.json';

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportGedcom(
        Request $request,
        FamilyPerson $person,
        FamilyGedcomService $gedcom,
    ): Response {
        $this->assertExportOwner($request, $person);
        $filename = 'family-tree-'.$person->id.'.ged';

        return response($gedcom->export((int) $person->user_id, $person), 200, [
            'Content-Type' => 'text/vnd.gedcom; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportArchive(
        Request $request,
        FamilyPerson $person,
        FamilyArchiveService $archive,
    ): BinaryFileResponse {
        $this->assertExportOwner($request, $person);

        try {
            $path = $archive->build((int) $person->user_id, $person);
        } catch (\RuntimeException $exception) {
            abort(409, $exception->getMessage());
        }

        $safeName = preg_replace('/[^\pL\pN._-]+/u', '-', $person->name) ?: 'family';

        return response()->download(
            $path,
            'family-archive-'.$safeName.'.zip',
            [
                'Content-Type' => 'application/zip',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        )->deleteFileAfterSend(true);
    }

    private function assertReadable(Request $request, FamilyPerson $person): void
    {
        abort_unless($this->workspaceAccess->canReadPerson($request->user(), $person), 404);
    }

    private function assertExportOwner(Request $request, FamilyPerson $person): void
    {
        abort_unless((int) $person->user_id === (int) $request->user()->id, 404);
    }
}
