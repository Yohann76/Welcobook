import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, House } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { destroy, store, update } from '@/routes/properties';
import type { Property } from '@/types/property';

export default function PropertyForm({
    property,
}: {
    property: Property | null;
}) {
    const title = property ? 'Modifier le logement' : 'Ajouter un logement';
    const action = property ? update.form(property.id) : store.form();

    return (
        <main className="mx-auto w-full max-w-2xl px-5 pt-8 pb-12 sm:px-8 sm:pt-12">
            <Head title={title} />
            <Link
                href={dashboard()}
                className="mb-6 inline-flex items-center gap-2 rounded-sm text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <ArrowLeft aria-hidden="true" className="size-4" />
                Mes logements
            </Link>

            <div className="overflow-hidden rounded-3xl border bg-card text-card-foreground shadow-sm">
                <header className="flex items-center gap-4 border-b bg-emerald-50 p-5 sm:p-7 dark:bg-emerald-950/40">
                    <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-900 dark:bg-emerald-900 dark:text-emerald-100">
                        <House aria-hidden="true" className="size-5" />
                    </span>
                    <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                        {title}
                    </h1>
                </header>

                <Form {...action} className="space-y-6 p-5 sm:p-7">
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Nom du logement</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={property?.name}
                                    placeholder="Ex. La Maison des dunes"
                                    required
                                    aria-invalid={Boolean(errors.name)}
                                    aria-describedby={
                                        errors.name ? 'name-error' : undefined
                                    }
                                />
                                <InputError
                                    id="name-error"
                                    message={errors.name}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="city">
                                    Ville
                                    <span className="font-normal text-muted-foreground">
                                        Facultatif
                                    </span>
                                </Label>
                                <Input
                                    id="city"
                                    name="city"
                                    defaultValue={property?.city ?? ''}
                                    placeholder="Ex. Étretat"
                                    aria-invalid={Boolean(errors.city)}
                                    aria-describedby={
                                        errors.city ? 'city-error' : undefined
                                    }
                                />
                                <InputError
                                    id="city-error"
                                    message={errors.city}
                                />
                            </div>
                            <div className="flex flex-wrap gap-3">
                                <Button type="submit" disabled={processing}>
                                    {property
                                        ? 'Enregistrer'
                                        : 'Ajouter le logement'}
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={dashboard()}>Annuler</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            {property && <DeleteProperty property={property} />}
        </main>
    );
}

function DeleteProperty({ property }: { property: Property }) {
    return (
        <div className="mt-5">
            <Dialog>
                <DialogTrigger asChild>
                    <Button variant="outline">Supprimer le logement</Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogTitle>Supprimer ce logement ?</DialogTitle>
                    <DialogDescription className="wrap-anywhere">
                        Le logement « {property.name} » et les données de son
                        livret seront définitivement supprimés.
                    </DialogDescription>
                    <Form {...destroy.form(property.id)}>
                        {({ processing }) => (
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Annuler
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    disabled={processing}
                                >
                                    Supprimer
                                </Button>
                            </DialogFooter>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

PropertyForm.layout = {
    breadcrumbs: [{ title: 'Mes logements', href: dashboard() }],
};
