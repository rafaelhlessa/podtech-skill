# PodTech Laravel Conventions (Inertia + shadcn-vue)

When working with this Inertia project, follow the engineering conventions defined in the files below.

## Reference Files

### Base Conventions (upstream)

- `.ai/upstream/conventions.md` — Architecture, layers, performance, security
- `.ai/upstream/database.md` — Migrations, indexes, constraints, data types
- `.ai/upstream/testing.md` — Testing strategy with Pest
- `.ai/upstream/exceptions.md` — Domain exception handling
- `.ai/upstream/phpdocs.md` — PHPDoc documentation conventions
- `.ai/upstream/static-analysis.md` — PHPStan/Larastan level 5

### Inertia Conventions (upstream)

- `.ai/upstream/pages.md` — Page component structure and naming
- `.ai/upstream/forms.md` — useForm (Inertia) and shadcn Form (vee-validate + zod)
- `.ai/upstream/props.md` — Data sharing and HandleInertiaRequests
- `.ai/upstream/components.md` — shadcn-vue components and design system

### Project Rules (priority)

- `.ai/local/overrides.md` — Project-specific rules

## Priority

1. Rules in `.ai/local/*` override `.ai/upstream/*`
2. Always consult relevant files before generating code

## Core Principles

### Backend (PHP)

- Controllers are thin — all logic in Actions
- Actions never return HTTP responses; they throw domain exceptions
- Actions use `DB::transaction()` for multi-step writes
- Requests validate, normalize, and expose typed getters
- Eager loading mandatory — no N+1 queries
- Side effects in Events/Listeners

### Frontend (Vue + shadcn-vue)

- shadcn-vue is the base component library
- Pages receive typed props from controllers
- Inertia `useForm` for page forms; shadcn Form + vee-validate + zod for modals
- All UI states: loading, empty, error, success
- Toasts via vue-sonner
- Colors via shadcn CSS variables
- Icons via lucide-vue-next
- TypeScript typing for all props and events

## Before Generating Code

1. ✅ Identify the layer (backend PHP or frontend Vue)
2. ✅ Read relevant convention files from `.ai/upstream/`
3. ✅ Check for overrides in `.ai/local/overrides.md`
4. ✅ Apply architectural patterns correctly for the layer
5. ✅ PHPStan level 5 + PHPDocs for PHP
6. ✅ TypeScript typing for Vue

**Never skip consulting the convention files.**
