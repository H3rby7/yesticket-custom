<h2><?php _e("Shortcodes for your testimonials.", "yesticket"); ?></h2>
<p><?php _e("quickstart", "yesticket"); ?>: <span class="ytp-code">[yesticket_testimonials count="30"]</span></p>
<h3><?php _e("Options for testimonial shortcodes", "yesticket"); ?></h3>
<h4><?php _e("Details", "yesticket"); ?></h4>
<p><?php _e("Using <b>details</b> you can display the corresponding event to a testimonial.", "yesticket"); ?></p>
<p class="ml-3"><span class="ytp-code">details="yes"</span>
  <?php
  /* translators: The sentence actually starts with a non-translatable codeblock 'details="yes"'*/
  _e("will add the event name to each testimonial, if present.", "yesticket"); ?></p>
<h4><?php _e("Design", "yesticket"); ?></h4>
<p><?php _e("Using <b>design</b> you can choose between different preset layouts.", "yesticket"); ?></p>
<p class="ml-3">
  <span class="ytp-code">design="basic"</span>
  <?php
  /* translators: Explanation of using the shortcode option 'design="basic"' for testimonials*/
  _e("the testimonials are aligned left", "yesticket"); ?><br>
  <span class="ytp-code">design="jump"</span>
  <?php
  /* translators: Explanation of using the shortcode option 'design="jump"' for testimonials*/
  _e("the testimonials are aligned left/right in turns.", "yesticket"); ?>
</p>
<?php
$this->render_template('shortcode_options_type', array("type" => "testimonials"));
$this->render_template('shortcode_options_count');
?>
<h4><?php _e("Filter", "yesticket"); ?></h4>
<p><?php _e("Using <b>grep</b> you can filter your testimonials by the title of their event.", "yesticket"); ?></p>
<p class="ml-3"><span class="ytp-code">grep="Hamlet"</span>
  <?php
  /* translators: The sentence actually starts with a non-translatable codeblock 'grep="Hamlet"'*/
  _e("will only display testimonials for events, who have \"Hamlet\" in their title.", "yesticket"); ?></p>
<h4><?php _e("Period", "yesticket"); ?></h4>
<p><?php _e("Using <b>days</b> you can limit your testimonials to recent ones.", "yesticket"); ?></p>
<p class="ml-3"><span class="ytp-code">days="90"</span>
  <?php
  /* translators: The sentence actually starts with a non-translatable codeblock 'days="90"'*/
  _e("will only display testimonials of the last 90 days.", "yesticket"); ?></p>
<p><?php _e("You can combine these options, for example to show only recent testimonials for your current show:", "yesticket"); ?></p>
<p class="ml-3"><span class="ytp-code">[yesticket_testimonials type="performance" grep="Hamlet" days="90"]</span></p>
