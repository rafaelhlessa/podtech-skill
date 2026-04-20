---
name: backend-laravel
description: >
  Apply this skill for ALL backend development tasks in Laravel/PHP applications.
  Triggers when the user asks to create controllers, services, repositories, jobs, queues,
  APIs, middlewares, policies, form requests, or any server-side logic. Also triggers
  for code reviews, refactoring, performance problems (N+1, slow queries, memory leaks),
  security concerns (authorization, validation, data exposure), or any mention of
  "boas práticas", "código limpo", "refatorar", "otimizar", "performance backend",
  "segurança", "cache", "filas", "jobs". Use proactively even when not explicitly asked —
  always write backend code that follows these standards.
---

# Backend Laravel — Boas Práticas

## Princípios Fundamentais

Todo código backend deve seguir:
- **Responsabilidade Única (SRP)**: cada classe faz uma coisa só
- **Código limpo e legível**: nomes expressivos, sem abreviações crípticas
- **Modularidade**: lógica de negócio isolada de infra e apresentação
- **Fail fast**: valide cedo, retorne cedo, evite aninhamento profundo

---

## Arquitetura e Organização

### Camadas obrigatórias

```
Controller → FormRequest → Service → Repository → Model
                                  ↘ Job/Event (side effects)
```

- **Controller**: só orquestra — recebe request, chama service, retorna response
- **FormRequest**: toda validação e autorização aqui, nunca no controller
- **Service**: lógica de negócio pura, sem dependência de HTTP
- **Repository**: abstração de queries complexas; use Eloquent direto para queries simples
- **Model**: relacionamentos, scopes, casts — sem lógica de negócio

### Exemplo de controller correto

```php
class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $service) {}

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $invoice = $this->service->create($request->validated());
        return response()->json(new InvoiceResource($invoice), 201);
    }
}
```

### Exemplo de service correto

```php
class InvoiceService
{
    public function create(array $data): Invoice
    {
        return DB::transaction(function () use ($data) {
            $invoice = Invoice::create(Arr::except($data, ['items']));
            $invoice->items()->createMany($data['items']);
            event(new InvoiceCreated($invoice));
            return $invoice->load('items');
        });
    }
}
```

---

## Performance

### Eager Loading — sempre obrigatório

```php
// ❌ Errado — N+1
$invoices = Invoice::all();
foreach ($invoices as $invoice) {
    echo $invoice->client->name; // query por item
}

// ✅ Correto
$invoices = Invoice::with(['client', 'items.product'])->get();
```

### Queries otimizadas

```php
// Selecione apenas o necessário
Invoice::select(['id', 'total', 'status', 'client_id'])
    ->with(['client:id,name,email'])
    ->whereStatus('pending')
    ->get();

// Use whereHas com subquery em vez de carregar relacionamento
Invoice::whereHas('items', fn($q) => $q->where('product_id', $id))->get();

// Aggregations no banco, não no PHP
$total = Invoice::where('client_id', $id)->sum('total');
```

### Paginação

```php
// Sempre paginar listas
$invoices = Invoice::with('client')
    ->orderByDesc('created_at')
    ->paginate(request('per_page', 15));

// Para performance máxima em conjuntos grandes
$invoices = Invoice::cursorPaginate(50);
```

### Cache

```php
// Cache de dados calculados/agregados
$stats = Cache::remember("client:{$clientId}:stats", now()->addHour(), function () use ($clientId) {
    return Invoice::where('client_id', $clientId)
        ->selectRaw('COUNT(*) as total, SUM(amount) as revenue')
        ->first();
});

// Invalidar com tags quando dados mudam
Cache::tags(["client:{$clientId}"])->flush();
```

---

## Jobs e Filas

Sempre mover para background:
- Envio de e-mail / notificações
- Geração de PDF / relatórios
- Integrações externas (APIs de terceiros)
- Processamento de arquivos

```php
// Despachar job, não executar inline
ProcessInvoicePdf::dispatch($invoice)->onQueue('reports');
SendInvoiceEmail::dispatch($invoice)->delay(now()->addSeconds(10));
```

---

## Segurança

### Validação (FormRequest)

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
            'client_id'      => ['required', 'integer', 'exists:clients,id'],
            'due_date'       => ['required', 'date', 'after:today'],
            'items'          => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
            'items.*.price'      => ['required', 'numeric', 'min:0'],
        ];
    }
}
```

### Autorização (Policies)

```php
// Sempre verificar autorização — nunca confiar só no front
$this->authorize('update', $invoice);

// Em policy
public function update(User $user, Invoice $invoice): bool
{
    return $user->id === $invoice->created_by
        || $user->hasRole('admin');
}
```

### Dados sensíveis

```php
// Ocultar campos sensíveis nos models
protected $hidden = ['password', 'remember_token', 'api_key'];

// Cast para tipos seguros
protected $casts = [
    'metadata' => 'encrypted:array',
    'tax_id'   => 'encrypted',
];

// Resources: nunca expor mais do que necessário
class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'    => $this->id,
            'name'  => $this->name,
            'email' => $this->when($request->user()->isAdmin(), $this->email),
        ];
    }
}
```

---

## Redução de Acoplamento

- Use **Events/Listeners** para side effects (email, log, notificação)
- Use **interfaces** em services injetados nos controllers
- Evite `static` e `Facade` dentro de services testáveis
- Prefira **injeção de dependência** via construtor ao `app()` manual

```php
// ❌ Acoplado
class InvoiceService
{
    public function create(array $data): Invoice
    {
        Mail::to($data['email'])->send(new InvoiceCreated());
        Telegram::notify("Nova fatura criada");
        // ...
    }
}

// ✅ Desacoplado
class InvoiceService
{
    public function create(array $data): Invoice
    {
        $invoice = Invoice::create($data);
        event(new InvoiceWasCreated($invoice)); // listeners cuidam do resto
        return $invoice;
    }
}
```

---

## Checklist antes de entregar código backend

- [ ] Controller sem lógica de negócio
- [ ] FormRequest com validação e autorização
- [ ] Eager loading em todas as queries com relacionamentos
- [ ] Paginação em todas as listagens
- [ ] Dados sensíveis ocultos / criptografados
- [ ] Side effects em jobs ou listeners
- [ ] Cache para dados calculados/agregados pesados
- [ ] Policy registrada e verificada
- [ ] Nenhum dado retornado sem Resource/Transformer
