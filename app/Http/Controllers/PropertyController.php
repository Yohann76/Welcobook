<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePropertyRequest;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    /** List the signed-in host's properties. */
    public function index(Request $request): Response
    {
        return Inertia::render('dashboard', [
            'properties' => $request->user()->properties()->latest('id')->get(['id', 'name', 'city']),
        ]);
    }

    /** Show the form for a new property. */
    public function create(): Response
    {
        return Inertia::render('properties/form', ['property' => null]);
    }

    /** Create a property under the signed-in host's account. */
    public function store(SavePropertyRequest $request): RedirectResponse
    {
        $request->user()->properties()->create($request->validated());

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
}
