import type { Hardware } from "@/lib/quote";

export type WindowPriceRow = {
  id: string;
  name: string;
  grade: string;
  hardwarePrices: Partial<Record<Hardware, number>>;
};

export type BlindPriceRow = {
  id: string;
  name: string;
  grade: string;
  pricePerSqm: number;
};

export type BalconyPriceRow = {
  id: string;
  name: string;
  grade: string;
  hardware: string;
  pricePerUnit: number;
};

export type PriceCatalog = {
  single: WindowPriceRow[];
  double: WindowPriceRow[];
  blind: BlindPriceRow[];
  balcony: BalconyPriceRow[];
  updatedAt: string;
};

export const HARDWARE_LABELS: Record<Hardware, string> = {
  VORNE: "VORNE",
  UPT: "UPT",
  ROTO: "ROTO",
};

export const WINDOW_PRICES: Record<"single" | "double", WindowPriceRow[]> = {
  single: [
    { id: "single-proplex-basis-58", name: "58 Proplex BASIS", grade: "Эконом", hardwarePrices: { VORNE: 8284.34 } },
    { id: "single-knipping-58", name: "58 Knipping", grade: "Эконом", hardwarePrices: { VORNE: 8466.31, UPT: 7704.93 } },
    { id: "single-brusbox-aero-60", name: "60 Brusbox Aero", grade: "Эконом", hardwarePrices: { VORNE: 8559.75, UPT: 7872.87, ROTO: 10948.78 } },
    { id: "single-novotex-techno-58", name: "58 Novotex Techno", grade: "Эконом", hardwarePrices: { VORNE: 8572.50, UPT: 7799.88 } },
    { id: "single-proplex-hit-70", name: "70 Proplex HIT", grade: "Эконом", hardwarePrices: { VORNE: 8781.27 } },
    { id: "single-kbe-engine-58", name: "58 KBE Engine", grade: "Комфорт", hardwarePrices: { VORNE: 8883.94, UPT: 8108.79 } },
    { id: "single-brusbox-super-aero-70", name: "70 Brusbox Super Aero", grade: "Эконом", hardwarePrices: { VORNE: 8928.42, UPT: 8210.64, ROTO: 11350.03 } },
    { id: "single-novotex-techno-70", name: "70 Novotex Techno", grade: "Эконом", hardwarePrices: { VORNE: 8972.99, UPT: 8255.19 } },
    { id: "single-kbe-master-70", name: "70 KBE Master", grade: "Комфорт", hardwarePrices: { VORNE: 9341.36, UPT: 8660.42 } },
    { id: "single-rehau-blitz-60", name: "60 Rehau Blitz", grade: "Комфорт", hardwarePrices: { VORNE: 9397.95, UPT: 8878.26, ROTO: 11990.67 } },
    { id: "single-rehau-blitz-62", name: "60 Rehau Blitz 62", grade: "Комфорт", hardwarePrices: { VORNE: 9476.82, UPT: 8732.31, ROTO: 12095.09 } },
    { id: "single-rehau-termo-60", name: "60 Rehau Termo", grade: "Комфорт", hardwarePrices: { VORNE: 9785.83, UPT: 9043.08, ROTO: 12368.91 } },
    { id: "single-kbe-expert-70", name: "70 KBE Expert", grade: "Комфорт", hardwarePrices: { VORNE: 9982.73, UPT: 9237.75 } },
    { id: "single-rehau-grazio-55", name: "70 Rehau Grazio 55", grade: "Комфорт", hardwarePrices: { VORNE: 10090.54, UPT: 9342.22, ROTO: 12693.39 } },
    { id: "single-rehau-grazio-63", name: "70 Rehau Grazio 63", grade: "Комфорт", hardwarePrices: { VORNE: 10254.77, UPT: 9521.42, ROTO: 12805.62 } },
    { id: "single-kommerling-70", name: "70 Kommerling", grade: "Комфорт", hardwarePrices: { VORNE: 10465.62, UPT: 9742.93 } },
    { id: "single-rehau-delight-cr-70", name: "70 Rehau Delight (кр. ств.)", grade: "Комфорт", hardwarePrices: { VORNE: 11150.32, UPT: 10387.10, ROTO: 13921.29 } },
    { id: "single-rehau-delight-pr-70", name: "70 Rehau Delight (пр. ств.)", grade: "Комфорт", hardwarePrices: { VORNE: 11210.65, UPT: 10435.00, ROTO: 13908.42 } },
    { id: "single-kommerling-76", name: "76 Kommerling", grade: "Бизнес", hardwarePrices: { VORNE: 11767.20, UPT: 10986.76, ROTO: 14768.60 } },
    { id: "single-rehau-intelio-80", name: "80 Rehau Inteliо", grade: "Бизнес", hardwarePrices: { VORNE: 12388.21, UPT: 11487.03 } },
    { id: "single-diamand-80", name: "80 Diamand", grade: "Бизнес", hardwarePrices: { ROTO: 15486.66 } }
  ],
  double: [
    { id: "double-knipping-58", name: "58 Knipping", grade: "Эконом", hardwarePrices: { VORNE: 10685.01, UPT: 9837.46 } },
    { id: "double-novotex-techno-58", name: "58 Novotex Techno", grade: "Эконом", hardwarePrices: { VORNE: 10722.99, UPT: 9862.89 } },
    { id: "double-proplex-basis-58", name: "58 Proplex BASIS", grade: "Эконом", hardwarePrices: { VORNE: 10930.18 } },
    { id: "double-brusbox-aero-60", name: "60 Brusbox Aero", grade: "Эконом", hardwarePrices: { VORNE: 11183.98, UPT: 10417.79, ROTO: 17376.11 } },
    { id: "double-kbe-engine-58", name: "58 KBE Engine", grade: "Комфорт", hardwarePrices: { VORNE: 11344.01, UPT: 10395.02 } },
    { id: "double-proplex-hit-70", name: "70 Proplex HIT", grade: "Эконом", hardwarePrices: { VORNE: 11439.94 } },
    { id: "double-novotex-techno-70", name: "70 Novotex Techno", grade: "Эконом", hardwarePrices: { VORNE: 11687.14, UPT: 10886.43 } },
    { id: "double-brusbox-super-aero-70", name: "70 Brusbox Super Aero", grade: "Эконом", hardwarePrices: { VORNE: 11700.63, UPT: 10923.89, ROTO: 17945.66 } },
    { id: "double-kbe-master-70", name: "70 KBE Master", grade: "Комфорт", hardwarePrices: { VORNE: 12161.42, UPT: 11371.39 } },
    { id: "double-rehau-blitz-60", name: "60 Rehau Blitz", grade: "Комфорт", hardwarePrices: { VORNE: 12196.08, UPT: 11494.88, ROTO: 17013.38 } },
    { id: "double-rehau-blitz-62", name: "60 Rehau Blitz 62", grade: "Комфорт", hardwarePrices: { VORNE: 12336.50, UPT: 11506.01, ROTO: 19038.79 } },
    { id: "double-rehau-termo-60", name: "60 Rehau Termo", grade: "Комфорт", hardwarePrices: { VORNE: 12817.99, UPT: 11989.47, ROTO: 19446.30 } },
    { id: "double-kbe-expert-70", name: "70 KBE Expert", grade: "Комфорт", hardwarePrices: { VORNE: 13037.64, UPT: 12231.45 } },
    { id: "double-rehau-grazio-55", name: "70 Rehau Grazio 55", grade: "Комфорт", hardwarePrices: { VORNE: 13339.47, UPT: 12384.94, ROTO: 17958.98 } },
    { id: "double-rehau-grazio-63", name: "70 Rehau Grazio 63", grade: "Комфорт", hardwarePrices: { VORNE: 13363.18, UPT: 12545.11, ROTO: 19954.86 } },
    { id: "double-kommerling-70", name: "70 Kommerling", grade: "Комфорт", hardwarePrices: { VORNE: 13706.20, UPT: 12900.01 } },
    { id: "double-rehau-delight-pr-70", name: "70 Rehau Delight (пр. ств.)", grade: "Комфорт", hardwarePrices: { VORNE: 14586.90, UPT: 13721.70, ROTO: 21762.13 } },
    { id: "double-rehau-delight-cr-70", name: "70 Rehau Delight (кр. ств.)", grade: "Комфорт", hardwarePrices: { VORNE: 14657.29, UPT: 13805.94, ROTO: 21770.59 } },
    { id: "double-rehau-intelio-80", name: "80 Rehau Inteliо", grade: "Бизнес", hardwarePrices: { VORNE: 15794.82, UPT: 14997.66, ROTO: 20581.04 } },
    { id: "double-kommerling-76", name: "76 Kommerling", grade: "Бизнес", hardwarePrices: { VORNE: 15903.44, UPT: 14943.80 } },
    { id: "double-diamand-80", name: "80 Diamand", grade: "Бизнес", hardwarePrices: { ROTO: 24351.29 } }
  ]
};

export const BLIND_PRICES: BlindPriceRow[] = [
  { id: "blind-brusbox-aero-60", name: "60 Brusbox Aero", grade: "Эконом", pricePerSqm: 4202.00 },
  { id: "blind-proplex-basis-58", name: "58 Proplex BASIS", grade: "Эконом", pricePerSqm: 4218.62 },
  { id: "blind-brusbox-super-aero-70", name: "70 Brusbox Super Aero", grade: "Эконом", pricePerSqm: 4443.49 },
  { id: "blind-proplex-hit-70", name: "70 Proplex HIT", grade: "Эконом", pricePerSqm: 4486.28 },
  { id: "blind-knipping-58", name: "58 Knipping", grade: "Эконом", pricePerSqm: 4580.17 },
  { id: "blind-rehau-blitz-60", name: "60 Rehau Blitz", grade: "Комфорт", pricePerSqm: 4617.17 },
  { id: "blind-novotex-techno-58", name: "58 Novotex Techno", grade: "Эконом", pricePerSqm: 4634.71 },
  { id: "blind-novotex-techno-70", name: "70 Novotex Techno", grade: "Эконом", pricePerSqm: 4634.75 },
  { id: "blind-rehau-blitz-62", name: "60 Rehau Blitz 62", grade: "Комфорт", pricePerSqm: 4676.18 },
  { id: "blind-kbe-engine-58", name: "58 KBE Engine", grade: "Комфорт", pricePerSqm: 4796.21 },
  { id: "blind-rehau-termo-60", name: "60 Rehau Termo", grade: "Комфорт", pricePerSqm: 4817.21 },
  { id: "blind-rehau-grazio-55", name: "70 Rehau Grazio 55", grade: "Комфорт", pricePerSqm: 4994.60 },
  { id: "blind-kbe-master-70", name: "70 KBE Master", grade: "Комфорт", pricePerSqm: 5031.64 },
  { id: "blind-kbe-expert-70", name: "70 KBE Expert", grade: "Комфорт", pricePerSqm: 5109.96 },
  { id: "blind-rehau-grazio-63", name: "70 Rehau Grazio 63", grade: "Комфорт", pricePerSqm: 5295.29 },
  { id: "blind-rehau-delight-cr-70", name: "70 Rehau Delight (кр. ств.)", grade: "Комфорт", pricePerSqm: 5386.12 },
  { id: "blind-rehau-delight-pr-70", name: "70 Rehau Delight (пр. ств.)", grade: "Комфорт", pricePerSqm: 5473.89 },
  { id: "blind-kommerling-70", name: "70 Kommerling", grade: "Комфорт", pricePerSqm: 5711.41 },
  { id: "blind-kommerling-76", name: "76 Kommerling", grade: "Бизнес", pricePerSqm: 6730.04 },
  { id: "blind-rehau-intelio-80", name: "80 Rehau Inteliо", grade: "Бизнес", pricePerSqm: 6959.60 }
];

export const BALCONY_PRICES: BalconyPriceRow[] = [
  { id: "balcony-md-inside-novotex-58", name: "МД / Внутрь / Белая основа / 58 Novotex", grade: "Эконом", hardware: "Однозапорный замок", pricePerUnit: 21023 },
  { id: "balcony-md-inside-kbe-58", name: "МД / Внутрь / Белая основа / 58 KBE", grade: "Комфорт", hardware: "Однозапорный замок", pricePerUnit: 21421 },
  { id: "balcony-3md-outside-brusbox-60", name: "3 МД / Наружу / Белая основа / 60 Brusbox", grade: "Эконом", hardware: "Однозапорный замок", pricePerUnit: 21677 },
  { id: "balcony-md-outside-novotex-58", name: "МД / Наружу / Белая основа / 58 Novotex", grade: "Эконом", hardware: "Однозапорный замок", pricePerUnit: 21705 },
  { id: "balcony-vd-outside-novotex-58", name: "ВД / Наружу / Белая основа / 58 Novotex", grade: "Эконом", hardware: "Однозапорный замок", pricePerUnit: 22099 },
  { id: "balcony-md-inside-brusbox-60", name: "МД / Внутрь / Белая основа / 60 Brusbox", grade: "Эконом", hardware: "Однозапорный замок", pricePerUnit: 22586 },
  { id: "balcony-4vd-inside-novotex-58", name: "4 ВД / Внутрь / Белая основа / 58 Novotex", grade: "Эконом", hardware: "Однозапорный замок", pricePerUnit: 22752 },
  { id: "balcony-md-inside-rehau-60", name: "МД / Внутрь / Белая основа / 60 Rehau", grade: "Комфорт", hardware: "Однозапорный замок", pricePerUnit: 23299 },
  { id: "balcony-md-outside-kbe-58", name: "МД / Наружу / Белая основа / 58 KBE", grade: "Комфорт", hardware: "Однозапорный замок", pricePerUnit: 23523 },
  { id: "balcony-vd-outside-brusbox-60", name: "ВД / Наружу / Белая основа / 60 Brusbox", grade: "Эконом", hardware: "Однозапорный замок", pricePerUnit: 23987 },
  { id: "balcony-vd-inside-kbe-58", name: "ВД / Внутрь / Белая основа / 58 KBE", grade: "Комфорт", hardware: "Однозапорный замок", pricePerUnit: 24902 },
  { id: "balcony-bd-outside-kbe-58", name: "БД / Наружу / Белая основа / 58 KBE", grade: "Комфорт", hardware: "Однозапорный замок", pricePerUnit: 27011 }
];
