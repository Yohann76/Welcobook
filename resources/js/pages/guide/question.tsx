import { Form, Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    BookOpen,
    Eye,
    LockKeyhole,
} from 'lucide-react';
import { useEffect, useRef } from 'react';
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
    input: 'text' | 'textarea' | 'password';
    example: string | null;
    hint?: string;
};

type Props = {
    property: Pick<Property, 'id' | 'name'>;
    question: Question;
    answer: string | null;
    hasSecret: boolean;
    position: number;
    total: number;
    previous: string | null;
};

export default function GuideQuestion({
    property,
    question,
    answer,
    hasSecret,
    position,
    total,
    previous,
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
                    <AnswerForm
                        key={step}
                        property={property}
                        question={question}
                        answer={answer}
                        hasSecret={hasSecret}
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
}: Pick<
    Props,
    'property' | 'question' | 'answer' | 'hasSecret' | 'previous'
> & {
    isLast: boolean;
}) {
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

GuideQuestion.layout = {
    breadcrumbs: [{ title: 'Mes logements', href: dashboard() }],
};
