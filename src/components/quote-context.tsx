"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useState,
  type ReactNode,
} from "react";
import {
  DEFAULT_QUOTE,
  type Construction,
  type Hardware,
  type GlassPriority,
  type FrameColor,
  type OpeningStyle,
  type ProductGrade,
  type SashCount,
  type SillColor,
  type PublicPricingCatalog,
  type QuoteSpecification,
} from "@/lib/quote";
import type { ProfileFinishCategory, ProfileFinishId } from "@/lib/profile-finishes";

type QuoteContextValue = {
  specification: QuoteSpecification;
  updateSpecification: (patch: Partial<QuoteSpecification>) => void;
  catalog: PublicPricingCatalog | null;
  catalogLoading: boolean;
  catalogError: string;
};

const QuoteContext = createContext<QuoteContextValue | null>(null);

export function QuoteProvider({
  children,
  initialConstruction,
  initialProductId,
  initialBalconyOptionId,
  initialGrade,
  initialHardware,
  initialGlassPriority,
  initialSashCount,
  initialOpeningStyle,
  initialFrameColor,
  initialProfileFinishCategory,
  initialProfileFinishId,
  initialSillColor,
}: {
  children: ReactNode;
  initialConstruction?: Construction;
  initialProductId?: string;
  initialBalconyOptionId?: string;
  initialGrade?: ProductGrade;
  initialHardware?: Hardware;
  initialGlassPriority?: GlassPriority;
  initialSashCount?: SashCount;
  initialOpeningStyle?: OpeningStyle;
  initialFrameColor?: FrameColor;
  initialProfileFinishCategory?: ProfileFinishCategory;
  initialProfileFinishId?: ProfileFinishId;
  initialSillColor?: SillColor;
}) {
  const [specification, setSpecification] = useState<QuoteSpecification>(() => {
    if (!initialConstruction && !initialProductId && !initialBalconyOptionId && !initialGrade && !initialHardware && !initialGlassPriority && !initialSashCount && !initialOpeningStyle && !initialFrameColor && !initialProfileFinishCategory && !initialProfileFinishId && !initialSillColor) return DEFAULT_QUOTE;
    const construction = initialConstruction ?? DEFAULT_QUOTE.construction;
    return {
      ...DEFAULT_QUOTE,
      construction,
      productId: initialProductId ?? DEFAULT_QUOTE.productId,
      balconyOptionId: initialBalconyOptionId ?? DEFAULT_QUOTE.balconyOptionId,
      grade: initialGrade ?? DEFAULT_QUOTE.grade,
      hardware: initialHardware ?? (construction === "single" || construction === "double" ? "VORNE" : ""),
      glassPriority: initialGlassPriority ?? DEFAULT_QUOTE.glassPriority,
      sashCount: initialSashCount ?? DEFAULT_QUOTE.sashCount,
      openingStyle: initialOpeningStyle ?? DEFAULT_QUOTE.openingStyle,
      frameColor: initialFrameColor ?? DEFAULT_QUOTE.frameColor,
      profileFinishCategory: initialProfileFinishCategory ?? DEFAULT_QUOTE.profileFinishCategory,
      profileFinishId: initialProfileFinishId ?? DEFAULT_QUOTE.profileFinishId,
      sillColor: initialSillColor ?? DEFAULT_QUOTE.sillColor,
    };
  });
  const [catalog, setCatalog] = useState<PublicPricingCatalog | null>(null);
  const [catalogLoading, setCatalogLoading] = useState(true);
  const [catalogError, setCatalogError] = useState("");

  useEffect(() => {
    let active = true;
    async function loadCatalog() {
      setCatalogLoading(true);
      try {
        const response = await fetch("/api/prices", { cache: "no-store" });
        if (!response.ok) throw new Error("Не удалось загрузить прайс.");
        const data = (await response.json()) as PublicPricingCatalog;
        if (active) {
          setCatalog(data);
          setCatalogError("");
        }
      } catch {
        if (active) setCatalogError("Не удалось загрузить прайс. Обновите страницу или попробуйте позже.");
      } finally {
        if (active) setCatalogLoading(false);
      }
    }
    void loadCatalog();
    return () => { active = false; };
  }, []);

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const patch: Partial<QuoteSpecification> = {};
    const construction = params.get("construction");
    if (construction && ["single", "double", "blind", "balcony"].includes(construction)) patch.construction = construction as Construction;
    const productId = params.get("productId");
    if (productId && /^[a-z0-9-]{1,100}$/i.test(productId)) patch.productId = productId;
    const balconyOptionId = params.get("balconyOptionId");
    if (balconyOptionId && /^[a-z0-9-]{1,100}$/i.test(balconyOptionId)) patch.balconyOptionId = balconyOptionId;
    const grade = params.get("grade");
    if (grade && ["Эконом", "Комфорт", "Бизнес"].includes(grade)) patch.grade = grade as ProductGrade;
    const hardware = params.get("hardware");
    if (hardware && ["VORNE", "UPT", "ROTO"].includes(hardware)) patch.hardware = hardware as Hardware;
    const glassPriority = params.get("glassPriority");
    if (glassPriority && ["no_preference", "warmth", "quiet"].includes(glassPriority)) patch.glassPriority = glassPriority as GlassPriority;
    const sashCount = params.get("sashCount");
    if (sashCount && ["one", "two", "three"].includes(sashCount)) patch.sashCount = sashCount as SashCount;
    const openingStyle = params.get("openingStyle");
    if (openingStyle && ["fixed", "left", "right", "tilt-left", "tilt-right", "both"].includes(openingStyle)) patch.openingStyle = openingStyle as OpeningStyle;
    const frameColor = params.get("frameColor");
    if (frameColor && ["white", "gray", "brown", "anthracite", "golden-oak", "walnut"].includes(frameColor)) patch.frameColor = frameColor as FrameColor;
    const finishCategory = params.get("profileFinishCategory");
    if (finishCategory && ["none", "lamination", "paint-ral", "paint-ral3d", "lg-film", "solid", "wood", "two-tone-white-out", "two-tone-white-in"].includes(finishCategory)) patch.profileFinishCategory = finishCategory as ProfileFinishCategory;
    const finishId = params.get("profileFinishId");
    if (finishId) patch.profileFinishId = finishId as ProfileFinishId;
    const sillColor = params.get("sillColor");
    if (sillColor && ["white", "marble", "oak", "anthracite"].includes(sillColor)) patch.sillColor = sillColor as SillColor;
    if (Object.keys(patch).length) {
      // URL query parameters are an external browser input in the static-hosting build.
      // eslint-disable-next-line react-hooks/set-state-in-effect
      setSpecification((current) => ({ ...current, ...patch }));
    }
  }, []);

  const updateSpecification = useCallback((patch: Partial<QuoteSpecification>) => {
    setSpecification((current) => ({ ...current, ...patch }));
  }, []);

  return (
    <QuoteContext.Provider
      value={{ specification, updateSpecification, catalog, catalogLoading, catalogError }}
    >
      {children}
    </QuoteContext.Provider>
  );
}

export function useQuote() {
  const context = useContext(QuoteContext);
  if (!context) throw new Error("useQuote должен использоваться внутри QuoteProvider");
  return context;
}
