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
  const labels = {
    warning: 'Avertissement',
    critical: 'Critique',
    exceeded: 'Budget dépassé',
    boutique_pending: 'Commande reçue',
    boutique_accepted: 'Commande acceptée',
    elevage_vet: 'Rappel vétérinaire',
    forum_reply: 'Réponse Forum'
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

      if (item.type === 'boutique_pending' || item.type === 'boutique_accepted' || item.type === 'elevage_vet' || item.type === 'forum_reply') {
        const head = document.createElement('span');
        head.className = 'notification-item-head';
        const tag = document.createElement('span');
        tag.className = 'notification-tag ' + (
          item.type === 'boutique_pending'
            ? 'notification-tag--pending'
            : (item.type === 'elevage_vet'
                ? 'notification-tag--vet'
                : (item.type === 'forum_reply' ? 'notification-tag--forum' : 'notification-tag--accepted'))
        );
        tag.textContent = item.type === 'boutique_pending'
          ? (isEn() ? 'Action required · Market' : 'Action requise · Boutique')
          : (item.type === 'elevage_vet'
              ? (isEn() ? 'Vet care · Livestock' : 'Santé animale · Élevage')
              : (item.type === 'forum_reply'
                  ? (isEn() ? 'New reply · Forum' : 'Réponse · Forum')
                  : (isEn() ? 'Accepted ✓ · Market' : 'Acceptée ✓ · Boutique')));
        head.append(tag);
        button.append(head);
      }

      const title = document.createElement('span'); title.className = 'notification-title'; title.textContent = item.title;
      const message = document.createElement('span'); message.className = 'notification-message'; message.textContent = item.message;
      const date = document.createElement('time'); date.className = 'notification-date'; date.dateTime = item.created_at;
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
        if (targetUrl) {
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
      const error = document.createElement('p'); error.className = 'notification-empty';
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
    if (!root.contains(event.target)) { panel.hidden = true; trigger.setAttribute('aria-expanded', 'false'); }
  });
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) load();
  });
  load();
})();
