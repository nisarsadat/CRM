<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\NotificationGenerator;
use App\Services\PaymentService;
use App\Services\PlanService;
use App\Services\SubscriptionService;
use App\Support\Money;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        $this->admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_subscription_dates_status_and_access_stay_accurate(): void
    {
        $customer = $this->customer('Amina Karimi');
        $plan = SubscriptionPlan::query()->where('slug', 'business')->firstOrFail();
        $start = Carbon::today()->subMonthsNoOverflow(2)->startOfDay();

        $subscription = app(SubscriptionService::class)->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'start_date' => $start->toDateString(),
            'price' => '120.50',
            'discount' => '20.50',
            'generate_invoice' => true,
        ], $this->admin);

        $this->assertSame($start->toDateString(), $subscription->start_date->toDateString());
        $this->assertSame(Subscription::endDateFor($start, 'monthly')->toDateString(), $subscription->end_date->toDateString());
        $this->assertSame('100.00', Money::normalize($subscription->total));
        $this->assertSame('expired', $subscription->calculatedStatus());
        $this->assertTrue($subscription->software_access_enabled);
        $this->assertSame(0, $subscription->remainingDays());
        $this->assertSame('INV-'.now()->year.'-000001', $subscription->invoices()->first()->invoice_number);
    }

    public function test_renewal_preserves_history_and_blocks_overlap(): void
    {
        $service = app(SubscriptionService::class);
        $customer = $this->customer('Herat Logistics');
        $plan = SubscriptionPlan::query()->where('slug', 'normal')->firstOrFail();
        $original = $service->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'yearly',
            'start_date' => Carbon::today()->subMonthsNoOverflow(14)->toDateString(),
            'generate_invoice' => false,
        ], $this->admin);

        $renewed = $service->change($original, [
            'plan_id' => $plan->id,
            'billing_cycle' => 'yearly',
            'renewal_mode' => 'from_expiration',
            'price' => '290.00',
            'discount' => '0',
            'generate_invoice' => false,
        ], $this->admin);

        $original->refresh();
        $this->assertSame($original->id, $renewed->renewed_from_id);
        $this->assertTrue($renewed->start_date->equalTo($original->end_date->copy()->addDay()));
        $this->assertSame('renewal', $renewed->change_type);
        $this->assertDatabaseHas('subscription_renewals', ['subscription_id' => $renewed->id, 'timing' => 'on_time']);

        $this->expectException(ValidationException::class);
        $service->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'start_date' => $renewed->start_date->toDateString(),
            'generate_invoice' => false,
        ], $this->admin);
    }

    public function test_early_renewal_shortens_previous_without_deleting_it(): void
    {
        $service = app(SubscriptionService::class);
        $customer = $this->customer('Noor Clinic');
        $normal = SubscriptionPlan::query()->where('slug', 'normal')->firstOrFail();
        $enterprise = SubscriptionPlan::query()->where('slug', 'enterprise')->firstOrFail();
        $current = $service->create([
            'customer_id' => $customer->id,
            'plan_id' => $normal->id,
            'billing_cycle' => 'yearly',
            'start_date' => Carbon::today()->subMonthsNoOverflow(2)->toDateString(),
            'generate_invoice' => false,
        ], $this->admin);
        $originalEnd = $current->end_date->toDateString();
        $newStart = Carbon::today()->addDays(10)->toDateString();

        $upgrade = $service->change($current, [
            'plan_id' => $enterprise->id,
            'billing_cycle' => 'yearly',
            'renewal_mode' => 'custom',
            'start_date' => $newStart,
            'generate_invoice' => false,
        ], $this->admin);

        $current->refresh();
        $this->assertSame($originalEnd, $current->original_end_date->toDateString());
        $this->assertSame(Carbon::parse($newStart)->subDay()->toDateString(), $current->end_date->toDateString());
        $this->assertSame('upgrade', $upgrade->change_type);
        $this->assertTrue($current->exists);
    }

    public function test_plan_price_change_does_not_rewrite_subscription_or_invoice(): void
    {
        $plan = SubscriptionPlan::query()->where('slug', 'business')->firstOrFail();
        $subscription = app(SubscriptionService::class)->create([
            'customer_id' => $this->customer('Sara Mohammadi')->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'start_date' => Carbon::today()->toDateString(),
            'generate_invoice' => true,
        ], $this->admin);

        app(PlanService::class)->setPrice($plan, 'monthly', '150.00', $this->admin);

        $this->assertSame('99.00', Money::normalize($subscription->fresh()->price));
        $this->assertSame('99.00', Money::normalize($subscription->invoices()->first()->items()->first()->unit_price));
        $this->assertSame('150.00', Money::normalize($plan->fresh()->priceFor('monthly')->price));
        $this->assertSame(2, $plan->prices()->where('billing_cycle', 'monthly')->count());
    }

    public function test_partial_payment_installments_and_immutable_invoice(): void
    {
        $invoice = app(SubscriptionService::class)->create([
            'customer_id' => $this->customer('Balkh Traders', 'corporate')->id,
            'plan_id' => SubscriptionPlan::query()->where('slug', 'enterprise')->first()->id,
            'billing_cycle' => 'yearly',
            'start_date' => Carbon::today()->subYear()->toDateString(),
            'discount' => '0',
            'generate_invoice' => true,
        ], $this->admin)->invoices()->first();

        app(InvoiceService::class)->schedule($invoice, 3, Carbon::today()->subDays(40), 'monthly');
        $first = $invoice->fresh()->installments()->orderBy('sequence')->first();

        $payment = app(PaymentService::class)->record([
            'invoice_id' => $invoice->id,
            'payment_method_id' => \App\Models\PaymentMethod::query()->where('code', 'cash')->first()->id,
            'payment_date' => Carbon::today()->toDateString(),
            'amount' => $first->amount,
            'idempotency_key' => 'pay-1',
            'reference_number' => 'BANK-100',
        ], $this->admin);

        $again = app(PaymentService::class)->record([
            'invoice_id' => $invoice->id,
            'payment_method_id' => $payment->payment_method_id,
            'payment_date' => Carbon::today()->toDateString(),
            'amount' => $first->amount,
            'idempotency_key' => 'pay-1',
        ], $this->admin);

        $this->assertSame($payment->id, $again->id);
        $this->assertSame(1, Payment::query()->count());

        $invoice->refresh();
        $this->assertSame(Money::normalize($first->amount), Money::normalize($invoice->paid_amount));
        $this->assertSame('partially_paid', $invoice->calculatedStatus());
        $this->assertSame('paid', $invoice->installments()->orderBy('sequence')->first()->calculatedStatus());
        $this->assertSame('overdue', $invoice->installments()->orderBy('sequence')->skip(1)->first()->calculatedStatus());

        $this->expectException(ValidationException::class);
        app(InvoiceService::class)->updateDraft($invoice, [
            'customer_id' => $invoice->customer_id,
            'invoice_date' => $invoice->invoice_date->toDateString(),
            'due_date' => $invoice->due_date->toDateString(),
            'discount' => '0',
            'items' => [[
                'description' => 'Changed',
                'quantity' => 1,
                'unit_price' => 1,
            ]],
        ], $this->admin);
    }

    public function test_notifications_are_not_duplicated(): void
    {
        app(SubscriptionService::class)->create([
            'customer_id' => $this->customer('Yusuf Ahmadi')->id,
            'plan_id' => SubscriptionPlan::query()->where('slug', 'normal')->first()->id,
            'billing_cycle' => 'yearly',
            'start_date' => Carbon::today()->subYear()->addDays(7)->toDateString(),
            'generate_invoice' => true,
        ], $this->admin);

        $generator = app(NotificationGenerator::class);
        $first = $generator->generate();
        $second = $generator->generate();

        $this->assertGreaterThan(0, $first);
        $this->assertSame(0, $second);
    }

    public function test_duplicate_reference_and_second_invoice_are_rejected(): void
    {
        $subscription = app(SubscriptionService::class)->create([
            'customer_id' => $this->customer('Lina Wardak')->id,
            'plan_id' => SubscriptionPlan::query()->where('slug', 'normal')->first()->id,
            'billing_cycle' => 'monthly',
            'start_date' => Carbon::today()->toDateString(),
            'generate_invoice' => true,
        ], $this->admin);
        $invoice = $subscription->invoices()->first();
        $method = \App\Models\PaymentMethod::query()->where('code', 'bank_transfer')->first()->id;

        app(PaymentService::class)->record([
            'invoice_id' => $invoice->id,
            'payment_method_id' => $method,
            'payment_date' => Carbon::today()->toDateString(),
            'amount' => '10.00',
            'reference_number' => 'REF-9',
            'idempotency_key' => 'a',
        ], $this->admin);

        try {
            app(PaymentService::class)->record([
                'invoice_id' => $invoice->id,
                'payment_method_id' => $method,
                'payment_date' => Carbon::today()->toDateString(),
                'amount' => '10.00',
                'reference_number' => 'REF-9',
                'idempotency_key' => 'b',
            ], $this->admin);
            $this->fail('Duplicate reference was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reference_number', $exception->errors());
        }

        try {
            app(InvoiceService::class)->createFromSubscription($subscription, $this->admin);
            $this->fail('Duplicate invoice was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('subscription_id', $exception->errors());
        }

        $this->assertSame(1, Invoice::query()->count());
    }

    private function customer(string $name, string $type = 'individual'): \App\Models\Customer
    {
        return \App\Models\Customer::query()->create([
            'customer_code' => app(\App\Services\SequenceService::class)->next('customer'),
            'type' => $type,
            'full_name' => $name,
            'company_name' => $type === 'corporate' ? $name : null,
            'phone' => '0700000000',
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
            'country' => 'Afghanistan',
            'city' => 'Kabul',
            'address' => 'District 10',
            'registered_at' => Carbon::today()->toDateString(),
            'created_by' => $this->admin->id,
        ]);
    }
}
