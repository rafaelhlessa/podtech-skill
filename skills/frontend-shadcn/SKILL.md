---
name: frontend-shadcn
description: >
  Apply this skill for ALL frontend UI development tasks. Triggers when building
  or refactoring Vue.js components, pages, layouts, dashboards, forms, tables,
  modals, sidebars, navigation, data visualizations, or any visual interface.
  Also triggers for mentions of "componente", "tela", "layout", "design", "UI",
  "interface", "formulário", "tabela", "dashboard", "responsivo", "shadcn",
  "shadcn-vue", "Tailwind", or any request to make screens "mais bonitos",
  "modernos", "limpos", or "elegantes". Use proactively — every frontend output
  must follow these design and architecture standards without being asked.
---

# Frontend — shadcn-vue + Design System

## Stack Base

- **Framework de componentes**: shadcn-vue (sempre preferir sobre componentes custom)
- **Estilização**: Tailwind CSS (utilitários) + CSS variables do shadcn para tokens
- **Framework JS**: Vue 3 com Composition API (`<script setup>`)
- **Router**: Vue Router com lazy loading de páginas
- **Estado**: Pinia para estado global; `ref`/`reactive` para estado local

---

## Princípios de Design

### Visual Identity
- **Limpo e minimalista**: espaço em branco generoso, hierarquia clara
- **Tipografia consistente**: escala definida (`text-sm`, `text-base`, `text-lg`, `text-xl`, `text-2xl`)
- **Cores semânticas**: usar variáveis CSS do shadcn (`--primary`, `--muted`, `--destructive`, `--accent`)
- **Bordas suaves**: `rounded-md` padrão, `rounded-lg` para cards, `rounded-xl` para modais
- **Sombras discretas**: `shadow-sm` para cards, evitar sombras pesadas

### Responsividade obrigatória
Todo componente deve funcionar em mobile, tablet e desktop:
```html
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
```

---

## Componentes shadcn-vue — Uso Correto

### Preferência de uso

| Necessidade         | Componente shadcn-vue           |
|--------------------|---------------------------------|
| Tabelas de dados   | `<DataTable>` + TanStack Table  |
| Formulários        | `<Form>` + vee-validate         |
| Diálogos/Modais    | `<Dialog>`, `<AlertDialog>`     |
| Navegação lateral  | `<Sheet>` para mobile           |
| Notificações       | `<Sonner>` (toasts)             |
| Seletores          | `<Select>`, `<Combobox>`        |
| Datas              | `<DatePicker>` + date-fns       |
| Abas               | `<Tabs>`                        |
| Tooltips           | `<Tooltip>`                     |
| Badges de status   | `<Badge variant="...">`         |
| Menus contextuais  | `<DropdownMenu>`                |

### Nunca criar do zero quando shadcn oferece o componente

```vue
<!-- ❌ Botão custom desnecessário -->
<button class="bg-blue-500 text-white px-4 py-2 rounded">Salvar</button>

<!-- ✅ Componente shadcn -->
<Button variant="default" size="sm">Salvar</Button>
<Button variant="outline">Cancelar</Button>
<Button variant="destructive">Excluir</Button>
```

---

## Layout de Páginas

### Estrutura padrão de página

```vue
<template>
  <div class="flex flex-col gap-6 p-6">
    <!-- Header da página -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-semibold tracking-tight">Faturas</h1>
        <p class="text-sm text-muted-foreground">
          Gerencie e acompanhe suas faturas
        </p>
      </div>
      <Button @click="openCreate">
        <PlusIcon class="mr-2 h-4 w-4" />
        Nova Fatura
      </Button>
    </div>

    <!-- Filtros / Busca -->
    <div class="flex items-center gap-3">
      <Input placeholder="Buscar..." class="max-w-sm" v-model="search" />
      <Select v-model="statusFilter">
        <SelectTrigger class="w-40">
          <SelectValue placeholder="Status" />
        </SelectTrigger>
        <SelectContent>
          <SelectItem value="all">Todos</SelectItem>
          <SelectItem value="pending">Pendente</SelectItem>
          <SelectItem value="paid">Pago</SelectItem>
        </SelectContent>
      </Select>
    </div>

    <!-- Conteúdo principal -->
    <Card>
      <CardContent class="p-0">
        <DataTable :columns="columns" :data="invoices" />
      </CardContent>
    </Card>
  </div>
</template>
```

### Cards de métricas / KPIs

```vue
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
  <Card v-for="metric in metrics" :key="metric.label">
    <CardHeader class="flex flex-row items-center justify-between pb-2">
      <CardTitle class="text-sm font-medium text-muted-foreground">
        {{ metric.label }}
      </CardTitle>
      <component :is="metric.icon" class="h-4 w-4 text-muted-foreground" />
    </CardHeader>
    <CardContent>
      <div class="text-2xl font-bold">{{ metric.value }}</div>
      <p class="text-xs text-muted-foreground mt-1">{{ metric.description }}</p>
    </CardContent>
  </Card>
</div>
```

---

## Formulários

### Padrão com shadcn Form + vee-validate

```vue
<script setup lang="ts">
import { useForm } from 'vee-validate'
import { toTypedSchema } from '@vee-validate/zod'
import * as z from 'zod'

const schema = toTypedSchema(z.object({
  name: z.string().min(2, 'Mínimo 2 caracteres'),
  email: z.string().email('E-mail inválido'),
  amount: z.number().positive('Valor deve ser positivo'),
}))

const { handleSubmit, isSubmitting } = useForm({ validationSchema: schema })

const onSubmit = handleSubmit(async (values) => {
  await save(values)
})
</script>

<template>
  <form @submit="onSubmit" class="space-y-4">
    <FormField name="name" v-slot="{ componentField }">
      <FormItem>
        <FormLabel>Nome</FormLabel>
        <FormControl>
          <Input v-bind="componentField" placeholder="Nome completo" />
        </FormControl>
        <FormMessage />
      </FormItem>
    </FormField>

    <Button type="submit" :disabled="isSubmitting" class="w-full">
      <Loader2Icon v-if="isSubmitting" class="mr-2 h-4 w-4 animate-spin" />
      Salvar
    </Button>
  </form>
</template>
```

---

## Estados de UI

Sempre implementar todos os estados:

```vue
<!-- Loading -->
<div v-if="loading" class="flex items-center justify-center py-12">
  <Loader2Icon class="h-6 w-6 animate-spin text-muted-foreground" />
</div>

<!-- Empty state -->
<div v-else-if="!items.length" class="flex flex-col items-center justify-center py-16 text-center">
  <InboxIcon class="h-10 w-10 text-muted-foreground mb-3" />
  <h3 class="font-medium">Nenhum registro encontrado</h3>
  <p class="text-sm text-muted-foreground mt-1">Comece criando seu primeiro registro.</p>
  <Button class="mt-4" @click="openCreate">Criar agora</Button>
</div>

<!-- Error state -->
<div v-else-if="error" class="rounded-lg border border-destructive/20 bg-destructive/5 p-4">
  <p class="text-sm text-destructive">{{ error }}</p>
  <Button variant="outline" size="sm" class="mt-2" @click="retry">Tentar novamente</Button>
</div>

<!-- Content -->
<div v-else>...</div>
```

---

## Feedbacks ao Usuário

```typescript
// Sempre usar toast para confirmações e erros
import { toast } from 'vue-sonner'

// Sucesso
toast.success('Fatura criada com sucesso')

// Erro
toast.error('Erro ao salvar', { description: error.message })

// Loading + resultado
const id = toast.loading('Salvando...')
await save()
toast.dismiss(id)
toast.success('Salvo!')
```

---

## Checklist antes de entregar componente frontend

- [ ] Usa componentes shadcn-vue (não reinventa a roda)
- [ ] Responsivo: mobile, tablet, desktop
- [ ] Estados implementados: loading, empty, error, success
- [ ] Formulários com validação via zod + vee-validate
- [ ] Toasts/feedback para todas as ações do usuário
- [ ] Ícones consistentes (lucide-vue-next)
- [ ] Cores via variáveis CSS do shadcn (não hardcoded)
- [ ] Componente pequeno e focado (< 150 linhas por arquivo)
- [ ] Props tipadas com TypeScript
