<?php 
// Başlık 
if (file_exists(DIR_APPLICATION . 'model/tool/seo_package.php')) { 
  $_['heading_title'] = '<img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAYAAAAf8/9hAAAABmJLR0QA/wD/AP+gvaeTAAAACXBIWXMAAABIAAAASABGyWs+AAAACXZwQWcAAAAQAAAAEABcxq3DAAACL0lEQVQ4y42TT0iUQRjGn5lvvs/d1XbNXUuM0qB/eAgSdiMKLQoE61oQkV66VRB0qVO37t2D6NQp7NBFhCDqKChEEtVBSi1dlmz/+H3zzbzzdti1/aSiHRhmBt758cwzzyvQ4bj9cmKSlbsJYL62Eb54OvV2AQBEp4C7c6Mrjv1BIAPHAYjc8peP36ZUpwDrtLCuKoAKpFC8vBYOr1bKQ/JfFz49O3Vy8UnpyPaZmeFcc1oywlIsAIi/KuDFCw+h5T0YBr85v1RlnnlQW0sTcbumtSoAeHxuJJtW3q5rc+9WAYBlY79IQyDjM6w/0vWjMSK0hkEC0NqqD3dOj+cp9Tyq2d1fp8fm4fFMvGH2+gUGoAWERhx9hzEOJun5NsDH1qG+POW54HO05RWrVVGsrYTozSZqnYOxOwHcIihbNzCeABA3DXFAVI9AOmgXE8MYh5jFn08wmxrauvZ3GQ9sCKRNAuAQGwftEqpaMFXWtJARYpZDc6Kb0R/LQHiGYKO2Yc66pgdJAJoJUJuGFkfzqWmbkkObDVuqhq4UaHssG6LYVkAwsUOcAEi/CdgR5dnxfWqgJ5PqvYRhmeXLztIZEB0P1Fb2xjrLCrnfuUllAvws167vCNLE61ULoP5oqP/9ZDH9ua9H5onkwTD0+ikyV2PjzkKhAEB0pRkcy/830/0rOREMSPFqUOyJHR8mzUUiHuvOdlG90rjVcTcCwIGLaZE7qoKg18v15AKsL1XLvwC5YR7JBc2Y+AAAACV0RVh0ZGF0ZTpjcmVhdGUAMjAxMC0wMi0xMFQxMjowMTo1OS0wNjowMLWwWggAAAAldEVYdGRhdGU6bW9kaWZ5ADIwMDktMDEtMDRUMTQ6Mjc6MTYtMDY6MDCGoSOFAAAAAElFTkSuQmCC" style="vertical-align:top;padding-right:4px"/> <b style="color:#11b209">SEO Paketi</b> <b style="color:#555">Site Haritası</b>'; 
} else { 
  $_['heading_title'] = '<i class="fa fa-sitemap" style="color:#11b209"></i> <b>Gelişmiş</b> <b style="color:#11b209">Site Haritası Oluşturucu</b>'; 
} 

// Metin 
$_['text_feed'] = 'Ürün Beslemeleri'; 
$_['text_add_feed'] = 'Yeni site haritası'; 
$_['text_success'] = 'Başarılı: seçenekler kaydedildi'; 
$_['text_info'] = 'Bu site haritası yinelenen öğeler içermiyor ve seo paketi seçeneklerinde etkinleştirilmişse hreflang etiketini entegre ediyor.'; 
$_['text_minute'] = 'Dakika(lar)'; 
$_['text_hour'] = 'Saat(ler)'; 
$_['text_day'] = 'Gün(ler)'; 
$_['entry_data_feed'] = 'Tam site haritası:<span class="help">hreflang etiketini kullanarak tüm dilleri içeren besleme (birden fazla dil olması durumunda hreflang görüntülenecektir)</span>'; 
$_['entry_lang_feed'] = 'Dil tabanlı site haritası:<span class="help">Ayrı dil sürümünü tercih ediyorsanız bunları kullanın</span>'; 
$_['entry_grid_feed'] = 'Izgara ürün site haritası:<span class="help">Ürün küçük resimlerinin ızgarası (bu yalnızca danışma amaçlıdır, bu site haritasının bağlantısını Google\'a vermeyin)</span>'; 
$_['button_clear_cache'] = 'Önbelleği Temizle'; 
$_['button_generate_cache'] = 'Önbellek Oluştur'; 

// Sekmeler 
$_['text_tab_0'] = 'Site haritaları'; 
$_['tab_opt_1'] = 'Site haritası yapılandırması'; 
$_['tab_opt_2'] = 'Gelişmiş seçenekler'; 
$_['entry_feed_title'] = 'Ad:'; 
$_['entry_cache_delay'] = 'Önbellek Gecikmesi'; 
$_['entry_cache_delay_help'] = 'Yeniden oluşturuluncaya kadar oluşturulan dosyanın görüntülenmesi kaç kez olacak?'; 
$_['entry_language'] = 'Dil:<span class="help"></span>'; 
$_['entry_feed_url'] = 'Site Haritası URL\'si:<span class="help">Bu url\'yi Google veya Bing\'e verin</span>'; 

$_['text_tab_1'] = 'Özel bağlantılar'; 

// Yapılandırma 
$_['text_tab_2'] = 'Yapılandırma'; 

$_['text_link_type'] = 'Bağlantı türü'; 
$_['text_type_product'] = 'Ürün'; 
$_['text_type_category'] = 'Kategori'; 
$_['text_type_manufacturer'] = 'Marka'; 
$_['text_type_information'] = 'Bilgi'; 
$_['text_type_custom'] = 'Özel bağlantı'; 
$_['text_type_journal'] = 'Dergi blogu'; 

$_['entry_status'] = 'Durum'; 
$_['entry_lang_feeds'] = 'Dil Tabanlı Site Haritası<span class="help">Dil tabanlı site haritasını etkinleştir veya devre dışı bırak</span>'; 
$_['entry_priority'] = 'Öncelik'; 
$_['entry_freq'] = 'Frekansı değiştir';
$_['entry_in_stock'] = 'Yalnızca stoktaki ürünleri dahil et:<span class="help">Devre dışı bırakılırsa tüm ürünler dahil edilir, etkinleştirilirse yalnızca miktarı >= 1 olan ürünler dahil edilir</span>'; 
$_['entry_exclude_stock_statuses'] = 'Bu Stok durum kimliğine sahip ürünleri dahil etme:'; 
$_['entry_item_no'] = 'Xml başına ürün sayısı:<span class="help">Her xml dosyasında kaç URL görüntülemek istiyorsunuz, varsayılan 500\'dür'; 
$_['entry_friendly_url'] = 'Dost URL:<span class="help">Bu site haritasını varsayılan opencart site haritası yerine http://example.com/sitemap.xml\'de görüntüle</span>'; 
$_['entry_hreflang'] = 'Hreflang url\'leri:<span class="help">Diğer dil bağlantılarını hreflang etiketi olarak ekle veya ekleme</span>'; 
$_['entry_display_img'] = 'Resim küçük resmini beslemede göster:<span class="help">Bu yalnızca görüntüleme amaçlıdır, resim arama motorları için yine de eklenir.<br/>Uyarı: Bunu etkinleştirirseniz, resimler Google tarafından dizine eklenebilir ve site haritasına yönlendirilebilir, bu ayarı yalnızca test amacıyla etkinleştirmeniz önerilir.</span>'; 
$_['entry_include_img'] = 'Ana resmi beslemeye ekle:<span class="help">Ana ürün resmini beslemenize ekle? Google resim aramasıyla bulunmak istiyorsanız bu daha iyidir</span>'; 
$_['entry_additional_img'] = 'Ek resimleri ekle:<span class="help">Ek ürün resimlerini beslemenize ekle? Bu, Google görsel araması yoluyla bulunmak istiyorsanız daha iyidir</span>'; 
$_['entry_fullsize_img'] = 'Tam boyutlu resimler:<span class="help">Etkinleştirilmişse tam boyutlu resme veya devre dışı bırakılmışsa yeniden boyutlandırılmış resme (ürün sayfasındaki gibi) bağlantı verin</span>'; 
$_['entry_no_count'] = 'Sayacı devre dışı bırak:<span class="help">Büyük bir mağazanız varsa site haritasını gösterme gecikmesini artırarak hız kazanmak için dizin sayfasında ürün sayımını devre dışı bırakın</span>'; 
$_['custom_links_include'] = 'Özel Bağlantıları Dahil Et:<span class="help">Site haritasına kendi bağlantılarınızı ayarlayın.<br/><br/>Şu şekilde biçimlendirilmelidir: <b>type@url</b><br/><br/>Örneğin statik URL ile: <b>MyBlog@http://website/my-blog</b><br/><br/>Ya da dinamik URL\'ler kullanarak (otomatik olarak yeniden yazılacaklardır), sadece index.php?route= sonrasındaki her şeyi şu şekilde yazın:<br/><b>MyBlog@blog/blog_id=123</b></span>'; 
$_['custom_links_exclude'] = 'Bağlantıları Hariç Tut:<span class="help">Site haritasına dahil etmek istemediğiniz bağlantıları ayarlayın, web sitenizin herhangi bir bağlantısı olabilir.<br/><br/>Örneğin:<br/><b>http://website/some_product</b></span>'; 

$_['text_freq_always'] = 
'Her zaman'; $_['text_freq_hourly'] = 'Saatlik'; 
$_['text_freq_daily'] = 'Günlük'; 
$_['text_freq_weekly'] = 'Haftalık'; 
$_['text_freq_monthly'] = 'Aylık'; 
$_['text_freq_yearly'] = 'Yıllık'; 
$_['text_freq_never'] = 'Asla'; 

$_['text_tab_about'] = 'Hakkında'; 

// Giriş 

// Hata
$_['error_permission'] = 'Uyarı: SEO Paketi Site Haritası beslemesini değiştirme yetkiniz yok!'; 