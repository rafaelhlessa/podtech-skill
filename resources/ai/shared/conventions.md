# Engineering Conventions

These conventions define how Laravel projects are structured, how business logic
is implemented, how performance is handled, and how security is enforced.

They are designed to ensure consistency, scalability, testability, and effective
AI-assisted development.

---

## Architectural Principles

- Controllers are thin.
- All business logic lives in Actions (Use Cases).
- Actions never return HTTP responses.
- Actions may throw domain exceptions.
- HTTP translation happens in the global Exception Handler.
- Requests validate, normalize input, and expose typed getters.
- All API responses use Laravel Resources.
- Models represent persistence, not behavior orchestration.
- Side effects (emails, notifications, logs) belong to Events and Listeners — never inline in Actions.
- Method names, database columns, tables, and variables are named in English.

---

## Layer Responsibilities

### Routes
- Define HTTP entry points.
- Do not contain logic.

### Controllers
- Receive Requests.
- Call Actions.
- Return Resources.
- Never contain business rules.

```php
class InvoiceController extends Controller
{
    public function __construct(private CreateInvoiceAction $action) {}

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $invoice = $this->action->execute($request);
        return response()->json(new InvoiceResource($invoice), 201);
    }
}
```

### Requests
- Validate input.
- Normalize data.
- Expose typed getters.
- Declare authorization via `authorize()`.
- Do not contain business logic.

```php
class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Invoice::class);
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'due_date'  => ['required', 'date', 'after:today'],
            'items'     => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
        ];
    }
}
```

### DTOs and Value Objects (Recommendation)
- Recommended when the project already uses DTOs/VOs.
- If the project does not use DTOs, keep using Requests + typed getters.
- Consider introducing DTOs when:
  - input/output is complex,
  - data is reused across Actions,
  - or validation/transformation grows too much inside the Request.

### Actions (Use Cases)
- Contain business rules.
- Orchestrate models, events, jobs, and repositories.
- Return domain objects or collections.
- Throw domain exceptions when rules are violated.
- Do not know anything about HTTP.
- Use `DB::transaction()` for multi-step writes.

```php
class CreateInvoiceAction
{
    public function execute(StoreInvoiceRequest $request): Invoice
    {
        return DB::transaction(function () use ($request) {
            $invoice = Invoice::create(Arr::except($request->validated(), ['items']));
            $invoice->items()->createMany($request->validated()['items']);
            event(new InvoiceCreated($invoice));
            return $invoice->load('items.product');
        });
    }
}
```

### Resources
- Define the API contract.
- Control output shape.
- Hide internal model structure.
- Use `whenLoaded()` for relationships — never trigger N+1.

```php
class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'number'     => $this->number,
            'status'     => $this->status,
            'total'      => $this->total,
            'due_date'   => $this->due_date->toDateString(),
            'client'     => new ClientResource($this->whenLoaded('client')),
            'items'      => InvoiceItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
```

### Exceptions
- Represent domain errors.
- Extend a base `DomainException`.
- Are mapped to HTTP responses in the Handler.

---

## Performance

### Eager Loading — mandatory

Never trigger N+1. Always declare eager loads explicitly.

```php
// ❌ N+1
$invoices = Invoice::all();
foreach ($invoices as $invoice) { echo $invoice->client->name; }

// ✅ Correct
Invoice::with(['client:id,name', 'items.product'])->get();
```

### Pagination — always required for lists

```php
Invoice::with('client')
    ->orderByDesc('created_at')
    ->paginate(request('per_page', 15));
```

### Selective columns

```php
Invoice::select(['id', 'number', 'total', 'status', 'client_id'])
    ->with(['client:id,name'])
    ->whereStatus('pending')
    ->get();
```

### Aggregations in the database, not PHP

```php
$total = Invoice::where('client_id', $id)->sum('total');
$count = Invoice::where('status', 'pending')->count();
```

### Cache for expensive computations

```php
$stats = Cache::remember("client:{$id}:stats", now()->addHour(), function () use ($id) {
    return Invoice::where('client_id', $id)
        ->selectRaw('COUNT(*) as total, SUM(amount) as revenue')
        ->first();
});

// Invalidate with tags when data changes
Cache::tags(["client:{$id}"])->flush();
```

### Jobs for side effects and heavy processing

Always move to background:
- Email / notifications
- PDF / report generation
- External API calls
- File processing

```php
ProcessInvoicePdf::dispatch($invoice)->onQueue('reports');
SendInvoiceEmail::dispatch($invoice)->delay(now()->addSeconds(10));
```

---

## Security

### Authorization — always explicit

```php
// In Request
public function authorize(): bool
{
    return $this->user()->can('create', Invoice::class);
}

// In Action or Controller when needed
$this->authorize('update', $invoice);
```

### Sensitive data — hide and encrypt

```php
// In Model
protected $hidden = ['password', 'remember_token', 'api_key'];

protected $casts = [
    'metadata' => 'encrypted:array',
    'tax_id'   => 'encrypted',
];
```

### Resources — expose minimum necessary

```php
'email' => $this->when($request->user()->isAdmin(), $this->email),
```

---

## Decoupling

- Use **Events/Listeners** for side effects (email, Telegram, logs, audit).
- Prefer **constructor injection** over `app()` / `resolve()`.
- Avoid `static` and `Facade` calls inside Actions and Services that need testing.

```php
// ✅ Events decouple the Action from side effects
event(new InvoiceWasCreated($invoice));
// Listeners: SendInvoiceEmail, NotifyAccountingSystem, AuditLog
```

---

## Database

See `database.md` for full modeling conventions.

Short rules:
- Schema is the source of truth.
- Actions never assume schema — they rely on models.
- Foreign keys always have explicit constraints and cascade rules.
- Monetary values use `decimal`, never `float`.
- Indexes are defined at creation time, not added later.

---

## Testing Strategy

- Actions are tested with unit tests.
- Controllers/Endpoints are tested with feature tests.
- Resources are validated via JSON assertions.
- Pest is the standard testing framework.

See `testing.md` for full strategy.

---

## Golden Rules

- No business logic in Controllers.
- No HTTP concerns in Actions.
- No N+1 queries — always eager load.
- No silent failures — domain errors use exceptions.
- No raw model output — always go through Resources.
- Side effects in Events/Listeners, not inline.
