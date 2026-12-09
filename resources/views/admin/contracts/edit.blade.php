@extends('layouts.app')

@section('title', 'Edit Contract')

@section('content')
    @php use App\Enums\ContractStatus; @endphp

    <div class="mb-8 flex flex-col gap-6 border-b border-border pb-6 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <h1 class="text-lg font-bold tracking-tight text-ink">Edit Contract</h1>
            <p class="mt-1 text-xs text-ink-muted">
                {{ $contract->contract_name }} · Contract #{{ str_pad((string) $contract->id, 4, '0', STR_PAD_LEFT) }}
                @if ($contract->client)
                    · {{ $contract->client->client_name }}
                @endif
            </p>
        </div>
        <div class="flex gap-2">
            <x-ui.button variant="ghost" :href="route('admin.clients.show', $contract->client_id)">View client</x-ui.button>
            <x-ui.button variant="ghost" :href="route('admin.clients', ['tab' => 'contracts'])">Back to contracts</x-ui.button>
        </div>
    </div>

    <div class="max-w-3xl">
        @if ($errors->any())
            <div class="mb-6">
                <x-ui.alert type="error" title="Please review the form">
                    {{ $errors->first() }}
                </x-ui.alert>
            </div>
        @endif

        <x-ui.card>
            <form method="POST" action="{{ route('admin.contracts.update', $contract) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="space-y-5">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Contract details</h2>

                    <x-ui.input label="Contract name" name="contract_name" :value="$contract->contract_name" required />

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <x-ui.input label="Start date" name="contract_start_date" type="date" :value="$contract->contract_start_date?->format('Y-m-d')" />
                        <x-ui.input label="End date" name="contract_end_date" type="date" :value="$contract->contract_end_date?->format('Y-m-d')" />
                    </div>

                    <x-ui.input label="Contract value (₱)" name="contract_value" type="number" step="0.01" min="0" :value="$contract->contract_value" required />

                    <div class="rounded-sm border border-border bg-surface-muted px-4 py-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Current status</p>
                        <div class="mt-2">
                            <x-ui.badge :variant="match ($contract->contract_status) {
                                ContractStatus::Active => 'success',
                                ContractStatus::ExpiringSoon => 'warning',
                                ContractStatus::Expired, ContractStatus::Cancelled => 'danger',
                                default => 'default',
                            }">{{ str_replace('_', ' ', ucfirst($contract->contract_status->value)) }}</x-ui.badge>
                        </div>
                        <p class="mt-2 text-xs text-ink-muted">
                            Status is detected automatically from the start and end dates. Archived and cancelled contracts keep their status.
                        </p>
                    </div>
                </div>

                <div class="flex gap-3 border-t border-border pt-6">
                    <x-ui.button variant="primary" type="submit">Update contract</x-ui.button>
                    <x-ui.button variant="ghost" :href="route('admin.clients.show', $contract->client_id)">Cancel</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
