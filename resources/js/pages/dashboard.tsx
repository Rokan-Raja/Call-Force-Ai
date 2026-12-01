import ClientLayout from '@/layouts/client-layout';
import { Activity, ArrowUpRight, PhoneCall } from 'lucide-react';

export default function Dashboard() {
    return (
        <ClientLayout>
            <section className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 sm:p-8">
                <div className="flex size-12 items-center justify-center rounded-xl bg-blue-500/10 text-blue-400">
                    <Activity className="size-6" />
                </div>
                <h2 className="mt-5 text-lg font-semibold text-white">Your dashboard is ready</h2>
                <p className="mt-2 max-w-xl text-sm leading-6 text-slate-400">
                    Your Call Force AI workspace is set up. Activity and insights will appear here as you start using the platform.
                </p>
                <div className="mt-8 flex items-center gap-3 border-t border-slate-800 pt-5 text-sm text-slate-400">
                    <PhoneCall className="size-4 text-blue-400" />
                    <span>Workspace overview</span>
                    <ArrowUpRight className="ml-auto size-4" />
                </div>
            </section>
        </ClientLayout>
    );
}
