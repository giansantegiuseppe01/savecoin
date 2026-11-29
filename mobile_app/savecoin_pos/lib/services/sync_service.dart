import 'dart:convert';
import 'package:hive_flutter/hive_flutter.dart';
import 'package:http/http.dart' as http;
import 'package:connectivity_plus/connectivity_plus.dart';
import 'api_service.dart';
import '../models/producto.dart';
import '../models/cliente.dart';
import '../models/orden.dart';
import '../models/configuracion.dart';
import '../utils/log.dart';

/// Sincronización entre Hive (local) y el servidor. Es un único objeto
/// compartido: así la bandera `_isSyncing` evita de verdad dos sincronizaciones
/// simultáneas.
class SyncService {
  static final SyncService _instance = SyncService._internal();

  factory SyncService() => _instance;

  SyncService._internal();

  final ApiService _apiService = ApiService();
  final Connectivity _connectivity = Connectivity();
  bool _isSyncing = false;

  bool get isSyncing => _isSyncing;

  // Verificar si hay conexión a internet/red
  Future<bool> get hasConnection async {
    try {
      final dynamic result = await _connectivity.checkConnectivity();
      if (result is List) {
        return !result.contains(ConnectivityResult.none);
      }
      return result != ConnectivityResult.none;
    } catch (_) {
      return true; // En Web, en caso de duda, permite intentar el fetch HTTP
    }
  }

  // Sincronizar productos desde el servidor
  Future<void> syncProductos() async {
    if (!await hasConnection) return;

    try {
      final productos = await _apiService.getProductos();
      final productosBox = Hive.box<Producto>('productos');

      // Reemplazar el catálogo de una sola vez (sin dejar la caja vacía a medias)
      await productosBox.clear();
      await productosBox.putAll({for (final p in productos) p.id: p});

      logd('Sincronizados ${productos.length} productos en Hive.');
    } catch (e) {
      logd('Error sincronizando productos: $e');
    }
  }

  // Sincronizar clientes desde el servidor
  Future<void> syncClientes() async {
    if (!await hasConnection) return;

    try {
      final clientes = await _apiService.getClientes();
      final clientesBox = Hive.box<Cliente>('clientes');

      // Los clientes que ya no existen en el servidor se quitan de la tablet
      // (los creados sin conexión y aún no enviados se conservan)
      final idsServidor = {for (final c in clientes) c.id};
      final obsoletos = clientesBox.values
          .where((c) => !c.isLocal && !idsServidor.contains(c.id))
          .map((c) => c.id)
          .toList();
      await clientesBox.deleteAll(obsoletos);
      await clientesBox.putAll({for (final c in clientes) c.id: c});

      logd('Sincronizados ${clientes.length} clientes desde el servidor');
    } catch (e) {
      logd('Error sincronizando clientes: $e');
    }
  }

  // Sincronizar clientes locales al servidor
  Future<void> syncClientesLocales() async {
    if (!await hasConnection || _isSyncing) return;

    _isSyncing = true;

    try {
      final clientesBox = Hive.box<Cliente>('clientes');
      final ordenesBox = Hive.box<Orden>('ordenes');

      final clientesPendientes = clientesBox.values.where((c) => c.isLocal).toList();

      for (var cliente in clientesPendientes) {
        try {
          final Cliente clienteDesdeAPI;
          try {
            clienteDesdeAPI = await _apiService.createCliente(cliente);
          } on ApiException catch (e) {
            // 422 con cédula ya registrada en el servidor (creado antes o desde la web):
            // se usa ese mismo cliente en vez de quedar pendiente para siempre.
            if (e.statusCode == 422 && await _vincularClienteExistente(cliente)) {
              logd('Cliente ${cliente.nombreCompleto} ya existía en el servidor; vinculado.');
              continue;
            }
            rethrow;
          }

          await _reemplazarClienteLocal(cliente, clienteDesdeAPI);
          logd('Cliente sincronizado: ${cliente.nombreCompleto}');
        } catch (e) {
          logd('Error sincronizando cliente ${cliente.nombreCompleto}: $e');
        }
      }
    } catch (e) {
      logd('Error en sincronización de clientes: $e');
    } finally {
      _isSyncing = false;
    }
  }

  // Reemplaza el cliente local (ID temporal) por el del servidor y reasigna sus órdenes
  Future<void> _reemplazarClienteLocal(Cliente local, Cliente remoto) async {
    final clientesBox = Hive.box<Cliente>('clientes');
    final ordenesBox = Hive.box<Orden>('ordenes');

    await clientesBox.delete(local.id);
    await clientesBox.put(remoto.id, remoto);

    final ordenesDelCliente = ordenesBox.values.where((o) => o.clienteId == local.id).toList();
    for (var orden in ordenesDelCliente) {
      await ordenesBox.put(orden.id, orden.copyWith(clienteId: remoto.id));
    }
  }

  // Si el servidor ya tiene un cliente con la misma cédula, se usa ese y devuelve true
  Future<bool> _vincularClienteExistente(Cliente local) async {
    final cedula = local.cedula.trim();
    if (cedula.isEmpty) return false;

    final clientes = await _apiService.getClientes();
    Cliente? remoto;
    for (final c in clientes) {
      if (c.cedula.trim() == cedula) {
        remoto = c;
        break;
      }
    }
    if (remoto == null) return false;

    await _reemplazarClienteLocal(local, remoto);
    return true;
  }

  /// Descarga el logo de la empresa (PNG) y lo devuelve en base64, o null si falla.
  Future<String?> _descargarLogo(String ruta) async {
    try {
      // La ruta es relativa al servidor (ej. uploads/logos/logo.png): se resuelve contra la URL de la API
      final servidor = _apiService.baseUrl.replaceFirst(RegExp(r'/api/?$'), '');
      final url = ruta.startsWith('http') ? ruta : '$servidor/$ruta';
      final response = await http.get(Uri.parse(url)).timeout(const Duration(seconds: 15));
      if (response.statusCode == 200 && response.bodyBytes.isNotEmpty) {
        return base64Encode(response.bodyBytes);
      }
    } catch (e) {
      logd('No se pudo descargar el logo: $e');
    }
    return null;
  }

  // Sincronizar configuración
  Future<void> syncConfiguracion() async {
    if (!await hasConnection) return;

    try {
      final config = await _apiService.getConfiguracion();
      final configBox = Hive.box<Configuracion>('configuracion');

      if (configBox.isNotEmpty) {
        final currentConfig = configBox.getAt(0);
        if (currentConfig != null) {
          // El logo solo se vuelve a descargar si cambió o aún no lo tenemos
          String? logoBase64 = currentConfig.logoBase64;
          if (config.logoUrl == null) {
            logoBase64 = '';
          } else if (config.logoUrl != currentConfig.logoUrl || (logoBase64 ?? '').isEmpty) {
            logoBase64 = await _descargarLogo(config.logoUrl!) ?? logoBase64;
          }
          final updatedConfig = currentConfig.copyWith(
            tasaCambio: config.tasaCambio,
            lastSyncAt: DateTime.now(),
            nombreEmpresa: config.nombreEmpresa ?? '',
            rif: config.rif ?? '',
            telefono: config.telefono ?? '',
            direccion: config.direccion ?? '',
            logoUrl: config.logoUrl ?? '',
            logoBase64: logoBase64,
            formasPagoJson: config.formasPagoJson ?? '[]',
          );
          await configBox.putAt(0, updatedConfig);
        }
      } else {
        if (config.logoUrl != null) {
          config.logoBase64 = await _descargarLogo(config.logoUrl!);
        }
        await configBox.add(config);
      }
      logd('Configuración sincronizada correctamente.');
    } catch (e) {
      logd('Error sincronizando configuración: $e');
    }
  }

  // Sincronizar órdenes offline al servidor
  Future<void> syncOrdenesOffline() async {
    if (!await hasConnection || _isSyncing) return;

    _isSyncing = true;

    try {
      final ordenesBox = Hive.box<Orden>('ordenes');
      final syncQueueBox = Hive.box('sync_queue');

      // Solo las cerradas: una orden abierta todavía se está editando
      final ordenesPendientes =
          ordenesBox.values.where((o) => o.isLocal && o.estado != 'abierta').toList();

      const batchSize = 10;
      for (var i = 0; i < ordenesPendientes.length; i += batchSize) {
        final batch = ordenesPendientes.skip(i).take(batchSize).toList();

        try {
          final success = await _apiService.syncOrdenes(batch);

          if (success) {
            for (var orden in batch) {
              final updatedOrden = orden.copyWith(
                syncedAt: DateTime.now(),
                isLocal: false,
              );
              await ordenesBox.put(orden.id, updatedOrden);
              await syncQueueBox.delete(orden.id);
            }
          }
        } catch (e) {
          logd('Error sincronizando lote de órdenes: $e');
        }
      }
    } catch (e) {
      logd('Error en sincronización de órdenes: $e');
    } finally {
      _isSyncing = false;
    }
  }

  // Agregar orden a la cola de sincronización
  Future<void> addToSyncQueue(Orden orden) async {
    final syncQueueBox = Hive.box('sync_queue');
    await syncQueueBox.put(orden.id, {
      'orden_id': orden.id,
      'timestamp': DateTime.now().toIso8601String(),
    });
  }

  // Sincronización completa
  Future<void> fullSync() async {
    if (!await hasConnection) {
      logd('Sin conexión a internet. No se puede sincronizar.');
      return;
    }

    logd('Iniciando sincronización completa...');

    await syncConfiguracion();
    await syncProductos();
    await syncClientes();
    await syncClientesLocales(); // primero los clientes: las órdenes dependen de ellos
    await syncOrdenesOffline();

    logd('Sincronización completada.');
  }

  // Sincronización manual (para el botón "Sincronizar")
  Future<Map<String, dynamic>> manualSync() async {
    final result = <String, dynamic>{
      'success': false,
      'clientes_synced': 0,
      'ordenes_synced': 0,
      'message': '',
    };

    if (!await hasConnection) {
      result['message'] = 'Sin conexión a internet';
      return result;
    }

    try {
      await fullSync();

      final clientesBox = Hive.box<Cliente>('clientes');
      final ordenesBox = Hive.box<Orden>('ordenes');

      final clientesPendientes = clientesBox.values.where((c) => c.isLocal).length;
      final ordenesPendientes =
          ordenesBox.values.where((o) => o.isLocal && o.estado != 'abierta').length;

      result['clientes_synced'] = clientesBox.values.where((c) => !c.isLocal).length;
      result['ordenes_synced'] = ordenesBox.values.where((o) => !o.isLocal).length;

      // Antes siempre decía "exitosa" aunque quedaran cosas sin enviar.
      if (clientesPendientes == 0 && ordenesPendientes == 0) {
        result['success'] = true;
        result['message'] = 'Sincronización completada exitosamente';
      } else {
        result['message'] = 'Quedan pendientes: $clientesPendientes cliente(s) y '
            '$ordenesPendientes orden(es). Revise la conexión con el servidor.';
      }

      return result;
    } catch (e) {
      result['message'] = 'Error durante sincronización: $e';
      return result;
    }
  }
}
