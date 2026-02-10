import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../providers/academic_provider.dart';

class ClassScheduleScreen extends StatefulWidget {
  final String studentId;

  const ClassScheduleScreen({super.key, required this.studentId});

  @override
  State<ClassScheduleScreen> createState() => _ClassScheduleScreenState();
}

class _ClassScheduleScreenState extends State<ClassScheduleScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  final List<String> _days = [
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
  ];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: _days.length, vsync: this);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        Provider.of<AcademicProvider>(
          context,
          listen: false,
        ).loadSchedule(widget.studentId);
      }
    });
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Time Table'),
        bottom: TabBar(
          controller: _tabController,
          isScrollable: true,
          tabs: _days.map((day) => Tab(text: day)).toList(),
        ),
      ),
      body: Consumer<AcademicProvider>(
        builder: (context, provider, _) {
          if (provider.isLoading) {
            return const Center(child: CircularProgressIndicator());
          }

          if (provider.error != null) {
            return Center(child: Text(provider.error!));
          }

          return TabBarView(
            controller: _tabController,
            children: _days.map((day) {
              final scheduleForDay = provider.schedule[day] ?? [];
              if (scheduleForDay.isEmpty) {
                return const Center(child: Text('No classes scheduled'));
              }

              return ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: scheduleForDay.length,
                itemBuilder: (context, index) {
                  final item = scheduleForDay[index];
                  return Card(
                    child: ListTile(
                      title: Text(item['subject_name'] ?? ''),
                      subtitle: Text(
                        '${item['time_start']} - ${item['time_end']}',
                      ),
                      trailing: Text('Room: ${item['room_no']}'),
                    ),
                  );
                },
              );
            }).toList(),
          );
        },
      ),
    );
  }
}
