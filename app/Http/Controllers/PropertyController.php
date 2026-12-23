<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePropertyRequest;
use App\Models\Property;
use App\Models\User;
use App\Support\HostAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    /** List the signed-in host's properties. */
    public function index(Request $request): Response
    {
        return Inertia::render('dashboard', [
            'properties' => $request->user()->properties()->latest('id')->get(['id', 'name', 'city']),
            'billingNotice' => HostAccess::notice($request->user()),
        ]);
    }

    /** Show the form for a new property. */
    public function create(Request $request): Response|RedirectResponse
    {
        if (! HostAccess::canAddProperty($request->user())) {
            return $this->redirectToPlans();
        }

        return Inertia::render('properties/form', ['property' => null]);
    }

    /** Create a property under the signed-in host's account. */
    public function store(SavePropertyRequest $request): RedirectResponse
    {
        $created = DB::transaction(function () use ($request): bool {
            // Lock the host so that two simultaneous submissions cannot both pass the limit.
            $host = User::query()->whereKey($request->user()->getKey())->lockForUpdate()->firstOrFail();

            if (! HostAccess::canAddProperty($host)) {
                return false;
            }

            $host->properties()->create($request->validated());

            return true;
        });

        if (! $created) {
            return $this->redirectToPlans();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Logement ajouté.']);

        return to_route('dashboard');
    }

    /** Show the form for an existing property. */
    public function edit(Property $property): Response
    {
        return Inertia::render('properties/form', ['property' => $property->only(['id', 'name', 'city'])]);
    }

    /** Save changes to the host's property. */
    public function update(SavePropertyRequest $request, Property $property): RedirectResponse
    {
        $property->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Logement mis à jour.']);

        return to_route('dashboard');
    }

    /** Remove the host's property. */
    public function destroy(Property $property): RedirectResponse
    {
        $property->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Logement supprimé.']);

        return to_route('dashboard');
    }

    private function redirectToPlans(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => 'Votre formule ne permet pas d’ajouter un logement.']);

        return to_route('billing.show');
    }
}
