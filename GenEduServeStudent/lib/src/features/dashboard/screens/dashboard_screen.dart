import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../auth/providers/auth_provider.dart';
import '../providers/dashboard_provider.dart';
import '../models/child_model.dart';
import '../../academics/screens/teacher_list_screen.dart';
import '../../academics/screens/subject_list_screen.dart';
import '../../academics/screens/class_schedule_screen.dart';
import '../../homework/screens/homework_list_screen.dart';
import '../../attachments/screens/attachment_list_screen.dart';
import '../../library/screens/library_book_list_screen.dart';
import '../../library/screens/issued_books_screen.dart';
import '../../leave/screens/leave_screens.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        Provider.of<DashboardProvider>(context, listen: false).loadChildren();
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Consumer<DashboardProvider>(
          builder: (context, provider, _) {
            if (provider.children.isEmpty) {
              return const Text('Dashboard');
            }
            if (provider.children.length == 1) {
              return Text(provider.children.first.fullname);
            }
            return DropdownButton<ChildModel>(
              value: provider.selectedChild,
              dropdownColor: Theme.of(context).primaryColor,
              iconEnabledColor: Colors.white,
              style: const TextStyle(color: Colors.white, fontSize: 18),
              underline: Container(),
              onChanged: (ChildModel? newValue) {
                if (newValue != null) {
                  provider.selectChild(newValue);
                }
              },
              items: provider.children.map<DropdownMenuItem<ChildModel>>((
                ChildModel child,
              ) {
                return DropdownMenuItem<ChildModel>(
                  value: child,
                  child: Text(
                    child.fullname,
                    style: const TextStyle(color: Colors.black),
                  ),
                );
              }).toList(),
              selectedItemBuilder: (BuildContext context) {
                return provider.children.map((ChildModel child) {
                  return Text(
                    child.fullname,
                    style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.bold,
                    ),
                  );
                }).toList();
              },
            );
          },
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: () {
              Provider.of<AuthProvider>(context, listen: false).logout();
            },
          ),
        ],
      ),
      body: Consumer<DashboardProvider>(
        builder: (context, provider, child) {
          if (provider.isLoading) {
            return const Center(child: CircularProgressIndicator());
          }

          if (provider.error != null) {
            return Center(child: Text(provider.error!));
          }

          final data = provider.dashboardData;
          if (data == null) {
            return const Center(child: Text('No data available'));
          }

          return RefreshIndicator(
            onRefresh: () => provider.loadDashboardData(),
            child: SingleChildScrollView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(16.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Student Info Card
                  Card(
                    elevation: 4,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(16.0),
                      child: Row(
                        children: [
                          CircleAvatar(
                            radius: 30,
                            backgroundImage: NetworkImage(data.student.photo),
                            onBackgroundImageError: (e, s) {},
                            child: data.student.photo.isEmpty
                                ? const Icon(Icons.person)
                                : null,
                          ),
                          const SizedBox(width: 16),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                data.student.fullname,
                                style: Theme.of(context).textTheme.titleLarge,
                              ),
                              Text(
                                '${data.student.className} - ${data.student.sectionName}',
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Stats Grid
                  GridView.count(
                    crossAxisCount: 2,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    crossAxisSpacing: 16,
                    mainAxisSpacing: 16,
                    childAspectRatio: 1.5,
                    children: [
                      _buildStatCard(
                        context,
                        'Attendance',
                        '${data.attendance.percentage}%',
                        Icons.calendar_today,
                        Colors.blue,
                      ),
                      _buildStatCard(
                        context,
                        'Fees Due',
                        '${data.fees.totalDue}',
                        Icons.attach_money,
                        Colors.red,
                      ),
                    ],
                  ),
                  const SizedBox(height: 24),

                  // Features Grid
                  Text(
                    'Academics & More',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  const SizedBox(height: 16),
                  GridView.count(
                    crossAxisCount: 4,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    mainAxisSpacing: 16,
                    crossAxisSpacing: 16,
                    children: [
                      _buildFeatureIcon(
                        context,
                        'Teachers',
                        Icons.people,
                        () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) =>
                                TeacherListScreen(studentId: data.student.id),
                          ),
                        ),
                      ),
                      _buildFeatureIcon(
                        context,
                        'Subjects',
                        Icons.book,
                        () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) =>
                                SubjectListScreen(studentId: data.student.id),
                          ),
                        ),
                      ),
                      _buildFeatureIcon(
                        context,
                        'Time Table',
                        Icons.schedule,
                        () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) =>
                                ClassScheduleScreen(studentId: data.student.id),
                          ),
                        ),
                      ),
                      _buildFeatureIcon(
                        context,
                        'Homework',
                        Icons.home_work,
                        () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) =>
                                HomeworkListScreen(studentId: data.student.id),
                          ),
                        ),
                      ),
                      _buildFeatureIcon(
                        context,
                        'Downloads',
                        Icons.download,
                        () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) => AttachmentListScreen(
                              studentId: data.student.id,
                            ),
                          ),
                        ),
                      ),
                      _buildFeatureIcon(
                        context,
                        'Library',
                        Icons.local_library,
                        () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) => LibraryBookListScreen(
                              studentId: data.student.id,
                            ),
                          ),
                        ),
                      ),
                      _buildFeatureIcon(
                        context,
                        'Issued Books',
                        Icons.library_books,
                        () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) =>
                                IssuedBooksScreen(studentId: data.student.id),
                          ),
                        ),
                      ),
                      _buildFeatureIcon(
                        context,
                        'Leave',
                        Icons.time_to_leave,
                        () => Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) => LeaveRequestListScreen(
                              studentId: data.student.id,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 24),

                  // Recent Homework
                  Text(
                    'Recent Homework',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  const SizedBox(height: 8),
                  if (data.homework.isEmpty)
                    const Text('No pending homework.')
                  else
                    ListView.builder(
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      itemCount: data.homework.length,
                      itemBuilder: (context, index) {
                        final homework = data.homework[index];
                        return Card(
                          margin: const EdgeInsets.only(bottom: 8),
                          child: ListTile(
                            leading: const CircleAvatar(
                              child: Icon(Icons.book),
                            ),
                            title: Text(homework.subjectName),
                            subtitle: Text('Due: ${homework.dateOfSubmission}'),
                            trailing: const Icon(Icons.chevron_right),
                          ),
                        );
                      },
                    ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildStatCard(
    BuildContext context,
    String title,
    String value,
    IconData icon,
    Color color,
  ) {
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, size: 32, color: color),
            const SizedBox(height: 8),
            Text(
              title,
              style: const TextStyle(fontSize: 14, color: Colors.grey),
            ),
            Text(
              value,
              style: TextStyle(
                fontSize: 20,
                fontWeight: FontWeight.bold,
                color: color,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFeatureIcon(
    BuildContext context,
    String title,
    IconData icon,
    VoidCallback onTap,
  ) {
    return InkWell(
      onTap: onTap,
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          CircleAvatar(
            radius: 24,
            backgroundColor: Theme.of(
              context,
            ).primaryColor.withValues(alpha: 0.1),
            child: Icon(icon, color: Theme.of(context).primaryColor),
          ),
          const SizedBox(height: 8),
          Text(
            title,
            style: const TextStyle(fontSize: 12),
            textAlign: TextAlign.center,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }
}
