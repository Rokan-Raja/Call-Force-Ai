import { Head, Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';

import { PricingCard, type PricingPackage } from '@/components/marketing/PricingCard';
import { Section } from '@/components/marketing/Section';
import { Button } from '@/components/ui/button';
import { clientRoutes } from '@/constants/client-routes';
import PublicLayout from '@/layouts/PublicLayout';

interface PricingPageProps {
    packages: PricingPackage[];
    currency: string;
}

export default function PricingPage({ packages, currency }: PricingPageProps) {
    return (
        <PublicLayout active="pricing">
            <Head title="Pricing" />

            <Section
                eyebrow="Pricing"
                title="Credit packages that scale with you"
                description="Every package adds credits to your organization wallet. Pay once through Stripe Checkout and start calling."
                align="center"
            >
                {packages.length === 0 ? (
                    <div className="rounded-2xl border border-slate-800 bg-slate-900/60 p-10 text-center text-slate-400">
                        No packages are available right now. Please check back soon.
                    </div>
                ) : (
                    <div className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        {packages.map((creditPackage, index) => (
                            <PricingCard
                                key={creditPackage.id}
                                creditPackage={creditPackage}
                                currency={currency}
                                featured={index === Math.min(1, packages.length - 1)}
                                ctaLabel="Get started"
                            />
                        ))}
                    </div>
                )}
            </Section>

            <section className="mx-auto w-full max-w-6xl px-5 pb-20 sm:px-8">
                <div className="rounded-3xl border border-slate-800 bg-slate-900/60 px-6 py-12 text-center sm:px-12">
                    <h2 className="text-2xl font-semibold text-white">Not sure which package fits?</h2>
                    <p className="mx-auto mt-3 max-w-xl text-slate-400">
                        Create an account first, finish onboarding, then pick the credits you need.
                    </p>
                    <div className="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                        <Button asChild size="lg">
                            <Link href={clientRoutes.signup}>
                                Create free account
                                <ArrowRight />
                            </Link>
                        </Button>
                        <Button asChild size="lg" variant="outline">
                            <Link href={clientRoutes.login}>Log in</Link>
                        </Button>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
