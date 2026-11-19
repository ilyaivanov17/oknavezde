import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import SiteHeader from "@/components/site-header";
import ProfileDetail from "@/components/profile-detail";
import { getProfileBrand, PROFILE_BRANDS } from "@/lib/profile-brands";

type PageProps = {
  params: Promise<{ slug: string }>;
};

export function generateStaticParams() {
  return PROFILE_BRANDS.map((brand) => ({ slug: brand.slug }));
}

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const brand = getProfileBrand(slug);
  if (!brand) return { title: "Профильная система не найдена" };
  return {
    title: "Профили " + brand.name + " для пластиковых окон в Ярославле",
    description: "Модели " + brand.name + " из каталога Окна Везде: классы профиля, доступные типы окон, фурнитура и розничные ориентиры стоимости.",
  };
}

export default async function ProfileBrandPage({ params }: PageProps) {
  const { slug } = await params;
  const brand = getProfileBrand(slug);
  if (!brand) notFound();

  return (
    <>
      <div id="top" />
      <SiteHeader />
      <main className="profile-page">
        <div className="shell profiles-breadcrumb">
          <Link href="/">Главная</Link><span>/</span><Link href="/profiles">Профили</Link><span>/</span><b>{brand.name}</b>
        </div>

        <section className="profile-brand-hero">
          <div className="shell profile-brand-hero-grid">
            <div>
              <span className="eyebrow"><i className="section-mark" /> ПРОФИЛЬНАЯ СИСТЕМА</span>
              <h1>{brand.name}<br /><em>для вашего окна.</em></h1>
              <p>{brand.shortDescription} Ниже — модели, которые представлены в заводском прайс-листе «Окна Везде».</p>
              <div className="profile-brand-hero-actions">
                <Link className="button button-dark" href="/?construction=double#selection">Перейти к подбору <span>↗</span></Link>
                <Link className="profile-back-link" href="/profiles">Все профильные системы</Link>
                <Link className="profile-back-link" href="/profiles/compare">Сравнить с другими ↗</Link>
              </div>
            </div>
            <div className="profile-wordmark" aria-label={brand.name}>
              <span>{brand.accent}</span>
              <b>{brand.name}</b>
              <i>ОКНА ВЕЗДЕ · ЯРОСЛАВЛЬ</i>
            </div>
          </div>
        </section>

        <ProfileDetail brand={brand} />

        <section className="profile-brand-bottom">
          <div className="shell">
            <div><span className="eyebrow eyebrow-light">СЛЕДУЮЩИЙ ШАГ</span><h2>Подберём конфигурацию<br /><em>под вашу задачу.</em></h2></div>
            <Link className="button button-gold" href="/?construction=double#selection">Открыть калькулятор <span>↗</span></Link>
          </div>
        </section>
      </main>
    </>
  );
}
