<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;
use MaloyVCommerce\Core\Http\{ApiInput,Request,Response};
use MaloyVCommerce\Services\Documents\DocumentService;
use MaloyVCommerce\Services\Catalogue\CatalogueService;

final class DocumentController {
 public function __construct(private readonly DocumentService $documents){}
 private static function missing():Response{return Response::json(['error'=>'Document or paid order not found.'],404);}
 private static function field(mixed $v):string{if(!is_string($v))throw new \InvalidArgumentException('Required text field.');return $v;}
 public function handle(Request $r,int $user,string $action):Response{
  try{
   if($action==='list')return Response::json($this->documents->list($user,CatalogueService::queryInt($r->query,'page',1,1,1000)));
   if($action==='download'){
    $d=$this->documents->download($user,self::field($r->query['ref']??null));if(!$d)return self::missing();
    $pdf=$d['kind']==='invoice';$name=($pdf?'invoice-':'note-').$d['public_id'].($pdf?'.pdf':'.txt');
    return new Response($d['content_bytes'],200,['Content-Type'=>$pdf?'application/pdf':'text/plain; charset=UTF-8','Content-Disposition'=>'attachment; filename="'.$name.'"','Content-Length'=>(string)$d['size_bytes'],'Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox"]);
   }
   if($action==='upload'){
    if(strtolower(trim(explode(';',ApiInput::header($r,'content-type'),2)[0]))!=='text/plain')return Response::json(['error'=>'UTF-8 text/plain required.'],415);
    if(strlen($r->body)>DocumentService::MAX_UPLOAD)return Response::json(['error'=>'Document too large.'],413);
    return Response::json($this->documents->upload($user,self::field($r->query['title']??null),$r->body),201);
   }
   $d=ApiInput::json($r);if($d instanceof Response)return $d;
   ApiInput::allowFields($d,$action==='invoice'?['order_ref']:['ref']);
   if($action==='invoice'){
    $invoice=$this->documents->invoice($user,self::field($d['order_ref']??null));
    return $invoice?Response::json($invoice):self::missing();
   }
   if($action==='delete')return $this->documents->deleteNote($user,self::field($d['ref']??null))?new Response('',204,['Cache-Control'=>'no-store']):self::missing();
   return self::missing();
  }catch(\InvalidArgumentException $e){return Response::json(['error'=>$e->getMessage()],422);}
   catch(\OverflowException $e){return Response::json(['error'=>$e->getMessage()],409);}
   catch(\DomainException $e){return Response::json(['error'=>$e->getMessage()],403);}
 }
}
