import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../providers/library_provider.dart';

class IssuedBooksScreen extends StatefulWidget {
  final String studentId;

  const IssuedBooksScreen({super.key, required this.studentId});

  @override
  State<IssuedBooksScreen> createState() => _IssuedBooksScreenState();
}

class _IssuedBooksScreenState extends State<IssuedBooksScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        Provider.of<LibraryProvider>(
          context,
          listen: false,
        ).loadIssuedBooks(widget.studentId);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Issued Books')),
      body: Consumer<LibraryProvider>(
        builder: (context, provider, _) {
          if (provider.isLoading) {
            return const Center(child: CircularProgressIndicator());
          }

          if (provider.error != null) {
            return Center(child: Text(provider.error!));
          }

          if (provider.issuedBooks.isEmpty) {
            return const Center(child: Text('No issued books.'));
          }

          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: provider.issuedBooks.length,
            itemBuilder: (context, index) {
              final book = provider.issuedBooks[index];
              return Card(
                child: ListTile(
                  leading: const Icon(Icons.book),
                  title: Text(book['title'] ?? ''),
                  subtitle: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Issued: ${book['date_of_issue']}'),
                      Text('Expiry: ${book['date_of_expiry']}'),
                    ],
                  ),
                  trailing: book['status'] == "0"
                      ? const Text(
                          'Not Returned',
                          style: TextStyle(color: Colors.red),
                        )
                      : const Text(
                          'Returned',
                          style: TextStyle(color: Colors.green),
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
