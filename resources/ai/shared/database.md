# Database Modeling Conventions

A well-modeled database is the foundation of a reliable system.
Design it right the first time — migrations are code, and schema drift is debt.

---

## Naming Conventions

```
Tables:        plural, snake_case          → clients, invoices, invoice_items
FK columns:    {singular_model}_id         → client_id, invoice_id, user_id
Indexes:       idx_{table}_{column(s)}     → idx_invoices_client_id
Unique:        uniq_{table}_{column(s)}    → uniq_users_email
Pivot tables:  {table_a}_{table_b}         → invoice_product (alphabetical)
Timestamps:    created_at, updated_at      (Laravel standard)
Soft delete:   deleted_at
```

All names in **English** (snake_case).

---

## Migration Structure

Every migration follows this pattern:

```php
Schema::create('invoices', function (Blueprint $table) {
    $table->id();

    // Foreign keys with explicit constraints
    $table->foreignId('client_id')
          ->constrained('clients')
          ->restrictOnDelete();     // Cannot delete a client that has invoices

    $table->foreignId('created_by')
          ->constrained('users')
          ->restrictOnDelete();

    // Entity fields
    $table->string('number', 20)->unique();
    $table->enum('status', ['draft', 'pending', 'paid', 'cancelled'])->default('draft');
    $table->decimal('subtotal', 12, 2)->default(0);
    $table->decimal('tax', 12, 2)->default(0);
    $table->decimal('total', 12, 2)->default(0);
    $table->date('due_date');
    $table->date('paid_at')->nullable();
    $table->text('notes')->nullable();

    $table->timestamps();
    $table->softDeletes();          // when applicable

    // Indexes at the end, always
    $table->index('status');
    $table->index('due_date');
    $table->index(['client_id', 'status']);      // composite for frequent filters
    $table->index(['created_at', 'status']);      // for period dashboards
});
```

The `down()` method must always be implemented correctly.

---

## Foreign Keys and Cascade Rules

Choose the cascade rule intentionally:

```php
// Child cannot exist without parent → CASCADE DELETE
$table->foreignId('invoice_id')
      ->constrained()
      ->cascadeOnDelete();          // invoice items disappear with the invoice

// Child can exist, but must not delete parent → RESTRICT
$table->foreignId('client_id')
      ->constrained()
      ->restrictOnDelete();         // cannot delete a client with invoices

// Audit / history → SET NULL
$table->foreignId('deleted_by')->nullable()
      ->constrained('users')
      ->nullOnDelete();
```

**Never leave foreign keys without an explicit cascade rule.**

---

## Indexing Strategy

### Always index

| Situation | Example |
|---|---|
| Foreign keys | `client_id`, `user_id`, `created_by` |
| Frequent WHERE filters | `status`, `type`, `active` |
| Frequent ORDER BY | `created_at`, `due_date`, `sequence` |
| Unique searches | `cpf`, `cnpj`, `email`, `number` |
| Frequent GROUP BY | `category_id`, `month`, `year` |

### Composite indexes — column order matters

Put the highest-cardinality column **first**:

```php
// ✅ client_id has high cardinality — better selectivity
$table->index(['client_id', 'status']);

// ❌ status has few unique values — poor selectivity first
$table->index(['status', 'client_id']);
```

### Do not over-index

- Maximum 6-8 indexes per table.
- Indexes cost on INSERT/UPDATE/DELETE.
- Isolated low-cardinality columns (booleans) rarely benefit from their own index.

---

## Data Types

```php
// Monetary — NEVER float (precision loss)
$table->decimal('amount', 12, 2);       // up to 9,999,999,999.99

// Brazilian documents — digits only, no formatting
$table->char('cpf', 11);
$table->char('cnpj', 14);
$table->char('cep', 8);

// Fixed-value fields — enum is safer than string
$table->enum('status', ['active', 'inactive', 'suspended']);

// Structured JSON
$table->json('metadata')->nullable();

// Dates
$table->date('birth_date');             // date only
$table->datetime('confirmed_at');       // date + time
$table->timestamp('processed_at');      // with timezone awareness

// Text
$table->text('description')->nullable();   // unlimited
$table->string('title', 255);             // bounded
```

---

## Pivot Tables

```php
Schema::create('invoice_tags', function (Blueprint $table) {
    $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
    $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
    $table->primary(['invoice_id', 'tag_id']);   // composite PK
    // No timestamps on simple pivots
});
```

---

## Checklist Before Delivering a Migration

- [ ] All `foreignId` have `constrained()` with explicit cascade rule
- [ ] Monetary columns use `decimal`, not `float`
- [ ] Index on every FK
- [ ] Indexes on frequent filter/sort columns
- [ ] Composite indexes for the most common combined filters
- [ ] Enum for fields with fixed values
- [ ] `nullable()` explicit on optional columns
- [ ] `down()` implemented correctly
- [ ] Column names in snake_case (English)
- [ ] `->comment()` on non-obvious columns
