"use client";

import Link from "next/link";
import { useId, useState } from "react";
import type { FrameColor, GlassPriority, OpeningStyle, SashCount, SillColor } from "@/lib/quote";
import {
  FRAME_COLOR_LABELS,
  OPENING_STYLE_LABELS,
  SASH_COUNT_LABELS,
  SILL_COLOR_LABELS,
} from "@/lib/quote";

const frameOptions: { id: FrameColor; swatch: string; description: string }[] = [
  { id: "white", swatch: "#f6f5ef", description: "Классический светлый профиль" },
  { id: "anthracite", swatch: "#3d4442", description: "Глубокий графитовый оттенок" },
  { id: "golden-oak", swatch: "#bd9560", description: "Тёплая древесная фактура" },
  { id: "walnut", swatch: "#74503b", description: "Насыщенный оттенок ореха" },
];

const sillOptions: { id: SillColor; swatch: string; surface: string }[] = [
  { id: "white", swatch: "#f2f0e8", surface: "linear-gradient(135deg,#fbfaf5,#d9d5c9)" },
  { id: "marble", swatch: "#d8d5cd", surface: "repeating-linear-gradient(135deg,#e8e6df 0 5px,#d5d1c8 6px 7px,#f3f0e9 8px 13px)" },
  { id: "oak", swatch: "#b98e5d", surface: "repeating-linear-gradient(0deg,#caa478 0 3px,#b78955 4px 5px,#d4b18a 6px 9px)" },
  { id: "anthracite", swatch: "#434946", surface: "linear-gradient(135deg,#646c67,#323835)" },
];

const sashOptions: { id: SashCount; title: string; description: string }[] = [
  { id: "one", title: "1 створка", description: "Компактная конструкция" },
  { id: "two", title: "2 створки", description: "Классическое решение" },
  { id: "three", title: "3 створки", description: "Для широкого проёма" },
];

const openingOptions: { id: OpeningStyle; title: string; description: string }[] = [
  { id: "fixed", title: "Глухая", description: "Без открывания" },
  { id: "left", title: "Поворотная влево", description: "Открывание на левую сторону" },
  { id: "right", title: "Поворотная вправо", description: "Открывание на правую сторону" },
  { id: "tilt-left", title: "Поворотно-откидная слева", description: "Открывание и откидывание" },
  { id: "tilt-right", title: "Поворотно-откидная справа", description: "Открывание и откидывание" },
  { id: "both", title: "Две открывающиеся", description: "Обе крайние створки открываются" },
];

const frameFill: Record<FrameColor, string> = {
  white: "#f1f0e9",
  anthracite: "#414845",
  "golden-oak": "#bd9560",
  walnut: "#76533f",
};

const frameStroke: Record<FrameColor, string> = {
  white: "#d5d1c6",
  anthracite: "#2f3532",
  "golden-oak": "#8f6b43",
  walnut: "#513b2f",
};

function WindowPreview({
  sashCount,
  openingStyle,
  frameColor,
  sillColor,
}: {
  sashCount: SashCount;
  openingStyle: OpeningStyle;
  frameColor: FrameColor;
  sillColor: SillColor;
}) {
  const uniqueId = useId().replace(/:/g, "");
  const count = sashCount === "one" ? 1 : sashCount === "two" ? 2 : 3;
  const gap = 8;
  const frameLeft = 38;
  const frameWidth = 444;
  const sashWidth = (frameWidth - gap * (count - 1)) / count;
  const openIndices = openingStyle === "fixed"
    ? []
    : openingStyle === "both"
      ? count === 1 ? [0] : [0, count - 1]
      : [openingStyle === "left" || openingStyle === "tilt-left" ? 0 : count - 1];

  return (
    <svg className="visual-window-preview" viewBox="0 0 520 365" role="img" aria-label={SASH_COUNT_LABELS[sashCount] + ", " + OPENING_STYLE_LABELS[openingStyle] + ", рама " + FRAME_COLOR_LABELS[frameColor] + ", подоконник " + SILL_COLOR_LABELS[sillColor]}>
      <defs>
        <linearGradient id={uniqueId + "-glass"} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stopColor="#e8f0e9" />
          <stop offset="55%" stopColor="#c5d7ce" />
          <stop offset="100%" stopColor="#a6bdb4" />
        </linearGradient>
        <linearGradient id={uniqueId + "-frame"} x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stopColor={frameFill[frameColor]} />
          <stop offset="100%" stopColor={frameStroke[frameColor]} />
        </linearGradient>
        <linearGradient id={uniqueId + "-room"} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stopColor="#f4f1e8" />
          <stop offset="100%" stopColor="#dce3dc" />
        </linearGradient>
      </defs>
      <rect x="8" y="8" width="504" height="348" rx="5" fill={"url(#" + uniqueId + "-room)"} />
      <path d="M8 269H512" stroke="#c9c9bd" strokeWidth="1" />
      <path d="M20 23V268M500 23V268" stroke="#ffffff" strokeWidth="5" opacity=".48" />
      <rect x="24" y="22" width="472" height="275" rx="3" fill={"url(#" + uniqueId + "-frame)"} stroke={frameStroke[frameColor]} strokeWidth="3" />
      <rect x="35" y="33" width="450" height="253" fill={frameFill[frameColor]} opacity=".5" />
      {Array.from({ length: count }, (_, index) => {
        const x = frameLeft + index * (sashWidth + gap);
        const isOpen = openIndices.includes(index);
        const hingeSide = openingStyle === "left" || openingStyle === "tilt-left" ? "left" : "right";
        const handleX = hingeSide === "left" ? x + 17 : x + sashWidth - 17;
        return (
          <g key={index}>
            <rect x={x} y="41" width={sashWidth} height="238" fill={frameFill[frameColor]} stroke={frameStroke[frameColor]} strokeWidth="5" />
            <rect x={x + 10} y="51" width={sashWidth - 20} height="218" fill={"url(#" + uniqueId + "-glass)"} stroke={frameStroke[frameColor]} strokeWidth="2" />
            <path d={"M" + (x + 22) + " 63H" + (x + sashWidth - 24)} stroke="#ffffff" strokeWidth="2" opacity=".55" />
            <path d={"M" + (x + 22) + " 63L" + (x + 70) + " 111"} stroke="#ffffff" strokeWidth="1.5" opacity=".2" />
            {isOpen && (
              <>
                <circle cx={handleX} cy="165" r="4.5" fill="#b18d59" stroke="#f1e6d2" strokeWidth="1" />
                <path d={"M" + handleX + " 165V184"} stroke="#b18d59" strokeWidth="3" strokeLinecap="round" />
                {openingStyle === "tilt-left" || openingStyle === "tilt-right" ? (
                  <path d={"M" + (x + 22) + " 78L" + (x + sashWidth - 22) + " 78"} stroke="#b18d59" strokeWidth="2" strokeDasharray="4 5" opacity=".9" />
                ) : (
                  <path d={hingeSide === "left" ? "M" + (x + 14) + " 85L" + (x + 31) + " 98L" + (x + 14) + " 111" : "M" + (x + sashWidth - 14) + " 85L" + (x + sashWidth - 31) + " 98L" + (x + sashWidth - 14) + " 111"} stroke="#b18d59" strokeWidth="2" fill="none" strokeLinecap="round" strokeLinejoin="round" />
                )}
              </>
            )}
          </g>
        );
      })}
      <rect x="15" y="297" width="490" height="19" rx="2" fill={sillOptions.find((item) => item.id === sillColor)?.surface ?? "#f2f0e8"} stroke="#a9a397" strokeWidth="1" />
      <path d="M23 302H497" stroke="#ffffff" strokeWidth="1.5" opacity=".55" />
      <path d="M24 316H496" stroke="#8e8e84" strokeWidth="2" opacity=".55" />
      <rect x="34" y="319" width="452" height="11" rx="1.5" fill="#d3d0c6" opacity=".55" />
      <text x="260" y="348" fill="#92968d" fontSize="8" letterSpacing="2" textAnchor="middle">ВИЗУАЛЬНЫЙ ЭСКИЗ · НЕ ЧЕРТЁЖ</text>
    </svg>
  );
}

export default function WindowVisualConstructor({ glassPriority }: { glassPriority: GlassPriority }) {
  const [sashCount, setSashCount] = useState<SashCount>("two");
  const [openingStyle, setOpeningStyle] = useState<OpeningStyle>("tilt-right");
  const [frameColor, setFrameColor] = useState<FrameColor>("white");
  const [sillColor, setSillColor] = useState<SillColor>("white");

  const availableOpeningOptions = openingOptions.filter((item) => item.id !== "both" || sashCount !== "one");
  const construction = sashCount === "one" ? "single" : "double";
  const calculatorHref = "/?construction=" + construction
    + "&sashCount=" + sashCount
    + "&openingStyle=" + openingStyle
    + "&frameColor=" + frameColor
    + "&sillColor=" + sillColor
    + "&glassPriority=" + glassPriority
    + "#selection";

  return (
    <section className="window-visual-constructor" aria-labelledby="visual-constructor-title">
      <div className="window-constructor-heading">
        <div>
          <span className="eyebrow"><i className="section-mark" /> 04 / ВИЗУАЛЬНЫЙ КОНСТРУКТОР</span>
          <h2 id="visual-constructor-title">Представьте<br /><em>своё окно.</em></h2>
        </div>
        <p>Соберите визуальный образ будущей конструкции: выберите створки, способ открывания, цвет рамы и подоконника. Эскиз меняется сразу.</p>
      </div>

      <div className="window-constructor-layout">
        <div className="window-constructor-controls">
          <div className="window-constructor-step">
            <div className="window-constructor-step-heading"><span>01</span><b>КОЛИЧЕСТВО СТВОРОК</b></div>
            <div className="window-sash-options">
              {sashOptions.map((item) => (
                <button
                  type="button"
                  key={item.id}
                  className={sashCount === item.id ? "window-sash-option is-active" : "window-sash-option"}
                  aria-pressed={sashCount === item.id}
                  onClick={() => {
                    setSashCount(item.id);
                    if (item.id === "one" && openingStyle === "both") setOpeningStyle("tilt-right");
                  }}
                >
                  <span className={"window-sash-icon sash-icon-" + item.id}>
                    {Array.from({ length: item.id === "one" ? 1 : item.id === "two" ? 2 : 3 }, (_, index) => <i key={index} />)}
                  </span>
                  <b>{item.title}</b>
                  <small>{item.description}</small>
                </button>
              ))}
            </div>
          </div>

          <div className="window-constructor-step">
            <div className="window-constructor-step-heading"><span>02</span><b>СПОСОБ ОТКРЫВАНИЯ</b></div>
            <div className="window-opening-options">
              {availableOpeningOptions.map((item) => (
                <button
                  type="button"
                  key={item.id}
                  className={openingStyle === item.id ? "window-opening-option is-active" : "window-opening-option"}
                  aria-pressed={openingStyle === item.id}
                  onClick={() => setOpeningStyle(item.id)}
                >
                  <span className="window-opening-mark" aria-hidden="true">{item.id === "fixed" ? "—" : item.id === "both" ? "↔" : item.id.startsWith("tilt") ? "⌁" : item.id === "left" ? "←" : "→"}</span>
                  <span><b>{item.title}</b><small>{item.description}</small></span>
                  {openingStyle === item.id && <i aria-hidden="true">✓</i>}
                </button>
              ))}
            </div>
          </div>

          <div className="window-constructor-step">
            <div className="window-constructor-step-heading"><span>03</span><b>ЦВЕТ РАМЫ</b></div>
            <div className="window-color-options">
              {frameOptions.map((item) => (
                <button type="button" key={item.id} className={frameColor === item.id ? "window-color-option is-active" : "window-color-option"} onClick={() => setFrameColor(item.id)} aria-pressed={frameColor === item.id}>
                  <span className="window-color-swatch" style={{ background: item.swatch }} />
                  <span><b>{FRAME_COLOR_LABELS[item.id]}</b><small>{item.description}</small></span>
                  {frameColor === item.id && <i aria-hidden="true">✓</i>}
                </button>
              ))}
            </div>
          </div>

          <div className="window-constructor-step">
            <div className="window-constructor-step-heading"><span>04</span><b>ЦВЕТ ПОДОКОННИКА</b></div>
            <div className="window-sill-options">
              {sillOptions.map((item) => (
                <button type="button" key={item.id} className={sillColor === item.id ? "window-sill-option is-active" : "window-sill-option"} onClick={() => setSillColor(item.id)} aria-pressed={sillColor === item.id}>
                  <span style={{ background: item.surface }} />
                  <b>{SILL_COLOR_LABELS[item.id]}</b>
                </button>
              ))}
            </div>
          </div>
        </div>

        <aside className="window-constructor-preview">
          <div className="window-preview-topline"><span>ВАШ ЭСКИЗ</span><span>ОБНОВЛЯЕТСЯ В РЕАЛЬНОМ ВРЕМЕНИ</span></div>
          <div className="window-preview-canvas">
            <div className="window-preview-room-light" />
            <WindowPreview sashCount={sashCount} openingStyle={openingStyle} frameColor={frameColor} sillColor={sillColor} />
          </div>
          <div className="window-preview-summary">
            <span>{SASH_COUNT_LABELS[sashCount]}</span>
            <span>{OPENING_STYLE_LABELS[openingStyle]}</span>
            <span>{FRAME_COLOR_LABELS[frameColor]} · рама</span>
            <span>{SILL_COLOR_LABELS[sillColor]} · подоконник</span>
          </div>
          <div className="window-preview-note">Это эскиз пожеланий, а не точная визуализация готового изделия. Доступность цветов, схема открывания, размеры и итоговая комплектация подтверждаются менеджером. На предварительную цену эти настройки пока не влияют.</div>
          <Link className="window-preview-cta" href={calculatorHref}>Перенести эскиз в калькулятор <span>↗</span></Link>
        </aside>
      </div>
    </section>
  );
}
