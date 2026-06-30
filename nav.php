<?php
$currentPage = basename($_SERVER['REQUEST_URI'] ?? '');
?><li><a href="patients.html" data-i18n="nav.patients"<?=$currentPage==='patients.html'||$currentPage==='patients.php'?' class="active"':''?>>Пациентам</a></li>
<li><a href="doctors.html" class="nav-doctors-link" data-i18n="nav.doctors">Специалистам</a></li>
<li><a href="rehab-centers.html" data-i18n="nav.rehab">Центры</a></li>
<li class="nav-more"><button class="nav-more-btn" aria-expanded="false">Ещё ▾</button>
    <ul class="nav-dropdown">
        <li><a href="services.html">Услуги</a></li>
        <li><a href="equipment.html">Оборудование</a></li>
        <li><a href="video-consult.html" class="nav-protected">Видеосвязь</a></li>
        <li><a href="research.html">Исследования</a></li>
        <li><a href="blog.html">Блог</a></li>
        <li><a href="about.html">О проекте</a></li>
        <li><a href="about.html#charity">Благотворительность</a></li>
        <li><a href="volunteer.html">Волонтёр</a></li>
        <li><a href="clinics.html" class="nav-clinics-link">Клиникам</a></li>
        <li><a href="contacts.html">Контакты</a></li>
    </ul>
</li>
<li><a href="/auth.php?action=login-form" class="btn btn-outline nav-login nav-guest-only" style="margin-right:4px">Войти</a></li>
<li><a href="register.html" class="btn btn-primary nav-register nav-guest-only">Регистрация</a></li>
<li class="nav-lang"><button class="theme-toggle" id="themeToggle" aria-label="Переключить тему" title="Светлая / тёмная тема"><span class="theme-icon-light">&#9788;</span><span class="theme-icon-dark">&#9790;</span></button></li>
