"use client";

import Link from "next/link";
import { useEffect, useMemo, useState } from "react";
import type { Construction, Hardware, PublicPricingCatalog } from "@/lib/quote";
import { PROFILE_BRANDS, type ProfileBrand } from "@/lib/profile-brands";

type PriceOption = {
  hardware: string;
  price: number;
};

type ComparableModel = {
  id: string;
  name: string;
  grade: string;
  options: PriceOption[];
  unit: "м²" | "шт.";
};

type SelectedComparison = {
  brand: ProfileBrand;
  models: ComparableModel[];
  model: ComparableModel | undefined;
  option: PriceOption | undefined;
};

type LoadState = "loading" | "ready" | "error";

const matchers: Record<string, RegExp> = {
  rehau: /rehau/i,
  kbe: /\bkbe\b/i,
  brusbox: /brusbox/i,
  proplex: /proplex/i,
  novotex: /novotex/i,
  knipping: /knipping/i,
  kommerling: /kommerling/i,
  diamand: /diamand/i,
};

const constructionOptions: { value: Construction; label: string; unit: string }[] = [
  { value: "single", label: "Одностворчатое окно", unit: "м²" },
  { value: "double", label: "Двухстворчатое окно", unit: "м²" },
  { value: "blind", label: "Глухое окно", unit: "м²" },
  { value: "balcony", label: "Балконный блок", unit: "шт." },
];

const grades = ["Эконом", "Комфорт", "Бизнес"];

function formatPrice(value: number) {
  return new Intl.NumberFormat("ru-RU", { maximumFractionDigits: 0 }).format(value) + " ₽";
}

function gradeRank(grade: string) {
  const index = grades.indexOf(grade);
  return index === -1 ? 99 : index;
}

function getModels(
  catalog: PublicPricingCatalog,
  brand: ProfileBrand,
  construction: Construction
): ComparableModel[] {
  const matcher = matchers[brand.slug];

  if (construction === "single" || construction === "double") {
    return catalog[construction]
      .filter((row) => matcher.test(row.name))
      .map((row) => ({
        id: row.id,
        name: row.name,
        grade: row.grade,
        unit: "м²" as const,
        options: (Object.entries(row.hardwarePrices) as [Hardware, number | undefined][])
          .filter((entry): entry is [Hardware, number] => typeof entry[1] === "number" && Number.isFinite(entry[1]))
          .map(([hardware, price]) => ({ hardware, price }))
          .sort((a, b) => a.price - b.price),
      }))
      .sort((a, b) => gradeRank(a.grade) - gradeRank(b.grade) || a.name.localeCompare(b.name, "ru"));
  }

  if (construction === "blind") {
    return catalog.blind
      .filter((row) => matcher.test(row.name))
      .map((row) => ({
        id: row.id,
        name: row.name,
        grade: row.grade,
        unit: "м²" as const,
        options: [{ hardware: "Без фурнитуры", price: row.pricePerSqm }],
      }))
      .sort((a, b) => gradeRank(a.grade) - gradeRank(b.grade) || a.name.localeCompare(b.name, "ru"));
  }

  return catalog.balcony
    .filter((row) => matcher.test(row.name))
    .map((row) => ({
      id: row.id,
      name: row.name,
      grade: row.grade,
      unit: "шт." as const,
      options: [{ hardware: row.hardware, price: row.pricePerUnit }],
    }))
    .sort((a, b) => gradeRank(a.grade) - gradeRank(b.grade) || a.name.localeCompare(b.name, "ru"));
}

export default function ProfileComparison() {
  const [catalog, setCatalog] = useState<PublicPricingCatalog | null>(null);
  const [loadState, setLoadState] = useState<LoadState>("loading");
  const [construction, setConstruction] = useState<Construction>("double");
  const [selectedSlugs, setSelectedSlugs] = useState<string[]>(["rehau", "kbe"]);
  const [selectedModels, setSelectedModels] = useState<Record<string, string>>({});
  const [selectedHardware, setSelectedHardware] = useState<Record<string, string>>({});

  useEffect(() => {
    let active = true;
    fetch("/api/prices", { cache: "no-store" })
      .then(async (response) => {
        if (!response.ok) throw new Error("Price catalogue request failed");
        const data = await response.json() as PublicPricingCatalog;
        if (!active) return;
        setCatalog(data);
        setLoadState("ready");
      })
      .catch(() => {
        if (active) setLoadState("error");
      });
    return () => { active = false; };
  }, []);

  const availableBySlug = useMemo(() => {
    if (!catalog) return {} as Record<string, ComparableModel[]>;
    return Object.fromEntries(
      PROFILE_BRANDS.map((brand) => [brand.slug, getModels(catalog, brand, construction)])
    ) as Record<string, ComparableModel[]>;
  }, [catalog, construction]);

  const availableBrands = PROFILE_BRANDS.filter((brand) => (availableBySlug[brand.slug]?.length ?? 0) > 0);

  const comparisons: SelectedComparison[] = selectedSlugs.flatMap((slug): SelectedComparison[] => {
    const brand = PROFILE_BRANDS.find((item) => item.slug === slug);
    if (!brand) return [];
    const models = availableBySlug[slug] ?? [];
    const requestedModel = selectedModels[slug];
    const model: ComparableModel | undefined = models.find((item) => item.id === requestedModel) ?? models[0];
    const requestedHardware = selectedHardware[slug];
    const option = model?.options.find((item) => item.hardware === requestedHardware) ?? model?.options[0];
    return [{ brand, models, model, option }];
  });

  function toggleBrand(brand: ProfileBrand, checked: boolean) {
    setSelectedSlugs((current) => {
      if (!checked) return current.filter((slug) => slug !== brand.slug);
      if (current.length >= 3 || current.includes(brand.slug)) return current;
      return [...current, brand.slug];
    });
  }

  const selectedConstruction = constructionOptions.find((item) => item.value === construction) ?? constructionOptions[1];
  const lowestComparison = comparisons.reduce<SelectedComparison | null>((lowest, current) => {
    if (!current.option) return lowest;
    if (!lowest?.option || current.option.price < lowest.option.price) return current;
    return lowest;
  }, null);

  return (
    <section className="profile-compare-content">
      <div className="shell">
        <div className="profile-compare-controls">
          <div className="profile-compare-control-block">
            <label htmlFor="compare-construction">01 / ТИП КОНСТРУКЦИИ</label>
            <select
              id="compare-construction"
              value={construction}
              onChange={(event) => {
                const nextConstruction = event.target.value as Construction;
                setConstruction(nextConstruction);
                setSelectedModels({});
                setSelectedHardware({});
                if (catalog) {
                  setSelectedSlugs((current) => current.filter((slug) => {
                    const brand = PROFILE_BRANDS.find((item) => item.slug === slug);
                    return brand ? getModels(catalog, brand, nextConstruction).length > 0 : false;
                  }));
                }
              }}
            >
              {constructionOptions.map((item) => (
                <option value={item.value} key={item.value}>{item.label}</option>
              ))}
            </select>
            <small>{construction === "balcony" ? "Стоимость готового блока за штуку" : "Цены для сравнения указаны за квадратный метр"}</small>
          </div>
          <div className="profile-compare-control-block profile-compare-brand-control">
            <label>02 / ВЫБЕРИТЕ СИСТЕМЫ · ДО 3</label>
            <div className="profile-compare-brand-options">
              {PROFILE_BRANDS.map((brand) => {
                const available = availableBrands.some((item) => item.slug === brand.slug);
                const checked = selectedSlugs.includes(brand.slug);
                return (
                  <label className={checked ? "compare-brand-option is-selected" : "compare-brand-option"} key={brand.slug}>
                    <input
                      type="checkbox"
                      checked={checked}
                      disabled={!available || (!checked && selectedSlugs.length >= 3)}
                      onChange={(event) => toggleBrand(brand, event.target.checked)}
                    />
                    <span>{brand.name}</span>
                  </label>
                );
              })}
            </div>
            <small>Сравнивайте только системы, для которых есть позиции выбранного типа в текущем прайсе.</small>
          </div>
        </div>

        {loadState === "loading" && (
          <div className="profile-state"><span className="profile-loading-mark" /> Загружаем розничные цены для сравнения…</div>
        )}
        {loadState === "error" && (
          <div className="profile-state profile-state-error">Не удалось загрузить актуальные цены. Обновите страницу или попробуйте позже.</div>
        )}
        {loadState === "ready" && selectedSlugs.length < 2 && (
          <div className="profile-compare-empty">Выберите минимум две профильные системы, чтобы увидеть сравнение.</div>
        )}
        {loadState === "ready" && selectedSlugs.length >= 2 && (
          <>
            <div className="profile-compare-results-heading">
              <div>
                <span className="eyebrow"><i className="section-mark" /> СРАВНЕНИЕ ПО ПРАЙСУ</span>
                <h2>Сопоставьте<br /><em>варианты.</em></h2>
              </div>
              <p>{selectedConstruction.label}. Выберите модель и вариант фурнитуры для каждой системы — стоимость обновится автоматически.</p>
            </div>

            <div className="profile-compare-grid" style={{ gridTemplateColumns: "repeat(" + comparisons.length + ", minmax(0, 1fr))" }}>
              {comparisons.map(({ brand, models, model, option }) => (
                <article className="profile-compare-card" key={brand.slug}>
                  <div className="profile-compare-card-top">
                    <span>{brand.accent}</span>
                    <small>{brand.name}</small>
                  </div>
                  {model ? (
                    <>
                      <label className="profile-compare-field">
                        <span>МОДЕЛЬ / ВАРИАНТ</span>
                        <select
                          value={model.id}
                          onChange={(event) => setSelectedModels((current) => ({ ...current, [brand.slug]: event.target.value }))}
                        >
                          {models.map((item) => (
                            <option value={item.id} key={item.id}>{item.name}</option>
                          ))}
                        </select>
                      </label>
                      <div className="profile-compare-grade">
                        <span>КЛАСС</span><b>{model.grade}</b>
                      </div>
                      <label className="profile-compare-field">
                        <span>{construction === "single" || construction === "double" ? "ФУРНИТУРА" : "КОМПЛЕКТАЦИЯ"}</span>
                        <select
                          value={option?.hardware ?? ""}
                          onChange={(event) => setSelectedHardware((current) => ({ ...current, [brand.slug]: event.target.value }))}
                          disabled={model.options.length < 2}
                        >
                          {model.options.map((item) => (
                            <option value={item.hardware} key={item.hardware}>{item.hardware}</option>
                          ))}
                        </select>
                      </label>
                      <div className="profile-compare-price">
                        <span>РОЗНИЧНЫЙ ОРИЕНТИР</span>
                        <strong>{option ? formatPrice(option.price) : "—"}</strong>
                        <small>за {model.unit}</small>
                      </div>
                      <Link
                        className="profile-compare-cta"
                        href={"/?construction=" + construction + (construction === "balcony" ? "&balconyOptionId=" : "&productId=") + encodeURIComponent(model.id) + "&grade=" + encodeURIComponent(model.grade) + ((construction === "single" || construction === "double") && option ? "&hardware=" + encodeURIComponent(option.hardware) : "") + "#selection"}
                      >
                        Выбрать эту модель <i>↗</i>
                      </Link>
                    </>
                  ) : (
                    <div className="profile-compare-no-model">Для выбранного типа конструкции позиции не найдены.</div>
                  )}
                </article>
              ))}
            </div>

            <div className="profile-compare-summary">
              <span>САМАЯ НИЗКАЯ ИЗ ВЫБРАННЫХ ЦЕН</span>
              <strong>{!lowestComparison?.option ? "—" : formatPrice(lowestComparison.option.price) + " / " + selectedConstruction.unit}</strong>
              <small>{lowestComparison ? "Наименьший ориентир сейчас у " + lowestComparison.brand.name + ". " : ""}Это сравнение выбранных позиций прайса, а не итоговая стоимость окна. Для честного сравнения выбирайте сопоставимые модели и комплектации.</small>
            </div>
          </>
        )}

        <div className="profile-compare-disclaimer">
          <b>Что именно сравниваем</b>
          <p>Класс, модель, варианты фурнитуры и розничный ориентир из текущего прайс-листа. Данные о сопротивлении теплопередаче, шумоизоляции, числе камер и гарантийных сроках здесь не приводятся, поскольку их нет в используемом прайсе. Окончательную комплектацию и стоимость подтверждает менеджер.</p>
        </div>
      </div>
    </section>
  );
}
