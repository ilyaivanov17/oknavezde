#!/usr/bin/env node
import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const seed = fs.readFileSync(path.join(root, 'seed-prices.sql'), 'utf8');
const packageData = JSON.parse(fs.readFileSync(path.join(root, 'PRODUCT-CARD-DRAFTS.json'), 'utf8'));
const sitemapSource = fs.readFileSync(path.join(root, 'sitemap.php'), 'utf8');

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

const normalize = value => String(value ?? '')
  .toLocaleLowerCase('ru-RU')
  .replace(/<[^>]*>/g, ' ')
  .replace(/&[a-z#0-9]+;/gi, ' ')
  .replace(/[^\p{L}\p{N}]+/gu, ' ')
  .trim()
  .split(/\s+/)
  .filter(Boolean);
const shingles = value => {
  const words = normalize(value);
  const output = new Set();
  for (let i = 0; i <= words.length - 3; i++) output.add(words.slice(i, i + 3).join(' '));
  return output;
};
const similarity = (a, b) => {
  if (!a.size && !b.size) return 1;
  let intersection = 0;
  for (const token of a) if (b.has(token)) intersection++;
  return intersection / (a.size + b.size - intersection);
};
const stripSharedCautions = value => String(value ?? '')
  .replace(/коммерческая метка[^.]+\./gi, ' ')
  .replace(/в переданном наборе данных не подтверждены[^.]+\./gi, ' ')
  .replace(/эти значения не заполняются[^.]+\./gi, ' ')
  .replace(/перед оформлением попросите поставщика связать[^.]+\./gi, ' ')
  .replace(/сверьте окончательные размеры[^.]+\./gi, ' ');
const pairAudit = (items, getter) => {
  const sets = items.map(item => shingles(stripSharedCautions(getter(item))));
  const pairs = [];
  for (let i = 0; i < items.length; i++) {
    for (let j = i + 1; j < items.length; j++) {
      const shared = [...sets[i]].filter(token => sets[j].has(token));
      pairs.push({
        a: items[i].product_id,
        b: items[j].product_id,
        score: similarity(sets[i], sets[j]),
        shared: shared.slice(0, 5).join(' / '),
      });
    }
  }
  return pairs.sort((a, b) => b.score - a.score);
};
const duplicateValues = values => {
  const map = new Map();
  for (const value of values) {
    const key = normalize(value).join(' ');
    if (!key) continue;
    map.set(key, (map.get(key) ?? 0) + 1);
  }
  return [...map.entries()].filter(([, count]) => count > 1).sort((a, b) => b[1] - a[1]);
};

const seen = new Set();
const categories = { single: 0, double: 0, blind: 0, balcony: 0 };
const evidenceStatuses = {};
const byId = new Map();
for (const record of records) {
  const id = record?.product_id;
  if (typeof id !== 'string' || !expected.has(id)) throw new Error('Unknown product_id: ' + id);
  if (seen.has(id)) throw new Error('Duplicate product_id: ' + id);
  seen.add(id);
  byId.set(id, record);

  const actual = record.catalog_snapshot;
  const source = expected.get(id);
  for (const field of ['id', 'category', 'name', 'grade']) {
    if (actual?.[field] !== source[field]) throw new Error('Seed mismatch for ' + id + ': ' + field);
  }
  categories[source.category]++;
  const evidenceStatus = record.identification?.status;
  if (typeof evidenceStatus !== 'string' || !evidenceStatus) throw new Error('Missing system evidence status: ' + id);
  evidenceStatuses[evidenceStatus] = (evidenceStatuses[evidenceStatus] || 0) + 1;

  const short = record.product_content?.short_description ?? '';
  const features = record.product_content?.features ?? '';
  const details = record.product_content_details;
  const control = record.publication_control;
  const description = String(details?.full_description ?? '');
  const faq = details?.faq_json;
  const sources = details?.sources_json;
  const services = details?.related_services_json;

  if (details?.editorial_status !== 'draft') throw new Error('Non-draft editorial status: ' + id);
  if (details?.author_name !== null || details?.reviewer_expert_id !== null || details?.fact_checked_at !== null) {
    throw new Error('Fictitious editorial metadata for ' + id);
  }
  if (details?.reviewed_at !== null || details?.published_at !== null) throw new Error('Review/publication date must remain empty: ' + id);
  if (control?.status !== 'draft_not_imported' || control?.may_import_to_cms !== false || control?.may_publish !== false) {
    throw new Error('Publication guard missing for ' + id);
  }
  if (control?.readiness_status !== 'evidence_pending') throw new Error('Editorial readiness incorrectly advanced: ' + id);
  if (control?.content_format_status !== 'plain_text_for_current_template') throw new Error('Product text format not marked for current template: ' + id);
  if (record.product_content?.image_url !== null || control?.image_status !== 'not_selected') {
    throw new Error('Unexpected image assignment for ' + id);
  }
  if (typeof short !== 'string' || short.length < 50 || short.length > 500) throw new Error('Invalid short description: ' + id);
  if (typeof features !== 'string' || normalize(features).length < 25) throw new Error('Features/confirmation checklist missing: ' + id);
  if (typeof description !== 'string' || normalize(description).length < 150) throw new Error('Full description too short: ' + id);
  if (/<\/?(?:p|h[1-6]|ul|ol|li|code|strong|em)\b/i.test(description)) {
    throw new Error('full_description must be plain text for the current escaping template: ' + id);
  }
  const benefits = String(record.product_content?.advantages ?? '').trim();
  if (benefits !== '' && control?.benefits_claims_status !== 'evidence_checked') {
    throw new Error('Unsubstantiated benefits must not be added without evidence: ' + id);
  }
  if (benefits === '' && control?.benefits_claims_status !== 'not_claimed_evidence_pending') {
    throw new Error('Empty benefits need an explicit evidence status: ' + id);
  }
  if (String(details?.applications ?? '').trim() === '' || String(details?.package_contents ?? '').trim() === '') {
    if (!control?.optional_fields_empty_reason) throw new Error('Empty optional fields need an evidence explanation: ' + id);
  }
  if (!Array.isArray(faq) || faq.length < 3) throw new Error('FAQ draft missing for ' + id);
  for (const item of faq) {
    if (!String(item?.title ?? '').trim() || !String(item?.value ?? '').trim()) throw new Error('Empty FAQ question/answer: ' + id);
  }
  if (!Array.isArray(sources) || sources.length < 3) throw new Error('Source references missing for ' + id);
  if (record.identification?.checked_at !== packageData.generated_at) throw new Error('System identification verification date missing: ' + id);
  for (const item of sources) {
    if (typeof item.url !== 'string' || !item.url.startsWith('https://')) throw new Error('Invalid HTTPS source for ' + id);
    if (item.checked_at !== packageData.generated_at) throw new Error('Source verification date missing for ' + id + ': ' + item.url);
  }
  if (!details?.seo_title || details.seo_title.length > 250 || !details?.seo_description || details.seo_description.length > 320) {
    throw new Error('SEO field missing or exceeds database column size for ' + id);
  }
  if (!details?.image_alt || details.image_alt.length > 250) throw new Error('ALT draft missing or too long: ' + id);
  if (!Array.isArray(services) || services.length < 1) throw new Error('Internal service links missing: ' + id);
  for (const link of services) {
    const url = String(link?.url ?? '');
    if (!link?.label || !/^\/(?!\/)[a-z0-9-]+(?:\/[a-z0-9-]+)*(?:#[a-z0-9-]+)?$/i.test(url)) {
      throw new Error('Invalid internal URL: ' + id + ' — ' + url);
    }
    if (!sitemapSource.includes("'" + url + "'") && !sitemapSource.includes('"' + url + '"')) {
      throw new Error('Internal URL is not present in maintained sitemap routes: ' + id + ' — ' + url);
    }
  }
  if (control?.price_or_formula_modified !== false) throw new Error('Price/formula integrity guard missing: ' + id);
  if (control?.optional_fields_empty_reason?.length < 30) throw new Error('Explain why unverified fields remain empty: ' + id);
}

for (const [category, expectedCount] of Object.entries({ single: 21, double: 21, blind: 20, balcony: 12 })) {
  if (categories[category] !== expectedCount) throw new Error('Category count mismatch for ' + category + ': ' + categories[category]);
}
for (const id of expected.keys()) if (!seen.has(id)) throw new Error('Seed SKU missing from editorial drafts: ' + id);

const expectedEvidence = {
  series_name_supported_supplier_sku_pending: 56,
  official_brand_system_doc_available_supplier_sku_pending: 3,
  registry_evidence_only_primary_supplier_passport_pending: 10,
  unresolved_do_not_attribute_to_rehau: 3,
  unresolved_no_supplier_document: 2,
};
for (const [status, count] of Object.entries(expectedEvidence)) {
  if (evidenceStatuses[status] !== count) throw new Error('Evidence status count mismatch: ' + status + ' expected ' + count + ', found ' + (evidenceStatuses[status] || 0));
}
if (Object.keys(evidenceStatuses).length !== Object.keys(expectedEvidence).length) throw new Error('Unexpected product evidence status in package');

const titles = records.map(record => record.product_content_details.seo_title);
const descriptions = records.map(record => record.product_content_details.seo_description);
if (new Set(titles.map(value => normalize(value).join(' '))).size !== titles.length) throw new Error('Duplicate product SEO Title');
if (new Set(descriptions.map(value => normalize(value).join(' '))).size !== descriptions.length) throw new Error('Duplicate product SEO Description');

const audits = [
  { field: 'full_description', threshold: 0.72, pairs: pairAudit(records, record => record.product_content_details.full_description) },
  { field: 'FAQ blocks', threshold: 0.80, pairs: pairAudit(records, record => record.product_content_details.faq_json.map(item => item.title + ' ' + item.value).join(' ')) },
  { field: 'SEO descriptions', threshold: 0.78, pairs: pairAudit(records, record => record.product_content_details.seo_description) },
  { field: 'short descriptions', threshold: 0.72, pairs: pairAudit(records, record => record.product_content.short_description) },
];
let flaggedPairs = 0;
for (const audit of audits) {
  const flagged = audit.pairs.filter(pair => pair.score >= audit.threshold);
  flaggedPairs += flagged.length;
  console.log('Similarity audit:', JSON.stringify({
    field: audit.field,
    threshold: audit.threshold,
    flaggedPairs: flagged.length,
    topPairs: audit.pairs.slice(0, 8).map(pair => ({
      a: pair.a,
      b: pair.b,
      score: Number(pair.score.toFixed(3)),
      sharedTrigrams: pair.shared,
    })),
  }));
}

const shared = {
  advantages: duplicateValues(records.map(record => record.product_content.advantages)),
  applications: duplicateValues(records.map(record => record.product_content_details.applications)),
  packageContents: duplicateValues(records.map(record => record.product_content_details.package_contents)),
};
const blankCounts = {
  advantages: records.filter(record => !String(record.product_content.advantages ?? '').trim()).length,
  applications: records.filter(record => !String(record.product_content_details.applications ?? '').trim()).length,
  packageContents: records.filter(record => !String(record.product_content_details.package_contents ?? '').trim()).length,
};
console.log('Evidence-gated optional fields:', JSON.stringify({ blankCounts, nonEmptyDuplicateValues: {
  advantages: shared.advantages,
  applications: shared.applications,
  packageContents: shared.packageContents,
}}));
console.log('Status summary:', JSON.stringify({
  categories,
  evidenceStatuses,
  evidencePending: records.filter(record => record.publication_control.readiness_status === 'evidence_pending').length,
  total: records.length,
}));
console.log('PASS structural integrity: all 74 IDs/names/categories/grade labels match seed-prices.sql');
console.log('PASS publication guards: draft only, no import, no publish, no authors, no expert, no dates, no images');
console.log('PASS exact-source links, source dates, FAQ, SEO/ALT length and maintained internal routes');

if (process.argv.includes('--strict-editorial')) {
  if (flaggedPairs > 0) throw new Error('Strict editorial similarity gate failed: ' + flaggedPairs + ' high-similarity pairs need human differentiation or supplier evidence.');
  if (records.some(record => record.publication_control.readiness_status !== 'editorially_ready')) {
    throw new Error('Strict editorial gate failed: supplier evidence and human review remain pending.');
  }
}
if (flaggedPairs > 0) {
  console.warn('WARNING: product similarity audit found ' + flaggedPairs + ' high-similarity pairs. This is not a professional plagiarism check; review the reported phrases and confirm real variant differences with the supplier.');
}
console.log('PASS product draft validation completed (structural checks; editorial readiness reported separately).');
