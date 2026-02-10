import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../providers/homework_provider.dart';

class HomeworkListScreen extends StatefulWidget {
  final String studentId;

  const HomeworkListScreen({super.key, required this.studentId});

  @override
  State<HomeworkListScreen> createState() => _HomeworkListScreenState();
}

class _HomeworkListScreenState extends State<HomeworkListScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        Provider.of<HomeworkProvider>(
          context,
          listen: false,
        ).loadHomework(widget.studentId);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Homework')),
      body: Consumer<HomeworkProvider>(
        builder: (context, provider, _) {
          if (provider.isLoading) {
            return const Center(child: CircularProgressIndicator());
          }

          if (provider.error != null) {
            return Center(child: Text(provider.error!));
          }

          if (provider.homeworkList.isEmpty) {
            return const Center(child: Text('No homework found.'));
          }

          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: provider.homeworkList.length,
            itemBuilder: (context, index) {
              final item = provider.homeworkList[index];
              final status = item['status'] ?? 'Pending';
              final labelColor = item['label'] == 'danger'
                  ? Colors.red
                  : Colors.green;

              return Card(
                margin: const EdgeInsets.only(bottom: 16),
                child: ListTile(
                  title: Text(item['subject_name'] ?? ''),
                  subtitle: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Assigned: ${item['date_of_homework']}'),
                      Text('Submission: ${item['date_of_submission']}'),
                    ],
                  ),
                  trailing: Chip(
                    label: Text(
                      status,
                      style: const TextStyle(color: Colors.white),
                    ),
                    backgroundColor: labelColor,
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
