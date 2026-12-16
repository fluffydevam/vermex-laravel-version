@php
    $jobNumber = str_pad((string) $job->id, 4, '0', STR_PAD_LEFT);
    $areaFindings = collect($job->area_findings ?? [])
        ->filter(fn ($finding) => is_array($finding))
        ->map(fn ($finding) => [
            'area' => $finding['area'] ?? '',
            'action_taken' => $finding['action_taken'] ?? ($finding['action'] ?? ''),
        ])
        ->filter(fn ($finding) => $finding['area'] !== '' || $finding['action_taken'] !== '')
        ->values();
@endphp

<div class="space-y-6 bg-white p-2 text-ink">
    <div class="flex items-start justify-between border-b border-border pb-4">
        <div>
            <p class="text-lg font-bold uppercase tracking-wider text-ink">Vermex Pest Solutions</p>
            <p class="mt-1 text-xs text-ink-muted">Professional pest control services</p>
        </div>
        <div class="text-right">
            <p class="text-sm font-bold uppercase tracking-wider text-ink">Job Order</p>
            <p class="mt-1 font-mono text-xs text-ink-muted">#{{ $jobNumber }}</p>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 text-xs">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Client</p>
            <p class="mt-1 font-medium text-ink">{{ $job->client_name }}</p>
            <p class="mt-1 text-ink">{{ $job->service_address }}</p>
        </div>
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Visit</p>
            <p class="mt-1 text-ink">{{ $job->scheduled_date?->format('M d, Y') ?? '—' }} · {{ $job->service_window }}</p>
            <p class="mt-1 text-ink">{{ $job->service_type }}</p>
            <p class="mt-1 text-ink-muted">Technician: {{ $job->technician?->full_name ?? 'Unassigned' }}</p>
        </div>
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Contract</p>
            <p class="mt-1 text-ink">{{ $job->contract?->contract_name ?? '—' }}</p>
        </div>
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Status &amp; priority</p>
            <p class="mt-1 text-ink">{{ $job->route_status->value }} · {{ $job->priority->value }}</p>
            <p class="mt-1 text-ink-muted">Time in: {{ $job->time_in ?? '—' }} · Time out: {{ $job->time_out ?? '—' }}</p>
        </div>
    </div>

    <div>
        <p class="mb-2 text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Materials used</p>
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-border bg-surface-muted">
                    <th class="px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Item</th>
                    <th class="px-3 py-2 text-right text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Quantity</th>
                    <th class="px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Logged</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($job->materials as $material)
                    <tr>
                        <td class="px-3 py-2 text-xs text-ink">{{ $material->inventoryItem?->item_name ?? '—' }}</td>
                        <td class="px-3 py-2 text-right font-mono text-[11px] text-ink">
                            {{ number_format((float) $material->quantity_used, 2) }} {{ $material->unit_used }}
                        </td>
                        <td class="px-3 py-2 font-mono text-[11px] text-ink-muted">{{ $material->logged_at?->format('M d, Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-3 py-3 text-xs text-ink-muted">No materials recorded.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        <p class="mb-2 text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Area findings &amp; actions</p>
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-border bg-surface-muted">
                    <th class="px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Area</th>
                    <th class="px-3 py-2 text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Action taken</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($areaFindings as $finding)
                    <tr>
                        <td class="px-3 py-2 text-xs text-ink">{{ $finding['area'] ?: '—' }}</td>
                        <td class="px-3 py-2 text-xs text-ink">{{ $finding['action_taken'] ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="px-3 py-3 text-xs text-ink-muted">No area findings recorded.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if (filled($job->comments))
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Comments</p>
            <p class="mt-1 text-xs text-ink">{{ $job->comments }}</p>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-10 pt-10 text-xs">
        <div class="border-t border-border pt-2 text-center text-ink-muted">Technician signature</div>
        <div class="border-t border-border pt-2 text-center text-ink-muted">Client representative</div>
    </div>
</div>
