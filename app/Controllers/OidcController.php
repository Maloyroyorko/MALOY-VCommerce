<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;
use MaloyVCommerce\Core\Http\{ApiInput,Request,Response};
use MaloyVCommerce\Services\Oidc\Provider;

final class OidcController {
 public function __construct(private readonly Provider $provider){}
 private static function error(string $code,int $status=400):Response{
  $h=['Content-Type'=>'application/json; charset=UTF-8','Cache-Control'=>'no-store','Pragma'=>'no-cache'];
  if($status===401)$h['WWW-Authenticate']='Bearer';
  return new Response(json_encode(['error'=>$code],JSON_THROW_ON_ERROR),$status,$h);
 }
 private static function json(array $d):Response{return new Response(json_encode($d,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),200,['Content-Type'=>'application/json; charset=UTF-8','Cache-Control'=>'no-store','Pragma'=>'no-cache']);}
 private function form(Request $r):?array{
  if(strtolower(trim(explode(';',ApiInput::header($r,'content-type'),2)[0]))!=='application/x-www-form-urlencoded'||strlen($r->body)>8192)return null;
  $out=[];foreach(explode('&',$r->body) as $pair){
   $parts=explode('=',$pair,2);if(count($parts)!==2||preg_match('/%(?![A-Fa-f0-9]{2})/',$pair))return null;
   $k=urldecode($parts[0]);$v=urldecode($parts[1]);
   if(!in_array($k,['grant_type','client_id','redirect_uri','code','code_verifier'],true)||array_key_exists($k,$out))return null;
   $out[$k]=$v;
  }return $out;
 }
 public function handle(Request $r,string $action):Response{
  if($action==='discovery')return self::json($this->provider->metadata()+['authorization_response_iss_parameter_supported'=>true]);
  if($action==='jwks')return self::json($this->provider->jwks());
  if($action==='authorize'&&$r->method==='GET'){
   try{$this->provider->validateAuthorization($r->query);}catch(\InvalidArgumentException){return self::error('invalid_request');}
   return new Response((string)file_get_contents(BASE_PATH.'/resources/oidc-consent.html'),200,[
    'Content-Type'=>'text/html; charset=UTF-8','Cache-Control'=>'no-store','Referrer-Policy'=>'no-referrer','X-Frame-Options'=>'DENY',
    'Content-Security-Policy'=>"default-src 'none'; script-src 'self'; style-src 'self'; connect-src 'self'; form-action 'none'; frame-ancestors 'none'; base-uri 'none'"
   ]);
  }
  if($action==='authorize'){
   if(ApiInput::header($r,'origin')!==$this->provider->issuer)return self::error('invalid_request');
   $p=ApiInput::json($r);if($p instanceof Response)return self::error('invalid_request',$p->status);
   if(!is_bool($p['approve']??null))return self::error('invalid_request');
   try{$redirect=$this->provider->decide($p,ApiInput::bearer($r),$p['approve']);}catch(\InvalidArgumentException){return self::error('invalid_request');}
   return $redirect===null?self::error('login_required',401):self::json(['redirect_uri'=>$redirect]);
  }
  if($action==='token'){
   $p=$this->form($r);if($p===null)return self::error('invalid_request');
   if(($p['grant_type']??null)!=='authorization_code')return self::error('unsupported_grant_type');
   if(($p['client_id']??null)!==Provider::CLIENT)return self::error('invalid_client',401);
   $token=$this->provider->exchange($p);return $token===null?self::error('invalid_grant'):self::json($token);
  }
  if($action==='userinfo'){
   $header=ApiInput::header($r,'authorization');
   $user=preg_match('/\ABearer (oidc_[A-Za-z0-9_-]{43})\z/i',$header,$m)?$this->provider->userinfo($m[1]):null;
   return $user===null?self::error('invalid_token',401):self::json($user);
  }
  if($action==='consents'||$action==='revoke'){
   if($action==='revoke'&&ApiInput::header($r,'origin')!==$this->provider->issuer)return self::error('invalid_request');
   $data=$this->provider->consents(ApiInput::bearer($r),$action==='revoke');
   return $data===null?self::error('login_required',401):($action==='revoke'?new Response('',204,['Cache-Control'=>'no-store']):self::json($data));
  }
  return self::error('invalid_request');
 }
}
