"use client";

import Link from "next/link";
import { useEffect, useId, useMemo, useState } from "react";
import type { Construction, GlassPriority, Hardware, PublicPricingCatalog } from "@/lib/quote";
import { PROFILE_BRANDS, type ProfileBrand } from "@/lib/profile-brands";
import WindowVisualConstructor from "@/components/window-visual-constructor";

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
  kbe: /\\bkbe\\b/i,
  brusbox: /brusbox/i,
  proplex: /proplex/i,
  novotex: /novotex/i,
  knipping: /knipping/i,
  kommerling: /kommerling/i,
  diamand: /diamand/i,
};

const constructionOptions: { value: Construction; label: string; unit: "м²" | "шт."; compact: string }[] = [
  { value: "single", label: "Одностворчатое окно", unit: "м²", compact: "Одностворчатое" },
  { value: "double", label: "Двухстворчатое окно", unit: "м²", compact: "Двухстворчатое" },
  { value: "blind", label: "Глухое окно", unit: "м²", compact: "Глухое" },
  { value: "balcony", label: "Балконный блок", unit: "шт.", compact: "Балконный блок" },
];

const grades = ["Эконом", "Комфорт", "Бизнес"];

const glazingOptions: {
  id: GlassPriority;
  number: string;
  title: string;
  subtitle: string;
  description: string;
}[] = [
  {
    id: "no_preference",
    number: "01",
    title: "Помогите выбрать",
    subtitle: "Пока без предпочтений",
    description: "Оставим выбор стеклопакета на обсуждение. Менеджер поможет подобрать решение под помещение и условия.",
  },
  {
    id: "warmth",
    number: "02",
    title: "Сохранить тепло",
    subtitle: "Приоритет — тепло",
    description: "Отметим пожелание по сохранению тепла в помещении. Конкретный состав стеклопакета будет уточнён отдельно.",
  },
  {
    id: "quiet",
    number: "03",
    title: "Больше тишины",
    subtitle: "Приоритет — тишина",
    description: "Отметим пожелание по снижению уличного шума. Подходящее решение по остеклению менеджер уточнит отдельно.",
  },
];

const inspirationPhotos = [
  {
    image: "https://images.unsplash.com/photo-1773754532196-014342510e64?auto=format&fit=crop&fm=jpg&ixid=NHwxMjA3fDA%3D&ixlib=rb-4.1.0&q=60&w=3000",
    title: "Современное окно в интерьере",
    caption: "Свет, пространство и вид за окном",
    photographer: "Clay Banks",
    source: "https://unsplash.com/photos/modern-living-room-with-stylish-furniture-and-large-windows-FL-ZcDK8tMo",
  },
  {
    image: "https://images.unsplash.com/photo-1659956608657-8d649f07da6b?auto=format&fit=crop&fm=jpg&ixid=NHwxMjA3fDA%3D&ixlib=rb-4.1.0&q=60&w=3000",
    title: "Мягкий дневной свет",
    caption: "Фотопример жилого пространства с окном",
    photographer: "Llana",
    source: "https://unsplash.com/photos/a-living-room-with-a-large-window-LGVvymcWZzg",
  },
  {
    image: "https://images.unsplash.com/photo-1676389317353-1d553659ea69?auto=format&fit=crop&fm=jpg&ixid=NHwxMjA3fDA%3D&ixlib=rb-4.1.0&q=60&w=3000",
    title: "Уют в любое время года",
    caption: "Окно как часть домашней атмосферы",
    photographer: "Evan Wise",
    source: "https://unsplash.com/photos/a-living-room-filled-with-furniture-and-a-large-window-tCZEqwk0wQw",
  },
];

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

function WindowSketch({ construction }: { construction: Construction }) {
  const gradientId = useId().replace(/:/g, "");
  const isBalcony = construction === "balcony";
  const isDouble = construction === "double";
  const isBlind = construction === "blind";

  return (
    <svg className="compare-window-sketch" viewBox="0 0 320 190" role="img" aria-label="Иллюстрация формы выбранной конструкции">
      <defs>
        <linearGradient id={gradientId + "-glass"} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stopColor="#f8f5ec" />
          <stop offset="100%" stopColor="#cbd7d0" />
        </linearGradient>
        <linearGradient id={gradientId + "-frame"} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stopColor="#e6e1d5" />
          <stop offset="100%" stopColor="#b9b5a9" />
        </linearGradient>
      </defs>
      <ellipse cx="160" cy="169" rx="112" ry="8" fill="#202923" opacity=".08" />
      <rect x="32" y="16" width="256" height="146" rx="3" fill={"url(#" + gradientId + "-frame)"} />
      <rect x="42" y="26" width="236" height="126" fill="#bfc8c1" />
      {isBalcony ? (
        <>
          <rect x="49" y="33" width="91" height="112" fill={"url(#" + gradientId + "-glass)"} stroke="#a3aa9f" strokeWidth="5" />
          <rect x="149" y="33" width="120" height="112" fill={"url(#" + gradientId + "-glass)"} stroke="#a3aa9f" strokeWidth="5" />
          <path d="M209 36V142" stroke="#a3aa9f" strokeWidth="4" />
          <path d="M250 86V101" stroke="#8b8d81" strokeWidth="3" strokeLinecap="round" />
          <path d="M51 94H138" stroke="#ffffff" strokeWidth="1" opacity=".46" />
          <path d="M151 94H267" stroke="#ffffff" strokeWidth="1" opacity=".46" />
        </>
      ) : isDouble ? (
        <>
          <rect x="49" y="33" width="106" height="112" fill={"url(#" + gradientId + "-glass)"} stroke="#a3aa9f" strokeWidth="5" />
          <rect x="165" y="33" width="104" height="112" fill={"url(#" + gradientId + "-glass)"} stroke="#a3aa9f" strokeWidth="5" />
          <path d="M151 34V144" stroke="#a3aa9f" strokeWidth="5" />
          <path d="M61 45L143 45" stroke="#ffffff" strokeWidth="1" opacity=".55" />
          <path d="M177 45L257 45" stroke="#ffffff" strokeWidth="1" opacity=".55" />
          <path d="M145 85H151" stroke="#8b8d81" strokeWidth="3" strokeLinecap="round" />
        </>
      ) : isBlind ? (
        <>
          <rect x="49" y="33" width="220" height="112" fill={"url(#" + gradientId + "-glass)"} stroke="#a3aa9f" strokeWidth="5" />
          <path d="M62 45L254 45" stroke="#ffffff" strokeWidth="1" opacity=".55" />
        </>
      ) : (
        <>
          <rect x="49" y="33" width="220" height="112" fill={"url(#" + gradientId + "-glass)"} stroke="#a3aa9f" strokeWidth="5" />
          <path d="M61 45L254 45" stroke="#ffffff" strokeWidth="1" opacity=".55" />
          <path d="M261 87V101" stroke="#8b8d81" strokeWidth="3" strokeLinecap="round" />
        </>
      )}
      <path d="M22 164H298" stroke="#b8b2a5" strokeWidth="2" />
      <path d="M31 169H289" stroke="#ffffff" strokeWidth="1" opacity=".7" />
    </svg>
  );
}

function GlazingPreferenceVisual({ priority }: { priority: GlassPriority }) {
  return (
    <svg className={"glazing-preference-illustration glazing-" + priority} viewBox="0 0 360 220" role="img" aria-label="Схематичная иллюстрация пожелания к остеклению">
      <defs>
        <linearGradient id="glazingGlass" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stopColor="#f9f5e9" stopOpacity=".9" />
          <stop offset="100%" stopColor="#b8cbc1" stopOpacity=".55" />
        </linearGradient>
        <linearGradient id="glazingFrame" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stopColor="#eee9dd" />
          <stop offset="100%" stopColor="#b5b0a4" />
        </linearGradient>
      </defs>
      <ellipse cx="180" cy="198" rx="112" ry="8" fill="#1d2821" opacity=".08" />
      <rect x="76" y="21" width="208" height="165" rx="2" fill="url(#glazingFrame)" />
      <rect x="88" y="33" width="184" height="141" fill="url(#glazingGlass)" stroke="#9da99e" strokeWidth="4" />
      <path d="M180 34V173" stroke="#9da99e" strokeWidth="4" />
      <path d="M101 47H168M192 47H259" stroke="#fff" strokeWidth="2" opacity=".52" />
      {priority === "warmth" && (
        <>
          <circle cx="38" cy="73" r="17" fill="#d5b77d" opacity=".85" />
          <path d="M38 43V34M38 112V103M8 73H0M76 73H67M17 52L10 45M66 101L59 94M17 94L10 101M66 45L59 52" stroke="#c5a36e" strokeWidth="2" strokeLinecap="round" />
          <path d="M47 63C63 55 70 67 70 78M47 83C61 92 67 85 70 78" stroke="#ba965b" strokeWidth="2.5" strokeLinecap="round" fill="none" />
          <path d="M292 60C309 52 322 58 327 69M292 92C309 84 322 90 327 101M292 124C309 116 322 122 327 133" stroke="#ba965b" strokeWidth="2" strokeLinecap="round" fill="none" opacity=".65" />
        </>
      )}
      {priority === "quiet" && (
        <>
          <path d="M17 58H27L41 47V90L27 79H17Z" fill="#bd9d69" opacity=".8" />
          <path d="M48 55C60 64 60 75 48 84M60 44C80 60 80 80 60 96M72 34C100 58 100 82 72 106" stroke="#bd9d69" strokeWidth="2.2" strokeLinecap="round" fill="none" />
          <path d="M291 55C301 64 301 75 291 84M303 44C323 60 323 80 303 96M315 34C339 58 339 82 315 106" stroke="#bd9d69" strokeWidth="1.7" strokeLinecap="round" fill="none" opacity=".28" />
          <path d="M267 112L277 122L267 132" stroke="#8c9c91" strokeWidth="2" fill="none" strokeLinecap="round" strokeLinejoin="round" />
        </>
      )}
      {priority === "no_preference" && (
        <>
          <circle cx="42" cy="60" r="13" fill="#d7c59f" opacity=".7" />
          <path d="M42 38V31M42 89V82M20 60H13M71 60H64" stroke="#c4aa7e" strokeWidth="2" strokeLinecap="round" />
          <path d="M23 117L47 101M23 137L58 114M292 117L316 101M292 137L327 114" stroke="#a9bbb0" strokeWidth="2" strokeLinecap="round" opacity=".7" />
        </>
      )}
      <path d="M88 186H272" stroke="#a69b82" strokeWidth="2" />
      <path d="M97 192H263" stroke="#fff" strokeWidth="1" opacity=".8" />
    </svg>
  );
}

export default function ProfileComparison() {
  const [catalog, setCatalog] = useState<PublicPricingCatalog | null>(null);
  const [loadState, setLoadState] = useState<LoadState>("loading");
  const [construction, setConstruction] = useState<Construction>("double");
  const [selectedSlugs, setSelectedSlugs] = useState<string[]>(["rehau", "kbe"]);
  const [selectedModels, setSelectedModels] = useState<Record<string, string>>({});
  const [selectedHardware, setSelectedHardware] = useState<Record<string, string>>({});
  const [glassPriority, setGlassPriority] = useState<GlassPriority>("no_preference");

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
  const rankedComparisons = comparisons
    .filter((item) => item.option)
    .sort((left, right) => (left.option?.price ?? 0) - (right.option?.price ?? 0));
  const lowestComparison = rankedComparisons[0] ?? null;
  const highestPrice = rankedComparisons.reduce((highest, item) => Math.max(highest, item.option?.price ?? 0), 0);
  const priceSpread = rankedComparisons.length > 1
    ? (rankedComparisons[rankedComparisons.length - 1].option?.price ?? 0) - (rankedComparisons[0].option?.price ?? 0)
    : 0;

  return (
    <section className="profile-compare-content">
      <div className="shell">
        <div className="compare-intro-row">
          <div>
            <span className="eyebrow"><i className="section-mark" /> ИНТЕРАКТИВНЫЙ ПОДБОР</span>
            <h2>Сравнение,<br /><em>которое понятно.</em></h2>
          </div>
          <p>Выберите одинаковый тип конструкции, а затем настройте конкретные модели. Мы покажем различия в ассортименте, комплектации и ориентировочной стоимости.</p>
        </div>

        <div className="compare-builder">
          <div className="compare-builder-top">
            <span>01 <b>ФОРМАТ ОКНА</b></span>
            <small>Сначала выберите, что будем сравнивать</small>
          </div>
          <div className="compare-construction-tabs" role="group" aria-label="Тип конструкции">
            {constructionOptions.map((item) => (
              <button
                className={construction === item.value ? "compare-construction-tab is-active" : "compare-construction-tab"}
                type="button"
                key={item.value}
                aria-pressed={construction === item.value}
                onClick={() => {
                  setConstruction(item.value);
                  setSelectedModels({});
                  setSelectedHardware({});
                  if (catalog) {
                    setSelectedSlugs((current) => current.filter((slug) => {
                      const brand = PROFILE_BRANDS.find((candidate) => candidate.slug === slug);
                      return brand ? getModels(catalog, brand, item.value).length > 0 : false;
                    }));
                  }
                }}
              >
                <span className="compare-tab-icon" aria-hidden="true">
                  <svg viewBox="0 0 32 24" fill="none">
                    <rect x="2" y="2" width="28" height="20" stroke="currentColor" strokeWidth="1.4" />
                    {item.value === "double" && <path d="M16 2V22" stroke="currentColor" strokeWidth="1.2" />}
                    {item.value === "balcony" && <><path d="M12 2V22M22 2V22" stroke="currentColor" strokeWidth="1.2" /><path d="M26 12V15" stroke="currentColor" /></>}
                    {item.value === "single" && <path d="M5 5H27V19H5Z" stroke="currentColor" strokeWidth=".8" opacity=".5" />}
                  </svg>
                </span>
                <span>{item.compact}</span>
                {construction === item.value && <i aria-hidden="true">✓</i>}
              </button>
            ))}
          </div>

          <div className="compare-builder-bottom">
            <div className="compare-builder-top">
              <span>02 <b>ПРОФИЛЬНЫЕ СИСТЕМЫ</b></span>
              <small>Выберите от двух до трёх для сравнения</small>
            </div>
            <div className="compare-brand-picker">
              {PROFILE_BRANDS.map((brand) => {
                const available = availableBrands.some((item) => item.slug === brand.slug);
                const checked = selectedSlugs.includes(brand.slug);
                return (
                  <button
                    type="button"
                    key={brand.slug}
                    className={"compare-brand-chip" + (checked ? " is-selected" : "")}
                    disabled={loadState !== "ready" || !available || (!checked && selectedSlugs.length >= 3)}
                    aria-pressed={checked}
                    onClick={() => toggleBrand(brand, !checked)}
                  >
                    <span>{brand.accent}</span>{brand.name}
                    {checked && <i aria-hidden="true">✓</i>}
                  </button>
                );
              })}
            </div>
            <div className="compare-builder-foot">
              <span>{selectedSlugs.length} ИЗ 3 ВЫБРАНО</span>
              <span>{selectedConstruction.label} · цена за {selectedConstruction.unit}</span>
            </div>
          </div>
        </div>

        <WindowVisualConstructor glassPriority={glassPriority} />

        <section className="compare-glazing-section" aria-labelledby="compare-glazing-title">
          <div className="compare-glazing-heading">
            <div>
              <span className="eyebrow"><i className="section-mark" /> ДОПОЛНИТЕЛЬНЫЙ ВЫБОР</span>
              <h2 id="compare-glazing-title">Какой комфорт<br /><em>важнее вам?</em></h2>
            </div>
            <p>Это пожелание к будущему стеклопакету. Оно попадёт в заявку, а точный состав остекления менеджер подберёт отдельно.</p>
          </div>
          <div className="compare-glazing-layout">
            <div className="compare-glazing-options">
              {glazingOptions.map((item) => (
                <button
                  className={glassPriority === item.id ? "compare-glazing-option is-active" : "compare-glazing-option"}
                  type="button"
                  key={item.id}
                  onClick={() => setGlassPriority(item.id)}
                  aria-pressed={glassPriority === item.id}
                >
                  <span className="compare-glazing-option-number">{item.number}</span>
                  <span className="compare-glazing-option-copy"><b>{item.title}</b><small>{item.subtitle}</small></span>
                  <i aria-hidden="true">{glassPriority === item.id ? "✓" : "↗"}</i>
                </button>
              ))}
            </div>
            <div className="compare-glazing-visual">
              <div className="compare-glazing-visual-top"><span>ВАШ ПРИОРИТЕТ</span><span>СХЕМА ДЛЯ ПОНИМАНИЯ</span></div>
              <GlazingPreferenceVisual priority={glassPriority} />
              <h3>{glazingOptions.find((item) => item.id === glassPriority)?.title}</h3>
              <p>{glazingOptions.find((item) => item.id === glassPriority)?.description}</p>
              <small>Иллюстрация условная и не обозначает число стёкол или технические характеристики.</small>
              <Link className="compare-glazing-to-calculator" href={"/?construction=" + construction + "&glassPriority=" + glassPriority + "#selection"}>
                Передать пожелание в калькулятор <span>↗</span>
              </Link>
            </div>
          </div>
          <div className="compare-glazing-footnote">
            <span>ПОМНИТЕ</span>
            <p>Выбранное пожелание не меняет цену в этом сравнении: текущий прайс отдельно не тарифицирует варианты стеклопакета. Оно передаётся в заявку как ориентир для дальнейшего подбора.</p>
          </div>
        </section>

        {loadState === "loading" && (
          <div className="profile-state"><span className="profile-loading-mark" /> Загружаем розничные цены для сравнения…</div>
        )}
        {loadState === "error" && (
          <div className="profile-state profile-state-error">Не удалось загрузить актуальные цены. Обновите страницу или попробуйте позже.</div>
        )}
        {loadState === "ready" && selectedSlugs.length < 2 && (
          <div className="profile-compare-empty">Добавьте ещё одну систему — и сравнение появится здесь.</div>
        )}
        {loadState === "ready" && selectedSlugs.length >= 2 && (
          <>
            <div className="compare-result-topline">
              <div>
                <span className="eyebrow"><i className="section-mark" /> 03 / РЕЗУЛЬТАТ СРАВНЕНИЯ</span>
                <h2>Ваши варианты<br /><em>рядом.</em></h2>
              </div>
              <div className="compare-result-count"><strong>{comparisons.length.toString().padStart(2, "0")}</strong><span>СИСТЕМЫ<br />В СРАВНЕНИИ</span></div>
            </div>

            <div className="profile-compare-grid" style={{ gridTemplateColumns: "repeat(" + comparisons.length + ", minmax(0, 1fr))" }}>
              {comparisons.map(({ brand, models, model, option }, index) => {
                const priceWidth = option && highestPrice > 0 ? Math.max(8, (option.price / highestPrice) * 100) : 0;
                const isLowest = Boolean(option && lowestComparison?.brand.slug === brand.slug);
                const calculatorHref = model
                  ? "/?construction=" + construction
                    + (construction === "balcony" ? "&balconyOptionId=" : "&productId=") + encodeURIComponent(model.id)
                    + "&grade=" + encodeURIComponent(model.grade)
                    + ((construction === "single" || construction === "double") && option ? "&hardware=" + encodeURIComponent(option.hardware) : "")
                    + "&glassPriority=" + glassPriority + "#selection"
                  : "/#selection";

                return (
                  <article className={"profile-compare-card" + (isLowest ? " is-lowest" : "")} data-brand={brand.slug} key={brand.slug}>
                    <div className="compare-card-heading">
                      <div className="compare-brand-monogram">{brand.accent}</div>
                      <div className="compare-brand-heading-copy">
                        <span>СИСТЕМА 0{index + 1}</span>
                        <h3>{brand.name}</h3>
                      </div>
                      {isLowest && <span className="compare-lowest-badge">НИЖЕ ПО ЦЕНЕ</span>}
                    </div>

                    <div className="compare-window-stage">
                      <div className="compare-window-stage-top"><span>КОНФИГУРАЦИЯ</span><span>{selectedConstruction.compact.toUpperCase()}</span></div>
                      <WindowSketch construction={construction} />
                      <small>Схематичное изображение типа конструкции</small>
                    </div>

                    {model ? (
                      <>
                        <label className="compare-select-field">
                          <span>МОДЕЛЬ ПРОФИЛЯ</span>
                          <select
                            value={model.id}
                            onChange={(event) => setSelectedModels((current) => ({ ...current, [brand.slug]: event.target.value }))}
                          >
                            {models.map((item) => (
                              <option value={item.id} key={item.id}>{item.name}</option>
                            ))}
                          </select>
                        </label>

                        <div className="compare-card-meta">
                          <span>КЛАСС КОМПЛЕКТАЦИИ</span>
                          <b className={"compare-grade-pill grade-" + (model.grade === "Эконом" ? "economy" : model.grade === "Комфорт" ? "comfort" : "business")}>{model.grade}</b>
                        </div>

                        <div className="compare-hardware-block">
                          <span>{construction === "single" || construction === "double" ? "ВАРИАНТ ФУРНИТУРЫ" : "КОМПЛЕКТАЦИЯ"}</span>
                          {model.options.length > 1 ? (
                            <div className="compare-hardware-options">
                              {model.options.map((item) => (
                                <button
                                  type="button"
                                  key={item.hardware}
                                  className={(option?.hardware === item.hardware ? "is-active" : "")}
                                  onClick={() => setSelectedHardware((current) => ({ ...current, [brand.slug]: item.hardware }))}
                                >
                                  {item.hardware}
                                </button>
                              ))}
                            </div>
                          ) : (
                            <div className="compare-hardware-single">{option?.hardware ?? "Не указана"}</div>
                          )}
                        </div>

                        <div className="compare-price-block">
                          <div className="compare-price-label"><span>РОЗНИЧНЫЙ ОРИЕНТИР</span><i>₽</i></div>
                          <div className="compare-price-value">{option ? formatPrice(option.price) : "—"}</div>
                          <div className="compare-price-unit">за {model.unit} <span>· цена из текущего прайса</span></div>
                          <div className="compare-price-track">
                            <div className="compare-price-track-fill" style={{ width: priceWidth + "%" }} />
                          </div>
                          <div className="compare-price-track-caption"><span>Относительно максимума в подборке</span><b>{option && highestPrice ? Math.round((option.price / highestPrice) * 100) + "%" : "—"}</b></div>
                        </div>

                        <Link className="profile-compare-cta" href={calculatorHref}>
                          Выбрать эту модель <i>↗</i>
                        </Link>
                      </>
                    ) : (
                      <div className="profile-compare-no-model">Для выбранного типа конструкции позиции не найдены.</div>
                    )}
                  </article>
                );
              })}
            </div>

            {rankedComparisons.length > 0 && (
              <div className="compare-summary-panel">
                <div className="compare-summary-main">
                  <span>МИНИМАЛЬНАЯ ЦЕНА СРЕДИ ВЫБРАННЫХ ВАРИАНТОВ</span>
                  <strong>{lowestComparison?.option ? formatPrice(lowestComparison.option.price) : "—"}</strong>
                  <small>{lowestComparison?.brand.name} · за {selectedConstruction.unit}</small>
                </div>
                <div className="compare-summary-divider" />
                <div className="compare-summary-difference">
                  <span>РАЗНИЦА МЕЖДУ МИНИМУМОМ И МАКСИМУМОМ</span>
                  <strong>{formatPrice(priceSpread)}</strong>
                  <small>Среди выбранных моделей и вариантов фурнитуры</small>
                </div>
              </div>
            )}
          </>
        )}

        <section className="compare-photo-gallery" aria-labelledby="compare-photo-title">
          <div className="compare-photo-heading">
            <div>
              <span className="eyebrow"><i className="section-mark" /> ВДОХНОВЕНИЕ ДЛЯ ВАШЕГО ДОМА</span>
              <h2 id="compare-photo-title">Окна, которые<br /><em>меняют пространство.</em></h2>
            </div>
            <p>Фотографии жилых интерьеров с выразительным остеклением. Это визуальные примеры, а не снимки конкретных моделей из нашего прайс-листа.</p>
          </div>
          <div className="compare-photo-grid">
            {inspirationPhotos.map((photo, index) => (
              <article className={"compare-photo-card compare-photo-card-" + (index + 1)} key={photo.photographer}>
                <div className="compare-photo-image" role="img" aria-label={photo.title} style={{ backgroundImage: "url('" + photo.image + "')" }}>
                  <span>0{index + 1} / 03</span>
                </div>
                <div className="compare-photo-card-copy">
                  <h3>{photo.title}</h3>
                  <p>{photo.caption}</p>
                  <Link href={photo.source} target="_blank" rel="noreferrer">Фото: {photo.photographer} / Unsplash ↗</Link>
                </div>
              </article>
            ))}
          </div>
        </section>

        <div className="profile-compare-disclaimer">
          <b>Важно о сравнении</b>
          <p>Мы сравниваем ассортимент, класс, доступные варианты фурнитуры и розничные ориентиры из текущего прайс-листа. Схема окна иллюстрирует только тип конструкции. Данные о сопротивлении теплопередаче, шумоизоляции, числе камер и гарантийных сроках здесь не приводятся, поскольку их нет в используемом прайсе. Окончательную комплектацию и стоимость подтверждает менеджер.</p>
        </div>
      </div>
    </section>
  );
}
