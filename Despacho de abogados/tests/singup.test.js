import { test, expect } from '@playwright/test';

test('test', async ({ page }) => {
  await page.goto('http://localhost/7A_Concurrente/Despacho%20de%20abogados/frontend/index.html');
  await page.getByRole('button', { name: 'Comenzar Ahora' }).click();
  await page.getByRole('button', { name: 'Registrarse' }).click();
  await page.getByText('Saldo inicial').click();
  await page.getByRole('spinbutton', { name: 'Saldo inicial' }).press('NumLock');
  await page.getByRole('spinbutton', { name: 'Saldo inicial' }).fill('10000');
  await page.getByRole('textbox', { name: 'Nombre Completo' }).click();
  await page.getByRole('textbox', { name: 'Nombre Completo' }).fill('Yael');
  await page.getByRole('textbox', { name: 'Nombre Completo' }).press('Tab');
  await page.getByRole('textbox', { name: 'Email' }).fill('jokevil@gmail.com');
  await page.getByRole('textbox', { name: 'Email' }).press('Tab');
  await page.getByRole('textbox', { name: 'Teléfono' }).fill('1234567890');
  await page.getByRole('textbox', { name: 'Contraseña', exact: true }).click();
  await page.getByRole('textbox', { name: 'Contraseña', exact: true }).fill('(Pop.123');
  await page.getByRole('textbox', { name: 'Contraseña', exact: true }).press('Tab');
  await page.getByRole('textbox', { name: 'Confirmar Contraseña' }).fill('(Pop.123)');
  await page.getByRole('textbox', { name: 'Contraseña', exact: true }).click();
  await page.getByRole('textbox', { name: 'Contraseña', exact: true }).fill('(Pop.123)');
  await page.getByText('Acepto los términos y').click();
  await page.locator('#registro-submit').click();
});