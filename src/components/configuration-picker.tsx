"use client";

import { useState } from "react";

const constructions = [
  { id: "single", title: "Одностворчатое", detail: "Для небольших проёмов", mark: "single" },
  { id: "double", title: "Двухстворчатое", detail: "Универсальный вариант", mark: "double" },
  { id: "balcony", title: "Балконный блок", detail: "Окно и дверь", mark: "balcony" },
] as const;

const levels = [
  { id: "economy", title: "Эконом", detail: "Практичный выбор" },
  { id: "comfort", title: "Комфорт", detail: "Баланс характеристик" },
  { id: "business", title: "Бизнес", detail: "Больше возможностей" },
] as const;

type Construction = (typeof constructions)[number]["id"];
type Level = (typeof levels)[number]["id"];

function WindowSketch({ variant }: { variant: Construction }) {
  return (
    <svg viewBox="0 0 280 184" className="window-sketch" role="img" aria-label="Схематичное изображение выбранной оконной конструкции">
      <defs>
        <linearGradient id="glass" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#d9e5e2" stopOpacity=".84" />
          <stop offset="1" stopColor="#9cb7b1" stopOpacity=".32" />
        </linearGradient>
      </defs>
      <rect x="25" y="11" width="230" height="158" rx="2" fill="#eeeae1" />
      <rect x="33" y="19" width="214" height="142" fill="#fbfaf6" stroke="#c6a66d" strokeWidth="2" />
      {variant === "single" && (
        <>
          <rect x="42" y="28" width="196" height="124" fill="url(#glass)" stroke="#8d9b96" strokeWidth="3" />
          <path d="M140 28V152" stroke="#f8f7f2" strokeWidth="5" />
          <path d="M222 86h5" stroke="#b18c53" strokeWidth="3" strokeLinecap="round" />
        </>
      )}
      {variant === "double" && (
        <>
          <rect x="42" y="28" width="93" height="124" fill="url(#glass)" stroke="#8d9b96" strokeWidth="3" />
          <rect x="145" y="28" width="93" height="124" fill="url(#glass)" stroke="#8d9b96" strokeWidth="3" />
          <path d="M135 28V152M140 28V152" stroke="#f8f7f2" strokeWidth="4" />
          <path d="M124 86h5M150 86h5" stroke="#b18c53" strokeWidth="3" strokeLinecap="round" />
        </>
      )}
      {variant === "balcony" && (
        <>
          <rect x="42" y="28" width="82" height="124" fill="url(#glass)" stroke="#8d9b96" strokeWidth="3" />
          <rect x="134" y="28" width="104" height="124" fill="url(#glass)" stroke="#8d9b96" strokeWidth="3" />
          <path d="M124 28V152M129 28V152" stroke="#f8f7f2" strokeWidth="4" />
          <path d="M221 91h5" stroke="#b18c53" strokeWidth="3" strokeLinecap="round" />
          <path d="M83 28V152" stroke="#f8f7f2" strokeWidth="4" />
        </>
      )}
      <path d="M19 173h242" stroke="#c6a66d" strokeWidth="1" strokeDasharray="3 4" />
    </svg>
  );
}

export default function ConfigurationPicker() {
  const [construction, setConstruction] = useState<Construction>("double");
  const [level, setLevel] = useState<Level>("comfort");
  const [width, setWidth] = useState("1400");
  const [height, setHeight] = useState("1400");

  const selectedConstruction = constructions.find((item) => item.id === construction);
  const selectedLevel = levels.find((item) => item.id === level);

  return (
    <div className="picker-card">
      <div className="picker-topline">
        <div>
          <span className="eyebrow eyebrow-light">КОНФИГУРАТОР · 01—03</span>
          <h3>С чего начнём?</h3>
        </div>
        <span className="picker-counter">01 <i>/</i> 03</span>
      </div>

      <div className="picker-content">
        <div className="picker-visual">
          <WindowSketch variant={construction} />
          <span className="visual-caption">ВИЗУАЛЬНАЯ СХЕМА КОНСТРУКЦИИ</span>
        </div>

        <div className="picker-fields">
          <div className="field-group">
            <div className="field-heading"><span>01</span> Тип конструкции</div>
            <div className="construction-options">
              {constructions.map((item) => (
                <button
                  className={construction === item.id ? "construction-option selected" : "construction-option"}
                  type="button"
                  key={item.id}
                  onClick={() => setConstruction(item.id)}
                  aria-pressed={construction === item.id}
                >
                  <span className={"mini-window mini-window-" + item.mark}><i /><i /></span>
                  <span className="option-copy"><b>{item.title}</b><small>{item.detail}</small></span>
                  <span className="option-check" aria-hidden="true">✓</span>
                </button>
              ))}
            </div>
          </div>

          <div className="field-group">
            <div className="field-heading"><span>02</span> Уровень комплектации</div>
            <div className="level-options">
              {levels.map((item) => (
                <button
                  className={level === item.id ? "level-option selected" : "level-option"}
                  type="button"
                  key={item.id}
                  onClick={() => setLevel(item.id)}
                  aria-pressed={level === item.id}
                >
                  <b>{item.title}</b><small>{item.detail}</small>
                </button>
              ))}
            </div>
          </div>

          <div className="field-group">
            <div className="field-heading"><span>03</span> Примерные размеры, мм</div>
            <div className="dimension-fields">
              <label>Ширина
                <input inputMode="numeric" type="number" min="300" max="4000" value={width} onChange={(event) => setWidth(event.target.value)} />
              </label>
              <span className="dimension-cross">×</span>
              <label>Высота
                <input inputMode="numeric" type="number" min="300" max="3000" value={height} onChange={(event) => setHeight(event.target.value)} />
              </label>
            </div>
          </div>
        </div>
      </div>

      <div className="picker-result">
        <div className="picker-summary">
          <span className="summary-label">ВАШ ПРЕДВАРИТЕЛЬНЫЙ ВЫБОР</span>
          <b>{selectedConstruction?.title} · {selectedLevel?.title}</b>
          <small>{width || "—"} × {height || "—"} мм · {construction === "balcony" ? "Габариты уточняются отдельно для окна и двери" : "Размеры указаны ориентировочно"}</small>
        </div>
        <a className="button button-gold" href="#request">Обсудить комплектацию <span aria-hidden="true">↗</span></a>
      </div>
      <p className="picker-disclaimer">Подбор помогает сформировать запрос. Окончательная конфигурация и стоимость уточняются менеджером; это не производственный расчёт и не оферта.</p>
    </div>
  );
}