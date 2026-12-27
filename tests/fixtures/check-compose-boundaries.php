<?php
declare(strict_types=1);
// Input is the normalized local Compose model, not a runtime network probe.
$model=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
$check=static function(bool $ok,string $message):void{
 if(!$ok)throw new RuntimeException($message);
};
$expected=[
 'app'=>['appnet','documentnet','frontnet'],
 'order-expirer'=>['appnet'],
 'document-worker'=>['documentnet'],
 'nginx'=>['edge','frontnet'],
 'mysql'=>['appnet'],
];
$services=$model['services'];$networks=$model['networks'];
$actualServices=array_keys($services);sort($actualServices);
$expectedServices=array_keys($expected);sort($expectedServices);
$check($actualServices===$expectedServices,'Unexpected service in Compose.');
foreach($expected as $name=>$members){
 $service=$services[$name];$actual=array_keys($service['networks']??[]);sort($actual);
 $check($actual===$members,'Unexpected network membership: '.$name);
 $check(empty($service['network_mode'])&&empty($service['privileged']),'Unsafe network or privilege mode: '.$name);
 if($name!=='nginx')$check(empty($service['ports']),'Unexpected published port: '.$name);
}
foreach(['appnet','documentnet','frontnet'] as $name){
 $check(($networks[$name]['internal']??false)===true,'Private network not internal: '.$name);
 $check(($networks[$name]['driver']??null)==='bridge','Unexpected network driver: '.$name);
}
$ports=$services['nginx']['ports'];
$check(count($ports)===1&&$ports[0]['host_ip']==='127.0.0.1'&&(string)$ports[0]['published']==='8080'&&(int)$ports[0]['target']===80,'Unexpected public ingress.');
$worker=$services['document-worker'];
$check(($worker['read_only']??false)===true&&empty($worker['volumes'])&&empty($worker['env_file']),'Worker must not have writable or shared storage.');
$check(in_array('ALL',$worker['cap_drop']??[],true)&&empty($worker['cap_add']),'Worker capability policy changed.');
$check(in_array('no-new-privileges:true',$worker['security_opt']??[],true),'Worker privilege policy changed.');
$check(array_keys($worker['environment']??[])===['DOCUMENT_SERVICE_TOKEN'],'Worker must only receive its service credential.');
$check(($services['order-expirer']['environment']['DOCUMENT_SERVICE_TOKEN']??null)==='','Expiry worker must not receive the renderer credential.');
echo "Compose network, ingress and worker boundary policy passed.\n";
