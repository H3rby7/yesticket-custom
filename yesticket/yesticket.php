<?php

/**
 * Plugin Name: YesTicket
 * Plugin URI: https://www.yesticket.org/
 * Version: 2.1.0
 * Author: YesTicket
 * Author URI: https://www.yesticket.org/
 * Description: Online Ticketing
 * License: GPL2
 * Text Domain: yesticket
 * Domain Path: /src/languages
 * Requires at least: 6.2
 * Requires PHP: 7.2
 * Update URI: https://www.yesticket.org/plugins/wordpress/
 */

if (\function_exists('ytp_init_callback')) {
  // Another copy of this plugin is already running, e.g. an older version in a different folder.
  // Loading both would stop the whole website. When this copy gets activated, it replaces the other one.
  \register_activation_hook(__FILE__, function ($network_wide) {
    $running = new \ReflectionFunction('ytp_init_callback');
    $plugin_file = \dirname($running->getFileName(), 2) . '/yesticket.php';
    \deactivate_plugins(\plugin_basename($plugin_file), false, $network_wide ? null : false);
  });
  return 'skipped';
}

define('YTP_VERSION', '2.1.0');
define('YTP_PLUGIN_FILE', __FILE__);

include_once(__DIR__ . "/src/functions.php");
