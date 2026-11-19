import { NextRequest, NextResponse } from "next/server";
import { isAdminRequest } from "@/lib/admin-auth";
import { readPricingSettings, writePricingSettings } from "@/lib/pricing-settings-store";
import { validatePricingSettings } from "@/lib/pricing-settings";

export const runtime = "nodejs";
export const dynamic = "force-dynamic";

export async function GET(request: NextRequest) {
  if (!isAdminRequest(request)) {
    return NextResponse.json({ error: "unauthorized" }, { status: 401 });
  }

  return NextResponse.json(await readPricingSettings(), {
    headers: { "Cache-Control": "no-store, max-age=0" }
  });
}

export async function PATCH(request: NextRequest) {
  if (!isAdminRequest(request)) {
    return NextResponse.json({ error: "unauthorized" }, { status: 401 });
  }

  let body: unknown;
  try {
    body = await request.json();
  } catch {
    return NextResponse.json({ error: "invalid_request" }, { status: 400 });
  }

  const validated = validatePricingSettings(body);
  if (!validated) {
    return NextResponse.json({
      error: "invalid_settings",
      message: "Наценка должна быть числом от 0 до 200% для каждой категории."
    }, { status: 400 });
  }

  await writePricingSettings(validated);
  return NextResponse.json(validated, {
    headers: { "Cache-Control": "no-store, max-age=0" }
  });
}
