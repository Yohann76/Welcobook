import { Render } from '@puckeditor/core';
import { createRoot } from 'react-dom/client';
import {
    makeGuideConfig,
    toEditorData,
    type GuideLayout,
    type GuideSection,
} from '@/components/guide/layout';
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
            <Render
                config={makeGuideConfig(
                    guide.property,
                    guide.sections,
                    (id) => guide.images[id],
                )}
                data={toEditorData(guide.layout)}
            />
        </main>,
    );
}
