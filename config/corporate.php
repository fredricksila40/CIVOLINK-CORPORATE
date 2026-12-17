<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Corporate website configuration
    |--------------------------------------------------------------------------
    | Site-wide defaults plus per-page SEO metadata. Canonical URLs always
    | point at the apex HTTPS domain (S-04), independent of the host serving
    | the request (local preview or production).
    */

    'title' => 'CIVOLINK',
    'tagline' => 'CONNECTING IDEAS · BUILDING SOLUTIONS',
    'meta_description' => 'CIVOLINK is a technology and business brand: wireless internet and ICT support, plus independently engineered digital products under one coherent identity.',

    'og_title' => 'CIVOLINK — CONNECTING IDEAS · BUILDING SOLUTIONS',
    'og_description' => 'CIVOLINK is a technology and business brand: wireless internet and ICT support, plus independently engineered digital products under one coherent identity.',
    'og_image' => '/assets/logos/CIVOLINK_Primary.png',

    'canonical_base' => 'https://civolink.co.ke',

    /*
    | Per-page SEO metadata (titles and descriptions verified from the
    | approved static pages in website/ — no invented claims).
    */
    'pages' => [
        'home' => [
            'title' => 'CIVOLINK — CONNECTING IDEAS · BUILDING SOLUTIONS',
            'description' => 'CIVOLINK is a technology and business brand: wireless internet and ICT support, plus independently engineered digital products under one coherent identity.',
        ],
        'about' => [
            'title' => 'About CIVOLINK — CIVOLINK ENTERPRISES',
            'description' => 'CIVOLINK is the public brand of CIVOLINK ENTERPRISES, a registered business name in Kenya: one identity over independently engineered products.',
        ],
        'services' => [
            'title' => 'Services — CIVOLINK',
            'description' => 'Wireless internet and ICT support from CIVOLINK, plus business software in development: CIVOLINK WIFI and Biashara Flow — with honest status for each.',
        ],
        'platforms' => [
            'title' => 'Our Platforms — CIVOLINK',
            'description' => 'The platforms under the CIVOLINK brand: managed Wi-Fi, business management software and planned services — each independently engineered.',
        ],
        'technology' => [
            'title' => 'Technology — CIVOLINK',
            'description' => 'How CIVOLINK systems are built: independent applications, explicit boundaries, honest status — engineering principles from an active product portfolio.',
        ],
        'contact' => [
            'title' => 'Contact — CIVOLINK',
            'description' => 'Contact CIVOLINK: general, partnership and technical enquiry routes. Contact channels are being confirmed and are published here as soon as they are approved.',
        ],
        'privacy-policy' => [
            'title' => 'Privacy Policy (Draft) — CIVOLINK',
            'description' => 'Draft privacy policy for the CIVOLINK corporate website — pending owner approval before publication.',
        ],
        'terms' => [
            'title' => 'Terms of Use (Draft) — CIVOLINK',
            'description' => 'Draft terms of use for the CIVOLINK corporate website — pending owner approval before publication.',
        ],
    ],

];
