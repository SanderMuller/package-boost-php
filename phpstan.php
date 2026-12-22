<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

return Preset::package()
    ->withParameters([
        'type_perfect' => [
            'no_param_type_removal' => true,
            'no_isset_on_object' => true,
            'no_empty_on_object' => true,
        ],
    ])
    ->withIgnoredError(identifier: 'new.internalClass', paths: ['tests/*'], reportUnmatched: false)
    ->withIgnoredError(identifier: 'property.notFound', paths: ['tests/*'], reportUnmatched: false)
    ->withIgnoredError(identifier: 'method.nonObject', paths: ['tests/*'], reportUnmatched: false)
    ->build();
