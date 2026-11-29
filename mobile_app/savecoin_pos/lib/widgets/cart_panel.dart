import 'package:flutter/material.dart';
import '../models/cliente.dart';
import '../providers/cart_provider.dart';
import '../utils/constants.dart';

/// Franja fija de 64 px con solo el icono del carrito y su contador.
/// Al tocarla se despliega [CartPanel] de derecha a izquierda.
class CartRail extends StatelessWidget {
  final int itemCount;
  final VoidCallback onAbrir;

  const CartRail({super.key, required this.itemCount, required this.onAbrir});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 64,
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border(left: BorderSide(color: Colors.grey[300]!)),
      ),
      child: Column(
        children: [
          Container(
            width: double.infinity,
            color: Colors.blue[700],
            child: IconButton(
              icon: Badge(
                isLabelVisible: itemCount > 0,
                label: Text('$itemCount'),
                child: const Icon(Icons.shopping_cart, color: Colors.white),
              ),
              tooltip: 'Carrito',
              onPressed: onAbrir,
            ),
          ),
        ],
      ),
    );
  }
}

class CartPanel extends StatelessWidget {
  final List<CartItem> cartItems;
  final double subtotal;
  final double impuesto;
  final double total;
  final int itemCount;
  final bool aplicaIva;
  final Cliente? selectedCliente;

  /// Número de la orden que se está editando (null = comanda nueva).
  final String? ordenEnEdicion;

  /// true mientras se guarda/cobra: desactiva los botones para evitar
  /// envíos o cobros dobles.
  final bool busy;
  final double width;
  final VoidCallback onClienteSelected;
  final VoidCallback onClearCart;
  final void Function(String) onRemoveItem;
  final void Function(String, int) onUpdateCantidad;
  final VoidCallback onSendToKitchen;
  final VoidCallback onPrintPreCuenta;
  final void Function(bool) onAplicaIvaChanged;
  final Future<void> Function(String metodoPago, bool aplicaIva,
      {double? montoEntregado, String? referencia}) onCobrar;

  const CartPanel({
    super.key,
    required this.cartItems,
    required this.subtotal,
    required this.impuesto,
    required this.total,
    required this.itemCount,
    required this.aplicaIva,
    required this.selectedCliente,
    required this.onClienteSelected,
    required this.onClearCart,
    required this.onRemoveItem,
    required this.onUpdateCantidad,
    required this.onSendToKitchen,
    required this.onPrintPreCuenta,
    required this.onAplicaIvaChanged,
    required this.onCobrar,
    this.width = 350,
    this.ordenEnEdicion,
    this.busy = false,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: width,
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border(left: BorderSide(color: Colors.grey[300]!)),
      ),
      child: Column(
        children: [
          // Header
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            decoration: BoxDecoration(
              color: Colors.blue[700],
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Flexible(
                  child: Text(
                    ordenEnEdicion == null ? 'Pedido Actual' : 'Editando $ordenEnEdicion',
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.bold,
                      fontSize: 16,
                    ),
                  ),
                ),
                if (itemCount > 0)
                  Chip(
                    label: Text('$itemCount items'),
                    visualDensity: VisualDensity.compact,
                    materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
                    backgroundColor: Colors.white,
                    labelStyle: TextStyle(color: Colors.blue[700]),
                  ),
              ],
            ),
          ),
          
          // Selección de cliente
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            decoration: BoxDecoration(
              color: Colors.grey[100],
              border: Border(bottom: BorderSide(color: Colors.grey[300]!)),
            ),
            child: InkWell(
              onTap: onClienteSelected,
              child: Row(
                children: [
                  const Icon(Icons.person, color: Colors.blue),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      selectedCliente?.nombreCompleto ?? 'Seleccionar Cliente',
                      style: const TextStyle(
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ),
                  const Icon(Icons.chevron_right),
                ],
              ),
            ),
          ),
          
          // Lista de items
          Expanded(
            child: cartItems.isEmpty
                ? const Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.shopping_cart, size: 64, color: Colors.grey),
                        SizedBox(height: 16),
                        Text('Carrito vacío'),
                      ],
                    ),
                  )
                : ListView.builder(
                    padding: const EdgeInsets.all(6),
                    itemCount: cartItems.length,
                    itemBuilder: (context, index) {
                      final item = cartItems[index];
                      return _CartItem(
                        item: item,
                        onRemove: () => onRemoveItem(item.producto.id),
                        onUpdateCantidad: (cantidad) {
                          onUpdateCantidad(item.producto.id, cantidad);
                        },
                      );
                    },
                  ),
          ),
          
          // Totales
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            decoration: BoxDecoration(
              color: Colors.grey[50],
              border: Border(top: BorderSide(color: Colors.grey[300]!)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _TotalRow(label: 'Subtotal', value: '\$${subtotal.toStringAsFixed(2)}'),
                if (aplicaIva)
                  _TotalRow(
                    label: 'Impuesto (${(kIvaRate * 100).round()}%)',
                    value: '\$${impuesto.toStringAsFixed(2)}',
                  ),
                const SizedBox(height: 2),
                _TotalRow(
                  label: 'Total',
                  value: '\$${total.toStringAsFixed(2)}',
                  isBold: true,
                  fontSize: 20,
                ),
              ],
            ),
          ),

          // Botones de acción (compactos para dejar espacio a la lista de items)
          Container(
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (itemCount > 0) ...[
                  Row(
                    children: [
                      Expanded(
                        child: ElevatedButton.icon(
                          onPressed: busy ? null : onSendToKitchen,
                          icon: const Icon(Icons.restaurant, size: 18),
                          label: Text(ordenEnEdicion == null ? 'Cocina' : 'Guardar',
                              overflow: TextOverflow.ellipsis),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.orange,
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 10),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: ElevatedButton.icon(
                          onPressed: busy ? null : onPrintPreCuenta,
                          icon: const Icon(Icons.receipt, size: 18),
                          label: const Text('Pre-cuenta', overflow: TextOverflow.ellipsis),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.blue,
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 10),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: ElevatedButton.icon(
                          onPressed: busy ? null : () => _cobrar(context),
                          icon: const Icon(Icons.payments),
                          label: const Text('Cobrar'),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.green,
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 12),
                          ),
                        ),
                      ),
                      const SizedBox(width: 4),
                      IconButton(
                        onPressed: busy ? null : onClearCart,
                        icon: const Icon(Icons.delete),
                        color: Colors.red,
                        tooltip: 'Limpiar carrito',
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  /// Abre el diálogo de pago y, si el usuario confirma, llama a [onCobrar].
  ///
  /// Antes el diálogo se cerraba antes de abrir el de efectivo/transferencia y
  /// luego se comprobaba `context.mounted` del diálogo ya cerrado (siempre
  /// false), así que el cobro en efectivo o por transferencia nunca se
  /// ejecutaba. Ahora el diálogo devuelve la selección completa.
  Future<void> _cobrar(BuildContext context) async {
    final pago = await showDialog<_Pago>(
      context: context,
      builder: (_) => _PagoDialog(
        subtotal: subtotal,
        aplicaIvaInicial: aplicaIva,
        tieneCliente: selectedCliente != null,
      ),
    );
    if (pago == null) return;
    onAplicaIvaChanged(pago.aplicaIva);
    await onCobrar(
      pago.metodo,
      pago.aplicaIva,
      montoEntregado: pago.montoEntregado,
      referencia: pago.referencia,
    );
  }
}

class _Pago {
  final String metodo;
  final bool aplicaIva;
  final double? montoEntregado;
  final String? referencia;

  const _Pago(this.metodo, this.aplicaIva, {this.montoEntregado, this.referencia});
}

class _PagoDialog extends StatefulWidget {
  final double subtotal;
  final bool aplicaIvaInicial;
  final bool tieneCliente;

  const _PagoDialog({
    required this.subtotal,
    required this.aplicaIvaInicial,
    required this.tieneCliente,
  });

  @override
  State<_PagoDialog> createState() => _PagoDialogState();
}

class _PagoDialogState extends State<_PagoDialog> {
  late bool _aplicaIva = widget.aplicaIvaInicial;

  double get _iva => _aplicaIva ? widget.subtotal * kIvaRate : 0.0;
  double get _total => widget.subtotal + _iva;

  Future<void> _efectivo() async {
    final monto = await showDialog<double>(
      context: context,
      builder: (_) => _EfectivoModal(total: _total),
    );
    if (monto != null && mounted) {
      Navigator.pop(context, _Pago('efectivo', _aplicaIva, montoEntregado: monto));
    }
  }

  Future<void> _transferencia() async {
    final referencia = await showDialog<String>(
      context: context,
      builder: (_) => const _TransferenciaModal(),
    );
    if (referencia != null && referencia.isNotEmpty && mounted) {
      Navigator.pop(context, _Pago('transferencia', _aplicaIva, referencia: referencia));
    }
  }

  @override
  Widget build(BuildContext context) {
    final porcentaje = (kIvaRate * 100).round();
    return AlertDialog(
      scrollable: true,
      insetPadding: const EdgeInsets.symmetric(horizontal: 24, vertical: 8),
      title: const Text('Seleccionar Método de Pago'),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            CheckboxListTile(
              title: Text('Aplicar IVA ($porcentaje%)'),
              subtitle: Text('Subtotal: \$${widget.subtotal.toStringAsFixed(2)}'),
              value: _aplicaIva,
              onChanged: (v) => setState(() => _aplicaIva = v ?? false),
            ),
            if (_aplicaIva) ...[
              const SizedBox(height: 8),
              Text('IVA: \$${_iva.toStringAsFixed(2)}', style: const TextStyle(fontSize: 14)),
            ],
            const SizedBox(height: 4),
            Text(
              'Total: \$${_total.toStringAsFixed(2)}',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const Divider(),
            const Text('Método de Pago:'),
            ListTile(
              leading: const Icon(Icons.money),
              title: const Text('Efectivo'),
              onTap: _efectivo,
            ),
            ListTile(
              leading: const Icon(Icons.credit_card),
              title: const Text('Tarjeta'),
              onTap: () => Navigator.pop(context, _Pago('tarjeta', _aplicaIva)),
            ),
            ListTile(
              leading: const Icon(Icons.account_balance),
              title: const Text('Transferencia'),
              onTap: _transferencia,
            ),
            ListTile(
              leading: const Icon(Icons.receipt_long),
              title: const Text('Crédito (por pagar)'),
              subtitle: Text(widget.tieneCliente
                  ? 'Se carga a la cuenta del cliente'
                  : 'Primero selecciona un cliente'),
              onTap: () {
                if (!widget.tieneCliente) {
                  ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
                    content: Text('Selecciona un cliente para vender a crédito.'),
                  ));
                  return;
                }
                Navigator.pop(context, _Pago('credito', _aplicaIva));
              },
            ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Cancelar'),
        ),
      ],
    );
  }
}

// Modal de efectivo con cálculo de vuelto
class _EfectivoModal extends StatefulWidget {
  final double total;

  const _EfectivoModal({required this.total});

  @override
  State<_EfectivoModal> createState() => _EfectivoModalState();
}

class _EfectivoModalState extends State<_EfectivoModal> {
  final _montoController = TextEditingController();

  @override
  void dispose() {
    _montoController.dispose();
    super.dispose();
  }

  double? get _monto => double.tryParse(_montoController.text.trim().replaceAll(',', '.'));

  double get vuelto => (_monto ?? 0) - widget.total;

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      scrollable: true,
      insetPadding: const EdgeInsets.symmetric(horizontal: 24, vertical: 8),
      title: const Text('Pago en Efectivo'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text('Total a pagar: \$${widget.total.toStringAsFixed(2)}'),
          const SizedBox(height: 16),
          TextField(
            controller: _montoController,
            decoration: const InputDecoration(
              labelText: 'Monto entregado',
              border: OutlineInputBorder(),
              prefixText: '\$',
            ),
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            onChanged: (_) => setState(() {}),
          ),
          const SizedBox(height: 16),
          Text(
            'Vuelto: \$${vuelto.toStringAsFixed(2)}',
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.bold,
              color: vuelto >= 0 ? Colors.green : Colors.red,
            ),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Cancelar'),
        ),
        ElevatedButton(
          onPressed: _monto != null && vuelto >= -0.005
              ? () => Navigator.pop(context, _monto)
              : null,
          child: const Text('Aceptar'),
        ),
      ],
    );
  }
}

// Modal de transferencia con referencia bancaria
class _TransferenciaModal extends StatefulWidget {
  const _TransferenciaModal();

  @override
  State<_TransferenciaModal> createState() => _TransferenciaModalState();
}

class _TransferenciaModalState extends State<_TransferenciaModal> {
  final _referenciaController = TextEditingController();

  @override
  void dispose() {
    _referenciaController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      scrollable: true,
      insetPadding: const EdgeInsets.symmetric(horizontal: 24, vertical: 8),
      title: const Text('Transferencia Bancaria'),
      content: TextField(
        controller: _referenciaController,
        decoration: const InputDecoration(
          labelText: 'Referencia Bancaria',
          border: OutlineInputBorder(),
          hintText: 'ID de la transacción',
        ),
        // Sin esto el botón "Aceptar" nunca se habilitaba
        onChanged: (_) => setState(() {}),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Cancelar'),
        ),
        ElevatedButton(
          onPressed: _referenciaController.text.trim().isNotEmpty
              ? () => Navigator.pop(context, _referenciaController.text.trim())
              : null,
          child: const Text('Aceptar'),
        ),
      ],
    );
  }
}

class _CartItem extends StatelessWidget {
  final CartItem item;
  final VoidCallback onRemove;
  final Function(int) onUpdateCantidad;

  const _CartItem({
    required this.item,
    required this.onRemove,
    required this.onUpdateCantidad,
  });

  @override
  Widget build(BuildContext context) {
    const compacto = BoxConstraints(minWidth: 32, minHeight: 32);
    return Card(
      margin: const EdgeInsets.only(bottom: 6),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item.producto.nombre,
                    style: const TextStyle(fontWeight: FontWeight.bold),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                  Text(
                    '\$${item.producto.precioVenta.toStringAsFixed(2)}',
                    style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                  ),
                ],
              ),
            ),
            IconButton(
              icon: const Icon(Icons.remove_circle_outline),
              onPressed: () => onUpdateCantidad(item.cantidad - 1),
              iconSize: 22,
              padding: EdgeInsets.zero,
              constraints: compacto,
            ),
            Text(
              '${item.cantidad}',
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
            IconButton(
              icon: const Icon(Icons.add_circle_outline),
              onPressed: () => onUpdateCantidad(item.cantidad + 1),
              iconSize: 22,
              padding: EdgeInsets.zero,
              constraints: compacto,
            ),
            SizedBox(
              width: 54,
              child: Text(
                '\$${item.subtotal.toStringAsFixed(2)}',
                textAlign: TextAlign.right,
                style: const TextStyle(fontWeight: FontWeight.bold),
              ),
            ),
            IconButton(
              icon: const Icon(Icons.close, size: 18),
              onPressed: onRemove,
              padding: EdgeInsets.zero,
              constraints: compacto,
            ),
          ],
        ),
      ),
    );
  }
}

class _TotalRow extends StatelessWidget {
  final String label;
  final String value;
  final bool isBold;
  final double fontSize;

  const _TotalRow({
    required this.label,
    required this.value,
    this.isBold = false,
    this.fontSize = 14,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: TextStyle(
              fontWeight: isBold ? FontWeight.bold : FontWeight.normal,
              fontSize: fontSize,
            ),
          ),
          Text(
            value,
            style: TextStyle(
              fontWeight: isBold ? FontWeight.bold : FontWeight.normal,
              fontSize: fontSize,
            ),
          ),
        ],
      ),
    );
  }
}
