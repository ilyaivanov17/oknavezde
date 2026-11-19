import { NextResponse } from "next/server";
import {
  ADD_ON_LABELS,
  CONSTRUCTION_LABELS,
  GLASS_LABELS,
  HARDWARE_LABELS,
  PROFILE_LABELS,
  type AddOn,
  type Construction,
  type GlassPriority,
  type HardwarePriority,
  type ProfileLevel,
  type QuoteSpecification,
} from "@/lib/quote";

export const runtime = "nodejs";

type LeadBody = {
  name?: unknown;
  phone?: unknown;
  comment?: unknown;
  consent?: unknown;
  website?: unknown;
  specification?: unknown;
};

const allowedConstructions: readonly string[] = ["single", "double", "balcony"];
const allowedProfiles: readonly string[] = ["economy", "comfort", "business"];
const allowedGlass: readonly string[] = ["no_preference", "warmth", "quiet"];
const allowedHardware: readonly string[] = ["standard", "comfort"];
const allowedAddOns: readonly string[] = ["mosquito_net", "sill", "child_lock"];

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

function escapeHtml(value: string) {
  return value
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function isDimension(value: unknown, min = 300, max = 6000): value is number {
  return typeof value === "number" && Number.isInteger(value) && value >= min && value <= max;
}

function parseSpecification(value: unknown): QuoteSpecification | null {
  if (!isRecord(value)) return null;

  if (
    typeof value.construction !== "string" ||
    !allowedConstructions.includes(value.construction) ||
    typeof value.profile !== "string" ||
    !allowedProfiles.includes(value.profile) ||
    typeof value.glassPriority !== "string" ||
    !allowedGlass.includes(value.glassPriority) ||
    typeof value.hardwarePriority !== "string" ||
    !allowedHardware.includes(value.hardwarePriority) ||
    !isDimension(value.width, 300, 6000) ||
    !isDimension(value.height, 300, 3500) ||
    !isDimension(value.doorWidth, 300, 1500) ||
    !isDimension(value.doorHeight, 1200, 3000) ||
    typeof value.quantity !== "number" ||
    !Number.isInteger(value.quantity) ||
    value.quantity < 1 ||
    value.quantity > 20 ||
    !Array.isArray(value.addOns) ||
    value.addOns.some((item) => typeof item !== "string" || !allowedAddOns.includes(item))
  ) {
    return null;
  }

  return {
    construction: value.construction as Construction,
    profile: value.profile as ProfileLevel,
    glassPriority: value.glassPriority as GlassPriority,
    hardwarePriority: value.hardwarePriority as HardwarePriority,
    width: value.width,
    height: value.height,
    doorWidth: value.doorWidth,
    doorHeight: value.doorHeight,
    quantity: value.quantity,
    addOns: [...new Set(value.addOns as AddOn[])],
  };
}

function buildTelegramMessage(name: string, phone: string, comment: string, spec: QuoteSpecification) {
  const dimensions = spec.construction === "balcony"
    ? "Оконная часть: " + spec.width + " × " + spec.height + " мм\nДверная часть: " + spec.doorWidth + " × " + spec.doorHeight + " мм"
    : spec.width + " × " + spec.height + " мм";
  const extras = spec.addOns.length
    ? spec.addOns.map((item) => ADD_ON_LABELS[item]).join(", ")
    : "Не выбраны";
  const date = new Date().toLocaleString("ru-RU", { timeZone: "Europe/Moscow" });

  return [
    "<b>Новая заявка · Окна Везде</b>",
    "",
    "<b>Имя:</b> " + escapeHtml(name),
    "<b>Телефон:</b> " + escapeHtml(phone),
    "",
    "<b>Параметры запроса</b>",
    "Конструкция: " + CONSTRUCTION_LABELS[spec.construction],
    "Комплектация: " + PROFILE_LABELS[spec.profile],
    "Размеры: " + dimensions,
    "Количество: " + spec.quantity + " шт.",
    "Стеклопакет: " + GLASS_LABELS[spec.glassPriority],
    "Фурнитура: " + HARDWARE_LABELS[spec.hardwarePriority],
    "Дополнительно: " + extras,
    "",
    "<b>Комментарий:</b> " + (comment ? escapeHtml(comment) : "Не указан"),
    "",
    "<i>Получено: " + date + "</i>",
  ].join("\n");
}

export async function POST(request: Request) {
  const token = process.env.TELEGRAM_BOT_TOKEN;
  const chatId = process.env.TELEGRAM_CHAT_ID;

  if (!token || !chatId) {
    return NextResponse.json({ error: "not_configured" }, { status: 503 });
  }

  let body: LeadBody;
  try {
    body = (await request.json()) as LeadBody;
  } catch {
    return NextResponse.json({ error: "invalid_json" }, { status: 400 });
  }

  // Honeypot: bots that fill the hidden field receive a quiet success response.
  if (typeof body.website === "string" && body.website.length > 0) {
    return NextResponse.json({ ok: true });
  }

  const name = typeof body.name === "string" ? body.name.trim() : "";
  const phone = typeof body.phone === "string" ? body.phone.trim() : "";
  const comment = typeof body.comment === "string" ? body.comment.trim() : "";
  const digits = phone.replace(/[^\d]/g, "");

  if (
    name.length < 2 ||
    name.length > 80 ||
    digits.length < 10 ||
    digits.length > 15 ||
    phone.length > 24 ||
    comment.length > 1000 ||
    body.consent !== true
  ) {
    return NextResponse.json({ error: "invalid_fields" }, { status: 400 });
  }

  const specification = parseSpecification(body.specification);
  if (!specification) {
    return NextResponse.json({ error: "invalid_specification" }, { status: 400 });
  }

  try {
    const telegramResponse = await fetch("https://api.telegram.org/bot" + token + "/sendMessage", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        chat_id: chatId,
        text: buildTelegramMessage(name, phone, comment, specification),
        parse_mode: "HTML",
        disable_web_page_preview: true,
      }),
      signal: AbortSignal.timeout(10000),
    });

    const telegramResult = await telegramResponse.json().catch(() => null) as
      | { ok?: boolean; description?: string }
      | null;

    if (!telegramResponse.ok || !telegramResult?.ok) {
      console.error("Telegram lead delivery failed:", telegramResult?.description ?? telegramResponse.status);
      return NextResponse.json({ error: "delivery_failed" }, { status: 502 });
    }

    return NextResponse.json({ ok: true });
  } catch (error) {
    console.error("Telegram lead delivery error:", error);
    return NextResponse.json({ error: "delivery_failed" }, { status: 502 });
  }
}
