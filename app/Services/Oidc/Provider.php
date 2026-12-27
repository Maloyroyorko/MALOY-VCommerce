<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Oidc;
use PDO;

final class Provider {
 public const CLIENT='vcommerce-local-demo';
 public const SCOPES=['openid','profile','email'];
 public const CODE_TTL=90;
 public const TOKEN_TTL=300;
 public function __construct(private readonly PDO $pdo,public readonly string $issuer,private readonly SigningKey $key){
  if(!preg_match('~\Ahttp://127\.0\.0\.1:[1-9][0-9]{0,4}\z~D',$issuer)||((int)parse_url($issuer,PHP_URL_PORT))>65535)throw new \InvalidArgumentException('Loopback issuer required.');
 }
 public function callback():string{return $this->issuer.'/oidc-callback.html';}
 public function metadata():array{return [
  'issuer'=>$this->issuer,'authorization_endpoint'=>$this->issuer.'/oidc/authorize',
  'token_endpoint'=>$this->issuer.'/oidc/token','userinfo_endpoint'=>$this->issuer.'/oidc/userinfo','jwks_uri'=>$this->issuer.'/oidc/jwks',
  'response_types_supported'=>['code'],'response_modes_supported'=>['query'],'grant_types_supported'=>['authorization_code'],
  'subject_types_supported'=>['public'],'id_token_signing_alg_values_supported'=>['RS256'],'token_endpoint_auth_methods_supported'=>['none'],
  'scopes_supported'=>self::SCOPES,'claims_supported'=>['iss','sub','aud','exp','iat','nonce','name','email','email_verified'],
  'code_challenge_methods_supported'=>['S256'],'request_parameter_supported'=>false,'request_uri_parameter_supported'=>false
 ];}
 public function jwks():array{return $this->key->jwks();}
 public function validateAuthorization(array $p):array{
  if(($p['client_id']??null)!==self::CLIENT||($p['redirect_uri']??null)!==$this->callback())throw new \InvalidArgumentException('Invalid client or callback.');
  if(($p['response_type']??null)!=='code'||($p['code_challenge_method']??null)!=='S256')throw new \InvalidArgumentException('Authorization code and S256 required.');
  foreach(['state','nonce'] as $name)if(!is_string($p[$name]??null)||!preg_match('/\A[A-Za-z0-9_-]{22,128}\z/',$p[$name]))throw new \InvalidArgumentException('Invalid transaction parameter.');
  if(!is_string($p['code_challenge']??null)||!preg_match('/\A[A-Za-z0-9_-]{43}\z/',$p['code_challenge']))throw new \InvalidArgumentException('Invalid PKCE challenge.');
  if(!is_string($p['scope']??null)||strlen($p['scope'])>128)throw new \InvalidArgumentException('Invalid scope.');
  $scopes=explode(' ',$p['scope']);
  if(!in_array('openid',$scopes,true)||count(array_unique($scopes))!==count($scopes)||array_diff($scopes,self::SCOPES))throw new \InvalidArgumentException('Invalid scope.');
  if(isset($p['request'])||isset($p['request_uri'])||isset($p['prompt'])||isset($p['response_mode'])&&$p['response_mode']!=='query')throw new \InvalidArgumentException('Unsupported authorization parameter.');
  return ['client_id'=>self::CLIENT,'redirect_uri'=>$this->callback(),'scope'=>implode(' ',array_intersect(self::SCOPES,$scopes)),'state'=>$p['state'],'nonce'=>$p['nonce'],'challenge'=>$p['code_challenge']];
 }
 private function tx(callable $work):mixed{
  $this->pdo->beginTransaction();try{$out=$work();$this->pdo->commit();return $out;}catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
 }
 private function one(string $sql,array $params):array|false{$q=$this->pdo->prepare($sql);$q->execute($params);return $q->fetch(PDO::FETCH_ASSOC);}
 private function exec(string $sql,array $params):void{$q=$this->pdo->prepare($sql);$q->execute($params);}
 private function activeSession(string $token):array|false{
  if(!preg_match('/\A[0-9a-f]{64}\z/',$token))return false;
  $digest=hash('sha256',$token);
  $owner=$this->one('SELECT user_id FROM user_sessions WHERE session_token_hash=?',[$digest]);
  if(!$owner||!$this->one("SELECT id FROM users WHERE id=? AND status='active' AND email_verified_at IS NOT NULL FOR UPDATE",[$owner['user_id']]))return false;
  return $this->one('SELECT user_id,session_token_hash FROM user_sessions WHERE session_token_hash=? AND user_id=? AND revoked_at IS NULL AND expires_at>CURRENT_TIMESTAMP FOR UPDATE',[$digest,$owner['user_id']]);
 }
 public function decide(array $input,string $sessionToken,bool $approved):?string{
  $p=$this->validateAuthorization($input);
  return $this->tx(function()use($p,$sessionToken,$approved){
   $session=$this->activeSession($sessionToken);if(!$session)return null;
   if(!$approved){$this->exec("INSERT INTO audit_logs(actor_user_id,action,object_type) VALUES(?,'oidc.consent_denied','oidc')",[$session['user_id']]);return $this->callback().'?'.http_build_query(['error'=>'access_denied','state'=>$p['state'],'iss'=>$this->issuer],'','&',PHP_QUERY_RFC3986);}
   $this->exec('INSERT INTO oidc_grants(user_id,session_digest,client_id,scope) VALUES(?,?,?,?)',[$session['user_id'],$session['session_token_hash'],self::CLIENT,$p['scope']]);
   $grant=(int)$this->pdo->lastInsertId();
   $this->exec("INSERT INTO audit_logs(actor_user_id,action,object_type,object_id) VALUES(?,'oidc.consent_granted','oidc',?)",[$session['user_id'],(string)$grant]);
   $code=SigningKey::b64(random_bytes(32));
   $this->exec('INSERT INTO oidc_codes(digest,grant_id,redirect_uri,challenge,nonce,expires_at) VALUES(?,?,?,?,?,CURRENT_TIMESTAMP + INTERVAL 90 SECOND)',[hash('sha256',$code),$grant,$p['redirect_uri'],$p['challenge'],$p['nonce']]);
   return $this->callback().'?'.http_build_query(['code'=>$code,'state'=>$p['state'],'iss'=>$this->issuer],'','&',PHP_QUERY_RFC3986);
  });
 }
 public function exchange(array $p):?array{
  if(($p['grant_type']??null)!=='authorization_code'||($p['client_id']??null)!==self::CLIENT||($p['redirect_uri']??null)!==$this->callback())return null;
  if(!is_string($p['code']??null)||!preg_match('/\A[A-Za-z0-9_-]{43}\z/',$p['code'])||!is_string($p['code_verifier']??null)||!preg_match('/\A[A-Za-z0-9._~-]{43,128}\z/',$p['code_verifier']))return null;
  return $this->tx(function()use($p){
   $digest=hash('sha256',$p['code']);
   $g=$this->one("SELECT c.grant_id,c.challenge,c.nonce,g.user_id,g.scope FROM oidc_codes c JOIN oidc_grants g ON g.id=c.grant_id JOIN user_sessions s ON s.session_token_hash=g.session_digest AND s.user_id=g.user_id JOIN users u ON u.id=g.user_id WHERE c.digest=? AND c.redirect_uri=? AND c.consumed_at IS NULL AND c.expires_at>CURRENT_TIMESTAMP AND g.client_id=? AND g.revoked_at IS NULL AND s.revoked_at IS NULL AND s.expires_at>CURRENT_TIMESTAMP AND u.status='active' AND u.email_verified_at IS NOT NULL FOR UPDATE",[$digest,$this->callback(),self::CLIENT]);
   if(!$g||!hash_equals($g['challenge'],SigningKey::b64(hash('sha256',$p['code_verifier'],true))))return null;
   $this->exec('UPDATE oidc_codes SET consumed_at=CURRENT_TIMESTAMP WHERE digest=?',[$digest]);
   $access='oidc_'.SigningKey::b64(random_bytes(32));
   $this->exec('INSERT INTO oidc_access_tokens(digest,grant_id,expires_at) VALUES(?,?,CURRENT_TIMESTAMP + INTERVAL 300 SECOND)',[hash('sha256',$access),$g['grant_id']]);
   $now=time();
   $id=$this->key->sign(['iss'=>$this->issuer,'sub'=>(string)$g['user_id'],'aud'=>self::CLIENT,'iat'=>$now,'exp'=>$now+self::TOKEN_TTL,'nonce'=>$g['nonce']]);
   return ['access_token'=>$access,'token_type'=>'Bearer','expires_in'=>self::TOKEN_TTL,'scope'=>$g['scope'],'id_token'=>$id];
  });
 }
 public function userinfo(string $token):?array{
  if(!preg_match('/\Aoidc_[A-Za-z0-9_-]{43}\z/',$token))return null;
  $r=$this->one("SELECT g.user_id,g.scope,u.email,p.display_name FROM oidc_access_tokens t JOIN oidc_grants g ON g.id=t.grant_id JOIN user_sessions s ON s.session_token_hash=g.session_digest AND s.user_id=g.user_id JOIN users u ON u.id=g.user_id LEFT JOIN user_profiles p ON p.user_id=u.id WHERE t.digest=? AND t.expires_at>CURRENT_TIMESTAMP AND g.client_id=? AND g.revoked_at IS NULL AND s.revoked_at IS NULL AND s.expires_at>CURRENT_TIMESTAMP AND u.status='active' AND u.email_verified_at IS NOT NULL",[hash('sha256',$token),self::CLIENT]);
  if(!$r)return null;
  $scope=explode(' ',$r['scope']);$out=['sub'=>(string)$r['user_id']];
  if(in_array('email',$scope,true))$out+=['email'=>$r['email'],'email_verified'=>true];
  if(in_array('profile',$scope,true)&&$r['display_name']!==null)$out['name']=$r['display_name'];
  return $out;
 }
 public function consents(string $sessionToken,bool $revoke=false):?array{
  return $this->tx(function()use($sessionToken,$revoke){
   $s=$this->activeSession($sessionToken);if(!$s)return null;
   if($revoke){$this->exec('UPDATE oidc_grants SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=? AND client_id=? AND revoked_at IS NULL',[$s['user_id'],self::CLIENT]);$this->exec("INSERT INTO audit_logs(actor_user_id,action,object_type) VALUES(?,'oidc.consent_revoked','oidc')",[$s['user_id']]);return [];}
   $q=$this->pdo->prepare('SELECT client_id,scope,created_at,revoked_at FROM oidc_grants WHERE user_id=? AND client_id=? ORDER BY id DESC LIMIT 50');$q->execute([$s['user_id'],self::CLIENT]);return ['grants'=>$q->fetchAll(PDO::FETCH_ASSOC)];
  });
 }
}
