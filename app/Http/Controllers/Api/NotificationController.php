<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class NotificationController extends Controller
{
    public function index(Request $r){return response()->json(['data'=>DB::table('notifications')->where('user_id',$r->user()->id)->orderByDesc('id')->limit(100)->get()]);}
    public function store(Request $r){$d=$r->validate(['title'=>'required|string|max:190','body'=>'nullable|string|max:5000','user_id'=>'nullable|integer|exists:users,id','broadcast'=>'sometimes|boolean']);$users=($d['broadcast']??false)?DB::table('users')->where('is_active',true)->pluck('id')->all():[$d['user_id']??$r->user()->id];$rows=[];foreach($users as $id)$rows[]=['user_id'=>$id,'title'=>trim($d['title']),'body'=>$d['body']??null,'created_at'=>now(),'updated_at'=>now()];foreach(array_chunk($rows,500) as $chunk)DB::table('notifications')->insert($chunk);ActivityLogger::record($r,'Notification sent','Notifications','Notification',null,['recipient_count'=>count($rows),'broadcast'=>(bool)($d['broadcast']??false)]);return response()->json(['message'=>'Notification sent.','recipient_count'=>count($rows)],201);}
    public function read(Request $r,int $id){$updated=DB::table('notifications')->where('id',$id)->where('user_id',$r->user()->id)->update(['read_at'=>now(),'updated_at'=>now()]);abort_unless($updated,404);return response()->json(['message'=>'Notification marked as read.']);}
    public function destroy(Request $r,int $id){$deleted=DB::table('notifications')->where('id',$id)->where('user_id',$r->user()->id)->delete();abort_unless($deleted,404);return response()->json(['message'=>'Notification deleted.']);}
}
