<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Services\FamilyBiographyService;
use App\Modules\FamilyChronicles\Services\FamilyGedcomService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FamilyBiographyController extends Controller
{
    public function show(
        Request $request,
        FamilyPerson $person,
        FamilyBiographyService $biography,
    ): View {
        $this->assertOwned($request, $person);

        return view('family-chronicles.biography', [
            'biography' => $biography->build((int) $request->user()->id, $person),
        ]);
    }

    public function exportJson(
        Request $request,
        FamilyPerson $person,
        FamilyBiographyService $biography,
    ): Response {
        $this->assertOwned($request, $person);
        $payload = $biography->build((int) $request->user()->id, $person);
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
        $this->assertOwned($request, $person);
        $filename = 'family-tree-'.$person->id.'.ged';

        return response($gedcom->export((int) $request->user()->id, $person), 200, [
            'Content-Type' => 'text/vnd.gedcom; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function assertOwned(Request $request, FamilyPerson $person): void
    {
        abort_unless($person->user_id === $request->user()->id, 404);
    }
}
