<?php
declare(strict_types=1);
// Input is the normalized local Compose model, not a runtime network probe.
$model=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
$validate=static function(array $model):void{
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
 $check(empty($service['network_mode'])&&empty($service['privileged'])&&empty($service['pid'])&&empty($service['ipc'])&&empty($service['devices'])&&empty($service['cap_add'])&&empty($service['extra_hosts']),'Unsafe host access or privilege mode: '.$name);
 $check((int)($service['mem_limit']??0)>0&&(int)($service['pids_limit']??0)>0&&(float)($service['cpus']??0)>0 || $name==='mysql'||$name==='order-expirer','Missing resource limits: '.$name);
 if($name!=='nginx')$check(empty($service['ports']),'Unexpected published port: '.$name);
}
$check(count($networks)===4,'Unexpected Docker network.');
foreach($networks as $network)$check(empty($network['external']),'External Docker network prohibited.');
$check(($networks['edge']['driver']??null)==='bridge'&&($networks['edge']['driver_opts']['com.docker.network.bridge.host_binding_ipv4']??null)==='127.0.0.1','Edge network binding changed.');
foreach(['appnet','documentnet','frontnet'] as $name){
 $check(($networks[$name]['internal']??false)===true,'Private network not internal: '.$name);
 $check(($networks[$name]['driver']??null)==='bridge','Unexpected network driver: '.$name);
}
$ports=$services['nginx']['ports'];
$check(count($ports)===1&&$ports[0]['host_ip']==='127.0.0.1'&&(string)$ports[0]['published']==='8080'&&(int)$ports[0]['target']===80,'Unexpected public ingress.');
$mounts=['app'=>['/var/www/html/storage'=>'volume'],'order-expirer'=>['/var/www/html/storage'=>'volume'],'mysql'=>['/var/lib/mysql'=>'volume'],'nginx'=>['/var/www/html/public'=>'bind','/etc/nginx/conf.d/default.conf'=>'bind'],'document-worker'=>[]];
foreach($mounts as $name=>$expectedMounts){
 $actual=[];foreach($services[$name]['volumes']??[] as $mount){$target=$mount['target']??'';$type=$mount['type']??'';$check(!isset($actual[$target]),'Duplicate mount target.');$actual[$target]=$type;
  if($type==='bind')$check(($mount['read_only']??false)===true,'Writable bind mount prohibited.');
  if($type==='volume')$check(($mount['source']??'')===($name==='mysql'?'mysql_data':'app_storage'),'Unexpected named volume.');
 }ksort($actual);ksort($expectedMounts);$check($actual===$expectedMounts,'Unexpected mount policy: '.$name);
}
$worker=$services['document-worker'];
$check(($worker['read_only']??false)===true&&empty($worker['volumes'])&&empty($worker['env_file']),'Worker must not have writable or shared storage.');
$check(in_array('ALL',$worker['cap_drop']??[],true)&&empty($worker['cap_add']),'Worker capability policy changed.');
$check(in_array('no-new-privileges:true',$worker['security_opt']??[],true),'Worker privilege policy changed.');
$check(array_keys($worker['environment']??[])===['DOCUMENT_SERVICE_TOKEN'],'Worker must only receive its service credential.');
$check(($services['order-expirer']['environment']['DOCUMENT_SERVICE_TOKEN']??null)==='','Expiry worker must not receive the renderer credential.');
};
$validate($model);
echo "Compose ingress, network, host access, resource and mount boundary policy passed.\n";
if (in_array('--self-test',$argv,true)) {
    $cases=[
        'non-loopback ingress'=>static function(array $m):array{$m['services']['nginx']['ports'][0]['host_ip']='0.0.0.0';return $m;},
        'unapproved host access'=>static function(array $m):array{$m['services']['app']['privileged']=true;return $m;},
        'private network becomes external'=>static function(array $m):array{$m['networks']['appnet']['internal']=false;return $m;},
        'unapproved mount'=>static function(array $m):array{$m['services']['app']['volumes'][]=['type'=>'bind','source'=>'/unexpected','target'=>'/unexpected','read_only'=>true];return $m;},
        'missing worker limits'=>static function(array $m):array{unset($m['services']['document-worker']['mem_limit']);return $m;},
    ];
    foreach($cases as $name=>$mutate){
        try{$validate($mutate($model));}catch(RuntimeException){continue;}
        throw new RuntimeException('Boundary self-test accepted: '.$name);
    }
    echo "Five modified configuration boundary checks rejected.\n";
}

