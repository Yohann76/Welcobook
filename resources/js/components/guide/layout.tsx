import type { Config, Data } from '@puckeditor/core';
import {
    ArrowUpRight,
    BookOpen,
    Coffee,
    House,
    KeyRound,
    MapPin,
    MessageCircle,
    Shield,
    Wifi,
} from 'lucide-react';
import type { ReactElement } from 'react';
import type { Property } from '@/types/property';
import './layout.css';

const sectionBlocks = {
    welcome: { title: 'Bienvenue', icon: MessageCircle },
    arrival: { title: 'Arrivée et départ', icon: KeyRound },
    wifi: { title: 'Wi-Fi', icon: Wifi },
    amenities: { title: 'Équipements', icon: House },
    rules: { title: 'Règlement intérieur', icon: Shield },
    contacts: { title: 'Contacts et urgences', icon: MessageCircle },
    recommendations: { title: 'Bonnes adresses', icon: Coffee },
};

type SectionType = keyof typeof sectionBlocks;

export type GuideSection = {
    id: SectionType;
    title: string;
    answers: { label: string; value: string }[];
    equipment?: { name: string; manual: string }[];
};

type GuideBlocks = Record<SectionType, object> & {
    heading: { text?: string | null };
    text: { text?: string | null };
    image: { image?: number | null; alt?: string | null };
    link: { text?: string | null; url?: string | null };
};

type GuideTheme = {
    palette: 'sage' | 'ocean' | 'clay';
    font: 'sans' | 'serif';
};

export type GuideData = Data<GuideBlocks, GuideTheme>;
export type GuideLayout = {
    blocks: GuideData['content'];
    theme: GuideTheme;
};

export type GuideProps = {
    property: Property;
    sections: GuideSection[];
    layout: GuideLayout;
    hasPublished: boolean;
};

type ImageField = (
    value: number | null | undefined,
    onChange: (value: number | null) => void,
) => ReactElement;

export function toEditorData(layout: GuideLayout): GuideData {
    return { content: layout.blocks, root: { props: layout.theme } };
}

export function makeGuideConfig(
    property: Pick<Property, 'name' | 'city'>,
    sections: GuideSection[],
    imageUrl: (id: number) => string | undefined,
    imageField?: ImageField,
): Config<GuideBlocks, GuideTheme> {
    const section = (type: SectionType) => ({
        label: sectionBlocks[type].title,
        render: ({ puck }: { puck: { isEditing?: boolean } }) => {
            const content = sections.find((item) => item.id === type);
            const { icon: Icon, title } = sectionBlocks[type];

            if (!content && !puck.isEditing) {
                return <></>;
            }

            return (
                <section className="guide-card">
                    <div className="guide-card-heading">
                        <span className="guide-icon">
                            <Icon aria-hidden="true" size={20} />
                        </span>
                        <h2>{title}</h2>
                    </div>
                    {content ? (
                        <>
                            {content.answers.length > 0 && (
                                <dl className="guide-answers">
                                    {content.answers.map(({ label, value }) => (
                                        <div key={label}>
                                            <dt
                                                className={
                                                    label === title
                                                        ? 'sr-only'
                                                        : undefined
                                                }
                                            >
                                                {label}
                                            </dt>
                                            <dd>{value}</dd>
                                        </div>
                                    ))}
                                </dl>
                            )}
                            {content.equipment && (
                                <div className="guide-equipment-list">
                                    {content.equipment.map(
                                        ({ name, manual }, index) =>
                                            manual.trim() ? (
                                                <details
                                                    className="guide-equipment"
                                                    key={`${name}-${index}`}
                                                >
                                                    <summary>{name}</summary>
                                                    <p>{manual}</p>
                                                </details>
                                            ) : (
                                                <p
                                                    className="guide-equipment-name"
                                                    key={`${name}-${index}`}
                                                >
                                                    {name}
                                                </p>
                                            ),
                                    )}
                                </div>
                            )}
                        </>
                    ) : (
                        <p className="guide-placeholder">
                            Cette rubrique se remplit depuis le questionnaire.
                        </p>
                    )}
                </section>
            );
        },
    });

    return {
        categories: {
            sections: {
                title: 'Rubriques du questionnaire',
                components: [
                    'welcome',
                    'arrival',
                    'wifi',
                    'amenities',
                    'rules',
                    'contacts',
                    'recommendations',
                ],
            },
            free: {
                title: 'Blocs libres',
                components: ['heading', 'text', 'image', 'link'],
            },
        },
        root: {
            label: 'Thème du livret',
            fields: {
                palette: {
                    label: 'Ambiance visuelle',
                    type: 'select',
                    options: [
                        { label: 'Maison en Provence', value: 'sage' },
                        { label: 'Chalet à la montagne', value: 'mountain' },
                        { label: 'Paysage enneigé', value: 'snow' },
                        { label: 'Campagne', value: 'countryside' },
                        { label: 'Ferme', value: 'farm' },
                        { label: 'Ville', value: 'city' },
                        { label: 'Lac', value: 'lake' },
                        { label: 'Bord de mer', value: 'sea' },
                    ],
                },
                font: {
                    label: 'Police',
                    type: 'select',
                    options: [
                        { label: 'Contemporaine', value: 'sans' },
                        { label: 'Classique', value: 'serif' },
                    ],
                },
            },
            render: ({ palette, font, children }) => (
                <div
                    className="guide-page"
                    data-palette={palette ?? 'sage'}
                    data-font={font ?? 'sans'}
                >
                    <div className="guide-content">
                        <header className="guide-hero">
                            <p className="guide-kicker">
                                <BookOpen aria-hidden="true" size={17} />
                                Livret d’accueil
                            </p>
                            <h1>{property.name}</h1>
                            {property.city && (
                                <p className="guide-city">
                                    <MapPin aria-hidden="true" size={16} />
                                    {property.city}
                                </p>
                            )}
                        </header>
                        <div className="guide-blocks">{children}</div>
                    </div>
                </div>
            ),
        },
        components: {
            welcome: section('welcome'),
            arrival: section('arrival'),
            wifi: section('wifi'),
            amenities: section('amenities'),
            rules: section('rules'),
            contacts: section('contacts'),
            recommendations: section('recommendations'),
            heading: {
                label: 'Titre',
                fields: { text: { label: 'Titre', type: 'text' } },
                defaultProps: { text: '' },
                render: ({ text, puck }) =>
                    text || puck.isEditing ? (
                        <h2 className="guide-free-heading">
                            {text || 'Titre de la rubrique'}
                        </h2>
                    ) : (
                        <></>
                    ),
            },
            text: {
                label: 'Texte',
                fields: { text: { label: 'Texte', type: 'textarea' } },
                defaultProps: { text: '' },
                render: ({ text, puck }) =>
                    text || puck.isEditing ? (
                        <p className="guide-card guide-free-text">
                            {text || 'Ajoutez votre texte.'}
                        </p>
                    ) : (
                        <></>
                    ),
            },
            image: {
                label: 'Image',
                fields: {
                    image: {
                        type: 'custom',
                        label: 'Image',
                        render: ({ value, onChange }) =>
                            imageField?.(value, onChange) ?? <></>,
                    },
                    alt: { type: 'text', label: 'Description de l’image' },
                },
                defaultProps: { image: null, alt: '' },
                render: ({ image: imageId, alt, puck }) => {
                    const src = imageId ? imageUrl(imageId) : undefined;

                    if (src) {
                        return (
                            <img
                                className="guide-photo"
                                src={src}
                                alt={alt ?? ''}
                                loading="lazy"
                            />
                        );
                    }

                    return puck.isEditing ? (
                        <p className="guide-card guide-placeholder">
                            Importez une image.
                        </p>
                    ) : (
                        <></>
                    );
                },
            },
            link: {
                label: 'Lien',
                fields: {
                    text: { type: 'text', label: 'Libellé' },
                    url: { type: 'text', label: 'Adresse (https://)' },
                },
                defaultProps: { text: '', url: '' },
                render: ({ text, url, puck }) => {
                    if (text && url && !puck.isEditing) {
                        return (
                            <a
                                className="guide-link"
                                href={url}
                                rel="noreferrer"
                            >
                                {text}
                                <ArrowUpRight aria-hidden="true" size={18} />
                            </a>
                        );
                    }

                    return puck.isEditing ? (
                        <p className="guide-link">
                            {text || 'Ajoutez un lien.'}
                        </p>
                    ) : (
                        <></>
                    );
                },
            },
        },
    };
}
