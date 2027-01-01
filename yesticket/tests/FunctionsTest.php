<?php

class FunctionsTest extends \WP_UnitTestCase
{

  /**
   * @covers ::\ytp_init_callback
   */
  function test_ytp_init_callback_exists()
  {
    $this->assertTrue(function_exists("\ytp_init_callback"));
  }
  /**
   * @covers ::\ytp_init_callback
   */
  function test_ytp_init_check_registered_styles()
  {
    \ytp_init_callback();
    $this->assertTrue(
      \wp_style_is('yesticket', 'registered'),
      "Should have registered 'yesticket' style."
    );
    $this->assertTrue(
      \wp_style_is('yesticket-admin', 'registered'),
      "Should have registered 'yesticket-admin' style."
    );
    // sadly checking for the plugin textdomain seems almost impossible :/
    // $this->assertTrue(
    //   \is_textdomain_loaded('yesticket'),
    //   "Textdomain 'yesticket' should have been loaded."
    // );
  }

  /**
   * Browsers keep old files, unless the address changes with each release.
   * @covers ::\ytp_init_callback
   */
  function test_registered_files_carry_plugin_version()
  {
    \ytp_init_callback();
    $this->assertSame(YTP_VERSION, \wp_styles()->registered['yesticket']->ver);
    $this->assertSame(YTP_VERSION, \wp_styles()->registered['yesticket-admin']->ver);
    $this->assertSame(YTP_VERSION, \wp_styles()->registered['yesticket_slides']->ver);
    $this->assertSame(YTP_VERSION, \wp_scripts()->registered['yesticket_slides']->ver);
  }

  function test_version_matches_plugin_header()
  {
    $header = \get_file_data(YTP_PLUGIN_FILE, array('version' => 'Version', 'update_uri' => 'Update URI'));
    $this->assertSame($header['version'], YTP_VERSION);
    $this->assertSame('https://www.yesticket.org/plugins/wordpress/', $header['update_uri']);
  }

  /**
   * include_once("functions.php") would take a file of that name from the current folder first.
   */
  function test_includes_do_not_depend_on_current_folder()
  {
    $folder = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(\dirname(YTP_PLUGIN_FILE) . '/src'));
    $relative = array();
    foreach (new RegexIterator($folder, '/\.php$/') as $file) {
      if (\preg_match('/^\s*(include|require)(_once)?\s*\(?\s*[\'"]/m', \file_get_contents($file))) {
        $relative[] = \basename($file);
      }
    }
    $this->assertSame(array(), $relative);
  }

  /**
   * WordPress can install a second copy into another folder. Loading both would stop the whole website.
   */
  function test_second_copy_does_not_load()
  {
    $copy = \get_temp_dir() . \uniqid('yesticket-copy-') . '.php';
    \copy(YTP_PLUGIN_FILE, $copy);
    try {
      $this->assertSame('skipped', include $copy);
    } finally {
      \unlink($copy);
    }
  }

  /**
   * WordPress only shows 'fatal error', if a plugin refuses its activation. So the new copy has to take over.
   */
  function test_activation_of_second_copy_replaces_running_one()
  {
    $running = \plugin_basename(YTP_PLUGIN_FILE);
    $folder = \uniqid('yesticket-copy-');
    \wp_mkdir_p(WP_PLUGIN_DIR . "/$folder");
    \copy(YTP_PLUGIN_FILE, WP_PLUGIN_DIR . "/$folder/yesticket.php");
    \update_option('active_plugins', array($running, 'other/yesticket.php'));
    \wp_clean_plugins_cache(false);
    try {
      $this->assertNull(\activate_plugin("$folder/yesticket.php"));
      $this->assertEqualSets(array('other/yesticket.php', "$folder/yesticket.php"), \get_option('active_plugins'));
    } finally {
      \unlink(WP_PLUGIN_DIR . "/$folder/yesticket.php");
      \rmdir(WP_PLUGIN_DIR . "/$folder");
      \wp_clean_plugins_cache(false);
    }
  }
}
