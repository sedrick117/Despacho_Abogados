import { test, expect } from '@playwright/test';

test('test', async ({ page }) => {
  await page.goto('http://localhost/7A_Concurrente/Despacho%20de%20abogados/frontend/index.html');
  await page.getByRole('button', { name: 'Comenzar Ahora' }).click();
  await page.getByRole('textbox', { name: 'Email' }).click();
  await page.getByRole('textbox', { name: 'Email' }).fill('jokevil@gmail.com');
  await page.getByRole('textbox', { name: 'Contraseña' }).click();
  await page.getByRole('textbox', { name: 'Contraseña' }).fill('(Pop.123)');
  await page.locator('#login-submit').click();
  await page.getByText('Despacho Legal Abogados').click();
  await page.getByRole('link', { name: 'Trámites' }).click();
  await page.getByRole('button', { name: '🛍️' }).click();
  page.once('dialog', dialog => {
    console.log(`Dialog message: ${dialog.message()}`);
    dialog.dismiss().catch(() => {});
  });
  await page.getByRole('button', { name: '🗑️ Cancelar' }).click();
});