<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, string> $answers
 * @property list<array{type: string, props: array{id: string}}> $blocks
 * @property int $schema_version
 * @property int $completed_steps
 * @property string|null $access_code
 * @property string|null $wifi_password
 */
#[Hidden(['access_code', 'wifi_password'])]
class WelcomeGuide extends Model
{
    /** These answers use dedicated encrypted columns instead of the answers JSON. */
    private const SECRET_COLUMNS = ['access_code', 'wifi_password'];

    public const SECRET_INPUT = 'secret';

    protected $attributes = ['answers' => '{}', 'completed_steps' => 0];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'blocks' => 'array',
            'access_code' => 'encrypted',
            'wifi_password' => 'encrypted',
        ];
    }

    /** Only ordinary answers can be sent back as editable page props. */
    public function editableAnswer(string $key): ?string
    {
        return $this->answers[$key] ?? null;
    }

    /** Detect a saved secret without decrypting it for the questionnaire or preview. */
    public function hasSecret(string $key): bool
    {
        return in_array($key, self::SECRET_COLUMNS, true) && ($this->getAttributes()[$key] ?? null) !== null;
    }

    /** Show whether the host supplied the code without putting it in the page history. */
    public function previewAnswer(string $key): ?string
    {
        if (in_array($key, self::SECRET_COLUMNS, true)) {
            return $this->hasSecret($key) ? 'Enregistré · masqué dans cet aperçu' : null;
        }

        return $this->editableAnswer($key);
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
}
