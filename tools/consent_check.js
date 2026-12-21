// consent_check.js - Playwright: raekker Google-tag/annonce-kald FOER samtykke (CODEX-ROADMAP-4-SITES, X-A).
// Brug: node consent_check.js domain [path ...]   Exit 1 hvis tracking/annoncer fyrer foer samtykke.
const { chromium } = require('playwright');
const HOSTS = /googletagmanager\.com|google-analytics\.com|googlesyndication\.com|doubleclick\.net|googleadservices\.com|facebook\.net|impact\.com/;
(async () => {
  const [domain, ...paths] = process.argv.slice(2);
  if (!domain) { console.error('brug: node consent_check.js domain [path...]'); process.exit(2); }
  const targets = paths.length ? paths : ['/'];
  const browser = await chromium.launch();
  let bad = 0;
  for (const p of targets) {
    const ctx = await browser.newContext({ locale: 'da-DK' });
    const page = await ctx.newPage(); const hits = new Set();
    page.on('request', r => { const u = new URL(r.url()); if (HOSTS.test(u.host)) hits.add(u.host); });
    try { await page.goto(`https://${domain}${p}`, { waitUntil: 'networkidle', timeout: 45000 }); } catch (e) { console.log('  advarsel:', e.message.split('\n')[0]); }
    await page.waitForTimeout(2500);
    const banner = await page.evaluate(() => !!document.querySelector('.cmplz-cookiebanner, #cmplz-cookiebanner-container, [class*="cookie"], [id*="cookie"], [id*="consent"]'));
    const pre = [...hits];
    const html = await page.content();
    const cmode = /gtag\(\s*['"]consent['"]\s*,\s*['"]default['"][^)]*denied/s.test(html);
    console.log(`${domain}${p}: banner=${banner} foer-samtykke=${pre.length ? pre.join(',') : 'ingen'} consent-mode-default-denied=${cmode}`);
    if (pre.length && !cmode) bad++;
    await ctx.close();
  }
  await browser.close();
  console.log(bad ? 'FEJLER: tracking foer samtykke' : 'BESTAAR');
  process.exit(bad ? 1 : 0);
})();
