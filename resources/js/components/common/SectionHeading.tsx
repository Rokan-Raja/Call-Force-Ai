interface SectionHeadingProps {
    title: string;
    description?: string;
}

export function SectionHeading({ title, description }: SectionHeadingProps) {
    return (
        <div className="mb-4">
            <h2 className="text-lg font-semibold text-white">{title}</h2>
            {description && <p className="mt-1 text-sm text-slate-400">{description}</p>}
        </div>
    );
}
