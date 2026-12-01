<?php /** @var string $h1 @var ?string $pageBody */
$s = Settings::all();
$social = social_links($s);
$waText = '?text=' . rawurlencode('Здравствуйте! Интересует чемодан');
$cards = [['phone', 'Телефон', phone_display($s['phone']), 'tel:' . $s['phone'], 'Звонки ежедневно', 'click_phone']];
foreach ($social as $k => $l) {
    $cards[] = [$k, $l['label'], $l['handle'], $l['url'] . ($k === 'whatsapp' ? $waText : ''), ['whatsapp' => 'Ответим за 15 минут', 'telegram' => 'Пишите в любое время', 'instagram' => 'Новинки и обзоры', 'facebook' => 'Новости магазина'][$k], 'click_' . $k];
}
if ($s['email']) $cards[] = ['mail', 'Email', $s['email'], 'mailto:' . $s['email'], 'Для документов и юрлиц', 'click_email'];
?>
<section class="contacts-hero">
  <div class="wrap">
    <span class="eyebrow">Мы на связи</span>
    <h1><?= e($h1) ?></h1>
    <p class="contacts-hero__lead">Поможем подобрать чемодан под маршрут и авиакомпанию, расскажем о доставке и оплате. <?= e($s['work_hours']) ?>.</p>
    <div class="contacts-hero__cta">
      <a class="btn btn--lg" href="tel:<?= e($s['phone']) ?>" data-goal="click_phone"><?= icon('phone', 20) ?> <?= e(phone_display($s['phone'])) ?></a>
      <?php if (isset($social['whatsapp'])): ?><a class="btn btn--lg btn--wa" href="<?= e($social['whatsapp']['url'] . $waText) ?>" target="_blank" rel="noopener" data-goal="click_whatsapp"><?= icon('whatsapp', 20) ?> Написать в WhatsApp</a><?php endif; ?>
    </div>
  </div>
</section>

<section class="wrap section">
  <div class="contact-cards">
    <?php foreach ($cards as [$ico, $label, $value, $url, $hint, $goal]): $ext = str_starts_with($url, 'http'); ?>
      <a class="contact-card contact-card--<?= e($ico) ?>" href="<?= e($url) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?> data-goal="<?= e($goal) ?>">
        <span class="contact-card__ico"><?= icon($ico, 24) ?></span>
        <span class="contact-card__label"><?= e($label) ?></span>
        <span class="contact-card__value"><?= e($value) ?></span>
        <span class="contact-card__hint"><?= e($hint) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="wrap section contacts-main">
  <div class="contacts-place">
    <div class="contacts-place__info">
      <h2>Адрес и режим работы</h2>
      <p class="contacts-line"><?= icon('pin', 22) ?><span><b>Адрес</b><?= e($s['address']) ?></span></p>
      <p class="contacts-line"><?= icon('clock', 22) ?><span><b>Режим работы</b><?= e($s['work_hours']) ?></span></p>
      <p class="muted"><?= e($s['company_legal']) ?></p>
    </div>
    <?php if (trim($s['address']) !== ''): ?>
    <div class="contacts-map">
      <?php $mapQ = trim(preg_replace(['/ТЦ\s*["«„]?[^"»“,]*["»“]?,?/u', '/,?\s*\d+-?(й|ый|ой)?\s*этаж/u'], '', $s['address']), ' ,'); ?>
      <iframe src="https://yandex.ru/map-widget/v1/?text=<?= rawurlencode($mapQ) ?>&amp;z=16" title="Карта: <?= e($s['address']) ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
    </div>
    <?php endif; ?>
  </div>
  <div class="consult__form contacts-form">
    <h2>Напишите нам</h2>
    <p class="muted">Оставьте телефон — перезвоним в течение 15 минут в рабочее время.</p>
    <?= View::partial('partials/lead_form', ['type' => 'consult', 'formId' => 'contacts', 'button' => 'Отправить', 'withMessage' => true]) ?>
  </div>
</section>
<?php if (trim((string)($pageBody ?? '')) !== ''): ?><section class="wrap section"><?= View::partial('partials/seo_text', ['text' => $pageBody]) ?></section><?php endif; ?>
