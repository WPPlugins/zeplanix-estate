<?php
/**
 * Zeplanix shared core – bootstrap. Loaded once by the loader (highest version wins).
 * Contains only platform-neutral building blocks plus thin WordPress helpers.
 *
 * @package Zeplanix\Core
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/src/Money.php';
require_once __DIR__ . '/src/StayDates.php';
require_once __DIR__ . '/src/Schema.php';
