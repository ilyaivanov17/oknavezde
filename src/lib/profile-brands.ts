export type ProfileBrand = {
  slug: string;
  name: string;
  shortDescription: string;
  accent: string;
};

export const PROFILE_BRANDS: ProfileBrand[] = [
  {
    slug: "rehau",
    name: "REHAU",
    shortDescription: "Линейка систем для разных задач и уровней комплектации.",
    accent: "RE",
  },
  {
    slug: "kbe",
    name: "KBE",
    shortDescription: "Модели Engine, Master и Expert в нескольких классах.",
    accent: "KB",
  },
  {
    slug: "brusbox",
    name: "BRUSBOX",
    shortDescription: "Системы Aero и Super Aero для разных типов окон.",
    accent: "BR",
  },
  {
    slug: "proplex",
    name: "PROPLEX",
    shortDescription: "Системы BASIS и HIT из заводского прайс-листа.",
    accent: "PX",
  },
  {
    slug: "novotex",
    name: "NOVOTEX",
    shortDescription: "Система Techno в нескольких вариантах исполнения.",
    accent: "NT",
  },
  {
    slug: "knipping",
    name: "KNIPPING",
    shortDescription: "Профильные решения для одностворчатых и двухстворчатых окон.",
    accent: "KN",
  },
  {
    slug: "kommerling",
    name: "KÖMMERLING",
    shortDescription: "Системы нескольких классов, включая линейку 76.",
    accent: "KO",
  },
  {
    slug: "diamand",
    name: "DIAMAND",
    shortDescription: "Позиция бизнес-класса, представленная в заводском прайсе.",
    accent: "DI",
  },
];

export function getProfileBrand(slug: string) {
  return PROFILE_BRANDS.find((brand) => brand.slug === slug);
}
