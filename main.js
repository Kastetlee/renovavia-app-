var RV_CSRF = '';

function fetchCsrfToken() {
  return fetch('/auth.php?action=csrf-token', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (data.ok && data.csrf_token) {
        RV_CSRF = data.csrf_token;
        document.querySelectorAll('input[name="csrf"]').forEach(function(el) { el.value = RV_CSRF; });
      }
    })
    .catch(function() {});
}

function ensureCsrf(form) {
  var csrfInput = form.querySelector('input[name="csrf"]');
  if (!csrfInput) {
    csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = 'csrf';
    form.appendChild(csrfInput);
  }
  csrfInput.value = RV_CSRF;
}

document.addEventListener('DOMContentLoaded', () => {
  fetchCsrfToken();

  const rvDomain = window.location.hostname;
  const rvSiteUrl = window.location.protocol + '//' + rvDomain;

  document.body.classList.add('page-enter');

  const savedTheme = localStorage.getItem('rv_theme');
  if (savedTheme) document.documentElement.setAttribute('data-theme', savedTheme);

  const themeToggle = document.getElementById('themeToggle');
  if (themeToggle) {
    themeToggle.addEventListener('click', () => {
      const current = document.documentElement.getAttribute('data-theme');
      const next = current === 'light' ? 'dark' : 'light';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('rv_theme', next);
    });
  }

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  let rvA11y = {};
  try { rvA11y = JSON.parse(localStorage.getItem('rv_a11y') || '{}'); } catch(e) {}
  const validFontSizes = ['font-sm', 'font-lg', 'font-xl'];
  if (rvA11y.fontSize && validFontSizes.includes(rvA11y.fontSize)) document.documentElement.classList.add(rvA11y.fontSize);

  const a11yToggle = document.getElementById('a11yToggle');
  const a11yBar = document.getElementById('a11yBar');

  if (a11yToggle && a11yBar) {
    let barVisible = false;
    a11yToggle.addEventListener('click', () => {
      barVisible = !barVisible;
      a11yBar.classList.toggle('visible', barVisible);
      a11yToggle.setAttribute('aria-expanded', barVisible);
    });

    document.querySelectorAll('.a11y-font-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const size = btn.dataset.size;
        document.documentElement.classList.remove('font-sm', 'font-lg', 'font-xl');
        if (size) document.documentElement.classList.add(size);
        rvA11y.fontSize = size || null;
        localStorage.setItem('rv_a11y', JSON.stringify(rvA11y));
        document.querySelectorAll('.a11y-font-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
      });
    });

    if (rvA11y.fontSize && validFontSizes.includes(rvA11y.fontSize)) {
      const activeBtn = document.querySelector(`.a11y-font-btn[data-size="${rvA11y.fontSize}"]`);
      if (activeBtn) activeBtn.classList.add('active');
    }

    const speakBtn = document.getElementById('a11ySpeak');
    let speaking = false;
    let utterance = null;

    if (speakBtn && 'speechSynthesis' in window) {
      speakBtn.addEventListener('click', () => {
        if (speaking) {
          window.speechSynthesis.cancel();
          speaking = false;
          speakBtn.classList.remove('speaking');
          speakBtn.textContent = '🔊 Вслух';
          return;
        }
        const main = document.getElementById('main-content') || document.body;
        const text = main.innerText.slice(0, 5000);
        if (!text.trim()) return;
        utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'ru-RU';
        utterance.rate = 0.9;
        utterance.onend = () => {
          speaking = false;
          speakBtn.classList.remove('speaking');
          speakBtn.textContent = '🔊 Вслух';
        };
        window.speechSynthesis.speak(utterance);
        speaking = true;
        speakBtn.classList.add('speaking');
        speakBtn.textContent = '⏹ Стоп';
      });
    }
  }

  let rvConsent = null;
  try {
    const cks = document.cookie.split(';');
    for (let i = 0; i < cks.length; i++) {
      const p = cks[i].trim();
      if (p.startsWith('rv_consent=')) {
        const raw = decodeURIComponent(p.substring('rv_consent='.length));
        const consent = JSON.parse(raw);
        if (consent && consent.date) {
          const consentAge = Date.now() - new Date(consent.date).getTime();
          if (consentAge > 180 * 24 * 60 * 60 * 1000) {
            rvConsent = null;
            document.cookie = 'rv_consent=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/;SameSite=Lax;Secure';
          } else {
            rvConsent = consent;
          }
        }
        break;
      }
    }
  } catch(e) { rvConsent = null; }
  if (rvConsent && rvConsent.analytics) { window._rvLoadAnalytics = true; }

  function rvSaveConsent(consent) {
    consent.date = new Date().toISOString();
    try { const d = new Date(Date.now() + 365*24*60*60*1000); document.cookie = 'rv_consent=' + encodeURIComponent(JSON.stringify(consent)) + ';expires=' + d.toUTCString() + ';path=/;SameSite=Lax;Secure'; } catch(e) {}
    const cb = document.getElementById('cookieBanner');
    if (cb) { cb.classList.remove('visible'); cb.style.display = 'none'; }
    document.body.classList.remove('cookie-visible');
    if (consent.analytics) { window._rvLoadAnalytics = true; loadAnalytics(); }
    try {
      var types = [];
      if (consent.analytics) types.push('analytics');
      if (consent.functional) types.push('functional');
      if (types.length) fetch('/consent-api.php?action=grant', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': RV_CSRF }, credentials: 'same-origin', body: JSON.stringify({ types: types, csrf: RV_CSRF }) }).catch(function() {});
    } catch(e) {}
  }
  window.rvSaveConsent = rvSaveConsent;

  const cookieBanner = document.getElementById('cookieBanner');
  if (cookieBanner) {
    if (rvConsent) {
      cookieBanner.classList.remove('visible');
      cookieBanner.style.display = 'none';
    } else {
      setTimeout(() => { cookieBanner.classList.add('visible'); document.body.classList.add('cookie-visible'); }, 800);
    }

    const settingsBtn = cookieBanner.querySelector('.cookie-btn-settings');
    const settingsPanel = cookieBanner.querySelector('.cookie-settings');
    const saveBtn = cookieBanner.querySelector('.cookie-btn-save');

    if (settingsBtn && settingsPanel) {
      settingsBtn.addEventListener('click', () => {
        settingsPanel.classList.toggle('open');
      });
    }

    function saveConsent(consent) {
      rvSaveConsent(consent);
    }

    const acceptBtn = cookieBanner.querySelector('.cookie-btn-accept:not(.cookie-btn-save)');
    if (acceptBtn) {
      acceptBtn.addEventListener('click', () => {
        saveConsent({ necessary: true, analytics: true, functional: true });
      });
    }

    const rejectBtn = cookieBanner.querySelector('.cookie-btn-reject');
    if (rejectBtn) {
      rejectBtn.addEventListener('click', () => {
        saveConsent({ necessary: true, analytics: false, functional: false });
      });
    }

    if (saveBtn) {
      saveBtn.addEventListener('click', () => {
        saveConsent({
          necessary: true,
          analytics: !!cookieBanner.querySelector('#cookieAnalytics')?.checked,
          functional: !!cookieBanner.querySelector('#cookieFunctional')?.checked,
        });
      });
    }
  }

  if (rvConsent && rvConsent.analytics) { loadAnalytics(); }

  // ========== LOGIN FORM (AJAX, NO HTML SUBMIT) ==========
  function loginSendOtp() {
    var emailEl = document.getElementById('loginEmail');
    if (!emailEl) return;
    var email = emailEl.value.trim();
    if (!email) { loginShowError('Введите email'); return; }
    var btn = document.getElementById('sendOtpBtn');
    if (btn) { btn.disabled = true; btn.textContent = 'Отправка...'; }
    function doSend() {
      var body = 'email=' + encodeURIComponent(email) + '&csrf=' + encodeURIComponent(RV_CSRF);
      fetch('/auth.php?action=send-otp', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': RV_CSRF },
        credentials: 'same-origin',
        body: body
      }).then(function(r) { return r.json(); }).then(function(data) {
        if (btn) { btn.disabled = false; btn.textContent = 'Отправить код'; }
        if (data.ok) {
          loginShowVerify(email);
        } else {
          loginShowError(data.error || 'Ошибка отправки кода');
        }
      }).catch(function() {
        if (btn) { btn.disabled = false; btn.textContent = 'Отправить код'; }
        loginShowError('Ошибка соединения');
      });
    }
    if (!RV_CSRF) {
      fetchCsrfToken().then(doSend).catch(function() {
        if (btn) { btn.disabled = false; btn.textContent = 'Отправить код'; }
        loginShowError('Не удалось получить токен безопасности. Обновите страницу.');
      });
    } else {
      doSend();
    }
  }

  function loginVerifyOtp() {
    var codeEl = document.getElementById('loginCode');
    if (!codeEl) return;
    var code = codeEl.value.trim();
    if (code.length !== 6) { loginShowError('Введите 6-значный код'); return; }
    var emailEl = document.getElementById('verifyEmail');
    var email = emailEl ? emailEl.value : '';
    var btn = document.getElementById('verifyOtpBtn');
    if (btn) { btn.disabled = true; btn.textContent = 'Проверка...'; }
    var redirect = 'https://renovavia.ru/me.php';
    function doVerify() {
      var body = 'email=' + encodeURIComponent(email) + '&code=' + encodeURIComponent(code) + '&csrf=' + encodeURIComponent(RV_CSRF) + '&redirect=' + encodeURIComponent(redirect);
      fetch('/auth.php?action=verify-otp', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': RV_CSRF },
        credentials: 'same-origin',
        body: body
      }).then(function(r) { return r.text(); }).then(function(html) {
        if (btn) { btn.disabled = false; btn.textContent = 'Войти'; }
        var m = html.match(/rvt=([a-f0-9]+)/);
        if (m && m[1]) {
          window.location.href = '/me.php?rvt=' + m[1];
        } else if (html.indexOf('"ok":true') >= 0) {
          window.location.href = '/me.php';
        } else if (html.indexOf('no_user') >= 0) {
          loginShowError('Пользователь не найден. Зарегистрируйтесь.');
        } else {
          loginShowError('Неверный код');
        }
      }).catch(function() {
        if (btn) { btn.disabled = false; btn.textContent = 'Войти'; }
        loginShowError('Ошибка соединения');
      });
    }
    if (!RV_CSRF) {
      fetchCsrfToken().then(doVerify).catch(function() {
        if (btn) { btn.disabled = false; btn.textContent = 'Войти'; }
        loginShowError('Не удалось получить токен безопасности. Обновите страницу.');
      });
    } else {
      doVerify();
    }
  }

  function loginShowError(msg) {
    var el = document.getElementById('loginMsg');
    if (el) { el.textContent = msg; el.style.display = 'block'; el.style.color = '#ff6b6b'; }
  }

  function loginShowVerify(email) {
    var sf = document.getElementById('sendOtpForm');
    var vf = document.getElementById('verifyOtpForm');
    var ve = document.getElementById('verifyEmail');
    var es = document.getElementById('emailSentTo');
    if (sf) sf.style.display = 'none';
    if (vf) vf.style.display = 'block';
    if (ve) ve.value = email;
    if (es) es.textContent = 'Код отправлен на ' + email;
    var lc = document.getElementById('loginCode');
    if (lc) lc.focus();
  }

  if (!document.body.classList.contains('rv-login-page')) {
    var sendOtpBtn = document.getElementById('sendOtpBtn');
    if (sendOtpBtn) sendOtpBtn.addEventListener('click', loginSendOtp);
    var verifyOtpBtn = document.getElementById('verifyOtpBtn');
    if (verifyOtpBtn) verifyOtpBtn.addEventListener('click', loginVerifyOtp);
    var loginCodeEl = document.getElementById('loginCode');
    if (loginCodeEl) loginCodeEl.addEventListener('keydown', function(e) { if (e.key === 'Enter') loginVerifyOtp(); });
    var loginEmailEl = document.getElementById('loginEmail');
    if (loginEmailEl) loginEmailEl.addEventListener('keydown', function(e) { if (e.key === 'Enter') loginSendOtp(); });
  }

  // ========== PHONE + SMS + PASSWORD LOGIN ==========
  var loginPhone = document.getElementById('loginPhone');
  if (loginPhone) {
    function loginShowError(msg) {
      var el = document.getElementById('loginMsg');
      if (el) { el.textContent = msg; el.style.display = 'block'; el.style.color = '#ff6b6b'; }
    }
    function maskLoginPhone(input) {
      input.addEventListener('input', function() {
        var v = input.value.replace(/\D/g, '');
        if (v.length === 0) { input.value = ''; return; }
        if (v[0] === '8') v = '7' + v.slice(1);
        if (v[0] !== '7') v = '7' + v;
        var f = '+7';
        if (v.length > 1) f += ' (' + v.slice(1, 4);
        if (v.length > 4) f += ') ' + v.slice(4, 7);
        if (v.length > 7) f += '-' + v.slice(7, 9);
        if (v.length > 9) f += '-' + v.slice(9, 11);
        input.value = f;
      });
    }
    maskLoginPhone(loginPhone);

    loginPhone.addEventListener('keydown', function(e) { if (e.key === 'Enter') { document.getElementById('loginSendSmsBtn').click(); } });

    document.getElementById('loginSendSmsBtn').addEventListener('click', function() {
      var phone = loginPhone.value.replace(/\D/g, '');
      if (phone.length < 10) { loginShowError('Введите номер телефона'); return; }
      phone = '+' + phone;
      var btn = this;
      function doSend() {
        btn.disabled = true;
        btn.textContent = 'Отправка...';
        fetch('/auth.php?action=send-sms', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': RV_CSRF },
          body: 'phone=' + encodeURIComponent(phone) + '&mode=login&csrf=' + encodeURIComponent(RV_CSRF)
        }).then(function(r) { return r.json(); }).then(function(data) {
          btn.disabled = false;
          btn.textContent = 'Получить код';
          if (data.ok) {
            document.getElementById('loginSmsPhone').value = phone;
            document.getElementById('loginSmsSentTo').textContent = phone;
            document.getElementById('loginPhoneForm').style.display = 'none';
            document.getElementById('loginSmsForm').style.display = 'block';
            document.getElementById('loginSmsCode').focus();
            document.getElementById('loginMsg').style.display = 'none';
          } else {
            loginShowError(data.error || 'Ошибка отправки SMS');
          }
        }).catch(function() {
          btn.disabled = false;
          btn.textContent = 'Получить код';
          loginShowError('Ошибка соединения');
        });
      }
      if (!RV_CSRF) { fetchCsrfToken().then(doSend).catch(function() { btn.disabled = false; loginShowError('Не удалось получить токен'); }); }
      else { doSend(); }
    });

    document.getElementById('loginSmsVerifyBtn').addEventListener('click', function() {
      var code = document.getElementById('loginSmsCode').value.trim();
      var password = document.getElementById('loginPassword').value;
      var phone = document.getElementById('loginSmsPhone').value;

      if (code.length !== 6) { loginShowError('Введите 6-значный код из SMS'); return; }
      if (password.length < 8) { loginShowError('Пароль минимум 8 символов'); return; }

      function doVerify() {
        var btn = document.getElementById('loginSmsVerifyBtn');
        btn.disabled = true;
        btn.textContent = 'Вход...';

        fetch('/auth.php?action=login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': RV_CSRF },
          body: 'phone=' + encodeURIComponent(phone) + '&password=' + encodeURIComponent(password) + '&csrf=' + encodeURIComponent(RV_CSRF)
        }).then(function(r) { return r.json(); }).then(function(data) {
          if (data.ok) {
            window.location.href = '/me.php';
          } else {
            btn.disabled = false;
            btn.textContent = 'Войти';
            loginShowError(data.error || 'Неверный код или пароль');
          }
        }).catch(function() {
          btn.disabled = false;
          btn.textContent = 'Войти';
          loginShowError('Ошибка соединения');
        });
      }
      if (!RV_CSRF) { fetchCsrfToken().then(doVerify).catch(function() { document.getElementById('loginSmsVerifyBtn').disabled = false; document.getElementById('loginSmsVerifyBtn').textContent = 'Войти'; loginShowError('Не удалось получить токен'); }); }
      else { doVerify(); }
    });

    document.getElementById('loginSmsCode').addEventListener('keydown', function(e) { if (e.key === 'Enter') { document.getElementById('loginSmsVerifyBtn').click(); } });
    document.getElementById('loginPassword').addEventListener('keydown', function(e) { if (e.key === 'Enter') { document.getElementById('loginSmsVerifyBtn').click(); } });

    document.getElementById('loginSmsBack').addEventListener('click', function(e) {
      e.preventDefault();
      document.getElementById('loginSmsForm').style.display = 'none';
      document.getElementById('loginPhoneForm').style.display = 'block';
      document.getElementById('loginMsg').style.display = 'none';
    });
  }

  // ========== EXTERNAL PRIVACY/TERMS LINKS ==========
  document.querySelectorAll('a[href^="privacy.html"], a[href^="terms.html"]').forEach(function(a) {
    if (a.target === '_blank') {
      a.addEventListener('click', function(e) {
        e.preventDefault();
        window.open(a.href, '_blank');
      });
    }
  });

  function loadAnalytics() {
    if (window._rvAnalyticsLoaded) return;
    window._rvAnalyticsLoaded = true;
    window.plausible = window.plausible || function() { (plausible.q = plausible.q || []).push(arguments); };
    plausible.init = plausible.init || function(i) { plausible.o = i || {}; };
    var s = document.createElement('script');
    s.src = 'https://stats.renovavia.ru/js/pa-DZRgZKyLKGzjqL0jADLJj.js';
    s.async = true;
    s.defer = true;
    document.head.appendChild(s);
    plausible.init();
  }

  // ========== KEYBOARD NAVIGATION ==========
  const shortcutsOverlay = document.createElement('div');
  shortcutsOverlay.className = 'shortcuts-overlay';
  shortcutsOverlay.id = 'shortcutsOverlay';
  shortcutsOverlay.setAttribute('role', 'dialog');
  shortcutsOverlay.setAttribute('aria-label', 'Горячие клавиши');
  shortcutsOverlay.innerHTML = '<div class="shortcuts-panel"><button class="shortcuts-close" id="shortcutsClose" aria-label="Закрыть">&times;</button><h2>Горячие клавиши</h2><p class="shortcuts-sub">Управление одной рукой — для людей с нарушениями моторики</p><div class="shortcuts-grid"><div class="shortcut-group"><h3>Навигация</h3><table><tr><td><kbd>1</kbd>–<kbd>9</kbd></td><td>Перейти в раздел меню</td></tr><tr><td><kbd>j</kbd></td><td>Следующий раздел ↓</td></tr><tr><td><kbd>k</kbd></td><td>Предыдущий раздел ↑</td></tr><tr><td><kbd>/</kbd></td><td>Поиск</td></tr><tr><td><kbd>h</kbd></td><td>На главную</td></tr></table></div><div class="shortcut-group"><h3>Действия</h3><table><tr><td><kbd>?</kbd></td><td>Показать подсказки</td></tr><tr><td><kbd>Esc</kbd></td><td>Закрыть всё</td></tr><tr><td><kbd>f</kbd></td><td>Увеличить шрифт</td></tr><tr><td><kbd>d</kbd></td><td>Уменьшить шрифт</td></tr><tr><td><kbd>s</kbd></td><td>Читать вслух / стоп</td></tr><tr><td><kbd>t</kbd></td><td>Наверх</td></tr></table></div><div class="shortcut-group"><h3>Автоскролл</h3><table><tr><td><kbd>a</kbd></td><td>Старт / стоп автоскролла</td></tr><tr><td><kbd>e</kbd></td><td>Быстрее</td></tr><tr><td><kbd>q</kbd></td><td>Медленнее</td></tr></table></div></div><p class="shortcuts-note">Клавиши работают, когда вы НЕ печатаете в поле ввода.</p></div>';
  document.body.appendChild(shortcutsOverlay);

  document.getElementById('shortcutsClose')?.addEventListener('click', () => {
    shortcutsOverlay.classList.remove('visible');
  });

  const sections = () => Array.from(document.querySelectorAll('section[id], .section, .hero'));
  let currentSection = -1;

  function scrollToSection(idx) {
    const secs = sections();
    if (idx < 0) idx = 0;
    if (idx >= secs.length) idx = secs.length - 1;
    currentSection = idx;
    secs[idx]?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function changeFontSize(dir) {
    const sizes = ['', 'font-sm', 'font-lg', 'font-xl'];
    const html = document.documentElement;
    let current = sizes.indexOf(rvA11y.fontSize || '');
    current += dir;
    if (current < 0) current = 0;
    if (current >= sizes.length) current = sizes.length - 1;
    html.classList.remove(...sizes);
    if (sizes[current]) html.classList.add(sizes[current]);
    rvA11y.fontSize = sizes[current] || null;
    localStorage.setItem('rv_a11y', JSON.stringify(rvA11y));
    document.querySelectorAll('.a11y-font-btn').forEach(b => {
      b.classList.toggle('active', b.dataset.size === (sizes[current] || ''));
    });
  }

  function toggleSpeak() {
    const speakBtn = document.getElementById('a11ySpeak');
    if (speakBtn) speakBtn.click();
  }

  document.addEventListener('keydown', (e) => {
    const tag = document.activeElement?.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || document.activeElement?.isContentEditable) return;

    if (e.key === 'Escape') {
      shortcutsOverlay.classList.remove('visible');
      document.getElementById('cookieBanner')?.classList.remove('visible');
      document.getElementById('a11yBar')?.classList.remove('visible');
      const cw = document.getElementById('chat-widget');
      if (cw) {
        const cwin = cw.querySelector('.chat-window');
        const ctog = cw.querySelector('.chat-toggle');
        if (cwin) cwin.classList.remove('open');
        if (ctog) ctog.classList.remove('hidden');
      }
      return;
    }

    if (e.key === '?') {
      e.preventDefault();
      shortcutsOverlay.classList.toggle('visible');
      if (shortcutsOverlay.classList.contains('visible')) {
        document.getElementById('shortcutsClose')?.focus();
      }
      return;
    }

    if (e.key === '/') {
      e.preventDefault();
      const searchInput = document.querySelector('input[name="q"]') || document.querySelector('.error-search-form input');
      if (searchInput) { searchInput.focus(); }
      return;
    }

    if (e.key === 'h') {
      e.preventDefault();
      window.location.href = 'index.html';
      return;
    }

    if (e.key === 'j') {
      e.preventDefault();
      currentSection++;
      scrollToSection(currentSection);
      return;
    }

    if (e.key === 'k') {
      e.preventDefault();
      currentSection--;
      scrollToSection(currentSection);
      return;
    }

    if (e.key === 'f') {
      e.preventDefault();
      changeFontSize(1);
      return;
    }

    if (e.key === 'd') {
      e.preventDefault();
      changeFontSize(-1);
      return;
    }

    if (e.key === 's') {
      e.preventDefault();
      toggleSpeak();
      return;
    }

    if (e.key === 't') {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }

    if (e.key === 'a') {
      e.preventDefault();
      toggleAutoscroll();
      return;
    }

    if (e.key === 'e') {
      e.preventDefault();
      changeAutoscrollSpeed(1);
      return;
    }

    if (e.key === 'q') {
      e.preventDefault();
      changeAutoscrollSpeed(-1);
      return;
    }

    if (e.key >= '1' && e.key <= '9') {
      e.preventDefault();
      const navLinks = document.querySelectorAll('.nav-links a[href]:not(.btn)');
      const idx = parseInt(e.key) - 1;
      if (navLinks[idx]) navLinks[idx].click();
      return;
    }
  });

  // ========== READING PROGRESS BAR ==========
  const progressBar = document.createElement('div');
  progressBar.className = 'reading-progress';
  progressBar.id = 'readingProgress';
  progressBar.setAttribute('role', 'progressbar');
  progressBar.setAttribute('aria-valuemin', '0');
  progressBar.setAttribute('aria-valuemax', '100');
  progressBar.setAttribute('aria-valuenow', '0');
  progressBar.setAttribute('aria-label', 'Прогресс чтения страницы');
  document.body.prepend(progressBar);

  function updateProgress() {
    const scrollTop = window.scrollY;
    const docHeight = document.documentElement.scrollHeight - window.innerHeight;
    if (docHeight <= 0) return;
    const pct = Math.min(100, Math.round((scrollTop / docHeight) * 100));
    progressBar.style.width = pct + '%';
    progressBar.setAttribute('aria-valuenow', pct);
  }

  window.addEventListener('scroll', updateProgress, { passive: true });
  window.addEventListener('resize', updateProgress, { passive: true });
  updateProgress();

  // ========== AUTOSCROLL ==========
  const scrollSpeeds = [0.5, 1, 2, 3, 5];
  const speedLabels = ['0.5x', '1x', '2x', '3x', '5x'];
  let autoScrollActive = false;
  let autoScrollSpeedIdx = 1;
  let autoScrollRaf = null;
  let lastScrollTime = 0;
  let userScrolling = false;
  let userScrollTimeout = null;

  const scrollIndicator = document.createElement('div');
  scrollIndicator.className = 'autoscroll-indicator';
  scrollIndicator.id = 'autoscrollIndicator';
  scrollIndicator.innerHTML = '<span>Авто</span><span class="autoscroll-speed" id="autoscrollSpeed">1x</span><button id="autoscrollFaster" aria-label="Быстрее">+</button><button id="autoscrollSlower" aria-label="Медленнее">&minus;</button><button id="autoscrollStop" aria-label="Стоп">&#9632;</button>';
  document.body.appendChild(scrollIndicator);

  function updateSpeedLabel() {
    const el = document.getElementById('autoscrollSpeed');
    if (el) el.textContent = speedLabels[autoScrollSpeedIdx];
  }

  function autoScrollFrame() {
    if (!autoScrollActive) return;
    const now = performance.now();
    if (now - lastScrollTime < 16) {
      autoScrollRaf = requestAnimationFrame(autoScrollFrame);
      return;
    }
    lastScrollTime = now;
    const speed = scrollSpeeds[autoScrollSpeedIdx];
    window.scrollBy(0, speed);
    const atBottom = (window.scrollY + window.innerHeight) >= (document.documentElement.scrollHeight - 2);
    if (atBottom) {
      stopAutoscroll();
      return;
    }
    autoScrollRaf = requestAnimationFrame(autoScrollFrame);
  }

  function startAutoscroll() {
    if (autoScrollActive) return;
    if (prefersReducedMotion) return;
    autoScrollActive = true;
    scrollIndicator.classList.add('visible');
    const ab = document.getElementById('a11yAutoscroll');
    if (ab) { ab.classList.add('active'); ab.textContent = '⏸ Авто'; }
    lastScrollTime = performance.now();
    autoScrollRaf = requestAnimationFrame(autoScrollFrame);
  }

  function stopAutoscroll() {
    autoScrollActive = false;
    if (autoScrollRaf) cancelAnimationFrame(autoScrollRaf);
    autoScrollRaf = null;
    scrollIndicator.classList.remove('visible');
    const ab = document.getElementById('a11yAutoscroll');
    if (ab) { ab.classList.remove('active'); ab.textContent = '▶ Авто'; }
  }

  function toggleAutoscroll() {
    if (autoScrollActive) stopAutoscroll();
    else startAutoscroll();
  }

  function changeAutoscrollSpeed(dir) {
    if (!autoScrollActive) {
      startAutoscroll();
      return;
    }
    autoScrollSpeedIdx += dir;
    if (autoScrollSpeedIdx < 0) autoScrollSpeedIdx = 0;
    if (autoScrollSpeedIdx >= scrollSpeeds.length) autoScrollSpeedIdx = scrollSpeeds.length - 1;
    updateSpeedLabel();
  }

  document.getElementById('autoscrollStop')?.addEventListener('click', stopAutoscroll);
  document.getElementById('autoscrollFaster')?.addEventListener('click', () => changeAutoscrollSpeed(1));
  document.getElementById('autoscrollSlower')?.addEventListener('click', () => changeAutoscrollSpeed(-1));
  document.getElementById('a11yAutoscroll')?.addEventListener('click', toggleAutoscroll);

  window.addEventListener('wheel', () => {
    if (!autoScrollActive) return;
    userScrolling = true;
    stopAutoscroll();
    clearTimeout(userScrollTimeout);
    userScrollTimeout = setTimeout(() => { userScrolling = false; }, 300);
  }, { passive: true });

  window.addEventListener('touchmove', () => {
    if (!autoScrollActive) return;
    stopAutoscroll();
  }, { passive: true });

  // ========== SCROLL REVEAL ==========
  const revealElements = document.querySelectorAll(
    '.card, .step, .research-card, .quote-block, .info-box, .stat-card, .section-title, .section-subtitle, .section-label, .checklist, .form-group'
  );

  revealElements.forEach(el => {
    el.setAttribute('data-reveal', '');
    if (prefersReducedMotion) {
      el.classList.add('revealed');
    } else {
      el.classList.add('reveal');
    }
  });

  if (!prefersReducedMotion) {
    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry, i) => {
        if (entry.isIntersecting) {
          const el = entry.target;
          const siblings = Array.from(el.parentElement?.children || []).filter(c => c.hasAttribute('data-reveal'));
          const idx = siblings.indexOf(el);
          setTimeout(() => {
            el.classList.add('revealed');
          }, idx * 80);
          revealObserver.unobserve(el);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

    revealElements.forEach(el => revealObserver.observe(el));
  }

  // ========== NAVBAR SCROLL EFFECT ==========
  const navbar = document.querySelector('.navbar');

  if (navbar) {
    window.addEventListener('scroll', () => {
      const currentScroll = window.scrollY;
      if (currentScroll > 100) {
        navbar.classList.add('navbar-scrolled');
      } else {
        navbar.classList.remove('navbar-scrolled');
      }
    }, { passive: true });
  }

  // ========== MOBILE MENU ==========
  const burger = document.querySelector('.nav-burger');
  const navLinks = document.getElementById('navLinks');
  const body = document.body;

  if (burger && navLinks) {
    burger.addEventListener('click', () => {
      const isOpen = navLinks.classList.toggle('open');
      burger.classList.toggle('active');
      burger.setAttribute('aria-expanded', isOpen);
      body.style.overflow = isOpen ? 'hidden' : '';
    });

    navLinks.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        navLinks.classList.remove('open');
        burger.classList.remove('active');
        burger.setAttribute('aria-expanded', 'false');
        body.style.overflow = '';
      });
    });
  }

  // ========== SMOOTH SCROLL ==========
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', (e) => {
      const target = document.querySelector(anchor.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

  // ========== FAQ ACCORDION ==========
  document.querySelectorAll('.faq-item').forEach(item => {
    const question = item.querySelector('.faq-question');
    if (!question) return;

    if (!item.classList.contains('expanded')) {
      item.classList.add('collapsed');
    }

    question.addEventListener('click', () => {
      const isExpanded = item.classList.contains('expanded');

      document.querySelectorAll('.faq-item.expanded').forEach(other => {
        if (other !== item) {
          other.classList.remove('expanded');
          other.classList.add('collapsed');
        }
      });

      if (isExpanded) {
        item.classList.remove('expanded');
        item.classList.add('collapsed');
      } else {
        item.classList.remove('collapsed');
        item.classList.add('expanded');
      }
    });
  });

  // ========== FORM VALIDATION ==========
  document.querySelectorAll('form:not(#regStep1):not(.no-auto-submit)').forEach(form => {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      let valid = true;
      const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');

      form.querySelectorAll('.form-error').forEach(el => el.remove());
      form.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));

      inputs.forEach(input => {
        const label = input.closest('.form-group')?.querySelector('label');
        let errorMsg = '';

        if (!input.value.trim()) {
          errorMsg = 'Заполните это поле';
        } else if (input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value)) {
          errorMsg = 'Введите корректный email';
        }

        if (errorMsg) {
          valid = false;
          input.classList.add('input-error');
          const errorEl = document.createElement('div');
          errorEl.className = 'form-error';
          errorEl.textContent = errorMsg;
          const group = input.closest('.form-group');
          if (group) group.appendChild(errorEl);
        }
      });

      const checkbox = form.querySelector('input[type="checkbox"][required]');
      if (checkbox && !checkbox.checked) {
        valid = false;
        const errorEl = document.createElement('div');
        errorEl.className = 'form-error';
        errorEl.textContent = 'Необходимо согласие на обработку данных';
        const container = checkbox.closest('.form-group, label');
        if (container && container.parentElement) {
          container.parentElement.appendChild(errorEl);
        }
      }

      if (valid) {
        const btn = form.querySelector('button[type="submit"]');
        if (!btn) return;
        const originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Отправка...';

        const formData = new FormData(form);
        formData.set('form_type', form.dataset.formType || 'general');
        formData.set('csrf', RV_CSRF);

        fetch('/send-form.php', {
          method: 'POST',
          headers: { 'X-CSRF-Token': RV_CSRF },
          body: formData
        }).catch(function() {
          return fetch('https://api.renovavia.ru/send-form.php', {
            method: 'POST',
            headers: { 'X-CSRF-Token': RV_CSRF },
            body: formData
          });
        }).then(r => {
          if (!r.ok) throw new Error('HTTP ' + r.status);
          return r.json();
        }).then(data => {
          if (data.ok) {
            btn.textContent = 'Записано!';
            btn.classList.add('btn-success');
            const notice = document.createElement('div');
            notice.className = 'info-box';
            notice.style.cssText = 'margin-top:16px;font-size:0.92rem';
            notice.textContent = 'Спасибо! Данные приняты в предзапись. Мы свяжемся с вами после запуска платформы.';
            form.appendChild(notice);

            form.querySelectorAll('input, textarea, select').forEach(i => {
              if (i.type !== 'checkbox' && i.type !== 'hidden') i.value = '';
            });

            setTimeout(() => {
              btn.textContent = originalText;
              btn.classList.remove('btn-success');
              btn.disabled = false;
              if (notice.parentElement) notice.remove();
            }, 5000);
          } else {
            btn.textContent = originalText;
            btn.disabled = false;
            const errEl = document.createElement('div');
            errEl.className = 'form-error';
            errEl.textContent = 'Ошибка отправки. Попробуйте позже или напишите нам в Telegram: @renovavia';
            form.appendChild(errEl);
            setTimeout(() => { if (errEl.parentElement) errEl.remove(); }, 5000);
          }
        }).catch(() => {
          btn.textContent = originalText;
          btn.disabled = false;
          const errEl = document.createElement('div');
          errEl.className = 'form-error';
          errEl.textContent = 'Ошибка соединения. Попробуйте позже или напишите нам в Telegram: @renovavia';
          form.appendChild(errEl);
          setTimeout(() => { if (errEl.parentElement) errEl.remove(); }, 5000);
        });
      }
    });

    form.querySelectorAll('input, textarea, select').forEach(input => {
      input.addEventListener('input', () => {
        input.classList.remove('input-error');
        const error = input.closest('.form-group')?.querySelector('.form-error');
        if (error) error.remove();
      });
    });
  });

  // ========== BACK TO TOP ==========
  const backToTop = document.createElement('button');
  backToTop.className = 'back-to-top';
  backToTop.innerHTML = '&#8593;';
  backToTop.setAttribute('aria-label', 'Наверх');
  document.body.appendChild(backToTop);

  window.addEventListener('scroll', () => {
    if (window.scrollY > 500) {
      backToTop.classList.add('visible');
    } else {
      backToTop.classList.remove('visible');
    }
  }, { passive: true });

  backToTop.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // ========== HERO COUNTER ANIMATION ==========
  const statNums = document.querySelectorAll('.stat-card .num');
  if (statNums.length) {
    const counterObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const el = entry.target;
          const text = el.textContent;
          const match = text.match(/([\d.]+)/);
          if (match) {
            const target = parseFloat(match[1]);
            const prefix = text.substring(0, text.indexOf(match[1]));
            const suffix = text.substring(text.indexOf(match[1]) + match[1].length);
            const isFloat = text.includes('.');
            const duration = 1500;
            const start = performance.now();

            const animate = (now) => {
              const progress = Math.min((now - start) / duration, 1);
              const eased = 1 - Math.pow(1 - progress, 3);
              const current = target * eased;
              el.textContent = prefix + (isFloat ? current.toFixed(1) : Math.round(current)) + suffix;
              if (progress < 1) requestAnimationFrame(animate);
              else el.textContent = text;
            };
            requestAnimationFrame(animate);
          }
          counterObserver.unobserve(el);
        }
      });
    }, { threshold: 0.5 });

    statNums.forEach(el => counterObserver.observe(el));
  }

  // ========== ACTIVE NAV HIGHLIGHT ON SCROLL ==========
  const navSections = document.querySelectorAll('section[id]');
  const navAnchors = document.querySelectorAll('.nav-links a');

  if (navSections.length && navAnchors.length) {
    const sectionObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const id = entry.target.getAttribute('id');
          navAnchors.forEach(a => {
            a.classList.remove('active');
            if (a.getAttribute('href') === `#${id}`) {
              a.classList.add('active');
            }
          });
        }
      });
    }, { threshold: 0.3, rootMargin: '-80px 0px -50% 0px' });

    navSections.forEach(s => sectionObserver.observe(s));
  }

  const qjSections = document.querySelectorAll('section[id]');
  const qjBtns = document.querySelectorAll('.quick-jump-btn');

  if (qjSections.length && qjBtns.length) {
    const qjObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const id = entry.target.getAttribute('id');
          qjBtns.forEach(a => {
            a.classList.remove('active');
            if (a.getAttribute('href') === `#${id}`) {
              a.classList.add('active');
            }
          });
        }
      });
    }, { threshold: 0.2, rootMargin: '-80px 0px -50% 0px' });

    qjSections.forEach(s => qjObserver.observe(s));
  }

  // ========== CHAT BOT WIDGET ==========
  const chatWidget = document.createElement('div');
  chatWidget.id = 'chat-widget';
  chatWidget.innerHTML = `
    <div class="chat-toggle" aria-label="Открыть чат-бот RenovaVia">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    </div>
    <div class="chat-window">
      <div class="chat-header">
        <span>RenovaVia — Помощь</span>
        <button class="chat-close" aria-label="Закрыть">&times;</button>
      </div>
      <div class="chat-messages" id="chatMessages">
        <div class="chat-msg bot">
          <div class="chat-bubble">Здравствуйте! Я — бот RenovaVia. Могу рассказать о реабилитации, упражнениях, питании, лекарствах, психологической поддержке и многом другом. Чем помочь?</div>
        </div>
        <div class="chat-quick">
          <button class="chat-quick-btn" data-q="rehab">Реабилитация</button>
          <button class="chat-quick-btn" data-q="exercises">Упражнения</button>
          <button class="chat-quick-btn" data-q="howto">Как начать?</button>
          <button class="chat-quick-btn" data-q="relative">Родственникам</button>
          <button class="chat-quick-btn" data-q="human">Связаться с человеком</button>
          <button class="chat-quick-btn chat-quick-more">Ещё темы ▾</button>
          <button class="chat-quick-btn chat-quick-secondary" data-q="nutrition">Питание</button>
          <button class="chat-quick-btn chat-quick-secondary" data-q="meds">Лекарства</button>
          <button class="chat-quick-btn chat-quick-secondary" data-q="psych">Психология</button>
          <button class="chat-quick-btn chat-quick-secondary" data-q="volunteer">Волонтёр</button>
          <button class="chat-quick-btn chat-quick-secondary" data-q="doctor">Наши специалисты</button>
          <button class="chat-quick-btn chat-quick-secondary" data-q="massage">Массаж</button>
          <button class="chat-quick-btn chat-quick-secondary" data-q="equipment">Оборудование</button>
          <button class="chat-quick-btn chat-quick-secondary" data-q="charity">Благотворительность</button>
        </div>
      </div>
      <div class="chat-input-wrap">
        <button id="chatVoice" aria-label="Голосовой ввод" title="Голосовой ввод" style="width:36px;height:36px;border-radius:50%;border:none;background:var(--gold);color:var(--navy);cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:background 0.15s">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>
        </button>
        <input type="text" id="chatInput" placeholder="Напишите или скажите вопрос..." autocomplete="off">
        <button id="chatSend" aria-label="Отправить">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
        </button>
      </div>
    </div>
  `;
  document.body.appendChild(chatWidget);

  const tgFloat = document.createElement('div');
  tgFloat.id = 'tg-float';
  tgFloat.innerHTML = '<a class="tg-float-btn" href="https://t.me/RenovaViaChat" target="_blank" rel="noopener" aria-label="Написать в Telegram"><svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.09.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z"/></svg></a><span class="tg-float-label">Написать в Telegram</span>';
  document.body.appendChild(tgFloat);

  const chatToggle = chatWidget.querySelector('.chat-toggle');
  const chatWindow = chatWidget.querySelector('.chat-window');
  const chatClose = chatWidget.querySelector('.chat-close');
  const chatMessages = chatWidget.querySelector('#chatMessages');
  const chatInput = chatWidget.querySelector('#chatInput');
  const chatSend = chatWidget.querySelector('#chatSend');
  const chatVoice = chatWidget.querySelector('#chatVoice');
  const quickBtns = chatWidget.querySelectorAll('.chat-quick-btn');

  chatToggle.addEventListener('click', () => {
    chatWindow.classList.toggle('open');
    chatToggle.classList.toggle('hidden');
  });

  chatClose.addEventListener('click', () => {
    chatWindow.classList.remove('open');
    chatToggle.classList.remove('hidden');
  });

  const botAnswers = {
    rehab: `⚠️ Я — бот, не врач. Информация носит образовательный характер.\n\nРеабилитация после инсульта — это комплекс мероприятий, которые могут помочь в восстановлении функций: движение, речь, память, бытовые навыки.\n\nПо данным ВОЗ (2024), раннее начало реабилитации может улучшить исход на 30-50%. Общие принципы:\n\n• Нейропластичность — мозг может формировать новые связи при регулярных упражнениях\n• Интенсивность — по рекомендациям AHA/ASA, от 3 часов/день, 5 дней/неделю\n• Мультидисциплинарность — физиотерапия, логопедия, эрготерапия, психология\n\nПрограмму реабилитации назначает врач. На RenovaVia — упражнения на основе протоколов ВОЗ и AHA.\n\nПодробнее: ${rvSiteUrl}/patients`,
    exercises: '⚠️ Я — бот, не врач. Упражнения подбирает невролог с учётом вашего состояния.\n\nПримеры упражнений, которые часто используются на разных этапах:\n\nМоторика рук:\n• Сжимание мячика 3-5 см — одно из первых упражнений\n• Перекладывание предметов — на координацию\n• Эспандер — на силу хвата (от мягкого к жёсткому, по рекомендации врача)\n• Ролик для пальцев — на мелкую моторику\n\nНоги и ходьба:\n• Педальный тренажёр — можно выполнять сидя\n• Ходьба с опорой → постепенный переход к самостоятельной\n• Упражнения на баланс — только с поддержкой\n\nРечь:\n• Артикуляционная гимнастика — «а-о-у-и»\n• Чтение вслух по 10 минут\n• Названия предметов вслух\n\nКогнитивные функции:\n• Таблицы Шульте — на внимание\n• Счёт от 100 назад — на память\n• Заучивание стихов — на вербальную память\n\nПо рекомендациям AHA/ASA — от 3 часов в день, 5 дней в неделю. Обсудите программу с врачом.',
    nutrition: '⚠️ Я — бот, не врач. Диету обсужайте с неврологом и диетологом.\n\nОбщие принципы питания, которые часто рекомендуют после инсульта:\n\nЧто стоит ограничить:\n• Соль — по рекомендациям ВОЗ, не более 5 г/день (1 чайная ложка)\n• Животные жиры — жирное мясо, сливочное масло\n• Сахар — не более 25 г/день\n• Алкоголь — рекомендуется исключить\n\nЧто может быть полезно:\n• Овощи и фрукты — от 400 г/день (рекомендация ВОЗ)\n• Рыба — 2-3 раза в неделю (Омега-3)\n• Цельнозерновые — хлеб, крупы\n• Оливковое масло — как альтернатива сливочному\n\nЕсли есть трудности с глотанием (дисфагия) — это может быть после инсульта, обсудите с врачом:\n• Пища полужидкая — пюре, супы-крем\n• Маленькие порции, чаще\n• Напитки — через соломинку или загустители (по рекомендации логопеда)\n\nДиеты DASH и Средиземноморская часто рекомендуются AHA для профилактики.',
    meds: '⚠️ Я — бот, не врач. Не назначаю и не отменяю лекарства. Любые вопросы о препаратах — только к неврологу.\n\nОбщая информация о группах препаратов, которые часто обсуждаются после инсульта:\n\nПрофилактика повторного ишемического инсульта (назначает врач):\n• Антиагреганты — могут предотвращать образование тромбов\n• Антикоагулянты — могут назначаться при мерцательной аритмии\n• Статины — могут снижать уровень холестерина\n• Гипотензивные — для контроля артериального давления\n\nВосстановление:\n• Ноотропы — эффективность дискуссионна, ВОЗ не рекомендует рутинное применение\n• Ботулотоксин — может применяться при спастичности (назначает врач)\n\n⚠️ Никогда не отменяйте препараты без врача! Даже если кажется, что «всё нормально» — это может быть опасно.',
    psych: '⚠️ Я — бот, не врач. Эмоциональные изменения после инсульта — обсудите с неврологом и психологом.\n\nПосле инсульта эмоциональные изменения встречаются часто — по данным исследований, у 30-50% пациентов. Это может быть связано с поражением участков мозга, а не со «слабохарактерностью».\n\nЧто может проявляться:\n• Снижение мотивации к реабилитации\n• Слёзы без видимой причины, апатия\n• Нежелание есть, общаться\n• Нарушения сна\n\nЧто может помочь (по данным исследований и рекомендациям AHA):\n• Регулярная посильная физическая активность\n• Общение с близкими — даже если речь нарушена\n• Психотерапия — когнитивно-поведенческая терапия (КПТ)\n• Препараты — только если назначил врач (СИОЗС и др.)\n\nРодственникам:\n• Не говорите «хватит грустить» — это не помогает\n• Хвалите за любой, даже малый прогресс\n• Не изолируйте пациента\n\n⚠️ При мыслях о причинении себе вреда — немедленно обратитесь к врачу. Телефон доверия: 8-800-333-44-34.',
    relative: `⚠️ Я — бот, не врач. Информация носит образовательный характер.\n\nОбщие советы, которые часто помогают родственникам пациентов после инсульта:\n\n1. Узнайте у врача тип инсульта (ишемический/геморрагический)\n2. Попросите шкалу NIHSS при выписке — она отражает тяжесть состояния\n3. Реабилитацию стоит начинать как можно раньше — это подтверждается исследованиями ВОЗ\n4. Разговаривайте — даже если пациент не отвечает, он может слышать\n5. Не делайте ВСЁ за пациента — позвольте пробовать, это может помочь восстановлению\n\nУход (обсудите с врачом):\n• Смена положения каждые 2 часа — для профилактики пролежней\n• Контроль давления — 2 раза в день, по рекомендации врача\n• Контроль приёма назначенных препаратов\n• Безопасная среда — поручни, нескользящие коврики\n\nНе забывайте о себе: выгорание опекуна — реальная проблема. Отдых — не эгоизм, а необходимость.\n\nПодробнее: ${rvSiteUrl}/patients`,
    doctor: `Мы приглашаем врачей к сотрудничеству!\n\nЧто предлагает RenovaVia:\n• Размещение вашей авторской книги/методики на платформе\n• 25% от подписок пациентов на ваш контент\n• Дашборд для мониторинга пациентов в реальном времени\n• Назначение программ и корректировка дистанционно\n• Аналитика восстановления по шкалам NIHSS, Rankin, Barthel\n\nФормат:\n• Лицензионный договор — вы сохраняете все права\n• ГПХ или партнёрство — гибкие условия\n\nДля клиник:\n• 3,000₽ единоразово — размещение на карте клиник\n• Информация об услугах и кнопка записи\n• Статистика по пациентам и интеграция — по отдельному договору\n\nПодробнее: ${rvSiteUrl}/doctors или напишите partnership@renovavia.ru`,
    massage: '⚠️ Я — бот, не врач. Массаж и физиотерапию назначает врач — не занимайтесь самолечением.\n\nОбщая информация о массаже и физиотерапии при реабилитации:\n\nМассаж может:\n• Улучшать кровообращение в конечностях\n• Снижать спастичность (повышенный тонус мышц)\n• Помогать профилактике контрактур (ограничение подвижности суставов)\n• Курс обычно 10-20 процедур — определяет врач\n\nФизиотерапия (назначает врач):\n• Магнитотерапия — может снимать боль, улучшать кровообращение\n• Электростимуляция — может активировать мышцы при парезе\n• ИК-прогревание — может расслаблять спастику\n\n⚠️ Массаж и физиотерапию назначает врач. Самолечение может навредить.\n\nНа RenovaVia скоро появятся видео-рекомендации от профессионального массажиста. Следите за обновлениями!',
    equipment: `Каталог оборудования RenovaVia — всё для реабилитации в одном месте:\n\n• Тренажёры для рук и ног — эспандеры, педальные, мячи, ролики\n• Массажёры и физиотерапия — магнитотерапия, ИК-прогрев\n• Средства адаптации — поручни, посуда, коврики, держатели\n• Вспомогательные устройства — ходунки, трости, ортезы\n• Мониторинг — тонометры, пульсоксиметры, фитнес-браслеты\n\n⚠️ Перед покупкой оборудования обсудите с врачом, что подходит именно вам.\n\nЧасть дохода от продаж идёт в благотворительный фонд «Детям».\n\nКаталог: ${rvSiteUrl}/equipment`,
    charity: `Благотворительность — основа ценностей RenovaVia.\n\nФонд «RenovaVia — Детям»:\n• 50% — детские дома для детей-инвалидов (оборудование, адаптация)\n• 30% — реабилитационные центры на периферии\n• 15% — программы адаптации и обучения детей\n• 5% — администрирование фонда\n\nКак это работает:\n• 5% от каждой подписки идёт в фонд\n• 3% от каждой покупки оборудования — в фонд\n• Вы видите свой вклад: «Ваша подписка помогла 3 детям»\n• Ежемесячный публичный отчёт на сайте\n\nМы будем не мы, если не поддержим наших детей и наше будущее.\n\nПодробнее: ${rvSiteUrl}/about#charity`,
    human: `Связаться с нами можно:\n\n• Telegram-бот: @RenovaViaBot — напишите, и мы ответим\n• Email: support@renovavia.ru\n• Форма обратной связи: ${rvSiteUrl}/contacts\n\nМы ответим в течение 24 часов.\n\n⚠️ Экстренная помощь — вызывайте 112. Я — бот, не врач, и не могу помочь в экстренных ситуациях.`,
    howto: `👋 Не знаете с чего начать? Вот простой алгоритм:\n\n🔹 Вы — пациент после инсульта:\n1) Зайдите на ${rvSiteUrl}/register\n2) Выберите «Пациент»\n3) Введите email — придёт письмо для подтверждения\n4) Подтвердите — профиль готов\n5) Вам доступны: поиск услуг, каталог, блог, чат-бот — бесплатно\n6) Для полного доступа — тариф «RenovaVia ФЛАГМАН» 490₽/мес\n7) Полная программа — «RenovaVia ФЛАГМАН» 490₽/мес\n8) Годовой доступ — «RenovaVia ФЛАГМАН годовой» 4 900₽/год (экономия 980₽)\n\n🔹 Вы — родственник/опекун:\n1) Зайдите на ${rvSiteUrl}/register\n2) Выберите «Родственник»\n3) Подтвердите email\n4) Получите инструкции по уходу\n5) Тариф «RenovaVia ФЛАГМАН» 490₽/мес — материалы для родственников, отчёты и инструкции по уходу\n\n🔹 Вы — здоровый человек (профилактика):\n1) Зайдите на ${rvSiteUrl}/register\n2) Выберите «Здоровый человек»\n3) Бесплатно: чек-лист «Что делать при инсульте», калькулятор риска\n4) Тариф «RenovaVia ФЛАГМАН» 490₽/мес — профилактика, упражнения, гимнастика для сосудов, трекер давления\n\n🔹 Вы — врач:\n1) Зайдите на ${rvSiteUrl}/register\n2) Выберите «Врач»\n3) Подтвердите email + укажите лицензию (проверка 24ч)\n4) Получите дашборд пациентов, назначение программ\n\n🔹 Если рядом никого нет — вам поможет волонтёр:\n→ ${rvSiteUrl}/volunteer\n\n⚠️ Пока регистрация в режиме предзаписи — платформа готовится к запуску. Запишитесь, и мы пригласим вас первым!`,
    volunteer: `Волонтёр-социальный работник — для тех, кто остался один.\n\nЕсли после инсульта рядом нет родных и близких — волонтёр поможет:\n\n💊 Доставка лекарств — получит рецепт от врача и привезёт\n🤲 Базовый уход — помощь с едой, сопровождение на приём\n👨‍⚕️ Связь с врачом — организует телемедицинскую консультацию\n📱 Координация — один звонок, и проблема решается\n\nБесплатно для пациентов.\n\nКак обратиться:\n1) Напишите боту: @RenovaViaBot\n2) Или на ${rvSiteUrl}/volunteer\n3) Координатор оценит потребности и назначит волонтёра\n\nХотите стать волонтёром? → ${rvSiteUrl}/volunteer\n\n⚠️ Волонтёр — не врач. Медицинскую помощь оказывает врач через телемедицину. Экстренная помощь — 112.`,
    founder: '💬 Написать основателю RenovaVia:\n\n📱 Telegram-чат: t.me/RenovaViaChat — общайтесь с нами напрямую\n🤖 Telegram-бот: @RenovaViaBot — упражнения, дневник, напоминания\n✉️ Email: support@renovavia.ru\n\nЕмельянов К.А. — сам пациент после инсульта, проходит реабилитацию лично. Создал то, чего не хватило ему и его маме.\n\n🗓 Час основателя — каждое воскресенье 20:00–21:00 МСК:\nВ это время он лично отвечает в чате. В остальные дни — бот и команда. Но каждое сообщение он читает.\n\nО чём можно написать:\n• Ваша история — он понимает как никто\n• Предложение по платформе\n• Вопрос о реабилитации из личного опыта\n• Хотите помочь проекту — волонтёром, партнёром, врачом\n• Просто — сказать спасибо или попросить поддержки\n\n⚠️ Консультацию по лечению даёт врач, не основатель. Для медицинских вопросов → «Связаться с человеком» → врач-невролог.',
    prevention: `⚠️ Я — бот, не врач. Информация носит образовательный характер.\n\nПрофилактика инсульта — это то, что стоит делать ДО того, как случится.\nПо данным ВОЗ, до 80% инсультов можно предотвратить.\n\nРиск-факторы:\n• Высокое давление (>140/90) — #1 причина\n• Курение — удваивает риск\n• Сахарный диабет — увеличивает риск в 2-4 раза\n• Лишний вес, особенно живот\n• Мерцательная аритмия — риск в 5 раз выше\n• Наследственность — если у родителей был инсульт\n\nКакие анализы проходить (обсудите с врачом):\n• Общий анализ крови — ежегодно\n• Липидограмма (холестерин) — ежегодно\n• Глюкоза натощак — ежегодно\n• Коагулограмма — по назначению врача\n• ЭКГ — ежегодно, при аритмии — чаще\n• МРТ/КТ головного мозга — по назначению\n\nНа RenovaVia будет авторский раздел нейрохирурга: какие анализы, как часто, что делать при риске. Тариф «RenovaVia ФЛАГМАН» 490₽/мес — для здоровых людей, которые хотят не допустить.\n\nПодробнее: ${rvSiteUrl}/patients`
  };

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  function addMessage(text, isUser) {
    const quickRow = chatMessages.querySelector('.chat-quick');
    const msg = document.createElement('div');
    msg.className = `chat-msg ${isUser ? 'user' : 'bot'}`;
    const safeText = escapeHtml(text).replace(/\n/g, '<br>');
    msg.innerHTML = `<div class="chat-bubble">${safeText}</div>`;
    if (quickRow) {
      chatMessages.insertBefore(msg, quickRow);
    } else {
      chatMessages.appendChild(msg);
    }
    chatMessages.scrollTop = chatMessages.scrollHeight;
  }

  function handleQuestion(key) {
    const questionText = chatWidget.querySelector(`[data-q="${key}"]`)?.textContent || key;
    addMessage(questionText, true);
    setTimeout(() => {
      addMessage(botAnswers[key] || 'Спасибо за вопрос! Я уточню информацию и вернусь с ответом. А пока напишите нам в Telegram: @renovavia', false);
    }, 600);
  }

  quickBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      if (btn.classList.contains('chat-quick-more')) {
        btn.style.display = 'none';
        chatWidget.querySelectorAll('.chat-quick-secondary').forEach(b => b.classList.add('visible'));
        chatMessages.scrollTop = chatMessages.scrollHeight;
        return;
      }
      handleQuestion(btn.dataset.q);
    });
  });

  function isDiagnosisRequest(text) {
    const t = text.toLowerCase();
    const triggers = [
      'поставьте диагноз', 'мой диагноз', 'какой диагноз', 'диагноз мне',
      'что со мной', 'что у меня', 'чем я болею', 'какая болезнь',
      'назначьте', 'выпишите', 'пропишите', 'что принимать', 'что пить',
      'какую дозу', 'дозировка', 'сколько принимать', 'сколько пить',
      'можно ли мне', 'могу ли я принимать', 'могу ли я пить',
      'подскажите лечение', 'как лечить', 'чем лечить', 'лечение мне',
      'стоит ли принимать', 'стоит ли пить', 'нужно ли мне',
      'заменить препарат', 'отменить препарат', 'заменить лекарство', 'отменить лекарство',
      'лучше принимать', 'какой препарат лучше', 'какое лекарство лучше',
      'что купить в аптеке', 'что заказать',
      'у меня болит', 'у меня немеет', 'у меня кружится', 'у меня давление',
      'у меня температура', 'у меня слабость', 'у меня онемение',
      'онемела рука', 'онемела нога', 'парализовало', 'перестал двигаться',
      'ухудшилось зрение', 'потерял сознание', 'рвота', 'кровотечение',
      'помогите с лечением', 'подберите', 'рекомендуйте препарат', 'рекомендуйте лекарство'
    ];
    return triggers.some(p => t.includes(p));
  }

  const redirectAnswer = '⚠️ Я — бот, не врач. Не ставлю диагнозы и не назначаю лечение.\n\nЭтот вопрос требует консультации со специалистом:\n\n• Онлайн-консультация невролога — 15 мин / 1,000₽ — на платформе после регистрации\n• Telegram: @renovavia — мы направим к врачу\n• Телефон доверия: 8-800-333-44-34\n• Экстренная помощь: 112\n\nПожалуйста, не занимайтесь самолечением — это может быть опасно.';

  const unclearAnswer = '⚠️ Я — бот, не врач. Не совсем понял ваш вопрос.\n\nПопробуйте спросить о:\n• Реабилитации после инсульта\n• Упражнениях для восстановления\n• Питании и диете\n• Психологической поддержке\n• Оборудовании для реабилитации\n• Благотворительности\n\nИли свяжитесь со специалистом:\n• Telegram: @renovavia\n• Email: support@renovavia.ru';

  function matchAnswer(text) {
    const t = text.toLowerCase();
    const keywords = {
      rehab: ['реабилит', 'восстановлен', 'инсульт', 'после инсульта', 'реабилитаци'],
      exercises: ['упражнен', 'гимнастик', 'заняти', 'тренировк', 'моторик', 'ходьб', 'речь', 'логопед', 'когнитив', 'памят', 'вниман'],
      nutrition: ['питан', 'диет', 'еда', 'продукт', 'кушать', 'глотан', 'дисфаг', 'соль', 'холестерин'],
      meds: ['лекарств', 'препарат', 'таблетк', 'аспирин', 'статины', 'давлен', 'антикоагулянт', 'тромб', 'ботулотоксин', 'ноотроп'],
      psych: ['депресс', 'психолог', 'апати', 'тревог', 'настроен', 'слёзы', 'слезы', 'мотивац', 'суицид', 'выгоран'],
      relative: ['родственник', 'уход', 'помощь близк', 'опекун', 'жена', 'муж', 'мама', 'папа', 'близк', 'пролежн'],
      doctor: ['врач', 'сотруднич', 'методик', 'невролог', 'дашборд', 'b2b', 'клиник', 'партнёр'],
      massage: ['массаж', 'физиотерап', 'массажист', 'магнитотер', 'электростимул', 'прогрев', 'спастичност'],
      equipment: ['оборудован', 'тренажёр', 'эспандер', 'ходунк', 'трост', 'ортез', 'тонометр', 'каталог', 'купить'],
      charity: ['благотворительност', 'фонд', 'дети', 'детям', 'детск', 'помощь детям', 'инвалид', 'пожертвован'],
      howto: ['регистраци', 'как начать', 'с чего начать', 'как записаться', 'как подписаться', 'как попасть', 'как зайти', 'как создать', 'как получить', 'предзапись', 'ранний доступ', 'записаться', 'начать', 'как Пользоваться', 'не понимаю', 'не знаю как', 'помогите начать', 'алгоритм', 'инструкция', 'шаг', 'что делать сначала', 'как войти', 'тариф', 'подписка', 'бесплатно', 'сколько стоит', 'цена', 'стоимость'],
      volunteer: ['волонтёр', 'волонтер', 'один', 'одинок', 'бросил', 'бросили', 'нет родных', 'никого нет', 'некому помочь', 'некому', 'соцработник', 'соц. работник', 'доставка лекарств', 'доставить лекарств', 'помощь одинок', 'сопровожден'],
      founder: ['основатель', 'емельянов', 'котямба', 'создатель', 'автор проекта', 'написать основателю', 'лично', 'напрямую'],
      prevention: ['профилактик', 'не допустить', 'предотврат', 'как избежать', 'анализ', 'анализы', 'чекап', 'чек-ап', 'обследован', 'риск инсульт', 'давление', 'фактор риска', 'кровь сдать', 'мрт', 'экг', 'холестерин проверить', 'здоровый', 'проактивн']
    };

    for (const [key, words] of Object.entries(keywords)) {
      for (const w of words) {
        if (t.includes(w)) return key;
      }
    }
    return null;
  }

  function handleUserInput() {
    const text = chatInput.value.trim();
    if (!text) return;
    addMessage(text, true);
    chatInput.value = '';

    if (isDiagnosisRequest(text)) {
      setTimeout(() => { addMessage(redirectAnswer, false); }, 600);
      return;
    }

    const answerKey = matchAnswer(text);
    setTimeout(() => {
      if (answerKey && botAnswers[answerKey]) {
        addMessage(botAnswers[answerKey], false);
      } else {
        addMessage(unclearAnswer, false);
      }
    }, 800);
  }

  chatSend.addEventListener('click', handleUserInput);
  chatInput.addEventListener('keydown', (e) => {
    e.stopPropagation();
    if (e.key === 'Enter') handleUserInput();
  });

  // ========== VOICE INPUT (Web Speech API) ==========
  let isListening = false;
  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

  if (chatVoice && SpeechRecognition) {
    const recognition = new SpeechRecognition();
    recognition.lang = 'ru-RU';
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;
    recognition.continuous = false;

    chatVoice.addEventListener('click', () => {
      if (isListening) {
        recognition.stop();
        return;
      }
      try {
        recognition.start();
        isListening = true;
        chatVoice.style.background = 'var(--red)';
        chatVoice.title = 'Запись... нажмите для остановки';
        chatInput.placeholder = 'Говорите...';
      } catch (e) {
        // already started
      }
    });

    recognition.onresult = (event) => {
      const transcript = event.results[0][0].transcript;
      chatInput.value = transcript;
      handleUserInput();
    };

    recognition.onend = () => {
      isListening = false;
      chatVoice.style.background = 'var(--gold)';
      chatVoice.title = 'Голосовой ввод';
      chatInput.placeholder = 'Напишите или скажите вопрос...';
    };

    recognition.onerror = () => {
      isListening = false;
      chatVoice.style.background = 'var(--gold)';
      chatVoice.title = 'Голосовой ввод';
      chatInput.placeholder = 'Напишите или скажите вопрос...';
    };
  } else if (chatVoice) {
    chatVoice.style.display = 'none';
  }

  // ========== REGISTRATION (SMS + два режима) ==========
  const regForm = document.getElementById('regStep1');
  if (regForm) {
    const stepEls = [1,2,3,4].map(i => document.getElementById('regStep' + i));
    const dots = document.querySelectorAll('.reg-step-dot');

    function showStep(n) {
      stepEls.forEach((el, i) => { if (el) el.classList.toggle('hidden', i + 1 !== n); });
      dots.forEach(dot => {
        const s = parseInt(dot.dataset.step);
        dot.classList.remove('active', 'done');
        if (s === n) dot.classList.add('active');
        else if (s < n) dot.classList.add('done');
      });
    }

    function getMode() {
      const checked = document.querySelector('input[name="mode"]:checked');
      return checked ? checked.value : null;
    }

    document.querySelectorAll('input[name="mode"]').forEach(r => {
      r.addEventListener('change', () => {
        var next = document.getElementById('regNext1');
        if (next) next.disabled = false;
      });
    });

    var regNext1 = document.getElementById('regNext1');
    if (regNext1) {
      regNext1.addEventListener('click', () => { showStep(2); });
    }

    var regPhone = document.getElementById('regPhone');
    var regSendCode = document.getElementById('regSendCode');
    var regCode = document.getElementById('regCode');
    var regVerifyCode = document.getElementById('regVerifyCode');
    var regResendCode = document.getElementById('regResendCode');
    var regBack2 = document.getElementById('regBack2');

    var _smsVerified = false;
    var _smsCode = '';

    function maskPhone(input) {
      if (!input) return;
      input.addEventListener('input', function() {
        var v = input.value.replace(/\D/g, '');
        if (v.length === 0) { input.value = ''; updateSendBtn(); return; }
        if (v[0] === '8') v = '7' + v.slice(1);
        if (v[0] !== '7') v = '7' + v;
        var f = '+7';
        if (v.length > 1) f += ' (' + v.slice(1, 4);
        if (v.length > 4) f += ') ' + v.slice(4, 7);
        if (v.length > 7) f += '-' + v.slice(7, 9);
        if (v.length > 9) f += '-' + v.slice(9, 11);
        input.value = f;
        updateSendBtn();
      });
    }
    maskPhone(regPhone);

    function updateSendBtn() {
      if (!regSendCode) return;
      var phone = regPhone ? regPhone.value.replace(/\D/g, '') : '';
      regSendCode.disabled = phone.length < 10;
    }

    if (regSendCode) {
      regSendCode.addEventListener('click', function() {
        var phone = regPhone ? regPhone.value.replace(/\D/g, '') : '';
        if (phone.length < 10) return;
        phone = '+' + phone;
        regSendCode.disabled = true;
        regSendCode.textContent = 'Отправка...';
        var errEl = document.getElementById('regPhoneError');
        if (errEl) errEl.style.display = 'none';

        fetch('/auth.php?action=send-sms', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': RV_CSRF },
          body: 'phone=' + encodeURIComponent(phone) + '&csrf=' + encodeURIComponent(RV_CSRF)
        }).catch(function() {
          return fetch('https://api.renovavia.ru/auth.php?action=send-sms', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': RV_CSRF },
            body: 'phone=' + encodeURIComponent(phone) + '&csrf=' + encodeURIComponent(RV_CSRF)
          });
        }).then(function(r) { return r.json(); }).then(function(data) {
          regSendCode.disabled = false;
          regSendCode.textContent = 'Отправить код';
          if (data.ok) {
            document.getElementById('regPhoneInput').classList.add('hidden');
            document.getElementById('regCodeInput').classList.remove('hidden');
            if (regCode) regCode.focus();
            _smsVerified = false;
          } else {
            if (errEl) { errEl.textContent = data.error || 'Ошибка отправки'; errEl.style.display = 'block'; }
          }
        }).catch(function() {
          regSendCode.disabled = false;
          regSendCode.textContent = 'Отправить код';
          if (errEl) { errEl.textContent = 'Ошибка соединения'; errEl.style.display = 'block'; }
        });
      });
    }

    if (regCode) {
      regCode.addEventListener('input', function() {
        var v = this.value.replace(/\D/g, '').slice(0, 6);
        this.value = v;
        if (regVerifyCode) regVerifyCode.disabled = v.length !== 6;
      });
    }

    if (regVerifyCode) {
      regVerifyCode.addEventListener('click', function() {
        var code = regCode ? regCode.value : '';
        if (code.length !== 6) return;
        _smsCode = code;
        _smsVerified = true;
        showStep(3);
        setTimeout(checkProfileValid, 100);
      });
    }

    if (regResendCode) {
      regResendCode.addEventListener('click', function() {
        var phone = regPhone ? regPhone.value.replace(/\D/g, '') : '';
        if (phone.length < 10) return;
        phone = '+' + phone;
        regResendCode.disabled = true;
        fetch('/auth.php?action=send-sms', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': RV_CSRF },
          body: 'phone=' + encodeURIComponent(phone) + '&csrf=' + encodeURIComponent(RV_CSRF)
        }).catch(function() {
          return fetch('https://api.renovavia.ru/auth.php?action=send-sms', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': RV_CSRF },
            body: 'phone=' + encodeURIComponent(phone) + '&csrf=' + encodeURIComponent(RV_CSRF)
          });
        }).then(function(r) { return r.json(); }).then(function(data) {
          regResendCode.disabled = false;
          if (data.ok && regCode) { regCode.value = ''; regCode.focus(); }
        }).catch(function() {
          regResendCode.disabled = false;
        });
      });
    }

    if (regBack2) { regBack2.addEventListener('click', function() { showStep(1); }); }

    var regName = document.getElementById('regName');
    var regEmail = document.getElementById('regEmail');
    var regPassword = document.getElementById('regPassword');
    var regPassword2 = document.getElementById('regPassword2');
    var regConsent1 = document.getElementById('regConsent1');
    var regConsent2 = document.getElementById('regConsent2');
    var regNext3 = document.getElementById('regNext3');
    var regBack3 = document.getElementById('regBack3');

    function checkProfileValid() {
      var nameOk = regName && regName.value.trim().length >= 2;
      var passOk = regPassword && regPassword.value.length >= 8;
      var passMatch = regPassword2 && regPassword2.value === (regPassword ? regPassword.value : '');
      var consentOk = regConsent1 && regConsent1.checked && regConsent2 && regConsent2.checked;
      if (regNext3) regNext3.disabled = !(nameOk && passOk && passMatch && consentOk);
    }

    if (regName) regName.addEventListener('input', checkProfileValid);
    if (regPassword) regPassword.addEventListener('input', checkProfileValid);
    if (regPassword2) regPassword2.addEventListener('input', checkProfileValid);
    [regConsent1, regConsent2].forEach(function(el) {
      if (el) { el.addEventListener('change', checkProfileValid); el.addEventListener('click', checkProfileValid); }
    });

    if (regBack3) regBack3.addEventListener('click', function() { showStep(2); });

    if (regNext3) {
      regNext3.addEventListener('click', function() {
        if (regNext3.disabled) return;
        if (!_smsVerified) { showStep(2); return; }

        var pass1 = regPassword ? regPassword.value : '';
        var pass2 = regPassword2 ? regPassword2.value : '';
        if (pass1 !== pass2) {
          var errEl = document.getElementById('regPassError');
          if (errEl) { errEl.textContent = 'Пароли не совпадают'; errEl.style.display = 'block'; }
          return;
        }

        var mode = getMode();
        var phone = regPhone ? regPhone.value.replace(/\D/g, '') : '';
        var fields = {
          mode: mode,
          phone: '+' + phone,
          sms_code: _smsCode,
          name: regName ? regName.value.trim() : '',
          email: regEmail ? regEmail.value.trim() : '',
          password: pass1,
        };

        try {
          var m = location.search.match(/[?&]ref=([a-zA-Z0-9_\-]+)/);
          if (m) { localStorage.setItem('rv_ref', m[1]); fields.ref = m[1]; }
          else { var stored = localStorage.getItem('rv_ref'); if (stored) fields.ref = stored; }
        } catch(e) {}

        regNext3.disabled = true;
        regNext3.textContent = 'Регистрация...';

        var postBody = Object.keys(fields).map(function(k) {
          return encodeURIComponent(k) + '=' + encodeURIComponent(fields[k]);
        }).join('&') + '&csrf=' + encodeURIComponent(RV_CSRF);

        fetch('/auth.php?action=register', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': RV_CSRF },
          body: postBody
        }).catch(function() {
          return fetch('https://api.renovavia.ru/auth.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': RV_CSRF },
            body: postBody
          });
        }).then(function(r) { return r.json(); }).then(function(data) {
          if (data.ok) {
            var names = { recovery: 'Восстановление', healthy: 'Контроль здоровья' };
            var modeDisplay = names[mode] || '—';
            var msg = document.getElementById('regSuccessMsg');
            if (msg) { msg.innerHTML = 'Режим кабинета: <strong>' + escapeHtml(modeDisplay) + '</strong>. Аккаунт создан!'; }
            var cabLink = document.querySelector('#regStep4 .btn-primary');
            if (cabLink) { cabLink.href = mode === 'healthy' ? '/healthy.php' : '/me.php'; }
            try { if (typeof plausible === 'function') plausible('Register'); } catch(e) {}
            showStep(4);
          } else {
            regNext3.disabled = false;
            regNext3.textContent = 'Завершить регистрацию';
            var errEl = document.getElementById('regPassError');
            if (errEl) { errEl.textContent = data.error || 'Ошибка регистрации'; errEl.style.display = 'block'; }
          }
        }).catch(function() {
          regNext3.disabled = false;
          regNext3.textContent = 'Завершить регистрацию';
          var errEl = document.getElementById('regPassError');
          if (errEl) { errEl.textContent = 'Ошибка соединения'; errEl.style.display = 'block'; }
        });
      });
    }
  }

  document.addEventListener('click', function(e) {
    var link = e.target.closest('a');
    if (!link) return;
    var href = link.getAttribute('href') || '';
    if (href.indexOf('tel:') === 0 && typeof plausible === 'function') plausible('Click Phone');
    if (href.indexOf('mailto:') === 0 && typeof plausible === 'function') plausible('Click Email');
  });

  // ========== STROKE COUNTER (РФ, с 01.01.2026) ==========
  const strokeEl = document.getElementById('strokeCounter');
  const strokePlus = document.getElementById('strokePlus');
  if (strokeEl) {
    const start = new Date('2026-01-01T00:00:00+03:00');
    const casesPerYear = 500000;
    const casesPerDay = casesPerYear / 365;
    const casesPerMs = casesPerDay / 86400000;
    let prevTotal = 0;

    function updateStroke() {
      const now = new Date();
      const diff = now - start;
      const total = Math.floor(diff * casesPerMs);
      strokeEl.textContent = total.toLocaleString('ru-RU');
      if (prevTotal && total > prevTotal && strokePlus) {
        strokePlus.classList.remove('flash');
        void strokePlus.offsetWidth;
        strokePlus.classList.add('flash');
      }
      prevTotal = total;
    }
    updateStroke();
    setInterval(updateStroke, 10000);
  }

  // ========== PRE-REGISTRATION COUNTER ==========
  const preRegEl = document.getElementById('preRegCounter');
  if (preRegEl) {
    function animateCounter(el, from, target) {
      let current = from;
      if (from >= target) { el.textContent = target; return; }
      const step = Math.max(1, Math.ceil((target - from) / 30));
      const timer = setInterval(() => {
        current += step;
        if (current >= target) { current = target; clearInterval(timer); }
        el.textContent = current;
      }, 60);
    }
    fetch('/send-prereg.php?count=1&csrf=' + encodeURIComponent(RV_CSRF), { method: 'GET', headers: { 'X-CSRF-Token': RV_CSRF } })
      .then(r => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(data => {
        const serverCount = (data.ok && typeof data.count === 'number') ? data.count : 0;
        if (serverCount > 0) animateCounter(preRegEl, 0, serverCount);
        else preRegEl.textContent = '0';
      })
      .catch(() => {
        let localCount = 0;
        try { localCount = parseInt(localStorage.getItem('rv_prereg_count') || '0', 10); } catch(e) {}
        if (localCount > 0) animateCounter(preRegEl, 0, localCount);
        else preRegEl.textContent = '0';
      });
  }

  var rvToastEl = null;
  var rvToastTimer = null;

  function rvShowToast(html, duration) {
    if (rvToastEl) { rvToastEl.remove(); clearTimeout(rvToastTimer); }
    rvToastEl = document.createElement('div');
    rvToastEl.className = 'rv-toast';
    var wrapper = document.createElement('div');
    wrapper.innerHTML = html;
    var links = wrapper.querySelectorAll('a');
    links.forEach(function(a) { a.href = a.getAttribute('href') || '#'; a.rel = 'noopener'; });
    var closeBtn = wrapper.querySelector('.rv-toast-close');
    if (closeBtn) closeBtn.addEventListener('click', function() { rvHideToast(); });
    rvToastEl.appendChild(wrapper);
    document.body.appendChild(rvToastEl);
    requestAnimationFrame(function() {
    
      requestAnimationFrame(function() {
     rvToastEl.classList.add('visible'); });
    });
    var dur = duration || 5000;
    rvToastTimer = setTimeout(function() {
     rvHideToast(); }, dur);
  }

  function rvHideToast() {
    if (!rvToastEl) return;
    rvToastEl.classList.remove('visible');
    setTimeout(function() {
     if (rvToastEl) { rvToastEl.remove(); rvToastEl = null; } }, 400);
  }

  function rvHasFlagmanSub(sub) {
    if (!sub || !sub.active) return false;
    if (!sub.service || (sub.service !== 'flagman' && sub.service !== 'flagman_year')) return false;
    if (!sub.expires) return false;
    return new Date(sub.expires) > Date.now();
  }

  function rvAddLockBadges() {
    if (rvHasFlagmanSub(window.rvAuth.subscription)) return;
    var cards = document.querySelectorAll('.card');
    cards.forEach(function(card) {
      if (card.querySelector('.rv-lock-badge')) return;
      var hasProtectedLink = card.querySelector('a[href="pricing.html"], a.nav-protected, a[href*="video-consult"], a[href*="diagnostics"], a[href*="vessels-checklist"], a[href*="adaptation"]');
      var isPaidCard = card.classList.contains('gold-border');
      var hasPayBtn = card.querySelector('.rv-pay-btn, a[href*="ali.click"]');
      if ((hasProtectedLink || isPaidCard) && !hasPayBtn) {
        card.style.position = 'relative';
        var badge = document.createElement('a');
        badge.className = 'rv-lock-badge';
        badge.href = 'register.html';
        badge.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> Бесплатно';
        badge.addEventListener('click', function(e) {
          e.preventDefault();
          rvShowToast('<span class="rv-toast-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span><span class="rv-toast-text">Зарегистрируйтесь <strong>бесплатно</strong> — доступ к методикам, дневнику прогресса и AI-рекомендациям<br><a href="register.html">Создать аккаунт</a> · <a href="login.html">Уже есть аккаунт</a></span><button class="rv-toast-close">&times;</button>');
        });
        card.appendChild(badge);
      }
    });
  }

  function rvProtectPaidLinks() {
    if (rvHasFlagmanSub(window.rvAuth.subscription)) return;
    var paidHrefs = ['video-consult.html', 'diagnostics-mrt.html', 'diagnostics-kt.html', 'vessels-checklist.html', 'adaptation.html'];
    document.querySelectorAll('a[href]').forEach(function(a) {
      var href = a.getAttribute('href');
      if (paidHrefs.some(function(h) { return href === h || href === '/' + h; })) {
        if (a.closest('.navbar')) return;
        a.addEventListener('click', function(e) {
          if (rvHasFlagmanSub(window.rvAuth.subscription)) return;
          e.preventDefault();
          rvShowToast('<span class="rv-toast-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span><span class="rv-toast-text">Эта страница доступна после <strong>бесплатной регистрации</strong><br><a href="register.html">Создать аккаунт</a> · <a href="login.html">Войти</a></span><button class="rv-toast-close">&times;</button>');
        });
      }
    });
  }

  document.addEventListener('click', function(e) {
    if (e.target.classList.contains('rv-toast-close')) rvHideToast();
  });

  window.rvAuth = { user: null, subscription: null, checked: false };
  function rvRenderGateOverlay() {
    if (!document.body.classList.contains('rv-protected-page')) return;
    document.querySelectorAll('.rv-gate-overlay').forEach(function(el) { el.remove(); });
    var title = document.body.dataset.gateTitle || 'Доказательная медицина';
    var text = document.body.dataset.gateText || (window.rvAuth.user
      ? 'Выберите подписку — доказательная медицина, дневник прогресса, AI-рекомендации. Поиск услуг — бесплатный.'
      : 'Зарегистрируйтесь и подпишитесь — доказательная медицина, дневник прогресса, AI-рекомендации. Поиск услуг — бесплатный.');
    var regHref = document.body.dataset.gateRegHref || (window.rvAuth.user ? 'pricing.html' : 'register.html');
    var regText = document.body.dataset.gateRegText || (window.rvAuth.user ? 'Подписаться' : 'Начать');
    var loginText = document.body.dataset.gateLoginText || (window.rvAuth.user ? 'Личный кабинет' : 'Уже есть аккаунт');
    var loginHref = window.rvAuth.user ? 'me.php' : 'login.html';
    var ov = document.createElement('div');
    ov.className = 'rv-gate-overlay';
    ov.innerHTML = '<h2>' + escapeHtml(title) + '</h2><p>' + escapeHtml(text) + '</p><a href="' + escapeHtml(regHref) + '" class="rv-gate-reg">' + escapeHtml(regText) + '</a><a href="' + escapeHtml(loginHref) + '" class="rv-gate-login">' + escapeHtml(loginText) + '</a>';
    document.body.appendChild(ov);
  }
  function rvRemoveGateOverlay() {
    document.querySelectorAll('.rv-gate-overlay').forEach(function(el) { el.remove(); });
  }

  fetch('/auth.php?action=me', { credentials: 'same-origin', headers: { 'X-CSRF-Token': RV_CSRF } })
    .then(function(r) {
      if (r.status === 401) return { ok: false, authenticated: false };
      return r.json();
    })
    .then(function(data) {
      window.rvAuth.checked = true;
      window.rvAuth.subscription = data.subscription || null;
      var isSub = rvHasFlagmanSub(window.rvAuth.subscription);
      if (data.ok && data.user) {
        window.rvAuth.user = data.user;
        document.documentElement.classList.add('rv-logged-in');
        if (document.body.classList.contains('rv-protected-page')) {
          document.documentElement.classList.add('rv-access-granted');
        }
        if (isSub) {
          document.documentElement.classList.add('rv-subscribed');
        }
        var navReg = document.querySelector('.nav-register');
        if (navReg) {
          navReg.href = 'me.php';
          navReg.textContent = data.user.name.split(' ')[0];
          navReg.classList.remove('btn-primary');
          navReg.classList.add('btn-outline');
        }
        var navLogin = document.querySelector('.nav-login');
        if (navLogin) { var liL = navLogin.closest('li'); if (liL) liL.style.display = 'none'; }
      } else {
        document.documentElement.classList.add('rv-guest');
      }
      if (!isSub) {
        rvAddLockBadges();
        rvProtectPaidLinks();
        if (document.body.classList.contains('rv-protected-page')) {
          rvRenderGateOverlay();
        }
      } else {
        rvRemoveGateOverlay();
      }
      document.dispatchEvent(new CustomEvent('rvAuthReady', { detail: window.rvAuth }));
    })
    .catch(function() {
      window.rvAuth.checked = true;
      document.documentElement.classList.add('rv-guest');
      rvAddLockBadges();
      rvProtectPaidLinks();
      if (document.body.classList.contains('rv-protected-page')) {
        rvRenderGateOverlay();
      }
      document.dispatchEvent(new CustomEvent('rvAuthReady', { detail: window.rvAuth }));
    });

});
