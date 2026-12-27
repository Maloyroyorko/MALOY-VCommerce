<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;
use MaloyVCommerce\Core\Http\{ApiInput,Request,Response};
use MaloyVCommerce\Services\Management\ManagementService;
use MaloyVCommerce\Services\Catalogue\CatalogueService as C;
final class ManagementController {
 public function __construct(private readonly ManagementService $svc){}
 public function handle(Request $r,int $actor,bool $admin,string $action):Response{
  try{
   if($r->method==='GET'){
    $page=C::queryInt($r->query,'page',1,1,1000);
    $result=match($action){'store'=>['store'=>$this->svc->store($actor)],'dashboard'=>$this->svc->dashboard($actor,$admin),'shipping'=>$this->svc->shipping($actor,$admin,C::queryInt($r->query,'line',0,1,PHP_INT_MAX)),default=>$this->svc->listing($actor,$admin,$action,$page)};
   }else{
    $d=ApiInput::json($r);if($d instanceof Response)return $d;
    $result=match($action){
     'store'=>$this->svc->saveStore($actor,$d),
     'fulfilment'=>$this->svc->fulfil($actor,$admin,C::id($d['line_id']??null),self::str($d['status']??null)),
     'users/action'=>$this->svc->manageUser($actor,C::id($d['user_id']??null),self::str($d['action']??null)),
     'inventory/adjust'=>$this->svc->adminStock($actor,C::id($d['variant_id']??null),self::num($d['quantity']??null)),
     'products/archive'=>$this->svc->archive($actor,C::id($d['product_id']??null)),default=>null};
   }
   if($result===null||$result===false)return Response::json(['error'=>'Not found.'],404);
   return $result===true?new Response('',204,['Cache-Control'=>'no-store']):Response::json($result);
  }catch(\DomainException $e){return Response::json(['error'=>$e->getMessage()],403);}
   catch(\InvalidArgumentException $e){return Response::json(['error'=>$e->getMessage()],422);}
   catch(\PDOException $e){if($e->getCode()==='23000')return Response::json(['error'=>'Conflicting reference.'],409);throw $e;}
 }
 private static function str(mixed $v):string{if(!is_string($v))throw new \InvalidArgumentException('Invalid field.');return $v;}
 private static function num(mixed $v):int{if(!is_int($v))throw new \InvalidArgumentException('Invalid integer.');return $v;}
}
