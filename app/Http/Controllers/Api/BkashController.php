<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Services\Payments\BkashGateway;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class BkashController extends Controller
{
    public function show(BkashGateway $gateway) { return response()->json(['data'=>$gateway->safeConfig()]); }
    public function save(Request $request)
    {
        $d=$request->validate(['enabled'=>'required|boolean','mode'=>'required|in:sandbox,live','merchant_account'=>'nullable|string|max:160','payment_number'=>'nullable|string|max:40','base_url'=>'nullable|url|max:255','timeout'=>'nullable|integer|min:5|max:60','app_key'=>'nullable|string|max:255','app_secret'=>'nullable|string|max:255','username'=>'nullable|string|max:255','password'=>'nullable|string|max:255']);
        if (!empty($d['base_url'])) { $host=strtolower((string)parse_url($d['base_url'],PHP_URL_HOST)); $allowed=$d['mode']==='live'?['checkout.pay.bka.sh','tokenized.pay.bka.sh']:['checkout.sandbox.bka.sh','tokenized.sandbox.bka.sh']; if(parse_url($d['base_url'],PHP_URL_SCHEME)!=='https' || !in_array($host,$allowed,true)) throw ValidationException::withMessages(['base_url'=>'Use the official HTTPS bKash API host for the selected mode.']); }
        $old=DB::table('payment_gateway_configs')->where('gateway','bkash')->first(); $secrets=$old&&$old->credentials_encrypted?(new BkashGateway)->secrets($old):[];
        foreach(['app_key','app_secret','username','password'] as $key) if (array_key_exists($key,$d) && $d[$key] !== '') $secrets[$key]=$d[$key];
        if ($d['enabled'] && (empty($secrets['app_key'])||empty($secrets['app_secret'])||empty($secrets['username'])||empty($secrets['password']))) throw ValidationException::withMessages(['credentials'=>'All four bKash credentials are required for the first configuration.']);
        if ($d['mode'] !== ($old->mode??null)) { unset($secrets['id_token'],$secrets['refresh_token'],$secrets['token_expires_at']); }
        $opts=['merchant_account'=>$d['merchant_account']??'','payment_number'=>$d['payment_number']??'','base_url'=>$d['base_url']??null,'timeout'=>$d['timeout']??30];
        $values=['enabled'=>$d['enabled'],'mode'=>$d['mode'],'credentials_encrypted'=>Crypt::encryptString(json_encode($secrets,JSON_THROW_ON_ERROR)),'options'=>json_encode($opts),'updated_at'=>now()];
        if($old) DB::table('payment_gateway_configs')->where('gateway','bkash')->update($values); else DB::table('payment_gateway_configs')->insert($values+['gateway'=>'bkash','created_at'=>now()]);
        ActivityLogger::record($request,'bKash configuration updated','Payments','PaymentGatewayConfig',null,['enabled'=>$d['enabled'],'mode'=>$d['mode']]);
        return $this->show(new BkashGateway);
    }
    public function test(BkashGateway $gateway)
    {
        try { $data=$gateway->request('token/grant',[],false,false,false); return response()->json(['success'=>!empty($data['id_token']),'message'=>'bKash authentication succeeded.']); }
        catch(Throwable $e) { return response()->json(['success'=>false,'message'=>$e->getMessage()],422); }
    }
    public function initiate(Request $request, BkashGateway $gateway)
    {
        $d=$request->validate(['sale_id'=>'required|integer|exists:sales,id','idempotency_key'=>'required|string|max:100']);
        $sale=Sale::with('payments')->findOrFail($d['sale_id']);
        if ($sale->status!=='completed') abort(422,'Only completed sales can be paid.');
        $due=round((float)$sale->grand_total-(float)$sale->paid_total,2); if($due<=0) abort(422,'This invoice has no outstanding balance.');
        $old=DB::table('payment_transactions')->where('idempotency_key',$d['idempotency_key'])->first();
        if($old && ((int)$old->sale_id !== (int)$sale->id || $old->gateway !== 'bkash')) abort(409,'Idempotency key is already assigned to another transaction.');
        if($old && $old->status==='completed') return response()->json(['data'=>['redirect_url'=>null,'status'=>'completed']]);
        if($old && $old->status==='pending' && $old->gateway_reference) return response()->json(['data'=>['redirect_url'=>data_get(json_decode($old->gateway_response,true),'bkashURL'),'status'=>'pending','transaction_id'=>$old->id]]);
        if($old && $old->status==='pending') abort(409,'This bKash payment attempt is already being processed. Check transaction history before retrying.');
        $pending=DB::table('payment_transactions')->where('sale_id',$sale->id)->where('gateway','bkash')->where('status','pending')->latest('id')->first();
        if($pending){if($pending->gateway_reference)return response()->json(['data'=>['redirect_url'=>data_get(json_decode($pending->gateway_response,true),'bkashURL'),'status'=>'pending','transaction_id'=>$pending->id]]);abort(409,'A bKash payment attempt for this invoice is already being processed.');}
        $cfg=$gateway->config(); if(!$cfg || !$cfg->enabled) abort(422,'bKash payment is not enabled.'); if(!DB::table('payment_methods')->whereRaw('LOWER(name) = ?', ['bkash'])->where('is_active',true)->exists()) abort(422,'bKash is not an active payment method.');
        $paymentKey=$old?substr($d['idempotency_key'],0,55).'-retry-'.Str::uuid():$d['idempotency_key'];
        $txId=DB::table('payment_transactions')->insertGetId(['sale_id'=>$sale->id,'gateway'=>'bkash','idempotency_key'=>$paymentKey,'amount'=>$due,'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);
        try {
            $callback=route('bkash.callback',['transaction'=>$txId]);
            $result=$gateway->request('payment/create',['mode'=>'0011','payerReference'=>(string)$sale->invoice_number,'callbackURL'=>$callback,'amount'=>number_format($due,2,'.',''),'currency'=>'BDT','intent'=>'sale','merchantInvoiceNumber'=>$sale->invoice_number]);
            $paymentId=$result['paymentID']??$result['paymentId']??null; $url=$result['bkashURL']??$result['redirectURL']??null;
            if(!$paymentId||!$url) throw new \RuntimeException('bKash create payment response did not include payment ID and checkout URL.'); $checkoutHost=strtolower((string)parse_url($url,PHP_URL_HOST)); if(parse_url($url,PHP_URL_SCHEME)!=='https' || !in_array($checkoutHost,['checkout.sandbox.bka.sh','checkout.pay.bka.sh','tokenized.sandbox.bka.sh','tokenized.pay.bka.sh'],true)) throw new \RuntimeException('bKash returned an untrusted checkout URL.'); if(isset($result['amount']) && abs((float)$result['amount']-$due)>0.009) throw new \RuntimeException('bKash create response amount does not match the invoice due amount.');
            DB::table('payment_transactions')->where('id',$txId)->update(['gateway_reference'=>$paymentId,'gateway_response'=>json_encode(['bkashURL'=>$url,'create_status'=>$result['transactionStatus']??'Initiated']),'updated_at'=>now()]);
            return response()->json(['data'=>['redirect_url'=>$url,'transaction_id'=>$txId,'status'=>'pending']]);
        } catch(Throwable $e) { DB::table('payment_transactions')->where('id',$txId)->update(['status'=>'failed','gateway_response'=>json_encode(['error'=>substr($e->getMessage(),0,500)]),'updated_at'=>now()]); throw $e; }
    }
    public function callback(Request $request, string $transaction, BkashGateway $gateway)
    {
        $tx=DB::table('payment_transactions')->where('id',$transaction)->where('gateway','bkash')->first(); if(!$tx) abort(404);
        $paymentId=(string)$request->query('paymentID',''); $status=strtolower((string)$request->query('status',''));
        if($tx->status==='completed') return redirect('/pos?payment=success');
        if(!$paymentId || !hash_equals((string)$tx->gateway_reference,$paymentId)) return redirect('/pos?payment=invalid');
        if($status!=='success') {
            DB::table('payment_transactions')->where('id',$tx->id)->where('status','pending')->update(['status'=>$status==='cancel'?'cancelled':($status==='expired'?'expired':'failed'),'updated_at'=>now()]);
            return redirect('/pos?payment='.($status==='cancel'?'cancelled':($status==='expired'?'expired':'failed')));
        }
        try { $result=$gateway->request('payment/execute',['paymentID'=>$paymentId],true,true); }
        catch(\Throwable $executeError) {
            // Query is a fallback only when Execute returned no usable HTTP/API response.
            try {
                $query=$gateway->request('payment/status',['paymentID'=>$paymentId]);
                $this->settleVerifiedTransaction($tx,$query);
                return redirect('/pos?payment=success');
            } catch(\Throwable $queryError) {
                DB::table('payment_transactions')->where('id',$tx->id)->where('status','pending')->update(['gateway_response'=>json_encode(['verification_pending'=>true,'message'=>'Execute response unavailable; query could not confirm payment. Reconciliation required.']),'updated_at'=>now()]);
                return redirect('/pos?payment=pending');
            }
        }
        $success=($result['transactionStatus']??'')==='Completed' || (string)($result['statusCode']??'')==='0000';
        if(!$success) {
            DB::table('payment_transactions')->where('id',$tx->id)->where('status','pending')->update(['status'=>'failed','gateway_response'=>json_encode(['statusCode'=>$result['statusCode']??null,'statusMessage'=>$result['statusMessage']??'Payment was not completed.']),'updated_at'=>now()]);
            return redirect('/pos?payment=failed');
        }
        try { $this->settleVerifiedTransaction($tx,$result); return redirect('/pos?payment=success'); }
        catch(\Throwable $verificationError) {
            DB::table('payment_transactions')->where('id',$tx->id)->where('status','pending')->update(['status'=>'failed','gateway_response'=>json_encode(['verification_error'=>$verificationError->getMessage()]),'updated_at'=>now()]);
            return redirect('/pos?payment=failed');
        }
    }

    private function settleVerifiedTransaction(object $tx,array $result,bool $allowTerminal=false): void
    {
        $state=(string)($result['transactionStatus']??'');
        if($state!=='Completed') throw new \RuntimeException((string)($result['statusMessage']??'bKash did not confirm a completed payment.'));
        if(empty($result['paymentID']) || !hash_equals((string)$tx->gateway_reference,(string)$result['paymentID'])) throw new \RuntimeException('bKash payment ID mismatch or missing.');
        if(!isset($result['amount']) || abs((float)$result['amount']-(float)$tx->amount)>0.009) throw new \RuntimeException('Verified bKash amount is missing or does not match the invoice due amount.');
        if(strtoupper((string)($result['currency']??''))!=='BDT') throw new \RuntimeException('bKash payment currency is missing or invalid.');
        $trx=(string)($result['trxID']??''); if($trx==='') throw new \RuntimeException('bKash transaction ID is missing from the verification response.');
        DB::transaction(function() use($tx,$result,$trx,$allowTerminal) {
            $locked=DB::table('payment_transactions')->where('id',$tx->id)->lockForUpdate()->first(); if($locked->status==='completed') return;
            if($locked->status!=='pending' && !$allowTerminal) throw new \RuntimeException('Payment transaction is no longer pending.');
            $sale=Sale::where('id',$tx->sale_id)->lockForUpdate()->firstOrFail(); $amount=(float)$tx->amount;
            if(round((float)$sale->paid_total+$amount,2)>round((float)$sale->grand_total,2)) throw new \RuntimeException('Payment would exceed the outstanding invoice balance.');
            $bkashMethod=DB::table('payment_methods')->whereRaw('LOWER(name)=?',['bkash'])->where('is_active',true)->first();if(!$bkashMethod)throw new \RuntimeException('bKash payment method is no longer active.');$existingPayment=DB::table('sale_payments')->where('sale_id',$sale->id)->where('reference',$trx)->first(); if($existingPayment && abs((float)$existingPayment->amount-$amount)>0.009) throw new \RuntimeException('Existing payment reference amount does not match the gateway transaction.');
            if(!$existingPayment) { SalePayment::create(['sale_id'=>$sale->id,'payment_method_id'=>$bkashMethod->id,'method_name'=>$bkashMethod->name,'amount'=>$amount,'reference'=>$trx,'status'=>'completed']); $sale->paid_total=round((float)$sale->paid_total+$amount,2); $sale->payment_status=$sale->paid_total >= (float)$sale->grand_total ? 'paid' : 'partial'; $sale->save(); }
            DB::table('payment_transactions')->where('id',$tx->id)->update(['status'=>'completed','gateway_response'=>json_encode(['trxID'=>$trx,'transactionStatus'=>$result['transactionStatus']??'Completed','amount'=>$result['amount']??$amount]),'updated_at'=>now()]);
            DB::table('payment_callbacks')->insert(['payment_transaction_id'=>$tx->id,'gateway'=>'bkash','callback_reference'=>$tx->gateway_reference,'payload'=>json_encode(['status'=>'success']),'verification_status'=>'verified','created_at'=>now(),'updated_at'=>now()]);
        });
    }
    public function reconcile(int $transaction, BkashGateway $gateway)
    {
        $tx=DB::table('payment_transactions')->where('id',$transaction)->where('gateway','bkash')->first(); abort_unless($tx,404);
        if($tx->status==='completed') return response()->json(['status'=>'completed','message'=>'Transaction is already verified.']);
        if(!$tx->gateway_reference) abort(422,'Gateway payment reference is not available.');
        try { $result=$gateway->request('payment/status',['paymentID'=>$tx->gateway_reference]);
            $actual=isset($result['amount'])?(float)$result['amount']:0.0; $reconStatus=(($result['transactionStatus']??'')==='Completed')?'matched':strtolower((string)($result['transactionStatus']??'pending'));
            DB::table('payment_reconciliations')->insert(['gateway'=>'bkash','reconciliation_date'=>now()->toDateString(),'expected_amount'=>$tx->amount,'actual_amount'=>$actual,'status'=>substr($reconStatus,0,30),'notes'=>'Payment transaction #'.$tx->id.' reconciliation','created_at'=>now(),'updated_at'=>now()]);
            if(($result['transactionStatus']??'')==='Completed') { $this->settleVerifiedTransaction($tx,$result,true); return response()->json(['status'=>'completed','message'=>'bKash payment verified and reconciled.']); }
            $status=strtolower((string)($result['transactionStatus']??'')); $new=in_array($status,['failed','cancelled','expired'],true)?$status:'pending';
            DB::table('payment_transactions')->where('id',$tx->id)->update(['status'=>$new,'gateway_response'=>json_encode(['transactionStatus'=>$result['transactionStatus']??null,'statusMessage'=>$result['statusMessage']??null]),'updated_at'=>now()]);
            return response()->json(['status'=>$new,'message'=>$result['statusMessage']??'Gateway has not confirmed a completed payment.']);
        } catch(\Throwable $e) { return response()->json(['status'=>'unknown','message'=>'Reconciliation could not be completed: '.$e->getMessage()],422); }
    }
    public function history() { return response()->json(['data'=>DB::table('payment_transactions')->where('gateway','bkash')->orderByDesc('id')->limit(100)->get(['id','sale_id','gateway_reference','amount','status','created_at','updated_at'])]); }
}
