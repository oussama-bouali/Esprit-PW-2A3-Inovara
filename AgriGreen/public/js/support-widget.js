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

  // --- Web Speech API: Voice Recognition (Microphone FR / EN) ---
  const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
  const stopListening = () => {
    isListening = false;
    if (micBtn) {
      micBtn.classList.remove('is-listening');
      micBtn.setAttribute('aria-pressed', 'false');
    }
    try { recognition?.stop(); } catch (_) {}
  };

  if (micBtn) {
    if (!SpeechRec) {
      micBtn.hidden = true;
    } else {
      micBtn.addEventListener('click', () => {
        if (isListening) {
          stopListening();
          setStatus('', false);
          return;
        }
        stopSpeaking();
        try {
          recognition = new SpeechRec();
          recognition.lang = isEn() ? 'en-US' : 'fr-FR';
          recognition.interimResults = true;
          recognition.maxAlternatives = 1;
          recognition.continuous = false;

          let finalTranscript = '';
          recognition.onstart = () => {
            isListening = true;
            micBtn.classList.add('is-listening');
            micBtn.setAttribute('aria-pressed', 'true');
            setStatus(isEn() ? '🎙️ Listening… speak now' : '🎙️ Écoute active… parlez maintenant', false);
          };
          recognition.onresult = ev => {
            let interim = '';
            finalTranscript = '';
            for (let i = 0; i < ev.results.length; i++) {
              const part = ev.results[i][0]?.transcript || '';
              if (ev.results[i].isFinal) finalTranscript += part;
              else interim += part;
            }
            if (msgInput) msgInput.value = (finalTranscript || interim).trim();
          };
          recognition.onerror = ev => {
            stopListening();
            const code = ev?.error || '';
            if (code === 'not-allowed') {
              setStatus(isEn() ? 'Microphone permission blocked by browser.' : 'Permission microphone refusée par le navigateur.', true);
            } else if (code !== 'aborted' && code !== 'no-speech') {
              setStatus(isEn() ? 'Voice recognition interrupted.' : 'Dictée vocale interrompue.', true);
            } else {
              setStatus('', false);
            }
          };
          recognition.onend = () => {
            const spoken = (finalTranscript || msgInput?.value || '').trim();
            stopListening();
            setStatus('', false);
            if (spoken && !isAdmin && activeTab === 'ai') {
              if (msgInput) msgInput.value = '';
              sendAiQuestion(spoken);
            }
          };
          recognition.start();
        } catch (_) {
          stopListening();
          setStatus(isEn() ? 'Unable to start microphone.' : 'Impossible de démarrer le microphone.', true);
        }
      });
    }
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

  const renderAiChat = (thinking = false) => {
    if (backBtn) backBtn.hidden = true;
    if (subjectInput) subjectInput.hidden = true;
    form.hidden = false;
    if (msgInput) {
      msgInput.placeholder = isEn()
        ? 'Ask the AI Agronomist about your farm…'
        : 'Posez une question à l’IA Agronome…';
    }
    titleEl.textContent = isEn() ? 'AgriGreen AI Agronomist' : 'IA Agronome AgriGreen';
    subtitleEl.textContent = isEn() ? 'Connected to your live farm data' : 'Connecté aux données de votre ferme';
    renderAiChips();

    messagesEl.replaceChildren();
    if (aiHistory.length === 0) {
      const welcome = document.createElement('div');
      welcome.className = 'ag-support-bubble is-admin is-ai';
      welcome.innerHTML = '<div class="ag-support-bubble-meta"><span>🤖 AgriGreen AI</span></div>';
      const p = document.createElement('div');
      p.textContent = isEn()
        ? 'Hello! I am your AgriGreen AI Agronomist. Ask me about your plots, irrigation, olive/crop care, livestock health, or expenses — or tap a quick suggestion below.'
        : 'Bonjour ! Je suis votre IA Agronome AgriGreen. Posez-moi vos questions sur vos parcelles, l’irrigation, l’olivier, votre élevage ou vos dépenses — ou choisissez une suggestion ci-dessous.';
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
        : (item.mode === 'gemini' ? '✨ Gemini AI' : '🤖 AgriGreen AI');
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
      const body = document.createElement('div');
      body.textContent = item.text || '';
      bubble.append(body);
      messagesEl.append(bubble);
    });

    if (thinking) {
      const dots = document.createElement('div');
      dots.className = 'ag-support-bubble is-admin is-ai ag-ai-typing';
      dots.textContent = isEn() ? 'Thinking…' : 'Analyse en cours…';
      messagesEl.append(dots);
    }

    messagesEl.scrollTop = messagesEl.scrollHeight;
  };

  const sendAiQuestion = async rawText => {
    const q = (rawText || '').trim();
    if (!q) return;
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
        body: new URLSearchParams({ message: q, lang: isEn() ? 'en' : 'fr' })
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'AI error');
      aiHistory.push({ role: 'ai', text: data.reply || '', mode: data.mode || 'local' });
      saveAiHistory(aiHistory);
      renderAiChat(false);
      if (ttsEnabled && data.reply) speakText(data.reply);
      if (Array.isArray(data.suggestions)) renderAiChips(data.suggestions);
    } catch (err) {
      aiHistory.push({
        role: 'ai',
        text: err.message || (isEn() ? 'AI Assistant temporarily unavailable.' : 'Assistant IA temporairement indisponible.'),
        mode: 'local'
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
    stopListening();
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
    stopListening();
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
