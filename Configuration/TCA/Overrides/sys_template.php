<?php

declare(strict_types=1);

defined('TYPO3') or die();

\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile(
    'typo3_crm_integration',
    'Configuration/TypoScript',
    'TYPO3 CRM Integration'
);
