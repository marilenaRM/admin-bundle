# Contributing

## Requirements

- Docker 24+ and Docker Compose v2
- Git

No local PHP installation needed — everything runs in Docker.

## Setup

```bash
git clone https://github.com/marilenaRM/admin-bundle.git
cd admin-bundle
make install
```

App: **http://localhost:8081** — `admin@example.com` / `admin`

## Running validation

```bash
./bin/agent-check
```

This is the canonical local gate. It runs Composer validation, PHPStan, PHPUnit,
Symfony container/Twig/YAML lints through Docker.

For a faster test-only pass:

```bash
make test
```

Tests require PostgreSQL — use Docker, not a local install.

## Running JS tests

Stimulus controllers are tested with [Vitest](https://vitest.dev/) + JSDOM.
No browser is required — tests run entirely on the host machine.

**Prerequisites**: Node 18+ and npm available on the host.

```bash
# Install devDependencies once:
npm install

# Run the Vitest suite:
./bin/test-js
```

The test suite lives in `tests/js/`. `bin/agent-check` calls `bin/test-js` automatically and skips the step gracefully if `npm` is not installed.

## Adding a feature

1. Create a branch: `git checkout -b feat/my-feature`
2. Write tests first (functional in `tests/Functional/`, unit in `tests/Unit/`)
3. Implement in `src/`
4. Run `./bin/agent-check`
5. Open a pull request

## Coding standards

- PHP 8.3+, `declare(strict_types=1)`, PSR-12
- `readonly` properties where possible
- No over-engineering: YAGNI, KISS, SOLID
- No comments unless the *why* is non-obvious
- Bundle patterns: `AbstractBundle`, YAML routes, `registerForAutoconfiguration`, tagged services

## Factory method convention

All builder/value-object classes expose a static factory. The canonical name is `make()`.

| Pattern | When to use |
|---|---|
| `make(string $name)` | Standard factory — name only. Used by `AbstractField`, `AbstractFilter`, `AbstractEntry`, `StatsCard`, `PieChart`, `LineChart`, `BarChart`, `DashboardFilter`, and all collection types. |
| `forEnum(string $name, string $enumClass)` | `EnumField` only — the enum class is a **required** construction parameter, so a plain `make()` would leave the field in an invalid state. |
| `forEntity(string $name, string $entityClass)` | `RelationField` only — same reason as `forEnum()`: the entity class is mandatory at construction time. |
| `forType(string $name, string $entryType)` | `CollectionField` and `RepeaterField` — the entry form type is mandatory at construction time. |

`new()` previously served as the `make()` equivalent on `AbstractField`, `AbstractFilter`, `AbstractEntry`, and the dashboard widget/filter classes. It is now **deprecated** and will emit an `E_USER_DEPRECATED` notice. Migrate call sites to `make()`.

When adding a new builder class:
- Prefer `make()` as the factory name.
- Use a domain-specific name (`forFoo()`) **only** when mandatory parameters make a plain `make()` impossible or misleading.

## Modifying templates

After any Twig template change, recompile Tailwind:

```bash
make tailwind
```

## Project structure

```
src/           Bundle PHP source (auto-loaded via Composer path repo)
templates/     Twig templates
assets/        Stimulus controllers (chart_controller.js)
translations/  EN + FR YAML
config/        services.yaml, routes.yaml
tests/
├── Functional/   WebTestCase — full HTTP tests
├── Component/    LiveComponent tests
├── Unit/         Field, Action, Resource, Maker unit tests
└── js/           Vitest unit tests for Stimulus controllers
app/           Minimal Symfony 7 test application
docs/          Field and configuration reference
examples/      Annotated usage examples
```

## Issue templates

Use GitHub Issues for:
- **Bug reports** — include PHP version, Symfony version, and a minimal reproduction
- **Feature requests** — describe the use case, not just the solution

## License

By contributing you agree that your contributions will be licensed under the MIT License.
