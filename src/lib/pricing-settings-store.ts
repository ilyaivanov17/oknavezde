import "server-only";

import { mkdir, readFile, rename, writeFile } from "node:fs/promises";
import { join } from "node:path";
import {
  DEFAULT_PRICING_SETTINGS,
  validatePricingSettings,
  type PricingSettings,
} from "@/lib/pricing-settings";

// Local MVP storage for Codespaces. Use a database before deploying to serverless hosting.
const dataDirectory = join(process.cwd(), ".data");
const settingsPath = join(dataDirectory, "pricing-settings.json");
const temporaryPath = settingsPath + ".tmp";

export async function readPricingSettings(): Promise<PricingSettings> {
  try {
    const contents = await readFile(settingsPath, "utf8");
    const parsed: unknown = JSON.parse(contents);
    return validatePricingSettings(parsed) ?? DEFAULT_PRICING_SETTINGS;
  } catch {
    return DEFAULT_PRICING_SETTINGS;
  }
}

export async function writePricingSettings(value: PricingSettings): Promise<void> {
  await mkdir(dataDirectory, { recursive: true });
  await writeFile(temporaryPath, JSON.stringify(value, null, 2) + "\n", "utf8");
  await rename(temporaryPath, settingsPath);
}
