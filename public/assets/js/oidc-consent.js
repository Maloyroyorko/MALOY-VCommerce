'use strict';
const fields=['client_id','redirect_uri','response_type','scope','state','nonce','code_challenge','code_challenge_method'];
const search=new URLSearchParams(location.search), params=Object.fromEntries(fields.map(k=>[k,search.get(k)]));
const scopeNames={openid:'Account identifier',email:'Verified email address',profile:'Display name (if set)'};
for(const scope of (params.scope||'').split(' ')){const li=document.createElement('li');li.textContent=scopeNames[scope]||'Unknown scope';document.querySelector('#scopes').append(li);}
const form=document.querySelector('#consent'),result=document.querySelector('#result');
form.addEventListener('submit',async e=>{
 e.preventDefault();const allow=e.submitter?.value==='approve';const buttons=form.querySelectorAll('button');
 buttons.forEach(b=>b.disabled=true);result.textContent='Checking your local account…';
 try{
  const login=await fetch('/api/v1/auth/login',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:form.elements.email.value,password:form.elements.password.value})});
  form.elements.password.value='';
  if(!login.ok)throw new Error('Sign-in failed. Verify your account and try again.');
  const {access_token}=await login.json();
  const resp=await fetch('/oidc/authorize',{method:'POST',headers:{'Content-Type':'application/json','Authorization':'Bearer '+access_token},body:JSON.stringify({...params,approve:allow})});
  if(!resp.ok)throw new Error('Consent request could not be completed.');
  const {redirect_uri}=await resp.json();const callback=new URL(redirect_uri);
  if(callback.origin!==location.origin||callback.pathname!=='/oidc-callback.html')throw new Error('Invalid callback.');
  location.replace(callback.href);
 }catch(err){result.textContent=err.message;buttons.forEach(b=>b.disabled=false);}
});
