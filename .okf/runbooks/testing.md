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

[tests.yml](../../.github/workflows/tests.yml) runs three jobs: Sequoia, Noble Arm64 and Noble x86. Each runs PHP 8.4, 8.5 and 8.6, NTS and ZTS, through `.github/scripts/cells.sh` on macOS and `.github/scripts/linux-cells.sh` in an `ubuntu:noble` container. Sequoia runs on the runner the variable `RUNNER_MACOS_15` names. Pull requests, and every run while the variable is unset, use GitHub's own. ext-fontconfig comes from php-io-extensions/tap on macOS and from the php-io-extensions apt repository on Noble, where Fontconfig has to be 2.15.0 or later. All three scenarios must run: a skipped test fails its PHP. Every PHP runs even after one fails.

A push to main reuses the latest default-branch push result only when that run succeeded at the exact commit. Pull requests and manual dispatches always run fresh tests. Superseded runs are cancelled by event and ref. Tags do not trigger this workflow.
