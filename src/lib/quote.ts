export type Construction = "single" | "double" | "blind" | "balcony";
export type Hardware = "VORNE" | "UPT" | "ROTO";
export type GlassPriority = "no_preference" | "warmth" | "quiet";
export type AddOn = "mosquito_net" | "sill" | "child_lock";
export type ProductGrade = "Эконом" | "Комфорт" | "Бизнес";

export type QuoteSpecification = {
  construction: Construction;
  productId: string;
  hardware: Hardware | "";
  balconyOptionId: string;
  grade: ProductGrade;
  width: number;
  height: number;
  doorWidth: number;
  doorHeight: number;
  quantity: number;
  glassPriority: GlassPriority;
  addOns: AddOn[];
};

export type PublicWindowPrice = {
  id: string;
  name: string;
  grade: ProductGrade;
  hardwarePrices: Partial<Record<Hardware, number>>;
};

export type PublicBlindPrice = {
  id: string;
  name: string;
  grade: ProductGrade;
  pricePerSqm: number;
};

export type PublicBalconyPrice = {
  id: string;
  name: string;
  grade: ProductGrade;
  hardware: string;
  pricePerUnit: number;
};

export type PublicPricingCatalog = {
  single: PublicWindowPrice[];
  double: PublicWindowPrice[];
  blind: PublicBlindPrice[];
  balcony: PublicBalconyPrice[];
  updatedAt: string;
};

export const DEFAULT_QUOTE: QuoteSpecification = {
  construction: "double",
  productId: "double-knipping-58",
  hardware: "VORNE",
  balconyOptionId: "balcony-md-inside-novotex-58",
  grade: "Эконом",
  width: 1400,
  height: 1400,
  doorWidth: 700,
  doorHeight: 2100,
  quantity: 1,
  glassPriority: "no_preference",
  addOns: [],
};

export const CONSTRUCTION_LABELS: Record<Construction, string> = {
  single: "Одностворчатое окно",
  double: "Двухстворчатое окно",
  blind: "Глухое окно",
  balcony: "Балконный блок",
};

export const GLASS_LABELS: Record<GlassPriority, string> = {
  no_preference: "Пока не определился",
  warmth: "В приоритете тепло",
  quiet: "В приоритете тишина",
};

export const ADD_ON_LABELS: Record<AddOn, string> = {
  mosquito_net: "Москитная сетка",
  sill: "Подоконник",
  child_lock: "Защита от открывания детьми",
};
