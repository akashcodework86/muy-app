<?php
declare(strict_types=1);
namespace App\Services\ChatMuy;
use InvalidArgumentException;
final class ChatGateway
{
    // Callable model: (instructions, question, previous validated plan) -> JSON object string.
    // Callable liveTool: (canonical report question) -> verified response array.
    public function __construct(private readonly \Closure $model,private readonly \Closure $liveTool){}
    public function respond(string $question,?array $previous=null,?string $language=null):array
    {
        if(trim($question)===''||strlen($question)>2000)throw new InvalidArgumentException('Invalid question');
        // Fail closed: no prior raw messages, personal records or totals forwarded.
        if($previous!==null){$previous=ReportPlan::validate($previous);if($previous['action']!=='report'&&($previous['kind']??null)!=='clarify')$previous=null;}
        $raw=($this->model)(ReportPlan::modelInstructions(),$question,$previous);
        if(!is_string($raw)||strlen($raw)>4096)throw new InvalidArgumentException('Invalid model output');
        $decoded=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(!is_array($decoded)||array_is_list($decoded))throw new InvalidArgumentException('Invalid plan object');
        if(in_array($language,['hi','en'],true))$decoded['language']=$language;
        $plan=ReportPlan::validate($decoded);
        if($plan['action']==='reply')return ['answer'=>ReportPlan::reply($plan),'plan'=>(($plan['kind']??null)==='clarify'?$plan:$previous),'source'=>null];
        $query=ReportPlan::query($plan);
        $result=($this->liveTool)($query,$plan);
        if(is_array($result)&&($result['ok']??false)===false&&isset($result['reason'])){
            $reason=$result['reason'];$hi=$plan['language']==='hi';
            $answer=match($reason){
                'state_scope_only'=>$hi?'यह राज्य स्तर का संकेतक है। क्या पूरे उत्तराखंड का आंकड़ा चाहिए?':'This is a state-level indicator. Would you like the statewide result?',
                'historical_fy_only'=>$hi?'इस वर्षवार रिपोर्ट में 2021-22 से 2026-27 तक केवल वित्तीय वर्ष उपलब्ध हैं। कौन-सा वर्ष चाहिए?':'This historical report supports financial years 2021-22 through 2026-27. Which year would you like?',
                'program_year_unverified'=>$hi?'इस संकेतक का पुराना डेटा सत्यापित नहीं है। आधिकारिक कार्यक्रम रिपोर्ट केवल 2025-26 और 2026-27 के लिए उपलब्ध है। कौन-सा वर्ष चाहिए?':'This indicator has verified program-report coverage for FY 2025-26 and 2026-27 only. Which year would you like?',
                'ambiguous_group'=>$hi?'क्या एक जिले की रिपोर्ट चाहिए या सभी जिलों की तुलना?':'One district or a district-wise comparison?',
                default=>$hi?'कृपया वर्ष और तुलना का दायरा स्पष्ट करें।':'Please clarify the year and comparison scope.'
            };
            $partial=$plan;$partial['action']='reply';$partial['kind']='clarify';
            if(in_array($reason,['historical_fy_only','program_year_unverified','year_group_needs_all'],true))$partial['period']=null;
            if(in_array($reason,['state_scope_only','ambiguous_group'],true)){$partial['district']=null;$partial['group']=null;}
            return ['answer'=>$answer,'plan'=>ReportPlan::validate($partial),'source'=>null];
        }
        if(!is_array($result)||($result['ok']??false)!==true||($result['intent']??null)!==$plan['metric']||!is_int($result['total']??null)||$result['total']<0||!self::districtMatches($plan,$result)||!self::serviceMatches($plan,$result)||($plan['metric']==='indicator'&&($result['indicator']??null)!==$plan['indicator'])){
            return ['answer'=>$plan['language']==='hi'?'सत्यापित रिपोर्ट आपके सवाल से मेल नहीं खाती। कृपया रिपोर्ट या अवधि स्पष्ट करें; कोई संख्या अनुमान से नहीं दी गई।':'The verified report did not match the requested metric. No number was guessed.','plan'=>$previous,'source'=>null];
        }
        // The result remains in the existing MIS/Android boundary. Never call model with it.
        // Exclude unverified source URLs and unexpected row types.
        $rows=[];
        foreach(array_slice(is_array($result['rows']??null)?$result['rows']:[],0,50) as $row){
            if(is_array($row)&&is_string($row['label']??null)&&is_int($row['count']??null)&&$row['count']>=0)$rows[]=['label'=>$row['label'],'count'=>$row['count']];
        }
        $answer=$plan['metric']==='indicator'?self::indicatorAnswer($plan,$result):($plan['language']==='hi'?self::hindiAnswer($plan,$result):(string)($result['answer']??'Verified MUY report'));
        return ['answer'=>$answer,'total'=>$result['total'],'rows'=>$rows,'filters'=>array_values(array_filter((array)($result['filters']??[]),'is_string')),'plan'=>$plan,'source'=>'live_mis_read_only'];
    }
    private static function indicatorAnswer(array $p,array $r):string
    {
        $hi=$p['language']==='hi';
        $name=(string)($r['metric']??'MIS indicator');$total=number_format($r['total']);
        if($hi)$name=match($p['indicator']){'hist.artisan_card'=>'आर्टिसन कार्ड','hist.cfa'=>'CFA आवेदन','hist.onboarding'=>'ऑनबोर्डिंग','hist.udyam'=>'उद्यम पंजीकरण','hist.gst'=>'GST पंजीकरण',default=>$name};
        $scope=implode(' · ',array_values(array_filter((array)($r['filters']??[]),'is_string')));
        $text=$hi?"$name: कुल {$total}। दायरा: {$scope}।":"$name: $total total. Scope: $scope.";
        if(is_int($r['target']??null)&&$r['target']>=0){
            $target=number_format($r['target']);$text.=$hi?" लक्ष्य: {$target}।":" Target: $target.";
            if($r['target']>0){$pct=round(100*$r['total']/$r['target'],1);$text.=$hi?" उपलब्धि: $pct%।":" Achievement: $pct%.";}
        }
        $text.=$hi?(str_starts_with($p['indicator'],'hist.')?' स्रोत: MUY की वर्षवार JIT/Lakhpati समेत रिपोर्ट।':' स्रोत: MUY की आधिकारिक डिलीवरेबल रिपोर्ट।'):' Source: '.($r['source_label']??'MIS');
        return $text;
    }
    private static function serviceMatches(array $plan,array $result):bool
    {
        if($plan['service']!==null&&!str_contains(mb_strtolower((string)($result['metric']??''),'UTF-8'),$plan['service']))return false;
        if($plan['status']!==null){
            foreach((array)($result['filters']??[]) as $f)if(is_string($f)&&mb_strtolower(trim($f),'UTF-8')===$plan['status'])return true;
            return false;
        }
        return true;
    }
    private static function hindiAnswer(array $p,array $r):string
    {
        $label=match($p['metric']){
            'cfa'=>'CFA आवेदन','onboarding'=>'ऑनबोर्डिंग','service'=>'सेवा के मामले',
            'market_linkage'=>'मार्केट लिंकेज','staff'=>'स्टाफ',default=>'रिपोर्ट',
        };
        if($p['service']!==null)$label=($p['service']==='artisan'?'आर्टिसन कार्ड':strtoupper($p['service'])).' के सेवा मामले';
        if($p['status']!==null)$label=(match($p['status']){'approved'=>'स्वीकृत','pending approval'=>'लंबित','rejected'=>'अस्वीकृत','sent back'=>'वापस भेजे गए','draft'=>'ड्राफ्ट',default=>''}).' '.$label;
        $filters=array_values(array_filter((array)($r['filters']??[]),'is_string'));
        return 'कुल '.number_format($r['total']).' '.$label.' मिले।'.($filters?' लागू दायरा: '.implode(' · ',$filters).'।':'');
    }
    private static function districtMatches(array $plan,array $result):bool
    {
        if($plan['district']===null)return true;
        $expected=match($plan['district']){'pauri'=>'pauri garhwal','tehri'=>'tehri garhwal',default=>$plan['district']};
        foreach((array)($result['filters']??[]) as $f)if(is_string($f)&&mb_strtolower(trim($f),'UTF-8')===$expected)return true;
        return false; // The old report service might not recognize a district; never use a statewide count silently.
    }
}