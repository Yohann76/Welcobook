<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveGuideLayoutRequest;
use App\Models\Property;
use App\Models\WelcomeGuide;
use App\Support\GuideLayout;
use App\Support\GuideQuestionnaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** @phpstan-import-type Block from GuideLayout */
class GuideLayoutController extends Controller
{
    public function edit(Request $request, Property $property): Response
    {
        $guide = $property->welcomeGuide;

        return $this->render($request, 'guide/editor', $property, $guide, $guide?->draftLayout() ?? [
            'blocks' => GuideQuestionnaire::blocks(),
            'theme' => GuideLayout::DEFAULT_THEME,
        ], [
            'revision' => $guide->layout_revision ?? 0,
            'images' => $guide?->images()->orderByDesc('id')->pluck('id')->all() ?? [],
        ]);
    }

    public function save(SaveGuideLayoutRequest $request, Property $property): RedirectResponse
    {
        /** @var array{revision: int, publish: bool, blocks: list<Block>, theme: array{palette: string, font: string}} $data */
        $data = $request->validated();
        $publish = $request->boolean('publish');
        $blocks = GuideLayout::normalizeBlocks($data['blocks']);

        DB::transaction(function () use ($property, $data, $blocks, $publish): void {
            $guide = WelcomeGuide::lockedDraft($property);

            if ($guide->layout_revision !== (int) $data['revision']) {
                throw ValidationException::withMessages([
                    'revision' => 'Ce livret a changé dans un autre onglet. Rechargez la page pour voir la dernière version.',
                ]);
            }

            $imageIds = GuideLayout::imageIds($blocks);

            if ($imageIds !== [] && $guide->images()->whereKey($imageIds)->count() !== count($imageIds)) {
                throw ValidationException::withMessages(['blocks' => 'Une image sélectionnée est indisponible pour ce livret.']);
            }

            $guide->blocks = $blocks;
            $guide->theme = $data['theme'];
            $guide->layout_revision++;

            if ($publish) {
                $guide->published_layout = $guide->draftLayout();
            }

            $guide->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $publish ? 'Mise en page publiée.' : 'Brouillon enregistré.']);

        return to_route($publish ? 'properties.guide.published' : 'properties.guide.editor', $property);
    }

    public function preview(Request $request, Property $property): Response
    {
        $guide = $property->welcomeGuide;

        return $this->render($request, 'guide/page', $property, $guide, $guide?->draftLayout() ?? [
            'blocks' => GuideQuestionnaire::blocks(),
            'theme' => GuideLayout::DEFAULT_THEME,
        ], ['published' => false]);
    }

    public function published(Request $request, Property $property): Response
    {
        $guide = $property->welcomeGuide;
        $layout = $guide?->published_layout;
        abort_if($layout === null, 404);

        return $this->render($request, 'guide/page', $property, $guide, $layout, ['published' => true]);
    }

    /**
     * @param  array{blocks: list<Block>, theme: array{palette: string, font: string}}  $layout
     * @param  array<string, mixed>  $extra
     */
    private function render(Request $request, string $page, Property $property, ?WelcomeGuide $guide, array $layout, array $extra): Response
    {
        $sections = $guide !== null ? GuideQuestionnaire::preview($guide, GuideQuestionnaire::blocks()) : [];

        $response = Inertia::render($page, [
            'property' => $property->only(['id', 'name', 'city']),
            'layout' => $layout,
            'sections' => $sections,
            'hasPublished' => $guide?->published_layout !== null,
            ...$extra,
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
