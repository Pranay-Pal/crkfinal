import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../providers/leave_provider.dart';

class LeaveRequestListScreen extends StatefulWidget {
  final String studentId;

  const LeaveRequestListScreen({super.key, required this.studentId});

  @override
  State<LeaveRequestListScreen> createState() => _LeaveRequestListScreenState();
}

class _LeaveRequestListScreenState extends State<LeaveRequestListScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        Provider.of<LeaveProvider>(
          context,
          listen: false,
        ).loadLeaveRequests(widget.studentId);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Leave Requests'),
        actions: [
          IconButton(
            icon: const Icon(Icons.add),
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) =>
                      ApplyLeaveScreen(studentId: widget.studentId),
                ),
              );
            },
          ),
        ],
      ),
      body: Consumer<LeaveProvider>(
        builder: (context, provider, _) {
          if (provider.isLoading) {
            return const Center(child: CircularProgressIndicator());
          }

          if (provider.error != null) {
            return Center(child: Text(provider.error!));
          }

          if (provider.leaveList.isEmpty) {
            return const Center(child: Text('No leave requests.'));
          }

          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: provider.leaveList.length,
            itemBuilder: (context, index) {
              final leave = provider.leaveList[index];
              Color statusColor;
              String statusText;

              switch (leave['status'].toString()) {
                case '1':
                  statusColor = Colors.orange;
                  statusText = "Pending";
                  break;
                case '2':
                  statusColor = Colors.green;
                  statusText = "Approved";
                  break;
                case '3':
                  statusColor = Colors.red;
                  statusText = "Rejected";
                  break;
                default:
                  statusColor = Colors.grey;
                  statusText = "Unknown";
              }

              return Card(
                elevation: 2,
                margin: const EdgeInsets.only(bottom: 12),
                child: ListTile(
                  title: Text('${leave['category_name']} Leave'),
                  subtitle: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Duration: ${leave['start_date']} to ${leave['end_date']}',
                      ),
                      if (leave['reason'] != null)
                        Text('Reason: ${leave['reason']}'),
                    ],
                  ),
                  trailing: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: statusColor.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: statusColor),
                    ),
                    child: Text(
                      statusText,
                      style: TextStyle(
                        color: statusColor,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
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

class ApplyLeaveScreen extends StatefulWidget {
  final String studentId;

  const ApplyLeaveScreen({super.key, required this.studentId});

  @override
  State<ApplyLeaveScreen> createState() => _ApplyLeaveScreenState();
}

class _ApplyLeaveScreenState extends State<ApplyLeaveScreen> {
  final _formKey = GlobalKey<FormState>();
  final _reasonController = TextEditingController();
  DateTime? _startDate;
  DateTime? _endDate;
  String?
  _selectedCategory; // Hardcoded mostly as API doesn't provide list endpoint in doc

  // Hardcoded leave categories as per example "Medical"
  final Map<String, String> _categories = {
    '1': 'Medical',
    '2': 'Casual',
    '3': 'Emergency',
  };

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Apply Leave')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Form(
          key: _formKey,
          child: Column(
            children: [
              DropdownButtonFormField<String>(
                decoration: const InputDecoration(labelText: 'Leave Category'),
                items: _categories.entries.map((e) {
                  return DropdownMenuItem(value: e.key, child: Text(e.value));
                }).toList(),
                onChanged: (val) => setState(() => _selectedCategory = val),
                validator: (val) => val == null ? 'Required' : null,
              ),
              const SizedBox(height: 16),
              ListTile(
                title: Text(
                  _startDate == null
                      ? 'Start Date'
                      : _startDate.toString().split(' ')[0],
                ),
                trailing: const Icon(Icons.calendar_today),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                  side: const BorderSide(color: Colors.grey),
                ),
                onTap: () async {
                  final picked = await showDatePicker(
                    context: context,
                    initialDate: DateTime.now(),
                    firstDate: DateTime.now(),
                    lastDate: DateTime(2101),
                  );
                  if (picked != null) setState(() => _startDate = picked);
                },
              ),
              const SizedBox(height: 16),
              ListTile(
                title: Text(
                  _endDate == null
                      ? 'End Date'
                      : _endDate.toString().split(' ')[0],
                ),
                trailing: const Icon(Icons.calendar_today),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                  side: const BorderSide(color: Colors.grey),
                ),
                onTap: () async {
                  final picked = await showDatePicker(
                    context: context,
                    initialDate: _startDate ?? DateTime.now(),
                    firstDate: _startDate ?? DateTime.now(),
                    lastDate: DateTime(2101),
                  );
                  if (picked != null) setState(() => _endDate = picked);
                },
              ),
              const SizedBox(height: 16),
              TextFormField(
                controller: _reasonController,
                decoration: const InputDecoration(labelText: 'Reason'),
                maxLines: 3,
              ),
              const SizedBox(height: 24),
              Consumer<LeaveProvider>(
                builder: (context, provider, _) {
                  return ElevatedButton(
                    onPressed: provider.isSubmitting
                        ? null
                        : () async {
                            if (_formKey.currentState!.validate() &&
                                _startDate != null &&
                                _endDate != null) {
                              final success = await provider.applyLeave(
                                studentId: widget.studentId,
                                leaveCategory: _selectedCategory!,
                                startDate: _startDate.toString().split(' ')[0],
                                endDate: _endDate.toString().split(' ')[0],
                                reason: _reasonController.text,
                              );
                              if (success && context.mounted) {
                                Navigator.pop(context);
                              }
                            } else if (_startDate == null || _endDate == null) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(
                                  content: Text('Please select dates'),
                                ),
                              );
                            }
                          },
                    child: provider.isSubmitting
                        ? const CircularProgressIndicator()
                        : const Text('Apply Leave'),
                  );
                },
              ),
            ],
          ),
        ),
      ),
    );
  }
}
