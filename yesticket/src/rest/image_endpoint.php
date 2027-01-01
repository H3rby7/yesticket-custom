<?php

namespace YesTicket\Rest;

use \WP_Http;
use \WP_REST_Server;
use \WP_REST_Request;
use \WP_REST_Response;
use \YesTicket\ImageApi;
use \YesTicket\Model\CachedImage;

include_once(__DIR__ . "/../helpers/image_api.php");
include_once(__DIR__ . "/../helpers/functions.php");

add_action('rest_api_init', function () {
  ImageEndpoint::getInstance()->registerRoute();
});

// https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/
class ImageEndpoint
{

  /**
   * The $instance
   *
   * @var ImageEndpoint
   */
  static private $instance;

  /**
   * Get the $instance
   * 
   * @return ImageEndpoint $instance
   */
  static public function getInstance()
  {
    if (!isset(ImageEndpoint::$instance)) {
      ImageEndpoint::$instance = new ImageEndpoint();
    }
    return ImageEndpoint::$instance;
  }

  /**
   * The $instance
   *
   * @var ImageApi
   */
  private $api;

  /**
   * Constructor.
   */
  public function __construct()
  {
    $this->api = ImageApi::getInstance();
  }

  /**
   * Call register_rest_route for the image endpoint
   */
  public function registerRoute()
  {
    // 127.0.0.1/wp-json/yesticket/v1/picture/123
    \register_rest_route('yesticket/v1', '/picture/(?P<event_id>\d+)', array(
      'methods' => 'GET',
      'callback' => [$this, 'handleRequest'],
      'permission_callback' => function () {
        return true;
      },
      'args' => array(
        'event_id' => array(
          'validate_callback' => [$this, 'validationCallback']
        ),
      ),
    ));
    \add_filter('rest_pre_serve_request', [$this, 'servePicture'], 10, 2);
  }

  /**
   * Callback to validate event_id is of supported value.
   * 
   * @param string $param
   * 
   * @return boolean TRUE if OK; FALSE if not.
   */
  public function validationCallback($param, $request = null, $key = null)
  {
    if (!is_numeric($param) || $param < 0) {
      // 0 is the placeholder
      return false;
    }
    if (((int)$param != $param)) {
      // is not a whole number (e.G. 32.5 = true; 32 = false)
      return false;
    }
    return true;
  }

  /**
   * Callback for our registered REST route
   * 
   * @param WP_REST_Request $wp_request
   * 
   * @return WP_REST_Response
   */
  public function handleRequest($wp_request)
  {
    if (!$this->hasValidSignature($wp_request)) {
      // Also happens for addresses of older versions, which are still in a page cache
      return $this->redirect($this->api->getYesTicketUrlOfImage($wp_request));
    }
    $result = $this->api->getEventImage($wp_request);
    if (\is_wp_error($result)) {
      return $this->redirect($result->get_error_data());
    }
    return new WP_REST_Response($result, WP_Http::OK, array('Content-Type' => $result->get_content_type()));
  }

  /**
   * Everybody can call our route. We only fetch and cache pictures, if this website has created the address.
   * Otherwise the database could be filled with pictures of any event.
   * 
   * @param WP_REST_Request $wp_request
   * 
   * @return boolean
   */
  private function hasValidSignature($wp_request)
  {
    $signature = $wp_request['sig'];
    if (!\is_string($signature)) {
      \ytp_debug(__FILE__, __LINE__, "Invalid image signature type - Must be 'string'!");
      return false;
    }
    if (!\hash_equals(\ytp_picture_signature($wp_request['event_id']), $signature)) {
      \ytp_debug(__FILE__, __LINE__, "Invalid image signature: '{$signature}'");
      return false;
    }
    return true;
  }

  /**
   * @param string $url
   * 
   * @return WP_REST_Response
   */
  private function redirect($url)
  {
    return new WP_REST_Response(null, WP_Http::TEMPORARY_REDIRECT, array('Location' => $url));
  }

  /**
   * Hooked in 'rest_pre_serve_request'
   * 
   * @param boolean $served
   * @param WP_REST_Response $result
   * @param WP_REST_Request $request
   * @param WP_REST_Server $server
   * 
   * @return boolean TRUE if the answer was sent out, by us or by somebody else
   */
  public function servePicture($served, $result)
  {
    if ($served) {
      // Request was already sent out
      return $served;
    }
    if ($result->is_error()) {
      return false;
    }
    if (\stripos($result->get_matched_route(), '/yesticket/v1/picture') === false) {
      // Request is not one of ours
      return false;
    }
    if ($result->get_status() == WP_Http::TEMPORARY_REDIRECT) {
      // We make a temporary redirect as error fallback
      \ytp_info(__FILE__, __LINE__, "Send out temporary redirect");
      \ytp_sendHeaders($result);
      return true;
    }
    if (!($result->get_data() instanceof CachedImage)) {
      // Not a redirect and data is not what we expect.
      \ytp_info(__FILE__, __LINE__, "Result data is not of type CachedImage");
      return false;
    }
    // Data is a CachedImage, continue as planned.
    \ytp_sendHeaders($result);
    echo $result->get_data()->get_image_data();
    return true;
  }
}
