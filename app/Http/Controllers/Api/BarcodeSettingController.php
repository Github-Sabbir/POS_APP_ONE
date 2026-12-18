<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class BarcodeSettingController extends Controller
{
    private function defaults(): array {return ['width'=>36,'height'=>17,'orientation'=>'Portrait','gap'=>2,'quantity'=>12,'fields'=>['shop'=>true,'name'=>true,'barcode'=>true,'price'=>true,'expiry'=>false]];}
    public function show(){ $settings=$this->defaults();foreach(DB::table('barcode_settings')->get(['setting_key','setting_value']) as $row){$value=json_decode($row->setting_value,true);$settings[$row->setting_key]=$value??$row->setting_value;}return response()->json(['data'=>$settings]); }
    public function update(Request $r){$d=$r->validate(['width'=>'required|numeric|min:10|max:100','height'=>'required|numeric|min:10|max:100','orientation'=>'required|in:Portrait,Landscape','gap'=>'required|numeric|min:0|max:20','quantity'=>'required|integer|min:1|max:500','fields'=>'required|array:shop,name,barcode,price,expiry','fields.shop'=>'required|boolean','fields.name'=>'required|boolean','fields.barcode'=>'required|boolean','fields.price'=>'required|boolean','fields.expiry'=>'required|boolean']);foreach($d as $key=>$value)DB::table('barcode_settings')->updateOrInsert(['setting_key'=>$key],['setting_value'=>json_encode($value,JSON_UNESCAPED_UNICODE),'updated_at'=>now(),'created_at'=>now()]);ActivityLogger::record($r,'Barcode label settings updated','Settings','BarcodeSettings',null,['width'=>$d['width'],'height'=>$d['height'],'quantity'=>$d['quantity']]);return response()->json(['data'=>$d,'message'=>'Barcode settings saved in MySQL.']);}
}
