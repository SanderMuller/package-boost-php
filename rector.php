<?php declare(strict_types=1);

use Pest\Rector\Rules\ToBeTrueNotFalseRector;
use SanderMuller\RectorPreset\Preset;

// sandermuller/rector-preset owns paths, cache, sets and skips; add only project
// rules and skips. Never call withCache(); turn a preset set off with a
// Preset::package() parameter. See vendor/sandermuller/rector-preset/README.md.
return Preset::package()
    ->withPhpSets(php84: true)
    ->withSkip([
        // toBeFalse/toBeTrue are strict (===); rewriting `not->toBeFalse()`
        // to `toBeTrue()` is wrong for non-boolean expected values (e.g.
        // strpos() results, which are int|false).
        ToBeTrueNotFalseRector::class,
    ]);
