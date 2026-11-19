import type { Metadata } from "next";
import AdminPanel from "@/components/admin-panel";

export const metadata: Metadata = {
  title: "Панель управления — Окна Везде",
  robots: { index: false, follow: false },
};

export default function AdminPage() {
  return <AdminPanel />;
}
