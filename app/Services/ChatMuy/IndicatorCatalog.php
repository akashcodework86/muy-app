<?php
declare(strict_types=1);
namespace App\Services\ChatMuy;

/** The catalogue comes from the official existing MIS definitions, never DB records. */
final class IndicatorCatalog
{
    public const HISTORICAL=[
        'cfa'=>'CFA applications','onboarding'=>'Onboarding','udyam'=>'Udyam registration',
        'artisan_card'=>'Artisan card','fssai'=>'FSSAI','gst'=>'GST registration',
        'market_linkage'=>'Market linkage','convergence'=>'Convergence',
    ];
    public const HISTORICAL_YEARS=['2021-22','2022-23','2023-24','2024-25','2025-26','2026-27'];

    public static function all(?array $matrix=null):array
    {
        if($matrix===null){
            try{$matrix=config('program_deliverables.matrix');}catch(\Throwable){$matrix=null;}
            if(!is_array($matrix)){
                $configuration=require dirname(__DIR__,3).'/config/program_deliverables.php';
                $matrix=$configuration['matrix']??[];
            }
        }
        $out=[];
        $walk=function(array $nodes,array $prefix=[],string $pillar='')use(&$walk,&$out):void{
            foreach(array_values($nodes) as $i=>$node){
                $parts=[...$prefix,(string)($i+1)];$id=implode('.',$parts);
                $group=$prefix===[]?(string)($node['name']??''):$pillar;
                if(($node['row_type']??'')==='leaf'&&isset($node['source'])&&($node['source']['type']??'none')!=='none'){
                    $out['mis.'.$id]=['id'=>'mis.'.$id,'serial'=>$id,'name'=>(string)$node['name'],'pillar'=>$group,'level'=>(string)($node['level']??''),'source'=>'program'];
                }
                if(is_array($node['children']??null))$walk($node['children'],$parts,$group);
            }
        };
        $walk($matrix);
        foreach(self::HISTORICAL as $key=>$name)$out['hist.'.$key]=['id'=>'hist.'.$key,'name'=>$name,'pillar'=>'Year-wise indicators plus','level'=>'Spoke & Hub','source'=>'historical','key'=>$key];
        return $out;
    }
    public static function get(string $id):?array{return self::all()[$id]??null;}
    public static function words():array
    {
        $all=[];
        foreach(self::all() as $row){
            foreach(preg_split('/[^a-z0-9]+/i',strtolower($row['name'].' '.$row['pillar']),-1,PREG_SPLIT_NO_EMPTY) as $term)$all[$term]=true;
        }
        return array_keys($all);
    }
    public static function instructions():string
    {
        $rows=[];
        foreach(self::all() as $id=>$r)$rows[]=$id.' | '.$r['name'].' | '.$r['pillar'].' | '.$r['level'];
        return implode("\n",$rows);
    }
}