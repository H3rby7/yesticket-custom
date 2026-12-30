<?php

use \YesTicket\RestCache;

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
    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('something went wrong');
    $this->expectExceptionCode(503);
    RestCache::getInstance()->getFromCacheOrFresh($get_url);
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
    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('something went wrong');
    $this->expectExceptionMessage('http_request_failed');
    $this->expectExceptionCode(0);
    RestCache::getInstance()->getFromCacheOrFresh($get_url);
  }
}
