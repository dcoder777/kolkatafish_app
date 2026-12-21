/// Seafood product model for KolkataFish app.
class SeaProduct {
  final String id;
  final String name;
  final String description;
  final String shortDescription;
  final String category;
  final double price;
  final String priceUnit;
  final String weight;
  final String grossWeight;
  final String netWeight;
  final String pieces;
  final String size;
  final String imageUrl;
  final bool inStock;
  final int? stockQuantity;
  final bool isFeatured;
  final bool isNew;
  final bool isSale;
  final double rating;
  final List<String> availableSlots;

  /// True for bundled/offline catalogue entries. These are display-only:
  /// their ids and prices are NOT real WooCommerce products and must never
  /// be sent to the live store checkout.
  final bool isFallback;

  const SeaProduct({
    required this.id,
    required this.name,
    this.description = '',
    this.shortDescription = '',
    required this.category,
    required this.price,
    required this.priceUnit,
    this.weight = '500 gm',
    this.grossWeight = '',
    this.netWeight = '',
    this.pieces = '',
    this.size = '',
    this.imageUrl = '',
    this.inStock = true,
    this.stockQuantity,
    this.isFeatured = false,
    this.isNew = false,
    this.isSale = false,
    this.rating = 0,
    this.availableSlots = const [],
    this.isFallback = false,
  });

  /// Returns a new list with all in-stock products placed before out-of-stock
  /// products while preserving the relative order within each group.
  static List<SeaProduct> sortInStockFirst(List<SeaProduct> items) {
    final inStock = <SeaProduct>[];
    final outOfStock = <SeaProduct>[];
    for (final item in items) {
      if (item.inStock) {
        inStock.add(item);
      } else {
        outOfStock.add(item);
      }
    }
    return [...inStock, ...outOfStock];
  }

  String get formattedPrice => '₹${price.toStringAsFixed(0)} / $priceUnit';

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'description': description,
        'shortDescription': shortDescription,
        'category': category,
        'price': price,
        'priceUnit': priceUnit,
        'weight': weight,
        'grossWeight': grossWeight,
        'netWeight': netWeight,
        'pieces': pieces,
        'size': size,
        'imageUrl': imageUrl,
        'inStock': inStock,
        if (stockQuantity != null) 'stockQuantity': stockQuantity,
        'isFeatured': isFeatured,
        'isNew': isNew,
        'isSale': isSale,
        'rating': rating,
        'availableSlots': availableSlots,
        'isFallback': isFallback,
      };

  factory SeaProduct.fromJson(Map<String, dynamic> json) {
    return SeaProduct(
      id: json['id']?.toString() ?? '',
      name: json['name']?.toString() ?? '',
      description: json['description']?.toString() ?? '',
      shortDescription: json['shortDescription']?.toString() ?? '',
      category: json['category']?.toString() ?? '',
      price: (json['price'] as num?)?.toDouble() ?? 0,
      priceUnit: json['priceUnit']?.toString() ?? 'Kg',
      weight: json['weight']?.toString() ?? '500 gm',
      grossWeight: json['grossWeight']?.toString() ?? '',
      netWeight: json['netWeight']?.toString() ?? '',
      pieces: json['pieces']?.toString() ?? '',
      size: json['size']?.toString() ?? '',
      imageUrl: json['imageUrl']?.toString() ?? '',
      inStock: json['inStock'] != false,
      stockQuantity: (json['stockQuantity'] as num?)?.toInt(),
      isFeatured: json['isFeatured'] == true,
      isNew: json['isNew'] == true,
      isSale: json['isSale'] == true,
      rating: (json['rating'] as num?)?.toDouble() ?? 0,
      availableSlots: (json['availableSlots'] is List)
          ? (json['availableSlots'] as List).map((e) => e.toString()).toList()
          : const [],
      isFallback: json['isFallback'] == true,
    );
  }
}
