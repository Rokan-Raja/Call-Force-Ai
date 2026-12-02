<?php

namespace App\Http\Controllers;

use App\Enums\PackageStatus;
use App\Models\Organization;
use App\Models\Package;
use App\Models\PackagePurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WalletController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $organization = $request->authUser()?->organization()->first();

        if ($organization instanceof Organization) {
            Gate::authorize('viewWallet', $organization);
        }

        $wallet = $organization?->wallet;
        $canPurchase = $organization !== null
            && ! $organization->trashed()
            && $organization->status->value === 'active'
            && $wallet !== null;

        return Inertia::render('pages/payments/WalletPage', [
            'organization' => $organization ? [
                'name' => $organization->name,
                'active' => $canPurchase,
            ] : null,
            'wallet' => $wallet ? [
                'balance' => $wallet->balance,
                'transactions' => $wallet->transactions()
                    ->orderByDesc('created_at')
                    ->limit(20)
                    ->get(['id', 'type', 'amount', 'balance_after', 'description', 'created_at']),
            ] : null,
            'packages' => Package::query()
                ->where('status', PackageStatus::Active->value)
                ->orderBy('price')
                ->get(['id', 'name', 'description', 'price', 'credits']),
            'purchases' => $organization
                ? PackagePurchase::query()
                    ->where('organization_id', $organization->getKey())
                    ->with('package')
                    ->latest()
                    ->limit(20)
                    ->get(['id', 'package_id', 'amount', 'credits', 'status', 'purchased_at', 'created_at'])
                : [],
            'currency' => strtoupper((string) config('services.stripe.currency')),
            'checkoutState' => in_array($request->query('checkout'), ['success', 'cancelled'], true)
                ? $request->query('checkout')
                : null,
        ]);
    }
}
