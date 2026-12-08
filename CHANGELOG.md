# Changelog

## v1.0.0 (2026-12-08)

- Initial release of `sinhsac/dynamic-api-php` (PHP 8.1+, zero third-party dependencies).
- Supports JWT Auth, fluent `collection($schema)` CRUD, bulk import/delete, Multi-Project Workspaces (`X-Project-Id`), Public Analytics (`track`, auto-chunked `batch`, `pixelUrl`), Headless CMS Read (`cmsList`, `cmsGet`), Hosted Forms, Schemas, Projects, API Keys, Webhooks & Plans.
- Automatic exponential-backoff retry on transient `429`/`502`/`503`/`504` errors and typed `DynamicApiException`.
- GitHub Actions CI (PHP 8.1–8.4) and automated Release workflow.
