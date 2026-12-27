'use strict';
const client='vcommerce-local-demo', callback=location.origin+'/oidc-callback.html', key='vcommerce-oidc-tx';
const result=document.querySelector('#result'), claims=document.querySelector('#claims'), form=document.querySelector('#demo');
const enc=new TextEncoder(),dec=new TextDecoder();
const b64=bytes=>btoa(String.fromCharCode(...new Uint8Array(bytes))).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');
const unb64=s=>Uint8Array.from(atob(s.replace(/-/g,'+').replace(/_/g,'/').padEnd(Math.ceil(s.length/4)*4,'=')),c=>c.charCodeAt(0));
const random=()=>b64(crypto.getRandomValues(new Uint8Array(32)));
async function json(url,options){const r=await fetch(url,options);if(!r.ok)throw new Error('Local identity service returned HTTP '+r.status);return r.json();}
async function metadata(){const d=await json('/.well-known/openid-configuration');if(d.issuer!==location.origin||d.authorization_endpoint!==location.origin+'/oidc/authorize'||d.token_endpoint!==location.origin+'/oidc/token'||d.jwks_uri!==location.origin+'/oidc/jwks'||d.userinfo_endpoint!==location.origin+'/oidc/userinfo')throw new Error('Unexpected issuer configuration');return d;}
form.addEventListener('submit',async e=>{
 e.preventDefault();try{
  await metadata();
  const state=random(),nonce=random(),verifier=random(),challenge=b64(await crypto.subtle.digest('SHA-256',enc.encode(verifier)));
  const scope=['openid',...['profile','email'].filter(k=>form.elements[k].checked)].join(' ');
  sessionStorage.setItem(key,JSON.stringify({state,nonce,verifier,scope,created:Date.now()}));
  location.assign('/oidc/authorize?'+new URLSearchParams({client_id:client,redirect_uri:callback,response_type:'code',scope,state,nonce,code_challenge:challenge,code_challenge_method:'S256'}));
 }catch(e){result.textContent=e.message;}
});
async function returned(){
 const p=new URLSearchParams(location.search);
 if(!p.has('code')&&!p.has('error'))return;
 history.replaceState(null,'',location.pathname);
 try{
  const stored=sessionStorage.getItem(key);sessionStorage.removeItem(key);const tx=JSON.parse(stored||'null');
  if(!tx||Date.now()-tx.created>600000||p.getAll('state').length!==1||p.get('state')!==tx.state||p.getAll('iss').length!==1||p.get('iss')!==location.origin)throw new Error('Unrecognized or expired transaction.');
  if(p.has('error')){result.textContent='Authorization was denied or unsuccessful.';return;}
  if(p.getAll('code').length!==1)throw new Error('Invalid authorization response.');
  const d=await metadata();
  const t=await json(d.token_endpoint,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({grant_type:'authorization_code',client_id:client,redirect_uri:callback,code:p.get('code'),code_verifier:tx.verifier})});
  const segments=t.id_token.split('.');if(segments.length!==3)throw new Error('Invalid ID token.');
  const h=JSON.parse(dec.decode(unb64(segments[0]))),payload=JSON.parse(dec.decode(unb64(segments[1])));
  const jwks=await json(d.jwks_uri);const jwk=jwks.keys.find(k=>k.kid===h.kid&&k.kty==='RSA'&&k.alg==='RS256'&&k.use==='sig');
  if(h.alg!=='RS256'||!jwk)throw new Error('Unexpected signing key.');
  const pub=await crypto.subtle.importKey('jwk',jwk,{name:'RSASSA-PKCS1-v1_5',hash:'SHA-256'},false,['verify']);
  if(!await crypto.subtle.verify('RSASSA-PKCS1-v1_5',pub,unb64(segments[2]),enc.encode(segments[0]+'.'+segments[1])))throw new Error('Invalid token signature.');
  const now=Math.floor(Date.now()/1000);
  if(payload.iss!==location.origin||payload.aud!==client||payload.nonce!==tx.nonce||typeof payload.sub!=='string'||!Number.isInteger(payload.exp)||payload.exp<=now||!Number.isInteger(payload.iat)||payload.iat>now+30||t.token_type!=='Bearer'||t.scope!==tx.scope)throw new Error('Token claim validation failed.');
  const user=await json(d.userinfo_endpoint,{headers:{Authorization:'Bearer '+t.access_token}});
  if(user.sub!==payload.sub)throw new Error('UserInfo subject mismatch.');
  claims.textContent=JSON.stringify({scope:t.scope,userinfo:user,expires_in:t.expires_in},null,2);claims.hidden=false;result.textContent='Authorization succeeded. ID token signature and claims verified.';
 }catch(e){result.textContent=e.message;}
}
returned();
