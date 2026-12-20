<?php

namespace App\Http\Controllers;

use App\Actions\CancelContributionAction;
use App\Models\Contribution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ContributionCancellationController extends Controller
{
    public function store(Request $request, Contribution $contribution, CancelContributionAction $cancelContribution): RedirectResponse
    {
        abort_unless($contribution->isPending(), 403, 'Een bevestigde bijdrage kan je niet meer annuleren. Neem contact op met de ouders.');

        $cancelContribution->handle($contribution, $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $contribution->isPurchase() ? 'Je reservatie is geannuleerd.' : 'Je bijdrage is geannuleerd.',
        ]);

        return redirect($contribution->instructionsUrl());
    }
}
