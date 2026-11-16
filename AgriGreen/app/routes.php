<?php
$routes = [
 'accueil'=>['front','accueil','Accueil','HomeController'],
 'parcelles'=>['front','parcelles','Mes parcelles','ParcelleController'],
 'ajouter-parcelle'=>['front','form-parcelle','Ajouter une parcelle','ParcelleController'],
 'cultures'=>['front','cultures','Mes cultures','ParcelleController'],
 'irrigation'=>['front','irrigation',"Plans d'irrigation",'IrrigationController'],
 'residus'=>['front','residus','Valorisation des résidus','ResiduController'],
 'conseils'=>['front','conseils','Conseils écologiques','ConseilController'],
 'equipements'=>['front','equipements','Équipements agricoles','EquipementController'],
 'depenses'=>['front','depenses','Dépenses agricoles','DepenseController'],
 'archives'=>['front','archives','Archives','ParcelleController'],
 'statistiques'=>['front','statistiques','Statistiques','ParcelleController'],
 'admin'=>['back','dashboard','Tableau de bord administrateur','AdminController'],
 'admin-annonces'=>['back','annonces','Modération des annonces','AdminController'],
 'admin-articles'=>['back','articles','Articles écologiques','AdminController'],
 'admin-categories'=>['back','categories','Catégories de dépenses','AdminController'],
 '404'=>['front','erreur','Page introuvable','HomeController'],
];
