'use strict';
const {test}=require('node:test');
const assert=require('node:assert/strict');
const model=require('../../public/assets/js/lab-progress.js');

test('only known objective identifiers persist, with no duplicates',()=>{
 assert.deepEqual(model.read('["identity","identity","unknown","audit",42]'),['identity','audit']);
 assert.deepEqual(model.read('{"identity":true}'),[]);
 assert.deepEqual(model.read('invalid'),[]);
 assert.deepEqual(model.read(null),[]);
 assert.deepEqual(model.read(' '.repeat(2049)),[]);
});
test('toggle and summary operate on normalized state',()=>{
 let state=model.update([],'commerce',true);
 state=model.update(state,'identity',true);
 assert.deepEqual(state,['identity','commerce']);
 assert.deepEqual(model.update(state,'unknown',true),state);
 assert.deepEqual(model.update(state,'identity',false),['commerce']);
 assert.deepEqual(model.summarize(state),{completed:2,total:8,percent:25});
 assert.deepEqual(model.summarize(model.IDS),{completed:8,total:8,percent:100});
 assert.deepEqual(model.summarize([]),{completed:0,total:8,percent:0});
});
