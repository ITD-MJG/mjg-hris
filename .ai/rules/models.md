---
paths:
    - app/Models/**
---

# Models

## Register observers with Model::observe() in a provider

Register model observers with `Model::observe()` inside `AppServiceProvider::boot()`, not with the `#[ObservedBy]` attribute.

```php
Employee::observe(EmployeeObserver::class);
```

## Filter active records with a local scopeActive() scope

Filter active (non-terminated/deactivated) records using a local Eloquent query scope named `scopeActive()`, applied via `->active()` in the query.

```php
$query->where('employment_status', '!=', self::STATUS_TERMINATED);
```
