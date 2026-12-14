<?php

namespace Jovian\Fonts\Fontconfig\Fonts;

use FcConfig;
use FcPattern;
use Surface\Fonts\FontsAPI;

/**
 * Holds every ext-fontconfig call the font finder makes.
 */
class FontconfigFontsAPI extends FontsAPI
{
    public function available(): bool
    {
        return extension_loaded('fontconfig');
    }

    /**
     * A configuration of the finder's own, with the system's font list loaded from fontconfig's
     * cache; null when fontconfig refuses.
     */
    public function loadConfig(): ?FcConfig
    {
        return FcInitLoadConfigAndFonts();
    }

    public function destroyConfig(FcConfig $config): void
    {
        FcConfigDestroy($config);
    }

    /**
     * $name read as fontconfig's font name syntax ("Helvetica:bold"); null when it cannot be read.
     */
    public function parse(string $name): ?FcPattern
    {
        return FcNameParse($name);
    }

    /**
     * The installed font fontconfig ranks first for $pattern, after the configuration's and the
     * default substitutions; null when it has none.
     */
    public function match(FcConfig $config, FcPattern $pattern): ?FcPattern
    {
        $results = null;

        FcConfigSubstitute($config, $pattern, FcMatchPattern);
        FcDefaultSubstitute($pattern);
        $match = FcFontMatch($config, $pattern, $result);

        if (!is_null($match) && $result === FcResultMatch) {
            $results = $match;
        } elseif (!is_null($match)) {
            FcPatternDestroy($match);
        }

        return $results;
    }

    /**
     * Every value $pattern holds for the string object $object, in order.
     *
     * @return array<int, string>
     */
    public function strings(FcPattern $pattern, string $object): array
    {
        $results = [];

        for ($n = 0; FcPatternGetString($pattern, $object, $n, $value) === FcResultMatch; $n++) {
            $results[] = $value;
        }

        return $results;
    }

    public function integer(FcPattern $pattern, string $object): ?int
    {
        return FcPatternGetInteger($pattern, $object, 0, $value) === FcResultMatch ? $value : null;
    }

    public function destroyPattern(FcPattern $pattern): void
    {
        FcPatternDestroy($pattern);
    }
}
