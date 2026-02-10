import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../providers/attachment_provider.dart';

class AttachmentListScreen extends StatefulWidget {
  final String studentId;

  const AttachmentListScreen({super.key, required this.studentId});

  @override
  State<AttachmentListScreen> createState() => _AttachmentListScreenState();
}

class _AttachmentListScreenState extends State<AttachmentListScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        Provider.of<AttachmentProvider>(
          context,
          listen: false,
        ).loadAttachments(widget.studentId);
      }
    });
  }

  Future<void> _launchUrl(String url) async {
    final Uri uri = Uri.parse(url);
    if (!await launchUrl(uri, mode: LaunchMode.externalApplication)) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(const SnackBar(content: Text('Could not open file')));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Attachments')),
      body: Consumer<AttachmentProvider>(
        builder: (context, provider, _) {
          if (provider.isLoading) {
            return const Center(child: CircularProgressIndicator());
          }

          if (provider.error != null) {
            return Center(child: Text(provider.error!));
          }

          if (provider.attachments.isEmpty) {
            return const Center(child: Text('No attachments found.'));
          }

          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: provider.attachments.length,
            itemBuilder: (context, index) {
              final item = provider.attachments[index];
              return Card(
                child: ListTile(
                  leading: const CircleAvatar(child: Icon(Icons.attach_file)),
                  title: Text(item['title'] ?? ''),
                  subtitle: Text('${item['subject_name']} • ${item['date']}'),
                  trailing: IconButton(
                    icon: const Icon(Icons.download),
                    onPressed: () {
                      if (item['file_url'] != null) {
                        _launchUrl(item['file_url']);
                      }
                    },
                  ),
                ),
              );
            },
          );
        },
      ),
    );
  }
}
