import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../providers/library_provider.dart';

class LibraryBookListScreen extends StatefulWidget {
  final String studentId;

  const LibraryBookListScreen({super.key, required this.studentId});

  @override
  State<LibraryBookListScreen> createState() => _LibraryBookListScreenState();
}

class _LibraryBookListScreenState extends State<LibraryBookListScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        Provider.of<LibraryProvider>(
          context,
          listen: false,
        ).loadBookList(widget.studentId);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Library Books')),
      body: Consumer<LibraryProvider>(
        builder: (context, provider, _) {
          if (provider.isLoading) {
            return const Center(child: CircularProgressIndicator());
          }

          if (provider.error != null) {
            return Center(child: Text(provider.error!));
          }

          if (provider.bookList.isEmpty) {
            return const Center(child: Text('No books found.'));
          }

          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: provider.bookList.length,
            itemBuilder: (context, index) {
              final book = provider.bookList[index];
              return Card(
                elevation: 2,
                margin: const EdgeInsets.only(bottom: 16),
                child: Padding(
                  padding: const EdgeInsets.all(8.0),
                  child: Row(
                    children: [
                      Container(
                        width: 60,
                        height: 90,
                        color: Colors.grey[300],
                        child: book['cover_url'] != null
                            ? Image.network(
                                book['cover_url'],
                                fit: BoxFit.cover,
                                errorBuilder: (c, e, s) =>
                                    const Icon(Icons.book),
                              )
                            : const Icon(Icons.book),
                      ),
                      const SizedBox(width: 16),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              book['title'] ?? '',
                              style: Theme.of(context).textTheme.titleMedium
                                  ?.copyWith(fontWeight: FontWeight.bold),
                            ),
                            Text('Author: ${book['author']}'),
                            Text('ISBN: ${book['isbn_no']}'),
                            Text('Stock: ${book['total_stock']}'),
                          ],
                        ),
                      ),
                    ],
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
