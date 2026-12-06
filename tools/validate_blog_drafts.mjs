#!/usr/bin/env node
import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const importerPath = path.join(root, 'tools', 'import_blog_content.php');
const schemaPath = path.join(root, 'blog-schema.sql');
const importer = fs.readFileSync(importerPath, 'utf8');
const schema = fs.readFileSync(schemaPath, 'utf8');

const categorySlugs = new Set(
  [...schema.matchAll(/SELECT\s+'[^']+'\s*,\s*'([^']+)'/g)].map(match => match[1])
);
if (categorySlugs.size < 5) throw new Error('Could not read the five existing blog categories');

const parts = importer.split(/\n\[\s*\n\s*'title'\s*=>\s*'/).slice(1);
if (parts.length !== 12) throw new Error('Expected 12 blog article drafts, found ' + parts.length);

const seenSlugs = new Set();
const normalizedBodies = new Set();
const metrics = [];

const getField = (part, key) => {
  const match = part.match(new RegExp("'" + key + "'\\s*=>\\s*'([^']*)'"));
  return match?.[1] ?? '';
};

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

  if (!categorySlugs.has(category)) throw new Error('Unknown blog category: ' + category + ' (' + slug + ')');
  if (excerpt.length > 500 || seoTitle.length > 255 || seoDescription.length > 320 || coverAlt.length > 250) {
    throw new Error('CMS text field exceeds column limit: ' + slug);
  }
  if (!seoTitle || !seoDescription || !coverAlt) throw new Error('Missing SEO or ALT field: ' + slug);

  if (!html.includes('<h2>') || (html.match(/<h2\b/gi) ?? []).length < 5) {
    throw new Error('Insufficient H2 structure: ' + slug);
  }
  if ((html.match(/<h3\b/gi) ?? []).length < 3) throw new Error('Insufficient H3 structure: ' + slug);
  if (/<h1\b/i.test(html)) throw new Error('H1 must come from the public article template, not duplicate in body: ' + slug);

  const plainText = html.replace(/<[^>]+>/g, ' ').replace(/&[a-z#0-9]+;/gi, ' ').replace(/\s+/g, ' ').trim();
  const wordCount = [...plainText.matchAll(/[\p{L}\p{N}]+/gu)].length;
  if (wordCount < 300) throw new Error('Article body too short for editorial review: ' + slug);

  const normalizedBody = plainText.toLocaleLowerCase('ru-RU').replace(/\s+/g, ' ');
  if (normalizedBodies.has(normalizedBody)) throw new Error('Duplicate article body: ' + slug);
  normalizedBodies.add(normalizedBody);

  const sources = [...sourcesBlock.matchAll(/\['title'\s*=>\s*'([^']+)'[\s\S]{0,350}?'url'\s*=>\s*'([^']+)'/g)]
    .map(match => ({ title: match[1], url: match[2] }));
  if (sources.length < 3) throw new Error('At least three sources are required: ' + slug);
  for (const source of sources) {
    if (!source.title || !source.url.startsWith('https://')) {
      throw new Error('Invalid HTTPS source: ' + slug + ' — ' + source.url);
    }
  }

  const faq = [...faqBlock.matchAll(/\['title'\s*=>\s*'([^']+)'[\s\S]{0,300}?'value'\s*=>\s*'([^']+)'/g)];
  if (faq.length < 3) throw new Error('At least three FAQ answers are required: ' + slug);
  for (const item of faq) if (!item[1].trim() || !item[2].trim()) throw new Error('Empty FAQ field: ' + slug);

  const services = [...servicesBlock.matchAll(/\['label'\s*=>\s*'([^']+)'[\s\S]{0,200}?'url'\s*=>\s*'([^']+)'/g)]
    .map(match => ({ label: match[1], url: match[2] }));
  if (services.length < 2) throw new Error('At least two internal links required: ' + slug);
  for (const service of services) {
    if (!service.label || !/^\/(?!\/)[a-z0-9-]+(?:\/[a-z0-9-]+)*(?:#[a-z0-9-]+)?$/i.test(service.url)) {
      throw new Error('Invalid internal URL: ' + slug + ' — ' + service.url);
    }
  }

  metrics.push({ slug, words: wordCount, h2: (html.match(/<h2\b/gi) ?? []).length, h3: (html.match(/<h3\b/gi) ?? []).length, faq: faq.length, sources: sources.length });
}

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

console.log('PASS 12 blog articles with unique slugs and existing category slugs');
console.log('PASS body structure, H2/H3, FAQ, source URLs, internal links and CMS field limits');
console.log('PASS safe CLI-only draft importer, duplicate protection, transaction rollback and workflow history');
console.log('Article metrics:', JSON.stringify(metrics));
