<?php
// Cabeçalho
if (file_exists(DIR_APPLICATION . 'model/tool/seo_package.php')) {
  $_['heading_title']	= '<img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAYAAAAf8/9hAAAABmJLR0QA/wD/AP+gvaeTAAAACXBIWXMAAABIAAAASABGyWs+AAAACXZwQWcAAAAQAAAAEABcxq3DAAACL0lEQVQ4y42TT0iUQRjGn5lvvs/d1XbNXUuM0qB/eAgSdiMKLQoE61oQkV66VRB0qVO37t2D6NQp7NBFhCDqKChEEtVBSi1dlmz/+H3zzbzzdti1/aSiHRhmBt758cwzzyvQ4bj9cmKSlbsJYL62Eb54OvV2AQBEp4C7c6Mrjv1BIAPHAYjc8peP36ZUpwDrtLCuKoAKpFC8vBYOr1bKQ/JfFz49O3Vy8UnpyPaZmeFcc1oywlIsAIi/KuDFCw+h5T0YBr85v1RlnnlQW0sTcbumtSoAeHxuJJtW3q5rc+9WAYBlY79IQyDjM6w/0vWjMSK0hkEC0NqqD3dOj+cp9Tyq2d1fp8fm4fFMvGH2+gUGoAWERhx9hzEOJun5NsDH1qG+POW54HO05RWrVVGsrYTozSZqnYOxOwHcIihbNzCeABA3DXFAVI9AOmgXE8MYh5jFn08wmxrauvZ3GQ9sCKRNAuAQGwftEqpaMFXWtJARYpZDc6Kb0R/LQHiGYKO2Yc66pgdJAJoJUJuGFkfzqWmbkkObDVuqhq4UaHssG6LYVkAwsUOcAEi/CdgR5dnxfWqgJ5PqvYRhmeXLztIZEB0P1Fb2xjrLCrnfuUllAvws167vCNLE61ULoP5oqP/9ZDH9ua9H5onkwTD0+ikyV2PjzkKhAEB0pRkcy/830/0rOREMSPFqUOyJHR8mzUUiHuvOdlG90rjVcTcCwIGLaZE7qoKg18v15AKsL1XLvwC5YR7JBc2Y+AAAACV0RVh0ZGF0ZTpjcmVhdGUAMjAxMC0wMi0xMFQxMjowMTo1OS0wNjowMLWwWggAAAAldEVYdGRhdGU6bW9kaWZ5ADIwMDktMDEtMDRUMTQ6Mjc6MTYtMDY6MDCGoSOFAAAAAElFTkSuQmCC" style="vertical-align:top;padding-right:4px"/> <b style="color:#11b209">Pacote SEO</b> <b style="color:#555">Sitemap</b>';
} else {
  $_['heading_title'] = '<i class="fa fa-sitemap" style="color:#11b209"></i> <b>Avançado</b> <b style="color:#11b209">Sitemap Generator</b>';
}

// Texto
$_['text_feed'] = 'Feeds de Produtos';
$_['text_add_feed'] = 'Novo feed';
$_['text_success'] = 'Sucesso: as opções foram salvas';
$_['text_info'] = 'Este sitemap não contém duplicatas e integra a tag hreflang se habilitado nas opções do pacote seo';
$_['text_minute'] = 'Minuto (s)';
$_['text_hour'] = 'Hora (s)';
$_['text_day'] = 'Dia (s)';
$_['entry_data_feed'] = 'Feed completo: <span class="help"> Feed contendo todos os idiomas usando tag hreflang (o hreflang será exibido em caso de mais de um idioma) </span>';
$_['entry_lang_feed'] = 'Alimentações baseadas em Lang: <span class="help"> Use estas se você preferir uma versão separada do idioma </span>';
$_['entry_grid_feed'] = 'Grid feeds de produtos: <span class="help"> Uma grade de miniaturas de produtos </span>';

// Aba
$_['text_tab_0'] = 'Sitemaps';
$_['tab_opt_1'] = 'Configuração do feed';
$_['tab_opt_2'] = 'Opções avançadas';
$_['entry_feed_title'] = 'Nome:';
$_['entry_cache_delay'] = 'Atraso de cache';
$_['entry_cache_delay_help'] = 'Quanto tempo para exibir o arquivo gerado até a nova geração?';
$_['entry_language'] = 'Idioma: <span class="help"> </span>';
$_['entry_feed_url'] = 'URL do Sitemap: <span class="help"> Forneça este URL ao google ou bing </span>';

$_['text_tab_1'] = 'Links personalizados';

// Configuração
$_['text_tab_2'] = 'Configuração';

$_['text_link_type'] = 'Tipo de link';
$_['text_type_product'] = 'Produto';
$_['text_type_category'] = 'Categoria';
$_['text_type_manufacturer'] = 'Marca';
$_['text_type_information'] = 'Informação';
$_['text_type_custom'] = 'Link personalizado';
$_['text_type_journal'] = 'Blog do jornal';

$_['entry_status'] = 'Status';
$_['entry_priority'] = 'Prioridade';
$_['entry_freq'] = 'Alterar frenquência';
$_['entry_in_stock'] = 'Incluir apenas produtos em estoque: <span class="help"> Se desativado, todos os produtos serão incluídos, se ativado somente o produto com quantidade> = 1 </span>';
$_['entry_item_no'] = 'Número de itens por xml: <span class="help"> Quantos URLs você deseja exibir em cada arquivo xml, o padrão é 500';
$_['entry_friendly_url'] = 'URL amigável: <span class="help"> Exiba este sitemap em http://example.com/sitemap.xml em vez do sitemap padrão operacional </span>';
$_['entry_display_img'] = 'Exibir miniatura de imagem no feed: <span class="help"> Esta é apenas para visualização, a imagem ainda está incluída nos mecanismos de pesquisa </span>';
$_['entry_include_img'] = 'Incluir imagem principal no feed: <span class="help"> Incluir a imagem principal do produto no seu feed? Isso é melhor se você quiser ser encontrado através da pesquisa de imagens do google </span> ';
$_['entry_additional_img'] = 'Incluir imagens adicionais: <span class="help"> Incluir imagens adicionais do produto em seu feed? Isso é melhor se você quiser ser encontrado através da pesquisa de imagens do google </span> ';
$_['entry_fullsize_img'] = 'Imagens de tamanho inteiro: <span class="help"> Vincule à imagem de tamanho completo se ativada, ou a imagem redimensionada se desativada (como a da página do produto) </span>';

$_['text_freq_always'] = 'Sempre';
$_['text_freq_hourly'] = 'De hora em hora';
$_['text_freq_daily'] = 'Diariamente';
$_['text_freq_weekly'] = 'Semanalmente';
$_['text_freq_monthly'] = 'Mensalmente';
$_['text_freq_yearly'] = 'Anualmente';
$_['text_freq_never'] = 'Nunca';

$_['text_tab_about'] = 'Sobre';

// Entrada

// Erro
$_['error_permission'] = 'Aviso: Você não tem permissão para modificar o feed Sitemap do pacote SEO!';