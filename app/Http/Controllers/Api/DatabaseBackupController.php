<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DatabaseBackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatabaseBackupController extends Controller
{
    public function download(Request $request,DatabaseBackupService $backups): BinaryFileResponse
    {
        try { $backup=$backups->create('manual',$request->user()->id); }
        catch(\Throwable $e) { abort(500,'SQL backup failed: '.$e->getMessage()); }
        // Keep the private SQL dump so the backup history refers to a recoverable file.
        return response()->download($backup['path'],$backup['filename'],['Content-Type'=>'application/sql']);
    }
    public function downloadHistory(int $id): BinaryFileResponse
    {
        $record=DB::table('backup_histories')->where('id',$id)->where('status','completed')->first();abort_unless($record,404);
        $dir=realpath(storage_path('app/private/backups'));$path=$dir?realpath($dir.DIRECTORY_SEPARATOR.basename($record->filename)):false;
        abort_unless($dir && $path && str_starts_with($path,$dir.DIRECTORY_SEPARATOR) && is_file($path),404,'Backup file is not available.');
        return response()->download($path,$record->filename,['Content-Type'=>'application/sql']);
    }
    public function restore(Request $request,DatabaseBackupService $backups)
    {
        $c=$backups->connection();
        $data=$request->validate(['backup'=>['required','file','max:524288'],'confirm_database'=>['required','string','in:'.$c['database']]]);
        $file=$data['backup']; if(!in_array(strtolower($file->getClientOriginalExtension()),['sql','txt'],true)) abort(422,'Only .sql or .txt SQL dump files are accepted.');
        if($this->containsDatabaseSwitchStatements($file->getRealPath())) abort(422,'Upload a single-database SQL dump without database create/drop/use statements.');
        try { $safety=$backups->create('pre_restore',$request->user()->id); }
        catch(\Throwable $e) { abort(500,'Pre-restore safety backup failed; restore was cancelled. '.$e->getMessage()); }
        $historyId=DB::table('restore_histories')->insertGetId(['source_database'=>$c['database'],'filename'=>$file->getClientOriginalName(),'status'=>'running','message'=>'Restore started. Safety backup: '.$safety['filename'],'created_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);
        try { $result=$backups->import($file->getRealPath()); }
        catch(\Throwable $e) { $result=['exit_code'=>1,'error'=>$e->getMessage()]; }
        if(($result['exit_code']??1)!==0){
            try { $recovery=$backups->import($safety['path']); $recovered=($recovery['exit_code']??1)===0; $recoveryMessage=$recovered?'Automatic recovery from the pre-restore backup succeeded.':'Automatic recovery failed: '.substr((string)($recovery['error']??''),0,800); }
            catch(\Throwable $e){$recovered=false;$recoveryMessage='Automatic recovery failed: '.$e->getMessage();}
            DB::table('restore_histories')->where('id',$historyId)->update(['status'=>$recovered?'failed_recovered':'failed_recovery_failed','message'=>substr('Restore failed: '.($result['error']??'Unknown MySQL error').'. '.$recoveryMessage.' Safety backup: '.$safety['filename'],0,4000),'updated_at'=>now()]);
            abort(500,'SQL restore failed. '.$recoveryMessage.' Safety backup: '.$safety['filename']);
        }
        DB::table('restore_histories')->where('id',$historyId)->update(['status'=>'completed','message'=>'Restore completed. Pre-restore safety backup: '.$safety['filename'],'updated_at'=>now()]);
        return response()->json(['message'=>'SQL restore completed. Sign out and sign in again to refresh application state.','safety_backup'=>$safety['filename']]);
    }
    /** Statements that must never run from an uploaded dump (DROP TABLE is allowed: normal dumps contain it). */
    private const UNSAFE_SQL = '/^(?:CREATE\s+DATABASE|DROP\s+DATABASE|USE\s+[`\w]|(?:CREATE|ALTER|DROP|RENAME)\s+USER|SET\s+PASSWORD|GRANT\s|REVOKE\s|INSTALL\s+(?:PLUGIN|SONAME)|LOAD\s+DATA|SHUTDOWN|(?:CREATE|DROP)\s+SERVER|SELECT\b.*\bINTO\s+(?:OUTFILE|DUMPFILE))/is';

    private function containsDatabaseSwitchStatements(string $path): bool
    {
        $h=fopen($path,'rb');if(!$h)throw new \RuntimeException('Could not inspect the uploaded SQL file.');
        $block=false;$quote=null;$lineComment=false;$escaped=false;$statement='';$unsafe=false;
        while(!feof($h)&&!$unsafe){$chunk=fread($h,65536);$n=strlen($chunk);for($i=0;$i<$n;$i++){$ch=$chunk[$i];$next=$i+1<$n?$chunk[$i+1]:'';
            if($lineComment){if($ch==="\n"){$lineComment=false;$statement.="\n";}continue;}
            if($block){if($ch==='*'&&$next==='/'){$block=false;$i++;$statement.=' ';}continue;}
            if($quote!==null){if($escaped){$escaped=false;continue;}if($ch==='\\'){$escaped=true;continue;}if($ch===$quote){if($next===$quote){$i++;continue;}$quote=null;}continue;}
            if($ch==='/'&&$next==='*'){$block=true;$i++;$statement.=' ';continue;}
            if($ch==='#'||($ch==='-'&&$next==='-'&&($i+2>=$n||ctype_space($chunk[$i+2])))){$lineComment=true;if($ch==='-')$i++;continue;}
            if($ch==="'"||$ch==='"'){$quote=$ch;$statement.=' ';continue;}
            if($ch===';'){$candidate=trim($statement);if(preg_match(self::UNSAFE_SQL,$candidate)){$unsafe=true;break;}$statement='';continue;}
            if(strlen($statement)<512)$statement.=$ch;
        }}
        if(!$unsafe&&preg_match(self::UNSAFE_SQL,trim($statement)))$unsafe=true;
        fclose($h);return $unsafe;
    }
    public function history(){return response()->json(['data'=>DB::table('backup_histories')->latest('id')->limit(50)->get()]);}
}
