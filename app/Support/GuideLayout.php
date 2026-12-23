<?php

namespace App\Support;

/**
 * @phpstan-type BlockProps array{id: string, icon?: ?string, title?: ?string, text?: ?string, url?: ?string, image?: ?int, alt?: ?string, note?: ?string, answers?: array<string, ?string>, equipment?: list<array{name: string, manual: ?string}>}
 * @phpstan-type Block array{type: string, props: BlockProps}
 */
class GuideLayout
{
    public const DEFAULT_THEME = ['palette' => 'sage', 'font' => 'sans'];

    public const PALETTES = ['sage', 'ocean', 'clay', 'mountain', 'snow', 'countryside', 'farm', 'city', 'lake', 'sea'];

    public const FONTS = ['sans', 'serif'];

    private const FREE_BLOCKS = ['page', 'section', 'heading', 'text', 'image', 'link'];

    /** Font Awesome icons offered for titles. Keep identical to guideIcons in components/guide/icons.ts. */
    public const ICONS = [
        'info', 'comment', 'key', 'door', 'clock', 'wifi', 'house', 'bed', 'bath', 'kitchen', 'couch', 'tv',
        'laundry', 'heating', 'cooling', 'pool', 'shield', 'recycle', 'pets', 'baby', 'phone', 'warning',
        'parking', 'car', 'bus', 'train', 'bike', 'hiking', 'beach', 'nature', 'sun', 'restaurant', 'coffee',
        'shop', 'place', 'map', 'star',
    ];

    /** @return list<string> */
    public static function blockTypes(): array
    {
        return [...GuideQuestionnaire::sectionTypes(), ...self::FREE_BLOCKS];
    }

    /**
     * @param  list<Block>  $blocks
     * @return list<int>
     */
    public static function imageIds(array $blocks): array
    {
        $images = [];

        foreach ($blocks as $block) {
            if (isset($block['props']['image'])) {
                $images[] = $block['props']['image'];
            }
        }

        return array_values(array_unique($images));
    }

    /**
     * @param  list<Block>  $blocks
     * @return list<Block>
     */
    public static function normalizeBlocks(array $blocks): array
    {
        return array_map(static function (array $block): array {
            $props = $block['props'];
            $fields = match ($block['type']) {
                'page' => ['title' => $props['title'] ?? null, 'icon' => $props['icon'] ?? null],
                'section' => [
                    'icon' => $props['icon'] ?? null,
                    'title' => $props['title'] ?? null,
                    'text' => $props['text'] ?? null,
                    'image' => $props['image'] ?? null,
                    'alt' => $props['alt'] ?? null,
                ],
                'heading' => ['icon' => $props['icon'] ?? null, 'text' => $props['text'] ?? null],
                'text' => ['text' => $props['text'] ?? null],
                'image' => ['image' => $props['image'] ?? null, 'alt' => $props['alt'] ?? null],
                'link' => ['text' => $props['text'] ?? null, 'url' => $props['url'] ?? null],
                default => self::sectionOverrides($block['type'], $props),
            };

            return ['type' => $block['type'], 'props' => ['id' => $props['id'], ...$fields]];
        }, $blocks);
    }

    /**
     * A questionnaire section only keeps what the host rewrote; the rest follows the questionnaire.
     *
     * @param  BlockProps  $props
     * @return array{icon?: string, title?: string, note?: string, image?: int, alt?: string, answers?: array<string, string>, equipment?: list<array{name: string, manual: string}>}
     */
    private static function sectionOverrides(string $type, array $props): array
    {
        $answers = array_intersect_key($props['answers'] ?? [], array_flip(GuideQuestionnaire::rewritableKeys($type)));
        $equipment = $type === 'amenities' ? ($props['equipment'] ?? []) : [];

        return array_filter([
            'icon' => $props['icon'] ?? null,
            'title' => $props['title'] ?? null,
            'note' => $props['note'] ?? null,
            'image' => $props['image'] ?? null,
            'alt' => $props['alt'] ?? null,
            'answers' => array_filter($answers, static fn (?string $answer): bool => $answer !== null),
            'equipment' => array_map(
                static fn (array $item): array => ['name' => $item['name'], 'manual' => $item['manual'] ?? ''],
                $equipment,
            ),
        ]);
    }
}
