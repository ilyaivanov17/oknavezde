"use client";

import Link from "next/link";
import { useEffect, useState, type FormEvent } from "react";
import {
  PRICING_CATEGORY_LABELS,
  type PricingCategory,
  type PricingSettings,
} from "@/lib/pricing-settings";

const categoryOrder: PricingCategory[] = ["single", "double", "blind", "balcony"];

type ViewState = "checking" | "login" | "ready" | "not_configured";

export default function AdminPanel() {
  const [view, setView] = useState<ViewState>("checking");
  const [settings, setSettings] = useState<PricingSettings | null>(null);
  const [draft, setDraft] = useState<Record<PricingCategory, string>>({
    single: "30",
    double: "30",
    blind: "30",
    balcony: "30",
  });
  const [password, setPassword] = useState("");
  const [message, setMessage] = useState("");
  const [busy, setBusy] = useState(false);

  async function loadSettings() {
    const response = await fetch("/api/admin/settings", { cache: "no-store" });
    if (response.status === 401) {
      setView("login");
      return;
    }
    if (!response.ok) throw new Error("Не удалось загрузить настройки.");
    const data = (await response.json()) as PricingSettings;
    setSettings(data);
    setDraft({
      single: String(data.markup.single),
      double: String(data.markup.double),
      blind: String(data.markup.blind),
      balcony: String(data.markup.balcony),
    });
    setView("ready");
  }

  useEffect(() => {
    let active = true;
    fetch("/api/admin/settings", { cache: "no-store" })
      .then(async (response) => {
        if (!active) return;
        if (response.status === 401) {
          setView("login");
          return;
        }
        if (!response.ok) throw new Error("Не удалось загрузить настройки.");
        const data = (await response.json()) as PricingSettings;
        if (!active) return;
        setSettings(data);
        setDraft({
          single: String(data.markup.single),
          double: String(data.markup.double),
          blind: String(data.markup.blind),
          balcony: String(data.markup.balcony),
        });
        setView("ready");
      })
      .catch(() => {
        if (active) {
          setMessage("Не удалось загрузить настройки. Обновите страницу.");
          setView("login");
        }
      });
    return () => { active = false; };
  }, []);

  async function handleLogin(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    setMessage("");
    try {
      const response = await fetch("/api/admin/login", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ password }),
      });
      if (response.status === 503) {
        setView("not_configured");
        return;
      }
      if (response.status === 401) {
        setMessage("Пароль не подошёл. Попробуйте ещё раз.");
        return;
      }
      if (!response.ok) throw new Error("Не удалось войти.");
      setPassword("");
      await loadSettings();
    } catch {
      setMessage("Не удалось выполнить вход. Проверьте соединение.");
    } finally {
      setBusy(false);
    }
  }

  async function saveSettings(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const markup = {
      single: Number(draft.single),
      double: Number(draft.double),
      blind: Number(draft.blind),
      balcony: Number(draft.balcony),
    };
    if (Object.values(markup).some((value) => !Number.isFinite(value) || value < 0 || value > 200)) {
      setMessage("Укажите наценку от 0 до 200% для каждой категории.");
      return;
    }

    setBusy(true);
    setMessage("");
    try {
      const response = await fetch("/api/admin/settings", {
        method: "PATCH",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ markup }),
      });
      if (response.status === 401) {
        setView("login");
        setMessage("Сессия завершилась. Войдите снова.");
        return;
      }
      if (!response.ok) throw new Error("Не удалось сохранить настройки.");
      const data = (await response.json()) as PricingSettings;
      setSettings(data);
      setDraft({
        single: String(data.markup.single),
        double: String(data.markup.double),
        blind: String(data.markup.blind),
        balcony: String(data.markup.balcony),
      });
      setMessage("Наценки сохранены. Розничные цены на сайте обновлены.");
    } catch {
      setMessage("Не удалось сохранить изменения. Проверьте доступ к файловой системе.");
    } finally {
      setBusy(false);
    }
  }

  async function logout() {
    await fetch("/api/admin/login", { method: "DELETE" });
    setSettings(null);
    setView("login");
    setMessage("Вы вышли из панели управления.");
  }

  return (
    <main className="admin-page">
      <div className="admin-shell">
        <Link className="admin-back" href="/">← На сайт «Окна Везде»</Link>
        <div className="admin-heading">
          <span className="eyebrow"><i className="section-mark" /> ПАНЕЛЬ УПРАВЛЕНИЯ</span>
          <h1>Управление<br /><em>наценкой.</em></h1>
          <p>Изменяйте розничную наценку отдельно для каждого вида конструкции. Закупочный прайс завода остаётся неизменным.</p>
        </div>

        {view === "checking" && <div className="admin-card">Проверяем доступ…</div>}

        {view === "not_configured" && (
          <div className="admin-card">
            <span className="eyebrow">НУЖНА НАСТРОЙКА</span>
            <h2>Задайте пароль администратора</h2>
            <p>Добавьте переменную <code>ADMIN_PASSWORD</code> в секреты Codespaces или в локальный файл <code>.env.local</code>, затем перезапустите dev-сервер.</p>
          </div>
        )}

        {view === "login" && (
          <form className="admin-card admin-login" onSubmit={handleLogin}>
            <span className="eyebrow">ЗАКРЫТЫЙ ДОСТУП</span>
            <h2>Вход для администратора</h2>
            <label className="form-field">
              <span>Пароль</span>
              <input type="password" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} required />
            </label>
            {message && <p className="admin-message" role="alert">{message}</p>}
            <button className="button button-dark form-submit" type="submit" disabled={busy}>
              {busy ? "Проверяем…" : "Войти"} <span>↗</span>
            </button>
          </form>
        )}

        {view === "ready" && settings && (
          <form className="admin-card admin-settings" onSubmit={saveSettings}>
            <div className="admin-card-head">
              <div>
                <span className="eyebrow">РОЗНИЧНАЯ ЦЕНОВАЯ ПОЛИТИКА</span>
                <h2>Наценка по категориям</h2>
              </div>
              <button className="admin-logout" type="button" onClick={logout}>Выйти ↗</button>
            </div>
            <div className="markup-list">
              {categoryOrder.map((category) => (
                <label className="markup-row" key={category}>
                  <span>{PRICING_CATEGORY_LABELS[category]}</span>
                  <span className="markup-input-wrap">
                    <input
                      type="number"
                      min="0"
                      max="200"
                      step="0.5"
                      value={draft[category]}
                      onChange={(event) => setDraft((current) => ({ ...current, [category]: event.target.value }))}
                      required
                    />
                    <b>%</b>
                  </span>
                </label>
              ))}
            </div>
            <div className="admin-formula">
              <b>Как формируется цена</b>
              <p>Для окон: площадь в м² × цена из прайса завода × (1 + наценка / 100).</p>
              <p>Для балконного блока: цена готовой конструкции из прайса × (1 + наценка / 100).</p>
              <p>Значения по умолчанию — 30%. Дополнительные опции и доставка в этот расчёт пока не входят.</p>
            </div>
            {message && <p className="admin-message" role="status">{message}</p>}
            <button className="button button-dark form-submit" type="submit" disabled={busy}>
              {busy ? "Сохраняем…" : "Сохранить наценки"} <span>↗</span>
            </button>
            <div className="admin-tools-nav">
              <Link href="/admin/prices">Редактировать заводской прайс <span>↗</span></Link>
              <Link href="/admin/leads">Открыть журнал заявок <span>↗</span></Link>
            </div>
            <p className="admin-updated">Последнее сохранение: {new Date(settings.updatedAt).toLocaleString("ru-RU")}</p>
          </form>
        )}

        <p className="admin-footnote">Административная часть предназначена для локального MVP в Codespaces. Для постоянной работы на опубликованном сайте настройки нужно перенести в базу данных.</p>
      </div>
    </main>
  );
}
