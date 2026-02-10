class TeacherModel {
  final String id;
  final String name;
  final String department;
  final String designation;
  final String photo;
  final String subjectName;
  final String? email;
  final String? mobileNo;

  TeacherModel({
    required this.id,
    required this.name,
    required this.department,
    required this.designation,
    required this.photo,
    required this.subjectName,
    this.email,
    this.mobileNo,
  });

  factory TeacherModel.fromJson(Map<String, dynamic> json) {
    return TeacherModel(
      id: json['id'] ?? '',
      name: json['name'] ?? '',
      department: json['department'] ?? '',
      designation: json['designation'] ?? '',
      photo: json['photo'] ?? '',
      subjectName: json['subject_name'] ?? '',
      email: json['email'],
      mobileNo: json['mobile_no'],
    );
  }
}

class SubjectModel {
  final String subjectId;
  final String name;
  final String code;

  SubjectModel({
    required this.subjectId,
    required this.name,
    required this.code,
  });

  factory SubjectModel.fromJson(Map<String, dynamic> json) {
    return SubjectModel(
      subjectId: json['subject_id'] ?? '',
      name: json['name'] ?? '',
      code: json['code'] ?? '',
    );
  }
}
