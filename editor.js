(()=>{
'use strict';
const c=CVX,root=document.querySelector('#cvx'),base='admin.php?page=cvx',id=Number(c.id),params=new URLSearchParams(location.search);
const item=c.items.find(p=>p.id===id),type=item?.type||params.get('new'),model=type==='cvx_model';
let data={blocks:[],priority:0,include:'all',exclude:'',slot:'hero',width:'boxed',sidebar:'right',columns:8,...c.data},blocks=data.blocks,selected=0,device='desktop',drag;
function el(parent,tag,text='',cls=''){
 const n=document.createElement(tag);n.className=cls;n.textContent=text;parent.append(n);return n;
}
function btn(parent,text,fn,cls=''){
 const n=el(parent,'button',text,cls);n.onclick=fn;return n;
}
function link(parent,text,url){const a=el(parent,'a',text);a.href=url;return a}
function field(parent,obj,k,label,opts,change){
 const l=el(parent,'label',label),n=el(l,opts&&typeof opts==='object'?'select':opts==='area'?'textarea':'input');
 n.id='cvx-'+k;
 if(n.tagName==='SELECT'){
 for(const [value,text] of Object.entries(Array.isArray(opts)?Object.fromEntries(opts.map(v=>[v,v||'Padrão'])):opts))n.add(new Option(text,value));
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
 const n=field(parent,obj,k,title+' • ID','number',()=>{show();change?.()});show();
 btn(parent,'Biblioteca de mídia',()=>{
 const frame=wp.media({title,library:{type:'image'},multiple:false});
 frame.on('select',()=>{n.value=frame.state().get('selection').first().id;n.oninput()});frame.open();
 });
}
async function send(payload){
 const r=await fetch(ajaxurl,{method:'POST',body:new URLSearchParams({action:'cvx',token:c.token,json:JSON.stringify(payload)})});
 const result=await r.json().catch(()=>null);
 if(!result?.success){alert('Não foi possível salvar. Confira permissões, campos, regras e páginas distintas.');throw Error('Gravação recusada')}
 return result.data;
}
function seo(parent,obj,label){
 const box=el(parent,'details');el(box,'summary',label);
 for(const [k,l] of Object.entries({title:'Título SEO',description:'Descrição',social:'Título social',canonical:'Canonical • URL completa'}))field(box,obj,k,l);
 field(box,obj,'robots','Indexação',['','index','noindex']);field(box,obj,'schema','Dados estruturados',['','WebPage','Article','Off']);
}
root.classList.toggle('dark',c.dark==='1');
const top=el(root,'div','','bar');
link(top,'Convertion Visual',base);el(top,'small',c.version+' • Contrato '+c.theme);
link(top,'Projetos',base+'&projects=1');link(top,'Configurar site',base+'&setup=1');
btn(top,'Claro / escuro',async()=>{const dark=!root.classList.contains('dark');await send({op:'dark',dark});root.classList.toggle('dark',dark)});
if(Number(c.provider))el(root,'p','Provedor SEO detectado. Saída própria desativada.');
if(params.has('projects')){
 const box=el(root,'section','','setup');
 el(box,'h2','Projetos • JSON v1');
 el(box,'p','Selecione apenas dados deste cliente. Confira textos, links e metadados antes de compartilhar. Menus novos ficam sem posição. As configurações exigem confirmação separada.');
 const form={map:'{}'},chosen=[];
 const picker=el(box,'details');el(picker,'summary','Itens da exportação');
 c.items.filter(i=>['draft','publish'].includes(i.status)).forEach(i=>{
 const row=el(picker,'label'),n=el(row,'input');n.type='checkbox';n.value=i.id;chosen.push(n);row.append(' #'+i.id+' '+i.name);
 });
 field(box,form,'site','Incluir configurações e menus atribuídos','checkbox');
 async function api(op,payload){
 const response=await fetch(c.api+op,{method:'POST',headers:{'X-WP-Nonce':c.nonce,'Content-Type':'application/json'},body:JSON.stringify(payload)});
 const result=await response.json();if(!response.ok)throw Error(result.message);return result;
 }
 function action(name,fn){return btn(box,name,async e=>{
 const n=e.currentTarget;n.disabled=true;
 try{await fn()}catch(err){out.textContent=err.message}finally{n.disabled=false}
 })}
 let preview='';
 action('Exportar JSON',async()=>{
 const data=await api('export',{ids:chosen.filter(n=>n.checked).map(n=>Number(n.value)),site:!!form.site});
 input.value=form.project=JSON.stringify(data,null,2);
 const href=URL.createObjectURL(new Blob([input.value],{type:'application/json'}));
 const a=link(box,'Baixar JSON',href);a.download='projeto.json';out.textContent='Exportado. Revise antes de baixar.';
 });
 const file=el(box,'input');file.type='file';file.accept='.json';
 file.onchange=async()=>{const f=file.files[0];if(!f||f.size>1048576)return alert('Limite de 1 MiB');input.value=form.project=await f.text()};
 const input=field(box,form,'project','Projeto JSON','area');input.style.height='230px';
 field(box,form,'map','Mapa de imagens • {"12":34}');
 field(box,form,'update','Permitir atualizar rascunhos importados','checkbox');
 const payload=()=>({project:JSON.parse(form.project),map:JSON.parse(form.map),update:!!form.update});
 action('Validar e comparar',async()=>{
 preview='';const r=await api('preview',payload());preview=r.preview;out.textContent=JSON.stringify(r.diff,null,2);
 });
 const out=el(box,'pre');out.style.whiteSpace='pre-wrap';out.style.overflowWrap='anywhere';
 action('Aplicar rascunhos',async()=>{
 if(!preview||!confirm('Aplicar a prévia como rascunhos e criar os menus sem atribuição?'))return;
 const r=await api('apply',{...payload(),preview,confirm:'APLICAR RASCUNHOS'});preview='';
 batch.value=form.batch=r.batch;out.textContent=JSON.stringify(r,null,2);
 if(r.setup.blogname!==undefined)link(box,'Revisar configuração após publicar as páginas',base+'&setup=1&batch='+r.batch);
 });
 const batch=field(box,form,'batch','ID do lote • guarde para reversão');
 action('Reverter lote',async()=>{
 if(!form.batch||!confirm('Restaurar rascunhos anteriores, enviar novos à lixeira e remover menus criados sem uso?'))return;
 const r=await api('rollback',{batch:form.batch,confirm:'REVERTER '+form.batch});
 out.textContent='Lote revertido '+r.reverted;
 });
 return;
}
if(params.has('setup')){
 if(params.has('batch'))el(root,'p','Configurações propostas. Confira todos os campos. Salvar altera o site e não faz parte da reversão de rascunhos.');
 const s=c.settings,box=el(root,'div','','setup');
 s.locations={...s.locations};
 el(box,'h2','Identidade e leitura');
 field(box,s,'blogname','Nome');field(box,s,'blogdescription','Descrição');
 image(box,s,'custom_logo','Logo');image(box,s,'site_icon','Favicon');
 let pages=Object.fromEntries(c.items.filter(x=>x.type==='page'&&x.status==='publish').map(x=>[x.id,x.name]));
 field(box,s,'front','Início',{0:'Últimos posts',...pages});field(box,s,'blog','Página de posts',{0:'Nenhuma',...pages});
 el(box,'h2','Menus');link(box,'Criar e editar menus nativos','nav-menus.php');
 for(const [k,v] of Object.entries(c.locations))field(box,s.locations,k,v,c.menus);
 for(const [k,label] of Object.entries({all:'Geral',page:'Páginas',post:'Posts'})){
 s[k]={...s[k]};seo(box,s[k],'SEO • '+label)}
 field(box,s.all,'accent','Cor dos botões','color');
 btn(box,'Salvar configuração',async()=>{if(params.has('batch')&&!confirm('Aplicar identidade, leitura, SEO e posições de menu ao site? Esta alteração é separada dos rascunhos.'))return;await send({op:'setup',settings:s});location.href=base},'primary');return;
}
if(!type){
 const list=el(root,'div','','catalog');
 c.types.forEach((t,i)=>{
 const box=el(list,'section');el(box,'h2',['Páginas','Posts','Modelos'][i]);
 link(box,'＋ Criar',base+'&new='+t);
 c.items.filter(x=>x.type===t).forEach(x=>{
 const row=el(box,'article');link(row,x.name||'Sem título',base+'&item='+x.id);
 el(row,'small','#'+x.id+' · '+x.status);
 if(x.link)link(row,'Visualizar',x.link).target='_blank';
 if(x.native&&t!=='cvx_model')link(row,'WordPress',x.native);
 });
 });return;
}
const record={name:item?.name||''},actions=el(root,'div','','bar');
field(actions,record,'name','Nome');
async function save(op,copy=false){
 if(!record.name.trim())return alert('Informe o nome.');
 if(!copy&&item?.status==='publish'&&op==='draft'&&!confirm('Retirar do ar e salvar como rascunho?'))return;
 const saved=await send({op,id:copy?0:id,type,name:record.name+(copy?' • cópia':''),data});location.href=base+'&item='+saved;
}
btn(actions,'Rascunho',()=>save('draft'));btn(actions,'Publicar',()=>save('publish'),'primary');
if(model)btn(actions,'Duplicar',()=>save('draft',true));
if(item?.link)link(actions,model?'Testar na home':'Ver no site',item.link).target='_blank';
if(item)el(root,'p','#'+id+' • '+item.status+' • '+(model?'Prévia na home usa a última gravação e força esta posição.':'O conteúdo nativo é preservado.'));
const work=el(root,'div','','work'),palette=el(work,'aside'),stage=el(work,'main'),props=el(work,'aside');
el(palette,'h3','Inserir');
function move(from,to){
 if(to<0||to>=blocks.length)return;
 blocks.splice(to,0,blocks.splice(from,1)[0]);selected=to;draw();
}
function insert(kind,i){blocks.splice(i,0,{kind,text:'',span:12,tablet:12,mobile:12});selected=i;draw()}
for(const kind of c.blocks){
 const n=btn(palette,'＋ '+kind,()=>insert(kind,blocks.length));
 n.draggable=true;n.ondragstart=e=>{drag={kind};e.dataTransfer.setData('text/plain',kind)};
}
const tools=el(stage,'div','','bar'),canvas=el(stage,'div','','canvas');
for(const [d,l] of Object.entries({desktop:'Desktop',tablet:'Tablet',mobile:'Celular'}))btn(tools,l,()=>{device=d;draw()});
btn(tools,'Prévia',()=>work.classList.toggle('preview'));
canvas.ondragover=e=>e.preventDefault();
canvas.ondrop=e=>{
 e.preventDefault();if(!drag)return;
 const target=e.target.closest('.cell'),i=target?Number(target.dataset.i):blocks.length;
 if(drag.kind)insert(drag.kind,i);else move(drag.i,Math.min(i,blocks.length-1));drag=null;
};
work.addEventListener('dragend',()=>drag=null);
function paint(){
 canvas.replaceChildren();canvas.style.maxWidth=({desktop:1440,tablet:760,mobile:375})[device]+'px';
 if(!blocks.length)el(canvas,'p','Arraste um bloco para começar.');
 blocks.forEach((b,i)=>{
 const n=el(canvas,'div','','cell'+(i===selected?' active':''));n.dataset.i=i;n.tabIndex=0;n.draggable=true;
 n.ondragstart=e=>{drag={i};e.dataTransfer.setData('text/plain',String(i))};
 n.onclick=()=>{selected=i;draw()};n.onkeydown=e=>{if(e.key==='Enter')n.click()};
 const span=Math.min(12,Math.max(1,Number(b[device==='desktop'?'span':device])||12));
 Object.assign(n.style,{gridColumn:'span '+span,color:b.color||'',backgroundColor:b.bg||'',padding:(Number(b.pad)||12)+'px',fontSize:(Number(b.size)||(['Título','Título atual'].includes(b.kind)?28:16))+'px',width:(Number(b.width)||100)+'%',opacity:b.device&&b.device!==device?'.35':'1'});
 if(b.kind==='Imagem'&&Number(b.media)){
 const a=wp.media.attachment(Number(b.media));a.fetch().then(()=>{if(a.get('url'))el(n,'img').src=a.get('url')});
 }else if(b.kind==='Separador')el(n,'hr');
 else el(n,'span',b.kind==='Título atual'?record.name:b.text||'〔'+b.kind+'〕',b.kind==='Botão'?'pill':'');
 });
}
function draw(){
 paint();props.replaceChildren();
 const b=blocks[selected];
 if(b){
 el(props,'h3',b.kind);btn(props,'↑',()=>move(selected,selected-1));btn(props,'↓',()=>move(selected,selected+1));
 btn(props,'Excluir',()=>{blocks.splice(selected,1);selected=Math.max(0,selected-1);draw()});
 if(['Texto','Título','Botão','Seção'].includes(b.kind))field(props,b,'text','Texto','area',paint);
 if(b.kind==='Botão')field(props,b,'url','Destino');
 if(b.kind==='Imagem')image(props,b,'media','Imagem',paint);
 if(['Lateral','Menu'].includes(b.kind))field(props,b,'media','Menu',c.menus);
 for(const [k,l] of Object.entries({span:'Desktop / 12',tablet:'Tablet / 12',mobile:'Celular / 12',width:'Largura %',pad:'Espaço px',size:'Fonte px'}))field(props,b,k,l,'number',paint);
 for(const k of ['color','bg'])field(props,b,k,k==='bg'?'Fundo':'Cor','color',paint);
 if(!['Título atual','Conteúdo','Artigos'].includes(b.kind))field(props,b,'device','Mostrar em',['','desktop','tablet','mobile'],paint);
 }
}
draw();
const settings=el(root,'div','','setup');
if(model){
 el(settings,'h2','Exibição');
 field(settings,data,'slot','Posição',c.slots);
 el(settings,'p','Separe por vírgula • all, front_page, home (blog), page, single, id:42, term:category:3, archive, category, tag, date, author, search, results, empty, 404');
 field(settings,data,'include','Incluir');field(settings,data,'exclude','Excluir');field(settings,data,'priority','Prioridade','number');
 el(settings,'h3','Para a posição layout');
 field(settings,data,'sidebar','Lateral',['right','left','none']);field(settings,data,'width','Formato',['boxed','full']);field(settings,data,'columns','Colunas principais','number');field(settings,data,'breadcrumb','Caminho','checkbox');
}else seo(settings,data,'SEO e compartilhamento');
if(Object.keys(c.rev).length){
 const choice={};const sel=field(settings,choice,'rev','Revisões',c.rev);
 btn(settings,'Restaurar título e composição',async()=>{if(confirm('Restaurar a revisão selecionada?')){await send({op:'restore',id,type,rev:sel.value});location.reload()}});
}
const patch=el(settings,'details');el(patch,'summary','Revisar proposta de texto');
const req={};field(patch,req,'value','Novo texto para o bloco selecionado','area');
btn(patch,'Comparar',()=>{
 const b=blocks[selected];if(!b||!['Texto','Título','Botão','Seção'].includes(b.kind)||!req.value?.trim()||req.value.length>5000)return alert('Selecione um bloco textual e informe até 5000 caracteres.');
 if(confirm('Antes\n'+b.text+'\n\nDepois\n'+req.value+'\n\nAplicar ao canvas?')){b.text=req.value;draw()}
});
})();
