"use client";

import Link from "next/link";
import { useState } from "react";

const links = [
  { label: "Окна", href: "/#catalog" },
  { label: "Профили", href: "/profiles" },
  { label: "Наш подход", href: "/#approach" },
  { label: "Подбор", href: "/#selection" },
  { label: "Как заказать", href: "/#process" },
];

function BrandMark() {
  return (
    <Link className="brand" href="/#top" aria-label="Окна Везде — на главную">
      <svg className="brand-symbol" viewBox="0 0 48 48" fill="none" aria-hidden="true">
        <rect x="2.5" y="2.5" width="43" height="43" rx="7" stroke="currentColor" />
        <path d="M24 7.5V40.5M7.5 24H40.5" stroke="currentColor" strokeOpacity=".55" />
        <path d="M14 34V14H21L34 30V14" stroke="currentColor" strokeWidth="2.4" strokeLinecap="square" strokeLinejoin="round" />
      </svg>
      <span className="brand-type">
        <span className="brand-name">ОКНА ВЕЗДЕ</span>
        <span className="brand-caption">ПРОСТРАНСТВО КОМФОРТА</span>
      </span>
    </Link>
  );
}

export default function SiteHeader() {
  const [menuOpen, setMenuOpen] = useState(false);

  return (
    <>
      <div className="topline">
        <div className="shell topline-inner">
          <span><i className="status-dot" /> ЯРОСЛАВЛЬ И ОБЛАСТЬ</span>
          <span className="topline-note">Пластиковые окна для вашего пространства</span>
          <Link href="/#request">Связаться с нами <span aria-hidden="true">↗</span></Link>
        </div>
      </div>

      <header className="site-header">
        <div className="shell header-inner">
          <BrandMark />

          <nav className="desktop-nav" aria-label="Основная навигация">
            {links.map((link) => (
              <Link key={link.href} href={link.href}>{link.label}</Link>
            ))}
          </nav>

          <Link className="header-cta" href="/#selection">
            Подобрать окно <span aria-hidden="true">↗</span>
          </Link>

          <button
            className="mobile-menu-button"
            type="button"
            aria-label={menuOpen ? "Закрыть меню" : "Открыть меню"}
            aria-expanded={menuOpen}
            onClick={() => setMenuOpen((value) => !value)}
          >
            <span className={menuOpen ? "menu-line menu-line-open first" : "menu-line first"} />
            <span className={menuOpen ? "menu-line menu-line-open second" : "menu-line second"} />
          </button>
        </div>

        <div className={menuOpen ? "mobile-nav mobile-nav-open" : "mobile-nav"}>
          <nav className="shell mobile-nav-inner" aria-label="Мобильная навигация">
            {links.map((link, index) => (
              <Link key={link.href} href={link.href} onClick={() => setMenuOpen(false)}>
                <span>0{index + 1}</span>{link.label}<b aria-hidden="true">↗</b>
              </Link>
            ))}
            <Link className="mobile-nav-cta" href="/#request" onClick={() => setMenuOpen(false)}>
              Обсудить проект <b aria-hidden="true">↗</b>
            </Link>
          </nav>
        </div>
      </header>
    </>
  );
}