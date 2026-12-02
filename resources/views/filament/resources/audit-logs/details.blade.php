<div class="space-y-4 text-sm">
    <div class="grid grid-cols-2 gap-3">
        <div>
            <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Event</p>
            <p class="font-mono">{{ $log->event }}</p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Category</p>
            <p>{{ ucfirst($log->category ?? 'domain') }}</p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Actor</p>
            <p>{{ $log->actorLabel() }} <span class="text-gray-400">({{ $log->actor_type ?? 'system' }})</span></p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Subject</p>
            <p>{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '—' }}</p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">IP address</p>
            <p class="font-mono">{{ $log->ip_address ?? '—' }}</p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Correlation / Request</p>
            <p class="font-mono text-xs">{{ $log->correlation_id ?? '—' }} / {{ $log->request_id ?? '—' }}</p>
        </div>
    </div>

    @if($log->description)
        <div>
            <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Description</p>
            <p>{{ $log->description }}</p>
        </div>
    @endif

    @if(is_array($log->old_values) || is_array($log->new_values))
        <div class="grid grid-cols-2 gap-3">
            <div>
                <p class="mb-1 text-xs font-semibold uppercase text-rose-500">Old values</p>
                <pre class="overflow-auto rounded-lg bg-rose-50 p-3 font-mono text-xs dark:bg-rose-950/30">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </div>
            <div>
                <p class="mb-1 text-xs font-semibold uppercase text-emerald-600">New values</p>
                <pre class="overflow-auto rounded-lg bg-emerald-50 p-3 font-mono text-xs dark:bg-emerald-950/30">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </div>
        </div>
    @endif

    @if(is_array($log->properties))
        <div>
            <p class="mb-1 text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Metadata</p>
            <pre class="overflow-auto rounded-lg bg-gray-100 p-3 font-mono text-xs dark:bg-gray-800">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3">
        <div>
            <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">When</p>
            <p>{{ $log->created_at?->toDayDateTimeString() }}</p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">User agent</p>
            <p class="break-all text-xs">{{ $log->user_agent ?? '—' }}</p>
        </div>
    </div>
</div>