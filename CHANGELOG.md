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

* Always use `\esc_html` instead of `\htmlentities`

# 2.0.2

* Minimum WP version is now 6.2

### Yesticket-Adjustments

*(not a major release, since the old APi endpoints are already offline)*

* RM 'dev' env param (API is no longer available)
* RM 'v1' api (API v1 is no longer available)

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
* 'Key' and 'Organizer-ID' are now configured globally on the Settings Page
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
