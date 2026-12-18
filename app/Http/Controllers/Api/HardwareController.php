<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class HardwareController extends Controller
{
    public function index(){ return response()->json(['data'=>DB::table('hardware_devices')->orderByDesc('is_default')->orderBy('name')->get()]); }
    public function store(Request $r){ $d=$this->validated($r); if($d['is_default']??false) DB::table('hardware_devices')->where('device_type',$d['device_type'])->update(['is_default'=>false]); $id=DB::table('hardware_devices')->insertGetId($d+['created_by'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]); ActivityLogger::record($r,'Hardware device configured','Hardware','HardwareDevice',$id,['device_type'=>$d['device_type']]); return response()->json(['data'=>DB::table('hardware_devices')->find($id)],201); }
    public function update(Request $r,int $id){ abort_unless(DB::table('hardware_devices')->where('id',$id)->exists(),404); $d=$this->validated($r,$id); if($d['is_default']??false) DB::table('hardware_devices')->where('device_type',$d['device_type'])->where('id','!=',$id)->update(['is_default'=>false]); DB::table('hardware_devices')->where('id',$id)->update($d+['updated_at'=>now()]); ActivityLogger::record($r,'Hardware device updated','Hardware','HardwareDevice',$id,['device_type'=>$d['device_type']]); return response()->json(['data'=>DB::table('hardware_devices')->find($id)]); }
    public function destroy(Request $r,int $id){ $row=DB::table('hardware_devices')->find($id); abort_unless($row,404); DB::table('hardware_devices')->delete($id); ActivityLogger::record($r,'Hardware device removed','Hardware','HardwareDevice',$id,['device_type'=>$row->device_type]); return response()->json(['message'=>'Device configuration deleted.']); }
    private function validated(Request $r,?int $id=null): array { $d=$r->validate(['name'=>'required|string|max:120','device_code'=>['required','string','max:120',Rule::unique('hardware_devices','device_code')->ignore($id)],'device_type'=>'required|in:receipt_printer,barcode_scanner,cash_drawer,card_reader,weighing_scale,customer_display,pos_terminal,label_printer,other','location'=>'nullable|string|max:120','connection_type'=>'required|in:usb,serial,bluetooth,network,driver,keyboard_wedge,manual','connection_settings'=>'nullable|array','connection_settings.*'=>'nullable|string|max:500','printer_type'=>'nullable|in:escpos,windows_driver,raw','paper_size'=>'nullable|in:58mm,80mm,a4','print_mode'=>'nullable|in:browser,serial,driver','cash_drawer_enabled'=>'sometimes|boolean','is_default'=>'sometimes|boolean','is_enabled'=>'sometimes|boolean']); $d['connection_settings']=json_encode($d['connection_settings']??[]); $d['cash_drawer_enabled']=$d['cash_drawer_enabled']??false; $d['is_default']=$d['is_default']??false; $d['is_enabled']=$d['is_enabled']??true; return $d; }
}
