<h4><?php _e("Weekday", "yesticket"); ?></h4>
<p><?php _e("Using <b>weekday</b> you can add the day of the week to the date.", "yesticket"); ?></p>
<p class="ml-3"><span class="ytp-code">weekday="yes"</span>
  <?php
  /* translators: The sentence actually starts with a non-translatable codeblock 'weekday="yes"' - %s is replaced with an example like 'Fri, March 12, 2027' */
  echo \sprintf(__("will show the day of the week, for example \"%s\".", "yesticket"), \esc_html(\ytp_render_date('2027-03-12 20:00:00', $weekday_format))); ?></p>
