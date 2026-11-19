import type { Metadata } from "next";
import Link from "next/link";
import SiteHeader from "@/components/site-header";
import ProfileComparison from "@/components/profile-comparison";

export const metadata: Metadata = {
  title: "Сравнение профильных систем пластиковых окон",
  description: "Сравните модели REHAU, KBE, Brusbox и других профильных систем по классу, доступной фурнитуре и розничным ценам из каталога Окна Везде.",
};

export default function ProfileComparisonPage() {
  return (
    <>
      <div id="top" />
      <SiteHeader />
      <main className="profile-compare-page">
        <div className="shell profiles-breadcrumb">
          <Link href="/">Главная</Link><span>/</span><Link href="/profiles">Профильные системы</Link><span>/</span><b>Сравнение</b>
        </div>

        <section className="profile-compare-hero">
          <div className="shell profile-compare-hero-grid">
            <div>
              <span className="eyebrow"><i className="section-mark" /> СРАВНЕНИЕ ПРОФИЛЬНЫХ СИСТЕМ</span>
              <h1>Выбор<br /><em>без догадок.</em></h1>
              <p>Сравните конкретные модели из нашего прайс-листа на одинаковом типе конструкции. Выберите системы, комплектацию и доступную фурнитуру — цены пересчитаются автоматически.</p>
              <div className="profile-compare-hero-meta"><span>2–3 СИСТЕМЫ</span><i /><span>АКТУАЛЬНЫЙ РОЗНИЧНЫЙ ПРАЙС</span></div>
            </div>
            <div className="profile-compare-hero-side">
              <span>СРАВНИВАЙТЕ</span>
              <b>МОДЕЛЬ</b>
              <i>×</i>
              <b>КЛАСС</b>
              <i>×</i>
              <b>КОМПЛЕКТАЦИЮ</b>
              <div>И ВЫБИРАЙТЕ ОСОЗНАННО</div>
            </div>
          </div>
        </section>

        <ProfileComparison />

        <section className="profile-compare-bottom">
          <div className="shell">
            <div>
              <span className="eyebrow eyebrow-light">ЕСТЬ ВОПРОСЫ ПО МОДЕЛЯМ?</span>
              <h2>Поможем разобраться<br /><em>в деталях.</em></h2>
            </div>
            <Link className="button button-gold" href="/#request">Обсудить подбор <span>↗</span></Link>
          </div>
        </section>
      </main>
    </>
  );
}
