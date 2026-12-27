<?php
declare(strict_types=1);
// Executed inside a disposable peer attached only to the local document network.
// No public destinations or live service discovery are used.
$routes=file('/proc/net/route',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
if($routes===false)throw new RuntimeException('Unable to inspect local routing table.');
foreach(array_slice($routes,1) as $route){
 $columns=preg_split('/\s+/',trim($route));
 if(($columns[1]??null)==='00000000')throw new RuntimeException('Unexpected IPv4 default route.');
}
$token=getenv('DOCUMENT_SERVICE_TOKEN');
if(!is_string($token)||!preg_match('/\A[0-9a-f]{64}\z/',$token))throw new RuntimeException('Missing CI fixture credential.');
$call=static function(string $path,string $method,?string $credential,?array $data=null):array{
 $headers="Content-Type: application/json\r\nConnection: close\r\n";
 if($credential!==null)$headers.="Authorization: Bearer ".$credential."\r\n";
 $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>$headers,'content'=>$data===null?'':json_encode($data,JSON_THROW_ON_ERROR),'timeout'=>1,'ignore_errors'=>true,'follow_location'=>0,'max_redirects'=>0]]);
 $raw=@file_get_contents('http://document-worker:8090'.$path,false,$ctx,0,524289);
 $responseHeaders=http_get_last_response_headers()??[];
 return [(int)(explode(' ',$responseHeaders[0]??'',3)[1]??0),$raw];
};
$ready=false;
for($i=0;$i<15;$i++){if($call('/health','GET',$token)[0]===200){$ready=true;break;}usleep(200000);}
if(!$ready)throw new RuntimeException('Worker did not become ready.');
if($call('/health','GET',null)[0]!==401)throw new RuntimeException('Unexpected unauthenticated health response.');
[$status,$pdf]=$call('/render','POST',$token,['lines'=>['MALOY VCommerce CI fixture']]);
if($status!==200||!is_string($pdf)||!str_starts_with($pdf,'%PDF-1.4')||!str_ends_with($pdf,"%%EOF\n"))throw new RuntimeException('Authenticated render failed.');
echo "Private peer: no IPv4 default route; authenticated health/render and unauthenticated denial passed.\n";
