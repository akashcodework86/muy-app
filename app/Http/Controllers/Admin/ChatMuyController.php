<?php
declare(strict_types=1);
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MisAssistantService;
use App\Services\ChatMuy\{ChatGateway,OpenAIPlanner,PilotContext,ReportPlan,QuestionIntake,IndicatorReports};
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ChatMuyController extends Controller
{
    public function ask(Request $request,MisAssistantService $reports):JsonResponse
    {
      // Authentication and state_admin route middleware also required.
      if(!PilotContext::authorized((bool)config('chatmuy.enabled'),(bool)config('chatmuy.external_processing_approved'),config('chatmuy.pilot_user_id'),$request->user()?->id,(string)$request->user()?->role)){
          return response()->json(['answer'=>'ChatMUY AI pilot is unavailable or not authorized.'],403);
      }
      $v=$request->validate(['chat_id'=>'required|string|regex:/^[a-f0-9]{32}$/D','question'=>'required|string|max:500','external_processing_consent'=>'required|accepted']);
      $user=(string)$request->user()->id;
      $key='chatmuy.context.'.$user;
      $history=$request->session()->get($key,[]);
      if(!is_array($history))$history=[];
      $prior=PilotContext::previous($history,$v['chat_id']);
      try{
        $intake=QuestionIntake::prepare($v['question'],$prior,PilotContext::pending($history,$v['chat_id']));
        if($intake['question']===null){
            $request->session()->put($key,PilotContext::remember($history,$v['chat_id'],$intake['plan'],$intake['suggestion']??null));
            return response()->json(['ok'=>true,'answer'=>$intake['answer'],'source'=>null])->header('Cache-Control','no-store');
        }
        // Use only the authenticated, deterministic read-only report service.
        $gateway=new ChatGateway($this->planner(),function(string $query,array $plan)use($reports){
            return $plan['metric']==='indicator'?$this->indicatorReports()->answer($plan):$reports->answer($query);
        });
        $answer=$gateway->respond($intake['question'],$prior,$intake['language']);
        $reportPlan=$answer['plan']??null;
        $request->session()->put($key,PilotContext::remember($history,$v['chat_id'],is_array($reportPlan)?$reportPlan:null));
        // No internal session state, secret, or report query is exposed to the client.
        unset($answer['plan']);
        return response()->json(['ok'=>true]+$answer)->header('Cache-Control','no-store');
      }catch(\Throwable $error){
        // Deliberately do not log prompts, model payloads, key or raw exception.
        return response()->json(['ok'=>false,'answer'=>(QuestionIntake::language($v['question'],$prior)==='hi'?'इस अनुरोध की पुष्टि नहीं हो सकी। कोई आंकड़ा अनुमान से नहीं बताया गया।':'AI could not verify this request. No data value was guessed.')],503)->header('Cache-Control','no-store');
      }
    }
    protected function indicatorReports(): IndicatorReports
    {
        return new IndicatorReports();
    }
    protected function planner(): \Closure
    {
        $adapter=new OpenAIPlanner((string)config('chatmuy.api_key'),(string)config('chatmuy.model'),true);
        return $adapter(...);
    }
}