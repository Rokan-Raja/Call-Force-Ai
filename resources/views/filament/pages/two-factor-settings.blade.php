<x-filament::page>
    <div class="space-y-6">
        <x-filament::section heading="Your account">
            <div class="space-y-4 text-sm">
                @php($user = \Filament\Facades\Filament::auth()->user())
                @if($user->hasTwoFactorEnabled())
                    <p class="text-gray-500 dark:text-gray-400">
                        Two-factor authentication is <span class="font-semibold text-success-600 dark:text-success-400">enabled</span> on your account.
                    </p>

                    @if(count($recoveryCodes) > 0)
                        <div>
                            <p class="mb-2 font-medium">Recovery codes</p>
                            <p class="mb-2 text-gray-500 dark:text-gray-400">
                                Store these codes safely. Each code can be used once if you lose your authenticator.
                            </p>
                            <div class="grid grid-cols-2 gap-2 font-mono text-xs">
                                @foreach($recoveryCodes as $code)
                                    <code class="rounded bg-gray-100 px-2 py-1 dark:bg-gray-800">{{ $code }}</code>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-3 pt-2">
                        <x-filament::button wire:click="regenerate" color="gray">
                            Regenerate recovery codes
                        </x-filament::button>
                        <x-filament::button wire:click="disable" color="danger">
                            Disable two-factor
                        </x-filament::button>
                    </div>
                @elseif($setupQr !== null)
                    <p class="text-gray-500 dark:text-gray-400">
                        Scan the QR code with your authenticator app (Google Authenticator, Authy, 1Password), then enter the 6-digit code to confirm.
                    </p>

                    <div class="flex flex-col items-start gap-4">
                        <img alt="Two-factor QR code" class="size-48 rounded bg-white p-2" src="{{ $setupQr }}" />
                        <p class="font-mono text-xs text-gray-500 dark:text-gray-400">Secret: {{ $setupSecret }}</p>
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium" for="confirmCode">Authentication code</label>
                            <input
                                class="w-40 rounded-lg border border-gray-300 px-3 py-2 font-mono text-sm dark:border-gray-600 dark:bg-gray-800"
                                id="confirmCode"
                                inputmode="numeric"
                                wire:model="confirmCode"
                            />
                        </div>
                        <x-filament::button wire:click="confirmSetup">
                            Confirm
                        </x-filament::button>
                    </div>
                @else
                    <p class="text-gray-500 dark:text-gray-400">
                        Two-factor authentication is <span class="font-semibold">disabled</span> on your account.
                    </p>
                    <x-filament::button wire:click="beginSetup">
                        Set up two-factor authentication
                    </x-filament::button>
                @endif
            </div>
        </x-filament::section>
    </div>
</x-filament::page>