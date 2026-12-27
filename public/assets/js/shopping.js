'use strict';
(() => {
 const $=id=>document.getElementById(id), make=(tag,text,cls)=>{const e=document.createElement(tag);if(text!==undefined)e.textContent=text;if(cls)e.className=cls;return e;};let token=null;
 const notice=(m,err=false)=>{$('shop-notice').textContent=m;$('shop-notice').classList.toggle('error',err);};
 const money=v=>new Intl.NumberFormat('en-BD',{style:'currency',currency:'BDT'}).format(Number(v));
 async function api(path,method='GET',data){
   const headers={};if(token)headers.Authorization='Bearer '+token;if(data!==undefined)headers['Content-Type']='application/json';
   const res=await fetch('/api/v1/'+path,{method,headers,body:data===undefined?undefined:JSON.stringify(data),cache:'no-store'});
   const result=res.status===204?{}:await res.json();if(!res.ok){const e=new Error(result.error||'Request failed.');e.status=res.status;throw e;}return result;
 }
 function view(){ $('shop-login').hidden=!!token;$('shop-panel').hidden=!token; }
 function run(fn){return async e=>{if(e)e.preventDefault();try{await fn();}catch(err){if(err.status===401){token=null;view();}notice(err.message,true);}};}
 function action(label,fn){const b=make('button',label);b.type='button';b.addEventListener('click',run(fn));return b;}
 async function refresh(){
   if(!$('cart-items')||!token)return;
   const [cart,wish]=await Promise.all([api('cart'),api('wishlist')]);
   $('cart-items').replaceChildren();$('wishlist-items').replaceChildren();
   for(const line of cart.items){
     const card=make('article',undefined,'shopping-item'),copy=make('div'),right=make('div');
     const link=make('a',line.title);link.href='/product.html?id='+encodeURIComponent(line.product_id);const title=make('h3');title.append(link);copy.append(title,make('p',line.label+' · '+money(line.unit_price)+' each','muted'));
     if(!line.available_for_cart)copy.append(make('p','Unavailable or insufficient stock','error'));if(line.price_changed)copy.append(make('p','Price updated since last cart change.','muted'));
     const actions=make('div',undefined,'shopping-actions'),label=make('label','Quantity'),quantity=make('input');quantity.type='number';quantity.min='1';quantity.max='99';quantity.value=String(line.quantity);label.append(quantity);
     actions.append(label,action('Update',async()=>{await api('cart/items','PUT',{variant_id:Number(line.variant_id),quantity:Number(quantity.value)});await refresh();notice('Cart updated.');}),action('Remove',async()=>{await api('cart/items','DELETE',{variant_id:Number(line.variant_id)});await refresh();notice('Item removed.');}));
     copy.append(actions);right.append(make('div',money(line.line_total),'line-price'));card.append(copy,right);$('cart-items').append(card);
   }
   if(!cart.items.length)$('cart-items').append(make('p','Your cart is empty.','muted'));
   for(const item of wish.items){
     const card=make('article',undefined,'shopping-item'),copy=make('div'),title=make('h3');
     if(Number(item.visible)){const link=make('a',item.title);link.href='/product.html?id='+encodeURIComponent(item.product_id);title.append(link);}else title.textContent=item.title;
     copy.append(title,make('p',money(item.price),'muted'));const buttons=make('div',undefined,'shopping-actions');
     if(Number(item.visible))buttons.append(action('Choose variant',async()=>{const product=await api('catalogue/product?id='+item.product_id);const choices=make('select');for(const v of product.variants){const opt=make('option',v.label+' · '+money(v.price));opt.value=v.id;opt.disabled=Number(v.available)<1;choices.append(opt);}const qty=make('input');qty.type='number';qty.min='1';qty.max='99';qty.value='1';
       buttons.replaceChildren(choices,qty,action('Move to cart',async()=>{await api('wishlist/move','POST',{product_id:Number(item.product_id),variant_id:Number(choices.value),quantity:Number(qty.value)});await refresh();notice('Moved to cart.');}),action('Cancel',refresh));}));
     else copy.append(make('p','Product no longer available.','error'));
     buttons.append(action('Remove',async()=>{await api('wishlist/items','DELETE',{product_id:Number(item.product_id)});await refresh();notice('Wishlist updated.');}));copy.append(buttons);card.append(copy);$('wishlist-items').append(card);
   }
   if(!wish.items.length)$('wishlist-items').append(make('p','Your wishlist is empty.','muted'));
   for(const key of ['subtotal','discount','total'])$(key).textContent=money(cart[key]);
   $('cart-warning').textContent=cart.valid?'':'Unavailable items are excluded from the estimate. Update or remove them.';
   $('coupon-status').textContent=cart.coupon?(cart.coupon.code+ (cart.coupon.eligible?' applied':' no longer eligible')):'';$('coupon-clear').disabled=!cart.coupon;
 }
 $('shop-login').addEventListener('submit',run(async()=>{const creds=Object.fromEntries(new FormData($('shop-login')));const d=await api('auth/login','POST',creds);token=d.access_token;$('shop-login').reset();view();await refresh();notice('Signed in.');}));
 $('shop-logout').addEventListener('click',run(async()=>{await api('auth/logout','POST');token=null;view();if($('cart-items')){$('cart-items').replaceChildren();$('wishlist-items').replaceChildren();}notice('Signed out.');}));
 if($('coupon-form')){
   $('coupon-form').addEventListener('submit',run(async()=>{await api('cart/coupon','POST',{code:$('coupon-form').elements.code.value});$('coupon-form').reset();await refresh();notice('Coupon applied.');}));
   $('coupon-clear').addEventListener('click',run(async()=>{await api('cart/coupon','DELETE');await refresh();notice('Coupon removed.');}));
 }
 if($('add-cart')){
   $('add-cart').addEventListener('click',run(async()=>{await api('cart/items','POST',{variant_id:Number($('variant').value),quantity:Number($('product-quantity').value)});notice('Added to your cart.');}));
   $('add-wish').addEventListener('click',run(async()=>{await api('wishlist/items','POST',{product_id:Number(new URLSearchParams(location.search).get('id'))});notice('Saved to your wishlist.');}));
 }
 view();
})();