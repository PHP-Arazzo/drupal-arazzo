# Upgrading drupal-arazzo

## Unreleased

No breaking changes yet. This file tracks schema, service, and API changes
between releases.

### Database schema

Custom tables created by `hook_schema()` in `module/arazzo.module`:

- `arazzo_execution_state`
- `arazzo_executions`
- `arazzo_events`
- `arazzo_pending_correlations`
- `arazzo_delayed_jobs`
- `arazzo_locks`

Any change to these tables requires a `hook_update_N()` in
`module/arazzo.install` — do not edit `hook_schema()` for existing sites.
