<?php
defined('ABSPATH') || exit;
function gazzzo_text($ja,$en){return strpos(get_user_locale(),'ja')===0?$ja:$en;}
function gazzzo_location(){return get_user_meta(get_current_user_id(),'_gazzzo_menu_location',true);}
function gazzzo_url(){return admin_url(gazzzo_location()==='box'?'admin.php?page=gazzzo':'options-general.php?page=plio');}
add_action('admin_post_gazzzo_location',function(){
 check_admin_referer('gazzzo_location');
 if(!current_user_can('manage_options'))wp_die('Forbidden');
 $v=isset($_POST['location'])&&is_string($_POST['location'])?sanitize_key(wp_unslash($_POST['location'])):'';
 if(!in_array($v,['box','original'],true))wp_die('Invalid location');
 update_user_meta(get_current_user_id(),'_gazzzo_menu_location',$v);
 wp_safe_redirect(gazzzo_url());exit;
});
function gazzzo_choice(){
 $v=gazzzo_location();
 echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="gazzzo_location">';
 wp_nonce_field('gazzzo_location');
 if(!$v)echo '<h2>'.esc_html(gazzzo_text('Plus-LinkのメニューをHakoooにまとめますか？','Group Plus-Link menus in Hakooo?')).'</h2>';
 if($v!=='box')echo '<button class="button" name="location" value="box">'.esc_html(gazzzo_text('Hakoooにまとめる','Join Hakooo')).'</button> ';
 if($v!=='original')echo '<button class="button" name="location" value="original">'.esc_html(gazzzo_text($v?'設定メニューに戻す':'今のままにする',$v?'Return to Settings':'Keep current location')).'</button>';
 echo '</form>';
}
add_action('admin_menu',function(){
 if(gazzzo_location()!=='box'||!current_user_can('manage_options')){
 add_options_page('Gazzzo','Gazzzo','manage_options','plio','plio_admin');return;
 }
 add_menu_page('Hakooo','Hakooo','manage_options','hakooo','gazzzo_box','dashicons-archive',9999);
 add_submenu_page('hakooo','Gazzzo','Gazzzo','manage_options','gazzzo','plio_admin');
},19);
add_action('admin_menu',function(){
 global $submenu;
 if(gazzzo_location()==='box'&&!empty($submenu['hakooo'])){
 $rank=['kantaro'=>0,'gazzzo'=>1,'hakooo'=>99];
 usort($submenu['hakooo'],static function($a,$b)use($rank){return ($rank[$a[2]]??2)<=>($rank[$b[2]]??2);});
 }
},PHP_INT_MAX);
function gazzzo_box(){
 global $submenu;
 echo '<div class="wrap"><h1 class="screen-reader-text">Hakooo</h1><hr class="wp-header-end"><div style="background:white;padding:24px;max-width:760px;border:1px solid #ccd0d4"><h2 style="color:#355c40;font-size:23px"><span class="dashicons dashicons-archive"></span> '.esc_html(gazzzo_text('Hakooo（ハコォォォ）','Hakooo')).' <small>by Plus-Link</small></h2><p style="font-size:20px;font-weight:bold">'.wp_kses_post(gazzzo_text('便利な道具を、ひとつの<strong style="font-size:2em;color:#355c40">箱</strong>に。','Useful tools, in one <strong>box</strong>.')).'</p><h3>'.esc_html(gazzzo_text('参加中のプラグイン','Grouped plugins')).'</h3>';
 foreach($submenu['hakooo'] as $row){
 if(!in_array($row[2],['kantaro','gazzzo'],true)||!current_user_can($row[1]))continue;
 echo '<hr><p><a class="button" href="'.esc_url(admin_url('admin.php?page='.$row[2])).'">'.esc_html($row[0]).'</a></p>';
 if($row[2]==='gazzzo')gazzzo_choice();
 elseif(function_exists('kantaro_location_form'))kantaro_location_form();
 }
 echo '</div></div>';
}
function gazzzo_intro($tab,$o){
 $t='gazzzo_text';
 $about=$t('Gazzzoを導入すると、特別な設定をしなくても写真を自動で圧縮して送信できるようになります。','Gazzzo automatically compresses photos when needed, with no special setup.');
 $use=$t('通常のご利用では、特に設定は必要ありません。そのままContact Form 7でフォームを作成していただければ、画像の圧縮送信が適用されます。','Create a Contact Form 7 form with a file field. Normally no further setup is needed.');
 $heic=$t('対応環境では、HEIC・HEIF画像はパソコンや各種ソフトでの利用しやすさを優先し、JPEGへ変換して圧縮します。','In supported browsers, HEIC and HEIF photos are converted to compressed JPEG for compatibility.');
 $advanced=$t('設定画面には高度な設定も用意していますので、必要に応じてご利用ください。','Advanced settings are available if needed.');
 if($tab==='home'){
 echo '<h2>'.esc_html($t('入れるだけ。写真は自動で軽くなる。','Install once. Photos get smaller automatically.')).'</h2>';
 foreach([$about,$use,$heic,$advanced] as $p)echo '<p>'.esc_html($p).'</p>';
 if(!$o['enabled'])echo '<p>'.esc_html($t('現在は無効です。','Currently disabled.')).'</p>';
 echo '<p><a class="button button-primary" href="'.esc_url(gazzzo_url().'&tab=advanced').'">'.esc_html($t('設定','Settings')).'</a> <a class="button" href="'.esc_url(gazzzo_url().'&tab=about').'">'.esc_html($t('ちょっと読んで（取説）','Quick guide')).'</a></p>';
 gazzzo_choice();return;
 }
 $rows=[
 [$t('Gazzzoについて','About Gazzzo'),$about],
 [$t('インストール後の使い方','Getting started'),$use.$t('画像の確認が完了してから送信してください。',' Wait until processing finishes before submitting.')],
 [$t('対応画像形式','Image formats'),$t('JPEG・PNGは容量に応じて圧縮します。GIF・WebPは上限内のみそのまま送信できます。','JPEG and PNG are compressed as needed. GIF and WebP must fit the limit.')],
 [$t('HEIC・HEIFのJPEG変換','HEIC and HEIF'),$heic.$t('HEVCの主画像が対象です。変換できない場合はJPEGを選び直してください。',' Only the primary HEVC photo is used. Choose JPEG if conversion fails.')],
 [$t('高度な設定','Advanced settings'),$t('品質・長辺・容量・枚数・処理時間を変更できます。容量を優先して画質や解像度が目安を下回る場合があります。','Adjust quality, size, file count and timeout. Quality and dimensions may fall below preferred values.')],
 [$t('Contact Form 7の添付ファイル設定','Contact Form 7 attachments'),$t('例 [file photo limit:5mb filetypes:jpg|jpeg|png|heic|heif] をフォームに、[photo] をメールの「ファイル添付」に指定します。','Use [file photo limit:5mb filetypes:jpg|jpeg|png|heic|heif] and add [photo] to Mail → File attachments.')],
 [$t('サーバーやメールの容量制限','Server and mail limits'),$t('PHPやフォームの上限も適用されます。メールでは符号化で容量が増えるため、合計上限に余裕を持たせてください。','PHP and form limits apply. Leave room for email encoding overhead.')],
 [$t('Kantaroooとの連携','Using Kantarooo'),$t('写真添付欄で変換後のjpgも許可してください。PDFやWord、Excelは圧縮しません。','Allow jpg output in photo fields. PDF, Word and Excel files are not compressed.')],
 [$t('感謝を込めて','Acknowledgments'),$t('すんばらしいプラグイン「Contact Form 7」を開発し、提供し続けてくださっている三好隆之さんと、すべての貢献者の皆様に心より感謝いたします。','Our heartfelt thanks to Takayuki Miyoshi and all contributors for creating and maintaining the wonderful Contact Form 7.')]
 ];
 foreach($rows as $r)echo '<h3 style="background:#edf4ed;border-left:4px solid #548b61;padding:10px 12px;color:#355c40">'.esc_html($r[0]).'</h3><p>'.esc_html($r[1]).'</p>';
}
