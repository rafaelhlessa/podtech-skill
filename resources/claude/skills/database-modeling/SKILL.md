---
name: database-modeling
description: >
  Apply for ALL database tasks. Triggers when creating or reviewing migrations,
  defining table structures, adding indexes, writing raw SQL, designing schemas,
  modeling relationships, or diagnosing slow queries. Also triggers for any
  mention of "migration", "tabela", "banco de dados", "índice", "index",
  "foreign key", "relacionamento", "constraint", "query lenta", "N+1",
  "schema", "modelagem", "integridade referencial", or any request to create
  or optimize database structures. Every migration must follow PodTech standards
  without being asked.
---

# Database — PodTech Modeling Standards

## Source of Truth

When working in a project with PodTech conventions installed, read
`.ai/upstream/database.md` **before generating any migration or schema change**.

If the project does not have `.ai/upstream/`, apply the embedded standards below.

---

## Naming

```
Tables:      plural, snake_case       → clients, invoices, invoice_items
FKs:         {singular}_id            → client_id, invoice_id
Indexes:     idx_{table}_{column(s)}  → idx_invoices_client_id
Unique:      uniq_{table}_{column(s)} → uniq_users_email
Pivot:       {table_a}_{table_b}      → invoice_product (alphabetical)
```

All names in English.

## Migration Template

```php
Schema::create('invoices', function (Blueprint $table) {
    $table->id();

    $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
    $table->foreignId('created_by')->constrained('users')->restrictOnDelete();

    $table->string('number', 20)->unique();
    $table->enum('status', ['draft', 'pending', 'paid', 'cancelled'])->default('draft');
    $table->decimal('subtotal', 12, 2)->default(0);
    $table->decimal('total', 12, 2)->default(0);
    $table->date('due_date');
    $table->date('paid_at')->nullable();
    $table->text('notes')->nullable();

    $table->timestamps();
    $table->softDeletes();

    // Indexes — always at the end
    $table->index('status');
    $table->index('due_date');
    $table->index(['client_id', 'status']);
    $table->index(['created_at', 'status']);
});
```

## Cascade Rules

```php
// Child cannot exist without parent → CASCADE
$table->foreignId('invoice_id')->constrained()->cascadeOnDelete();

// Child can exist, cannot delete parent → RESTRICT
$table->foreignId('client_id')->constrained()->restrictOnDelete();

// Audit / history → SET NULL
$table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
```

## Index Strategy

Always index: foreign keys, frequent WHERE filters, ORDER BY columns, unique searches.

Highest-cardinality column **first** in composite indexes:
```php
$table->index(['client_id', 'status']); // ✅ client_id first — high cardinality
$table->index(['status', 'client_id']); // ❌ status first — low cardinality
```

## Correct Data Types

```php
$table->decimal('amount', 12, 2);   // monetary — NEVER float
$table->char('cpf', 11);            // digits only, no formatting
$table->char('cnpj', 14);
$table->char('cep', 8);
$table->enum('status', [...]);       // fixed-value fields
$table->date('birth_date');          // date only
$table->datetime('confirmed_at');    // date + time
```

## Pivot Tables

```php
Schema::create('invoice_tags', function (Blueprint $table) {
    $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
    $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
    $table->primary(['invoice_id', 'tag_id']); // composite PK, no auto-increment
});
```

## Checklist

- [ ] All foreignId have constrained() + explicit cascade
- [ ] Monetary columns use decimal, not float
- [ ] Index on every FK
- [ ] Indexes on frequent filter and sort columns
- [ ] Composite indexes for common combined filters
- [ ] Enum for fixed-value fields
- [ ] nullable() explicit on optional columns
- [ ] down() implemented correctly
- [ ] snake_case English names
