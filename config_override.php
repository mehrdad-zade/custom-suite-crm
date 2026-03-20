<?php
/**
 * x CRM Environment-Aware Configuration
 * 
 * This file reads configuration from Azure App Service environment variables
 * to support multiple environments (DEV, PRD) without code changes.
 * 
 * Required App Service Application Settings:
 * - SITE_URL: Full URL of the application
 * - ENVIRONMENT: 'dev' or 'prd'
 */

// Read configuration from Azure App Service environment variables
$siteUrl = getenv('SITE_URL');
$environment = getenv('ENVIRONMENT') ?: 'dev';

// Configure site URL and XSRF protection
if ($siteUrl) {
    $sugar_config['site_url'] = $siteUrl;
    
    // Extract hostname from URL for referer checking
    $hostname = parse_url($siteUrl, PHP_URL_HOST);
    
    // Configure HTTP referer list for XSRF protection
    $sugar_config['http_referer'] = array(
        'list' => array(
            $hostname,
        ),
        'actions' => array(),
    );
    
    // Log configuration for debugging
    error_log("x CRM Config: Environment={$environment}, Site URL={$siteUrl}, Hostname={$hostname}");
} else {
    // Fallback if environment variables are not set
    error_log("WARNING: SITE_URL environment variable not set. XSRF protection may not work correctly.");
}

// Environment-specific settings
if ($environment === 'prd') {
    // Production settings - minimal logging, no debug mode
    $sugar_config['logger']['level'] = 'fatal';
    $sugar_config['developerMode'] = false;
    $sugar_config['log_memory_usage'] = false;
    $sugar_config['dump_slow_queries'] = false;
    
    // Production cache settings
    $sugar_config['cache_expire_timeout'] = 600; // 10 minutes
    
    error_log("x CRM: Running in PRODUCTION mode");
} else {
    // Development settings - verbose logging, debug mode enabled
    $sugar_config['logger']['level'] = 'debug';
    $sugar_config['developerMode'] = true;
    $sugar_config['log_memory_usage'] = true;
    $sugar_config['dump_slow_queries'] = true;
    
    // Development cache settings (shorter timeout for testing)
    $sugar_config['cache_expire_timeout'] = 60; // 1 minute
    
    error_log("x CRM: Running in DEVELOPMENT mode");
}

// Database configuration from environment variables (optional)
// Allows database credentials to be managed via App Service settings
$dbHost = getenv('DB_HOST');
$dbName = getenv('DB_NAME');
$dbUser = getenv('DB_USER');
$dbPass = getenv('DB_PASSWORD');

if ($dbHost && $dbName && $dbUser && $dbPass) {
    $sugar_config['dbconfig']['db_host_name'] = $dbHost;
    $sugar_config['dbconfig']['db_host_instance'] = '';
    $sugar_config['dbconfig']['db_user_name'] = $dbUser;
    $sugar_config['dbconfig']['db_password'] = $dbPass;
    $sugar_config['dbconfig']['db_name'] = $dbName;
    $sugar_config['db config']['db_type'] = 'mysql';
    $sugar_config['dbconfig']['db_port'] = '3306';
    $sugar_config['dbconfig']['db_manager'] = 'MysqliManager';
    
    error_log("x CRM: Database configuration loaded from environment variables");
}

?>
