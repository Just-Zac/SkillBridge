<?php

namespace App\Services;

use App\Models\EscrowLedger;
use App\Models\Milestone;
use App\Models\MilestonePayment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class EscrowService
{
    /**
     * Fund a milestone into escrow, recording ledger entries and creating/updating
     * the MilestonePayment state to 'escrow_held'.
     */
    public function fundMilestone(Milestone $milestone, ?float $amount = null, ?int $payerId = null, ?int $payeeId = null): MilestonePayment
    {
        return DB::transaction(function () use ($milestone, $amount, $payerId, $payeeId) {
            $milestone->loadMissing('project');

            $resolvedAmount = $amount !== null ? round($amount, 2) : round((float) $milestone->amount, 2);
            if ($resolvedAmount <= 0) {
                throw new InvalidArgumentException('Escrow funding amount must be greater than zero.');
            }

            [$resolvedPayerId, $resolvedPayeeId] = $this->resolveParties($milestone, $payerId, $payeeId);

            $payment = MilestonePayment::where('milestone_id', $milestone->id)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($payment && in_array($payment->status, ['escrow_held', 'released'], true)) {
                throw new RuntimeException("Milestone payment cannot be funded from status [{$payment->status}].");
            }

            // Record initial deposit and escrow hold on the immutable ledger
            EscrowLedger::create([
                'project_id' => $milestone->project_id,
                'milestone_id' => $milestone->id,
                'payer_id' => $resolvedPayerId,
                'payee_id' => $resolvedPayeeId,
                'amount' => $resolvedAmount,
                'type' => 'deposit',
                'status' => 'completed',
            ]);

            $holdLedger = EscrowLedger::create([
                'project_id' => $milestone->project_id,
                'milestone_id' => $milestone->id,
                'payer_id' => $resolvedPayerId,
                'payee_id' => $resolvedPayeeId,
                'amount' => $resolvedAmount,
                'type' => 'hold',
                'status' => 'held',
            ]);

            $now = now();

            if ($payment) {
                $payment->update([
                    'escrow_ledger_id' => $holdLedger->id,
                    'amount' => $resolvedAmount,
                    'status' => 'escrow_held',
                    'funded_at' => $now,
                    'released_at' => null,
                ]);

                return $payment->fresh();
            }

            return MilestonePayment::create([
                'escrow_ledger_id' => $holdLedger->id,
                'milestone_id' => $milestone->id,
                'amount' => $resolvedAmount,
                'status' => 'escrow_held',
                'funded_at' => $now,
                'released_at' => null,
            ]);
        });
    }

    /**
     * Release held escrow funds to the payee and mark the payment as 'released'.
     */
    public function releaseMilestone(Milestone $milestone, ?int $payerId = null, ?int $payeeId = null): MilestonePayment
    {
        return DB::transaction(function () use ($milestone, $payerId, $payeeId) {
            $milestone->loadMissing('project');

            $payment = MilestonePayment::where('milestone_id', $milestone->id)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $payment || $payment->status !== 'escrow_held') {
                $currentStatus = $payment?->status ?? 'missing';
                throw new RuntimeException("Only payments in [escrow_held] status can be released (current: [{$currentStatus}]).");
            }

            [$resolvedPayerId, $resolvedPayeeId] = $this->resolveParties($milestone, $payerId, $payeeId);
            $amount = round((float) $payment->amount, 2);

            $releaseLedger = EscrowLedger::create([
                'project_id' => $milestone->project_id,
                'milestone_id' => $milestone->id,
                'payer_id' => $resolvedPayerId,
                'payee_id' => $resolvedPayeeId,
                'amount' => $amount,
                'type' => 'release',
                'status' => 'completed',
            ]);

            $payment->update([
                'escrow_ledger_id' => $releaseLedger->id,
                'status' => 'released',
                'released_at' => now(),
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Refund held escrow funds back to the payer and mark the payment as 'refunded'.
     */
    public function refundMilestone(Milestone $milestone, ?int $payerId = null, ?int $payeeId = null): MilestonePayment
    {
        return DB::transaction(function () use ($milestone, $payerId, $payeeId) {
            $milestone->loadMissing('project');

            $payment = MilestonePayment::where('milestone_id', $milestone->id)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $payment || $payment->status !== 'escrow_held') {
                $currentStatus = $payment?->status ?? 'missing';
                throw new RuntimeException("Only payments in [escrow_held] status can be refunded (current: [{$currentStatus}]).");
            }

            [$resolvedPayerId, $resolvedPayeeId] = $this->resolveParties($milestone, $payerId, $payeeId);
            $amount = round((float) $payment->amount, 2);

            $refundLedger = EscrowLedger::create([
                'project_id' => $milestone->project_id,
                'milestone_id' => $milestone->id,
                'payer_id' => $resolvedPayerId,
                'payee_id' => $resolvedPayeeId,
                'amount' => $amount,
                'type' => 'refund',
                'status' => 'completed',
            ]);

            $payment->update([
                'escrow_ledger_id' => $refundLedger->id,
                'status' => 'refunded',
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Resolve payer (client) and payee (freelancer) user IDs.
     *
     * @return array{0: int, 1: int}
     */
    private function resolveParties(Milestone $milestone, ?int $payerId, ?int $payeeId): array
    {
        $project = $milestone->project;

        $resolvedPayerId = $payerId
            ?? ($project?->client_id ?? $project?->user_id ?? null);

        $resolvedPayeeId = $payeeId
            ?? ($project?->freelancer_id ?? $project?->contractor_id ?? null);

        if (! $resolvedPayerId || ! $resolvedPayeeId) {
            throw new RuntimeException('Unable to resolve payer or payee user IDs for milestone escrow operation.');
        }

        return [(int) $resolvedPayerId, (int) $resolvedPayeeId];
    }
}