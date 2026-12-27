'use strict';
(function(root,factory){
  const model=factory();
  if(typeof module==='object'&&module.exports)module.exports=model;
  else root.VCommerceProgress=model;
})(typeof globalThis==='object'?globalThis:this,function(){
  const IDS=Object.freeze(['identity','catalogue','commerce','roles','api','oidc','documents','audit']);
  const KEY='maloy-vcommerce.training-progress.v1';
  function normalize(value){
    if(!Array.isArray(value))return [];
    return IDS.filter(id=>value.includes(id));
  }
  function read(raw){
    if(typeof raw!=='string'||raw.length>2048)return [];
    try{return normalize(JSON.parse(raw));}catch{return [];}
  }
  function update(current,id,checked){
    const state=normalize(current);
    if(!IDS.includes(id)||typeof checked!=='boolean')return state;
    return normalize(checked?[...state,id]:state.filter(value=>value!==id));
  }
  function summarize(current){
    const completed=normalize(current).length;
    return {completed,total:IDS.length,percent:Math.round(completed/IDS.length*100)};
  }
  return Object.freeze({IDS,KEY,normalize,read,update,summarize});
});
