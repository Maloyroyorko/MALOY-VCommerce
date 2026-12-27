<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Http;

/** Browser protection defaults. Endpoint-specific stricter policies take precedence. */
final class SecurityHeaders {
 public const CSP="default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; connect-src 'self'; font-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'";
 public const PERMISSIONS='camera=(), microphone=(), geolocation=()';
 public static function apply(Response $r):Response{
  $headers=$r->headers;$keys=array_change_key_case($headers,CASE_LOWER);
  $defaults=['X-Content-Type-Options'=>'nosniff','X-Frame-Options'=>'DENY','Referrer-Policy'=>'no-referrer','Permissions-Policy'=>self::PERMISSIONS];
  if(str_starts_with(strtolower((string)($keys['content-type']??'')),'text/html'))$defaults['Content-Security-Policy']=self::CSP;
  foreach($defaults as $name=>$value)if(!array_key_exists(strtolower($name),$keys))$headers[$name]=$value;
  return new Response($r->body,$r->status,$headers);
 }
}
