"use client";

import { createContext, useContext, useState, type ReactNode } from "react";
import { DEFAULT_QUOTE, type QuoteSpecification } from "@/lib/quote";

type QuoteContextValue = {
  specification: QuoteSpecification;
  updateSpecification: (patch: Partial<QuoteSpecification>) => void;
};

const QuoteContext = createContext<QuoteContextValue | null>(null);

export function QuoteProvider({ children }: { children: ReactNode }) {
  const [specification, setSpecification] = useState<QuoteSpecification>(DEFAULT_QUOTE);

  function updateSpecification(patch: Partial<QuoteSpecification>) {
    setSpecification((current) => ({ ...current, ...patch }));
  }

  return (
    <QuoteContext.Provider value={{ specification, updateSpecification }}>
      {children}
    </QuoteContext.Provider>
  );
}

export function useQuote() {
  const context = useContext(QuoteContext);
  if (!context) {
    throw new Error("useQuote должен использоваться внутри QuoteProvider");
  }
  return context;
}
