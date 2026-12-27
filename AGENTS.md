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
  - For methods wrapping a DB transaction, declare `@throws \Throwable`, never just `\Exception`: transaction setup (e.g. `DB::beginTransaction()` on a dead connection) can raise `\Error`, which a `catch (\Exception)` block re-throws without rollback (IDE-flagged rule, 2026-12-26).

## HTTP Status Codes

- Never write HTTP status codes as manual integer literals in PHP code.
- Always use the framework constants, e.g. `Response::HTTP_CREATED` instead of `201`, `Response::HTTP_UNPROCESSABLE_ENTITY` instead of `422`, `Response::HTTP_INTERNAL_SERVER_ERROR` instead of `500`. Import the constant-carrying class `Illuminate\Http\Response` (inherits them from Symfony's `Response`); the `Illuminate\Support\Facades\Response` facade does NOT define them. The constant name documents the intent.

## Response Messages

- Never write user-facing response message strings manually in PHP code (controllers, routes, mailable bodies, etc.).
- Put them in `lang/` files and reference them via translation keys, e.g. `__('business.registration.success')` backed by `lang/en/business.php` and `lang/id/business.php` — so every language is configurable and even a typo is fixed in one place, not in code.
- When adding a new response message key, add it to ALL supported locales (`en`, `id`).
- Validation messages already come from `lang/*/validation.php` via rule strings; keep using that mechanism instead of inline custom message literals.

## Status Enums

- Columns holding a fixed set of values (statuses, types, kinds) must NOT be free strings in the database. The same applies to fixed result codes a service returns between layers: pass enums, not magic strings.
- Define an int-backed PHP enum in `app/Enums/` (values starting at 1, ordered like the lifecycle) and cast it in the model; the migration stores `unsignedTinyInteger` with the mapping noted in a comment.
- The enum carries a `wire(): string` helper returning the stable snake-case API token (e.g. `PendingPayment` → `"pending_payment"`); resources always serialize enums through `wire()` so the consumer contract in `docs/openapi.json` stays string-based while the DB stores ints.
- Follow the existing `UserStatusEnum` pattern; add `label()` (via `lang/`) only when the value is shown to end users.

## Documentation System

The `docs/` files are living project memory. Three XML journals are written by the AI assistant; `docs/openapi.json` is generated from code and never hand-edited; `docs/tasks.xml` is owned by the human and kept out of the repository:

| File | Purpose | Update trigger |
|---|---|---|
| `docs/log.xml` | Append-only change journal: what changed, when, why, verification result. | **Mandatory**: after ANY task requested by the user that modifies code or repository files, append one entry (timestamp, task, summary, per-file changes). Never rewrite or delete past entries. |
| `docs/memory.xml` | Durable decisions, the user's standing rules, glossary, environment facts, current state. | Whenever the user states a rule, preference, or decision that should survive the session, record it immediately so they never repeat it. Mark superseded entries instead of deleting. |
| `docs/architecture.xml` | Folder/file inventory with one-line purposes and stack summary. | **Mandatory**: whenever a file or folder is added, removed, renamed, or changes role. |
| `docs/openapi.json` | The API contract consumers actually read: OpenAPI 3.1 exported by Scramble from routes, FormRequest rules, resources and `#[OpenApiResponse]` annotations. Committed so offline tooling — including a copy handed to the frontend, or an MCP bridge added later — can read it without a running backend. | **Mandatory**: whenever an API route, request rule, resource shape or response annotation changes, run `php artisan scramble:export` and commit the file. Never edit it by hand — fix the code/annotation and regenerate. `tests/Feature/OpenApiContractTest.php` fails on drift. The hand-curated `docs/api.xml` that preceded it was deleted on 2026-12-27; do not recreate it. |
| `docs/tasks.xml` | Owner's instruction backlog: long-form, versioned work items (`<item>` with `version`, `done="true"/"false"`, `doneDate`, and a `<revision>` history per item) — the place the human writes detailed instructions so they never have to repeat them in chat. | **Mandatory read**: before starting work, read the file and act on every `done="false"` item in document order. On delivery flip `done` to `"true"`, set `doneDate`, bump `version`, and append a `<revision>`; never delete or rewrite an item. Gitignored (local only): never commit it, and its content is not a repo deliverable. |

### Generating the API contract

`dedoc/scramble` (dev dependency) derives `docs/openapi.json` from the code; `config/scramble.php` holds the settings (renderer `scalar`, `export_path` `docs/openapi.json`, `security_strategy` bearer). View it at `/docs/api` while serving locally — the docs routes are gated to the `local` environment (or the `viewApiDocs` gate) and must stay that way.

- Document every response a consumer can see: `#[OpenApiResponse(status, 'when it happens', type: 'array{...}')]` on the controller method, aliased because `Illuminate\Http\Response` already owns the `Response` name for the status constants. Scramble infers request bodies from FormRequest rules and validation/authentication failures on its own — do not re-annotate a status that already serializes as a `$ref` to a shared component.
- **Consumer-facing wording only.** Response descriptions state what the client observes: never controller/handler names, FormRequest or model classes, jobs, services, enum names, lang keys, table or column names, or Laravel rule syntax. Describe constraints in human terms ("must not be registered yet", not `unique:users`), and let the endpoint-to-code mapping live in the routes files and `docs/architecture.xml`.
- A new or changed endpoint is not done until `php artisan scramble:export` has been run and the regenerated `docs/openapi.json` staged with it.

Rules:

- New doc files or doc-role changes must be registered in the table above in the same task that creates them.
- XML hygiene: UTF-8 declaration; escape `&` as `&amp;`; never use a double hyphen inside comments; validate every change with `xmllint --noout docs/*.xml`.
- Content in these files is in English, consistent with the Coding Language rule.
- `README.md` is legacy boilerplate; these files plus AGENTS.md are the documentation source of truth.

## Git Commits

- Commit message format: `[status] lowercase imperative description in English`, one line, where `[status]` is one of:
  - Main: `feat` (new feature), `fix` (bug fix), `docs` (documentation), `style` (formatting/whitespace, not CSS), `refactor` (code change without new feature or fix), `test` (add/update tests), `chore` (maintenance, config, dependencies).
  - Optional: `perf` (performance), `ci` (CI/CD config), `build` (build system or dependencies), `revert` (revert a previous commit).
  - Examples: `[feat] add business registration endpoint`, `[fix] resolve booking date validation error`, `[chore] update Laravel Passport to latest version`.
- Cadence (mandatory): the assistant commits on its own as soon as a requested task that changes files is finished and verified, without waiting to be asked. Each commit covers exactly one logical topic (for example one feature, one refactor, or one docs update). Its docs (`docs/log.xml`, `docs/memory.xml`, `docs/architecture.xml`, `docs/openapi.json`) go into the commit of the topic that caused the change, not into a separate catch-all commit.
- Splitting rule: before committing, run `git status` and `git diff --stat`, stage only the files of the current topic, and check with `git diff --cached --stat` that nothing unrelated is staged. When two topics share one file, stage just the hunks of the current topic (write a patch and apply it with `git apply --cached`, or stage whole files only when the file belongs to one topic). Never make a mixed commit to save time. If a clean split is not possible, do not commit: report the overlap and ask the owner how to split it.
- Attribution: no commit ever carries a `Co-authored-by` trailer, and the committer is always the owner (from `~/.gitconfig`). The assistant, Claude, is credited as author on only about 1 commit per 5, at random positions within each rolling window of 5 commits (e.g. owner, owner, owner, assistant, owner) — never a fixed cadence, never alternating, never 2 of 5. Check the author of the last ~5 commits with `git log -5 --format='%an'` before each commit: if the window already contains a commit authored by `Claude Haiku 5.5 <noreply@anthropic.com>`, create the new one fully as the owner (`git commit` with no `--author`); otherwise pick one at random and credit that slot via `git commit --author="Claude Haiku 5.5 <noreply@anthropic.com>"`. In both cases the owner stays the sole visible contributor of the other commits, so GitHub's contributor stats keep both people at roughly 4:1 without any visible trailer.
- Push only when the owner asks, and only to a feature branch: never push directly to the default branch. Never amend, rebase, or rewrite published history without the owner's explicit ask; local commits are the default.
- Never commit anything covered by `.gitignore` (local tool folders such as `/.qwen/` are ignored).

