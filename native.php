<?php
defined('ABSPATH') || exit;

/** Static Gutenberg subset. No dynamic blocks, shortcodes or external media. */
function cvx_port_url($url,$ctx){
 if(!$url)return '';
 cvx_require(is_string($url)&&strlen($url)<4096,'URL inválida.');
 cvx_transfer_url($url);
 if($url[0]==='#')return esc_url_raw($url);
 $origin=$ctx['origin'];
 if(str_starts_with($url,'/')&&!str_starts_with($url,'//'))$url=($origin?:untrailingslashit(home_url())).$url;
 [$base,$anchor]=array_pad(explode('#',$url,2),2,'');
 $key=untrailingslashit($base);
 if(isset($ctx['links'][$key]))return 'https://cvx.invalid/item/'.$ctx['links'][$key].($anchor?'#'.rawurlencode(rawurldecode($anchor)):'');
 if($origin&&$key===$origin)return trailingslashit(home_url()).($anchor?'#'.rawurlencode(rawurldecode($anchor)):'');
 $host=wp_parse_url($url,PHP_URL_HOST);
 cvx_require(!$origin||!$host||strtolower($host)!==strtolower((string)wp_parse_url($origin,PHP_URL_HOST)),'Link interno sem alvo no projeto. Inclua a página ou revise o endereço.');
 cvx_require($host!=='cvx.invalid'&&preg_match('/^(https?:\/\/|tel:|mailto:)/i',$url),'Use endereço absoluto.');
 return esc_url_raw($url,['http','https','mailto','tel']);
}
function cvx_finish_links($value,$ids){
 return preg_replace_callback('~https://cvx\.invalid/item/([0-9]+)~',function($m)use($ids){
  cvx_require(isset($ids[$m[1]]),'Referência de projeto sem destino.');
  $id=$ids[$m[1]];
  return add_query_arg(get_post_type($id)==='page'?'page_id':'p',$id,home_url('/'));
 },$value);
}
function cvx_block_piece($html,$ctx,$image=0){
 cvx_require(!preg_match('~<\?|<%|<!--|\[[a-zA-Z_/]|^\s*https?://~im',$html),'Remova código, comentários, shortcodes e embeds automáticos.');
 $tags=array_flip(explode(' ','p div span a strong em b i u mark s del ins sub sup h1 h2 h3 h4 h5 h6 ul ol li br hr blockquote cite figure figcaption img table th td tr tbody thead tfoot pre code section article'));
 $allowed=array_intersect_key(wp_kses_allowed_html('post'),$tags);
 $safe=wp_kses($html,$allowed,['https','http','mailto','tel']);
 $processor=new WP_HTML_Tag_Processor($safe);
 while($processor->next_tag()){
  foreach(['style','srcset','sizes','data-id','data-type','data-wp-interactive','data-wp-context'] as $attr)$processor->remove_attribute($attr);
  foreach($processor->get_attribute_names_with_prefix('data-')?:[] as $attr)$processor->remove_attribute($attr);
  if($processor->get_tag()==='IMG'){
   $class=(string)$processor->get_attribute('class');
   preg_match('/\bwp-image-(\d+)\b/',$class,$m);
   $src=$image?:absint($m[1]??0);
   cvx_require($src>0&&(!$image||!isset($m[1])||(int)$m[1]===$image),'Imagem sem ID de anexo correspondente.');
   $id=cvx_local_image($src,$ctx['map']);
   $url=wp_get_attachment_image_url($id,'full');
   cvx_require((bool)$url,'Anexo sem URL local.');
   $processor->set_attribute('src',$url);
   $processor->set_attribute('class',trim(preg_replace('/\bwp-image-\d+\b/','',$class).' wp-image-'.$id));
  }
  if($processor->get_tag()==='A'&&$processor->get_attribute('href')){
   $processor->set_attribute('href',cvx_port_url($processor->get_attribute('href'),$ctx));
  }
 }
 return str_replace('[','&#91;',$processor->get_updated_html());
}
function cvx_native_blocks($blocks,$ctx,$depth=0){
 cvx_require($depth<=12,'Blocos muito profundos.');
 foreach($blocks as &$block){
  $name=$block['blockName'];
  cvx_require(!$name||in_array($name,explode(' ','core/paragraph core/heading core/list core/list-item core/quote core/image core/gallery core/group core/columns core/column core/buttons core/button core/separator core/table core/preformatted core/code core/pullquote core/verse'),true),'Bloco sem suporte seguro. Use blocos estáticos do núcleo.');
  $attrs=$block['attrs'];
  $keep=[];
  foreach(['align','textAlign','className','anchor','sizeSlug','linkDestination','backgroundColor','textColor','fontSize','level','ordered','start','reversed','width','height','columns','tagName','verticalAlignment','isStackedOnMobile','dropCap'] as $k){
   if(!isset($attrs[$k]))continue;
   $v=$attrs[$k];
   cvx_require(is_bool($v)||is_int($v)||(is_string($v)&&preg_match('/^[a-zA-Z0-9_ %.:-]{0,180}$/D',$v)),'Atributo de bloco inválido.');
   if($k==='tagName')cvx_require(in_array($v,['div','section','article','p','aside'],true));
   $keep[$k]=$v;
  }
  $image=0;
  if($name==='core/image'){
   $image=absint($attrs['id']??0);
   cvx_require($image>0,'Imagem exige ID.');
   $keep['id']=cvx_local_image($image,$ctx['map']);
   $keep['sizeSlug']='full';
  }
  $block['attrs']=$keep;
  foreach($block['innerContent'] as &$piece)if(is_string($piece))$piece=cvx_block_piece($piece,$ctx,$image);
  unset($piece);
  $block['innerBlocks']=cvx_native_blocks($block['innerBlocks'],$ctx,$depth+1);
 }
 return $blocks;
}
function cvx_native_html($html,$ctx){
 cvx_require(is_string($html)&&strlen($html)<=350000&&substr_count($html,'<!--')<=1000,'Conteúdo nativo inválido ou muito grande.');
 $safe=serialize_blocks(cvx_native_blocks(parse_blocks($html),$ctx));
 cvx_require(!preg_match('/\[[a-zA-Z_\/]/',html_entity_decode(wp_strip_all_tags($safe),ENT_QUOTES|ENT_HTML5,'UTF-8')),'Shortcode não permitido.');
 return $safe;
}
function cvx_term_record($tax,$id){
 cvx_require(in_array($tax,['category','post_tag'],true)&&current_user_can(get_taxonomy($tax)->cap->assign_terms),'Taxonomia sem suporte.');
 $term=get_term($id,$tax);
 cvx_require($term instanceof WP_Term,'Termo de origem ausente.');
 return $term->slug;
}
function cvx_dest_term($tax,$slug){
 cvx_require(in_array($tax,['category','post_tag'],true)&&current_user_can(get_taxonomy($tax)->cap->assign_terms)&&is_string($slug)&&$slug!=='','Taxonomia sem suporte.');
 $term=get_term_by('slug',$slug,$tax);
 cvx_require($term instanceof WP_Term,'Crie no destino o termo '.$tax.' com slug '.sanitize_title($slug).'.');
 return (int)$term->term_id;
}
function cvx_native_snapshot($id){
 $result=['post_content'=>get_post_field('post_content',$id,'raw'),'post_excerpt'=>get_post_field('post_excerpt',$id,'raw'),'thumbnail'=>(int)get_post_thumbnail_id($id),'terms'=>[]];
 if(get_post_type($id)==='post')foreach(['category','post_tag'] as $tax)$result['terms'][$tax]=array_map('intval',wp_get_object_terms($id,$tax,['fields'=>'ids']));
 return $result;
}
function cvx_apply_native($id,$native){
 if(!$native)return;
 if(isset($native['thumbnail'])){
  if($native['thumbnail'])set_post_thumbnail($id,$native['thumbnail']);
  else delete_post_thumbnail($id);
 }
 foreach($native['terms']??[] as $tax=>$terms)cvx_require(!is_wp_error(wp_set_object_terms($id,$terms,$tax)),'Falha ao aplicar termos.');
}
function cvx_prepare_native($item,$ctx){
 if(!array_key_exists('post_content',$item))return [];
 cvx_require($item['type']!=='cvx_model');
 $n=['post_content'=>cvx_native_html($item['post_content'],$ctx)];
 if(isset($item['post_excerpt']))$n['post_excerpt']=cvx_native_html($item['post_excerpt'],$ctx);
 if(isset($item['thumbnail']))$n['thumbnail']=cvx_local_image($item['thumbnail'],$ctx['map']);
 cvx_require(is_array($item['terms']??[]));
 foreach($item['terms']??[] as $tax=>$slugs){
  cvx_require($item['type']==='post'&&in_array($tax,['category','post_tag'],true)&&is_array($slugs)&&count($slugs)<=100);
  $n['terms'][$tax]=array_map(fn($slug)=>cvx_dest_term($tax,$slug),$slugs);
 }
 return $n;
}

