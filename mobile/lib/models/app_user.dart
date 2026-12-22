import 'package:flutter/widgets.dart';

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.email,
    required this.phone,
    required this.role,
  });

  final int id;
  final String name;
  final String email;
  final String phone;
  final String role;

  factory AppUser.fromJson(Map<String, dynamic> json) {
    final id = json['id'];

    return AppUser(
      id: id is int ? id : int.tryParse('$id') ?? 0,
      name: json['name'] as String? ?? '',
      email: json['email'] as String? ?? '',
      phone: json['phone'] as String? ?? '',
      role: json['role'] as String? ?? '',
    );
  }

  bool get isCustomer => role == 'customer';

  String get initial => name.isEmpty ? '?' : name.characters.first.toUpperCase();
}