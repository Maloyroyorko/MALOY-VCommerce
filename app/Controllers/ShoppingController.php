<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;

use MaloyVCommerce\Core\Http\{ApiInput,Request,Response};
use MaloyVCommerce\Services\Shopping\ShoppingService;

final class ShoppingController
{
    public function __construct(private readonly ShoppingService $shopping) {}

    public function handle(Request $r,int $user,string $action):Response
    {
        try{
            if($action==='cart.read')return Response::json($this->shopping->cart($user));
            if($action==='wish.read')return Response::json($this->shopping->wishlist($user));
            if($action==='coupons.read')return Response::json($this->shopping->coupons());
            if($action==='coupon.clear'){$this->shopping->clearCoupon($user);return Response::json($this->shopping->cart($user));}
            $d=ApiInput::json($r);if($d instanceof Response)return $d;
            if($action==='coupons.save'){$this->shopping->saveCoupon($d,$user);return new Response('',204,['Cache-Control'=>'no-store']);}
            ApiInput::allowFields($d, match($action){
                'cart.add','cart.update'=>['variant_id','quantity'],
                'cart.remove'=>['variant_id'],
                'wish.add','wish.remove'=>['product_id'],
                'wish.move'=>['product_id','variant_id','quantity'],
                'coupon.apply'=>['code'],
                default=>[],
            });
            if($action==='coupon.apply'){
                if(!is_string($d['code']??null))throw new \InvalidArgumentException('Coupon code required.');
                return $this->shopping->applyCoupon($user,$d['code'])?Response::json($this->shopping->cart($user)):Response::json(['error'=>'Coupon not eligible.'],422);
            }
            $ok=match($action){
                'cart.add'=>$this->shopping->changeQuantity($user,self::positive($d,'variant_id'),self::positive($d,'quantity'),true),
                'cart.update'=>$this->shopping->changeQuantity($user,self::positive($d,'variant_id'),self::positive($d,'quantity')),
                'cart.remove'=>$this->shopping->removeCart($user,self::positive($d,'variant_id')),
                'wish.add'=>$this->shopping->addWish($user,self::positive($d,'product_id')),
                'wish.remove'=>$this->shopping->removeWish($user,self::positive($d,'product_id')),
                'wish.move'=>$this->shopping->moveWish($user,self::positive($d,'product_id'),self::positive($d,'variant_id'),self::positive($d,'quantity')),
                default=>false,
            };
            if(!$ok)return Response::json(['error'=>'Item unavailable or not found.'],404);
            return Response::json(str_starts_with($action,'cart.')||$action==='wish.move'?$this->shopping->cart($user):$this->shopping->wishlist($user));
        }catch(\InvalidArgumentException $e){return Response::json(['error'=>$e->getMessage()],422);}
    }
    private static function positive(array $d,string $name):int{
        $v=$d[$name]??null;if(!is_int($v)||$v<1)throw new \InvalidArgumentException('Invalid '.$name.'.');return $v;
    }
}
