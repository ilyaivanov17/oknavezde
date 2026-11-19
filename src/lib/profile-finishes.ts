export const PROFILE_FINISH_CATEGORIES = [
  { id: "none", label: "Без дополнительной отделки" },
  { id: "lamination", label: "Ламинация" },
  { id: "paint-ral", label: "Покраска RAL" },
  { id: "paint-ral3d", label: "RAL 3D" },
  { id: "lg-film", label: "Плёнка LG" },
  { id: "solid", label: "Однотонные цвета" },
  { id: "wood", label: "Цвета под дерево" },
  { id: "two-tone-white-out", label: "Белые снаружи / цветные внутри" },
  { id: "two-tone-white-in", label: "Цветные снаружи / белые внутри" },
] as const;

export type ProfileFinishCategory = typeof PROFILE_FINISH_CATEGORIES[number]["id"];

type ProfileFinishOption = {
  id: string;
  category: ProfileFinishCategory;
  label: string;
  code?: string;
  note?: string;
  swatch: string;
  previewColor: string;
};

const profileFinishOptions = [
  { id: "lam-anthracite-texture", category: "lamination", label: "Антрацитово-серый, шагрень", swatch: "#626865", previewColor: "#626865" },
  { id: "lam-anthracite-gray", category: "lamination", label: "Антрацитово-серый", code: "kpag34d", swatch: "#565d5a", previewColor: "#565d5a" },
  { id: "lam-cherry-red", category: "lamination", label: "Вишнёво-красный", code: "kgrv11d", swatch: "#743d3b", previewColor: "#743d3b" },
  { id: "lam-golden-oak", category: "lamination", label: "Золотой дуб", code: "kg6011d", swatch: "#bd9560", previewColor: "#bd9560" },
  { id: "lam-mahogany", category: "lamination", label: "Махагон", code: "kgm21d", swatch: "#684137", previewColor: "#684137" },
  { id: "lam-walnut", category: "lamination", label: "Орех", code: "kgdv11d", swatch: "#76513e", previewColor: "#76513e" },
  { id: "lam-dark-oak", category: "lamination", label: "Тёмный дуб", code: "kgd01d", swatch: "#59402f", previewColor: "#59402f" },
  { id: "lam-black-gray", category: "lamination", label: "Чёрно-серый", code: "02.11.71.00004…", swatch: "#424746", previewColor: "#424746" },
  { id: "lam-black", category: "lamination", label: "Чёрный", code: "kgbk24d", swatch: "#242625", previewColor: "#242625" },
  { id: "lam-chocolate-brown", category: "lamination", label: "Шоколадно-коричневый", code: "kgb…", swatch: "#51382f", previewColor: "#51382f" },

  { id: "paint-ral-standard", category: "paint-ral", label: "Стандартная палитра RAL", note: "Номер оттенка уточняется по каталогу RAL", swatch: "linear-gradient(135deg,#d8d5c9,#77817a,#454e55)", previewColor: "#77817a" },
  { id: "paint-ral3d-texture", category: "paint-ral3d", label: "RAL 3D — текстура / металлик", note: "Конкретный оттенок и эффект уточняются", swatch: "linear-gradient(135deg,#b9b8ae,#7d8581 45%,#c5c1b2 70%,#565f5e)", previewColor: "#7d8581" },

  { id: "lg-film-unspecified", category: "lg-film", label: "Плёнка LG — декор уточняется", note: "Выбор конкретного декора по каталогу LG", swatch: "linear-gradient(135deg,#bca078,#6f543b,#d2b58d)", previewColor: "#9a7953" },

  { id: "solid-white", category: "solid", label: "Белая", swatch: "#f4f2ea", previewColor: "#f4f2ea" },
  { id: "solid-gray", category: "solid", label: "Серая", swatch: "#929794", previewColor: "#929794" },
  { id: "solid-brown", category: "solid", label: "Коричневая", swatch: "#74513d", previewColor: "#74513d" },
  { id: "solid-black-9005", category: "solid", label: "Чёрная RAL 9005", swatch: "#252727", previewColor: "#252727" },
  { id: "solid-black-brown-8022", category: "solid", label: "Чёрно-коричневая", code: "8022", swatch: "#302421", previewColor: "#302421" },
  { id: "solid-gold", category: "solid", label: "Золото", swatch: "linear-gradient(135deg,#e3c78b,#a17a42,#ead6a0)", previewColor: "#c6a36c" },

  { id: "wood-light-oak", category: "wood", label: "Светлый дуб", swatch: "linear-gradient(135deg,#e1c18f,#bb8f5b,#ead5ad)", previewColor: "#c7a06c" },
  { id: "wood-medium-oak", category: "wood", label: "Средний дуб", swatch: "linear-gradient(135deg,#c99e69,#9d7046,#d4ad7a)", previewColor: "#a77a4d" },
  { id: "wood-dark-oak", category: "wood", label: "Тёмный дуб", swatch: "linear-gradient(135deg,#846044,#4f382a,#98704b)", previewColor: "#65482f" },
  { id: "wood-golden-oak", category: "wood", label: "Дуб золотой", swatch: "linear-gradient(135deg,#e0b66e,#b27d3e,#f0d098)", previewColor: "#bd9253" },

  { id: "two-white-dark-oak", category: "two-tone-white-out", label: "Белая / тёмный дуб", code: "g1501", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#59402f 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-brown-8014", category: "two-tone-white-out", label: "Белая / коричневый", code: "8014", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#674735 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-brown-8022", category: "two-tone-white-out", label: "Белая / коричневый", code: "8022", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#302421 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-light-red", category: "two-tone-white-out", label: "Белая / светло-красный", code: "3054…", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#a95d58 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-anthracite", category: "two-tone-white-out", label: "Белая / антрацитово-серый", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#505855 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-chocolate", category: "two-tone-white-out", label: "Белая / шоколадно-коричневый", code: "kq…", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#51382f 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-ultra-matt", category: "two-tone-white-out", label: "Белый / лак ультра-мат", code: "kdg…", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#d9d5c9 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-anthra-matt", category: "two-tone-white-out", label: "Белый / антра ульт-мат", code: "kdb…", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#414846 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-bellagio", category: "two-tone-white-out", label: "Белый / белладжио тёмный", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#57483c 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-brushed-cream", category: "two-tone-white-out", label: "Белый / брашир крем", code: "yel8…", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#c7b69a 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-cream", category: "two-tone-white-out", label: "Белый / кремовый", code: "yel88-u4", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#e1d3b4 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-mahogany", category: "two-tone-white-out", label: "Белый / махагон", code: "кае u301", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#684137 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-mercury-black", category: "two-tone-white-out", label: "Белый / мерц. чёрный", code: "kdg6…", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#292d2c 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-polish-pine", category: "two-tone-white-out", label: "Белый / польская сосна", code: "g4…", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#c6a77a 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-chocolate-pine", category: "two-tone-white-out", label: "Белый / шоколадная сосна", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#785840 50% 100%)", previewColor: "#f4f2ea" },
  { id: "two-white-ash-latte", category: "two-tone-white-out", label: "Белый / ясень латте", code: "gh401…", swatch: "linear-gradient(90deg,#f4f2ea 0 49%,#b6a38b 50% 100%)", previewColor: "#f4f2ea" },

  { id: "two-golden-oak-white", category: "two-tone-white-in", label: "Золотой дуб / белый", swatch: "linear-gradient(90deg,#bd9560 0 49%,#f4f2ea 50% 100%)", previewColor: "#bd9560" },
  { id: "two-golden-oak-code-white", category: "two-tone-white-in", label: "Золотой дуб / белый", code: "kg6011d", swatch: "linear-gradient(90deg,#bd9560 0 49%,#f4f2ea 50% 100%)", previewColor: "#bd9560" },
  { id: "two-brown-8014-brushed-anthracite", category: "two-tone-white-in", label: "Коричневый / серый брашированный антрацит", code: "8014 / код уточняется", swatch: "linear-gradient(90deg,#674735 0 49%,#505855 50% 100%)", previewColor: "#674735" },
  { id: "two-mahogany-white", category: "two-tone-white-in", label: "Махагон / белый", swatch: "linear-gradient(90deg,#684137 0 49%,#f4f2ea 50% 100%)", previewColor: "#684137" },
  { id: "two-mahogany-charcoal", category: "two-tone-white-in", label: "Махагон / угольный серый", swatch: "linear-gradient(90deg,#684137 0 49%,#454b49 50% 100%)", previewColor: "#684137" },
  { id: "two-stained-oak-white", category: "two-tone-white-in", label: "Морёный дуб / белый", code: "3167004", swatch: "linear-gradient(90deg,#684b35 0 49%,#f4f2ea 50% 100%)", previewColor: "#684b35" },
  { id: "two-light-oak-white", category: "two-tone-white-in", label: "Светлый дуб / белый", swatch: "linear-gradient(90deg,#c7a06c 0 49%,#f4f2ea 50% 100%)", previewColor: "#c7a06c" },
  { id: "two-teak-oak-white", category: "two-tone-white-in", label: "Тиковый дуб / белый", swatch: "linear-gradient(90deg,#a77a4d 0 49%,#f4f2ea 50% 100%)", previewColor: "#a77a4d" },
] as const;

export type ProfileFinishId = typeof profileFinishOptions[number]["id"];
export const PROFILE_FINISH_OPTIONS: readonly ProfileFinishOption[] = profileFinishOptions;

export const PROFILE_FINISH_CATEGORY_LABELS: Record<ProfileFinishCategory, string> = {
  none: "Без дополнительной отделки",
  lamination: "Ламинация",
  "paint-ral": "Покраска RAL",
  "paint-ral3d": "RAL 3D",
  "lg-film": "Плёнка LG",
  solid: "Однотонные цвета",
  wood: "Цвета под дерево",
  "two-tone-white-out": "Белые снаружи / цветные внутри",
  "two-tone-white-in": "Цветные снаружи / белые внутри",
};

export function getProfileFinishOption(id: string | null | undefined) {
  return PROFILE_FINISH_OPTIONS.find((option) => option.id === id);
}

export function getProfileFinishDisplay(id: string | null | undefined) {
  const option = getProfileFinishOption(id);
  if (!option) return "Без дополнительной отделки";
  return PROFILE_FINISH_CATEGORY_LABELS[option.category] + " — " + option.label + (option.code ? " (" + option.code + ")" : "");
}
