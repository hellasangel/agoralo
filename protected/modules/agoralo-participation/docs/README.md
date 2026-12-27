# Agoralo Participation

Problem reports on a map, action proposals with review, consultation and the action lifecycle.

Agoralo product module (id `agoralo-participation`). Organisation-specific values are module settings
(Administration › Modules › Agoralo Participation › Configure), set per organisation through its setup profile.

Content types of this module extend HumHub `ContentActiveRecord`, so stream, comments, permissions
and search work through HumHub. For search, implement `getSearchAttributes()` on each content type.

The module is a `ContentContainerModule`: enable it in each space that should hold its content.

## Tests
```
cd protected/modules/agoralo-participation/tests
php ../../../vendor/bin/codecept build && php ../../../vendor/bin/codecept run
```
The test database and config follow `protected/humhub/tests` (see the repository CLAUDE.md).
