<?php

use \YesTicket\Admin\Examples;

class ExamplesPageTest extends WP_UnitTestCase
{
  private function getTab($tab)
  {
    \ob_start();
    (new Examples('yesticket'))->render_tabContent($tab);
    return \ob_get_clean();
  }

  function test_new_options_are_explained()
  {
    foreach (array('', 'cards', 'list', 'slides') as $tab) {
      $this->assertStringContainsString('weekday="yes"', $this->getTab($tab), "Tab '$tab'");
    }
    $this->assertStringContainsString('Friday, March 12, 2027', $this->getTab(''));
    $this->assertStringContainsString('Fri, March 12, 2027', $this->getTab('list'));
    $this->assertStringContainsString('picture="yes"', $this->getTab(''));
    $this->assertStringContainsString('grep="', $this->getTab('testimonials'));
    $this->assertStringContainsString('days="', $this->getTab('testimonials'));
  }

  /**
   * An option which does not exist or a wrong value would be of no help.
   */
  function test_explained_options_are_accepted()
  {
    $shortcodes = array(
      '' => \YesTicket\Events::class,
      'cards' => \YesTicket\EventsCards::class,
      'list' => \YesTicket\EventsList::class,
      'slides' => \YesTicket\Slides::class,
      'testimonials' => \YesTicket\Testimonials::class,
    );
    foreach ($shortcodes as $tab => $class) {
      $method = $tab === 'testimonials' ? 'getTestimonials' : 'getEvents';
      \preg_match_all('/<span class="ytp-code">(.*?)<\/span>/s', $this->getTab($tab), $codes);
      \preg_match_all('/([\w-]+)="([^"]*)"/', \implode(' ', $codes[1]), $options, PREG_SET_ORDER);
      $this->assertNotEmpty($options);
      foreach ($options as $option) {
        $used = null;
        $api_mock = $this->getMockBuilder(\YesTicket\Api::class)->setMethods([$method])->getMock();
        $api_mock->method($method)->will($this->returnCallback(function ($att) use (&$used) {
          $used = $att;
          return array();
        }));
        $property = new ReflectionProperty($class, "api");
        if (version_compare(PHP_VERSION, '8.1') < 0) $property->setAccessible(true); # As of PHP 8.1.0, calling this method has no effect; all properties are accessible by default.
        $property->setValue($class::getInstance(), $api_mock);
        $class::shortCode(array($option[1] => $option[2]));
        $this->assertArrayHasKey($option[1], $used, "Tab '$tab'");
        if ($option[1] === 'type') {
          $this->assertContains($option[2], array('all', 'performance', 'workshop', 'festival'), "Tab '$tab'");
        }
      }
    }
  }
}
