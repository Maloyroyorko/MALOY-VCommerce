'use strict';
(()=>{
 const $=id=>document.getElementById(id);
 const button=$('run-verification'),status=$('verification-status');
 const limit=524288;
 const checks=[
  {id:'live',path:'/health/live',json:true,verify:(r,d)=>[r.status===200&&d?.status==='alive','HTTP '+r.status+'; alive status '+(d?.status==='alive'?'present':'absent')]},
  {id:'ready',path:'/health/ready',json:true,verify:(r,d)=>[r.status===200&&d?.status==='ready','HTTP '+r.status+'; ready status '+(d?.status==='ready'?'present':'absent')]},
  {id:'web',path:'/',json:false,verify:r=>{
   const h=r.headers,ok=[h.get('x-content-type-options')==='nosniff',h.get('x-frame-options')==='DENY',h.get('referrer-policy')==='no-referrer',(h.get('content-security-policy')??'').includes("object-src 'none'")];
   return [r.status===200&&ok.every(Boolean),'HTTP '+r.status+'; '+ok.filter(Boolean).length+'/4 expected header values'];}},
  {id:'meta',path:'/api/v1/meta',json:true,verify:(r,d)=>{
   const version=d?.api_version==='1'&&r.headers.get('x-api-version')==='1';
   const cache=(r.headers.get('cache-control')??'').split(',').map(v=>v.trim()).includes('no-store');
   return [r.status===200&&version&&cache,'HTTP '+r.status+'; version '+(version?'matches':'does not match')+'; cache policy '+(cache?'matches':'does not match')];}},
  {id:'catalogue',path:'/api/v1/catalogue/products',json:true,verify:(r,d)=>{
   const valid=Number.isSafeInteger(d?.total)&&d.total>=0;
   return [r.status===200&&valid,'HTTP '+r.status+'; '+(valid?'catalogue total '+d.total:'invalid catalogue total')];}},
  {id:'profile',path:'/api/v1/profile',json:true,verify:(r,d)=>{
   const id=r.headers.get('x-request-id')??'',correlated=/^[a-f0-9]{24}$/.test(id)&&d?.request_id===id;
   const challenged=r.headers.get('www-authenticate')==='Bearer';
   return [r.status===401&&d?.code==='authentication_required'&&challenged&&correlated,'HTTP '+r.status+'; Bearer challenge '+(challenged?'present':'absent')+'; request ID '+(correlated?'matches':'does not match')];}}
 ];
 async function jsonBody(response){
  if(!response.body)throw new Error('No response body');
  const reader=response.body.getReader(),decoder=new TextDecoder();
  let received=0,body='';
  try{
   while(true){const {done,value}=await reader.read();if(done)break;
    received+=value.byteLength;if(received>limit)throw new Error('Response limit exceeded');
    body+=decoder.decode(value,{stream:true});
   }
   return JSON.parse(body+decoder.decode());
  }finally{try{await reader.cancel();}catch{}reader.releaseLock();}
 }
 const paint=(id,state,message)=>{
  const card=document.querySelector('[data-check="'+id+'"]'),result=card.querySelector('[data-result]');
  result.textContent=state==='ok'?'Passed':state==='error'?'Not passed':'Running…';
  result.dataset.state=state;card.querySelector('[data-observation]').textContent=message;
 };
 if(location.origin!=='http://127.0.0.1:8080'){
  button.disabled=true;status.textContent='Open the documented loopback installation at http://127.0.0.1:8080/verification.html.';return;
 }
 button.addEventListener('click',async()=>{
  button.disabled=true;let passed=0,failed=0;
  $('verification-passed').textContent='0 / 6';$('verification-failed').textContent='0';
  for(const check of checks){
   const card=document.querySelector('[data-check="'+check.id+'"]');
   card.querySelector('[data-result]').textContent='Not run';card.querySelector('[data-result]').removeAttribute('data-state');card.querySelector('[data-observation]').textContent='';
  }
  try{
   for(const check of checks){
    status.textContent='Running '+(passed+failed+1)+' of 6…';paint(check.id,'pending','');
    const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),3000);
    try{
     const response=await fetch(check.path,{method:'GET',credentials:'omit',cache:'no-store',redirect:'error',signal:controller.signal});
     const data=check.json?await jsonBody(response):null;
     if(!check.json&&response.body)await response.body.cancel();
     const [ok,observation]=check.verify(response,data);paint(check.id,ok?'ok':'error',observation);if(ok)passed++;else failed++;
    }catch{failed++;paint(check.id,'error','Request failed, timed out, or returned unexpected data.');}
    finally{clearTimeout(timer);}
    $('verification-passed').textContent=passed+' / 6';$('verification-failed').textContent=String(failed);
   }
   status.textContent='Finished: '+passed+' of 6 passed. '+(failed?'Review the observations.':'All expected responses observed.');
  }finally{button.disabled=false;}
 });
})();