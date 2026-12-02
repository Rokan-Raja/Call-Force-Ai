<x-filament::page>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-semibold">
                @if($selectedDate === null)
                    Log days
                @else
                    {{ $selectedDate }}
                @endif
            </h2>
            <div class="flex gap-2">
                @if($selectedDate !== null)
                    <x-filament::button wire:click="back" color="gray">
                        Back
                    </x-filament::button>
                @endif
                <x-filament::button wire:click="refresh" color="gray">
                    Refresh
                </x-filament::button>
            </div>
        </div>

        @if($logMissing)
            <p class="text-sm text-gray-500 dark:text-gray-400">
                No log file was found at <code class="rounded bg-gray-100 px-1 dark:bg-gray-800">storage/logs/laravel.log</code>.
            </p>
        @elseif($selectedDate === null)
            @if(count($dayCounts) === 0)
                <p class="text-sm text-gray-500 dark:text-gray-400">The log file is empty.</p>
            @else
                <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                            <tr>
                                <th class="px-3 py-2">Date</th>
                                <th class="px-3 py-2">Entries</th>
                                <th class="px-3 py-2 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach($dayCounts as $date => $count)
                                <tr>
                                    <td class="px-3 py-2 font-medium">{{ $date }}</td>
                                    <td class="px-3 py-2">{{ $count }}</td>
                                    <td class="px-3 py-2 text-right">
                                        <x-filament::button size="sm" wire:click="selectDay('{{ $date }}')">
                                            View
                                        </x-filament::button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            @php($entries = $this->getDayEntries())
            @if(count($entries) === 0)
                <p class="text-sm text-gray-500 dark:text-gray-400">No entries for this day.</p>
            @else
                <div class="space-y-2">
                    @foreach($entries as $entry)
                        <details class="group overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
                            <summary class="cursor-pointer list-none px-3 py-2 font-mono text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800">
                                {{ $entry['title'] }}
                            </summary>
                            <pre class="max-h-96 overflow-auto border-t border-gray-200 bg-gray-50 p-3 font-mono text-xs leading-relaxed dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">{{ $entry['body'] }}</pre>
                        </details>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</x-filament::page>