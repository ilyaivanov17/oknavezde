"use client";

import Link from "next/link";
import { useEffect, useMemo, useState } from "react";
import type {
  PublicBlindPrice,
  PublicPricingCatalog,
  PublicWindowPrice,
} from "@/lib/quote";
import { formatRubles } from "@/lib/pricing-settings";
import type { ProfileBrand } from "@/lib/profile-brands";

type ConstructionChoice = {
  construction: "single" | "double" | "blind";
  row: PublicWindowPrice | PublicBlindPrice;
  pricePerSqm: number;
  hardware: string[];
  cheapestHardware: string;
};

type ProfileModel = {
  name: string;
  grade: string;
  choices: ConstructionChoice[];
};

type LoadState = "loading" | "ready" | "error";

const brandMatchers: Record<string, RegExp> = {
  rehau: /rehau/i,
  kbe: /\bkbe\b/i,
  brusbox: /brusbox/i,
  proplex: /proplex/i,
  novotex: /novotex/i,
  knipping: /knipping/i,
  kommerling: /kommerling/i,
  diamand: /diamand/i,
};

function lowestHardwarePrice(row: PublicWindowPrice) {
  const prices = Object.values(row.hardwarePrices).filter((value): value is number => typeof value === "number" && Number.isFinite(value));
  return prices.length ? Math.min(...prices) : null;
}

function makeChoice(
  construction: "single" | "double",
  row: PublicWindowPrice
): ConstructionChoice | null {
  const available = Object.entries(row.hardwarePrices)
    .filter((entry): entry is [string, number] => typeof entry[1] === "number" && Number.isFinite(entry[1]))
    .sort((left, right) => left[1] - right[1]);
  const price = lowestHardwarePrice(row);
  if (price === null || available.length === 0) return null;
  return {
    construction,
    row,
    pricePerSqm: price,
    hardware: Object.keys(row.hardwarePrices),
    cheapestHardware: available[0][0],
  };
}

function buildModels(catalog: PublicPricingCatalog, brand: ProfileBrand): ProfileModel[] {
  const matcher = brandMatchers[brand.slug];
  const models = new Map<string, ProfileModel>();

  function ensureModel(name: string, grade: string) {
    const key = name.toLocaleLowerCase("ru-RU");
    const existing = models.get(key);
    if (existing) return existing;
    const model = { name, grade, choices: [] };
    models.set(key, model);
    return model;
  }

  for (const construction of ["single", "double"] as const) {
    for (const row of catalog[construction]) {
      if (!matcher.test(row.name)) continue;
      const model = ensureModel(row.name, row.grade);
      const choice = makeChoice(construction, row);
      if (choice) model.choices.push(choice);
    }
  }

  for (const row of catalog.blind) {
    if (!matcher.test(row.name)) continue;
    const model = ensureModel(row.name, row.grade);
    model.choices.push({
      construction: "blind",
      row,
      pricePerSqm: row.pricePerSqm,
      hardware: [],
      cheapestHardware: "",
    });
  }

  return Array.from(models.values()).sort((left, right) => {
    const rank = (grade: string) => grade === "Эконом" ? 0 : grade === "Комфорт" ? 1 : 2;
    return rank(left.grade) - rank(right.grade) || left.name.localeCompare(right.name, "ru");
  });
}

function ProfileChoiceLink({ choice }: { choice: ConstructionChoice }) {
  const row = choice.row;
  const hardware = choice.cheapestHardware;
  const href = "/?construction=" + choice.construction
    + "&productId=" + encodeURIComponent(row.id)
    + "&grade=" + encodeURIComponent(row.grade)
    + (hardware ? "&hardware=" + encodeURIComponent(hardware) : "")
    + "#selection";
  const label = choice.construction === "single"
    ? "Одностворчатое"
    : choice.construction === "double"
      ? "Двухстворчатое"
      : "Глухое";

  return (
    <div className="profile-choice">
      <div className="profile-choice-copy">
        <span>{label}</span>
        <b>{formatRubles(Math.round(choice.pricePerSqm))} <small>/ м²</small></b>
        <small>{choice.construction === "blind" ? "Без фурнитуры" : "Фурнитура: " + choice.hardware.join(", ")}</small>
      </div>
      <Link href={href} aria-label={"Подобрать " + label.toLocaleLowerCase("ru") + " " + row.name}>↗</Link>
    </div>
  );
}

export default function ProfileDetail({ brand }: { brand: ProfileBrand }) {
  const [catalog, setCatalog] = useState<PublicPricingCatalog | null>(null);
  const [state, setState] = useState<LoadState>("loading");

  useEffect(() => {
    let active = true;
    fetch("/api/prices", { cache: "no-store" })
      .then(async (response) => {
        if (!response.ok) throw new Error("Не удалось загрузить каталог.");
        const data = await response.json() as PublicPricingCatalog;
        if (!active) return;
        setCatalog(data);
        setState("ready");
      })
      .catch(() => {
        if (active) setState("error");
      });
    return () => { active = false; };
  }, []);

  const models = useMemo(() => catalog ? buildModels(catalog, brand) : [], [catalog, brand]);
  const modelCount = models.length;
  const gradeLabels = Array.from(new Set(models.map((model) => model.grade)));

  return (
    <section className="profile-detail-content">
      <div className="shell">
        <div className="profile-detail-toolbar">
          <span>{brand.name} · КАТАЛОГ МОДЕЛЕЙ</span>
          {state === "ready" && <span>{modelCount} {modelCount === 1 ? "МОДЕЛЬ" : "МОДЕЛЕЙ"}</span>}
        </div>

        {state === "loading" && (
          <div className="profile-state"><span className="profile-loading-mark" /> Загружаем доступные модели и розничные цены…</div>
        )}

        {state === "error" && (
          <div className="profile-state profile-state-error">
            Не удалось загрузить актуальный каталог. Обновите страницу или попробуйте позже.
          </div>
        )}

        {state === "ready" && modelCount === 0 && (
          <div className="profile-state">В текущем прайс-листе пока нет позиций этой системы.</div>
        )}

        {state === "ready" && modelCount > 0 && (
          <>
            <div className="profile-grade-filter-note">
              <span>КЛАССЫ В ПРАЙСЕ</span>
              {gradeLabels.map((grade) => <b key={grade}>{grade}</b>)}
            </div>
            <div className="profile-model-grid">
              {models.map((model, index) => (
                <article className="profile-model-card" key={model.name}>
                  <div className="profile-model-head">
                    <span>{String(index + 1).padStart(2, "0")} / МОДЕЛЬ</span>
                    <b>{model.grade}</b>
                  </div>
                  <h2>{model.name}</h2>
                  <p className="profile-model-note">Варианты из действующего прайс-листа</p>
                  <div className="profile-choice-list">
                    {model.choices.map((choice) => (
                      <ProfileChoiceLink key={choice.construction + choice.row.id} choice={choice} />
                    ))}
                  </div>
                </article>
              ))}
            </div>
            <p className="profile-price-disclaimer">
              Показаны розничные ориентиры за м² с учётом текущей наценки сайта. Для глухих окон фурнитура не применяется. Стоимость готовой конструкции зависит от размеров и уточняется менеджером.
            </p>
          </>
        )}
      </div>
    </section>
  );
}
