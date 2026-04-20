# Project Overrides

Document project-specific rules here.

These rules **override upstream conventions** when explicitly stated.

## Priority

Rules in this file take precedence over everything in `.ai/upstream/`.

## Example Overrides

```
# Example: This project uses Livewire instead of Inertia
- Ignore all Inertia conventions from upstream/inertia/
- Vue components are not used
- Forms follow Livewire patterns

# Example: This project uses a Repository pattern
- Actions may call Repositories instead of models directly
- See app/Repositories/ for the base contract
```

---

<!-- Add your project-specific overrides below -->
