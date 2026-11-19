"use client";

import { useState, type FormEvent } from "react";
import {
  ADD_ON_LABELS,
  CONSTRUCTION_LABELS,
  GLASS_LABELS,
  HARDWARE_LABELS,
  PROFILE_LABELS,
} from "@/lib/quote";
import { useQuote } from "@/components/quote-context";

type SubmitState = "idle" | "sending" | "success" | "error" | "invalid" | "not_configured";

export default function LeadForm() {
  const { specification } = useQuote();
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [comment, setComment] = useState("");
  const [consent, setConsent] = useState(false);
  const [submitState, setSubmitState] = useState<SubmitState>("idle");

  const dimensionText = specification.construction === "balcony"
    ? "Оконная часть: " + specification.width + " × " + specification.height + " мм; дверная часть: " + specification.doorWidth + " × " + specification.doorHeight + " мм"
    : specification.width + " × " + specification.height + " мм";

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const website = String(new FormData(event.currentTarget).get("website") ?? "");
    const validDimensions =
      Number.isInteger(specification.width) &&
      specification.width >= 300 && specification.width <= 6000 &&
      Number.isInteger(specification.height) &&
      specification.height >= 300 && specification.height <= 3500 &&
      (specification.construction !== "balcony" ||
        (Number.isInteger(specification.doorWidth) &&
          specification.doorWidth >= 300 && specification.doorWidth <= 1500 &&
          Number.isInteger(specification.doorHeight) &&
          specification.doorHeight >= 1200 && specification.doorHeight <= 3000)) &&
      Number.isInteger(specification.quantity) &&
      specification.quantity >= 1 && specification.quantity <= 20;

    if (!validDimensions) {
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
      if (!response.ok) {
        setSubmitState("error");
        return;
      }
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
          <p>Параметры переданы менеджеру. Он сможет связаться с вами по указанному телефону и уточнить детали.</p>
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
          <p>Передадим менеджеру ваши пожелания, чтобы разговор сразу был предметным.</p>
        </div>

        <div className="lead-summary">
          <span className="summary-label">ПАРАМЕТРЫ ЗАПРОСА</span>
          <b>{CONSTRUCTION_LABELS[specification.construction]} · {PROFILE_LABELS[specification.profile]}</b>
          <span>{dimensionText} · {specification.quantity} шт.</span>
          <span>{GLASS_LABELS[specification.glassPriority]}</span>
          <span>{HARDWARE_LABELS[specification.hardwarePriority]}</span>
          {specification.addOns.length > 0 && (
            <span>Дополнительно: {specification.addOns.map((item) => ADD_ON_LABELS[item]).join(", ")}</span>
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
          <p className="form-error" role="alert">Отправка ещё не настроена: заявка не отправлена. Добавьте TELEGRAM_BOT_TOKEN и TELEGRAM_CHAT_ID в секреты Codespaces.</p>
        )}
        {submitState === "invalid" && (
          <p className="form-error" role="alert">Проверьте размеры и количество: укажите целые значения в допустимых пределах.</p>
        )}
        {submitState === "error" && (
          <p className="form-error" role="alert">Не удалось отправить заявку. Проверьте соединение и попробуйте ещё раз.</p>
        )}

        <button className="button button-dark form-submit" type="submit" disabled={submitState === "sending"}>
          {submitState === "sending" ? "Отправляем..." : "Отправить заявку"}
          <span aria-hidden="true">↗</span>
        </button>
        <p className="form-note">Предварительный подбор не является точным расчётом стоимости. Окончательные параметры и цену менеджер уточнит отдельно.</p>
      </form>
    </div>
  );
}
