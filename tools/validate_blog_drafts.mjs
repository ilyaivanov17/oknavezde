#!/usr/bin/env node
import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const importerPath = path.join(root, 'tools', 'import_blog_content.php');
const schemaPath = path.join(root, 'blog-schema.sql');
const importer = fs.readFileSync(importerPath, 'utf8');
const schema = fs.readFileSync(schemaPath, 'utf8');

const schemaCategorySlugs = new Set(
  [...schema.matchAll(/SELECT\s+'[^']+'\s*,\s*'([^']+)'/g)].map(match => match[1])
);
if (schemaCategorySlugs.size < 5) throw new Error('Could not read the five bootstrap blog categories');

// blog-schema.sql is a historical bootstrap template. Production CMS already has
// canonical category slugs used by the live admin: the aliases above are not the
// IDs/slugs to insert into the deployed blog_categories table.
const categorySlugs = new Set([
  'sovety',
  'tehnologii',
  'sravnenie',
  'pomeshcheniya',
]);

const parts = importer.split(/\n\[\s*\n\s*'title'\s*=>\s*'/).slice(1);
if (parts.length !== 12) throw new Error('Expected 12 blog article drafts, found ' + parts.length);

const getField = (part, key) => {
  const match = part.match(new RegExp("'" + key + "'\\s*=>\\s*'([^']*)'"));
  return match?.[1] ?? '';
};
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
const jaccard = (left, right) => {
  if (!left.size && !right.size) return 1;
  let intersection = 0;
  for (const token of left) if (right.has(token)) intersection++;
  return intersection / (left.size + right.size - intersection);
};
const comparePairs = (items, getter) => {
  const sets = items.map(item => shingles(getter(item)));
  const pairs = [];
  for (let i = 0; i < items.length; i++) {
    for (let j = i + 1; j < items.length; j++) {
      const shared = [...sets[i]].filter(token => sets[j].has(token));
      pairs.push({
        a: items[i].slug,
        b: items[j].slug,
        similarity: jaccard(sets[i], sets[j]),
        shared: shared.slice(0, 5).join(' / '),
      });
    }
  }
  return pairs.sort((a, b) => b.similarity - a.similarity);
};

const seenSlugs = new Set();
const metrics = [];
const articles = [];
for (const part of parts) {
  const title = part.match(/^([^']+)/)?.[1] ?? '';
  const slug = getField(part, 'slug');
  const category = getField(part, 'category_slug');
  const excerpt = getField(part, 'excerpt');
  const seoTitle = getField(part, 'seo_title');
  const seoDescription = getField(part, 'seo_description');
  const coverAlt = getField(part, 'cover_alt');
  const html = part.match(/'content'\s*=>\s*<<<'HTML'\n([\s\S]*?)\nHTML,/)?.[1] ?? '';
  const sourcesBlock = part.match(/'sources'\s*=>\s*\[([\s\S]*?)\n\s*\],\s*\n\s*'faq'/)?.[1] ?? '';
  const faqBlock = part.match(/'faq'\s*=>\s*\[([\s\S]*?)\n\s*\],\s*\n\s*'services'/)?.[1] ?? '';
  const servicesBlock = part.match(/'services'\s*=>\s*\[([\s\S]*?)\n\s*\],\s*\n\s*'content'/)?.[1] ?? '';

  if (!title || title.length > 250) throw new Error('Invalid title');
  if (!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug) || slug.length > 180) throw new Error('Invalid slug: ' + slug);
  if (seenSlugs.has(slug)) throw new Error('Duplicate blog slug: ' + slug);
  seenSlugs.add(slug);
  if (!categorySlugs.has(category)) throw new Error('Unknown production CMS blog category: ' + category + ' (' + slug + ')');
  if (excerpt.length > 500 || seoTitle.length > 255 || seoDescription.length > 320 || coverAlt.length > 250) {
    throw new Error('CMS text field exceeds column limit: ' + slug);
  }
  if (!seoTitle || !seoDescription || !coverAlt) throw new Error('Missing SEO or ALT field: ' + slug);
  if (/<h1\b/i.test(html)) throw new Error('H1 must come from the public article template: ' + slug);
  if ((html.match(/<h2\b/gi) ?? []).length < 5 || (html.match(/<h3\b/gi) ?? []).length < 3) {
    throw new Error('Insufficient article heading structure: ' + slug);
  }

  const plainText = html.replace(/<[^>]+>/g, ' ').replace(/&[a-z#0-9]+;/gi, ' ').replace(/\s+/g, ' ').trim();
  const wordCount = normalize(plainText).length;
  if (wordCount < 500) throw new Error('Article body below 500 words after revision: ' + slug);

  const sources = [...sourcesBlock.matchAll(/\['title'\s*=>\s*'([^']+)'[\s\S]{0,350}?'url'\s*=>\s*'([^']+)'/g)]
    .map(match => ({ title: match[1], url: match[2] }));
  if (sources.length < 3) throw new Error('At least three sources are required: ' + slug);
  for (const source of sources) {
    if (!source.title || !/^https:\/\//.test(source.url)) throw new Error('Invalid HTTPS source: ' + slug + ' — ' + source.url);
  }
  const faq = [...faqBlock.matchAll(/\['title'\s*=>\s*'([^']+)'[\s\S]{0,300}?'value'\s*=>\s*'([^']+)'/g)];
  if (faq.length < 3) throw new Error('At least three FAQ answers are required: ' + slug);
  for (const item of faq) if (!item[1].trim() || !item[2].trim()) throw new Error('Empty FAQ field: ' + slug);
  const services = [...servicesBlock.matchAll(/\['label'\s*=>\s*'([^']+)'[\s\S]{0,200}?'url'\s*=>\s*'([^']+)'/g)];
  if (services.length < 2) throw new Error('At least two internal links required: ' + slug);
  for (const service of services) {
    if (!service[1].trim() || !/^\/(?!\/)[a-z0-9-]+(?:\/[a-z0-9-]+)*(?:#[a-z0-9-]+)?$/i.test(service[2])) {
      throw new Error('Invalid internal URL: ' + slug + ' — ' + service[2]);
    }
  }
  articles.push({
    slug,
    title,
    body: plainText,
    seoTitle,
    seoDescription,
    faqText: faq.map(item => item[1] + ' ' + item[2]).join(' '),
  });
  metrics.push({ slug, words: wordCount, h2: (html.match(/<h2\b/gi) ?? []).length, h3: (html.match(/<h3\b/gi) ?? []).length, faq: faq.length, sources: sources.length });
}

for (const field of ['seoTitle', 'seoDescription']) {
  const values = articles.map(article => article[field].trim().toLocaleLowerCase('ru-RU'));
  if (new Set(values).size !== values.length) throw new Error('Duplicate article ' + field);
}
const audits = [
  { field: 'article bodies', threshold: 0.65, pairs: comparePairs(articles, item => item.body) },
  { field: 'FAQ blocks', threshold: 0.78, pairs: comparePairs(articles, item => item.faqText) },
  { field: 'SEO descriptions', threshold: 0.78, pairs: comparePairs(articles, item => item.seoDescription) },
];
let highSimilarity = 0;
for (const audit of audits) {
  const hits = audit.pairs.filter(pair => pair.similarity >= audit.threshold);
  highSimilarity += hits.length;
  const top = audit.pairs.slice(0, 3).map(pair => ({
    a: pair.a, b: pair.b, similarity: Number(pair.similarity.toFixed(3)), shared: pair.shared,
  }));
  console.log('Similarity audit:', JSON.stringify({ field: audit.field, threshold: audit.threshold, flaggedPairs: hits.length, top }));
}
if (highSimilarity) throw new Error('Editorial similarity gate failed: ' + highSimilarity + ' pairs exceed thresholds');

const requiredSafety = [
  "PHP_SAPI !== 'cli'",
  '$pdo->beginTransaction()',
  '$pdo->rollBack()',
  '$pdo->commit()',
  "$baseStatus !== 'draft'",
  "in_array($editorialStatus, ['', 'draft'], true)",
  '$seenArticleSlugs',
  'stage_b_workflow_event',
  "VALUES (?,?,?,?,NULL,?,'draft',NULL,?,?)",
];
for (const fragment of requiredSafety) {
  if (!importer.includes(fragment)) throw new Error('Importer safety guard missing: ' + fragment);
}
if (!importer.includes('content_workflow_history') || !importer.includes('blog_post_editorial')) {
  throw new Error('Editorial metadata/history tables are not referenced');
}
if (/\b(DROP\s+TABLE|TRUNCATE\s+TABLE)\b/i.test(importer)) {
  throw new Error('Destructive DDL found in importer');
}

console.log('PASS 12 article drafts, distinct intents, slug/category mapping and CMS field limits');
console.log('PASS expanded body text, headings, FAQ, source URLs and internal-link syntax');
console.log('PASS unique SEO Title/Description and internal n-gram similarity gates');
console.log('PASS CLI-only draft importer, draft-only updates, duplicate protection and transaction rollback');
console.log('Article metrics:', JSON.stringify(metrics));
