// Captures the QR codes on a certificate and a receipt at print-like resolution.
import { chromium } from '@playwright/test';
const [out] = process.argv.slice(2);
const b = await chromium.launch();
const ctx = await b.newContext({ deviceScaleFactor: 3, viewport: { width: 1440, height: 1000 } });
const p = await ctx.newPage();
await p.goto('http://localhost/gravensoft/learn/login.php');
await p.fill('#email', 'sarah.nambi@gravensoft.tech'); await p.fill('#password', 'Sarah@Academy26');
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
await p.goto('http://localhost/gravensoft/learn/receipt.php?id=8');
await p.locator('.drec .dcert__qr').screenshot({ path: out + '/qr_receipt.png' });
await p.goto('http://localhost/gravensoft/learn/certificate.php?code=GSA-PPMK-HGEC-SA');
await p.locator('.dcert .dcert__qr').screenshot({ path: out + '/qr_cert.png' });
await b.close();
