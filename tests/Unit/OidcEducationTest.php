<?php
declare(strict_types=1);
namespace MaloyVCommerce\Tests\Unit;

use MaloyVCommerce\Services\Oidc\{Provider,SigningKey};
use PHPUnit\Framework\TestCase;

final class OidcEducationTest extends TestCase
{
    private string $dir;
    private SigningKey $key;
    private Provider $provider;
    private const ISSUER='http://127.0.0.1:8080';

    protected function setUp(): void
    {
        $this->dir=sys_get_temp_dir().'/vcommerce-identity-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->dir,0700));
        SigningKey::create($this->dir.'/key.pem');
        $this->key=new SigningKey($this->dir.'/key.pem');
        // These pure metadata/request tests must not connect to a database or HTTP service.
        $this->provider=new Provider($this->createStub(\PDO::class),self::ISSUER,$this->key);
    }

    protected function tearDown(): void
    {
        if(isset($this->dir)&&is_dir($this->dir)){
            if(is_file($this->dir.'/key.pem'))unlink($this->dir.'/key.pem');
            rmdir($this->dir);
        }
    }

    private function request(): array
    {
        return ['client_id'=>Provider::CLIENT,'redirect_uri'=>$this->provider->callback(),
            'response_type'=>'code','code_challenge_method'=>'S256',
            'state'=>str_repeat('s',32),'nonce'=>str_repeat('n',32),
            'code_challenge'=>SigningKey::b64(hash('sha256',str_repeat('v',43),true)),
            'scope'=>'openid email profile'];
    }

    public function testLocalDiscoveryContract(): void
    {
        $metadata=$this->provider->metadata();
        self::assertSame(self::ISSUER,$metadata['issuer']);
        foreach(['authorization_endpoint'=>'/oidc/authorize','token_endpoint'=>'/oidc/token',
            'userinfo_endpoint'=>'/oidc/userinfo','jwks_uri'=>'/oidc/jwks'] as $field=>$path)
            self::assertSame(self::ISSUER.$path,$metadata[$field]);
        self::assertSame(['code'],$metadata['response_types_supported']);
        self::assertSame(['authorization_code'],$metadata['grant_types_supported']);
        self::assertSame(['S256'],$metadata['code_challenge_methods_supported']);
        self::assertSame(['openid','profile','email'],$metadata['scopes_supported']);
        self::assertFalse($metadata['request_uri_parameter_supported']);
        self::assertFalse($metadata['request_parameter_supported']);
    }

    public function testUnrelatedIssuerConfigurationIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Provider($this->createStub(\PDO::class),'https://example.invalid',$this->key);
    }

    public function testAuthorizationRequestContract(): void
    {
        $input=$this->request();
        $validated=$this->provider->validateAuthorization($input);
        self::assertSame(Provider::CLIENT,$validated['client_id']);
        self::assertSame(self::ISSUER.'/oidc-callback.html',$validated['redirect_uri']);
        self::assertSame('openid profile email',$validated['scope']);
        self::assertSame($input['state'],$validated['state']);
        self::assertSame($input['nonce'],$validated['nonce']);
        self::assertSame($input['code_challenge'],$validated['challenge']);
        $input['scope']='openid';
        self::assertSame('openid',$this->provider->validateAuthorization($input)['scope']);
    }

    public function testRequiredTransactionFields(): void
    {
        foreach(['state','nonce','code_challenge_method','redirect_uri'] as $field){
            $input=$this->request();
            unset($input[$field]);
            try{
                $this->provider->validateAuthorization($input);
                self::fail('Required field was not rejected: '.$field);
            }catch(\InvalidArgumentException $e){self::assertNotSame('',$e->getMessage());}
        }
    }

    public function testPublicKeyPublication(): void
    {
        $jwks=$this->provider->jwks();
        self::assertCount(1,$jwks['keys']);
        $jwk=$jwks['keys'][0];
        self::assertSame(['kty','use','alg','kid','n','e'],array_keys($jwk));
        self::assertSame('RSA',$jwk['kty']);
        self::assertSame('sig',$jwk['use']);
        self::assertSame('RS256',$jwk['alg']);
        self::assertNotEmpty($jwk['kid']);
        self::assertSame($jwks,(new SigningKey($this->dir.'/key.pem'))->jwks());
    }
}
