#!/usr/bin/env node
import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const seedPath = path.join(root, 'seed-prices.sql');
const draftsPath = path.join(root, 'PRODUCT-CARD-DRAFTS.json');
const seed = fs.readFileSync(seedPath, 'utf8');
const packageData = JSON.parse(fs.readFileSync(draftsPath, 'utf8'));

const rowPattern = /INSERT INTO price_items\s*\([^)]*\)\s*VALUES\s*\(\s*'((?:[^'\\]|\\.)*)'\s*,\s*'([^']+)'\s*,\s*'((?:[^'\\]|\\.)*)'\s*,\s*'([^']+)'\s*,/g;
const expected = new Map();
for (const match of seed.matchAll(rowPattern)) {
  const [, id, category, name, grade] = match;
  if (expected.has(id)) throw new Error('Duplicate SKU in seed: ' + id);
  expected.set(id, { id, category, name: name.replace(/\\'/g, "'"), grade });
}

const records = packageData.records;
if (!Array.isArray(records)) throw new Error('records must be an array');
if (expected.size !== 74) throw new Error('Expected 74 seed rows, found ' + expected.size);
if (records.length !== 74) throw new Error('Expected 74 drafts, found ' + records.length);

const seen = new Set();
const categories = { single: 0, double: 0, blind: 0, balcony: 0 };
for (const record of records) {
  const id = record?.product_id;
  if (typeof id !== 'string' || !expected.has(id)) throw new Error('Unknown product_id: ' + id);
  if (seen.has(id)) throw new Error('Duplicate product_id: ' + id);
  seen.add(id);

  const actual = record.catalog_snapshot;
  const source = expected.get(id);
  for (const field of ['id', 'category', 'name', 'grade']) {
    if (actual?.[field] !== source[field]) {
      throw new Error('Seed mismatch for ' + id + ': ' + field);
    }
  }
  categories[source.category]++;

  const details = record.product_content_details;
  const control = record.publication_control;
  if (details?.editorial_status !== 'draft') throw new Error('Non-draft editorial status: ' + id);
  if (details?.author_name !== null || details?.reviewer_expert_id !== null || details?.fact_checked_at !== null) {
    throw new Error('Fictitious editorial metadata for ' + id);
  }
  if (control?.status !== 'draft_not_imported' || control?.may_import_to_cms !== false || control?.may_publish !== false) {
    throw new Error('Publication guard missing for ' + id);
  }
  if (record.product_content?.image_url !== null || control?.image_status !== 'not_selected') {
    throw new Error('Unexpected image assignment for ' + id);
  }
  if (!Array.isArray(details?.faq_json) || details.faq_json.length < 2) {
    throw new Error('FAQ draft missing for ' + id);
  }
  if (!Array.isArray(details?.sources_json) || details.sources_json.length < 3) {
    throw new Error('Source references missing for ' + id);
  }
  if (record.identification?.checked_at !== packageData.generated_at) {
    throw new Error('System identification verification date missing: ' + id);
  }
  for (const item of details.sources_json) {
    if (typeof item.url !== 'string' || !item.url.startsWith('https://')) {
      throw new Error('Invalid or missing HTTPS source for ' + id);
    }
    if (item.checked_at !== packageData.generated_at) {
      throw new Error('Source verification date missing for ' + id + ': ' + item.url);
    }
  }
  if (details?.seo_title?.length > 250 || details?.seo_description?.length > 320) {
    throw new Error('SEO field exceeds database column size for ' + id);
  }
}

for (const [category, expectedCount] of Object.entries({ single: 21, double: 21, blind: 20, balcony: 12 })) {
  if (categories[category] !== expectedCount) {
    throw new Error('Category count mismatch for ' + category + ': ' + categories[category]);
  }
}
for (const id of expected.keys()) {
  if (!seen.has(id)) throw new Error('Seed SKU missing from editorial drafts: ' + id);
}

console.log('PASS product editorial drafts: 74 unique SKU');
console.log('PASS seed snapshot match: ID, category, exact name and grade');
console.log('PASS status guard: all entries draft_not_imported; no import or publication');
console.log('PASS author/reviewer/date empty; no image assigned');
console.log('PASS source links, FAQ and SEO column limits');
console.log('PASS category counts:', JSON.stringify(categories));
