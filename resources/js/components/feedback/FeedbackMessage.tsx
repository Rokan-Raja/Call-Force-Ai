import type { ReactNode } from 'react';

type FeedbackTone = 'error' | 'info' | 'success' | 'warning';

interface FeedbackMessageProps {
    children: ReactNode;
    tone: FeedbackTone;
}

const toneClasses: Record<FeedbackTone, string> = {
    error: 'border-red-500/30 bg-red-500/10 text-red-200',
    info: 'border-blue-500/30 bg-blue-500/10 text-blue-200',
    success: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200',
    warning: 'border-amber-500/30 bg-amber-500/10 text-amber-200',
};

export function FeedbackMessage({ children, tone }: FeedbackMessageProps) {
    return (
        <div className={`rounded-xl border p-4 text-sm ${toneClasses[tone]}`} role={tone === 'error' ? 'alert' : 'status'}>
            {children}
        </div>
    );
}
