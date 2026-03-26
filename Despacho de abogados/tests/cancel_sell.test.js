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

  await page.evaluate(async () => {
    if (window.Cart && typeof window.Cart.clearCart === 'function') {
      await window.Cart.clearCart();
      await window.Cart.clearCart();
    }
  });
  await page.locator('.cart-widget').click();
  await expect(page.locator('#cart-items')).toContainText('Carrito vacío');
  await page.locator('#cart-sidebar .close').click();

  await page.getByRole('link', { name: 'Servicios' }).click();
  await page.getByRole('button', { name: 'Agregar al Carrito' }).first().click();
  await page.locator('#modal-abogado').selectOption({ index: 1 });
  await page.locator('#cart-modal').getByRole('button', { name: 'Agregar al Carrito' }).click();
  await expect(page.locator('#cart-modal')).not.toHaveClass(/active/);

  await page.locator('.cart-widget').click();
  await page.getByRole('button', { name: 'Procesar Compra' }).click();
  await page.locator('.notify-dialog').getByRole('button', { name: 'Procesar compra' }).click();

  await page.getByRole('button', { name: 'Cancelar Venta' }).click();
  await page.getByRole('button', { name: 'Sí, cancelar venta' }).click();
  await expect(page.locator('#receipt-modal')).not.toHaveClass(/active/);
});