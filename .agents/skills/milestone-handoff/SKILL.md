---
name: milestone-handoff
description: >-
  Use this skill at the end of a work session or upon completing a milestone to verify repository
  cleanliness and persist exact progress, verified status, and next steps into .agents/memory/PROJECT_STATE.md.
---

# Milestone Handoff & Persistent Memory Update

Always execute this procedure before ending a milestone or pausing work so the next agent session has complete context.

## Steps

1. **Verify final state in Docker:**
   - Confirm `docker compose ps` shows all services `healthy`.
   - Confirm `composer dump-autoload --optimize` and `php -l` pass after the final edit.
   - Confirm no temporary test files or test database records remain.

2. **Check repository files:**
   - Run `git status -s` to inspect all modified and untracked files.
   - Verify `.env` and `vendor/` remain ignored by `.gitignore` and no secrets appear in tracked files.

3. **Update `.agents/memory/PROJECT_STATE.md`:**
   - Record the current date/time, the latest completed milestone, exact verified endpoints and test results, active architecture decisions, and any caveats/known configurations.
   - Write an explicit, actionable checklist for the next milestone (`Siguiente Hito`) so a new agent can resume immediately without re-exploring from scratch.

4. **Summarize clearly for the user:**
   - Report only verified files, symbols, endpoints, and observed test results with clickable `file:///` links.
