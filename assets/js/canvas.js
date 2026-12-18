(function ($) {
'use strict';
const root = document.querySelector('#bp-canvas');
if (!root) return;
const config = JSON.parse(root.dataset.config);
const model = config.model, blocks = model.blocks;
const ui=config.labels;
const names = {spacer:ui.spacing,close:ui.close_button,layout:ui.layout,motion:ui.animations,text:ui.text,button:ui.button,image:ui.image,overlay:ui.overlay,paper:ui.popup_background};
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
root.innerHTML = '<header><strong class="bp-signature"><i aria-hidden="true"></i>Belle<b>Popups</b></strong><input><span role="status"></span><select><option value="draft"></option><option value="active"></option><option value="paused"></option></select><button class="bpc-save"></button></header><aside><button class="bpc-add" type="button" aria-expanded="false"><span></span></button><div class="bpc-tools"></div></aside><main><nav></nav><div class="bpc-stage"><div class="bpc-popup"><div class="bpc-flow"></div><span class="bpc-x">×</span></div></div></main>';
const find = s=>root.querySelector(s);
const tools=find('aside div'), stage=find('main .bpc-stage'), flow=find('.bpc-flow'), nav=find('nav'), title=find('header input'), status=find('header select'), note=find('header span');
title.setAttribute('aria-label',ui.popup_name);
title.placeholder=ui.my_popup;
status.setAttribute('aria-label',ui.status);
for (const option of status.options) option.textContent={draft:ui.inactive,active:ui.active,paused:ui.paused}[option.value];
find('.bpc-save').textContent=ui.save;
let selected=null, mode=blocks.length?'':'menu', dirty=false, revision=0, saving=false;
const live=el('a','bpc-live',ui.preview);
live.target='_blank';live.rel='noopener';live.title=ui.open_the_last_saved_design;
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
 tools.append(button(ui.back_to_design,()=>panel(),'bpc-back'),el('h2','',ui.where));
 select(ui.location,'display_scope',{sitewide:ui.entire_site,front_page:ui.homepage_only,specific_pages:ui.specific_pages,except_pages:ui.entire_site_except});
 if(['specific_pages','except_pages'].includes(rules.display_scope)){
  if(rules.display_scope==='except_pages')tools.append(el('small','',ui.select_the_pages_to_exclude));
  const filter=el('input');filter.type='search';filter.placeholder=ui.search_pages_or_posts;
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
     if(!result.data.length)list.append(el('p','',ui.no_results));
     if(result.data.length===50)list.append(el('p','',ui.first_50_results_refine_your_search));
    }catch{if(list.isConnected&&filter.value.trim()===term)list.append(el('p','',ui.search_incomplete_try_again));}
   },350);
  };
  tools.append(filter,list);
 }
 select(ui.devices,'device_scope',{all:ui.all_devices,desktop:ui.desktop_and_tablet,mobile:ui.mobile_only});
 tools.append(el('h2','',ui.when));
 select(ui.show,'trigger_type',{on_load:ui.on_page_load,after_delay:ui.after_a_delay,on_scroll:ui.on_scroll,on_click:ui.on_button_or_link_click});
 if(rules.trigger_type==='after_delay')field(ui.seconds,rules,'delay_seconds','range',0,60);
 if(rules.trigger_type==='on_scroll'){
  field(ui.percentage,rules,'scroll_percent','range',10,90);
  tools.append(el('small','',ui.only_shown_on_pages_that_scroll_vertically));
 }
 if(rules.trigger_type==='on_click'){
  const code='bellepopups-'+config.id;
  tools.append(el('p','',ui.paste_this_link_into_a_divi_or_wordpress_b));
  const url=el('input');url.readOnly=true;url.value='#'+code;url.setAttribute('aria-label',ui.link_to_open_the_popup);url.onclick=()=>url.select();
  tools.append(url,button(ui.copy_link,async()=>{
   try{await navigator.clipboard.writeText(url.value);note.textContent=ui.link_copied;}
   catch{url.focus();url.select();note.textContent=ui.press_ctrladdc_to_copy;}
  },'bpc-choice'),el('small','',ui.you_can_also_use_the_css_class_s_each_clic.replace('%s',code)));
 }else{
 select(ui.frequency,'frequency_type',{always:ui.every_visit,session:ui.once_per_session,days:ui.every_few_days});
 if(rules.frequency_type==='days')field(ui.days,rules,'frequency_days','range',1,365);
 }
 const dates=el('details');dates.append(el('summary','',ui.optional_dates));
 for(const [key,label] of [['start_date',ui.start_date],['end_date',ui.end_date]]){
  field(label,rules,key,'date');dates.append(tools.lastChild);
 }
 dates.open=!!(rules.start_date||rules.end_date);
 tools.append(dates,el('h2','',ui.status),status);
}

const undo=button(ui.undo,()=>travel(past,future)),redo=button(ui.redo,()=>travel(future,past));
const duplicate=button(ui.duplicate_popup,()=>submit('duplicate'));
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
 primary.title=empty?ui.add_an_image_text_or_a_button_to_save:'';
 primary.textContent=mode!=='rules'?(active?ui.save_draft:ui.save):
  status.value==='active'?(active?ui.publish_changes:ui.activate_popup):(active?ui.apply_and_deactivate:ui.save_settings);
 if(mode==='rules'&&active&&status.value==='paused')primary.textContent=ui.apply_and_pause;
 pendingSave.hidden=!(mode==='rules'&&active);
}
const pendingSave=button(ui.save_draft,()=>submit('save'),'bpc-draft');
find('aside').append(pendingSave);
function change(event){
 const field=event?.target||null;
 if(!field||field!==lastField){past.push(current);if(past.length>80)past.shift();}
 lastField=field;current=capture();future=[];buttons();
 dirty=true;revision++;note.textContent=ui.unsaved_changes;
}
function travel(from,to){
 if(!from.length)return;
 to.push(current);current=from.pop();lastField=null;
 const saved=JSON.parse(current);
 blocks.splice(0,blocks.length,...saved.model.blocks);
 Object.assign(model,saved.model,{blocks});Object.assign(rules,saved.rules);
 title.value=saved.title;status.value=saved.status;revision++;dirty=true;note.textContent=ui.unsaved_changes;
 previousOverflow=excessiveViews();panel(mode==='rules'?'rules':'menu');
}
root.addEventListener('change',()=>{lastField=null;});
root.addEventListener('focusout',()=>{lastField=null;});
document.addEventListener('keydown',e=>{
 if(!(e.ctrlKey||e.metaKey)||e.target.closest('input,textarea,select,[contenteditable=true],.media-modal'))return;
 const k=e.key.toLowerCase();if(k!=='z'&&k!=='y')return;
 e.preventDefault();(e.shiftKey||k==='y'?redo:undo).click();
});
if(config.pending)note.textContent=ui.pending_draft;
title.oninput=status.onchange=change;
window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
// Each desktop column reorders only its own slots in the shared mobile sequence.
const widths={mobile:'width',tablet:'tabletWidth',desktop:'desktopWidth'};
const alignment=b=>b.kind!=='image'?stage.dataset.device+'Align':'align';
const sizes={mobile:'size',desktop:'desktopSize',tablet:'tabletSize'};
const devices={mobile:ui.mobile,desktop:ui.desktop,tablet:ui.tablet};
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
 if(!heightHint.hidden)heightHint.textContent=devices[device]+' · '+natural+' / '+limit+' px. '+ui.reduce_text_image_size_or_spacing_before_a;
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
   heightHint.textContent=ui.height_limit_reached_on_s_reduce_another_e.replace('%s',worse.map(x=>devices[x.device]).join(', '));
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
  hint.textContent=ui.maximum_of_6_elements_and_4_text_blocks_pe;tools.scrollTop=0;return false;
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
  item.setAttribute('aria-label',names[b.kind]+' '+(i+1)+'. '+ui.edit_or_drag);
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
   } else item.append(el('span','bpc-placeholder',ui.select_image));
  }else if(b.kind==='button'){
   const link=el('span','bpc-link',b.text||ui.button); Object.assign(link.style,{background:b.bg,borderRadius:b.round+'px',padding:b.padY+'px '+b.padX+'px'});item.append(link);
  }else item.textContent=b.text?(b.text.endsWith('\n')?b.text+'\u200b':b.text):ui.text;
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
 if(type==='align') [ui.left,ui.center,ui.right].forEach((v,i)=>input.add(new Option(v,['left','center','right'][i])));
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
   input.title=ui.maximum_of_s_characters.replace('%s',limit);
   return;
  }
  value.textContent=type==='range'?obj[key]+(key.endsWith('Ms')?' ms':key.endsWith('Space')?' px':(['borderWidth','shadowBlur','shadowX','shadowY','closeSize','radius','round','pad','gap','padX','padY'].includes(key)||Object.values(sizes).includes(key))?' px':['frequency_days','delay_seconds','weight'].includes(key)?'':' %'):type==='color'?obj[key]:'';}
 show();
 input.oninput=()=>{
  if(limit){
   if(Array.from(input.value).length>Math.max(limit,Array.from(accepted).length)){
    input.value=accepted;show();value.textContent+=' · '+ui.limit_s.replace('%s',limit);return;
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
  const exit=key==='exit',label=exit?ui.exit:ui.entrance;
  const wrap=el('label','',label), select=el('select');
  const options={none:ui.no_animation,fade:ui.fade,zoom:ui.zoom,top:(exit?ui.to_the_top:ui.from_the_top),bottom:(exit?ui.to_the_bottom:ui.from_the_bottom),left:(exit?ui.to_the_left:ui.from_the_left),right:(exit?ui.to_the_right:ui.from_the_right)};
  for(const [id,text] of Object.entries(options)){
   
   select.add(new Option(text,id));
  }
  select.value=model[key];
  const play=()=>window.bellePopupsMotion(popup,model[key],model[key+'Ms'],exit);
  select.onchange=()=>{model[key]=select.value;change();panel('motion');play();};
  wrap.append(select);tools.append(wrap);
  if(model[key]!=='none'){
   field(exit?ui.exit_duration:ui.entrance_duration,model,key+'Ms','range',100,1200);
   tools.append(button(exit?ui.preview_exit:ui.preview_entrance,play,'bpc-choice'));
  }
 }
}
function choice(label,obj,key,entries){
 const wrap=el('label','',label),control=el('select');
 for(const [id,name] of Object.entries(entries))control.add(new Option(name,id));
 control.value=obj[key];control.onchange=()=>{const prior=obj[key];obj[key]=control.value;if(!fitsChange()){obj[key]=prior;control.value=prior;return;}change();panel(mode,selected);};
 wrap.append(control);tools.append(wrap);
}
const cropFormats={original:[ui.original,'auto'],square:[ui.square_1_1,'1 / 1'],landscape:[ui.landscape_3_2,'3 / 2'],wide:[ui.wide_2_1,'2 / 1'],portrait:[ui.portrait_4_5,'4 / 5']};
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
 group(ui.border,'borderOn',[[ui.border_color,'borderColor','color'],[ui.border_width,'borderWidth','range',1,16]]);
 group(ui.shadow,'shadowOn',[[ui.shadow_color,'shadowColor','color'],[ui.intensity,'shadowOpacity','range',0,100],[ui.blur,'shadowBlur','range',0,48],[ui.horizontal_offset,'shadowX','range',-32,32],[ui.vertical_offset,'shadowY','range',-32,32]]);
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
 const label=el('label','',ui.crop+' · '+devices[device]),control=el('select');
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
 if(!Number.isFinite(diff)||diff>0)field(ui.horizontal_position,current,'x','range',0,100);
 if(!Number.isFinite(diff)||diff<0)field(ui.vertical_position,current,'y','range',0,100);
}
function layoutPanel(){
 const device=stage.dataset.device, settings=model[device];
 tools.append(el('p','',devices[device]));
 if(blocks.some(b=>b.kind==='image')){
  tools.append(el('small','',ui.image_margin_10_px));
 }else field(ui.inner_padding,settings,'pad','range',0,64);
 if(!model.manualSpace)field(ui.gap,settings,'gap','range',0,64);
 if(device==='desktop')tools.append(el('small','',ui.the_width_adapts_to_the_content_up_to_780_));
 if(device!=='mobile'){
  const key=device+'Side';
  model[key]=imageLayout(device);
  choice(ui.image_position,model,key,{left:ui.left,right:ui.right,stack:ui.follow_block_order});
  if(imageLayout(device)==='stack'){
   tools.append(el('small','',ui.drag_the_image_between_blocks_mobile_uses_));
  }else field(ui.image_column,settings,'ratio','range',25,75);
 }else tools.append(el('small','',ui.on_mobile_drag_elements_to_reorder_them));
}
function blockList(){
 if(!blocks.length){tools.append(el('div','bpc-list-title',ui.in_this_popup),el('p','bpc-first',ui.elements_you_add_will_appear_here));return;}
 const list=el('div','bpc-list');
 list.setAttribute('role','group');list.setAttribute('aria-label',ui.in_this_popup);
 tools.append(el('div','bpc-list-title',ui.in_this_popup),list);
 const reset=()=>flow.querySelectorAll('.bpc-locate').forEach(node=>node.classList.remove('bpc-locate'));
 blocks.forEach((b,i)=>{
  const type=b.kind==='spacer'?ui.spacer:names[b.kind];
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
 find('.bpc-add span').textContent=ui.add;
 find('.bpc-add').setAttribute('aria-expanded',String(page==='menu'));
 find('.bpc-add').hidden=page==='rules';
 buttons();tools.scrollTop=0;
 if(page==='rules'){displayPanel();}
 else if(!page){
  for(const key of ['overlay','paper']){
   const btn=button(names[key],()=>panel(key),'bpc-choice');
   const dot=el('i');dot.style.background=model[key];btn.prepend(dot);tools.append(btn);
  }
  tools.append(button(ui.layout,()=>panel('layout'),'bpc-choice'));
  tools.append(button(ui.close_button,()=>panel('close'),'bpc-choice'));
  tools.append(button(ui.animations,()=>panel('motion'),'bpc-choice'));
 }else if(page==='menu'){
  const existing={image:blocks.find(item=>item.kind==='image'),button:blocks.find(item=>item.kind==='button')};
  const options=el('div','bpc-add-options');
  tools.append(options);
  for(const kind of ['text','button','image']) if(!existing[kind]&&blocks.filter(b=>b.kind!=='spacer').length<6&&(kind!=='text'||blocks.filter(b=>b.kind==='text').length<4))options.append(button('+ '+names[kind],()=>{
   if(!allowBlock(kind))return;
   const block={kind,lineHeight:135,text:kind==='image'?'':kind==='button'?ui.learn_more:ui.your_text_here,size:kind==='button'?16:22,color:kind==='button'?'#ffffff':'#353535',bg:'#184844',align:'center',weight:kind==='button'?700:400,radius:9,action:'link',round:8,padX:20,padY:12,href:'',id:0,width:100,tabletWidth:100,desktopWidth:100};
   if(kind==='image')Object.assign(block,imageDefaults);
   if(kind==='text')block.align='left';
   if(kind!=='image')block.desktopAlign=block.tabletAlign=block.mobileAlign=block.align;
   block.desktopSize=block.tabletSize=block.size;blocks.push(block);if(!fitsChange()){blocks.pop();return;}change();panel(kind,block);
   if(kind==='text'){const area=tools.querySelector('textarea');area.focus();area.select();}
  },'bpc-choice'));
  options.append(button(ui.add_spacer,()=>addSpace(null),'bpc-choice'));
  if(!model.manualSpace)tools.append(el('small','',ui.adding_a_spacer_replaces_automatic_gaps_wi));
  blockList();
  tools.append(button(ui.popup_settings,()=>panel(),'bpc-settings'));
 }else{
  tools.append(button(ui.back,()=>panel(b?'menu':''),'bpc-back'),el('h2','',names[page]));
  if(page==='close'){field(ui.close_color,model,'closeColor','color');field(ui.close_size,model,'closeSize','range',16,40);}
  else if(page==='motion'){motionPanel();}
  else if(page==='layout'){layoutPanel();}
  else if(!b){
   field(ui.color,model,page,'color');
   if(page==='paper')field(ui.corner_radius,model,'radius','range',0,48);
   if(page==='overlay')field(ui.opacity,model,'opacity','range',0,100);
  }else{
   if(page==='spacer'){
    const d=stage.dataset.device;
    field(ui.height+' · '+devices[d],b,d+'Space','range',0,160);
    tools.append(el('small','',ui.drag_the_spacer_or_use_the_arrows_to_move_));
   }else if(page==='image'){
    tools.append(button(b.id?ui.change_image:ui.choose_image,()=>{
     const media=wp.media({title:ui.choose_image,library:{type:'image'},multiple:false,button:{text:ui.use_image}});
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
    field(ui.width+' · '+devices[stage.dataset.device],b,widths[stage.dataset.device],'range',20,100);
    cropPanel(b);
    field(ui.corner_radius,b,'radius','range',0,100);
    photoControls(b);
   }else{
    field(ui.text,b,'text',page==='text'?'textarea':'text');
    if(page==='button'){
     choice(ui.action,b,'action',{link:ui.open_link,close:ui.close_popup});
     if(b.action==='link')field(ui.link,b,'href','url');
     field(ui.button_background,b,'bg','color');
     field(ui.radius,b,'round','range',0,60);
     field(ui.horizontal_padding,b,'padX','range',0,56);
     field(ui.vertical_padding,b,'padY','range',0,40);
    }
    field(ui.text_color,b,'color','color');field(ui.size+' · '+devices[stage.dataset.device],b,sizes[stage.dataset.device],'range',12,60);field(ui.font_weight,b,'weight','range',100,900);
    if(page==='text')field(ui.line_height,b,'lineHeight','range',80,180);
   }
   if(page!=='spacer')field(page!=='image'?ui.alignment+' · '+devices[stage.dataset.device]:ui.alignment,b,alignment(b),'align');
   const actions=el('div','bpc-actions');
   const prev=button('←',()=>move(-1)),next=button('→',()=>move(1));
   prev.title=ui.move_up;next.title=ui.move_down;
   const group=peers(b);
   prev.disabled=group.indexOf(b)===0;next.disabled=group.indexOf(b)===group.length-1;
   prev.textContent='↑';next.textContent='↓';
   actions.append(prev,next,button(ui.delete,()=>{const slot=blocks.indexOf(b);
    if(slot<0)return;
    blocks.splice(slot,1);
    if(!fitsChange()){
     blocks.splice(slot,0,b);
     heightHint.textContent=ui.element_kept_because_the_image_would_excee;
     return;
    }
    clearTimeout(limitTimer);limitTimer=null;change();panel('menu');}));
   if(b.kind==='text')tools.append(button(ui.duplicate_element,()=>{
    if(!allowBlock('text'))return;
    const copy={...b};blocks.splice(blocks.indexOf(b)+1,0,copy);if(!fitsChange()){blocks.splice(blocks.indexOf(copy),1);return;}change();panel(copy.kind,copy);
   },'bpc-choice'));
   if(b.kind!=='spacer')tools.append(button(ui.add_spacer_below,()=>addSpace(b),'bpc-choice'));
   tools.append(actions);
  }
 }
 preview();
}
find('.bpc-add').onclick=()=>panel(mode==='menu'?'':'menu');
stage.onclick=e=>{if(!e.target.closest('.bpc-item'))panel(blocks.length?'':'menu');};
root.onkeydown=e=>{if(e.key==='Escape')panel();};
for(const [device,label,icon] of [['desktop',ui.desktop,'desktop'],['tablet',ui.tablet,'tablet'],['mobile',ui.mobile,'smartphone']]){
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
 saving=true;buttons();note.textContent=ui.saving;
 const version=revision;
 try{
  if(operation==='apply'&&status.value==='active'){
   const bad=excessiveViews().map(x=>devices[x.device]);
   if(version!==revision){note.textContent=ui.the_design_has_changed_check_it_again;return;}
   if(bad.length){
    note.textContent=ui.not_activated_shorten_the_content_to_fit_o.replace('%s',bad.join(', '));
    return;
   }
  }
  const body=new URLSearchParams({action:'bellepopups_canvas',nonce:config.nonce,operation,id:config.id,title:title.value||ui.my_popup,status:status.value,rules:JSON.stringify(rules),model:JSON.stringify(model)});
  const res=await fetch(window.ajaxurl,{method:'POST',body});
  const result=await res.json();
  if(!result.success){note.textContent=result.data||ui.check_your_session;return;}
  if(copying){
   const open=el('a','',ui.open_inactive_copy);open.href=result.data.url;open.target='_blank';open.rel='noopener';note.replaceChildren(open);return;
  }
  config.status=result.data.status;config.pending=result.data.pending;buttons();
  previewLink(result.data.preview);config.id=result.data.id;history.replaceState(null,'',result.data.url);
  if(revision===version){
   state.textContent=({active:ui.active,paused:ui.paused,draft:ui.inactive})[config.status];
   state.dataset.state=config.status;
   if(!wasRules){panel('rules');find('aside').scrollTop=0;}else buttons();
  }
  dirty=revision!==version;note.textContent=dirty?ui.unsaved_changes:config.pending?ui.draft_saved_live_site_unchanged:ui.saved;
 }catch{note.textContent=ui.could_not_save_check_your_connection;}
 finally{saving=false;buttons();}
};
})(jQuery);
