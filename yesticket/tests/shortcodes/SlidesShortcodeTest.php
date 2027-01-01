<?php

use \YesTicket\Api;
use \YesTicket\Slides;
use \YesTicket\Model\Event;

include_once(__DIR__ . "/../utility.php");

class SlidesShortcodeTest extends YTP_TranslateTestCase
{

  function test_class_exists()
  {
    $this->assertTrue(\class_exists("YesTicket\Slides"));
  }

  /**
   * Initiate Mock for @see Api
   */
  private function initMock()
  {
    // Inject Mock into API::$instance
    $_cache_property = new ReflectionProperty(Slides::class, "api");
    if (version_compare(PHP_VERSION, '8.1') < 0) $_cache_property->setAccessible(true); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
    $instance = Slides::getInstance();
    $api_mock = $this->createMock(Api::class);
    $_cache_property->setValue($instance, $api_mock);
    if (version_compare(PHP_VERSION, '8.1') < 0) $_cache_property->setAccessible(false); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
    return $api_mock;
  }

  /**
   * @covers YesTicket\Slides
   * @covers YesTicket\EventUsingShortcode
   */
  function test_get_instance()
  {
    $this->assertNotEmpty(Slides::getInstance());
  }

  /**
   * @covers YesTicket\Slides::registerFiles
   */
  function todo_test_shortcode_registerFiles()
  {
    // TODO: test if styles and js get registered!
  }

  /**
   * @covers YesTicket\Slides::shortCode
   */
  function todo_test_shortcode_enqueues_files()
  {
    // TODO: test if styles and js get enqueued!
  }

  /**
   * @covers YesTicket\Slides::print_eventDescription
   */
  function test_print_eventDescription()
  {
    $this->run_print_eventDescription(
      'some description',
      'some description',
      500,
      "Should not crop, because length is longer than text"
    );
    $this->run_print_eventDescription(
      'some description that is longer than the threshold and has n[...]',
      'some description that is longer than the threshold and has no punctuation before the threshold',
      60,
      "Should crop with '[...]', because no punctuation mark before threshold"
    );
    $this->run_print_eventDescription(
      'some description that is longer than the threshold.',
      'some description that is longer than the threshold. However this one has a point so it gets cropped there!',
      60,
      "Should crop at the 'dot'"
    );
    $this->run_print_eventDescription(
      'A long description! One with a point. Or rather a question?',
      'A long description! One with a point. Or rather a question? Well will see what it does!',
      60,
      "Should crop at the 'questionmark'"
    );
    $this->run_print_eventDescription(
      'A long description! One with a point.',
      'A long description! One with a point. Or rather a question? Well will see what it does!',
      50,
      "Should crop at the 'dot'"
    );
    $this->run_print_eventDescription(
      'A long description!',
      'A long description! One with a point. Or rather a question? Well will see what it does!',
      30,
      "Should crop at the first 'exclamationmark'"
    );
    $this->run_print_eventDescription(
      'A long description! One with a point. Or rather a question? Well will see what it does!',
      'A long description! One with a point. Or rather a question? Well will see what it does!',
      87,
      "Should not crop."
    );
  }

  function run_print_eventDescription($expected, $description, $length, $msg = '')
  {
    $s = Slides::getInstance();
    \ob_start();
    $s->print_eventDescription(json_decode('{"event_description":"'.$description.'"}'), array("teaser-length" => $length));
    $this->assertSame($expected, \ob_get_clean(), $msg);
  }

  function test_shortcode_no_events()
  {
    // Mock API
    $this->initMock();
    // Translations
    $this->expectTranslate("improv theatre show");
    $this->expectTranslate("welcome to our");
    $this->expectTranslate("where everything is made up");
    $expectedContent = $this->expectTranslate("At this time no upcoming events are available.");
    // Call shortcode
    $result = Slides::shortCode([]);
    $this->assertNotEmpty($result);
    $this->assertStringContainsString($expectedContent, $result, "Should contain the 'error' message.");
    // produces valid HTML
    $asXML = $this->validateAndGetAsXml($result);
    $this->assertHtmlHasClass('ytp-slides', $asXML);
  }

  function test_shortcode_exception()
  {
    // Mock API
    $api_mock = $this->initMock();
    $api_mock
      ->expects($this->once())
      ->method('getEvents')
      ->with($this->anything())
      ->willThrowException(new InvalidArgumentException("api-key not set!"));
    // Translations
    $this->expectTranslate("improv theatre show");
    $this->expectTranslate("welcome to our");
    $this->expectTranslate("where everything is made up");
    // Call shortcode
    $result = Slides::shortCode([]);
    $this->assertNotEmpty($result);
    $this->assertStringContainsString("api-key not set!", $result, "Should contain the 'error' message.");
    // produces valid HTML
    $asXML = $this->validateAndGetAsXml($result);
    $this->assertHtmlHasClass('ytp-slides', $asXML);
  }

  function test_shortcode_message_no_items_found()
  {
    // Mock API
    $api_mock = $this->initMock();
    $api_mock
      ->expects($this->once())
      ->method('getEvents')
      ->with($this->anything())
      ->willReturn(json_decode('{"message":"no items found"}'));
    // Translations
    $this->expectTranslate("improv theatre show");
    $this->expectTranslate("welcome to our");
    $this->expectTranslate("where everything is made up");
    $expectedContent = $this->expectTranslate("At this time no upcoming events are available.");
    // Call shortcode
    $result = Slides::shortCode([]);
    $this->assertNotEmpty($result);
    $this->assertStringContainsString($expectedContent, $result, "Should contain the 'error' message.");
    // produces valid HTML
    $asXML = $this->validateAndGetAsXml($result);
    $this->assertHtmlHasClass('ytp-slides', $asXML);
  }

  /**
   * Run using defaults $att
   */
  function test_shortcode_defaults()
  {
    // Mock API
    $api_mock = $this->initMock();
    $mock_result = [$this->createMockEvent()];
    $expectedWelcome1 = $this->expectTranslate("welcome to our");
    $expectedWelcome2 = $this->expectTranslate("improv theatre show");
    $expectedWelcome3 = $this->expectTranslate("where everything is made up");
    $api_mock
      ->expects($this->once())
      ->method('getEvents')
      // Expect call using the defaults
      ->with($this->identicalTo(array('type' => 'all', 'count' => 100, 'grep' => NULL, 'weekday' => 'no', 'teaser-length' => '250', 'ms-per-slide' => '10000', 'text-scale' => '100%', 'color-1' => 'white', 'color-2' => 'black', 'welcome-1' => $expectedWelcome1, 'welcome-2' => $expectedWelcome2, 'welcome-3' => $expectedWelcome3)))
      ->willReturn($mock_result);
    // Translations
    $this->expectTranslate("F j, Y \a\\t g:i A");
    // Call shortcode
    $result = Slides::shortCode([]);
    $this->assertNotEmpty($result);
    // produces valid HTML
    $asXML = $this->validateAndGetAsXml($result);
    $this->assertHtmlHasClass('ytp-slides', $asXML);
    $this->assertStyle($asXML, 'white', 'black', '100%');
    $this->assertJs($asXML, 10000);
    // ytp-slides container
    $container = $asXML->xpath("//*[@id='ytp-slides']")[0];
    $this->assertNotEmpty($container, "Should have an element with id 'ytp-slides'");
    // article
    $article = $container->xpath("//article[@id='webslides']")[0];
    $this->assertNotEmpty($article, "Should have an <article> with id 'webslides'");
    $sections = $article->xpath("./section");
    $this->assertCount(\count($sections), $article->xpath("./*"), "Article should only have elements of type <section> as children");
    $this->assertWelcomeSlide($sections[0], $expectedWelcome1, $expectedWelcome2, $expectedWelcome3);
    // mock-Event section
    $eventSection = $sections[1];
    $this->assertHtmlContainsText("my test event 2161", $eventSection, "Slide should contain event_name");
    $this->assertHtmlContainsText("March 20, 2161 at 8:00 PM", $eventSection, "Slide should contain date and time");
    $this->assertHtmlContainsText("My amazing stage 2161", $eventSection, "Slide should contain location_name");
    $this->assertHtmlContainsText("This is the event description of event 2161", $eventSection, "Slide should contain event description");
    $this->assertHtmlContainsText("background-image:url('http://example.org/index.php?rest_route=%2Fyesticket%2Fv1%2Fpicture%2F2161&", $eventSection, "Slide background should be the event image, taken via our WP API.");
  }

  /**
   * Test passing welcome-X texts and assert their presence in the first section (slide).
   */
  function test_shortcode_with_welcome_atts()
  {
    // Mock API
    $api_mock = $this->initMock();
    $mock_result = [$this->createMockEvent()];
    $welcome1 = "servus y'all to this";
    $welcome2 = "shooooooow";
    $welcome3 = "(we improvise)";
    $expectedWelcome1 = "servus y&amp;#039;all to this";
    $expectedWelcome2 = $welcome2;
    $expectedWelcome3 = $welcome3;
    $api_mock
      ->expects($this->once())
      ->method('getEvents')
      // Expect call using different welcome texts
      ->with($this->identicalTo(array('type' => 'all', 'count' => 100, 'grep' => NULL, 'weekday' => 'no', 'teaser-length' => '250', 'ms-per-slide' => '10000', 'text-scale' => '100%', 'color-1' => 'white', 'color-2' => 'black', 'welcome-1' => $welcome1, 'welcome-2' => $welcome2, 'welcome-3' => $welcome3)))
      ->willReturn($mock_result);
    // Translations (note that some of the translations are made to produce the shortcode default $att array.)
    $this->expectTranslate("F j, Y \a\\t g:i A");
    $this->expectTranslate("improv theatre show");
    $this->expectTranslate("welcome to our");
    $this->expectTranslate("where everything is made up");
    // Call shortcode
    $result = Slides::shortCode(array('welcome-1' => $welcome1, 'welcome-2' => $welcome2, 'welcome-3' => $welcome3));
    $this->assertNotEmpty($result);
    // produces valid HTML
    $asXML = $this->validateAndGetAsXml($result);
    $this->assertHtmlHasClass('ytp-slides', $asXML);
    $this->assertWelcomeSlide($asXML->xpath("//section")[0], $expectedWelcome1, $expectedWelcome2, $expectedWelcome3);
  }

  /**
   * Test passing new params in all $att values
   */
  function test_shortcode_set_all_att()
  {
    $welcome1 = "servus y'all to this";
    $welcome2 = "shooooooow";
    $welcome3 = "(we improvise)";
    $expectedWelcome1 = "servus y&amp;#039;all to this";
    $expectedWelcome2 = $welcome2;
    $expectedWelcome3 = $welcome3;
    $input_att = array(
      'type' => 'performance',
      'count' => 12,
      'grep' => 'f',
      'weekday' => 'yes',
      'teaser-length' => '10',
      'ms-per-slide' => '777',
      'text-scale' => '15em',
      'color-1' => 'rgba(255,13,57,0.5)',
      'color-2' => '#33FF33',
      'welcome-1' => $welcome1,
      'welcome-2' => $welcome2,
      'welcome-3' => $welcome3,
    );
    // Mock API
    $api_mock = $this->initMock();
    $mock_result = [$this->createMockEvent()];
    $api_mock
      ->expects($this->once())
      ->method('getEvents')
      ->with($this->identicalTo($input_att))
      ->willReturn($mock_result);
    // Translations (note that some of the translations are made to produce the shortcode default $att array.)
    $this->expectTranslate("F j, Y \a\\t g:i A");
    $this->expectTranslate("improv theatre show");
    $this->expectTranslate("welcome to our");
    $this->expectTranslate("where everything is made up");
    // Call shortcode
    $result = Slides::shortCode($input_att);
    $this->assertNotEmpty($result);
    // produces valid HTML
    $asXML = $this->validateAndGetAsXml($result);
    $this->assertHtmlHasClass('ytp-slides', $asXML);
    $this->assertWelcomeSlide($asXML->xpath("//section")[0], $expectedWelcome1, $expectedWelcome2, $expectedWelcome3);
    $this->assertStyle($asXML, 'rgba(255,13,57,0.5)', '#33FF33', '15em');
    $this->assertJs($asXML, 777);
    $eventSection = $asXML->xpath("//section")[1];
    $this->assertHtmlContainsText("This is th", $eventSection, "Start of event description should be visible");
    $this->assertHtmlDoesNotContainText("event description of event 2161", $eventSection, "Event description should be cropped!");
  }

  /**
   * Test passing invalid $att values for teaser-length and ms-per-slide
   */
  function test_shortcode_invalid_att()
  {
    $input_att = array(
      'teaser-length' => 'obszön lang', # <- expects a parsable int
      'ms-per-slide' => 'ja' # <- expects a parsable int
    );
    // Mock API
    $api_mock = $this->initMock();
    $mock_result = [$this->createMockEvent()];
    // Override event description with a very long text
    $mock_result[0]->event_description = "This is the event description of event 2161 and very long, because we want to test for the default teaser-length to kick in, instead of an invalid value passed as attribute. Therefore this teaser text, just like AI texts, will be very long, however have zero amazing content.";
    $api_mock
      ->expects($this->once())
      ->method('getEvents')
      ->with($this->anything())
      ->willReturn($mock_result);
    $this->expectTranslate("F j, Y \a\\t g:i A");
    $this->expectTranslate("improv theatre show");
    $this->expectTranslate("welcome to our");
    $this->expectTranslate("where everything is made up");
    // Call shortcode
    $result = Slides::shortCode($input_att);
    $this->assertNotEmpty($result);
    // produces valid HTML
    $asXML = $this->validateAndGetAsXml($result);
    $this->assertHtmlHasClass('ytp-slides', $asXML);
    $this->assertJs($asXML, 10000);
    $eventSection = $asXML->xpath("//section")[1];
    $this->assertHtmlContainsText("This is the event description of event 2161 and very long, because we want to test for the default teaser-length to kick in, instead of an invalid value passed as attribute.", $eventSection, "First sentence(s) within 250 characters of event description should be visible");
    $this->assertHtmlDoesNotContainText("Therefore this teaser text, just like AI texts, will be very long, however have zero amazing content", $eventSection, "Event description should be cropped (sentences ending later than 250 chars)!");
  }

  /**
   * Find <script> tag in $xml and assert contents
   * 
   * @param SimpleXMLElement $xml
   * @param string $colorPrimary expected css color value
   * @param string $colorContrast expected css color value
   * @param string $fontSize expected css font size
   */
  function assertStyle($xml, $colorPrimary, $colorContrast, $fontSize)
  {
    $styles = $xml->xpath("//style")[0];
    $this->assertHtmlContainsText("--ytp--color--primary: $colorPrimary", $styles);
    $this->assertHtmlContainsText("--ytp--color--contrast: $colorContrast", $styles);
    $this->assertHtmlContainsText("font-size: $fontSize", $styles);
  }

  /**
   * Find <script> tag in $xml and assert contents
   * 
   * @param SimpleXMLElement $xml
   * @param number $slideTime expected as config arg to Webslides
   */
  function assertJs($xml, $slideTime)
  {
    $scripts = $xml->xpath("//script");
    $this->assertNotEmpty($scripts, "Should render a 'script' section! XML is: $xml");
    $script = $scripts[0];
    $this->assertHtmlContainsText("window.addEventListener('load'", $script);
    $this->assertHtmlContainsText("new WebSlides(", $script);
    $this->assertHtmlContainsText("autoslide: $slideTime", $script);
  }

  /**
   * Assert text values in first slide
   * 
   * @param SimpleXMLElement $firstSlide the first slide's <section>
   * @param string $welcome1 expected text
   * @param string $welcome2 expected text
   * @param string $welcome3 expected text
   */
  function assertWelcomeSlide($firstSlide, $welcome1, $welcome2, $welcome3)
  {
    foreach ([$welcome1, $welcome2, $welcome3] as $line) {
      $this->assertHtmlContainsText($line, $firstSlide, "First slide should contain '$line'");
    }
  }

  /**
   * Texts of the event and of the shortcode must not be able to add markup
   */
  function test_shortcode_escapes_output()
  {
    $event = $this->createMockEvent();
    $event->event_name = "<b>name</b>";
    $event->location_name = "<b>location</b>";
    $event->event_description = "<b>description</b>";
    $this->initMock()->method('getEvents')->will($this->returnValue([$event]));
    $this->expectTranslate("F j, Y \a\\t g:i A");
    $this->expectTranslate("improv theatre show");
    $this->expectTranslate("welcome to our");
    $this->expectTranslate("where everything is made up");
    $result = Slides::shortCode(array(
      'welcome-1' => '<b>welcome</b>',
      'color-1' => 'red;}</style><b>color</b>',
      'ms-per-slide' => '5000}); alert(1',
    ));
    $this->assertStringNotContainsString('<b>', $result);
    $this->assertStringContainsString('&lt;b&gt;name&lt;/b&gt;', $result);
    $this->assertSame(1, \substr_count($result, '</style>'));
    $this->assertStringContainsString('autoslide: 5000', $result);
    $this->assertStringNotContainsString('alert(1', $result);
  }

  /**
   * The teaser must not be cut in the middle of a multibyte character
   */
  function test_teaser_length_counts_characters()
  {
    $event = $this->createMockEvent();
    $event->event_description = "\u{00E4}\u{00F6}\u{00FC}\u{00E4}\u{00F6}\u{00FC}";
    $this->initMock()->method('getEvents')->will($this->returnValue([$event]));
    $this->expectTranslate("F j, Y \a\\t g:i A");
    $this->expectTranslate("improv theatre show");
    $this->expectTranslate("welcome to our");
    $this->expectTranslate("where everything is made up");
    $result = Slides::shortCode(array('teaser-length' => '3'));
    $this->assertStringContainsString("<p>\u{00E4}\u{00F6}\u{00FC}[...]</p>", $result);
  }

  /**
   * @param int $event_id (between 1000 and 9999!)
   * @param string $event_type a valid event type
   * 
   * @see \YesTicket\EventUsingShortcode::render_eventType
   */
  function createMockEvent($event_id = 2161, $event_type = "auftritt")
  {
    $e = new Event(true);
    $e->event_id = $event_id;
    $e->event_name = "my test event $event_id";
    $e->event_type = $event_type;
    $e->location_name = "My amazing stage $event_id";
    $e->location_city = "Paradise City $event_id";
    $e->event_datetime = "{$event_id}-03-20 20:00:00";
    $e->yesticket_booking_url = "https://link-to-my-tickets/event-{$event_id}";
    $e->event_picture_url = "https://cdn.of-yesticket/picture_me.php?id={$event_id}";
    $e->event_description = "This is the event description of event {$event_id}";
    return $e;
  }
}
