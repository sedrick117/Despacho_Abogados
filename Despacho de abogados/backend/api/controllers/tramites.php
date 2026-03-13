<?php
header('Content-Type: application/json');
// al implementar un único catálogo de productos ya no usamos el modelo específico de trámites
//require_once __DIR__ . '/../models/TramitesModel.php';
require_once __DIR__ . '/../models/ProductosModel.php';

// el controlador sigue exponiendo los mismos campos para compatibilidad
$model = new ProductosModel();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['id'])) {
            $res = $model->getById($_GET['id']);
            // renombrar para no romper el frontend que espera id_tramite
            if (isset($res['data']['id_producto'])) {
                $res['data']['id_tramite'] = $res['data']['id_producto'];
                unset($res['data']['id_producto']);
            }
            http_response_code($res['code']);
            echo json_encode($res);
        } else {
            // obtener todos y filtrar por categoría que contenga "Trámites" (o "Tramites")
            $rows = $model->getAll();
            $rows = array_filter($rows, function($r) {
                $cat = $r['categoria'] ?? '';
                // normalizar acentos para poder buscar 'tramite' sin tilde
                $normalized = str_replace(['á','Á','é','É','í','Í','ó','Ó','ú','Ú'],
                                           ['a','A','e','E','i','I','o','O','u','U'],
                                           $cat);
                return stripos($normalized, 'tramite') !== false;
            });
            // cada producto recibido se convierte a formato trámite
            foreach ($rows as &$row) {
                $row['id_tramite'] = $row['id_producto'];
                unset($row['id_producto']);
            }
            http_response_code(200);
            echo json_encode(array_values($rows));
        }
    } else {
        http_response_code(405);
        echo json_encode(['error'=>'Método no permitido']);
    }
