<?php

use \YesTicket\Slides;

include_once(__DIR__ . "/admin/plugin_menu.php");
include_once(__DIR__ . "/helpers/functions.php");
include_once(__DIR__ . "/helpers/updater.php");
include_once(__DIR__ . "/rest/image_endpoint.php");
include_once(__DIR__ . "/shortcodes/yesticket_events.php");
include_once(__DIR__ . "/shortcodes/yesticket_events_list.php");
include_once(__DIR__ . "/shortcodes/yesticket_events_cards.php");
include_once(__DIR__ . "/shortcodes/yesticket_testimonials.php");
include_once(__DIR__ . "/shortcodes/yesticket_slides.php");

\add_action('init', 'ytp_init_callback');

function ytp_init_callback()
{
  $pathToSiteCss = \plugins_url('ytp-site.css', __FILE__);
  $pathToAdminCss = \plugins_url('admin/styles.css', __FILE__);
  $pathToLanguages = \dirname(\plugin_basename(YTP_PLUGIN_FILE)) . '/src/languages';
  \ytp_debug(__FILE__, __LINE__, "Loading YesTicket plugin ...");
  if (!\wp_register_style('yesticket', $pathToSiteCss, array(), YTP_VERSION)) {
    \ytp_info(__FILE__, __LINE__, "Could not register_style: 'yesticket' from '$pathToSiteCss'.");
  }
  if (!\wp_register_style('yesticket-admin', $pathToAdminCss, array(), YTP_VERSION)) {
    \ytp_info(__FILE__, __LINE__, "Could not register_style: 'yesticket-admin' from '$pathToAdminCss'.");
  }
  Slides::registerFiles();
  if (!\load_plugin_textdomain('yesticket', false, $pathToLanguages) && true === WP_DEBUG) {
    $locale = get_locale();
    \ytp_debug(__FILE__, __LINE__, "Could not load 'yesticket' translations for $locale from '$pathToLanguages'. Falling back to 'en'.");
  }
  \ytp_debug(__FILE__, __LINE__, "YesTicket plugin loaded ...");
}
