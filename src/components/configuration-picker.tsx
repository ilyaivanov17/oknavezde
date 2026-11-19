"use client";

import {
  ADD_ON_LABELS,
  type AddOn,
  type Construction,
  CONSTRUCTION_LABELS,
  type GlassPriority,
  GLASS_LABELS,
  type HardwarePriority,
  type ProfileLevel,
  PROFILE_LABELS,
} from "@/lib/quote";
import { useQuote } from "@/components/quote-context";

const constructions: { id: Construction; detail: string; mark: string }[] = [
  { id: "single", detail: "Для небольших проёмов", mark: "single" },
  { id: "double", detail: "Универсальный вариант", mark: "double" },
  { id: "balcony", detail: "Окно и дверь", mark: "balcony" },
];

const profiles: { id: ProfileLevel; detail: string }[] = [
  { id: "economy", detail: "Практичный выбор" },
  { id: "comfort", detail: "Баланс характеристик" },
  { id: "business", detail: "Больше возможностей" },
];

const glassOptions: { id: GlassPriority; detail: string }[] = [
  { id: "no_preference", detail: "Помогите определиться" },
  { id: "warmth", detail: "Для сохранения тепла" },
  { id: "quiet", detail: "Для снижения уличного шума" },
];

const hardwareOptions: { id: HardwarePriority; title: string }[] = [
  { id: "standard", title: "Стандартные пожелания" },
  { id: "comfort", title: "Больше внимания удобству" },
];

const addOns = Object.entries(ADD_ON_LABELS) as [AddOn, string][];

function WindowSketch({ variant }: { variant: Construction }) {
  return (
    <svg viewBox="0 0 280 184" className="window-sketch" role="img" aria-label="Схема выбранной оконной конструкции">
      <defs>
        <linearGradient id="quote-glass" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#d9e5e2" stopOpacity=".84" />
          <stop offset="1" stopColor="#9cb7b1" stopOpacity=".32" />
        </linearGradient>
      </defs>
      <rect x="25" y="11" width="230" height="158" rx="2" fill="#eeeae1" />
      <rect x="33" y="19" width="214" height="142" fill="#fbfaf6" stroke="#c6a66d" strokeWidth="2" />
      {variant === "single" && (
        <>
          <rect x="42" y="28" width="196" height="124" fill="url(#quote-glass)" stroke="#8d9b96" strokeWidth="3" />
          <path d="M140 28V152" stroke="#f8f7f2" strokeWidth="5" />
          <path d="M222 86h5" stroke="#b18c53" strokeWidth="3" strokeLinecap="round" />
        </>
      )}
      {variant === "double" && (
        <>
          <rect x="42" y="28" width="93" height="124" fill="url(#quote-glass)" stroke="#8d9b96" strokeWidth="3" />
          <rect x="145" y="28" width="93" height="124" fill="url(#quote-glass)" stroke="#8d9b96" strokeWidth="3" />
          <path d="M135 28V152M140 28V152" stroke="#f8f7f2" strokeWidth="4" />
          <path d="M124 86h5M150 86h5" stroke="#b18c53" strokeWidth="3" strokeLinecap="round" />
        </>
      )}
      {variant === "balcony" && (
        <>
          <rect x="42" y="28" width="82" height="124" fill="url(#quote-glass)" stroke="#8d9b96" strokeWidth="3" />
          <rect x="134" y="28" width="104" height="124" fill="url(#quote-glass)" stroke="#8d9b96" strokeWidth="3" />
          <path d="M124 28V152M129 28V152M83 28V152" stroke="#f8f7f2" strokeWidth="4" />
          <path d="M221 91h5" stroke="#b18c53" strokeWidth="3" strokeLinecap="round" />
        </>
      )}
      <path d="M19 173h242" stroke="#c6a66d" strokeWidth="1" strokeDasharray="3 4" />
    </svg>
  );
}

export default function ConfigurationPicker() {
  const { specification: quote, updateSpecification } = useQuote();

  function toggleAddOn(addOn: AddOn) {
    const selected = quote.addOns.includes(addOn);
    updateSpecification({
      addOns: selected
        ? quote.addOns.filter((item) => item !== addOn)
        : [...quote.addOns, addOn],
    });
  }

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

  return (
    <div className="picker-card">
      <div className="picker-topline">
        <div>
          <span className="eyebrow eyebrow-light">КОНФИГУРАТОР · 01—05</span>
          <h3>С чего начнём?</h3>
        </div>
        <span className="picker-counter">01 <i>/</i> 05</span>
      </div>

      <div className="picker-content">
        <div className="picker-visual">
          <WindowSketch variant={quote.construction} />
          <span className="visual-caption">СХЕМА КОНСТРУКЦИИ · НЕ ЧЕРТЁЖ</span>
          <div className="visual-selection">
            <span>{CONSTRUCTION_LABELS[quote.construction]}</span>
            <b>{PROFILE_LABELS[quote.profile]}</b>
          </div>
        </div>

        <div className="picker-fields">
          <div className="field-group">
            <div className="field-heading"><span>01</span> Тип конструкции</div>
            <div className="construction-options">
              {constructions.map((item) => (
                <button
                  className={quote.construction === item.id ? "construction-option selected" : "construction-option"}
                  type="button"
                  key={item.id}
                  onClick={() => updateSpecification({ construction: item.id })}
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
            <div className="field-heading"><span>02</span> Уровень комплектации</div>
            <div className="level-options">
              {profiles.map((item) => (
                <button
                  className={quote.profile === item.id ? "level-option selected" : "level-option"}
                  type="button"
                  key={item.id}
                  onClick={() => updateSpecification({ profile: item.id })}
                  aria-pressed={quote.profile === item.id}
                >
                  <b>{PROFILE_LABELS[item.id]}</b><small>{item.detail}</small>
                </button>
              ))}
            </div>
          </div>

          <div className="field-group">
            <div className="field-heading"><span>03</span> Примерные размеры, мм</div>
            {quote.construction === "balcony" ? (
              <div className="balcony-dimensions">
                <div className="dimension-caption">ОКОННАЯ ЧАСТЬ</div>
                <div className="dimension-fields">
                  <label>Ширина окна
                    <input inputMode="numeric" type="number" min="300" max="6000" value={quote.width || ""} onChange={(event) => updateNumber("width", event.target.value)} />
                  </label>
                  <span className="dimension-cross">×</span>
                  <label>Высота окна
                    <input inputMode="numeric" type="number" min="300" max="3500" value={quote.height || ""} onChange={(event) => updateNumber("height", event.target.value)} />
                  </label>
                </div>
                <div className="dimension-caption dimension-caption-spaced">ДВЕРНАЯ ЧАСТЬ</div>
                <div className="dimension-fields">
                  <label>Ширина двери
                    <input inputMode="numeric" type="number" min="300" max="1500" value={quote.doorWidth || ""} onChange={(event) => updateNumber("doorWidth", event.target.value)} />
                  </label>
                  <span className="dimension-cross">×</span>
                  <label>Высота двери
                    <input inputMode="numeric" type="number" min="1200" max="3000" value={quote.doorHeight || ""} onChange={(event) => updateNumber("doorHeight", event.target.value)} />
                  </label>
                </div>
              </div>
            ) : (
              <div className="dimension-fields">
                <label>Ширина
                  <input inputMode="numeric" type="number" min="300" max="6000" value={quote.width || ""} onChange={(event) => updateNumber("width", event.target.value)} />
                </label>
                <span className="dimension-cross">×</span>
                <label>Высота
                  <input inputMode="numeric" type="number" min="300" max="3500" value={quote.height || ""} onChange={(event) => updateNumber("height", event.target.value)} />
                </label>
              </div>
            )}
            <p className="field-hint">Можно указать приблизительные размеры — точность до миллиметра сейчас не нужна.</p>
          </div>

          <div className="field-group">
            <div className="field-heading"><span>04</span> Что для вас важнее?</div>
            <div className="preference-options">
              {glassOptions.map((item) => (
                <button
                  type="button"
                  key={item.id}
                  className={quote.glassPriority === item.id ? "preference-option selected" : "preference-option"}
                  onClick={() => updateSpecification({ glassPriority: item.id })}
                  aria-pressed={quote.glassPriority === item.id}
                >
                  <b>{GLASS_LABELS[item.id]}</b><small>{item.detail}</small>
                </button>
              ))}
            </div>
          </div>

          <div className="field-group">
            <div className="field-heading"><span>05</span> Дополнительные пожелания</div>
            <div className="hardware-options">
              {hardwareOptions.map((item) => (
                <button
                  type="button"
                  key={item.id}
                  className={quote.hardwarePriority === item.id ? "hardware-option selected" : "hardware-option"}
                  onClick={() => updateSpecification({ hardwarePriority: item.id })}
                  aria-pressed={quote.hardwarePriority === item.id}
                >
                  <span className="radio-mark" />
                  {item.title}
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
            <label className="quantity-field">Количество конструкций
              <input type="number" min="1" max="20" value={quote.quantity} onChange={(event) => updateNumber("quantity", event.target.value)} />
            </label>
          </div>
        </div>
      </div>

      <div className="picker-result">
        <div className="picker-summary">
          <span className="summary-label">ВАШ ПРЕДВАРИТЕЛЬНЫЙ ВЫБОР</span>
          <b>{CONSTRUCTION_LABELS[quote.construction]} · {PROFILE_LABELS[quote.profile]}</b>
          <small>
            {quote.construction === "balcony"
              ? "Окно: " + (quote.width || "—") + " × " + (quote.height || "—") + " мм · Дверь: " + (quote.doorWidth || "—") + " × " + (quote.doorHeight || "—") + " мм"
              : (quote.width || "—") + " × " + (quote.height || "—") + " мм"}
            {" · "}{quote.quantity} шт.
          </small>
        </div>
        <a className="button button-gold" href="#request">Передать параметры <span aria-hidden="true">↗</span></a>
      </div>
      <p className="picker-disclaimer">Это предварительное описание пожеланий, а не техническая спецификация и не производственный расчёт. Состав комплектации, возможность дополнительных опций и итоговую стоимость менеджер уточнит отдельно.</p>
    </div>
  );
}
