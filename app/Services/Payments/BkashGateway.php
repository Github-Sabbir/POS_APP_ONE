<?php
namespace App\Services\Payments;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BkashGateway
{
    public function config(): ?object { return DB::table('payment_gateway_configs')->where('gateway','bkash')->first(); }
    public function secrets(?object $config = null): array
    {
        $config ??= $this->config();
        if (!$config || !$config->credentials_encrypted) return [];
        try { return json_decode(Crypt::decryptString($config->credentials_encrypted), true) ?: []; }
        catch (\Throwable $e) { throw new RuntimeException('Stored bKash credentials cannot be decrypted. Verify APP_KEY and restore the original key.'); }
    }
    public function options(?object $config = null): array { $config ??= $this->config(); return $config && $config->options ? (json_decode($config->options,true) ?: []) : []; }
    public function baseUrl(?object $config = null): string
    {
        $config ??= $this->config(); $opts=$this->options($config);
        $default = ($config?->mode ?? 'sandbox') === 'live' ? 'https://checkout.pay.bka.sh/v1.2.0-beta/checkout' : 'https://checkout.sandbox.bka.sh/v1.2.0-beta/checkout';
        return rtrim((string)($opts['base_url'] ?? $default),'/');
    }
    public function request(string $path, array $payload = [], bool $authenticated = true, bool $allowApiFailure = false, bool $requireEnabled = true): array
    {
        $cfg=$this->config(); if (!$cfg || ($requireEnabled && !$cfg->enabled)) throw new RuntimeException('bKash gateway is not enabled.');
        $s=$this->secrets($cfg); foreach(['app_key','app_secret','username','password'] as $key) if (empty($s[$key])) throw new RuntimeException('bKash credentials are incomplete.');
        $opts=$this->options($cfg); $timeout=max(5,min(60,(int)($opts['timeout']??30)));
        $token=$authenticated ? $this->token($cfg,$s,$timeout) : null;
        $headers=['Accept'=>'application/json','Content-Type'=>'application/json'];
        if ($authenticated) { $headers['Authorization']=$token; $headers['X-APP-Key']=$s['app_key']; }
        else { $headers['username']=$s['username']; $headers['password']=$s['password']; }
        $response=Http::withHeaders($headers)->timeout($timeout)->post($this->baseUrl($cfg).'/'.$path,$authenticated?$payload:['app_key'=>$s['app_key'],'app_secret'=>$s['app_secret']]);
        if (!$response->successful()) throw new RuntimeException('bKash API HTTP '.$response->status().': '.substr($response->body(),0,400));
        $data=$response->json(); if (!is_array($data)) throw new RuntimeException('bKash returned an invalid response.');
        if (!$allowApiFailure && isset($data['statusCode']) && !in_array((string)$data['statusCode'],['0000'],true)) throw new RuntimeException((string)($data['statusMessage']??'bKash API request failed.'));
        return $data;
    }
    public function token(?object $cfg=null, ?array $s=null, ?int $timeout=null): string
    {
        $cfg ??= $this->config(); $s ??= $this->secrets($cfg); $opts=$this->options($cfg); $timeout ??= max(5,min(60,(int)($opts['timeout']??30)));
        $token=$s['id_token']??null; $expires=(int)($s['token_expires_at']??0);
        if ($token && $expires > time()+60) return $token;
        $refresh=$s['refresh_token']??null;
        if ($refresh) {
            try {
                $headers=['Accept'=>'application/json','Content-Type'=>'application/json','username'=>$s['username'],'password'=>$s['password']];
                $r=Http::withHeaders($headers)->timeout($timeout)->post($this->baseUrl($cfg).'/token/refresh',['app_key'=>$s['app_key'],'app_secret'=>$s['app_secret'],'refresh_token'=>$refresh]);
                if ($r->successful() && is_array($d=$r->json()) && !empty($d['id_token'])) return $this->saveToken($d,$s);
            } catch(\Throwable $e) { /* fall back to a new grant */ }
        }
        $headers=['Accept'=>'application/json','Content-Type'=>'application/json','username'=>$s['username'],'password'=>$s['password']];
        $r=Http::withHeaders($headers)->timeout($timeout)->post($this->baseUrl($cfg).'/token/grant',['app_key'=>$s['app_key'],'app_secret'=>$s['app_secret']]);
        if (!$r->successful() || !is_array($d=$r->json()) || empty($d['id_token'])) throw new RuntimeException('bKash token grant failed: '.substr($r->body(),0,300));
        return $this->saveToken($d,$s);
    }
    private function saveToken(array $data,array $s): string
    {
        $s['id_token']=$data['id_token']; if (!empty($data['refresh_token'])) $s['refresh_token']=$data['refresh_token'];
        $s['token_expires_at']=time()+max(60,(int)($data['expires_in']??3600))-90;
        DB::table('payment_gateway_configs')->where('gateway','bkash')->update(['credentials_encrypted'=>Crypt::encryptString(json_encode($s,JSON_THROW_ON_ERROR)),'updated_at'=>now()]);
        return $s['id_token'];
    }
    public function safeConfig(): array
    {
        $c=$this->config(); $s=$this->secrets($c); $o=$this->options($c);
        return ['enabled'=>(bool)($c->enabled??false),'mode'=>$c->mode??'sandbox','merchant_account'=>$o['merchant_account']??'','payment_number'=>$o['payment_number']??'','base_url'=>$o['base_url']??'','timeout'=>(int)($o['timeout']??30),'callback_url'=>url('/payments/bkash/callback/{transaction}'),'credentials_present'=>!empty($s['app_key'])&&!empty($s['app_secret'])&&!empty($s['username'])&&!empty($s['password'])];
    }
}
