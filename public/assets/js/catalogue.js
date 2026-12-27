'use strict';
(() => {
  const $=id=>document.getElementById(id), make=(tag,text,cls)=>{const e=document.createElement(tag);if(text!==undefined)e.textContent=text;if(cls)e.className=cls;return e;};
  const money=(price,currency)=>new Intl.NumberFormat('en-BD',{style:'currency',currency}).format(Number(price));
  async function get(path){const r=await fetch('/api/v1/catalogue/'+path,{cache:'no-store'});const data=await r.json();if(!r.ok)throw new Error(data.error||'Request failed');return data;}
  function photo(id,title){if(!id)return make('div','No product image','photo');const img=make('img',undefined,'photo');img.src='/api/v1/catalogue/image?id='+encodeURIComponent(id);img.alt=title;img.loading='lazy';return img;}
  function status(msg,error=false){$('status').textContent=msg;$('status').classList.toggle('error',error);}
  if($('filters')){
    const form=$('filters');let page=1,serial=0,active=new URLSearchParams();
    async function load(){
      const current=++serial;$('prev').disabled=$('next').disabled=true;status('Loading products…');
      try{const query=new URLSearchParams(active);query.set('page',page);query.set('limit',12);
        const data=await get('products?'+query);if(current!==serial)return;$('products').replaceChildren();
        data.items.forEach(p=>{const a=make('a',undefined,'product');a.href='/product.html?id='+encodeURIComponent(p.id);
          const copy=make('div',undefined,'product-copy');copy.append(make('div',p.category,'muted'),make('h2',p.title),make('div',money(p.price,p.currency),'price'),make('div',Number(p.available)>0?'In stock':'Out of stock','muted'));
          a.append(photo(p.image_id,p.title),copy);$('products').append(a);});
        status(data.total?data.total+' products · page '+data.page:'No products found.');$('prev').disabled=page<=1;$('next').disabled=page*data.limit>=data.total;
      }catch(e){if(current===serial){$('products').replaceChildren();status(e.message,true);}}
    }
    form.addEventListener('submit',e=>{e.preventDefault();active=new URLSearchParams(new FormData(form));page=1;load();});
    $('prev').addEventListener('click',()=>{if(page>1){page--;load();}});$('next').addEventListener('click',()=>{page++;load();});
    get('taxonomy').then(d=>{for(const [name,rows] of [['category',d.categories],['brand',d.brands]])rows.forEach(r=>{const op=make('option',r.name);op.value=r.id;form.elements[name].append(op);});}).catch(e=>status(e.message,true));
    load();
  }else if($('detail')){
    const id=new URLSearchParams(location.search).get('id');
    get('product?id='+encodeURIComponent(id||'')).then(p=>{
      document.title=p.title+' | MALOY VCommerce';$('title').textContent=p.title;$('category').textContent=[p.category,p.brand].filter(Boolean).join(' · ');$('description').textContent=p.description;
      if(p.images.length)p.images.forEach(i=>$('gallery').append(photo(i.id,p.title)));else $('gallery').append(photo(null,p.title));
      p.variants.forEach(v=>{const op=make('option',v.label);op.value=v.id;$('variant').append(op);});
      const update=()=>{const v=p.variants.find(v=>String(v.id)===$('variant').value);$('price').textContent=money(v?v.price:p.price,p.currency);$('availability').textContent=v&&Number(v.available)>0?v.available+' available':'Out of stock';};
      $('variant').addEventListener('change',update);update();$('detail').hidden=false;
    }).catch(e=>status(e.message,true));
  }
})();