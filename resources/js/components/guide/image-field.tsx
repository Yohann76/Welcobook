import { FieldLabel } from '@puckeditor/core';
import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { image, uploadImage } from '@/routes/properties/guide';

type Props = {
    property: number;
    value: number | null | undefined;
    onChange: (value: number | null) => void;
    images: number[];
    onUpload: (id: number) => void;
};

export default function GuideImageField({
    property,
    value,
    onChange,
    images,
    onUpload,
}: Props) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    async function upload(file: File) {
        setBusy(true);
        setError('');

        try {
            const body = new FormData();
            body.set('image', file);

            const csrfCookie = 'XSRF-TOKEN=';
            const token = document.cookie
                .split('; ')
                .find((cookie) => cookie.startsWith(csrfCookie))
                ?.slice(csrfCookie.length);

            const response = await fetch(uploadImage.url(property), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': decodeURIComponent(token ?? ''),
                },
                body,
            });

            if (response.status === 413) {
                setError('L’image doit peser au maximum 5 Mo.');
                return;
            }

            const result = (await response.json()) as {
                id?: number;
                errors?: { image?: string[] };
            };

            if (!response.ok || typeof result.id !== 'number') {
                setError(
                    result.errors?.image?.[0] ??
                        'Impossible d’importer cette image.',
                );
                return;
            }

            onUpload(result.id);
            onChange(result.id);
        } catch {
            setError('Impossible d’importer cette image. Réessayez.');
        } finally {
            setBusy(false);
        }
    }

    return (
        <div className="space-y-2" data-edit-target="image">
            <FieldLabel label="Importer une image">
                <Input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    disabled={busy}
                    onChange={(event) => {
                        const file = event.currentTarget.files?.[0];
                        event.currentTarget.value = '';
                        if (file) void upload(file);
                    }}
                />
            </FieldLabel>
            {value && (
                <button
                    type="button"
                    onClick={() => onChange(null)}
                    className="text-sm underline"
                >
                    Retirer l’image
                </button>
            )}
            {busy && (
                <p role="status" className="text-sm">
                    Import en cours…
                </p>
            )}
            {error && (
                <p role="alert" className="text-sm text-red-700">
                    {error}
                </p>
            )}
            {images.length > 0 && (
                <div
                    className="grid grid-cols-3 gap-1.5"
                    aria-label="Images du livret"
                >
                    {images.map((id) => (
                        <button
                            key={id}
                            type="button"
                            onClick={() => onChange(id)}
                            aria-label={`Choisir l’image ${id}`}
                            aria-pressed={id === value}
                            className="overflow-hidden rounded-md border p-0.5 aria-pressed:border-emerald-700 aria-pressed:ring-1 aria-pressed:ring-emerald-700"
                        >
                            <img
                                src={image.url({ property, image: id })}
                                alt=""
                                className="aspect-square w-full rounded-sm object-cover"
                                loading="lazy"
                            />
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
