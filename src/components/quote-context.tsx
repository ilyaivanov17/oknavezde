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
  type PublicPricingCatalog,
  type QuoteSpecification,
} from "@/lib/quote";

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
}: {
  children: ReactNode;
  initialConstruction?: Construction;
}) {
  const [specification, setSpecification] = useState<QuoteSpecification>(() => {
    if (!initialConstruction) return DEFAULT_QUOTE;
    return {
      ...DEFAULT_QUOTE,
      construction: initialConstruction,
      hardware: initialConstruction === "single" || initialConstruction === "double" ? "VORNE" : "",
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
