<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Models\Contract;
use DateTimeInterface;
use Illuminate\Support\Carbon;

class ContractStatusService
{
    /**
     * Statuses that are set deliberately and must never be overwritten by
     * date-based detection.
     *
     * @var array<int, ContractStatus>
     */
    private const MANUAL_STATUSES = [
        ContractStatus::Archived,
        ContractStatus::Cancelled,
    ];

    /**
     * Derive the status a contract should have, based on its dates.
     *
     * Archived and cancelled contracts keep their manual status. A contract
     * marked as expiring soon keeps that flag until it actually expires.
     */
    public function statusForDates(
        DateTimeInterface|string|null $start,
        DateTimeInterface|string|null $end,
        ?ContractStatus $current = null,
    ): ContractStatus {
        if ($current !== null && in_array($current, self::MANUAL_STATUSES, true)) {
            return $current;
        }

        $start = $start ? Carbon::parse($start)->startOfDay() : null;
        $end = $end ? Carbon::parse($end)->endOfDay() : null;
        $today = Carbon::today();

        if ($end !== null && $today->greaterThan($end)) {
            return ContractStatus::Expired;
        }

        if ($start !== null && $today->lessThan($start)) {
            return ContractStatus::ToBeContracted;
        }

        if ($start === null && $end === null) {
            return ContractStatus::ToBeContracted;
        }

        if ($current === ContractStatus::ExpiringSoon) {
            return ContractStatus::ExpiringSoon;
        }

        return ContractStatus::Active;
    }

    /**
     * Recompute one contract's status. Returns true when it changed.
     */
    public function sync(Contract $contract): bool
    {
        $status = $this->statusForDates(
            $contract->contract_start_date,
            $contract->contract_end_date,
            $contract->contract_status,
        );

        if ($contract->contract_status === $status) {
            return false;
        }

        $contract->contract_status = $status;
        $contract->save();

        return true;
    }

    /**
     * Recompute every contract's status. Returns the number that changed.
     */
    public function syncAll(): int
    {
        $changed = 0;

        Contract::query()
            ->whereNotIn('contract_status', array_map(
                fn (ContractStatus $status) => $status->value,
                self::MANUAL_STATUSES,
            ))
            ->chunkById(200, function ($contracts) use (&$changed) {
                foreach ($contracts as $contract) {
                    if ($this->sync($contract)) {
                        $changed++;
                    }
                }
            });

        return $changed;
    }
}
