<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Payload Guards
    |--------------------------------------------------------------------------
    |
    | All other settings of Livewire come from the package, but this group is
    | replaced as a whole. The editor of the admin panel sends its changes by
    | their place in the document, and the default depth of 10 refuses every
    | change inside a nested list.
    |
    */

    'payload' => [
        'max_size' => 1024 * 1024,
        'max_nesting_depth' => 32,
        'max_calls' => 50,
        'max_components' => 200,
    ],

];
