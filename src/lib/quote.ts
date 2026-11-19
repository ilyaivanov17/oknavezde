export type Construction = "single" | "double" | "balcony";
export type ProfileLevel = "economy" | "comfort" | "business";
export type GlassPriority = "no_preference" | "warmth" | "quiet";
export type HardwarePriority = "standard" | "comfort";
export type AddOn = "mosquito_net" | "sill" | "child_lock";

export type QuoteSpecification = {
  construction: Construction;
  profile: ProfileLevel;
  width: number;
  height: number;
  doorWidth: number;
  doorHeight: number;
  quantity: number;
  glassPriority: GlassPriority;
  hardwarePriority: HardwarePriority;
  addOns: AddOn[];
};

export const DEFAULT_QUOTE: QuoteSpecification = {
  construction: "double",
  profile: "comfort",
  width: 1400,
  height: 1400,
  doorWidth: 700,
  doorHeight: 2100,
  quantity: 1,
  glassPriority: "no_preference",
  hardwarePriority: "standard",
  addOns: [],
};

export const CONSTRUCTION_LABELS: Record<Construction, string> = {
  single: "Одностворчатое окно",
  double: "Двухстворчатое окно",
  balcony: "Балконный блок",
};

export const PROFILE_LABELS: Record<ProfileLevel, string> = {
  economy: "Эконом",
  comfort: "Комфорт",
  business: "Бизнес",
};

export const GLASS_LABELS: Record<GlassPriority, string> = {
  no_preference: "Пока не определился",
  warmth: "В приоритете тепло",
  quiet: "В приоритете тишина",
};

export const HARDWARE_LABELS: Record<HardwarePriority, string> = {
  standard: "Базовые пожелания",
  comfort: "Повышенное внимание к удобству",
};

export const ADD_ON_LABELS: Record<AddOn, string> = {
  mosquito_net: "Москитная сетка",
  sill: "Подоконник",
  child_lock: "Защита от открывания детьми",
};
