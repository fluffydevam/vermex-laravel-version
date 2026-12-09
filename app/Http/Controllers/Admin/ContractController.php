<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContractStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContractRequest;
use App\Http\Requests\UpdateContractRequest;
use App\Models\Contract;
use App\Services\ContractStatusService;
use Illuminate\Support\Facades\Gate;

class ContractController extends Controller
{
    public function __construct(private readonly ContractStatusService $statuses)
    {
    }

    public function store(StoreContractRequest $request)
    {
        Gate::authorize('create', Contract::class);

        $validated = $request->validated();

        $validated['contract_status'] = $this->statuses->statusForDates(
            $validated['contract_start_date'] ?? null,
            $validated['contract_end_date'] ?? null,
        );

        $contract = Contract::create($validated);

        return redirect()
            ->route('admin.clients.show', $contract->client_id)
            ->with('success', "Contract '{$contract->contract_name}' created.");
    }

    public function edit(Contract $contract)
    {
        Gate::authorize('update', $contract);

        $contract->load('client');

        return view('admin.contracts.edit', ['contract' => $contract]);
    }

    public function update(UpdateContractRequest $request, Contract $contract)
    {
        Gate::authorize('update', $contract);

        $validated = $request->validated();

        $validated['contract_status'] = $this->statuses->statusForDates(
            $validated['contract_start_date'] ?? null,
            $validated['contract_end_date'] ?? null,
            $contract->contract_status,
        );

        $contract->update($validated);

        return redirect()
            ->route('admin.clients.show', $contract->client_id)
            ->with('success', "Contract '{$contract->contract_name}' updated.");
    }

    public function destroy(Contract $contract)
    {
        Gate::authorize('delete', $contract);

        $clientId = $contract->client_id;
        $name = $contract->contract_name;
        $contract->delete();

        return redirect()
            ->route('admin.clients.show', $clientId)
            ->with('success', "Contract '{$name}' deleted.");
    }

    public function archive(Contract $contract)
    {
        Gate::authorize('archive', $contract);

        $contract->update(['contract_status' => ContractStatus::Archived]);

        return back()->with('success', "Contract '{$contract->contract_name}' archived.");
    }

    public function restore(Contract $contract)
    {
        Gate::authorize('restore', $contract);

        $contract->update([
            'contract_status' => $this->statuses->statusForDates(
                $contract->contract_start_date,
                $contract->contract_end_date,
            ),
        ]);

        return back()->with('success', "Contract '{$contract->contract_name}' restored.");
    }
}
