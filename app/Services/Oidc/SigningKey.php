<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Oidc;

final class SigningKey {
 private \OpenSSLAsymmetricKey $key;
 private array $jwk;
 public function __construct(string $path){
  if(!is_file($path)||!is_readable($path))throw new \RuntimeException('OIDC signing key is unavailable.');
  $key=openssl_pkey_get_private((string)file_get_contents($path));
  if($key===false)throw new \RuntimeException('Invalid OIDC signing key.');
  $details=openssl_pkey_get_details($key);
  if(!$details||$details['type']!==OPENSSL_KEYTYPE_RSA||$details['bits']<2048)throw new \RuntimeException('RSA signing key required.');
  $this->key=$key;
  $n=self::b64($details['rsa']['n']);$e=self::b64($details['rsa']['e']);
  $kid=self::b64(hash('sha256',json_encode(['e'=>$e,'kty'=>'RSA','n'=>$n],JSON_THROW_ON_ERROR),true));
  $this->jwk=['kty'=>'RSA','use'=>'sig','alg'=>'RS256','kid'=>$kid,'n'=>$n,'e'=>$e];
 }
 public static function b64(string $bytes):string{return rtrim(strtr(base64_encode($bytes),'+/','-_'),'=');}
 public static function create(string $path):void{
  if(file_exists($path))throw new \RuntimeException('Signing key already exists; refusing overwrite.');
  $key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>2048]);
  if(!$key||!openssl_pkey_export($key,$pem))throw new \RuntimeException('Key generation failed.');
  $previous=umask(0077);
  try{$file=fopen($path,'x');if(!$file)throw new \RuntimeException('Cannot create key file.');
   try{if(!chmod($path,0600)||fwrite($file,$pem)!==strlen($pem))throw new \RuntimeException('Cannot write key file.');}
   catch(\Throwable $e){fclose($file);unlink($path);throw $e;}fclose($file);
  }finally{umask($previous);}
 }
 public function jwks():array{return ['keys'=>[$this->jwk]];}
 public function sign(array $claims):string{
  $header=['typ'=>'JWT','alg'=>'RS256','kid'=>$this->jwk['kid']];
  $input=self::b64(json_encode($header,JSON_THROW_ON_ERROR)).'.'.self::b64(json_encode($claims,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
  if(!openssl_sign($input,$signature,$this->key,OPENSSL_ALGO_SHA256))throw new \RuntimeException('Signing failed.');
  return $input.'.'.self::b64($signature);
 }
}
