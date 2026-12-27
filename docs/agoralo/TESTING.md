# Testing Agoralo modules

Agoralo modules (`protected/modules/agoralo-*`) use Codeception with the HumHub test setup
(`protected/humhub/tests`). Each module has `unit` and `functional` suites under `tests/`.

## One-time setup (local machine or cloud container)

```bash
# PHP 8.2+ with pdo_mysql, intl, gd, zip, mbstring, curl, xml, ldap, exif
COMPOSER_ALLOW_SUPERUSER=1 composer install   # plugins must run: yii2-composer writes vendor/yiisoft/extensions.php
# MariaDB with root/root on 127.0.0.1 (see protected/humhub/tests/config/common.php)
mysql -uroot -proot -e "CREATE DATABASE humhub_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
cd protected/humhub/tests
php codeception/bin/yii migrate/up --includeModuleMigrations=1 --interactive=0
php codeception/bin/yii installer/auto
php ../../vendor/bin/codecept build
```

## Run a module's tests

```bash
cd protected/modules/agoralo-participation/tests
php ../../../vendor/bin/codecept build      # after adding suites or helpers
php ../../../vendor/bin/codecept run         # all suites
php ../../../vendor/bin/codecept run unit    # one suite
```

Notes
- The module's `tests/config/test.php` lists the modules to enable (`'modules' => [...]`).
- Functional suites include `tests\codeception\_support\WebHelper`: it enables those modules
  before the suite. Without it every module route answers 404.
- If functional tests fail with "Unable to locate message source for category 'yii/bootstrap5'",
  composer ran without plugins: reinstall the vendor directory with `COMPOSER_ALLOW_SUPERUSER=1`.
- Test names follow the acceptance criteria IDs of the build pack (e.g. `testF04AC1...`).
