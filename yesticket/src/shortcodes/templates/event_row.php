<?php
$with_picture = $att["picture"] == "yes";
$details = "";
if ($att["details"] == "yes") {
  $details = "<div class='ytp-event-details'>" . $this->render_template('event_details', \compact("item")) . "</div>";
}
?>
<div class='ytp-event-row' id="<?php $this->render_event_id($item); ?>">
  <?php if ($with_picture) { ?>
    <img class="ytp-event-picture" src="<?php echo \esc_url($item->getPictureUrl()); ?>" alt="" loading="lazy" />
    <div class="ytp-event-content">
  <?php } ?>
  <div class='ytp-event-info'>
    <h3 class='ytp-event-name'>
      <?php echo \esc_html((string) $item->event_name); ?>
      <?php if ($att["type"] == "all") { ?>
        <span class='ytp-event-type'><?php $this->render_eventType($item->event_type); ?></span>
      <?php } ?>
    </h3>
    <span class='ytp-event-location'><?php echo \esc_html((string) $item->location_name); ?></span>
    <span class='ytp-event-city'><?php echo \esc_html((string) $item->location_city); ?></span>
    <span class='ytp-event-date'><?php \ytp_render_date_and_time($item->event_datetime, $att["weekday"] == "yes" ? "l" : ""); ?></span>
    <?php if (!empty($item->event_urgency_string)) { ?>
      <span class='ytp-event-urgency'><?php echo \esc_html((string) $item->event_urgency_string); ?></span>
    <?php } ?>
    <?php echo $with_picture ? "" : $details; ?>
  </div>
  <?php echo $with_picture ? $details : ""; ?>
  <div class='ytp-event-ticket'>
    <a href="<?php echo \esc_url($item->yesticket_booking_url); ?>" target="_blank" class="ytp-button">
      <?php _e("Tickets", "yesticket"); ?>
    </a>
  </div>
  <?php if ($with_picture) { ?>
    </div>
  <?php } ?>
</div>