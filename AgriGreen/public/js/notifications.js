(function () {
  'use strict';
  const root = document.querySelector('[data-notification-root]');
  if (!root) return;
  const trigger = root.querySelector('.notification-trigger');
  const panel = root.querySelector('[data-notification-panel]');
  const list = root.querySelector('[data-notification-list]');
  const count = root.querySelector('[data-notification-count]');
  const btqBadges = document.querySelectorAll('[data-btq-nav-badge]');
  const url = root.dataset.url;
  const csrf = root.dataset.csrf;
  const isEn = () => document.documentElement.lang === 'en';
  const seenKey = 'ag_seen_unread_notifs_v1';

  const labels = {
    warning: 'Avertissement',
    critical: 'Critique',
    exceeded: 'Budget dépassé',
    boutique_pending: 'Commande reçue',
    boutique_accepted: 'Commande acceptée',
    elevage_vet: 'Rappel vétérinaire',
    forum_reply: 'Réponse Forum',
    support_reply: 'Réponse Support',
    support_question: 'Question Support'
  };

  let initialized = false;
  let lastToastEl = null;
  let toastTimer = null;

  const getSeenIds = () => {
    try {
      const raw = sessionStorage.getItem(seenKey);
      const parsed = raw ? JSON.parse(raw) : [];
      return new Set(Array.isArray(parsed) ? parsed : []);
    } catch (_) {
      return new Set();
    }
  };

  const saveSeenIds = set => {
    try {
      sessionStorage.setItem(seenKey, JSON.stringify(Array.from(set).slice(-60)));
    } catch (_) {}
  };

  const playBellChime = () => {
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      const ctx = new AudioCtx();
      if (ctx.state === 'suspended') {
        ctx.close().catch(() => {});
        return;
      }
      const now = ctx.currentTime;
      const playTone = (freq, start, dur) => {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, start);
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(0.09, start + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + dur);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(start);
        osc.stop(start + dur);
      };
      playTone(880, now, 0.18);
      playTone(1174.66, now + 0.12, 0.24);
      setTimeout(() => ctx.close().catch(() => {}), 500);
    } catch (_) {}
  };

  const showLiveToast = item => {
    if (!item) return;
    if (lastToastEl) {
      lastToastEl.remove();
      lastToastEl = null;
    }
    if (toastTimer) {
      clearTimeout(toastTimer);
      toastTimer = null;
    }

    const toast = document.createElement('div');
    toast.className = 'notification-live-toast';
    toast.setAttribute('role', 'status');

    const ico = document.createElement('span');
    ico.className = 'notification-live-toast-ico';
    ico.setAttribute('aria-hidden', 'true');
    ico.textContent = '🔔';

    const body = document.createElement('div');
    body.className = 'notification-live-toast-body';
    const title = document.createElement('strong');
    title.textContent = item.title || (isEn() ? 'New notification' : 'Nouvelle notification');
    const msg = document.createElement('p');
    msg.textContent = item.message || '';
    body.append(title, msg);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'notification-live-toast-close';
    closeBtn.setAttribute('aria-label', isEn() ? 'Dismiss' : 'Fermer');
    closeBtn.innerHTML = '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
    closeBtn.addEventListener('click', e => {
      e.stopPropagation();
      toast.remove();
      lastToastEl = null;
    });

    toast.addEventListener('click', () => {
      toast.remove();
      lastToastEl = null;
      const supMatch = typeof item.url === 'string' ? item.url.match(/^#support-open(?:-(\d+))?$/) : null;
      if (supMatch && typeof window.openAgriSupportWidget === 'function') {
        window.openAgriSupportWidget(supMatch[1] ? Number(supMatch[1]) : 0);
      } else if (item.url) {
        window.location.href = item.url;
      } else {
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
      }
    });

    toast.append(ico, body, closeBtn);
    document.body.append(toast);
    lastToastEl = toast;

    toastTimer = setTimeout(() => {
      if (lastToastEl === toast) {
        toast.remove();
        lastToastEl = null;
      }
    }, 6500);
  };

  const notifyNewArrivals = items => {
    const unreadItems = (items || []).filter(it => Number(it.is_read) === 0 || it.type === 'boutique_pending');
    const seen = getSeenIds();
    const fresh = unreadItems.filter(it => !seen.has(String(it.id)));

    if (fresh.length > 0) {
      fresh.forEach(it => seen.add(String(it.id)));
      saveSeenIds(seen);
      root.classList.remove('is-new-arrival');
      void root.offsetWidth;
      root.classList.add('is-new-arrival');
      setTimeout(() => root.classList.remove('is-new-arrival'), 1500);
      if (initialized) {
        playBellChime();
      }
      showLiveToast(fresh[0]);
    } else if (!initialized) {
      unreadItems.forEach(it => seen.add(String(it.id)));
      saveSeenIds(seen);
    }
    initialized = true;
  };

  const render = payload => {
    const unread = Number(payload.unread) || 0;
    const btqUnread = Number(payload.boutique_unread) || 0;
    const shouldRing = Boolean(payload.ring) || unread > 0;

    count.textContent = unread > 99 ? '99+' : String(unread);
    count.hidden = unread === 0;
    root.classList.toggle('is-ringing', shouldRing);

    btqBadges.forEach(badge => {
      badge.textContent = btqUnread > 99 ? '99+' : String(btqUnread);
      badge.hidden = btqUnread === 0;
    });

    notifyNewArrivals(payload.items);

    list.replaceChildren();
    if (!payload.items || payload.items.length === 0) {
      const empty = document.createElement('p');
      empty.className = 'notification-empty';
      empty.textContent = isEn()
        ? 'You have no notifications at the moment.'
        : 'Vous n’avez aucune notification pour le moment.';
      list.append(empty);
      return;
    }

    payload.items.forEach(item => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'notification-item notification-item--' + item.type + (Number(item.is_read) ? '' : ' is-unread');
      button.dataset.id = String(item.id);
      button.setAttribute('aria-label', (labels[item.type] || 'Notification') + ' : ' + item.title + (Number(item.is_read) ? '' : ' (non lue)'));

      if (['boutique_pending', 'boutique_accepted', 'elevage_vet', 'forum_reply', 'support_reply', 'support_question'].includes(item.type)) {
        const head = document.createElement('span');
        head.className = 'notification-item-head';
        const tag = document.createElement('span');
        let tagCls = 'notification-tag--accepted';
        let tagText = isEn() ? 'Accepted ✓ · Market' : 'Acceptée ✓ · Boutique';

        if (item.type === 'boutique_pending') {
          tagCls = 'notification-tag--pending';
          tagText = isEn() ? 'Action required · Market' : 'Action requise · Boutique';
        } else if (item.type === 'elevage_vet') {
          tagCls = 'notification-tag--vet';
          tagText = isEn() ? 'Vet care · Livestock' : 'Santé animale · Élevage';
        } else if (item.type === 'forum_reply') {
          tagCls = 'notification-tag--forum';
          tagText = isEn() ? 'New reply · Forum' : 'Réponse · Forum';
        } else if (item.type === 'support_reply') {
          tagCls = 'notification-tag--support';
          tagText = isEn() ? 'Support · Admin reply' : 'Support · Réponse admin';
        } else if (item.type === 'support_question') {
          tagCls = 'notification-tag--support';
          tagText = isEn() ? 'Support · Farmer question' : 'Support · Question agriculteur';
        }

        tag.className = 'notification-tag ' + tagCls;
        tag.textContent = tagText;
        head.append(tag);
        button.append(head);
      }

      const title = document.createElement('span');
      title.className = 'notification-title';
      title.textContent = item.title;
      const message = document.createElement('span');
      message.className = 'notification-message';
      message.textContent = item.message;
      const date = document.createElement('time');
      date.className = 'notification-date';
      date.dateTime = item.created_at;
      const parsed = new Date(String(item.created_at || '').replace(' ', 'T'));
      date.textContent = Number.isNaN(parsed.getTime())
        ? String(item.created_at || '')
        : new Intl.DateTimeFormat(isEn() ? 'en-GB' : 'fr-FR', { dateStyle: 'medium', timeStyle: 'short' }).format(parsed);

      button.append(title, message, date);
      button.addEventListener('click', async () => {
        const targetUrl = typeof item.url === 'string' && item.url ? item.url : '';
        if (!Number(item.is_read) && item.type !== 'boutique_pending') {
          try { await update({ action: 'mark_read', id: item.id }); } catch (_) {}
        }
        const supMatch = targetUrl.match(/^#support-open(?:-(\d+))?$/);
        if (supMatch) {
          panel.hidden = true;
          trigger.setAttribute('aria-expanded', 'false');
          if (typeof window.openAgriSupportWidget === 'function') {
            window.openAgriSupportWidget(supMatch[1] ? Number(supMatch[1]) : 0);
          }
        } else if (targetUrl) {
          panel.hidden = true;
          trigger.setAttribute('aria-expanded', 'false');
          window.location.href = targetUrl;
        }
      });
      list.append(button);
    });
  };

  const load = async () => {
    try {
      const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('load failed');
      render(await response.json());
    } catch (_) {
      list.replaceChildren();
      const error = document.createElement('p');
      error.className = 'notification-empty';
      error.textContent = isEn()
        ? 'Notifications temporarily unavailable.'
        : 'Notifications temporairement indisponibles.';
      list.append(error);
    }
  };

  const update = async fields => {
    const response = await fetch(url, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'X-CSRF-Token': csrf, Accept: 'application/json' },
      body: new URLSearchParams(fields)
    });
    if (!response.ok) throw new Error('update failed');
    render(await response.json());
  };

  trigger.addEventListener('click', () => {
    const open = panel.hidden;
    panel.hidden = !open;
    trigger.setAttribute('aria-expanded', String(open));
    if (open) load();
  });
  root.querySelector('[data-mark-all]').addEventListener('click', async () => {
    try { await update({ action: 'mark_all' }); } catch (_) { load(); }
  });
  document.addEventListener('click', event => {
    if (!root.contains(event.target)) {
      panel.hidden = true;
      trigger.setAttribute('aria-expanded', 'false');
    }
  });
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) load();
  });

  load();
  setInterval(() => {
    if (!document.hidden) load();
  }, 15000);
})();
