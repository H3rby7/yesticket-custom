<section class="yesticket-slide">
  <span class="background fadeIn" style="background-image:url('<?php echo \esc_url($event->getPictureUrl()); ?>')"></span>
  <div class="wrap">
    <div class="yesticket-event-meta slide-top slideInLeft delay">
      <h2 class="yesticket-event-name"><?php echo \esc_html($event->event_name); ?></h2>
      <p><?php \ytp_render_date_and_time($event->event_datetime, $att["weekday"] == "yes" ? "D" : ""); ?>,
        <?php echo \esc_html($event->location_name); ?></p>
      <div class="backdrop-dark">
        <div></div>
      </div>
    </div>
    <div class="yesticket-event-teaser slideInRight delay delay2">
      <p><?php $this->print_eventDescription($event, $att); ?></p>
      <div class="backdrop-dark">
        <div></div>
      </div>
    </div>
  </div>
</section>