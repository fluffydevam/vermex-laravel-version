<?php

namespace Tests\Feature;

use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Enums\ContractStatus;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractManagementTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    private function user(UserRole $role = UserRole::Admin): User
    {
        $this->sequence++;

        return User::create([
            'username' => 'contractuser' . $this->sequence,
            'email' => "contractuser{$this->sequence}@vermex.test",
            'password' => 'password',
            'first_name' => 'Contract',
            'last_name' => 'Tester',
            'role' => $role->value,
            'status' => 'active',
        ]);
    }

    private function client(string $name = 'Contract Client'): Client
    {
        return Client::create([
            'client_name' => $name,
            'first_name' => 'Contract',
            'last_name' => 'Client',
            'phone_number' => '+63 900 000 0200',
            'street_address' => '200 Contract St',
            'barangay' => 'Contract Brgy',
            'city' => 'Davao City',
            'client_type' => ClientType::Commercial->value,
            'status' => ClientStatus::Active->value,
        ]);
    }

    private function contract(Client $client, array $attributes = []): Contract
    {
        return $client->contracts()->create(array_merge([
            'contract_name' => 'Contract ' . (++$this->sequence),
            'contract_start_date' => now()->subMonth(),
            'contract_end_date' => now()->addYear(),
            'contract_value' => 5000,
            'contract_status' => ContractStatus::Active->value,
        ], $attributes));
    }

    public function test_contracts_with_past_end_dates_become_expired_on_the_contracts_tab(): void
    {
        $admin = $this->user();
        $client = $this->client();
        $contract = $this->contract($client, [
            'contract_start_date' => now()->subMonths(3),
            'contract_end_date' => now()->subMonth(),
            'contract_status' => ContractStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->get('/admin/clients?tab=contracts')
            ->assertOk();

        $this->assertDatabaseHas('contracts', [
            'id' => $contract->id,
            'contract_status' => ContractStatus::Expired->value,
        ]);
    }

    public function test_future_contracts_become_to_be_contracted(): void
    {
        $admin = $this->user();
        $client = $this->client();
        $contract = $this->contract($client, [
            'contract_start_date' => now()->addMonth(),
            'contract_end_date' => now()->addMonths(3),
            'contract_status' => ContractStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->get('/admin/clients?tab=contracts')
            ->assertOk();

        $this->assertDatabaseHas('contracts', [
            'id' => $contract->id,
            'contract_status' => ContractStatus::ToBeContracted->value,
        ]);
    }

    public function test_manual_archived_and_cancelled_statuses_are_preserved(): void
    {
        $client = $this->client();

        $archived = $this->contract($client, [
            'contract_name' => 'Archived Contract',
            'contract_start_date' => now()->subMonths(3),
            'contract_end_date' => now()->subMonth(),
            'contract_status' => ContractStatus::Archived->value,
        ]);

        $cancelled = $this->contract($client, [
            'contract_name' => 'Cancelled Contract',
            'contract_start_date' => now()->subMonths(3),
            'contract_end_date' => now()->subMonth(),
            'contract_status' => ContractStatus::Cancelled->value,
        ]);

        $this->artisan('contracts:sync-statuses')
            ->expectsOutputToContain('0 updated')
            ->assertSuccessful();

        $this->assertDatabaseHas('contracts', [
            'id' => $archived->id,
            'contract_status' => ContractStatus::Archived->value,
        ]);
        $this->assertDatabaseHas('contracts', [
            'id' => $cancelled->id,
            'contract_status' => ContractStatus::Cancelled->value,
        ]);
    }

    public function test_expiring_soon_status_is_preserved_until_the_contract_expires(): void
    {
        $admin = $this->user();
        $client = $this->client();
        $contract = $this->contract($client, [
            'contract_end_date' => now()->addWeeks(2),
            'contract_status' => ContractStatus::ExpiringSoon->value,
        ]);

        $this->actingAs($admin)
            ->get('/admin/clients?tab=contracts')
            ->assertOk();

        $this->assertDatabaseHas('contracts', [
            'id' => $contract->id,
            'contract_status' => ContractStatus::ExpiringSoon->value,
        ]);
    }

    public function test_sync_command_updates_contract_statuses(): void
    {
        $client = $this->client();
        $contract = $this->contract($client, [
            'contract_end_date' => now()->subDay(),
            'contract_status' => ContractStatus::Active->value,
        ]);

        $this->artisan('contracts:sync-statuses')
            ->expectsOutputToContain('1 updated')
            ->assertSuccessful();

        $this->assertDatabaseHas('contracts', [
            'id' => $contract->id,
            'contract_status' => ContractStatus::Expired->value,
        ]);
    }

    public function test_admin_can_view_the_contract_edit_page(): void
    {
        $admin = $this->user();
        $client = $this->client();
        $contract = $this->contract($client, ['contract_name' => 'Editable Contract']);

        $this->actingAs($admin)
            ->get(route('admin.contracts.edit', $contract))
            ->assertOk()
            ->assertViewIs('admin.contracts.edit')
            ->assertSee('Editable Contract');
    }

    public function test_admin_can_update_a_contract_and_status_is_recomputed(): void
    {
        $admin = $this->user();
        $client = $this->client();
        $contract = $this->contract($client);

        $this->actingAs($admin)
            ->put(route('admin.contracts.update', $contract), [
                'contract_name' => 'Updated Contract',
                'contract_start_date' => now()->addMonth()->format('Y-m-d'),
                'contract_end_date' => now()->addMonths(4)->format('Y-m-d'),
                'contract_value' => 7500,
            ])
            ->assertRedirect(route('admin.clients.show', $client));

        $this->assertDatabaseHas('contracts', [
            'id' => $contract->id,
            'contract_name' => 'Updated Contract',
            'contract_status' => ContractStatus::ToBeContracted->value,
            'contract_value' => 7500,
        ]);
    }

    public function test_creating_a_contract_derives_status_from_its_dates(): void
    {
        $admin = $this->user();
        $client = $this->client();

        $this->actingAs($admin)
            ->post(route('admin.contracts.store'), [
                'client_id' => $client->id,
                'contract_name' => 'Past Contract',
                'contract_start_date' => now()->subMonths(3)->format('Y-m-d'),
                'contract_end_date' => now()->subMonth()->format('Y-m-d'),
                'contract_value' => 1200,
            ])
            ->assertRedirect(route('admin.clients.show', $client));

        $this->assertDatabaseHas('contracts', [
            'contract_name' => 'Past Contract',
            'contract_status' => ContractStatus::Expired->value,
        ]);
    }

    public function test_billing_officer_cannot_edit_or_update_contracts(): void
    {
        $billing = $this->user(UserRole::BillingOfficer);
        $client = $this->client();
        $contract = $this->contract($client);

        $this->actingAs($billing)
            ->get(route('admin.contracts.edit', $contract))
            ->assertForbidden();

        $this->actingAs($billing)
            ->put(route('admin.contracts.update', $contract), [
                'contract_name' => 'Hacked Contract',
                'contract_value' => 1,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('contracts', [
            'id' => $contract->id,
            'contract_name' => $contract->contract_name,
        ]);
    }
}
