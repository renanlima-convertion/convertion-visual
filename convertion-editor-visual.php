<?php
/**
 * Plugin Name: Convertion Visual
 * Version: 1.0.1
 * Update URI: https://github.com/renanlima-convertion/convertion-visual
 * Requires PHP: 8.1
 * Requires at least: 6.5
 * License: GPL-2.0-or-later
 * Description: Composição visual e modelos para WP Convertion Theme. Homologação.
 */
defined('ABSPATH') || exit;
const CVX_VERSION = '1.0.1';
const CVX_TYPES = ['page','post','cvx_model'];
const CVX_BLOCKS = ['Texto','Título','Imagem','Botão','Separador','Seção','Título atual','Conteúdo','Artigos','Menu','Caminho','Lateral','Logo'];
const CVX_SLOTS = ['hero','navigation','footer','content','sidebar','breadcrumbs','layout','popup','header_primary','header_secondary','header_auxiliary','mobile_primary','sidebar_primary','sidebar_secondary','footer_primary','footer_secondary'];
add_action('init',function(){
 register_post_type('cvx_model',['label'=>'Modelos','public'=>false,'show_ui'=>true,'show_in_menu'=>false,'capability_type'=>'page','map_meta_cap'=>true,'supports'=>['title','revisions','custom-fields']]);
 foreach(CVX_TYPES as $type) register_post_meta($type,'_cvx',['type'=>'array','single'=>true,'revisions_enabled'=>post_type_supports($type,'revisions')]);
});
function cvx_data($id){return (array)(get_post_meta($id,'_cvx',true) ?: []);}
function cvx_fail(){if(defined('REST_REQUEST')&&REST_REQUEST)throw new InvalidArgumentException('Valor inválido.');wp_die('Dados inválidos ou acesso negado.', '', ['response'=>403]);}
function cvx_choice($v,$choices){return in_array($v,$choices,true)?$v:cvx_fail();}
function cvx_clean($d){
 if(!is_array($d)) cvx_fail();
 foreach($d as $k=>$v) if($k!=='blocks'&&!is_scalar($v)) cvx_fail();
 $out=[];
 foreach(['title','description','social'] as $k) $out[$k]=sanitize_text_field($d[$k]??'');
 $out['canonical']=esc_url_raw($d['canonical']??'',['https','http']);
 $out['robots']=cvx_choice($d['robots']??'',['','index','noindex']);
 $out['schema']=cvx_choice($d['schema']??'',['','Article','WebPage','Off']);
 $out['accent']=sanitize_hex_color($d['accent']??'')?:'';
 if(!isset($d['blocks'])) return $out;
 if(!is_array($d['blocks'])||count($d['blocks'])>150) cvx_fail();
 $out['blocks']=[];
 foreach($d['blocks'] as $b){
  if(!is_array($b)||count(array_filter($b,'is_scalar'))!==count($b)) cvx_fail();
  $x=['kind'=>cvx_choice($b['kind']??'',CVX_BLOCKS),'text'=>sanitize_textarea_field($b['text']??''),'url'=>esc_url_raw($b['url']??'',['http','https','mailto','tel']),'media'=>absint($b['media']??0),'device'=>cvx_choice($b['device']??'',['','desktop','tablet','mobile'])];
  foreach(['color','bg'] as $k)$x[$k]=sanitize_hex_color($b[$k]??'')?:'';
  foreach(['span'=>12,'tablet'=>12,'mobile'=>12,'size'=>100,'pad'=>180,'width'=>100] as $k=>$max)$x[$k]=min($max,absint($b[$k]??0));
  $out['blocks'][]=$x;
 }
 $out['slot']=cvx_choice($d['slot']??'hero',CVX_SLOTS);
 foreach(['include','exclude'] as $k){
  $s=trim($d[$k]??'');
  foreach(array_filter(array_map('trim',explode(',',$s)),'strlen') as $rule)
   if(!preg_match('/^(all|404|home|front_page|search|empty|results|page|single|category|tag|author|date|archive|singular|index|id:[0-9]+|term:[a-z0-9_-]+:[0-9]+)$/D',$rule)) cvx_fail();
  $out[$k]=$s;
 }
 $out['priority']=min(9999,absint($d['priority']??0));
 $out['columns']=min(10,max(4,(int)($d['columns']??8)));
 $out['sidebar']=cvx_choice($d['sidebar']??'right',['none','left','right']);
 $out['width']=cvx_choice($d['width']??'boxed',['boxed','full']);
 $out['breadcrumb']=!empty($d['breadcrumb']);
 return $out;
}
require __DIR__.'/render.php';
require __DIR__.'/admin.php';
require __DIR__.'/seo.php';
require __DIR__.'/projects.php';
require __DIR__.'/updater.php';

