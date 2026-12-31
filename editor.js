(()=>{
'use strict';
const {__,sprintf}=wp.i18n;
const c=CVX,root=document.querySelector('#cvx'),base='admin.php?page=cvx',id=Number(c.id),params=new URLSearchParams(location.search);
const item=c.items.find(p=>p.id===id),type=item?.type||params.get('new'),model=type==='cvx_model';
let data={blocks:[],priority:0,include:'all',exclude:'',slot:'hero',width:'boxed',sidebar:'right',columns:8,...c.data},blocks=data.blocks,selected=0,device='desktop',drag;
// Kind values are stable data identifiers, independent of display translation.
const kindLabels={
 'Texto':__('Texto','convertion-visual'),'Título':__('Título','convertion-visual'),'Imagem':__('Imagem','convertion-visual'),
 'Botão':__('Botão','convertion-visual'),'Separador':__('Separador','convertion-visual'),'Seção':__('Seção','convertion-visual'),
 'Título atual':__('Título atual','convertion-visual'),'Conteúdo':__('Conteúdo','convertion-visual'),'Artigos':__('Artigos','convertion-visual'),
 'Menu':__('Menu','convertion-visual'),'Caminho':__('Caminho','convertion-visual'),'Lateral':__('Lateral','convertion-visual'),'Logo':__('Logo','convertion-visual')
};
function el(parent,tag,text='',cls=''){
 const n=document.createElement(tag);n.className=cls;n.textContent=text;parent.append(n);return n;
}
function btn(parent,text,fn,cls=''){
 const n=el(parent,'button',text,cls);n.onclick=fn;return n;
}
function link(parent,text,url){const a=el(parent,'a',text);a.href=url;a.rel='noopener noreferrer';return a}
function field(parent,obj,k,label,opts,change){
 const l=el(parent,'label',label),n=el(l,opts&&typeof opts==='object'?'select':opts==='area'?'textarea':'input');
 n.id='cvx-'+k;
 if(n.tagName==='SELECT'){
 for(const [value,text] of Object.entries(Array.isArray(opts)?Object.fromEntries(opts.map(v=>[v,v||__('Padrão','convertion-visual')])):opts))n.add(new Option(text,value));
 }else if(opts&&opts!=="area")n.type=opts;
 if(opts==='checkbox')n.checked=!!obj[k];else if(obj[k]!=null)n.value=obj[k];
 n.oninput=()=>{obj[k]=opts==='checkbox'?n.checked:n.value;change?.()};return n;
}
function image(parent,obj,k,title,change){
 const preview=el(parent,'div');
 const show=()=>{
 preview.replaceChildren();
 if(!Number(obj[k]))return;
 const a=wp.media.attachment(Number(obj[k]));a.fetch().then(()=>{
 if(a.get('url')&&Number(obj[k])===Number(a.id)){
 const img=el(preview,'img');img.src=a.get('url');img.alt=title;img.style.cssText='max-width:160px;max-height:84px';
 }
 });
 };
 const n=field(parent,obj,k,sprintf( /* translators: %s: media label. */ __('%s • ID','convertion-visual'),title),'number',()=>{show();change?.()});show();
 btn(parent,__('Biblioteca de mídia','convertion-visual'),()=>{
 const frame=wp.media({title,library:{type:'image'},multiple:false});
 frame.on('select',()=>{n.value=frame.state().get('selection').first().id;n.oninput()});frame.open();
 });
}
async function send(payload){
 const r=await fetch(ajaxurl,{method:'POST',body:new URLSearchParams({action:'cvx',token:c.token,json:JSON.stringify(payload)})});
 const result=await r.json().catch(()=>null);
 if(!result?.success){alert(__('Não foi possível salvar. Confira permissões, campos, regras e páginas distintas.','convertion-visual'));throw Error(__('Gravação recusada','convertion-visual'))}
 return result.data;
}
function seo(parent,obj,label){
 const box=el(parent,'details');el(box,'summary',label);
 for(const [k,l] of Object.entries({title:__('Título SEO','convertion-visual'),description:__('Descrição','convertion-visual'),social:__('Título social','convertion-visual'),canonical:__('Canonical • URL completa','convertion-visual')}))field(box,obj,k,l);
 field(box,obj,'robots',__('Indexação','convertion-visual'),['','index','noindex']);field(box,obj,'schema',__('Dados estruturados','convertion-visual'),['','WebPage','Article','Off']);
}
root.classList.toggle('dark',c.dark==='1');
const top=el(root,'div','','bar');
link(top,__('Convertion Visual','convertion-visual'),base);el(top,'small',sprintf( /* translators: 1: editor version, 2: contract version. */ __('%1$s • Contrato %2$s','convertion-visual'),c.version,c.theme));
link(top,__('Projetos','convertion-visual'),base+'&projects=1');link(top,__('Configurar site','convertion-visual'),base+'&setup=1');
btn(top,__('Claro / escuro','convertion-visual'),async()=>{const dark=!root.classList.contains('dark');await send({op:'dark',dark});root.classList.toggle('dark',dark)});
if(Number(c.provider))el(root,'p',__('Provedor SEO detectado. Saída própria desativada.','convertion-visual'));
if(params.has('projects')){
 const box=el(root,'section','','setup');
 el(box,'h2',__('Projetos • JSON v1','convertion-visual'));
 el(box,'p',__('Selecione apenas dados deste cliente. Confira textos, links e metadados antes de compartilhar. Menus novos ficam sem posição. As configurações exigem confirmação separada.','convertion-visual'));
 const form={map:'{}'},chosen=[];
 const picker=el(box,'details');el(picker,'summary',__('Itens da exportação','convertion-visual'));
 c.items.filter(i=>['draft','publish'].includes(i.status)).forEach(i=>{
 const row=el(picker,'label'),n=el(row,'input');n.type='checkbox';n.value=i.id;chosen.push(n);row.append(' #'+i.id+' '+i.name);
 });
 field(box,form,'site',__('Incluir configurações e menus atribuídos','convertion-visual'),'checkbox');
 async function api(op,payload){
 const response=await fetch(c.api+op,{method:'POST',headers:{'X-WP-Nonce':c.nonce,'Content-Type':'application/json'},body:JSON.stringify(payload)});
 const result=await response.json();if(!response.ok)throw Error(result.message);return result;
 }
 function action(name,fn){return btn(box,name,async e=>{
 const n=e.currentTarget;n.disabled=true;
 try{await fn()}catch(err){out.textContent=err.message}finally{n.disabled=false}
 })}
 let preview='';
 action(__('Exportar JSON','convertion-visual'),async()=>{
 const data=await api('export',{ids:chosen.filter(n=>n.checked).map(n=>Number(n.value)),site:!!form.site});
 input.value=form.project=JSON.stringify(data,null,2);
 const href=URL.createObjectURL(new Blob([input.value],{type:'application/json'}));
 const a=link(box,__('Baixar JSON','convertion-visual'),href);a.download='projeto.json';out.textContent=__('Exportado. Revise antes de baixar.','convertion-visual');
 });
 const file=el(box,'input');file.type='file';file.accept='.json';
 file.onchange=async()=>{const f=file.files[0];if(!f||f.size>1048576)return alert(__('Limite de 1 MiB','convertion-visual'));input.value=form.project=await f.text()};
 const input=field(box,form,'project',__('Projeto JSON','convertion-visual'),'area');input.style.height='230px';
 field(box,form,'map',__('Mapa de imagens • {"12":34}','convertion-visual'));
 field(box,form,'update',__('Permitir atualizar rascunhos importados','convertion-visual'),'checkbox');
 const payload=()=>({project:JSON.parse(form.project),map:JSON.parse(form.map),update:!!form.update});
 action(__('Validar e comparar','convertion-visual'),async()=>{
 preview='';const r=await api('preview',payload());preview=r.preview;out.textContent=JSON.stringify(r.diff,null,2);
 });
 const out=el(box,'pre');out.style.whiteSpace='pre-wrap';out.style.overflowWrap='anywhere';
 action(__('Aplicar rascunhos','convertion-visual'),async()=>{
 if(!preview||!confirm(__('Aplicar a prévia como rascunhos e criar os menus sem atribuição?','convertion-visual')))return;
 const r=await api('apply',{...payload(),preview,confirm:'APLICAR RASCUNHOS'});preview='';
 batch.value=form.batch=r.batch;out.textContent=JSON.stringify(r,null,2);
 if(r.setup.blogname!==undefined)link(box,__('Revisar configuração após publicar as páginas','convertion-visual'),base+'&setup=1&batch='+r.batch);
 });
 const batch=field(box,form,'batch',__('ID do lote • guarde para reversão','convertion-visual'));
 action(__('Reverter lote','convertion-visual'),async()=>{
 if(!form.batch||!confirm(__('Restaurar rascunhos anteriores, enviar novos à lixeira e remover menus criados sem uso?','convertion-visual')))return;
 const r=await api('rollback',{batch:form.batch,confirm:'REVERTER '+form.batch});
 out.textContent=sprintf( /* translators: %s: batch identifier. */ __('Lote revertido %s','convertion-visual'),r.reverted);
 });
 return;
}
if(params.has('setup')){
 if(params.has('batch'))el(root,'p',__('Configurações propostas. Confira todos os campos. Salvar altera o site e não faz parte da reversão de rascunhos.','convertion-visual'));
 const s=c.settings,box=el(root,'div','','setup');
 s.locations={...s.locations};
 el(box,'h2',__('Identidade e leitura','convertion-visual'));
 field(box,s,'blogname',__('Nome','convertion-visual'));field(box,s,'blogdescription',__('Descrição','convertion-visual'));
 image(box,s,'custom_logo',__('Logo','convertion-visual'));image(box,s,'site_icon',__('Favicon','convertion-visual'));
 let pages=Object.fromEntries(c.items.filter(x=>x.type==='page'&&x.status==='publish').map(x=>[x.id,x.name]));
 field(box,s,'front',__('Início','convertion-visual'),{0:__('Últimos posts','convertion-visual'),...pages});field(box,s,'blog',__('Página de posts','convertion-visual'),{0:__('Nenhuma','convertion-visual'),...pages});
 el(box,'h2',__('Menus','convertion-visual'));link(box,__('Criar e editar menus nativos','convertion-visual'),'nav-menus.php');
 for(const [k,v] of Object.entries(c.locations))field(box,s.locations,k,v,c.menus);
 for(const [k,label] of Object.entries({all:__('Geral','convertion-visual'),page:__('Páginas','convertion-visual'),post:__('Posts','convertion-visual')})){
 s[k]={...s[k]};seo(box,s[k],sprintf( /* translators: %s: scope label. */ __('SEO • %s','convertion-visual'),label))}
 field(box,s.all,'accent',__('Cor dos botões','convertion-visual'),'color');
 btn(box,__('Salvar configuração','convertion-visual'),async()=>{if(params.has('batch')&&!confirm(__('Aplicar identidade, leitura, SEO e posições de menu ao site? Esta alteração é separada dos rascunhos.','convertion-visual')))return;await send({op:'setup',settings:s});location.href=base},'primary');return;
}
if(!type){
 const list=el(root,'div','','catalog');
 c.types.forEach((t,i)=>{
 const box=el(list,'section');el(box,'h2',[__('Páginas','convertion-visual'),__('Posts','convertion-visual'),__('Modelos','convertion-visual')][i]);
 link(box,__('＋ Criar','convertion-visual'),base+'&new='+t);
 c.items.filter(x=>x.type===t).forEach(x=>{
 const row=el(box,'article');link(row,x.name||__('Sem título','convertion-visual'),base+'&item='+x.id);
 el(row,'small','#'+x.id+' · '+x.status);
 if(x.link)link(row,__('Visualizar','convertion-visual'),x.link).target='_blank';
 if(x.native&&t!=='cvx_model')link(row,'WordPress',x.native);
 });
 });return;
}
const record={name:item?.name||''},actions=el(root,'div','','bar');
field(actions,record,'name',__('Nome','convertion-visual'));
async function save(op,copy=false){
 if(!record.name.trim())return alert(__('Informe o nome.','convertion-visual'));
 if(!copy&&item?.status==='publish'&&op==='draft'&&!confirm(__('Retirar do ar e salvar como rascunho?','convertion-visual')))return;
 const saved=await send({op,id:copy?0:id,type,name:record.name+(copy?__(' • cópia','convertion-visual'):''),data});location.href=base+'&item='+saved;
}
btn(actions,__('Rascunho','convertion-visual'),()=>save('draft'));btn(actions,__('Publicar','convertion-visual'),()=>save('publish'),'primary');
if(model)btn(actions,__('Duplicar','convertion-visual'),()=>save('draft',true));
if(item?.link)link(actions,model?__('Testar na home','convertion-visual'):__('Ver no site','convertion-visual'),item.link).target='_blank';
if(item)el(root,'p','#'+id+' • '+item.status+' • '+(model?__('Prévia na home usa a última gravação e força esta posição.','convertion-visual'):__('O conteúdo nativo é preservado.','convertion-visual')));
const work=el(root,'div','','work'),palette=el(work,'aside'),stage=el(work,'main'),props=el(work,'aside');
el(palette,'h3',__('Inserir','convertion-visual'));
function move(from,to){
 if(to<0||to>=blocks.length)return;
 blocks.splice(to,0,blocks.splice(from,1)[0]);selected=to;draw();
}
function insert(kind,i){blocks.splice(i,0,{kind,text:'',span:12,tablet:12,mobile:12});selected=i;draw()}
for(const kind of c.blocks){
 const n=btn(palette,'＋ '+(kindLabels[kind]||kind),()=>insert(kind,blocks.length));
 n.draggable=true;n.ondragstart=e=>{drag={kind};e.dataTransfer.setData('text/plain',kind)};
}
const tools=el(stage,'div','','bar'),canvas=el(stage,'div','','canvas');
for(const [d,l] of Object.entries({desktop:__('Desktop','convertion-visual'),tablet:__('Tablet','convertion-visual'),mobile:__('Celular','convertion-visual')}))btn(tools,l,()=>{device=d;draw()});
btn(tools,__('Prévia','convertion-visual'),()=>work.classList.toggle('preview'));
canvas.ondragover=e=>e.preventDefault();
canvas.ondrop=e=>{
 e.preventDefault();if(!drag)return;
 const target=e.target.closest('.cell'),i=target?Number(target.dataset.i):blocks.length;
 if(drag.kind)insert(drag.kind,i);else move(drag.i,Math.min(i,blocks.length-1));drag=null;
};
work.addEventListener('dragend',()=>drag=null);
function paint(){
 canvas.replaceChildren();canvas.style.maxWidth=({desktop:1440,tablet:760,mobile:375})[device]+'px';
 if(!blocks.length)el(canvas,'p',__('Arraste um bloco para começar.','convertion-visual'));
 blocks.forEach((b,i)=>{
 const n=el(canvas,'div','','cell'+(i===selected?' active':''));n.dataset.i=i;n.tabIndex=0;n.draggable=true;
 n.ondragstart=e=>{drag={i};e.dataTransfer.setData('text/plain',String(i))};
 n.onclick=()=>{selected=i;draw()};n.onkeydown=e=>{if(e.key==='Enter')n.click()};
 const span=Math.min(12,Math.max(1,Number(b[device==='desktop'?'span':device])||12));
 Object.assign(n.style,{gridColumn:'span '+span,color:b.color||'',backgroundColor:b.bg||'',padding:(Number(b.pad)||12)+'px',fontSize:(Number(b.size)||(['Título','Título atual'].includes(b.kind)?28:16))+'px',width:(Number(b.width)||100)+'%',opacity:b.device&&b.device!==device?'.35':'1'});
 if(b.kind==='Imagem'&&Number(b.media)){
 const a=wp.media.attachment(Number(b.media));a.fetch().then(()=>{if(a.get('url'))el(n,'img').src=a.get('url')});
 }else if(b.kind==='Separador')el(n,'hr');
 else el(n,'span',b.kind==='Título atual'?record.name:b.text||'〔'+(kindLabels[b.kind]||b.kind)+'〕',b.kind==='Botão'?'pill':'');
 });
}
function draw(){
 paint();props.replaceChildren();
 const b=blocks[selected];
 if(b){
 el(props,'h3',kindLabels[b.kind]||b.kind);btn(props,'↑',()=>move(selected,selected-1));btn(props,'↓',()=>move(selected,selected+1));
 btn(props,__('Excluir','convertion-visual'),()=>{blocks.splice(selected,1);selected=Math.max(0,selected-1);draw()});
 if(['Texto','Título','Botão','Seção'].includes(b.kind))field(props,b,'text',__('Texto','convertion-visual'),'area',paint);
 if(b.kind==='Botão')field(props,b,'url',__('Destino','convertion-visual'));
 if(b.kind==='Imagem')image(props,b,'media',__('Imagem','convertion-visual'),paint);
 if(['Lateral','Menu'].includes(b.kind))field(props,b,'media',__('Menu','convertion-visual'),c.menus);
 for(const [k,l] of Object.entries({span:__('Desktop / 12','convertion-visual'),tablet:__('Tablet / 12','convertion-visual'),mobile:__('Celular / 12','convertion-visual'),width:__('Largura %','convertion-visual'),pad:__('Espaço px','convertion-visual'),size:__('Fonte px','convertion-visual')}))field(props,b,k,l,'number',paint);
 for(const k of ['color','bg'])field(props,b,k,k==='bg'?__('Fundo','convertion-visual'):__('Cor','convertion-visual'),'color',paint);
 if(!['Título atual','Conteúdo','Artigos'].includes(b.kind))field(props,b,'device',__('Mostrar em','convertion-visual'),['','desktop','tablet','mobile'],paint);
 }
}
draw();
const settings=el(root,'div','','setup');
if(model){
 el(settings,'h2',__('Exibição','convertion-visual'));
 field(settings,data,'slot',__('Posição','convertion-visual'),c.slots);
 el(settings,'p',__('Separe por vírgula • all, front_page, home (blog), page, single, id:42, term:category:3, archive, category, tag, date, author, search, results, empty, 404','convertion-visual'));
 field(settings,data,'include',__('Incluir','convertion-visual'));field(settings,data,'exclude',__('Excluir','convertion-visual'));field(settings,data,'priority',__('Prioridade','convertion-visual'),'number');
 el(settings,'h3',__('Para a posição layout','convertion-visual'));
 field(settings,data,'sidebar',__('Lateral','convertion-visual'),['right','left','none']);field(settings,data,'width',__('Formato','convertion-visual'),['boxed','full']);field(settings,data,'columns',__('Colunas principais','convertion-visual'),'number');field(settings,data,'breadcrumb',__('Caminho','convertion-visual'),'checkbox');
}else seo(settings,data,__('SEO e compartilhamento','convertion-visual'));
if(Object.keys(c.rev).length){
 const choice={};const sel=field(settings,choice,'rev',__('Revisões','convertion-visual'),c.rev);
 btn(settings,__('Restaurar título e composição','convertion-visual'),async()=>{if(confirm(__('Restaurar a revisão selecionada?','convertion-visual'))){await send({op:'restore',id,type,rev:sel.value});location.reload()}});
}
const patch=el(settings,'details');el(patch,'summary',__('Revisar proposta de texto','convertion-visual'));
const req={};field(patch,req,'value',__('Novo texto para o bloco selecionado','convertion-visual'),'area');
btn(patch,__('Comparar','convertion-visual'),()=>{
 const b=blocks[selected];if(!b||!['Texto','Título','Botão','Seção'].includes(b.kind)||!req.value?.trim()||req.value.length>5000)return alert(__('Selecione um bloco textual e informe até 5000 caracteres.','convertion-visual'));
 if(confirm(sprintf( /* translators: 1: current text, 2: proposed text. */ __('Antes\n%1$s\n\nDepois\n%2$s\n\nAplicar ao canvas?','convertion-visual'),b.text,req.value))){b.text=req.value;draw()}
});
})();
