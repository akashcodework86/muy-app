<?php
declare(strict_types=1);
namespace App\Services\ChatMuy;
use InvalidArgumentException;
final class ChatGateway
{
    // Callable model: (instructions, question, previous validated plan) -> JSON object string.
    // Callable liveTool: (canonical report question) -> verified response array.
    public function __construct(private readonly \Closure $model,private readonly \Closure $liveTool){}
    public function respond(string $question,?array $previous=null):array
    {
        if(trim($question)===''||strlen($question)>2000)throw new InvalidArgumentException('Invalid question');
        // Fail closed: no prior raw messages, personal records or totals forwarded.
        if($previous!==null){$previous=ReportPlan::validate($previous);if($previous['action']!=='report'&&($previous['kind']??null)!=='clarify')$previous=null;}
        $raw=($this->model)(ReportPlan::modelInstructions(),$question,$previous);
        if(!is_string($raw)||strlen($raw)>4096)throw new InvalidArgumentException('Invalid model output');
        $decoded=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(!is_array($decoded)||array_is_list($decoded))throw new InvalidArgumentException('Invalid plan object');
        $plan=ReportPlan::validate($decoded);
        if($plan['action']==='reply')return ['answer'=>ReportPlan::reply($plan),'plan'=>(($plan['kind']??null)==='clarify'?$plan:$previous),'source'=>null];
        $query=ReportPlan::query($plan);
        $result=($this->liveTool)($query);
        if(!is_array($result)||($result['ok']??false)!==true||($result['intent']??null)!==$plan['metric']||!is_int($result['total']??null)||$result['total']<0||!self::districtMatches($plan,$result)){
            return ['answer'=>'The verified report did not match the requested metric. No number was guessed.','plan'=>$previous,'source'=>null];
        }
        // The result remains in the existing MIS/Android boundary. Never call model with it.
        // Exclude unverified source URLs and unexpected row types.
        $rows=[];
        foreach(array_slice(is_array($result['rows']??null)?$result['rows']:[],0,50) as $row){
            if(is_array($row)&&is_string($row['label']??null)&&is_int($row['count']??null)&&$row['count']>=0)$rows[]=['label'=>$row['label'],'count'=>$row['count']];
        }
        return ['answer'=>(string)($result['answer']??'Verified MUY report'),'total'=>$result['total'],'rows'=>$rows,'filters'=>array_values(array_filter((array)($result['filters']??[]),'is_string')),'plan'=>$plan,'source'=>'live_mis_read_only'];
    }
    private static function districtMatches(array $plan,array $result):bool
    {
        if($plan['district']===null)return true;
        $expected=match($plan['district']){'pauri'=>'pauri garhwal','tehri'=>'tehri garhwal',default=>$plan['district']};
        foreach((array)($result['filters']??[]) as $f)if(is_string($f)&&mb_strtolower(trim($f),'UTF-8')===$expected)return true;
        return false; // The old report service might not recognize a district; never use a statewide count silently.
    }
}