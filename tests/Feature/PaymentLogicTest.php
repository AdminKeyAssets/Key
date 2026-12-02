<?php

namespace Tests\Feature;

use App\Modules\Asset\Helpers\UpdatePaymentsHelper;
use App\Modules\Asset\Helpers\UpdateRentalPaymentsHelper;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\Payment;
use App\Modules\Asset\Models\Rental;
use App\Modules\Asset\Models\RentalPaymentsHistory;
use App\Modules\Asset\Models\Tenant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PaymentLogicTest extends TestCase
{
    use DatabaseTransactions;

    private function assetWithRentals(int $months, float $rent): Asset
    {
        $asset = Asset::firstOrFail()->replicate();
        $asset->project_name = 'Payment logic '.uniqid();
        $asset->save();

        for ($i = 1; $i <= $months; $i++) {
            Rental::create([
                'number' => $i,
                'payment_date' => now()->addMonths($i)->toDateString(),
                'amount' => $rent,
                'left_amount' => $rent,
                'asset_id' => $asset->id,
            ]);
        }

        return $asset;
    }

    private function rentalPayment(Asset $asset, float $amount): RentalPaymentsHistory
    {
        $payment = RentalPaymentsHistory::create([
            'asset_id' => $asset->id,
            'date' => now()->toDateString(),
            'amount' => $amount,
            'currency' => 'USD',
            'status' => 1,
            'tenant_id' => Tenant::value('id') ?? $this->markTestSkipped('Test database needs a tenant.'),
        ]);
        app(UpdateRentalPaymentsHelper::class)->updateRentalPayments($asset, $amount, $payment);

        return $payment;
    }

    private function leftAmounts(Asset $asset): array
    {
        return $asset->rentals()->orderBy('number')->pluck('left_amount', 'number')->map(fn ($v) => (float) $v)->all();
    }

    public function test_increasing_a_rental_payment_keeps_month_numbers(): void
    {
        $asset = $this->assetWithRentals(4, 100);
        $this->rentalPayment($asset, 50);
        $payment = $this->rentalPayment($asset, 100);

        app(UpdateRentalPaymentsHelper::class)->recalculateRentalPaymentsAfterEdit($asset, $payment, 100, 250);

        $this->assertEquals([1 => 50, 2 => 100, 3 => 100], json_decode($payment->fresh()->applied_to_months, true));
        $this->assertSame([1 => 0.0, 2 => 0.0, 3 => 0.0, 4 => 100.0], $this->leftAmounts($asset));
    }

    public function test_reducing_a_rental_payment_edits_it_in_place(): void
    {
        $asset = $this->assetWithRentals(3, 100);
        $payment = $this->rentalPayment($asset, 250);

        app(UpdateRentalPaymentsHelper::class)->recalculateRentalPaymentsAfterEdit($asset, $payment, 250, 120);

        $this->assertSame(1, RentalPaymentsHistory::whereKey($payment->id)->count(), 'The payment record was replaced instead of edited.');
        $this->assertSame([1 => 0.0, 2 => 80.0, 3 => 100.0], $this->leftAmounts($asset));
    }

    public function test_deleting_a_payment_reopens_a_completed_installment(): void
    {
        $asset = Asset::firstOrFail()->replicate();
        $asset->project_name = 'Installment '.uniqid();
        $asset->agreement_status = 'Installments';
        $asset->save();
        foreach ([1, 2] as $n) {
            Payment::create(['number' => $n, 'payment_date' => now()->addMonths($n)->toDateString(), 'amount' => 100, 'left_amount' => 100, 'asset_id' => $asset->id]);
        }

        $helper = app(UpdatePaymentsHelper::class);
        $helper->updatePayments($asset, 200);
        $this->assertSame('Complete', $asset->fresh()->agreement_status);

        $helper->recalculatePaymentsAfterDeletion($asset->fresh(), 100);
        $this->assertSame('Installments', $asset->fresh()->agreement_status);
    }
}
