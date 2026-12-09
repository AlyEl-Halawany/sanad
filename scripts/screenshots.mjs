import puppeteer from 'puppeteer-core';
import { mkdir } from 'node:fs/promises';

const base = process.env.SANAD_URL ?? 'http://127.0.0.1:8102';
const out = process.env.SANAD_SHOTS ?? 'docs/screenshots';
const conversationId = process.argv[2];

await mkdir(out, { recursive: true });

const browser = await puppeteer.launch({
  executablePath: process.env.CHROME_PATH ?? '/usr/bin/google-chrome',
  headless: 'new',
  args: ['--no-sandbox', '--disable-dev-shm-usage', '--font-render-hinting=none', '--lang=ar'],
});

const page = await browser.newPage();
await page.setViewport({ width: 1560, height: 980, deviceScaleFactor: 2 });

const shot = async (name) => {
  await new Promise((resolve) => setTimeout(resolve, 700));
  await page.screenshot({ path: `${out}/${name}.png` });
  console.log('captured', name);
};

await page.goto(`${base}/login`, { waitUntil: 'networkidle2' });
await shot('01-login');

await page.type('#email', 'sara@sanad.test');
await page.type('#password', 'sanad1234');
await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('button[type=submit]')]);

await page.goto(`${base}/inbox/${conversationId}`, { waitUntil: 'networkidle2' });
await shot('02-inbox');

await page.goto(`${base}/knowledge`, { waitUntil: 'networkidle2' });
await shot('03-knowledge');

await page.goto(`${base}/knowledge/returns-exchanges`, { waitUntil: 'networkidle2' });
await shot('04-article');

await page.goto(`${base}/reports`, { waitUntil: 'networkidle2' });
await shot('05-reports');

await page.goto(`${base}/settings/sla`, { waitUntil: 'networkidle2' });
await shot('06-sla');

// Switch to English to show the same desk in LTR.
await page.goto(`${base}/inbox`, { waitUntil: 'networkidle2' });
await page.evaluate(() => {
  const form = [...document.querySelectorAll('form')].find((f) => f.action.includes('/locale'));
  form?.submit();
});
await page.waitForNavigation({ waitUntil: 'networkidle2' }).catch(() => {});
await page.goto(`${base}/inbox/${conversationId}`, { waitUntil: 'networkidle2' });
await shot('07-inbox-english');

await page.goto(`${base}/support`, { waitUntil: 'networkidle2' });
await shot('08-support-form');

// Leave the demo account back in Arabic.
await page.goto(`${base}/inbox`, { waitUntil: 'networkidle2' });
await page.evaluate(() => {
  const form = [...document.querySelectorAll('form')].find((f) => f.action.includes('/locale'));
  form?.submit();
});
await page.waitForNavigation({ waitUntil: 'networkidle2' }).catch(() => {});

await browser.close();
console.log('done');
