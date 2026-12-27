'use strict';
(() => {
  let token = null;
  const $ = (id) => document.getElementById(id);
  const notice = (msg, error=false) => { $('notice').textContent=msg; $('notice').classList.toggle('error',error); };
  async function api(path, method='GET', data) {
    const headers={}; if(token) headers.Authorization='Bearer '+token;
    if(data!==undefined) headers['Content-Type']='application/json';
    const r=await fetch('/api/v1/'+path,{method,headers,body:data===undefined?undefined:JSON.stringify(data),cache:'no-store'});
    const payload=r.status===204?{}:await r.json();
    if(!r.ok) throw new Error(payload.error||'Request failed.');
    return payload;
  }
  const view=()=>{$('guest').hidden=!!token;$('member').hidden=!token;};
  function entry(parent, text, actions=[]) {
    const row=document.createElement('div'); row.className='entry'; const label=document.createElement('div');label.textContent=text;row.append(label);
    actions.forEach(([name,fn])=>{const b=document.createElement('button');b.type='button';b.textContent=name;b.addEventListener('click',()=>run(fn));row.append(b);});parent.append(row);
  }
  async function run(fn) { try { await fn(); } catch(e) { notice(e.message,true); } }
  async function refresh() {
    if(!token)return;
    const [p,a,s,l]=await Promise.all(['profile','addresses','sessions','audit'].map(p=>api(p)));
    for(const k of ['display_name','phone','date_of_birth'])$('profile').elements[k].value=p[k]||'';
    $('addresses').replaceChildren(); a.addresses.forEach(v=>entry($('addresses'),v.label+' · '+v.address_line_1+', '+v.city,[
      ['Edit',async()=>{for(const k of Object.keys(v)){const f=$('address').elements[k];if(f){if(f.type==='checkbox')f.checked=!!Number(v[k]);else f.value=v[k]??'';}}}],
      ['Delete',async()=>{await api('addresses','DELETE',{id:Number(v.id)});await refresh();}]]));
    $('sessions').replaceChildren();s.sessions.forEach(v=>entry($('sessions'),v.created_at+' · '+(v.revoked_at?'Revoked':'Expires '+v.expires_at),v.revoked_at?[]:[
      ['Revoke',async()=>{await api('sessions/revoke','POST',{id:Number(v.id)});try{await api('auth/session');await refresh();}catch{token=null;view();notice('Sign in again.');}}]]));
    $('audit').replaceChildren();l.events.forEach(v=>entry($('audit'),v.action+' · '+v.created_at));
  }
  document.querySelectorAll('form[data-action]').forEach(form=>form.addEventListener('submit',e=>{e.preventDefault();run(async()=>{
    const action=form.dataset.action;const data=Object.fromEntries(new FormData(form));const result=await api('auth/'+action,'POST',data);form.reset();
    if(action==='login'){token=result.access_token;view();await refresh();notice('Signed in.');}
    else if(action==='password'){token=null;view();notice('Password changed. Sign in again.');}
    else notice(result.message||'Request completed.');
  });}));
  $('logout').addEventListener('click',()=>run(async()=>{await api('auth/logout','POST');token=null;view();notice('Signed out.');}));
  $('profile').addEventListener('submit',e=>{e.preventDefault();run(async()=>{const data=Object.fromEntries(new FormData(e.target));for(const k of Object.keys(data))if(data[k]==='')data[k]=null;await api('profile','PUT',data);await refresh();notice('Profile saved.');});});
  $('clear-profile').addEventListener('click',()=>run(async()=>{await api('profile','DELETE');await refresh();notice('Profile cleared.');}));
  $('new-address').addEventListener('click',()=>$('address').reset());
  $('address').addEventListener('submit',e=>{e.preventDefault();run(async()=>{const data=Object.fromEntries(new FormData(e.target));const id=Number(data.id);delete data.id;data.is_default=e.target.elements.is_default.checked;if(id)data.id=id;await api('addresses',id?'PUT':'POST',data);e.target.reset();await refresh();notice('Address saved.');});});
  view();
})();