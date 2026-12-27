'use strict';
(()=>{
 const model=globalThis.VCommerceProgress,$=id=>document.getElementById(id);
 let progress=[],storageAvailable=true;
 try{progress=model.read(localStorage.getItem(model.KEY));}catch{storageAvailable=false;}
 const storageStatus=()=>{
  $('storage-status').textContent=storageAvailable?'Progress is saved in this browser only.':'Browser storage is unavailable. Progress will last only for this page.';
 };
 const persist=()=>{
  try{if(progress.length)localStorage.setItem(model.KEY,JSON.stringify(progress));else localStorage.removeItem(model.KEY);storageAvailable=true;}
  catch{storageAvailable=false;}storageStatus();
 };
 const render=()=>{
  const stats=model.summarize(progress);
  $('progress').value=stats.completed;$('progress').max=stats.total;
  $('progress-count').textContent=stats.completed+' / '+stats.total;
  $('progress-summary').textContent=stats.completed===0?'No objectives marked complete.':stats.percent+'% self-reported completion.';
  document.querySelectorAll('[data-objective]').forEach(card=>{
    const checked=progress.includes(card.dataset.objective);
    card.querySelector('input[type=checkbox]').checked=checked;card.classList.toggle('completed',checked);
  });
  $('reset-progress').disabled=stats.completed===0;
 };
 document.querySelectorAll('[data-objective] input[type=checkbox]').forEach(input=>input.addEventListener('change',()=>{
  progress=model.update(progress,input.value,input.checked);persist();render();
 }));
 $('reset-progress').addEventListener('click',()=>{
  if(!confirm('Clear only your training progress in this browser?'))return;
  progress=[];persist();render();
 });
 window.addEventListener('storage',event=>{
  if(event.key===model.KEY){progress=model.read(event.newValue);render();}
 });
 async function health(path,element,expected){
  const target=$(element);target.textContent='Checking…';target.dataset.state='pending';
  const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),3000);
  try{
   const r=await fetch(path,{cache:'no-store',signal:controller.signal,redirect:'error',credentials:'omit'});
   const data=await r.json();
   if(r.ok&&data.status===expected){target.textContent=expected==='alive'?'Alive':'Ready';target.dataset.state='ok';}
   else{target.textContent=expected==='alive'?'Unavailable':'Not ready';target.dataset.state='error';}
  }catch{target.textContent='Unavailable';target.dataset.state='error';}
  finally{clearTimeout(timeout);}
 }
 async function check(){
  const button=$('refresh-health');button.disabled=true;
  try{await Promise.all([health('/health/live','live-status','alive'),health('/health/ready','ready-status','ready')]);}
  finally{button.disabled=false;}
 }
 $('refresh-health').addEventListener('click',check);
 storageStatus();render();check();
})();
