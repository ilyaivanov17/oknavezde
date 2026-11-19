import "server-only";

import { HARDWARE_LABELS, type PriceCatalog } from "@/lib/price-catalog";
import type { QuoteSpecification, Hardware } from "@/lib/quote";
import type { PricingSettings } from "@/lib/pricing-settings";

export type CalculatedQuote = {
  productName: string;
  grade: string;
  hardwareName: string;
  unitName: string;
  areaSqm: number | null;
  baseRate: number;
  supplierTotal: number;
  retailRate: number;
  retailPerUnit: number;
  retailTotal: number;
  markupPercent: number;
};

export function calculateQuote(
  specification: QuoteSpecification,
  settings: PricingSettings,
  catalog: PriceCatalog
): CalculatedQuote | null {
  const markupPercent = settings.markup[specification.construction];
  let productName = "";
  let grade = "";
  let hardwareName = "Без фурнитуры";
  let baseRate = 0;
  let unitName = "за конструкцию";
  let areaSqm: number | null = null;

  if (specification.construction === "single" || specification.construction === "double") {
    const product = catalog[specification.construction].find(
      (item) => item.id === specification.productId
    );
    if (!product || product.grade !== specification.grade || !specification.hardware) return null;
    const rate = product.hardwarePrices[specification.hardware as Hardware];
    if (typeof rate !== "number") return null;

    productName = product.name;
    grade = product.grade;
    hardwareName = HARDWARE_LABELS[specification.hardware as Hardware];
    baseRate = rate;
    unitName = "м²";
    areaSqm = (specification.width * specification.height) / 1_000_000;
  } else if (specification.construction === "blind") {
    const product = catalog.blind.find((item) => item.id === specification.productId);
    if (!product || product.grade !== specification.grade || specification.hardware !== "") return null;

    productName = product.name;
    grade = product.grade;
    baseRate = product.pricePerSqm;
    unitName = "м²";
    areaSqm = (specification.width * specification.height) / 1_000_000;
  } else {
    const product = catalog.balcony.find(
      (item) => item.id === specification.balconyOptionId
    );
    if (!product || product.grade !== specification.grade) return null;

    productName = product.name;
    grade = product.grade;
    hardwareName = product.hardware;
    baseRate = product.pricePerUnit;
  }

  if (!Number.isFinite(areaSqm ?? 1) || (areaSqm !== null && areaSqm <= 0)) return null;

  const supplierPerUnit = areaSqm === null ? baseRate : baseRate * areaSqm;
  const retailRate = baseRate * (1 + markupPercent / 100);
  const retailPerUnit = Math.round(supplierPerUnit * (1 + markupPercent / 100));
  const supplierTotal = supplierPerUnit * specification.quantity;
  const retailTotal = retailPerUnit * specification.quantity;

  return {
    productName,
    grade,
    hardwareName,
    unitName,
    areaSqm,
    baseRate,
    supplierTotal,
    retailRate,
    retailPerUnit,
    retailTotal,
    markupPercent
  };
}
