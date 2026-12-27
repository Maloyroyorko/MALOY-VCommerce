'use strict';
(()=>{
 const $=id=>document.getElementById(id), node=(tag,text)=>{const el=document.createElement(tag);if(text!==undefined)el.textContent=text;return el;};
 let token=null,page=1;
 function notice(t){$('notice').textContent=t;}
 async function req(path,method='GET',body,contentType='application/json'){
  const headers={};if(token)headers.Authorization='Bearer '+token;if(body!==undefined)headers['Content-Type']=contentType;
  const r=await fetch('/api/v1/'+path,{method,headers,body,cache:'no-store'});
  if(!r.ok){const d=await r.json().catch(()=>({}));throw new Error(d.error||'Request failed.');}return r;
 }
 async function api(path,method='GET',data){const r=await req(path,method,data===undefined?undefined:JSON.stringify(data));return r.status===204?null:r.json();}
 function run(fn){return async e=>{e?.preventDefault();try{await fn();}catch(err){notice(err.message);}};}
 function button(label,fn){const b=node('button',label);b.type='button';b.onclick=run(fn);return b;}
 async function download(d){
  const r=await req('documents/download?ref='+encodeURIComponent(d.public_id));const blob=await r.blob();
  const url=URL.createObjectURL(blob),a=node('a');a.href=url;a.download=(d.kind==='invoice'?'invoice-':'note-')+d.public_id+(d.kind==='invoice'?'.pdf':'.txt');document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),3000);
 }
 async function refresh(){
  const d=await api('documents?page='+page),items=$('items');items.replaceChildren();
  for(const doc of d.items){
   const row=node('article');row.append(node('h3',doc.title),node('p',doc.kind+' · '+doc.size_bytes+' bytes · '+doc.created_at),button('Download',()=>download(doc)));
   if(doc.kind==='note')row.append(button('Delete',async()=>{if(confirm('Delete this private note?')){await api('documents','DELETE',{ref:doc.public_id});await refresh();notice('Note deleted.');}}));
   items.append(row);
  }
  if(!d.items.length)items.append(node('p','No documents on this page.'));
  $('page').textContent=' Page '+page+' ';$('previous').disabled=page<=1;$('next').disabled=d.items.length<50||page>=1000;
 }
 async function orders(){
  const select=$('invoice').elements.order;select.replaceChildren();
  try{const data=await api('orders');for(const o of data.items.filter(x=>x.status==='paid')){const opt=node('option',o.public_id+' · '+o.created_at);opt.value=o.public_id;select.append(opt);}}
  catch(e){notice('Invoice selection is available to customer accounts.');}
  $('invoice').querySelector('button').disabled=!select.options.length;
 }
 $('login').onsubmit=run(async()=>{const form=$('login'),d=await api('auth/login','POST',{email:form.elements.email.value,password:form.elements.password.value});token=d.access_token;form.reset();form.hidden=true;$('panel').hidden=false;page=1;await refresh();await orders();});
 $('logout').onclick=run(async()=>{try{await api('auth/logout','POST');}finally{token=null;$('items').replaceChildren();$('panel').hidden=true;$('login').hidden=false;notice('Signed out.');}});
 $('upload').onsubmit=run(async()=>{const form=$('upload'),file=form.elements.file.files[0];if(!file||file.size<1||file.size>262144)throw new Error('Choose a non-empty text file up to 256 KiB.');
  await req('documents?title='+encodeURIComponent(form.elements.title.value),'POST',file,'text/plain');form.reset();page=1;await refresh();notice('Private note uploaded.');});
 $('invoice').onsubmit=run(async()=>{const doc=await api('documents/invoice','POST',{order_ref:$('invoice').elements.order.value});page=1;await refresh();notice('Test invoice ready.');await download(doc);});
 $('previous').onclick=run(async()=>{if(page>1){page--;await refresh();}});
 $('next').onclick=run(async()=>{if(page<1000){page++;await refresh();}});
})();
