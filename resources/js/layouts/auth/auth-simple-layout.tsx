import { Link } from '@inertiajs/react';
import { PhoneCall } from 'lucide-react';

interface AuthLayoutProps {
    children: React.ReactNode;
    name?: string;
    title?: string;
    description?: string;
}

export default function AuthSimpleLayout({ children, title, description }: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center bg-slate-950 p-6 text-slate-100 md:p-10">
            <div className="w-full max-w-sm rounded-2xl border border-slate-800 bg-slate-900/70 p-7 shadow-2xl shadow-black/20 sm:p-9">
                <div className="flex flex-col gap-8">
                    <div className="flex flex-col items-center gap-4">
                        <Link href={route('home')} className="flex items-center gap-3 font-semibold tracking-tight text-white">
                            <div className="flex size-10 items-center justify-center rounded-xl bg-blue-500 text-white">
                                <PhoneCall className="size-5" />
                            </div>
                            <span>Call Force AI</span>
                        </Link>

                        <div className="space-y-2 text-center">
                            <h1 className="text-xl font-semibold text-white">{title}</h1>
                            <p className="text-center text-sm text-slate-400">{description}</p>
                        </div>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
