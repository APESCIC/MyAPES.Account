<?php

return [
    'default_skin' => 'glassy',
    'default_mode' => 'system',
    'skins' => [
        'glassy' => ['label' => 'Glassy', 'css' => 'resources/css/themes/glassy.css'],
        'jungle' => ['label' => 'Jungle', 'css' => 'resources/css/themes/jungle.css'],
    ],
    'modes' => ['light', 'dark', 'system'],
    // Public embeds offer Glassy only until Jungle is ready to ship (#1007).
    'embed_skins' => ['glassy'],
];
