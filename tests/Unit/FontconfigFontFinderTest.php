<?php

use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\Fonts\Fonts;
use Surface\Fonts\FontFinderManager;
use Surface\Fonts\FontRepository;
use Surface\Fonts\FontsServiceProvider;
use Surface\Core\Bootstrap\LoadFonts;
use Jovian\Fonts\Fontconfig\Tests\Fixtures\RecordingLog;
use Jovian\Fonts\Fontconfig\Providers\FontconfigServiceProvider;

beforeEach(function () {
    test()->previousConfig = getenv('FONTCONFIG_FILE');
    putenv('FONTCONFIG_FILE='.dirname(__DIR__).'/Fixtures/fonts.conf');

    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository([
        'fonts' => require dirname(__DIR__, 2).'/vendor/venusian/topside/config/fonts.php',
    ]));
    $app->registerInstance('log', new RecordingLog());

    $app['config']['fonts.finders.default'] = 'fontconfig';
    (new FontsServiceProvider($app))->register();
    (new FontconfigServiceProvider($app))->register();

    test()->app = $app;
    test()->finder = $app->make(FontFinderManager::class)->driver();
});

afterEach(function () {
    test()->finder->takeOffline();
    $previous = test()->previousConfig;
    putenv($previous === false ? 'FONTCONFIG_FILE' : 'FONTCONFIG_FILE='.$previous);
});

it('answers the file and face of an installed family, the nearest font for a missing one, and nothing while offline', function () {
    $finder = test()->finder;

    expect($finder->find('Fixture Sans'))->toBeNull()
        ->and(test()->app->make('log')->logged('fontconfig is offline'))->toBeTrue()
        ->and($finder->bringOnline())->toBeTrue()
        ->and($finder->online())->toBeTrue();

    $regular = $finder->find('Fixture Sans');
    $bold = $finder->find('Fixture Sans:bold');
    $missing = $finder->find('No Such Family Anywhere');
    $generic = $finder->find('sans-serif');

    expect(is_file($regular->source->file))->toBeTrue()
        ->and($regular->family)->toBe('Fixture Sans')
        ->and($regular->source->face_index)->toBe(0)
        ->and($regular->stands_in)->toBeFalse()
        ->and(basename($regular->source->file))->toBe('Sans.ttc')
        ->and(basename($bold->source->file))->toBe('Sans.ttc')
        ->and($bold->source->face_index)->toBe(1)
        ->and($bold->source->instance)->toBe(0)
        ->and($bold->stands_in)->toBeFalse()
        ->and(is_file($missing->source->file))->toBeTrue()
        ->and($missing->family)->not->toBe('No Such Family Anywhere')
        ->and($missing->stands_in)->toBeTrue()
        ->and(is_file($generic->source->file))->toBeTrue()
        ->and($generic->stands_in)->toBeFalse()
        ->and($finder->takeOffline())->toBeTrue()
        ->and($finder->online())->toBeFalse()
        ->and($finder->find('Fixture Sans'))->toBeNull();
});

it('distinguishes regular and bold instances in one variable font file', function () {
    $finder = test()->finder;

    expect($finder->bringOnline())->toBeTrue();

    $regular = $finder->find('Fixture Variable');
    $bold = $finder->find('Fixture Variable:bold');

    expect($bold->stands_in)->toBeFalse()
        ->and($bold->source->file)->toBe($regular->source->file)
        ->and($bold->source->face_index)->toBe($regular->source->face_index)
        ->and(basename($bold->source->file))->toBe('Variable.ttf')
        ->and($bold->source->instance)->toBe(2)
        ->and($bold->source->instance)->not->toBe($regular->source->instance)
        ->and($bold->source->key())->not->toBe($regular->source->key())
        ->and($finder->takeOffline())->toBeTrue();
});

it('loads the configured faces at boot and releases the registered finder', function () {
    test()->app['config']['fonts.fonts'] = [
        'body' => ['family' => 'Fixture Sans'],
        'strong' => ['family' => 'Fixture Sans:bold'],
    ];

    (new LoadFonts())->bootstrap(test()->app);

    $fonts = test()->app->make(FontRepository::class);

    expect(Fonts::names())->toBe(['body', 'strong'])
        ->and(is_file(Fonts::font('body')->file))->toBeTrue()
        ->and(basename(Fonts::font('body')->file))->toBe('Sans.ttc')
        ->and(basename(Fonts::font('strong')->file))->toBe('Sans.ttc')
        ->and(Fonts::font('body')->face_index)->toBe(0)
        ->and(Fonts::font('strong')->face_index)->toBe(1)
        ->and($fonts->font('body'))->toBe(Fonts::font('body'))
        ->and(test()->app->make('log')->warnings)->toBe([])
        // The finder's font list is let go once the listed fonts are found.
        ->and(test()->finder->online())->toBeFalse();
});
