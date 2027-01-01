=== yesticket ===
Tags: ticket, tickets, improv, theatre
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.2
Stable tag: 2.1.0
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display Events, Shows, Performances, Workshops, Festivals and Audience Feedback (Testimonials) from the [\"YesTicket\" Online Ticketing Service](https://www.yesticket.org/).

== Description ==
Display Events, Shows, Performances, Workshops, Festivals and Audience Feedback (Testimonials) from the [\"YesTicket\" Online Ticketing Service](https://www.yesticket.org/).

You need an account at https://www.yesticket.org/

== Changelog ==
# 2.1.0

All existing shortcodes and settings keep working. New options are switched off by default.

## Updating

* Upload the ZIP as usual (`Plugins > Install`) and choose to replace the current version.
* If WordPress does not offer to replace it, your installed version is in a different folder. Just activate the new one: it deactivates the old version, which you can delete afterwards. Your settings are kept.

## New

* `[yesticket_testimonials]`: Filter by the title of the event with `grep=\"Hamlet\"` and show recent testimonials only with `days=\"90\"`. Can be combined with `type`.
* `[yesticket_events]`: Show the picture of the event with `picture=\"yes\"`.
* `[yesticket_events]`, `[yesticket_events_list]`, `[yesticket_events_cards]` and `[yesticket_slides]`: Show the day of the week with `weekday=\"yes\"`.
* All new options are explained on the shortcodes page of the plugin.
* If YesTicket can\'t be reached, the last known events and testimonials are shown for up to 24 hours. Without them, visitors see a general message instead of a technical one.

## Fixed

* The cache time from the settings was ignored, it was always 60 minutes.
* The German translation, the logo and the preview images were missing, depending on the name of the plugin folder.
* Event pictures were missing on websites without permalinks or with WordPress in a subfolder.
* An unexpected answer from YesTicket could stop the whole page until the cache time was over.
* An outage of YesTicket slowed down each page view. Now the plugin waits one minute before it tries again.
* Files delivered by other plugins using the REST API could get damaged.
* The settings were not available on websites which don\'t allow the installation of plugins.
* Browsers kept old styles and scripts after an update.
* A broken date could cut off the rest of the page.
* Options copied into a visual editor were ignored without any message, if they kept their formatting or typographic quotes.
* The shortcodes page explained `type=\"festivals\"`, but only `type=\"festival\"` works.
* Warnings with PHP 8.1 and newer.

## Security

* The address for event pictures only fetches and stores pictures of events shown on your website. Before, anybody could fill the database with it.
* Event pictures are stored unchanged, instead of being up to 250 times bigger. The PHP extension GD is no longer required.
* Clearing the cache is protected against requests from other websites (CSRF).
* Settings are checked when saved and escaped when shown.

## Other changes

* The ZIP contains the folder `yesticket`. Without it, WordPress 7.1.4 and newer installs each upload as an additional plugin.

# 2.0.3

* Security: Escape all texts and addresses of events and testimonials before showing them. Please update.
* Security(Slides): Filter configurable CSS values to only contain valid characters. Please update.
* Fix(Slides) teaser texts being cut in the middle of an umlaut.
* Fix(Slides) invalid teaser text length falls back to default
* Fix(Slides) invalid ms-per-slide falls back to default
* Fix Image API fallback to extract event image ID from new cdn URLs.

## Tested Compatibility

WP-VERSION | PHP 7.2 | PHP 7.3 | PHP 7.4 | PHP 8.0 | PHP 8.1 | PHP 8.2 | PHP 8.3 | PHP 8.4 | PHP 8.5 | PHP 8.6 |
---------- | ------- | ------- | ------- | ------- | ------- | ------- | ------- | ------- | ------- | -------
6.2        | yes     | yes     | yes     | yes     | yes     | yes     | -       | -       | -       | -
6.3        | yes     | yes     | yes     | yes     | yes     | yes     | -       | -       | -       | -
6.4        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -       | -       | -
6.5        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -       | -       | -
6.6        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -       | -       | -
6.7        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -       | -
6.8        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -       | -
6.9        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -
7.0        | -       | -       | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -
7.1        | -       | -       | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -
7.2        | -       | -       | yes     | yes     | yes     | yes     | yes     | yes     | yes     | yes

## Development Experience

* Always use `\\esc_html` instead of `\\htmlentities`

# 2.0.2

* Minimum WP version is now 6.2

### Yesticket-Adjustments

*(not a major release, since the old APi endpoints are already offline)*

* RM \'dev\' env param (API is no longer available)
* RM \'v1\' api (API v1 is no longer available)

## Tested Compatibility

WP-VERSION | PHP 7.2 | PHP 7.3 | PHP 7.4 | PHP 8.0 | PHP 8.1 | PHP 8.2 | PHP 8.3 | PHP 8.4 | PHP 8.5 | PHP 8.6 | 
---------- | ------- | ------- | ------- | ------- | ------- | ------- | ------- | ------- | ------- | -------
6.2        | yes     | yes     | yes     | yes     | yes     | yes     | -       | -       | -       | -
6.3        | yes     | yes     | yes     | yes     | yes     | yes     | -       | -       | -       | -
6.4        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -       | -       | -
6.5        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -       | -       | -
6.6        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -       | -       | -
6.7        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -       | -
6.8        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -       | -
6.9        | yes     | yes     | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -
7.0        | -       | -       | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -
7.1        | -       | -       | yes     | yes     | yes     | yes     | yes     | yes     | yes     | -
7.2        | -       | -       | yes     | yes     | yes     | yes     | yes     | yes     | yes     | yes

### Development Experience

* Updates local dev env to WP 7.2
* Updates phpunit testing to 9.6

# 2.0.1

* Fix cache saving items indefinitely when the time was not explicitely set.
* Development: Introduced Matrix Testing to test against different PHP/Wordpress Versions

## Compatibility

WP-VERSION | PHP 7.2 | PHP 7.3 | PHP 7.4 | PHP 8.0 | PHP 8.1 | PHP 8.2
---------- | ------- | ------- | ------- | ------- | ------- | -------
5.6        | yes     | yes     | yes     | -       | -       | -
5.7        | yes     | yes     | yes     | -       | -       | -
5.8        | yes     | yes     | yes     | -       | -       | -
5.9        | yes     | yes     | yes     | yes     | yes     | -
6.0        | yes     | yes     | yes     | yes     | yes     | -
6.1        | yes     | yes     | yes     | yes     | yes     | yes
6.2        | yes     | yes     | yes     | yes     | yes     | yes

# 2.0.0

## Main Features

* Added caching functionality
* \'Key\' and \'Organizer-ID\' are now configured globally on the Settings Page
* Added translation support
* Added the displaying of events as cards (as known from the `iframe` embedding of YesTicket)
* Added the displaying of events as slideshow to use for marketing on events
* Updated Plugin Settings Page
    * Guides through the configuration
    * Shortcodes have previews
    * All options are explained
    * Configure your api access there.

## Compatibility

WP-VERSION | PHP VERSION | STATUS
---------- | ----------- | -------
5.6.0      | 7.2         | works.
5.9.2      | 7.3         | to check.
6.1.1      | 7.4         | to check.
6.1.1      | 8.0         | to check.
6.1.1      | 8.1         | works.

## Other Changes

* Code Refractorings
* Fixed some code warnings
