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
    ->build();
