(function ($) {
'use strict';
const root = document.querySelector('#bp-canvas');
if (!root) return;
const config = JSON.parse(root.dataset.config);
const model = config.model, blocks = model.blocks;
const names = {spacer:'Espaciado',close:'Cierre',layout:'Distribución',motion:'Movimientos',text:'Texto',button:'Botón',image:'Imagen',overlay:'Fondo',paper:'Fondo del popup'};
const el = (tag, cls, text) => {
 const node = document.createElement(tag);
 node.className = cls || '';
 if (text !== undefined) node.textContent = text;
 return node;
};
const button = (text, fn, cls) => {
 const node = el('button',cls,text);
 node.type = 'button';
 node.onclick = fn;
 return node;
};
root.innerHTML = '<header><strong class="bp-signature"><i aria-hidden="true"></i>Belle<b>Popups</b></strong><input aria-label="Nombre del popup" placeholder="Mi popup"><span role="status"></span><select aria-label="Estado"><option value="draft">Desactivado</option><option value="active">Activo</option><option value="paused">Pausado</option></select><button class="bpc-save">Guardar</button></header><aside><button class="bpc-add" type="button" aria-expanded="false"><span>Agregar</span></button><div class="bpc-tools"></div></aside><main><nav></nav><div class="bpc-stage"><div class="bpc-popup"><div class="bpc-flow"></div><span class="bpc-x">×</span></div></div></main>';
const find = s=>root.querySelector(s);
const tools=find('aside div'), stage=find('main .bpc-stage'), flow=find('.bpc-flow'), nav=find('nav'), title=find('header input'), status=find('header select'), note=find('header span');
let selected=null, mode=blocks.length?'':'menu', dirty=false, revision=0, saving=false;
const live=el('a','bpc-live','Vista previa');
live.target='_blank';live.rel='noopener';live.title='Abrir el último diseño guardado';
function previewLink(url){live.hidden=!url;live.href=url||'';}
note.after(live);previewLink(config.preview);
title.value=config.title;
status.value=config.status;
status.remove();
const state=el('span','bpc-state');
note.before(state);
const showState=()=>{state.textContent=status.selectedOptions[0].textContent;state.dataset.state=status.value;};
showState();
const rules=config.rules;
function displayPanel(){
 const select=(label,key,options)=>{
  const wrap=el('label','',label), control=el('select');
  for(const [id,text] of Object.entries(options))control.add(new Option(text,id));
  control.value=rules[key];
  control.onchange=()=>{if(key==='display_scope'&&control.value!==rules.display_scope)rules.page_ids=[];rules[key]=control.value;change();panel('rules');};
  wrap.append(control);tools.append(wrap);
 };
 tools.append(button('‹  Volver al diseño',()=>panel(),'bpc-back'),el('h2','','Dónde'));
 select('Ubicación','display_scope',{sitewide:'Toda la web',front_page:'Solo la portada',specific_pages:'Páginas concretas',except_pages:'Toda la web excepto…'});
 if(['specific_pages','except_pages'].includes(rules.display_scope)){
  if(rules.display_scope==='except_pages')tools.append(el('small','','Selecciona las páginas que quieres excluir.'));
  const filter=el('input');filter.type='search';filter.placeholder='Buscar páginas o entradas';
  const list=el('div','bpc-pages');
  function renderPages(rows){
  list.replaceChildren();
  for(const [id,group,name] of rows){
   const row=el('label'), box=el('input');box.type='checkbox';box.checked=rules.page_ids.includes(id);
   box.onchange=()=>{rules.page_ids=box.checked?[...rules.page_ids,id]:rules.page_ids.filter(x=>x!==id);change();};
   row.append(box,group+' · '+name);list.append(row);
  }
  }
  renderPages(config.locations);
  let timer;
  filter.oninput=()=>{
   clearTimeout(timer);
   const term=filter.value.trim();
   renderPages(config.locations.filter(row=>row.join(' ').toLowerCase().includes(term.toLowerCase())));
   if(!term)return;
   timer=setTimeout(async()=>{
    if(!list.isConnected)return;
    try{
     const body=new URLSearchParams({action:'bellepopups_find_pages',nonce:config.nonce,query:term});
     const response=await fetch(window.ajaxurl,{method:'POST',body});
     const result=await response.json();
     if(!list.isConnected||filter.value.trim()!==term)return;
     if(!result.success)throw Error();
     for(const row of result.data)if(!config.locations.some(x=>x[0]===row[0]))config.locations.push(row);
     renderPages(result.data);
     if(!result.data.length)list.append(el('p','','Sin resultados'));
     if(result.data.length===50)list.append(el('p','','Primeros 50 resultados. Concreta la búsqueda.'));
    }catch{if(list.isConnected&&filter.value.trim()===term)list.append(el('p','','Búsqueda incompleta. Inténtalo otra vez.'));}
   },350);
  };
  tools.append(filter,list);
 }
 select('Dispositivos','device_scope',{all:'Todos',desktop:'Escritorio y tableta',mobile:'Solo móvil'});
 tools.append(el('h2','','Cuándo'));
 select('Mostrar','trigger_type',{on_load:'Al cargar la página',after_delay:'Tras unos segundos',on_scroll:'Al hacer scroll',on_click:'Al pulsar un botón o enlace'});
 if(rules.trigger_type==='after_delay')field('Segundos',rules,'delay_seconds','range',0,60);
 if(rules.trigger_type==='on_scroll'){
  field('Porcentaje',rules,'scroll_percent','range',10,90);
  tools.append(el('small','','Solo se mostrará en páginas con desplazamiento vertical.'));
 }
 if(rules.trigger_type==='on_click'){
  const code='bellepopups-'+config.id;
  tools.append(el('p','','Pega este enlace en el botón de Divi o WordPress.'));
  const url=el('input');url.readOnly=true;url.value='#'+code;url.setAttribute('aria-label','Enlace para abrir el popup');url.onclick=()=>url.select();
  tools.append(url,button('Copiar enlace',async()=>{
   try{await navigator.clipboard.writeText(url.value);note.textContent='Enlace copiado';}
   catch{url.focus();url.select();note.textContent='Pulsa Ctrl+C para copiar';}
  },'bpc-choice'),el('small','','También puedes usar la clase CSS '+code+'. Se abre con cada clic.'));
 }else{
 select('Frecuencia','frequency_type',{always:'En cada visita',session:'Una vez por sesión',days:'Cada varios días'});
 if(rules.frequency_type==='days')field('Días',rules,'frequency_days','range',1,365);
 }
 const dates=el('details');dates.append(el('summary','','Fechas opcionales'));
 for(const [key,label] of [['start_date','Desde'],['end_date','Hasta']]){
  field(label,rules,key,'date');dates.append(tools.lastChild);
 }
 dates.open=!!(rules.start_date||rules.end_date);
 tools.append(dates,el('h2','','Estado'),status);
}

const undo=button('Deshacer',()=>travel(past,future)),redo=button('Rehacer',()=>travel(future,past));
const duplicate=button('Duplicar popup',()=>submit('duplicate'));
live.after(undo,redo,duplicate);
const capture=()=>JSON.stringify({model,rules,title:title.value,status:status.value});
let past=[],future=[],current=capture(),lastField=null;
function buttons(){
 undo.disabled=!past.length;redo.disabled=!future.length;
 const active=config.status==='active';
 const primary=find('.bpc-save');
 const empty=!blocks.some(item=>item.kind!=='spacer');
 duplicate.hidden=!Number(config.id);
 primary.disabled=duplicate.disabled=pendingSave.disabled=saving||empty;
 primary.title=empty?'Añade una imagen, un texto o un botón para guardar.':'';
 primary.textContent=mode!=='rules'?(active?'Guardar borrador':'Guardar'):
  status.value==='active'?(active?'Publicar cambios':'Activar popup'):(active?'Aplicar y desactivar':'Guardar ajustes');
 if(mode==='rules'&&active&&status.value==='paused')primary.textContent='Aplicar y pausar';
 pendingSave.hidden=!(mode==='rules'&&active);
}
const pendingSave=button('Guardar borrador',()=>submit('save'),'bpc-draft');
find('aside').append(pendingSave);
function change(event){
 const field=event?.target||null;
 if(!field||field!==lastField){past.push(current);if(past.length>80)past.shift();}
 lastField=field;current=capture();future=[];buttons();
 dirty=true;revision++;note.textContent='Sin guardar';
}
function travel(from,to){
 if(!from.length)return;
 to.push(current);current=from.pop();lastField=null;
 const saved=JSON.parse(current);
 blocks.splice(0,blocks.length,...saved.model.blocks);
 Object.assign(model,saved.model,{blocks});Object.assign(rules,saved.rules);
 title.value=saved.title;status.value=saved.status;revision++;dirty=true;note.textContent='Sin guardar';
 previousOverflow=excessiveViews();panel(mode==='rules'?'rules':'menu');
}
root.addEventListener('change',()=>{lastField=null;});
root.addEventListener('focusout',()=>{lastField=null;});
document.addEventListener('keydown',e=>{
 if(!(e.ctrlKey||e.metaKey)||e.target.closest('input,textarea,select,[contenteditable=true],.media-modal'))return;
 const k=e.key.toLowerCase();if(k!=='z'&&k!=='y')return;
 e.preventDefault();(e.shiftKey||k==='y'?redo:undo).click();
});
if(config.pending)note.textContent='Borrador pendiente';
title.oninput=status.onchange=change;
window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
// Each desktop column reorders only its own slots in the shared mobile sequence.
const widths={mobile:'width',tablet:'tabletWidth',desktop:'desktopWidth'};
const alignment=b=>b.kind!=='image'?stage.dataset.device+'Align':'align';
const sizes={mobile:'size',desktop:'desktopSize',tablet:'tabletSize'};
const devices={mobile:'Móvil',desktop:'Escritorio',tablet:'Tableta'};
function imageLayout(device){
 return device==='mobile'?'stack':model[device+'Side']||model.side||'left';
}
function column(b){
 return imageLayout(stage.dataset.device)==='stack'?'all':b.kind==='image'?'media':'copy';
}
function peers(b){return blocks.filter(x=>column(x)===column(b));}
const heightHint=el('div','bpc-height-hint');
heightHint.setAttribute('role','status');
heightHint.hidden=true;
tools.after(heightHint);
const bounds={mobile:[312,844],tablet:[599.04,1024],desktop:[780,900]};
function checkHeight(){
 const device=stage.dataset.device;
 const popup=find('.bpc-popup');
 if(!device||!stage.clientHeight)return;
 popup.style.setProperty('--design-zoom',1);
 const natural=flow.offsetHeight;
 const limit=Math.floor(bounds[device][1]*.86);
 const scale=Math.min(1,stage.clientWidth/({mobile:390,tablet:768,desktop:860}[device]),
  Math.min(limit,stage.clientHeight*.86)/Math.max(1,natural),stage.clientHeight/(natural+92));
 popup.style.setProperty('--design-zoom',scale);
 if(limitTimer)return;
 heightHint.hidden=natural<=limit;
 if(!heightHint.hidden)heightHint.textContent=devices[device]+' · '+natural+' / '+limit+' px. Reduce texto, imagen o espacios antes de activar.';
}
function excessiveViews(){
 const bad=[];
 for(const [device,[width,height]] of Object.entries(bounds)){

  const sample=stage.cloneNode(false),paper=el('div','bpc-popup'),body=el('div','bpc-flow');
  sample.dataset.device=device;
  sample.inert=true;
  sample.style.cssText='position:fixed;left:-20000px;top:0;visibility:hidden;width:900px;height:1100px';
  paper.style.setProperty('--design-width',width+'px');
  paper.append(body);sample.append(paper);root.append(sample);
  try{
   preview(sample,body);
   const excess=Math.max(0,body.offsetHeight-Math.floor(height*.86),body.scrollWidth-body.clientWidth-1);
   if(excess>0)bad.push({device,excess});
  }finally{sample.remove();}
 }
 return bad;
}
// Previously saved oversized designs can be reduced without discarding their contents.
let previousOverflow=[];
let limitTimer;
function fitsChange(report=true){
 const next=excessiveViews();
 const worse=next.filter(x=>x.excess>(previousOverflow.find(p=>p.device===x.device)?.excess||0));
 if(worse.length){
  if(report){
   clearTimeout(limitTimer);
   heightHint.hidden=false;
   heightHint.textContent='Altura máxima en '+worse.map(x=>devices[x.device]).join(', ')+'. Reduce otro elemento para hacer sitio.';
   limitTimer=setTimeout(()=>{limitTimer=null;checkHeight();},3500);
  }
  return false;
 }
 clearTimeout(limitTimer);limitTimer=null;
 previousOverflow=next;
 return true;
}
function addSpace(after){
 const spacer={kind:'spacer',mobileSpace:12,tabletSpace:12,desktopSpace:12};
 const wasManual=model.manualSpace;model.manualSpace=true;
 blocks.splice(after?blocks.indexOf(after)+1:blocks.length,0,spacer);
 if(!fitsChange()){blocks.splice(blocks.indexOf(spacer),1);model.manualSpace=wasManual;return;}
 change();panel('spacer',spacer);
}
function allowBlock(kind){
 if(blocks.filter(x=>x.kind!=='spacer').length>=6 || (kind==='text'&&blocks.filter(x=>x.kind==='text').length>=4)){
  let hint=tools.querySelector('.bpc-limit');
  if(!hint){hint=el('div','bpc-limit');hint.setAttribute('role','status');tools.prepend(hint)}
  hint.textContent='Máximo 6 elementos y 4 textos por popup.';tools.scrollTop=0;return false;
 }
 return true;
}
function preview(stage=root.querySelector('main .bpc-stage'),flow=stage.querySelector('.bpc-flow')){
 const column=b=>imageLayout(stage.dataset.device)==='stack'?'all':b.kind==='image'?'media':'copy';
 stage.style.backgroundColor=model.overlay+Math.round(model.opacity*255/100).toString(16).padStart(2,'0');
 stage.style.setProperty('--paper',model.paper);
 stage.style.setProperty('--bpc-x-color',model.closeColor||'#404040');
 stage.style.setProperty('--bpc-x-size',(model.closeSize||24)+'px');
 stage.style.setProperty('--bpc-radius',model.radius+'px');
 const spacing=model[stage.dataset.device];
 flow.dataset.side=imageLayout(stage.dataset.device);
 flow.classList.toggle('bpc-photo-row',flow.dataset.side!=='stack' && blocks.some(b=>b.kind==='image')); 
 flow.classList.toggle('bpc-has-photo',blocks.some(b=>b.kind==='image'));
 flow.classList.toggle('bpc-tight',!!model.manualSpace);
 for(const k of ['pad','gap','ratio'])flow.style.setProperty('--bpc-'+k,spacing[k]+(k==='ratio'?'':'px'));


 flow.replaceChildren();
 const columns={};
 for(const key of ['all','media','copy']){
  if(!blocks.some(b=>column(b)===key))continue;
  columns[key]=el('div','bpc-stack bpc-'+key);
  flow.append(columns[key]);
 }
 flow.classList.toggle('bpc-blank',!blocks.length);
 blocks.forEach((b,i)=>{
  const item=el('div','bpc-item'+(selected===b?' current':''));
  item.dataset.index=i;item.dataset.kind=b.kind;
  item.tabIndex=0;
  item.role='button';
  item.setAttribute('aria-label',names[b.kind]+' '+(i+1)+'. Editar o arrastrar');
  if(b.kind==='spacer'){
   item.classList.add('bpc-spacer');
   item.style.height=b[stage.dataset.device+'Space']+'px';
  }else{
  Object.assign(item.style,{fontSize:(b[sizes[stage.dataset.device]]??b.size)+'px',color:b.color,fontWeight:String(b.weight),textAlign:b[b.kind==='image'?'align':stage.dataset.device+'Align']??b.align});
  if(b.kind==='text'){item.classList.add('bpc-text');item.style.lineHeight=String((b.lineHeight??135)/100);}
  if(b.kind==='image'){
   if(b.src){
    const img=el('img');
    if(b.intrinsicWidth && b.intrinsicHeight){
     img.width=b.intrinsicWidth;img.height=b.intrinsicHeight;
    }
    frameImage(img,b,stage.dataset.device);if(!stage.inert){img.onload=checkHeight;img.src=b.src;}
    else if(b.intrinsicWidth&&b.intrinsicHeight){img.style.aspectRatio=img.style.aspectRatio||b.intrinsicWidth+'/'+b.intrinsicHeight;img.style.height='auto';}
    else {img.src=b.src;}
    img.alt=b.alt||''; img.draggable=false; img.style.width=b[widths[stage.dataset.device]]+'%'; decorateImage(img,b); item.append(img);
   } else item.append(el('span','bpc-placeholder','Seleccionar imagen'));
  }else if(b.kind==='button'){
   const link=el('span','bpc-link',b.text||'Botón'); Object.assign(link.style,{background:b.bg,borderRadius:b.round+'px',padding:b.padY+'px '+b.padX+'px'});item.append(link);
  }else item.textContent=b.text?(b.text.endsWith('\n')?b.text+'\u200b':b.text):'Texto';
  }
  item.onclick=()=>panel(b.kind,b);
  if(selected===b&&peers(b).length>1){
   const grip=el('span','bpc-grip','⠿');grip.setAttribute('aria-hidden','true');item.append(grip);
  }
  item.onkeydown=e=>{
   if(e.key==='Enter'||e.key===' '){e.preventDefault();item.click();tools.querySelector('input,textarea,select,.bpc-choice')?.focus();}
   if(e.altKey&&['ArrowUp','ArrowDown'].includes(e.key)){
    e.preventDefault();selected=b;mode=b.kind;move(e.key==='ArrowUp'?-1:1);find('.current')?.focus();
   }
  };
  columns[column(b)].append(item);
 });
 if(stage.dataset.device==='desktop')flow.closest('.bpc-popup').style.setProperty('--design-width',window.bellePopupsDesktopWidth(flow)+'px');
 if(!stage.inert)requestAnimationFrame(checkHeight);
}
// Use viewport coordinates so reordering also works in a scaled preview.
flow.addEventListener('pointerdown',event=>{
 const item=event.target.closest('.bpc-item');
 if(!item||event.button!==0||!event.isPrimary)return;
 if(event.pointerType==='touch'&&!event.target.closest('.bpc-grip'))return;
 const stack=item.parentElement,items=Array.from(stack.children);
 if(items.length<2)return;
 const from=items.indexOf(item),slots=items.map(x=>Number(x.dataset.index));
 const b=blocks[slots[from]],pointer=event.pointerId;
 let to=from,dragging=false;
 function drag(e){
  if(e.pointerId!==pointer)return;
  if(!dragging&&Math.abs(e.clientY-event.clientY)<5)return;
  dragging=true;item.classList.add('bpc-moving');
  let index=0;
  for(const other of items){
   other.classList.remove('bpc-before','bpc-after');
   if(other===item)continue;
   const r=other.getBoundingClientRect();
   if(e.clientY>r.top+r.height/2)index++;
  }
  to=index;
  if(to!==from)items[to].classList.add(to<from?'bpc-before':'bpc-after');
 }
 function finish(e){
  if(e.pointerId!==pointer)return;
  item.removeEventListener('pointermove',drag);
  item.removeEventListener('pointerup',finish);
  item.removeEventListener('lostpointercapture',finish);
  items.forEach(el=>el.classList.remove('bpc-moving','bpc-before','bpc-after'));
  if(!dragging||e.type!=='pointerup'||to===from)return;
  const order=slots.map(i=>blocks[i]);order.splice(from,1);order.splice(to,0,b);
  slots.forEach((slot,i)=>blocks[slot]=order[i]);
  change();panel(b.kind,b);
 }
 item.setPointerCapture(pointer);
 item.addEventListener('pointermove',drag);
 item.addEventListener('pointerup',finish);
 item.addEventListener('lostpointercapture',finish);
});
function field(label,obj,key,type,min,max){
 const wrap=el('label','',label);
 const input=el(type==='textarea'?'textarea':type==='align'?'select':'input');
 if(type==='align') ['Izquierda','Centro','Derecha'].forEach((v,i)=>input.add(new Option(v,['left','center','right'][i])));
 else if(type!=='textarea') input.type=type;
 if(type==='range'){input.min=min;input.max=max;input.step=key==='weight'?100:key.endsWith('Ms')?50:1;}
 const value=el('small');
 if(type==='checkbox')input.checked=obj[key];else input.value=type==='align'?(obj[key]??obj.align):obj[key];
 const limit=key==='text'?(obj.kind==='button'?30:150):0;
 let accepted=input.value;
 function show(){
  if(limit){
   const length=Array.from(input.value).length;
   value.textContent=length+' / '+limit;
   value.classList.toggle('bpc-near-limit',length>=limit*0.9);
   input.title='Máximo '+limit+' caracteres';
   return;
  }
  value.textContent=type==='range'?obj[key]+(key.endsWith('Ms')?' ms':key.endsWith('Space')?' px':(['borderWidth','shadowBlur','shadowX','shadowY','closeSize','radius','round','pad','gap','padX','padY'].includes(key)||Object.values(sizes).includes(key))?' px':['frequency_days','delay_seconds','weight'].includes(key)?'':' %'):type==='color'?obj[key]:'';}
 show();
 input.oninput=()=>{
  if(limit){
   if(Array.from(input.value).length>Math.max(limit,Array.from(accepted).length)){
    input.value=accepted;show();value.textContent+=' · Máximo '+limit;return;
   }
  }
  const prior=obj[key];
  obj[key]=type==='range'?Number(input.value):type==='checkbox'?input.checked:input.value;
  if(obj!==rules && (limit||type==='range'||type==='align'||type==='checkbox')&&!fitsChange()){
   const wanted=obj[key];
   obj[key]=prior;
   if(type==='range'&&Number.isFinite(prior)&&prior!==wanted){
    const step=Number(input.step)||1;
    let low=0,high=Math.ceil(Math.abs(wanted-prior)/step);
    while(high-low>1){
     const n=Math.floor((high+low)/2);
     obj[key]=prior+Math.sign(wanted-prior)*step*n;
     if(excessiveViews().every(x=>x.excess<=(previousOverflow.find(p=>p.device===x.device)?.excess||0)))low=n;else high=n;
    }
    obj[key]=prior+Math.sign(wanted-prior)*step*low;
    input.value=obj[key];
   }else if(type==='checkbox')input.checked=prior;
   else if(limit){
    const pos=input.selectionStart,delta=input.value.length-accepted.length;
    input.value=accepted;
    if(pos!==null)input.setSelectionRange(Math.max(0,pos-delta),Math.max(0,pos-delta));
   }else input.value=prior;
   if(prior===obj[key]){show();return;}
  }
  if(limit)accepted=input.value;
  show();change({target:input});
  if(obj.kind==='image'&&(key==='radius'||Object.hasOwnProperty.call(imageDefaults,key))){
   const photo=flow.querySelector('.current img');
   if(photo){decorateImage(photo,obj);requestAnimationFrame(checkHeight);return;}
  }
  preview();
 };
 wrap.append(value,input);tools.append(wrap);return input;
}
function move(delta){
 const i=blocks.indexOf(selected);
 const group=peers(selected);
 const j=blocks.indexOf(group[group.indexOf(selected)+delta]);
 if(j<0)return;
 [blocks[i],blocks[j]]=[blocks[j],blocks[i]];
 change();panel(mode,selected);
}
function motionPanel(){
 const popup=find('.bpc-popup');
 for(const key of ['entry','exit']){
  const exit=key==='exit',label=exit?'Salida':'Entrada';
  const wrap=el('label','',label), select=el('select');
  const options={none:'Sin movimiento',fade:'Fundido',zoom:'Zoom',top:'arriba',bottom:'abajo',left:'la izquierda',right:'la derecha'};
  for(const [id,text] of Object.entries(options)){
   const direction=['top','bottom','left','right'].includes(id);
   select.add(new Option(direction?(exit?'Hacia ':'Desde ')+text:text,id));
  }
  select.value=model[key];
  const play=()=>window.bellePopupsMotion(popup,model[key],model[key+'Ms'],exit);
  select.onchange=()=>{model[key]=select.value;change();panel('motion');play();};
  wrap.append(select);tools.append(wrap);
  if(model[key]!=='none'){
   field('Duración de '+label.toLowerCase(),model,key+'Ms','range',100,1200);
   tools.append(button('Probar '+label.toLowerCase(),play,'bpc-choice'));
  }
 }
}
function choice(label,obj,key,entries){
 const wrap=el('label','',label),control=el('select');
 for(const [id,name] of Object.entries(entries))control.add(new Option(name,id));
 control.value=obj[key];control.onchange=()=>{const prior=obj[key];obj[key]=control.value;if(!fitsChange()){obj[key]=prior;control.value=prior;return;}change();panel(mode,selected);};
 wrap.append(control);tools.append(wrap);
}
const cropFormats={original:['Original','auto'],square:['Cuadrado · 1:1','1 / 1'],landscape:['Horizontal · 3:2','3 / 2'],wide:['Panorámico · 2:1','2 / 1'],portrait:['Vertical · 4:5','4 / 5']};
const imageDefaults={borderOn:false,borderColor:'#333333',borderWidth:2,shadowOn:false,shadowColor:'#000000',shadowOpacity:22,shadowBlur:16,shadowX:0,shadowY:5};
function decorateImage(img,b){
 const s=img.style;
 s.setProperty('--bpc-image-radius',(b.radius??9)+'px');
 s.setProperty('--bpc-image-border',b.borderOn?b.borderWidth+'px solid '+b.borderColor:'0');
 const alpha=Math.round(b.shadowOpacity*255/100).toString(16).padStart(2,'0');
 s.setProperty('--bpc-image-shadow',b.shadowOn?b.shadowX+'px '+b.shadowY+'px '+b.shadowBlur+'px '+b.shadowColor+alpha:'none');
}
function photoControls(b){
 function group(label,key,settings){
  const toggle=field(label,b,key,'checkbox');
  const section=el('div','bpc-effect');
  section.hidden=!b[key];
  tools.append(section);
  for(const [name,prop,type,min,max] of settings){
   section.append(field(name,b,prop,type,min,max).parentElement);
  }
  toggle.addEventListener('input',()=>{section.hidden=!toggle.checked;});
 }
 group('Borde','borderOn',[['Color del borde','borderColor','color'],['Grosor del borde','borderWidth','range',1,16]]);
 group('Sombra','shadowOn',[['Color de la sombra','shadowColor','color'],['Intensidad','shadowOpacity','range',0,100],['Desenfoque','shadowBlur','range',0,48],['Desplazamiento horizontal','shadowX','range',-32,32],['Desplazamiento vertical','shadowY','range',-32,32]]);
}
function frameImage(img,b,device){
 const c=b.crop?.[device];
 if(!c||!cropFormats[c.format]||c.format==='original')return;
 img.style.aspectRatio=cropFormats[c.format][1];
 img.style.objectFit='cover';
 img.style.objectPosition=c.x+'% '+c.y+'%';
 img.style.height='auto';
}
function cropPanel(b){
 const device=stage.dataset.device;
 const current=b.crop?.[device]||{format:'original',x:50,y:50};
 const label=el('label','','Recorte · '+devices[device]),control=el('select');
 for(const [key,def] of Object.entries(cropFormats))control.add(new Option(def[0],key));
 control.value=current.format;
 control.onchange=()=>{
  if(!b.crop)b.crop={};
  b.crop[device]={format:control.value,x:50,y:50};
  if(!fitsChange()){b.crop[device]=current;control.value=current.format;return;}
  change();panel('image',b);
 };
 label.append(control);tools.append(label);
 if(current.format==='original')return;
 const [w,h]=cropFormats[current.format][1].split(' / ').map(Number);
 const diff=b.intrinsicWidth*h-b.intrinsicHeight*w;
 if(!Number.isFinite(diff)||diff>0)field('Posición horizontal',current,'x','range',0,100);
 if(!Number.isFinite(diff)||diff<0)field('Posición vertical',current,'y','range',0,100);
}
function layoutPanel(){
 const device=stage.dataset.device, settings=model[device];
 tools.append(el('p','',devices[device]));
 if(blocks.some(b=>b.kind==='image')){
  tools.append(el('small','','Margen de la imagen: 10 px'));
 }else field('Relleno interior',settings,'pad','range',0,64);
 if(!model.manualSpace)field('Separación',settings,'gap','range',0,64);
 if(device==='desktop')tools.append(el('small','','El ancho se ajusta al contenido hasta 780 px.'));
 if(device!=='mobile'){
  const key=device+'Side';
  model[key]=imageLayout(device);
  choice('Posición de la imagen',model,key,{left:'Izquierda',right:'Derecha',stack:'Seguir el orden de los bloques'});
  if(imageLayout(device)==='stack'){
   tools.append(el('small','','Arrastra la imagen entre los bloques. El orden se comparte con el móvil.'));
  }else field('Columna de imagen',settings,'ratio','range',25,75);
 }else tools.append(el('small','','En móvil, arrastra los elementos para cambiar su orden.'));
}
function blockList(){
 if(!blocks.length){tools.append(el('div','bpc-list-title','En el popup'),el('p','bpc-first','Aquí aparecerán los elementos que añadas.'));return;}
 const list=el('div','bpc-list');
 list.setAttribute('role','group');list.setAttribute('aria-label','En el popup');
 tools.append(el('div','bpc-list-title','En el popup'),list);
 const reset=()=>flow.querySelectorAll('.bpc-locate').forEach(node=>node.classList.remove('bpc-locate'));
 blocks.forEach((b,i)=>{
  const type=b.kind==='spacer'?'Espacio':names[b.kind];
  const row=button(type,()=>panel(b.kind,b),'bpc-row');
  row.dataset.kind=b.kind;
  const detail=b.kind==='spacer'?b[stage.dataset.device+'Space']+' px':b.text;
  row.setAttribute('aria-label',type+' '+(i+1)+(detail?' · '+detail:''));
  function reveal(){
   reset();
   const target=flow.querySelector('[data-index="'+i+'"]');
   if(!target)return;
   target.classList.add('bpc-locate');
  }
  row.onpointerenter=row.onfocus=reveal;
  row.onpointerleave=row.onblur=reset;
  list.append(row);
 });
}
function panel(page='',b=null){
 selected=b;mode=page;tools.replaceChildren();
 find('.bpc-add span').textContent='Agregar';
 find('.bpc-add').setAttribute('aria-expanded',String(page==='menu'));
 find('.bpc-add').hidden=page==='rules';
 buttons();tools.scrollTop=0;
 if(page==='rules'){displayPanel();}
 else if(!page){
  for(const key of ['overlay','paper']){
   const btn=button(names[key],()=>panel(key),'bpc-choice');
   const dot=el('i');dot.style.background=model[key];btn.prepend(dot);tools.append(btn);
  }
  tools.append(button('Distribución',()=>panel('layout'),'bpc-choice'));
  tools.append(button('Cierre',()=>panel('close'),'bpc-choice'));
  tools.append(button('Movimientos',()=>panel('motion'),'bpc-choice'));
 }else if(page==='menu'){
  const existing={image:blocks.find(item=>item.kind==='image'),button:blocks.find(item=>item.kind==='button')};
  const options=el('div','bpc-add-options');
  tools.append(options);
  for(const kind of ['text','button','image']) if(!existing[kind]&&blocks.filter(b=>b.kind!=='spacer').length<6&&(kind!=='text'||blocks.filter(b=>b.kind==='text').length<4))options.append(button('+ '+names[kind],()=>{
   if(!allowBlock(kind))return;
   const block={kind,lineHeight:135,text:kind==='image'?'':kind==='button'?'Ver más':'Tu texto aquí',size:kind==='button'?16:22,color:kind==='button'?'#ffffff':'#353535',bg:'#184844',align:'center',weight:kind==='button'?700:400,radius:9,action:'link',round:8,padX:20,padY:12,href:'',id:0,width:100,tabletWidth:100,desktopWidth:100};
   if(kind==='image')Object.assign(block,imageDefaults);
   if(kind==='text')block.align='left';
   if(kind!=='image')block.desktopAlign=block.tabletAlign=block.mobileAlign=block.align;
   block.desktopSize=block.tabletSize=block.size;blocks.push(block);if(!fitsChange()){blocks.pop();return;}change();panel(kind,block);
   if(kind==='text'){const area=tools.querySelector('textarea');area.focus();area.select();}
  },'bpc-choice'));
  options.append(button('+ Espaciado',()=>addSpace(null),'bpc-choice'));
  if(!model.manualSpace)tools.append(el('small','','Al añadir espaciado, los huecos generales se sustituyen por espacios manuales.'));
  blockList();
  tools.append(button('Ajustes del popup',()=>panel(),'bpc-settings'));
 }else{
  tools.append(button('‹  Volver',()=>panel(b?'menu':''),'bpc-back'),el('h2','',names[page]));
  if(page==='close'){field('Color de la ×',model,'closeColor','color');field('Tamaño de la ×',model,'closeSize','range',16,40);}
  else if(page==='motion'){motionPanel();}
  else if(page==='layout'){layoutPanel();}
  else if(!b){
   field('Color',model,page,'color');
   if(page==='paper')field('Redondeo de esquinas',model,'radius','range',0,48);
   if(page==='overlay')field('Opacidad',model,'opacity','range',0,100);
  }else{
   if(page==='spacer'){
    const d=stage.dataset.device;
    field('Altura · '+devices[d],b,d+'Space','range',0,160);
    tools.append(el('small','','Arrastra el espacio o usa las flechas para cambiarlo de sitio. A 0 px desaparece en esta vista.'));
   }else if(page==='image'){
    tools.append(button(b.id?'Cambiar imagen':'Elegir imagen',()=>{
     const media=wp.media({title:'Elegir imagen',library:{type:'image'},multiple:false,button:{text:'Usar imagen'}});
     media.on('select',()=>{
      const img=media.state().get('selection').first().toJSON();
      const source=img.sizes?.large||img;
      const slot=blocks.indexOf(b);
      if(slot<0)return;
      const next={...b,intrinsicWidth:source.width,intrinsicHeight:source.height,id:img.id,src:source.url,alt:img.alt||''};
      blocks[slot]=next;
      if(!fitsChange()){
       blocks[slot]=b;
       return;
      }
      Object.assign(b,next);
      blocks[slot]=b;
      change();panel(page,b);
     });media.open();
    },'bpc-choice'));
    field('Ancho · '+devices[stage.dataset.device],b,widths[stage.dataset.device],'range',20,100);
    cropPanel(b);
    field('Redondeo de esquinas',b,'radius','range',0,100);
    photoControls(b);
   }else{
    field('Texto',b,'text',page==='text'?'textarea':'text');
    if(page==='button'){
     choice('Acción',b,'action',{link:'Abrir enlace',close:'Cerrar popup'});
     if(b.action==='link')field('Enlace',b,'href','url');
     field('Fondo del botón',b,'bg','color');
     field('Redondeo',b,'round','range',0,60);
     field('Relleno horizontal',b,'padX','range',0,56);
     field('Relleno vertical',b,'padY','range',0,40);
    }
    field('Color del texto',b,'color','color');field('Tamaño · '+devices[stage.dataset.device],b,sizes[stage.dataset.device],'range',12,60);field('Grosor',b,'weight','range',100,900);
    if(page==='text')field('Alto de línea',b,'lineHeight','range',80,180);
   }
   if(page!=='spacer')field(page!=='image'?'Alineación · '+devices[stage.dataset.device]:'Alineación',b,alignment(b),'align');
   const actions=el('div','bpc-actions');
   const prev=button('←',()=>move(-1)),next=button('→',()=>move(1));
   prev.title='Mover antes';next.title='Mover después';
   const group=peers(b);
   prev.disabled=group.indexOf(b)===0;next.disabled=group.indexOf(b)===group.length-1;
   prev.textContent='↑';next.textContent='↓';
   actions.append(prev,next,button('Eliminar',()=>{const slot=blocks.indexOf(b);
    if(slot<0)return;
    blocks.splice(slot,1);
    if(!fitsChange()){
     blocks.splice(slot,0,b);
     heightHint.textContent='No se ha eliminado el elemento. La imagen superaría la altura máxima. Reduce su ancho o recórtala primero.';
     return;
    }
    clearTimeout(limitTimer);limitTimer=null;change();panel('menu');}));
   if(b.kind==='text')tools.append(button('Duplicar elemento',()=>{
    if(!allowBlock('text'))return;
    const copy={...b};blocks.splice(blocks.indexOf(b)+1,0,copy);if(!fitsChange()){blocks.splice(blocks.indexOf(copy),1);return;}change();panel(copy.kind,copy);
   },'bpc-choice'));
   if(b.kind!=='spacer')tools.append(button('Añadir espacio debajo',()=>addSpace(b),'bpc-choice'));
   tools.append(actions);
  }
 }
 preview();
}
find('.bpc-add').onclick=()=>panel(mode==='menu'?'':'menu');
stage.onclick=e=>{if(!e.target.closest('.bpc-item'))panel(blocks.length?'':'menu');};
root.onkeydown=e=>{if(e.key==='Escape')panel();};
for(const [device,label,icon] of [['desktop','Escritorio','desktop'],['tablet','Tableta','tablet'],['mobile','Móvil','smartphone']]){
 const btn=button('',()=>{
  stage.dataset.device=device;fitPreview();panel(mode,selected);
  for(const x of nav.children)x.setAttribute('aria-pressed',String(x===btn));
 },'dashicons dashicons-'+icon);
 btn.title=label;btn.setAttribute('aria-label',label);nav.append(btn);
}
function fitPreview(){
 // Lay out at the device width even when WordPress leaves a narrow work area.
 const device=stage.dataset.device;
 const width=device==='desktop'&&flow.childElementCount?window.bellePopupsDesktopWidth(flow):bounds[device][0];
 const reference={mobile:390,tablet:768,desktop:860}[device];
 const scale=Math.min(1,stage.clientWidth/reference);
 if(!scale)return;
 const popup=find('.bpc-popup');
 popup.style.setProperty('--design-width',width+'px');
 popup.style.setProperty('--design-zoom',scale);
 requestAnimationFrame(checkHeight);
}
function fitEditor(){
 const top=root.getBoundingClientRect().top+window.scrollY;
 root.style.setProperty('--editor-top',Math.max(32,top)+'px');
 fitPreview();
}
nav.lastChild.click();
previousOverflow=excessiveViews();
if(location.hash==='#revisar-altura'){status.value='active';panel('rules');}
new ResizeObserver(fitPreview).observe(stage);
new ResizeObserver(fitEditor).observe(document.body);
window.addEventListener('resize',fitEditor);
window.addEventListener('load',fitEditor);
fitEditor();
const save=find('.bpc-save');
find('aside').append(save);
save.onclick=()=>submit(mode==='rules'?'apply':'save');
async function submit(operation){
 if(save.disabled)return;
 const copying=operation==='duplicate';
 const wasRules=mode==='rules';
 saving=true;buttons();note.textContent='Guardando…';
 const version=revision;
 try{
  if(operation==='apply'&&status.value==='active'){
   const bad=excessiveViews().map(x=>devices[x.device]);
   if(version!==revision){note.textContent='El diseño ha cambiado. Vuelve a comprobarlo.';return;}
   if(bad.length){
    note.textContent='Sin activar. Supera el límite en '+bad.join(', ')+'. Reduce el contenido.';
    return;
   }
  }
  const body=new URLSearchParams({action:'bellepopups_canvas',nonce:config.nonce,operation,id:config.id,title:title.value||'Mi popup',status:status.value,rules:JSON.stringify(rules),model:JSON.stringify(model)});
  const res=await fetch(window.ajaxurl,{method:'POST',body});
  const result=await res.json();
  if(!result.success){note.textContent=result.data||'Revisa la sesión';return;}
  if(copying){
   const open=el('a','','Abrir copia desactivada');open.href=result.data.url;open.target='_blank';open.rel='noopener';note.replaceChildren(open);return;
  }
  config.status=result.data.status;config.pending=result.data.pending;buttons();
  previewLink(result.data.preview);config.id=result.data.id;history.replaceState(null,'',result.data.url);
  if(revision===version){
   state.textContent=({active:'Activo',paused:'Pausado',draft:'Desactivado'})[config.status];
   state.dataset.state=config.status;
   if(!wasRules){panel('rules');find('aside').scrollTop=0;}else buttons();
  }
  dirty=revision!==version;note.textContent=dirty?'Sin guardar':config.pending?'Borrador guardado · Web sin cambios':'Guardado';
 }catch{note.textContent='No se pudo guardar. Comprueba la conexión.';}
 finally{saving=false;buttons();}
};
})(jQuery);
