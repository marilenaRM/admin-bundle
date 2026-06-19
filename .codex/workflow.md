# User Story workflow

When the user asks to "faire la prochaine us" or "faire la prochaine user story", this means:

- read `.codex/next-task.md` to identify the user story;
- create a dedicated branch before implementation;
- create or modify the project files needed for the story;
- review the resulting changes critically;
- commit the focused changes;
- push the branch;
- create the associated pull request.

For each user story:

1. Discovery

- read the relevant backlog item
- inspect current implementation
- identify affected bundle/demo/docs/tests files
- demo admin routes are registered in `app/config/routes/admin.yaml`
- the demo application source lives under `app/`; there is no top-level `demo/` directory

2. Architecture

- propose the smallest robust design
- identify public API impact
- identify BC risks
- identify missing tests

3. Implementation

- implement bundle code
- update demo app if useful
- update user docs
- update internal docs if architecture changed

4. Verification

- run targeted tests first
- run static analysis
- run full agent check
- run PHP, Composer, Symfony Console, PHPUnit and PHPStan only through Docker
- inside the PHP container, the repository is mounted at `/srv` and the demo app at `/srv/app`
- for targeted root test runs, use paths rooted at `/srv`, for example:
  `docker compose exec php php /srv/app/vendor/bin/phpunit --configuration /srv/phpunit.xml.dist /srv/tests/Unit/Routing/AdminRouteLoaderTest.php`
- on a fresh Docker stack for a real Git worktree, create the test database before targeted PHPUnit runs if it does not exist yet; `./bin/agent-check` does this automatically, but manual targeted runs may need:
  `docker compose exec php sh -lc 'cd /srv/app && APP_ENV=test DATABASE_URL="postgresql://app:app@db:5432/app_test?serverVersion=16&charset=utf8" php bin/console doctrine:database:create --if-not-exists'`
- after changing the demo importmap or frontend entrypoint, run:
  `docker compose exec php php /srv/app/bin/console asset-map:compile --env=test`
  before functional tests that assert rendered importmap or compiled asset URLs
- run a targeted Stimulus test with `npm run test:js -- tests/js/<controller>.test.js`; this project does not define an `npm test` script
- on a fresh worktree where `node_modules` is absent, run `npm ci` or reuse a compatible existing checkout's ignored `node_modules` directory before invoking Vitest
- on a freshly created Git worktree, install the demo application dependencies in the container before targeted PHPUnit runs if `app/vendor` is absent:
  `docker compose exec php composer install`
- on a fresh worktree, build the demo Tailwind CSS before functional tests if `app/public/styles/app.css` is absent:
  `docker compose exec php php /srv/app/bin/console tailwind:build --env=test`
- on a freshly created Git worktree, compile Tailwind before the full gate because functional environments render the built stylesheet:
  `docker compose exec php php /srv/app/bin/console tailwind:build`
- if a generated or Docker-written file is owned by `root` or `nobody` on the host and `apply_patch` cannot write it, make the smallest edit through `docker compose exec php` against the mounted path, then verify the host diff
- demo uploads are written by the PHP-FPM worker under `app/public/uploads`; if browser uploads fail with `mkdir(): Permission denied`, verify that directory exists and is writable by the container user. The root `docker-compose.yml` prepares `app/public/uploads/images` at PHP service startup for the demo.
- when running Docker from a real Git worktree, remember that `.git` is a file pointing to the common repository metadata outside the mounted worktree. If `./bin/agent-check` fails in the container with `fatal: not a git repository: (null)`, add a local, non-committed `docker-compose.override.yml` that mounts the common `.git` directory read-only at the same absolute path used by the worktree `.git` file, then recreate the PHP service.
- when starting a second Compose stack for a worktree while another stack is already running, override host ports to avoid collisions, for example `POSTGRES_PORT=55432 HTTP_PORT=8082 docker compose up -d`.
- when the worktree stack is started with `docker compose -p <project>`, run the final gate with the same project name, for example `COMPOSE_PROJECT_NAME=<project> ./bin/agent-check`; otherwise the script targets a different Compose project and reports that `php` is not running.
- if the repository has stale/prunable `.worktrees/*` entries or the requested clean worktree path disappears after `git worktree add`, run `git worktree prune` and create the worktree in a verified writable path such as `/tmp/adminbundle-bkl-078`; keep any Docker override used for that worktree local and uncommitted.

5. Review

- review your own diff critically
- remove unnecessary complexity
- ensure docs and tests match behavior
- after rebasing onto a moving base branch, rerun PHP syntax/container lint before the full gate; a conflict-free semantic merge can still duplicate methods or declarations
- before committing, verify `git status --short --branch` still points to the dedicated user-story branch

6. Delivery

- summarize what changed
- list tests run
- list remaining risks or follow-ups
- after a session with failed commands, retries, sandbox escalations or unclear guidance, use the `session-retrospective` skill to capture reusable lessons and update process files when useful
