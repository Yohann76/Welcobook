<?php

namespace App\Models;

use App\Support\GuideLayout;
use App\Support\GuideQuestionnaire;
use App\Support\HostAccess;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @phpstan-import-type Block from GuideLayout
 *
 * @property int $property_id
 * @property-read Property $property
 * @property string|null $share_token
 * @property string|null $share_token_hash
 * @property array<string, string|list<array{name: string, manual: string}>> $answers
 * @property list<Block> $blocks
 * @property array{palette: string, font: string}|null $theme
 * @property array{blocks: list<Block>, theme: array{palette: string, font: string}}|null $published_layout
 * @property int $layout_revision
 * @property int $schema_version
 * @property int $completed_steps
 * @property string|null $access_code
 * @property string|null $wifi_password
 */
#[Hidden(['access_code', 'wifi_password', 'share_token', 'share_token_hash'])]
class WelcomeGuide extends Model
{
    /** These answers use dedicated encrypted columns instead of the answers JSON. */
    private const SECRET_COLUMNS = ['access_code', 'wifi_password'];

    public const SECRET_INPUT = 'secret';

    /** Public paths carry 24 random bytes represented by 48 lower-case hex characters. */
    public const SHARE_TOKEN_PATTERN = '[0-9a-f]{48}';

    private const SHARE_TOKEN_BYTES = 24;

    protected $attributes = ['answers' => '{}', 'completed_steps' => 0, 'layout_revision' => 0];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'blocks' => 'array',
            'theme' => 'array',
            'published_layout' => 'array',
            'access_code' => 'encrypted',
            'wifi_password' => 'encrypted',
            'share_token' => 'encrypted',
        ];
    }

    /** Lock even when no guide exists yet. The caller must be in a transaction. */
    public static function lockedDraft(Property $property): self
    {
        $lockedProperty = Property::query()->whereKey($property->getKey())->lockForUpdate()->firstOrFail();
        $guide = $lockedProperty->welcomeGuide()->firstOrNew();

        if (! $guide->exists) {
            $guide->property_id = $lockedProperty->id;
            $guide->blocks = GuideQuestionnaire::blocks();
            $guide->schema_version = GuideQuestionnaire::SCHEMA_VERSION;
        }

        return $guide;
    }

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** Index the token by its digest and keep an encrypted copy for the host’s existing QR. */
    public function renewShareToken(): void
    {
        $token = bin2hex(random_bytes(self::SHARE_TOKEN_BYTES));
        $this->share_token = $token;
        $this->share_token_hash = hash('sha256', $token);
    }

    public static function findPublishedByToken(string $token): self
    {
        $guide = self::query()
            ->where('share_token_hash', hash('sha256', $token))
            ->whereNotNull('published_layout')
            ->firstOrFail();

        // A suspended guide answers like a missing one.
        abort_unless(HostAccess::arePublicPagesOnline($guide->property->user), 404);

        return $guide;
    }

    /** Printed links always use the configured origin. */
    public function shareUrl(): ?string
    {
        $token = $this->share_token;

        return $token !== null
            ? rtrim(config()->string('app.url'), '/').route('visit.show', $token, absolute: false)
            : null;
    }

    /** @return HasMany<GuideImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(GuideImage::class);
    }

    /** @return array{blocks: list<Block>, theme: array{palette: string, font: string}} */
    public function draftLayout(): array
    {
        return ['blocks' => $this->blocks, 'theme' => $this->theme ?? GuideLayout::DEFAULT_THEME];
    }

    /** Read ordinary answers without accessing the dedicated encrypted columns. */
    public function editableAnswer(string $key): ?string
    {
        $answer = $this->answers[$key] ?? null;

        return in_array($key, self::SECRET_COLUMNS, true) || ! is_string($answer) ? null : $answer;
    }

    /** @return list<array{name: string, manual: string}> */
    public function editableEquipment(): array
    {
        return GuideQuestionnaire::equipmentFromAnswer($this->answers['amenities'] ?? null);
    }

    /** Detect a saved secret without decrypting it for the questionnaire or preview. */
    public function hasSecret(string $key): bool
    {
        return in_array($key, self::SECRET_COLUMNS, true) && ($this->getAttributes()[$key] ?? null) !== null;
    }

    /** Show whether the host supplied the code without putting it in the page history. */
    /** @return string|list<array{name: string, manual: string}>|null */
    public function previewAnswer(string $key): string|array|null
    {
        if (in_array($key, self::SECRET_COLUMNS, true)) {
            return $this->hasSecret($key) ? 'Enregistré · masqué dans cet aperçu' : null;
        }

        return $key === 'amenities' ? $this->editableEquipment() : $this->editableAnswer($key);
    }

    /** Leaving a secret blank preserves it unless the host explicitly removes it. */
    public function recordAnswer(string $key, ?string $value, bool $removeSecret): void
    {
        if (in_array($key, self::SECRET_COLUMNS, true)) {
            if ($value !== null || $removeSecret) {
                $this->setAttribute($key, $removeSecret ? null : $value);
            }

            return;
        }

        $answers = $this->answers;

        if ($value === null) {
            unset($answers[$key]);
        } else {
            $answers[$key] = $value;
        }

        $this->answers = $answers;
    }

    /** @param list<array{name: string, manual?: ?string}> $equipment */
    public function recordEquipment(array $equipment): void
    {
        $answers = $this->answers;

        if ($equipment === []) {
            unset($answers['amenities']);
        } else {
            $answers['amenities'] = array_map(
                static fn (array $item): array => [
                    'name' => trim($item['name']),
                    'manual' => $item['manual'] ?? '',
                ],
                $equipment,
            );
        }

        $this->answers = $answers;
    }
}
