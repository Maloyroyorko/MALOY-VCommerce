'use strict';
const assert=require('node:assert/strict');
const {test}=require('node:test');
const {topics,read}=require('../../public/assets/js/curriculum-data.js');
test('curriculum maps every named category and has distinct identifiers',()=>{
 assert.equal(topics.length,25);
 assert.equal(new Set(topics.map(t=>t.id)).size,25);
 assert.deepEqual(topics.filter(t=>t.group==='Web').map(t=>t.id),Array.from({length:10},(_,i)=>'W'+String(i+1).padStart(2,'0')));
 assert.deepEqual(topics.filter(t=>t.group==='API').map(t=>t.id),Array.from({length:10},(_,i)=>'A'+String(i+1).padStart(2,'0')));
 assert.equal(topics.filter(t=>t.group==='Focus').length,5);
 for(const t of topics){assert.match(t.path,/^\/(?:[a-z0-9-]+\.html|api\/v1\/meta)$/);assert.ok(t.task&&t.expected);assert.ok(['Workflow','Live check','Review'].includes(t.kind));}
});
test('review progress rejects malformed and unknown values',()=>{
 assert.deepEqual(read('not JSON'),[]);
 assert.deepEqual(read('{"id":"W01"}'),[]);
 assert.deepEqual(read('["W01","W01",null,"F05","unknown"]'),['W01','F05']);
});
test('all Web and API cards disclose fixture, evidence references and coverage limits',()=>{
 for(const t of topics.filter(t=>t.group==='Web'||t.group==='API')){
  assert.ok(t.fixture&&t.limit);
  assert.ok(Array.isArray(t.evidence)&&t.evidence.length);
  assert.equal(new Set(t.evidence).size,t.evidence.length);
  for(const ref of t.evidence)assert.match(ref,/^MaloyVCommerce\\Tests\\(?:Unit|Integration)\\[A-Za-z]+Test::test[A-Za-z0-9]+$/);
 }
 assert.ok(topics.filter(t=>t.group==='Focus').every(t=>!t.evidence));
});
