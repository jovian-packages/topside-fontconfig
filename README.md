# jovian/topside-fontconfig

Find a system font by family and style in [Venusian Topside](https://github.com/VenusianPHP/topside). When an application has no local file for a listed font, the `fontconfig` finder asks Fontconfig for the closest match. Topside keeps the path, face index and named instance under the application's font name.

## Requirements

- Linux or macOS with PHP `~8.4.27 || ^8.5.12`, including PHP 8.6.
- [ext-fontconfig](https://github.com/php-io-extensions/fontconfig) `^0.12.0`, built against Fontconfig 2.15 or later.
- A Fontconfig configuration that can see the fonts you want to use. The finder honours `FONTCONFIG_FILE`.

## Install

Choose a native package matching your PHP version and thread mode. These examples use PHP 8.4 NTS.

| Platform | Command |
|---|---|
| macOS with [Homebrew](https://github.com/php-io-extensions/homebrew-tap) | `brew install php-io-extensions/tap/php8.4-fontconfig` |
| Debian or Ubuntu with the [APT repository](https://github.com/php-io-extensions/apt) configured | `sudo apt install php8.4-fontconfig` |

Verify the module in your application's PHP. Once the 0.12 release is available through Composer, install the driver in your Topside project.

```bash
php --ri fontconfig
composer require jovian/topside-fontconfig:^0.12.0
```

## Usage

Venusian discovers [FontconfigServiceProvider](src/Providers/FontconfigServiceProvider.php) through Composer. Select the finder in the application's environment.

```dotenv
FONT_FINDER=fontconfig
```

In `config/fonts.php`, set the `fonts` entry to the names the application will use. These two names request the configured sans-serif family at regular and bold weights.

```php
'fonts' => [
    'body' => ['family' => 'sans-serif'],
    'strong' => ['family' => 'sans-serif:bold'],
],
```

After Topside boots, read a resolved source by its application name.

```php
use Surface\Fonts\Fonts;

$strong = Fonts::font('strong');
if ($strong !== null) {
    printf("%s, face %d, instance %d\n", $strong->file, $strong->face_index, $strong->instance);
}
```

## Behaviour

- **Lookup order.** Topside tries the configured file in `fonts.paths` first. If it cannot find the file, it asks the finder for `family`, falling back to the entry name when `family` is absent.
- **Substitution.** Fontconfig parses the full name and ranks the matches. If another family stands in for an explicitly named family, Topside logs a warning and keeps the match. A generic request such as `sans-serif` accepts the configured family without that warning.
- **Collections and variable fonts.** Two matches can share a path. Keep the face index and named instance with the file when passing a source to a loader. Instance zero selects the default face.
- **Lifetime.** Topside releases the finder it opened once it has resolved the list. Font loading, shaping and painting are separate services. The finder requires no sibling Jovian package.

## Testing

Run in a disposable copy of the checkout with ext-fontconfig enabled.

```bash
composer install
php -d memory_limit=128M vendor/bin/pest --ci --fail-on-skipped
```

The suite uses a private font list, a two-face collection and a variable font. It works without desktop fonts. See the [testing runbook](.okf/runbooks/testing.md) for fixture details, [SECURITY.md](SECURITY.md) for private reporting and [LICENSE](LICENSE) for the MIT license.
