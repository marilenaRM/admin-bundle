---
name: session-retrospective
description: Capture and apply lessons learned after a coding session, PR, failed command, sandbox issue, review, or user question asking whether anything slowed Codex down. Use when Codex should identify missing/incorrect project guidance, update local agent/process files, make necessary project corrections, and report what changed.
---

# Session Retrospective

Use this skill at the end of a meaningful task or when the user asks whether anything in the session slowed execution.

## Workflow

1. Identify friction

- Review failed commands, retries, clarifying assumptions, sandbox escalations, wrong paths, missing docs, stale backlog entries, and misleading instructions.
- Separate project defects from agent-process gaps.
- Ignore ordinary implementation complexity unless it exposed missing guidance.

2. Decide where the lesson belongs

- Put reusable workflow guidance in `.codex/workflow.md`, `AGENTS.md`, or a project-local skill.
- Put public user-facing behavior in `README.md` or `docs/`.
- Put backlog status or next work in `BACKLOG.md` and `.codex/next-task.md`.
- Do not update project files for one-off facts that are not likely to recur.

3. Apply corrections

- Keep edits small and factual.
- Preserve untracked or unrelated user files.
- If `.codex/` is sandbox read-only, request escalation instead of working around the sandbox.
- If a command failed because a path was wrong, record the correct path in the relevant workflow file.

4. Validate

- Validate changed skills with the skill validator.
- For project behavior changes, run targeted tests and `./bin/agent-check`.
- For documentation/process-only changes, run the lightest meaningful validation and state what was not run.

5. Report

- State the friction found.
- List files updated.
- Say whether project behavior changed.
- Mention remaining untracked files only when relevant to delivery or commit hygiene.

## AdminBundle Notes

- Docker mounts this repository at `/srv` and the demo app at `/srv/app`.
- Run targeted PHPUnit from the container with paths rooted at `/srv`, for example:

```bash
docker compose exec php php /srv/app/vendor/bin/phpunit --configuration /srv/phpunit.xml.dist /srv/tests/Unit/Routing/AdminRouteLoaderTest.php
```

- `./bin/agent-check` remains the final release gate for user stories.
- GitHub CLI operations may need sandbox network escalation even when `git push` succeeds.
