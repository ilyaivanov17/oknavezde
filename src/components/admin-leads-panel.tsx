"use client";

import Link from "next/link";
import { useEffect, useMemo, useState } from "react";
import { ADD_ON_LABELS, CONSTRUCTION_LABELS, FRAME_COLOR_LABELS, GLASS_LABELS, OPENING_STYLE_LABELS, SASH_COUNT_LABELS, SILL_COLOR_LABELS } from "@/lib/quote";
import { getProfileFinishDisplay } from "@/lib/profile-finishes";
import type { LeadRecord, LeadStatus } from "@/lib/lead-types";
import { formatRubles } from "@/lib/pricing-settings";

type LoadState = "loading" | "ready" | "unauthorized" | "error";

function formatDate(value: string) {
  const date = new Date(value);
  return Number.isFinite(date.getTime()) ? date.toLocaleString("ru-RU") : "Дата не указана";
}

function leadDimensions(lead: LeadRecord) {
  const spec = lead.specification;
  if (spec.construction === "balcony") {
    return "Оконная часть " + spec.width + " × " + spec.height + " мм · дверь " + spec.doorWidth + " × " + spec.doorHeight + " мм";
  }
  return spec.width + " × " + spec.height + " мм";
}

export default function AdminLeadsPanel() {
  const [leads, setLeads] = useState<LeadRecord[]>([]);
  const [loadState, setLoadState] = useState<LoadState>("loading");
  const [filter, setFilter] = useState<"all" | LeadStatus>("all");
  const [search, setSearch] = useState("");
  const [message, setMessage] = useState("");
  const [savingId, setSavingId] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    fetch("/api/admin/leads", { cache: "no-store" })
      .then(async (response) => {
        if (!active) return;
        if (response.status === 401) {
          setLoadState("unauthorized");
          return;
        }
        if (!response.ok) throw new Error("Не удалось загрузить заявки.");
        const data = await response.json() as LeadRecord[];
        if (!active) return;
        setLeads(data);
        setLoadState("ready");
      })
      .catch(() => {
        if (active) setLoadState("error");
      });
    return () => { active = false; };
  }, []);

  const filteredLeads = useMemo(() => {
    const query = search.trim().toLocaleLowerCase("ru-RU");
    return leads.filter((lead) => {
      const matchesStatus = filter === "all" || lead.status === filter;
      const matchesSearch = !query || [lead.name, lead.phone, lead.comment, lead.estimate.productName]
        .some((value) => value.toLocaleLowerCase("ru-RU").includes(query));
      return matchesStatus && matchesSearch;
    });
  }, [leads, filter, search]);

  async function changeStatus(id: string, status: LeadStatus) {
    setSavingId(id);
    setMessage("");
    try {
      const response = await fetch("/api/admin/leads", {
        method: "PATCH",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id, status }),
      });
      if (response.status === 401) {
        setLoadState("unauthorized");
        return;
      }
      if (!response.ok) throw new Error("Не удалось изменить статус.");
      const updated = await response.json() as LeadRecord;
      setLeads((current) => current.map((lead) => lead.id === id ? updated : lead));
      setMessage("Статус заявки обновлён.");
    } catch {
      setMessage("Не удалось обновить статус. Попробуйте ещё раз.");
    } finally {
      setSavingId(null);
    }
  }

  if (loadState === "loading") {
    return <main className="admin-page"><div className="admin-shell"><p>Загружаем журнал заявок…</p></div></main>;
  }

  if (loadState === "unauthorized") {
    return (
      <main className="admin-page">
        <div className="admin-shell">
          <Link className="admin-back" href="/admin">← В панель управления</Link>
          <div className="admin-card">
            <span className="eyebrow">ЗАКРЫТЫЙ РАЗДЕЛ</span>
            <h2>Войдите в панель управления</h2>
            <p>Для просмотра контактных данных клиентов требуется авторизация администратора.</p>
            <Link className="button button-dark form-submit" href="/admin">Перейти ко входу <span>↗</span></Link>
          </div>
        </div>
      </main>
    );
  }

  if (loadState === "error") {
    return <main className="admin-page"><div className="admin-shell"><Link className="admin-back" href="/admin">← В панель управления</Link><p className="form-error">Не удалось загрузить журнал. Обновите страницу.</p></div></main>;
  }

  const newCount = leads.filter((lead) => lead.status === "new").length;
  const contactedCount = leads.filter((lead) => lead.status === "contacted").length;
  const closedCount = leads.filter((lead) => lead.status === "closed").length;

  return (
    <main className="admin-page admin-leads-page">
      <div className="admin-shell admin-leads-shell">
        <div className="admin-top-links">
          <Link className="admin-back" href="/admin">← На главную админки</Link>
          <Link className="admin-back" href="/admin/prices">Заводской прайс ↗</Link>
        </div>
        <div className="admin-heading">
          <span className="eyebrow"><i className="section-mark" /> РАБОТА С КЛИЕНТАМИ</span>
          <h1>Журнал<br /><em>заявок.</em></h1>
          <p>Контакты, выбранные конструкции, размеры и предварительный расчёт. Меняйте статус, чтобы отслеживать обработку обращений.</p>
        </div>

        <div className="lead-stats">
          <div><b>{leads.length}</b><span>Всего</span></div>
          <div><b>{newCount}</b><span>Новые</span></div>
          <div><b>{contactedCount}</b><span>Связались</span></div>
          <div><b>{closedCount}</b><span>Завершены</span></div>
        </div>

        <div className="lead-tools">
          <input aria-label="Поиск заявок" type="search" placeholder="Имя, телефон, профиль или комментарий" value={search} onChange={(event) => setSearch(event.target.value)} />
          <select aria-label="Фильтр по статусу" value={filter} onChange={(event) => setFilter(event.target.value as "all" | LeadStatus)}>
            <option value="all">Все статусы</option>
            <option value="new">Новые</option>
            <option value="contacted">Связались</option>
            <option value="closed">Завершены</option>
          </select>
        </div>

        {message && <p className="admin-message" role="status">{message}</p>}

        <div className="lead-record-list">
          {filteredLeads.length === 0 ? (
            <div className="admin-card lead-empty">
              <h2>{leads.length === 0 ? "Заявок пока нет" : "Ничего не найдено"}</h2>
              <p>{leads.length === 0 ? "Новые обращения из калькулятора будут появляться здесь." : "Измените поисковый запрос или фильтр статуса."}</p>
            </div>
          ) : filteredLeads.map((lead) => (
            <article className="lead-record" key={lead.id}>
              <div className="lead-record-head">
                <div>
                  <span className="lead-record-date">{formatDate(lead.createdAt)}</span>
                  <h2>{lead.name}</h2>
                  <a className="lead-phone" href={"tel:" + lead.phone.replace(/[^\d+]/g, "")}>{lead.phone}</a>
                </div>
                <label className="lead-status-control">
                  <span>Статус заявки</span>
                  <select value={lead.status} disabled={savingId === lead.id} onChange={(event) => changeStatus(lead.id, event.target.value as LeadStatus)}>
                    <option value="new">Новая</option>
                    <option value="contacted">Связались</option>
                    <option value="closed">Завершена</option>
                  </select>
                </label>
              </div>

              <div className="lead-record-summary">
                <b>{CONSTRUCTION_LABELS[lead.specification.construction]}</b>
                <span>{lead.estimate.productName} · {lead.estimate.grade}</span>
                <span>{lead.specification.construction === "blind" ? "Без фурнитуры" : lead.estimate.hardwareName}</span>
                <span>{leadDimensions(lead)} · {lead.specification.quantity} шт.</span>
              </div>

              <div className="lead-record-total">
                <div><span>Предварительная розница</span><b>{formatRubles(lead.estimate.retailTotal)}</b></div>
                <div><span>Закупка по снимку прайса</span><b>{formatRubles(lead.estimate.supplierTotal)}</b></div>
                <small>Наценка в расчёте: {lead.estimate.markupPercent}%</small>
              </div>

              <details className="lead-record-details">
                <summary>Полная спецификация и комментарий</summary>
                <div>
                  <p>Приоритет остекления: {GLASS_LABELS[lead.specification.glassPriority]}</p>
                  <p>Створки: {SASH_COUNT_LABELS[lead.specification.sashCount ?? "two"]} · {OPENING_STYLE_LABELS[lead.specification.openingStyle ?? "tilt-right"]}</p>
                  <p>Базовый цвет профиля: {FRAME_COLOR_LABELS[lead.specification.frameColor ?? "white"]}</p>
                  <p>Отделка профиля: {getProfileFinishDisplay(lead.specification.profileFinishId)}</p>
                  <p>Цвет подоконника: {SILL_COLOR_LABELS[lead.specification.sillColor ?? "white"]}</p>
                  <p>Дополнения: {lead.specification.addOns.length ? lead.specification.addOns.map((item) => ADD_ON_LABELS[item]).join(", ") : "Не выбраны"}</p>
                  <p>Фурнитура: {lead.estimate.hardwareName}</p>
                  <p>Цена прайса: {formatRubles(lead.estimate.baseRate, 2)} {lead.estimate.unitName}</p>
                  {lead.estimate.areaSqm !== null && <p>Площадь одной конструкции: {lead.estimate.areaSqm.toFixed(2)} м²</p>}
                  <p>Комментарий: {lead.comment || "Не указан"}</p>
                  <p>Согласие: {lead.consentVersion || "Версия не записана"} · {lead.consentAt ? formatDate(lead.consentAt) : "Время не записано"}</p>
                  <a href={"tel:" + lead.phone.replace(/[^\d+]/g, "")}>Позвонить клиенту ↗</a>
                </div>
              </details>
            </article>
          ))}
        </div>
        <p className="admin-footnote">Журнал хранится локально в .data/leads.json внутри Codespace. Для промышленной эксплуатации потребуется постоянная база данных и установленный срок хранения персональных данных.</p>
      </div>
    </main>
  );
}
