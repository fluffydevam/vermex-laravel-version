@php
    $inspection = $inspection ?? null;
    $isEdit = isset($inspection);
    $locked = $locked ?? false;
    $clients = $clients ?? collect();
    $technicians = $technicians ?? collect();
    $conditionMap = collect($inspection->conditions_json ?? [])->keyBy('label');
    $findings = $inspection->findings_json ?? [];
    $clientOptions = $clients->mapWithKeys(fn ($client) => [$client->id => $client->client_name])->all();
    $contractOptions = ['' => 'No contract'];
    $contractsByClient = [];

    foreach ($clients as $client) {
        $contractsByClient[(string) $client->id] = [];

        foreach ($client->contracts as $contract) {
            $contractOptions[$contract->id] = "{$client->client_name} — {$contract->contract_name}";
            $contractsByClient[(string) $client->id][] = [
                'id' => (string) $contract->id,
                'name' => $contract->contract_name,
            ];
        }
    }

    $selectedClientId = (string) old('client_id', $inspection->client_id ?? '');
    $selectedContractId = (string) old('contract_id', $inspection->contract_id ?? '');
    $technicianOptions = ['' => 'Unassigned'] + $technicians->mapWithKeys(fn ($tech) => [$tech->id => $tech->full_name])->all();

    $deviceItems = $deviceItems ?? collect();
    $selectedDevices = old('devices');

    if (! is_array($selectedDevices)) {
        $selectedDevices = [];

        foreach (($inspection->devices_json ?? []) as $device) {
            if (! is_array($device)) {
                continue;
            }

            $deviceId = (string) ($device['inventory_item_id'] ?? '');

            if ($deviceId === '') {
                continue;
            }

            $selectedDevices[$deviceId] = [
                'quantity' => $device['quantity'] ?? 0,
                'remarks' => $device['remarks'] ?? '',
            ];
        }
    }
@endphp

<div class="space-y-8">
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="space-y-5">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Client &amp; contract</h2>

            @if ($locked)
                <input type="hidden" name="client_id" value="{{ $inspection->client_id }}">
                <input type="hidden" name="contract_id" value="{{ $inspection->contract_id }}">
                <input type="hidden" name="technician_id" value="{{ $inspection->technician_id }}">
                <dl class="space-y-2 rounded-sm border border-border bg-surface-muted p-4 text-xs">
                    <div><dt class="text-ink-muted">Client</dt><dd class="font-medium text-ink">{{ $inspection->client_name }}</dd></div>
                    <div><dt class="text-ink-muted">Address</dt><dd class="text-ink">{{ $inspection->service_address }}</dd></div>
                    <div><dt class="text-ink-muted">Contract</dt><dd class="text-ink">{{ $inspection->contract?->contract_name ?? '—' }}</dd></div>
                </dl>
            @else
                <div
                    class="space-y-5"
                    x-data="{
                        clientId: @js($selectedClientId),
                        contractId: @js($selectedContractId),
                        contracts: @js($contractsByClient),
                        init() {
                            this.$nextTick(() => {
                                if (!this.clientId && this.$refs.clientSelect) {
                                    this.clientId = this.$refs.clientSelect.value;
                                }
                                this.syncContracts();
                            });
                        },
                        syncContracts() {
                            const select = this.$refs.contractSelect;
                            if (!select) return;

                            const available = this.contracts[this.clientId] || [];
                            select.innerHTML = '';

                            const none = document.createElement('option');
                            none.value = '';
                            none.textContent = 'No contract';
                            select.appendChild(none);

                            available.forEach((contract) => {
                                const option = document.createElement('option');
                                option.value = contract.id;
                                option.textContent = contract.name;
                                select.appendChild(option);
                            });

                            select.value = available.some((contract) => contract.id === this.contractId)
                                ? this.contractId
                                : '';
                        },
                    }"
                >
                    <x-ui.select
                        label="Client"
                        name="client_id"
                        :value="$selectedClientId"
                        required
                        :placeholder="null"
                        :options="$clientOptions"
                        x-ref="clientSelect"
                        x-on:change="clientId = $event.target.value; contractId = ''; syncContracts()"
                    />
                    <x-ui.select
                        label="Contract"
                        name="contract_id"
                        :value="$selectedContractId"
                        :options="$contractOptions"
                        x-ref="contractSelect"
                    />
                    <x-ui.select label="Technician" name="technician_id" :value="$inspection->technician_id ?? null" :options="$technicianOptions" />
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Visit</h2>

            <x-ui.select label="Status" name="inspection_status" :value="$inspection->inspection_status ?? 'Pending Visit'" required :placeholder="null" :options="[
                'Pending Visit' => 'Pending Visit',
                'Inspection Complete' => 'Inspection Complete',
                'Inspection Complete (Pests Found)' => 'Inspection Complete (Pests Found)',
            ]" />
            <x-ui.input label="Inspection date" name="inspection_date" type="date" :value="isset($inspection) ? $inspection->inspection_date?->format('Y-m-d') : null" />
            <div class="grid grid-cols-2 gap-4">
                <x-ui.input label="Time in" name="time_in" type="time" :value="isset($inspection) && $inspection->time_in ? substr($inspection->time_in, 0, 5) : null" />
                <x-ui.input label="Time out" name="time_out" type="time" :value="isset($inspection) && $inspection->time_out ? substr($inspection->time_out, 0, 5) : null" />
            </div>
            <x-ui.input label="Vermex representative" name="vermex_representative" :value="$inspection->vermex_representative ?? null" />
            <x-ui.input label="Client representative" name="client_representative" :value="$inspection->client_representative ?? null" />
        </div>
    </div>

    <div>
        <div class="mb-3 flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Devices installed</h2>
            <p class="text-[11px] text-ink-muted">Only Device/Trap inventory can be installed. Saving deducts stock automatically.</p>
        </div>

        @if ($deviceItems->isEmpty())
            <div class="rounded-sm border border-dashed border-border px-4 py-6 text-center text-xs text-ink-muted">
                No Device/Trap inventory items yet. Add them under Inventory before recording installed devices.
            </div>
        @else
            <div class="overflow-hidden rounded-md border border-border">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-border bg-surface-muted">
                            <th class="px-4 py-3 text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Device</th>
                            <th class="px-4 py-3 text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Quantity</th>
                            <th class="px-4 py-3 text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($deviceItems as $item)
                            @php $savedDevice = $selectedDevices[$item->id] ?? []; @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="text-xs font-medium text-ink">{{ $item->item_name }}</p>
                                    <p class="mt-0.5 font-mono text-[10px] text-ink-muted">
                                        {{ number_format((float) $item->quantity_in_stock, 2) }} {{ $item->unit }} available
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <x-ui.input name="devices[{{ $item->id }}][quantity]" type="number" min="0" step="1" :value="$savedDevice['quantity'] ?? 0" />
                                </td>
                                <td class="px-4 py-3">
                                    <x-ui.input name="devices[{{ $item->id }}][remarks]" :value="$savedDevice['remarks'] ?? null" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Keep the legacy fixed-device columns intact when editing old records. --}}
        @foreach (['ilt', 'rat_cage', 'rat_bait', 'glue_trap'] as $legacyKey)
            <input type="hidden" name="{{ $legacyKey }}_qty" value="{{ old($legacyKey . '_qty', $inspection->{$legacyKey . '_qty'} ?? 0) }}">
            <input type="hidden" name="{{ $legacyKey }}_remarks" value="{{ old($legacyKey . '_remarks', $inspection->{$legacyKey . '_remarks'} ?? '') }}">
        @endforeach
    </div>

    <div>
        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-ink-muted">Site conditions noted</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($conditionLabels as $index => $label)
                @php $row = $conditionMap->get($label); @endphp
                <div class="rounded-sm border border-border bg-surface p-3">
                    <label class="flex items-start gap-2 text-xs font-medium text-ink">
                        <input
                            type="checkbox"
                            name="conditions[{{ $index }}][status]"
                            value="yes"
                            @checked(($row['status'] ?? '') === 'yes')
                            class="mt-0.5 rounded-sm border-border text-brand-600 focus:ring-brand-600"
                        >
                        <span>{{ $label }}</span>
                    </label>
                    <input
                        type="text"
                        name="conditions[{{ $index }}][area]"
                        value="{{ $row['area'] ?? '' }}"
                        placeholder="Area / location"
                        class="mt-2 block w-full rounded-sm border border-border bg-surface px-2 py-1 text-[11px] text-ink placeholder-ink-muted/60 focus:border-brand-600 focus:ring-brand-600/20"
                    >
                </div>
            @endforeach
        </div>
    </div>

    <div x-data='{ findings: @json($findings) }'>
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Findings &amp; actions</h2>
            <button type="button" @click="findings.push({ area: '', findings: '', action_taken: '', remarks: '' })" class="text-xs font-medium text-link hover:text-link-hover">
                + Add row
            </button>
        </div>

        <div class="space-y-3">
            <template x-for="(finding, index) in findings" :key="index">
                <div class="grid grid-cols-1 gap-3 rounded-sm border border-border bg-surface p-3 sm:grid-cols-4">
                    <input type="text" x-bind:name="'findings['+index+'][area]'" x-model="finding.area" placeholder="Area" class="block w-full rounded-sm border border-border bg-surface px-2 py-1.5 text-xs text-ink placeholder-ink-muted/60 focus:border-brand-600">
                    <input type="text" x-bind:name="'findings['+index+'][findings]'" x-model="finding.findings" placeholder="Findings" class="block w-full rounded-sm border border-border bg-surface px-2 py-1.5 text-xs text-ink placeholder-ink-muted/60 focus:border-brand-600">
                    <input type="text" x-bind:name="'findings['+index+'][action_taken]'" x-model="finding.action_taken" placeholder="Action taken" class="block w-full rounded-sm border border-border bg-surface px-2 py-1.5 text-xs text-ink placeholder-ink-muted/60 focus:border-brand-600">
                    <div class="flex gap-2">
                        <input type="text" x-bind:name="'findings['+index+'][remarks]'" x-model="finding.remarks" placeholder="Remarks" class="block w-full rounded-sm border border-border bg-surface px-2 py-1.5 text-xs text-ink placeholder-ink-muted/60 focus:border-brand-600">
                        <button type="button" @click="findings.splice(index, 1)" class="px-2 text-xs font-medium text-danger hover:text-danger/80">Remove</button>
                    </div>
                </div>
            </template>

            <p x-show="findings.length === 0" class="rounded-sm border border-dashed border-border px-4 py-6 text-center text-xs text-ink-muted">
                No findings recorded. Add a row if pests or conditions were observed.
            </p>
        </div>
    </div>
</div>
