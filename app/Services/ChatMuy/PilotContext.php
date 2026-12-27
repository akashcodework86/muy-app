<?php
declare(strict_types=1);
namespace App\Services\ChatMuy;
final class PilotContext
{
    public static function authorized(bool $enabled,bool $externalApproved,mixed $expected,mixed $actual,string $role):bool
    {
        return $enabled&&$externalApproved&&$role==='state_admin'&&
            is_numeric($expected)&&is_numeric($actual)&&(int)$expected>0&&
            (string)$expected===(string)$actual;
    }
    public static function chatId(string $chat):bool{return preg_match('/^[a-f0-9]{32}$/D',$chat)===1;}
    public static function previous(array $all,string $chat):?array
    {
        if(!self::chatId($chat))return null;
        $x=$all[$chat]??null;
        if(!is_array($x)||!is_array($x['plan']??null)||!is_int($x['time']??null)||time()-$x['time']>7200)return null;
        try{return ReportPlan::validate($x['plan']);}catch(\Throwable){return null;}
    }
    public static function pending(array $all,string $chat):?string
    {
        if(self::previous($all,$chat)===null)return null;
        $term=$all[$chat]['pending']??null;
        return is_string($term)&&PublicQuestion::allowed($term)?$term:null;
    }
    public static function remember(array $all,string $chat,?array $plan,?string $pending=null):array
    {
        if(!self::chatId($chat))throw new \InvalidArgumentException('Invalid chat ID');
        if($plan!==null)$all[$chat]=['plan'=>ReportPlan::validate($plan),'time'=>time(),'pending'=>$pending!==null&&PublicQuestion::allowed($pending)?$pending:null];
        return array_slice($all,-8,null,true);
    }
}