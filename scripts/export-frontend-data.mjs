// One-time export of frontend/data/*.ts to database/seeders/data/frontend.json.
// Node 24 strips TypeScript types natively; the data files only use `import type`.
import { copyFileSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const dataDir = join(here, '..', '..', 'frontend', 'data');
const outFile = join(here, '..', 'database', 'seeders', 'data', 'frontend.json');
const work = mkdtempSync(join(tmpdir(), 'portfolio-export-'));

// Copy to .mts so Node always treats them as ES modules.
const load = (name) => {
  const target = join(work, `${name}.mts`);
  copyFileSync(join(dataDir, `${name}.ts`), target);
  return import(pathToFileURL(target).href);
};

try {
  const [site, projects, skills, experience, travel, notes] = await Promise.all(
    ['site', 'projects', 'skills', 'experience', 'travel', 'notes'].map(load),
  );

  const out = {
    site: site.site,
    navLinks: site.navLinks,
    marqueeItems: site.marqueeItems,
    collabAreas: site.collabAreas,
    projects: projects.projects,
    creativeItems: projects.creativeItems,
    skillGroups: skills.skillGroups,
    services: skills.services,
    education: experience.education,
    timeline: experience.timeline,
    travelStories: travel.travelStories,
    travelFilters: travel.travelFilters,
    travelPhotos: travel.travelPhotos,
    notes: notes.notes,
  };

  mkdirSync(dirname(outFile), { recursive: true });
  writeFileSync(outFile, `${JSON.stringify(out, null, 2)}\n`);
  console.log(`wrote ${outFile}: ${out.projects.length} projects, ${out.travelStories.length} travel stories, ${out.notes.length} notes`);
} finally {
  rmSync(work, { recursive: true, force: true });
}
