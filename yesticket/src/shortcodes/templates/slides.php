<style>
  #ytp-slides {
    --ytp--color--primary: <?php echo \ytp_css_value($att['color-1']); ?>;
    --ytp--color--contrast: <?php echo \ytp_css_value($att['color-2']); ?>;
    font-size: <?php echo \ytp_css_value($att['text-scale']); ?>;
  }
</style>
<div id='ytp-slides'>
  <main role="main">
    <article id="webslides">
      <?php echo $this->render_template("slides_welcome", \compact("att")); ?>
      <?php
      foreach ($result as $event) :
        echo $this->render_template("slides_item", \compact("event", "att"));
      endforeach
      ?>
    </article>
  </main>
  <script>
    window.addEventListener('load', function() {
      window.ws = new WebSlides({
        autoslide: <?php echo (int) $att["ms-per-slide"]; ?>
      });
    }, false);
  </script>
</div>
<?php
