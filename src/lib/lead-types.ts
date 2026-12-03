import type { QuoteSpecification } from "@/lib/quote";

export type LeadStatus = "new" | "contacted" | "closed";

export type LeadEstimate = {
  productName: string;
  grade: string;
  hardwareName: string;
  unitName: string;
  areaSqm: number | null;
  baseRate: number;
  supplierTotal: number;
  retailRate: number;
  retailPerUnit: number;
  retailTotal: number;
  markupPercent: number;
};

export type LeadRecord = {
  id: string;
  createdAt: string;
  status: LeadStatus;
  name: string;
  phone: string;
  comment: string;
  consentVersion: string | null;
  consentAt: string | null;
  specification: QuoteSpecification;
  estimate: LeadEstimate;
};
