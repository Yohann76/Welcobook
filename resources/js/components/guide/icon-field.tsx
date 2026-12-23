import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { ChevronDown } from 'lucide-react';
import { useState } from 'react';
import { guideIcons, type GuideIconName } from './icons';

type Props = {
    value: GuideIconName | null | undefined;
    onChange: (value: GuideIconName | null) => void;
    /** What choosing no icon means for this block. */
    emptyLabel: string;
    /** For places where the selector itself is opened by a button. */
    startsOpen?: boolean;
};

const buttonClass =
    'rounded-md border aria-pressed:border-emerald-700 aria-pressed:bg-emerald-50 aria-pressed:ring-1 aria-pressed:ring-emerald-700';

/** A compact selector: the grid of icons only shows while choosing. */
export default function GuideIconField({
    value,
    onChange,
    emptyLabel,
    startsOpen = false,
}: Props) {
    const [isOpen, setIsOpen] = useState(startsOpen);

    function choose(name: GuideIconName | null) {
        onChange(name);
        setIsOpen(false);
    }

    return (
        <fieldset className="space-y-2" data-edit-target="icon">
            <legend className="mb-2 text-sm font-semibold">Icône</legend>
            <button
                type="button"
                onClick={() => setIsOpen((open) => !open)}
                aria-expanded={isOpen}
                className="flex w-full items-center gap-2 rounded-md border px-3 py-2 text-sm"
            >
                {value && <FontAwesomeIcon icon={guideIcons[value].icon} />}
                <span className="flex-1 text-left">
                    {value ? guideIcons[value].label : emptyLabel}
                </span>
                <ChevronDown
                    aria-hidden="true"
                    className={`size-4 ${isOpen ? 'rotate-180' : ''}`}
                />
            </button>
            {isOpen && (
                <div className="space-y-1 rounded-md border p-1.5">
                    <button
                        type="button"
                        onClick={() => choose(null)}
                        aria-pressed={!value}
                        className={`${buttonClass} w-full px-2 py-1.5 text-sm`}
                    >
                        {emptyLabel}
                    </button>
                    <div className="grid max-h-48 grid-cols-6 gap-1 overflow-y-auto p-0.5">
                        {(Object.keys(guideIcons) as GuideIconName[]).map(
                            (name) => (
                                <button
                                    key={name}
                                    type="button"
                                    onClick={() => choose(name)}
                                    aria-label={guideIcons[name].label}
                                    title={guideIcons[name].label}
                                    aria-pressed={name === value}
                                    className={`${buttonClass} grid aspect-square place-items-center`}
                                >
                                    <FontAwesomeIcon
                                        icon={guideIcons[name].icon}
                                    />
                                </button>
                            ),
                        )}
                    </div>
                </div>
            )}
        </fieldset>
    );
}
