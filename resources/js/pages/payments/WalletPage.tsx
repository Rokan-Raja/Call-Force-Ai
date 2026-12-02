import { Head } from '@inertiajs/react';
import { ArrowDownLeft, LoaderCircle, Wallet as WalletIcon } from 'lucide-react';
import { useEffect, useState } from 'react';

import { SectionHeading } from '@/components/common/SectionHeading';
import { FeedbackMessage } from '@/components/feedback/FeedbackMessage';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout';
import { apiClient } from '@/services/apictrl';
import { endpoints } from '@/services/endpoints';
import { ApiRequestError } from '@/services/response';
import { formatMoney } from '@/utils/format-money';

interface WalletTransaction {
    id: number;
    type: string;
    amount: string;
    balance_after: string;
    description: string | null;
    created_at: string;
}

interface WalletPackage {
    id: number;
    name: string;
    description: string | null;
    price: string;
    credits: string;
}

interface Purchase {
    id: number;
    package: { name: string } | null;
    amount: string;
    credits: string;
    status: string;
    purchased_at: string | null;
    created_at: string;
}

interface WalletPayload {
    organization: { name: string; active: boolean } | null;
    wallet: { balance: string; transactions: WalletTransaction[] } | null;
    packages: WalletPackage[];
    purchases: Purchase[];
    currency: string;
}

export default function WalletPage() {
    const [data, setData] = useState<WalletPayload | null>(null);
    const [loading, setLoading] = useState(true);
    const [loadError, setLoadError] = useState<string | null>(null);
    const [processingPackage, setProcessingPackage] = useState<number | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [checkoutState] = useState<'success' | 'cancelled' | null>(() => {
        const value = new URLSearchParams(window.location.search).get('checkout');
        return value === 'success' || value === 'cancelled' ? value : null;
    });

    useEffect(() => {
        let active = true;

        apiClient
            .get<WalletPayload>(endpoints.wallet.show)
            .then((response) => {
                if (active) {
                    setData(response.data);
                }
            })
            .catch((requestError: unknown) => {
                if (active) {
                    setLoadError(
                        requestError instanceof ApiRequestError ? requestError.message : 'Unable to load your wallet.',
                    );
                }
            })
            .finally(() => {
                if (active) {
                    setLoading(false);
                }
            });

        return () => {
            active = false;
        };
    }, []);

    async function purchasePackage(packageId: number) {
        setProcessingPackage(packageId);
        setError(null);

        try {
            const response = await apiClient.post<{ id: string; url: string }>(endpoints.payments.checkout, {
                package_id: packageId,
            });
            window.location.assign(response.data.url);
        } catch (requestError: unknown) {
            setError(requestError instanceof ApiRequestError ? requestError.message : 'Unable to start checkout. Please try again.');
            setProcessingPackage(null);
        }
    }

    const organization = data?.organization ?? null;
    const wallet = data?.wallet ?? null;
    const packages = data?.packages ?? [];
    const purchases = data?.purchases ?? [];
    const currency = data?.currency ?? 'USD';

    return (
        <AppLayout>
            <Head title="Wallet" />
            <div className="space-y-8">
                {checkoutState === 'success' && (
                    <FeedbackMessage tone="info">Payment submitted. Your wallet will update after Stripe confirms the payment.</FeedbackMessage>
                )}
                {checkoutState === 'cancelled' && (
                    <FeedbackMessage tone="warning">Checkout was cancelled. No wallet credit was added.</FeedbackMessage>
                )}
                {error && <FeedbackMessage tone="error">{error}</FeedbackMessage>}
                {loadError && <FeedbackMessage tone="error">{loadError}</FeedbackMessage>}

                {loading ? (
                    <div className="flex items-center gap-3 rounded-2xl border border-slate-800 bg-slate-900/60 p-6 text-sm text-slate-400">
                        <LoaderCircle className="size-4 animate-spin" />
                        Loading wallet…
                    </div>
                ) : !organization ? (
                    <section className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 text-sm text-slate-300">
                        Your client account has no organization assigned yet. Please contact support to get access to a wallet.
                    </section>
                ) : (
                    <>
                        <section className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 sm:p-8">
                            <div className="flex items-center gap-4">
                                <span className="flex size-12 items-center justify-center rounded-xl bg-blue-500/10 text-blue-400">
                                    <WalletIcon className="size-6" />
                                </span>
                                <div>
                                    <p className="text-sm text-slate-400">{organization.name}</p>
                                    <p className="mt-1 text-3xl font-semibold text-white">{formatMoney(wallet?.balance ?? '0.00', currency)}</p>
                                    <p className="mt-1 text-sm text-slate-400">Available wallet balance</p>
                                </div>
                            </div>
                            {!organization.active && (
                                <p className="mt-5 text-sm text-amber-300">
                                    This organization is inactive. Wallet funding is temporarily unavailable.
                                </p>
                            )}
                        </section>

                        <section>
                            <SectionHeading
                                title="Available credit packages"
                                description="Choose a package to securely pay through Stripe Checkout."
                            />
                            {packages.length === 0 ? (
                                <div className="rounded-xl border border-slate-800 bg-slate-900/60 p-5 text-sm text-slate-400">
                                    No credit packages are currently available.
                                </div>
                            ) : (
                                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                    {packages.map((creditPackage) => (
                                        <article key={creditPackage.id} className="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                                            <h3 className="font-semibold text-white">{creditPackage.name}</h3>
                                            <p className="mt-2 min-h-10 text-sm text-slate-400">
                                                {creditPackage.description || 'Add credits to your Call Force AI wallet.'}
                                            </p>
                                            <p className="mt-5 text-2xl font-semibold text-white">{formatMoney(creditPackage.price, currency)}</p>
                                            <p className="mt-1 text-sm text-blue-300">{formatMoney(creditPackage.credits, currency)} in credits</p>
                                            <Button
                                                className="mt-5 w-full"
                                                disabled={!organization.active || processingPackage !== null}
                                                onClick={() => purchasePackage(creditPackage.id)}
                                            >
                                                {processingPackage === creditPackage.id && <LoaderCircle className="size-4 animate-spin" />}
                                                Continue to checkout
                                            </Button>
                                        </article>
                                    ))}
                                </div>
                            )}
                        </section>

                        <section className="grid gap-6 lg:grid-cols-2">
                            <div className="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                                <SectionHeading title="Wallet transactions" />
                                {wallet?.transactions.length ? (
                                    <div className="mt-4 divide-y divide-slate-800">
                                        {wallet.transactions.map((transaction) => (
                                            <div key={transaction.id} className="flex items-start gap-3 py-3">
                                                <ArrowDownLeft className="mt-1 size-4 shrink-0 text-emerald-400" />
                                                <div className="min-w-0 flex-1">
                                                    <p className="text-sm text-white">{transaction.description || transaction.type}</p>
                                                    <p className="mt-1 text-xs text-slate-500">{new Date(transaction.created_at).toLocaleString()}</p>
                                                </div>
                                                <span className="text-sm font-medium text-emerald-300">
                                                    +{formatMoney(transaction.amount, currency)}
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="mt-4 text-sm text-slate-400">No wallet transactions yet.</p>
                                )}
                            </div>

                            <div className="rounded-2xl border border-slate-800 bg-slate-900/60 p-5">
                                <SectionHeading title="Package purchases" />
                                {purchases.length ? (
                                    <div className="mt-4 divide-y divide-slate-800">
                                        {purchases.map((purchase) => (
                                            <div key={purchase.id} className="flex items-start justify-between gap-4 py-3">
                                                <div>
                                                    <p className="text-sm text-white">{purchase.package?.name || 'Credit package'}</p>
                                                    <p className="mt-1 text-xs text-slate-500 capitalize">
                                                        {purchase.status} · {new Date(purchase.created_at).toLocaleString()}
                                                    </p>
                                                </div>
                                                <div className="text-right">
                                                    <p className="text-sm text-white">{formatMoney(purchase.amount, currency)}</p>
                                                    <p className="mt-1 text-xs text-slate-400">{formatMoney(purchase.credits, currency)} credits</p>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="mt-4 text-sm text-slate-400">No package purchases yet.</p>
                                )}
                            </div>
                        </section>
                    </>
                )}
            </div>
        </AppLayout>
    );
}