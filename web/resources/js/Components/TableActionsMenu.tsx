import { Link } from '@inertiajs/react';
import { ReactNode, useEffect, useLayoutEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

export type TableAction = {
    label: string;
    icon: ReactNode;
    href?: string;
    onClick?: () => void;
    tone?: 'default' | 'danger';
};

function DotsIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" aria-hidden="true" fill="currentColor">
            <circle cx="12" cy="5" r="1.7" />
            <circle cx="12" cy="12" r="1.7" />
            <circle cx="12" cy="19" r="1.7" />
        </svg>
    );
}

export function ViewIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.8">
            <path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" />
            <circle cx="12" cy="12" r="2.5" />
        </svg>
    );
}

export function MatchesIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.8">
            <path d="M8 7h11M8 12h11M8 17h11" strokeLinecap="round" />
            <path d="M4.5 7h.01M4.5 12h.01M4.5 17h.01" strokeLinecap="round" />
        </svg>
    );
}

export function EditIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.8">
            <path d="M4 20h4l10.5-10.5a2.1 2.1 0 0 0-3-3L5 17v3Z" strokeLinejoin="round" />
            <path d="m13.5 6.5 3 3" />
        </svg>
    );
}

export function ArchiveIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.8">
            <path d="M4 7.5h16v12H4v-12Z" />
            <path d="M3 4.5h18v3H3v-3Z" />
            <path d="M10 12h4" strokeLinecap="round" />
        </svg>
    );
}

export function CancelIcon() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.8">
            <circle cx="12" cy="12" r="8" />
            <path d="m9 9 6 6M15 9l-6 6" strokeLinecap="round" />
        </svg>
    );
}

export default function TableActionsMenu({
    label,
    actions,
}: {
    label: string;
    actions: TableAction[];
}) {
    const buttonRef = useRef<HTMLButtonElement>(null);
    const menuRef = useRef<HTMLDivElement>(null);
    const [open, setOpen] = useState(false);
    const [position, setPosition] = useState({ top: 0, left: 0 });

    const updatePosition = () => {
        const button = buttonRef.current;
        const menu = menuRef.current;

        if (!button) {
            return;
        }

        const rect = button.getBoundingClientRect();
        const menuWidth = menu?.offsetWidth ?? 208;
        const menuHeight = menu?.offsetHeight ?? actions.length * 40 + 8;
        const left = Math.min(
            Math.max(8, rect.right - menuWidth),
            window.innerWidth - menuWidth - 8,
        );
        const opensUp = rect.bottom + 8 + menuHeight > window.innerHeight && rect.top > menuHeight + 8;
        const top = opensUp ? rect.top - menuHeight - 8 : rect.bottom + 8;

        setPosition({ top, left });
    };

    useLayoutEffect(() => {
        if (open) {
            updatePosition();
        }
    }, [open, actions.length]);

    useEffect(() => {
        if (!open) {
            return;
        }

        const close = () => setOpen(false);
        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                close();
            }
        };
        const onPointerDown = (event: MouseEvent) => {
            const target = event.target as Node;

            if (buttonRef.current?.contains(target) || menuRef.current?.contains(target)) {
                return;
            }

            close();
        };

        window.addEventListener('resize', close);
        window.addEventListener('scroll', close, true);
        document.addEventListener('keydown', onKeyDown);
        document.addEventListener('mousedown', onPointerDown);

        return () => {
            window.removeEventListener('resize', close);
            window.removeEventListener('scroll', close, true);
            document.removeEventListener('keydown', onKeyDown);
            document.removeEventListener('mousedown', onPointerDown);
        };
    }, [open]);

    return (
        <>
            <button
                ref={buttonRef}
                type="button"
                aria-label={label}
                aria-haspopup="menu"
                aria-expanded={open}
                onClick={() => setOpen((current) => !current)}
                className="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#E6DCC8] bg-white text-[#493F35] transition hover:bg-[#FAF7F0]"
            >
                <DotsIcon />
            </button>
            {open &&
                createPortal(
                    <div
                        ref={menuRef}
                        role="menu"
                        style={{ top: position.top, left: position.left }}
                        className="fixed z-50 min-w-52 rounded-xl border border-[#E6DCC8] bg-white py-1 shadow-lg"
                    >
                        {actions.map((action) => {
                            const className = `flex w-full items-center gap-2.5 px-3 py-2 text-left text-sm font-medium transition hover:bg-[#FAF7F0] ${
                                action.tone === 'danger' ? 'text-[#875C49]' : 'text-[#355B3E]'
                            }`;

                            if (action.href) {
                                return (
                                    <Link
                                        key={action.label}
                                        href={action.href}
                                        role="menuitem"
                                        className={className}
                                        onClick={() => setOpen(false)}
                                    >
                                        {action.icon}
                                        {action.label}
                                    </Link>
                                );
                            }

                            return (
                                <button
                                    key={action.label}
                                    type="button"
                                    role="menuitem"
                                    className={className}
                                    onClick={() => {
                                        setOpen(false);
                                        action.onClick?.();
                                    }}
                                >
                                    {action.icon}
                                    {action.label}
                                </button>
                            );
                        })}
                    </div>,
                    document.body,
                )}
        </>
    );
}
