class DashboardData {
  final StudentData student;
  final AttendanceData attendance;
  final FeesData fees;
  final List<HomeworkData> homework;

  DashboardData({
    required this.student,
    required this.attendance,
    required this.fees,
    required this.homework,
  });

  factory DashboardData.fromJson(Map<String, dynamic> json) {
    return DashboardData(
      student: StudentData.fromJson(json['student']),
      attendance: AttendanceData.fromJson(json['attendance']),
      fees: FeesData.fromJson(json['fees']),
      homework: (json['homework'] as List)
          .map((e) => HomeworkData.fromJson(e))
          .toList(),
    );
  }
}

class StudentData {
  final String id;
  final String fullname;
  final String className;
  final String sectionName;
  final String photo;

  StudentData({
    required this.id,
    required this.fullname,
    required this.className,
    required this.sectionName,
    required this.photo,
  });

  factory StudentData.fromJson(Map<String, dynamic> json) {
    return StudentData(
      id: json['id'] ?? '',
      fullname: json['fullname'] ?? '',
      className: json['class_name'] ?? '',
      sectionName: json['section_name'] ?? '',
      photo: json['photo'] ?? '',
    );
  }
}

class AttendanceData {
  final int present;
  final int absent;
  final int late;
  final int halfDay;
  final String percentage;

  AttendanceData({
    required this.present,
    required this.absent,
    required this.late,
    required this.halfDay,
    required this.percentage,
  });

  factory AttendanceData.fromJson(Map<String, dynamic> json) {
    return AttendanceData(
      present: json['present'] ?? 0,
      absent: json['absent'] ?? 0,
      late: json['late'] ?? 0,
      halfDay: json['half_day'] ?? 0,
      percentage: json['percentage'] ?? '0',
    );
  }
}

class FeesData {
  final String percentage;
  final num totalAmount;
  final num totalPaid;
  final num totalDiscount;
  final num totalDue;

  FeesData({
    required this.percentage,
    required this.totalAmount,
    required this.totalPaid,
    required this.totalDiscount,
    required this.totalDue,
  });

  factory FeesData.fromJson(Map<String, dynamic> json) {
    return FeesData(
      percentage: json['percentage'] ?? '0',
      totalAmount: json['total_amount'] ?? 0,
      totalPaid: json['total_paid'] ?? 0,
      totalDiscount: json['total_discount'] ?? 0,
      totalDue: json['total_due'] ?? 0,
    );
  }
}

class HomeworkData {
  final String id;
  final String subjectName;
  final String dateOfHomework;
  final String dateOfSubmission;
  final String description;

  HomeworkData({
    required this.id,
    required this.subjectName,
    required this.dateOfHomework,
    required this.dateOfSubmission,
    required this.description,
  });

  factory HomeworkData.fromJson(Map<String, dynamic> json) {
    return HomeworkData(
      id: json['id'] ?? '',
      subjectName: json['subject_name'] ?? '',
      dateOfHomework: json['date_of_homework'] ?? '',
      dateOfSubmission: json['date_of_submission'] ?? '',
      description: json['description'] ?? '',
    );
  }
}
