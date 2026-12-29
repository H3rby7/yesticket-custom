<?php

use \YesTicket\Updater;

include_once(__DIR__ . "/../utility.php");

class UpdaterTest extends WP_UnitTestCase
{
  private $requests = array();

  /**
   * @param mixed $info content of update.json; strings are sent unchanged
   * @param int $code of the response
   */
  private function mockUpdateInfo($info, $code = 200)
  {
    $this->requests = array();
    \remove_all_filters('pre_http_request');
    \add_filter('pre_http_request', function ($preempt, $args, $url) use ($info, $code) {
      $this->requests[] = array('url' => $url, 'args' => $args);
      return array(
        'headers'  => array(),
        'cookies'  => array(),
        'filename' => null,
        'response' => array('code' => $code, 'message' => ''),
        'body'     => \is_string($info) ? $info : \json_encode($info),
      );
    }, 10, 3);
  }

  private function getInfo()
  {
    return array(
      'version' => '99.1.0',
      'requires' => '5.6',
      'requires_php' => '7.2',
      'tested' => '7.2',
      'changelog' => array('en' => '<p>New</p>', 'de' => '<p>Neu</p>'),
    );
  }

  /**
   * Same call as in wp_update_plugins()
   */
  private function askForUpdate($plugin_file = null)
  {
    return \apply_filters(
      'update_plugins_www.yesticket.org',
      false,
      array(),
      isset($plugin_file) ? $plugin_file : \plugin_basename(YTP_PLUGIN_FILE),
      array()
    );
  }

  /**
   * @covers YesTicket\Updater
   */
  function test_new_version_is_offered()
  {
    $this->mockUpdateInfo($this->getInfo());
    $update = $this->askForUpdate();
    $this->assertSame('99.1.0', $update['version']);
    $this->assertSame('7.2', $update['requires_php']);
    $this->assertSame('https://www.yesticket.org/plugins/wordpress/wordpress_yesticket.zip', $update['package']);
    $this->assertSame('https://www.yesticket.org/plugins/wordpress/update.json', $this->requests[0]['url']);
  }

  /**
   * The download address is not taken from the file.
   * @covers YesTicket\Updater
   */
  function test_package_can_not_be_changed_by_update_info()
  {
    $this->mockUpdateInfo(array('package' => 'https://example.org/evil.zip') + $this->getInfo());
    $this->assertSame('https://www.yesticket.org/plugins/wordpress/wordpress_yesticket.zip', $this->askForUpdate()['package']);
  }

  /**
   * By default WordPress sends the address of the website.
   * @covers YesTicket\Updater
   */
  function test_address_of_website_is_not_sent()
  {
    $this->mockUpdateInfo($this->getInfo());
    $this->askForUpdate();
    $this->assertStringNotContainsString('example.org', \json_encode($this->requests[0], \JSON_UNESCAPED_SLASHES));
  }

  /**
   * @covers YesTicket\Updater
   */
  function test_no_update_if_info_is_not_available()
  {
    $this->mockUpdateInfo($this->getInfo(), 404);
    $this->assertFalse($this->askForUpdate());
    foreach (array('<html>', 'null', '[]', '{"version":["1"]}', '{"version":"<b>"}') as $body) {
      $this->mockUpdateInfo($body);
      $this->assertFalse($this->askForUpdate(), $body);
    }
  }

  /**
   * @covers YesTicket\Updater
   */
  function test_other_plugins_are_ignored()
  {
    $this->mockUpdateInfo($this->getInfo());
    $this->assertFalse($this->askForUpdate('other/other.php'));
    $this->assertCount(0, $this->requests);
  }

  /**
   * @covers YesTicket\Updater
   */
  function test_details_show_changelog_in_language_of_user()
  {
    $this->mockUpdateInfo($this->getInfo());
    $args = (object) array('slug' => 'wordpress_yesticket');
    $this->assertSame('<p>New</p>', \apply_filters('plugins_api', false, 'plugin_information', $args)->sections['changelog']);
    \add_filter('locale', function () {
      return 'de_DE_formal';
    });
    $details = \apply_filters('plugins_api', false, 'plugin_information', $args);
    $this->assertSame('<p>Neu</p>', $details->sections['changelog']);
    $this->assertSame('99.1.0', $details->version);
    // Other plugins
    $this->assertFalse(\apply_filters('plugins_api', false, 'plugin_information', (object) array('slug' => 'other')));
    $this->assertFalse(\apply_filters('plugins_api', false, 'query_plugins', $args));
  }

  /**
   * WordPress names the folder after the ZIP. The plugin would get deactivated, if its folder changed.
   * @covers YesTicket\Updater
   */
  function test_update_keeps_the_folder()
  {
    global $wp_filesystem;
    require_once ABSPATH . 'wp-admin/includes/file.php';
    \WP_Filesystem();
    $folder = \basename(\dirname(\plugin_basename(YTP_PLUGIN_FILE)));
    $remote = \get_temp_dir() . \uniqid('yesticket-update-');
    \wp_mkdir_p("$remote/wordpress_yesticket");
    \file_put_contents("$remote/wordpress_yesticket/yesticket.php", 'new');
    $source = \trailingslashit("$remote/wordpress_yesticket");

    // Update of another plugin or upload of a ZIP
    $this->assertSame($source, \apply_filters('upgrader_source_selection', $source, $remote, null, array('plugin' => 'other/other.php')));
    $this->assertSame($source, \apply_filters('upgrader_source_selection', $source, $remote, null, array()));

    $result = \apply_filters('upgrader_source_selection', $source, $remote, null, array('plugin' => \plugin_basename(YTP_PLUGIN_FILE)));
    $this->assertSame("$remote/$folder/", $result);
    $this->assertFileExists("$remote/$folder/yesticket.php");
    $wp_filesystem->delete($remote, true);
  }
}
