---
paths:
    - app/Filament/**
---

# Filament

## Resolve services with the app() service locator

Resolve service objects on demand with `app(Service::class)` inside Filament pages and actions instead of constructor-injecting them.

```php
app(ImportPreviewService::class)->preview(...);
```
