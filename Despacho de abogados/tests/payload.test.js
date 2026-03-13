import { test, expect } from '@playwright/test';

test('test', async ({ page }) => {
  await page.goto('http://localhost/7A_Concurrente/Despacho%20de%20abogados/frontend/index.html');
  await page.getByRole('button', { name: 'Comenzar Ahora' }).click();
  await page.getByRole('textbox', { name: 'Email' }).click();
  await page.getByRole('textbox', { name: 'Email' }).fill('jokevil@gmail.com');
  await page.getByRole('textbox', { name: 'Contraseña' }).click();
  await page.getByRole('textbox', { name: 'Contraseña' }).press('ControlOrMeta+c');
  await page.getByRole('textbox', { name: 'Contraseña' }).fill('import { test, expect } from \'@playwright/test\';  test(\'test\', async ({ page }) => {   await page.goto(\'http://localhost/7A_Concurrente/Despacho%20de%20abogados/frontend/index.html\');   await page.getByRole(\'button\', { name: \'Comenzar Ahora\' }).click();   await page.getByRole(\'textbox\', { name: \'Email\' }).click();   await page.getByRole(\'textbox\', { name: \'Email\' }).fill(\'jokevil@gmail.com\');   await page.getByRole(\'textbox\', { name: \'Contraseña\' }).click();   await page.getByRole(\'textbox\', { name: \'Contraseña\' }).fill(\'(Pop.123)\');   await page.locator(\'#login-submit\').click();   await page.getByRole(\'link\', { name: \'Trámites\' }).click();   await page.getByRole(\'button\', { name: \'Agregar al Carrito\' }).first().click();   await page.locator(\'#cart-modal\').getByRole(\'button\', { name: \'Agregar al Carrito\' }).click();   await page.getByText(\'🛒\').click();   await page.getByRole(\'button\', { name: \'Eliminar\' }).nth(2).click();   await page.getByRole(\'button\', { name: \'Eliminar\' }).nth(1).click();   await page.getByRole(\'button\', { name: \'Eliminar\' }).click();   await page.getByRole(\'button\', { name: \'Yael $\' }).click();   await page.getByRole(\'button\', { name: \'Yael $\' }).click();   await page.locator(\'#cart-sidebar\').getByText(\'×\').click();   await page.getByRole(\'button\', { name: \'Yael $\' }).click();   page.once(\'dialog\', dialog => {     console.log(`Dialog message: ${dialog.message()}`);     dialog.dismiss().catch(() => {});   });   await page.getByRole(\'link\', { name: \'Cerrar Sesión\' }).click(); });');
  await page.getByRole('textbox', { name: 'Contraseña' }).press('ControlOrMeta+z');
  await page.getByRole('textbox', { name: 'Contraseña' }).fill('(Pop.123)');
  await page.locator('#login-submit').click();
  await page.getByRole('link', { name: 'Trámites' }).click();
  await page.getByRole('button', { name: 'Agregar al Carrito' }).first().click();
  await page.locator('#modal-abogado').selectOption('3');
  await page.locator('#cart-modal').getByRole('button', { name: 'Agregar al Carrito' }).click();
  await page.getByText('🛒').click();
  page.once('dialog', dialog => {
    console.log(`Dialog message: ${dialog.message()}`);
    dialog.dismiss().catch(() => {});
  });
  await page.getByRole('button', { name: 'Procesar Compra' }).click();
  await page.locator('#receipt-modal').getByText('×').click();
});