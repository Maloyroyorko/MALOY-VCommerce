<?php
declare(strict_types=1);
// Loopback-only test process; never deployed in the worker image.
require dirname(__DIR__,2).'/app/Services/Documents/InvoicePdf.php';
use MaloyVCommerce\Services\Documents\InvoicePdf;
$pdf=InvoicePdf::render(['Fixture result']);
if(($_SERVER['REQUEST_URI']??'')==='/fixture-result'){
 header('Content-Type: application/pdf');header('Content-Length: '.strlen($pdf));echo $pdf;exit;
}
$d=json_decode(file_get_contents('php://input'),true);
switch($d['lines'][0]??''){
 case 'redirect fixture':
  header('Location: /fixture-result',true,302);exit;
 case 'media fixture':
  header('Content-Type: text/plain');header('Content-Length: '.strlen($pdf));echo $pdf;exit;
 case 'encoded fixture':
  header('Content-Type: application/pdf');header('Content-Encoding: gzip');header('Content-Length: '.strlen($pdf));echo $pdf;exit;
 default:
  header('Content-Type: application/pdf');header('Content-Length: '.strlen($pdf));echo $pdf;
}
