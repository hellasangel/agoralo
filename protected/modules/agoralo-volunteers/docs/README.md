# Agoralo Volunteers

Volunteer profiles and search, volunteer actions with slots and waiting lists.

Agoralo product module (id `agoralo-volunteers`). Organisation-specific values are module settings
(Administration › Modules › Agoralo Volunteers › Configure), set per organisation through its setup profile.

Content types of this module extend HumHub `ContentActiveRecord`, so stream, comments, permissions
and search work through HumHub. For search, implement `getSearchAttributes()` on each content type.

The module is a `ContentContainerModule`: enable it in each space that should hold its content.

## Tests
```
cd protected/modules/agoralo-volunteers/tests
php ../../../vendor/bin/codecept build && php ../../../vendor/bin/codecept run
```
The test database and config follow `protected/humhub/tests` (see the repository CLAUDE.md).
