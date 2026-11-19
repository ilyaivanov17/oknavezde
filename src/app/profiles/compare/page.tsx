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
              <div className="compare-hero-window" aria-hidden="true">
                <svg viewBox="0 0 360 235" fill="none">
                  <path d="M45 22H315V205H45V22Z" stroke="#D6C5A5" strokeWidth="8" />
                  <path d="M57 34H303V193H57V34Z" stroke="#A8B5AA" strokeWidth="3" />
                  <path d="M180 35V192" stroke="#C4B28E" strokeWidth="5" />
                  <path d="M69 47L168 47L168 179L69 179Z" fill="#BFCFC6" fillOpacity=".16" stroke="#D9E4DA" strokeOpacity=".8" />
                  <path d="M192 47H291V179H192V47Z" fill="#BFCFC6" fillOpacity=".16" stroke="#D9E4DA" strokeOpacity=".8" />
                  <path d="M69 47L168 179M192 47L291 179" stroke="#E7E0D1" strokeOpacity=".16" />
                  <path d="M180 22V12M45 213H315" stroke="#C8AC7D" strokeWidth="1.2" />
                  <path d="M45 217V209M315 217V209" stroke="#C8AC7D" strokeWidth="1.2" />
                  <circle cx="174" cy="112" r="2.5" fill="#D5BB8E" />
                  <circle cx="186" cy="112" r="2.5" fill="#D5BB8E" />
                </svg>
              </div>
              <span>ОКОННЫЕ СИСТЕМЫ · ЯРОСЛАВЛЬ</span>
              <b>МОДЕЛЬ · КЛАСС · КОМПЛЕКТАЦИЯ</b>
              <div>ВЫБИРАЙТЕ ОСОЗНАННО</div>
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
