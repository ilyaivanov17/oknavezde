"use client";

import { useMemo, useState, type FormEvent } from "react";
import {
  ADD_ON_LABELS,
  CONSTRUCTION_LABELS,
  GLASS_LABELS,
  FRAME_COLOR_LABELS,
  OPENING_STYLE_LABELS,
  SASH_COUNT_LABELS,
  SILL_COLOR_LABELS,
  type Hardware,
} from "@/lib/quote";
import { getProfileFinishDisplay } from "@/lib/profile-finishes";
import { formatRubles } from "@/lib/pricing-settings";
import { useQuote } from "@/components/quote-context";

type SubmitState = "idle" | "sending" | "success" | "error" | "invalid" | "not_configured" | "temporarily_unavailable";

export default function LeadForm() {
  const { specification, catalog } = useQuote();
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [comment, setComment] = useState("");
  const [consent, setConsent] = useState(false);
  const [submitState, setSubmitState] = useState<SubmitState>("idle");
  const [successTotal, setSuccessTotal] = useState<number | null>(null);
  const [successNotice, setSuccessNotice] = useState("");

  const dimensions = specification.construction === "balcony"
    ? "Окно: " + specification.width + " × " + specification.height + " мм; дверь: " + specification.doorWidth + " × " + specification.doorHeight + " мм"
    : specification.width + " × " + specification.height + " мм";

  const estimate = useMemo(() => {
    if (!catalog) return null;
    let unitPrice: number | null = null;
    if (specification.construction === "single" || specification.construction === "double") {
      const row = catalog[specification.construction].find((item) => item.id === specification.productId);
      const rate = row?.hardwarePrices[specification.hardware as Hardware];
      if (typeof rate === "number") {
        unitPrice = Math.round((rate * specification.width * specification.height / 1_000_000) / 100) * 100;
      }
    } else if (specification.construction === "blind") {
      const row = catalog.blind.find((item) => item.id === specification.productId);
      if (row) unitPrice = Math.round((row.pricePerSqm * specification.width * specification.height / 1_000_000) / 100) * 100;
    } else {
      const row = catalog.balcony.find((item) => item.id === specification.balconyOptionId);
      if (row) unitPrice = Math.round(row.pricePerUnit / 100) * 100;
    }
    if (unitPrice === null) return null;
    return { unitPrice, total: unitPrice * specification.quantity };
  }, [catalog, specification]);

  const productLabel = useMemo(() => {
    if (!catalog) return "";
    if (specification.construction === "single" || specification.construction === "double") {
      return catalog[specification.construction].find((row) => row.id === specification.productId)?.name ?? "";
    }
    if (specification.construction === "blind") {
      return catalog.blind.find((row) => row.id === specification.productId)?.name ?? "";
    }
    return catalog.balcony.find((row) => row.id === specification.balconyOptionId)?.name ?? "";
  }, [catalog, specification]);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const website = String(new FormData(event.currentTarget).get("website") ?? "");
    const validDimensions =
      Number.isInteger(specification.width) &&
      specification.width >= 300 && specification.width <= 6000 &&
      Number.isInteger(specification.height) &&
      specification.height >= 300 && specification.height <= 3500 &&
      Number.isInteger(specification.doorWidth) &&
      specification.doorWidth >= 300 && specification.doorWidth <= 1500 &&
      Number.isInteger(specification.doorHeight) &&
      specification.doorHeight >= 1200 && specification.doorHeight <= 3000 &&
      Number.isInteger(specification.quantity) &&
      specification.quantity >= 1 && specification.quantity <= 20;

    if (!validDimensions || !estimate) {
      setSubmitState("invalid");
      return;
    }

    setSubmitState("sending");
    try {
      const response = await fetch("/api/leads", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          name,
          phone,
          comment,
          consent,
          website,
          specification,
        }),
      });

      const result = await response.json().catch(() => ({}));
      if (response.status === 503 && result.error === "not_configured") {
        setSubmitState("not_configured");
        return;
      }
      if (response.status === 503 && result.error === "consent_storage_unavailable") {
        setSubmitState("temporarily_unavailable");
        return;
      }
      if (!response.ok) {
        setSubmitState("error");
        return;
      }
      setSuccessTotal(typeof result.retailTotal === "number" ? result.retailTotal : estimate.total);
      setSuccessNotice(
        result.notification === "saved_without_telegram"
          ? "Заявка сохранена на сайте. Уведомления в Telegram пока не подключены."
          : result.notification === "telegram_failed"
            ? "Заявка сохранена, но уведомление в Telegram не отправилось. Менеджер увидит её в журнале заявок."
            : "Заявка отправлена менеджеру."
      );
      setSubmitState("success");
    } catch {
      setSubmitState("error");
    }
  }

  if (submitState === "success") {
    return (
      <div className="lead-form-wrap">
        <div className="form-preview-state" role="status">
          <span className="form-preview-icon">✓</span>
          <span className="eyebrow">ЗАЯВКА ОТПРАВЛЕНА</span>
          <h3>Спасибо, {name.trim()}.</h3>
          <p>{successNotice} Предварительный ориентир по прайсу: <b>{formatRubles(successTotal ?? 0)}</b>. Окончательную стоимость подтвердит менеджер.</p>
          <button className="text-link" type="button" onClick={() => setSubmitState("idle")}>Отправить ещё одну заявку <span aria-hidden="true">↗</span></button>
        </div>
      </div>
    );
  }

  return (
    <div className="lead-form-wrap">
      <form className="lead-form" onSubmit={handleSubmit}>
        <div className="form-heading">
          <span className="eyebrow">ДАВАЙТЕ ОБСУДИМ</span>
          <h3>Почти готово.<br />Оставьте контакты.</h3>
          <p>Передадим менеджеру выбранную комплектацию и ваши пожелания.</p>
        </div>

        <div className="lead-summary">
          <span className="summary-label">ВАШ ЗАПРОС</span>
          <b>{CONSTRUCTION_LABELS[specification.construction]}</b>
          {productLabel && <span>Профиль: {productLabel}</span>}
          <span>{dimensions}</span>
          <span>Профиль: {specification.grade} · {specification.construction === "blind" ? "Без фурнитуры" : specification.hardware || "Фурнитура уточняется"}</span>
          <span>Количество: {specification.quantity} шт.</span>
          <span>{GLASS_LABELS[specification.glassPriority]}</span>
          <span>Визуальная конфигурация: {SASH_COUNT_LABELS[specification.sashCount]} · {OPENING_STYLE_LABELS[specification.openingStyle]}</span>
          <span>Цвет профиля: {FRAME_COLOR_LABELS[specification.frameColor]}</span>
          <span>Отделка профиля: {getProfileFinishDisplay(specification.profileFinishId)}</span>
          <span>Подоконник: {SILL_COLOR_LABELS[specification.sillColor]}</span>
          <small>Цвет профиля, отделка и схема створок — пожелания для обсуждения, не влияют на предварительную цену и подтверждаются менеджером.</small>
          {specification.addOns.length > 0 && (
            <span>Дополнительно: {specification.addOns.map((item) => ADD_ON_LABELS[item]).join(", ")}</span>
          )}
          {estimate && (
            <strong className="lead-estimate">Предварительно: {formatRubles(estimate.total)}</strong>
          )}
          <a href="#selection" className="summary-edit">Изменить параметры ↗</a>
        </div>

        <label className="form-field">
          <span>Как к вам обращаться</span>
          <input autoComplete="name" name="name" placeholder="Ваше имя" value={name} onChange={(event) => setName(event.target.value)} minLength={2} maxLength={80} required />
        </label>
        <label className="form-field">
          <span>Номер телефона</span>
          <input autoComplete="tel" name="phone" type="tel" inputMode="tel" placeholder="+7 (___) ___-__-__" value={phone} onChange={(event) => setPhone(event.target.value)} minLength={10} maxLength={24} required />
        </label>
        <label className="form-field">
          <span>Комментарий <i>необязательно</i></span>
          <textarea name="comment" placeholder="Например: окно в спальню, важна тишина..." value={comment} onChange={(event) => setComment(event.target.value)} maxLength={1000} rows={3} />
        </label>

        <label className="consent-field">
          <input type="checkbox" checked={consent} onChange={(event) => setConsent(event.target.checked)} required />
          <span>Согласен(на) на обработку контактных данных для ответа на мой запрос.</span>
        </label>
        <div className="honeypot" aria-hidden="true">
          <label>Не заполняйте это поле<input name="website" tabIndex={-1} autoComplete="off" /></label>
        </div>

        {submitState === "not_configured" && (
          <p className="form-error" role="alert">Telegram не настроен: заявка не отправлена. Добавьте TELEGRAM_BOT_TOKEN и TELEGRAM_CHAT_ID в секреты Codespaces.</p>
        )}
        {submitState === "temporarily_unavailable" && (
          <p className="form-error" role="alert">Форма временно недоступна из-за обновления базы данных. Повторите попытку позже.</p>
        )}
        {submitState === "invalid" && (
          <p className="form-error" role="alert">Проверьте размеры, количество и выбранную комплектацию.</p>
        )}
        {submitState === "error" && (
          <p className="form-error" role="alert">Не удалось отправить заявку. Проверьте соединение и попробуйте ещё раз.</p>
        )}

        <button className="button button-dark form-submit" type="submit" disabled={submitState === "sending"}>
          {submitState === "sending" ? "Отправляем..." : "Отправить заявку"}
          <span aria-hidden="true">↗</span>
        </button>
        <p className="form-note">Расчёт предварительный. Доставка, дополнительные опции и финальная конфигурация уточняются менеджером.</p>
      </form>
    </div>
  );
}
