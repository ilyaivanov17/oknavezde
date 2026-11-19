export type PricingCategory = "single" | "double" | "blind" | "balcony";

export type PricingSettings = {
  markup: Record<PricingCategory, number>;
  updatedAt: string;
};

export const DEFAULT_PRICING_SETTINGS: PricingSettings = {
  markup: {
    single: 30,
    double: 30,
    blind: 30,
    balcony: 30
  },
  updatedAt: "2026-11-19T00:00:00.000Z"
};

const CATEGORY_KEYS: PricingCategory[] = ["single", "double", "blind", "balcony"];

export function validatePricingSettings(value: unknown): PricingSettings | null {
  if (!value || typeof value !== "object") return null;
  const candidate = value as { markup?: Record<string, unknown> };
  if (!candidate.markup || typeof candidate.markup !== "object") return null;

  const markup = {} as Record<PricingCategory, number>;
  for (const category of CATEGORY_KEYS) {
    const percent = candidate.markup[category];
    if (typeof percent !== "number" || !Number.isFinite(percent) || percent < 0 || percent > 200) {
      return null;
    }
    markup[category] = Math.round(percent * 100) / 100;
  }

  return {
    markup,
    updatedAt: new Date().toISOString()
  };
}

export const PRICING_CATEGORY_LABELS: Record<PricingCategory, string> = {
  single: "Одностворчатые окна",
  double: "Двухстворчатые окна",
  blind: "Глухие окна",
  balcony: "Балконные блоки"
};

export function formatRubles(value: number, maximumFractionDigits = 0) {
  return new Intl.NumberFormat("ru-RU", {
    style: "currency",
    currency: "RUB",
    maximumFractionDigits
  }).format(value);
}
