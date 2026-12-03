import "server-only";

import { randomUUID } from "node:crypto";
import { mkdir, readFile, rename, writeFile } from "node:fs/promises";
import { join } from "node:path";
import type { LeadRecord, LeadStatus } from "@/lib/lead-types";
import type { QuoteSpecification } from "@/lib/quote";
import type { LeadEstimate } from "@/lib/lead-types";

const dataDirectory = join(process.cwd(), ".data");
const leadsPath = join(dataDirectory, "leads.json");
const temporaryPath = leadsPath + ".tmp";
const MAX_LEADS = 1000;

let writeQueue: Promise<unknown> = Promise.resolve();

function serializeWrite<T>(operation: () => Promise<T>): Promise<T> {
  const result = writeQueue.then(operation, operation);
  writeQueue = result.then(() => undefined, () => undefined);
  return result;
}

async function readRawLeads(): Promise<LeadRecord[]> {
  try {
    const contents = await readFile(leadsPath, "utf8");
    const parsed: unknown = JSON.parse(contents);
    if (!Array.isArray(parsed)) return [];
    return parsed.map((value) => {
      if (!value || typeof value !== "object") return null;
      const lead = value as Partial<LeadRecord>;
      return {
        ...lead,
        consentVersion: lead.consentVersion ?? null,
        consentAt: lead.consentAt ?? null,
      } as LeadRecord;
    }).filter((lead): lead is LeadRecord => lead !== null);
  } catch {
    return [];
  }
}

async function saveAll(leads: LeadRecord[]) {
  await mkdir(dataDirectory, { recursive: true });
  await writeFile(temporaryPath, JSON.stringify(leads.slice(0, MAX_LEADS), null, 2) + "\n", "utf8");
  await rename(temporaryPath, leadsPath);
}

export async function readLeads(): Promise<LeadRecord[]> {
  const leads = await readRawLeads();
  return leads.sort((left, right) => right.createdAt.localeCompare(left.createdAt));
}

export async function appendLead(input: {
  name: string;
  phone: string;
  comment: string;
  specification: QuoteSpecification;
  estimate: LeadEstimate;
}): Promise<LeadRecord> {
  const lead: LeadRecord = {
    id: randomUUID(),
    createdAt: new Date().toISOString(),
    status: "new",
    consentVersion: null,
    consentAt: null,
    ...input,
  };

  await serializeWrite(async () => {
    const leads = await readRawLeads();
    await saveAll([lead, ...leads]);
  });

  return lead;
}

export async function updateLeadStatus(id: string, status: LeadStatus): Promise<LeadRecord | null> {
  return serializeWrite(async () => {
    const leads = await readRawLeads();
    const index = leads.findIndex((lead) => lead.id === id);
    if (index < 0) return null;
    const updated = { ...leads[index], status };
    leads[index] = updated;
    await saveAll(leads);
    return updated;
  });
}
