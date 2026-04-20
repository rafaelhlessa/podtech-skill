# Inertia Forms Conventions

Forms connect frontend input to Laravel validation.

There are two form patterns depending on the context:
- **Inertia `useForm`** — for page-level forms that navigate/redirect (standard Inertia flow).
- **shadcn-vue Form + vee-validate + zod** — for modal/dialog forms, multi-step flows, or forms that don't navigate.

---

## Pattern 1: Inertia useForm (page forms)

Use for forms that submit to a route and may redirect.

```vue
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

interface CreateUserForm {
  name: string
  email: string
  password: string
  password_confirmation: string
}

const form = useForm<CreateUserForm>({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

function submit() {
  form.post(route('users.store'), {
    onSuccess: () => form.reset(),
  })
}
</script>

<template>
  <form @submit.prevent="submit" class="space-y-4">
    <FormItem>
      <FormLabel>Name</FormLabel>
      <Input v-model="form.name" />
      <p v-if="form.errors.name" class="text-sm text-destructive">
        {{ form.errors.name }}
      </p>
    </FormItem>

    <Button type="submit" :disabled="form.processing">
      <Loader2Icon v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
      Create
    </Button>
  </form>
</template>
```

### useForm state reference

| Property | Description |
|---|---|
| `form.errors` | Validation errors from Laravel |
| `form.processing` | Request in progress |
| `form.wasSuccessful` | Last request succeeded |
| `form.isDirty` | Has unsaved changes |

### HTTP methods

```javascript
form.post(route('users.store'))
form.put(route('users.update', user.id))
form.patch(route('users.update', user.id))
form.delete(route('users.destroy', user.id))
```

---

## Pattern 2: shadcn Form + vee-validate + zod (modal/component forms)

Use for dialogs, modals, multi-step forms, or inline forms that don't navigate.

```vue
<script setup lang="ts">
import { useForm } from 'vee-validate'
import { toTypedSchema } from '@vee-validate/zod'
import * as z from 'zod'

const schema = toTypedSchema(z.object({
  name:   z.string().min(2, 'Minimum 2 characters'),
  email:  z.string().email('Invalid email'),
  amount: z.number().positive('Must be positive'),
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
        <FormLabel>Name</FormLabel>
        <FormControl>
          <Input v-bind="componentField" placeholder="Full name" />
        </FormControl>
        <FormMessage />
      </FormItem>
    </FormField>

    <FormField name="email" v-slot="{ componentField }">
      <FormItem>
        <FormLabel>Email</FormLabel>
        <FormControl>
          <Input type="email" v-bind="componentField" />
        </FormControl>
        <FormMessage />
      </FormItem>
    </FormField>

    <Button type="submit" :disabled="isSubmitting" class="w-full">
      <Loader2Icon v-if="isSubmitting" class="mr-2 h-4 w-4 animate-spin" />
      Save
    </Button>
  </form>
</template>
```

---

## When to Use Each Pattern

| Situation | Pattern |
|---|---|
| Full-page form that redirects | `useForm` (Inertia) |
| Dialog / modal form | shadcn + vee-validate + zod |
| Multi-step form | shadcn + vee-validate + zod |
| Inline edit | shadcn + vee-validate + zod |
| File upload with progress | `useForm` with `forceFormData: true` |

---

## File Uploads (useForm)

```vue
<script setup lang="ts">
const form = useForm({
  name: '',
  avatar: null as File | null,
})

function submit() {
  form.post(route('users.store'), { forceFormData: true })
}
</script>

<template>
  <input
    type="file"
    @input="form.avatar = ($event.target as HTMLInputElement).files?.[0] ?? null"
  />
  <progress v-if="form.progress" :value="form.progress.percentage" max="100" />
</template>
```

---

## Laravel Validation

Laravel handles validation normally. Errors flow to the form automatically:

```php
class StoreUserRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users'],
            'password' => ['required', 'min:8', 'confirmed'],
        ];
    }
}
```

---

## Golden Rules

- **Always disable submit button** while processing (`form.processing` or `isSubmitting`).
- **Show validation errors inline** next to each field.
- **Type form data** in TypeScript (interface or zod schema).
- **Reset form on success** when appropriate.
- **Never submit raw forms** — always use `useForm` or shadcn Form.
