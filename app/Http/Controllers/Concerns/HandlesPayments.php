<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Support\XlsxWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

trait HandlesPayments
{
    /**
     * Route name prefix shared by the admin and billing ledgers.
     */
    abstract protected function paymentRouteBase(): string;

    public function index(Request $request, PaymentService $payments)
    {
        Gate::authorize('view-any-payment');

        $filters = $payments->filtersFrom($request);
        $contracts = $payments->eligibleContracts();

        return view('payments.index', [
            'payments' => $payments->paginate($filters),
            'metrics' => $payments->metrics($filters),
            'contracts' => $contracts,
            'contractOptions' => $contracts->mapWithKeys(fn ($contract) => [
                $contract->id => sprintf(
                    '[#CONTRACT-%04d] %s — %s (Bal: ₱%s)',
                    $contract->id,
                    $contract->client?->client_name ?? 'N/A',
                    $contract->contract_name,
                    number_format($contract->final_balance, 2),
                ),
            ])->all(),
            'contractBalances' => $contracts->mapWithKeys(fn ($contract) => [
                (string) $contract->id => round($contract->final_balance, 2),
            ])->all(),
            'filters' => $filters,
            'routeBase' => $this->paymentRouteBase(),
            'methodOptions' => $payments->methodOptions(),
            'typeOptions' => $payments->typeOptions(),
        ]);
    }

    public function export(Request $request, PaymentService $payments)
    {
        Gate::authorize('view-any-payment');

        $filters = $payments->filtersFrom($request);

        $rows = [[
            'Reference',
            'Payment date',
            'Client',
            'Contract',
            'Contract value (PHP)',
            'Payment type',
            'Method',
            'Amount paid (PHP)',
            'Remaining balance (PHP)',
            'Reference no.',
            'Remarks',
            'Logged by',
        ]];

        foreach ($payments->exportRows($filters) as $payment) {
            $contract = $payment->contract;

            $rows[] = [
                '#PAY-'.str_pad((string) $payment->id, 4, '0', STR_PAD_LEFT),
                $payment->payment_date?->format('Y-m-d H:i') ?? '',
                $contract?->client?->client_name ?? '',
                $contract?->contract_name ?? 'General',
                round((float) ($contract?->contract_value ?? 0), 2),
                $payment->payment_type?->value ?? '',
                $payment->payment_method?->value ?? '',
                round((float) $payment->amount_paid, 2),
                round((float) ($contract?->final_balance ?? 0), 2),
                $payment->reference_number ?? '',
                $payment->remarks ?? '',
                $payment->user?->full_name ?? 'System',
            ];
        }

        $filename = 'vermex-payments-'.now()->format('Ymd-His').'.xlsx';

        return response(XlsxWriter::build($rows, 'Payments'), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0, must-revalidate',
        ]);
    }

    public function store(StorePaymentRequest $request, PaymentService $payments)
    {
        Gate::authorize('create', Payment::class);

        $payment = $payments->record($request->validated(), $request->user());

        return redirect()
            ->route($this->paymentRouteBase())
            ->with('success', 'Payment of ₱'.number_format((float) $payment->amount_paid, 2).' recorded.');
    }
}
