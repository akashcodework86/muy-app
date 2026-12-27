<?php
declare(strict_types=1);
namespace App\Services\ChatMuy;

/** An on-server intake. Unknown text never leaves this trust boundary. */
final class QuestionIntake
{
    private const ALIASES=[
        'डिस्ट्रिक्ट'=>'जिला','आर्टिसन'=>'artisan','आर्टिजन'=>'artisan','आर्टिसान'=>'artisan',
    ];
    private const DISTRICTS=[
        'almora'=>'अल्मोड़ा','bageshwar'=>'बागेश्वर','chamoli'=>'चमोली','champawat'=>'चंपावत',
        'dehradun'=>'देहरादून','haridwar'=>'हरिद्वार','nainital'=>'नैनीताल','pauri'=>'पौड़ी',
        'pithoragarh'=>'पिथौरागढ़','rudraprayag'=>'रुद्रप्रयाग','tehri'=>'टिहरी',
        'udham singh nagar'=>'ऊधम सिंह नगर','uttarkashi'=>'उत्तरकाशी',
    ];
    private const METRIC_WORDS=[
        'cfa'=>['cfa','सीएफए','सीएफ़ए'],
        'onboarding'=>['onboarding','onboarded','onboard','ऑनबोर्डिंग','ऑनबोर्ड','incubatees','इन्क्यूबेटी','इंक्यूबेटी'],
        'service'=>['service','services','artisan','fssai','udyam','utdb','gst','trademark','mentorship','सेवा','सर्विस'],
        'market_linkage'=>['market linkage','market linkages','मार्केट लिंकेज'],
        'staff'=>['staff','स्टाफ','कर्मचारी'],
    ];
    private const SERVICES=['artisan','fssai','udyam','utdb','gst','trademark','gi seller','mentorship'];

    public static function language(string $question,?array $previous=null):string
    {
        if(preg_match('/[\x{0900}-\x{097f}]/u',$question))return 'hi';
        if(preg_match('/\b(?:kitne|kitna|kitni|batao|dikhao|bane|mein|kaunsa|kya|haan|nahi)\b/i',$question))return 'hi';
        if(!preg_match('/[a-z]/i',$question))return $previous['language']??'en';
        return 'en';
    }

    public static function prepare(string $question,?array $previous=null,?string $pending=null): array
    {
        $lang=self::language($question,$previous);
        $q=mb_strtolower(trim($question),'UTF-8');
        if($pending!==null && PublicQuestion::allowed($pending)){
            if(in_array($q,['yes','yes please','correct','haan','हाँ','हां','सही','ठीक है'],true))$q=$pending;
            elseif(in_array($q,['no','nahi','नहीं'],true))return self::local($lang==='hi'?'ठीक है, सही रिपोर्ट या अवधि बताइए।':'Okay. Which report or period did you mean?',$previous);
        }
        // Never pass contact details, identifiers, credential words, URLs or unusual syntax.
        if($q===''||mb_strlen($q)>500||preg_match('/[@#:\\/\\\\_]|[0-9]{5,}|\b(?:password|otp|aadhaar|aadhar|pan number|bank account)\b/iu',$q)
            ||preg_match('/[^a-z0-9\x{0900}-\x{097F}\s.,?!;\-]/u',$q)){
            return self::local($lang==='hi'?'कृपया केवल कुल रिपोर्ट, जिला और अवधि बताएं। नाम, नंबर या निजी जानकारी न लिखें।':'Please use only aggregate report terms, districts and periods, without names, numbers or private details.',$previous);
        }
        $q=preg_replace_callback('/(?<![a-z0-9])(?:[a-z]-){2,}[a-z](?![a-z0-9])/i',static function($m){
            $joined=str_replace('-','',$m[0]);return PublicQuestion::allowed($joined)?$joined:$m[0];
        },$q);
        foreach(self::ALIASES as $miss=>$word)$q=preg_replace('/(?<![\p{L}\p{N}])'.preg_quote($miss,'/').'(?![\p{L}\p{N}])/u',$word,$q);
        $partial=self::partial($q,$previous,$lang);
        // One ambiguous fiscal-year character: suggest a valid year, do not assume it.
        if(preg_match('/\b2[a-z0-9][0-9]{2}-[0-9]{2}\b/',$q,$m) && !preg_match('/^20[0-9]{2}-[0-9]{2}$/D',$m[0])){
            $end=(int)substr($m[0],-2);$start=2000+(($end+99)%100);
            $suggest=sprintf('%04d-%02d',$start,$end);
            $differences=0;for($i=0;$i<7;$i++)if($m[0][$i]!==$suggest[$i])$differences++;
            if($differences===1){$partial['period']=null;return self::local($lang==='hi'?"क्या आपका मतलब वित्तीय वर्ष $suggest है? कृपया सही वर्ष लिखें।":"Did you mean FY $suggest? Please enter the correct fiscal year.",$partial,$suggest);}
        }
        // Artisan cards issued are not the same metric as all service cases.
        // Ask before running the existing approved/all service-case report.
        if(($partial['service']??null)==='artisan'
            && (($previous['kind']??null)==='clarify'||self::contains($q,'card')||self::contains($q,'cards')||self::contains($q,'कार्ड'))
            && !self::contains($q,'approved')&&!self::contains($q,'स्वीकृत')&&!self::contains($q,'all')&&!self::contains($q,'सभी')&&!self::contains($q,'total')&&!self::contains($q,'कुल')){
            if($partial['period']===null)return self::local($lang==='hi'?'किस वित्तीय वर्ष या महीने के आर्टिसन कार्ड की रिपोर्ट चाहिए?':'Which financial year or month for artisan cards?',$partial);
            return self::local($lang==='hi'?'आर्टिसन कार्ड के सभी आवेदन चाहिए या केवल स्वीकृत service cases? वास्तविक जारी कार्ड अलग indicator हो सकता है।':'Do you mean all artisan card service cases or only approved cases? Actual issued cards may be a different indicator.',$partial);
        }
        if(!PublicQuestion::allowed($q)){
            // Suggest known domain terms only; never echo or transmit an unknown token.
            $suggest=self::suggest($q);
            if($suggest!==null)return self::local($lang==='hi'?"क्या आपका मतलब $suggest है? कृपया सही शब्द लिखें।":"Did you mean $suggest? Please enter the intended report term.",$partial,$suggest);
            return self::local(ReportPlan::reply($partial),$partial);
        }
        $sent=$q===mb_strtolower(trim($question),'UTF-8')?trim($question):$q;
        return ['question'=>$sent,'answer'=>null,'plan'=>$previous,'language'=>$lang];
    }
    private static function contains(string $q,string $term):bool
    {return preg_match('/(?<![\p{L}\p{N}])'.preg_quote($term,'/').'(?![\p{L}\p{N}])/u',$q)===1;}
    private static function partial(string $q,?array $p,string $lang):array
    {
        $old=($p['kind']??null)==='clarify'?$p:[];
        $indicator=null;
        $metric=null;$service=null;$district=null;$period=null;$group=null;$status=null;$mode=null;
        foreach(self::METRIC_WORDS as $key=>$words)foreach($words as $word)if(self::contains($q,$word)){$metric=$key;break 2;}
        foreach(self::SERVICES as $s)if(self::contains($q,$s)){$service=$s;$metric='service';break;}
        // Exact yearly artisan-card terminology is a distinct historical indicator,
        // not a count of generic service cases.
        if(self::contains($q,'artisan card')||self::contains($q,'artisan cards')||self::contains($q,'artisan कार्ड')){
            $metric='indicator';$indicator='hist.artisan_card';$service=null;
        }
        foreach(self::DISTRICTS as $d=>$hi)if(self::contains($q,$d)||self::contains($q,$hi)){$district=$d;break;}
        if(preg_match('/\b(20[0-9]{2})-([0-9]{2})\b/',$q,$m)&&((int)$m[1]+1)%100===(int)$m[2])$period=$m[0];
        if(self::contains($q,'this month')||self::contains($q,'इस महीने'))$period='this month';
        if(self::contains($q,'today')||self::contains($q,'आज'))$period='today';
        if(self::contains($q,'yesterday')||self::contains($q,'कल'))$period='yesterday';
        if(self::contains($q,'all time'))$period='all time';
        if(self::contains($q,'district wise')||self::contains($q,'district-wise')||self::contains($q,'जिलेवार'))$group='district';
        if(self::contains($q,'approved')||self::contains($q,'स्वीकृत'))$status='approved';
        if(self::contains($q,'pending')||self::contains($q,'लंबित'))$status='pending approval';
        if(self::contains($q,'rejected')||self::contains($q,'अस्वीकृत'))$status='rejected';
        if($metric!==null && isset($old['metric']) && $old['metric']!==$metric)$old=[];
        $metric=$metric??$old['metric']??null;
        if($metric===null)$group=null;
        return ReportPlan::validate(['action'=>'reply','kind'=>'clarify','language'=>$lang,
            'metric'=>$metric,'district'=>$district??$old['district']??null,'period'=>$period??$old['period']??null,
            'group'=>$group??$old['group']??null,'service'=>$metric==='service'?($service??$old['service']??null):null,
            'status'=>in_array($metric,['service','market_linkage'],true)?($status??$old['status']??null):null,
            'mode'=>$metric==='market_linkage'?($mode??$old['mode']??null):null,
            'indicator'=>$metric==='indicator'?($indicator??$old['indicator']??null):null]);
    }
    private static function local(string $answer,?array $plan,?string $suggestion=null):array
    {return ['question'=>null,'answer'=>$answer,'plan'=>$plan,'suggestion'=>$suggestion];}
    private static function suggest(string $q):?string
    {
        $safe=array_merge(array_keys(self::DISTRICTS),self::SERVICES,IndicatorCatalog::words(),['cfa','applications','onboarding','market','linkages','district','approved','rejected','staff']);
        $parts=preg_split('/[\s.,?!;\-]+/u',$q,-1,PREG_SPLIT_NO_EMPTY);
        foreach($parts as $token){
            if(!preg_match('/^[a-z]{3,20}$/D',$token)||PublicQuestion::allowed($token))continue;
            $candidates=[];foreach($safe as $word)if(levenshtein($token,$word)===1)$candidates[]=$word;
            $candidates=array_values(array_unique($candidates));
            if(count($candidates)===1)return $candidates[0];
        }
        return null;
    }
}