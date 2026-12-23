<?php

namespace App\Http\Requests;

use App\Support\GuideLayout;
use App\Support\GuideQuestionnaire;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class SaveGuideLayoutRequest extends FormRequest
{
    /** A single guide stays small enough to edit and load on a phone. */
    private const MAX_BLOCKS = 80;

    private const MAX_URL_LENGTH = 2048;

    /** @return array<string, list<string|In>> */
    public function rules(): array
    {
        return [
            'revision' => ['required', 'integer', 'min:0'],
            'publish' => ['required', 'boolean'],
            'theme' => ['required', 'array:palette,font'],
            'theme.palette' => ['required', Rule::in(GuideLayout::PALETTES)],
            'theme.font' => ['required', Rule::in(GuideLayout::FONTS)],
            'blocks' => ['present', 'array', 'list', 'max:'.self::MAX_BLOCKS],
            'blocks.*' => ['required', 'array:type,props'],
            'blocks.*.type' => ['required', Rule::in(GuideLayout::blockTypes())],
            'blocks.*.props' => ['required', 'array:id,icon,title,text,url,image,alt,note,answers,equipment'],
            'blocks.*.props.id' => ['required', 'string', 'distinct', 'max:'.GuideQuestionnaire::SHORT_ANSWER_LIMIT],
            'blocks.*.props.icon' => ['nullable', Rule::in(GuideLayout::ICONS)],
            'blocks.*.props.title' => ['nullable', 'string', 'max:'.GuideQuestionnaire::SHORT_ANSWER_LIMIT],
            'blocks.*.props.note' => ['nullable', 'string', 'max:'.GuideQuestionnaire::LONG_ANSWER_LIMIT],
            'blocks.*.props.answers' => ['nullable', 'array'],
            'blocks.*.props.answers.*' => ['nullable', 'string', 'max:'.GuideQuestionnaire::LONG_ANSWER_LIMIT],
            'blocks.*.props.equipment' => ['nullable', 'array', 'list', 'max:'.GuideQuestionnaire::MAX_EQUIPMENT_ITEMS],
            'blocks.*.props.equipment.*' => ['array:name,manual'],
            'blocks.*.props.equipment.*.name' => ['required', 'string', 'max:'.GuideQuestionnaire::SHORT_ANSWER_LIMIT],
            'blocks.*.props.equipment.*.manual' => ['nullable', 'string', 'max:'.GuideQuestionnaire::LONG_ANSWER_LIMIT],
            'blocks.*.props.text' => ['nullable', 'string', 'max:'.GuideQuestionnaire::LONG_ANSWER_LIMIT],
            'blocks.*.props.url' => ['nullable', 'url:http,https', 'max:'.self::MAX_URL_LENGTH],
            'blocks.*.props.image' => ['nullable', 'integer:strict', 'min:1'],
            'blocks.*.props.alt' => ['nullable', 'string', 'max:'.GuideQuestionnaire::SHORT_ANSWER_LIMIT],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'blocks.max' => 'Un livret peut contenir jusqu’à :max blocs.',
            'blocks.*.props.url.url' => 'Les liens doivent commencer par https:// ou http://.',
            'blocks.*.props.text.max' => 'Le texte d’un bloc peut contenir jusqu’à :max caractères.',
            'blocks.*.props.title.max' => 'Le titre d’une section peut contenir jusqu’à :max caractères.',
            'blocks.*.props.note.max' => 'Le texte complémentaire peut contenir jusqu’à :max caractères.',
            'blocks.*.props.answers.*.max' => 'Un texte de rubrique peut contenir jusqu’à :max caractères.',
            'blocks.*.props.equipment.*.name.required' => 'Donnez un nom à chaque équipement, ou retirez la ligne vide.',
            'blocks.*.props.alt.max' => 'La description de l’image peut contenir jusqu’à :max caractères.',
        ];
    }
}
