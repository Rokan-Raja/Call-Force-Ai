import { Link, usePage } from '@inertiajs/react';
import { LayoutDashboard, LogOut, PhoneCall } from 'lucide-react';
import type { ReactNode } from 'react';

import { type SharedData } from '@/types';

export default function ClientLayout({ children }: { children: ReactNode }) {
    const { auth } = usePage<SharedData>().props;

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100">
            <div className="flex min-h-screen">
                <aside className="hidden w-64 shrink-0 flex-col border-r border-slate-800 bg-slate-950 px-4 py-6 md:flex">
                    <Link href="/app" className="mb-10 flex items-center gap-3 px-2">
                        <span className="flex size-10 items-center justify-center rounded-xl bg-blue-500 text-white">
                            <PhoneCall className="size-5" />
                        </span>
                        <span className="font-semibold tracking-tight text-white">Call Force AI</span>
                    </Link>

                    <p className="px-3 text-xs font-semibold tracking-widest text-slate-500 uppercase">Workspace</p>
                    <nav className="mt-3">
                        <Link href="/app" className="flex items-center gap-3 rounded-lg bg-blue-500/10 px-3 py-2.5 text-sm font-medium text-blue-300">
                            <LayoutDashboard className="size-4" />
                            Dashboard
                        </Link>
                    </nav>

                    <div className="mt-auto rounded-xl border border-slate-800 bg-slate-900/60 p-4">
                        <p className="text-sm font-medium text-white">Welcome aboard</p>
                        <p className="mt-1 text-xs leading-5 text-slate-400">Your workspace is ready to get started.</p>
                    </div>
                </aside>

                <div className="flex min-w-0 flex-1 flex-col">
                    <header className="flex h-16 items-center justify-between border-b border-slate-800 px-5 sm:px-8">
                        <Link href="/app" className="flex items-center gap-2 font-semibold text-white md:hidden">
                            <PhoneCall className="size-5 text-blue-400" />
                            Call Force AI
                        </Link>
                        <p className="hidden text-sm text-slate-400 md:block">Client portal</p>
                        <div className="ml-auto flex items-center gap-4">
                            <span className="hidden text-sm text-slate-300 sm:block">{auth.user.name}</span>
                            <Link
                                href={route('logout')}
                                method="post"
                                as="button"
                                className="inline-flex items-center gap-2 rounded-lg border border-slate-700 px-3 py-2 text-sm text-slate-300 transition hover:border-slate-600 hover:bg-slate-900 hover:text-white"
                            >
                                <LogOut className="size-4" />
                                <span className="hidden sm:inline">Sign out</span>
                            </Link>
                        </div>
                    </header>

                    <main className="w-full flex-1 p-5 sm:p-8 lg:p-10">
                        <div className="mx-auto max-w-6xl">
                            <div className="mb-8">
                                <p className="text-sm font-medium text-blue-400">Overview</p>
                                <h1 className="mt-2 text-2xl font-semibold tracking-tight text-white sm:text-3xl">Dashboard</h1>
                            </div>
                            {children}
                        </div>
                    </main>
                </div>
            </div>
        </div>
    );
}
