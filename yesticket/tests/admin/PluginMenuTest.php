<?php

use \YesTicket\Admin\PluginMenu;
use \YesTicket\Admin\SettingsPage;

class PluginMenuTest extends WP_UnitTestCase
{
  /**
   * 'install_plugins' is denied to everybody, if DISALLOW_FILE_MODS is set.
   */
  function test_settings_are_available_to_administrators()
  {
    $this->assertSame('manage_options', (new PluginMenu())->get_capability());
    $this->assertSame('manage_options', (new SettingsPage('yesticket'))->get_capability());
  }
}
