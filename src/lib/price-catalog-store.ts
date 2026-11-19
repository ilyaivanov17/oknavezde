import "server-only";

import { mkdir, readFile, rename, writeFile } from "node:fs/promises";
import { join } from "node:path";
import {
  BALCONY_PRICES,
  BLIND_PRICES,
  WINDOW_PRICES,
  type BalconyPriceRow,
  type BlindPriceRow,
  type PriceCatalog,
  type WindowPriceRow,
} from "@/lib/price-catalog";

const dataDirectory = join(process.cwd(), ".data");
const catalogPath = join(dataDirectory, "price-catalog.json");
const temporaryPath = catalogPath + ".tmp";
const grades = ["Эконом", "Комфорт", "Бизнес"] as const;
const hardwareNames = ["VORNE", "UPT", "ROTO"] as const;

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

function validText(value: unknown, maxLength = 120): value is string {
  return typeof value === "string" && value.trim().length > 0 && value.trim().length <= maxLength;
}

function validPrice(value: unknown): value is number {
  return typeof value === "number" && Number.isFinite(value) && value > 0 && value <= 1_000_000;
}

function validateWindowRows(value: unknown, defaults: WindowPriceRow[]): WindowPriceRow[] | null {
  if (!Array.isArray(value) || value.length !== defaults.length) return null;
  const defaultIds = new Set(defaults.map((row) => row.id));
  const seen = new Set<string>();
  const result: WindowPriceRow[] = [];

  for (const item of value) {
    if (!isRecord(item) || typeof item.id !== "string" || !defaultIds.has(item.id) || seen.has(item.id)) return null;
    if (!validText(item.name) || typeof item.grade !== "string" || !grades.includes(item.grade as typeof grades[number])) return null;
    if (!isRecord(item.hardwarePrices)) return null;

    const hardwarePrices: WindowPriceRow["hardwarePrices"] = {};
    for (const [hardware, price] of Object.entries(item.hardwarePrices)) {
      if (!hardwareNames.includes(hardware as typeof hardwareNames[number]) || !validPrice(price)) return null;
      hardwarePrices[hardware as typeof hardwareNames[number]] = price;
    }
    if (Object.keys(hardwarePrices).length === 0) return null;

    seen.add(item.id);
    result.push({
      id: item.id,
      name: item.name.trim(),
      grade: item.grade,
      hardwarePrices,
    });
  }

  return result;
}

function validateBlindRows(value: unknown, defaults: BlindPriceRow[]): BlindPriceRow[] | null {
  if (!Array.isArray(value) || value.length !== defaults.length) return null;
  const defaultIds = new Set(defaults.map((row) => row.id));
  const seen = new Set<string>();
  const result: BlindPriceRow[] = [];

  for (const item of value) {
    if (!isRecord(item) || typeof item.id !== "string" || !defaultIds.has(item.id) || seen.has(item.id)) return null;
    if (!validText(item.name) || typeof item.grade !== "string" || !grades.includes(item.grade as typeof grades[number]) || !validPrice(item.pricePerSqm)) return null;
    seen.add(item.id);
    result.push({ id: item.id, name: item.name.trim(), grade: item.grade, pricePerSqm: item.pricePerSqm });
  }

  return result;
}

function validateBalconyRows(value: unknown, defaults: BalconyPriceRow[]): BalconyPriceRow[] | null {
  if (!Array.isArray(value) || value.length !== defaults.length) return null;
  const defaultIds = new Set(defaults.map((row) => row.id));
  const seen = new Set<string>();
  const result: BalconyPriceRow[] = [];

  for (const item of value) {
    if (!isRecord(item) || typeof item.id !== "string" || !defaultIds.has(item.id) || seen.has(item.id)) return null;
    if (!validText(item.name, 180) || typeof item.grade !== "string" || !grades.includes(item.grade as typeof grades[number])) return null;
    if (!validText(item.hardware, 80) || !validPrice(item.pricePerUnit)) return null;
    seen.add(item.id);
    result.push({
      id: item.id,
      name: item.name.trim(),
      grade: item.grade,
      hardware: item.hardware.trim(),
      pricePerUnit: item.pricePerUnit,
    });
  }

  return result;
}

export function validatePriceCatalog(value: unknown): PriceCatalog | null {
  if (!isRecord(value)) return null;

  const single = validateWindowRows(value.single, WINDOW_PRICES.single);
  const double = validateWindowRows(value.double, WINDOW_PRICES.double);
  const blind = validateBlindRows(value.blind, BLIND_PRICES);
  const balcony = validateBalconyRows(value.balcony, BALCONY_PRICES);

  if (!single || !double || !blind || !balcony) return null;

  const updatedAt = typeof value.updatedAt === "string" && Number.isFinite(Date.parse(value.updatedAt))
    ? value.updatedAt
    : new Date(0).toISOString();

  return { single, double, blind, balcony, updatedAt };
}

function defaultCatalog(): PriceCatalog {
  return {
    single: WINDOW_PRICES.single.map((row) => ({ ...row, hardwarePrices: { ...row.hardwarePrices } })),
    double: WINDOW_PRICES.double.map((row) => ({ ...row, hardwarePrices: { ...row.hardwarePrices } })),
    blind: BLIND_PRICES.map((row) => ({ ...row })),
    balcony: BALCONY_PRICES.map((row) => ({ ...row })),
    updatedAt: new Date(0).toISOString(),
  };
}

export async function readPriceCatalog(): Promise<PriceCatalog> {
  try {
    const contents = await readFile(catalogPath, "utf8");
    const parsed: unknown = JSON.parse(contents);
    return validatePriceCatalog(parsed) ?? defaultCatalog();
  } catch {
    return defaultCatalog();
  }
}

export async function writePriceCatalog(value: unknown): Promise<PriceCatalog | null> {
  const validated = validatePriceCatalog(value);
  if (!validated) return null;

  const saved: PriceCatalog = { ...validated, updatedAt: new Date().toISOString() };
  await mkdir(dataDirectory, { recursive: true });
  await writeFile(temporaryPath, JSON.stringify(saved, null, 2) + "\n", "utf8");
  await rename(temporaryPath, catalogPath);
  return saved;
}
