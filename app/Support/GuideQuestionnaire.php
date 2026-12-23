<?php

namespace App\Support;

use App\Models\WelcomeGuide;

class GuideQuestionnaire
{
    /** Version of the persisted block structure. */
    public const SCHEMA_VERSION = 1;

    /** Bounds keep short fields and longer answers usable in the mobile layout. */
    public const SHORT_ANSWER_LIMIT = 255;

    public const LONG_ANSWER_LIMIT = 2000;

    /** A practical checklist size for one rental while still allowing unusual equipment. */
    public const MAX_EQUIPMENT_ITEMS = 30;

    public const EQUIPMENT_OPTIONS = [
        'Machine à café',
        'Four',
        'Plaques de cuisson',
        'Lave-vaisselle',
        'Lave-linge',
        'Sèche-linge',
        'Télévision',
        'Chauffage',
        'Climatisation',
        'Poêle ou cheminée',
        'Piscine',
        'Spa ou jacuzzi',
    ];

    private const SECTIONS = [
        'welcome' => [
            'title' => 'Bienvenue',
            'questions' => [
                'welcome_message' => [
                    'label' => 'Mot de bienvenue',
                    'prompt' => 'Quel message souhaitez-vous laisser à vos voyageurs ?',
                    'example' => 'Bienvenue à la Maison des dunes ! Installez-vous et profitez de votre séjour.',
                    'input' => 'textarea',
                ],
            ],
        ],
        'arrival' => [
            'title' => 'Arrivée et départ',
            'questions' => [
                'arrival_instructions' => [
                    'label' => 'Consignes',
                    'prompt' => 'Comment se passent l’arrivée et le départ ?',
                    'example' => 'Arrivée dès 16 h. Merci de quitter le logement avant 11 h et de remettre les clés dans la boîte.',
                    'input' => 'textarea',
                    'hint' => 'Vous pourrez saisir un éventuel code d’accès à la question suivante.',
                ],
                'access_code' => [
                    'label' => 'Code d’accès',
                    'prompt' => 'Y a-t-il un code pour accéder au logement ?',
                    'example' => null,
                    'input' => 'password',
                ],
            ],
        ],
        'wifi' => [
            'title' => 'Wi-Fi',
            'questions' => [
                'wifi_name' => [
                    'label' => 'Réseau',
                    'prompt' => 'Quel est le nom du réseau Wi-Fi ?',
                    'example' => 'Maison-des-dunes',
                    'input' => 'text',
                ],
                'wifi_password' => [
                    'label' => 'Mot de passe',
                    'prompt' => 'Quel est le mot de passe du Wi-Fi ?',
                    'example' => null,
                    'input' => 'password',
                ],
            ],
        ],
        'amenities' => [
            'title' => 'Équipements',
            'questions' => [
                'amenities' => [
                    'label' => 'Équipements',
                    'prompt' => 'Quels équipements souhaitez-vous présenter ?',
                    'example' => null,
                    'input' => 'amenities',
                    'hint' => 'Sélectionnez les équipements du logement, puis ajoutez une notice de fonctionnement pour chacun.',
                ],
            ],
        ],
        'rules' => [
            'title' => 'Règlement intérieur',
            'questions' => [
                'house_rules' => [
                    'label' => 'Règles du logement',
                    'prompt' => 'Quelles règles faut-il respecter pendant le séjour ?',
                    'example' => 'Merci de limiter le bruit après 22 h. Les bacs de tri sont près du portail.',
                    'input' => 'textarea',
                ],
            ],
        ],
        'contacts' => [
            'title' => 'Contacts et urgences',
            'questions' => [
                'contacts' => [
                    'label' => 'Numéros utiles',
                    'prompt' => 'Qui les voyageurs peuvent-ils contacter en cas de besoin ?',
                    'example' => 'Indiquez le numéro auquel vous joindre et les contacts utiles près du logement.',
                    'input' => 'textarea',
                ],
            ],
        ],
        'recommendations' => [
            'title' => 'Bonnes adresses',
            'questions' => [
                'recommendations' => [
                    'label' => 'Recommandations',
                    'prompt' => 'Quelles adresses recommandez-vous près du logement ?',
                    'example' => 'Notre boulangerie préférée est sur la place. Le sentier des falaises part du port.',
                    'input' => 'textarea',
                ],
            ],
        ],
    ];

    /**
     * Ordered questions with the section title used by the questionnaire.
     *
     * @return array<string, array{label: string, prompt: string, example: ?string, input: string, hint?: string, section: string}>
     */
    public static function questions(): array
    {
        $questions = [];

        foreach (self::SECTIONS as $section) {
            foreach ($section['questions'] as $key => $question) {
                $questions[$key] = [...$question, 'section' => $section['title']];
            }
        }

        return $questions;
    }

    /**
     * Answers of a section that the host may rewrite in the editor: codes and passwords are excluded.
     *
     * @return list<string>
     */
    public static function rewritableKeys(string $section): array
    {
        $questions = self::SECTIONS[$section]['questions'] ?? [];

        return array_keys(array_filter($questions, static fn (array $question): bool => ! in_array($question['input'], ['password', 'amenities'], true)));
    }

    /** @return list<string> */
    public static function sectionTypes(): array
    {
        return array_keys(self::SECTIONS);
    }

    /** @param string|list<array{name: string, manual?: ?string}>|null $answer
     * @return list<array{name: string, manual: string}>
     */
    public static function equipmentFromAnswer(string|array|null $answer): array
    {
        if ($answer === null || (is_string($answer) && trim($answer) === '')) {
            return [];
        }

        if (is_string($answer)) {
            $decoded = json_decode($answer, true);

            if (! is_array($decoded)) {
                return [['name' => 'Équipements', 'manual' => $answer]];
            }
        } else {
            $decoded = $answer;
        }

        $equipment = [];

        foreach ($decoded as $item) {
            if (! is_array($item) || ! is_string($item['name'] ?? null)) {
                continue;
            }

            $name = trim($item['name']);

            if ($name === '') {
                continue;
            }

            $manual = $item['manual'] ?? '';
            $equipment[] = [
                'name' => $name,
                'manual' => is_string($manual) ? $manual : '',
            ];
        }

        return $equipment;
    }

    /** @return list<array{type: string, props: array{id: string}}> */
    public static function blocks(): array
    {
        return array_map(
            static fn (string $section): array => ['type' => $section, 'props' => ['id' => $section]],
            self::sectionTypes(),
        );
    }

    /**
     * Resolve block references against the current answers for the private preview.
     *
     * @param  list<array{type: string, props: array{id: string}}>  $blocks
     * @return list<array{id: string, title: string, question: string, answers: list<array{key: string, label: string, value: string}>, equipment?: list<array{name: string, manual: string}>}>
     */
    public static function preview(WelcomeGuide $guide, array $blocks): array
    {
        return self::resolveSections($blocks, $guide->previewAnswer(...));
    }

    /**
     * Include only ordinary answers from sections present in the published layout.
     *
     * @param  list<array{type: string, props: array{id: string}}>  $blocks
     * @return list<array{id: string, title: string, question: string, answers: list<array{key: string, label: string, value: string}>, equipment?: list<array{name: string, manual: string}>}>
     */
    public static function forVisitor(WelcomeGuide $guide, array $blocks): array
    {
        $publishedTypes = array_column($blocks, 'type');
        $publishedSections = array_values(array_filter(self::blocks(), static fn (array $block): bool => in_array($block['type'], $publishedTypes, true)));

        $sections = self::resolveSections($publishedSections, static fn (string $key): string|array|null => $key === 'amenities'
            ? $guide->editableEquipment()
            : $guide->editableAnswer($key));

        return self::withoutRewritten($sections, $blocks);
    }

    /**
     * A rewritten answer must not travel to visitors in the page source. It is only dropped
     * when every block of its section rewrites it, since duplicated blocks share the answers.
     *
     * @param  list<array{id: string, title: string, question: string, answers: list<array{key: string, label: string, value: string}>, equipment?: list<array{name: string, manual: string}>}>  $sections
     * @param  list<array{type: string, props: array<string, mixed>}>  $blocks
     * @return list<array{id: string, title: string, question: string, answers: list<array{key: string, label: string, value: string}>, equipment?: list<array{name: string, manual: string}>}>
     */
    private static function withoutRewritten(array $sections, array $blocks): array
    {
        return array_map(static function (array $section) use ($blocks): array {
            $sameSection = array_filter($blocks, static fn (array $block): bool => $block['type'] === $section['id']);
            $alwaysRewritten = static fn (callable $rewrites): bool => array_filter($sameSection, static fn (array $block): bool => ! $rewrites($block['props'])) === [];

            $section['answers'] = array_values(array_filter(
                $section['answers'],
                static fn (array $answer): bool => ! $alwaysRewritten(static fn (array $props): bool => isset($props['answers'][$answer['key']])),
            ));

            if ($alwaysRewritten(static fn (array $props): bool => isset($props['equipment']))) {
                unset($section['equipment']);
            }

            return $section;
        }, $sections);
    }

    /**
     * @param  list<array{type: string, props: array{id: string}}>  $blocks
     * @param  callable(string): (string|list<array{name: string, manual: string}>|null)  $answer
     * @return list<array{id: string, title: string, question: string, answers: list<array{key: string, label: string, value: string}>, equipment?: list<array{name: string, manual: string}>}>
     */
    private static function resolveSections(array $blocks, callable $answer): array
    {
        $sections = [];

        foreach ($blocks as $block) {
            $section = self::SECTIONS[$block['type']] ?? null;

            if ($section === null) {
                continue;
            }

            $answers = [];
            $equipment = [];

            foreach ($section['questions'] as $key => $question) {
                $value = $answer($key);

                if ($key === 'amenities') {
                    $equipment = self::equipmentFromAnswer($value);

                    continue;
                }

                if (is_string($value)) {
                    $answers[] = ['key' => $key, 'label' => $question['label'], 'value' => $value];
                }
            }

            if ($answers !== [] || $equipment !== []) {
                $resolved = [
                    'id' => $block['props']['id'],
                    'title' => $section['title'],
                    'question' => array_key_first($section['questions']),
                    'answers' => $answers,
                ];

                if ($equipment !== []) {
                    $resolved['equipment'] = $equipment;
                }

                $sections[] = $resolved;
            }
        }

        return $sections;
    }
}
