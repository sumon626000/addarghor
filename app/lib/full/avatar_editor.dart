import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';

class AvatarEditor extends StatefulWidget {
  const AvatarEditor({required this.api, super.key});
  final ApiClient api;

  @override
  State<AvatarEditor> createState() => _AvatarEditorState();
}

class _AvatarEditorState extends State<AvatarEditor> {
  late Future<Map<String, dynamic>> _image = _load();
  bool _busy = false;
  bool _failed = false;

  Future<Map<String, dynamic>> _load() =>
      widget.api.get('/api/v1/me/avatar', authenticated: true);

  Future<void> _change({bool remove = false}) async {
    setState(() {
      _busy = true;
      _failed = false;
    });
    try {
      if (remove) {
        await widget.api.send(
          'DELETE',
          '/api/v1/me/avatar',
          authenticated: true,
        );
      } else {
        final image = await ImagePicker().pickImage(
          source: ImageSource.gallery,
          maxWidth: 768,
          maxHeight: 768,
          imageQuality: 82,
        );
        if (image == null) return;
        final bytes = await image.readAsBytes();
        if (bytes.length > 2 * 1024 * 1024) throw const FormatException();
        await widget.api.send(
          'PUT',
          '/api/v1/me/avatar',
          authenticated: true,
          body: {'image': base64Encode(bytes)},
        );
      }
      if (mounted) setState(() => _image = _load());
    } on Exception {
      if (mounted) setState(() => _failed = true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.fullAvatar)),
      body: ListView(
        padding: AppSpace.padding,
        children: [
          FutureBuilder(
            future: _image,
            builder: (context, snapshot) {
              if (snapshot.hasError) {
                return ErrorRetry(
                  message: l.serverUnavailable,
                  retryLabel: l.retry,
                  onRetry: () => setState(() => _image = _load()),
                );
              }
              if (!snapshot.hasData) {
                return SkeletonList(label: l.checkingConnection);
              }
              final data = snapshot.data!['image'] as String?;
              if (data == null) {
                return const Icon(
                  Icons.account_circle_outlined,
                  size: AppMetrics.qr,
                );
              }
              return Center(
                child: ClipOval(
                  child: Image.memory(
                    base64Decode(data),
                    width: AppMetrics.qr,
                    height: AppMetrics.qr,
                    fit: BoxFit.cover,
                  ),
                ),
              );
            },
          ),
          if (_failed) Text(l.serverUnavailable),
          AppButton(label: l.fullAvatarPick, onPressed: _busy ? null : _change),
          TextButton(
            onPressed: _busy ? null : () => _change(remove: true),
            child: Text(l.fullRemove),
          ),
        ],
      ),
    );
  }
}
