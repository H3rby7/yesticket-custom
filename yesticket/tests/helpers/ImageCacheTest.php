<?php

use \YesTicket\ImageCache;
use \YesTicket\Model\CachedImage;

class ImageCacheTest extends WP_UnitTestCase
{
  /**
   * @covers YesTicket\ImageCache
   */
  function test_image_is_requested_once()
  {
    $this->assertRequestedOnce('image-ok', new CachedImage('image/png', 'data'), CachedImage::class);
  }

  /**
   * An outage must not slow down each page view.
   * @covers YesTicket\ImageCache
   */
  function test_error_is_requested_once()
  {
    $this->assertRequestedOnce('image-error', new WP_Error(503), WP_Error::class);
  }

  private function assertRequestedOnce($url, $answer, $class)
  {
    $calls = 0;
    $get = function () use (&$calls, $answer) {
      $calls++;
      return $answer;
    };
    $this->assertInstanceOf($class, ImageCache::getInstance()->getFromCacheOrFresh($url, $get));
    $this->assertInstanceOf($class, ImageCache::getInstance()->getFromCacheOrFresh($url, $get));
    $this->assertSame(1, $calls);
  }
}
