<?php

namespace YesTicket;

use \RuntimeException;
use \WP_Http;
use \YesTicket\Cache;

include_once(__DIR__ . "/cache.php");
include_once(__DIR__ . "/functions.php");
include_once(__DIR__ . "/plugin_options.php");
/**
 * Cache for YesTicket API Calls
 */
class RestCache extends Cache
{
  static protected $instance;

  /**
   * @return RestCache $instance
   */
  static public function getInstance()
  {
    if (!isset(RestCache::$instance)) {
      RestCache::$instance = new RestCache();
    }
    return RestCache::$instance;
  }

  /**
   * Seconds to wait until we ask again after an error, so an outage does not slow down each page view.
   */
  const SECONDS_BETWEEN_TRIES = 60;

  /**
   * Seconds to keep the last good data after the cache time is over, to be used during an outage.
   */
  const SECONDS_TO_KEEP_OLD_DATA = 86400;

  /**
   * Get data from the specified $get_url. 
   * Use cached response, if present, else we make a new call and save the data to cache.
   * If YesTicket can't be reached, use the last good data.
   * 
   * @param string $get_url the full api call URL
   * 
   * @return string Response, contains a JSON list or object.
   * 
   * @throws RuntimeException if there is no data. The message can be shown to visitors.
   */
  public function getFromCacheOrFresh($get_url)
  {
    $CACHE_KEY = $this->cacheKey($get_url);
    // check if we have cached information
    $data = \get_transient($CACHE_KEY);
    if ($this->isUsable($data)) {
      return $data;
    }
    if (false === \get_transient($CACHE_KEY . '_error')) {
      // Cache not present, we make the API call
      try {
        $data = $this->getData($get_url);
        $this->cache($CACHE_KEY, $data);
        $cache_seconds = PluginOptions::getInstance()->getCacheTimeInMinutes() * 60;
        \set_transient($CACHE_KEY . '_old', $data, $cache_seconds + self::SECONDS_TO_KEEP_OLD_DATA);
        return $data;
      } catch (RuntimeException $e) {
        \ytp_info(__FILE__, __LINE__, "Could not get data from YesTicket: " . $e->getMessage());
        \set_transient($CACHE_KEY . '_error', 1, self::SECONDS_BETWEEN_TRIES);
      }
    }
    $data = \get_transient($CACHE_KEY . '_old');
    if ($this->isUsable($data)) {
      return $data;
    }
    throw new RuntimeException(__("The YesTicket service is currently unavailable. Please try again later.", "yesticket"));
  }

  /**
   * @param mixed $data
   * 
   * @return boolean TRUE if $data contains a JSON list or object
   */
  private function isUsable($data)
  {
    return \is_string($data) && \is_array(\json_decode($data, true));
  }

  /**
   * Get data from the specified $get_url. 
   * 
   * @param string $get_url the full api call URL
   * 
   * @return string Response body
   * 
   * @throws RuntimeException with the technical reason, not meant for visitors
   */
  protected function getData($get_url)
  {
    $this->logRequestMasked($get_url);
    $http = new WP_Http;
    $result = $http->get($get_url);
    if (\is_wp_error($result)) {
      throw new RuntimeException($result->get_error_message() . ' ' . $result->get_error_code());
    }
    $status = \wp_remote_retrieve_response_code($result);
    $body = $result['body'];
    if (empty($body) || $status != 200) {
      \ytp_info(__FILE__, __LINE__, "Got status: '$status' instead of 200 with body: '$body'");
      throw new RuntimeException(__("The YesTicket service is currently unavailable. Please try again later.", "yesticket"));
    }
    $body = \wp_remote_retrieve_body($result);
    if (!$this->isUsable($body)) {
      throw new RuntimeException("Response is not a JSON list or object");
    }
    return $body;
  }
}
