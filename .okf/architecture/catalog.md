---
type: Module
title: System font finder
description: Fontconfig name matching and conversion to a Topside font source.
resource: src/Fonts/FontconfigFontFinder.php
tags: [fontconfig, fonts]
status: draft
generated: { by: codex, at: 2026-12-21T18:14:34+00:00 }
sources:
  - id: finder
    resource: src/Fonts/FontconfigFontFinder.php
    title: FontconfigFontFinder
  - id: api
    resource: src/Fonts/FontconfigFontsAPI.php
    title: FontconfigFontsAPI
  - id: provider
    resource: src/Providers/FontconfigServiceProvider.php
    title: FontconfigServiceProvider
---

# System font finder

The provider extends Topside's FontFinderManager under `fontconfig`. Its configuration key is `fonts.finders.drivers.fontconfig`. There are currently no driver options. Topside reads `FONT_FINDER` for the default driver and checks application files first.

The finder loads its own configuration with `FcInitLoadConfigAndFonts`. It logs a warning and returns null for an offline lookup. While online, it parses the name, saves the requested families, applies configuration and default substitutions and asks `FcFontMatch` for the best candidate.

A usable match needs `FC_FILE`. The low 16 bits of `FC_INDEX` hold the collection face. The upper bits identify a named instance. Both go into the font source, with no explicit variation coordinates. The first matched family names the result. For an explicit family the finder compares the first requested name with all family names on the match, ignoring ASCII case. A generic family accepts the configured substitute.

Topside keeps the source and logs a warning for a stand-in. It takes the finder it opened offline after resolving the list. The finder destroys its configuration without replacing the process-wide default.

The [earlier catalog](catalog-legacy.md) is retained for historical context.
