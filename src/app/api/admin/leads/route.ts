import { NextRequest, NextResponse } from "next/server";
import { isAdminRequest } from "@/lib/admin-auth";
import { readLeads, updateLeadStatus } from "@/lib/lead-store";
import type { LeadStatus } from "@/lib/lead-types";

export const runtime = "nodejs";
export const dynamic = "force-dynamic";

const allowedStatuses: readonly LeadStatus[] = ["new", "contacted", "closed"];

export async function GET(request: NextRequest) {
  if (!isAdminRequest(request)) {
    return NextResponse.json({ error: "unauthorized" }, { status: 401 });
  }

  return NextResponse.json(await readLeads(), {
    headers: { "Cache-Control": "no-store, max-age=0" },
  });
}

export async function PATCH(request: NextRequest) {
  if (!isAdminRequest(request)) {
    return NextResponse.json({ error: "unauthorized" }, { status: 401 });
  }

  let body: { id?: unknown; status?: unknown };
  try {
    body = await request.json();
  } catch {
    return NextResponse.json({ error: "invalid_request" }, { status: 400 });
  }

  if (
    typeof body.id !== "string" ||
    body.id.length > 80 ||
    typeof body.status !== "string" ||
    !allowedStatuses.includes(body.status as LeadStatus)
  ) {
    return NextResponse.json({ error: "invalid_fields" }, { status: 400 });
  }

  const updated = await updateLeadStatus(body.id, body.status as LeadStatus);
  if (!updated) return NextResponse.json({ error: "not_found" }, { status: 404 });

  return NextResponse.json(updated, {
    headers: { "Cache-Control": "no-store, max-age=0" },
  });
}
