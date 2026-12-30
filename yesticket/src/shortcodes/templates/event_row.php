<?php
$with_picture = $att["picture"] == "yes";
$details = "";
if ($att["details"] == "yes") {
  $details = "<div class='ytp-event-details'>" . $this->render_template('event_details', \compact("item")) . "</div>";
}
?>
<div class='ytp-event-row<?php echo $with_picture ? " ytp-event-row-with-picture" : ""?>' id="<?php $this->render_event_id($item); ?>">
  <?php if ($att["type"] == "all") { ?>
    <span class='ytp-event-type'><?php $this->render_eventType($item->event_type); ?></span>
  <?php } ?>
  <div class='ytp-event-row-flex'>
    <div class='ytp-event-info'>
      <h3 class='ytp-event-name'>
        <?php echo \esc_html((string) $item->event_name); ?>
      </h3>
      <span class='ytp-event-location'><?php echo \esc_html((string) $item->location_name); ?></span>
      <span class='ytp-event-city'><?php echo \esc_html((string) $item->location_city); ?></span>
      <span class='ytp-event-date'><?php \ytp_render_date_and_time($item->event_datetime, $att["weekday"] == "yes" ? "l" : ""); ?></span>
      <?php if (!empty($item->event_urgency_string)) { ?>
        <span class='ytp-event-urgency'><?php echo \esc_html((string) $item->event_urgency_string); ?></span>
      <?php } ?>
    </div>
    <div class='ytp-event-picture-container'>
      <?php if ($with_picture) { ?>
        <img class="ytp-event-picture" src="<?php echo \esc_url($item->getPictureUrl()); ?>" alt="" loading="lazy" />
      <?php } ?>
    </div>
  </div>
  <div class='ytp-event-details-and-tickets'>
    <?php echo $details; ?>
    <div class='ytp-event-ticket'>
      <a href="<?php echo \esc_url($item->yesticket_booking_url); ?>" target="_blank" class="ytp-button">
        <?php _e("Tickets", "yesticket"); ?>
      </a>
    </div>
  </div>
</div>