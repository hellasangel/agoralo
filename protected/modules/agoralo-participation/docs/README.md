# Agoralo Participation

Problem reports on a map, action proposals with review, consultation and the action lifecycle.

Agoralo product module (id `agoralo-participation`). Organisation-specific values are module settings
(Administration › Modules › Agoralo Participation › Configure), set per organisation through its setup profile.

Content types of this module extend HumHub `ContentActiveRecord`, so stream, comments, permissions
and search work through HumHub. For search, implement `getSearchAttributes()` on each content type.

The module is a `ContentContainerModule`: enable it in each space that should hold its content.

## Action proposals and consultation
- Pillars: the spaces in the setting "Spaces for action proposals" in which the module is enabled.
- Proposal form: `/agoralo-participation/action/create` (pillar chosen in the form; `?pillar=<space guid>`
  preselects one). Also "Propose an action" in the space menu of every pillar, and
  "Propose an action from this post" on posts in pillar spaces.
- A submitted proposal is a private draft: only the author, the admins of the space and platform
  admins can open it. Generic content controls (publish draft, visibility, schedule, move) are
  hidden and refused on the server.
- Review queue "Proposals to review": `/agoralo-participation/review/index` (space menu for space
  admins, administration menu for platform admins). Approve = coordinator + duration, publishes
  the proposal and starts the consultation; reject = reason (≥ 10 characters) shown to the author.
  The author gets a notification in both cases. No edits after approval or rejection.
- Consultation: duration default/min/max from the settings; the coordinator or an admin can
  extend it up to the maximum from its start. `cron/run` (every minute) closes due consultations:
  stage "Under evaluation", comments locked and refused by the server.

## Tests
```
cd protected/modules/agoralo-participation/tests
php ../../../vendor/bin/codecept build && php ../../../vendor/bin/codecept run
```
The test database and config follow `protected/humhub/tests` (see the repository CLAUDE.md).
