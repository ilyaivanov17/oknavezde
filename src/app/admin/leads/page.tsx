import type { Metadata } from "next";
import AdminLeadsPanel from "@/components/admin-leads-panel";

export const metadata: Metadata = {
  title: "Заявки — Окна Везде",
  robots: { index: false, follow: false },
};

export default function AdminLeadsPage() {
  return <AdminLeadsPanel />;
}
