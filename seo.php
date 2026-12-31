<?php
defined('ABSPATH') || exit;
function cvx_provider(){
 return (bool)apply_filters('cvx_external_seo',defined('WPSEO_VERSION')||defined('RANK_MATH_VERSION')||defined('AIOSEO_VERSION')||defined('SEOPRESS_VERSION')||defined('THE_SEO_FRAMEWORK_VERSION'));
}
add_action('wp',function(){
 if(is_admin()||cvx_provider()||is_feed()||is_preview()||!is_singular(['page','post'])||post_password_required(get_queried_object_id()))return;
 $id=get_queried_object_id();
 $d=array_filter(cvx_data($id),'is_scalar')+array_filter((array)get_option('cvx_'.get_post_type($id),[]),'is_scalar')+array_filter((array)get_option('cvx_all',[]),'is_scalar');
 if(!empty($d['title']))add_filter('document_title_parts',function($parts)use($d){$parts['title']=$d['title'];return $parts;});
 if(!empty($d['canonical']))add_filter('get_canonical_url',fn($url,$post)=>$post->ID===$id?$d['canonical']:$url,10,2);
 if(($d['robots']??'')==='noindex')add_filter('wp_robots',function($r){unset($r['index']);$r['noindex']=true;return $r;});
 add_action('wp_head',function()use($id,$d){
 $name=($d['social']??'')?:get_the_title($id);
 $url=wp_get_canonical_url($id);
 $meta=['og:title'=>$name,'og:url'=>$url,'og:type'=>is_single()?'article':'website','og:image'=>get_the_post_thumbnail_url($id,'full'),'og:description'=>$d['description']??'','description'=>$d['description']??''];
 foreach($meta as $k=>$v)if($v)echo '<meta '.($k==='description'?'name':'property').'="'.esc_attr($k).'" content="'.esc_attr($v).'">'.PHP_EOL;
 if(in_array($d['schema']??'',['WebPage','Article'],true)){
 $obj=['@context'=>'https://schema.org','@type'=>$d['schema'],'name'=>get_the_title($id),'url'=>$url];
 if($d['schema']==='Article')$obj+=['headline'=>get_the_title($id),'datePublished'=>get_the_date(DATE_W3C,$id),'dateModified'=>get_the_modified_date(DATE_W3C,$id)];
 echo '<script type="application/ld+json">'.wp_json_encode($obj,JSON_HEX_TAG|JSON_HEX_AMP).'</script>';
 }
 });
});

