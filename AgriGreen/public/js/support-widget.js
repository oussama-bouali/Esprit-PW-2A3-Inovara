(function () {
  'use strict';
  const root = document.querySelector('[data-support-root]');
  if (!root) return;

  const role = root.dataset.role === 'admin' ? 'admin' : 'user';
  const isAdmin = role === 'admin';
  const toggleBtn = root.querySelector('[data-support-toggle]');
  const closeBtn = root.querySelector('[data-support-close]');
  const backBtn = root.querySelector('[data-support-back]');
  const titleEl = root.querySelector('[data-support-title]');
  const subtitleEl = root.querySelector('[data-support-subtitle]');
  const panel = root.querySelector('[data-support-panel]');
  const messagesEl = root.querySelector('[data-support-messages]');
  const badgeEl = root.querySelector('[data-support-badge]');
  const tabBadgeEl = root.querySelector('[data-tab-support-badge]');
  const tabBtns = root.querySelectorAll('[data-support-tabs] [data-tab]');
  const aiChipsEl = root.querySelector('[data-ai-chips]');
  const form = root.querySelector('[data-support-form]');
  const subjectInput = root.querySelector('[data-support-subject]');
  const msgInput = root.querySelector('[data-support-textarea]');
  const sendBtn = root.querySelector('[data-support-send]');
  const micBtn = root.querySelector('[data-ai-mic]');
  const ttsToggleBtn = root.querySelector('[data-ai-tts-toggle]');
  const clearAiBtn = root.querySelector('[data-ai-clear]');
  const statusEl = root.querySelector('[data-support-status]');
  const popupEl = root.querySelector('[data-support-popup]');
  const popupOpenEl = root.querySelector('[data-support-popup-open]');
  const popupTitleEl = root.querySelector('[data-support-popup-title]');
  const popupTextEl = root.querySelector('[data-support-popup-text]');
  const popupCloseBtn = root.querySelector('[data-support-popup-close]');
  const url = root.dataset.url;
  const aiUrl = root.dataset.aiUrl || 'index.php?page=ai-assistant';
  const csrf = root.dataset.csrf || '';
  const isEn = () => document.documentElement.lang === 'en';
  const seenKey = 'ag_support_seen_' + role;
  const aiHistoryKey = 'ag_ai_chat_history_v1';

  let isOpen = false;
  let activeTab = isAdmin ? 'support' : 'ai';
  let selectedUserId = 0;
  let cachedThreads = [];
  let cachedSupportPayload = null;
  let popupTargetUserId = 0;
  let popupTimer = null;
  let initialized = false;
  let ttsEnabled = false;
  let recognition = null;
  let isListening = false;
  let micWanted = false;
  let committedTranscript = '';
  let restartTimer = null;

  // --- Web Speech API: Text-to-Speech (TTS) ---
  const stopSpeaking = () => {
    try {
      if ('speechSynthesis' in window) window.speechSynthesis.cancel();
    } catch (_) {}
  };

  const speakText = raw => {
    if (!('speechSynthesis' in window)) return;
    const clean = String(raw || '')
      .replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}]/gu, ' ')
      .replace(/[*_`#•→←]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
    if (!clean) return;
    stopSpeaking();
    const utter = new SpeechSynthesisUtterance(clean);
    utter.lang = isEn() ? 'en-US' : 'fr-FR';
    utter.rate = 1.03;
    const voices = window.speechSynthesis.getVoices();
    const targetPrefix = isEn() ? 'en' : 'fr';
    const match = voices.find(v => (v.lang || '').toLowerCase().startsWith(targetPrefix));
    if (match) utter.voice = match;
    window.speechSynthesis.speak(utter);
  };

  if (ttsToggleBtn) {
    if (!('speechSynthesis' in window)) {
      ttsToggleBtn.hidden = true;
    } else {
      ttsToggleBtn.addEventListener('click', () => {
        ttsEnabled = !ttsEnabled;
        ttsToggleBtn.classList.toggle('is-on', ttsEnabled);
        ttsToggleBtn.setAttribute('aria-pressed', String(ttsEnabled));
        ttsToggleBtn.textContent = ttsEnabled ? '🔊' : '🔇';
        if (!ttsEnabled) {
          stopSpeaking();
          setStatus(isEn() ? 'Voice read-aloud muted.' : 'Lecture vocale désactivée.', false);
        } else {
          const lastAi = [...aiHistory].reverse().find(m => m.role === 'ai');
          setStatus(isEn() ? 'AI Voice read-aloud enabled.' : 'Lecture vocale IA activée.', false);
          speakText(lastAi ? lastAi.text : (isEn() ? 'Voice mode active. Ask me about your farm.' : 'Mode vocal activé. Posez votre question agricole.'));
        }
        setTimeout(() => setStatus('', false), 2400);
      });
    }
  }

  // --- Web Speech API: Persistent Toggle Microphone (stays ON until clicked again!) ---
  const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
  let sendPendingAfterStop = false;
  let stopFallbackTimer = null;
  let networkErrorCount = 0;

  const setMicUi = active => {
    isListening = active;
    if (micBtn) {
      micBtn.classList.toggle('is-listening', active);
      micBtn.setAttribute('aria-pressed', String(active));
      micBtn.title = active
        ? (isEn() ? 'Click again to stop & send' : 'Cliquez à nouveau pour arrêter et envoyer')
        : (isEn() ? 'Click to start speaking (stays on until clicked again)' : 'Cliquez pour parler (reste actif jusqu’au 2e clic)');
    }
  };

  const finalizeAndSendVoice = shouldSend => {
    if (stopFallbackTimer) { clearTimeout(stopFallbackTimer); stopFallbackTimer = null; }
    sendPendingAfterStop = false;
    setMicUi(false);
    const captured = (msgInput?.value || committedTranscript || '').trim();
    committedTranscript = '';
    if (shouldSend && !isAdmin && activeTab === 'ai') {
      if (captured) {
        setStatus('', false);
        if (msgInput) msgInput.value = '';
        sendAiQuestion(captured);
      } else {
        setStatus(
          isEn()
            ? 'No speech captured — check your microphone or try Chrome/Edge.'
            : 'Aucune voix capturée — vérifiez votre micro ou utilisez Chrome/Edge.',
          true
        );
        setTimeout(() => setStatus('', false), 4000);
      }
    } else {
      setStatus('', false);
    }
  };

  const stopListening = (sendIfAi = false) => {
    micWanted = false;
    if (restartTimer) { clearTimeout(restartTimer); restartTimer = null; }
    const rec = recognition;
    recognition = null;
    if (rec && sendIfAi) {
      // Let browser flush final onresult before sending
      sendPendingAfterStop = true;
      setMicUi(false);
      setStatus(isEn() ? '⏳ Finishing transcription…' : '⏳ Finalisation de la dictée…', false);
      try { rec.stop(); } catch (_) { finalizeAndSendVoice(true); return; }
      stopFallbackTimer = setTimeout(() => {
        if (sendPendingAfterStop) finalizeAndSendVoice(true);
      }, 450);
    } else {
      sendPendingAfterStop = false;
      setMicUi(false);
      try { rec?.stop(); } catch (_) {}
      committedTranscript = '';
      setStatus('', false);
    }
  };

  const startRecognitionSession = () => {
    if (!micWanted || !SpeechRec) return;
    try {
      const rec = new SpeechRec();
      recognition = rec;
      rec.lang = isEn() ? 'en-US' : 'fr-FR';
      rec.interimResults = true;
      rec.maxAlternatives = 1;
      rec.continuous = true;

      rec.onstart = () => {
        if (!micWanted) {
          try { rec.stop(); } catch (_) {}
          return;
        }
        setMicUi(true);
        setStatus(
          isEn()
            ? '🎙️ Mic ON — speak now, click mic again to send'
            : '🎙️ Micro ACTIF — parlez maintenant, recliquez pour envoyer',
          false
        );
      };

      rec.onspeechstart = () => {
        if (!micWanted) return;
        networkErrorCount = 0;
        setStatus(
          isEn() ? '🎙️ Listening to your voice…' : '🎙️ Voix détectée, transcription en cours…',
          false
        );
      };

      rec.onresult = ev => {
        if (!micWanted && !sendPendingAfterStop) return;
        networkErrorCount = 0;
        let interim = '';
        for (let i = ev.resultIndex; i < ev.results.length; i++) {
          const piece = ev.results[i][0]?.transcript || '';
          if (ev.results[i].isFinal) {
            committedTranscript = (committedTranscript + ' ' + piece).replace(/\s+/g, ' ').trim();
          } else {
            interim += piece;
          }
        }
        if (msgInput) {
          msgInput.value = (committedTranscript + (interim ? ' ' + interim : '')).trim();
        }
      };

      rec.onerror = ev => {
        const code = ev?.error || '';
        if (code === 'not-allowed' || code === 'service-not-allowed' || code === 'audio-capture') {
          stopListening(false);
          setStatus(
            code === 'audio-capture'
              ? (isEn() ? 'No microphone detected on this device.' : 'Aucun microphone détecté sur cet appareil.')
              : (isEn() ? 'Microphone permission blocked — allow mic in browser address bar.' : 'Permission micro bloquée — autorisez le micro dans la barre d’adresse.'),
            true
          );
          return;
        }
        if (code === 'network') {
          networkErrorCount++;
          if (networkErrorCount >= 2) {
            stopListening(false);
            setStatus(
              isEn()
                ? 'Speech recognition service blocked by browser (works best in Google Chrome with internet).'
                : 'Service vocal bloqué par ce navigateur (utilisez Google Chrome connecté à internet).',
              true
            );
          }
        }
      };

      rec.onend = () => {
        if (sendPendingAfterStop) {
          finalizeAndSendVoice(true);
          return;
        }
        if (!micWanted) {
          setMicUi(false);
          return;
        }
        // Auto-keepalive: restart recognition cleanly so the mic stays ON until clicked again
        if (restartTimer) clearTimeout(restartTimer);
        restartTimer = setTimeout(() => {
          if (micWanted) startRecognitionSession();
        }, 180);
      };

      rec.start();
    } catch (_) {
      stopListening(false);
      setStatus(isEn() ? 'Unable to start microphone.' : 'Impossible de démarrer le microphone.', true);
    }
  };

  if (micBtn) {
    if (!SpeechRec) {
      micBtn.hidden = true;
    } else {
      micBtn.addEventListener('click', () => {
        if (micWanted || isListening) {
          stopListening(true);
          return;
        }
        stopSpeaking();
        networkErrorCount = 0;
        committedTranscript = (msgInput?.value || '').trim();
        micWanted = true;
        setMicUi(true);
        startRecognitionSession();
      });
    }
  }

  if (clearAiBtn) {
    clearAiBtn.addEventListener('click', () => {
      stopSpeaking();
      aiHistory = [];
      saveAiHistory(aiHistory);
      renderAiChat(false);
      setStatus(isEn() ? 'Started a fresh AI conversation.' : 'Nouvelle conversation IA démarrée.', false);
      setTimeout(() => setStatus('', false), 2000);
    });
  }

  const loadAiHistory = () => {
    try {
      const raw = sessionStorage.getItem(aiHistoryKey);
      const arr = raw ? JSON.parse(raw) : [];
      return Array.isArray(arr) ? arr : [];
    } catch (_) {
      return [];
    }
  };
  const saveAiHistory = arr => {
    try { sessionStorage.setItem(aiHistoryKey, JSON.stringify(arr.slice(-30))); } catch (_) {}
  };
  let aiHistory = loadAiHistory();

  const defaultSuggestions = () => isEn()
    ? ['📊 My farm summary', '💧 Irrigation advice', '💰 My expenses', '🫒 Olive tree care']
    : ['📊 Bilan de ma ferme', '💧 Conseils irrigation', '💰 Mes dépenses', '🫒 Entretien olivier'];

  const setStatus = (text, isError) => {
    if (!text) {
      statusEl.hidden = true;
      statusEl.textContent = '';
      statusEl.classList.remove('is-error');
      return;
    }
    statusEl.hidden = false;
    statusEl.textContent = text;
    statusEl.classList.toggle('is-error', Boolean(isError));
  };

  const formatDate = raw => {
    const d = new Date(String(raw || '').replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return String(raw || '');
    return new Intl.DateTimeFormat(isEn() ? 'en-GB' : 'fr-FR', {
      day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit'
    }).format(d);
  };

  const hidePopup = () => {
    popupEl.hidden = true;
    if (popupTimer) { clearTimeout(popupTimer); popupTimer = null; }
  };

  const showPopup = (title, text, targetUid = 0) => {
    if (isOpen && activeTab === 'support') return;
    popupTargetUserId = targetUid;
    popupTitleEl.textContent = title;
    popupTextEl.textContent = text;
    popupEl.hidden = false;
    if (popupTimer) clearTimeout(popupTimer);
    popupTimer = setTimeout(hidePopup, 7000);
  };

  const getSeenCount = () => {
    try { return Number(sessionStorage.getItem(seenKey) || '0'); } catch (_) { return 0; }
  };
  const setSeenCount = n => {
    try { sessionStorage.setItem(seenKey, String(n)); } catch (_) {}
  };

  const renderAiChips = list => {
    if (!aiChipsEl) return;
    if (isAdmin || activeTab !== 'ai') {
      aiChipsEl.hidden = true;
      return;
    }
    aiChipsEl.hidden = false;
    aiChipsEl.replaceChildren();
    (list || defaultSuggestions()).forEach(text => {
      const chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'ag-ai-chip';
      chip.textContent = text;
      chip.addEventListener('click', () => sendAiQuestion(text));
      aiChipsEl.append(chip);
    });
  };

  // Safe formatted text renderer (**bold** + line breaks, 100% XSS-free)
  const renderRichText = (container, text) => {
    const lines = String(text || '').split('\n');
    lines.forEach((line, idx) => {
      if (idx > 0) container.append(document.createElement('br'));
      const parts = line.split(/(\*\*[^*]+\*\*)/g);
      parts.forEach(part => {
        if (part.startsWith('**') && part.endsWith('**') && part.length > 4) {
          const strong = document.createElement('strong');
          strong.textContent = part.slice(2, -2);
          container.append(strong);
        } else if (part) {
          container.append(document.createTextNode(part));
        }
      });
    });
  };

  const renderAiChat = (thinking = false) => {
    if (backBtn) backBtn.hidden = true;
    if (subjectInput) subjectInput.hidden = true;
    if (clearAiBtn) clearAiBtn.hidden = false;
    form.hidden = false;
    if (msgInput) {
      msgInput.placeholder = isEn()
        ? 'Ask or speak to your AI Farm Agent…'
        : 'Écrivez ou parlez à votre Agent IA…';
    }
    titleEl.textContent = isEn() ? 'AgriGreen AI Agent' : 'Agent IA AgriGreen';
    subtitleEl.textContent = isEn() ? 'Live MySQL · FAO-56 · OLS · AgriMap' : 'MySQL en direct · FAO-56 · OLS · AgriMap';
    renderAiChips();

    messagesEl.replaceChildren();
    if (aiHistory.length === 0) {
      const welcome = document.createElement('div');
      welcome.className = 'ag-support-bubble is-admin is-ai';
      const meta = document.createElement('div');
      meta.className = 'ag-support-bubble-meta';
      const badge = document.createElement('span');
      badge.textContent = isEn() ? '🤖 AgriGreen AI Agent · Online' : '🤖 Agent IA AgriGreen · Actif';
      meta.append(badge);
      welcome.append(meta);
      const p = document.createElement('div');
      renderRichText(
        p,
        isEn()
          ? 'Hello! I am your **AgriGreen AI Agent**, connected to your live farm data.\nAsk me for your **5-axis farm score**, **FAO-56 water needs**, **budget forecast & anomalies**, **leaf disease help**, or **nearest vet/suppliers** — by text or **🎙️ voice**!'
          : 'Bonjour ! Je suis votre **Agent IA AgriGreen**, connecté en direct à vos données.\nDemandez-moi votre **score de ferme**, vos **besoins eau FAO-56**, une **prévision budgétaire**, un **diagnostic maladie** ou le **vétérinaire le plus proche** — par texte ou **🎙️ micro** !'
      );
      welcome.append(p);
      messagesEl.append(welcome);
    }

    aiHistory.forEach(item => {
      const bubble = document.createElement('div');
      bubble.className = 'ag-support-bubble ' + (item.role === 'user' ? 'is-user' : 'is-admin is-ai');
      const meta = document.createElement('div');
      meta.className = 'ag-support-bubble-meta';
      const who = document.createElement('span');
      who.textContent = item.role === 'user'
        ? (isEn() ? 'You' : 'Vous')
        : (item.mode === 'gemini' ? '✨ Gemini AI Agent' : '🤖 AgriGreen Agent');
      meta.append(who);
      if (item.role !== 'user' && 'speechSynthesis' in window) {
        const spk = document.createElement('button');
        spk.type = 'button';
        spk.className = 'ag-bubble-speak';
        spk.textContent = '🔊';
        spk.title = isEn() ? 'Read aloud' : 'Écouter';
        spk.addEventListener('click', () => speakText(item.text || ''));
        meta.append(spk);
      }
      bubble.append(meta);

      // Agent reasoning / tools trace chips
      if (item.role !== 'user' && Array.isArray(item.steps) && item.steps.length) {
        const stepsWrap = document.createElement('div');
        stepsWrap.className = 'ag-ai-steps';
        item.steps.forEach(st => {
          const pill = document.createElement('span');
          pill.className = 'ag-ai-step';
          pill.textContent = st;
          stepsWrap.append(pill);
        });
        bubble.append(stepsWrap);
      }

      const body = document.createElement('div');
      body.className = 'ag-ai-body';
      renderRichText(body, item.text || '');
      bubble.append(body);

      // Clickable Agent Action Buttons
      if (item.role !== 'user' && Array.isArray(item.actions) && item.actions.length) {
        const actWrap = document.createElement('div');
        actWrap.className = 'ag-ai-actions';
        item.actions.forEach(act => {
          if (!act?.href || !act?.label) return;
          const a = document.createElement('a');
          a.className = 'ag-ai-action-btn';
          a.href = act.href;
          a.textContent = (act.icon ? act.icon + ' ' : '') + act.label + ' →';
          actWrap.append(a);
        });
        bubble.append(actWrap);
      }

      messagesEl.append(bubble);
    });

    if (thinking) {
      const dots = document.createElement('div');
      dots.className = 'ag-support-bubble is-admin is-ai ag-ai-typing';
      const label = document.createElement('span');
      label.textContent = isEn() ? 'Agent analyzing live farm data' : 'Agent en cours d’analyse';
      const dotWrap = document.createElement('span');
      dotWrap.className = 'ag-ai-dots';
      dotWrap.innerHTML = '<i></i><i></i><i></i>';
      dots.append(label, dotWrap);
      messagesEl.append(dots);
    }

    messagesEl.scrollTop = messagesEl.scrollHeight;
  };

  const sendAiQuestion = async rawText => {
    const q = (rawText || '').trim();
    if (!q) return;
    const prevTurns = aiHistory.slice(-6).map(m => ({ role: m.role, text: m.text }));
    aiHistory.push({ role: 'user', text: q });
    saveAiHistory(aiHistory);
    renderAiChat(true);
    sendBtn.disabled = true;

    try {
      const res = await fetch(aiUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
          'X-CSRF-Token': csrf,
          Accept: 'application/json'
        },
        body: new URLSearchParams({
          message: q,
          lang: isEn() ? 'en' : 'fr',
          history: JSON.stringify(prevTurns)
        })
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'AI error');
      aiHistory.push({
        role: 'ai',
        text: data.reply || '',
        mode: data.mode || 'agent',
        steps: Array.isArray(data.steps) ? data.steps : [],
        actions: Array.isArray(data.actions) ? data.actions : []
      });
      saveAiHistory(aiHistory);
      renderAiChat(false);
      if (ttsEnabled && data.reply) speakText(data.reply);
      if (Array.isArray(data.suggestions)) renderAiChips(data.suggestions);
    } catch (err) {
      aiHistory.push({
        role: 'ai',
        text: err.message || (isEn() ? 'AI Agent temporarily unavailable.' : 'Agent IA temporairement indisponible.'),
        mode: 'agent'
      });
      renderAiChat(false);
    } finally {
      sendBtn.disabled = false;
    }
  };

  const checkNewMessageAlert = payload => {
    const unread = Number(payload.unread) || 0;
    const prevSeen = getSeenCount();
    toggleBtn.classList.toggle('has-unread', unread > 0);
    if (tabBadgeEl) {
      tabBadgeEl.textContent = unread > 99 ? '99+' : String(unread);
      tabBadgeEl.hidden = unread === 0;
    }

    if (unread > 0 && unread > prevSeen) {
      if (isAdmin && Array.isArray(payload.threads)) {
        const firstUnread = payload.threads.find(t => Number(t.unread_count) > 0) || payload.threads[0];
        if (firstUnread) {
          showPopup(
            isEn() ? ('New message from ' + firstUnread.username) : ('Nouveau message de ' + firstUnread.username),
            firstUnread.last_message || '',
            Number(firstUnread.user_id) || 0
          );
        }
      } else if (!isAdmin && Array.isArray(payload.messages)) {
        const replies = payload.messages.filter(m => m.sender_role === 'admin' && Number(m.is_read_by_user) === 0);
        const latest = replies[replies.length - 1];
        if (latest) {
          showPopup(
            isEn() ? 'New reply from Admin Support' : 'Nouvelle réponse du Support Admin',
            latest.message || '',
            0
          );
        }
      }
    }
    setSeenCount(unread);
    initialized = true;
  };

  const renderMessagesList = list => {
    messagesEl.replaceChildren();
    if (!Array.isArray(list) || list.length === 0) {
      const empty = document.createElement('p');
      empty.className = 'ag-support-empty';
      empty.textContent = isAdmin
        ? (isEn() ? 'No messages in this conversation yet.' : 'Aucun message dans cette conversation.')
        : (isEn()
            ? 'Have a question for the AgriGreen admins? Send a message below and we will reply right here.'
            : 'Vous avez une question pour les administrateurs AgriGreen ? Envoyez un message ci-dessous et nous vous répondrons ici.');
      messagesEl.append(empty);
      return;
    }

    list.forEach(item => {
      const msgFromAdmin = item.sender_role === 'admin';
      const isMine = isAdmin ? msgFromAdmin : !msgFromAdmin;
      const bubble = document.createElement('div');
      bubble.className = 'ag-support-bubble ' + (isMine ? 'is-user' : 'is-admin');

      const meta = document.createElement('div');
      meta.className = 'ag-support-bubble-meta';
      const who = document.createElement('span');
      if (isMine) who.textContent = isEn() ? 'You' : 'Vous';
      else if (msgFromAdmin) who.textContent = (item.sender_name || 'Admin') + ' · Admin';
      else who.textContent = item.sender_name || (isEn() ? 'Farmer' : 'Agriculteur');
      const time = document.createElement('time');
      time.textContent = formatDate(item.created_at);
      meta.append(who, time);
      bubble.append(meta);

      if (item.subject) {
        const subj = document.createElement('div');
        subj.className = 'ag-support-bubble-subj';
        subj.textContent = item.subject;
        bubble.append(subj);
      }

      const body = document.createElement('div');
      body.textContent = item.message || '';
      bubble.append(body);
      messagesEl.append(bubble);
    });

    messagesEl.scrollTop = messagesEl.scrollHeight;
  };

  const renderAdminThreads = threads => {
    backBtn.hidden = true;
    form.hidden = true;
    titleEl.textContent = isEn() ? 'Farmer Support' : 'Support Agriculteurs';
    subtitleEl.textContent = isEn() ? 'Reply to farmer questions' : 'Répondez aux questions des agriculteurs';
    messagesEl.replaceChildren();

    if (!Array.isArray(threads) || threads.length === 0) {
      const empty = document.createElement('p');
      empty.className = 'ag-support-empty';
      empty.textContent = isEn()
        ? 'No farmer questions yet. New messages will appear here.'
        : 'Aucune question reçue pour le moment. Les nouveaux messages apparaîtront ici.';
      messagesEl.append(empty);
      return;
    }

    threads.forEach(t => {
      const uid = Number(t.user_id) || 0;
      const unread = Number(t.unread_count) || 0;
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'ag-support-thread-btn' + (unread > 0 ? ' is-unread' : '');

      const top = document.createElement('div');
      top.className = 'ag-support-thread-top';
      const name = document.createElement('strong');
      name.textContent = t.username || ('User #' + uid);
      top.append(name);
      if (unread > 0) {
        const b = document.createElement('span');
        b.className = 'ag-support-thread-badge';
        b.textContent = unread > 99 ? '99+' : String(unread);
        top.append(b);
      }

      const preview = document.createElement('p');
      preview.className = 'ag-support-thread-preview';
      preview.textContent = t.last_message || '';

      const meta = document.createElement('small');
      meta.className = 'ag-support-thread-time';
      meta.textContent = formatDate(t.last_at);

      btn.append(top, preview, meta);
      btn.addEventListener('click', () => {
        selectedUserId = uid;
        load(true);
      });
      messagesEl.append(btn);
    });
  };

  const renderSupport = payload => {
    cachedSupportPayload = payload;
    const unread = Number(payload.unread) || 0;
    badgeEl.textContent = unread > 99 ? '99+' : String(unread);
    badgeEl.hidden = unread === 0;
    checkNewMessageAlert(payload);

    if (!isAdmin && activeTab !== 'support') {
      return;
    }

    if (aiChipsEl) aiChipsEl.hidden = true;

    if (isAdmin) {
      cachedThreads = Array.isArray(payload.threads) ? payload.threads : [];
      if (selectedUserId > 0) {
        const active = cachedThreads.find(t => Number(t.user_id) === selectedUserId);
        backBtn.hidden = false;
        form.hidden = false;
        titleEl.textContent = active ? active.username : ('#' + selectedUserId);
        subtitleEl.textContent = active && active.email ? active.email : (isEn() ? 'Farmer conversation' : 'Conversation agriculteur');
        renderMessagesList(payload.messages || []);
      } else {
        renderAdminThreads(cachedThreads);
      }
      return;
    }

    backBtn.hidden = true;
    form.hidden = false;
    if (subjectInput) subjectInput.hidden = false;
    if (msgInput) {
      msgInput.placeholder = isEn()
        ? 'Write your question to the admins…'
        : 'Écrivez votre question aux administrateurs…';
    }
    titleEl.textContent = isEn() ? 'Admin Support' : 'Support Administrateur';
    subtitleEl.textContent = isEn() ? 'Direct chat with AgriGreen admins' : 'Discussion directe avec les administrateurs';
    renderMessagesList(payload.messages || []);
  };

  const load = async (markRead = false) => {
    try {
      const params = new URLSearchParams();
      if (isAdmin && selectedUserId > 0) params.set('user_id', String(selectedUserId));
      if (markRead) params.set('mark_read', '1');
      const qs = params.toString();
      const target = qs ? (url + '&' + qs) : url;

      const res = await fetch(target, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      });
      if (!res.ok) throw new Error('load failed');
      renderSupport(await res.json());
    } catch (_) {
      if (isOpen && activeTab === 'support') {
        messagesEl.replaceChildren();
        const err = document.createElement('p');
        err.className = 'ag-support-empty';
        err.textContent = isEn()
          ? 'Support is temporarily unavailable.'
          : 'Le support est temporairement indisponible.';
        messagesEl.append(err);
      }
    }
  };

  const switchTab = tab => {
    if (isAdmin) return;
    activeTab = tab === 'support' ? 'support' : 'ai';
    tabBtns.forEach(b => {
      const on = b.dataset.tab === activeTab;
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-selected', String(on));
    });
    setStatus('', false);
    stopSpeaking();
    stopListening(false);
    if (clearAiBtn) clearAiBtn.hidden = activeTab !== 'ai';
    if (activeTab === 'ai') {
      renderAiChat(false);
    } else {
      if (cachedSupportPayload) renderSupport(cachedSupportPayload);
      load(true);
    }
  };

  tabBtns.forEach(b => b.addEventListener('click', () => switchTab(b.dataset.tab)));

  const openPanel = (targetUid = 0, forceTab = null) => {
    isOpen = true;
    hidePopup();
    if (isAdmin && targetUid > 0) selectedUserId = targetUid;
    panel.hidden = false;
    toggleBtn.setAttribute('aria-expanded', 'true');
    setStatus('', false);
    if (!isAdmin) {
      const tabToOpen = forceTab || activeTab || 'ai';
      switchTab(tabToOpen);
    } else {
      load(true);
    }
  };

  const closePanel = () => {
    isOpen = false;
    panel.hidden = true;
    toggleBtn.setAttribute('aria-expanded', 'false');
    stopSpeaking();
    stopListening(false);
  };

  // Opening from notification bell defaults to Admin Support tab for farmers
  window.openAgriSupportWidget = (uid = 0) => openPanel(uid, isAdmin ? 'support' : 'support');
  window.openAgriAiAssistant = () => openPanel(0, 'ai');

  toggleBtn.addEventListener('click', () => {
    if (isOpen) closePanel();
    else openPanel(0, isAdmin ? 'support' : activeTab);
  });

  closeBtn.addEventListener('click', closePanel);

  if (backBtn) {
    backBtn.addEventListener('click', () => {
      selectedUserId = 0;
      setStatus('', false);
      load(false);
    });
  }

  popupOpenEl.addEventListener('click', () => openPanel(popupTargetUserId, 'support'));
  popupCloseBtn.addEventListener('click', e => { e.stopPropagation(); hidePopup(); });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && isOpen) closePanel();
  });

  // Enter sends message; Shift + Enter inserts a new line
  msgInput.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
      e.preventDefault();
      if ((msgInput.value || '').trim() && !sendBtn.disabled) {
        if (typeof form.requestSubmit === 'function') form.requestSubmit();
        else form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
      }
    }
  });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (micWanted || isListening) stopListening(false);
    const msg = (msgInput.value || '').trim();
    if (!msg) return;

    if (!isAdmin && activeTab === 'ai') {
      msgInput.value = '';
      await sendAiQuestion(msg);
      return;
    }

    if (isAdmin && selectedUserId < 1) return;

    sendBtn.disabled = true;
    setStatus(isEn() ? 'Sending…' : 'Envoi en cours…', false);
    try {
      const body = new URLSearchParams();
      if (isAdmin) {
        body.set('action', 'reply');
        body.set('user_id', String(selectedUserId));
        body.set('message', msg);
      } else {
        body.set('action', 'send');
        body.set('subject', subjectInput ? (subjectInput.value || '').trim() : '');
        body.set('message', msg);
      }

      const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
          'X-CSRF-Token': csrf,
          Accept: 'application/json'
        },
        body
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'send failed');
      if (subjectInput) subjectInput.value = '';
      msgInput.value = '';
      renderSupport(data);
      setStatus(
        isAdmin
          ? (isEn() ? 'Reply sent to farmer!' : 'Réponse envoyée à l’agriculteur !')
          : (isEn() ? 'Question sent to admins!' : 'Question envoyée aux administrateurs !'),
        false
      );
      setTimeout(() => setStatus('', false), 3000);
    } catch (err) {
      setStatus(err.message || (isEn() ? 'Unable to send message.' : 'Impossible d’envoyer le message.'), true);
    } finally {
      sendBtn.disabled = false;
    }
  });

  load(false);
  setInterval(() => {
    if (!document.hidden) load(isOpen && activeTab === 'support');
  }, 12000);
})();
