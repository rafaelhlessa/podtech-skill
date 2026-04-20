---
name: frontend-shadcn
description: >
  Apply for ALL frontend UI tasks in Vue.js projects. Triggers when building
  or modifying components, pages, layouts, dashboards, forms, tables, modals,
  sidebars, navigation, or any visual interface. Also triggers for any mention
  of "componente", "tela", "layout", "UI", "interface", "formulário", "tabela",
  "dashboard", "responsivo", shadcn, shadcn-vue, Tailwind, or requests to make
  screens "bonitos", "modernos", "limpos", "elegantes". Use proactively —
  every frontend output must follow PodTech design standards without being asked.
---

# Frontend — shadcn-vue + PodTech Design System

## Source of Truth

When working in a project with PodTech conventions installed, read the reference
files in `.ai/upstream/` **before generating any code**.

**Files to read:**
- `.ai/upstream/components.md` — shadcn-vue components, design system, UI states
- `.ai/upstream/forms.md` — useForm (Inertia) and shadcn Form patterns
- `.ai/upstream/pages.md` — Page structure and naming
- `.ai/upstream/props.md` — Data sharing and Inertia props
- `.ai/local/overrides.md` — Project-specific rules (highest priority)

If the project does not have `.ai/upstream/`, apply the embedded standards below.

---

## Stack

- **Components**: shadcn-vue (always prefer over custom)
- **Styling**: Tailwind CSS + shadcn CSS variables for colors
- **Vue**: Composition API `<script setup lang="ts">`
- **Icons**: lucide-vue-next
- **Toasts**: vue-sonner
- **Forms (modals)**: vee-validate + zod
- **Forms (pages)**: Inertia `useForm`

## Design Principles

- Clean and minimal: generous whitespace, clear hierarchy
- Colors only via shadcn CSS variables — never hardcoded hex or Tailwind color classes
- Responsive: every component works mobile → tablet → desktop
- Consistent: use shadcn's spacing, rounding, and shadow scale

## Always Use shadcn-vue

```vue
<!-- ❌ Never create custom buttons -->
<button class="bg-blue-500 text-white px-4 py-2 rounded">Save</button>

<!-- ✅ Always use shadcn -->
<Button variant="default">Save</Button>
<Button variant="outline">Cancel</Button>
<Button variant="destructive">Delete</Button>
```

Key components: `Button`, `Input`, `Card`, `Dialog`, `AlertDialog`, `DataTable`,
`Form`, `Select`, `Combobox`, `DatePicker`, `Badge`, `DropdownMenu`, `Tabs`, `Sheet`, `Sonner`.

## Page Layout

```vue
<template>
  <div class="flex flex-col gap-6 p-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-semibold tracking-tight">Title</h1>
        <p class="text-sm text-muted-foreground">Description</p>
      </div>
      <Button @click="openCreate"><PlusIcon class="mr-2 h-4 w-4" />New</Button>
    </div>
    <Card><CardContent class="p-0"><DataTable :columns="columns" :data="items" /></CardContent></Card>
  </div>
</template>
```

## All Four UI States — Always Required

```vue
<div v-if="loading" class="flex items-center justify-center py-12">
  <Loader2Icon class="h-6 w-6 animate-spin text-muted-foreground" />
</div>
<div v-else-if="!items.length" class="flex flex-col items-center justify-center py-16 text-center">
  <InboxIcon class="h-10 w-10 text-muted-foreground mb-3" />
  <h3 class="font-medium">No records found</h3>
  <Button class="mt-4" @click="openCreate">Create now</Button>
</div>
<div v-else-if="error" class="rounded-lg border border-destructive/20 bg-destructive/5 p-4">
  <p class="text-sm text-destructive">{{ error }}</p>
</div>
<div v-else><!-- content --></div>
```

## Forms (shadcn + zod — for modals)

```vue
<script setup lang="ts">
const schema = toTypedSchema(z.object({
  name: z.string().min(2),
  amount: z.number().positive(),
}))
const { handleSubmit, isSubmitting } = useForm({ validationSchema: schema })
const onSubmit = handleSubmit(async (values) => { await save(values) })
</script>
<template>
  <form @submit="onSubmit" class="space-y-4">
    <FormField name="name" v-slot="{ componentField }">
      <FormItem><FormLabel>Name</FormLabel>
        <FormControl><Input v-bind="componentField" /></FormControl>
        <FormMessage />
      </FormItem>
    </FormField>
    <Button type="submit" :disabled="isSubmitting" class="w-full">
      <Loader2Icon v-if="isSubmitting" class="mr-2 h-4 w-4 animate-spin" />Save
    </Button>
  </form>
</template>
```

## Checklist

- [ ] Uses shadcn-vue components (no custom reinvention)
- [ ] Responsive: mobile, tablet, desktop
- [ ] All UI states: loading, empty, error, content
- [ ] Forms with validation (zod + vee-validate or Inertia useForm)
- [ ] Toasts for all user-triggered actions
- [ ] Colors via shadcn CSS variables
- [ ] Icons via lucide-vue-next
- [ ] Props typed with TypeScript
- [ ] Component < 150 lines
