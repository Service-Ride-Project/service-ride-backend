# AGENTS.md — ServiceRideBackend

Instructions for AI assistants working in this repository.

## Project snapshot

- Laravel ^13 backend (PHP ^8.3), default DB `sqlite`, tests via PHPUnit (`composer test`).
- Domain models live in `app/Models`, enums in `app/Enums`, schema in `database/migrations`.
- Full navigation map: **`docs/project-architecture.xml`** — consult it *before* scanning the codebase.

## Documentation map

| File | Purpose |
| --- | --- |
| `docs/project-architecture.xml` | Where everything lives: stack, layout, commands, conventions, change history. |
| `docs/memory.xml` | Project memory: identity, core principles, objectives, glossary, key decisions, current status. Its `businessProcesses` LINK to `docs/instructions/todo-2.xml` via `specRef` anchors — never re-summarize the spec there. Authoritative over `README.md`, which is legacy boilerplate. |
| `docs/api.xml` | Lightweight API registry (Swagger-alternative): per-endpoint URL/method/auth/request/response/status codes, conventions, status code meanings, change log. Update it with every route change. |
| `docs/database.mmd` | Mermaid `erDiagram` of the schema in 3NF, one file for easy review: an `IMPLEMENTED` section mirroring `database/migrations/` exactly, plus `PLANNED` sections per todo-2 module. |
| `docs/log.xml` | Append-only change log — one `<entry>` per change. |
| `docs/instructions/todo-*.xml` | Task briefs assigned to assistants; flip `done="false"` → `done="true"` when a task is completed. `todo-2.xml` additionally holds the DRAFT business workflow spec (owner-revised; re-read the referenced element before implementing, and never edit its content). |

## Mandatory rules

1. **Update `docs/project-architecture.xml` on every code change.** Any added/moved/removed file,
   model, migration, route, command, or convention must be reflected in the map (including its
   `<changeLog>` entry). This prevents assistants from working against a stale picture of the repo.
2. **Update `docs/log.xml` on every change.** Append an `<entry>` with date, files touched
   (`action`: create/edit/delete), and a one-line reason. Newest entries last.
3. **Update `docs/database.mmd` whenever a migration or model changes**
   (entities, columns, constraints, relationships). The `IMPLEMENTED` section must mirror
   `database/migrations/` exactly; when a planned migration lands, move its entity from a
   `PLANNED` section into `IMPLEMENTED`. Keep the file valid Mermaid (single key token per
   attribute, one-word relationship labels, no `&` in text).
4. Do not modify files under `docs/instructions/` except toggling the `done` attribute when the
   described task is fully completed.

## Workflow checklist for code changes

- [ ] Code changed and verified (`composer test`, targeted checks).
- [ ] `docs/project-architecture.xml` updated (layout entry + `<changeLog>`).
- [ ] `docs/database.mmd` updated if schema/model changed.
- [ ] `docs/log.xml` entry appended.
