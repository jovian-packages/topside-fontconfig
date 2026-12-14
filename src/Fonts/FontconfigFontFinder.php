<?php

namespace Jovian\Fonts\Fontconfig\Fonts;

use FcConfig;
use FcPattern;
use Surface\Fonts\FontFinder;
use Surface\Contracts\Fonts\InstalledFont;
use Surface\Contracts\Drawing\Commands\FontSource;

class FontconfigFontFinder extends FontFinder
{
    /**
     * The finder's own configuration, so taking the finder offline frees its font list without
     * touching the one another library in the process may be using.
     */
    protected ?FcConfig $config = null;

    public function bringOnline(): bool
    {
        $results = $this->online();

        if (!$results) {
            /** @var FontconfigFontsAPI $api */
            $api = $this->api;

            if (!$api->available()) {
                $this->logFailure('Fontconfig is not available: ext-fontconfig is not loaded.');
            } else {
                $this->config = $api->loadConfig();

                if (is_null($this->config)) {
                    $this->logFailure('Fontconfig refused to load its configuration and font list.');
                } else {
                    $results = $this->occupy(true);
                }
            }
        }

        return $results;
    }

    public function takeOffline(): bool
    {
        if (!is_null($this->config)) {
            $this->api->destroyConfig($this->config);
            $this->config = null;
        }

        $this->occupy(false);

        return true;
    }

    public function find(string $name): ?InstalledFont
    {
        $results = null;

        /** @var FontconfigFontsAPI $api */
        $api = $this->api;

        if (!$this->online() || is_null($this->config)) {
            $this->logFailure("Font [{$name}] was not looked for: fontconfig is offline.");
        } else {
            $pattern = $api->parse($name);

            if (is_null($pattern)) {
                $this->logFailure("Font [{$name}] was not looked for: fontconfig cannot read the name.");
            } else {
                $asked = $api->strings($pattern, FC_FAMILY);
                $match = $api->match($this->config, $pattern);
                $api->destroyPattern($pattern);

                if (!is_null($match)) {
                    $results = $this->installed($api, $match, $asked);
                    $api->destroyPattern($match);
                }
            }
        }

        return $results;
    }

    /**
     * @param array<int, string> $asked the families the name asked for, before substitution
     */
    protected function installed(FontconfigFontsAPI $api, FcPattern $match, array $asked): ?InstalledFont
    {
        $results = null;
        $file = $api->strings($match, FC_FILE)[0] ?? null;

        if (!is_null($file)) {
            $families = $api->strings($match, FC_FAMILY);
            // fontconfig keeps a variable font's named instance in the index's upper 16 bits, counted
            // from 1, and the face in the lower 16.
            $index = $api->integer($match, FC_INDEX) ?? 0;

            $results = new InstalledFont(
                new FontSource($file, $index & 0xFFFF, [], $index >> 16),
                $families[0] ?? '',
                $this->standsIn($asked, $families),
            );
        }

        return $results;
    }

    /**
     * Whether fontconfig answered a family other than the one asked for. A file lists its family
     * under several names, one for each language, so any of them answers the name. A generic
     * family such as "sans-serif" is always answered by some other family, which is what it asks for.
     *
     * @param array<int, string> $asked
     * @param array<int, string> $families
     */
    protected function standsIn(array $asked, array $families): bool
    {
        $results = false;
        $first = strtolower($asked[0] ?? '');
        $generic = ['', 'sans-serif', 'sans', 'serif', 'monospace', 'mono', 'cursive', 'fantasy', 'system-ui', 'emoji', 'math'];

        if (!in_array($first, $generic, true)) {
            $results = !in_array($first, array_map('strtolower', $families), true);
        }

        return $results;
    }

    protected function wireAPILibrary(): void
    {
        $this->api = new FontconfigFontsAPI();
    }
}
