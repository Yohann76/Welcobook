<?php

/*
| Offer described in docs/adr/pricing.md. While billing is disabled, nobody is limited or suspended.
*/

return [
    'enabled' => (bool) env('BILLING_ENABLED', false),

    'trial_days' => 14,

    // The trial reminder e-mail leaves this many days before the trial ends.
    'trial_reminder_days' => 3,

    // Published guides stay online this long after the trial or subscription ends.
    'grace_days' => 7,

    // Ordered from the cheapest. The first plan also sets the limit during the trial.
    'plans' => [
        'standard' => [
            'label' => '1 à 3 logements',
            'price' => '9,99',
            'max_properties' => 3,
            'stripe_price' => env('STRIPE_PRICE_STANDARD'),
        ],
        'unlimited' => [
            'label' => 'Plus de 3 logements',
            'price' => '19,99',
            'max_properties' => null,
            'stripe_price' => env('STRIPE_PRICE_UNLIMITED'),
        ],
    ],
];
