<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\SequenceService;
use App\Services\SubscriptionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        if (Customer::query()->exists()) {
            return;
        }

        $actor = User::query()->where('email', env('ADMIN_EMAIL', 'admin@example.com'))->firstOrFail();
        $plans = SubscriptionPlan::query()->get()->keyBy('slug');
        $cash = PaymentMethod::query()->where('code', 'cash')->firstOrFail();
        $bank = PaymentMethod::query()->where('code', 'bank_transfer')->firstOrFail();
        $subscriptions = app(SubscriptionService::class);
        $invoices = app(InvoiceService::class);
        $payments = app(PaymentService::class);
        $sequences = app(SequenceService::class);
        $today = Carbon::today();

        $sara = $this->customer($sequences, $actor, [
            'type' => 'individual',
            'full_name' => 'Sara Ahmadi',
            'phone' => '+93 700 111 001',
            'whatsapp' => '+93 700 111 001',
            'email' => 'sara.ahmadi@example.com',
            'country' => 'Afghanistan',
            'city' => 'Kabul',
            'address' => 'Kart-e-Char, Kabul',
            'registered_at' => $today->copy()->subDays(12)->toDateString(),
            'notes' => 'Prefers WhatsApp reminders.',
        ]);
        $partial = $subscriptions->create([
            'customer_id' => $sara->id,
            'plan_id' => $plans['business']->id,
            'billing_cycle' => 'monthly',
            'start_date' => $today->copy()->subDays(10)->toDateString(),
            'discount' => '10.00',
            'generate_invoice' => true,
        ], $actor);
        $payments->record([
            'invoice_id' => $partial->invoices()->first()->id,
            'payment_method_id' => $cash->id,
            'payment_date' => $today->toDateString(),
            'amount' => '40.00',
            'reference_number' => 'CASH-SARA-1',
            'notes' => 'Partial cash payment',
            'idempotency_key' => 'demo-sara-partial',
        ], $actor);

        $kabul = $this->customer($sequences, $actor, [
            'type' => 'corporate',
            'full_name' => 'Lina Karimi',
            'company_name' => 'Kabul Tech LLC',
            'phone' => '+93 700 222 002',
            'email' => 'billing@kabultech.example',
            'country' => 'Afghanistan',
            'city' => 'Kabul',
            'address' => 'Shahr-e-Naw, Kabul',
            'registered_at' => $today->copy()->subMonths(8)->toDateString(),
        ]);
        $paid = $subscriptions->create([
            'customer_id' => $kabul->id,
            'plan_id' => $plans['enterprise']->id,
            'billing_cycle' => 'yearly',
            'start_date' => $today->copy()->subMonths(2)->toDateString(),
            'price' => '1800.00',
            'generate_invoice' => true,
        ], $actor);
        $paidInvoice = $paid->invoices()->first();
        $payments->record([
            'invoice_id' => $paidInvoice->id,
            'payment_method_id' => $bank->id,
            'payment_date' => $today->copy()->subDays(3)->toDateString(),
            'amount' => (string) $paidInvoice->balance,
            'reference_number' => 'WIRE-KABUL-100',
            'idempotency_key' => 'demo-kabul-full',
        ], $actor);

        $omar = $this->customer($sequences, $actor, [
            'type' => 'individual',
            'full_name' => 'Omar Wardak',
            'phone' => '+93 700 333 003',
            'email' => 'omar.wardak@example.com',
            'country' => 'Afghanistan',
            'city' => 'Kandahar',
            'registered_at' => $today->copy()->subMonths(4)->toDateString(),
            'notes' => 'Expired subscription. Software access stays enabled.',
        ]);
        $expired = $subscriptions->create([
            'customer_id' => $omar->id,
            'plan_id' => $plans['normal']->id,
            'billing_cycle' => 'monthly',
            'start_date' => $today->copy()->subMonths(2)->startOfMonth()->toDateString(),
            'generate_invoice' => true,
        ], $actor);
        $expired->invoices()->first()->forceFill([
            'invoice_date' => $today->copy()->subDays(40)->toDateString(),
            'due_date' => $today->copy()->subDays(20)->toDateString(),
        ])->save();

        $herat = $this->customer($sequences, $actor, [
            'type' => 'corporate',
            'full_name' => 'Farid Amini',
            'company_name' => 'Herat Logistics',
            'phone' => '+93 700 444 004',
            'email' => 'accounts@heratlogistics.example',
            'country' => 'Afghanistan',
            'city' => 'Herat',
            'address' => 'Industrial Park, Herat',
            'registered_at' => $today->copy()->subMonths(3)->toDateString(),
        ]);
        $installmentSubscription = $subscriptions->create([
            'customer_id' => $herat->id,
            'plan_id' => $plans['business']->id,
            'billing_cycle' => 'quarterly',
            'start_date' => $today->copy()->subDays(5)->toDateString(),
            'generate_invoice' => true,
        ], $actor);
        $installmentInvoice = $installmentSubscription->invoices()->first();
        $invoices->schedule($installmentInvoice, 3, $today->copy()->subDays(40), 'monthly');
        $first = $installmentInvoice->fresh()->installments()->orderBy('sequence')->first();
        $payments->record([
            'invoice_id' => $installmentInvoice->id,
            'payment_method_id' => $bank->id,
            'payment_date' => $first->due_date->toDateString(),
            'amount' => (string) $first->amount,
            'reference_number' => 'HERAT-INST-1',
            'idempotency_key' => 'demo-herat-installment',
        ], $actor);

        $laila = $this->customer($sequences, $actor, [
            'type' => 'individual',
            'full_name' => 'Laila Noori',
            'phone' => '+93 700 555 005',
            'email' => 'laila.noori@example.com',
            'country' => 'Afghanistan',
            'city' => 'Mazar-i-Sharif',
            'registered_at' => $today->toDateString(),
        ]);
        $subscriptions->create([
            'customer_id' => $laila->id,
            'plan_id' => $plans['normal']->id,
            'billing_cycle' => 'monthly',
            'start_date' => $today->copy()->addDays(20)->toDateString(),
            'generate_invoice' => true,
            'invoice_as_draft' => true,
        ], $actor);

        $ariana = $this->customer($sequences, $actor, [
            'type' => 'corporate',
            'full_name' => 'Zahra Sadat',
            'company_name' => 'Ariana Media',
            'phone' => '+93 700 666 006',
            'email' => 'finance@arianamedia.example',
            'country' => 'Afghanistan',
            'city' => 'Kabul',
            'registered_at' => $today->copy()->subMonths(6)->toDateString(),
        ]);
        $cancelled = $subscriptions->create([
            'customer_id' => $ariana->id,
            'plan_id' => $plans['business']->id,
            'billing_cycle' => 'monthly',
            'start_date' => $today->copy()->subDays(15)->toDateString(),
            'generate_invoice' => true,
        ], $actor);
        $subscriptions->cancel($cancelled, 'Customer requested cancellation before renewal.', $actor);

        $yusuf = $this->customer($sequences, $actor, [
            'type' => 'individual',
            'full_name' => 'Yusuf Karimi',
            'phone' => '+93 700 777 007',
            'email' => 'yusuf.karimi@example.com',
            'country' => 'Afghanistan',
            'city' => 'Jalalabad',
            'registered_at' => $today->copy()->subYear()->toDateString(),
        ]);
        $previous = $subscriptions->create([
            'customer_id' => $yusuf->id,
            'plan_id' => $plans['normal']->id,
            'billing_cycle' => 'yearly',
            'start_date' => $today->copy()->subMonths(13)->toDateString(),
            'generate_invoice' => true,
        ], $actor);
        $subscriptions->change($previous, [
            'plan_id' => $plans['business']->id,
            'billing_cycle' => 'yearly',
            'renewal_mode' => 'from_expiration',
            'discount' => '0',
            'generate_invoice' => true,
        ], $actor);

        $najib = $this->customer($sequences, $actor, [
            'type' => 'individual',
            'full_name' => 'Najib Saleh',
            'phone' => '+93 700 888 008',
            'email' => 'najib.saleh@example.com',
            'country' => 'Afghanistan',
            'city' => 'Kabul',
            'registered_at' => $today->copy()->subMonths(10)->toDateString(),
            'notes' => 'Archived after closing the office.',
        ]);
        $najib->forceFill(['archived_at' => now()])->save();
    }

    private function customer(SequenceService $sequences, User $actor, array $data): Customer
    {
        return Customer::query()->create($data + [
            'customer_code' => $sequences->next('customer'),
            'created_by' => $actor->id,
        ]);
    }
}
