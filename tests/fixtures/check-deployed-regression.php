<?php
declare(strict_types=1);
// Fixed, disposable Compose ingress only. No target argument, redirects or network discovery.
if(getenv('M15_CI_FIXTURE')!=='1'||$argc!==1)throw new RuntimeException('CI fixture only.');
$assert=static function(bool $condition,string $label):void{if(!$condition)throw new RuntimeException('Deployment regression: '.$label);};
$call=static function(string $path,string $method='GET'):array{
    $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>"Connection: close\r\n",'timeout'=>2,'ignore_errors'=>true,'follow_location'=>0,'max_redirects'=>0]]);
    $body=@file_get_contents('http://127.0.0.1:8080'.$path,false,$ctx,0,524289);
    if($body===false)return [0,[],''];
    $raw=http_get_last_response_headers()??[];$headers=[];
    foreach(array_slice($raw,1) as $header){if(str_contains($header,':')){[$name,$value]=explode(':',$header,2);$headers[strtolower(trim($name))][]=trim($value);}}
    return [(int)(explode(' ',$raw[0]??'',3)[1]??0),$headers,$body];
};
$ready=false;
for($attempt=0;$attempt<20;$attempt++){
    [$status,,$body]=$call('/health/ready');
    if($status===200&&json_decode($body,true)['status']==='ready'){$ready=true;break;}
    usleep(250000);
}
$assert($ready,'database readiness');
[$status,$headers,$body]=$call('/');
$assert($status===200&&str_contains($body,'MALOY VCommerce'),'real storefront response');
$assert(in_array('nosniff',$headers['x-content-type-options']??[],true),'browser nosniff');
$assert(in_array('DENY',$headers['x-frame-options']??[],true),'frame restriction');
$assert(in_array('no-referrer',$headers['referrer-policy']??[],true),'referrer restriction');
$assert(str_contains(implode(' ',$headers['content-security-policy']??[]),"object-src 'none'"),'browser policy');
$assert(!isset($headers['x-powered-by']),'runtime version header hidden');
[$status,$headers,$body]=$call('/api/v1/meta');
$meta=json_decode($body,true);
$assert($status===200&&($meta['api_version']??null)==='1','versioned API metadata');
$assert(in_array('1',$headers['x-api-version']??[],true),'API version header');
$assert(in_array('no-store',$headers['cache-control']??[],true),'API cache policy');
foreach(['/api/v1/profile','/api/v1/admin/summary','/api/v1/documents'] as $path){
    [$status,$headers,$body]=$call($path);
    $error=json_decode($body,true);
    $id=$headers['x-request-id'][0]??'';
    $assert($status===401&&($error['code']??null)==='authentication_required','protected route '.$path);
    $assert(preg_match('/\A[0-9a-f]{24}\z/',$id)===1&&($error['request_id']??null)===$id,'correlated error response');
    $assert(in_array('Bearer',$headers['www-authenticate']??[],true),'bearer challenge');
}
[$status,$headers]=$call('/api/v1/auth/login');
$assert($status===405&&in_array('POST',$headers['allow']??[],true),'method contract');
foreach(['/.well-known/openid-configuration','/oidc/jwks'] as $path){$assert($call($path)[0]===404,'production OIDC disabled');}
$assert($call('/storage/')[0]===403,'private storage denied by edge');
echo "M15 deployed regression passed: real Nginx/PHP/MySQL readiness, Web headers, versioned API, permission and method contracts, production OIDC gate, private storage edge.\n";
