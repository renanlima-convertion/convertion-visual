<?php
defined('ABSPATH') || exit;
add_filter('convertion_base_editor_status',fn()=>['state'=>'active','contract_version'=>'1.0.0','version'=>CVX_VERSION]);
function cvx_score($rules,$c){
 $score=0;
 foreach(array_map('trim',explode(',',$rules)) as $r){
  $id=$c['object_id'];
  if($r==='all')$score=max(1,$score);
  if($r===$c['type']||($r==='archive'&&is_archive())||($r==='page'&&is_page())||($r==='singular'&&is_singular()))$score=max(2,$score);
  if(is_search()&&$r===($GLOBALS['wp_query']->post_count?'results':'empty'))$score=max(3,$score);
  if(is_singular()&&$r==="id:$id")return 4;
  if(preg_match('/^term:([a-z0-9_-]+):([0-9]+)$/D',$r,$parts)){
   [, $tax,$term]=$parts;
   $obj=get_queried_object();
   if(($obj instanceof WP_Term&&$obj->taxonomy===$tax&&$id==intval($term))||(is_singular()&&has_term((int)$term,$tax,$id)))$score=max(3,$score);
  }
 }
 return $score;
}
function convertion_editor_get_render_manifest($context){
 $wins=$resolved=$matches=[];
 foreach(get_posts(['post_type'=>'cvx_model','numberposts'=>-1,'has_password'=>false]) as $model){
  $id=$model->ID;$d=cvx_data($id);
  if(!in_array($d['slot']??'',CVX_SLOTS,true)||cvx_score(is_string($d['exclude']??null)?$d['exclude']:'',$context))continue;
  $score=cvx_score(is_string($d['include']??null)?$d['include']:'',$context);
  if(!$score)continue;
  $s=$d['slot'];$matches[$s][]=$id;
  $rank=[$score,is_scalar($d['priority']??null)?absint($d['priority']):0,$id];
  if($rank>($wins[$s]??[0]))$wins[$s]=$rank;
 }
 $preview=cvx_preview_id();
 if($preview){
  $data=cvx_data($preview);
  if(in_array($data['slot']??'',CVX_SLOTS,true))$wins[$data['slot']]=[5,0,$preview];
 }
 foreach($wins as $s=>$rank){
  $id='cvx-'.$rank[2];
  if($s==='popup')$resolved['popup']=[$id];
  elseif(in_array($s,['navigation','footer'],true))$resolved[$s]['content']=$id;
  else $resolved[str_starts_with($s,'footer_')?'footer':(str_starts_with($s,'header_')||$s==='mobile_primary'?'navigation':'body')][$s]=$id;
 }
 $GLOBALS['cvx_matches']=$matches;
 return ['contract_version'=>'1.0.0','context'=>$context,'resolved'=>$resolved,'device_profiles'=>['desktop'=>[],'tablet'=>[],'mobile'=>[]]];
}
function cvx_preview_id(){
 $id=isset($_GET['cvx_preview'])&&is_string($_GET['cvx_preview'])?absint(wp_unslash($_GET['cvx_preview'])):0;
 if(!$id||!current_user_can('manage_options')||!current_user_can('edit_post',$id)||get_post_type($id)!=='cvx_model'||!in_array(get_post_status($id),['draft','publish'],true))return 0;
 return is_string($_GET['_cvxn']??null)&&wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_cvxn'])),'cvx_preview_'.$id)?$id:0;
}
add_action('template_redirect',function(){
 if(cvx_preview_id()){
  nocache_headers();
  if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
  add_filter('wp_robots','wp_robots_sensitive_page');
 }
});
function cvx_model($key){
 if(!preg_match('/^cvx-(\d+)$/D',(string)$key,$m)||get_post_type($m[1])!=='cvx_model'||(get_post_status($m[1])!=='publish'&&cvx_preview_id()!==(int)$m[1])||get_post_field('post_password',$m[1])!=='')return [];
 return cvx_data($m[1]);
}
add_filter('convertion_base_layout',function($base,$key){
 $d=cvx_model($key);
 if($d)$GLOBALS['cvx_cols']=min(10,max(4,(int)($d['columns']??8)));
 return array_intersect_key($d,array_flip(['width','sidebar','breadcrumb']))+$base;
},10,2);
add_action('wp_enqueue_scripts',function(){
 wp_enqueue_style('cvx',plugins_url('public.css',__FILE__),[],CVX_VERSION);
 if(function_exists('cvtb_plan')&&function_exists('cvtb_ready')&&cvtb_ready()){
  $plan=cvtb_plan();
  if(!empty($plan['popups'])){wp_enqueue_script('cvx-popup',plugins_url('popup.js',__FILE__),['wp-i18n'],CVX_VERSION,true);wp_set_script_translations('cvx-popup','convertion-visual');}
 }
 $n=min(10,max(4,(int)($GLOBALS['cvx_cols']??8)));$r=12-$n;
 $color=sanitize_hex_color(get_option('cvx_all',[])['accent']??'')?:'#135f58';
 wp_add_inline_style('cvx',":root{--cvx-accent:$color}@media(min-width:60rem){.cv-grid.cv-right>main{grid-column:1/span $n}.cv-grid.cv-right>aside{grid-column:".($n+2)."/13}.cv-grid.cv-left>aside{grid-column:1/$r}.cv-grid.cv-left>main{grid-column:".($r+1)."/13}}");
},99);
function cvx_render($d,$native=''){
 $html='';$used=false;
 foreach(is_array($d['blocks']??null)?$d['blocks']:[] as $b){
  if(!is_array($b)||!in_array($b['kind']??'',CVX_BLOCKS,true))continue;
  $kind=$b['kind'];
  $t=esc_html(is_scalar($b['text']??null)?(string)$b['text']:'');
  $u=esc_url(is_string($b['url']??null)?$b['url']:'',['http','https','mailto','tel']);
  $id=is_scalar($b['media']??null)?absint($b['media']):0;
  $h='';
  switch($kind){
   case 'Texto':$h='<p>'.nl2br($t).'</p>';break;
   case 'Título':$h="<h2>$t</h2>";break;
   case 'Seção':$h="<h3>$t</h3>";break;
   case 'Imagem':$h=wp_get_attachment_image($id,'large');break;
   case 'Logo':$h=get_custom_logo();break;
   case 'Botão':if($u)$h="<a class='cvx-button' href='$u'>$t</a>";break;
   case 'Separador':$h='<hr>';break;
   case 'Título atual':$h='<h1>'.esc_html(is_singular()?get_the_title(get_queried_object_id()):wp_get_document_title()).'</h1>';break;
   case 'Caminho':$h='<a href="'.esc_url(home_url('/')).'">'.esc_html__('Início','convertion-visual').'</a> / '.esc_html(wp_get_document_title());break;
   case 'Conteúdo':if(!$used)$h=$native;$used=true;break;
   case 'Lateral':case 'Menu':$h=wp_nav_menu(['menu'=>$id,'theme_location'=>$kind==='Menu'?'header_primary':'sidebar_primary','echo'=>false,'fallback_cb'=>false]);break;
   case 'Artigos':
    $items=is_singular()?get_posts(['numberposts'=>6]):$GLOBALS['wp_query']->posts;
    foreach($items as $p)if($p instanceof WP_Post&&is_post_publicly_viewable($p))$h.='<p><a href="'.esc_url(get_permalink($p)).'">'.esc_html(get_the_title($p)).'</a></p>';
    if(!is_singular()&&$items)$h.=get_the_posts_pagination();
  }
  if(!$h)continue;
  $style='';
  foreach(['color'=>'color','bg'=>'background-color'] as $k=>$prop){
   $color=is_string($b[$k]??null)?sanitize_hex_color($b[$k]):'';
   if($color)$style.=$prop.':'.$color.';';
  }
  foreach(['pad'=>['padding',180,'px'],'size'=>['font-size',100,'px'],'width'=>['width',100,'%']] as $k=>[$prop,$max,$unit]){
   $value=is_scalar($b[$k]??null)?min($max,absint($b[$k])):0;
   if($value)$style.=$prop.':'.$value.$unit.';';
  }
  $cols=[];
  foreach(['span','tablet','mobile'] as $k)$cols[$k]=is_scalar($b[$k]??null)?min(12,max(1,absint($b[$k])?:12)):12;
  $cls='cvx-cell d'.$cols['span'].' t'.$cols['tablet'].' m'.$cols['mobile'];
  $device=in_array($b['device']??'', ['','desktop','tablet','mobile'],true)?($b['device']??''):'';
  if(!in_array($kind,['Conteúdo','Artigos','Título atual'],true))$cls.=' only-'.$device;
  $html.='<div class="'.esc_attr($cls).'" style="'.esc_attr($style).'">'.$h.'</div>';
 }
 if($native&&!$used)$html.='<div class="cvx-cell d12 t12 m12">'.$native.'</div>';
 return $html?'<div class="cvx-row">'.$html.'</div>':'';
}
add_filter('the_content',function($html){
 if(!is_singular()||!in_the_loop()||!is_main_query()||post_password_required()||get_the_ID()!==get_queried_object_id())return $html;
 $d=cvx_data(get_the_ID());
 return empty($d['blocks'])?$html:cvx_render($d,$html);
},30);
add_filter('convertion_base_render_slot',function($html,$slot,$key){
 $d=cvx_model($key);
 if(!$d||($slot==='content'&&is_singular()&&post_password_required(get_queried_object_id())))return $html;
 $native='';
 if($slot==='content'&&is_singular()&&have_posts()){
  the_post();$native=apply_filters('the_content',get_the_content());rewind_posts();
 }
 $h=cvx_render($d,$native);
 return $slot==='popup'&&$h?'<div class="cvx-popup" hidden>'.$h.'</div>':($h?:$html);
},10,3);
add_action('admin_bar_menu',function($bar){
 if(is_admin()||!current_user_can('manage_options'))return;
 foreach($GLOBALS['cvx_matches']??[] as $slot=>$ids)if(count($ids)>1)$bar->add_node(['id'=>'cvx-'.$slot,'title'=>esc_html(sprintf(
 /* translators: 1: slot, 2: IDs dos modelos. */
 __('Disputa %1$s • %2$s','convertion-visual'),$slot,implode(', ',$ids)))]);
},999);

