# Agent guidance — jovian/topside-fontconfig

1. Start with [the package notes](.okf/index.md). Follow Topside's `Surface\Contracts\Fonts\FontFinderDriver`, `InstalledFont` and `Surface\Contracts\Drawing\Commands\FontSource` contracts. Discuss contract changes first.
2. Keep matching and substitution in Fontconfig. Route native calls through `FontconfigFontsAPI`. Preserve the requested families before substitution, distinguish generic names from missing explicit families and split the face and named instance in `FC_INDEX`.
3. Keep the configuration private to the finder. Destroy the patterns it owns and release its configuration on shutdown. Leave file lookup, logging of substitutions and boot sequencing to Topside.
4. Use ext-fontconfig directly. Keep sibling Jovian packages, Lustrous and FFI out of production and tests. Consult the native stubs and ask Angel before changing extension bindings.
5. Follow the [testing runbook](.okf/runbooks/testing.md) in a disposable copy. Keep generated dependencies and lock files out of the checkout. Use the private test configuration and bundled fixtures. Avoid host font assumptions, performance thresholds and isolated edge cases.
6. Keep the three jobs, Sequoia, Noble Arm64 and Noble x86, each with PHP 8.4, 8.5 and 8.6, NTS and ZTS. Take ext-fontconfig from brew and apt. Preserve the extension preflight, branch-only pushes, exact-commit reuse on main and cancellation of superseded runs. Keep publishing separate.
7. Maintain README, the relevant knowledge notes and log for behaviour changes. Update SECURITY.md when handling of inputs, files or native resources changes. This package follows the 0.12 line.
