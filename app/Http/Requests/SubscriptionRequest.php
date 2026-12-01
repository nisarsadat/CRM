<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('subscription') ? 'subscriptions.renew' : 'subscriptions.create';

        return (bool) $this->user()?->hasPermission($permission);
    }

    public function rules(): array
    {
        return [
            'customer_id' => [$this->route('subscription') ? 'nullable' : 'required', 'exists:customers,id'],
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'billing_cycle' => ['required', 'in:monthly,quarterly,yearly'],
            'start_date' => ['required_unless:renewal_mode,from_expiration', 'nullable', 'date'],
            'renewal_mode' => ['nullable', 'in:from_expiration,custom'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'generate_invoice' => ['nullable', 'boolean'],
            'invoice_as_draft' => ['nullable', 'boolean'],
        ];
    }
}
