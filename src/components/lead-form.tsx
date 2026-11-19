"use client";

import { useState, type FormEvent } from "react";

export default function LeadForm() {
  const [submitted, setSubmitted] = useState(false);
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSubmitted(true);
  }

  return (
    <div className="lead-form-wrap">
      {submitted ? (
        <div className="form-preview-state" role="status">
          <span className="form-preview-icon">✓</span>
          <span className="eyebrow">ИНТЕРФЕЙС ФОРМЫ ГОТОВ</span>
          <h3>Спасибо, {name.trim() || "что заполнили форму"}.</h3>
          <p>Сейчас это демонстрационная версия: данные ещё не отправляются менеджеру. Следующим этапом подключим отправку заявки в Telegram или на Email.</p>
          <button className="text-link" type="button" onClick={() => setSubmitted(false)}>Вернуться к форме <span aria-hidden="true">↗</span></button>
        </div>
      ) : (
        <form className="lead-form" onSubmit={handleSubmit}>
          <div className="form-heading">
            <span className="eyebrow">ДАВАЙТЕ ОБСУДИМ</span>
            <h3>Расскажите, что<br />хотите изменить.</h3>
            <p>Оставьте контакты — интерфейс заявки уже готов к подключению отправки.</p>
          </div>
          <label className="form-field">
            <span>Как к вам обращаться</span>
            <input autoComplete="name" name="name" placeholder="Ваше имя" value={name} onChange={(event) => setName(event.target.value)} required />
          </label>
          <label className="form-field">
            <span>Номер телефона</span>
            <input autoComplete="tel" name="phone" type="tel" placeholder="+7 (___) ___-__-__" value={phone} onChange={(event) => setPhone(event.target.value)} required />
          </label>
          <button className="button button-dark form-submit" type="submit">Подготовить заявку <span aria-hidden="true">↗</span></button>
          <p className="form-note">Демонстрационная форма. После подключения Telegram или Email данные начнут передаваться менеджеру.</p>
        </form>
      )}
    </div>
  );
}