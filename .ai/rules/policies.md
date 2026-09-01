---
paths:
    - app/Policies/**
---

# Policies

## Authorize with policy classes and $user->can()

Authorize actions through policy classes in `app/Policies` checked with `$user->can('ability', $model)`. Grant the `super_admin` role full access via a single `Gate::before` callback in `AppServiceProvider::boot()`.

```php
if (! $user->can('view', $document)) {
    abort(403);
}
```
