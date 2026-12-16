import { execFileSync } from 'child_process';
import fs from 'fs';
import path from 'path';
import { Locator, Page } from '@playwright/test';

/**
 * Resolves the PHP 8.1 binary portably across team members' machines:
 * 1) CRATER_PHP_BIN environment variable
 * 2) Sibling ../crater-tools/php81/php.exe (Windows portable PHP 8.1)
 * 3) System `php` in PATH
 */
export function resolvePhpBin(): string {
  if (process.env.CRATER_PHP_BIN && fs.existsSync(process.env.CRATER_PHP_BIN)) {
    return process.env.CRATER_PHP_BIN;
  }
  const portableWin = path.resolve(__dirname, '../../../../crater-tools/php81/php.exe');
  if (fs.existsSync(portableWin)) {
    return portableWin;
  }
  return 'php';
}

export const PHP_BIN = resolvePhpBin();

export function seedScenario(scenario: string, person: 'person1' | 'person2' | 'person3' = 'person3'): any {
  const seedScript = path.resolve(__dirname, `seed-${person}.php`);
  const output = execFileSync(PHP_BIN, [seedScript, scenario], {
    encoding: 'utf8',
    timeout: 30000,
  });
  return JSON.parse(output);
}

export function queryDb(
  entity: string,
  id?: string | number,
  person: 'person1' | 'person2' | 'person3' = 'person3'
): any {
  const queryScript = path.resolve(__dirname, `query-${person}.php`);
  const args = [queryScript, entity];
  if (id !== undefined) {
    args.push(String(id));
  }
  const output = execFileSync(PHP_BIN, args, {
    encoding: 'utf8',
    timeout: 15000,
  });
  return JSON.parse(output);
}

export async function loginAsAdmin(page: Page, email = 'admin@craterapp.com', password = 'crater@123') {
  await page.goto('/login');
  await page.waitForSelector('input[name="email"]', { state: 'visible' });
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', password);
  await Promise.all([
    page.waitForURL('**/admin/dashboard', { timeout: 25000 }),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForLoadState('networkidle');
}

/**
 * Returns the BaseInputGroup wrapper div for a given visible label text.
 */
export function inputGroupByLabel(page: Page, labelText: string): Locator {
  return page.locator('label', { hasText: labelText }).first().locator('..');
}

/**
 * Selects an option from Crater's custom Tailwind BaseMultiselect component.
 */
export async function selectFromBaseMultiselect(container: Locator, optionText?: string) {
  const selectBox = container.locator('div[tabindex]').first();
  await selectBox.waitFor({ state: 'visible' });
  await selectBox.click();
  const optionsList = selectBox.locator('ul li');
  await optionsList.first().waitFor({ state: 'visible', timeout: 10000 });
  if (optionText) {
    await optionsList.filter({ hasText: optionText }).first().click();
  } else {
    await optionsList.first().click();
  }
}

/**
 * Helper to type a numeric amount (in cents digits, e.g. '30000' for 300.00) into Crater's v-money3 input (BaseMoney).
 */
export async function fillMoneyInput(amountInput: Locator, centsDigits: string) {
  await amountInput.waitFor({ state: 'visible' });
  await amountInput.click();
  await amountInput.press('Control+A');
  await amountInput.press('Backspace');
  await amountInput.type(centsDigits, { delay: 30 });
  await amountInput.press('Tab');
}
