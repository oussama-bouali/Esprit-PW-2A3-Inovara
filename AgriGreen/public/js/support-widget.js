(function () {
  'use strict';
  const root = document.querySelector('[data-support-root]');
  if (!root) return;

  const toggleBtn = root.querySelector('[data-support-toggle]');
  const closeBtn = root.querySelector('[data-support-close]');
  const panel = root.querySelector('[data-support-panel]');
  const messagesEl = root.querySelector('[data-support-messages]');
  const badgeEl = root.querySelector('[data-support-badge]');
  const form = root.querySelector('[data-support-form]');
  const sendBtn = root.querySelector('[data-support-send]');
  const statusEl = root.querySelector('[data-support-status]');
  const url = root.dataset.url;
  const csrf = root.dataset.csrf || '';
  const isEn = () => document.documentElement.lang === 'en';

  let isOpen = false;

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

  const render = payload => {
    const unread = Number(payload.unread) || 0;
    badgeEl.textContent = unread > 99 ? '99+' : String(unread);
    badgeEl.hidden = unread === 0 || isOpen;

    messagesEl.replaceChildren();
    const list = Array.isArray(payload.messages) ? payload.messages : [];
    if (list.length === 0) {
      const empty = document.createElement('p');
      empty.className = 'ag-support-empty';
      empty.textContent = isEn()
        ? 'Have a question for the AgriGreen admins? Send a message below and we will reply right here.'
        : 'Vous avez une question pour les administrateurs AgriGreen ? Envoyez un message ci-dessous et nous vous répondrons ici.';
      messagesEl.append(empty);
      return;
    }

    list.forEach(item => {
      const isAdmin = item.sender_role === 'admin';
      const bubble = document.createElement('div');
      bubble.className = 'ag-support-bubble ' + (isAdmin ? 'is-admin' : 'is-user');

      const meta = document.createElement('div');
      meta.className = 'ag-support-bubble-meta';
      const who = document.createElement('span');
      who.textContent = isAdmin
        ? ((item.sender_name || 'Admin') + ' · Admin')
        : (isEn() ? 'You' : 'Vous');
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

  const load = async (markRead = false) => {
    try {
      const target = markRead ? (url + '&mark_read=1') : url;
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

  const openPanel = () => {
    isOpen = true;
    panel.hidden = false;
    toggleBtn.setAttribute('aria-expanded', 'true');
    badgeEl.hidden = true;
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
    else openPanel();
  });

  closeBtn.addEventListener('click', closePanel);

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && isOpen) closePanel();
  });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const subjectInput = form.querySelector('input[name="subject"]');
    const msgInput = form.querySelector('textarea[name="message"]');
    const msg = (msgInput.value || '').trim();
    if (!msg) return;

    sendBtn.disabled = true;
    setStatus(isEn() ? 'Sending…' : 'Envoi en cours…', false);
    try {
      const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
          'X-CSRF-Token': csrf,
          Accept: 'application/json'
        },
        body: new URLSearchParams({
          action: 'send',
          subject: (subjectInput.value || '').trim(),
          message: msg
        })
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'send failed');
      subjectInput.value = '';
      msgInput.value = '';
      render(data);
      setStatus(isEn() ? 'Question sent to admins!' : 'Question envoyée aux administrateurs !', false);
      setTimeout(() => setStatus('', false), 3200);
    } catch (err) {
      setStatus(err.message || (isEn() ? 'Unable to send message.' : 'Impossible d’envoyer le message.'), true);
    } finally {
      sendBtn.disabled = false;
    }
  });

  // Initial silent check for unread admin replies + periodic refresh
  load(false);
  setInterval(() => {
    if (!document.hidden) load(isOpen);
  }, 20000);
})();
