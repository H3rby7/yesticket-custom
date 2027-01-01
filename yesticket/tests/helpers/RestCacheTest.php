<?php

use \YesTicket\RestCache;

include_once(__DIR__ . "/../utility.php");

class RestCacheTest extends WP_UnitTestCase
{
  function test_class_exists()
  {
    $this->assertTrue(\class_exists("YesTicket\RestCache"));
  }

  /**
   * @covers YesTicket\RestCache
   */
  function test_get_instance()
  {
    $_class = new ReflectionClass(RestCache::class);
    $_instance_prop = $_class->getProperty("instance");
    if (version_compare(PHP_VERSION, '8.1') < 0) $_instance_prop->setAccessible(true); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
    $_instance_prop->setValue(NULL, NULL);
    $this->assertNotEmpty(RestCache::getInstance());
    if (version_compare(PHP_VERSION, '8.1') < 0) $_instance_prop->setAccessible(false); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
  }

  /**
   * @covers YesTicket\RestCache
   */
  function test_getFromCacheOrFresh()
  {
    // constants
    $get_url = 'test-url';
    $cacheKey = RestCache::getInstance()->cacheKey($get_url);

    // General Setup
    $pre_http_request_filter_has_run = false;
    $external_call_url = '';
    // Setup MOCK for HTTP call
    remove_all_filters('pre_http_request');
    \add_filter('pre_http_request', function ($preempt, $parsed_args, $url) use (&$pre_http_request_filter_has_run, &$external_call_url) {
      $pre_http_request_filter_has_run = true;
      $external_call_url = $url;
      return array(
        'headers'     => array(),
        'cookies'     => array(),
        'filename'    => null,
        'response'    => array('code' => WP_Http::OK, 'message' => 'OK'),
        'status_code' => WP_Http::OK,
        'success'     => 1,
        'body'        => '{"a-key": "a-value"}',
      );
    }, 10, 3);

    // Given no cached item
    $pre_http_request_filter_has_run = false;
    $external_call_url = '';
    \delete_transient($cacheKey);
    // Call
    $result = RestCache::getInstance()->getFromCacheOrFresh($get_url);
    // Check Mock was invoked
    $this->assertTrue($pre_http_request_filter_has_run, "Should make HTTP call.");
    $this->assertSame($get_url, $external_call_url, "Called wrong url");
    // Check response from Mock was used
    $this->assertNotEmpty($result);
    $this->assertSame('{"a-key": "a-value"}', $result, "Expect result to match mocked response");
    // Check new cache item equals Mock response
    $cache = get_transient($cacheKey);
    $this->assertNotEmpty($cache);
    $this->assertSame('{"a-key": "a-value"}', $cache, "Expect new cache to match mocked response");

    // Given cached item is present (from previous test)
    $pre_http_request_filter_has_run = false;
    $external_call_url = '';
    // Call
    $result = RestCache::getInstance()->getFromCacheOrFresh($get_url);
    $this->assertFalse($pre_http_request_filter_has_run, "Should have used the cache.");
    $this->assertNotEmpty($result);
    $this->assertSame('{"a-key": "a-value"}', $result, "Expect result to match mocked response");
  }

  /**
   * @covers YesTicket\RestCache
   */
  function test_gettingErrorFromApi()
  {
    $get_url = 'test-url';
    \delete_transient(RestCache::getInstance()->cacheKey($get_url));

    // Setup MOCK for HTTP call
    remove_all_filters('pre_http_request');
    \add_filter('pre_http_request', function ($preempt, $parsed_args, $url) {
      return array(
        'headers'     => array(),
        'cookies'     => array(),
        'filename'    => null,
        'response'    => array('code' => WP_Http::SERVICE_UNAVAILABLE, 'message' => 'API down for maintainance'),
        'status_code' => WP_Http::SERVICE_UNAVAILABLE,
        'success'     => 0,
        'body'        => '',
      );
    }, 10, 3);
    $this->expectException(RuntimeException::class);
    RestCache::getInstance()->getFromCacheOrFresh($get_url);
  }

  /**
   * @covers YesTicket\RestCache
   */
  function test_gettingWPError_code_int()
  {
    $get_url = 'test-url';
    \delete_transient(RestCache::getInstance()->cacheKey($get_url));

    // Setup MOCK for HTTP call
    remove_all_filters('pre_http_request');
    \add_filter('pre_http_request', function ($preempt, $parsed_args, $url) {
      return new WP_Error(503, 'something went wrong');
    }, 10, 3);
    $this->assertTechnicalTextIsOnlyLogged($get_url, 'something went wrong');
  }

  /**
   * @covers YesTicket\RestCache
   */
  function test_gettingWPError_code_string()
  {
    $get_url = 'test-url';
    \delete_transient(RestCache::getInstance()->cacheKey($get_url));

    // Setup MOCK for HTTP call
    remove_all_filters('pre_http_request');
    \add_filter('pre_http_request', function ($preempt, $parsed_args, $url) {
      return new WP_Error('http_request_failed', 'something went wrong');
    }, 10, 3);
    $this->assertTechnicalTextIsOnlyLogged($get_url, 'something went wrong');
  }

  /**
   * Visitors see a general message, the reason is found in the log.
   */
  private function assertTechnicalTextIsOnlyLogged($get_url, $text)
  {
    LogCapture::start();
    $message = $this->getOrMessage($get_url);
    $logged = LogCapture::end_get();
    $this->assertStringContainsString('currently unavailable', $message);
    $this->assertStringNotContainsString($text, $message);
    $this->assertStringContainsString($text, $logged);
  }

  private $calls = 0;

  /**
   * @param array|WP_Error $response for all HTTP calls
   */
  private function mockHttp($response)
  {
    $this->calls = 0;
    \remove_all_filters('pre_http_request');
    \add_filter('pre_http_request', function () use ($response) {
      $this->calls++;
      return $response;
    });
  }

  private function response($body, $code = 200)
  {
    return array(
      'headers'  => array(),
      'cookies'  => array(),
      'filename' => null,
      'response' => array('code' => $code, 'message' => ''),
      'body'     => $body,
    );
  }

  private function getOrMessage($url)
  {
    try {
      return RestCache::getInstance()->getFromCacheOrFresh($url);
    } catch (RuntimeException $e) {
      return $e->getMessage();
    }
  }

  /**
   * @covers YesTicket\RestCache
   */
  function test_unusable_answer_is_neither_shown_nor_cached()
  {
    foreach (array('<html>Hello</html>', 'null', '"text"', '5') as $i => $body) {
      $url = "unusable-answer-$i";
      $this->mockHttp($this->response($body));
      $this->assertStringContainsString('currently unavailable', $this->getOrMessage($url), "Body: $body");
      $this->assertFalse(\get_transient(RestCache::getInstance()->cacheKey($url)), "Body: $body");
    }
  }

  /**
   * Version 2.0.2 and older could cache such an answer.
   * @covers YesTicket\RestCache
   */
  function test_unusable_answer_in_cache_is_replaced()
  {
    \set_transient(RestCache::getInstance()->cacheKey('old-cache'), '<html>', 60);
    $this->mockHttp($this->response('[]'));
    $this->assertSame('[]', $this->getOrMessage('old-cache'));
  }

  /**
   * @covers YesTicket\RestCache
   */
  function test_outage_shows_last_good_data_and_asks_only_once()
  {
    $url = 'outage-with-data';
    $this->mockHttp($this->response('[{"event_id":1}]'));
    $this->getOrMessage($url);
    \delete_transient(RestCache::getInstance()->cacheKey($url)); // cache time is over
    $this->mockHttp(new WP_Error('http_request_failed', 'cURL error 28'));
    $this->assertSame('[{"event_id":1}]', $this->getOrMessage($url));
    $this->assertSame('[{"event_id":1}]', $this->getOrMessage($url));
    $this->assertSame(1, $this->calls, "Should not ask again on each page view.");
  }

  /**
   * @covers YesTicket\RestCache
   */
  function test_outage_without_data_asks_only_once()
  {
    $this->mockHttp($this->response('', 503));
    $this->assertStringContainsString('currently unavailable', $this->getOrMessage('outage-no-data'));
    $this->assertStringContainsString('currently unavailable', $this->getOrMessage('outage-no-data'));
    $this->assertSame(1, $this->calls);
  }

  /**
   * @covers YesTicket\RestCache
   */
  function test_clear_removes_last_good_data_and_remembered_errors()
  {
    global $wpdb;
    $this->mockHttp($this->response('[]'));
    $this->getOrMessage('clear-good');
    $this->mockHttp($this->response('', 503));
    $this->getOrMessage('clear-bad');
    $this->assertTrue(RestCache::getInstance()->clear($wpdb));
    $this->assertStringContainsString('currently unavailable', $this->getOrMessage('clear-good'));
    $this->getOrMessage('clear-bad');
    $this->assertSame(3, $this->calls, "Should ask again for both.");
  }
}
