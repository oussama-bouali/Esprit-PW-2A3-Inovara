<section class="sheet equipment-search-panel">
  <h2 class="section-title">Rechercher et filtrer le matériel</h2>
  <form method="get" action="index.php" class="health-filters equipment-search">
    <input type="hidden" name="page" value="<?=e($equipmentSearchPage)?>">
    <label class="form-control">Recherche
      <input type="search" name="q" value="<?=e($equipmentSearchFilters['q'])?>" maxlength="100" placeholder="Nom, type, état ou référence (ID)">
    </label>
    <label class="form-control">Type
      <select name="type"><option value="">Tous les types</option>
        <?php foreach($equipmentSearchOptions['types'] as $type): ?><option value="<?=e($type)?>" <?=$equipmentSearchFilters['type']===$type?'selected':''?>><?=e($type)?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="form-control">État
      <select name="etat"><option value="">Tous les états</option>
        <?php foreach($equipmentSearchOptions['states'] as $state): ?><option value="<?=e($state)?>" <?=$equipmentSearchFilters['etat']===$state?'selected':''?>><?=e($state)?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="form-control">Acquis à partir du
      <input type="date" name="date_from" value="<?=e($equipmentSearchFilters['date_from'])?>">
    </label>
    <label class="form-control">Acquis jusqu’au
      <input type="date" name="date_to" value="<?=e($equipmentSearchFilters['date_to'])?>">
    </label>
    <div class="filter-actions">
      <button class="primary-btn" type="submit">Filtrer</button>
      <a class="ghost-btn" href="<?=e(route($equipmentSearchPage))?>">Réinitialiser</a>
    </div>
  </form>
  <p class="equipment-search__count" role="status"><?= (int)$equipmentSearchCount ?> équipement(s) correspondant(s).</p>
</section>
