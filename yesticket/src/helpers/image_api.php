<?php

namespace YesTicket;

use \WP_Error;
use \WP_Http;

use \YesTicket\ImageCache;
use \YesTicket\Model\CachedImage;

include_once(__DIR__ . "/functions.php");
include_once(__DIR__ . "/image_cache.php");
include_once(__DIR__ . "/plugin_options.php");
include_once(__DIR__ . "/../model/cached_image.php");

/**
 * Grants simplified access to the YesTicket API
 */
class ImageApi
{
  /**
   * The $instance
   *
   * @var ImageApi
   */
  static private $instance;

  /**
   * Get the $instance
   * 
   * @return ImageApi $instance
   */
  static public function getInstance()
  {
    if (!isset(ImageApi::$instance)) {
      ImageApi::$instance = new ImageApi();
    }
    return ImageApi::$instance;
  }

  /**
   * Bigger images are not cached. Visitors get them from YesTicket directly.
   */
  const MAX_BYTES = 2097152;

  /**
   * Types of images we deliver. No SVG, as it can contain scripts.
   */
  const CONTENT_TYPES = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');

  /**
   * The $instance
   *
   * @var ImageCache
   */
  private $cache;

  /**
   * Constructor.
   */
  public function __construct()
  {
    $this->cache = ImageCache::getInstance();
  }

  /**
   * Get Event image from yesticket for given $event_id
   * 
   * @param WP_REST_Request $wp_request
   * 
   * @return CachedImage|WP_Error image (using cache) or ERROR. Error's data will be the resource URL.
   */
  public function getEventImage($wp_request)
  {
    $yesTicketImageUrl = $this->getYesTicketUrlOfImage($wp_request);
    $image = $this->cache->getFromCacheOrFresh($yesTicketImageUrl, function ($get_url) {
      return $this->_getEventImage($get_url);
    });
    if (\is_wp_error($image)) {
      $image->add_data($yesTicketImageUrl);
    }
    return $image;
  }

  /**
   * Download image from $get_url
   * 
   * @param string $get_url of the image
   * 
   * @return CachedImage|WP_Error the image wrapped in the cacheable object or ERROR.
   */
  private function _getEventImage($get_url)
  {
    $http = new WP_Http();
    $result = $http->get($get_url, array('limit_response_size' => self::MAX_BYTES + 1));
    if (\is_wp_error($result)) {
      return $this->error($get_url, $result->get_error_message());
    }
    $status_code = \wp_remote_retrieve_response_code($result);
    if ($status_code != 200) {
      return $this->error($get_url, "Response code is '$status_code' instead of 200");
    }
    $data = \wp_remote_retrieve_body($result);
    if (\strlen($data) > self::MAX_BYTES) {
      return $this->error($get_url, "Image is too big");
    }
    // Look at the content instead of trusting the header
    $info = @\getimagesizefromstring($data);
    if (!$info || !\in_array($info['mime'], self::CONTENT_TYPES, true)) {
      return $this->error($get_url, "Content is not a supported image");
    }
    return new CachedImage($info['mime'], $data);
  }

  /**
   * @param string $get_url of the image
   * @param string $reason
   * 
   * @return WP_Error
   */
  private function error($get_url, $reason)
  {
    \ytp_info(__FILE__, __LINE__, "Could not get image '$get_url': $reason");
    return new WP_Error(503);
  }

  /**
   * Returns the corresponding event image's URL on the yesticket.org platform
   * 
   * @param WP_REST_Request $wp_request
   * 
   * @return string image url
   */
  public function getYesTicketUrlOfImage($wp_request)
  {
    $event_id = (int) $wp_request['event_id'];
    return "https://www.yesticket.org/picture.php?event=" . $event_id;
  }
}
