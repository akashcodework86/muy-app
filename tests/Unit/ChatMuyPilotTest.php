<?php
namespace Tests\Unit;

use App\Services\ChatMuy\{PublicQuestion,PilotContext,ReportPlan,ChatGateway,OpenAIPlanner};
use PHPUnit\Framework\TestCase;

final class ChatMuyPilotTest extends TestCase
{
    public function test_only_designated_active_state_admin_is_authorized():void
    {
        self::assertTrue(PilotContext::authorized(true,true,21,21,'state_admin'));
        self::assertFalse(PilotContext::authorized(false,true,21,21,'state_admin'));
        self::assertFalse(PilotContext::authorized(true,false,21,21,'state_admin'));
        self::assertFalse(PilotContext::authorized(true,true,21,22,'state_admin'));
        self::assertFalse(PilotContext::authorized(true,true,21,21,'district_staff'));
    }
    public function test_public_aggregate_questions_only():void
    {
        self::assertTrue(PublicQuestion::allowed('Show CFA applications district wise this month'));
        self::assertTrue(PublicQuestion::allowed('और देहरादून में कितने आवेदन हुए'));
        self::assertFalse(PublicQuestion::allowed('Call 9876543210'));
        self::assertFalse(PublicQuestion::allowed('CFA applications for Rahul Sharma'));
        self::assertFalse(PublicQuestion::allowed('email test@example.com'));
    }
    public function test_chat_context_is_separated():void
    {
        $a=str_repeat('a',32);$b=str_repeat('b',32);
        $p=['action'=>'report','metric'=>'cfa','period'=>'this month','district'=>'pauri','language'=>'en'];
        $h=PilotContext::remember([],$a,$p);
        self::assertSame('cfa',PilotContext::previous($h,$a)['metric']);
        self::assertNull(PilotContext::previous($h,$b));
        self::assertSame('CFA applications pauri garhwal this month',ReportPlan::query($p));
    }
    public function test_unrecognized_district_cannot_return_statewide_count():void
    {
        $g=new ChatGateway(
          fn()=>json_encode(['action'=>'report','metric'=>'cfa','district'=>'dehradun','period'=>'this month']),
          fn()=>['ok'=>true,'intent'=>'cfa','total'=>123,'filters'=>['Haridwar']]
        );
        self::assertNull($g->respond('CFA Dehradun')['source']);
    }
    public function test_safe_partial_scope_preserved_after_clarification():void
    {
        $g=new ChatGateway(
          fn()=>json_encode(['action'=>'reply','kind'=>'clarify','metric'=>'cfa','district'=>null,'period'=>null,'language'=>'hi']),
          fn()=>throw new \RuntimeException('Clarification must not query data')
        );
        $r=$g->respond('How many CFA?');
        self::assertSame('clarify',$r['plan']['kind']);
        self::assertSame('cfa',$r['plan']['metric']);
        self::assertNull($r['source']);
    }
    public function test_model_response_constrained_and_no_live_data_forwarded():void
    {
        $requests=[];
        $transport=function($payload,$secret)use(&$requests){
            $requests[]=$payload;
            $plan=['action'=>'report','kind'=>null,'metric'=>'cfa','district'=>'dehradun','period'=>'this month','group'=>null,'status'=>null,'service'=>null,'mode'=>null,'language'=>'en'];
            return ['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode($plan)]]]]];
        };
        $model=new OpenAIPlanner('synthetic-key','gpt-6-luna',true,$transport);
        $g=new ChatGateway($model(...),fn()=>['ok'=>true,'intent'=>'cfa','total'=>93337,'answer'=>'Synthetic 93337','filters'=>['Dehradun']]);
        $r=$g->respond('CFA applications in Dehradun');
        self::assertSame(93337,$r['total']);
        self::assertCount(1,$requests);
        self::assertFalse($requests[0]['store']);
        self::assertTrue($requests[0]['text']['format']['strict']);
        self::assertStringNotContainsString('93337',json_encode($requests));
        self::assertStringNotContainsString('synthetic-key',json_encode($requests));
    }
}