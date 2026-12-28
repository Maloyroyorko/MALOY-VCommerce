'use strict';
(()=>{
 const model=globalThis.VCommerceCurriculum,$=id=>document.getElementById(id),container=$('curriculum-cards');
 let selected='All',done=[],persistent=true;
 try{done=model.read(localStorage.getItem(model.key));}catch{persistent=false;}
 const storage=()=>{$('curriculum-storage').textContent=persistent?'Review progress is saved in this browser.':'Browser storage unavailable; review progress lasts only on this page.';};
 const save=()=>{try{if(done.length)localStorage.setItem(model.key,JSON.stringify(done));else localStorage.removeItem(model.key);persistent=true;}catch{persistent=false;}storage();};
 const node=(tag,text,cls)=>{const e=document.createElement(tag);if(text)e.textContent=text;if(cls)e.className=cls;return e;};
 const summary=()=>{$('curriculum-count').textContent=done.length+' / '+model.topics.length;$('curriculum-progress').value=done.length;$('curriculum-reset').disabled=!done.length;};
 const render=()=>{
  container.replaceChildren();
  const visible=model.topics.filter(t=>selected==='All'||t.group===selected);
  $('curriculum-visible').textContent=visible.length+' topics shown';
  for(const t of visible){
   const card=node('article','','objective');card.dataset.topic=t.id;
   const detail=node('div'),heading=node('h3',t.id+' · '+t.title),kind=node('p',t.kind,'section-kicker');
   detail.append(heading,kind,node('p',t.task),node('p','Expected observation: '+t.expected));
   if(t.group==='Web'||t.group==='API'){
    const evidence=node('details'),summary=node('summary','Fixture, regression evidence and limits');
    const list=node('ul');
    for(const ref of t.evidence){list.append(node('li',ref.split('\\').pop()));}
    evidence.append(summary,node('p','Fixture: '+t.fixture),node('p','Regression references (see repository CI; not a live test result):'),list,node('p','Coverage limit: '+t.limit));
    detail.append(evidence);
   }
   if(Array.isArray(t.exercises)){
    for(const exercise of t.exercises){
     const panel=node('details'),summary=node('summary',exercise.id+' · '+exercise.title),list=node('ul');
     panel.dataset.exercise=exercise.id;
     for(const ref of exercise.evidence)list.append(node('li',ref.split('\\').pop()));
     panel.append(summary,node('p','Fixture: '+exercise.fixture),node('p',exercise.task),node('p','Expected observation: '+exercise.expected),node('p','Regression references (see repository CI; not a live test result):'),list,node('p','Coverage limit: '+exercise.limit));
     detail.append(panel);
    }
   }
   const link=node('a','Open application module →');link.href=t.path;detail.append(link);
   const label=node('label'),input=node('input');input.type='checkbox';input.checked=done.includes(t.id);input.setAttribute('aria-label','Reviewed '+t.id);label.append(input,document.createTextNode(' Reviewed'));
   card.classList.toggle('completed',input.checked);
   input.addEventListener('change',()=>{done=input.checked?[...new Set([...done,t.id])]:done.filter(id=>id!==t.id);card.classList.toggle('completed',input.checked);save();summary();});
   card.append(detail,label);container.append(card);
  }
  summary();
 };
 $('curriculum-filter').addEventListener('change',event=>{selected=event.target.value;render();});
 $('curriculum-reset').addEventListener('click',()=>{if(confirm('Clear only your curriculum review progress?')){done=[];save();render();}});
 storage();render();
})();