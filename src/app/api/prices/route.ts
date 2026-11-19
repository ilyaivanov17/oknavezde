import { NextResponse } from "next/server";
import {
  BALCONY_PRICES,
  BLIND_PRICES,
  WINDOW_PRICES,
} from "@/lib/price-catalog";
import { readPricingSettings } from "@/lib/pricing-settings-store";

export const runtime = "nodejs";
export const dynamic = "force-dynamic";
export const revalidate = 0;

export async function GET() {
  const settings = await readPricingSettings();

  // Only retail prices are sent to the public browser. Factory purchase rates stay server-side.
  const result = {
    single: WINDOW_PRICES.single.map((row) => ({
      id: row.id,
      name: row.name,
      grade: row.grade,
      hardwarePrices: Object.fromEntries(
        Object.entries(row.hardwarePrices).map(([hardware, price]) => [
          hardware,
          price * (1 + settings.markup.single / 100)
        ])
      )
    })),
    double: WINDOW_PRICES.double.map((row) => ({
      id: row.id,
      name: row.name,
      grade: row.grade,
      hardwarePrices: Object.fromEntries(
        Object.entries(row.hardwarePrices).map(([hardware, price]) => [
          hardware,
          price * (1 + settings.markup.double / 100)
        ])
      )
    })),
    blind: BLIND_PRICES.map((row) => ({
      id: row.id,
      name: row.name,
      grade: row.grade,
      pricePerSqm: row.pricePerSqm * (1 + settings.markup.blind / 100)
    })),
    balcony: BALCONY_PRICES.map((row) => ({
      id: row.id,
      name: row.name,
      grade: row.grade,
      hardware: row.hardware,
      pricePerUnit: row.pricePerUnit * (1 + settings.markup.balcony / 100)
    })),
    updatedAt: settings.updatedAt
  };

  return NextResponse.json(result, {
    headers: { "Cache-Control": "no-store, max-age=0" }
  });
}
