<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Client;
use App\Models\JobOrder;
use App\Models\SiteInspection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrintPdfTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserRole $role, string $username): User
    {
        return User::create([
            'username' => $username,
            'email' => "{$username}@vermex.test",
            'password' => 'password',
            'first_name' => ucfirst($username),
            'last_name' => 'Tester',
            'role' => $role->value,
            'status' => 'active',
        ]);
    }

    private function inspection(User $technician): SiteInspection
    {
        $client = Client::create([
            'client_name' => 'Print Client',
            'first_name' => 'Test',
            'last_name' => 'Client',
            'phone_number' => '09000000000',
            'street_address' => '123 Main St',
            'barangay' => 'Matina',
            'city' => 'Davao City',
            'client_type' => 'Commercial',
            'status' => 'active',
        ]);

        return SiteInspection::create([
            'client_id' => $client->id,
            'technician_id' => $technician->id,
            'client_name' => $client->client_name,
            'service_address' => $client->address,
            'inspection_status' => 'Inspection Complete',
            'inspection_date' => today(),
            'conditions_json' => [],
            'findings_json' => [],
        ]);
    }

    public function test_admin_inspection_show_exposes_print_and_pdf_hooks(): void
    {
        $admin = $this->user(UserRole::Admin, 'admin');
        $technician = $this->user(UserRole::FieldTechnician, 'tech');
        $inspection = $this->inspection($technician);

        $response = $this->actingAs($admin)
            ->get("/admin/inspections/{$inspection->id}")
            ->assertOk();

        $response->assertSee('id="printable-report"', false);
        $response->assertSee('downloadPdf(', false);
        $response->assertSee('js/vendor/html2canvas-pro.min.js', false);
        $response->assertSee('js/vendor/jspdf.umd.min.js', false);
    }

    public function test_report_views_expose_pdf_download_without_a_print_button(): void
    {
        $admin = $this->user(UserRole::Admin, 'admin');
        $billing = $this->user(UserRole::BillingOfficer, 'billing');

        foreach (['/admin/reports', '/billing/reports'] as $path) {
            $account = $path === '/admin/reports' ? $admin : $billing;

            $response = $this->actingAs($account)->get($path)->assertOk();

            $response->assertSee('id="printable-report"', false);
            $response->assertSee('Download PDF');
            $response->assertDontSee('onclick="window.print()"', false);
            $response->assertSee('downloadPdf(', false);
            $response->assertSee('js/vendor/html2canvas-pro.min.js', false);
            $response->assertSee('js/vendor/jspdf.umd.min.js', false);
        }
    }

    public function test_job_order_views_expose_a_printable_pdf_document(): void
    {
        $admin = $this->user(UserRole::Admin, 'admin');
        $technician = $this->user(UserRole::FieldTechnician, 'tech');

        $client = Client::create([
            'client_name' => 'PDF Job Client',
            'first_name' => 'Test',
            'last_name' => 'Client',
            'phone_number' => '09000000000',
            'street_address' => '123 Main St',
            'barangay' => 'Matina',
            'city' => 'Davao City',
            'client_type' => 'Commercial',
            'status' => 'active',
        ]);

        $job = JobOrder::create([
            'client_id' => $client->id,
            'technician_id' => $technician->id,
            'client_name' => $client->client_name,
            'service_address' => $client->address,
            'service_type' => 'General pest control',
            'scheduled_date' => today(),
            'service_window' => '09:00–10:30',
            'priority' => 'Standard',
            'route_status' => 'Scheduled',
        ]);

        $detail = $this->actingAs($admin)->get("/field/job-orders/{$job->id}")->assertOk();
        $detail->assertSee('id="printable-job-order"', false);
        $detail->assertSee("downloadPdf('printable-job-order'", false);
        $detail->assertSee('Download PDF');
        $detail->assertSee('Vermex Pest Solutions');
        $detail->assertSee($client->client_name);

        $this->actingAs($admin)
            ->get("/admin/job-orders/{$job->id}/edit")
            ->assertOk()
            ->assertSee('id="printable-job-order"', false)
            ->assertSee('Download PDF');
    }

    public function test_pdf_libraries_are_vendored_locally(): void
    {
        $html2canvas = public_path('js/vendor/html2canvas-pro.min.js');
        $jspdf = public_path('js/vendor/jspdf.umd.min.js');

        $this->assertFileExists($html2canvas);
        $this->assertGreaterThan(100_000, filesize($html2canvas));
        $this->assertFileExists($jspdf);
        $this->assertGreaterThan(200_000, filesize($jspdf));
    }
}
