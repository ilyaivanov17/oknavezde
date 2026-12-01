(() => {
  const cards = Array.from(document.querySelectorAll('[data-catalog-card]'));
  if (!cards.length) return;

  const search = document.querySelector('#store-catalog-search');
  const filters = Array.from(document.querySelectorAll('[data-category-filter]'));
  const sections = Array.from(document.querySelectorAll('[data-category-section]'));
  const results = document.querySelector('#catalog-results');
  const noResults = document.querySelector('#catalog-no-results');
  const comparison = document.querySelector('#catalog-compare');
  const compareCount = document.querySelector('#catalog-compare-count');
  const compareMessage = document.querySelector('#catalog-compare-message');
  const compareTableWrap = document.querySelector('#catalog-compare-table-wrap');
  const clearButton = document.querySelector('#catalog-compare-clear');
  const checks = Array.from(document.querySelectorAll('.catalog-compare-check'));
  let activeCategory = 'all';

  const selected = () => checks.filter((input) => input.checked);

  function updateFilter() {
    const query = (search?.value || '').trim().toLocaleLowerCase('ru-RU');
    let visible = 0;
    const visibleBySection = new Map();

    cards.forEach((card) => {
      const categoryMatches = activeCategory === 'all' || card.dataset.category === activeCategory;
      const textMatches = !query || card.textContent.toLocaleLowerCase('ru-RU').includes(query);
      const show = categoryMatches && textMatches;
      card.hidden = !show;
      if (show) visible += 1;
      visibleBySection.set(card.dataset.category, (visibleBySection.get(card.dataset.category) || 0) + (show ? 1 : 0));
    });

    sections.forEach((section) => {
      const count = visibleBySection.get(section.dataset.categorySection) || 0;
      section.hidden = activeCategory !== 'all' && section.dataset.categorySection !== activeCategory;
      if (activeCategory === 'all' && count === 0) section.hidden = true;
      const countNode = section.querySelector('[data-category-count]');
      if (countNode) countNode.textContent = String(count);
    });

    if (results) results.textContent = `Показано ${visible} из ${cards.length} позиций`;
    if (noResults) noResults.hidden = visible > 0;
  }

  function buildComparison() {
    const items = selected();
    if (compareCount) compareCount.textContent = `${items.length} / 3`;
    if (!compareTableWrap || !compareMessage) return;
    compareTableWrap.replaceChildren();

    if (!items.length) {
      compareMessage.textContent = 'Отметьте до трёх позиций. Сравнение показывает сведения, которые есть в текущем прайсе.';
      compareTableWrap.hidden = true;
      return;
    }

    compareMessage.textContent = items.length < 2
      ? 'Добавьте ещё одну позицию, чтобы сравнить их рядом.'
      : `Выбрано позиций: ${items.length}. Сравните тип, класс и сведения о фурнитуре.`;

    const table = document.createElement('table');
    table.className = 'catalog-compare-table';
    const thead = document.createElement('thead');
    const headRow = document.createElement('tr');
    const firstHead = document.createElement('th');
    firstHead.scope = 'col';
    firstHead.textContent = 'Параметр';
    headRow.append(firstHead);
    items.forEach((input) => {
      const th = document.createElement('th');
      th.scope = 'col';
      th.textContent = input.dataset.compareName || 'Позиция';
      headRow.append(th);
    });
    thead.append(headRow);
    table.append(thead);

    const tbody = document.createElement('tbody');
    const rows = [
      ['Категория', 'compareCategory'],
      ['Класс', 'compareGrade'],
      ['Фурнитура из прайса', 'compareHardware'],
      ['База расчёта', 'compareBasis'],
    ];
    rows.forEach(([label, property]) => {
      const tr = document.createElement('tr');
      const th = document.createElement('th');
      th.scope = 'row';
      th.textContent = label;
      tr.append(th);
      items.forEach((input) => {
        const td = document.createElement('td');
        td.textContent = input.dataset[property] || 'Не указано';
        tr.append(td);
      });
      tbody.append(tr);
    });
    table.append(tbody);
    compareTableWrap.append(table);
    compareTableWrap.hidden = false;
  }

  filters.forEach((button) => {
    button.addEventListener('click', () => {
      activeCategory = button.dataset.categoryFilter || 'all';
      filters.forEach((item) => {
        const active = item === button;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      updateFilter();
    });
  });

  search?.addEventListener('input', updateFilter);

  checks.forEach((input) => {
    input.addEventListener('change', () => {
      const items = selected();
      if (items.length > 3) {
        input.checked = false;
        if (compareMessage) compareMessage.textContent = 'Можно выбрать не более трёх позиций для сравнения.';
        return;
      }
      if (items.length) comparison?.setAttribute('open', '');
      buildComparison();
    });
  });

  clearButton?.addEventListener('click', () => {
    checks.forEach((input) => { input.checked = false; });
    buildComparison();
  });

  updateFilter();
  buildComparison();
})();
