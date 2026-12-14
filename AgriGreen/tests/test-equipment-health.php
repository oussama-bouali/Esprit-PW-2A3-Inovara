<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Services/EquipmentHealthScore.php';

$today=new DateTimeImmutable('2026-12-07');
$cases=[
    [['etat'=>'Opérationnel','date_acquisition'=>'2026-01-01','maintenance_count'=>0,'maintenance_cost'=>0],85,'Excellent'],
    [['etat'=>'Opérationnel','date_acquisition'=>'2024-12-07','maintenance_count'=>0,'maintenance_cost'=>0],80,'Excellent'],
    [['etat'=>'Maintenance prévue','date_acquisition'=>'2022-12-07','maintenance_count'=>2,'maintenance_cost'=>500],66,'Bon état'],
    [['etat'=>'Opérationnel','date_acquisition'=>'2021-12-07','maintenance_count'=>0,'maintenance_cost'=>0],75,'Bon état'],
    [['etat'=>'Opérationnel','date_acquisition'=>'2016-12-07','maintenance_count'=>0,'maintenance_cost'=>0],75,'Bon état'],
    [['etat'=>'Hors service','date_acquisition'=>'2010-12-07','maintenance_count'=>0,'maintenance_cost'=>0],20,'État critique'],
    [['etat'=>'Opérationnel','date_acquisition'=>'2019-12-07','maintenance_count'=>3,'maintenance_cost'=>2501],90,'Excellent'],
    [['etat'=>'Opérationnel','date_acquisition'=>'2027-01-01','maintenance_count'=>0,'maintenance_cost'=>0],65,'Bon état'],
];
foreach($cases as [$equipment,$expected,$classification]){
    $result=EquipmentHealthScore::evaluate($equipment,$today);
    if($result['health_score']!==$expected||$result['health_classification']!==$classification){
        throw new RuntimeException('Unexpected score or class for '.json_encode($equipment));
    }
    if($result['health_score']<0||$result['health_score']>100){
        throw new RuntimeException('Score outside 0-100 range.');
    }
}
$lowCost=EquipmentHealthScore::evaluate(['etat'=>'Opérationnel','date_acquisition'=>'2026-01-01','maintenance_count'=>1,'maintenance_cost'=>500],$today);
$highCost=EquipmentHealthScore::evaluate(['etat'=>'Opérationnel','date_acquisition'=>'2026-01-01','maintenance_count'=>1,'maintenance_cost'=>2500],$today);
if($highCost['cost_points']<=$lowCost['cost_points']){
    throw new RuntimeException('Documented maintenance investment must not be treated as a health penalty.');
}
echo "OK : états, âge, historique, seuils de coût, score borné et classes.\n";
