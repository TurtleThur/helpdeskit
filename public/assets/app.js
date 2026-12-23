(function () {
  'use strict';

  const config = window.HelpdeskConfig || {};
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const pollMs = Math.max(3, Number(config.pollInterval || 5)) * 1000;

  window.showToast = function (title, message, variant) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const el = document.createElement('div');
    el.className = 'toast app-toast';
    el.setAttribute('role', 'alert');
    el.innerHTML = `
      <div class="toast-header">
        <span class="me-auto"><i class="bi bi-${variant === 'danger' ? 'exclamation-triangle' : 'check-circle'} text-${variant || 'success'} me-1"></i>${escapeHtml(title || 'Notifikasi')}</span>
        <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
      </div>
      <div class="toast-body">${escapeHtml(message || '')}</div>`;
    container.appendChild(el);
    const toast = new bootstrap.Toast(el, { delay: 5000 });
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  };

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
  }

  function formatBytes(bytes) {
    if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1)} MB`;
    if (bytes >= 1024) return `${Math.round(bytes / 1024)} KB`;
    return `${bytes} B`;
  }

  // File upload preview with remove and preview actions.
  document.querySelectorAll('input[type="file"][data-file-preview]').forEach((input) => {
    const target = document.querySelector(input.dataset.filePreview);
    if (!target) return;

    const maxFiles = Number(input.dataset.maxFiles || 3);
    const maxSize = Number(input.dataset.maxSize || 5242880);
    let selected = [];
    let objectUrls = [];

    const revokeUrls = () => {
      objectUrls.forEach((url) => URL.revokeObjectURL(url));
      objectUrls = [];
    };

    const syncInput = () => {
      const transfer = new DataTransfer();
      selected.forEach((file) => transfer.items.add(file));
      input.files = transfer.files;
    };

    const render = () => {
      revokeUrls();
      target.innerHTML = '';

      selected.forEach((file, index) => {
        const item = document.createElement('div');
        item.className = 'file-preview-item';

        const isImage = file.type.startsWith('image/');
        let thumb;

        if (isImage) {
          const url = URL.createObjectURL(file);
          objectUrls.push(url);
          thumb = document.createElement('img');
          thumb.className = 'file-preview-thumb';
          thumb.src = url;
          thumb.alt = `Pratinjau ${file.name}`;
        } else {
          thumb = document.createElement('div');
          thumb.className = 'file-preview-icon';
          thumb.innerHTML = '<i class="bi bi-file-earmark-text"></i>';
        }

        const meta = document.createElement('div');
        meta.className = 'file-preview-meta';
        const name = document.createElement('div');
        name.className = 'file-preview-name';
        name.textContent = file.name;
        const size = document.createElement('div');
        size.className = 'file-preview-size';
        size.textContent = `${formatBytes(file.size)}${isImage ? ' · gambar' : ''}`;
        meta.append(name, size);

        const actions = document.createElement('div');
        actions.className = 'file-preview-actions';

        const preview = document.createElement('a');
        preview.className = 'btn btn-sm btn-light';
        preview.target = '_blank';
        preview.rel = 'noopener';
        preview.innerHTML = '<i class="bi bi-eye"></i>';
        preview.setAttribute('aria-label', `Pratinjau ${file.name}`);
        preview.title = 'Pratinjau';

        if (isImage) {
          preview.href = objectUrls[objectUrls.length - 1];
        } else if (file.type === 'application/pdf') {
          const url = URL.createObjectURL(file);
          objectUrls.push(url);
          preview.href = url;
        } else {
          preview.classList.add('disabled');
          preview.setAttribute('aria-disabled', 'true');
          preview.removeAttribute('href');
        }

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-sm btn-outline-danger';
        remove.innerHTML = '<i class="bi bi-trash"></i>';
        remove.setAttribute('aria-label', `Hapus ${file.name}`);
        remove.title = 'Hapus';
        remove.addEventListener('click', () => {
          selected.splice(index, 1);
          syncInput();
          render();
        });

        actions.append(preview, remove);
        item.append(thumb, meta, actions);
        target.appendChild(item);
      });
    };

    input.addEventListener('change', () => {
      const incoming = Array.from(input.files || []);
      const accepted = [];

      incoming.forEach((file) => {
        if (file.size > maxSize) {
          window.showToast?.('Berkas terlalu besar', `${file.name} melebihi ${formatBytes(maxSize)}.`, 'danger');
          return;
        }
        if (accepted.length >= maxFiles) {
          window.showToast?.('Terlalu banyak berkas', `Maksimal ${maxFiles} berkas.`, 'danger');
          return;
        }
        accepted.push(file);
      });

      selected = accepted;
      syncInput();
      render();
    });

    input.addEventListener('file-preview:clear', () => {
      selected = [];
      syncInput();
      render();
    });

    render();
  });

  // Sidebar mobile
  const sidebar = document.getElementById('sidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    sidebar?.classList.toggle('open');
    backdrop?.classList.toggle('show');
  });
  backdrop?.addEventListener('click', () => {
    sidebar?.classList.remove('open');
    backdrop.classList.remove('show');
  });

  // Tooltips
  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

  // Confirm modal
  const confirmEl = document.getElementById('confirmModal');
  const confirmModal = confirmEl ? new bootstrap.Modal(confirmEl) : null;
  let pendingAction = null;
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', function (event) {
      if (form.dataset.confirmed === '1') return;
      event.preventDefault();
      pendingAction = () => {
        form.dataset.confirmed = '1';
        form.submit();
      };
      document.getElementById('confirmTitle').textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
      document.getElementById('confirmMessage').textContent = form.dataset.confirm || 'Apakah Anda yakin?';
      confirmModal?.show();
    });
  });
  document.getElementById('confirmOk')?.addEventListener('click', () => {
    confirmModal?.hide();
    if (pendingAction) pendingAction();
    pendingAction = null;
  });

  // Demo credential fill
  document.querySelectorAll('[data-demo-email]').forEach((el) => {
    el.addEventListener('click', () => {
      const email = document.getElementById('email');
      const password = document.getElementById('password');
      if (email) email.value = el.dataset.demoEmail;
      if (password) password.value = el.dataset.demoPassword || 'password123';
    });
  });

  // Notifications
  const feedUrl = config.notificationFeedUrl;
  const bellBadge = document.getElementById('notificationBadge');
  const notifList = document.getElementById('notificationList');
  const notifEmpty = document.getElementById('notificationEmpty');

  function renderNotifications(data) {
    if (bellBadge) {
      bellBadge.textContent = data.unread > 99 ? '99+' : data.unread;
      bellBadge.classList.toggle('d-none', !data.unread);
    }
    if (!notifList) return;
    if (!data.items.length) {
      notifList.innerHTML = '';
      notifEmpty?.classList.remove('d-none');
      return;
    }
    notifEmpty?.classList.add('d-none');
    notifList.innerHTML = data.items.map((item) => `
      <a class="notif-item ${item.is_read ? '' : 'unread'}" href="${item.url || '#'}" data-notification-id="${item.id}">
        <span class="notif-icon"><i class="bi ${item.icon}"></i></span>
        <span class="flex-grow-1">
          <strong>${escapeHtml(item.title)}</strong>
          <p>${escapeHtml(item.message)}</p>
          <small class="text-muted">${escapeHtml(item.time || '')}</small>
        </span>
      </a>`).join('');

    notifList.querySelectorAll('[data-notification-id]').forEach((link) => {
      link.addEventListener('click', (event) => {
        const id = link.dataset.notificationId;
        if (!config.notificationReadUrl) return;
        event.preventDefault();
        fetch(config.notificationReadUrl.replace('__ID__', id), {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        }).finally(() => { window.location.href = link.getAttribute('href'); });
      });
    });
  }

  let notificationInitialized = false;
  let latestNotificationId = 0;
  let realtimeActive = false;
  let pageState = null;
  let reloadPending = false;

  // Jangan memuat ulang saat pengguna sedang mengisi sesuatu.
  function userIsBusy() {
    if (document.querySelector('.modal.show, .dropdown-menu.show')) return true;
    const active = document.activeElement;
    if (active && /^(INPUT|TEXTAREA|SELECT)$/.test(active.tagName)) return true;
    return Array.from(document.querySelectorAll('.content textarea, .content input[type="text"], .content input[type="file"]'))
      .some((el) => (el.type === 'file' ? el.files.length > 0 : el.value !== el.defaultValue));
  }

  function reloadWhenIdle() {
    if (!reloadPending || document.hidden || userIsBusy()) return;
    reloadPending = false;
    window.location.reload();
  }
  setInterval(reloadWhenIdle, 2000);

  function refreshNotifications() {
    if (!feedUrl || document.hidden) return;

    fetch(feedUrl, { headers: { Accept: 'application/json' } })
      .then((r) => (r.ok ? r.json() : null))
      .then((data) => {
        if (!data) return;

        renderNotifications(data);

        if (config.autoRefresh && data.state) {
          // Halaman daftar notifikasi juga harus memperlihatkan notifikasi chat.
          const state = data.state + (config.refreshOnAnyNotification ? `:${data.latest_id}` : '');
          if (pageState !== null && state !== pageState) reloadPending = true;
          pageState = state;
        }

        const newestId = Number(data.latest_id || 0);
        if (!notificationInitialized) {
          notificationInitialized = true;
          latestNotificationId = newestId;
          return;
        }

        if (newestId <= latestNotificationId) return;

        latestNotificationId = newestId;
        const newest = data.items.find((item) => Number(item.id) === newestId) || data.items[0];

        if (newest && !newest.is_read) {
          window.showToast?.(newest.title, newest.message, 'success');
        }
      })
      .catch(() => {});
  }

  refreshNotifications();
  setInterval(refreshNotifications, Math.max(4000, pollMs));
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) refreshNotifications();
  });

  // Echo / Reverb
  if (config.reverbKey && window.Echo && window.Pusher) {
    try {
      window.Echo = new Echo({
        broadcaster: 'pusher',
        key: config.reverbKey,
        wsHost: config.reverbHost,
        wsPort: Number(config.reverbPort || 8080),
        wssPort: Number(config.reverbPort || 8080),
        forceTLS: config.reverbScheme === 'https',
        enabledTransports: ['ws', 'wss'],
        disableStats: true,
        authEndpoint: '/broadcasting/auth',
        auth: { headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' } },
      });

      if (config.userId) {
        window.Echo.private(`user.${config.userId}`)
          .listen('.notification.created', (payload) => {
            window.showToast(payload.title, payload.message, 'success');
            refreshNotifications();
          });
      }

      const pusherConnection = window.Echo?.connector?.pusher?.connection;
      if (pusherConnection) {
        if (pusherConnection.state === 'connected') realtimeActive = true;
        pusherConnection.bind('connected', () => { realtimeActive = true; });
        ['disconnected', 'unavailable', 'failed'].forEach((state) => {
          pusherConnection.bind(state, () => { realtimeActive = false; });
        });
      }

      window.helpdeskEchoReady = true;
    } catch (error) {
      console.debug('WebSocket tidak tersedia, memakai polling.', error);
      window.helpdeskEchoReady = false;
    }
  }

  // Ticket chat
  const panel = document.getElementById('chatPanel');
  if (panel) {
    const ticketId = panel.dataset.ticketId;
    const currentUserId = Number(panel.dataset.currentUserId);
    const messagesUrl = panel.dataset.messagesUrl;
    const storeUrl = panel.dataset.storeUrl;
    const readUrl = panel.dataset.readUrl;
    const socketUrl = panel.dataset.socketUrl || '';
    const scroll = document.getElementById('chatScroll');
    const form = document.getElementById('chatForm');
    const input = document.getElementById('chatInput');
    const fileInput = document.getElementById('chatFiles');
    const errorBox = document.getElementById('chatError');
    const canChat = panel.dataset.canChat === '1';
    let lastId = Number(panel.dataset.lastId || 0);
    let polling = null;

    const scrollBottom = () => { if (scroll) scroll.scrollTop = scroll.scrollHeight; };
    scrollBottom();

    const removeMessage = (id) => scroll?.querySelector(`[data-message-id="${id}"]`)?.remove();

    // Lewati pesan yang sudah tampil (polling dan kirim bisa tiba bersamaan).
    const appendMessages = (html) => {
      const template = document.createElement('template');
      template.innerHTML = html;
      template.content.querySelectorAll('.msg[data-message-id]').forEach((el) => {
        if (scroll?.querySelector(`[data-message-id="${el.dataset.messageId}"]`)) return;
        scroll?.querySelector('.empty-state')?.remove();
        scroll?.appendChild(el);
      });
    };

    scroll?.addEventListener('click', (event) => {
      const button = event.target.closest('.delete-message');
      if (!button || !window.confirm('Hapus pesan ini beserta lampirannya?')) return;
      button.disabled = true;
      fetch(button.dataset.url, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } })
        .then((r) => {
          if (!r.ok) throw new Error();
          button.closest('.msg')?.remove();
        })
        .catch(() => {
          button.disabled = false;
          window.showToast('Gagal', 'Pesan tidak dapat dihapus.', 'danger');
        });
    });

    const markRead = () => {
      if (!readUrl) return;
      fetch(readUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } }).catch(() => {});
    };

    const poll = (force = false) => {
      if (!force && document.hidden) return;
      fetch(`${messagesUrl}?after=${lastId}`, { headers: { Accept: 'application/json' } })
        .then((r) => (r.ok ? r.json() : null))
        .then((data) => {
          if (!data) return;
          (data.deleted_ids || []).forEach(removeMessage);
          if (data.count > 0) {
            appendMessages(data.html);
            lastId = Math.max(lastId, Number(data.last_id || 0));
            scrollBottom();
            markRead();
          }
        })
        .catch(() => {});
    };

    polling = setInterval(poll, Math.max(3000, pollMs));
    markRead();
    window.addEventListener('focus', () => { poll(true); markRead(); });

    if (window.helpdeskEchoReady && window.Echo) {
      window.Echo.private(`ticket.${ticketId}`).listen('.message.sent', (message) => {
        if (Number(message.sender_id) === currentUserId) return;
        poll(true);
      });
    }

    form?.addEventListener('submit', function (event) {
      event.preventDefault();
      if (!canChat) return;
      const body = input.value.trim();
      if (!body && !(fileInput.files && fileInput.files.length)) {
        errorBox.textContent = 'Tulis pesan atau lampirkan berkas.';
        errorBox.classList.remove('d-none');
        return;
      }
      const button = form.querySelector('button[type="submit"]');
      button.disabled = true;
      button.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
      const data = new FormData();
      if (body) data.append('body', body);
      Array.from(fileInput.files || []).forEach((file, index) => data.append(`files[${index}]`, file));

      fetch(storeUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        body: data,
      })
        .then(async (response) => {
          const payload = await response.json().catch(() => ({}));
          if (!response.ok) {
            const message = payload.message || Object.values(payload.errors || {}).flat().join(' ') || 'Pesan gagal dikirim.';
            throw new Error(message);
          }
          return payload;
        })
        .then((payload) => {
          // lastId tidak dinaikkan agar balasan lawan bicara dengan id lebih kecil tidak terlewat.
          appendMessages(payload.html);
          input.value = '';
          fileInput.value = '';
          fileInput.dispatchEvent(new Event('file-preview:clear'));
          errorBox.classList.add('d-none');
          scrollBottom();
          markRead();
        })
        .catch((error) => {
          errorBox.textContent = error.message;
          errorBox.classList.remove('d-none');
        })
        .finally(() => {
          button.disabled = false;
          button.innerHTML = '<i class="bi bi-send"></i>';
        });
    });
  }
})();
