---
type: Runbook
title: Testing
description: Exercise the Topside font finder against a private Fontconfig configuration.
resource: tests/Unit/FontconfigFontFinderTest.php
tags: [fontconfig, pest]
status: draft
generated: { by: codex, at: 2026-12-21T18:14:34+00:00 }
---

# Run the suite

Use PHP with ext-fontconfig 0.12.x. Start in the package root and use a fresh copy for each PHP build.

```bash
php --ri fontconfig
workbench="$(mktemp -d)"
cp -R composer.json phpunit.xml config src tests "$workbench/"
cd "$workbench"
composer update --prefer-stable --no-interaction --no-progress
XDG_CACHE_HOME="$workbench/cache" php -d memory_limit=128M vendor/bin/pest --ci --fail-on-skipped
```

Discard the workbench after testing. Composer resolves published Topside and framework packages. No sibling checkout is required.

# Fixtures

The [suite](../../tests/Unit/FontconfigFontFinderTest.php) temporarily selects [fonts.conf](../../tests/Fixtures/fonts.conf) with FONTCONFIG_FILE and restores the previous setting after each test. The configuration sees only the fixture directory. The sans-serif alias prefers Fixture Sans.

- Sans.ttc has regular and bold faces at indices 0 and 1.
- Variable.ttf has a weight axis with named regular and bold instances. Bold is instance 2 of face 0.

Both files are original minimal fonts. Pest uses them directly. To regenerate them intentionally, run `python3 tests/Fixtures/build-fonts.py` with FontTools 4.69.1. Check the binary changes alongside the generator.

# CI

[tests.yml](../../.github/workflows/tests.yml) runs PHP 8.4, 8.5 and 8.6 on Ubuntu 24.04. Every job checks the PHP series, libfontconfig development files and fixtures, builds ext-fontconfig from 0.12.x and verifies the loaded module before Composer. All three scenarios must run.

Each main push checks the latest default-branch push of the same workflow at that exact SHA. A verified success skips the remaining steps. Any uncertainty triggers fresh tests. Pull requests and manual dispatches run the suite. Superseded runs cancel by event and ref. Tags do not trigger this workflow.
