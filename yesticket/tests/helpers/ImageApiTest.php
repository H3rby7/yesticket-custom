<?php


use \YesTicket\ImageApi;
use \YesTicket\ImageCache;
use \YesTicket\Model\CachedImage;

include_once(__DIR__ . "/../utility.php");

// As seen in https://torquemag.io/2017/01/testing-api-endpoints/
class ImageApiTest extends WP_UnitTestCase
{

  function test_class_exists()
  {
    $this->assertTrue(\class_exists("YesTicket\ImageApi"));
  }

  /**
   * @covers YesTicket\ImageApi
   */
  function test_get_instance()
  {
    $_class = new ReflectionClass(ImageApi::class);
    $_instance_prop = $_class->getProperty("instance");
    if (version_compare(PHP_VERSION, '8.1') < 0) $_instance_prop->setAccessible(true); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
    $_instance_prop->setValue(NULL, NULL);
    $this->assertNotEmpty(ImageApi::getInstance());
    if (version_compare(PHP_VERSION, '8.1') < 0) $_instance_prop->setAccessible(false); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
  }

  /**
   * Initiate Mock for @see ImageCache
   */
  private function initMock()
  {
    // Inject Mock into ImageApi::$instance
    $_cache_property = new ReflectionProperty(ImageApi::class, "cache");
    if (version_compare(PHP_VERSION, '8.1') < 0) $_cache_property->setAccessible(true); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
    $instance = ImageApi::getInstance();
    $cache_mock = $this->createMock(ImageCache::class);
    $_cache_property->setValue($instance, $cache_mock);
    if (version_compare(PHP_VERSION, '8.1') < 0) $_cache_property->setAccessible(false); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
    return $cache_mock;
  }

  /**
   * @covers YesTicket\ImageApi
   */
  function test_cache_returns_cachedImage()
  {
    // Define expected yesticket URL for image
    $expected_url = "https://www.yesticket.org/picture.php?event=123";
    // Set up mock to return a png on 'image/png'
    $mock_result = new CachedImage();
    $cache_mock = $this->initMock();
    $cache_mock
      ->expects($this->once())
      ->method('getFromCacheOrFresh')
      ->with(
        $expected_url,
        $this->callback(function ($getFunction) {
          return \is_callable($getFunction);
        })
      )
      ->willReturn($mock_result);
    // Call and assert
    $request = new WP_REST_Request();
    $request['event_id'] = 123;
    $this->assertSame($mock_result, ImageApi::getInstance()->getEventImage($request));
  }

  /**
   * @covers YesTicket\ImageApi
   */
  function test_cache_returns_wp_error()
  {
    // Define our http-get endpoint
    $get_url = "https://www.yesticket.org/picture.php?event=123";
    // Set up mock to throw an ImageException
    $cache_mock = $this->initMock();
    $cache_mock
      ->expects($this->once(0))
      ->method('getFromCacheOrFresh')
      ->with($get_url)
      ->willReturn(new WP_Error(503));
    $request = new WP_REST_Request();
    $request['event_id'] = 123;
    $result = ImageApi::getInstance()->getEventImage($request);
    $this->assertTrue(\is_wp_error($result));
    $this->assertSame($get_url, $result->get_error_data(), "Error data should be the URL to the actual yesticket resource.");
  }

  /**
   * Run the function which is used to get a new image.
   * 
   * @param array|WP_Error $response of the HTTP call
   * @param string $logged is set to the content of the log
   * @return CachedImage|WP_Error
   */
  private function getImage($response, &$logged = '')
  {
    $expected_url = "https://www.yesticket.org/picture.php?event=1";
    \remove_all_filters('pre_http_request');
    \add_filter('pre_http_request', function ($preempt, $args, $url) use ($response, $expected_url) {
      $this->assertSame($expected_url, $url);
      $this->assertSame('GET', $args['method']);
      return $response;
    }, 10, 3);
    $result = null;
    $cache_mock = $this->initMock();
    $cache_mock->method('getFromCacheOrFresh')->will($this->returnCallback(function ($url, $getFunction) {
      return $getFunction($url);
    }));
    $request = new WP_REST_Request();
    $request['event_id'] = 1;
    LogCapture::start();
    $result = ImageApi::getInstance()->getEventImage($request);
    $logged = LogCapture::end_get();
    return $result;
  }

  private function response($body, $code = 200)
  {
    return array(
      // The content-type is not trusted, the content decides
      'headers'  => array('content-type' => 'image/jpeg'),
      'cookies'  => array(),
      'filename' => null,
      'response' => array('code' => $code, 'message' => ''),
      'body'     => $body,
    );
  }

  /**
   * Rendering the image again made it up to 250 times bigger.
   * @covers YesTicket\ImageApi
   */
  function test_image_is_kept_unchanged()
  {
    foreach (array('image/jpeg' => '\imagejpeg', 'image/png' => '\imagepng', 'image/gif' => '\imagegif', 'image/webp' => '\imagewebp') as $type => $render) {
      \ob_start();
      $render(\imagecreatetruecolor(10, 10));
      $data = \ob_get_clean();
      $result = $this->getImage($this->response($data));
      $this->assertInstanceOf(CachedImage::class, $result, $type);
      $this->assertSame($type, $result->get_content_type());
      $this->assertSame($data, $result->get_image_data());
    }
  }

  /**
   * @covers YesTicket\ImageApi
   */
  function test_unusable_answers_are_errors()
  {
    \ob_start();
    \imagepng(\imagecreatetruecolor(10, 10));
    $png = \ob_get_clean();
    $answers = array(
      'connection failed' => new WP_Error('http_request_failed', 'connection failed'),
      'no response' => array(),
      'server error' => $this->response($png, 500),
      'empty' => $this->response(''),
      'html' => $this->response('<html><script>alert(1)</script></html>'),
      'svg' => $this->response('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
      'too big' => $this->response($png . \str_repeat('x', 3 * 1024 * 1024)),
    );
    foreach ($answers as $name => $answer) {
      $logged = '';
      $result = $this->getImage($answer, $logged);
      $this->assertInstanceOf(WP_Error::class, $result, $name);
      $this->assertSame("https://www.yesticket.org/picture.php?event=1", $result->get_error_data(), $name);
      $this->assertStringContainsString('picture.php?event=1', $logged, "$name should be logged");
    }
  }

  /**
   * @covers YesTicket\ImageApi
   */
  function test_getYesTicketUrlOfImage()
  {
    $instance = ImageApi::getInstance();
    $cases = array(
      1 => "https://www.yesticket.org/picture.php?event=1",
      123 => "https://www.yesticket.org/picture.php?event=123",
    );
    foreach ($cases as $event_id => $expected_url) {
      $request = new WP_REST_Request();
      $request['event_id'] = $event_id;
      $this->assertSame($expected_url, $instance->getYesTicketUrlOfImage($request));
    }
  }
}
