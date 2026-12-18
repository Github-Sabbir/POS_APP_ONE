<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\ActivityLogger;
use App\Services\SvgSanitizer;

class SettingsController extends Controller
{
    public function index()
    {
        $rows=DB::table('store_settings')->orderBy('setting_key')->get(['setting_key','setting_value','updated_at'])->reject(fn($row)=>preg_match('/password|secret|token|credential|api[_-]?key/i',$row->setting_key))->map(function($row){if($row->setting_key==='favicon_path'){$row->setting_key='favicon_url';$row->setting_value=asset('storage/'.$row->setting_value);}elseif($row->setting_key==='store_logo_path'){$row->setting_key='logo_upload_url';$row->setting_value=asset('storage/'.$row->setting_value);}return $row;})->values();
        return response()->json(['data'=>$rows]);
    }


    public function uploadFavicon(Request $request)
    {
        $request->validate(['favicon' => ['required','file','mimes:png,ico,svg,webp,jpg,jpeg','max:1024']]);
        $file = $request->file('favicon');
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'svg') {
            $svg = SvgSanitizer::clean((string) file_get_contents($file->getRealPath()));
            if ($svg === null) return response()->json(['message' => 'Invalid or unsafe SVG favicon.'], 422);
            $path = 'branding/favicon-' . uniqid() . '.svg';
            Storage::disk('public')->put($path, $svg);
        } else {
            $path = $file->storeAs('branding', 'favicon-' . uniqid() . '.' . $extension, 'public');
        }
        $old = DB::table('store_settings')->where('setting_key','favicon_path')->value('setting_value');
        DB::table('store_settings')->updateOrInsert(['setting_key'=>'favicon_path'],['setting_value'=>$path,'updated_at'=>now(),'created_at'=>now()]);
        if ($old && $old !== $path) Storage::disk('public')->delete($old);
        ActivityLogger::record($request,'Favicon updated','Settings','StoreSettings',null,[]);
        return response()->json(['data'=>['favicon_url'=>asset('storage/'.$path)],'message'=>'Favicon uploaded and saved.']);
    }


    public function uploadLogo(Request $request)
    {
        $request->validate(['logo_file' => ['required','file','mimes:png,jpg,jpeg,webp,svg','max:2048']]);
        $file = $request->file('logo_file'); $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'svg') {
            $svg = SvgSanitizer::clean((string) file_get_contents($file->getRealPath()));
            if ($svg === null) return response()->json(['message'=>'Invalid or unsafe SVG logo.'],422);
            $path='branding/logo-'.uniqid().'.svg'; Storage::disk('public')->put($path,$svg);
        } else { $path=$file->storeAs('branding','logo-'.uniqid().'.'.$extension,'public'); }
        $old=DB::table('store_settings')->where('setting_key','store_logo_path')->value('setting_value');
        DB::table('store_settings')->updateOrInsert(['setting_key'=>'store_logo_path'],['setting_value'=>$path,'updated_at'=>now(),'created_at'=>now()]);
        if($old&&$old!==$path)Storage::disk('public')->delete($old);
        ActivityLogger::record($request,'Store logo updated','Settings','StoreSettings',null,[]);
        return response()->json(['data'=>['logo_upload_url'=>asset('storage/'.$path)],'message'=>'Store logo uploaded and saved.']);
    }

    public function resetFavicon(Request $request)
    {
        $old = DB::table('store_settings')->where('setting_key','favicon_path')->value('setting_value');
        DB::table('store_settings')->where('setting_key','favicon_path')->delete();
        if ($old) Storage::disk('public')->delete($old);
        ActivityLogger::record($request,'Favicon reset to default','Settings','StoreSettings',null,[]);
        return response()->json(['message'=>'Default favicon restored.']);
    }

    public function update(Request $request)
    {
        $data=$request->validate(['settings'=>['required','array','min:1'],'settings.*'=>['nullable','string','max:10000']]);
        DB::transaction(function() use($data){
            foreach($data['settings'] as $key=>$value){
                if(!is_string($key) || !preg_match('/^[a-z][a-z0-9_.-]{1,119}$/i',$key)) abort(422,'Invalid setting key.');
                if(preg_match('/password|secret|token|credential|api[_-]?key/i',$key)) abort(422,'Sensitive credentials must use encrypted gateway configuration, not general store settings.');
                if(DB::table('store_settings')->where('setting_key',$key)->exists()){
                    DB::table('store_settings')->where('setting_key',$key)->update(['setting_value'=>$value,'updated_at'=>now()]);
                } else {
                    DB::table('store_settings')->insert(['setting_key'=>$key,'setting_value'=>$value,'created_at'=>now(),'updated_at'=>now()]);
                }
            }
        });
        ActivityLogger::record($request,'Store settings updated','Settings','StoreSettings',null,['keys'=>array_keys($data['settings'])]);
        return $this->index();
    }
}
