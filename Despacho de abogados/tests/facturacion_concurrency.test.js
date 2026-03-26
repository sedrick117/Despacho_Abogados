import { test, expect, request as playwrightRequest } from '@playwright/test';

const baseUrl = 'http://localhost/7A_Concurrente/Despacho%20de%20abogados/backend/api/controllers';

async function parseJsonSafe(response) {
  const raw = await response.text();
  try {
    return JSON.parse(raw);
  } catch (_) {
    const start = raw.indexOf('{');
    const end = raw.lastIndexOf('}');
    if (start >= 0 && end > start) {
      return JSON.parse(raw.slice(start, end + 1));
    }
    throw new Error(`Respuesta no JSON: ${raw.slice(0, 500)}`);
  }
}

async function loginAndGetToken(apiContext) {
  const loginResponse = await apiContext.post(`${baseUrl}/usuarios.php?action=login`, {
    data: { email: 'jokevil@gmail.com', password: '(Pop.123)' }
  });

  expect(loginResponse.ok()).toBeTruthy();
  const loginData = await parseJsonSafe(loginResponse);
  expect(loginData.success).toBeTruthy();
  expect(loginData.data?.token).toBeTruthy();
  expect(loginData.data?.user?.id_usuario).toBeTruthy();

  return {
    token: loginData.data.token,
    userId: Number(loginData.data.user.id_usuario)
  };
}

async function ensureClienteFacturacion(apiContext, token) {
  const listResponse = await apiContext.get(`${baseUrl}/facturacion.php`, {
    headers: {
      Authorization: `Bearer ${token}`
    }
  });

  expect(listResponse.ok()).toBeTruthy();
  const listData = await parseJsonSafe(listResponse);
  const existing = Array.isArray(listData?.data) ? listData.data : [];

  if (existing.length > 0) {
    const first = existing[0];
    const id = Number(first.id_facturacion ?? first.id_facturacion_resolved ?? first.id);
    expect(Number.isNaN(id)).toBeFalsy();
    return id;
  }

  const createResponse = await apiContext.post(`${baseUrl}/facturacion.php?action=registrar_cliente_facturacion`, {
    headers: {
      Authorization: `Bearer ${token}`
    },
    data: {
      rfc: 'XAXX010101000',
      razon_social: 'Publico General',
      correo: 'jokevil@gmail.com',
      telefono: '5550000000',
      calle: 'Calle Prueba',
      numero_ext: '100',
      numero_int: '',
      colonia: 'Centro',
      municipio: 'Durango',
      estado: 'Durango',
      pais: 'México',
      cp: '34000',
      regimen: '612',
      uso_cfdi: 'G03'
    }
  });

  expect(createResponse.ok()).toBeTruthy();
  const createData = await parseJsonSafe(createResponse);
  expect(createData.success).toBeTruthy();

  const id = Number(
    createData?.cliente?.id_facturacion
    ?? createData?.cliente?.id_facturacion_resolved
    ?? createData?.cliente?.id
  );
  expect(Number.isNaN(id)).toBeFalsy();
  return id;
}

test('facturación concurrente no duplica factura por venta', async () => {
  const apiContext = await playwrightRequest.newContext();

  const authData = await loginAndGetToken(apiContext);
  const token = authData.token;
  const clienteFacturacionId = await ensureClienteFacturacion(apiContext, token);

  // 1) Crear venta de prueba con flujo real de carrito
  const serviciosResponse = await apiContext.get(`${baseUrl}/servicios.php`);
  expect(serviciosResponse.ok()).toBeTruthy();
  const servicios = await parseJsonSafe(serviciosResponse);
  expect(Array.isArray(servicios)).toBeTruthy();
  expect(servicios.length).toBeGreaterThan(0);

  const abogadosResponse = await apiContext.get(`${baseUrl}/usuarios.php?action=abogados`);
  expect(abogadosResponse.ok()).toBeTruthy();
  const abogados = await parseJsonSafe(abogadosResponse);
  expect(Array.isArray(abogados)).toBeTruthy();
  expect(abogados.length).toBeGreaterThan(0);

  const servicio = servicios[0];
  const abogado = abogados[0];

  const vaciarResponse = await apiContext.post(`${baseUrl}/carrito.php?action=vaciar`, {
    headers: {
      Authorization: `Bearer ${token}`
    },
    data: {}
  });
  expect(vaciarResponse.ok()).toBeTruthy();

  const agregarResponse = await apiContext.post(`${baseUrl}/carrito.php?action=agregar`, {
    headers: {
      Authorization: `Bearer ${token}`
    },
    data: {
      id_abogado: Number(abogado.id_usuario),
      id_servicio: Number(servicio.id_servicio),
      precio: Number(servicio.precio),
      tipo: 'servicio'
    }
  });
  expect(agregarResponse.ok()).toBeTruthy();
  const agregarData = await parseJsonSafe(agregarResponse);
  expect(agregarData.success).toBeTruthy();

  const finalizarResponse = await apiContext.post(`${baseUrl}/carrito.php?action=finalizar`, {
    headers: {
      Authorization: `Bearer ${token}`
    },
    data: {}
  });
  expect(finalizarResponse.ok()).toBeTruthy();
  const finalizarData = await parseJsonSafe(finalizarResponse);
  expect(finalizarData.success).toBeTruthy();
  const ventaId = Number(finalizarData?.data?.id_venta);
  expect(Number.isNaN(ventaId)).toBeFalsy();

  // 2) Ejecutar requests concurrentes al mismo endpoint/venta
  const concurrentRequests = Array.from({ length: 8 }).map(() =>
    apiContext.post(`${baseUrl}/facturacion.php?action=generar_factura_venta`, {
      headers: {
        Authorization: `Bearer ${token}`
      },
      data: {
        venta_id: ventaId,
        cliente_facturacion_id: clienteFacturacionId
      }
    })
  );

  const responses = await Promise.all(concurrentRequests);
  const payloads = await Promise.all(responses.map((r) => parseJsonSafe(r)));

  const okResponses = responses.filter((r) => r.ok());
  expect(okResponses.length).toBeGreaterThanOrEqual(1);

  const successfulPayloads = payloads.filter((p) => p?.success === true);
  expect(successfulPayloads.length).toBeGreaterThanOrEqual(1);

  const idempotentCount = successfulPayloads.filter((p) => p.idempotent === true).length;
  expect(idempotentCount).toBeGreaterThanOrEqual(1);

  // 3) Verificar en BD: solo una factura para esa venta
  const verifyResponse = await apiContext.post(`${baseUrl}/facturacion.php?action=obtener_facturas_venta&venta_id=${ventaId}`, {
    headers: {
      Authorization: `Bearer ${token}`
    },
    data: {}
  });
  expect(verifyResponse.ok()).toBeTruthy();
  const verifyData = await parseJsonSafe(verifyResponse);
  expect(verifyData.success).toBeTruthy();

  const facturaCount = Array.isArray(verifyData.facturas) ? verifyData.facturas.length : 0;

  expect(facturaCount).toBe(1);

  await apiContext.dispose();
});
