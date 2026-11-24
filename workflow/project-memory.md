# Project Memory

> Running log of **known gotchas** — non-obvious things worth remembering across tasks:
> solutions to tricky errors, surprising behaviors, environment quirks, and decisions
> that future work must respect.
>
> Agents read this before implementing and append new entries when they learn something
> that would have saved them time. Keep entries short and factual. Newest at the top.

## Entries

- **2026-11-24 — `ext-gd` not installed in PHP test env**: `UploadedFile::fake()->image()` throws `LogicException: GD extension is not installed`. Use `UploadedFile::fake()->createWithContent('file.png', base64_decode(...))` with a minimal valid 1x1 PNG binary so real MIME validation (`mimes:` / `mimetypes:`) passes without GD.

- **2026-11-24 — `users.user_id` FK type & `ModelRelationsResolveTest`**: `users.user_id` is `unsignedInteger` (`increments`), not `unsignedBigInteger`. Always declare user FKs as `unsignedInteger(...)->references('user_id')->on('users')` and `belongsTo(User::class, '<col>', 'user_id')`. `ModelRelationsResolveTest` automatically queries every declared relation across all models.
- **2026-11-24 — Pre-existing PHPStan/Pint baseline**: `composer analyse` has 8 pre-existing errors and `./vendor/bin/pint --test` has pre-existing formatting diffs in unrelated files; run both tools scoped to touched files to verify new code is clean.
