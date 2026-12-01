<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerDocument;
use App\Services\SequenceService;
use App\Support\ActivityLogger;
use App\Support\Pages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Customer::class);
        $sort = in_array($request->input('sort'), ['full_name', 'customer_code', 'registered_at', 'type', 'city'], true)
            ? $request->input('sort')
            : 'registered_at';
        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

        $customers = Customer::query()
            ->search($request->string('q')->toString())
            ->when($request->input('type'), fn ($query, $type) => $query->where('type', $type))
            ->when($request->input('country'), fn ($query, $country) => $query->where('country', $country))
            ->when(! in_array($request->input('state'), ['all', 'archived'], true), fn ($query) => $query->notArchived())
            ->when($request->input('state'), fn ($query, $state) => $query->subscriptionState($state))
            ->with(['subscriptions' => fn ($query) => $query->with('plan')->latest('end_date')])
            ->orderBy($sort, $direction)
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return Inertia::render('Customers/Index', [
            'filters' => $request->only(['q', 'type', 'state', 'country', 'sort', 'direction', 'per_page']),
            'countries' => Customer::query()->whereNotNull('country')->distinct()->orderBy('country')->pluck('country'),
            'customers' => Pages::map($customers, fn (Customer $customer) => $this->summary($customer)),
        ]);
    }

    public function options(Request $request)
    {
        $this->authorize('viewAny', Customer::class);
        $term = $request->string('q')->toString();

        return Customer::query()
            ->notArchived()
            ->search($term)
            ->orderBy('full_name')
            ->limit(20)
            ->get()
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'label' => $customer->customer_code.' · '.$customer->displayName(),
                'type' => $customer->type,
            ]);
    }

    public function create()
    {
        $this->authorize('create', Customer::class);

        return Inertia::render('Customers/Form', ['customer' => null]);
    }

    public function store(CustomerRequest $request, SequenceService $sequences)
    {
        $customer = new Customer($request->safe()->except('photo'));
        $customer->customer_code = $sequences->next('customer');
        $customer->save();
        $this->storePhoto($request, $customer);
        ActivityLogger::log('customer.created', __('activity.customer_created', ['name' => $customer->displayName()]), $customer);

        return redirect()->route('customers.show', $customer)->with('success', __('customers.saved'));
    }

    public function show(Request $request, Customer $customer)
    {
        $this->authorize('view', $customer);
        $customer->load(['documents.uploader', 'creator']);

        return Inertia::render('Customers/Show', [
            'tab' => $request->string('tab', 'overview')->toString(),
            'customer' => $this->detail($customer),
            'subscriptions' => Pages::map(
                $customer->subscriptions()->with('plan')->latest('start_date')->paginate(8, ['*'], 'subscriptions_page')->withQueryString(),
                fn ($subscription) => app(SubscriptionController::class)->card($subscription)
            ),
            'invoices' => Pages::map(
                $customer->invoices()->latest('invoice_date')->paginate(8, ['*'], 'invoices_page')->withQueryString(),
                fn ($invoice) => app(InvoiceController::class)->card($invoice)
            ),
            'payments' => Pages::map(
                $customer->payments()->with('method')->latest('payment_date')->paginate(8, ['*'], 'payments_page')->withQueryString(),
                fn ($payment) => app(PaymentController::class)->card($payment)
            ),
            'activities' => Pages::map(
                ActivityLog::query()->where('subject_type', Customer::class)->where('subject_id', $customer->id)->latest()->paginate(8, ['*'], 'activity_page')->withQueryString(),
                fn (ActivityLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'created_at' => $log->created_at?->toIso8601String(),
                ]
            ),
        ]);
    }

    public function edit(Customer $customer)
    {
        $this->authorize('update', $customer);

        return Inertia::render('Customers/Form', ['customer' => $this->detail($customer)]);
    }

    public function update(CustomerRequest $request, Customer $customer)
    {
        $customer->fill($request->safe()->except('photo'))->save();
        $this->storePhoto($request, $customer);
        ActivityLogger::log('customer.updated', __('activity.customer_updated', ['name' => $customer->displayName()]), $customer);

        return redirect()->route('customers.show', $customer)->with('success', __('customers.saved'));
    }

    public function archive(Customer $customer)
    {
        $this->authorize('archive', $customer);
        $customer->forceFill([
            'archived_at' => $customer->archived_at ? null : now(),
        ])->save();
        ActivityLogger::log(
            $customer->archived_at ? 'customer.archived' : 'customer.restored',
            __($customer->archived_at ? 'activity.customer_archived' : 'activity.customer_restored', ['name' => $customer->displayName()]),
            $customer
        );

        return back()->with('success', __('customers.saved'));
    }

    public function photo(Customer $customer)
    {
        $this->authorize('view', $customer);
        abort_unless($customer->photo_path && Storage::disk('local')->exists($customer->photo_path), 404);

        return Storage::disk('local')->response($customer->photo_path);
    }

    public function storeDocument(Request $request, Customer $customer)
    {
        abort_unless($request->user()->hasPermission('customers.documents'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
        ]);
        $file = $request->file('file');
        $path = $file->store('customers/'.$customer->id.'/documents', 'local');
        $document = $customer->documents()->create([
            'title' => $data['title'],
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);
        ActivityLogger::log('customer.document_uploaded', __('activity.document_uploaded', ['name' => $document->title]), $customer);

        return back()->with('success', __('customers.document_saved'));
    }

    public function downloadDocument(Customer $customer, CustomerDocument $document)
    {
        abort_unless($document->customer_id === $customer->id, 404);
        abort_unless(request()->user()->hasPermission('customers.documents') || request()->user()->hasPermission('customers.view'), 403);
        abort_unless(Storage::disk('local')->exists($document->path), 404);
        $name = str_replace(['"', "\r", "\n", '/', '\\'], '', $document->original_name);

        return Storage::disk('local')->download($document->path, $name);
    }

    public function destroyDocument(Customer $customer, CustomerDocument $document)
    {
        abort_unless($document->customer_id === $customer->id, 404);
        abort_unless(request()->user()->hasPermission('customers.documents'), 403);
        Storage::disk('local')->delete($document->path);
        $document->delete();
        ActivityLogger::log('customer.document_deleted', __('activity.document_deleted', ['name' => $document->title]), $customer);

        return back()->with('success', __('customers.document_deleted'));
    }

    private function storePhoto(Request $request, Customer $customer): void
    {
        if (! $request->hasFile('photo')) {
            return;
        }

        if ($customer->photo_path) {
            Storage::disk('local')->delete($customer->photo_path);
        }

        $customer->forceFill([
            'photo_path' => $request->file('photo')->store('customers/'.$customer->id, 'local'),
        ])->save();
    }

    private function summary(Customer $customer): array
    {
        $current = $customer->subscriptions
            ->first(fn ($subscription) => $subscription->calculatedStatus() !== 'cancelled')
            ?? $customer->subscriptions->first();

        return [
            'id' => $customer->id,
            'customer_code' => $customer->customer_code,
            'type' => $customer->type,
            'name' => $customer->displayName(),
            'full_name' => $customer->full_name,
            'company_name' => $customer->company_name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'city' => $customer->city,
            'country' => $customer->country,
            'registered_at' => $customer->registered_at?->toDateString(),
            'archived' => $customer->archived_at !== null,
            'photo_url' => $customer->photo_path ? route('customers.photo', $customer) : null,
            'subscription_status' => $current?->calculatedStatus(),
            'plan' => $current?->plan?->name(),
        ];
    }

    private function detail(Customer $customer): array
    {
        return [
            ...$this->summary($customer->loadMissing('subscriptions.plan')),
            'whatsapp' => $customer->whatsapp,
            'address' => $customer->address,
            'notes' => $customer->notes,
            'outstanding' => $customer->outstandingBalance(),
            'created_by' => $customer->creator?->name,
            'documents' => $customer->relationLoaded('documents') ? $customer->documents->map(fn (CustomerDocument $document) => [
                'id' => $document->id,
                'title' => $document->title,
                'name' => $document->original_name,
                'size' => $document->size,
                'created_at' => $document->created_at?->toDateString(),
                'uploader' => $document->uploader?->name,
                'url' => route('customers.documents.download', [$customer, $document]),
            ])->all() : [],
        ];
    }
}
