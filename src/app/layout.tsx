import type { Metadata, Viewport } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: {
    default: "Окна Везде — пластиковые окна в Ярославле",
    template: "%s | Окна Везде",
  },
  description:
    "Подберём пластиковые окна для квартиры, дома и балкона. Индивидуальное изготовление, понятный подбор комплектации и предварительная оценка стоимости в Ярославле.",
  applicationName: "Окна Везде",
  icons: {
    icon: "/favicon.svg",
  },
};

export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
  themeColor: "#f5f3ee",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="ru">
      <body>{children}</body>
    </html>
  );
}