<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){
 $hook=add_menu_page(__('Convertion Visual','convertion-visual'),__('Convertion Visual','convertion-visual'),'manage_options','cvx',function(){
 echo '<div id="cvx" class="wrap"></div>';
 },'dashicons-layout');
 add_action("load-$hook",function(){
 wp_enqueue_media();
 wp_enqueue_style('cvx-admin',plugins_url('admin.css',__FILE__),[],CVX_VERSION);
 wp_enqueue_script('cvx-admin',plugins_url('editor.js',__FILE__),['wp-i18n'],CVX_VERSION,true);
 wp_set_script_translations('cvx-admin','convertion-visual');
 // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only catalog navigation; write actions use nonce and capabilities below.
 $id=isset($_GET['item'])&&is_string($_GET['item'])?absint(wp_unslash($_GET['item'])):0;
 if($id&&(!current_user_can('edit_post',$id)||!in_array(get_post_type($id),CVX_TYPES,true)))cvx_fail();
 $items=[];
 foreach(get_posts(['post_type'=>CVX_TYPES,'post_status'=>['publish','draft','pending','private','future'],'numberposts'=>-1,'orderby'=>'modified']) as $p){
 if(!current_user_can('edit_post',$p->ID))continue;
 $items[]=['id'=>$p->ID,'name'=>$p->post_title,'type'=>$p->post_type,'status'=>$p->post_status,'link'=>$p->post_type==='cvx_model'?add_query_arg(['cvx_preview'=>$p->ID,'_cvxn'=>wp_create_nonce('cvx_preview_'.$p->ID)],home_url('/')):get_preview_post_link($p),'native'=>get_edit_post_link($p->ID,'raw')];
 }
 $menus=[0=>__('Sem menu','convertion-visual')];
 foreach(wp_get_nav_menus() as $m)$menus[$m->term_id]=$m->name;
 $rev=[];
 if($id)foreach(wp_get_post_revisions($id,['posts_per_page'=>15]) as $p)if(!wp_is_post_autosave($p))$rev[$p->ID]=$p->post_date;
 $settings=['blogname'=>get_option('blogname'),'blogdescription'=>get_option('blogdescription'),'custom_logo'=>get_theme_mod('custom_logo',0),'site_icon'=>get_option('site_icon',0),'front'=>get_option('show_on_front')==='page'?get_option('page_on_front'):0,'blog'=>get_option('page_for_posts'),'locations'=>get_nav_menu_locations()];
 foreach(['all','page','post'] as $k)$settings[$k]=get_option('cvx_'.$k,[]);
 // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only batch preview, restricted to the author below.
 $batch=isset($_GET['batch'])&&is_string($_GET['batch'])?sanitize_key(wp_unslash($_GET['batch'])):'';
 if($batch){
  $log=get_option('cvx_batch_'.$batch);
  if(!$log||$log['by']!==get_current_user_id()||$log['state']!=='applied'||!$log['settings'])cvx_fail();
  foreach(['front','blog'] as $key)if($log['settings'][$key]&&get_post_status($log['settings'][$key])!=='publish')wp_die(esc_html__('Publique as páginas de leitura antes de revisar o lote.','convertion-visual'));
  $settings=$log['settings'];
 }
 wp_localize_script('cvx-admin','CVX',['api'=>rest_url('conversion-visual/v1/projects/'),'nonce'=>wp_create_nonce('wp_rest'),'token'=>wp_create_nonce('cvx'),'id'=>$id,'version'=>CVX_VERSION,'types'=>CVX_TYPES,'items'=>$items,'menus'=>$menus,'locations'=>get_registered_nav_menus(),'settings'=>$settings,'slots'=>CVX_SLOTS,'blocks'=>CVX_BLOCKS,'rev'=>$rev,'data'=>$id?cvx_data($id):[],'dark'=>get_user_meta(get_current_user_id(),'cvx_dark',true),'theme'=>function_exists('convertion_base_get_contract')?convertion_base_get_contract()['contract_version']:__('Sem contrato','convertion-visual'),'provider'=>cvx_provider()]);
 });
});
add_action('wp_ajax_cvx',function(){
 check_ajax_referer('cvx','token');
 if(!current_user_can('manage_options')||!is_string($_POST['json']??null))cvx_fail();
 // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is decoded before each field is validated; sanitize_text_field on the encoded JSON would corrupt data. Nonce and capability verified above.
 $raw=wp_unslash($_POST['json']);
 if(strlen($raw)>1048576)cvx_fail();
 $p=json_decode($raw,true,16);
 if(!is_array($p))cvx_fail();
 $op=is_string($p['op']??null)?sanitize_key($p['op']):'';
 if($op==='dark'){update_user_meta(get_current_user_id(),'cvx_dark',empty($p['dark'])?'0':'1');wp_send_json_success();}
 if($op==='setup'){
 if(!current_user_can('edit_theme_options'))cvx_fail();
 $s=$p['settings']??[];
 if(!is_array($s)||!is_array($s['locations']??null))cvx_fail();
 foreach(['front','blog','custom_logo','site_icon','blogname','blogdescription'] as $k)if(!is_scalar($s[$k]??null))cvx_fail();
 $f=absint($s['front']);$b=absint($s['blog']);
 if($f&&$f===$b)cvx_fail();
 foreach([$f,$b] as $id)if($id&&(get_post_type($id)!=='page'||get_post_status($id)!=='publish'))cvx_fail();
 foreach(['custom_logo','site_icon'] as $k)if($s[$k]&&!wp_attachment_is_image(absint($s[$k])))cvx_fail();
 $loc=get_nav_menu_locations();
 foreach(get_registered_nav_menus() as $key=>$label){
 if(!is_scalar($s['locations'][$key]??0))cvx_fail();
 $n=absint($s['locations'][$key]??0);
 if($n&&!is_nav_menu($n))cvx_fail();
 $loc[$key]=$n;
 }
 foreach(['all','page','post'] as $k)$seo[$k]=cvx_clean($s[$k]??[]);
 foreach($seo as $k=>$val)update_option('cvx_'.$k,$val);
 foreach(['blogname','blogdescription'] as $k)update_option($k,sanitize_text_field($s[$k]));
 set_theme_mod('nav_menu_locations',$loc);
 set_theme_mod('custom_logo',absint($s['custom_logo']));
 update_option('site_icon',absint($s['site_icon']));
 update_option('page_on_front',$f);update_option('page_for_posts',$b);update_option('show_on_front',$f?'page':'posts');
 wp_send_json_success();
 }
 $id=isset($p['id'])&&is_scalar($p['id'])?absint($p['id']):0;
 $type=cvx_choice($p['type']??'',CVX_TYPES);
 $cap=get_post_type_object($type)->cap;
 if($id?(!current_user_can('edit_post',$id)||$type!==get_post_type($id)||!in_array(get_post_status($id),['draft','publish'],true)):!current_user_can($cap->create_posts))cvx_fail();
 if($op==='restore'){
 $rev=isset($p['rev'])&&is_scalar($p['rev'])?absint($p['rev']):0;
 if(!$id||!$rev||wp_is_post_revision($rev)!==$id||!current_user_can($cap->publish_posts))cvx_fail();
 wp_save_post_revision($id);
 update_post_meta($id,'_cvx',wp_slash(cvx_data($rev)));
 wp_update_post(wp_slash(['ID'=>$id,'post_title'=>get_post_field('post_title',$rev,'raw')]));
 wp_save_post_revision($id);
 wp_send_json_success($id);
 }
 $status=cvx_choice($op,['draft','publish']);
 if(($status==='publish'||($id&&get_post_status($id)==='publish'))&&!current_user_can($cap->publish_posts))cvx_fail();
 $d=cvx_clean($p['data']??null);
 if(!isset($d['blocks'])||!is_string($p['name']??null)||!trim(sanitize_text_field($p['name'])))cvx_fail();
 if($id)wp_save_post_revision($id);
 $args=['post_title'=>sanitize_text_field($p['name']),'post_type'=>$type,'post_status'=>$status,'meta_input'=>['_cvx'=>$d]];
 $result=$id?wp_update_post(wp_slash(['ID'=>$id]+$args),true):wp_insert_post(wp_slash($args),true);
 if(is_wp_error($result)||!$result)cvx_fail();
 wp_save_post_revision($result);
 wp_send_json_success($result);
});

