'use strict';
(() => {
 const $=id=>document.getElementById(id);let token=null,page=1,selected=null;
 const notice=(text,error=false)=>{$('notice').textContent=text;$('notice').classList.toggle('error',error);};
 async function api(path,method='GET',data,type='application/json'){
  const headers={};if(token)headers.Authorization='Bearer '+token;if(data!==undefined)headers['Content-Type']=type;
  const r=await fetch('/api/v1/'+path,{method,headers,body:data===undefined?undefined:type==='application/json'?JSON.stringify(data):data,cache:'no-store'});
  const d=r.status===204?{}:await r.json();if(!r.ok){const e=new Error(d.error||'Request failed.');e.status=r.status;throw e;}return d;
 }
 const run=fn=>async e=>{if(e)e.preventDefault();try{await fn();}catch(err){notice(err.message,true);}};
 function form(id){return Object.fromEntries(new FormData($(id)));}
 function fill(id,data){for(const [k,v] of Object.entries(data)){const field=$(id).elements[k];if(!field)continue;if(field.type==='checkbox')field.checked=!!Number(v);else field.value=v??'';}}
 function row(parent,text,actions=[]){const item=document.createElement('div');item.className='entry';const label=document.createElement('div');label.textContent=text;item.append(label);for(const [name,fn] of actions){const b=document.createElement('button');b.type='button';b.textContent=name;b.addEventListener('click',run(fn));item.append(b);}parent.append(item);}
 function clearVariant(){$('variant').reset();$('variant').elements.id.value='';$('variant').elements.product_id.value=selected??'';}
 function clearProduct(){selected=null;$('product').reset();$('product').elements.id.value='';clearVariant();$('stock').reset();$('image').reset();$('variants').replaceChildren();$('images').replaceChildren();}
 async function taxonomy(admin=false){const d=await api(admin?'admin/catalogue/taxonomy':'catalogue/taxonomy');if(admin){$('taxonomy').replaceChildren();for(const [id,rows] of [['category',d.categories],['brand',d.brands]])rows.forEach(v=>row($('taxonomy'),id+': '+v.name+(Number(v.active)?'':' (inactive)'),[['Edit',async()=>fill(id,v)]]));}
  for(const [name,rows] of [['category_id',d.categories],['brand_id',d.brands]]){const el=$('product').elements[name];const previous=el.value;el.replaceChildren();if(name==='brand_id')el.append(new Option('No brand',''));rows.filter(x=>Number(x.active)).forEach(x=>el.append(new Option(x.name,x.id)));if([...el.options].some(o=>o.value===previous))el.value=previous;} }
 async function loadProducts(){const d=await api('seller/products?page='+page+'&limit=20');$('products').replaceChildren();d.items.forEach(p=>row($('products'),p.title+' · '+p.status+' · BDT '+p.price,[['Edit',()=>loadProduct(p.id)],['Archive',async()=>{await api('seller/product','DELETE',{id:Number(p.id)});if(selected===Number(p.id))clearProduct();await loadProducts();}]]));$('prev').disabled=page<=1;$('next').disabled=page*d.limit>=d.total;}
 async function loadProduct(id){const p=await api('seller/product?id='+id);selected=Number(id);fill('product',p);clearVariant();fill('stock',{product_id:id,variant_id:'',quantity:''});fill('image',{product_id:id});$('variants').replaceChildren();$('images').replaceChildren();
  p.variants.forEach(v=>row($('variants'),v.label+' · Available: '+v.available,[['Edit',async()=>fill('variant',{...v,product_id:id,attributes:JSON.stringify(v.attributes)})],['Adjust stock',async()=>fill('stock',{product_id:id,variant_id:v.id,quantity:v.quantity})]]));
  p.images.forEach(v=>row($('images'),'Image '+v.id+' · '+v.width+' × '+v.height,[['View',async()=>{const r=await fetch('/api/v1/seller/image?id='+v.id,{headers:{Authorization:'Bearer '+token}});if(!r.ok)throw new Error('Image unavailable.');const blob=await r.blob();const img=document.createElement('img');img.className='photo';img.alt='Product image';const url=URL.createObjectURL(blob);img.onload=()=>URL.revokeObjectURL(url);img.src=url;$('images').append(img);}],['Delete',async()=>{await api('seller/image','DELETE',{product_id:Number(id),id:Number(v.id)});await loadProduct(id);}]]));
 }
 $('login').addEventListener('submit',run(async()=>{const d=await api('auth/login','POST',form('login'));token=d.access_token;$('login').reset();let seller=false,admin=false;
  try{await loadProducts();seller=true;await taxonomy();}catch(e){if(e.status!==403)throw e;}
  try{await taxonomy(true);admin=true;}catch(e){if(e.status!==403)throw e;}
  if(!seller&&!admin){await api('auth/logout','POST');token=null;throw new Error('Seller or administrator access required.');}
  $('login').hidden=true;$('workspace').hidden=false;$('seller').hidden=!seller;$('admin').hidden=!admin;notice('Signed in.');}));
 $('logout').addEventListener('click',run(async()=>{await api('auth/logout','POST');token=null;clearProduct();$('workspace').hidden=true;$('seller').hidden=$('admin').hidden=true;$('login').hidden=false;notice('Signed out.');}));
 $('product').addEventListener('submit',run(async()=>{const d=form('product');d.category_id=Number(d.category_id);d.brand_id=d.brand_id?Number(d.brand_id):null;if(d.id)d.id=Number(d.id);else delete d.id;const saved=await api('seller/product','POST',d);await loadProducts();await loadProduct(saved.id);notice('Product saved.');}));
 $('variant').addEventListener('submit',run(async()=>{const d=form('variant');d.product_id=Number(d.product_id);d.attributes=JSON.parse(d.attributes);d.active=$('variant').elements.active.checked;if(d.id)d.id=Number(d.id);else delete d.id;await api('seller/variant','POST',d);await loadProduct(d.product_id);notice('Variant saved.');}));
 $('stock').addEventListener('submit',run(async()=>{const d=form('stock');for(const k of Object.keys(d))d[k]=Number(d[k]);await api('seller/stock','POST',d);await loadProduct(d.product_id);notice('Stock updated.');}));
 $('image').addEventListener('submit',run(async()=>{const file=$('image').elements.image.files[0];if(!file||file.size>524288)throw new Error('Image too large or missing.');await api('seller/image?product_id='+selected,'POST',file,file.type);await loadProduct(selected);notice('Image uploaded.');}));
 for(const id of ['category','brand'])$(id).addEventListener('submit',run(async()=>{const d=form(id);d.active=$(id).elements.active.checked;if(d.id)d.id=Number(d.id);else delete d.id;await api('admin/catalogue/'+id,'POST',d);$(id).reset();await taxonomy(true);notice('Taxonomy saved.');}));
 $('new-product').addEventListener('click',clearProduct);$('new-variant').addEventListener('click',clearVariant);$('prev').addEventListener('click',run(async()=>{page--;await loadProducts();}));$('next').addEventListener('click',run(async()=>{page++;await loadProducts();}));
})();