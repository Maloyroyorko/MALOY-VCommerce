<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;
use MaloyVCommerce\Core\Http\Request;
use MaloyVCommerce\Core\Http\Response;

final class HomeController {
 public function index(Request $request):Response {
  $html=file_get_contents(BASE_PATH.'/resources/home.html');
  if($html===false)throw new \RuntimeException('Storefront template unavailable.');
  return new Response($html);
 }
}
