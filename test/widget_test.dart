import 'package:flutter_test/flutter_test.dart';
import 'package:kolkatafish/main.dart';
import 'package:kolkatafish/models/sea_product.dart';
import 'package:kolkatafish/providers/cart_provider.dart';
import 'package:kolkatafish/providers/auth_provider.dart';
import 'package:kolkatafish/providers/connectivity_provider.dart';
import 'package:kolkatafish/services/connectivity_service.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  testWidgets('App smoke test routes to LoginScreen when logged out',
      (WidgetTester tester) async {
    final connectivityService = ConnectivityService(enablePolling: false);
    final connectivityProvider =
        ConnectivityProvider(service: connectivityService);

    await tester.pumpWidget(
      MultiProvider(
        providers: [
          ChangeNotifierProvider(create: (_) => CartProvider()),
          ChangeNotifierProvider(create: (_) => AuthProvider()),
          ChangeNotifierProvider.value(value: connectivityProvider),
        ],
        child: const KolkataFishApp(),
      ),
    );
    expect(find.byType(KolkataFishApp), findsOneWidget);
    await tester.pump(const Duration(seconds: 3));
    await tester.pumpAndSettle();

    expect(find.text('Sign In to KolkataFish'), findsOneWidget);

    connectivityProvider.dispose();
  });

  test('CartProvider enforces product stockQuantity limit', () {
    final cart = CartProvider();
    const pabda = SeaProduct(
      id: '101',
      name: 'Pabda Fish',
      category: 'Fresh Water Fish',
      price: 350,
      priceUnit: 'Pack',
      inStock: true,
      stockQuantity: 2,
      shortDescription: 'Gross Weight: 500 g\nAfter Cut: 400 g',
    );

    expect(cart.addToCart(pabda), isNull);
    expect(cart.incrementQuantity(pabda), isNull);
    expect(cart.getQuantity(pabda), 2);

    // 3rd pack exceeds stockQuantity (2) -> returns clear error message
    final err = cart.incrementQuantity(pabda);
    expect(err, isNotNull);
    expect(err, contains('Only 2 pack(s)'));
    expect(cart.getQuantity(pabda), 2);
  });

  test('AuthProvider manages multiple saved addresses and defaults', () {
    final auth = AuthProvider();
    auth.addAddress(const SavedAddress(
      id: '1',
      label: 'Home',
      address: '12 Lake Road',
      city: 'Kolkata',
      pincode: '700029',
    ));
    auth.addAddress(const SavedAddress(
      id: '2',
      label: 'Work',
      address: '45 Salt Lake Sector V',
      city: 'Kolkata',
      pincode: '700091',
    ));

    expect(auth.addresses.length, 2);
    expect(auth.defaultAddress?.id, '1');

    auth.setDefaultAddress('2');
    expect(auth.defaultAddress?.id, '2');

    auth.removeAddress('2');
    expect(auth.addresses.length, 1);
    expect(auth.defaultAddress?.id, '1');
  });
}
