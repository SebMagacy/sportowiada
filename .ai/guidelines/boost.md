# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` for read-only queries and `database-schema` before writing migrations or models.
- Use `get-absolute-url` before sharing a project URL with the user.
- Use `browser-logs` to read recent browser errors and exceptions.

## Searching Documentation

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits. Reuse results already in context.
- Pass a `packages` array when you know the relevant packages. Use several broad topic queries, without package names: `['rate limiting', 'routing']`.
- Syntax: words = AND, `"quoted phrase"` = exact phrase, separate queries = OR.

## Project Rules

- When planning or editing specific files, use `.ai/rules/index.md`. Read and follow the rules that apply to the paths in scope.
- Search `.ai/rules` by topic only when the index does not resolve a question relevant to the task.
- For a design discussion, consult project rules only when the answer depends on a project convention.

## Artisan

- Run Artisan directly (`php artisan route:list`, `php artisan [command] --help`). Filter routes with `--method`, `--name`, `--path`, `--except-vendor`.
- Read config with `php artisan config:show app.name` or from `config/`.

## Tinker

- Prefer tests and existing Artisan commands over tinker. Do not create models without user approval.
- Use single quotes: `php artisan tinker --execute 'User::where("active", true)->count();'`
