import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Equipment } from './questionnaire';

const textareaClass = 'w-full rounded-md border px-3 py-2 text-sm';

type AnswersProps = {
    questions: Record<string, string>;
    current: Record<string, string>;
    value: Record<string, string | null> | null | undefined;
    onChange: (value: Record<string, string | null>) => void;
};

export function AnswersField({
    questions,
    current,
    value,
    onChange,
}: AnswersProps) {
    return (
        <div className="space-y-3">
            {Object.entries(questions).map(([key, label]) => (
                <label key={key} className="block space-y-1">
                    <span className="text-sm font-semibold">{label}</span>
                    <textarea
                        data-edit-target={`answer-${key}`}
                        rows={4}
                        className={textareaClass}
                        value={value?.[key] ?? ''}
                        placeholder={current[key] ?? ''}
                        onChange={(event) =>
                            onChange({
                                ...value,
                                [key]: event.currentTarget.value,
                            })
                        }
                    />
                    <span className="block text-xs text-neutral-500">
                        Vide : la réponse du questionnaire est affichée.
                    </span>
                </label>
            ))}
        </div>
    );
}

type EquipmentProps = {
    current: Equipment[];
    value: Equipment[] | null | undefined;
    onChange: (value: Equipment[] | null) => void;
};

export function EquipmentField({ current, value, onChange }: EquipmentProps) {
    const emptyItem = { name: '', manual: '' };

    if (!value?.length) {
        return (
            <div className="space-y-2" data-edit-target="equipment">
                <p className="text-sm">
                    La liste des équipements vient du questionnaire.
                </p>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() =>
                        onChange(current.length ? current : [emptyItem])
                    }
                >
                    Modifier la liste
                </Button>
            </div>
        );
    }

    function update(index: number, item: Equipment) {
        onChange(
            value!.map((old, position) => (position === index ? item : old)),
        );
    }

    return (
        <div className="space-y-3" data-edit-target="equipment">
            {value.map((item, index) => (
                // Items have no identifier and are never reordered.
                <fieldset
                    key={index}
                    className="space-y-2 rounded-md border p-2"
                >
                    <Input
                        aria-label={`Nom de l’équipement ${index + 1}`}
                        placeholder="Nom"
                        value={item.name}
                        onChange={(event) =>
                            update(index, {
                                ...item,
                                name: event.currentTarget.value,
                            })
                        }
                    />
                    <textarea
                        aria-label={`Notice de l’équipement ${index + 1}`}
                        placeholder="Notice"
                        rows={3}
                        className={textareaClass}
                        value={item.manual ?? ''}
                        onChange={(event) =>
                            update(index, {
                                ...item,
                                manual: event.currentTarget.value,
                            })
                        }
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() =>
                            onChange(
                                value.filter(
                                    (_, position) => position !== index,
                                ),
                            )
                        }
                    >
                        Retirer
                    </Button>
                </fieldset>
            ))}
            <div className="flex flex-wrap gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => onChange([...value, emptyItem])}
                >
                    Ajouter
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => onChange(null)}
                >
                    Revenir au questionnaire
                </Button>
            </div>
        </div>
    );
}
