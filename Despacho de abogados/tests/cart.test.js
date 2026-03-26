import { test, expect } from '@playwright/test';

test('test', async ({ page }) => {
  await page.goto('http://localhost/7A_Concurrente/Despacho%20de%20abogados/frontend/index.html');
  await page.getByRole('button', { name: 'Comenzar Ahora' }).click();
  await page.getByRole('textbox', { name: 'Email' }).click();
  await page.getByRole('textbox', { name: 'Email' }).fill('jokevil@gmail.com');
  await page.getByRole('textbox', { name: 'Contraseña' }).click();
  await page.getByRole('textbox', { name: 'Contraseña' }).fill('(Pop.123)');
  await page.locator('#login-submit').click();
  await expect(page).toHaveURL(/home\.html/);
  await page.getByRole('link', { name: 'Servicios' }).click();
  await page.getByRole('button', { name: 'Agregar al Carrito' }).first().click();
  await page.locator('#modal-abogado').selectOption({ index: 1 });
  await page.locator('#cart-modal').getByRole('button', { name: 'Agregar al Carrito' }).click();
  await expect(page.locator('#cart-modal')).not.toHaveClass(/active/);
  await page.locator('.cart-widget').click();
  await expect(page.locator('#cart-items')).not.toContainText('Carrito vacío');
});