<?php
declare(strict_types=1);
use MaloyVCommerce\Core\Config;
use MaloyVCommerce\Core\Database\Database;
use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\Response;
use MaloyVCommerce\Core\Router;
use MaloyVCommerce\Controllers\HealthController;
use MaloyVCommerce\Controllers\HomeController;
use MaloyVCommerce\Controllers\RegistrationController;
use MaloyVCommerce\Services\Auth\RegistrationService;
use MaloyVCommerce\Controllers\SessionController;
use MaloyVCommerce\Services\Auth\SessionService;
use MaloyVCommerce\Controllers\PasswordController;
use MaloyVCommerce\Services\Auth\PasswordService;

return static function(Database $database, Config $config):Router {
$router = new Router();
$router->get('/', [HomeController::class, 'index']);
$router->get('/health/live', [HealthController::class, 'live']);
$router->get('/health/ready', [HealthController::class, 'ready']);
$router->get('/api/v1/meta', static fn(): Response => Response::json(['name'=>'MALOY VCommerce','api_version'=>'1','release'=>'1.0.0','currency'=>'BDT']));
$router->post('/api/v1/auth/register', static function (Request $request) use ($database): Response {
    $controller = new RegistrationController(new RegistrationService($database->connection()));
    return $controller->register($request);
});

$sessionController = static fn(): SessionController => new SessionController(new SessionService($database->connection()));
$router->post('/api/v1/auth/login', static fn(Request $request): Response => $sessionController()->login($request));
$router->post('/api/v1/auth/logout', static fn(Request $request): Response => $sessionController()->logout($request));
$router->get('/api/v1/auth/session', static fn(Request $request): Response => $sessionController()->current($request));

$router->post('/api/v1/auth/password', static function (Request $request) use ($database): Response {
    return (new PasswordController(new PasswordService($database->connection())))->change($request);
});

$recovery = static fn() => new \MaloyVCommerce\Controllers\RecoveryController(
    new \MaloyVCommerce\Services\Auth\RecoveryService($database->connection(),
        new \MaloyVCommerce\Services\Auth\LocalMailbox(BASE_PATH . '/storage/private/mail')));
$router->post('/api/v1/auth/reset/request', static fn(Request $r): Response => $recovery()->issue($r, 'reset'));
$router->post('/api/v1/auth/reset/confirm', static fn(Request $r): Response => $recovery()->consume($r, 'reset'));
$router->post('/api/v1/auth/verify/request', static fn(Request $r): Response => $recovery()->issue($r, 'verify'));
$router->post('/api/v1/auth/verify/confirm', static fn(Request $r): Response => $recovery()->consume($r, 'verify'));

foreach ([
    ['GET', '/api/v1/profile', 'profile.own', 'profile.read'],
    ['PUT', '/api/v1/profile', 'profile.own', 'profile.update'],
    ['DELETE', '/api/v1/profile', 'profile.own', 'profile.clear'],
    ['GET', '/api/v1/addresses', 'address.own', 'address.list'],
    ['POST', '/api/v1/addresses', 'address.own', 'address.create'],
    ['PUT', '/api/v1/addresses', 'address.own', 'address.update'],
    ['DELETE', '/api/v1/addresses', 'address.own', 'address.delete'],
    ['GET', '/api/v1/sessions', 'session.own', 'session.list'],
    ['POST', '/api/v1/sessions/revoke', 'session.own', 'session.revoke'],
    ['GET', '/api/v1/audit', 'audit.own', 'audit.list'],
    ['GET', '/api/v1/admin/summary', 'admin.summary', 'admin.summary'],
] as [$method, $path, $permission, $action]) {
    $router->add($method, $path, static function (Request $request) use ($database, $permission, $action): Response {
        $pdo = $database->connection();
        $middleware = new \MaloyVCommerce\Core\Http\PermissionMiddleware(
            new SessionService($pdo), new \MaloyVCommerce\Services\Auth\PermissionService($pdo));
        $controller = new \MaloyVCommerce\Controllers\AccountController(new \MaloyVCommerce\Services\Auth\AccountService($pdo));
        return $middleware->handle($request, $permission, static fn(Request $r, int $id): Response => $controller->handle($r, $id, $action));
    });
}

$catalogueController = static fn() => new \MaloyVCommerce\Controllers\CatalogueController(
    new \MaloyVCommerce\Services\Catalogue\CatalogueService($database->connection()));
foreach ([
    ['GET','/api/v1/catalogue/taxonomy','taxonomy'],
    ['GET','/api/v1/catalogue/products','list'],
    ['GET','/api/v1/catalogue/product','detail'],
    ['GET','/api/v1/catalogue/image','image'],
] as [$method,$path,$action]) {
    $router->add($method,$path,static fn(Request $r): Response => $catalogueController()->handle($r,$action));
}
foreach ([
    ['GET','/api/v1/seller/products','catalogue.manage.own','list'],
    ['GET','/api/v1/seller/product','catalogue.manage.own','detail'],
    ['POST','/api/v1/seller/product','catalogue.manage.own','product.save'],
    ['DELETE','/api/v1/seller/product','catalogue.manage.own','archive'],
    ['POST','/api/v1/seller/variant','catalogue.manage.own','variant.save'],
    ['POST','/api/v1/seller/stock','catalogue.manage.own','stock'],
    ['GET','/api/v1/seller/image','catalogue.manage.own','image'],
    ['POST','/api/v1/seller/image','catalogue.manage.own','image.add'],
    ['DELETE','/api/v1/seller/image','catalogue.manage.own','image.delete'],
    ['GET','/api/v1/admin/catalogue/taxonomy','catalogue.taxonomy.manage','taxonomy.all'],
    ['POST','/api/v1/admin/catalogue/category','catalogue.taxonomy.manage','category.save'],
    ['POST','/api/v1/admin/catalogue/brand','catalogue.taxonomy.manage','brand.save'],
] as [$method,$path,$permission,$action]) {
    $router->add($method,$path,static function(Request $r) use($database,$catalogueController,$permission,$action): Response {
        $pdo=$database->connection();
        $middleware=new \MaloyVCommerce\Core\Http\PermissionMiddleware(
            new SessionService($pdo),new \MaloyVCommerce\Services\Auth\PermissionService($pdo));
        return $middleware->handle($r,$permission,static fn(Request $req,int $id): Response => $catalogueController()->handle($req,$action,$id));
    });
}
foreach ([
    ['GET','/api/v1/cart','shopping.own','cart.read'],
    ['POST','/api/v1/cart/items','shopping.own','cart.add'],
    ['PUT','/api/v1/cart/items','shopping.own','cart.update'],
    ['DELETE','/api/v1/cart/items','shopping.own','cart.remove'],
    ['POST','/api/v1/cart/coupon','shopping.own','coupon.apply'],
    ['DELETE','/api/v1/cart/coupon','shopping.own','coupon.clear'],
    ['GET','/api/v1/wishlist','shopping.own','wish.read'],
    ['POST','/api/v1/wishlist/items','shopping.own','wish.add'],
    ['DELETE','/api/v1/wishlist/items','shopping.own','wish.remove'],
    ['POST','/api/v1/wishlist/move','shopping.own','wish.move'],
    ['GET','/api/v1/admin/coupons','shopping.coupons.manage','coupons.read'],
    ['POST','/api/v1/admin/coupons','shopping.coupons.manage','coupons.save'],
] as [$method,$path,$permission,$action]){
    $router->add($method,$path,static function(Request $r)use($database,$permission,$action):Response{
        $pdo=$database->connection();
        $middleware=new \MaloyVCommerce\Core\Http\PermissionMiddleware(
            new SessionService($pdo),new \MaloyVCommerce\Services\Auth\PermissionService($pdo));
        $controller=new \MaloyVCommerce\Controllers\ShoppingController(new \MaloyVCommerce\Services\Shopping\ShoppingService($pdo));
        return $middleware->handle($r,$permission,static fn(Request $req,int $id):Response=>$controller->handle($req,$id,$action));
    });
}
foreach ([
    ['GET','/api/v1/orders','history'],
    ['GET','/api/v1/orders/detail','detail'],
    ['GET','/api/v1/orders/invoice','invoice'],
    ['POST','/api/v1/checkout','place'],
    ['POST','/api/v1/orders/pay-test','pay'],
    ['POST','/api/v1/orders/cancel','cancel'],
] as [$method,$path,$action]){
    $router->add($method,$path,static function(Request $r)use($database,$config,$action):Response{
        $pdo=$database->connection();
        $mw=new \MaloyVCommerce\Core\Http\PermissionMiddleware(new SessionService($pdo),new \MaloyVCommerce\Services\Auth\PermissionService($pdo));
        $enabled=in_array($config->get('app.env'),['local','test'],true)&&$config->get('checkout.test_payments')===true;
        $controller=new \MaloyVCommerce\Controllers\CheckoutController(new \MaloyVCommerce\Services\Checkout\CheckoutService($pdo),$enabled);
        return $mw->handle($r,'checkout.own',static fn(Request $req,int $id):Response=>$controller->handle($req,$id,$action));
    });
}
foreach ([
 ['GET','seller','store'],['PUT','seller','store'],['GET','seller','dashboard'],['GET','seller','inventory'],['GET','seller','order-lines'],['GET','seller','shipping'],['POST','seller','fulfilment'],
 ['GET','admin','dashboard'],['GET','admin','inventory'],['GET','admin','order-lines'],['GET','admin','shipping'],['POST','admin','fulfilment'],['GET','admin','users'],['POST','admin','users/action'],['GET','admin','stores'],['POST','admin','inventory/adjust'],['POST','admin','products/archive'],['GET','admin','audit'],['GET','admin','orders']
] as [$method,$scope,$path]){
 $router->add($method,'/api/v1/'.$scope.'/'.$path,static function(Request $r)use($database,$scope,$path):Response{
  $pdo=$database->connection();$admin=$scope==='admin';
  $mw=new \MaloyVCommerce\Core\Http\PermissionMiddleware(new SessionService($pdo),new \MaloyVCommerce\Services\Auth\PermissionService($pdo));
  $controller=new \MaloyVCommerce\Controllers\ManagementController(new \MaloyVCommerce\Services\Management\ManagementService($pdo));
  return $mw->handle($r,$admin?'admin.manage':'seller.manage',static fn(Request $req,int $id):Response=>$controller->handle($req,$id,$admin,$path));
 });
}
// The provider is separate from commerce REST sessions and is disabled by default.
foreach ([
 ['GET','/.well-known/openid-configuration','discovery'],
 ['GET','/oidc/jwks','jwks'],
 ['GET','/oidc/authorize','authorize'],
 ['POST','/oidc/authorize','authorize'],
 ['POST','/oidc/token','token'],
 ['GET','/oidc/userinfo','userinfo'],
 ['GET','/oidc/consents','consents'],
 ['POST','/oidc/consents/revoke','revoke']
] as [$method,$path,$action]){
 $router->add($method,$path,static function(Request $r)use($database,$config,$action):Response{
  if($config->get('oidc.enabled')!==true||!in_array($config->get('app.env'),['local','test','testing'],true))return Response::json(['error'=>'not_found'],404);
  try{
   $provider=new \MaloyVCommerce\Services\Oidc\Provider($database->connection(),(string)$config->get('oidc.issuer'),new \MaloyVCommerce\Services\Oidc\SigningKey(BASE_PATH.'/storage/private/oidc-signing.pem'));
   return (new \MaloyVCommerce\Controllers\OidcController($provider))->handle($r,$action);
  }catch(\Throwable $e){error_log('OIDC request failed: '.$e::class);return Response::json(['error'=>'server_error'],503);}
 });
}
foreach([
 ['GET','/api/v1/documents','documents.own','list'],
 ['POST','/api/v1/documents','documents.own','upload'],
 ['DELETE','/api/v1/documents','documents.own','delete'],
 ['GET','/api/v1/documents/download','documents.own','download'],
 ['POST','/api/v1/documents/invoice','checkout.own','invoice']
] as [$method,$path,$permission,$action]){
 $router->add($method,$path,static function(Request $r)use($database,$config,$permission,$action):Response{
  $pdo=$database->connection();
  $middleware=new \MaloyVCommerce\Core\Http\PermissionMiddleware(new SessionService($pdo),new \MaloyVCommerce\Services\Auth\PermissionService($pdo));
  return $middleware->handle($r,$permission,static function(Request $req,int $user)use($pdo,$config,$action):Response{
   $renderer=null;
   if($action==='invoice'){
    $mode=$config->get('documents.renderer','local');
    if($mode==='worker')$renderer=static fn(array $lines):string=>(new \MaloyVCommerce\Services\Documents\WorkerClient((string)$config->get('documents.service_token')))->render($lines);
    elseif($mode!=='local')return Response::json(['error'=>'Document renderer unavailable.'],503);
   }
   return (new \MaloyVCommerce\Controllers\DocumentController(new \MaloyVCommerce\Services\Documents\DocumentService($pdo,$renderer)))->handle($req,$user,$action);
  });
 });
}
    return $router;
};
