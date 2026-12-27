<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;
use MaloyVCommerce\Core\Http\Request;use MaloyVCommerce\Core\Http\Response;
final class HealthController {
 public function live(Request $request):Response{return Response::json(['status'=>'alive','service'=>'maloy-vcommerce']);}
 public function ready(Request $request):Response{try{$check=require dirname(__DIR__,2).'/bootstrap/database-health.php';$ok=$check();return Response::json(['status'=>$ok?'ready':'not_ready','checks'=>['database'=>$ok?'ok':'failed']],$ok?200:503);}catch(\Throwable){return Response::json(['status'=>'not_ready','checks'=>['database'=>'failed']],503);}}
}
