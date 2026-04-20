# Inertia Components Conventions

Components are reusable UI building blocks.
Pages use components; components don't know about pages.

---

## UI Framework

**shadcn-vue is the base component library.** Always prefer shadcn-vue components
over building custom ones. Install components via the shadcn-vue CLI and extend
them as needed.

```bash
npx shadcn-vue@latest add button dialog data-table form input select
```

---

## Design Principles

- **Clean and minimal**: generous whitespace, clear hierarchy
- **Consistent typography**: use Tailwind's scale (`text-sm`, `text-base`, `text-lg`, `text-xl`, `text-2xl`)
- **Semantic colors**: use shadcn CSS variables (`--primary`, `--muted`, `--destructive`, `--accent`, `--muted-foreground`)
- **Soft borders**: `rounded-md` default, `rounded-lg` for cards, `rounded-xl` for modals
- **Subtle shadows**: `shadow-sm` for cards; avoid heavy shadows
- **Responsive**: every component works on mobile, tablet, and desktop

---

## Directory Structure

```
resources/js/
  Components/
    UI/             ← shadcn-vue base overrides / wrappers
      Button.vue
      Input.vue
      Badge.vue
    Forms/
      TextInput.vue
      SelectInput.vue
    Tables/
      DataTable.vue
      Pagination.vue
    Layout/
      Sidebar.vue
      Header.vue
    Feedback/
      EmptyState.vue
      LoadingSpinner.vue
```

---

## shadcn-vue Components — Use Always

| Need | shadcn-vue component |
|------|---------------------|
| Data tables | `<DataTable>` + TanStack Table |
| Forms | `<Form>` + vee-validate |
| Dialogs / modals | `<Dialog>`, `<AlertDialog>` |
| Mobile navigation | `<Sheet>` |
| Toasts | `<Sonner>` |
| Selects | `<Select>`, `<Combobox>` |
| Date pickers | `<DatePicker>` + date-fns |
| Tabs | `<Tabs>` |
| Tooltips | `<Tooltip>` |
| Status badges | `<Badge variant="...">` |
| Menus | `<DropdownMenu>` |
| Cards | `<Card>`, `<CardHeader>`, `<CardContent>` |

```vue
<!-- ❌ Never create a custom button unnecessarily -->
<button class="bg-blue-500 text-white px-4 py-2 rounded">Save</button>

<!-- ✅ Always use shadcn -->
<Button variant="default">Save</Button>
<Button variant="outline">Cancel</Button>
<Button variant="destructive">Delete</Button>
```

---

## Page Layout Pattern

```vue
<template>
  <div class="flex flex-col gap-6 p-6">
    <!-- Page header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-semibold tracking-tight">Invoices</h1>
        <p class="text-sm text-muted-foreground">
          Manage and track your invoices
        </p>
      </div>
      <Button @click="openCreate">
        <PlusIcon class="mr-2 h-4 w-4" />
        New Invoice
      </Button>
    </div>

    <!-- Filters -->
    <div class="flex items-center gap-3">
      <Input placeholder="Search..." class="max-w-sm" v-model="search" />
      <Select v-model="statusFilter">
        <SelectTrigger class="w-40">
          <SelectValue placeholder="Status" />
        </SelectTrigger>
        <SelectContent>
          <SelectItem value="all">All</SelectItem>
          <SelectItem value="pending">Pending</SelectItem>
          <SelectItem value="paid">Paid</SelectItem>
        </SelectContent>
      </Select>
    </div>

    <!-- Content -->
    <Card>
      <CardContent class="p-0">
        <DataTable :columns="columns" :data="items" />
      </CardContent>
    </Card>
  </div>
</template>
```

---

## KPI Cards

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

## UI States — All Mandatory

Every list or data-driven section must implement all four states:

```vue
<!-- Loading -->
<div v-if="loading" class="flex items-center justify-center py-12">
  <Loader2Icon class="h-6 w-6 animate-spin text-muted-foreground" />
</div>

<!-- Empty state -->
<div v-else-if="!items.length"
     class="flex flex-col items-center justify-center py-16 text-center">
  <InboxIcon class="h-10 w-10 text-muted-foreground mb-3" />
  <h3 class="font-medium">No records found</h3>
  <p class="text-sm text-muted-foreground mt-1">Start by creating your first record.</p>
  <Button class="mt-4" @click="openCreate">Create now</Button>
</div>

<!-- Error -->
<div v-else-if="error"
     class="rounded-lg border border-destructive/20 bg-destructive/5 p-4">
  <p class="text-sm text-destructive">{{ error }}</p>
  <Button variant="outline" size="sm" class="mt-2" @click="retry">
    Try again
  </Button>
</div>

<!-- Content -->
<div v-else><!-- list / table --></div>
```

---

## Basic Component

```vue
<script setup lang="ts">
interface Props {
  label: string
  type?: 'button' | 'submit' | 'reset'
  variant?: 'primary' | 'secondary' | 'danger'
  disabled?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  type: 'button',
  variant: 'primary',
  disabled: false,
})

const emit = defineEmits<{
  click: [event: MouseEvent]
}>()
</script>
```

---

## Composables

Extract reusable logic:

```typescript
// composables/useSearch.ts
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { debounce } from 'lodash-es'

export function useSearch(initialValue = '') {
  const search = ref(initialValue)

  const debouncedSearch = debounce((value: string) => {
    router.get(route(route().current()!), { search: value }, { preserveState: true })
  }, 300)

  return { search, updateSearch: (v: string) => { search.value = v; debouncedSearch(v) } }
}
```

---

## User Feedback — Toasts

```typescript
import { toast } from 'vue-sonner'

toast.success('Saved successfully')
toast.error('Error saving', { description: error.message })

const id = toast.loading('Saving...')
await save()
toast.dismiss(id)
toast.success('Saved!')
```

---

## Async Components

Lazy load heavy components:

```vue
<script setup lang="ts">
import { defineAsyncComponent } from 'vue'

const HeavyChart = defineAsyncComponent(() =>
  import('@/Components/Charts/HeavyChart.vue')
)
</script>
```

---

## Checklist Before Delivering a Component

- [ ] Uses shadcn-vue components (no reinventing the wheel)
- [ ] Responsive: mobile, tablet, desktop
- [ ] All UI states: loading, empty, error, success
- [ ] Props typed with TypeScript (`interface Props`)
- [ ] Events typed with `defineEmits<{...}>()`
- [ ] Colors via shadcn CSS variables (no hardcoded hex/tailwind colors)
- [ ] Icons via lucide-vue-next (consistent icon set)
- [ ] Component < 150 lines (extract if larger)
- [ ] Composables for shared logic
