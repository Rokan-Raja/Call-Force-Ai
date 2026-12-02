<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactor,
        private readonly AuditLogService $audit,
    ) {}

    public function show(): View
    {
        return view('two-factor.challenge');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $user = $request->user('admin');

        if (! $user || ! $this->twoFactor->verify($user, (string) $request->input('code'))) {
            return back()->withErrors([
                'code' => 'The two-factor code is invalid or has expired.',
            ]);
        }

        $request->session()->put('two_factor_verified', $user->getKey());

        $this->audit->log('two_factor.challenge_passed', 'Two-factor challenge passed.', $user);

        return redirect()->intended('/admin');
    }
}
