import { NextRequest, NextResponse } from "next/server";
import { isAdminRequest } from "@/lib/admin-auth";
import { readPriceCatalog, writePriceCatalog } from "@/lib/price-catalog-store";

export const runtime = "nodejs";
export const dynamic = "force-dynamic";

export async function GET(request: NextRequest) {
  if (!isAdminRequest(request)) {
    return NextResponse.json({ error: "unauthorized" }, { status: 401 });
  }

  return NextResponse.json(await readPriceCatalog(), {
    headers: { "Cache-Control": "no-store, max-age=0" },
  });
}

export async function PATCH(request: NextRequest) {
  if (!isAdminRequest(request)) {
    return NextResponse.json({ error: "unauthorized" }, { status: 401 });
  }

  let body: { catalog?: unknown };
  try {
    body = await request.json();
  } catch {
    return NextResponse.json({ error: "invalid_request" }, { status: 400 });
  }

  const saved = await writePriceCatalog(body.catalog);
  if (!saved) {
    return NextResponse.json({
      error: "invalid_catalog",
      message: "Проверьте названия, класс и цены. Все цены должны быть положительными числами.",
    }, { status: 400 });
  }

  return NextResponse.json(saved, {
    headers: { "Cache-Control": "no-store, max-age=0" },
  });
}
