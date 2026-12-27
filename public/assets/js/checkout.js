'use strict';
(() => {
 const $=id=>document.getElementById(id), node=(t,v)=>{const e=document.createElement(t);if(v!==undefined)e.textContent=v;return e;};
 let token=null,key=null,testEnabled=false;
 const status=(s)=>{$('notice').textContent=s;};
 const amount=n=>{const v=BigInt(n);return 'BDT '+new Intl.NumberFormat('en-BD').format(v/100n)+'.'+String(v%100n).padStart(2,'0');};
 const randomKey=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),b=>b.toString(16).padStart(2,'0')).join('');
 async function api(path,method='GET',data){
   const headers={};if(token)headers.Authorization='Bearer '+token;if(data!==undefined)headers['Content-Type']='application/json';
   const r=await fetch('/api/v1/'+path,{method,headers,body:data===undefined?undefined:JSON.stringify(data),cache:'no-store'});
   const d=r.status===204?{}:await r.json();if(!r.ok)throw new Error(d.error||'Request failed');return d;
 }
 function run(fn){return async e=>{if(e)e.preventDefault();try{await fn();}catch(err){status(err.message);}};}
 function button(text,fn){const b=node('button',text);b.type='button';b.onclick=run(fn);return b;}
 async function refresh(){
   const [cart,addresses,history]=await Promise.all([api('cart'),api('addresses'),api('orders')]);
   const list=Array.isArray(addresses)?addresses:(addresses.items||addresses.addresses||[]);
   $('address').replaceChildren();
   for(const a of list){const o=node('option',a.label+' — '+a.recipient_name+', '+a.city);o.value=a.id;$('address').append(o);}
   $('estimate').textContent='Cart estimate: '+'BDT '+cart.total;
   testEnabled=history.test_payments_enabled;$('place').disabled=!cart.valid||!cart.items.length||!list.length||history.items.some(x=>x.status==='pending');
   $('orders').replaceChildren();
   for(const o of history.items){const row=node('article');row.className='shopping-item';row.append(node('p',o.status+' · '+amount(o.total_minor)+' · '+o.created_at),button('View order',()=>detail(o.public_id)));$('orders').append(row);}
   if(!history.items.length)$('orders').append(node('p','No orders yet.'));
 }
 async function detail(ref){
   const o=await api('orders/detail?ref='+encodeURIComponent(ref));const d=$('detail');d.hidden=false;d.replaceChildren(node('h2','Order '+o.public_id),node('p','Status: '+o.status),node('p','Total: '+amount(o.total_minor)),node('p','Reserved until: '+o.expires_at));
   for(const i of o.items)d.append(node('p',i.title+' / '+i.variant_label+' × '+i.quantity+' · '+amount(i.unit_minor)));
   const a=o.shipping_address;d.append(node('p','Ship to: '+[a.recipient_name,a.address_line_1,a.address_line_2,a.city,a.region,a.postal_code,a.country_code].filter(Boolean).join(', ')));
   if(o.status==='pending'){
     if(testEnabled)d.append(button('Record local test payment',async()=>{await api('orders/pay-test','POST',{ref});await refresh();await detail(ref);status('Test payment recorded.');}));
     else d.append(node('p','Local test payment is disabled.'));
     d.append(button('Cancel / release reservation',async()=>{await api('orders/cancel','POST',{ref});await refresh();await detail(ref);status('Order closed.');}));
   }
   if(o.invoice_number)d.append(node('p','Test invoice: '+o.invoice_number),node('p','Payment reference: '+o.payment.reference),button('Print test invoice',async()=>{const i=await api('orders/invoice?ref='+encodeURIComponent(ref));status('Test invoice '+i.invoice_number);window.print();}));
 }
 $('login').onsubmit=run(async()=>{const d=await api('auth/login','POST',Object.fromEntries(new FormData($('login'))));token=d.access_token;key=null;$('login').reset();$('login').hidden=true;$('panel').hidden=false;await refresh();});
 $('logout').onclick=run(async()=>{await api('auth/logout','POST');token=null;key=null;$('panel').hidden=true;$('detail').hidden=true;$('detail').replaceChildren();$('orders').replaceChildren();$('address').replaceChildren();$('login').hidden=false;status('Signed out.');});
 $('refresh').onclick=run(refresh);
 $('checkout').onsubmit=run(async()=>{if(!key)key=randomKey();$('place').disabled=true;try{const o=await api('checkout','POST',{address_id:Number($('address').value),request_key:key});key=null;await refresh();await detail(o.public_id);status('Order reserved.');}catch(e){$('place').disabled=false;throw e;}});
})();
