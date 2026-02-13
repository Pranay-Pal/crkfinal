class DashboardData {
  final StudentData student;
  final AttendanceData attendance;
  final FeesData fees;
  final List<HomeworkData> homework;
  final StatsData stats;
  final ChartsData charts;

  DashboardData({
    required this.student,
    required this.attendance,
    required this.fees,
    required this.homework,
    required this.stats,
    required this.charts,
  });

  factory DashboardData.fromJson(Map<String, dynamic> json) {
    return DashboardData(
      student: StudentData.fromJson(json['student'] ?? {}),
      attendance: AttendanceData.fromJson(json['attendance'] ?? {}),
      fees: FeesData.fromJson(json['fees'] ?? {}),
      homework:
          (json['homework'] as List<dynamic>?)
              ?.map((e) => HomeworkData.fromJson(e))
              .toList() ??
          [],
      stats: StatsData.fromJson(json['stats'] ?? {}),
      charts: ChartsData.fromJson(json['charts'] ?? {}),
    );
  }
}

class StatsData {
  final int monthlyBookIssued;
  final String monthlyPayment;
  final int monthlyAttachments;
  final int monthlyEvents;

  StatsData({
    required this.monthlyBookIssued,
    required this.monthlyPayment,
    required this.monthlyAttachments,
    required this.monthlyEvents,
  });

  factory StatsData.fromJson(Map<String, dynamic> json) {
    return StatsData(
      monthlyBookIssued:
          int.tryParse(json['monthly_book_issued'].toString()) ?? 0,
      monthlyPayment: json['monthly_payment']?.toString() ?? '0.00',
      monthlyAttachments:
          int.tryParse(json['monthly_attachments'].toString()) ?? 0,
      monthlyEvents: int.tryParse(json['monthly_events'].toString()) ?? 0,
    );
  }
}

class ChartsData {
  final AnnualFeeSummary annualFeeSummary;
  final AnnualAttendanceOverview annualAttendanceOverview;

  ChartsData({
    required this.annualFeeSummary,
    required this.annualAttendanceOverview,
  });

  factory ChartsData.fromJson(Map<String, dynamic> json) {
    return ChartsData(
      annualFeeSummary: AnnualFeeSummary.fromJson(
        json['annual_fee_summary'] ?? {},
      ),
      annualAttendanceOverview: AnnualAttendanceOverview.fromJson(
        json['annual_attendance_overview'] ?? {},
      ),
    );
  }
}

class AnnualFeeSummary {
  final List<num> totalFee;
  final List<num> totalPaid;
  final List<num> totalDue;

  AnnualFeeSummary({
    required this.totalFee,
    required this.totalPaid,
    required this.totalDue,
  });

  factory AnnualFeeSummary.fromJson(Map<String, dynamic> json) {
    return AnnualFeeSummary(
      totalFee:
          (json['total_fee'] as List<dynamic>?)
              ?.map((e) => num.tryParse(e.toString()) ?? 0)
              .toList() ??
          [],
      totalPaid:
          (json['total_paid'] as List<dynamic>?)
              ?.map((e) => num.tryParse(e.toString()) ?? 0)
              .toList() ??
          [],
      totalDue:
          (json['total_due'] as List<dynamic>?)
              ?.map((e) => num.tryParse(e.toString()) ?? 0)
              .toList() ??
          [],
    );
  }
}

class AnnualAttendanceOverview {
  final List<int> totalPresent;
  final List<int> totalAbsent;
  final List<int> totalLate;

  AnnualAttendanceOverview({
    required this.totalPresent,
    required this.totalAbsent,
    required this.totalLate,
  });

  factory AnnualAttendanceOverview.fromJson(Map<String, dynamic> json) {
    return AnnualAttendanceOverview(
      totalPresent:
          (json['total_present'] as List<dynamic>?)
              ?.map((e) => int.tryParse(e.toString()) ?? 0)
              .toList() ??
          [],
      totalAbsent:
          (json['total_absent'] as List<dynamic>?)
              ?.map((e) => int.tryParse(e.toString()) ?? 0)
              .toList() ??
          [],
      totalLate:
          (json['total_late'] as List<dynamic>?)
              ?.map((e) => int.tryParse(e.toString()) ?? 0)
              .toList() ??
          [],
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
      present: int.tryParse(json['present']?.toString() ?? '0') ?? 0,
      absent: int.tryParse(json['absent']?.toString() ?? '0') ?? 0,
      late: int.tryParse(json['late']?.toString() ?? '0') ?? 0,
      halfDay: int.tryParse(json['half_day']?.toString() ?? '0') ?? 0,
      percentage: json['percentage']?.toString() ?? '0',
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
      percentage: json['percentage']?.toString() ?? '0',
      totalAmount: num.tryParse(json['total_amount']?.toString() ?? '0') ?? 0,
      totalPaid: num.tryParse(json['total_paid']?.toString() ?? '0') ?? 0,
      totalDiscount:
          num.tryParse(json['total_discount']?.toString() ?? '0') ?? 0,
      totalDue: num.tryParse(json['total_due']?.toString() ?? '0') ?? 0,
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
