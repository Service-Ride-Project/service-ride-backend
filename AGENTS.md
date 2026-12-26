# AGENTS.md

## Coding Language

- When writing code anywhere in this repository, always use **English** for all code, identifiers, and comments (including docblocks/PHPDoc).
- Exception: files under the `lang/` folder may use the target locale language as appropriate for translations.

## File Generation

- Never create Laravel artifact files (controllers, models, migrations, seeders, factories, middleware, requests, policies, jobs, events, notifications, mail, etc.) manually.
- Always generate them with `php artisan make:*` commands (e.g. `php artisan make:model`, `php artisan make:controller`, `php artisan make:migration`) so they land in the correct location with the correct naming and base structure, then edit the generated file afterwards.

## PHPDoc

- PHPDoc is required only for important functions: business logic, frequently used methods, and anything public API-like.
- Do not add PHPDoc to trivial or boilerplate code (e.g. migration methods like `up`/`down`, simple accessors, or one-off helpers).
- PHPDoc is a programmer's note about the code itself: what it does, its contract (params, return, failure mode), and non-obvious constraints visible in the implementation.
- Never transcribe conversation or decision history into PHPDoc (no "as requested", "the caller handles i18n/validation", "this was moved/replaced because..."). If a fact about the code's behavior is genuinely needed, state it directly without any backstory.
- Every documented function must carry the full contract tags, each with a meaningful description — never a bare tag or an omitted one:
  - `@param <type> $name` for every parameter: expected type, allowed values/units, and null semantics.
  - `@return <type>`: what the value is, including what null/false/empty mean.
  - `@throws <Class>`: every exception the function can raise, including implicit ones (e.g. `QueryException` from database writes), with the trigger condition.

