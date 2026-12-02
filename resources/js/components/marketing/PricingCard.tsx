import { Check } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { formatMoney } from '@/utils/format-money';

export interface PricingPackage {
    id: number;
    name: string;
    description: string | null;
    price: string;
    credits: string;
}

interface PricingCardProps {
    creditPackage: PricingPackage;
    currency: string;
    featured?: boolean;
    ctaLabel?: string;
    onSelect?: (id: number) => void;
    disabled?: boolean;
}

export function PricingCard({ creditPackage, currency, featured = false, ctaLabel = 'Get started' }: PricingCardProps) {
    return (
        <article
            className={`relative flex flex-col rounded-2xl border p-6 ${
                featured ? 'border-blue-500/60 bg-blue-500/5' : 'border-slate-800 bg-slate-900/60'
            }`}
        >
            {featured && (
                <span className="absolute -top-3 left-6 rounded-full bg-blue-500 px-3 py-1 text-xs font-medium text-white">
                    Most popular
                </span>
            )}
            <h3 className="font-semibold text-white">{creditPackage.name}</h3>
            <p className="mt-2 min-h-10 text-sm text-slate-400">
                {creditPackage.description || 'Add credits to your Call Force AI wallet.'}
            </p>
            <p className="mt-5 text-3xl font-semibold text-white">{formatMoney(creditPackage.price, currency)}</p>
            <p className="mt-1 text-sm text-blue-300">{formatMoney(creditPackage.credits, currency)} in credits</p>
            <ul className="mt-5 space-y-2 text-sm text-slate-300">
                <li className="flex items-center gap-2">
                    <Check className="size-4 text-emerald-400" />
                    AI voice agents
                </li>
                <li className="flex items-center gap-2">
                    <Check className="size-4 text-emerald-400" />
                    Outbound campaigns
                </li>
                <li className="flex items-center gap-2">
                    <Check className="size-4 text-emerald-400" />
                    Wallet &amp; finance tracking
                </li>
            </ul>
            <Button asChild className="mt-6 w-full" variant={featured ? 'default' : 'outline'}>
                <a href="#pricing">{ctaLabel}</a>
            </Button>
        </article>
    );
}