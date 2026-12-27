<?php
declare(strict_types=1);
namespace App\Services\ChatMuy;

use RuntimeException;
use InvalidArgumentException;

/** Server-only OpenAI Responses API adapter. Disabled until explicitly approved. */
final class OpenAIPlanner
{
    private string $apiKey;
    private string $model;
    private \Closure $http;
    public function __construct(string $key,string $model,bool $approved,?\Closure $transport=null)
    {
        if(!$approved)throw new RuntimeException('OpenAI use has not been approved for this environment.');
        if(trim($key)===''||strlen($key)>512||preg_match('/[\r\n]/',$key))throw new RuntimeException('Server API key is not configured.');
        if(!preg_match('/^[a-zA-Z0-9._-]{1,100}$/D',$model))throw new InvalidArgumentException('Invalid configured model.');
        $this->apiKey=$key;$this->model=$model;$this->http=$transport??self::request(...);
    }

    public static function fromEnvironment():self
    {
        return new self((string)getenv('OPENAI_API_KEY'),(string)(getenv('CHATMUY_OPENAI_MODEL')?:'gpt-6-luna'),getenv('CHATMUY_OPENAI_APPROVED')==='1');
    }

    public function __invoke(string $instructions,string $question,?array $previous):string
    {
        // Supplemental rejection screen: do NOT treat as comprehensive DLP.
        // UI must prohibit PII and operator must approve the external processing.
        if(strlen($question)>2000||preg_match('/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b|\b(?:\d[ -]?){10,}\b|\b(?:password|otp|aadhaar|aadhar|pan number|bank account)\b/i',$question)){
            return json_encode(['action'=>'reply','kind'=>'unsupported','language'=>'en'],JSON_THROW_ON_ERROR);
        }
        if($previous!==null){$previous=ReportPlan::validate($previous);if($previous['action']!=='report'&&($previous['kind']??null)!=='clarify')$previous=null;}
        // Never include DB values, user IDs, auth credentials, raw chat history or tool outputs.
        $payload=[
            'model'=>$this->model,
            'store'=>false,
            'max_output_tokens'=>650,
            'input'=>[
                ['role'=>'developer','content'=>$instructions."\nReturn all schema fields. For greeting/unsupported set report fields to null; for clarify preserve known metric,district,period,group,status,service,mode,indicator; unknown fields must be null; for report set kind to null."],
                ['role'=>'user','content'=>json_encode(['question'=>$question,'previous_plan'=>$previous],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]
            ],
            'text'=>['format'=>['type'=>'json_schema','name'=>'muypilot_plan','strict'=>true,'schema'=>self::schema()]]
        ];
        if($this->model==='gpt-6-luna') $payload['reasoning']=['effort'=>'none'];
        $response=($this->http)($payload,$this->apiKey);
        if(!is_array($response)||($response['status']??null)!=='completed')throw new RuntimeException('AI planning did not complete. No report was requested.');
        $out='';
        foreach(($response['output']??[]) as $item){
            if(($item['type']??null)!=='message')continue;
            foreach(($item['content']??[]) as $part){
                if(($part['type']??null)==='refusal')throw new RuntimeException('AI planning declined the question.');
                if(($part['type']??null)==='output_text')$out.=(string)($part['text']??'');
            }
        }
        if(strlen($out)>4096||$out==='')throw new RuntimeException('AI returned no valid plan.');
        $p=json_decode($out,true,8,JSON_THROW_ON_ERROR);
        if(!is_array($p)||array_is_list($p))throw new RuntimeException('Invalid plan object.');
        // Strict schema requires all keys; remove only schema-defined irrelevant nulls.
        if(($p['action']??null)==='reply'){
            foreach(['metric','district','period','group','status','service','mode','indicator'] as $field){
                                if(($p['kind']??null)==='clarify')continue;
                if($field==='indicator'&&!array_key_exists($field,$p))continue;
                if(!array_key_exists($field,$p)||$p[$field]!==null)throw new RuntimeException('Unexpected report field in reply.');
                unset($p[$field]);
            }
        }elseif(($p['action']??null)==='report'){
            if(!array_key_exists('kind',$p)||$p['kind']!==null)throw new RuntimeException('Unexpected reply field in report.');
            unset($p['kind']);
        }
        return json_encode(ReportPlan::validate($p),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    }

    public static function schema():array
    {
        $nullable=fn(array $v)=>['anyOf'=>[['type'=>'string','enum'=>$v],['type'=>'null']]];
        $props=[
            'action'=>['type'=>'string','enum'=>['reply','report']],
            'kind'=>$nullable(['greeting','clarify','unsupported']),
            'metric'=>$nullable(['cfa','onboarding','service','market_linkage','staff','indicator']),
            'district'=>$nullable(['almora','bageshwar','chamoli','champawat','dehradun','haridwar','nainital','pauri','pithoragarh','rudraprayag','tehri','udham singh nagar','uttarkashi']),
            'period'=>['type'=>['string','null']],
            'group'=>$nullable(['district','date','stage','service','status','mode','year']),
            'status'=>$nullable(['pending approval','sent back','rejected','approved','draft']),
            'service'=>$nullable(['fssai','udyam','utdb','gst','artisan','trademark','gi seller','mentorship']),
            'mode'=>$nullable(['online','offline']),
            'indicator'=>$nullable(array_keys(IndicatorCatalog::all())),
            'language'=>['type'=>'string','enum'=>['hi','en']]
        ];
        return ['type'=>'object','properties'=>$props,'required'=>array_keys($props),'additionalProperties'=>false];
    }

    private static function request(array $payload,string $key):array
    {
        if(!extension_loaded('curl'))throw new RuntimeException('PHP cURL is required.');
        $ch=curl_init('https://api.openai.com/v1/responses');
        $json=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        curl_setopt_array($ch,[
            CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$json,CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>25,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$key]
        ]);
        $raw=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        // Do not log request, raw response, or API key.
        if(!is_string($raw)||$code!==200||strlen($raw)>262144)throw new RuntimeException('OpenAI API unavailable (HTTP '.$code.').');
        $result=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($result))throw new RuntimeException('Malformed API response.');
        return $result;
    }
}