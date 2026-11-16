<?php
declare(strict_types=1);
abstract class BaseController {
  public function render(string $zone,string $file,string $title,string $page): void {
    $context = ['page'=>$page,'title'=>$title,'data'=>DemoData::all()];
    $layout=__DIR__.'/../Views/'.($zone==='back'?'back':'front').'/layout.php';
    require $layout;
  }
}
