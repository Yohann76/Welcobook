<?php

namespace App\Support;

/** @phpstan-type Block array{type: string, props: array{id: string, text?: ?string, url?: ?string, image?: ?int, alt?: ?string}} */
class GuideLayout
{
    public const DEFAULT_THEME = ['palette' => 'sage', 'font' => 'sans'];

    public const PALETTES = ['sage', 'ocean', 'clay', 'mountain', 'snow', 'countryside', 'farm', 'city', 'lake', 'sea'];

    public const FONTS = ['sans', 'serif'];

    private const FREE_BLOCKS = ['heading', 'text', 'image', 'link'];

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
            if ($block['type'] === 'image' && isset($block['props']['image'])) {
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
                'heading', 'text' => ['text' => $props['text'] ?? null],
                'image' => ['image' => $props['image'] ?? null, 'alt' => $props['alt'] ?? null],
                'link' => ['text' => $props['text'] ?? null, 'url' => $props['url'] ?? null],
                default => [],
            };

            return ['type' => $block['type'], 'props' => ['id' => $props['id'], ...$fields]];
        }, $blocks);
    }
}
