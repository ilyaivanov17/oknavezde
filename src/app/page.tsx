import SiteHeader from "@/components/site-header";
import ConfigurationPicker from "@/components/configuration-picker";
import LeadForm from "@/components/lead-form";
import { QuoteProvider } from "@/components/quote-context";
import type { Construction, FrameColor, GlassPriority, Hardware, OpeningStyle, ProductGrade, SashCount, SillColor } from "@/lib/quote";
import { PROFILE_FINISH_CATEGORIES, PROFILE_FINISH_OPTIONS } from "@/lib/profile-finishes";
import type { ProfileFinishCategory, ProfileFinishId } from "@/lib/profile-finishes";
import Link from "next/link";

const products = [
  {
    number: "01",
    title: "Для квартиры",
    href: "/catalog/apartment",
    description: "Тишина, тепло и больше естественного света в привычном городском ритме.",
    image: "https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1100&q=88",
    className: "product-apartment",
  },
  {
    number: "02",
    title: "Для загородного дома",
    href: "/catalog/house",
    description: "Продуманные решения для больших проёмов, видов и архитектуры дома.",
    image: "https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1100&q=88",
    className: "product-house",
  },
  {
    number: "03",
    title: "Балконные блоки",
    href: "/catalog/balcony",
    description: "Единое решение для комнаты и балкона — аккуратно и функционально.",
    image: "https://images.unsplash.com/photo-1600607687644-c7171b42498f?auto=format&fit=crop&w=1100&q=88",
    className: "product-balcony",
  },
];

const process = [
  { number: "01", title: "Вы рассказываете", text: "Выбираете тип окна и делитесь пожеланиями к будущей конструкции." },
  { number: "02", title: "Мы уточняем детали", text: "Менеджер связывается с вами и помогает определиться с комплектацией." },
  { number: "03", title: "Получаете предложение", text: "Подготавливаем индивидуальный расчёт с учётом выбранных параметров." },
  { number: "04", title: "Принимаете решение", text: "Спокойно изучаете предложение и решаете, как двигаться дальше." },
];

const advantages = [
  { number: "01", title: "Под ваш бюджет", text: "Три понятных уровня комплектации: Эконом, Комфорт и Бизнес." },
  { number: "02", title: "Под ваши задачи", text: "Окна для квартиры, загородного дома и балконные блоки." },
  { number: "03", title: "Без сложных терминов", text: "Объясняем разницу между вариантами человеческим языком." },
];

function ArrowUpRight() {
  return <span className="arrow-up-right" aria-hidden="true">↗</span>;
}

const allowedConstructions: Construction[] = ["single", "double", "blind", "balcony"];
const allowedGrades: ProductGrade[] = ["Эконом", "Комфорт", "Бизнес"];
const allowedHardware: Hardware[] = ["VORNE", "UPT", "ROTO"];
const allowedGlassPriorities: GlassPriority[] = ["no_preference", "warmth", "quiet"];
const allowedSashCounts: SashCount[] = ["one", "two", "three"];
const allowedOpeningStyles: OpeningStyle[] = ["fixed", "left", "right", "tilt-left", "tilt-right", "both"];
const allowedFrameColors: FrameColor[] = ["white", "gray", "brown", "anthracite", "golden-oak", "walnut"];
const allowedProfileFinishCategories: ProfileFinishCategory[] = PROFILE_FINISH_CATEGORIES.map((item) => item.id);
const allowedProfileFinishIds: readonly string[] = PROFILE_FINISH_OPTIONS.map((item) => item.id);
const allowedSillColors: SillColor[] = ["white", "marble", "oak", "anthracite"];

export default async function Home({
  searchParams,
}: {
  searchParams: Promise<{ construction?: string | string[]; productId?: string | string[]; balconyOptionId?: string | string[]; grade?: string | string[]; hardware?: string | string[]; glassPriority?: string | string[]; sashCount?: string | string[]; openingStyle?: string | string[]; frameColor?: string | string[]; profileFinishCategory?: string | string[]; profileFinishId?: string | string[]; sillColor?: string | string[] }>;
}) {
  const params = await searchParams;
  const requestedConstruction = Array.isArray(params.construction)
    ? params.construction[0]
    : params.construction;
  const requestedProductId = Array.isArray(params.productId) ? params.productId[0] : params.productId;
  const requestedBalconyOptionId = Array.isArray(params.balconyOptionId) ? params.balconyOptionId[0] : params.balconyOptionId;
  const requestedGrade = Array.isArray(params.grade) ? params.grade[0] : params.grade;
  const requestedHardware = Array.isArray(params.hardware) ? params.hardware[0] : params.hardware;
  const requestedGlassPriority = Array.isArray(params.glassPriority) ? params.glassPriority[0] : params.glassPriority;
  const requestedSashCount = Array.isArray(params.sashCount) ? params.sashCount[0] : params.sashCount;
  const requestedOpeningStyle = Array.isArray(params.openingStyle) ? params.openingStyle[0] : params.openingStyle;
  const requestedFrameColor = Array.isArray(params.frameColor) ? params.frameColor[0] : params.frameColor;
  const requestedProfileFinishCategory = Array.isArray(params.profileFinishCategory) ? params.profileFinishCategory[0] : params.profileFinishCategory;
  const requestedProfileFinishId = Array.isArray(params.profileFinishId) ? params.profileFinishId[0] : params.profileFinishId;
  const requestedSillColor = Array.isArray(params.sillColor) ? params.sillColor[0] : params.sillColor;
  const initialConstruction = requestedConstruction && allowedConstructions.includes(requestedConstruction as Construction)
    ? requestedConstruction as Construction
    : undefined;
  const initialProductId = requestedProductId && /^[a-z0-9-]{1,100}$/i.test(requestedProductId)
    ? requestedProductId
    : undefined;
  const initialBalconyOptionId = requestedBalconyOptionId && /^[a-z0-9-]{1,100}$/i.test(requestedBalconyOptionId)
    ? requestedBalconyOptionId
    : undefined;
  const initialGrade = requestedGrade && allowedGrades.includes(requestedGrade as ProductGrade)
    ? requestedGrade as ProductGrade
    : undefined;
  const initialHardware = requestedHardware && allowedHardware.includes(requestedHardware as Hardware)
    ? requestedHardware as Hardware
    : undefined;
  const initialGlassPriority = requestedGlassPriority && allowedGlassPriorities.includes(requestedGlassPriority as GlassPriority)
    ? requestedGlassPriority as GlassPriority
    : undefined;
  const initialSashCount = requestedSashCount && allowedSashCounts.includes(requestedSashCount as SashCount)
    ? requestedSashCount as SashCount
    : undefined;
  const initialOpeningStyle = requestedOpeningStyle && allowedOpeningStyles.includes(requestedOpeningStyle as OpeningStyle)
    ? requestedOpeningStyle as OpeningStyle
    : undefined;
  const initialFrameColor = requestedFrameColor && allowedFrameColors.includes(requestedFrameColor as FrameColor)
    ? requestedFrameColor as FrameColor
    : undefined;
  const initialProfileFinishCategory = requestedProfileFinishCategory && allowedProfileFinishCategories.includes(requestedProfileFinishCategory as ProfileFinishCategory)
    ? requestedProfileFinishCategory as ProfileFinishCategory
    : undefined;
  const initialProfileFinishId = requestedProfileFinishId && allowedProfileFinishIds.includes(requestedProfileFinishId as ProfileFinishId)
    ? requestedProfileFinishId as ProfileFinishId
    : undefined;
  const initialSillColor = requestedSillColor && allowedSillColors.includes(requestedSillColor as SillColor)
    ? requestedSillColor as SillColor
    : undefined;

  return (
    <QuoteProvider
      initialConstruction={initialConstruction}
      initialProductId={initialProductId}
      initialBalconyOptionId={initialBalconyOptionId}
      initialGrade={initialGrade}
      initialHardware={initialHardware}
      initialGlassPriority={initialGlassPriority}
      initialSashCount={initialSashCount}
      initialOpeningStyle={initialOpeningStyle}
      initialFrameColor={initialFrameColor}
      initialProfileFinishCategory={initialProfileFinishCategory}
      initialProfileFinishId={initialProfileFinishId}
      initialSillColor={initialSillColor}
    >
      <>
      <div id="top" />
      <SiteHeader />

      <main>
        <section className="hero" aria-labelledby="hero-title">
          <div
            className="hero-image"
            role="img"
            aria-label="Светлая современная гостиная с панорамными окнами"
            style={{ backgroundImage: "url('https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=2200&q=92')" }}
          />
          <div className="hero-overlay" />
          <div className="shell hero-content">
            <div className="hero-copy">
              <span className="eyebrow eyebrow-light"><i className="status-dot status-dot-gold" /> ОКНА ДЛЯ ЖИЗНИ В ЯРОСЛАВЛЕ</span>
              <h1 id="hero-title">Больше света.<br /><em>Больше</em> вашего.</h1>
              <p>Подбираем пластиковые окна, которые становятся естественной частью вашего дома — по стилю, задачам и бюджету.</p>
              <div className="hero-actions">
                <a className="button button-gold" href="#selection">Подобрать окно <ArrowUpRight /></a>
                <a className="button button-outline-light" href="#catalog">Смотреть решения <span aria-hidden="true">↓</span></a>
              </div>
            </div>

            <div className="hero-side-note">
              <span className="note-index">01 / 03</span>
              <span className="note-line" />
              <p>Продуманная<br />деталь вашего<br /><em>пространства.</em></p>
              <span className="note-caption">ИНДИВИДУАЛЬНЫЙ ПОДХОД К КАЖДОМУ ОКНУ</span>
            </div>

            <div className="hero-bottom">
              <span>ОКНА ВЕЗДЕ <i>—</i> ПРОСТРАНСТВО КОМФОРТА</span>
              <a href="#catalog">ЛИСТАЙТЕ НИЖЕ <span aria-hidden="true">↓</span></a>
            </div>
          </div>
        </section>

        <section className="promise-strip" aria-label="Наши принципы">
          <div className="shell promise-grid">
            <div className="promise-item"><span className="promise-symbol">✳</span><span>Индивидуальное<br />изготовление</span></div>
            <div className="promise-item"><span className="promise-symbol">◌</span><span>Подбор под ваши<br />задачи и бюджет</span></div>
            <div className="promise-item"><span className="promise-symbol">⌁</span><span>Понятно о сложном<br />и без лишних слов</span></div>
            <div className="promise-signature">Окна — это<br /><em>больше, чем рама.</em></div>
          </div>
        </section>

        <section className="section catalog-section" id="catalog">
          <div className="shell">
            <div className="section-heading section-heading-row">
              <div>
                <span className="eyebrow"><i className="section-mark" /> 01 / КАТАЛОГ РЕШЕНИЙ</span>
                <h2>Для каждого<br /><em>своё окно.</em></h2>
              </div>
              <p className="section-intro">У каждого пространства свои привычки, свет и ритм. Поможем подобрать решение, которое будет уместно именно здесь.</p>
              <Link className="text-link catalog-profile-link" href="/profiles">Смотреть профильные системы <span aria-hidden="true">↗</span></Link>
            </div>

            <div className="product-grid">
              {products.map((product) => (
                <article className={"product-card " + product.className} key={product.number}>
                  <Link className="product-image" href={product.href} style={{ backgroundImage: "url('" + product.image + "')" }} aria-label={"Подробнее: " + product.title}>
                    <span className="product-number">{product.number} / 03</span>
                    <span className="product-image-arrow"><ArrowUpRight /></span>
                  </Link>
                  <div className="product-copy">
                    <div><h3>{product.title}</h3><p>{product.description}</p></div>
                    <Link className="round-arrow" href={product.href} aria-label={"Подробнее: " + product.title}><ArrowUpRight /></Link>
                  </div>
                </article>
              ))}
            </div>
          </div>
        </section>

        <section className="approach-section" id="approach">
          <div className="shell approach-grid">
            <div className="approach-image-wrap">
              <div className="approach-image" role="img" aria-label="Светлый интерьер с большим окном" />
              <div className="image-stamp"><span>OV</span><small>ОКНА<br />ВЕЗДЕ</small></div>
              <span className="image-side-label">СВЕТ · ТИШИНА · КОМФОРТ</span>
            </div>
            <div className="approach-copy">
              <span className="eyebrow"><i className="section-mark" /> 02 / НАШ ПОДХОД</span>
              <h2>Хорошее окно<br />не привлекает<br /><em>внимание.</em></h2>
              <p className="approach-lead">Оно просто делает дом лучше.</p>
              <p className="approach-description">Мы начинаем не с технических характеристик, а с ваших задач. Важно понять, где будет стоять окно, что для вас значит комфорт и какой результат вы хотите получить.</p>
              <div className="advantage-list">
                {advantages.map((item) => (
                  <div className="advantage-row" key={item.number}>
                    <span>{item.number}</span>
                    <div><h3>{item.title}</h3><p>{item.text}</p></div>
                    <span className="advantage-plus">↗</span>
                  </div>
                ))}
              </div>
              <a className="text-link" href="#request">Обсудить вашу задачу <ArrowUpRight /></a>
            </div>
          </div>
        </section>

        <section className="selection-section" id="selection">
          <div className="shell">
            <div className="selection-heading">
              <span className="eyebrow eyebrow-light"><i className="section-mark section-mark-gold" /> 03 / ПРЕДВАРИТЕЛЬНЫЙ ПОДБОР</span>
              <h2>Начните с идеи.<br /><em>Остальное подскажем.</em></h2>
              <p>Выберите тип конструкции и уровень комплектации. Это поможет нам быстрее понять ваш запрос.</p>
            </div>
            <ConfigurationPicker />
          </div>
        </section>

        <section className="process-section" id="process">
          <div className="shell">
            <div className="section-heading section-heading-row process-heading">
              <div>
                <span className="eyebrow"><i className="section-mark" /> 04 / ПОНЯТНЫЙ ПРОЦЕСС</span>
                <h2>От идеи<br /><em>до решения.</em></h2>
              </div>
              <p className="section-intro">Без сложных схем и лишних обещаний. Вы понимаете, что происходит на каждом этапе, и принимаете решение в удобном темпе.</p>
            </div>
            <div className="process-grid">
              {process.map((item) => (
                <article className="process-step" key={item.number}>
                  <span className="process-number">{item.number}</span>
                  <span className="process-line" />
                  <h3>{item.title}</h3>
                  <p>{item.text}</p>
                </article>
              ))}
            </div>
            <div className="process-footnote"><span>ВАШ ТЕМП — НАШ ОРИЕНТИР</span><span>ОТ ПЕРВОГО ВОПРОСА ДО ПРЕДЛОЖЕНИЯ <i>↗</i></span></div>
          </div>
        </section>

        <section className="quote-section">
          <div className="quote-photo" role="img" aria-label="Архитектурный интерьер в мягком дневном свете" />
          <div className="quote-shade" />
          <div className="shell quote-content">
            <span className="eyebrow eyebrow-light">ОКНА ВЕЗДЕ · ЯРОСЛАВЛЬ</span>
            <blockquote>«Комфорт начинается<br />с того, что <em>вам подходит.</em>»</blockquote>
            <a className="button button-outline-light" href="#request">Расскажите о своём проекте <ArrowUpRight /></a>
          </div>
        </section>

        <section className="faq-section">
          <div className="shell faq-grid">
            <div className="faq-heading">
              <span className="eyebrow"><i className="section-mark" /> ПЕРЕД ТЕМ КАК НАЧАТЬ</span>
              <h2>Частые<br /><em>вопросы.</em></h2>
              <p>Собрали короткие ответы на то, что обычно важно знать перед выбором окон.</p>
            </div>
            <div className="faq-list">
              <details open>
                <summary>Можно ли узнать точную стоимость на сайте?<span>+</span></summary>
                <p>Нет. Здесь можно предварительно выбрать тип конструкции и комплектацию. Окончательная стоимость зависит от индивидуальных параметров и уточняется менеджером.</p>
              </details>
              <details>
                <summary>Какие варианты комплектации есть?<span>+</span></summary>
                <p>Для удобства мы используем три понятных уровня: Эконом, Комфорт и Бизнес. Конкретный состав каждого варианта уточняется при подготовке предложения.</p>
              </details>
              <details>
                <summary>Что делать, если я не знаю размеры?<span>+</span></summary>
                <p>Можно оставить размеры примерными или пропустить этот шаг. Менеджер поможет понять, какие данные нужны для предварительного расчёта.</p>
              </details>
              <details>
                <summary>Как оформляется заказ?<span>+</span></summary>
                <p>Сначала мы уточняем ваши пожелания и параметры, затем подготавливаем индивидуальное предложение. Решение о заказе вы принимаете после ознакомления с ним.</p>
              </details>
            </div>
          </div>
        </section>

        <section className="contact-section" id="request">
          <div className="shell contact-grid">
            <div className="contact-copy">
              <span className="eyebrow eyebrow-light"><i className="section-mark section-mark-gold" /> СЛЕДУЮЩИЙ ШАГ</span>
              <h2>Давайте создадим<br /><em>ваш комфорт.</em></h2>
              <p>Опишите задачу — поможем сориентироваться в вариантах и подготовить индивидуальное предложение.</p>
              <div className="contact-city"><span className="city-pin">⌖</span><div><b>Ярославль</b><small>Работаем с запросами по городу и области</small></div></div>
              <div className="contact-note">ОКНА ВЕЗДЕ <span>—</span> ПРОСТРАНСТВО КОМФОРТА</div>
            </div>
            <LeadForm />
          </div>
        </section>
      </main>

      <footer className="site-footer">
        <div className="shell footer-main">
          <a className="brand brand-footer" href="#top" aria-label="Окна Везде — наверх">
            <svg className="brand-symbol" viewBox="0 0 48 48" fill="none" aria-hidden="true">
              <rect x="2.5" y="2.5" width="43" height="43" rx="7" stroke="currentColor" />
              <path d="M24 7.5V40.5M7.5 24H40.5" stroke="currentColor" strokeOpacity=".55" />
              <path d="M14 34V14H21L34 30V14" stroke="currentColor" strokeWidth="2.4" strokeLinecap="square" strokeLinejoin="round" />
            </svg>
            <span className="brand-type"><span className="brand-name">ОКНА ВЕЗДЕ</span><span className="brand-caption">ПРОСТРАНСТВО КОМФОРТА</span></span>
          </a>
          <p>Хорошие окна.<br /><em>Хорошее пространство.</em></p>
          <a className="footer-up" href="#top">НАВЕРХ <span>↑</span></a>
        </div>
        <div className="shell footer-bottom">
          <span>© {new Date().getFullYear()} ОКНА ВЕЗДЕ</span>
          <span>ПЛАСТИКОВЫЕ ОКНА · ЯРОСЛАВЛЬ</span>
          <span>СДЕЛАНО С ВНИМАНИЕМ К ДЕТАЛЯМ</span>
        </div>
      </footer>
      </>
    </QuoteProvider>
  );
}