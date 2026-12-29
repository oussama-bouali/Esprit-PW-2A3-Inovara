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
  const form = root.querySelector('[data-support-form]');
  const sendBtn = root.querySelector('[data-support-send]');
  const statusEl = root.querySelector('[data-support-status]');
  const popupEl = root.querySelector('[data-support-popup]');
  const popupOpenEl = root.querySelector('[data-support-popup-open]');
  const popupTitleEl = root.querySelector('[data-support-popup-title]');
  const popupTextEl = root.querySelector('[data-support-popup-text]');
  const popupCloseBtn = root.querySelector('[data-support-popup-close]');
  const url = root.dataset.url;
  const csrf = root.dataset.csrf || '';
  const isEn = () => document.documentElement.lang === 'en';
  const seenKey = 'ag_support_seen_' + role;

  let isOpen = false;
  let selectedUserId = 0;
  let cachedThreads = [];
  let popupTargetUserId = 0;
  let popupTimer = null;
  let initialized = false;

  const defaultTitle = () => isAdmin
    ? (isEn() ? 'Farmer Support' : 'Support Agriculteurs')
    : (isEn() ? 'AgriGreen Support' : 'Support AgriGreen');
  const defaultSubtitle = () => isAdmin
    ? (isEn() ? 'Reply to farmer questions' : 'Répondez aux questions des agriculteurs')
    : (isEn() ? 'Ask our admin team a question' : 'Posez vos questions aux administrateurs');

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
      day: '2-digit',
      month: 'short',
      hour: '2-digit',
      minute: '2-digit'
    }).format(d);
  };

  const hidePopup = () => {
    popupEl.hidden = true;
    if (popupTimer) {
      clearTimeout(popupTimer);
      popupTimer = null;
    }
  };

  const showPopup = (title, text, targetUid = 0) => {
    if (isOpen) return;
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

  const checkNewMessageAlert = payload => {
    const unread = Number(payload.unread) || 0;
    const prevSeen = getSeenCount();
    toggleBtn.classList.toggle('has-unread', unread > 0);

    if (unread > 0 && (!initialized ? unread > prevSeen : unread > prevSeen)) {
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
            isEn() ? 'New reply from Support' : 'Nouvelle réponse du Support',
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
      if (isMine) {
        who.textContent = isEn() ? 'You' : 'Vous';
      } else if (msgFromAdmin) {
        who.textContent = (item.sender_name || 'Admin') + ' · Admin';
      } else {
        who.textContent = item.sender_name || (isEn() ? 'Farmer' : 'Agriculteur');
      }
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
    titleEl.textContent = defaultTitle();
    subtitleEl.textContent = defaultSubtitle();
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

  const render = payload => {
    const unread = Number(payload.unread) || 0;
    badgeEl.textContent = unread > 99 ? '99+' : String(unread);
    badgeEl.hidden = unread === 0;
    checkNewMessageAlert(payload);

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
    titleEl.textContent = defaultTitle();
    subtitleEl.textContent = defaultSubtitle();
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
      const data = await res.json();
      render(data);
    } catch (_) {
      if (isOpen) {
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

  const openPanel = (targetUid = 0) => {
    isOpen = true;
    hidePopup();
    if (isAdmin && targetUid > 0) {
      selectedUserId = targetUid;
    }
    panel.hidden = false;
    toggleBtn.setAttribute('aria-expanded', 'true');
    setStatus('', false);
    load(true);
  };

  const closePanel = () => {
    isOpen = false;
    panel.hidden = true;
    toggleBtn.setAttribute('aria-expanded', 'false');
  };

  window.openAgriSupportWidget = openPanel;

  toggleBtn.addEventListener('click', () => {
    if (isOpen) closePanel();
    else openPanel(0);
  });

  closeBtn.addEventListener('click', closePanel);

  if (backBtn) {
    backBtn.addEventListener('click', () => {
      selectedUserId = 0;
      setStatus('', false);
      load(false);
    });
  }

  popupOpenEl.addEventListener('click', () => openPanel(popupTargetUserId));
  popupCloseBtn.addEventListener('click', e => {
    e.stopPropagation();
    hidePopup();
  });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && isOpen) closePanel();
  });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const subjectInput = form.querySelector('input[name="subject"]');
    const msgInput = form.querySelector('textarea[name="message"]');
    const msg = (msgInput.value || '').trim();
    if (!msg) return;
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
      render(data);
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
    if (!document.hidden) load(isOpen);
  }, 12000);
})();
