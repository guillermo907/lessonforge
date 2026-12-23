import { spawn, spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { startFixtureProvider } from './dev-provider.mjs';

const root = fileURLToPath(new URL('../', import.meta.url));
const state = join(root, '.dev');
const data = join(state, 'mysql');
const socket = join('/tmp', 'chalkraft-' + createHash('sha256').update(root).digest('hex').slice(0, 12) + '.sock');
const env = { ...process.env, CHALKRAFT_DEV_SOCKET: socket, CHALKRAFT_DEV_CONFIG: join(root, 'scripts/dev-runtime.php') };
const mysqlArgs = ['--no-defaults', '--socket=' + socket, '-uroot'];
const options = { cwd: root, env, stdio: 'inherit' };
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
let database, server, fixtureProvider;

function run(command, args, extra = {}) {
  const result = spawnSync(command, args, { ...options, ...extra });
  if (result.error) throw result.error;
  if (result.status !== 0) throw new Error(command + ' failed (exit ' + result.status + ')');
}
function ready() {
  return spawnSync('mysqladmin', [...mysqlArgs, 'ping'], { stdio: 'ignore' }).status === 0;
}
function stop() {
  fixtureProvider?.server.close();
  if (server && server.exitCode === null) server.kill();
  if (database && database.exitCode === null) database.kill('SIGTERM');
}
process.on('SIGINT', stop);
process.on('SIGTERM', stop);
try {
  mkdirSync(data, { recursive: true, mode: 0o700 });
  if (ready()) throw new Error('A local Chalkraft database is already running. Stop the other dev session first.');
  if (!existsSync(join(data, 'mysql'))) {
    console.log('Initializing local MySQL database...');
    run('mysqld', ['--no-defaults', '--initialize-insecure', '--datadir=' + data, '--log-error=' + join(state, 'mysql.log')]);
  }
  database = spawn('mysqld', ['--no-defaults', '--datadir=' + data, '--socket=' + socket,
    '--skip-networking', '--mysqlx=OFF', '--log-error=' + join(state, 'mysql.log'), '--pid-file=' + join(state, 'mysql.pid')], options);
  database.on('error', error => console.error(error.message));
  for (let attempt = 0; attempt < 120 && !ready(); attempt++) {
    if (database.exitCode !== null) throw new Error('MySQL did not start. See .dev/mysql.log.');
    await wait(250);
  }
  if (!ready()) throw new Error('MySQL startup timed out. See .dev/mysql.log.');
  run('mysql', [...mysqlArgs, '-e', 'CREATE DATABASE IF NOT EXISTS chalkraft_dev CHARACTER SET utf8mb4']);
  run('mysql', [...mysqlArgs, 'chalkraft_dev'], { input: readFileSync(join(root, 'schema.sql')), stdio: ['pipe', 'inherit', 'inherit'] });
  run('mysql', [...mysqlArgs, 'chalkraft_dev'], { input: readFileSync(join(root, 'showcase.sql')), stdio: ['pipe', 'inherit', 'inherit'] });
  const live=process.env.CHALKRAFT_DEV_AI==='live';
  delete env.CHALKRAFT_DEV_FIXTURE_URL;
  if (live && !process.env.CHALKRAFT_DEV_OPENAI_KEY) throw new Error('Live mode requires CHALKRAFT_DEV_OPENAI_KEY.');
  if (!live) {
    fixtureProvider=await startFixtureProvider();
    env.CHALKRAFT_DEV_FIXTURE_URL=fixtureProvider.baseURL;
    console.log('AI: saved local responses (zero provider tokens).');
  } else {
    console.log('AI: live provider (billable).');
  }
  run('php', ['scripts/dev-seed.php']);
  console.log('\nChalkraft: http://127.0.0.1:8787');
  console.log('Local admin: admin@chalkraft.test / ChalkraftLocal2026!');
  console.log('Press Ctrl+C to stop. Local data persists in .dev/.\n');
  server = spawn('php', ['-S', '127.0.0.1:8787', '-t', root, join(root, 'scripts/dev-router.php')], options);
  await new Promise((resolve, reject) => {
    server.once('error', reject);
    server.once('exit', code => code && code !== 0 ? reject(new Error('PHP server exited: ' + code)) : resolve());
  });
} catch (error) {
  console.error(error.message);
  process.exitCode = 1;
} finally {
  stop();
}
