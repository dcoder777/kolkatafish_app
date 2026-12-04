import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../providers/auth_provider.dart';
import '../utils/toast_helper.dart';

class SavedAddressesScreen extends StatelessWidget {
  const SavedAddressesScreen({super.key});

  void _openAddressDialog(BuildContext context, {SavedAddress? existing}) {
    final formKey = GlobalKey<FormState>();
    final addressCtrl = TextEditingController(text: existing?.address ?? '');
    final cityCtrl = TextEditingController(text: existing?.city ?? 'Kolkata');
    final pincodeCtrl = TextEditingController(text: existing?.pincode ?? '');
    String label = existing?.label ?? 'Home';
    bool isDefault = existing?.isDefault ??
        context.read<AuthProvider>().addresses.isEmpty;

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (dialogCtx, setState) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Text(
            existing == null ? 'Add Delivery Address' : 'Edit Address',
            style: GoogleFonts.poppins(fontWeight: FontWeight.bold, fontSize: 17),
          ),
          content: SingleChildScrollView(
            child: Form(
              key: formKey,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Address Label',
                    style: GoogleFonts.poppins(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: Colors.grey.shade700,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    children: ['Home', 'Work', 'Other'].map((opt) {
                      final selected = label == opt;
                      return ChoiceChip(
                        label: Text(opt, style: GoogleFonts.poppins(fontSize: 12)),
                        selected: selected,
                        selectedColor:
                            const Color(0xFFF55D2C).withValues(alpha: 0.15),
                        onSelected: (_) => setState(() => label = opt),
                      );
                    }).toList(),
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: addressCtrl,
                    maxLines: 2,
                    decoration: InputDecoration(
                      labelText: 'Address (House/Flat, Street, Landmark) *',
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                    validator: (v) {
                      if (v == null || v.trim().isEmpty) {
                        return 'Enter delivery address';
                      }
                      if (v.trim().length < 5) return 'Address too short';
                      return null;
                    },
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: cityCtrl,
                    decoration: InputDecoration(
                      labelText: 'City *',
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                    validator: (v) =>
                        (v == null || v.trim().isEmpty) ? 'Enter city' : null,
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: pincodeCtrl,
                    keyboardType: TextInputType.number,
                    maxLength: 6,
                    decoration: InputDecoration(
                      labelText: 'Pincode (6 digits) *',
                      counterText: '',
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                    validator: (v) {
                      final clean = (v ?? '').replaceAll(RegExp(r'\D'), '');
                      if (clean.length != 6) return 'Enter 6-digit pincode';
                      return null;
                    },
                  ),
                  const SizedBox(height: 8),
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    value: isDefault,
                    activeColor: const Color(0xFFF55D2C),
                    title: Text(
                      'Set as default delivery address',
                      style: GoogleFonts.poppins(fontSize: 13),
                    ),
                    onChanged: (val) =>
                        setState(() => isDefault = val ?? false),
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogCtx),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              onPressed: () {
                if (!formKey.currentState!.validate()) return;
                final auth = context.read<AuthProvider>();
                if (existing == null) {
                  auth.addAddress(
                    SavedAddress(
                      id: DateTime.now().millisecondsSinceEpoch.toString(),
                      label: label,
                      address: addressCtrl.text.trim(),
                      city: cityCtrl.text.trim(),
                      pincode: pincodeCtrl.text.trim(),
                      isDefault: isDefault,
                    ),
                  );
                  showSuccessToast(context, 'Address added');
                } else {
                  auth.updateAddress(
                    existing.copyWith(
                      label: label,
                      address: addressCtrl.text.trim(),
                      city: cityCtrl.text.trim(),
                      pincode: pincodeCtrl.text.trim(),
                      isDefault: isDefault,
                    ),
                  );
                  showSuccessToast(context, 'Address updated');
                }
                Navigator.pop(dialogCtx);
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFFF55D2C),
                foregroundColor: Colors.white,
              ),
              child: Text(existing == null ? 'Save Address' : 'Update'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final addresses = auth.addresses;

    return Scaffold(
      appBar: AppBar(
        title: Text(
          'Saved Addresses',
          style: GoogleFonts.poppins(fontWeight: FontWeight.bold),
        ),
      ),
      body: addresses.isEmpty
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.location_off_outlined,
                        size: 72, color: Colors.grey.shade300),
                    const SizedBox(height: 14),
                    Text(
                      'No saved addresses yet',
                      style: GoogleFonts.poppins(
                          fontSize: 17, fontWeight: FontWeight.w600),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'Add at least 2 addresses (e.g. Home & Work) for quick selection during checkout.',
                      textAlign: TextAlign.center,
                      style: GoogleFonts.poppins(
                          fontSize: 13, color: Colors.grey.shade600),
                    ),
                    const SizedBox(height: 20),
                    ElevatedButton.icon(
                      onPressed: () => _openAddressDialog(context),
                      icon: const Icon(Icons.add_location_alt_outlined),
                      label: Text('Add Address',
                          style: GoogleFonts.poppins(fontWeight: FontWeight.w600)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFFF55D2C),
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(
                            horizontal: 20, vertical: 12),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            )
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                if (addresses.length < 2)
                  Container(
                    margin: const EdgeInsets.only(bottom: 12),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.orange.shade50,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: Colors.orange.shade200),
                    ),
                    child: Row(
                      children: [
                        Icon(Icons.info_outline,
                            size: 18, color: Colors.orange.shade800),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Tip: You can add another address (e.g. Work or Alternate) using the button below.',
                            style: GoogleFonts.poppins(
                                fontSize: 12, color: Colors.orange.shade900),
                          ),
                        ),
                      ],
                    ),
                  ),
                ...addresses.map((addr) {
                  return Card(
                    margin: const EdgeInsets.only(bottom: 12),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                      side: BorderSide(
                        color: addr.isDefault
                            ? const Color(0xFFF55D2C)
                            : Colors.grey.shade200,
                      ),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Icon(
                                addr.label == 'Work'
                                    ? Icons.work_outline
                                    : Icons.home_outlined,
                                size: 18,
                                color: const Color(0xFFF55D2C),
                              ),
                              const SizedBox(width: 8),
                              Text(
                                addr.label,
                                style: GoogleFonts.poppins(
                                  fontSize: 15,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              if (addr.isDefault) ...[
                                const SizedBox(width: 8),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                      horizontal: 8, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: const Color(0xFFF55D2C)
                                        .withValues(alpha: 0.12),
                                    borderRadius: BorderRadius.circular(6),
                                  ),
                                  child: Text(
                                    'Default',
                                    style: GoogleFonts.poppins(
                                      fontSize: 10.5,
                                      fontWeight: FontWeight.w600,
                                      color: const Color(0xFFF55D2C),
                                    ),
                                  ),
                                ),
                              ],
                              const Spacer(),
                              IconButton(
                                icon: const Icon(Icons.edit_outlined, size: 19),
                                tooltip: 'Edit',
                                onPressed: () =>
                                    _openAddressDialog(context, existing: addr),
                              ),
                              IconButton(
                                icon: const Icon(Icons.delete_outline,
                                    size: 19, color: Colors.red),
                                tooltip: 'Delete',
                                onPressed: () {
                                  auth.removeAddress(addr.id);
                                  showInfoToast(context, 'Address removed');
                                },
                              ),
                            ],
                          ),
                          const SizedBox(height: 6),
                          Text(
                            '${addr.address}\n${addr.city} - ${addr.pincode}',
                            style: GoogleFonts.poppins(
                              fontSize: 13,
                              color: Colors.grey.shade700,
                              height: 1.4,
                            ),
                          ),
                          if (!addr.isDefault) ...[
                            const SizedBox(height: 8),
                            TextButton.icon(
                              onPressed: () {
                                auth.setDefaultAddress(addr.id);
                                showSuccessToast(
                                    context, '${addr.label} set as default');
                              },
                              icon: const Icon(Icons.check_circle_outline,
                                  size: 16),
                              label: Text('Set as Default',
                                  style: GoogleFonts.poppins(fontSize: 12)),
                              style: TextButton.styleFrom(
                                foregroundColor: const Color(0xFFF55D2C),
                                padding: EdgeInsets.zero,
                                minimumSize: const Size(0, 32),
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  );
                }),
              ],
            ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _openAddressDialog(context),
        backgroundColor: const Color(0xFFF55D2C),
        foregroundColor: Colors.white,
        icon: const Icon(Icons.add),
        label: Text('Add Address',
            style: GoogleFonts.poppins(fontWeight: FontWeight.w600)),
      ),
    );
  }
}
