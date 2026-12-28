import { execFileSync } from 'node:child_process';
import { mkdtempSync, readdirSync, renameSync, rmSync, statSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const aiSettings = ['workspaces.sql','app/workspace.php','folders.sql', 'app/generation-stream.php', 'app/ai-settings.php', 'config/ai-defaults.php'];
const showcase = readdirSync(join(root, 'assets')).filter(name => /^showcase-[a-z]+(?:-en|-es)?\.(svg|webp)$/.test(name)).map(name => 'assets/' + name);
const lessonArt = ['app/lesson-art.php', ...directoryFiles('assets/lesson-art')];
const musicSamples = directoryFiles('assets/music-samples');
const resourceThemeArt = directoryFiles('assets/resource-themes');
const editor = ['assets/interface.css','assets/homepage.css','assets/homepage.js','assets/light-themes.css','assets/teacher.css','assets/site-appearance.css','assets/site-appearance.js','app/site-appearance.php','assets/icons.svg','assets/workspace.js','assets/layers.js','assets/workspace.css','assets/slide-studio.js','assets/editor-state.js','assets/cloud.js','assets/connected.js','transcripts.sql',...lessonArt, ...musicSamples, ...resourceThemeArt, ...showcase, 'showcase.sql', 'assets/classroom.svg', 'assets/growth.css', 'assets/create-ui.css', 'assets/resource-themes.css', 'app/growth-views.php', ...['lesson','worksheet','quiz','series','booklet','organiser','poster','rubric','flashcards','reading','song','email','comment'].map(name=>'assets/'+name+'.svg'), 'app/themes.php', 'app/theme-studio.php', 'app/growth-routes.php', 'assets/theme-init.js', 'assets/growth.js', 'assets/themes.css', 'assets/themes-modern.css', 'assets/theme-studio.js', 'theme-studio.sql', 'app/phase5.php', 'app/class-tools.php', 'assets/music.js', 'assets/class-tools.js', 'assets/phase5.css', 'app/phase2.php', 'app/sample-responses.php', 'app/source.php', 'assets/pdf-source.mjs', 'assets/pdf-source-worker.mjs', 'assets/pdf-source-license.txt', 'app/design.php', 'app/review.php', 'app/views.php', 'assets/app.js', 'assets/style.css'];
function directoryFiles(directory) {
  return readdirSync(join(root, directory), { withFileTypes: true })
    .flatMap(entry => {
      const name = directory + '/' + entry.name;
      return entry.isDirectory() ? directoryFiles(name) : entry.isFile() ? [name] : [];
    });
}
const planning = [...directoryFiles('app/recursos'),...directoryFiles('assets/aula'),'assets/aula.css','assets/aula-activities.css','assets/aula-paper.css','assets/aula.js','app/prompt-view.php','app/planning.php','app/plan-word.php','app/sequences.php'];
const exports = ['app/cloud.php','app/export.php', 'app/office.php', 'app/pdf.php', ...directoryFiles('app/dompdf')];
const firstPartyPHP = name => name.endsWith('.php') && !name.startsWith('app/dompdf/');
const files = {
  full: [...planning, 'app/stripe.php', 'assets/planea-owl.webp','assets/planea-word.webp', ...lessonArt, ...musicSamples, ...resourceThemeArt,
    ...aiSettings, 'app/ai-admin.php', 'ai-settings.sql', 'phase4.sql', 'phase3.sql', 'public-fixes.sql', 'theme-studio.sql', 'google-profile.sql', 'app/live.php', 'app/live-model.php',
    '.htaccess', 'index.php','pulso-entry.php','app/seo.php', 'health.php', 'schema.sql', 'transcripts.sql', 'showcase.sql', 'roles.sql', 'README.md',
    'app/.htaccess', 'app/site-appearance.php', 'app/growth.php', 'app/growth-routes.php', 'app/growth-views.php', 'app/themes.php', 'app/theme-studio.php', 'app/phase2.php', 'app/sample-responses.php', 'app/phase5.php', 'app/class-tools.php', 'app/source.php', 'app/examples.php', 'app/example-data.php', 'app/ai.php', 'app/api.php', 'app/bootstrap.php',
    ...exports, 'app/google.php', 'app/design.php', 'app/review.php', 'app/views.php',
    'config/.htaccess', 'config/runtime.example.php',
    ...readdirSync(join(root, 'assets')).filter(name =>
      /^[a-zA-Z0-9_-]+\.(css|js|mjs|svg|woff2|txt)$|^showcase-[a-z]+(?:-en|-es)?\.webp$/.test(name)
    ).map(name => 'assets/' + name)
  ],
  ai: [...planning, 'index.php','pulso-entry.php','app/seo.php','app/live.php',...aiSettings, ...editor, 'app/ai.php', 'app/api.php', 'app/bootstrap.php', 'app/growth.php', ...exports],
  auth: [...planning,
    ...aiSettings, 'app/ai-admin.php',
    'app/live.php', 'index.php','pulso-entry.php','app/seo.php', 'health.php', 'app/bootstrap.php', 'app/google.php',
    ...editor, ...exports, 'app/ai.php', 'app/api.php', 'app/growth.php', 'roles.sql', 'google-profile.sql'
  ]
};
files.hostinger = files.full.filter(file => !file.endsWith('.sql') && file !== 'README.md');
const archiveNames = {
  hostinger: 'Chalkraft-Hostinger.zip',
  full: 'Chalkraft.zip',
  ai: 'chalkraft-generation-update.zip',
  auth: 'chalkraft-auth-update.zip'
};
const mode = process.argv[2];

function run(command, args) {
  execFileSync(command, args, { cwd: root, stdio: 'inherit' });
}

if (mode === 'check' || Object.hasOwn(archiveNames, mode)) {
  for (const file of (files[mode] || files.full).filter(name => name.endsWith('.js'))) {
    run(process.execPath, ['--check', file]);
  }
}
if (mode === 'check') {
  for (const file of files.full.filter(firstPartyPHP)) {
    run('php', ['-l', file]);
  }
} else if (Object.hasOwn(archiveNames, mode)) {
  const selected = [...new Set(files[mode])];
  for (const file of selected) {
    if (!statSync(join(root, file)).isFile()) {
      throw new Error('Expected a file: ' + file);
    }
    if (firstPartyPHP(file)) run('php', ['-l', file]);
  }
  // Build a fresh archive so files from previous releases cannot survive.
  const temp = mkdtempSync(join(root, '.package-'));
  try {
    const archive = join(temp, archiveNames[mode]);
    run('zip', ['-9', archive, ...selected]);
    run('unzip', ['-t', archive]);
    const entries = execFileSync('unzip', ['-Z1', archive], { encoding: 'utf8' })
      .trim().split('\n').sort();
    if (JSON.stringify(entries) !== JSON.stringify([...selected].sort())) {
      throw new Error('ZIP contents differ from the deployment file list');
    }
    renameSync(archive, join(root, archiveNames[mode]));
    console.log('Ready to deploy: ' + archiveNames[mode]);
  } finally {
    rmSync(temp, { recursive: true, force: true });
  }
} else {
  throw new Error('Use full, hostinger, ai, auth, or check.');
}
