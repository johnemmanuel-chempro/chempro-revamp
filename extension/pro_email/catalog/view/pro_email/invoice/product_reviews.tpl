<?php
  // Match store CTA blue from the review-request design
  $btn_bg = !empty($color['btn']) ? $color['btn'] : '#2B47AC';
  $btn_text = !empty($color['btn_text']) ? $color['btn_text'] : '#ffffff';
  $border = !empty($color['tborder']) ? $color['tborder'] : '#e6e6e6';
  $write_review = $language->get('text_write_a_review');
  if ($write_review === 'text_write_a_review') {
    $write_review = 'WRITE A REVIEW >';
  }
?>
<style>
.product-reviews {
  border-collapse: collapse;
  width: 100%;
  margin: 4px 0 16px 0;
}
.product-reviews td {
  font-family: Helvetica, Arial, sans-serif;
  font-size: 15px;
  line-height: 22px;
  color: #111111;
  padding: 18px 0;
  border-bottom: 1px solid <?php echo $border; ?>;
  vertical-align: middle;
}
.product-reviews tr:last-child td {
  border-bottom: none;
}
.product-reviews .pr-image {
  width: 90px;
  padding-right: 18px;
}
.product-reviews .pr-image img {
  display: block;
  max-width: 80px;
  height: auto;
  border: 0;
}
.product-reviews .pr-name {
  display: block;
  margin: 0 0 10px 0;
  font-size: 15px;
  line-height: 21px;
  font-weight: bold;
  color: #111111 !important;
  text-decoration: none;
}
.product-reviews .pr-btn {
  display: inline-block;
  padding: 10px 18px;
  background-color: <?php echo $btn_bg; ?>;
  color: <?php echo $btn_text; ?> !important;
  font-size: 12px;
  font-weight: bold;
  line-height: 14px;
  text-decoration: none;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  -webkit-border-radius: 20px;
  -moz-border-radius: 20px;
  border-radius: 20px;
}
</style>
<?php if (!empty($products)) { ?>
<table class="product-reviews" width="100%" cellpadding="0" cellspacing="0" role="presentation">
  <?php foreach ($products as $product) {
    $review_url = $product['href'] . (strpos($product['href'], '#') === false ? '#review' : '');
  ?>
  <tr>
    <td class="pr-image" width="90" valign="middle">
      <a href="<?php echo htmlspecialchars($review_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank">
        <img src="<?php echo htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="" width="80" style="display:block;border:0;max-width:80px;height:auto;" />
      </a>
    </td>
    <td valign="middle">
      <a class="pr-name" href="<?php echo htmlspecialchars($review_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" style="display:block;margin:0 0 10px 0;font-family:Helvetica,Arial,sans-serif;font-size:15px;line-height:21px;font-weight:bold;color:#111111;text-decoration:none;"><?php echo $product['name']; ?></a>
      <!--[if mso]>
      <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="<?php echo htmlspecialchars($review_url, ENT_QUOTES, 'UTF-8'); ?>" style="height:34px;v-text-anchor:middle;width:160px;" arcsize="50%" stroke="f" fillcolor="<?php echo $btn_bg; ?>">
        <w:anchorlock/>
        <center style="color:<?php echo $btn_text; ?>;font-family:sans-serif;font-size:12px;font-weight:bold;"><?php echo htmlspecialchars($write_review, ENT_QUOTES, 'UTF-8'); ?></center>
      </v:roundrect>
      <![endif]-->
      <!--[if !mso]><!-- -->
      <a class="pr-btn" href="<?php echo htmlspecialchars($review_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" style="display:inline-block;padding:10px 18px;background-color:<?php echo $btn_bg; ?>;color:<?php echo $btn_text; ?>;font-family:Helvetica,Arial,sans-serif;font-size:12px;font-weight:bold;line-height:14px;text-decoration:none;text-transform:uppercase;letter-spacing:0.4px;border-radius:20px;"><?php echo $write_review; ?></a>
      <!--<![endif]-->
    </td>
  </tr>
  <?php } ?>
</table>
<?php } ?>
