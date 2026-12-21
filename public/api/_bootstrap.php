<?php
/**
 * Shared bootstrap for public/api/*.php — SP_ROOT + App\ PSR-4 autoload.
 */
require_once dirname(__DIR__, 2) . '/app/Bootstrap/autoload.php';
define('SP_API_ENDPOINT', basename($_SERVER['SCRIPT_FILENAME']));
