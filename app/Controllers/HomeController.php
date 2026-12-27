<?php
declare(strict_types=1);
namespace MaloyVCommerce\Controllers;
use MaloyVCommerce\Core\Http\Request;use MaloyVCommerce\Core\Http\Response;
final class HomeController {
 public function index(Request $request):Response {
  $html='<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>MALOY VCommerce 1.0.0</title><link rel="stylesheet" href="/assets/css/app.css"><script defer src="/assets/js/app.js"></script></head><body><main class="shell"><header><img src="/assets/images/wsi-logo.jpg" alt="Web Security Insights logo"><span>WEB SECURITY INSIGHTS</span></header><section class="hero"><p class="eyebrow">CATALOGUE · M03</p><h1>MALOY <em>VCommerce</em> 1.0.0</h1><p>Browse the product catalogue and manage your account.</p><p class="credit">Credit to: Maloy Roy Orko – Web Security Insights</p></section><footer><a href="/catalogue.html">Shop catalogue</a> · <a href="/seller.html">Seller catalogue</a> · <a href="/account.html">My account</a> · <a href="/health/live">Liveness</a><a href="/health/ready">Readiness</a></footer></main></body></html>';
  return new Response($html);
 }
}
