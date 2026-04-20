---
name: database-modeling
description: >
  Apply this skill for ALL database-related tasks. Triggers when creating or reviewing
  migrations, defining table structures, adding indexes, writing raw SQL, designing
  schemas, modeling relationships, or diagnosing slow queries. Also triggers for
  mentions of "migration", "tabela", "banco de dados", "índice", "index", "foreign key",
  "relacionamento", "constraint", "performance de query", "query lenta", "N+1",
  "schema", "modelagem", "integridade referencial", or any request to create or
  optimize database structures. Use proactively — every migration and schema must
  follow these standards without being asked.
---

# Banco de Dados — Modelagem e Performance

## Princípios Fundamentais

- **Integridade acima de tudo**: constraints e foreign keys sempre declaradas
- **Índices desde o início**: não corrija performance depois — projete bem
- **Nomes consistentes**: snake_case, plural para tabelas, singular para FKs
- **Migração é código**: versionada, reversível, sem `down()` vazio

---

## Convenções de Nomenclatura

```
Tabelas:          plural, snake_case          → clients, invoices, invoice_items
Colunas FK:       {singular_tabela}_id        → client_id, invoice_id, user_id
Índices:          idx_{tabela}_{coluna(s)}     → idx_invoices_client_id
Unique indexes:   uniq_{tabela}_{coluna(s)}   → uniq_users_email
Pivot tables:     {tabela_a}_{tabela_b}        → invoice_product (alfabética)
Timestamps:       created_at, updated_at       (padrão Laravel)
Soft delete:      deleted_at
```

---

## Estrutura de Migration Padrão

```php
Schema::create('invoices', function (Blueprint $table) {
    $table->id();

    // Chaves estrangeiras com constraint
    $table->foreignId('client_id')
          ->constrained('clients')
          ->cascadeOnDelete(); // ou restrictOnDelete()

    $table->foreignId('created_by')
          ->constrained('users')
          ->restrictOnDelete();

    // Dados da entidade
    $table->string('number', 20)->unique();
    $table->enum('status', ['draft', 'pending', 'paid', 'cancelled'])->default('draft');
    $table->decimal('subtotal', 12, 2)->default(0);
    $table->decimal('tax', 12, 2)->default(0);
    $table->decimal('total', 12, 2)->default(0);
    $table->date('due_date');
    $table->date('paid_at')->nullable();
    $table->text('notes')->nullable();

    $table->timestamps();
    $table->softDeletes(); // quando necessário

    // Índices ao final
    $table->index('status');
    $table->index('due_date');
    $table->index(['client_id', 'status']);        // composto para filtros frequentes
    $table->index(['created_at', 'status']);        // para dashboards por período
});
```

---

## Quando Adicionar Índices

### Sempre indexar

| Situação | Exemplo |
|----------|---------|
| Chaves estrangeiras | `client_id`, `user_id` |
| Colunas de filtro frequente | `status`, `type`, `active` |
| Colunas de ordenação frequente | `created_at`, `due_date` |
| Colunas de busca | `cpf`, `cnpj`, `email`, `number` |
| Colunas de agrupamento | `category_id`, `month`, `year` |

### Índices compostos — quando e como

```php
// Filtro composto frequente no WHERE
$table->index(['client_id', 'status']);

// Colocar a coluna de maior seletividade PRIMEIRO
// ❌ Errado — status tem poucos valores únicos
$table->index(['status', 'client_id']);

// ✅ Correto — client_id tem alta cardinalidade
$table->index(['client_id', 'status']);

// Covering index: inclui tudo que a query precisa
$table->index(['status', 'due_date', 'total']); // para relatório de inadimplência
```

### Não indexar em excesso

- Evitar mais de 6-8 índices por tabela
- Índices custam em `INSERT`/`UPDATE`/`DELETE`
- Nunca indexar colunas com baixa cardinalidade isoladas (ex: boolean `active`)

---

## Relacionamentos e Constraints

### Regras de cascade

```php
// Filho não pode existir sem pai → CASCADE DELETE
$table->foreignId('invoice_id')
      ->constrained()
      ->cascadeOnDelete(); // itens de fatura somem com a fatura

// Filho pode existir sozinho, mas não apagar pai → RESTRICT
$table->foreignId('client_id')
      ->constrained()
      ->restrictOnDelete(); // não apaga cliente com faturas

// Historico / auditoria → SET NULL
$table->foreignId('deleted_by')->nullable()
      ->constrained('users')
      ->nullOnDelete();
```

### Tabelas pivot (many-to-many)

```php
Schema::create('invoice_tags', function (Blueprint $table) {
    $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
    $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
    $table->primary(['invoice_id', 'tag_id']); // chave primária composta
    // NÃO adicionar timestamps em pivot simples
});
```

---

## Tipos de Dados Corretos

```php
// Valores monetários — NUNCA float
$table->decimal('amount', 12, 2);   // até 9.999.999.999,99

// Documentos — string com tamanho fixo
$table->char('cpf', 11);            // só dígitos, sem formatação
$table->char('cnpj', 14);
$table->char('cep', 8);

// Status / categorias — enum é mais seguro que string
$table->enum('status', ['active', 'inactive', 'suspended']);

// JSON estruturado
$table->json('metadata')->nullable();

// Texto longo
$table->text('description')->nullable();   // sem limite
$table->string('title', 255);              // limitado

// Datas
$table->date('birth_date');                // só data
$table->datetime('confirmed_at');          // data + hora
$table->timestamp('processed_at');         // com timezone awareness
```

---

## Performance de Queries

### Identifique colunas calculadas que se repetem

```php
// Coluna calculada frequente → persist no banco
$table->decimal('total', 12, 2)->default(0)
      ->comment('Calculado: subtotal + tax - discount');

// Não recalcule no PHP o que pode ser persistido
```

### Particionamento lógico de dados históricos

```php
// Separar dados ativos de históricos
Schema::create('invoices_archive', function (Blueprint $table) {
    // mesma estrutura de invoices
    // tabela separada para faturas > 2 anos
});
```

### Colunas desnormalizadas estratégicas

```php
// Quando o JOIN é caro e o dado raramente muda
$table->string('client_name')->nullable()
      ->comment('Cache de clients.name para relatórios');
```

---

## Checklist antes de entregar migration

- [ ] Todos os `foreignId` têm `constrained()` com cascade definido
- [ ] Colunas monetárias usam `decimal`, não `float`
- [ ] Índices nas FKs (o Laravel não cria automaticamente com `constrained()` no MySQL 8+)
- [ ] Índices nas colunas de filtro e ordenação frequentes
- [ ] Índices compostos para os filtros mais comuns da feature
- [ ] Enum para campos de status/tipo com valores fixos
- [ ] Nullable explícito nas colunas opcionais
- [ ] Método `down()` implementado corretamente
- [ ] `->comment()` em colunas não óbvias
- [ ] Nomes de tabela e coluna em snake_case
