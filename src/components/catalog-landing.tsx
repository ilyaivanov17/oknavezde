import Link from "next/link";
import SiteHeader from "@/components/site-header";
import type { Construction } from "@/lib/quote";

type CatalogFeature = {
  number: string;
  title: string;
  text: string;
};

export type CatalogLandingProps = {
  slug: "apartment" | "house" | "balcony";
  number: string;
  eyebrow: string;
  title: string;
  emphasis: string;
  intro: string;
  image: string;
  imageAlt: string;
  construction: Construction;
  features: CatalogFeature[];
  guidanceTitle: string;
  guidance: string;
  steps: CatalogFeature[];
};

const directions = [
  {
    title: "Для квартиры",
    description: "Решения для комнат, кухни и повседневного комфорта",
    href: "/catalog/apartment",
    image: "https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=800&q=85",
  },
  {
    title: "Для загородного дома",
    description: "Окна, которые поддерживают архитектуру дома",
    href: "/catalog/house",
    image: "https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=800&q=85",
  },
  {
    title: "Балконные блоки",
    description: "Сочетание оконной и дверной частей",
    href: "/catalog/balcony",
    image: "https://images.unsplash.com/photo-1600607687644-c7171b42498f?auto=format&fit=crop&w=800&q=85",
  },
];

export default function CatalogLanding({
  slug,
  number,
  eyebrow,
  title,
  emphasis,
  intro,
  image,
  imageAlt,
  construction,
  features,
  guidanceTitle,
  guidance,
  steps,
}: CatalogLandingProps) {
  const calculatorHref = "/?construction=" + construction + "#selection";
  const otherDirections = directions.filter((direction) => direction.href !== "/catalog/" + slug);

  return (
    <>
      <div id="top" />
      <SiteHeader />
      <main className="category-page">
        <div className="shell category-breadcrumb">
          <Link href="/">Главная</Link><span>/</span><Link href="/#catalog">Каталог</Link><span>/</span><b>{title.replace(/\.$/, "")}</b>
        </div>

        <section className="category-hero">
          <div className="shell category-hero-grid">
            <div className="category-hero-copy">
              <span className="eyebrow"><i className="section-mark" /> {number} / {eyebrow}</span>
              <h1>{title}<br /><em>{emphasis}</em></h1>
              <p>{intro}</p>
              <div className="category-hero-actions">
                <Link className="button button-dark" href={calculatorHref}>Подобрать конструкцию <span>↗</span></Link>
                <Link className="category-secondary-link" href="/#request">Задать вопрос менеджеру <span>↗</span></Link>
              </div>
              <div className="category-location"><i className="status-dot" /> ЯРОСЛАВЛЬ И ОБЛАСТЬ</div>
            </div>
            <div className="category-hero-image" role="img" aria-label={imageAlt} style={{ backgroundImage: "url('" + image + "')" }}>
              <span className="category-image-label">ОКНА ВЕЗДЕ <i>·</i> {number}</span>
              <span className="category-image-note">ПРОСТРАНСТВО<br />КОМФОРТА</span>
            </div>
          </div>
        </section>

        <section className="category-feature-section">
          <div className="shell">
            <div className="category-section-heading">
              <span className="eyebrow"><i className="section-mark" /> ПОДХОД К ВЫБОРУ</span>
              <h2>Важны не только<br /><em>размеры.</em></h2>
              <p>Хорошее решение начинается с понимания того, где будет установлена конструкция и какие задачи она должна решать.</p>
            </div>
            <div className="category-feature-grid">
              {features.map((feature) => (
                <article className="category-feature" key={feature.number}>
                  <span>{feature.number}</span>
                  <div><h3>{feature.title}</h3><p>{feature.text}</p></div>
                </article>
              ))}
            </div>
          </div>
        </section>

        <section className="category-guidance-section">
          <div className="shell category-guidance-grid">
            <div className="category-guidance-image" role="img" aria-label="Деталь светлого современного интерьера с окном" />
            <div className="category-guidance-copy">
              <span className="eyebrow"><i className="section-mark" /> НА ЧТО ОБРАТИТЬ ВНИМАНИЕ</span>
              <h2>{guidanceTitle}</h2>
              <p>{guidance}</p>
              <div className="category-guidance-note">
                <span>01</span>
                <p>В калькуляторе можно выбрать класс профиля, доступную фурнитуру и ориентировочные размеры. Если сомневаетесь, оставьте комментарий — менеджер поможет сориентироваться.</p>
              </div>
              <Link className="text-link" href={calculatorHref}>Перейти к подбору <span>↗</span></Link>
            </div>
          </div>
        </section>

        <section className="category-process-section">
          <div className="shell">
            <div className="category-section-heading category-section-heading-row">
              <div>
                <span className="eyebrow"><i className="section-mark" /> ПОНЯТНЫЕ ШАГИ</span>
                <h2>От запроса<br /><em>к предложению.</em></h2>
              </div>
              <p>Предварительная оценка помогает понять порядок бюджета. Точный состав и стоимость менеджер уточнит отдельно.</p>
            </div>
            <div className="category-steps-grid">
              {steps.map((step) => (
                <article className="category-step" key={step.number}>
                  <span>{step.number}</span><h3>{step.title}</h3><p>{step.text}</p>
                </article>
              ))}
            </div>
            <div className="category-final-cta">
              <div><span className="eyebrow eyebrow-light">ОКНА ВЕЗДЕ · ЯРОСЛАВЛЬ</span><h2>Начнём с вашего<br /><em>пространства.</em></h2></div>
              <Link className="button button-gold" href={calculatorHref}>Рассчитать ориентир <span>↗</span></Link>
            </div>
          </div>
        </section>

        <section className="category-directions-section">
          <div className="shell">
            <div className="category-section-heading">
              <span className="eyebrow"><i className="section-mark" /> ДРУГИЕ РЕШЕНИЯ</span>
              <h2>Посмотрите<br /><em>также.</em></h2>
            </div>
            <div className="category-directions-grid">
              {otherDirections.map((direction) => (
                <Link className="category-direction-card" href={direction.href} key={direction.href}>
                  <span style={{ backgroundImage: "url('" + direction.image + "')" }} />
                  <div><h3>{direction.title}</h3><p>{direction.description}</p></div>
                  <b>↗</b>
                </Link>
              ))}
            </div>
            <Link href="/" className="category-home-link">Вернуться на главную страницу <span>↗</span></Link>
          </div>
        </section>
      </main>
    </>
  );
}
