<?php

declare(strict_types=1);

defined('TYPO3') or die();

return [
    'ctrl' => [
        'title' => 'CRM Lead (queue)',
        'label' => 'email',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'enablecolumns' => [
            'disabled' => 'hidden',
        ],
        'searchFields' => 'email,company,status,crm_id',
        'iconfile' => 'EXT:core/Resources/Public/Icons/T3Icons/mimetypes/mimetypes-x-sys_template.svg',
        // Personal data: keep backend access restricted to the
        // editors who actually need it (GDPR Art. 32).
        'security' => [
            'ignoreWebMountRestriction' => true,
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'email, first_name, last_name, company, phone, source,
                consent, consent_at, status, crm_id, attempts, last_error, last_synced_at',
        ],
    ],
    'columns' => [
        'email' => [
            'label' => 'Email',
            'config' => ['type' => 'input', 'eval' => 'trim,email', 'size' => 40],
        ],
        'email_hash' => [
            'label' => 'Email hash (SHA-256, internal)',
            'config' => ['type' => 'input', 'readOnly' => true, 'size' => 40],
        ],
        'first_name' => [
            'label' => 'First name',
            'config' => ['type' => 'input', 'eval' => 'trim', 'size' => 30],
        ],
        'last_name' => [
            'label' => 'Last name',
            'config' => ['type' => 'input', 'eval' => 'trim', 'size' => 30],
        ],
        'company' => [
            'label' => 'Company',
            'config' => ['type' => 'input', 'eval' => 'trim', 'size' => 30],
        ],
        'phone' => [
            'label' => 'Phone',
            'config' => ['type' => 'input', 'eval' => 'trim', 'size' => 30],
        ],
        'source' => [
            'label' => 'Source',
            'config' => ['type' => 'input', 'eval' => 'trim', 'size' => 30],
        ],
        'consent' => [
            'label' => 'Consent given',
            'config' => ['type' => 'check', 'renderType' => 'checkboxToggle'],
        ],
        'consent_at' => [
            'label' => 'Consent at',
            'config' => ['type' => 'input', 'renderType' => 'inputDateTime', 'eval' => 'datetime'],
        ],
        'status' => [
            'label' => 'Sync status',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Pending', 'value' => 'pending'],
                    ['label' => 'Synced', 'value' => 'synced'],
                    ['label' => 'Failed', 'value' => 'failed'],
                ],
            ],
        ],
        'crm_id' => [
            'label' => 'CRM record ID',
            'config' => ['type' => 'input', 'readOnly' => true, 'size' => 30],
        ],
        'attempts' => [
            'label' => 'Sync attempts',
            'config' => ['type' => 'input', 'eval' => 'int', 'readOnly' => true, 'size' => 5],
        ],
        'last_error' => [
            'label' => 'Last error (no personal data)',
            'config' => ['type' => 'text', 'readOnly' => true, 'rows' => 2],
        ],
        'last_synced_at' => [
            'label' => 'Last synced at',
            'config' => ['type' => 'input', 'renderType' => 'inputDateTime', 'eval' => 'datetime', 'readOnly' => true],
        ],
    ],
];
