<?php

use \YesTicket\EventUsingShortcode;

include_once(__DIR__ . "/../utility.php");

class EventUsingShortcodeTest extends WP_UnitTestCase
{

  private $impl = null;

  public function setUp(): void
  {
    parent::setUp();
    \add_filter('locale', function () {
      return 'en_EN';
    }, 69);
    $this->impl = $this->createPartialMock(
      EventUsingShortcode::class,
      ['render_contents', 'getInstance']
    );
  }

  public function tear_down(): void
  {
    parent::tear_down();
    \remove_all_filters('locale', 69);
  }

  function run_render_eventType($expected, $input)
  {
    ob_start();
    $this->impl->render_eventType($input);
    $this->assertSame($expected, ob_get_clean(), "should be translated to 'EN'");
  }

  /**
   * @covers YesTicket\EventUsingShortcode::render_eventType
   */
  function test_render_eventType_auftritt_lc()
  {
    ob_start();
    $this->impl->render_eventType("auftritt");
    $this->assertSame("Performance", ob_get_clean(), "should be translated to 'EN'");
  }

  /**
   * @covers YesTicket\EventUsingShortcode::render_eventType
   */
  function test_render_eventType_auftritt_uc()
  {
    ob_start();
    $this->impl->render_eventType("Auftritt");
    $this->assertSame("Performance", ob_get_clean(), "should be translated to 'EN'");
  }

  /**
   * @covers YesTicket\EventUsingShortcode::render_eventType
   */
  function test_render_eventType_workshop_lc()
  {
    ob_start();
    $this->impl->render_eventType("workshop");
    $this->assertSame("Workshop", ob_get_clean(), "should be translated to 'EN'");
  }

  /**
   * @covers YesTicket\EventUsingShortcode::render_eventType
   */
  function test_render_eventType_workshop_uc()
  {
    ob_start();
    $this->impl->render_eventType("Workshop");
    $this->assertSame("Workshop", ob_get_clean(), "should be translated to 'EN'");
  }

  /**
   * @covers YesTicket\EventUsingShortcode::render_eventType
   */
  function test_render_eventType_festival_lc()
  {
    ob_start();
    $this->impl->render_eventType("festival");
    $this->assertSame("Festival", ob_get_clean(), "should be translated to 'EN'");
  }

  /**
   * @covers YesTicket\EventUsingShortcode::render_eventType
   */
  function test_render_eventType_festival_uc()
  {
    ob_start();
    $this->impl->render_eventType("Festival");
    $this->assertSame("Festival", ob_get_clean(), "should be translated to 'EN'");
  }

  /**
   * @covers YesTicket\EventUsingShortcode::render_eventType
   */
  function test_render_eventType_unknownEventType()
  {
    ob_start();
    $this->impl->render_eventType("unknownEventType");
    $this->assertSame("unknownEventType", ob_get_clean(), "should return input as this type is unknown to us.");
  }

  /**
   * A broken date must not leave an output buffer open, the rest of the page would get lost.
   * @covers YesTicket\EventUsingShortcode::get
   */
  function test_broken_date_closes_output_buffers()
  {
    $event = new \YesTicket\Model\Event();
    $event->event_datetime = 'not a date';
    foreach (array(\YesTicket\Events::class => 'getEvents', \YesTicket\Testimonials::class => 'getTestimonials') as $class => $method) {
      $api_mock = $this->getMockBuilder(\YesTicket\Api::class)->setMethods([$method])->getMock();
      $item = $method === 'getEvents' ? $event : (object) array('text' => 'a', 'source' => 'b', 'date' => 'not a date', 'event_name' => 'c');
      $api_mock->method($method)->will($this->returnValue(array($item)));
      $property = new ReflectionProperty($class, "api");
      if (version_compare(PHP_VERSION, '8.1') < 0) $property->setAccessible(true); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
      $property->setValue($class::getInstance(), $api_mock);
      $level = \ob_get_level();
      $class::shortCode([]);
      $open = \ob_get_level() - $level;
      while (\ob_get_level() > $level) {
        \ob_end_clean();
      }
      $this->assertSame(0, $open, "$class left buffers open.");
    }
  }

  private function getOutput($class, $att)
  {
    $event = new \YesTicket\Model\Event();
    $event->event_id = 7;
    $event->event_name = 'my event';
    $event->event_datetime = '2027-03-12 20:00:00';
    $api_mock = $this->getMockBuilder(\YesTicket\Api::class)->setMethods(['getEvents'])->getMock();
    $api_mock->method('getEvents')->will($this->returnValue(array($event)));
    $property = new ReflectionProperty($class, "api");
    if (version_compare(PHP_VERSION, '8.1') < 0) $property->setAccessible(true); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
    $property->setValue($class::getInstance(), $api_mock);
    return $class::shortCode($att);
  }

  /**
   * Has to be switched on, so existing websites don't change.
   */
  function test_weekday()
  {
    $expected = array(
      \YesTicket\Events::class => 'Friday, March 12, 2027 at 8:00 PM',
      \YesTicket\EventsList::class => 'Fri, March 12, 2027',
      \YesTicket\EventsCards::class => '<span class="ytp-event-card-weekday">Fri</span>',
      \YesTicket\Slides::class => 'Fri, March 12, 2027 at 8:00 PM',
    );
    foreach ($expected as $class => $text) {
      $this->assertStringContainsString($text, $this->getOutput($class, array('weekday' => 'yes')), $class);
      $this->assertStringNotContainsString('Fri', $this->getOutput($class, array()), $class);
      $this->assertStringNotContainsString('weekday', $this->getOutput($class, array('weekday' => 'no')), $class);
    }
  }

  /**
   * Has to be switched on, so existing websites don't change.
   */
  function test_picture_in_events()
  {
    $picture = \esc_url((new \YesTicket\Model\Event())->getPictureUrl());
    $picture = \str_replace(\ytp_picture_signature(0), \ytp_picture_signature(7), \str_replace('%2F0', '%2F7', $picture));
    $with = $this->getOutput(\YesTicket\Events::class, array('picture' => 'yes'));
    $this->assertStringContainsString('<img class="ytp-event-picture" src="' . $picture . '"', $with);
    $this->assertStringNotContainsString('<img', $this->getOutput(\YesTicket\Events::class, array()));
  }

  function test_options_with_formatting_of_visual_editor()
  {
    $att = \shortcode_parse_atts('details="yes" <code>picture="yes"</code> <span style="color: red">weekday="yes"</span>');
    $output = $this->getOutput(\YesTicket\Events::class, $att);
    $this->assertStringContainsString('ytp-event-picture', $output);
    $this->assertStringContainsString('Friday, March 12, 2027', $output);
  }
}
