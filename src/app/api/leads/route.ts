import { NextResponse } from "next/server";
import {
  ADD_ON_LABELS,
  CONSTRUCTION_LABELS,
  GLASS_LABELS,
  FRAME_COLOR_LABELS,
  OPENING_STYLE_LABELS,
  SASH_COUNT_LABELS,
  SILL_COLOR_LABELS,
  type AddOn,
  type Construction,
  type GlassPriority,
  type FrameColor,
  type OpeningStyle,
  type SashCount,
  type SillColor,
  type Hardware,
  type ProductGrade,
  type QuoteSpecification,
} from "@/lib/quote";
import { PROFILE_FINISH_CATEGORIES, PROFILE_FINISH_OPTIONS, getProfileFinishDisplay, getProfileFinishOption } from "@/lib/profile-finishes";
import type { ProfileFinishCategory, ProfileFinishId } from "@/lib/profile-finishes";
import { calculateQuote } from "@/lib/pricing-calculator";
import { readPriceCatalog } from "@/lib/price-catalog-store";
import { appendLead } from "@/lib/lead-store";
import { formatRubles } from "@/lib/pricing-settings";
import { readPricingSettings } from "@/lib/pricing-settings-store";

export const runtime = "nodejs";

type LeadBody = {
  name?: unknown;
  phone?: unknown;
  comment?: unknown;
  consent?: unknown;
  website?: unknown;
  specification?: unknown;
};

const allowedConstructions: readonly string[] = ["single", "double", "blind", "balcony"];
const allowedGrades: readonly string[] = ["Эконом", "Комфорт", "Бизнес"];
const allowedHardware: readonly string[] = ["VORNE", "UPT", "ROTO"];
const allowedGlass: readonly string[] = ["no_preference", "warmth", "quiet"];
const allowedSashCounts: readonly string[] = ["one", "two", "three"];
const allowedOpeningStyles: readonly string[] = ["fixed", "left", "right", "tilt-left", "tilt-right", "both"];
const allowedFrameColors: readonly string[] = ["white", "gray", "brown", "anthracite", "golden-oak", "walnut"];
const allowedProfileFinishCategories: readonly string[] = PROFILE_FINISH_CATEGORIES.map((item) => item.id);
const allowedProfileFinishIds: readonly string[] = PROFILE_FINISH_OPTIONS.map((item) => item.id);
const allowedSillColors: readonly string[] = ["white", "marble", "oak", "anthracite"];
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
    typeof value.grade !== "string" ||
    !allowedGrades.includes(value.grade) ||
    typeof value.productId !== "string" ||
    typeof value.balconyOptionId !== "string" ||
    typeof value.hardware !== "string" ||
    (value.hardware !== "" && !allowedHardware.includes(value.hardware)) ||
    typeof value.glassPriority !== "string" ||
    !allowedGlass.includes(value.glassPriority) ||
    (value.sashCount !== undefined && (typeof value.sashCount !== "string" || !allowedSashCounts.includes(value.sashCount))) ||
    (value.openingStyle !== undefined && (typeof value.openingStyle !== "string" || !allowedOpeningStyles.includes(value.openingStyle))) ||
    (value.frameColor !== undefined && (typeof value.frameColor !== "string" || !allowedFrameColors.includes(value.frameColor))) ||
    (value.profileFinishCategory !== undefined && (typeof value.profileFinishCategory !== "string" || !allowedProfileFinishCategories.includes(value.profileFinishCategory))) ||
    (value.profileFinishId !== undefined && (typeof value.profileFinishId !== "string" || (value.profileFinishId !== "" && !allowedProfileFinishIds.includes(value.profileFinishId)))) ||
    (value.sillColor !== undefined && (typeof value.sillColor !== "string" || !allowedSillColors.includes(value.sillColor))) ||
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

  const profileFinishCategory = (value.profileFinishCategory ?? "none") as ProfileFinishCategory;
  const profileFinishId = (value.profileFinishId ?? "") as ProfileFinishId | "";
  const selectedFinish = getProfileFinishOption(profileFinishId);
  if ((profileFinishCategory === "none" && profileFinishId !== "") || (profileFinishCategory !== "none" && (!selectedFinish || selectedFinish.category !== profileFinishCategory))) {
    return null;
  }

  return {
    construction: value.construction as Construction,
    grade: value.grade as ProductGrade,
    productId: value.productId,
    balconyOptionId: value.balconyOptionId,
    hardware: value.hardware as Hardware | "",
    width: value.width,
    height: value.height,
    doorWidth: value.doorWidth,
    doorHeight: value.doorHeight,
    quantity: value.quantity,
    glassPriority: value.glassPriority as GlassPriority,
    sashCount: (value.sashCount ?? "two") as SashCount,
    openingStyle: (value.openingStyle ?? "tilt-right") as OpeningStyle,
    frameColor: (value.frameColor ?? "white") as FrameColor,
    profileFinishCategory,
    profileFinishId,
    sillColor: (value.sillColor ?? "white") as SillColor,
    addOns: [...new Set(value.addOns as AddOn[])],
  };
}

function buildTelegramMessage(
  name: string,
  phone: string,
  comment: string,
  spec: QuoteSpecification,
  result: NonNullable<ReturnType<typeof calculateQuote>>
) {
  const dimensions = spec.construction === "balcony"
    ? "Оконная часть: " + spec.width + " × " + spec.height + " мм\nДверная часть: " + spec.doorWidth + " × " + spec.doorHeight + " мм"
    : spec.width + " × " + spec.height + " мм";
  const extras = spec.addOns.length
    ? spec.addOns.map((item) => ADD_ON_LABELS[item]).join(", ")
    : "Не выбраны";
  const date = new Date().toLocaleString("ru-RU", { timeZone: "Europe/Moscow" });
  const baseLabel = spec.construction === "balcony" ? "Цена завода за комплект" : "Цена завода за м²";
  const retailLabel = spec.construction === "balcony" ? "Розница за комплект" : "Розница за м²";

  return [
    "<b>Новая заявка · Окна Везде</b>",
    "",
    "<b>Имя:</b> " + escapeHtml(name),
    "<b>Телефон:</b> " + escapeHtml(phone),
    "",
    "<b>Параметры</b>",
    "Тип: " + CONSTRUCTION_LABELS[spec.construction],
    "Профиль: " + result.productName,
    "Класс: " + result.grade,
    "Фурнитура: " + result.hardwareName,
    "Размеры: " + dimensions,
    "Количество: " + spec.quantity + " шт.",
    spec.construction === "balcony" ? "Цена в прайсе указана за готовую конструкцию." : "Площадь одного окна: " + (result.areaSqm ?? 0).toFixed(2) + " м²",
    "Пожелание по остеклению: " + GLASS_LABELS[spec.glassPriority],
    "Количество створок: " + SASH_COUNT_LABELS[spec.sashCount],
    "Открывание: " + OPENING_STYLE_LABELS[spec.openingStyle],
    "Базовый цвет профиля: " + FRAME_COLOR_LABELS[spec.frameColor],
    "Отделка профиля: " + getProfileFinishDisplay(spec.profileFinishId),
    "Цвет подоконника: " + SILL_COLOR_LABELS[spec.sillColor],
    "Визуальные параметры — ориентир для обсуждения; не меняют цену и требуют подтверждения комплектации.",
    "Дополнительно: " + extras,
    "",
    "<b>Расчёт для менеджера</b>",
    baseLabel + ": " + formatRubles(result.baseRate, 2),
    "Наценка: " + result.markupPercent + "%",
    retailLabel + ": " + formatRubles(result.retailRate, 2),
    "Закупочная сумма: " + formatRubles(result.supplierTotal, 2),
    "Предварительная розница: " + formatRubles(result.retailTotal),
    "",
    "<b>Комментарий:</b> " + (comment ? escapeHtml(comment) : "Не указан"),
    "",
    "<i>Получено: " + date + "</i>",
  ].join("\n");
}

export async function POST(request: Request) {
  const token = process.env.TELEGRAM_BOT_TOKEN;
  const chatId = process.env.TELEGRAM_CHAT_ID;

  let body: LeadBody;
  try {
    body = (await request.json()) as LeadBody;
  } catch {
    return NextResponse.json({ error: "invalid_json" }, { status: 400 });
  }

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

  if (
    (specification.construction !== "balcony" &&
      (specification.width < 300 || specification.width > 6000 ||
        specification.height < 300 || specification.height > 3500)) ||
    (specification.construction === "balcony" &&
      (specification.doorWidth < 300 || specification.doorWidth > 1500 ||
        specification.doorHeight < 1200 || specification.doorHeight > 3000))
  ) {
    return NextResponse.json({ error: "invalid_dimensions" }, { status: 400 });
  }

  const settings = await readPricingSettings();
  const catalog = await readPriceCatalog();
  const calculation = calculateQuote(specification, settings, catalog);
  if (!calculation) {
    return NextResponse.json({ error: "invalid_price_option" }, { status: 400 });
  }

  const savedLead = await appendLead({
    name,
    phone,
    comment,
    specification,
    estimate: calculation,
  });

  if (!token || !chatId) {
    return NextResponse.json({
      ok: true,
      retailTotal: Math.round(calculation.retailTotal / 100) * 100,
      leadId: savedLead.id,
      notification: "saved_without_telegram",
    });
  }

  try {
    const telegramResponse = await fetch("https://api.telegram.org/bot" + token + "/sendMessage", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        chat_id: chatId,
        text: buildTelegramMessage(name, phone, comment, specification, calculation),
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
      return NextResponse.json({
        ok: true,
        retailTotal: Math.round(calculation.retailTotal / 100) * 100,
        leadId: savedLead.id,
        notification: "telegram_failed",
      });
    }

    return NextResponse.json({
      ok: true,
      retailTotal: Math.round(calculation.retailTotal / 100) * 100,
      leadId: savedLead.id,
      notification: "sent",
    });
  } catch (error) {
    console.error("Telegram lead delivery error:", error);
    return NextResponse.json({
      ok: true,
      retailTotal: Math.round(calculation.retailTotal / 100) * 100,
      leadId: savedLead.id,
      notification: "telegram_failed",
    });
  }
}
