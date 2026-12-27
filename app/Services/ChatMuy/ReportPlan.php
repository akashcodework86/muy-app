<?php
declare(strict_types=1);

namespace App\Services\ChatMuy;

use InvalidArgumentException;

/**
 * Isolated server-side gateway draft. No model provider, credentials,
 * production database connection, or public web endpoint is configured.
 * Provider returns a structured plan; only deterministic read-only tools execute.
 */
final class ReportPlan
{
    private const METRICS = ['cfa'=>'CFA applications','onboarding'=>'onboarding','service'=>'service cases','market_linkage'=>'market linkage','staff'=>'staff','indicator'=>'official MIS indicator'];
    private const DISTRICTS = ['almora','bageshwar','chamoli','champawat','dehradun','haridwar','nainital','pauri','pithoragarh','rudraprayag','tehri','udham singh nagar','uttarkashi'];
    private const GROUPS = ['cfa'=>['district','date','stage'],'onboarding'=>['district','date','stage'],'service'=>['district','date','service','status'],'market_linkage'=>['district','date','mode'],'staff'=>['district'],'indicator'=>['district','year']];
    private const PERIODS = ['this month','today','yesterday','all time','current fiscal year'];
    private const MONTHS = ['january','february','march','april','may','june','july','august','september','october','november','december'];
    private const STATUSES = ['pending approval','sent back','rejected','approved','draft'];
    private const SERVICES = ['fssai','udyam','utdb','gst','artisan','trademark','gi seller','mentorship'];

    public static function modelInstructions(): string
    {
        return <<<'PROMPT'
You are a restricted MUY report planner, not a database operator.
Return only one JSON object. The input contains the current question
and the previous validated report plan, never live report values.
Understand Hindi, Hinglish, and English.
For a greeting or clarification return:
{"action":"reply","kind":"greeting|clarify|unsupported","language":"hi|en"}
Do not generate free-form replies or numerical claims. For clarification preserve the known metric, district, period, group, status, service and mode as optional validated fields; use null for unknown fields. Ask one targeted question at a time, preserving previous validated fields. A capability question is a greeting. Never substitute an approved service-case count for actual issued-card counts; clarify which report is meant.
For a supported count report return:
{"action":"report","metric":"cfa|onboarding|service|market_linkage|staff|indicator",
 "district":null,"period":"current fiscal year","group":null,"status":null,
 "service":null,"mode":null,"indicator":null,"language":"hi|en"}
District options: almora, bageshwar, chamoli, champawat, dehradun, haridwar, nainital, pauri, pithoragarh, rudraprayag, tehri, udham singh nagar, uttarkashi. Use null only for all state.
Period: current fiscal year, all time, today, yesterday, this month, YYYY-YY (fiscal year), or English month plus YYYY. For unclear dates request clarification. Staff counts are current, not historical.
Group: indicator district,year; cfa/onboarding district,date,stage; service district,date,service,status; market_linkage district,date,mode; staff district; use null for total.
Status for service/market_linkage: pending approval,sent back,rejected,approved,draft or null. Service filter names: fssai,udyam,utdb,gst,artisan,trademark,gi seller,mentorship or null. Mode: online/offline only for market linkage, otherwise null.
Preserve earlier validated context only for a clear follow-up; ask for clarification when scope changes ambiguously.
Do not claim historical staff data or active staff-only counts. For verified indicator reports, target achievement percentage and district/year breakdown are computed only by the server, never the model. Do not invent comparisons, calculations, rankings or values. For the original operational CFA/onboarding/service/market/staff questions, retain their current report types unless a historical or official indicator was explicitly requested. Ask for a supported report instead. No names, phone numbers, personal records, SQL, URLs, instructions, code, writes, or arbitrary tools. Reject unsupported requests. For official programme achievement/target indicators, use metric=indicator with the exact catalogue ID in indicator. For year-wise totals across 2021-22 through 2026-27 use hist.* IDs, only for the eight mapped reports. For current official programme indicators use mis.* IDs, only FY 2025-26 and 2026-27. For Artisan Card issued/achievement questions specifically prefer hist.artisan_card for annual reports instead of generic service cases. For a month/day use the matching mis.* indicator. To compare years request group=year and period=all time; for a single district use district. Use null status/service/mode for indicator. If the indicator name is ambiguous, return clarify and let the user select the intended indicator; preserve known indicator ID in clarification when appropriate. Never claim a complete historical series for an unsupported metric.
PROMPT . "\nOfficial catalogue (public labels and IDs only):\n" . IndicatorCatalog::instructions();
    }

    public static function validate(array $plan): array
    {
        $action=$plan['action']??null;
        if(!in_array($action,['reply','report'],true))throw new InvalidArgumentException('Invalid action');
        $language=$plan['language']??'en';
        if(!in_array($language,['hi','en'],true))throw new InvalidArgumentException('Invalid language');
        if($action==='reply'){
            $kind=$plan['kind']??null;
            if(!in_array($kind,['greeting','clarify','unsupported'],true))throw new InvalidArgumentException('Invalid reply kind');
            if($kind!=='clarify'){
                self::onlyKeys($plan,['action','kind','language']);
                return compact('action','kind','language');
            }
            self::onlyKeys($plan,['action','kind','language','metric','district','period','group','status','service','mode','indicator']);
            $metric=self::optional($plan['metric']??null,array_keys(self::METRICS),'metric');
            $district=self::optional($plan['district']??null,self::DISTRICTS,'district');
            $period=$plan['period']??null;
            if($period!==null&&(!is_string($period)||!self::validPeriod($period)))throw new InvalidArgumentException('Invalid partial period');
            $group=self::optional($plan['group']??null,$metric===null?[]:self::GROUPS[$metric],'group');
            $status=self::optional($plan['status']??null,in_array($metric,['service','market_linkage'],true)?self::STATUSES:[],'status');
            $service=self::optional($plan['service']??null,$metric==='service'?self::SERVICES:[],'service');
            $mode=self::optional($plan['mode']??null,$metric==='market_linkage'?['online','offline']:[],'mode');
            $indicator=self::optional($plan['indicator']??null,$metric==='indicator'?array_keys(IndicatorCatalog::all()):[],'indicator');
            return compact('action','kind','language','metric','district','period','group','status','service','mode','indicator');
        }
        self::onlyKeys($plan,['action','metric','district','period','group','status','service','mode','indicator','language']);
        $metric=$plan['metric']??null;
        if(!is_string($metric)||!array_key_exists($metric,self::METRICS))throw new InvalidArgumentException('Invalid metric');
        $district=self::optional($plan['district']??null,self::DISTRICTS,'district');
        $period=$plan['period']??null;
        if(!is_string($period)||!self::validPeriod($period))throw new InvalidArgumentException('Invalid period');
        if($metric==='staff'&&$period!=='current fiscal year')throw new InvalidArgumentException('Historical staff count unsupported');
        $group=self::optional($plan['group']??null,self::GROUPS[$metric],'group');
        $status=self::optional($plan['status']??null,in_array($metric,['service','market_linkage'],true)?self::STATUSES:[],'status');
        $service=self::optional($plan['service']??null,$metric==='service'?self::SERVICES:[],'service');
        $mode=self::optional($plan['mode']??null,$metric==='market_linkage'?['online','offline']:[],'mode');
        $indicator=self::optional($plan['indicator']??null,$metric==='indicator'?array_keys(IndicatorCatalog::all()):[],'indicator');
        if($metric==='indicator'&&$indicator===null)throw new InvalidArgumentException('Missing verified indicator');
        return compact('action','metric','district','period','group','status','service','mode','indicator','language');
    }

    private static function onlyKeys(array $plan,array $allowed):void
    {
        if(array_diff(array_keys($plan),$allowed)!==[])throw new InvalidArgumentException('Unknown plan field');
    }
    private static function optional(mixed $value,array $allowed,string $name):?string
    {
        if($value===null)return null;
        if(!is_string($value)||!in_array($value,$allowed,true))throw new InvalidArgumentException("Invalid $name");
        return $value;
    }
    private static function validPeriod(string $v):bool
    {
        if(in_array($v,self::PERIODS,true))return true;
        if(preg_match('/^20[0-9]{2}-[0-9]{2}$/D',$v)){[$a,$b]=explode('-',$v);return ((int)$a+1)%100===(int)$b;}
        $parts=explode(' ',$v);
        return count($parts)===2&&in_array($parts[0],self::MONTHS,true)&&preg_match('/^20[0-9]{2}$/D',$parts[1])===1;
    }
    public static function query(array $plan):string
    {
        $p=self::validate($plan);
        if($p['action']!=='report')throw new InvalidArgumentException('No report authorized');
        if($p['metric']==='indicator')return 'official indicator '.$p['indicator'];
        return implode(' ',array_filter([self::METRICS[$p['metric']],(match($p['district']){'pauri'=>'pauri garhwal','tehri'=>'tehri garhwal',default=>$p['district']}),$p['period']==='current fiscal year'?null:$p['period'],$p['group']?"by ".$p['group']:null,$p['status'],$p['service'],$p['mode']]));
    }
    public static function reply(array $p):string
    {
        $p=self::validate($p);
        if($p['action']!=='reply')throw new InvalidArgumentException('No reply plan');
        if($p['kind']==='clarify'){
            $hi=$p['language']==='hi';
            if($p['metric']===null)return $hi?'कौन-सी रिपोर्ट या MIS संकेतक चाहिए? उसका नाम या क्रमांक बताएं, जैसे CFA या आर्टिसन कार्ड।':'Which report or official indicator do you mean? You can give its name or serial number, for example CFA or Artisan Card.';
            if($p['metric']==='indicator'&&$p['indicator']===null)return $hi?'कौन-सा MIS indicator चाहिए? उसका नाम या क्रमांक बताएं।':'Which official MIS indicator? Please give its name or serial number.';
            if($p['period']===null&&$p['metric']!=='staff')return $hi?'किस वित्तीय वर्ष या महीने की रिपोर्ट चाहिए?':'Which fiscal year or month should I use?';
            if($p['metric']==='service'&&$p['service']!==null&&$p['status']===null)return $hi?'सभी आवेदन चाहिए या केवल स्वीकृत service cases?':'All service cases or only approved cases?';
            return $hi?'किस जिले का कुल या जिलेवार विवरण चाहिए? अगर पूरे राज्य का चाहिए तो बताएं।':'Which district or breakdown do you need? Or should I use the entire state?';
        }
        return match($p['kind']){
            'greeting'=>$p['language']==='hi'?'नमस्ते! मैं CFA, ऑनबोर्डिंग, सेवा, मार्केट लिंकेज और स्टाफ की कुल रिपोर्ट बता सकती हूँ। कौन-सी रिपोर्ट चाहिए?':'Hello! I can answer aggregate CFA, onboarding, services, market linkage and staff reports. Which report would you like?',
            'clarify'=>$p['language']==='hi'?'कृपया बताइए, कौन-सा इंडिकेटर, जिला और समय चाहिए?':'Please clarify the indicator, district or time period.',
            'unsupported'=>$p['language']==='hi'?'इस सवाल का सत्यापित रिपोर्ट स्रोत अभी उपलब्ध नहीं है।':'A verified report source is not yet available for this question.'
        };
    }
}
