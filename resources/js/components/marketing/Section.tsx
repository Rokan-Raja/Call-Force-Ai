import type { ReactNode } from 'react';

interface SectionProps {
    eyebrow?: string;
    title: string;
    description?: string;
    align?: 'left' | 'center';
    children?: ReactNode;
}

export function Section({ eyebrow, title, description, align = 'left', children }: SectionProps) {
    const alignment = align === 'center' ? 'mx-auto max-w-2xl text-center' : '';

    return (
        <section className="mx-auto w-full max-w-6xl px-5 py-16 sm:px-8 sm:py-20">
            <div className={alignment}>
                {eyebrow && <p className="text-sm font-medium text-blue-400">{eyebrow}</p>}
                <h2 className="mt-2 text-2xl font-semibold tracking-tight text-white sm:text-3xl">{title}</h2>
                {description && <p className="mt-3 text-base leading-7 text-slate-400">{description}</p>}
            </div>
            {children && <div className="mt-12">{children}</div>}
        </section>
    );
}