<?php
/**
 * Plugin Name: Gazzzo – Image Optimizer for CF7
 * Description: Optimize selected image attachments locally before submission.
 * Version: 1.0.4
 * Author: Plus-Link
 * Author URI: https://plus-link.net/
 * License: GPL-2.0-or-later
 * Text Domain: gazzzo
 * Requires Plugins: contact-form-7
 * Requires at least: 6.5
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
define('PLIO_VERSION', '1.0.4');
function plio_defaults(){return ['enabled'=>1,'total'=>6,'individual'=>2,'count'=>5,'original'=>50,'pixels'=>50,'quality'=>90,'minimum'=>75,'edge'=>4096,'floor'=>2048,'timeout'=>60];}
function plio_clean($v){$d=plio_defaults(); if(!is_array($v))return $d; if(!empty($v['restore']))return $d; $ranges=['total'=>[1,20],'individual'=>[1,10],'count'=>[1,10],'original'=>[1,100],'pixels'=>[1,50],'quality'=>[75,100],'minimum'=>[60,100],'edge'=>[1024,8192],'floor'=>[512,8192],'timeout'=>[10,180]]; foreach($ranges as $k=>$r){$d[$k]=max($r[0],min($r[1],(int)($v[$k]??$d[$k])));} $d['minimum']=min($d['minimum'],$d['quality']);$d['floor']=min($d['floor'],$d['edge']);$d['enabled']=empty($v['enabled'])?0:1;return $d;}
function plio_options(){return plio_clean(wp_parse_args((array)get_option('plio_options',[]),plio_defaults()));}
add_action('admin_init',function(){register_setting('plio','plio_options',['sanitize_callback'=>'plio_clean']);});
require_once __DIR__.'/admin.php';
function plio_admin(){if(!current_user_can('manage_options'))return;$o=plio_options();$ja=strpos(get_user_locale(),'ja')===0;$labels=$ja?['total'=>'画像合計上限 (MB)','individual'=>'個別上限 (MB)','count'=>'画像枚数','original'=>'圧縮前容量 (MB)','pixels'=>'最大画素数 (百万画素)','quality'=>'初期JPEG品質 (%)','minimum'=>'最低JPEG品質 (%)','edge'=>'最大長辺 (px)','floor'=>'縮小時の長辺下限 (px)','timeout'=>'処理時間 (秒)']:['total'=>'Total (MB)','individual'=>'Individual (MB)','count'=>'Image count','original'=>'Original (MB)','pixels'=>'Megapixels','quality'=>'Initial JPEG quality (%)','minimum'=>'Minimum JPEG quality (%)','edge'=>'Maximum edge (px)','floor'=>'Minimum edge (px)','timeout'=>'Timeout (seconds)']; ; $t=function($j,$e)use($ja){return $ja?$j:$e;}; // Read-only navigation: this parameter selects a view and never changes stored data.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab navigation; no state change.
$tab=isset($_GET['tab'])&&is_string($_GET['tab'])?sanitize_key(wp_unslash($_GET['tab'])):'home'; if(!in_array($tab,['home','advanced','about'],true))$tab='home'; ?>
<div class="wrap"><h1>Gazzzo <small style="font-size:0.65em;color:#646970">Ver.<?php echo esc_html(PLIO_VERSION); ?></small></h1><p>Image Optimizer for CF7 — by Plus-Link</p>
<nav class="nav-tab-wrapper" aria-label="Gazzzo"><?php foreach(['home'=>$t('ホーム','Home'),'advanced'=>$t('高度な設定','Advanced settings'),'about'=>$t('ちょっと読んで（取説）','Quick guide')] as $key=>$label){ ?><a class="nav-tab <?php echo $tab===$key?'nav-tab-active':''; ?>" href="<?php echo esc_url(add_query_arg('tab',$key,gazzzo_url())); ?>" <?php if($tab===$key)echo 'aria-current="page"'; ?>><?php echo esc_html($label); ?></a><?php } ?></nav>
<?php settings_errors(); if($tab==='home'||$tab==='about'){ ?>
<?php gazzzo_intro($tab,$o); ?>
<?php }else{ ?><p style="color:#b32d2e;font-weight:600"><?php echo esc_html($t('通常は設定を変更する必要はありません。変更により最適化や送信ができなくなる場合があります。変更は自己責任で行ってください。','Normally no changes are needed. Changes may prevent optimization or delivery. Change at your own risk.')); ?></p>
<form method="post" action="options.php"><?php settings_fields('plio'); ?><p><label><input type="checkbox" name="plio_options[enabled]" value="1" <?php checked($o['enabled'],1); ?>> <?php echo esc_html($t('画像最適化を有効にする','Enable optimization')); ?></label></p><?php foreach($labels as $k=>$label){ if($k==='minimum')$label=$t('通常圧縮のJPEG品質目安 (%)','Preferred minimum JPEG quality (%)'); if($k==='floor')$label=$t('通常圧縮の長辺目安 (px)','Preferred minimum edge (px)'); ?><p><label><?php echo esc_html($label); ?> <input type="number" name="plio_options[<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($o[$k]); ?>" min="1" step="1" required></label></p><?php } ?><p><?php echo esc_html($t('容量上限に収まらない場合は、画質・解像度の目安を下回ることがあります。','Quality and resolution may fall below preferred values to meet the size limit.')); ?></p><?php submit_button($t('変更を保存','Save changes')); ?></form>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><?php wp_nonce_field('plio_restore'); ?><input type="hidden" name="action" value="plio_restore"><label><input type="checkbox" name="confirm_restore" value="1" required> <?php echo esc_html($t('すべての設定値を初期値に戻すことを確認しました。','I confirm resetting all settings to defaults.')); ?></label><?php submit_button($t('初期設定に戻す','Restore defaults'),'secondary'); ?></form><h2>PHP</h2><?php foreach(['upload_max_filesize','post_max_size','max_file_uploads','memory_limit','max_execution_time'] as $k){?><p><?php echo esc_html($k.': '.ini_get($k)); ?></p><?php } } ?></div><?php }
add_action('admin_post_plio_restore',function(){if(!current_user_can('manage_options'))wp_die('Forbidden', '', ['response'=>403]);check_admin_referer('plio_restore');if(!empty($_POST['confirm_restore']))update_option('plio_options',plio_defaults());wp_safe_redirect(add_query_arg('tab','advanced',gazzzo_url()));exit;});

add_action('wp_enqueue_scripts',function(){if(!defined('WPCF7_VERSION')||!plio_options()['enabled'])return;$o=plio_options();$m=1000000;$post=wp_convert_hr_to_bytes(ini_get('post_max_size'));$upload=wp_convert_hr_to_bytes(ini_get('upload_max_filesize'));$o['total']*= $m;$o['individual']*= $m;$o['original']*= $m;$o['pixels']*=1000000;$o['post']=$post>0?$post:PHP_INT_MAX;$o['upload']=$upload>0?$upload:PHP_INT_MAX;$o['files']=(int)ini_get('max_file_uploads');$o['ja']=strpos(get_locale(),'ja')===0;wp_enqueue_style('plio',plugins_url('optimizer.css',__FILE__),[], PLIO_VERSION);wp_enqueue_script('plio',plugins_url('optimizer.js',__FILE__),[], PLIO_VERSION,true);wp_localize_script('plio','plioConfig',$o);});
// Expose CF7's actual file limit on rendered inputs without changing validation.
add_filter('wpcf7_form_elements',function($html){if(!plio_options()['enabled']||!class_exists('WP_HTML_Tag_Processor')||!class_exists('WPCF7_ContactForm'))return $html;$form=WPCF7_ContactForm::get_current();if(!$form)return $html;$limits=[];foreach($form->scan_form_tags() as $tag){if(in_array($tag->basetype,['file'],true)){ $limit=1048576; foreach((array)$tag->options as $option){if(preg_match('/^limit:(\d+)([kmg]b?)?$/i',$option,$m)){ $unit=strtolower($m[2]??''); $factor=['k'=>1024,'kb'=>1024,'m'=>1048576,'mb'=>1048576,'g'=>1073741824,'gb'=>1073741824][$unit]??1; $limit=(int)$m[1]*$factor; break; }} $limits[$tag->name]=$limit; }} $p=new WP_HTML_Tag_Processor($html);while($p->next_tag('INPUT')){if($p->get_attribute('type')==='file'&&isset($limits[$p->get_attribute('name')]))$p->set_attribute('data-plio-limit',(string)$limits[$p->get_attribute('name')]);}return $p->get_updated_html();});

function gazzzo_validate_upload($result,$tag,$data=[]){
 if(!plio_options()['enabled'])return $result;
 foreach($data['uploaded_files']??[] as $path){
  $head=file_get_contents($path,false,null,0,256);
  if(preg_match('/\.hei[cf]$/i',$path)||($head!==false&&substr($head,4,4)==='ftyp'&&preg_match('/hei[csxm]|mif1|msf1/',substr($head,8)))){
   $result->invalidate($tag,strpos(get_locale(),'ja')===0?'JPEGに変換してから添付してください。':'Please attach a converted JPEG.');
  }
 }
 return $result;
}
add_filter('wpcf7_validate_file','gazzzo_validate_upload',20,3);
add_filter('wpcf7_validate_file*','gazzzo_validate_upload',20,3);
