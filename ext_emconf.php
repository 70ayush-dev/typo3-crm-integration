<?php

declare(strict_types=1);

$EM_CONF[$_EXTKEY] = [
    'title' => 'TYPO3 CRM Integration (CRM-Schnittstelle)',
    'description' => 'Example extension: sync form leads to a generic REST CRM (HubSpot / Salesforce patterns), HMAC-verified webhooks, scheduler retry queue. Consent-gated, secrets via environment variables only.',
    'category' => 'services',
    'author' => 'Ayush Singh',
    'author_email' => '',
    'author_company' => 'ayush404.in',
    'state' => 'beta',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '11.5.0-14.99.99',
            'php' => '8.1.0-8.99.99',
            'extbase' => '11.5.0-14.99.99',
            'scheduler' => '11.5.0-14.99.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
    'autoload' => [
        'psr-4' => [
            'Ayush404\\Typo3CrmIntegration\\' => 'Classes/',
        ],
    ],
];
