<?php

declare(strict_types=1);

return [
    'frontend' => [
        'ayush404/typo3-crm-integration/webhook' => [
            'target' => \Ayush404\Typo3CrmIntegration\Middleware\CrmWebhookMiddleware::class,
            'before' => [
                'typo3/cms-frontend/page-resolver',
            ],
            'after' => [
                'typo3/cms-frontend/site',
            ],
        ],
    ],
];
