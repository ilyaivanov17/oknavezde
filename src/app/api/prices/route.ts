import { NextResponse } from "next/server";
import { readPriceCatalog } from "@/lib/price-catalog-store";
import { readPricingSettings } from "@/lib/pricing-settings-store";

export const runtime = "nodejs";
export const dynamic = "force-dynamic";
export const revalidate = 0;

export async function GET() {
  const settings = await readPricingSettings();
  const catalog = await readPriceCatalog();

  // Only retail prices are sent to the public browser. Factory purchase rates stay server-side.
  const result = {
    single: catalog.single.map((row) => ({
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
    double: catalog.double.map((row) => ({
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
    blind: catalog.blind.map((row) => ({
      id: row.id,
      name: row.name,
      grade: row.grade,
      pricePerSqm: row.pricePerSqm * (1 + settings.markup.blind / 100)
    })),
    balcony: catalog.balcony.map((row) => ({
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
