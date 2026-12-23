import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import type { Config, CustomField, Data, Fields } from '@puckeditor/core';
import { ArrowUpRight, BookOpen, MapPin } from 'lucide-react';
import type { ReactElement, ReactNode } from 'react';
import type { Property } from '@/types/property';
import GuideIconField from './icon-field';
import { guideIcons, type GuideIconName } from './icons';
import { pageIcon, pageTitle, type GuidePageInfo } from './pages';
import {
    sectionBlocks,
    type GuideSection,
    type SectionOverrides,
    type SectionType,
} from './questionnaire';
import { AnswersField, EquipmentField } from './section-fields';
import './layout.css';

export type { GuideSection };

type IconProps = { icon?: GuideIconName | null };

type GuideBlocks = Record<SectionType, SectionOverrides> & {
    section: IconProps & {
        title?: string | null;
        text?: string | null;
        image?: number | null;
        alt?: string | null;
    };
    heading: IconProps & { text?: string | null };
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

function iconField(
    emptyLabel: string,
): CustomField<GuideIconName | null | undefined> {
    return {
        type: 'custom',
        label: 'Icône',
        render: ({ value, onChange }) => (
            <GuideIconField
                value={value}
                onChange={onChange}
                emptyLabel={emptyLabel}
            />
        ),
    };
}

/** The badge shown on the left of a title. */
function TitleIcon({ name }: { name: GuideIconName }) {
    return (
        <span className="guide-icon" data-edit-field="icon">
            <FontAwesomeIcon icon={guideIcons[name].icon} aria-hidden="true" />
        </span>
    );
}

export function makeGuideConfig(
    property: Pick<Property, 'name' | 'city'>,
    sections: GuideSection[],
    imageUrl: (id: number) => string | undefined,
    imageField?: ImageField,
    /** Set for a multi-page guide. The editor passes `onSelect` to switch pages itself. */
    navigation?: {
        pages: GuidePageInfo[];
        currentId: string;
        onSelect?: (id: string) => void;
    },
    /** Editor tools shown under the last block; readers never get any. */
    footer?: ReactNode,
): Config<GuideBlocks, GuideTheme> {
    const currentIndex =
        navigation?.pages.findIndex(
            (page) => page.id === navigation.currentId,
        ) ?? -1;
    const currentPage = navigation?.pages[currentIndex];

    const pickImage: CustomField<number | null | undefined> = {
        type: 'custom',
        label: 'Image',
        render: ({ value, onChange }) => imageField?.(value, onChange) ?? <></>,
    };

    const picture = (
        imageId: number | null | undefined,
        alt: string | null | undefined,
    ) => {
        const src = imageId ? imageUrl(imageId) : undefined;

        return src ? (
            <img
                className="guide-photo"
                data-edit-field="image"
                src={src}
                alt={alt ?? ''}
                loading="lazy"
            />
        ) : null;
    };

    const rubric = (type: SectionType) => {
        const definition = sectionBlocks[type];
        const questions: Record<string, string> = definition.questions;
        const content = sections.find((item) => item.id === type);
        const currentAnswers = Object.fromEntries(
            content?.answers.map(({ key, value }) => [key, value]) ?? [],
        );

        const fields: Fields<SectionOverrides> = {
            icon: iconField('Icône par défaut'),
            title: { type: 'text', label: `Titre (${definition.title})` },
            answers: {
                type: 'custom',
                label: 'Textes',
                visible: Object.keys(questions).length > 0,
                render: ({ value, onChange }) => (
                    <AnswersField
                        questions={questions}
                        current={currentAnswers}
                        value={value}
                        onChange={onChange}
                    />
                ),
            },
            equipment: {
                type: 'custom',
                label: 'Équipements',
                visible: type === 'amenities',
                render: ({ value, onChange }) => (
                    <EquipmentField
                        current={content?.equipment ?? []}
                        value={value}
                        onChange={onChange}
                    />
                ),
            },
            note: { type: 'textarea', label: 'Texte complémentaire' },
            image: pickImage,
            alt: { type: 'text', label: 'Description de l’image' },
        };

        return {
            label: definition.title,
            fields,
            render: ({
                icon,
                title,
                answers,
                equipment,
                note,
                image: imageId,
                alt,
                puck,
            }: SectionOverrides & { puck: { isEditing?: boolean } }) => {
                const heading = title || definition.title;
                // Answers that are secret are not editable and always come from the server.
                const shownAnswers = [
                    ...Object.entries(questions).map(([key, label]) => ({
                        key,
                        label,
                        value: answers?.[key] || currentAnswers[key],
                    })),
                    ...(content?.answers.filter(
                        ({ key }) => !(key in questions),
                    ) ?? []),
                ].filter(({ value }) => value);
                const shownEquipment = equipment?.length
                    ? equipment
                    : (content?.equipment ?? []);
                const photo = picture(imageId, alt);
                const isEmpty =
                    !shownAnswers.length &&
                    !shownEquipment.length &&
                    !note &&
                    !photo;

                if (isEmpty && !puck.isEditing) {
                    return <></>;
                }

                return (
                    <section className="guide-card">
                        <div className="guide-card-heading">
                            <TitleIcon name={icon ?? definition.icon} />
                            <h2 data-edit-field="title">{heading}</h2>
                        </div>
                        {photo}
                        {shownAnswers.length > 0 && (
                            <dl className="guide-answers">
                                {shownAnswers.map(({ key, label, value }) => (
                                    <div
                                        key={key}
                                        data-edit-field={`answer-${key}`}
                                    >
                                        <dt
                                            className={
                                                label === heading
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
                        {shownEquipment.length > 0 && (
                            <div
                                className="guide-equipment-list"
                                data-edit-field="equipment"
                            >
                                {shownEquipment.map(({ name, manual }, index) =>
                                    manual?.trim() ? (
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
                        {note && (
                            <p
                                className="guide-section-text"
                                data-edit-field="note"
                            >
                                {note}
                            </p>
                        )}
                        {isEmpty && (
                            <p className="guide-placeholder">
                                Complétez cette rubrique ici ou depuis le
                                questionnaire.
                            </p>
                        )}
                    </section>
                );
            },
        };
    };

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
                components: ['section', 'heading', 'text', 'image', 'link'],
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
                        {navigation && (
                            <nav
                                className="guide-nav"
                                aria-label="Pages du livret"
                            >
                                {navigation.pages.map((page, index) => (
                                    <a
                                        key={page.id}
                                        href={`#${page.id}`}
                                        onClick={(event) => {
                                            if (navigation.onSelect) {
                                                event.preventDefault();
                                                navigation.onSelect(page.id);
                                            }
                                        }}
                                        aria-current={
                                            page.id === navigation.currentId
                                                ? 'page'
                                                : undefined
                                        }
                                    >
                                        <FontAwesomeIcon
                                            icon={
                                                guideIcons[pageIcon(page)].icon
                                            }
                                            aria-hidden="true"
                                        />
                                        {pageTitle(page, index)}
                                    </a>
                                ))}
                            </nav>
                        )}
                        {currentPage?.id ? (
                            <header className="guide-page-header">
                                <TitleIcon name={pageIcon(currentPage)} />
                                <h1 data-edit-field="page-title">
                                    {pageTitle(currentPage, currentIndex)}
                                </h1>
                            </header>
                        ) : (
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
                        )}
                        <div className="guide-blocks">{children}</div>
                        {footer}
                    </div>
                </div>
            ),
        },
        components: {
            welcome: rubric('welcome'),
            arrival: rubric('arrival'),
            wifi: rubric('wifi'),
            amenities: rubric('amenities'),
            rules: rubric('rules'),
            contacts: rubric('contacts'),
            recommendations: rubric('recommendations'),
            section: {
                label: 'Section',
                fields: {
                    icon: iconField('Icône par défaut'),
                    title: { label: 'Titre', type: 'text' },
                    text: { label: 'Contenu', type: 'textarea' },
                    image: pickImage,
                    alt: { type: 'text', label: 'Description de l’image' },
                },
                defaultProps: { icon: null, title: '', text: '' },
                render: ({ icon, title, text, image: imageId, alt, puck }) =>
                    title || text || imageId || puck.isEditing ? (
                        <section className="guide-card">
                            <div className="guide-card-heading">
                                <TitleIcon name={icon ?? 'info'} />
                                <h2 data-edit-field="title">
                                    {title || 'Titre de la section'}
                                </h2>
                            </div>
                            {picture(imageId, alt)}
                            {(text || puck.isEditing) && (
                                <p
                                    className="guide-section-text"
                                    data-edit-field="text"
                                >
                                    {text || 'Ajoutez le contenu.'}
                                </p>
                            )}
                        </section>
                    ) : (
                        <></>
                    ),
            },
            heading: {
                label: 'Titre',
                fields: {
                    icon: iconField('Sans icône'),
                    text: { label: 'Titre', type: 'text' },
                },
                defaultProps: { icon: null, text: '' },
                render: ({ icon, text, puck }) =>
                    text || puck.isEditing ? (
                        <div className="guide-card-heading guide-free-heading">
                            {icon && <TitleIcon name={icon} />}
                            <h2 data-edit-field="text">
                                {text || 'Titre de la rubrique'}
                            </h2>
                        </div>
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
                        <p
                            className="guide-card guide-free-text"
                            data-edit-field="text"
                        >
                            {text || 'Ajoutez votre texte.'}
                        </p>
                    ) : (
                        <></>
                    ),
            },
            image: {
                label: 'Image',
                fields: {
                    image: pickImage,
                    alt: { type: 'text', label: 'Description de l’image' },
                },
                defaultProps: { image: null, alt: '' },
                render: ({ image: imageId, alt, puck }) =>
                    picture(imageId, alt) ??
                    (puck.isEditing ? (
                        <p
                            className="guide-card guide-placeholder"
                            data-edit-field="image"
                        >
                            Importez une image.
                        </p>
                    ) : (
                        <></>
                    )),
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
                        <p className="guide-link" data-edit-field="text">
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
