<?php
$time = \ytp_to_local_datetime($item->event_datetime);
$ts = $time->getTimestamp();
?>
<a href="<?php echo \esc_url($item->yesticket_booking_url); ?>" target="_blank">
  <div class="ytp-event-card<?php echo $att["weekday"] == "yes" ? " ytp-event-card-with-weekday" : ""; ?>">
    <div class="ytp-event-card-image" style="background-image: url('<?php echo \esc_url($item->getPictureUrl()); ?>')"></div>
    <div class="ytp-event-card-text-wrapper">
      <div class="ytp-event-card-date">
        <?php if ($att["weekday"] == "yes") { ?>
          <span class="ytp-event-card-weekday"><?php echo \wp_date('D', $ts); ?></span><br>
        <?php } ?>
        <span class="ytp-event-card-month"><?php echo \wp_date('M', $ts); ?></span><br>
        <span class="ytp-event-card-day"><?php echo \wp_date('d', $ts); ?></span><br>
        <span class="ytp-event-card-year"><?php echo \wp_date('Y', $ts); ?></span>
      </div>
      <div class="ytp-event-card-body">
        <div class="ytp-event-card-body-fade-out"></div>
        <small class="ytp-event-card-location"><?php echo \esc_html((string) $item->location_name); ?></small>
        <strong class="ytp-event-card-title"><?php echo \esc_html((string) $item->event_name); ?></strong>
      </div>
    </div>
  </div>
</a>