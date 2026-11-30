{{-- Top-Right Compact Notification Container --}}
<div id="p2eNotifStack" class="p2e-notif-stack" aria-live="polite" aria-atomic="true"></div>

{{-- Confirmation Pop-up Modal (replaces native confirm before delete/reset/cairkan) --}}
<div id="p2eConfirmBackdrop" class="p2e-popup-backdrop is-hidden" role="dialog" aria-modal="true" aria-labelledby="p2eConfirmTitle">
  <div id="p2eConfirmCard" class="p2e-popup-card is-danger">
    <div id="p2eConfirmIcon" class="p2e-popup-icon-wrap" aria-hidden="true"></div>
    <h3 id="p2eConfirmTitle" class="p2e-popup-title">Konfirmasi Tindakan</h3>
    <p id="p2eConfirmMessage" class="p2e-popup-message"></p>
    <div class="p2e-popup-actions">
      <button type="button" id="p2eConfirmCancelBtn" class="p2e-popup-btn p2e-popup-btn-secondary">
        Batal
      </button>
      <button type="button" id="p2eConfirmOkBtn" class="p2e-popup-btn p2e-popup-btn-primary is-danger">
        Ya, Lanjutkan
      </button>
    </div>
  </div>
</div>

@php
  $p2eFlashPopup = null;
  if (session('deleted')) {
      $p2eFlashPopup = [
          'type' => 'deleted',
          'title' => 'Data Dihapus',
          'message' => session('deleted'),
      ];
  } elseif (session('error')) {
      $p2eFlashPopup = [
          'type' => 'error',
          'title' => 'Gagal Diproses',
          'message' => session('error'),
      ];
  } elseif (isset($errors) && $errors->any()) {
      $p2eFlashPopup = [
          'type' => 'error',
          'title' => 'Periksa Kembali Data Anda',
          'messages' => $errors->all(),
      ];
  } elseif (session('success')) {
      $p2eFlashPopup = [
          'type' => 'success',
          'title' => 'Berhasil',
          'message' => session('success'),
      ];
  } elseif (session('forgot-pw')) {
      $p2eFlashPopup = [
          'type' => 'success',
          'title' => 'Password Berhasil Diganti',
          'message' => 'Silakan masuk kembali menggunakan password baru Anda.',
      ];
  }
@endphp

@once
<script>
(function () {
  const ICONS = {
    success: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
    deleted: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>',
    error: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
    confirmDanger: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    confirmSuccess: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>'
  };

  window.showAppPopup = function (opts) {
    const stack = document.getElementById('p2eNotifStack');
    if (!stack) return;

    const options = typeof opts === 'string' ? { type: 'success', message: opts } : (opts || {});
    const type = options.type || 'success';
    const isDanger = (type === 'deleted' || type === 'error' || type === 'danger');
    const duration = typeof options.duration === 'number' ? options.duration : 3000;

    const box = document.createElement('div');
    box.className = 'p2e-notif-box ' + (isDanger ? 'is-danger' : 'is-success');
    box.setAttribute('role', 'alert');

    const iconWrap = document.createElement('span');
    iconWrap.className = 'p2e-notif-icon';
    iconWrap.setAttribute('aria-hidden', 'true');
    iconWrap.innerHTML = type === 'deleted' ? ICONS.deleted : (isDanger ? ICONS.error : ICONS.success);

    const content = document.createElement('div');
    content.className = 'p2e-notif-content';

    if (options.title) {
      const titleEl = document.createElement('p');
      titleEl.className = 'p2e-notif-title';
      titleEl.textContent = options.title;
      content.appendChild(titleEl);
    }

    if (Array.isArray(options.messages) && options.messages.length > 0) {
      if (options.messages.length === 1) {
        const msgEl = document.createElement('p');
        msgEl.className = 'p2e-notif-text';
        msgEl.textContent = options.messages[0];
        content.appendChild(msgEl);
      } else {
        const ul = document.createElement('ul');
        ul.className = 'p2e-notif-list';
        options.messages.forEach(function (msg) {
          const li = document.createElement('li');
          li.textContent = msg;
          ul.appendChild(li);
        });
        content.appendChild(ul);
      }
    } else {
      const msgEl = document.createElement('p');
      msgEl.className = 'p2e-notif-text';
      msgEl.textContent = options.message || '';
      content.appendChild(msgEl);
    }

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'p2e-notif-close';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

    const progressBar = document.createElement('div');
    progressBar.className = 'p2e-notif-progress';

    box.appendChild(iconWrap);
    box.appendChild(content);
    box.appendChild(closeBtn);
    box.appendChild(progressBar);
    stack.appendChild(box);

    let remaining = duration;
    let startTime = Date.now();
    let timerId = null;

    function dismiss() {
      if (timerId) clearTimeout(timerId);
      box.classList.add('is-leaving');
      setTimeout(function () {
        if (box.parentNode) box.parentNode.removeChild(box);
      }, 240);
    }

    function startTimer() {
      startTime = Date.now();
      progressBar.style.transition = 'transform ' + remaining + 'ms linear';
      requestAnimationFrame(function () {
        progressBar.style.transform = 'scaleX(0)';
      });
      timerId = setTimeout(dismiss, remaining);
    }

    function pauseTimer() {
      if (timerId) clearTimeout(timerId);
      const elapsed = Date.now() - startTime;
      remaining = Math.max(400, remaining - elapsed);
      const computedScale = Math.max(0, remaining / duration);
      progressBar.style.transition = 'none';
      progressBar.style.transform = 'scaleX(' + computedScale + ')';
    }

    closeBtn.addEventListener('click', dismiss);
    box.addEventListener('mouseenter', pauseTimer);
    box.addEventListener('mouseleave', startTimer);

    startTimer();
  };

  let pendingConfirmCallback = null;

  function getConfirmEls() {
    return {
      backdrop: document.getElementById('p2eConfirmBackdrop'),
      card: document.getElementById('p2eConfirmCard'),
      icon: document.getElementById('p2eConfirmIcon'),
      title: document.getElementById('p2eConfirmTitle'),
      message: document.getElementById('p2eConfirmMessage'),
      cancelBtn: document.getElementById('p2eConfirmCancelBtn'),
      okBtn: document.getElementById('p2eConfirmOkBtn')
    };
  }

  window.closeConfirmPopup = function () {
    const els = getConfirmEls();
    if (!els.backdrop) return;
    els.backdrop.classList.add('is-hidden');
    document.body.style.overflow = '';
    pendingConfirmCallback = null;
  };

  window.openConfirmPopup = function (opts) {
    const options = opts || {};
    const isDanger = options.isDanger !== false;
    const els = getConfirmEls();
    if (!els.backdrop || !els.card) return;

    els.card.classList.remove('is-success', 'is-danger');
    els.card.classList.add(isDanger ? 'is-danger' : 'is-success');

    els.okBtn.classList.remove('is-success', 'is-danger');
    els.okBtn.classList.add(isDanger ? 'is-danger' : 'is-success');

    els.icon.innerHTML = isDanger ? ICONS.confirmDanger : ICONS.confirmSuccess;
    els.title.textContent = options.title || 'Konfirmasi Tindakan';
    els.message.textContent = options.message || 'Apakah Anda yakin ingin melanjutkan?';
    els.okBtn.textContent = options.confirmText || 'Ya, Lanjutkan';
    els.cancelBtn.textContent = options.cancelText || 'Batal';

    pendingConfirmCallback = typeof options.onConfirm === 'function' ? options.onConfirm : null;

    els.backdrop.classList.remove('is-hidden');
    document.body.style.overflow = 'hidden';
  };

  document.addEventListener('DOMContentLoaded', function () {
    const confirmEls = getConfirmEls();
    if (confirmEls.cancelBtn) {
      confirmEls.cancelBtn.addEventListener('click', window.closeConfirmPopup);
    }
    if (confirmEls.backdrop) {
      confirmEls.backdrop.addEventListener('click', function (e) {
        if (e.target === confirmEls.backdrop) {
          window.closeConfirmPopup();
        }
      });
    }
    if (confirmEls.okBtn) {
      confirmEls.okBtn.addEventListener('click', function () {
        const cb = pendingConfirmCallback;
        window.closeConfirmPopup();
        if (cb) {
          cb();
        }
      });
    }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && confirmEls.backdrop && !confirmEls.backdrop.classList.contains('is-hidden')) {
        window.closeConfirmPopup();
      }
    });

    document.addEventListener('click', function (e) {
      const trigger = e.target.closest('[data-confirm]');
      if (!trigger || trigger.tagName === 'FORM') return;

      e.preventDefault();
      const msg = trigger.dataset.confirm || 'Apakah Anda yakin ingin melanjutkan?';
      const title = trigger.dataset.confirmTitle || 'Konfirmasi Tindakan';
      const confirmText = trigger.dataset.confirmOk || 'Ya, Lanjutkan';
      const isDanger = trigger.dataset.confirmDanger !== 'false';
      const targetFormId = trigger.dataset.confirmForm;
      const form = targetFormId ? document.getElementById(targetFormId) : trigger.closest('form');

      window.openConfirmPopup({
        title: title,
        message: msg,
        confirmText: confirmText,
        isDanger: isDanger,
        onConfirm: function () {
          if (form) {
            form.dataset.p2eConfirmed = '1';
            form.submit();
          }
        }
      });
    });

    document.addEventListener('submit', function (e) {
      const form = e.target;
      if (!form || !form.dataset || !form.dataset.confirm || form.dataset.p2eConfirmed === '1') {
        return;
      }
      e.preventDefault();
      window.openConfirmPopup({
        title: form.dataset.confirmTitle || 'Konfirmasi Tindakan',
        message: form.dataset.confirm,
        confirmText: form.dataset.confirmOk || 'Ya, Lanjutkan',
        isDanger: form.dataset.confirmDanger !== 'false',
        onConfirm: function () {
          form.dataset.p2eConfirmed = '1';
          form.submit();
        }
      });
    });

    @if (!empty($p2eFlashPopup))
      window.showAppPopup(@json($p2eFlashPopup));
    @endif
  });
})();
</script>
@endonce
