const fs = require('fs');
const path = require('path');

const slug = process.argv[2];
if (!slug) { console.log('Usage: node crosspost.js <slug>'); process.exit(1); }

const src = path.join(__dirname, slug + '.json');
if (!fs.existsSync(src)) { console.log('File not found:', src); process.exit(1); }

const article = JSON.parse(fs.readFileSync(src, 'utf8'));

const siteRoot = path.join(__dirname, '..');
const blogFile = path.join(siteRoot, 'blog-' + slug + '.html');

const today = new Date().toISOString().slice(0, 10);
const dateRu = new Date().toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' });

// ========== SITE HTML ==========
const siteHtml = `<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <meta property="og:site_name" content="RenovaVia">
    <meta property="og:type" content="article">
    <meta property="og:locale" content="ru_RU">
    <meta property="og:title" content="${article.title}">
    <meta property="og:description" content="${article.description}">
    <meta property="og:url" content="https://renovavia.ru/blog-${slug}.html">
    <meta property="og:image" content="https://renovavia.ru/og-banner.png">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="${article.title}">
    <meta name="twitter:description" content="${article.description}">
    <link rel="canonical" href="https://renovavia.ru/blog-${slug}.html">
    <title>${article.title} — RenovaVia</title>
    <meta name="description" content="${article.description}">
    <link rel="icon" type="image/svg+xml" href="favicon.svg" sizes="any">
    <link rel="icon" type="image/png" sizes="16x16" href="favicon-16.png">
    <link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png">
    <link rel="icon" type="image/png" sizes="48x48" href="favicon-48.png">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="manifest" href="site.webmanifest">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Merriweather:wght@400;700;900&display=swap">
    <link rel="preload" href="style.css" as="style">
    <link rel="stylesheet" href="style.css">
    <script src="translations.js?v=4" defer></script>
    <script src="main.js?v=14" defer></script>
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "Article",
          "headline": "${article.title}",
          "datePublished": "${today}",
          "author": {"@type": "Organization", "name": "RenovaVia"},
          "publisher": {"@type": "Organization", "name": "RenovaVia", "url": "https://renovavia.ru"},
          "url": "https://renovavia.ru/blog-${slug}.html",
          "description": "${article.description}"
        },
        {
          "@type": "BreadcrumbList",
          "itemListElement": [
            {"@type": "ListItem", "position": 1, "name": "Главная", "item": "https://renovavia.ru/"},
            {"@type": "ListItem", "position": 2, "name": "Блог", "item": "https://renovavia.ru/blog.html"},
            {"@type": "ListItem", "position": 3, "name": "${article.title}", "item": "https://renovavia.ru/blog-${slug}.html"}
          ]
        }
      ]
    }
    </script>
<script>function loadAnalytics(){if(window._rvAnalyticsLoaded)return;window._rvAnalyticsLoaded=true;window.ym=window.ym||function(){(ym.a=ym.a||[]).push(arguments)};var s=document.createElement('script');s.src='https://mc.yandex.ru/metrika/tag.js?id=109107197';s.async=true;document.head.appendChild(s);if(window.ym){ym(109107197,'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:false});}}var rvConsent=null;try{rvConsent=JSON.parse(localStorage.getItem('rv_consent')||'null')}catch(e){}if(rvConsent&&rvConsent.analytics){loadAnalytics()}</script>
</head>
<body>
<a class="skip-link" href="#main-content">Перейти к основному содержанию</a>

<nav class="navbar">
    <div class="container">
        <a class="logo" href="index.html">
            <img src="favicon.svg" alt="RenovaVia" class="logo-icon-img">
            RenovaVia
        </a>
        <ul class="nav-links" id="navLinks">
            <li><a href="index.html" data-i18n="nav.main">Главная</a></li>
            <li><a href="about.html" data-i18n="nav.about">Проект</a></li><li><a href="about.html#charity" data-i18n="nav.charity">Благотворительность</a></li>
            <li><a href="patients.html" data-i18n="nav.patients">Пациентам</a></li>
            <li><a href="volunteer.html" data-i18n="nav.volunteer">Волонтёр</a></li>
            <li><a href="doctors.html" data-i18n="nav.doctors">Врачам</a></li><li><a href="rehab-centers.html" data-i18n="nav.rehab">Центры</a></li>
            <li><a href="equipment.html" data-i18n="nav.equipment">Оборудование</a></li><li><a href="services.html" data-i18n="nav.services">Услуги</a></li><li><a href="research.html" data-i18n="nav.research">Исследования</a></li>
            <li><a href="blog.html" data-i18n="nav.blog">Блог</a></li>
            <li><a href="contacts.html" data-i18n="nav.contacts">Контакты</a></li><li><a href="register.html" class="btn btn-primary nav-register" data-i18n="nav.register">Предзапись</a></li>
            <li class="nav-lang"><button class="theme-toggle" id="themeToggle" aria-label="Переключить тему" title="Светлая / тёмная тема"><span class="theme-icon-light">&#9788;</span><span class="theme-icon-dark">&#9790;</span></button><div class="lang-switch"><button class="lang-btn active" data-lang="ru">RU</button><button class="lang-btn" data-lang="en">EN</button></div></li>
        </ul>
        <div class="nav-burger" role="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="navLinks" tabindex="0">
            <span></span><span></span><span></span>
        </div>
    </div>
</nav>
<main id="main-content">

<header class="page-header">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Хлебные крошки"><ol><li><a href="index.html">Главная</a></li><li><a href="blog.html">Блог</a></li><li><span>${article.title}</span></li></ol></nav>
        <h1>${article.title}</h1>
        <p>${article.description}</p>
        <time class="article-date" datetime="${today}">${dateRu}</time>
    </div>
</header>

<section class="section">
    <div class="container" style="max-width:780px">
        <div class="legal-text">

${article.body}

            <h2>Источники</h2>
            <ul>
${article.sources.map(s => '                <li>' + s + '</li>').join('\n')}
            </ul>

            <p><strong>Дисклеймер:</strong> Эта статья носит информационный характер и не является медицинской рекомендацией. Консультируйтесь с неврологом.</p>

        </div>
        <div style="margin-top:32px">
            <a href="blog.html">← Все статьи в блоге</a>
        </div>
    </div>
</section>

</main>
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a class="logo" href="index.html">
                    <div class="logo-icon">RV</div>
                    RenovaVia
                </a>
                <p>Площадка для поиска услуг, центров реабилитации и методик врачей после инсульта. Безопасность и честность — наш приоритет.</p>
            </div>
            <div class="footer-col">
                <h4>Платформа</h4>
                <ul>
                    <li><a href="patients.html">Пациентам</a></li>
                    <li><a href="volunteer.html">Волонтёр</a></li>
                    <li><a href="doctors.html">Врачам</a></li><li><a href="rehab-centers.html">Центры</a></li>
                    <li><a href="equipment.html">Оборудование</a></li>
                    <li><a href="services.html">Услуги</a></li>
                    <li><a href="blog.html">Блог</a></li>
                    <li><a href="research.html" data-i18n="nav.research">Исследования</a></li>
                    <li><a href="about.html">Проект</a></li>
                    <li><a href="about.html#charity" data-i18n="nav.charity">Благотворительность</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Ресурсы</h4>
                <ul>
                    <li><a href="research.html#who">Протоколы ВОЗ</a></li>
                    <li><a href="research.html#aha">Руководства AHA</a></li>
                    <li><a href="research.html#cochrane">Обзоры Cochrane</a></li>
                    <li><a href="patients.html#faq">Вопросы и ответы</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Контакты</h4>
                <ul>
                    <li><a href="contacts.html">Связаться с нами</a></li>
                    <li><a href="mailto:info@renovavia.ru">info@renovavia.ru</a></li>
                    <li><a href="https://t.me/RenovaVia" target="_blank" rel="noopener">Telegram</a></li>
                    <li><a href="privacy.html">Политика конфиденциальности</a></li>
                    <li><a href="terms.html">Условия использования</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; 2026 RenovaVia. Все права защищены.</span>
            <span>Проект не является медицинским изделием. Консультации с врачом обязательны.</span>
        </div>
    </div>
</footer>

<button class="a11y-toggle" id="a11yToggle" aria-label="Настройки доступности" aria-expanded="false" title="Размер шрифта, чтение вслух, горячие клавиши (?)">♿<span class="a11y-badge">?</span></button>
<div class="a11y-bar" id="a11yBar" role="toolbar" aria-label="Настройки доступности">
    <span class="a11y-label">Шрифт:</span>
    <button class="a11y-btn a11y-font-btn" data-size="">A</button>
    <button class="a11y-btn a11y-font-btn" data-size="font-sm">A+</button>
    <button class="a11y-btn a11y-font-btn" data-size="font-lg">A++</button>
    <button class="a11y-btn a11y-font-btn" data-size="font-xl">A+++</button>
    <div class="a11y-divider"></div>
    <button class="a11y-btn a11y-btn-speak" id="a11ySpeak">🔊 Вслух</button>
    <div class="a11y-divider"></div>
    <button class="a11y-btn a11y-btn-autoscroll" id="a11yAutoscroll" title="Автоскролл — нажать ещё раз чтобы остановить">▶ Авто</button>
</div>
<div class="cookie-banner" id="cookieBanner" role="dialog" aria-label="Согласие на использование файлов cookie">
    <div class="cookie-banner-inner">
        <div class="cookie-banner-text">Мы используем файлы cookie для работы сайта и улучшения сервиса. Необходимые cookie обеспечивают работоспособность платформы. Аналитические cookie помогают понять, как вы используете сайт. Вы можете принять все, отклонить или настроить. <a href="privacy.html#cookies">Подробнее в Политике конфиденциальности</a>.</div>
        <div class="cookie-banner-actions">
            <button class="cookie-btn cookie-btn-accept">Принять все</button>
            <button class="cookie-btn cookie-btn-reject">Только необходимые</button>
            <button class="cookie-btn cookie-btn-settings">Настроить</button>
        </div>
        <div class="cookie-settings">
            <div class="cookie-setting-row">
                <div class="cookie-setting-info">
                    <h4>Необходимые</h4>
                    <p>Для работы сайта: сессия, авторизация, безопасность. Не могут быть отключены.</p>
                </div>
                <label class="cookie-toggle"><input type="checkbox" id="cookieNecessary" checked disabled><span class="cookie-toggle-track"></span></label>
            </div>
            <div class="cookie-setting-row">
                <div class="cookie-setting-info">
                    <h4>Аналитические</h4>
                    <p>Яндекс.Метрика: посещаемость, поведение, улучшение платформы. Данные обезличены.</p>
                </div>
                <label class="cookie-toggle"><input type="checkbox" id="cookieAnalytics"><span class="cookie-toggle-track"></span></label>
            </div>
            <div class="cookie-setting-row">
                <div class="cookie-setting-info">
                    <h4>Функциональные</h4>
                    <p>Предпочтения: язык, чат, тема. Улучшают удобство использования.</p>
                </div>
                <label class="cookie-toggle"><input type="checkbox" id="cookieFunctional"><span class="cookie-toggle-track"></span></label>
            </div>
            <div class="cookie-banner-actions" style="margin-top:14px">
                <button class="cookie-btn cookie-btn-accept cookie-btn-save">Сохранить настройки</button>
            </div>
        </div>
    </div>
</div>
</body>
</html>`;

fs.writeFileSync(blogFile, siteHtml, 'utf8');

// ========== DZEN TEXT ==========
function htmlToPlain(html) {
    let text = html;
    text = text.replace(/<h2[^>]*>(.*?)<\/h2>/gi, '\n\n$1\n');
    text = text.replace(/<h3[^>]*>(.*?)<\/h3>/gi, '\n\n$1\n');
    text = text.replace(/<strong>(.*?)<\/strong>/gi, '**$1**');
    text = text.replace(/<em>(.*?)<\/em>/gi, '_$1_');
    text = text.replace(/<li[^>]*>(.*?)<\/li>/gi, '• $1');
    text = text.replace(/<br\s*\/?>/gi, '\n');
    text = text.replace(/<p[^>]*>(.*?)<\/p>/gi, '$1\n\n');
    text = text.replace(/<a[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/gi, '$2 ($1)');
    text = text.replace(/<[^>]+>/g, '');
    text = text.replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#(\d+);/g, (m, c) => String.fromCharCode(c));
    text = text.replace(/\n{3,}/g, '\n\n').trim();
    return text;
}

const dzenText = `${article.title}\n\n${htmlToPlain(article.body)}\n\nИсточники:\n${article.sources.map(s => '• ' + s).join('\n')}\n\n---\nДисклеймер: статья носит информационный характер. Консультируйтесь с неврологом.\n\nПредзапись на RenovaVia: https://renovavia.ru/register\nTelegram: https://t.me/RenovaVia`;

const dzenFile = path.join(__dirname, 'output', slug + '-dzen.txt');
const vkFile = path.join(__dirname, 'output', slug + '-vk.txt');
const outputDir = path.join(__dirname, 'output');
if (!fs.existsSync(outputDir)) fs.mkdirSync(outputDir, { recursive: true });

fs.writeFileSync(dzenFile, dzenText, 'utf8');

// ========== VK POST ==========
const vkText = `${article.title}\n\n${htmlToPlain(article.body).slice(0, 900)}...\n\nЧитать полностью: https://renovavia.ru/blog-${slug}.html\n\n#инсульт #реабилитация #нейропластичность #RenovaVia #восстановление`;

fs.writeFileSync(vkFile, vkText, 'utf8');

console.log('Generated:');
console.log('  Site:', blogFile);
console.log('  Dzen:', dzenFile);
console.log('  VK:', vkFile);
