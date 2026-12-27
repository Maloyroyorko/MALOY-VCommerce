<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;

use MaloyVCommerce\Core\Http\{ApiInput,Request,Response};
use MaloyVCommerce\Services\Catalogue\CatalogueService;
use PDOException;

final class CatalogueController
{
    public function __construct(private readonly CatalogueService $catalogue) {}

    public function handle(Request $r,string $action,?int $owner=null): Response
    {
        try {
            if($action==='taxonomy'||$action==='taxonomy.all')return Response::json($this->catalogue->taxonomy($action==='taxonomy.all'));
            if($action==='list')return Response::json($this->catalogue->listing($r->query,$owner));
            if($action==='detail'){
                $item=$this->catalogue->detail(CatalogueService::queryInt($r->query,'id',0,1,PHP_INT_MAX),$owner);
                return $item===null?self::missing():Response::json($item);
            }
            if($action==='image'){
                $image=$this->catalogue->image(CatalogueService::queryInt($r->query,'id',0,1,PHP_INT_MAX),$owner);
                return $image===null?self::missing():new Response($image['image_bytes'],200,[
                    'Content-Type'=>$image['content_type'],'Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff',
                    'Content-Disposition'=>'inline','Content-Security-Policy'=>"default-src 'none'; sandbox"]);
            }
            if($owner===null)return Response::json(['error'=>'Authentication required.'],401);
            if($action==='image.add'){
                if(strlen($r->body)>524288)return Response::json(['error'=>'Image too large.'],413);
                $type=strtolower(trim(ApiInput::header($r,'content-type')));
                if(!in_array($type,['image/jpeg','image/png'],true))return Response::json(['error'=>'JPEG or PNG required.'],415);
                $id=$this->catalogue->addImage($owner,CatalogueService::queryInt($r->query,'product_id',0,1,PHP_INT_MAX),$r->body,$type);
                return $id===null?self::missing():Response::json(['id'=>$id],201);
            }
            $d=ApiInput::json($r);if($d instanceof Response)return $d;
            if(in_array($action,['category.save','brand.save','product.save','variant.save'],true)){
                $id=match($action){
                    'category.save'=>$this->catalogue->saveTaxonomy('category',$d,$owner),
                    'brand.save'=>$this->catalogue->saveTaxonomy('brand',$d,$owner),
                    'product.save'=>$this->catalogue->saveProduct($owner,$d),
                    'variant.save'=>$this->catalogue->saveVariant($owner,$d)
                };
                return $id===null?self::missing():Response::json(['id'=>$id],isset($d['id'])?200:201);
            }
            $ok=match($action){
                'archive'=>$this->catalogue->archive($owner,CatalogueService::id($d['id']??null)),
                'stock'=>$this->catalogue->setStock($owner,CatalogueService::id($d['product_id']??null),CatalogueService::id($d['variant_id']??null),$d['quantity']??null),
                'image.delete'=>$this->catalogue->deleteImage($owner,CatalogueService::id($d['product_id']??null),CatalogueService::id($d['id']??null)),
                default=>false,
            };
            return $ok?new Response('',204,['Cache-Control'=>'no-store']):self::missing();
        }catch(\InvalidArgumentException $e){return Response::json(['error'=>$e->getMessage()],422);}
        catch(PDOException $e){if($e->getCode()==='23000')return Response::json(['error'=>'Conflicting or missing catalogue reference.'],409);throw $e;}
    }
    private static function missing(): Response{return Response::json(['error'=>'Not found.'],404);}
}
