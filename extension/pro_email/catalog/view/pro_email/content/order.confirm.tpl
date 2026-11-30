<p><strong>[text_hello_customer]</strong></p>

[if_bank_transfer]
<p>[text_order_confirm_bank_transfer]</p>
[/if_bank_transfer]

[if_not_bank_transfer]
<p>[text_order_confirm]</p>
[/if_not_bank_transfer]

[if_customer]
  <p>[text_order_link]</p>
  <p>[button={order_url}][text_order_btn][/button]</p>
[/if_customer]

[if_download]
  <p>[text_download_link]</p>
  <p>[button={download_url}][text_download_btn][/button]</p>
[/if_download]

[if_bank_transfer]
<p style="margin:0;padding:0;">[text_order_confirm_bank_transfer_process]</p>
{invoice:instructions}
[/if_bank_transfer]

<p>{invoice}</p>

[if_not_bank_transfer]
<p>[text_order_confirm_next_update]</p>
[/if_not_bank_transfer]

<p>[text_order_confirm_help]</p>

<p>[text_goodbye]</p>
