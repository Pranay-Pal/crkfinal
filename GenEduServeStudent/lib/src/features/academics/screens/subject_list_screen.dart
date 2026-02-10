import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../providers/academic_provider.dart';

class SubjectListScreen extends StatefulWidget {
  final String studentId;

  const SubjectListScreen({super.key, required this.studentId});

  @override
  State<SubjectListScreen> createState() => _SubjectListScreenState();
}

class _SubjectListScreenState extends State<SubjectListScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        Provider.of<AcademicProvider>(
          context,
          listen: false,
        ).loadSubjects(widget.studentId);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Subjects')),
      body: Consumer<AcademicProvider>(
        builder: (context, provider, _) {
          if (provider.isLoading) {
            return const Center(child: CircularProgressIndicator());
          }

          if (provider.error != null) {
            return Center(child: Text(provider.error!));
          }

          if (provider.subjects.isEmpty) {
            return const Center(child: Text('No subjects found.'));
          }

          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: provider.subjects.length,
            itemBuilder: (context, index) {
              final subject = provider.subjects[index];
              return Card(
                child: ListTile(
                  leading: CircleAvatar(
                    child: Text(
                      subject.code.isNotEmpty ? subject.code[0] : 'S',
                    ),
                  ),
                  title: Text(subject.name),
                  subtitle: Text(subject.code),
                ),
              );
            },
          );
        },
      ),
    );
  }
}
