<?php

/**
 * TYPO3 environment-driven overrides.
 *
 * This file is loaded after config/system/settings.php and lets the Docker /
 * docker-compose / DDEV containers inject the database connection (and a few
 * other settings) through environment variables instead of committing
 * credentials to settings.php.
 *
 * Recognised environment variables:
 *   TYPO3_DB_HOST, TYPO3_DB_PORT, TYPO3_DB_NAME, TYPO3_DB_USER,
 *   TYPO3_DB_PASSWORD, TYPO3_DB_DRIVER
 *   TYPO3_TRUSTED_HOSTS  (regex for trustedHostsPattern, optional)
 */

defined('TYPO3') or die();

$dbHost = getenv('TYPO3_DB_HOST');

if ($dbHost !== false && $dbHost !== '') {
    $GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default'] = array_merge(
        $GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default'] ?? [],
        [
            'driver' => getenv('TYPO3_DB_DRIVER') ?: 'mysqli',
            'host' => $dbHost,
            'port' => (int)(getenv('TYPO3_DB_PORT') ?: 3306),
            'dbname' => getenv('TYPO3_DB_NAME') ?: 'typo3',
            'user' => getenv('TYPO3_DB_USER') ?: 'typo3',
            'password' => getenv('TYPO3_DB_PASSWORD') ?: '',
            'charset' => 'utf8mb4',
            'tableoptions' => [
                'charset' => 'utf8mb4',
                'collate' => 'utf8mb4_unicode_ci',
            ],
        ]
    );
}

// Allow the reverse proxy / container hostname to serve the site.
$trustedHosts = getenv('TYPO3_TRUSTED_HOSTS');
if ($trustedHosts !== false && $trustedHosts !== '') {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['trustedHostsPattern'] = $trustedHosts;
}

// Keep PHP deprecation notices from third-party extensions (e.g.
// tritum/repeatable-form-elements on PHP 8.4) non-fatal, even in the
// Development context, so they don't break frontend rendering.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['exceptionalErrors'] = E_WARNING | E_RECOVERABLE_ERROR;
