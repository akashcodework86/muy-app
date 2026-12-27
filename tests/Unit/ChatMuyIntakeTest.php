<?php
namespace Tests\Unit;
use App\Services\ChatMuy\{QuestionIntake,PilotContext,ChatGateway,ReportPlan};
use PHPUnit\Framework\TestCase;

final class ChatMuyIntakeTest extends TestCase
{
    public function test_arbitrary_typo_in_known_metric_asks_before_query():void
    {
        $q=QuestionIntake::prepare('Dehradun CLA FY 2026-27');
        self::assertNull($q['question']);
        self::assertSame('cfa',$q['suggestion']);
        self::assertSame('dehradun',$q['plan']['district']);
        self::assertSame('2026-27',$q['plan']['period']);
        $h=PilotContext::remember([],str_repeat('a',32),$q['plan'],$q['suggestion']);
        $r=QuestionIntake::prepare('yes',PilotContext::previous($h,str_repeat('a',32)),PilotContext::pending($h,str_repeat('a',32)));
        self::assertSame('cfa',$r['question']);
        self::assertSame('dehradun',$r['plan']['district']);
        self::assertNull(PilotContext::pending($h,str_repeat('b',32)));
    }

    public function test_ambiguous_year_then_artisan_scope_then_approved():void
    {
        $q=QuestionIntake::prepare('नैनीताल में 2P26-27 में कितने A-R-T-I-S-A-N कार्ड B-A-N-E');
        self::assertNull($q['question']);
        self::assertSame('2026-27',$q['suggestion']);
        self::assertSame('nainital',$q['plan']['district']);
        self::assertSame('hist.artisan_card',$q['plan']['indicator']);
        self::assertNull($q['plan']['period']);
        $r=QuestionIntake::prepare('हाँ',$q['plan'],$q['suggestion']);
        self::assertSame('2026-27',$r['question']);
        self::assertSame('hist.artisan_card',$r['plan']['indicator']);
        self::assertSame('nainital',$r['plan']['district']);
    }

    public function test_privacy_does_not_forward_unknown_names_or_phone():void
    {
        foreach(['CFA applications for Rahul Sharma','CFA for 9876543210','CFA for test@example.com','CFA password'] as $q){
            $r=QuestionIntake::prepare($q);
            self::assertNull($r['question']);
            self::assertStringNotContainsString('Rahul',$r['answer']);
        }
    }

    public function test_hindi_answer_is_rendered_locally_and_service_match_required():void
    {
        $providerCalls=[];
        $g=new ChatGateway(
            function($i,$q,$p)use(&$providerCalls){$providerCalls[]=$q;return json_encode(['action'=>'report','metric'=>'service','district'=>'nainital','period'=>'2026-27','service'=>'artisan','status'=>'approved','language'=>'en']);},
            fn()=>['ok'=>true,'intent'=>'service','metric'=>'Artisan card service cases','total'=>90421,'filters'=>['Nainital','FY 2026-27','Approved']]
        );
        $r=$g->respond('स्वीकृत artisan cases',null,'hi');
        self::assertStringContainsString('आर्टिसन कार्ड',$r['answer']);
        self::assertStringContainsString('90,421',$r['answer']);
        self::assertSame(['स्वीकृत artisan cases'],$providerCalls);
        $bad=new ChatGateway(fn()=>json_encode(['action'=>'report','metric'=>'service','district'=>'nainital','period'=>'2026-27','service'=>'artisan','language'=>'en']),fn()=>['ok'=>true,'intent'=>'service','metric'=>'Service cases','total'=>90421,'filters'=>['Nainital']]);
        self::assertNull($bad->respond('artisan cards')['source']);
    }

    public function test_fuzzy_district_unknown_token_and_language():void
    {
        $r=QuestionIntake::prepare('CFA Dehradu FY 2026-27');
        self::assertNull($r['question']);
        self::assertNull($r['plan']['district']);
        self::assertSame('en',QuestionIntake::language('CFA Dehradun'));
        self::assertSame('hi',QuestionIntake::language('देहरादून में CFA'));
        self::assertSame('hi',QuestionIntake::language('kitne CFA'));
    }
}