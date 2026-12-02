# CLAUDE.md

Project conventions and context for Claude Code.
See `.claude/ROADMAP.md` (current state) and `.claude/DECISIONS.md` (decision
log: rationale, costs, triggers); both are local and git-ignored.

## Stack

- PHP 8.4 · Symfony 8.1 · PostgreSQL 18
- FrankenPHP (single app container: web server + PHP, HTTPS via Caddy)
- AssetMapper + HTMX (no Node) · Twig · Bootstrap 5.3 compiled from Sass
  (`symfonycasts/sass-bundle`, standalone Dart Sass binary)
- PHPUnit + spatie/phpunit-watcher · Symfony Messenger (Command/Query buses)
- PHPStan level 9 (Symfony, Doctrine and PHPUnit extensions)

## Commands (Makefile)

- `make build` — build images + start (detached)
- `make start` / `make stop` / `make down` / `make destroy`
- `make install` — `composer install` (works before containers are up)
- `make sass` — compile Sass once (required after a fresh clone, or the page
  fails for lack of compiled CSS)
- `make sass-watch` — recompile Sass on every change (keep it running while
  working on styles)
- `make bash` — shell inside the running `app` container
- `make test` — unit suite only (no database, instant)
- `make test-integration` / `make test-all` — suites hitting Postgres
- `make test-watch` — TDD watch mode on the unit suite (`phpunit-watcher`)
- `make test-db-migrate` — run migrations on the test database
- `make analyse` — PHPStan at the configured level (`LEVEL=X` to override)

Run `composer`/`bin/console` commands from inside `make bash`.

## Local dev over HTTPS

- App: `https://dev.spacecraft.com` (+ `www.` / `admin.` subdomains).
- Requires `/etc/hosts` entries pointing those domains to `127.0.0.1`.
- Caddy local CA; its state is persisted in the `caddy_data` volume so the CA
  survives rebuilds.

## Styles

- Single Sass entrypoint `assets/styles/app.scss`, loaded in `base.html.twig`
  via `asset('styles/app.scss')`; it only holds imports, in this order:
  theme variables → Bootstrap → components.
- Bootstrap Sass sources come from Composer (`twbs/bootstrap`, pinned to the
  same version), resolved through `sass_options.load_path`.
- Theme colors live in `assets/styles/theme/_colors.scss` and must be declared
  **before** the Bootstrap import (they override its `!default` variables;
  hover/active/subtle/dark variants are derived from them). The app runs in
  `data-bs-theme="dark"`.
- One partial per Twig component, same name:
  `assets/styles/components/_Sidebar.scss` ↔ `templates/components/Sidebar.html.twig`.
- Partials (`_*.scss`) go in a **subfolder** of `assets/styles/`: only those are
  excluded from the asset map (`asset_mapper.yaml`).

## Architecture — pragmatic hybrid DDD (not strict hexagonal)

- Doctrine entities are **rich models**: real business methods, no anemic setters.
- **Value Objects** carry business rules; invariants reject invalid data at the
  boundary (VO + DTO), before the domain.
- **Command / Query** separation via Messenger buses. Messages are
  `final readonly class`. A command handler returns `void`, or at most the id
  of the aggregate it created; the caller generates the id whenever it can.
- **Write screens**: Symfony Form bound to an input DTO in
  `src/Infrastructure/Http/`, which builds the Command via `toCommand()`. DTO
  fields are nullable types whose construction cannot fail (scalars, enums),
  never VOs: a VO rejecting input while the form maps it would throw instead of
  showing a field error. Never bind a form to an entity or a Command.
  One-click actions use no Form type: an
  `hx-post` form + `$this->isCsrfTokenValid('submit', ...)` in the controller
  (`submit` is the stateless token id; any other id would start a session).
  The `#[IsCsrfTokenValid]` attribute needs `security-bundle`, which arrives
  with the first Voter.
- **Validation**: normalization (trim) is silent and left to the form; native
  constraints for trivial rules (duplication with the VO accepted); custom
  constraints delegating to the domain for business rules.
- Security & performance are handled **within each slice** (Voter ships with the
  controller, anti-N+1 with the Query), never as a separate late phase.

## Testing

- **Domain tests (VO, aggregates) are pure unit tests, no database** — instant.
  That is where the effort goes.
- Only the `integration` suite touches Postgres, against `spacecraft_test` owned
  by a dedicated role with no access to the dev database. Isolation is a manual
  `TRUNCATE` in `IntegrationTestCase::setUp()`, no rollback bundle.
- Integration tests are **secondary for now**, and cover the mapping seams, not
  behavior: one round-trip test per mapping path — the write path (aggregate
  mapping) and the read path (projection) are distinct seams.
- **No functional tests** (`WebTestCase`): unit + integration only. HTTP
  boundary code (DTO `toCommand()`, form types) is not unit-tested either: TDD
  effort goes to the domain, then to persistence seams. Custom constraints
  delegating to the domain are covered by the test of the domain rule they call.
- Never test what a dependency already guarantees (`symfony/uid`, Doctrine's
  ability to INSERT). A test must break when a *decision* changes.
- `assertSame` for scalars, `assertEquals` for value objects.
- Test-first: red → green → refactor.
- Rationale and the full policy live in `.claude/DECISIONS.md`.

## Conventions

- Code and config comments in **American English**.
- Comments never reference `DECISIONS.md` entries (`Dxx`) or `ROADMAP.md`: both
  are git-ignored, so the reference points nowhere for anyone cloning the repo.
  State the reason itself in the comment.
- Accessors are prefixed with `get` (`getValue()`, `getName()`); unprefixed
  methods are business verbs (`christen()`, `damage()`).
- No SQL string concatenation — parameterized Doctrine only.
- Keep Twig auto-escaping (no `|raw` without reason); CSRF on all write forms.
- The domain decides the *rule*, the read model the *fields*, the template the
  *label, color and icon*. No Bootstrap class ever reaches `src/Domain/`.
