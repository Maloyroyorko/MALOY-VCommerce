<?php
declare(strict_types=1);
namespace MaloyVCommerce\Core\Http;

/** API v1 additive response metadata. Existing success bodies are unchanged. */
final class ApiResponse {
    public static function applies(Request $request):bool {
        $path=Request::normalizePath($request->path);
        return $path==='/api/v1'||str_starts_with($path,'/api/v1/');
    }
    public static function finalize(Response $response,string $requestId):Response {
        $headers=$response->headers;
        $headers['X-API-Version']='1';
        $headers['X-Request-ID']=$requestId;
        $headers['Cache-Control']='no-store';
        if($response->status<400)return new Response($response->body,$response->status,$headers);
        $status=$response->status;
        $code=match($status){
            400=>'bad_request',401=>'authentication_required',403=>'forbidden',404=>'not_found',405=>'method_not_allowed',
            409=>'conflict',413=>'payload_too_large',415=>'unsupported_media_type',422=>'validation_failed',429=>'rate_limited',
            default=>$status>=500?'internal_error':'request_failed'
        };
        if($status===401)$headers['WWW-Authenticate']='Bearer';
        $headers['Content-Type']='application/json; charset=UTF-8';
        // Never include internal exception details in the public API response.
        $data=$status>=500?['error'=>'Internal Server Error']:json_decode($response->body,true);
        if(!is_array($data)||!is_string($data['error']??null))$data=['error'=>'Request failed.'];
        if($status===409&&isset($data['status'])&&is_string($data['status']))$state=['status'=>$data['status']];else $state=[];
        return new Response(json_encode(['error'=>$data['error'],'code'=>$code,'request_id'=>$requestId]+$state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),$status,$headers);
    }
}
