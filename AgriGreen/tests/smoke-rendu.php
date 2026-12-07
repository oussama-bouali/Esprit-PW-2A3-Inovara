<?php
declare(strict_types=1);
/** Test rapide des vues sans dépendance à MySQL ; ne remplace pas les tests de CRUD. */
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/app/bootstrap.php';
set_error_handler(static function(int $severity,string $message): never { throw new ErrorException($message,0,$severity); });
$_SESSION['user_id']=15;
$fixtures=[
 'depenses'=>['id'=>1,'categorie'=>'Carburant','description'=>'Gazole','montant'=>'30.25','date_depense'=>'2026-11-23'],
 'equipements'=>['id'=>2,'nom'=>'Tracteur','type'=>'Machine','etat'=>'Opérationnel','date_acquisition'=>'2026-01-01'],
 'irrigation'=>['id'=>3,'nom'=>'Plan A','parcelle_id'=>1,'methode'=>'Aspersion','frequence'=>3,'statut'=>'Actif'],
 'residus'=>['id'=>4,'user_id'=>15,'titre'=>'Paille','type'=>'Paille','quantite'=>'60.00','localisation'=>'Sfax','statut'=>'Publiée'],
];
foreach($fixtures as $module=>$record){
    $children=match($module){
        'irrigation'=>[['id'=>6,'plan_id'=>3,'parent_name'=>'Plan A','date_arrosage'=>'2026-11-23','quantite_eau'=>'2.50','duree_minutes'=>30]],
        'equipements'=>[['id'=>7,'equipement_id'=>2,'parent_name'=>'Tracteur','date_maintenance'=>'2026-11-23','description'=>'Vidange','cout'=>'120.00']],
        default=>[],
    };
    $context=['module'=>$module,'page'=>$module,'title'=>'Test','csrf'=>'token','notice'=>'','error'=>'',
        'data'=>['records'=>[$record],'parcels'=>[['id'=>1,'nom'=>'Champ']],
        'categories'=>[['id'=>1,'nom'=>'Carburant']],'children'=>$children,
        'public'=>[['id'=>8,'user_id'=>99,'titre'=>'Compost','type'=>'Compost','quantite'=>'20.00','localisation'=>'Sfax','auteur'=>'Autre']],
        'requests'=>[['id'=>9,'annonce_owner'=>15,'demandeur_id'=>99,'titre'=>'Paille','quantite'=>'2.00','statut'=>'En attente']]]];
    ob_start();require dirname(__DIR__).'/app/Views/front/pages/team-module.php';$html=ob_get_clean();
    if(!str_contains($html,'name="action" value="create"') || !str_contains($html,'name="action" value="update"')) throw new RuntimeException("Formulaires absents : $module");
    if($children && !str_contains($html,'name="action" value="child_update"')) throw new RuntimeException("Édition enfant absente : $module");
    echo "OK affichage $module\n";
}
$data=['articles'=>[['titre'=>'Conseil','categorie'=>'Sol','contenu'=>'Prendre soin du sol','auteur'=>'Admin']]];
ob_start();require dirname(__DIR__).'/app/Views/front/pages/conseils.php';ob_end_clean();
$context=['csrf'=>'token','error'=>'','notice'=>'','data'=>['article_records'=>[['id'=>1,'titre'=>'Conseil','categorie'=>'Sol','contenu'=>'Texte','statut'=>'Publié']]]];
ob_start();require dirname(__DIR__).'/app/Views/back/pages/articles.php';ob_end_clean();
$page='admin-annonces'; $title='Modération'; $admin=true; $csrf='token'; $details=null; $filters=[];
$catalogue=['rows'=>[['id'=>1,'titre'=>'Paille','type'=>'Paille','localisation'=>'Sfax','auteur'=>'Alice',
    'quantite'=>'1.00','unite'=>'kg','statut'=>'Publiée','masquee'=>0,'publie_le'=>null,'demandes'=>0]],
    'count'=>1,'page'=>1,'pages'=>1];
ob_start();require dirname(__DIR__).'/app/Views/back/pages/annonces.php';ob_end_clean();
$data=['category_records'=>[['id'=>1,'nom'=>'Carburant','description'=>'Gazole']]];
ob_start();require dirname(__DIR__).'/app/Views/back/pages/categories.php';ob_end_clean();
echo "OK vues conseils et administration\n";
