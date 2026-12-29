<?php

namespace YesTicket;

use \WP_Error;
use \WP_Http;

include_once(__DIR__ . "/functions.php");

/**
 * Offers updates of this plugin inside of WordPress. They come from yesticket.org instead of wordpress.org.
 * 
 * WordPress 5.8 and newer calls us because of the 'Update URI' in the plugin header.
 * Older versions don't know this header, there the plugin has to be updated by hand.
 * 
 * @see https://developer.wordpress.org/reference/hooks/update_plugins_hostname/
 */
class Updater
{
  /**
   * Describes the current version: version, requires, requires_php, tested, changelog (HTML per language)
   */
  const INFO_URL = 'https://www.yesticket.org/plugins/wordpress/update.json';

  const PACKAGE_URL = 'https://www.yesticket.org/plugins/wordpress/wordpress_yesticket.zip';

  const SLUG = 'wordpress_yesticket';

  static public function registerHooks()
  {
    \add_filter('update_plugins_www.yesticket.org', array(self::class, 'getUpdate'), 10, 3);
    \add_filter('plugins_api', array(self::class, 'getDetails'), 10, 3);
    \add_filter('upgrader_source_selection', array(self::class, 'keepFolder'), 10, 4);
  }

  /**
   * Hooked in 'update_plugins_www.yesticket.org'
   * 
   * @param array|false $update
   * @param array $plugin_data headers of the plugin
   * @param string $plugin_file
   * 
   * @return array|false the current version, WordPress compares it to the installed one
   */
  static public function getUpdate($update, $plugin_data, $plugin_file)
  {
    if ($plugin_file !== \plugin_basename(YTP_PLUGIN_FILE)) {
      return $update;
    }
    $info = self::getInfo();
    if (!$info) {
      return $update;
    }
    return array(
      'slug' => self::SLUG,
      'version' => $info['version'],
      'url' => 'https://www.yesticket.org/',
      'package' => self::PACKAGE_URL,
      'requires' => $info['requires'],
      'requires_php' => $info['requires_php'],
      'tested' => $info['tested'],
    );
  }

  /**
   * Hooked in 'plugins_api', fills the window 'View details'
   * 
   * @param object|false $result
   * @param string $action
   * @param object $args
   * 
   * @return object|false
   */
  static public function getDetails($result, $action, $args)
  {
    if ($action !== 'plugin_information' || !isset($args->slug) || $args->slug !== self::SLUG) {
      return $result;
    }
    $info = self::getInfo();
    if (!$info) {
      return $result;
    }
    $language = \substr(\get_user_locale(), 0, 2);
    $changelog = isset($info['changelog'][$language]) ? $info['changelog'][$language] : $info['changelog']['en'];
    return (object) array(
      'name' => 'YesTicket',
      'slug' => self::SLUG,
      'version' => $info['version'],
      'homepage' => 'https://www.yesticket.org/',
      'download_link' => self::PACKAGE_URL,
      'requires' => $info['requires'],
      'requires_php' => $info['requires_php'],
      'tested' => $info['tested'],
      // WordPress removes scripts
      'sections' => array('changelog' => $changelog),
    );
  }

  /**
   * Hooked in 'upgrader_source_selection'
   * The folder inside of the ZIP can have a different name than the installed one.
   * WordPress would install into the new folder and the plugin would be deactivated.
   * 
   * @param string|WP_Error $source folder with the new files
   * @param string $remote_source folder where the ZIP was extracted
   * @param object $upgrader
   * @param array $hook_extra contains 'plugin', if it is an update
   * 
   * @return string|WP_Error
   */
  static public function keepFolder($source, $remote_source, $upgrader, $hook_extra = array())
  {
    $plugin_file = \plugin_basename(YTP_PLUGIN_FILE);
    if (\is_wp_error($source) || !isset($hook_extra['plugin']) || $hook_extra['plugin'] !== $plugin_file) {
      return $source;
    }
    $target = \trailingslashit($remote_source) . \basename(\dirname($plugin_file));
    if (\untrailingslashit($source) === $target) {
      return $source;
    }
    global $wp_filesystem;
    if (!$wp_filesystem->move(\untrailingslashit($source), $target)) {
      return new WP_Error('yesticket_rename_failed', __("Could not prepare the folder for the update.", "yesticket"));
    }
    return \trailingslashit($target);
  }

  /**
   * Get the content of update.json
   * 
   * @return array|null NULL if it is not available or not usable
   */
  static private function getInfo()
  {
    $http = new WP_Http();
    // By default WordPress sends the address of the website as user-agent. We don't need it.
    $result = $http->get(self::INFO_URL, array('timeout' => 5, 'user-agent' => 'YesTicket-WordPress-Plugin/' . YTP_VERSION));
    if (\is_wp_error($result) || \wp_remote_retrieve_response_code($result) != 200) {
      \ytp_debug(__FILE__, __LINE__, "Could not get information about updates.");
      return null;
    }
    $info = \json_decode(\wp_remote_retrieve_body($result), true);
    if (!\is_array($info)) {
      return null;
    }
    $info += array('requires' => '', 'requires_php' => '', 'tested' => '', 'changelog' => array());
    foreach (array('version', 'requires', 'requires_php', 'tested') as $key) {
      if (!isset($info[$key]) || !\is_string($info[$key]) || !\preg_match('/^[\w.-]*$/', $info[$key])) {
        return null;
      }
    }
    if ($info['version'] === '' || !\is_array($info['changelog'])) {
      return null;
    }
    $info['changelog'] = \array_filter($info['changelog'], 'is_string') + array('en' => '');
    return $info;
  }
}

Updater::registerHooks();
