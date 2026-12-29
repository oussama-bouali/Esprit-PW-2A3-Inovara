<?php
$supLogged = isset($_SESSION['user_id']) ? currentAccount() : null;
if ($supLogged !== null):
  $supIsAdmin = ($supLogged['role'] ?? '') === 'admin';
  $supEn = function_exists('currentLang') && currentLang() === 'en';
?>
<div class="ag-support-root" data-support-root data-role="<?= $supIsAdmin ? 'admin' : 'user' ?>" data-url="<?= e(route('support')) ?>" data-csrf="<?= e($_SESSION['csrf'] ?? '') ?>">
  <div class="ag-support-popup" data-support-popup hidden role="status">
    <div class="ag-support-popup-body" data-support-popup-open>
      <strong data-support-popup-title></strong>
      <p data-support-popup-text></p>
    </div>
    <button type="button" class="ag-support-popup-close" data-support-popup-close aria-label="<?= $supEn ? 'Dismiss' : 'Fermer' ?>">×</button>
  </div>

  <button type="button" class="ag-support-fab" data-support-toggle aria-expanded="false" aria-controls="ag-support-panel"
    aria-label="<?= $supIsAdmin ? ($supEn ? 'Farmer support messages' : 'Messages de support agriculteurs') : ($supEn ? 'Contact admin support' : 'Contacter le support administrateur') ?>"
    title="<?= $supIsAdmin ? ($supEn ? 'Farmer support questions' : 'Questions des agriculteurs') : ($supEn ? 'Need help? Ask an admin' : 'Besoin d’aide ? Contacter un administrateur') ?>">
    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M3 18v-6a9 9 0 0 1 18 0v6"/>
      <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>
    </svg>
    <span class="ag-support-badge" data-support-badge hidden>0</span>
  </button>

  <section class="ag-support-panel" id="ag-support-panel" data-support-panel hidden aria-label="<?= $supIsAdmin ? ($supEn ? 'Admin support inbox' : 'Boîte de support administrateur') : ($supEn ? 'Admin support chat' : 'Messagerie support administrateur') ?>">
    <header class="ag-support-head">
      <div class="ag-support-head-info">
        <button type="button" class="ag-support-back" data-support-back hidden aria-label="<?= $supEn ? 'Back to conversations' : 'Retour aux conversations' ?>">←</button>
        <span class="ag-support-dot" aria-hidden="true"></span>
        <div>
          <strong data-support-title><?= $supIsAdmin ? ($supEn ? 'Farmer Support' : 'Support Agriculteurs') : ($supEn ? 'AgriGreen Support' : 'Support AgriGreen') ?></strong>
          <small data-support-subtitle><?= $supIsAdmin ? ($supEn ? 'Reply to farmer questions' : 'Répondez aux questions des agriculteurs') : ($supEn ? 'Ask our admin team a question' : 'Posez vos questions aux administrateurs') ?></small>
        </div>
      </div>
      <button type="button" class="ag-support-close" data-support-close aria-label="<?= $supEn ? 'Close' : 'Fermer' ?>">×</button>
    </header>

    <div class="ag-support-messages" data-support-messages>
      <p class="ag-support-empty"><?= $supEn ? 'Loading…' : 'Chargement…' ?></p>
    </div>

    <form class="ag-support-form" data-support-form <?= $supIsAdmin ? 'hidden' : '' ?>>
      <?php if (!$supIsAdmin): ?>
      <input type="text" name="subject" maxlength="160" class="ag-support-subject"
        placeholder="<?= $supEn ? 'Subject (optional)' : 'Sujet (facultatif)' ?>" autocomplete="off">
      <?php endif; ?>
      <div class="ag-support-input-row">
        <textarea name="message" rows="2" required maxlength="2000" class="ag-support-textarea"
          placeholder="<?= $supIsAdmin ? ($supEn ? 'Write your reply to this farmer…' : 'Écrivez votre réponse à cet agriculteur…') : ($supEn ? 'Write your question to the admins…' : 'Écrivez votre question aux administrateurs…') ?>"></textarea>
        <button type="submit" class="ag-support-send" data-support-send aria-label="<?= $supEn ? 'Send' : 'Envoyer' ?>" title="<?= $supEn ? 'Send' : 'Envoyer' ?>">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 2 11 13"/>
            <path d="m22 2-7 20-4-9-9-4 20-7z"/>
          </svg>
        </button>
      </div>
      <p class="ag-support-status" data-support-status hidden></p>
    </form>
  </section>
</div>
<?php endif; ?>
