<?php if ($order_comment) { ?>
<div class="bank-instructions" style="margin:0px 0 16px 0;padding:0;font-size:14px;line-height:23px;font-family:Helvetica,Arial,sans-serif;font-weight:normal;color:#444444;">
  <?php echo $order_comment; ?>
</div>
<?php } ?>
<?php if ($comment) { ?>
<div class="bank-instructions" style="margin:4px 0 16px 0;padding:0;font-size:14px;line-height:23px;font-family:Helvetica,Arial,sans-serif;font-weight:normal;color:#444444;">
  <p style="margin:0 0 12px 0;padding:0;font-size:14px;line-height:23px;font-family:Helvetica,Arial,sans-serif;color:#444444;"><strong><?php echo $language->get('text_customer_comment'); ?></strong></p>
  <?php echo $comment; ?>
</div>
<?php } ?>
