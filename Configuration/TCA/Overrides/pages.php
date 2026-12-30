<?php

declare(strict_types=1);

defined('TYPO3') or die();

// Allow storing lead queue records on a normal page (e.g. a
// restricted "CRM leads" sys folder / page). Restrict backend
// user group access to that page - it contains personal data.
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::allowTableOnStandardPages(
    'tx_typo3crmintegration_domain_model_lead'
);
