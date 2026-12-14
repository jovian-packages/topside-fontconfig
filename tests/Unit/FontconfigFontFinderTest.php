<?php

use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\Fonts\Fonts;
use Surface\Fonts\FontRepository;
use Surface\Fonts\FontsServiceProvider;
use Surface\Core\Bootstrap\LoadFonts;
use Jovian\Fonts\Fontconfig\Fonts\FontconfigFontFinder;
use Jovian\Fonts\Fontconfig\Tests\Fixtures\RecordingLog;
use Jovian\Fonts\Fontconfig\Providers\FontconfigServiceProvider;

/**
 * A family each machine family installs, asked for by name, with the file and face its bold sits
 * in: the Mac keeps Helvetica's styles as faces of one file, Debian keeps DejaVu's in a file each.
 *
 * @return array{family: string, regular_file: string, bold_file: string, bold_face: int}
 */
function systemFamily(): array
{
    return device_os_family() === 'mac'
        ? ['family' => 'Helvetica', 'regular_file' => 'Helvetica.ttc', 'bold_file' => 'Helvetica.ttc', 'bold_face' => 1]
        : ['family' => 'DejaVu Sans', 'regular_file' => 'DejaVuSans.ttf', 'bold_file' => 'DejaVuSans-Bold.ttf', 'bold_face' => 0];
}

/**
 * A variable family this machine family installs, whose bold is a named instance of the file its
 * regular is in; null on a machine without one.
 */
function variableSystemFamily(): ?string
{
    $results = null;

    if (device_os_family() === 'mac') {
        $results = 'System Font';
    } elseif (is_file('/usr/share/fonts/opentype/cantarell/Cantarell-VF.otf')) {
        $results = 'Cantarell';
    }

    return $results;
}

beforeEach(function () {
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository([
        'fonts' => require dirname(__DIR__, 2).'/vendor/venusian/topside/config/fonts.php',
    ]));
    $app->registerInstance('log', new RecordingLog());

    test()->app = $app;
});

afterEach(function () {
    (new FontconfigFontFinder(test()->app))->takeOffline();
});

it('answers the file and face of an installed family, the nearest font for a missing one, and nothing while offline', function () {
    $system = systemFamily();
    $finder = new FontconfigFontFinder(test()->app);

    expect($finder->find($system['family']))->toBeNull()
        ->and(test()->app->make('log')->logged('fontconfig is offline'))->toBeTrue()
        ->and($finder->bringOnline())->toBeTrue()
        ->and($finder->online())->toBeTrue();

    $regular = $finder->find($system['family']);
    $bold = $finder->find("{$system['family']}:bold");
    $missing = $finder->find('No Such Family Anywhere');
    $generic = $finder->find('sans-serif');

    expect(is_file($regular->source->file))->toBeTrue()
        ->and($regular->family)->toBe($system['family'])
        ->and($regular->stands_in)->toBeFalse()
        ->and(basename($regular->source->file))->toBe($system['regular_file'])
        ->and(basename($bold->source->file))->toBe($system['bold_file'])
        ->and($bold->source->face_index)->toBe($system['bold_face'])
        ->and($bold->source->instance)->toBe(0)
        ->and($bold->stands_in)->toBeFalse()
        ->and(is_file($missing->source->file))->toBeTrue()
        ->and($missing->family)->not->toBe('No Such Family Anywhere')
        ->and($missing->stands_in)->toBeTrue()
        ->and(is_file($generic->source->file))->toBeTrue()
        ->and($generic->stands_in)->toBeFalse()
        ->and($finder->takeOffline())->toBeTrue()
        ->and($finder->online())->toBeFalse()
        ->and($finder->find($system['family']))->toBeNull();
});

it('answers the named instance a variable family\'s bold is, in the file its regular is in', function () {
    $family = variableSystemFamily();
    $finder = new FontconfigFontFinder(test()->app);

    expect($finder->bringOnline())->toBeTrue();

    $regular = $finder->find($family);
    $bold = $finder->find("{$family}:bold");

    expect($bold->stands_in)->toBeFalse()
        ->and($bold->source->file)->toBe($regular->source->file)
        ->and($bold->source->face_index)->toBe($regular->source->face_index)
        ->and($bold->source->instance)->toBeGreaterThan(0)
        ->and($bold->source->instance)->not->toBe($regular->source->instance)
        ->and($bold->source->key())->not->toBe($regular->source->key())
        ->and($finder->takeOffline())->toBeTrue();
})->skip(fn (): bool => is_null(variableSystemFamily()), 'this machine has no variable family at a known name');

it('is added to topside\'s font finder manager by its provider, and loads the listed system fonts at boot', function () {
    $system = systemFamily();
    test()->app['config']['fonts.finders.default'] = 'fontconfig';
    test()->app['config']['fonts.fonts'] = [
        'body' => ['family' => $system['family']],
        'strong' => ['family' => "{$system['family']}:bold"],
    ];

    (new FontsServiceProvider(test()->app))->register();
    (new FontconfigServiceProvider(test()->app))->register();
    (new LoadFonts())->bootstrap(test()->app);

    $fonts = test()->app->make(FontRepository::class);

    expect(Fonts::names())->toBe(['body', 'strong'])
        ->and(is_file(Fonts::font('body')->file))->toBeTrue()
        ->and(basename(Fonts::font('body')->file))->toBe($system['regular_file'])
        ->and(basename(Fonts::font('strong')->file))->toBe($system['bold_file'])
        ->and(Fonts::font('strong')->face_index)->toBe($system['bold_face'])
        ->and($fonts->font('body'))->toBe(Fonts::font('body'))
        ->and(test()->app->make('log')->warnings)->toBe([])
        // The finder's font list is let go once the listed fonts are found.
        ->and((new FontconfigFontFinder(test()->app))->online())->toBeFalse();
});
