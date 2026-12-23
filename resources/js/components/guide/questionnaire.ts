import type { GuideIconName } from './icons';

/**
 * Questionnaire sections as shown in the guide. `questions` lists the answers the host
 * may rewrite: codes and passwords are never editable here. Mirrors GuideQuestionnaire in PHP.
 */
export const sectionBlocks = {
    welcome: {
        title: 'Bienvenue',
        icon: 'comment',
        questions: { welcome_message: 'Mot de bienvenue' },
    },
    arrival: {
        title: 'Arrivée et départ',
        icon: 'key',
        questions: { arrival_instructions: 'Consignes' },
    },
    wifi: { title: 'Wi-Fi', icon: 'wifi', questions: { wifi_name: 'Réseau' } },
    amenities: { title: 'Équipements', icon: 'house', questions: {} },
    rules: {
        title: 'Règlement intérieur',
        icon: 'shield',
        questions: { house_rules: 'Règles du logement' },
    },
    contacts: {
        title: 'Contacts et urgences',
        icon: 'phone',
        questions: { contacts: 'Numéros utiles' },
    },
    recommendations: {
        title: 'Bonnes adresses',
        icon: 'coffee',
        questions: { recommendations: 'Recommandations' },
    },
} satisfies Record<
    string,
    { title: string; icon: GuideIconName; questions: Record<string, string> }
>;

export type SectionType = keyof typeof sectionBlocks;

export type Equipment = { name: string; manual: string };

export type GuideSection = {
    id: SectionType;
    title: string;
    answers: { key: string; label: string; value: string }[];
    equipment?: Equipment[];
};

/** What the host rewrote on a section block. Anything empty comes from the questionnaire. */
export type SectionOverrides = {
    icon?: GuideIconName | null;
    title?: string | null;
    answers?: Record<string, string | null> | null;
    equipment?: Equipment[] | null;
    note?: string | null;
    image?: number | null;
    alt?: string | null;
};
