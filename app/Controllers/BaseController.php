<?php
declare(strict_types=1);
abstract class BaseController {
  public function render(string $zone,string $file,string $title,string $page,array $extra=[]): void {
    $context = array_merge(['page'=>$page,'title'=>$title,'data'=>DemoData::all()],$extra);
    $layout=__DIR__.'/../Views/'.($zone==='back'?'back':'front').'/layout.php';
    require $layout;
  }
}
