const Map<String, String> categoryLabels = {
  'clinic': 'Klinik',
  'hospital': 'Rumah sakit',
  'barbershop': 'Barbershop',
  'salon': 'Salon',
  'campus': 'Layanan kampus',
  'government': 'Layanan publik',
  'bank': 'Bank',
  'other': 'Lainnya',
};

String categoryLabel(String category) => categoryLabels[category] ?? category;