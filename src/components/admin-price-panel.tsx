"use client";

import Link from "next/link";
import { useEffect, useState, type FormEvent } from "react";
import type {
  BalconyPriceRow,
  BlindPriceRow,
  PriceCatalog,
  WindowPriceRow,
} from "@/lib/price-catalog";

type LoadState = "loading" | "ready" | "unauthorized" | "error";
type HardwareName = "VORNE" | "UPT" | "ROTO";
type WindowCategory = "single" | "double";

const hardwareNames: HardwareName[] = ["VORNE", "UPT", "ROTO"];
const grades = ["Эконом", "Комфорт", "Бизнес"] as const;

function formatUpdatedAt(value: string) {
  const date = new Date(value);
  if (!Number.isFinite(date.getTime()) || date.getTime() === 0) return "Ещё не редактировался";
  return date.toLocaleString("ru-RU");
}

export default function AdminPricePanel() {
  const [catalog, setCatalog] = useState<PriceCatalog | null>(null);
  const [loadState, setLoadState] = useState<LoadState>("loading");
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState("");

  useEffect(() => {
    let active = true;
    fetch("/api/admin/catalog", { cache: "no-store" })
      .then(async (response) => {
        if (!active) return;
        if (response.status === 401) {
          setLoadState("unauthorized");
          return;
        }
        if (!response.ok) throw new Error("Не удалось загрузить заводской прайс.");
        const data = await response.json() as PriceCatalog;
        if (!active) return;
        setCatalog(data);
        setLoadState("ready");
      })
      .catch(() => {
        if (active) setLoadState("error");
      });
    return () => { active = false; };
  }, []);

  function updateWindowRow(category: WindowCategory, id: string, patch: Partial<WindowPriceRow>) {
    setCatalog((current) => {
      if (!current) return current;
      return {
        ...current,
        [category]: current[category].map((row) => row.id === id ? { ...row, ...patch } : row),
      };
    });
  }

  function updateWindowPrice(category: WindowCategory, id: string, hardware: HardwareName, value: string) {
    setCatalog((current) => {
      if (!current) return current;
      return {
        ...current,
        [category]: current[category].map((row) => {
          if (row.id !== id) return row;
          const hardwarePrices = { ...row.hardwarePrices };
          if (value.trim() === "") {
            delete hardwarePrices[hardware];
          } else {
            hardwarePrices[hardware] = Number(value);
          }
          return { ...row, hardwarePrices };
        }),
      };
    });
  }

  function updateBlindRow(id: string, patch: Partial<BlindPriceRow>) {
    setCatalog((current) => current ? ({
      ...current,
      blind: current.blind.map((row) => row.id === id ? { ...row, ...patch } : row),
    }) : current);
  }

  function updateBalconyRow(id: string, patch: Partial<BalconyPriceRow>) {
    setCatalog((current) => current ? ({
      ...current,
      balcony: current.balcony.map((row) => row.id === id ? { ...row, ...patch } : row),
    }) : current);
  }

  async function saveCatalog(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!catalog) return;
    setBusy(true);
    setMessage("");
    try {
      const response = await fetch("/api/admin/catalog", {
        method: "PATCH",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ catalog }),
      });
      if (response.status === 401) {
        setLoadState("unauthorized");
        return;
      }
      const data = await response.json().catch(() => ({})) as PriceCatalog & { message?: string };
      if (!response.ok) {
        setMessage(data.message ?? "Не удалось сохранить прайс. Проверьте введённые значения.");
        return;
      }
      setCatalog(data);
      setMessage("Заводской прайс сохранён. Розничные цены пересчитаны с учётом действующих наценок.");
    } catch {
      setMessage("Не удалось сохранить прайс. Проверьте соединение и повторите попытку.");
    } finally {
      setBusy(false);
    }
  }

  if (loadState === "loading") {
    return <main className="admin-page"><div className="admin-shell"><p>Загружаем заводской прайс…</p></div></main>;
  }

  if (loadState === "unauthorized") {
    return (
      <main className="admin-page">
        <div className="admin-shell">
          <Link className="admin-back" href="/admin">← В панель управления</Link>
          <div className="admin-card">
            <span className="eyebrow">ЗАКРЫТЫЙ РАЗДЕЛ</span>
            <h2>Сначала войдите в панель управления</h2>
            <p>Откройте раздел управления, введите пароль администратора, затем вернитесь к заводскому прайсу.</p>
            <Link className="button button-dark form-submit" href="/admin">Перейти ко входу <span>↗</span></Link>
          </div>
        </div>
      </main>
    );
  }

  if (loadState === "error" || !catalog) {
    return <main className="admin-page"><div className="admin-shell"><Link className="admin-back" href="/admin">← В панель управления</Link><p className="form-error">Не удалось загрузить каталог. Обновите страницу.</p></div></main>;
  }

  const categories: { id: WindowCategory; title: string; rows: WindowPriceRow[] }[] = [
    { id: "single", title: "Одностворчатые окна", rows: catalog.single },
    { id: "double", title: "Двухстворчатые окна", rows: catalog.double },
  ];

  return (
    <main className="admin-page admin-catalog-page">
      <div className="admin-shell admin-catalog-shell">
        <div className="admin-top-links">
          <Link className="admin-back" href="/admin">← На главную админки</Link>
          <Link className="admin-back" href="/admin/leads">Журнал заявок ↗</Link>
        </div>
        <div className="admin-heading">
          <span className="eyebrow"><i className="section-mark" /> ЗАКУПОЧНЫЕ ЦЕНЫ</span>
          <h1>Заводской<br /><em>прайс.</em></h1>
          <p>Редактируйте цены завода, названия профилей и класс. Наценки задаются отдельно в панели управления. Покупатель видит только рассчитанную розничную стоимость.</p>
        </div>

        <form onSubmit={saveCatalog}>
          <div className="admin-catalog-meta">
            <span>74 позиции в четырёх категориях</span>
            <span>Последнее изменение: {formatUpdatedAt(catalog.updatedAt)}</span>
          </div>

          {categories.map((category, index) => (
            <details className="admin-price-section" key={category.id} open={index === 0}>
              <summary>
                <span>{category.title}</span>
                <small>{category.rows.length} поз.</small>
              </summary>
              <div className="admin-price-scroll">
                <div className="admin-price-grid admin-price-header">
                  <span>Профиль</span><span>Класс</span><span>VORNE ₽/м²</span><span>UPT ₽/м²</span><span>ROTO ₽/м²</span>
                </div>
                {category.rows.map((row) => (
                  <div className="admin-price-grid admin-price-row" key={row.id}>
                    <input aria-label="Название профиля" value={row.name} onChange={(event) => updateWindowRow(category.id, row.id, { name: event.target.value })} maxLength={120} required />
                    <select aria-label="Класс профиля" value={row.grade} onChange={(event) => updateWindowRow(category.id, row.id, { grade: event.target.value })}>
                      {grades.map((grade) => <option key={grade} value={grade}>{grade}</option>)}
                    </select>
                    {hardwareNames.map((hardware) => (
                      <input
                        key={hardware}
                        aria-label={hardware + " цена за квадратный метр"}
                        type="number"
                        inputMode="decimal"
                        min="0.01"
                        max="1000000"
                        step="0.01"
                        placeholder="—"
                        value={row.hardwarePrices[hardware] ?? ""}
                        onChange={(event) => updateWindowPrice(category.id, row.id, hardware, event.target.value)}
                      />
                    ))}
                  </div>
                ))}
              </div>
              <p className="admin-price-hint">Пустое поле означает, что такой вариант фурнитуры недоступен. Введённая цена включает соответствующую опцию в выбор калькулятора.</p>
            </details>
          ))}

          <details className="admin-price-section">
            <summary><span>Глухие окна</span><small>{catalog.blind.length} поз. · цена за м²</small></summary>
            <div className="admin-price-scroll">
              <div className="admin-price-grid admin-price-grid-simple admin-price-header"><span>Профиль</span><span>Класс</span><span>Цена ₽/м²</span></div>
              {catalog.blind.map((row) => (
                <div className="admin-price-grid admin-price-grid-simple admin-price-row" key={row.id}>
                  <input aria-label="Название профиля" value={row.name} onChange={(event) => updateBlindRow(row.id, { name: event.target.value })} maxLength={120} required />
                  <select aria-label="Класс профиля" value={row.grade} onChange={(event) => updateBlindRow(row.id, { grade: event.target.value })}>{grades.map((grade) => <option key={grade} value={grade}>{grade}</option>)}</select>
                  <input aria-label="Цена за квадратный метр" type="number" min="0.01" max="1000000" step="0.01" value={row.pricePerSqm} onChange={(event) => updateBlindRow(row.id, { pricePerSqm: Number(event.target.value) })} required />
                </div>
              ))}
            </div>
          </details>

          <details className="admin-price-section">
            <summary><span>Балконные блоки и нестандарт</span><small>{catalog.balcony.length} поз. · цена за конструкцию</small></summary>
            <div className="admin-price-scroll">
              <div className="admin-price-grid admin-price-grid-balcony admin-price-header"><span>Конструкция</span><span>Класс</span><span>Фурнитура</span><span>Цена ₽/шт.</span></div>
              {catalog.balcony.map((row) => (
                <div className="admin-price-grid admin-price-grid-balcony admin-price-row" key={row.id}>
                  <input aria-label="Название конструкции" value={row.name} onChange={(event) => updateBalconyRow(row.id, { name: event.target.value })} maxLength={180} required />
                  <select aria-label="Класс профиля" value={row.grade} onChange={(event) => updateBalconyRow(row.id, { grade: event.target.value })}>{grades.map((grade) => <option key={grade} value={grade}>{grade}</option>)}</select>
                  <input aria-label="Тип фурнитуры" value={row.hardware} onChange={(event) => updateBalconyRow(row.id, { hardware: event.target.value })} maxLength={80} required />
                  <input aria-label="Цена за конструкцию" type="number" min="0.01" max="1000000" step="0.01" value={row.pricePerUnit} onChange={(event) => updateBalconyRow(row.id, { pricePerUnit: Number(event.target.value) })} required />
                </div>
              ))}
            </div>
            <p className="admin-price-hint">Стоимость балконного блока хранится за готовую конструкцию, а не за м².</p>
          </details>

          <div className="admin-catalog-actions">
            {message && <p className="admin-message" role="status">{message}</p>}
            <button className="button button-dark form-submit" type="submit" disabled={busy}>
              {busy ? "Сохраняем прайс…" : "Сохранить заводской прайс"} <span>↗</span>
            </button>
            <p className="admin-updated">Покупатель не увидит эти закупочные цены. В публичный калькулятор передаются только розничные значения с наценкой.</p>
          </div>
        </form>
      </div>
    </main>
  );
}
