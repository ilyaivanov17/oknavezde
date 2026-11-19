import type { ProfileFinishCategory, ProfileFinishId } from "@/lib/profile-finishes";

export type Construction = "single" | "double" | "blind" | "balcony";
export type Hardware = "VORNE" | "UPT" | "ROTO";
export type GlassPriority = "no_preference" | "warmth" | "quiet";
export type AddOn = "mosquito_net" | "sill" | "child_lock";
export type ProductGrade = "Эконом" | "Комфорт" | "Бизнес";
export type SashCount = "one" | "two" | "three";
export type OpeningStyle = "fixed" | "left" | "right" | "tilt-left" | "tilt-right" | "both";
export type FrameColor = "white" | "gray" | "brown" | "anthracite" | "golden-oak" | "walnut";
export type SillColor = "white" | "marble" | "oak" | "anthracite";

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
  sashCount: SashCount;
  openingStyle: OpeningStyle;
  frameColor: FrameColor;
  profileFinishCategory: ProfileFinishCategory;
  profileFinishId: ProfileFinishId | "";
  sillColor: SillColor;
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
  sashCount: "two",
  openingStyle: "tilt-right",
  frameColor: "white",
  profileFinishCategory: "none",
  profileFinishId: "",
  sillColor: "white",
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


export const SASH_COUNT_LABELS: Record<SashCount, string> = {
  one: "Одна створка",
  two: "Две створки",
  three: "Три створки",
};

export const OPENING_STYLE_LABELS: Record<OpeningStyle, string> = {
  fixed: "Глухое исполнение",
  left: "Поворотное открывание влево",
  right: "Поворотное открывание вправо",
  "tilt-left": "Поворотно-откидная створка слева",
  "tilt-right": "Поворотно-откидная створка справа",
  both: "Две открывающиеся створки",
};

export const FRAME_COLOR_LABELS: Record<FrameColor, string> = {
  white: "Белый",
  gray: "Серый",
  brown: "Коричневый",
  anthracite: "Антрацит (старый вариант)",
  "golden-oak": "Золотой дуб (старый вариант)",
  walnut: "Орех (старый вариант)",
};

export const SILL_COLOR_LABELS: Record<SillColor, string> = {
  white: "Белый",
  marble: "Светлый мрамор",
  oak: "Под дерево",
  anthracite: "Антрацит",
};

export const ADD_ON_LABELS: Record<AddOn, string> = {
  mosquito_net: "Москитная сетка",
  sill: "Подоконник",
  child_lock: "Защита от открывания детьми",
};
