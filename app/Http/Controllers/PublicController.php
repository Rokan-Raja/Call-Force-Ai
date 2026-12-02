<?php

namespace App\Http\Controllers;

use App\Enums\AgentStatus;
use App\Enums\OrganizationStatus;
use App\Enums\PackageStatus;
use App\Models\Agent;
use App\Models\CallTransaction;
use App\Models\Organization;
use App\Models\Package;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicController extends Controller
{
    public function landing(Request $request): object
    {
        $user = $request->user('web');

        if ($user?->isClient()) {
            return redirect('/app');
        }

        if ($user?->isStaff()) {
            return redirect('/admin');
        }

        return Inertia::render('pages/public/LandingPage', [
            'packages' => $this->activePackages(3),
            'currency' => strtoupper((string) config('services.stripe.currency', 'usd')),
            'stats' => $this->stats(),
        ]);
    }

    public function pricing(Request $request): object
    {
        $user = $request->user('web');

        if ($user?->isClient()) {
            return redirect('/app');
        }

        if ($user?->isStaff()) {
            return redirect('/admin');
        }

        return Inertia::render('pages/public/PricingPage', [
            'packages' => $this->activePackages(null),
            'currency' => strtoupper((string) config('services.stripe.currency', 'usd')),
        ]);
    }

    public function about(Request $request): object
    {
        $user = $request->user('web');

        if ($user?->isClient()) {
            return redirect('/app');
        }

        if ($user?->isStaff()) {
            return redirect('/admin');
        }

        return Inertia::render('pages/public/AboutPage');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function activePackages(?int $limit): array
    {
        return Package::query()
            ->where('status', PackageStatus::Active->value)
            ->orderBy('price')
            ->when($limit !== null, fn ($query) => $query->limit($limit))
            ->get(['id', 'name', 'description', 'price', 'credits'])
            ->map(fn (Package $package): array => [
                'id' => $package->getKey(),
                'name' => $package->name,
                'description' => $package->description,
                'price' => $package->price,
                'credits' => $package->credits,
            ])
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function stats(): array
    {
        return [
            'organizations' => Organization::where('status', OrganizationStatus::Active->value)->count(),
            'agents' => Agent::where('status', AgentStatus::Active->value)->count(),
            'calls' => CallTransaction::query()
                ->where('occurred_at', '>=', now()->startOfMonth())
                ->count(),
        ];
    }
}
