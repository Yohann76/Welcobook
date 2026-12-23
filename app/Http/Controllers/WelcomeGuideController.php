<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\WelcomeGuide;
use App\Support\GuideQuestionnaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class WelcomeGuideController extends Controller
{
    /** Open the next unanswered question, or revisit one already reached. */
    public function edit(Request $request, Property $property, ?string $question = null): Response
    {
        $guide = $property->welcomeGuide;
        $questions = GuideQuestionnaire::questions();
        $keys = array_keys($questions);
        $completed = $guide->completed_steps ?? 0;
        $question ??= $keys[$completed] ?? null;

        if ($question === null) {
            return to_route('properties.guide.preview', $property);
        }

        $index = $this->questionIndex($keys, $question, $completed);

        $response = Inertia::render('guide/question', [
            'property' => $property->only(['id', 'name']),
            'question' => [...$questions[$question], 'key' => $question],
            'answer' => $question === 'amenities' ? null : $guide?->editableAnswer($question),
            'equipment' => $question === 'amenities'
                ? $guide?->editableEquipment() ?? []
                : [],
            'equipmentOptions' => GuideQuestionnaire::EQUIPMENT_OPTIONS,
            'equipmentLimits' => [
                'maxItems' => GuideQuestionnaire::MAX_EQUIPMENT_ITEMS,
                'maxNameLength' => GuideQuestionnaire::SHORT_ANSWER_LIMIT,
                'maxManualLength' => GuideQuestionnaire::LONG_ANSWER_LIMIT,
            ],
            'hasSecret' => $guide?->hasSecret($question) ?? false,
            'position' => $index + 1,
            'total' => count($keys),
            'previous' => $keys[$index - 1] ?? null,
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /** Save one answer and advance the draft atomically. */
    public function update(Request $request, Property $property, string $question): RedirectResponse
    {
        $questions = GuideQuestionnaire::questions();
        $keys = array_keys($questions);
        $this->questionIndex($keys, $question, $property->welcomeGuide->completed_steps ?? 0);
        $input = $questions[$question]['input'];
        $field = $input === 'password' ? WelcomeGuide::SECRET_INPUT : 'answer';
        $limit = in_array($input, ['textarea', 'amenities'], true)
            ? GuideQuestionnaire::LONG_ANSWER_LIMIT
            : GuideQuestionnaire::SHORT_ANSWER_LIMIT;

        if ($question === 'amenities' && is_array($request->input('answer'))) {
            /** @var array{answer: list<array{name: string, manual?: ?string}>} $validated */
            $validated = $request->validate([
                'answer' => ['array', 'list', 'max:'.GuideQuestionnaire::MAX_EQUIPMENT_ITEMS],
                'answer.*' => ['required', 'array:name,manual'],
                'answer.*.name' => ['required', 'string', 'max:'.GuideQuestionnaire::SHORT_ANSWER_LIMIT],
                'answer.*.manual' => ['nullable', 'string', 'max:'.GuideQuestionnaire::LONG_ANSWER_LIMIT],
            ], [
                'answer.*.name.required' => 'Donnez un nom à chaque équipement ajouté.',
                'answer.*.name.max' => 'Le nom d’un équipement ne peut pas dépasser :max caractères.',
                'answer.*.manual.max' => 'Chaque mode d’emploi peut contenir jusqu’à :max caractères.',
                'answer.max' => 'Vous pouvez présenter jusqu’à :max équipements.',
            ]);

            $answer = $validated['answer'];
        } else {
            /** @var array<string, string|null> $validated */
            $validated = $request->validate([$field => ['nullable', 'string', 'max:'.$limit]], [
                $field.'.string' => 'Saisissez une réponse sous forme de texte.',
                $field.'.max' => 'La réponse doit contenir au maximum :max caractères.',
            ]);
            $answer = $validated[$field] ?? null;
        }

        $next = DB::transaction(function () use ($property, $question, $keys, $answer, $request): ?string {
            $guide = WelcomeGuide::lockedDraft($property);
            $index = $this->questionIndex($keys, $question, $guide->completed_steps);

            if (is_array($answer)) {
                /** @var list<array{name: string, manual?: ?string}> $equipment */
                $equipment = $answer;
                $guide->recordEquipment($equipment);
            } else {
                $guide->recordAnswer($question, $answer, $request->boolean('remove_secret'));
            }
            $guide->completed_steps = max($guide->completed_steps, $index + 1);
            $guide->save();

            return $keys[$index + 1] ?? null;
        });

        return $next === null
            ? to_route('properties.guide.preview', $property)
            : to_route('properties.guide.edit', [$property, $next]);
    }

    /** Show an unpublished layout assembled from the saved answers. */
    public function preview(Request $request, Property $property): Response
    {
        $guide = $property->welcomeGuide;

        $response = Inertia::render('guide/preview', [
            'property' => $property->only(['id', 'name', 'city']),
            'sections' => $guide !== null ? GuideQuestionnaire::preview($guide, GuideQuestionnaire::blocks()) : [],
            'completed' => ($guide->completed_steps ?? 0) >= count(GuideQuestionnaire::questions()),
            'firstQuestion' => array_key_first(GuideQuestionnaire::questions()),
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /** @param list<string> $keys */
    private function questionIndex(array $keys, string $question, int $completed): int
    {
        $index = array_search($question, $keys, true);
        abort_if($index === false || $index > $completed, 404);

        return $index;
    }
}
