import { Link, usePage } from '@inertiajs/react';
import { LayoutDashboard, LogOut, Menu, PhoneCall, Radio, Wallet, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';

import { FeedbackMessage } from '@/components/feedback/FeedbackMessage';
import { clientRoutes } from '@/constants/client-routes';
import { logoutClient } from '@/pages/auth/auth-service';
import { ApiRequestError } from '@/services/response';
import { type SharedData } from '@/types';

export default function AppLayout({ children }: { children: ReactNode }) {
    const page = usePage<SharedData>();
    const { auth } = page.props;
    const onWalletPage = page.url.startsWith(clientRoutes.wallet);
    const onCampaignPage = page.url.startsWith(clientRoutes.campaigns);
    const pageTitle = onWalletPage ? 'Wallet' : onCampaignPage ? 'Campaigns' : 'Dashboard';
    const [logoutError, setLogoutError] = useState<string | null>(null);
    const [mobileOpen, setMobileOpen] = useState(false);

    async function signOut() {
        setLogoutError(null);

        try {
            await logoutClient();
            window.location.assign('/');
        } catch (error: unknown) {
            setLogoutError(error instanceof ApiRequestError ? error.message : 'Unable to sign out. Please try again.');
        }
    }

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100">
            <div className="flex min-h-screen">
                {mobileOpen && (
                    <div className="fixed inset-0 z-40 bg-slate-950/70 md:hidden" onClick={() => setMobileOpen(false)} />
                )}
                <aside
                    className={`fixed inset-y-0 left-0 z-50 w-64 shrink-0 flex-col border-r border-slate-800 bg-slate-950 px-4 py-6 md:static md:flex ${
                        mobileOpen ? 'flex' : 'hidden'
                    }`}
                >
                    <div className="mb-10 flex items-center justify-between px-2">
                        <Link href={clientRoutes.dashboard} className="flex items-center gap-3">
                            <span className="flex size-10 items-center justify-center rounded-xl bg-blue-500 text-white">
                                <PhoneCall className="size-5" />
                            </span>
                            <span className="font-semibold tracking-tight text-white">Call Force AI</span>
                        </Link>
                        <button
                            type="button"
                            className="text-slate-400 hover:text-white md:hidden"
                            onClick={() => setMobileOpen(false)}
                            aria-label="Close menu"
                        >
                            <X className="size-5" />
                        </button>
                    </div>

                    <p className="px-3 text-xs font-semibold tracking-widest text-slate-500 uppercase">Workspace</p>
                    <nav className="mt-3" onClick={() => setMobileOpen(false)}>
                        <Link
                            href={clientRoutes.dashboard}
                            className={`flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition ${
                                onWalletPage || onCampaignPage ? 'text-slate-400 hover:bg-slate-900 hover:text-white' : 'bg-blue-500/10 text-blue-300'
                            }`}
                        >
                            <LayoutDashboard className="size-4" />
                            Dashboard
                        </Link>
                        <Link
                            href={clientRoutes.wallet}
                            className={`mt-1 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition ${
                                onWalletPage ? 'bg-blue-500/10 text-blue-300' : 'text-slate-400 hover:bg-slate-900 hover:text-white'
                            }`}
                        >
                            <Wallet className="size-4" />
                            Wallet
                        </Link>
                        <Link
                            href={clientRoutes.campaigns}
                            className={`mt-1 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition ${
                                onCampaignPage ? 'bg-blue-500/10 text-blue-300' : 'text-slate-400 hover:bg-slate-900 hover:text-white'
                            }`}
                        >
                            <Radio className="size-4" />
                            Campaigns
                        </Link>
                    </nav>

                    <div className="mt-auto rounded-xl border border-slate-800 bg-slate-900/60 p-4">
                        <p className="text-sm font-medium text-white">Welcome aboard</p>
                        <p className="mt-1 text-xs leading-5 text-slate-400">Your workspace is ready to get started.</p>
                    </div>
                </aside>

                <div className="flex min-w-0 flex-1 flex-col">
                    <header className="flex h-16 items-center justify-between border-b border-slate-800 px-5 sm:px-8">
                        <div className="flex items-center gap-3 md:hidden">
                            <button
                                type="button"
                                className="text-slate-300 hover:text-white"
                                onClick={() => setMobileOpen(true)}
                                aria-label="Open menu"
                            >
                                <Menu className="size-6" />
                            </button>
                            <Link href={clientRoutes.dashboard} className="flex items-center gap-2 font-semibold text-white">
                                <PhoneCall className="size-5 text-blue-400" />
                                Call Force AI
                            </Link>
                        </div>
                        <p className="hidden text-sm text-slate-400 md:block">Client portal</p>
                        <div className="ml-auto flex items-center gap-4">
                            <span className="hidden text-sm text-slate-300 sm:block">{auth.user.name}</span>
                            <button
                                type="button"
                                onClick={signOut}
                                className="inline-flex items-center gap-2 rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-300 transition hover:border-slate-600 hover:bg-slate-900 hover:text-white"
                            >
                                <LogOut className="size-4" />
                                <span className="hidden sm:inline">Sign out</span>
                            </button>
                        </div>
                    </header>

                    <main className="w-full flex-1 p-5 sm:p-8 lg:p-10">
                        <div className="mx-auto max-w-6xl">
                            {logoutError && (
                                <div className="mb-5">
                                    <FeedbackMessage tone="error">{logoutError}</FeedbackMessage>
                                </div>
                            )}
                            <div className="mb-8">
                                <p className="text-sm font-medium text-blue-400">Overview</p>
                                <h1 className="mt-2 text-2xl font-semibold tracking-tight text-white sm:text-3xl">{pageTitle}</h1>
                            </div>
                            {children}
                        </div>
                    </main>
                </div>
            </div>
        </div>
    );
}
