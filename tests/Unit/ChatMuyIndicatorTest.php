<?php
namespace Tests\Unit;
use App\Services\ChatMuy\{IndicatorCatalog,IndicatorReports,ChatGateway,ReportPlan};
use PHPUnit\Framework\TestCase;
final class ChatMuyIndicatorTest extends TestCase{
 public function test_catalog_counts_and_serial():void{
  $rows=IndicatorCatalog::all();
  self::assertCount(44,array_filter($rows,fn($r)=>$r['source']==='program'));
  self::assertCount(8,array_filter($rows,fn($r)=>$r['source']==='historical'));
  self::assertSame('Artisan Card',$rows['mis.4.2.1']['name']);
 }
 public function test_artisan_fy_district_exact():void{
  $calls=[];$adapter=new IndicatorReports(function($y,$d,$g)use(&$calls){$calls[]=[$y,$d,$g];return ['fy_filter'=>$y,'district_filter'=>$d,'totals'=>['artisan_card'=>19],'rows'=>[['year'=>$y,'artisan_card'=>19]]];},fn()=>throw new \RuntimeException('Wrong source'));
  $p=['action'=>'report','metric'=>'indicator','indicator'=>'hist.artisan_card','district'=>'nainital','period'=>'2026-27','language'=>'hi'];
  $g=new ChatGateway(fn()=>json_encode($p),fn($query,$plan)=>$adapter->answer($plan));
  $out=$g->respond('नैनीताल में artisan कार्ड',null,'hi');
  self::assertStringContainsString('आर्टिसन कार्ड: कुल 19',$out['answer']);
  self::assertSame('live_mis_read_only',$out['source']);self::assertSame([['2026-27','Nainital',null]],$calls);
 }
 public function test_historical_mismatch_and_unknown_year():void{
  $adapter=new IndicatorReports(fn($y)=>['fy_filter'=>$y,'district_filter'=>null,'totals'=>['artisan_card'=>21]]);
  $p=['action'=>'report','metric'=>'indicator','indicator'=>'hist.artisan_card','district'=>'nainital','period'=>'2026-27'];
  self::assertFalse($adapter->answer($p)['ok']);$p['period']='2020-21';self::assertSame('historical_fy_only',$adapter->answer($p)['reason']);
 }
 public function test_available_year_series_and_target_math():void{
  $hist=new IndicatorReports(function(){$rows=[];foreach(IndicatorCatalog::HISTORICAL_YEARS as $y)$rows[]=['year'=>$y,'cfa'=>5];return ['fy_filter'=>null,'district_filter'=>null,'totals'=>['cfa'=>30],'rows'=>$rows];});
  $p=['action'=>'report','metric'=>'indicator','indicator'=>'hist.cfa','period'=>'all time','group'=>'year'];
  $result=$hist->answer($p);self::assertSame(30,$result['total']);self::assertCount(6,$result['rows']);
  $calls=[];$program=new IndicatorReports(null,function(...$args)use(&$calls){$calls[]=$args;return ['achievement'=>15,'target'=>20];});
  $p=['action'=>'report','metric'=>'indicator','indicator'=>'mis.1.1','period'=>'2026-27','district'=>'dehradun','language'=>'en'];
  $out=(new ChatGateway(fn()=>json_encode($p),fn($query,$plan)=>$program->answer($plan)))->respond('CFA achievement FY 2026-27');
  self::assertStringContainsString('Achievement: 75%',$out['answer']);self::assertSame(['1.1','2026-27','Dehradun',null,null,null,null],$calls[0]);
 }
 public function test_all_44_official_ids_and_eight_historical_ids_dispatch_without_raw_rows():void{
  $seen=[];
  $adapter=new IndicatorReports(function($y,$d,$g){
   $totals=array_fill_keys(array_keys(IndicatorCatalog::HISTORICAL),7);
   return ['fy_filter'=>$y,'district_filter'=>$d,'totals'=>$totals,'rows'=>[]];
  },function($serial,$y,$d,$m,$cy,$f,$t)use(&$seen){
   $seen[]=$serial;return ['achievement'=>7,'target'=>10];
  });
  foreach(IndicatorCatalog::all() as $id=>$row){
   $p=['action'=>'report','metric'=>'indicator','indicator'=>$id,'period'=>'2026-27'];
   $res=$adapter->answer($p);
   self::assertSame(true,$res['ok']);
   self::assertSame($id,$res['indicator']);
   self::assertSame(7,$res['total']);
   self::assertSame([],$res['rows']);
  }
  self::assertCount(44,array_unique($seen));
 }
 public function test_state_only_indicator_and_unverified_old_year():void{
  $p=['action'=>'report','metric'=>'indicator','indicator'=>'mis.1.2','district'=>'dehradun','period'=>'2026-27'];
  $adapter=new IndicatorReports(null,fn()=>throw new \RuntimeException('No query allowed'));
  self::assertSame('state_scope_only',$adapter->answer($p)['reason']);
  $p['district']=null;$p['period']='2021-22';self::assertSame('program_year_unverified',$adapter->answer($p)['reason']);
  try{ReportPlan::validate(['action'=>'report','metric'=>'indicator','indicator'=>'mis.999','period'=>'2026-27']);self::fail('unknown ID accepted');}catch(\InvalidArgumentException){self::assertTrue(true);}
 }
}