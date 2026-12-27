<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;
use MaloyVCommerce\Core\Http\{ApiInput,Request,Response};
use MaloyVCommerce\Services\Checkout\CheckoutService;

final class CheckoutController {
    public function __construct(private readonly CheckoutService $service,private readonly bool $testEnabled) {}
    public function handle(Request $r,int $user,string $action):Response {
        try {
            if($action==='history')return Response::json($this->service->history($user)+['test_payments_enabled'=>$this->testEnabled]);
            if($action==='detail'||$action==='invoice'){
                $ref=$r->query['ref']??null;
                if(!is_string($ref))throw new \InvalidArgumentException('Reference required.');
                $order=$this->service->detail($user,$ref);
                if(!$order||($action==='invoice'&&$order['status']!=='paid'))return Response::json(['error'=>'Not found.'],404);
                return Response::json($order);
            }
            if($action==='pay'&&!$this->testEnabled)return Response::json(['error'=>'Local test payment disabled.'],403);
            $data=ApiInput::json($r);if($data instanceof Response)return $data;
            ApiInput::allowFields($data,$action==='place'?['address_id','request_key']:['ref']);
            if($action==='place'){
                if(!is_int($data['address_id']??null)||$data['address_id']<1||!is_string($data['request_key']??null))throw new \InvalidArgumentException('Address and request key required.');
                return Response::json($this->service->place($user,$data['address_id'],$data['request_key']));
            }
            if(!is_string($data['ref']??null))throw new \InvalidArgumentException('Reference required.');
            $order=$this->service->settle($user,$data['ref'],$action);
            if(!$order)return Response::json(['error'=>'Not found.'],404);
            if(($action==='pay'&&$order['status']!=='paid')||($action==='cancel'&&$order['status']==='paid'))return Response::json(['error'=>'Order cannot perform that transition.','status'=>$order['status']],409);
            return Response::json($order);
        }catch(\InvalidArgumentException $e){return Response::json(['error'=>$e->getMessage()],422);}
    }
}
