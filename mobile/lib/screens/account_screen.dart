import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../services/auth_state.dart';
import '../theme.dart';

class AccountScreen extends StatelessWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Akun')),
      body: ListenableBuilder(
        listenable: auth,
        builder: (context, _) => auth.isLoggedIn ? const _ProfileView() : const _AuthForm(),
      ),
    );
  }
}

class _ProfileView extends StatelessWidget {
  const _ProfileView();

  Future<void> _logout(BuildContext context) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Keluar dari akun?'),
        content: const Text('Tiket yang diambil sebagai tamu di HP ini tetap tersimpan.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      await auth.logout();
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = auth.user!;
    final textTheme = Theme.of(context).textTheme;

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              children: [
                CircleAvatar(
                  radius: 32,
                  backgroundColor: brandColor.withValues(alpha: 0.1),
                  child: Text(
                    user.initial,
                    style: const TextStyle(
                      fontSize: 26,
                      fontWeight: FontWeight.w800,
                      color: brandColor,
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                Text(user.name, style: textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800)),
                const SizedBox(height: 4),
                Text('Pelanggan', style: TextStyle(color: Colors.grey.shade600)),
              ],
            ),
          ),
        ),
        const SizedBox(height: 12),
        Card(
          child: Column(
            children: [
              ListTile(
                leading: const Icon(Icons.mail_outline),
                title: const Text('Email'),
                subtitle: Text(user.email),
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.phone_outlined),
                title: const Text('Nomor HP'),
                subtitle: Text(user.phone.isEmpty ? '-' : user.phone),
              ),
            ],
          ),
        ),
        const SizedBox(height: 20),
        OutlinedButton.icon(
          onPressed: () => _logout(context),
          icon: const Icon(Icons.logout),
          label: const Text('Keluar'),
          style: OutlinedButton.styleFrom(
            foregroundColor: Colors.red.shade700,
            minimumSize: const Size.fromHeight(48),
          ),
        ),
      ],
    );
  }
}

class _AuthForm extends StatefulWidget {
  const _AuthForm();

  @override
  State<_AuthForm> createState() => _AuthFormState();
}

class _AuthFormState extends State<_AuthForm> {
  final TextEditingController _name = TextEditingController();
  final TextEditingController _email = TextEditingController();
  final TextEditingController _phone = TextEditingController();
  final TextEditingController _password = TextEditingController();
  final TextEditingController _confirmation = TextEditingController();

  bool _register = false;
  bool _sending = false;
  bool _showPassword = false;
  Map<String, String> _errors = const {};
  String? _message;

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _phone.dispose();
    _password.dispose();
    _confirmation.dispose();
    super.dispose();
  }

  void _switchMode(bool register) {
    setState(() {
      _register = register;
      _errors = const {};
      _message = null;
    });
  }

  void _fillDemo() {
    _switchMode(false);
    _email.text = 'leeah@antriku.test';
    _password.text = 'rahasia123';
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    setState(() {
      _sending = true;
      _errors = const {};
      _message = null;
    });

    try {
      if (_register) {
        await auth.register(
          name: _name.text,
          email: _email.text,
          phone: _phone.text,
          password: _password.text,
          passwordConfirmation: _confirmation.text,
        );
      } else {
        await auth.login(_email.text, _password.text);
      }
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _errors = e.errors;
        _message = e.errors.isEmpty ? e.message : null;
      });
    } finally {
      if (mounted) {
        setState(() => _sending = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text(
          _register ? 'Buat akun pelanggan' : 'Masuk sebagai pelanggan',
          style: textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 4),
        Text(
          'Dengan akun, riwayat tiketmu tersimpan dan bisa dibuka dari HP mana saja. '
          'Tanpa akun pun kamu tetap bisa mengambil nomor sebagai tamu.',
          style: textTheme.bodySmall?.copyWith(color: Colors.grey.shade600),
        ),
        const SizedBox(height: 16),
        SegmentedButton<bool>(
          segments: const [
            ButtonSegment(value: false, label: Text('Masuk')),
            ButtonSegment(value: true, label: Text('Daftar')),
          ],
          selected: {_register},
          onSelectionChanged: (selection) => _switchMode(selection.first),
        ),
        const SizedBox(height: 16),
        if (_message != null) ...[
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.red.shade50,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Text(_message!, style: TextStyle(color: Colors.red.shade700)),
          ),
          const SizedBox(height: 12),
        ],
        if (_register) ...[
          TextField(
            controller: _name,
            textCapitalization: TextCapitalization.words,
            decoration: InputDecoration(labelText: 'Nama', errorText: _errors['name']),
          ),
          const SizedBox(height: 12),
        ],
        TextField(
          controller: _email,
          keyboardType: TextInputType.emailAddress,
          autocorrect: false,
          decoration: InputDecoration(labelText: 'Email', errorText: _errors['email']),
        ),
        const SizedBox(height: 12),
        if (_register) ...[
          TextField(
            controller: _phone,
            keyboardType: TextInputType.phone,
            decoration: InputDecoration(
              labelText: 'Nomor HP',
              hintText: '08xxxxxxxxxx',
              errorText: _errors['phone'],
            ),
          ),
          const SizedBox(height: 12),
        ],
        TextField(
          controller: _password,
          obscureText: !_showPassword,
          decoration: InputDecoration(
            labelText: 'Kata sandi',
            errorText: _errors['password'],
            suffixIcon: IconButton(
              icon: Icon(_showPassword ? Icons.visibility_off : Icons.visibility),
              onPressed: () => setState(() => _showPassword = !_showPassword),
            ),
          ),
        ),
        if (_register) ...[
          const SizedBox(height: 12),
          TextField(
            controller: _confirmation,
            obscureText: !_showPassword,
            decoration: const InputDecoration(labelText: 'Ulangi kata sandi'),
          ),
        ],
        const SizedBox(height: 20),
        FilledButton(
          onPressed: _sending ? null : _submit,
          style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(48)),
          child: Text(_sending ? 'Memproses...' : (_register ? 'Daftar' : 'Masuk')),
        ),
        if (!_register) ...[
          const SizedBox(height: 12),
          Center(
            child: ActionChip(
              avatar: const Icon(Icons.person_outline, size: 18),
              label: const Text('Pakai akun demo Leeah'),
              onPressed: _fillDemo,
            ),
          ),
        ],
      ],
    );
  }
}