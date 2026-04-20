# PodTech Skill — Agent Rules

These rules define the agent's global behavior in this project.

## Priority

1. `.ai/local/*` (project-specific rules — highest priority)
2. `.ai/upstream/*` (package conventions)

## Required

- Always consult relevant files in `.ai/` before generating code.
- If there is a conflict, follow the most specific, higher-priority rule.
- Do not suggest patterns that conflict with the defined conventions.

## Scope

These rules are global and complement per-file rules (e.g. Cursor `.mdc` files).

## Key Conventions

- **Backend**: Controller → FormRequest → Action → Resource. No logic in controllers.
- **Database**: Foreign keys with explicit cascades. Indexes at creation time. `decimal` for money.
- **Frontend**: shadcn-vue base components. All UI states. TypeScript props. Responsive.
- **Performance**: Eager loading mandatory. Pagination on all lists. Jobs for side effects.
- **Security**: Authorization in FormRequest. Policies for mutations. Resources for output.
