import 'package:flutter/material.dart';

/// Franja fija de 64 px con solo un icono. Al tocarla se abre [CategorySidebar]
/// deslizándose de izquierda a derecha sobre los productos.
class CategoryRail extends StatelessWidget {
  final VoidCallback onAbrir;

  /// true cuando hay una categoría filtrada (se marca con un icono de filtro)
  final bool filtrada;

  const CategoryRail({super.key, required this.onAbrir, this.filtrada = false});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 64,
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border(right: BorderSide(color: Colors.grey[300]!)),
      ),
      child: Column(
        children: [
          Container(
            width: double.infinity,
            color: Colors.blue[700],
            child: IconButton(
              icon: const Icon(Icons.menu, color: Colors.white),
              tooltip: 'Categorías',
              onPressed: onAbrir,
            ),
          ),
          if (filtrada) ...[
            const SizedBox(height: 12),
            Icon(Icons.filter_alt, color: Colors.blue[700]),
          ],
        ],
      ),
    );
  }
}

/// Panel de categorías desplegado. Lo muestra y oculta la pantalla de venta.
class CategorySidebar extends StatelessWidget {
  final List<String> categories;
  final String? selectedCategory;
  final Function(String?) onCategorySelected;
  final VoidCallback onCerrar;
  final double width;

  const CategorySidebar({
    super.key,
    required this.categories,
    required this.selectedCategory,
    required this.onCategorySelected,
    required this.onCerrar,
    this.width = 200,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: width,
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border(right: BorderSide(color: Colors.grey[300]!)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header
          Container(
            padding: const EdgeInsets.only(left: 16, right: 4, top: 4, bottom: 4),
            color: Colors.blue[700],
            child: Row(
              children: [
                const Expanded(
                  child: Text(
                    'Categorías',
                    style: TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.bold,
                      fontSize: 16,
                    ),
                  ),
                ),
                IconButton(
                  icon: const Icon(Icons.chevron_left, color: Colors.white),
                  tooltip: 'Cerrar',
                  onPressed: onCerrar,
                ),
              ],
            ),
          ),

          // Lista de categorías
          Expanded(
            child: ListView(
              padding: const EdgeInsets.symmetric(vertical: 8),
              children: [
                // Opción "Todas"
                _CategoryItem(
                  label: 'Todas',
                  isSelected: selectedCategory == null,
                  onTap: () => onCategorySelected(null),
                ),

                // Categorías dinámicas
                ...categories.map((categoria) => _CategoryItem(
                      label: categoria,
                      isSelected: selectedCategory == categoria,
                      onTap: () => onCategorySelected(categoria),
                    )),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _CategoryItem extends StatelessWidget {
  final String label;
  final bool isSelected;
  final VoidCallback onTap;

  const _CategoryItem({
    required this.label,
    required this.isSelected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        decoration: BoxDecoration(
          color: isSelected ? Colors.blue[100] : Colors.transparent,
          border: Border(
            left: BorderSide(
              color: isSelected ? Colors.blue[700]! : Colors.transparent,
              width: 4,
            ),
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
            color: isSelected ? Colors.blue[700] : Colors.black87,
            fontSize: 14,
          ),
        ),
      ),
    );
  }
}
