<?php

namespace YesTicket;

use \SimpleXMLElement;
use \YTP_TranslateTestCase;
use \YesTicket\Admin\SettingsTechnical;

include_once(__DIR__ . "/../utility.php");

class SettingsTechnicalTest extends YTP_TranslateTestCase
{

  public function setUp(): void
  {
    parent::setUp();
    $this->expectTranslate("Technical Settings");
    $this->expectTranslate("Cache time in minutes");
  }

  /**
   * @covers \YesTicket\Admin\SettingsTechnical
   */
  function test_get_instance()
  {
    $this->assertNotEmpty(SettingsTechnical::getInstance('yesticket-settings'));
  }

  function test_render()
  {
    // Init Object
    $settingsTechnical = new SettingsTechnical('yesticket-settings', null, null);
    $_SERVER['REQUEST_URI'] = "http://example.org/wp-admin/admin.php?page=yesticket-settings";
    $_GET['tab'] = "technical";
    // Expect Translations
    $this->expectTranslate("Change these settings at your own risk.");
    $this->expectTranslate("Save Changes", "default");
    $this->expectTranslate("If your changes in YesTicket are not reflected fast enough, try to: ");
    $this->expectTranslate("Clear Cache");
    // Render
    \ob_start();
    $settingsTechnical->render();
    $result = \ob_get_clean();
    $this->assertNotEmpty($result);
    $asXML = $this->validateAndGetAsXml($result);
    // Run assertions on XML
    $this->assertSettings($asXML->xpath("//form[@method='post']")[0]);
    $this->assertClearCache($asXML->xpath("//form[@method='post']")[1]);
  }

  /**
   * Run the assertions for the settings configuration form
   * 
   * @param SimpleXMLElement $formXML the <form></form>
   * @param string expected $action string for form's action attribute
   * @param string expected $request_url string for _wp_http_referer
   */
  function assertSettings($formXML)
  {
    // Form element itself
    $this->assertNotEmpty($formXML, "Settings should have a form with method='post'.");
    $this->assertStringContainsString("wp-admin/options.php", $formXML->xpath("@action")[0]);
    // option_page
    $hiddenInput = $formXML->xpath("input[@name='option_page']")[0];
    $this->assertStringContainsString("hidden", $hiddenInput->xpath("@type")[0]);
    $this->assertStringContainsString("yesticket-settings-technical", $hiddenInput->xpath("@value")[0]);
    // action
    $hiddenInput = $formXML->xpath("input[@name='action']")[0];
    $this->assertStringContainsString("hidden", $hiddenInput->xpath("@type")[0]);
    // _wp_http_referer
    $hiddenInput = $formXML->xpath("input[@name='_wp_http_referer']")[0];
    $this->assertStringContainsString("hidden", $hiddenInput->xpath("@type")[0]);
    $this->assertStringContainsString("?", $hiddenInput->xpath("@value")[0]);
    // _wpnonce
    $hiddenInput = $formXML->xpath("input[@name='_wpnonce']")[0];
    $this->assertStringContainsString("hidden", $hiddenInput->xpath("@type")[0]);
    $this->assertNotEmpty($hiddenInput->xpath("@value")[0]);
    // Submit BTN
    $this->assertNotEmpty($formXML->xpath("//input[@type='submit']"), "Form must have a submit input.");
  }

  function test_feedback_clear_cache_no()
  {
    $cache_mock = $this->createMock(Cache::class);
    $cache_mock->expects($this->never())->method('clear');

    $settingsTechnical = new SettingsTechnical('yesticket-settings', $cache_mock, null);

    unset($_POST['clear-cache']);
    $result = $settingsTechnical->feedback();
    $this->assertEmpty($result);
  }

  function test_feedback_clear_cache_yes()
  {
    $cache_mock = $this->createMock(Cache::class);
    $cache_mock->expects($this->once())->method('clear');

    $expected_text = $this->expectTranslate("Deleted the cache.");

    $settingsTechnical = new SettingsTechnical('yesticket-settings', $cache_mock, null);

    $_POST['clear-cache'] = 'yes';
    $_REQUEST['_wpnonce'] = \wp_create_nonce('yesticket-clear-cache');
    $result = $settingsTechnical->feedback();
    unset($_POST['clear-cache'], $_REQUEST['_wpnonce']);
    $this->assertNotEmpty($result);
    $asXML = $this->validateAndGetAsXml($result);
    $this->assertHtmlContainsText($expected_text, $asXML);
  }

  /**
   * Run the assertions for the clear cache form
   * 
   * @param SimpleXMLElement $formXML the <form></form>
   */
  function assertClearCache($formXML)
  {
    // Form element itself
    $this->assertNotEmpty($formXML, "Clear cache should have a form with method='post'.");
    $this->assertStringContainsString("admin.php?page=yesticket-settings&tab=technical", $formXML->xpath("@action")[0]);
    // _wpnonce
    $nonce = (string) $formXML->xpath("input[@name='_wpnonce']/@value")[0];
    $this->assertNotEmpty(\wp_verify_nonce($nonce, 'yesticket-clear-cache'), "Clear cache should have a valid nonce.");

    // Submit BTN
    $this->assertNotEmpty($formXML->xpath("//input[@type='submit']"), "Form must have a submit input.");
  }

  /**
   * Another website must not be able to send this form.
   */
  function test_feedback_clear_cache_without_nonce()
  {
    $cache_mock = $this->getMockBuilder(Cache::class)
      ->setMethods(['clear', 'getInstance'])
      ->getMock();
    $cache_mock->expects($this->never())->method('clear');
    $settingsTechnical = new SettingsTechnical('yesticket-settings', $cache_mock, null);
    \remove_all_filters('gettext', 69);

    $_POST['clear-cache'] = 'yes';
    unset($_REQUEST['_wpnonce']);
    $this->expectException(\WPDieException::class);
    try {
      $settingsTechnical->feedback();
    } finally {
      unset($_POST['clear-cache']);
    }
  }

  function test_render_sanitizes_tab()
  {
    $settingsTechnical = new SettingsTechnical('yesticket-settings', null, null);
    \remove_all_filters('gettext', 69);
    $_GET['tab'] = 'technical"><b>';
    \ob_start();
    $settingsTechnical->render();
    $result = \ob_get_clean();
    unset($_GET['tab']);
    $this->assertStringNotContainsString('technical"><b>', $result);
  }
}
