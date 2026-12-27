<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Http;

/** Fixed scopes; neither request paths nor caller-provided identity become stored keys. */
final class RatePolicy {
 public const WINDOW_SECONDS=60;
 public const LIMITS=['auth'=>40,'read'=>300,'write'=>180,'oidc'=>90];

 public static function scope(Request $r):?string {
  $path=Request::normalizePath($r->path);$method=strtoupper($r->method);
  if($path==='/.well-known/openid-configuration'||str_starts_with($path,'/oidc/'))return 'oidc';
  if(!ApiResponse::applies($r))return null;
  if($method==='POST'&&str_starts_with($path,'/api/v1/auth/'))return 'auth';
  return in_array($method,['GET','HEAD','OPTIONS'],true)?'read':'write';
 }
 public static function bucket(string $peer):int {
  // Canonical binary IP and a finite bucket space. Missing/invalid peers share one bucket.
  $packed=filter_var($peer,FILTER_VALIDATE_IP)!==false?inet_pton($peer):false;
  return $packed===false?0:ord(hash('sha256',$packed,true)[0]);
 }
}
