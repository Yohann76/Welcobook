import { createRoot } from 'react-dom/client';
import type { GuideLayout, GuideSection } from '@/components/guide/layout';
import GuideView from '@/components/guide/view';
import type { Property } from '@/types/property';

type VisitorGuide = {
    property: Pick<Property, 'name' | 'city'>;
    layout: GuideLayout;
    sections: GuideSection[];
    images: Partial<Record<number, string>>;
};

const element = document.getElementById('visitor-guide');
const data = document.getElementById('visitor-guide-data')?.textContent;

if (element && data) {
    const guide = JSON.parse(data) as VisitorGuide;

    createRoot(element).render(
        <main className="guide-visitor">
            <GuideView
                property={guide.property}
                layout={guide.layout}
                sections={guide.sections}
                imageUrl={(id) => guide.images[id]}
            />
        </main>,
    );
}
