# CLAUDE.md

Guidance for Claude working in this repository.

## Laravel Artisan First (Strict)

Never create a file or folder by hand if an artisan command can create or publish it. Manual creation is the last resort.

Before creating anything:
1. Run `php artisan list --no-interaction` to see every available command.
2. Run `php artisan <command> --help --no-interaction` for the command you plan to use, and use the flags it lists.
3. Only if no artisan command exists for the need, create the file or folder manually, following the structure and naming of the files around it. Tell the user first why no command fits.

### Environment (Laravel 13, Framework 13.49)

- This repo is not a git repository, so `vendor/bin/pint --dirty` does not work. Run Pint on the specific files instead: `vendor/bin/pint --format agent <paths>`.
- Add `--no-interaction` to every artisan command.

### Commands Already Confirmed In This Repo

- `make:*` (with `--help` for each): `make:model`, `make:enum`, `make:migration`, `make:controller`, `make:request`, `make:job`, `make:command`, `make:test`, `make:factory`, `make:seeder`, `make:policy`, `make:resource`, `make:rule`, `make:middleware`, `make:provider`, `make:config`, `make:view`, `make:class`, `make:interface`, `make:trait`, `make:cast`, `make:scope`, `make:observer`, `make:listener`, `make:event`, `make:mail`, `make:notification`, `make:exception`, `make:channel`, `make:component`, and others.
- `make:model` flags: `-m` migration, `-f` factory, `-s` seeder, `-c` controller, `-r` resource controller, `--api`, `-R` form requests, `-a` all of the above, `--policy`, `--test`/`--pest`/`--phpunit`. Example: `php artisan make:model Order -mfs --no-interaction`.
- `make:enum` flags: `-s` string-backed, `-i` int-backed, `-f` force.
- Enums whose values are stored in the database must be int-backed (`make:enum -i`), with `unsignedTinyInteger` columns. Do not store enum values as strings. This keeps the data compact and makes analysis easier. The only exception is the user `Role` enum, which stays string-backed.
- `lang:publish`: publishes the framework's language files. It creates only `lang/en/` (auth, pagination, passwords, validation). It does not create other locales.
- `config:publish`, `vendor:publish`, `stub:publish`: publish config, vendor assets, and stubs.
- `migrate`, `test`, `tinker`, `route:list`, `model:show`, `schedule:list`, `event:list`, `config:show`, `env`, `about`: use these to inspect and verify the app.

### Known Gaps (no artisan command)

- There is no `make:lang` command. Translation files for locales other than `en` (for example `lang/id/` and `lang/zh/`) must be created manually. The user has approved this specific case.

## Language

- Write all code, comments, documentation, variable names, file names, and commit messages in English.
- Exception: i18n strings (`lang/` and its translations), or content that is meant to be in Indonesian.
- Placeholder comments written by the user in Indonesian (for example `// tambahkan php docs`) are instructions, not content. Write the docs in English and remove the placeholder comment once it is replaced.

## Other

- Follow the existing code conventions. Look at similar files before creating or changing one.
- Run `vendor/bin/pint --format agent <paths>` after changing PHP files.
- Run the most relevant tests with `php artisan test --compact <path>`.
- Money (price, balance, fee, amount, total, subtotal) is stored as an integer in rupiah. Percentages are whole integers from 0 to 100. Do not use `decimal`, `float` or `double` for money or percentages.
- Do not create documentation files unless explicitly asked.
- Do not change application dependencies without approval.

## PHPDoc and API Docs (Placeholder-Driven)

- Write PHPDoc and OpenAPI docs only where a placeholder comment exists above the method or class. Do not add them to other methods or classes on your own, including class-level descriptions.
  - Do not add a class docblock such as "Handles authentication actions" unless a placeholder asks for it.
  - `// tambahkan php docs`: write the PHPDoc block (purpose, `@param`, `@return`, `@throws` where relevant) and replace the placeholder.
  - `// tambahkan dokumentasi api`: write the Swagger attribute (`#[OA\Get]`, `#[OA\Post]`, ...) above the method and replace the placeholder.
  - Put the PHPDoc block first, then the attribute, then the method.
- Order named arguments in swagger attributes by the constructor's parameter order, not alphabetically. The editor warns when they are out of order. Check the order with:
  `php -r 'require "vendor/autoload.php"; foreach (["OpenApi\\Attributes\\Post"] as $c) { echo implode(", ", array_map(fn($p) => $p->getName(), (new ReflectionClass($c))->getConstructor()->getParameters())), "\n"; }'`
  - `OA\Post`: path, operationId, description, summary, security, servers, requestBody, tags, parameters, responses, ...
  - `OA\Property`: property, ..., type, format, items, ..., example, examples, ..., maxLength, minLength, ...
  - `OA\Response`: ref, response, description, headers, content, links, ...
  - `OA\JsonContent` takes the same parameters as `OA\Property` (`required`, `properties` before `type`).
- API docs use `zircote/swagger-php` attributes, rendered by `scalar/laravel` (open source, AI agent disabled). Import `use OpenApi\Attributes as OA;`.
  - Each `path` must match a route registered in `routes/api.php`. Do not document a route that does not exist. If the route is missing, say so to the user.
  - After changing docs, run `vendor/bin/openapi app --output storage/api-docs/api-docs.json` and check the file. The API reference is served at `/scalar`.
- Tags reference for PHPDoc (`@throws`, `@param-out`, `@phpstan-*`, `@property`, `@mixin`, `@template`, and others):
  - `@throws`: exceptions thrown by a function.
  - `@param-out`: type of a by-reference parameter after the call.
  - `@param-immediately-invoked-callable`, `@param-later-invoked-callable`: when a callback is called.
  - `@param-closure-this`: what `$this` is inside a closure.
  - `@phpstan-self-out`: type of the object after calling a method.
  - `@phpstan-pure`, `@phpstan-impure`: whether a function has side effects.
  - `@pure-unless-callable-is-impure`, `@pure-unless-parameter-passed`: side effects that depend on arguments.
  - `@no-named-arguments`: forbids calls with named arguments.
  - `@phpstan-assert`, `@phpstan-assert-if-true`, `@phpstan-assert-if-false`: functions that check types.
  - `@property`, `@property-read`, `@property-write`: magic properties.
  - `@method`: magic methods.
  - `@mixin`: delegating to another class.
  - `@readonly`, `@immutable`: properties that cannot change.
  - `@final`, `@phpstan-sealed`: who can extend a class.
  - `@phpstan-require-extends`, `@phpstan-require-implements`: who can use an interface or trait.
  - `@phpstan-consistent-constructor`: safe `new static()`.
  - `@deprecated`, `@not-deprecated`: deprecated code.
  - `@internal`: code only for internal use.
  - `@template`, `@extends`, `@implements`, `@use`: generics.
  - `@phpstan-type`, `@phpstan-import-type`: type aliases.
  - `@phpstan-ignore`: ignoring errors.

## Scope and Working Style

- Do only what the user asked. Do not add endpoints, routes, docs, tests, config, or dependencies on your own. Mention a useful extra in one line and wait for a yes.
- When the user asks to remove or change one thing, touch only that thing. Removing one endpoint, field, or file does not mean removing the related ones. If it is unclear what to keep, ask one short question before changing anything.
- Finish the main feature before polishing. Wording, formatting, and small visual details come after the core works, and only when the user asks or they are a defect in the requested work.
- Do not redo finished work. Check the current state first, and change only the part that is wrong.
- Undo only what the user asked to undo. For commits that are not pushed, prefer a new revert commit over rewriting history, unless the user approves a rewrite.
- Before finishing a turn, say what changed and what was left alone.

## Commit Messages

Use the format below, matching the existing history in this repo:

```
[type] short imperative summary
```

- `type` is one of:
  - `feat`: a new feature or page
  - `fix`: a bug fix
  - `docs`: documentation only (DESIGN.md, CLAUDE.md, comments)
  - `refactor`: restructuring without behavior change
  - `chore`: tooling, dependencies, config, `.gitignore`
  - `style`: formatting or visual-only changes with no logic change
- The summary starts with a lowercase verb in the imperative mood, for example `add`, `fix`, `replace`, `consolidate`. No trailing period.
- Keep the subject under about 72 characters. Name the area when it helps, for example `[feat] add warehouse rating page`.
- One logical change per commit. Do not mix a feature and an unrelated fix.
- Add a body only when the reason is not obvious from the subject. Wrap it at about 72 characters, and explain why, not what.
- Commit per topic, one feature, model or migration group per commit. Do not put unrelated work into one commit.
- Add the Co-Authored-By trailer only to commits whose work Claude did itself in this session. Do not add it to the user's own work, even when it is in the same working tree or was committed in the same session.
- Never credit Claude in a commit message or trailer for work Claude did not do.
- Before committing, check `git status` and `git diff --cached`. Stage explicit paths only, never `git add -A`, and unstage anything left staged from earlier work that is not part of the current topic.
- Do not push, and do not force push, without the user's explicit approval for that push. Approval for one push does not carry over to the next.
- Commit messages for Claude's commits end with this trailer:

```
Co-Authored-By: Claude Haiku 5.5 <noreply@anthropic.com>
```





