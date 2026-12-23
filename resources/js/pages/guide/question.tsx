import { Form, Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    BookOpen,
    Eye,
    LockKeyhole,
    Plus,
    Trash2,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { edit, preview, update } from '@/routes/properties/guide';
import type { Property } from '@/types/property';

type Question = {
    key: string;
    label: string;
    prompt: string;
    section: string;
    input: 'text' | 'textarea' | 'password' | 'amenities';
    example: string | null;
    hint?: string;
};

type Equipment = { name: string; manual: string };

type Props = {
    property: Pick<Property, 'id' | 'name'>;
    question: Question;
    answer: string | null;
    hasSecret: boolean;
    position: number;
    total: number;
    previous: string | null;
    equipment: Equipment[];
    equipmentOptions: string[];
    equipmentLimits: {
        maxItems: number;
        maxNameLength: number;
        maxManualLength: number;
    };
};

export default function GuideQuestion({
    property,
    question,
    answer,
    hasSecret,
    position,
    total,
    previous,
    equipment,
    equipmentOptions,
    equipmentLimits,
}: Props) {
    const heading = useRef<HTMLHeadingElement>(null);
    const step = question.key;

    useEffect(() => {
        if (step) {
            heading.current?.focus({ preventScroll: true });
        }
    }, [step]);

    return (
        <main className="mx-auto w-full max-w-2xl px-5 pt-8 pb-12 sm:px-8 sm:pt-12">
            <Head title={question.section} />
            <Link
                href={dashboard()}
                className="mb-6 inline-flex items-center gap-2 rounded-sm text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <ArrowLeft aria-hidden="true" className="size-4" />
                Mes logements
            </Link>

            <div className="overflow-hidden rounded-3xl border bg-card shadow-sm">
                <header className="space-y-4 border-b bg-emerald-50 p-5 sm:p-7 dark:bg-emerald-950/40">
                    <div className="flex items-center justify-between gap-4">
                        <div className="flex min-w-0 items-center gap-3">
                            <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-900 dark:bg-emerald-900 dark:text-emerald-100">
                                <BookOpen
                                    aria-hidden="true"
                                    className="size-5"
                                />
                            </span>
                            <span className="truncate text-sm font-semibold">
                                {property.name}
                            </span>
                        </div>
                        <span className="shrink-0 text-sm font-medium text-muted-foreground">
                            Question {position} sur {total}
                        </span>
                    </div>
                    <progress
                        aria-label="Progression du questionnaire"
                        className="block h-1.5 w-full overflow-hidden rounded-full bg-emerald-100 dark:bg-emerald-900 [&::-moz-progress-bar]:bg-emerald-700 [&::-webkit-progress-bar]:bg-emerald-100 dark:[&::-webkit-progress-bar]:bg-emerald-900 [&::-webkit-progress-value]:rounded-full [&::-webkit-progress-value]:bg-emerald-700"
                        max={total}
                        value={position}
                    />
                </header>

                <div className="p-5 sm:p-7">
                    <p className="mb-2 text-sm font-medium text-emerald-800 dark:text-emerald-300">
                        {question.section}
                    </p>
                    <h1
                        ref={heading}
                        tabIndex={-1}
                        className="mb-5 text-2xl font-semibold tracking-tight focus:outline-none sm:text-3xl"
                    >
                        {question.prompt}
                    </h1>
                    {question.hint && (
                        <p className="mb-5 text-sm text-muted-foreground">
                            {question.hint}
                        </p>
                    )}
                    <AnswerForm
                        key={step}
                        property={property}
                        question={question}
                        answer={answer}
                        hasSecret={hasSecret}
                        equipment={equipment}
                        equipmentOptions={equipmentOptions}
                        equipmentLimits={equipmentLimits}
                        isLast={position === total}
                        previous={previous}
                    />
                </div>
            </div>

            <Button asChild variant="ghost" className="mt-4">
                <Link href={preview(property.id)}>
                    <Eye aria-hidden="true" />
                    Aperçu du livret
                </Link>
            </Button>
        </main>
    );
}

function AnswerForm({
    property,
    question,
    answer,
    hasSecret,
    isLast,
    previous,
    equipment,
    equipmentOptions,
    equipmentLimits,
}: Pick<
    Props,
    | 'property'
    | 'question'
    | 'answer'
    | 'hasSecret'
    | 'previous'
    | 'equipment'
    | 'equipmentOptions'
    | 'equipmentLimits'
> & {
    isLast: boolean;
}) {
    if (question.input === 'amenities') {
        return (
            <AmenitiesAnswerForm
                property={property}
                question={question}
                equipment={equipment}
                equipmentOptions={equipmentOptions}
                equipmentLimits={equipmentLimits}
                isLast={isLast}
                previous={previous}
            />
        );
    }

    const isSecret = question.input === 'password';
    const field = isSecret ? 'secret' : 'answer';

    return (
        <Form
            {...update.form({ property: property.id, question: question.key })}
            className="space-y-5"
        >
            {({ errors, processing }) => {
                const inputProps = {
                    id: field,
                    name: field,
                    defaultValue: answer ?? '',
                    placeholder: question.example ?? undefined,
                    'aria-invalid': Boolean(errors[field]),
                    'aria-describedby': errors[field]
                        ? 'answer-hint answer-error'
                        : 'answer-hint',
                };

                return (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor={field}>{question.label}</Label>
                            {question.input === 'textarea' ? (
                                <textarea
                                    {...inputProps}
                                    rows={5}
                                    className="min-h-28 w-full resize-y rounded-md border border-input bg-transparent px-3 py-2 text-base outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:text-sm"
                                />
                            ) : (
                                <Input
                                    {...inputProps}
                                    type={question.input}
                                    autoComplete={
                                        isSecret ? 'new-password' : undefined
                                    }
                                />
                            )}
                            <p
                                id="answer-hint"
                                className="flex items-start gap-1.5 text-sm text-muted-foreground"
                            >
                                {isSecret && (
                                    <LockKeyhole
                                        aria-hidden="true"
                                        className="mt-0.5 size-4 shrink-0"
                                    />
                                )}
                                {hasSecret
                                    ? 'Un code est enregistré. Laissez ce champ vide pour le conserver.'
                                    : (question.hint ??
                                      'Facultatif. Vous pouvez continuer en laissant ce champ vide.')}
                            </p>
                            <InputError
                                id="answer-error"
                                message={errors[field]}
                            />
                        </div>

                        {hasSecret && (
                            <Label className="w-fit">
                                <input
                                    name="remove_secret"
                                    type="checkbox"
                                    value="1"
                                    className="size-4 accent-emerald-700"
                                />
                                Retirer le code enregistré
                            </Label>
                        )}

                        <div className="flex flex-wrap items-center gap-2">
                            <Button type="submit" disabled={processing}>
                                {isLast
                                    ? 'Enregistrer et voir le livret'
                                    : 'Enregistrer et continuer'}
                                <ArrowRight aria-hidden="true" />
                            </Button>
                            {previous && (
                                <Button asChild variant="outline">
                                    <Link
                                        href={edit({
                                            property: property.id,
                                            question: previous,
                                        })}
                                    >
                                        Précédent
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </>
                );
            }}
        </Form>
    );
}

function AmenitiesAnswerForm({
    property,
    question,
    equipment: initialEquipment,
    equipmentOptions,
    equipmentLimits,
    isLast,
    previous,
}: Pick<
    Props,
    | 'property'
    | 'question'
    | 'equipment'
    | 'equipmentOptions'
    | 'equipmentLimits'
    | 'previous'
> & {
    isLast: boolean;
}) {
    const [equipment, setEquipment] = useState(initialEquipment);
    const customEquipment = equipment
        .map((item, index) => ({ ...item, index }))
        .filter((item) => !equipmentOptions.includes(item.name));

    function togglePreset(name: string, selected: boolean) {
        setEquipment((items) => {
            if (selected) {
                return items.some((item) => item.name === name)
                    ? items
                    : [...items, { name, manual: '' }];
            }

            return items.filter((item) => item.name !== name);
        });
    }

    function updateEquipment(index: number, updates: Partial<Equipment>) {
        setEquipment((items) =>
            items.map((item, itemIndex) =>
                itemIndex === index ? { ...item, ...updates } : item,
            ),
        );
    }

    function removeCustomEquipment(index: number) {
        setEquipment((items) =>
            items.filter((_, itemIndex) => itemIndex !== index),
        );
    }

    return (
        <Form
            {...update.form({ property: property.id, question: question.key })}
            className="space-y-5"
        >
            {({ errors, processing }) => {
                const nestedError = Object.entries(errors).find(([key]) =>
                    key.startsWith('answer.'),
                )?.[1];

                return (
                    <>
                        <div className="grid gap-3 sm:grid-cols-2">
                            {equipmentOptions.map((option) => (
                                <label
                                    key={option}
                                    className="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border bg-card px-3 py-2.5 text-sm font-medium hover:bg-accent/40"
                                >
                                    <input
                                        type="checkbox"
                                        checked={equipment.some(
                                            (item) => item.name === option,
                                        )}
                                        onChange={(event) =>
                                            togglePreset(
                                                option,
                                                event.currentTarget.checked,
                                            )
                                        }
                                        className="size-4 shrink-0 accent-emerald-700"
                                    />
                                    {option}
                                </label>
                            ))}
                        </div>

                        {equipment.map((item, index) => (
                            <input
                                key={`${index}-${item.name}-name`}
                                type="hidden"
                                name={`answer[${index}][name]`}
                                value={item.name}
                            />
                        ))}
                        {equipment.map((item, index) => (
                            <input
                                key={`${index}-${item.name}-manual`}
                                type="hidden"
                                name={`answer[${index}][manual]`}
                                value={item.manual}
                            />
                        ))}

                        {customEquipment.length > 0 && (
                            <div className="space-y-3">
                                <h2 className="text-sm font-semibold">
                                    Équipements personnalisés
                                </h2>
                                {customEquipment.map((item) => (
                                    <div
                                        key={`custom-${item.index}`}
                                        className="space-y-3 rounded-2xl border bg-card p-4"
                                    >
                                        <div className="flex items-center justify-between gap-3">
                                            <Label
                                                htmlFor={`equipment-name-${item.index}`}
                                            >
                                                Nom de l’équipement
                                            </Label>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    removeCustomEquipment(
                                                        item.index,
                                                    )
                                                }
                                            >
                                                <Trash2 aria-hidden="true" />
                                                Retirer
                                            </Button>
                                        </div>
                                        <Input
                                            id={`equipment-name-${item.index}`}
                                            value={item.name}
                                            required
                                            maxLength={
                                                equipmentLimits.maxNameLength
                                            }
                                            onChange={(event) =>
                                                updateEquipment(item.index, {
                                                    name: event.currentTarget
                                                        .value,
                                                })
                                            }
                                            placeholder="Ex. Barbecue, borne de recharge…"
                                        />
                                        <Label
                                            htmlFor={`equipment-manual-${item.index}`}
                                        >
                                            Fonctionnement et consignes
                                        </Label>
                                        <textarea
                                            id={`equipment-manual-${item.index}`}
                                            value={item.manual}
                                            maxLength={
                                                equipmentLimits.maxManualLength
                                            }
                                            onChange={(event) =>
                                                updateEquipment(item.index, {
                                                    manual: event.currentTarget
                                                        .value,
                                                })
                                            }
                                            rows={3}
                                            className="min-h-24 w-full resize-y rounded-md border border-input bg-transparent px-3 py-2 text-base outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:text-sm"
                                            placeholder="Expliquez comment l’utiliser, où trouver les accessoires…"
                                        />
                                    </div>
                                ))}
                            </div>
                        )}

                        {equipment.some((item) =>
                            equipmentOptions.includes(item.name),
                        ) && (
                            <div className="space-y-3">
                                <h2 className="text-sm font-semibold">
                                    Modes d’emploi
                                </h2>
                                {equipment.map((item, index) =>
                                    equipmentOptions.includes(item.name) ? (
                                        <div
                                            key={`${item.name}-${index}`}
                                            className="space-y-2 rounded-2xl border bg-card p-4"
                                        >
                                            <Label
                                                htmlFor={`equipment-manual-${index}`}
                                            >
                                                {item.name}
                                            </Label>
                                            <textarea
                                                id={`equipment-manual-${index}`}
                                                value={item.manual}
                                                maxLength={
                                                    equipmentLimits.maxManualLength
                                                }
                                                onChange={(event) =>
                                                    updateEquipment(index, {
                                                        manual: event
                                                            .currentTarget
                                                            .value,
                                                    })
                                                }
                                                rows={3}
                                                className="min-h-24 w-full resize-y rounded-md border border-input bg-transparent px-3 py-2 text-base outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:text-sm"
                                                placeholder="Expliquez son fonctionnement et où trouver les accessoires…"
                                            />
                                        </div>
                                    ) : null,
                                )}
                            </div>
                        )}

                        <Button
                            type="button"
                            variant="outline"
                            disabled={
                                equipment.length >= equipmentLimits.maxItems
                            }
                            onClick={() =>
                                setEquipment((items) => [
                                    ...items,
                                    { name: '', manual: '' },
                                ])
                            }
                        >
                            <Plus aria-hidden="true" />
                            Ajouter un équipement personnalisé
                        </Button>

                        <p className="text-sm text-muted-foreground">
                            Chaque équipement sélectionné apparaîtra dans le
                            livret. Ajoutez une notice pour que les voyageurs
                            puissent l’ouvrir au besoin.
                        </p>
                        <InputError
                            id="answer-error"
                            message={errors.answer ?? nestedError}
                        />

                        <div className="flex flex-wrap items-center gap-2">
                            <Button type="submit" disabled={processing}>
                                {isLast
                                    ? 'Enregistrer et voir le livret'
                                    : 'Enregistrer et continuer'}
                                <ArrowRight aria-hidden="true" />
                            </Button>
                            {previous && (
                                <Button asChild variant="outline">
                                    <Link
                                        href={edit({
                                            property: property.id,
                                            question: previous,
                                        })}
                                    >
                                        Précédent
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </>
                );
            }}
        </Form>
    );
}

GuideQuestion.layout = {
    breadcrumbs: [{ title: 'Mes logements', href: dashboard() }],
};
