<?php
$supLogged = isset($_SESSION['user_id']) ? currentAccount() : null;
if ($supLogged !== null):
  $supIsAdmin = ($supLogged['role'] ?? '') === 'admin';
  $supEn = function_exists('currentLang') && currentLang() === 'en';
?>
<div class="ag-support-root" data-support-root data-role="<?= $supIsAdmin ? 'admin' : 'user' ?>" data-url="<?= e(route('support')) ?>" data-ai-url="<?= e(route('ai-assistant')) ?>" data-csrf="<?= e($_SESSION['csrf'] ?? '') ?>">
  <div class="ag-support-popup" data-support-popup hidden role="status">
    <div class="ag-support-popup-body" data-support-popup-open>
      <strong data-support-popup-title></strong>
      <p data-support-popup-text></p>
    </div>
    <button type="button" class="ag-support-popup-close" data-support-popup-close aria-label="<?= $supEn ? 'Dismiss' : 'Fermer' ?>">
      <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>
  </div>

  <button type="button" class="ag-support-fab" data-support-toggle aria-expanded="false" aria-controls="ag-support-panel"
    aria-label="<?= $supIsAdmin ? ($supEn ? 'Farmer support messages' : 'Messages de support agriculteurs') : ($supEn ? 'AI Agronomist & Admin Support' : 'Assistant IA & Support Administrateur') ?>"
    title="<?= $supIsAdmin ? ($supEn ? 'Farmer support questions' : 'Questions des agriculteurs') : ($supEn ? 'AI Agronomist & Admin Support' : 'Assistant IA & Support Administrateur') ?>">
    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M3 18v-6a9 9 0 0 1 18 0v6"/>
      <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>
    </svg>
    <span class="ag-support-badge" data-support-badge hidden>0</span>
  </button>

  <section class="ag-support-panel" id="ag-support-panel" data-support-panel hidden aria-label="<?= $supIsAdmin ? ($supEn ? 'Admin support inbox' : 'Boîte de support administrateur') : ($supEn ? 'AI Agronomist & Support' : 'Assistant IA & Support') ?>">
    <header class="ag-support-head">
      <div class="ag-support-head-info">
        <button type="button" class="ag-support-back" data-support-back hidden aria-label="<?= $supEn ? 'Back to conversations' : 'Retour aux conversations' ?>">←</button>
        <span class="ag-support-dot" aria-hidden="true"></span>
        <div>
          <strong data-support-title><?= $supIsAdmin ? ($supEn ? 'Farmer Support' : 'Support Agriculteurs') : ($supEn ? 'AgriGreen Assistant' : 'Assistant AgriGreen') ?></strong>
          <small data-support-subtitle><?= $supIsAdmin ? ($supEn ? 'Reply to farmer questions' : 'Répondez aux questions des agriculteurs') : ($supEn ? 'AI Agronomist & Admin Help' : 'IA Agronome & Support Admin') ?></small>
        </div>
      </div>
      <div class="ag-support-head-actions">
        <?php if (!$supIsAdmin): ?>
        <button type="button" class="ag-voice-clear" data-ai-clear
          aria-label="<?= $supEn ? 'New AI conversation' : 'Nouvelle conversation IA' ?>"
          title="<?= $supEn ? 'New conversation' : 'Nouvelle conversation' ?>">↻</button>
        <button type="button" class="ag-voice-tts" data-ai-tts-toggle aria-pressed="false"
          aria-label="<?= $supEn ? 'Toggle AI voice read-aloud' : 'Activer la lecture vocale IA' ?>"
          title="<?= $supEn ? 'Read AI replies aloud (TTS)' : 'Lire les réponses IA à voix haute (TTS)' ?>">🔇</button>
        <?php endif; ?>
        <button type="button" class="ag-support-close" data-support-close aria-label="<?= $supEn ? 'Close' : 'Fermer' ?>">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
      </div>
    </header>

    <?php if (!$supIsAdmin): ?>
    <div class="ag-support-tabs" role="tablist" data-support-tabs>
      <button type="button" role="tab" class="ag-support-tab is-active" data-tab="ai" aria-selected="true">
        <span>🤖 <?= $supEn ? 'AI Agronomist' : 'IA Agronome' ?></span>
      </button>
      <button type="button" role="tab" class="ag-support-tab" data-tab="support" aria-selected="false">
        <span>🎧 <?= $supEn ? 'Admin Support' : 'Support Admin' ?></span>
        <span class="ag-tab-badge" data-tab-support-badge hidden>0</span>
      </button>
    </div>
    <?php endif; ?>

    <div class="ag-support-messages" data-support-messages>
      <p class="ag-support-empty"><?= $supEn ? 'Loading…' : 'Chargement…' ?></p>
    </div>

    <?php if (!$supIsAdmin): ?>
    <div class="ag-ai-chips" data-ai-chips></div>
    <?php endif; ?>

    <form class="ag-support-form" data-support-form <?= $supIsAdmin ? 'hidden' : '' ?>>
      <?php if (!$supIsAdmin): ?>
      <input type="text" name="subject" maxlength="160" class="ag-support-subject" data-support-subject hidden
        placeholder="<?= $supEn ? 'Subject (optional)' : 'Sujet (facultatif)' ?>" autocomplete="off">
      <?php endif; ?>
      <div class="ag-support-input-row">
        <textarea name="message" rows="2" required maxlength="2000" class="ag-support-textarea" data-support-textarea
          placeholder="<?= $supIsAdmin ? ($supEn ? 'Write your reply to this farmer…' : 'Écrivez votre réponse à cet agriculteur…') : ($supEn ? 'Ask or speak to the AI Agronomist…' : 'Écrivez ou parlez à l’IA Agronome…') ?>"></textarea>
        <button type="button" class="ag-voice-mic" data-ai-mic aria-pressed="false"
          aria-label="<?= $supEn ? 'Voice input (microphone)' : 'Dictée vocale (microphone)' ?>"
          title="<?= $supEn ? 'Speak with your microphone (FR / EN)' : 'Parler au microphone (FR / EN)' ?>">
          <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="9" y="2" width="6" height="12" rx="3"/>
            <path d="M5 10a7 7 0 0 0 14 0"/>
            <path d="M12 17v5M8 22h8"/>
          </svg>
        </button>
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
