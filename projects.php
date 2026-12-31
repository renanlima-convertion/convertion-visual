<?php
defined('ABSPATH') || exit;

require __DIR__.'/native.php';
function cvx_require($ok,$message=''){
 if(!$ok)throw new InvalidArgumentException(esc_html($message?:__('Estrutura inválida.','convertion-visual')));
}
function cvx_key($v){
 cvx_require(is_string($v)&&preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$v),__('Chave inválida.','convertion-visual'));
 return $v;
}
function cvx_hash($value){return hash('sha256',wp_json_encode($value));}
function cvx_fingerprint($id){
 $p=get_post($id);
 return cvx_hash([$p->post_type,$p->post_status,$p->post_title,$p->post_content,$p->post_excerpt,$p->post_modified_gmt,cvx_data($id),cvx_native_snapshot($id)]);
}
function cvx_find_key($key){
 $list=get_posts(['post_type'=>CVX_TYPES,'post_status'=>['publish','draft','private','future','pending','trash'],'numberposts'=>2,'fields'=>'ids','meta_key'=>'_cvx_key','meta_value'=>$key]);
 cvx_require(count($list)<2,__('Chave duplicada no destino.','convertion-visual'));
 return (int)($list[0]??0);
}
function cvx_transfer_url($url){
 if(!$url)return '';
 $parts=wp_parse_url($url);
 cvx_require($parts&&!isset($parts['user'])&&!isset($parts['pass'])&&!preg_match('/(?:^|&)(?:[^&=]*(?:token|password|secret|nonce|api_key|signature))=/i',urldecode($parts['query']??'')),__('Remova credenciais ou links privados.','convertion-visual'));
 return $url;
}
function cvx_export_project($body){
 $ids=$body['ids']??[];
 cvx_require(is_array($ids)&&count($ids)>0&&count($ids)<=80,__('Selecione de 1 a 80 itens.','convertion-visual'));
 $out=['origin'=>untrailingslashit(home_url()),'terms'=>[],'schema'=>'conversion-visual/1','items'=>[],'menus'=>[],'settings'=>[],'media'=>[]];
 foreach($ids as $id){
  cvx_require(is_int($id)&&$id>0&&current_user_can('edit_post',$id)&&current_user_can('read_post',$id),__('Sem acesso ao item.','convertion-visual'));
  $p=get_post($id);
  cvx_require(in_array($p->post_type,CVX_TYPES,true)&&in_array($p->post_status,['publish','draft'],true)&&!$p->post_password);
  $d=cvx_data($id);
  if(!isset($d['blocks']))$d=['blocks'=>[]];
  $key=get_post_meta($id,'_cvx_key',true)?:'item-'.substr(cvx_hash([home_url(),$id]),0,24);
  cvx_transfer_url($d['canonical']??'');
  foreach($d['blocks'] as $block)cvx_transfer_url($block['url']??'');
  $native=[];
  if($p->post_type!=='cvx_model'){
   $native=cvx_native_snapshot($id);
   $native['permalink']=get_permalink($id);
   foreach($native['terms'] as $tax=>$terms)$native['terms'][$tax]=array_map(fn($tid)=>cvx_term_record($tax,$tid),$terms);
   if($native['thumbnail'])$out['media'][$native['thumbnail']]='Destaque';
   $html=$native['post_content'].$native['post_excerpt'];
   preg_match_all('/wp-image-(\\d+)|"id"\\s*:\\s*(\\d+)/',$html,$matches,PREG_SET_ORDER);
   $identity=[];
   foreach($matches as $m){
    $aid=(int)($m[1]?:$m[2]);
    if(wp_attachment_is_image($aid)){$identity[$aid]=$aid;$out['media'][$aid]='Conteúdo';}
   }
   foreach(['post_content','post_excerpt'] as $field)$native[$field]=cvx_native_html($native[$field],['origin'=>'','links'=>[],'map'=>$identity]);
  }
  foreach(['include','exclude'] as $k){
   preg_match_all('/term:([a-z0-9_-]+):(\\d+)/',$d[$k]??'',$matches,PREG_SET_ORDER);
   foreach($matches as $m)$out['terms'][$m[1]][$m[2]]=cvx_term_record($m[1],(int)$m[2]);
  }
  $out['items'][]=$native+['key'=>$key,'source'=>$id,'name'=>$p->post_title,'type'=>$p->post_type,'data'=>cvx_clean($d)];
  foreach($d['blocks'] as $block)if($block['kind']==='Imagem'&&!empty($block['media']))$out['media'][(int)$block['media']]='Imagem';
 }
 if(($body['site']??false)===true){
  $s=['front'=>get_option('show_on_front')==='page'?(int)get_option('page_on_front'):0,'blog'=>(int)get_option('page_for_posts'),'locations'=>array_intersect_key(get_nav_menu_locations(),get_registered_nav_menus())];
  foreach(['blogname','blogdescription','site_icon'] as $k)$s[$k]=get_option($k,'');
  $s['custom_logo']=(int)get_theme_mod('custom_logo',0);
  foreach(['custom_logo','site_icon'] as $k)if($s[$k])$out['media'][(int)$s[$k]]=$k;
  foreach(['all','page','post'] as $k)$s[$k]=cvx_clean(get_option('cvx_'.$k,[]));
  foreach(['all','page','post'] as $k)cvx_transfer_url($s[$k]['canonical']);
  $out['settings']=$s;
  foreach(array_unique($s['locations']) as $mid){
   if(!$mid||!($obj=wp_get_nav_menu_object($mid)))continue;
   $links=[];
   foreach(wp_get_nav_menu_items($mid)?:[] as $link){
    if($link->type==='post_type'&&!in_array((int)$link->object_id,$ids,true))continue;
    $u=wp_parse_url($link->url);
    if(!$u||isset($u['user'])||isset($u['pass'])||(isset($u['query'])&&$link->type!=='post_type'))continue;
    $links[]=['label'=>sanitize_text_field($link->title),'url'=>esc_url_raw($link->url,['https','http']),'item'=>$link->type==='post_type'?(int)$link->object_id:0];
   }
   $out['menus'][]=['source'=>(int)$mid,'name'=>$obj->name,'links'=>$links];
  }
 }
 cvx_require(strlen(wp_json_encode($out))<=950000,__('Projeto grande demais.','convertion-visual'));
 return $out;
}
function cvx_text($v){
 cvx_require(is_string($v)&&strlen($v)<=1024);
 return sanitize_text_field($v);
}
function cvx_local_image($src,$map){
 if(!$src)return 0;
 $id=$map[$src]??0;
 cvx_require(is_int($id)&&$id>0&&wp_attachment_is_image($id)&&current_user_can('edit_post',$id),sprintf(
  /* translators: %d: ID da imagem de origem. */
  __('Mapeie a mídia de origem %d para uma imagem local autorizada.','convertion-visual'),(int)$src));
 return $id;
}
function cvx_prepare_project($body){
 $p=$body['project']??[];
 $map=$body['map']??[];
 cvx_require(is_array($p)&&is_array($map)&&($p['schema']??'')==='conversion-visual/1',__('Schema incompatível.','convertion-visual'));
 $items=$p['items']??[];$menus=$p['menus']??[];$s=$p['settings']??[];
 cvx_require(is_array($items)&&array_is_list($items)&&count($items)>0&&count($items)<=80&&is_array($menus)&&array_is_list($menus)&&count($menus)<=8&&is_array($s));
 $rows=$sources=$menu_plan=$keys=[];
 $origin=$p['origin']??'';
 cvx_require(is_string($origin)&&(!$origin||preg_match('~^https?://[^?#@]+$~i',$origin)));
 $ctx=['map'=>$map,'origin'=>untrailingslashit($origin),'links'=>[]];
 foreach($items as $item){
  if(!empty($item['permalink'])){
   cvx_require(is_string($item['permalink'])&&is_int($item['source']??null));
   $address=untrailingslashit($item['permalink']);
   cvx_require(!isset($ctx['links'][$address])||$ctx['links'][$address]===$item['source'],__('Permalink repetido.','convertion-visual'));
   $ctx['links'][$address]=$item['source'];
   if($origin&&in_array($item['type']??'', ['page','post'],true)){
    $plain=$ctx['origin'].'/?'.($item['type']==='page'?'page_id':'p').'='.$item['source'];
    cvx_require(!isset($ctx['links'][$plain])||$ctx['links'][$plain]===$item['source'],__('Referência duplicada.','convertion-visual'));
    $ctx['links'][$plain]=$item['source'];
   }
  }
 }
 foreach($items as $i){
  cvx_require(is_array($i)&&is_int($i['source']??null)&&$i['source']>0);
  $src=$i['source'];$key=cvx_key($i['key']??null);
  cvx_require(!isset($sources[$src])&&!isset($keys[strtolower($key)]),__('ID ou chave repetida.','convertion-visual'));
  $keys[strtolower($key)]=true;
  $name=cvx_text($i['name']??null);
  $type=cvx_choice($i['type']??null,CVX_TYPES);
  cvx_require($name!==''&&current_user_can(get_post_type_object($type)->cap->create_posts),__('Sem permissão ou sem nome.','convertion-visual'));
  $id=cvx_find_key($key);
  if($id){
   cvx_require(get_post_status($id)==='draft'&&get_post_type($id)===$type&&current_user_can('edit_post',$id)&&current_user_can('delete_post',$id),__('Destino protegido. Apenas rascunhos importados podem ser editados.','convertion-visual'));
   cvx_require(!empty($body['update'])&&$body['update']===true,__('Chave já existe. Solicite revisão de rascunhos explicitamente.','convertion-visual'));
  }
  cvx_require(isset($i['data']['blocks']));
  $data=cvx_clean($i['data']);
  $data['canonical']=cvx_port_url($data['canonical'],$ctx);
  foreach(['include','exclude'] as $k)$data[$k]=preg_replace_callback('/term:([a-z0-9_-]+):(\\d+)/',fn($m)=>'term:'.$m[1].':'.cvx_dest_term($m[1],$p['terms'][$m[1]][$m[2]]??null),$data[$k]);
  foreach($data['blocks'] as &$block){
   if($block['kind']==='Imagem')$block['media']=cvx_local_image($block['media'],$map);
   if($block['url']){
    $block['url']=cvx_port_url($block['url'],$ctx);
    $url=wp_parse_url($block['url']);
    cvx_require($url&&!isset($url['user'])&&!isset($url['pass']),__('URL inválida.','convertion-visual'));
   }
  }unset($block);
  $sources[$src]=$type;
  $rows[$src]=['native'=>cvx_prepare_native($i,$ctx),'id'=>$id,'key'=>$key,'type'=>$type,'name'=>$name,'data'=>$data,'before'=>$id?['native'=>cvx_native_snapshot($id),'name'=>get_post_field('post_title',$id,'raw'),'data'=>cvx_data($id),'etag'=>cvx_fingerprint($id)]:null];
 }
 foreach($menus as $menu){
  $src=$menu['source']??null;
  cvx_require(is_int($src)&&$src>0&&!isset($menu_plan[$src])&&is_array($menu['links']??null)&&count($menu['links'])<=100);
  $links=[];
  foreach($menu['links'] as $l){
   $target=$l['item']??0;
   cvx_require(is_int($target)&&(!$target||in_array($sources[$target]??'',['page','post'],true)));
   $url=esc_url_raw(cvx_text($l['url']??''),['http','https']);
   if(!$target)$url=cvx_port_url($url,$ctx);
   $u=wp_parse_url(cvx_transfer_url($url));
   cvx_require($target||($url&&$u&&!isset($u['user'])&&!isset($u['pass'])));
   $links[]=['label'=>cvx_text($l['label']??null),'url'=>$url,'item'=>$target];
  }
  $name=cvx_text($menu['name']??null);
  cvx_require($name!==''&&!wp_get_nav_menu_object($name),__('Nome de menu ocupado. Renomeie ou remova o menu do pacote.','convertion-visual'));
  $menu_plan[$src]=compact('name','links');
 }
 foreach($rows as $row){
  foreach(['include','exclude'] as $field){
   preg_match_all('/id:(\d+)/',$row['data'][$field],$match);
   foreach($match[1] as $target)cvx_require(isset($sources[(int)$target]),__('Falta item de regra no pacote.','convertion-visual'));
  }
  foreach($row['data']['blocks'] as $b)if(in_array($b['kind'],['Menu','Lateral'],true)&&$b['media'])cvx_require(isset($menu_plan[$b['media']]),__('Falta menu referenciado.','convertion-visual'));
 }
 $settings=[];
 if($s){
  foreach(['front','blog'] as $k){
   $v=$s[$k]??0;
   cvx_require(is_int($v)&&(!$v||($sources[$v]??'')==='page'),__('Página de leitura ausente.','convertion-visual'));
   $settings[$k]=$v;
  }
  cvx_require(!$settings['front']||$settings['front']!==$settings['blog']);
  foreach(['blogname','blogdescription'] as $k)$settings[$k]=cvx_text($s[$k]??'');
  foreach(['custom_logo','site_icon'] as $k)$settings[$k]=cvx_local_image($s[$k]??0,$map);
  foreach(['all','page','post'] as $k){
   cvx_require(!isset($s[$k]['blocks']));
   $settings[$k]=cvx_clean($s[$k]??[]);
   $settings[$k]['canonical']=cvx_port_url($settings[$k]['canonical'],$ctx);
  }
  $settings['locations']=[];
  cvx_require(is_array($s['locations']??[]));
  foreach($s['locations']??[] as $k=>$m){
   cvx_require(isset(get_registered_nav_menus()[$k])&&is_int($m)&&(!$m||isset($menu_plan[$m])));
   $settings['locations'][$k]=$m;
  }
 }
 return compact('rows','menu_plan','settings');
}
function cvx_menu_hash($id){
 $menu=wp_get_nav_menu_object($id);
 return $menu?cvx_hash([$menu->name,array_map(fn($p)=>[$p->ID,$p->title,$p->url,$p->menu_order,$p->menu_item_parent],wp_get_nav_menu_items($id)?:[])]):'';
}
function cvx_reverse($log,$force=false){
 foreach($log['items'] as $id=>$data){
  if(!$force)cvx_require(current_user_can('edit_post',$id)&&current_user_can('delete_post',$id)&&get_post_status($id)==='draft'&&cvx_fingerprint($id)===$data['after'],__('Item alterado após importação. Reversão cancelada.','convertion-visual'));
 }
 foreach($log['menus'] as $mid=>$hash)if(!$force)cvx_require(!in_array($mid,get_nav_menu_locations())&&cvx_menu_hash($mid)===$hash,__('Menu alterado ou em uso.','convertion-visual'));
 foreach($log['menus'] as $mid=>$hash)cvx_require(wp_delete_nav_menu($mid)===true,__('Falha ao remover menu.','convertion-visual'));
 foreach($log['items'] as $id=>$data){
  if($data['before']){
   $before=$data['before'];
   $old=$before['native']??[];
   $r=wp_update_post(wp_slash(array_intersect_key($old,array_flip(['post_content','post_excerpt']))+['ID'=>$id,'post_title'=>$before['name'],'meta_input'=>['_cvx'=>$before['data']]]),true);
   cvx_require(!is_wp_error($r)&&$r,__('Erro ao restaurar.','convertion-visual'));
   cvx_apply_native($id,$old);
   wp_save_post_revision($id);
  }else{
   delete_post_meta($id,'_cvx_key');
   cvx_require((bool)wp_trash_post($id),__('Erro ao enviar à lixeira.','convertion-visual'));
  }
 }
}
function cvx_commit_project($plan){
 $batch=wp_generate_uuid4();
 $log=['by'=>get_current_user_id(),'created'=>time(),'items'=>[],'menus'=>[],'state'=>'applied'];
 $ids=$menus=[];
 try{
  foreach($plan['rows'] as $src=>$r){
   $id=$r['id'];
   cvx_require(!$id||cvx_fingerprint($id)===$r['before']['etag'],__('Destino alterado.','convertion-visual'));
   if(!$id){
    $id=wp_insert_post(wp_slash(['post_type'=>$r['type'],'post_status'=>'draft','post_title'=>$r['name'],'meta_input'=>['_cvx_key'=>$r['key']]]),true);
    cvx_require(!is_wp_error($id)&&$id,__('Criação recusada.','convertion-visual'));
   }
   $ids[$src]=$id;
   $log['items'][$id]=['before'=>$r['before']];
   cvx_require(current_user_can('edit_post',$id)&&current_user_can('delete_post',$id));
  }
  foreach($plan['menu_plan'] as $src=>$m){
   $mid=wp_create_nav_menu($m['name']);
   cvx_require(!is_wp_error($mid)&&$mid,__('Erro ao criar menu.','convertion-visual'));
   $log['menus'][$mid]='';$menus[$src]=$mid;
   foreach($m['links'] as $l){
    $item=$l['item'];
    $args=['menu-item-title'=>$l['label'],'menu-item-status'=>'publish','menu-item-type'=>$item?'post_type':'custom'];
    if($item)$args+=['menu-item-object-id'=>$ids[$item],'menu-item-object'=>get_post_type($ids[$item])];
    else $args['menu-item-url']=cvx_finish_links($l['url'],$ids);
    $res=wp_update_nav_menu_item($mid,0,wp_slash($args));
    cvx_require(!is_wp_error($res)&&$res,__('Erro ao criar link.','convertion-visual'));
   }
   $log['menus'][$mid]=cvx_menu_hash($mid);
  }
  foreach($plan['rows'] as $src=>$r){
   $id=$ids[$src];$d=$r['data'];
   foreach(['include','exclude'] as $k)$d[$k]=preg_replace_callback('/id:(\d+)/',fn($m)=>'id:'.$ids[(int)$m[1]],$d[$k]);
   foreach($d['blocks'] as &$b)if(in_array($b['kind'],['Menu','Lateral'],true)&&$b['media'])$b['media']=$menus[$b['media']];
   unset($b);
   $d['canonical']=cvx_finish_links($d['canonical'],$ids);
   foreach($d['blocks'] as &$cell)$cell['url']=cvx_finish_links($cell['url'],$ids);
   unset($cell);
   $native=$r['native'];
   $fields=[];
   foreach(['post_content','post_excerpt'] as $k)if(isset($native[$k]))$fields[$k]=cvx_finish_links($native[$k],$ids);
   wp_save_post_revision($id);
   $res=wp_update_post(wp_slash($fields+['ID'=>$id,'post_title'=>$r['name'],'meta_input'=>['_cvx'=>$d]]),true);
   cvx_require(!is_wp_error($res)&&$res,__('Falha de gravação.','convertion-visual'));
   wp_save_post_revision($id);
   cvx_apply_native($id,$native);
   $log['items'][$id]['after']=cvx_fingerprint($id);
  }
  $setup=$plan['settings'];
  if($setup){
   foreach(['all','post','page'] as $scope)$setup[$scope]['canonical']=cvx_finish_links($setup[$scope]['canonical'],$ids);
   foreach(['front','blog'] as $k)$setup[$k]=$ids[$setup[$k]]??0;
   foreach($setup['locations'] as $k=>$mid)$setup['locations'][$k]=$menus[$mid]??0;
  }
  $log['settings']=$setup;
  cvx_require(add_option('cvx_batch_'.$batch,$log,'',false),__('Não foi possível registrar a operação.','convertion-visual'));
  return compact('batch','ids','menus','setup');
 }catch(Throwable $e){
  cvx_reverse($log,true);throw $e;
 }
}
function cvx_rest_access(){
 $local=in_array(wp_parse_url(home_url(),PHP_URL_HOST),['127.0.0.1','localhost','[::1]'],true);
 return (is_ssl()||$local)&&current_user_can('manage_options')&&current_user_can('edit_theme_options');
}
function cvx_route($request){
 $locked=false;
 try{
  cvx_require(strlen($request->get_body())<=1048576,__('Limite de 1 MiB.','convertion-visual'));
  $body=$request->get_json_params();
  cvx_require(is_array($body),__('Envie JSON.','convertion-visual'));
  $op=basename($request->get_route());
  if($op==='export')return cvx_export_project($body);
  if(in_array($op,['apply','rollback'],true)){
   cvx_require(add_option('cvx_project_lock',time(),'',false),__('Importação em curso.','convertion-visual'));
   $locked=true;
  }
  if($op==='rollback'){
   $batch=cvx_key($body['batch']??null);
   $log=get_option('cvx_batch_'.$batch);
   cvx_require($log&&$log['state']==='applied'&&$log['by']===get_current_user_id()&&($body['confirm']??'')==='REVERTER '.$batch,__('Lote ou confirmação inválida.','convertion-visual'));
   cvx_reverse($log);
   $log['state']='reverted';$log['reverted']=time();
   update_option('cvx_batch_'.$batch,$log,false);
   return ['reverted'=>$batch];
  }
  $plan=cvx_prepare_project($body);
  $digest=cvx_hash([get_current_user_id(),$plan]);
  if($op==='preview'){
   $token=wp_generate_uuid4();
   set_transient('cvx_preview_'.$token,$digest,600);
   return ['preview'=>$token,'diff'=>$plan,'status'=>'draft'];
  }
  $token=cvx_key($body['preview']??null);
  cvx_require(($body['confirm']??'')==='APLICAR RASCUNHOS'&&get_transient('cvx_preview_'.$token)===$digest,__('Revise novamente. Prévia vencida, divergente ou não confirmada.','convertion-visual'));
  delete_transient('cvx_preview_'.$token);
  return cvx_commit_project($plan);
 }catch(Throwable $e){
  return new WP_Error('cvx_invalid',$e instanceof InvalidArgumentException?$e->getMessage():__('Projeto recusado. Verifique os campos.','convertion-visual'), ['status'=>400]);
 }finally{
  if($locked)delete_option('cvx_project_lock');
 }
}
add_action('rest_api_init',function(){
 foreach(['export','preview','apply','rollback'] as $op)register_rest_route('conversion-visual/v1','/projects/'.$op,['methods'=>'POST','permission_callback'=>'cvx_rest_access','callback'=>'cvx_route']);
});

