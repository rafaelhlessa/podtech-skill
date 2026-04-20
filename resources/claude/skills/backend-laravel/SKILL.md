---
name: backend-laravel
description: >
  Apply for ALL Laravel/PHP backend tasks. Triggers when creating or modifying
  controllers, actions, requests, services, jobs, queues, APIs, middlewares,
  policies, resources, events, listeners, or any server-side logic.
  Also triggers for code reviews, refactoring, N+1 problems, performance issues,
  security concerns, caching, queues, or any mention of "boas práticas backend",
  "código limpo", "refatorar", "otimizar", "segurança", "cache", "filas", "jobs".
  Use proactively — always write backend code that follows PodTech standards
  without being asked.
---

# Backend Laravel — PodTech Standards

## Source of Truth

When working in a project with PodTech conventions installed, read the reference
files in `.ai/upstream/` **before generating any code**. They contain the full
patterns with examples.

**Files to read:**
- `.ai/upstream/conventions.md` — Architecture, layers, performance, security
- `.ai/upstream/database.md` — Migrations, indexes, constraints
- `.ai/upstream/exceptions.md` — Domain exception handling
- `.ai/upstream/phpdocs.md` — Documentation conventions
- `.ai/upstream/testing.md` — Testing strategy
- `.ai/upstream/crud.md` — CRUD implementation
- `.ai/upstream/resources.md` — API Resources
- `.ai/local/overrides.md` — Project-specific rules (highest priority)

If the project does not have `.ai/upstream/`, apply the embedded standards below.

---

## Architecture

```
Controller → FormRequest → Action (Use Case) → Model
                                            ↘ Event → Listener (side effects)
                                            ↘ Job (async)
```

- **Controller**: receives Request, calls Action, returns Resource
- **FormRequest**: validation + authorization (`authorize()`)
- **Action**: business logic, DB::transaction for writes, throws domain exceptions
- **Resource**: defines API output contract — never return raw models
- **Events/Listeners**: email, notifications, audit logs, integrations

```php
// Controller — thin
class InvoiceController extends Controller
{
    public function __construct(private CreateInvoiceAction $action) {}

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $invoice = $this->action->execute($request);
        return response()->json(new InvoiceResource($invoice), 201);
    }
}

// Action — business logic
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

## Performance Rules

```php
// Eager loading — always mandatory
Invoice::with(['client:id,name', 'items.product'])->paginate(15);

// Pagination — mandatory on all lists
Invoice::with('client')->orderByDesc('created_at')->paginate(request('per_page', 15));

// Cache for expensive data
$stats = Cache::remember("client:{$id}:stats", now()->addHour(), fn() =>
    Invoice::where('client_id', $id)->selectRaw('COUNT(*) as total, SUM(amount) as revenue')->first()
);

// Jobs for side effects
ProcessInvoicePdf::dispatch($invoice)->onQueue('reports');
```

## Security Rules

```php
// FormRequest: validation + authorization together
public function authorize(): bool { return $this->user()->can('create', Invoice::class); }

// Policies: always check before mutating
$this->authorize('update', $invoice);

// Resources: expose minimum necessary
'email' => $this->when($request->user()->isAdmin(), $this->email),

// Models: hide sensitive fields
protected $hidden = ['password', 'api_key'];
protected $casts = ['tax_id' => 'encrypted'];
```

## Checklist

- [ ] Controller has no business logic
- [ ] FormRequest has validation + authorization
- [ ] Action uses DB::transaction for writes
- [ ] Eager loading on all queries with relationships
- [ ] Pagination on all list endpoints
- [ ] Side effects in Events/Listeners or Jobs
- [ ] Cache for expensive computed data
- [ ] Policy checked before mutations
- [ ] Resource used for all output — no raw models
- [ ] Sensitive data in `$hidden` or `encrypted` cast
