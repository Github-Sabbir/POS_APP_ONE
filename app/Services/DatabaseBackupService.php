<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseBackupService
{
    public function connection(): array
    {
        $c=config('database.connections.mysql');
        if(!$c || empty($c['database']) || empty($c['username'])) throw new RuntimeException('MySQL connection configuration is incomplete.');
        return $c;
    }
    private function binary(string $env,string $fallback): string { return (string)env($env,$fallback); }
    private function environment(string $password): array { return array_merge($_SERVER,$_ENV,['MYSQL_PWD'=>$password]); }
    public function create(string $type='manual',?int $userId=null): array
    {
        $c=$this->connection(); if(!function_exists('proc_open')) throw new RuntimeException('PHP proc_open is disabled. Enable it in php.ini to use SQL backup.');
        $dir=storage_path('app/private/backups'); if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir)) throw new RuntimeException('Private backup directory could not be created.');
        $db=preg_replace('/[^A-Za-z0-9_-]/','',$c['database']); $suffix=now()->format('Ymd_His').'_'.bin2hex(random_bytes(3)); $filename=$db.'_'.$type.'_'.$suffix.'.sql'; $path=$dir.DIRECTORY_SEPARATOR.$filename;
        $command=[$this->binary('MYSQLDUMP_PATH','mysqldump'),'--host='.$c['host'],'--port='.$c['port'],'--user='.$c['username'],'--single-transaction','--routines','--triggers','--default-character-set=utf8mb4','--result-file='.$path,$c['database']];
        $pipes=[]; $proc=proc_open($command,[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,base_path(),$this->environment((string)$c['password']));
        if(!is_resource($proc)) throw new RuntimeException('Could not start mysqldump. Configure MYSQLDUMP_PATH or add it to PATH.');
        fclose($pipes[0]); $stdout=stream_get_contents($pipes[1]); fclose($pipes[1]); $stderr=stream_get_contents($pipes[2]); fclose($pipes[2]); $code=proc_close($proc);
        if($code!==0 || !is_file($path) || filesize($path)<20){@unlink($path);throw new RuntimeException('SQL backup failed: '.substr($stderr?:$stdout,0,500));}
        $size=filesize($path); $checksum=hash_file('sha256',$path);
        DB::table('backup_histories')->insert(['database_name'=>$c['database'],'filename'=>$filename,'size_bytes'=>$size,'checksum'=>$checksum,'backup_type'=>$type,'status'=>'completed','created_by'=>$userId,'created_at'=>now(),'updated_at'=>now()]);
        return ['path'=>$path,'filename'=>$filename,'size_bytes'=>$size,'checksum'=>$checksum,'database'=>$c['database']];
    }
    public function import(string $path): array
    {
        $c=$this->connection(); if(!function_exists('proc_open')) throw new RuntimeException('PHP proc_open is disabled. Enable it in php.ini to use SQL restore.');
        $mysql=$this->binary('MYSQL_PATH','mysql'); $command=[$mysql,'--host='.$c['host'],'--port='.$c['port'],'--user='.$c['username'],'--default-character-set=utf8mb4','--one-database',$c['database']];
        $pipes=[]; $proc=proc_open($command,[['file',$path,'r'],['pipe','w'],['pipe','w']],$pipes,base_path(),$this->environment((string)$c['password']));
        if(!is_resource($proc)) throw new RuntimeException('Could not start mysql import. Configure MYSQL_PATH or add it to PATH.');
        $stdout=stream_get_contents($pipes[1]); fclose($pipes[1]); $stderr=stream_get_contents($pipes[2]); fclose($pipes[2]); $code=proc_close($proc);
        return ['exit_code'=>$code,'output'=>$stdout,'error'=>$stderr];
    }
}
