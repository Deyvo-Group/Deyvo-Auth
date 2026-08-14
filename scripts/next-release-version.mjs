import { execFileSync } from 'node:child_process';
import { appendFileSync } from 'node:fs';

const tagPattern = /^v(\d+)\.(\d+)\.(\d+)$/;
const tags = execFileSync('git', ['tag', '--list', 'v*', '--sort=-v:refname'], {
  encoding: 'utf8',
})
  .trim()
  .split('\n')
  .filter((tag) => tagPattern.test(tag));
const lastTag = tags[0] ?? null;
const range = lastTag ? `${lastTag}..HEAD` : 'HEAD';
const commits = hasHead()
  ? execFileSync('git', ['log', range, '--format=%B%x00'], {
      encoding: 'utf8',
    })
      .split('\u0000')
      .filter(Boolean)
  : [];

if (lastTag && commits.length === 0) {
  process.exit(0);
}

const bump = releaseBump(commits);

if (!bump) {
  process.exit(0);
}

const version = nextVersion(lastTag ?? 'v0.0.0', bump);
const output = `version=${version}\n`;

if (process.env.GITHUB_OUTPUT) {
  appendFileSync(process.env.GITHUB_OUTPUT, output);
} else {
  process.stdout.write(output);
}

function nextVersion(tag, bump) {
  const [, major, minor, patch] = tag.match(tagPattern).map(Number);

  if (bump === 'major') {
    return `v${major + 1}.0.0`;
  }

  if (bump === 'minor') {
    return `v${major}.${minor + 1}.0`;
  }

  return `v${major}.${minor}.${patch + 1}`;
}

function releaseBump(messages) {
  const bumps = messages.map(commitBump).filter(Boolean);

  if (bumps.includes('major')) {
    return 'major';
  }

  if (bumps.includes('minor')) {
    return 'minor';
  }

  if (bumps.includes('patch')) {
    return 'patch';
  }

  return null;
}

function commitBump(message) {
  if (/BREAKING CHANGE:/.test(message) || /^[a-z]+(?:\([^\n)]*\))?!:/m.test(message)) {
    return 'major';
  }

  if (/^feat(?:\([^\n)]*\))?:/m.test(message)) {
    return 'minor';
  }

  if (/^fix(?:\([^\n)]*\))?:/m.test(message)) {
    return 'patch';
  }

  return null;
}

function hasHead() {
  try {
    execFileSync('git', ['rev-parse', '--verify', 'HEAD'], {
      encoding: 'utf8',
      stdio: 'ignore',
    });

    return true;
  } catch {
    return false;
  }
}
