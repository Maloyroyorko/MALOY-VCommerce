<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/Services/Documents/InvoicePdf.php';
use MaloyVCommerce\Services\Documents\InvoicePdf;
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header_remove('X-Powered-By');
function fail(int $code):never{http_response_code($code);header('Content-Type: application/json');echo '{"error":"Request rejected."}';exit;}
$secret=getenv('DOCUMENT_SERVICE_TOKEN');$auth=$_SERVER['HTTP_AUTHORIZATION']??'';
if(!is_string($secret)||!preg_match('/\A[0-9a-f]{64}\z/',$secret))fail(503);
if(!is_string($auth)||!hash_equals('Bearer '.$secret,$auth))fail(401);
$path=$_SERVER['REQUEST_URI']??'/';$method=$_SERVER['REQUEST_METHOD']??'';
if($path==='/health'&&$method==='GET'){header('Content-Type: application/json');echo '{"status":"ready"}';exit;}
if($path!=='/render'||$method!=='POST')fail(404);
if(isset($_SERVER['HTTP_CONTENT_ENCODING'])||isset($_SERVER['HTTP_TRANSFER_ENCODING']))fail(415);
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'',2)[0]))!=='application/json')fail(415);
$length=$_SERVER['CONTENT_LENGTH']??'';
if(!is_string($length)||!preg_match('/\A[0-9]{1,6}\z/',$length))fail(400);
if((int)$length>65536)fail(413);
$raw=file_get_contents('php://input',false,null,0,65537);
if($raw===false||strlen($raw)>65536)fail(413);
if(strlen($raw)!==(int)$length)fail(400);
try{
 $d=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
 if(!is_array($d)||array_keys($d)!==['lines']||!is_array($d['lines']))fail(422);
 $pdf=InvoicePdf::render($d['lines']);
 header('Content-Type: application/pdf');header('Content-Length: '.strlen($pdf));echo $pdf;
}catch(\JsonException){fail(400);}catch(\InvalidArgumentException){fail(422);}catch(\Throwable){fail(500);}
