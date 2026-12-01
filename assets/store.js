(() => {
  const form = document.querySelector('#store-config-form');
  if (!form) return;
  const estimate = document.querySelector('#store-estimate');
  const productSelect = document.querySelector('#store-product');
  const hardwareSelect = document.querySelector('#store-hardware');
  const fields = (name) => form.querySelector(`[name="spec[${name}]"]`);
  const fmt = (value) => new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 }).format(value);
  let catalog = null;
  let options = null;

  function selectedProduct() {
    const category = form.dataset.category;
    return catalog?.[category]?.find((row) => row.id === productSelect.value) || null;
  }

  function syncHardware() {
    if (!hardwareSelect) return;
    const row = selectedProduct();
    const allowed = Object.keys(row?.hardwarePrices || {});
    const current = hardwareSelect.value;
    hardwareSelect.replaceChildren();
    allowed.forEach((name) => {
      const option = document.createElement('option');
      option.value = name;
      option.textContent = name;
      hardwareSelect.append(option);
    });
    if (allowed.includes(current)) hardwareSelect.value = current;
  }

  function recalc() {
    const row = selectedProduct();
    if (!row) { estimate.textContent = 'Стоимость уточнит менеджер'; return; }
    const category = form.dataset.category;
    const width = Number(fields('width')?.value || 0);
    const height = Number(fields('height')?.value || 0);
    const quantity = Number(fields('quantity')?.value || 1);
    let retailPerM2 = 0;
    let area = 1;
    let isArea = true;
    if (category === 'single' || category === 'double') {
      retailPerM2 = Number(row.hardwarePrices?.[hardwareSelect?.value] || 0);
      area = (width * height) / 1e6;
      const sash = fields('sashCount')?.value || 'two';
      const factor = sash === 'one'
        ? Number(options?.sash_factor_one ?? 0.85)
        : sash === 'three'
          ? Number(options?.sash_factor_three ?? 1.15)
          : Number(options?.sash_factor_two ?? 1.0);
      retailPerM2 *= factor;
    } else if (category === 'blind') {
      retailPerM2 = Number(row.pricePerSqm || 0);
      area = (width * height) / 1e6;
    } else {
      retailPerM2 = Number(row.pricePerUnit || 0);
      isArea = false;
    }
    if (isArea) {
      const glass = fields('glass')?.value || 'single';
      if (glass === 'double') retailPerM2 += Number(options?.glass_double_surcharge ?? 800);
      const finish = fields('profileFinishCategory')?.value || 'none';
      if (finish === 'one-side') retailPerM2 += Number(options?.lamination_one_surcharge ?? 2100);
      else if (finish === 'two-sides') retailPerM2 += Number(options?.lamination_two_surcharge ?? 3900);
    }
    const total = Math.round(retailPerM2 * area) * quantity;
    estimate.textContent = total > 0 && Number.isFinite(total) ? fmt(total) : 'Укажите размеры';
  }

  async function init() {
    try {
      const response = await fetch('/api/prices.php', { cache: 'no-store' });
      if (!response.ok) throw new Error('Catalog unavailable');
      const data = await response.json();
      catalog = data.catalog;
      options = data.options;
      syncHardware();
      recalc();
    } catch (error) {
      estimate.textContent = 'Стоимость уточнит менеджер';
    }
  }
  productSelect?.addEventListener('change', () => { syncHardware(); recalc(); });
  hardwareSelect?.addEventListener('change', recalc);
  ['width', 'height', 'quantity'].forEach((name) => fields(name)?.addEventListener('input', recalc));
  ['sashCount', 'openingStyle', 'frameColor', 'profileFinishCategory', 'sillColor', 'glass'].forEach((name) => fields(name)?.addEventListener('change', recalc));
  init();
})();
