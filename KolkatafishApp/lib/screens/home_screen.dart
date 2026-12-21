import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../providers/cart_provider.dart';
import '../providers/notification_provider.dart';
import '../widgets/app_logo.dart';
import '../widgets/hero_banner.dart';
import '../widgets/trust_badges.dart';
import '../widgets/home_products.dart';
import '../data/sea_categories.dart';
import 'shop_tab.dart';
import 'about_tab.dart';
import 'cart_tab.dart';
import 'profile_tab.dart';
import 'contact_tab.dart';
import 'search_screen.dart';
import 'category_screen.dart';
import 'notifications_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> with WidgetsBindingObserver {
  int _navIndex = 0;
  final GlobalKey<HomeProductsState> _homeProductsKey =
      GlobalKey<HomeProductsState>();
  final List<GlobalKey<NavigatorState>> _navKeys = List.generate(
    5,
    (_) => GlobalKey<NavigatorState>(),
  );

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && mounted) {
      context.read<NotificationProvider>().reloadFromPrefs();
    }
  }

  void _onNavTap(int index) {
    if (index == _navIndex) {
      // Pop to the root of the already-selected tab
      _navKeys[index].currentState?.popUntil((route) => route.isFirst);
    } else {
      setState(() => _navIndex = index);
    }
  }

  AppBar _buildTabAppBar(BuildContext tabContext) {
    return AppBar(
      leading: IconButton(
        tooltip: 'Notifications',
        icon: Consumer<NotificationProvider>(
          builder: (_, notifier, __) {
            final unread = notifier.unreadCount;
            return Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.notifications_outlined),
                if (unread > 0)
                  Positioned(
                    right: -6,
                    top: -4,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 4,
                        vertical: 1,
                      ),
                      constraints: const BoxConstraints(
                        minWidth: 16,
                        minHeight: 16,
                      ),
                      decoration: const BoxDecoration(
                        color: Colors.red,
                        shape: BoxShape.circle,
                      ),
                      child: Center(
                        child: Text(
                          unread > 99 ? '99+' : '$unread',
                          style: GoogleFonts.poppins(
                            fontSize: 9,
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            height: 1,
                          ),
                        ),
                      ),
                    ),
                  ),
              ],
            );
          },
        ),
        onPressed: () => Navigator.push(
          tabContext,
          MaterialPageRoute(builder: (_) => const NotificationsScreen()),
        ),
      ),
      title: const AppLogo(),
      actions: [
        IconButton(
          icon: const Icon(Icons.search),
          onPressed: () => Navigator.push(
            tabContext,
            MaterialPageRoute(builder: (_) => const SearchScreen()),
          ),
        ),
      ],
    );
  }

  Widget _buildTabNavigator(int index, Widget child) {
    return Navigator(
      key: _navKeys[index],
      onGenerateRoute: (_) => MaterialPageRoute(
        builder: (tabContext) => index == 0
            ? Builder(
                builder: (innerCtx) => Scaffold(
                  appBar: _buildTabAppBar(innerCtx),
                  body: _buildHomeContent(innerCtx),
                ),
              )
            : Scaffold(
                appBar: _buildTabAppBar(tabContext),
                body: child,
              ),
      ),
    );
  }

  Widget _buildAppBarTitle() {
    switch (_navIndex) {
      case 1:
        return Text('Customer Support',
            style: GoogleFonts.poppins(fontWeight: FontWeight.bold, fontSize: 18));
      case 2:
        return Text('Shop Products',
            style: GoogleFonts.poppins(fontWeight: FontWeight.bold, fontSize: 18));
      case 3:
        return Text('My Cart',
            style: GoogleFonts.poppins(fontWeight: FontWeight.bold, fontSize: 18));
      case 4:
        return Text('My Profile',
            style: GoogleFonts.poppins(fontWeight: FontWeight.bold, fontSize: 18));
      default:
        return const AppLogo();
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (didPop) return;
        final currentNav = _navKeys[_navIndex].currentState;
        if (currentNav != null && currentNav.canPop()) {
          currentNav.pop();
          return;
        }
        if (_navIndex != 0) {
          setState(() => _navIndex = 0);
          return;
        }
        SystemNavigator.pop();
      },
      child: Scaffold(
        body: IndexedStack(
          index: _navIndex,
          children: [
            _buildTabNavigator(0, const SizedBox.shrink()),
            _buildTabNavigator(1, const ContactTab(hideAppBar: true)),
            _buildTabNavigator(2, const ShopTab()),
            _buildTabNavigator(3, const CartTab()),
            _buildTabNavigator(4, const ProfileTab()),
          ],
        ),
        bottomNavigationBar: NavigationBar(
        selectedIndex: _navIndex,
        onDestinationSelected: _onNavTap,
        animationDuration: const Duration(milliseconds: 300),
        backgroundColor: Colors.white,
        elevation: 8,
        height: 65,
        labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
        indicatorColor: const Color(0xFFF55D2C).withValues(alpha: 0.1),
        destinations: [
          const NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home_rounded, color: Color(0xFFF55D2C)),
            label: 'Home',
          ),
          const NavigationDestination(
            icon: Icon(Icons.headset_mic_outlined),
            selectedIcon: Icon(Icons.headset_mic, color: Color(0xFFF55D2C)),
            label: 'Support',
          ),
          const NavigationDestination(
            icon: Icon(Icons.shopping_bag_outlined),
            selectedIcon: Icon(Icons.shopping_bag_rounded, color: Color(0xFFF55D2C)),
            label: 'Shop',
          ),
          NavigationDestination(
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.shopping_cart_outlined),
                Positioned(
                  right: -8, top: -4,
                  child: Consumer<CartProvider>(
                    builder: (_, cart, __) => cart.cartCount > 0
                        ? Container(
                            padding: const EdgeInsets.all(4),
                            decoration: const BoxDecoration(color: Colors.red, shape: BoxShape.circle),
                            child: Text('${cart.cartCount}',
                                style: GoogleFonts.poppins(fontSize: 10, color: Colors.white, fontWeight: FontWeight.bold)),
                          )
                        : const SizedBox.shrink(),
                  ),
                ),
              ],
            ),
            selectedIcon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.shopping_cart_rounded, color: Color(0xFFF55D2C)),
                Positioned(
                  right: -8, top: -4,
                  child: Consumer<CartProvider>(
                    builder: (_, cart, __) => cart.cartCount > 0
                        ? Container(
                            padding: const EdgeInsets.all(4),
                            decoration: const BoxDecoration(color: Colors.red, shape: BoxShape.circle),
                            child: Text('${cart.cartCount}',
                                style: GoogleFonts.poppins(fontSize: 10, color: Colors.white, fontWeight: FontWeight.bold)),
                          )
                        : const SizedBox.shrink(),
                  ),
                ),
              ],
            ),
            label: 'Cart',
          ),
          const NavigationDestination(
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person_rounded, color: Color(0xFFF55D2C)),
            label: 'Profile',
          ),
        ],
      ),
      ),
    );
  }

  Future<void> _refreshHome() async {
    await _homeProductsKey.currentState?.refresh();
  }

  Widget _buildHomeContent(BuildContext context) {
    return RefreshIndicator(
      color: const Color(0xFFF55D2C),
      onRefresh: _refreshHome,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(
          parent: BouncingScrollPhysics(),
        ),
        child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const HeroBanner(),
          const SizedBox(height: 24),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Text(
              'OUR FAVOURITES',
              style: GoogleFonts.poppins(
                fontSize: 12,
                fontWeight: FontWeight.w500,
                color: Colors.grey,
                letterSpacing: 2,
              ),
            ),
          ),
          const SizedBox(height: 8),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Text(
              'Best Fresh Fish & Meat in Kolkata, Howrah',
              style: GoogleFonts.poppins(
                fontSize: 18,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
          const SizedBox(height: 4),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Text(
              'We ONLY sell 100% Fresh Water Products with 0% Storage.',
              style: GoogleFonts.poppins(fontSize: 12, color: Colors.grey),
            ),
          ),
          const SizedBox(height: 16),
          SizedBox(
            height: 100,
            child: ListView.builder(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              itemCount: seaCategories.length,
              itemBuilder: (context, index) {
                final cat = seaCategories[index];
                return Padding(
                  padding: const EdgeInsets.only(right: 12),
                  child: InkWell(
                    borderRadius: BorderRadius.circular(12),
                    onTap: () => Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => CategoryScreen(
                          categoryName: cat.name,
                          icon: cat.icon,
                          color: cat.color,
                          imageAsset: cat.imageAsset,
                        ),
                      ),
                    ),
                    child: Column(
                      children: [
                        Container(
                          width: 70,
                          height: 70,
                          decoration: BoxDecoration(
                            color: cat.color.withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(12),
                            child: cat.imageAsset != null
                                ? Image.asset(
                                    cat.imageAsset!,
                                    fit: BoxFit.cover,
                                    width: 70,
                                    height: 70,
                                  )
                                : Icon(cat.icon, color: cat.color, size: 32),
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          cat.name,
                          style: GoogleFonts.poppins(fontSize: 11),
                          textAlign: TextAlign.center,
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
          const SizedBox(height: 24),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Text(
              'Best Sea Fish, Fresh Fish & Meat Items',
              style: GoogleFonts.poppins(
                fontSize: 18,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
          const SizedBox(height: 12),
          HomeProducts(key: _homeProductsKey),
          const SizedBox(height: 16),
          Center(
            child: OutlinedButton(
              onPressed: () => _onNavTap(2),
              style: OutlinedButton.styleFrom(
                padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 12),
                side: const BorderSide(color: Color(0xFFF55D2C)),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
              ),
              child: Text(
                'LOAD MORE PRODUCTS',
                style: GoogleFonts.poppins(
                  color: const Color(0xFFF55D2C),
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ),
          const SizedBox(height: 24),
          const TrustBadges(),
          const SizedBox(height: 24),
          _buildFooter(context),
        ],
      ),
      ),
    );
  }

  Widget _buildFooter(BuildContext context) {
    return Container(
      color: Colors.grey.shade100,
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const AppLogo(height: 28),
          const SizedBox(height: 12),
          Text(
            'Disclaimer: KolkataFish is a B2C venture of Kolkata and Howrah for Online Fresh Water Fish, Sea Food Fish, Prawns, Chicken and muttons.',
            style: GoogleFonts.poppins(fontSize: 10, color: Colors.grey),
          ),
          const SizedBox(height: 16),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              _footerLink('Home', () => _onNavTap(0)),
              _footerLink('About Us', () => Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (_) => Scaffold(
                        appBar: AppBar(
                          title: Text(
                            'About KolkataFish',
                            style: GoogleFonts.poppins(fontWeight: FontWeight.bold),
                          ),
                          centerTitle: true,
                        ),
                        body: const AboutTab(),
                      ),
                    ),
                  )),
              _footerLink('Support', () => _onNavTap(1)),
              _footerLink('Shop', () => _onNavTap(2)),
            ],
          ),
          const SizedBox(height: 16),
          Center(
            child: Text(
              '© Copyright 2025 KolkataFish',
              style: GoogleFonts.poppins(fontSize: 10, color: Colors.grey),
            ),
          ),
        ],
      ),
    );
  }

  Widget _footerLink(String text, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      child: Text(
        text,
        style: GoogleFonts.poppins(
          fontSize: 11,
          color: const Color(0xFFF55D2C),
          fontWeight: FontWeight.w500,
        ),
      ),
    );
  }
}
