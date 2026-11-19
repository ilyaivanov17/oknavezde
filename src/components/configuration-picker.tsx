"use client";

import { useEffect, useMemo } from "react";
import {
  ADD_ON_LABELS,
  CONSTRUCTION_LABELS,
  type AddOn,
  type Construction,
  type Hardware,
} from "@/lib/quote";
import { formatRubles } from "@/lib/pricing-settings";
import { useQuote } from "@/components/quote-context";

const constructions: { id: Construction; detail: string; mark: string }[] = [
  { id: "single", detail: "Одна открывающаяся створка", mark: "single" },
  { id: "double", detail: "Две створки", mark: "double" },
  { id: "blind", detail: "Без открывающейся створки", mark: "blind" },
  { id: "balcony", detail: "Окно и дверь", mark: "balcony" },
];

const gradeOptions = ["Эконом", "Комфорт", "Бизнес"] as const;
const glassOptions = [
  { id: "no_preference" as const, title: "Пока не определился", detail: "Нужна рекомендация" },
  { id: "warmth" as const, title: "Тепло", detail: "Сохранение тепла" },
  { id: "quiet" as const, title: "Тишина", detail: "Снижение уличного шума" },
];

const addOns = Object.entries(ADD_ON_LABELS) as [AddOn, string][];
const hardwareNames: Hardware[] = ["VORNE", "UPT", "ROTO"];

function constructionWord(quantity: number) {
  const lastTwoDigits = quantity % 100;
  const lastDigit = quantity % 10;
  if (lastTwoDigits >= 11 && lastTwoDigits <= 14) return "КОНСТРУКЦИЙ";
  if (lastDigit === 1) return "КОНСТРУКЦИЮ";
  if (lastDigit >= 2 && lastDigit <= 4) return "КОНСТРУКЦИИ";
  return "КОНСТРУКЦИЙ";
}

function WindowSketch({ variant }: { variant: Construction }) {
  return (
    <svg viewBox="0 0 280 184" className="window-sketch" role="img" aria-label={"Схема: " + CONSTRUCTION_LABELS[variant]}>
      <defs>
        <linearGradient id="window-glass" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#d9e5e2" stopOpacity=".84" />
          <stop offset="1" stopColor="#9cb7b1" stopOpacity=".32" />
        </linearGradient>
      </defs>
      <rect x="25" y="11" width="230" height="158" rx="2" fill="#eeeae1" />
      <rect x="33" y="19" width="214" height="142" fill="#fbfaf6" stroke="#c6a66d" strokeWidth="2" />
      {variant === "single" && (
        <>
          <rect x="42" y="28" width="196" height="124" fill="url(#window-glass)" stroke="#8d9b96" strokeWidth="3" />
          <path d="M222 86h7" stroke="#b18c53" strokeWidth="3" strokeLinecap="round" />
          <path d="M51 42l14 -8M51 42l8 14" stroke="#fff" strokeOpacity=".6" strokeWidth="2" />
        </>
      )}
      {variant === "double" && (
        <>
          <rect x="42" y="28" width="93" height="124" fill="url(#window-glass)" stroke="#8d9b96" strokeWidth="3" />
          <rect x="145" y="28" width="93" height="124" fill="url(#window-glass)" stroke="#8d9b96" strokeWidth="3" />
          <path d="M135 28V152M140 28V152" stroke="#f8f7f2" strokeWidth="4" />
          <path d="M222 86h6" stroke="#b18c53" strokeWidth="3" strokeLinecap="round" />
        </>
      )}
      {variant === "blind" && (
        <>
          <rect x="42" y="28" width="196" height="124" fill="url(#window-glass)" stroke="#8d9b96" strokeWidth="3" />
          <path d="M53 42l14 -8" stroke="#fff" strokeOpacity=".55" strokeWidth="2" />
        </>
      )}
      {variant === "balcony" && (
        <>
          <rect x="42" y="28" width="82" height="124" fill="url(#window-glass)" stroke="#8d9b96" strokeWidth="3" />
          <rect x="134" y="28" width="104" height="124" fill="url(#window-glass)" stroke="#8d9b96" strokeWidth="3" />
          <path d="M124 28V152M129 28V152M83 28V152" stroke="#f8f7f2" strokeWidth="4" />
          <path d="M221 91h5" stroke="#b18c53" strokeWidth="3" strokeLinecap="round" />
          <path d="M145 43l13 -8M145 43l6 13" stroke="#fff" strokeOpacity=".55" strokeWidth="2" />
        </>
      )}
      <path d="M19 173h242" stroke="#c6a66d" strokeWidth="1" strokeDasharray="3 4" />
    </svg>
  );
}

export default function ConfigurationPicker() {
  const { specification: quote, updateSpecification, catalog, catalogLoading, catalogError } = useQuote();

  const isWindow = quote.construction === "single" || quote.construction === "double";
  const windowRows = useMemo(() => {
    if (quote.construction === "single") return catalog?.single ?? [];
    if (quote.construction === "double") return catalog?.double ?? [];
    return [];
  }, [catalog, quote.construction]);
  const blindRows = useMemo(
    () => quote.construction === "blind" ? catalog?.blind ?? [] : [],
    [catalog, quote.construction]
  );
  const balconyRows = useMemo(
    () => quote.construction === "balcony" ? catalog?.balcony ?? [] : [],
    [catalog, quote.construction]
  );
  const rowsForGrade = quote.construction === "single" || quote.construction === "double"
    ? windowRows
    : quote.construction === "blind"
      ? blindRows
      : balconyRows;
  const availableGrades = gradeOptions.filter((grade) => rowsForGrade.some((row) => row.grade === grade));

  const filteredWindowRows = useMemo(
    () => windowRows.filter((row) => row.grade === quote.grade),
    [windowRows, quote.grade]
  );
  const filteredBlindRows = useMemo(
    () => blindRows.filter((row) => row.grade === quote.grade),
    [blindRows, quote.grade]
  );
  const filteredBalconyRows = useMemo(
    () => balconyRows.filter((row) => row.grade === quote.grade),
    [balconyRows, quote.grade]
  );

  const selectedWindow = isWindow
    ? filteredWindowRows.find((row) => row.id === quote.productId) ?? filteredWindowRows[0]
    : undefined;
  const selectedBlind = quote.construction === "blind"
    ? filteredBlindRows.find((row) => row.id === quote.productId) ?? filteredBlindRows[0]
    : undefined;
  const selectedBalcony = quote.construction === "balcony"
    ? filteredBalconyRows.find((row) => row.id === quote.balconyOptionId) ?? filteredBalconyRows[0]
    : undefined;

  const selectedHardware = selectedWindow?.hardwarePrices[quote.hardware as Hardware];
  const validMainDimensions =
    Number.isInteger(quote.width) && quote.width >= 300 && quote.width <= 6000 &&
    Number.isInteger(quote.height) && quote.height >= 300 && quote.height <= 3500;
  const validDoorDimensions =
    Number.isInteger(quote.doorWidth) && quote.doorWidth >= 300 && quote.doorWidth <= 1500 &&
    Number.isInteger(quote.doorHeight) && quote.doorHeight >= 1200 && quote.doorHeight <= 3000;
  const validQuantity = Number.isInteger(quote.quantity) && quote.quantity >= 1 && quote.quantity <= 20;
  const areaSqm = validMainDimensions ? (quote.width * quote.height) / 1_000_000 : 0;
  const retailRate = isWindow
    ? selectedHardware
    : quote.construction === "blind"
      ? selectedBlind?.pricePerSqm
      : selectedBalcony?.pricePerUnit;
  const unitPrice = isWindow && typeof retailRate === "number" && areaSqm > 0
    ? retailRate * areaSqm
    : quote.construction === "blind" && typeof retailRate === "number" && areaSqm > 0
      ? retailRate * areaSqm
      : quote.construction === "balcony" && typeof retailRate === "number" && validDoorDimensions
        ? retailRate
        : null;
  const retailPrice = typeof unitPrice === "number" ? Math.round(unitPrice / 100) * 100 : null;
  const totalPrice = retailPrice === null || !validQuantity ? null : retailPrice * quote.quantity;
  const unitLabel = quote.construction === "balcony" ? "за конструкцию" : "за окно";
  const dimensionsHint = !validMainDimensions
    ? "Укажите ширину от 300 до 6 000 мм и высоту от 300 до 3 500 мм."
    : quote.construction === "balcony" && !validDoorDimensions
      ? "Для двери укажите ширину от 300 до 1 500 мм и высоту от 1 200 до 3 000 мм."
      : !validQuantity
        ? "Количество должно быть от 1 до 20 конструкций."
        : "";

  useEffect(() => {
    if (!catalog) return;
    if (isWindow) {
      const product = selectedWindow;
      if (product && quote.productId !== product.id) updateSpecification({ productId: product.id });
      const hardwareOptions = product ? Object.keys(product.hardwarePrices) as Hardware[] : [];
      if (hardwareOptions.length > 0 && !hardwareOptions.includes(quote.hardware as Hardware)) {
        updateSpecification({ hardware: hardwareOptions[0] });
      }
    } else if (quote.construction === "blind") {
      if (selectedBlind && quote.productId !== selectedBlind.id) updateSpecification({ productId: selectedBlind.id, hardware: "" });
    } else if (selectedBalcony && quote.balconyOptionId !== selectedBalcony.id) {
      updateSpecification({ balconyOptionId: selectedBalcony.id, hardware: "" });
    }
  }, [
    catalog,
    filteredWindowRows,
    filteredBlindRows,
    filteredBalconyRows,
    isWindow,
    quote.construction,
    quote.productId,
    quote.balconyOptionId,
    quote.hardware,
    selectedWindow,
    selectedBlind,
    selectedBalcony,
    updateSpecification,
  ]);

  function updateNumber(field: "width" | "height" | "doorWidth" | "doorHeight" | "quantity", raw: string) {
    const nextValue = raw === "" ? 0 : Math.round(Number(raw));
    switch (field) {
      case "width": updateSpecification({ width: nextValue }); break;
      case "height": updateSpecification({ height: nextValue }); break;
      case "doorWidth": updateSpecification({ doorWidth: nextValue }); break;
      case "doorHeight": updateSpecification({ doorHeight: nextValue }); break;
      case "quantity": updateSpecification({ quantity: nextValue }); break;
    }
  }

  function changeConstruction(value: Construction) {
    const defaultGrade = value === "balcony" ? "Эконом" : "Эконом";
    updateSpecification({
      construction: value,
      grade: defaultGrade,
      hardware: value === "single" || value === "double" ? "VORNE" : "",
    });
  }

  function toggleAddOn(addOn: AddOn) {
    const selected = quote.addOns.includes(addOn);
    updateSpecification({
      addOns: selected
        ? quote.addOns.filter((item) => item !== addOn)
        : [...quote.addOns, addOn],
    });
  }

  const modelName = selectedWindow?.name ?? selectedBlind?.name ?? selectedBalcony?.name ?? "";
  const hardwareLabel = quote.construction === "blind"
    ? "Без фурнитуры"
    : selectedBalcony?.hardware ?? quote.hardware;

  return (
    <div className="picker-card">
      <div className="picker-topline">
        <div>
          <span className="eyebrow eyebrow-light">КОНФИГУРАТОР · 6 ПАРАМЕТРОВ</span>
          <h3>Подберите свою конструкцию</h3>
        </div>
        <span className="picker-counter">ПОДБОР <i>·</i> 01—06</span>
      </div>

      <div className="picker-content">
        <div className="picker-visual">
          <WindowSketch variant={quote.construction} />
          <span className="visual-caption">СХЕМА КОНСТРУКЦИИ · НЕ ЧЕРТЁЖ</span>
          <div className="visual-selection">
            <span>{CONSTRUCTION_LABELS[quote.construction]}</span>
            <b>{quote.grade}</b>
          </div>
          <div className="visual-dimensions">
            <div><span>Размер окна</span><b>{quote.width || "—"} × {quote.height || "—"} мм</b></div>
            {quote.construction === "balcony" && (
              <div><span>Размер двери</span><b>{quote.doorWidth || "—"} × {quote.doorHeight || "—"} мм</b></div>
            )}
          </div>
          {totalPrice !== null && (
            <div className="visual-price">
              <span>ПРЕДВАРИТЕЛЬНО ЗА {quote.quantity} {constructionWord(quote.quantity)}</span>
              <b>{formatRubles(totalPrice)}</b>
              <small>{quote.quantity} × {formatRubles(retailPrice ?? 0)} {unitLabel}</small>
            </div>
          )}
        </div>

        <div className="picker-fields">
          <div className="field-group">
            <div className="field-heading"><span>01</span> Тип конструкции</div>
            <div className="construction-options construction-options-four">
              {constructions.map((item) => (
                <button
                  className={quote.construction === item.id ? "construction-option selected" : "construction-option"}
                  type="button"
                  key={item.id}
                  onClick={() => changeConstruction(item.id)}
                  aria-pressed={quote.construction === item.id}
                >
                  <span className={"mini-window mini-window-" + item.mark}><i /><i /></span>
                  <span className="option-copy"><b>{CONSTRUCTION_LABELS[item.id]}</b><small>{item.detail}</small></span>
                  <span className="option-check" aria-hidden="true">✓</span>
                </button>
              ))}
            </div>
          </div>

          <div className="field-group">
            <div className="field-heading"><span>02</span> Класс профиля</div>
            <div className="level-options">
              {availableGrades.map((grade) => (
                <button
                  className={quote.grade === grade ? "level-option selected" : "level-option"}
                  type="button"
                  key={grade}
                  onClick={() => updateSpecification({ grade })}
                  aria-pressed={quote.grade === grade}
                >
                  <b>{grade}</b>
                  <small>{grade === "Эконом" ? "Практичный вариант" : grade === "Комфорт" ? "Баланс характеристик" : "Повышенный уровень"}</small>
                </button>
              ))}
            </div>
          </div>

          {catalogLoading && <p className="field-hint">Загружаем актуальный прайс…</p>}
          {catalogError && <p className="form-error" role="alert">{catalogError}</p>}

          {isWindow && (
            <>
              <div className="field-group">
                <div className="field-heading"><span>03</span> Профиль</div>
                <select className="price-select" value={selectedWindow?.id ?? ""} onChange={(event) => updateSpecification({ productId: event.target.value })} disabled={!filteredWindowRows.length}>
                  {filteredWindowRows.map((row) => <option key={row.id} value={row.id}>{row.name}</option>)}
                </select>
              </div>
              <div className="field-group">
                <div className="field-heading"><span>04</span> Фурнитура</div>
                <div className="hardware-options">
                  {hardwareNames.filter((name) => selectedWindow && typeof selectedWindow.hardwarePrices[name] === "number").map((name) => (
                    <button
                      type="button"
                      key={name}
                      className={quote.hardware === name ? "hardware-option selected" : "hardware-option"}
                      onClick={() => updateSpecification({ hardware: name })}
                      aria-pressed={quote.hardware === name}
                    >
                      <span className="radio-mark" />{name}
                    </button>
                  ))}
                </div>
                {!selectedWindow && <p className="field-hint">В этом классе пока нет доступных позиций.</p>}
              </div>
            </>
          )}

          {quote.construction === "blind" && (
            <div className="field-group">
              <div className="field-heading"><span>03</span> Профиль глухого окна</div>
              <select className="price-select" value={selectedBlind?.id ?? ""} onChange={(event) => updateSpecification({ productId: event.target.value, hardware: "" })} disabled={!filteredBlindRows.length}>
                {filteredBlindRows.map((row) => <option key={row.id} value={row.id}>{row.name}</option>)}
              </select>
              <p className="field-hint">Глухое окно без открывающейся створки и фурнитуры.</p>
            </div>
          )}

          {quote.construction === "balcony" && (
            <div className="field-group">
              <div className="field-heading"><span>03</span> Конструкция балконного блока</div>
              <select className="price-select" value={selectedBalcony?.id ?? ""} onChange={(event) => updateSpecification({ balconyOptionId: event.target.value, hardware: "" })} disabled={!filteredBalconyRows.length}>
                {filteredBalconyRows.map((row) => <option key={row.id} value={row.id}>{row.name}</option>)}
              </select>
              {selectedBalcony && <p className="field-hint">Фурнитура: {selectedBalcony.hardware}. Выберите класс, чтобы увидеть подходящие варианты.</p>}
            </div>
          )}

          <div className="field-group">
            <div className="field-heading"><span>05</span> Размеры и количество</div>
            <p className="dimension-intro">Укажите ориентировочные габариты в миллиметрах. Точные параметры менеджер уточнит при обсуждении заказа.</p>
            <div className="dimension-fields">
              <label>{quote.construction === "balcony" ? "Ширина окна, мм" : "Ширина, мм"}
                <input aria-label="Ширина окна в миллиметрах" inputMode="numeric" type="number" min="300" max="6000" step="1" value={quote.width || ""} onChange={(event) => updateNumber("width", event.target.value)} required />
              </label>
              <span className="dimension-cross">×</span>
              <label>{quote.construction === "balcony" ? "Высота окна, мм" : "Высота, мм"}
                <input aria-label="Высота окна в миллиметрах" inputMode="numeric" type="number" min="300" max="3500" step="1" value={quote.height || ""} onChange={(event) => updateNumber("height", event.target.value)} required />
              </label>
            </div>
            {quote.construction === "balcony" && (
              <>
                <div className="dimension-caption dimension-caption-spaced">РАЗМЕРЫ ДВЕРНОЙ ЧАСТИ</div>
                <div className="dimension-fields">
                  <label>Ширина двери, мм
                    <input aria-label="Ширина двери в миллиметрах" inputMode="numeric" type="number" min="300" max="1500" step="1" value={quote.doorWidth || ""} onChange={(event) => updateNumber("doorWidth", event.target.value)} required />
                  </label>
                  <span className="dimension-cross">×</span>
                  <label>Высота двери, мм
                    <input aria-label="Высота двери в миллиметрах" inputMode="numeric" type="number" min="1200" max="3000" step="1" value={quote.doorHeight || ""} onChange={(event) => updateNumber("doorHeight", event.target.value)} required />
                  </label>
                </div>
                <p className="field-hint">Балконный блок рассчитан в прайсе за готовую конструкцию. Размеры окна и двери передаются менеджеру и не умножаются на цену за м².</p>
              </>
            )}
            <label className="quantity-field">Количество конструкций
              <input aria-label="Количество конструкций" inputMode="numeric" type="number" min="1" max="20" step="1" value={quote.quantity || ""} onChange={(event) => updateNumber("quantity", event.target.value)} required />
            </label>
            {dimensionsHint && <p className="dimension-hint-error" role="status">{dimensionsHint}</p>}
          </div>

          <div className="field-group">
            <div className="field-heading"><span>06</span> Пожелания</div>
            <div className="preference-options">
              {glassOptions.map((item) => (
                <button
                  type="button"
                  key={item.id}
                  className={quote.glassPriority === item.id ? "preference-option selected" : "preference-option"}
                  onClick={() => updateSpecification({ glassPriority: item.id })}
                  aria-pressed={quote.glassPriority === item.id}
                >
                  <b>{item.title}</b><small>{item.detail}</small>
                </button>
              ))}
            </div>
            <div className="addon-list">
              {addOns.map(([id, label]) => (
                <label className="addon-option" key={id}>
                  <input type="checkbox" checked={quote.addOns.includes(id)} onChange={() => toggleAddOn(id)} />
                  <span className="addon-check" />
                  <span>{label}</span>
                </label>
              ))}
            </div>
          </div>
        </div>
      </div>

      <div className="picker-result">
        <div className="picker-summary">
          <span className="summary-label">ПРЕДВАРИТЕЛЬНАЯ РОЗНИЧНАЯ ОЦЕНКА</span>
          <b>{modelName || "Выберите профиль"}{hardwareLabel ? " · " + hardwareLabel : ""}</b>
          <small>
            {quote.width || "—"} × {quote.height || "—"} мм
            {quote.construction === "balcony" ? " · Балконный блок" : " · " + (areaSqm > 0 ? areaSqm.toFixed(2) + " м²" : "площадь не указана")}
          </small>
          <small>
            {typeof retailRate === "number"
              ? quote.construction === "balcony"
                ? formatRubles(retailRate) + " за комплект"
                : formatRubles(retailRate) + " / м²"
              : "Цена для выбранного варианта недоступна"}
          </small>
        </div>
        <div className="picker-total">
          {catalogLoading ? <b>Загружаем…</b> : totalPrice === null ? <b>—</b> : <b>{formatRubles(totalPrice)}</b>}
          <small>
            {totalPrice === null
              ? dimensionsHint || "Выберите доступную комплектацию"
              : formatRubles(retailPrice ?? 0) + " " + unitLabel + " · всего " + quote.quantity + " шт."}
          </small>
        </div>
        <a className="button button-gold" href="#request">Оставить заявку <span aria-hidden="true">↗</span></a>
      </div>
      <p className="picker-disclaimer">Стоимость рассчитана по прайсу, загруженному на сайт, с учётом розничной наценки. Это предварительная оценка: дополнительные опции, точная конфигурация, логистика и окончательная цена подтверждаются менеджером.</p>
    </div>
  );
}
