# Auto Moderator

Rule criteria and actions for Flarum 2. Check enabled drivers before configuring rules. Money requires the Money extension. Test a synthetic group assignment twice and confirm the second pass has no duplicate effect. Retains Alexander Skvortsov’s 2021 notices, the upstream MIT file and the [Money license](LICENSE.money) from AntoineFr.

`nodeloc/flarum-auto-moderator` · `0.1.0` · extension ID `nodeloc-auto-moderator`

Requires Flarum `^2.0.2` and PHP `^8.3` through Core. Development baseline is Core 2.0.2 and PHP 8.5.

SmartTeachCN maintains this independent port of [nodeloc1/flarum-auto-moderator](https://github.com/nodeloc1/flarum-auto-moderator/tree/e643580f6821883cc83e4063b5b4253d4dcd66d3). The original package name and extension ID preserve compatibility. Do not install it alongside the upstream package. Report port issues here.

## Install from source

Use a disposable Flarum installation first. Back up the database and assets before enabling. From the forum root, place the checkout in a sibling directory and select a reviewed commit. Keep the checkout available to Composer.

```sh
git clone --branch main https://github.com/SmartTeachCN/flarum-auto-moderator.git ../flarum-auto-moderator
read -r -p "Reviewed commit SHA " revision
git -C ../flarum-auto-moderator checkout --detach "${revision:?}"
(cd ../flarum-auto-moderator/js && npm ci --ignore-scripts --no-audit && npm run build)
composer config repositories.flarum-auto-moderator path ../flarum-auto-moderator
composer require "nodeloc/flarum-auto-moderator:0.1.0"
php flarum extension:enable nodeloc-auto-moderator
php flarum migrate -n
php flarum cache:clear
```

## Development and checks

Run `composer validate --no-check-publish` and `git ls-files -z '*.php' | xargs -0 -n 1 php -l` in the checkout. Use Node 22 and the committed npm lock. Build before installing or packaging and run `npm run dev` in `js/` while editing. The source branch excludes generated bundles.

Before publishing, repeat the functional checks above in a fresh forum and record the exact commit and dependency lock. This development checkout carries no stable release designation.

## License

[MIT](LICENSE.md). Retain all applicable third-party notices.
