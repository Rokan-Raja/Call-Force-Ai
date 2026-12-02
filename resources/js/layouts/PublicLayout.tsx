import { Link } from '@inertiajs/react';
import { PhoneCall } from 'lucide-react';
import type { ReactNode } from 'react';

import { clientRoutes } from '@/constants/client-routes';

interface PublicLayoutProps {
    children: ReactNode;
    active?: 'home' | 'pricing' | 'about';
}

const navLinks: Array<{ label: string; href: string; key: 'home' | 'pricing' | 'about' }> = [
    { label: 'Home', href: clientRoutes.home, key: 'home' },
    { label: 'Pricing', href: clientRoutes.pricing, key: 'pricing' },
    { label: 'About', href: clientRoutes.about, key: 'about' },
];

export default function PublicLayout({ children, active = 'home' }: PublicLayoutProps) {
    return (
        <div className="flex min-h-screen flex-col bg-slate-950 text-slate-100">
            <header className="sticky top-0 z-40 border-b border-slate-800/80 bg-slate-950/80 backdrop-blur">
                <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between px-5 sm:px-8">
                    <Link href={clientRoutes.home} className="flex items-center gap-2.5 font-semibold tracking-tight text-white">
                        <span className="flex size-9 items-center justify-center rounded-xl bg-blue-500 text-white">
                            <PhoneCall className="size-5" />
                        </span>
                        <span>Call Force AI</span>
                    </Link>

                    <nav className="hidden items-center gap-1 md:flex">
                        {navLinks.map((link) => (
                            <Link
                                key={link.key}
                                href={link.href}
                                className={`rounded-lg px-3 py-2 text-sm font-medium transition ${
                                    active === link.key ? 'text-white' : 'text-slate-400 hover:text-white'
                                }`}
                            >
                                {link.label}
                            </Link>
                        ))}
                    </nav>

                    <div className="flex items-center gap-2">
                        <Link
                            href={clientRoutes.login}
                            className="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-300 transition hover:text-white sm:inline-flex"
                        >
                            Log in
                        </Link>
                        <Link
                            href={clientRoutes.signup}
                            className="inline-flex items-center rounded-lg bg-blue-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-400"
                        >
                            Get started
                        </Link>
                    </div>
                </div>
            </header>

            <main className="flex-1">{children}</main>

            <footer className="border-t border-slate-800 bg-slate-950">
                <div className="mx-auto grid w-full max-w-6xl gap-8 px-5 py-12 sm:px-8 md:grid-cols-4">
                    <div className="md:col-span-2">
                        <div className="flex items-center gap-2.5 font-semibold text-white">
                            <span className="flex size-9 items-center justify-center rounded-xl bg-blue-500">
                                <PhoneCall className="size-5" />
                            </span>
                            Call Force AI
                        </div>
                        <p className="mt-4 max-w-sm text-sm leading-6 text-slate-400">
                            The super-admin platform for AI calling operations. Manage organizations, agents, campaigns, wallets and finance in one place.
                        </p>
                    </div>
                    <div>
                        <p className="text-xs font-semibold tracking-widest text-slate-500 uppercase">Product</p>
                        <ul className="mt-4 space-y-2 text-sm text-slate-400">
                            <li>
                                <Link href={clientRoutes.pricing} className="hover:text-white">
                                    Pricing
                                </Link>
                            </li>
                            <li>
                                <Link href={clientRoutes.about} className="hover:text-white">
                                    About
                                </Link>
                            </li>
                            <li>
                                <Link href={clientRoutes.signup} className="hover:text-white">
                                    Create account
                                </Link>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <p className="text-xs font-semibold tracking-widest text-slate-500 uppercase">Account</p>
                        <ul className="mt-4 space-y-2 text-sm text-slate-400">
                            <li>
                                <Link href={clientRoutes.login} className="hover:text-white">
                                    Log in
                                </Link>
                            </li>
                            <li>
                                <Link href={clientRoutes.signup} className="hover:text-white">
                                    Sign up
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>
                <div className="border-t border-slate-800">
                    <p className="mx-auto w-full max-w-6xl px-5 py-6 text-xs text-slate-500 sm:px-8">
                        © {new Date().getFullYear()} Call Force AI. Demo platform with fake data.
                    </p>
                </div>
            </footer>
        </div>
    );
}