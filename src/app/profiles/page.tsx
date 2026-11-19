import type { Metadata } from "next";
import Link from "next/link";
import SiteHeader from "@/components/site-header";
import { PROFILE_BRANDS } from "@/lib/profile-brands";

export const metadata: Metadata = {
  title: "Профильные системы пластиковых окон",
  description: "Каталог профильных систем REHAU, KBE, Brusbox, Proplex, Novotex, Knipping, Kömmerling и Diamand из прайс-листа Окна Везде.",
};

export default function ProfilesPage() {
  return (
    <>
      <div id="top" />
      <SiteHeader />
      <main className="profiles-page">
        <div className="shell profiles-breadcrumb">
          <Link href="/">Главная</Link><span>/</span><b>Профильные системы</b>
        </div>

        <section className="profiles-hero">
          <div className="shell profiles-hero-grid">
            <div>
              <span className="eyebrow"><i className="section-mark" /> КАТАЛОГ ПРОФИЛЕЙ</span>
              <h1>Основа<br /><em>вашего окна.</em></h1>
              <p>Собрали профильные системы из актуального каталога «Окна Везде». Сравните модели, класс и доступные варианты фурнитуры, а затем перейдите к предварительному подбору.</p>
              <div className="profiles-hero-meta"><span>08 СЕМЕЙСТВ</span><i /> <span>ЯРОСЛАВЛЬ И ОБЛАСТЬ</span></div>
              <Link className="profiles-compare-link" href="/profiles/compare">Сравнить профильные системы <span aria-hidden="true">↗</span></Link>
            </div>
            <div className="profiles-hero-visual" aria-hidden="true">
              <div className="profiles-hero-frame"><span /><span /><span /><span /></div>
              <div className="profiles-hero-caption">ПРОФИЛЬ · ФУРНИТУРА · КОМПЛЕКТАЦИЯ</div>
            </div>
          </div>
        </section>

        <section className="profiles-list-section">
          <div className="shell">
            <div className="profiles-section-heading">
              <div><span className="eyebrow"><i className="section-mark" /> ВЫБЕРИТЕ СИСТЕМУ</span><h2>Каталог<br /><em>профилей.</em></h2></div>
              <p>На странице каждой системы доступны модели из нашего прайс-листа и варианты окон, для которых указаны цены.</p>
            </div>
            <div className="profile-brand-grid">
              {PROFILE_BRANDS.map((brand, index) => (
                <Link className="profile-brand-card" href={"/profiles/" + brand.slug} key={brand.slug}>
                  <div className="profile-brand-card-top"><span>{String(index + 1).padStart(2, "0")} / 08</span><b>{brand.accent}</b></div>
                  <h2>{brand.name}</h2>
                  <p>{brand.shortDescription}</p>
                  <span className="profile-brand-link">Смотреть модели <i>↗</i></span>
                </Link>
              ))}
            </div>
          </div>
        </section>

        <section className="profiles-note-section">
          <div className="shell profiles-note">
            <span>ВАЖНО</span>
            <p>Название бренда само по себе не определяет итоговые свойства готового окна. Результат зависит от конкретной модели, стеклопакета, фурнитуры, размеров и монтажа. Точную комплектацию и стоимость менеджер уточняет отдельно.</p>
          </div>
        </section>
      </main>
    </>
  );
}
