<?php if (isset($path) && str_starts_with((string)$path, '/admin') && function_exists('admin_logged_in') && admin_logged_in()): ?></div><?php endif; ?></main>
<footer class="footer">
  <div class="shell footer-inner">
    <div class="footer-brand">
      <strong>ОКНАВЕЗДЕ</strong>
      <p>Подбор и продажа пластиковых окон для квартир, домов и балконов в Ярославле и Ярославской области.</p>
      <small>Бесплатная доставка включена в стоимость изделий.</small>
    </div>
    <div class="footer-nav-group">
      <strong>ПОКУПАТЕЛЯМ</strong>
      <div class="footer-links">
        <a href="/shop">Каталог окон</a>
        <a href="/#selection">Рассчитать стоимость</a>
        <a href="/cart">Корзина</a>
        <a href="/profiles">Профильные системы</a>
        <a href="/catalog/apartment">Окна для квартиры</a>
        <a href="/catalog/house">Окна для дома</a>
        <a href="/catalog/balcony">Балконные блоки</a>
      </div>
    </div>
    <div class="footer-nav-group">
      <strong>ИНФОРМАЦИЯ</strong>
      <div class="footer-links">
        <a href="/delivery">Доставка</a>
        <a href="/installation">Монтаж</a>
        <a href="/about">О компании</a>
        <a href="/contacts">Контакты</a>
        <a href="/portfolio">Наши работы</a>
        <a href="/reviews">Отзывы</a>
        <a href="/geography">География продаж</a>
      </div>
    </div>
    <div class="footer-nav-group">
      <strong>ПОЛЕЗНОЕ</strong>
      <div class="footer-links">
        <a href="/blog">Статьи и советы</a>
        <a href="/window-constructor/">Конструктор изделий</a>
        <a href="/window-constructor/estimate.php">Расширенная смета</a>
        <a href="/privacy">Политика конфиденциальности</a>
      </div>
    </div>
  </div>
  <div class="shell footer-bottom">© <?=date('Y')?> ОкнаВезде</div>
</footer>
<script src="/assets/site.js?v=<?=h($assetVersion('assets/site.js'))?>" defer></script></body></html>
