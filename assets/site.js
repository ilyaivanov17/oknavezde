(() => {
  let catalog = null;
  let markups = null;
  let options = null;
  const $ = (selector) => document.querySelector(selector);
  const form = $('#lead-form');
  const menuButton = $('.mobile-menu-button');
  const mobileNav = $('#mobile-navigation');
  if (menuButton && mobileNav) {
    const setMenuOpen = (open) => {
      mobileNav.classList.toggle('is-open', open);
      menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        const firstLink = mobileNav.querySelector('a');
        if (firstLink) firstLink.focus();
      } else {
        menuButton.focus();
      }
    };
    menuButton.addEventListener('click', () => {
      setMenuOpen(menuButton.getAttribute('aria-expanded') !== 'true');
    });
    mobileNav.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        mobileNav.classList.remove('is-open');
        menuButton.setAttribute('aria-expanded', 'false');
      });
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && mobileNav.classList.contains('is-open')) setMenuOpen(false);
    });
    document.addEventListener('click', (event) => {
      if (mobileNav.classList.contains('is-open')
        && !mobileNav.contains(event.target)
        && !menuButton.contains(event.target)) setMenuOpen(false);
    });
  }
  if (!form) return;

  const type = $('#construction');
  const product = $('#product');
  const hardware = $('#hardware');
  const grade = $('#grade');
  const estimate = $('#estimate');
  const fmt = (n) => new Intl.NumberFormat('ru-RU', {
    style: 'currency', currency: 'RUB', maximumFractionDigits: 0,
  }).format(n);

  async function load() {
    try {
      const response = await fetch('/api/prices.php', { cache: 'no-store' });
      if (!response.ok) throw new Error('Price API unavailable');
      const data = await response.json();
      catalog = data.catalog;
      markups = data.markup;
      options = data.options;
      refresh();
      renderWindow();
    } catch (error) {
      if (estimate) estimate.textContent = 'Стоимость уточнит менеджер';
      const finalEstimate = $('#estimate-final');
      if (finalEstimate) finalEstimate.textContent = 'Стоимость уточнит менеджер';
    }
  }

  function rows() {
    return catalog?.[type.value] || [];
  }

  function refresh() {
    if (!catalog) return;
    const current = product.value;
    product.innerHTML = '';
    rows().filter((row) => !grade.value || row.grade === grade.value).forEach((row) => {
      const option = document.createElement('option');
      option.value = row.id;
      option.textContent = `${row.name} · ${row.grade}`;
      product.append(option);
    });
    if ([...product.options].some((option) => option.value === current)) product.value = current;
    syncHardware();
    calc();
  }

  function syncHardware() {
    const category = type.value;
    $('#hardware-wrap').hidden = category === 'blind' || category === 'balcony';
    if (category !== 'blind' && category !== 'balcony') {
      const selectedProduct = rows().find((row) => row.id === product.value);
      const available = Object.keys(selectedProduct?.hardwarePrices || {});
      const previous = hardware.value;
      hardware.innerHTML = '';
      available.forEach((value) => {
        const option = document.createElement('option');
        option.value = value;
        option.textContent = value;
        hardware.append(option);
      });
      if (available.includes(previous)) hardware.value = previous;
    }
  }

  // Расчёт повторяет серверную формулу: базовая цена каталога (уже розничная),
  // коэффициенты створок и наценки за стеклопакет/ламинацию из опций.
  function calc() {
    if (!catalog) return;
    const breakdowns = [$('#estimate-breakdown'), $('#estimate-breakdown-final')].filter(Boolean);
    const estimateFinal = $('#estimate-final');
    const setPrice = (value) => {
      if (estimate) estimate.textContent = value;
      if (estimateFinal) estimateFinal.textContent = value;
    };
    const showBreakdown = (lines) => {
      breakdowns.forEach((breakdown) => {
        breakdown.replaceChildren();
        lines.forEach((line) => {
          const item = document.createElement('span');
          item.textContent = line;
          breakdown.append(item);
        });
      });
    };
    const category = type.value;
    const selectedProduct = rows().find((row) => row.id === product.value);
    if (!selectedProduct) {
      setPrice('Выберите комплектацию');
      showBreakdown(['Выберите доступную профильную систему и класс.']);
      return;
    }
    const width = Number(form.elements.namedItem('width')?.value || 0);
    const height = Number(form.elements.namedItem('height')?.value || 0);
    const quantity = Number(form.elements.namedItem('quantity')?.value || 0);
    if (!Number.isInteger(width) || width < 300 || width > 6000 ||
        !Number.isInteger(height) || height < 300 || height > 3500 ||
        !Number.isInteger(quantity) || quantity < 1 || quantity > 20) {
      setPrice('Проверьте размеры');
      showBreakdown([
        'Ширина: от 300 до 6000 мм.',
        'Высота: от 300 до 3500 мм.',
        'Количество: от 1 до 20 конструкций.',
      ]);
      return;
    }
    let retailPerM2 = 0;
    let area = 1;
    let isArea = true;
    let sashFactor = 1;
    let glassSurcharge = 0;
    let finishSurcharge = 0;
    if (category === 'single' || category === 'double') {
      retailPerM2 = Number(selectedProduct.hardwarePrices?.[hardware.value] || 0);
      area = (width * height) / 1e6;
      const sash = form.elements.namedItem('sashCount')?.value || 'two';
      sashFactor = sash === 'one'
        ? Number(options?.sash_factor_one ?? 0.85)
        : sash === 'three'
          ? Number(options?.sash_factor_three ?? 1.15)
          : Number(options?.sash_factor_two ?? 1.0);
      retailPerM2 *= sashFactor;
    } else if (category === 'blind') {
      retailPerM2 = Number(selectedProduct.pricePerSqm || 0);
      area = (width * height) / 1e6;
    } else {
      retailPerM2 = Number(selectedProduct.pricePerUnit || 0);
      isArea = false;
    }
    if (isArea) {
      const glass = form.elements.namedItem('glass')?.value || 'single';
      if (glass === 'double') {
        glassSurcharge = Number(options?.glass_double_surcharge ?? 800);
        retailPerM2 += glassSurcharge;
      }
      const finish = form.elements.namedItem('profileFinishCategory')?.value || 'none';
      if (finish === 'one-side') {
        finishSurcharge = Number(options?.lamination_one_surcharge ?? 2100);
        retailPerM2 += finishSurcharge;
      } else if (finish === 'two-sides') {
        finishSurcharge = Number(options?.lamination_two_surcharge ?? 3900);
        retailPerM2 += finishSurcharge;
      }
    }
    const total = Math.round(retailPerM2 * area) * quantity;
    if (!(total > 0) || !Number.isFinite(total)) {
      setPrice('Уточнит менеджер');
      showBreakdown(['Не удалось получить цену из текущего прайса.']);
      return;
    }
    setPrice(fmt(total));
    const areaLabel = isArea ? `${area.toLocaleString('ru-RU', { maximumFractionDigits: 3 })} м²` : 'цена за комплект';
    const lines = [
      `Конструкция: ${category === 'single' ? 'одностворчатое окно' : category === 'double' ? 'двухстворчатое окно' : category === 'blind' ? 'глухое окно' : 'балконный блок'}.`,
      `Размер: ${width} × ${height} мм · ${areaLabel}.`,
    ];
    if (category === 'single' || category === 'double') {
      lines.push(`Фурнитура: ${hardware.value || 'не выбрана'}.`);
      lines.push(`Коэффициент створок: ×${sashFactor.toLocaleString('ru-RU', { maximumFractionDigits: 2 })}.`);
    }
    if (isArea) {
      if (glassSurcharge) lines.push(`Доплата за стеклопакет: ${fmt(glassSurcharge)} за м².`);
      if (finishSurcharge) lines.push(`Доплата за ламинацию: ${fmt(finishSurcharge)} за м².`);
    }
    lines.push(`Количество: ${quantity}.`);
    lines.push(`Предварительно за всё: ${fmt(total)}.`);
    showBreakdown(lines);
  }

  function renderWindow() {
    const svg = $('#window-visual');
    if (!svg) return;
    const frameColors = {
      white: '#e8e7e0', anthracite: '#414846', brown: '#765947', wood: '#9a7958',
    };
    let frame = frameColors[$('#frame-color')?.value] || frameColors.white;
    const finish = $('#profile-finish-category')?.value || 'none';
    if (finish !== 'none') frame = '#8a6a4a'; // ламинация — тёплый древесный оттенок
    const glass = $('#glass')?.value || 'single';
    const countValues = { one: 1, two: 2, three: 3 };
    const count = countValues[$('#sash-count')?.value] || 2;
    const opening = $('#opening-style')?.value || 'tilt-right';
    const selectedProduct = rows().find((row) => row.id === product.value);
    if ($('#window-brand')) $('#window-brand').textContent = selectedProduct?.name || 'Профильная система';
    if ($('#window-spec')) {
      const glassLabel = glass === 'double' ? 'двухкамерный' : 'однокамерный';
      const finishLabel = finish === 'two-sides' ? 'ламинация: две стороны' : finish === 'one-side' ? 'ламинация: одна сторона' : 'без ламинации';
      $('#window-spec').textContent = `Стеклопакет: ${glassLabel} · ${finishLabel}`;
    }
    const outerX = 25, outerY = 16, outerW = 310, outerH = 190;
    const inset = 14, gap = 5;
    const sashW = (outerW - inset * 2 - gap * (count - 1)) / count;
    let parts = `<rect x="${outerX}" y="${outerY}" width="${outerW}" height="${outerH}" rx="2" fill="${frame}" stroke="#8d918b" stroke-width="2"/>`;
    for (let index = 0; index < count; index += 1) {
      const x = outerX + inset + index * (sashW + gap);
      const y = outerY + inset;
      const w = sashW;
      const h = outerH - inset * 2;
      parts += `<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="#dce8e7" stroke="#aeb9b5" stroke-width="2"/>`;
      parts += `<path d="M${x + w / 2} ${y + 4}V${y + h - 4}" stroke="#f8fbf9" stroke-width="2" opacity=".65"/>`;
      if (index === count - 1 && opening !== 'fixed') {
        const directionLeft = opening.includes('left');
        const startX = directionLeft ? x + w * 0.72 : x + w * 0.28;
        const endX = directionLeft ? x + w * 0.28 : x + w * 0.72;
        const midY = y + h * 0.52;
        const arrow = `<path d="M${startX} ${midY} L${endX} ${midY}" stroke="#987b4d" stroke-width="4" stroke-linecap="round"/><path d="M${endX + (directionLeft ? 8 : -8)} ${midY - 7} L${endX} ${midY} L${endX + (directionLeft ? 8 : -8)} ${midY + 7}" fill="none" stroke="#987b4d" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>`;
        parts += arrow;
      }
      if (index === count - 1 && (opening.startsWith('tilt') || opening.includes('tilt'))) {
        parts += `<path d="M${x + 8} ${y + 9} L${x + w - 8} ${y + h - 9}" stroke="#987b4d" stroke-width="2" stroke-dasharray="5 5" opacity=".7"/>`;
      }
    }
    parts += `<rect x="18" y="207" width="324" height="7" fill="#c5c1b6"/>`;
    svg.innerHTML = parts;
  }

  type.addEventListener('change', refresh);
  product.addEventListener('change', () => { syncHardware(); calc(); });
  hardware.addEventListener('change', calc);
  grade.addEventListener('change', refresh);
  ['#sash-count', '#opening-style', '#frame-color', '#profile-finish-category', '#glass'].forEach((selector) => {
    $(selector)?.addEventListener('change', () => { renderWindow(); calc(); });
  });
  form.querySelectorAll('input[name="width"], input[name="height"], input[name="quantity"]').forEach((input) => {
    input.addEventListener('input', calc);
  });

  // 3D-поворот схемы окна (CSS-трансформация на SVG).
  let rotation = 0;
  document.querySelectorAll('.window-rotate-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      rotation = Math.max(-60, Math.min(60, rotation + Number(btn.dataset.rot || 0)));
      const svg = $('#window-visual');
      if (svg) svg.style.transform = `rotateY(${rotation}deg)`;
    });
  });

  // Многошаговый квиз: пошаговая навигация. Названия полей и серверная
  // логика /api/lead.php не меняются — меняется только подача формы.
  const steps = [...form.querySelectorAll('.quiz-step')];
  let resetQuiz = () => {};
  if (steps.length > 1) {
    const progressFill = $('#quiz-progress-fill');
    const progressLabel = $('#quiz-progress-label');
    const prevBtn = $('#quiz-prev');
    const nextBtn = $('#quiz-next');
    const titles = steps.map((s) => (s.querySelector('legend')?.textContent || '').trim());
    let current = 0;

    const showStep = (requestedIndex) => {
      const index = Math.max(0, Math.min(steps.length - 1, requestedIndex));
      current = index;
      steps.forEach((s, i) => s.classList.toggle('is-active', i === index));
      if (prevBtn) prevBtn.hidden = index === 0;
      if (nextBtn) nextBtn.hidden = index >= steps.length - 1;
      if (progressFill) progressFill.style.width = `${((index + 1) / steps.length) * 100}%`;
      if (progressLabel) progressLabel.textContent = `Шаг ${index + 1} из ${steps.length}${titles[index] ? ' — ' + titles[index] : ''}`;
    };

    const validateStep = (step) => {
      let valid = true;
      step.querySelectorAll('input[required], select[required], textarea[required]').forEach((el) => {
        if (!el.checkValidity()) { el.reportValidity(); valid = false; }
      });
      return valid;
    };

    resetQuiz = () => { current = 0; showStep(0); };

    nextBtn?.addEventListener('click', () => {
      if (validateStep(steps[current]) && current < steps.length - 1) {
        showStep(current + 1);
        window.scrollTo({ top: form.getBoundingClientRect().top + window.scrollY - 16, behavior: 'smooth' });
      }
    });
    prevBtn?.addEventListener('click', () => { current = Math.max(0, current - 1); showStep(current); });
    showStep(0);
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const result = $('#form-result');
    const button = form.querySelector('button[type=submit]');
    result.textContent = 'Отправляем запрос…';
    button.disabled = true;
    const data = new FormData(form);
    const selectedProduct = rows().find((row) => row.id === product.value);
    const body = {
      name: data.get('name'),
      phone: data.get('phone'),
      city: data.get('city'),
      comment: data.get('comment'),
      consent: data.get('consent') === '1',
      website: data.get('website'),
      specification: {
        construction: type.value,
        productId: product.value,
        balconyOptionId: product.value,
        grade: selectedProduct?.grade || grade.value,
        hardware: ['single', 'double'].includes(type.value) ? hardware.value : '',
        width: Number(data.get('width')),
        height: Number(data.get('height')),
        doorWidth: 700,
        doorHeight: 2100,
        quantity: Number(data.get('quantity')),
        glassPriority: 'no_preference',
        sashCount: data.get('sashCount') || 'two',
        openingStyle: data.get('openingStyle') || 'tilt-right',
        frameColor: data.get('frameColor') || 'white',
        profileFinishCategory: data.get('profileFinishCategory') || 'none',
        profileFinishId: data.get('profileFinishId') || '',
        sillColor: data.get('sillColor') || 'white',
        glass: data.get('glass') || 'single',
        addOns: data.getAll('addOns'),
      },
    };

    try {
      const response = await fetch('/api/lead.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
      });
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.message || 'Проверьте заполнение формы');
      const finalPrice = Number(payload.retailTotal);
      result.textContent = `Спасибо! Запрос принят. Номер заявки: ${payload.leadId}` + (Number.isFinite(finalPrice) && finalPrice > 0 ? ` · предварительная стоимость: ${fmt(finalPrice)}` : ' · стоимость подтвердит менеджер');
      form.reset();
      resetQuiz();
      renderWindow();
      refresh();
    } catch (error) {
      result.textContent = error.message || 'Не удалось отправить заявку. Попробуйте позже.';
    } finally {
      button.disabled = false;
    }
  });

  load();
})();
