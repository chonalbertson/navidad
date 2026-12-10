<?php

namespace App\Http\Controllers;

use App\Models\Family;
use App\Models\FamilyMember;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ChristmasRouletteController extends Controller
{
    /**
     * Show the admin-only Christmas roulette page used to raffle the hosting home.
     */
    public function index(Request $request): View
    {
        $family = $request->attributes->get('current_family');

        if (! $family instanceof Family) {
            $family = Family::query()
                ->where('status', 'active')
                ->orderBy('id')
                ->first();
        }

        $members = $family instanceof Family
            ? $family->members()
                ->where('status', 'active')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'nickname'])
            : Collection::make();

        $familySurname = $family instanceof Family
            ? trim(Str::after($family->name, 'Familia '))
            : '';

        $siblingIds = $familySurname === ''
            ? Collection::make()
            : $members
                ->filter(fn (FamilyMember $member): bool => mb_strtolower(trim((string) $member->last_name)) === mb_strtolower($familySurname))
                ->pluck('id');

        return view('roulette.index', [
            'title' => 'Ruleta de Navidad — ¿En qué casa celebramos?',
            'family' => $family,
            'familyMembers' => $members
                ->map(fn (FamilyMember $member): array => [
                    'id' => $member->id,
                    'name' => $member->full_name,
                    'short_name' => filled($member->nickname) ? $member->nickname : $member->first_name,
                    'initials' => $this->initials($member),
                    'is_sibling' => $siblingIds->contains($member->id),
                ])
                ->values(),
        ]);
    }

    /**
     * Build a short initials label for a family member card.
     */
    private function initials(FamilyMember $member): string
    {
        $first = mb_substr((string) $member->first_name, 0, 1);
        $last = mb_substr((string) $member->last_name, 0, 1);

        return mb_strtoupper($first.$last);
    }
}
