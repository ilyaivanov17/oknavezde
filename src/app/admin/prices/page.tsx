import type { Metadata } from "next";
import AdminPricePanel from "@/components/admin-price-panel";

export const metadata: Metadata = {
  title: "Заводской прайс — Окна Везде",
  robots: { index: false, follow: false },
};

export default function AdminPricesPage() {
  return <AdminPricePanel />;
}
