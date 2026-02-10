class UserModel {
  final String userId;
  final String name;
  final String email;
  final String mobileNo;
  final String photo;
  final String role;
  final String roleId;
  final String branchId;
  final String sessionId;
  final String? enrollId;
  final String? studentId;

  UserModel({
    required this.userId,
    required this.name,
    required this.email,
    required this.mobileNo,
    required this.photo,
    required this.role,
    required this.roleId,
    required this.branchId,
    required this.sessionId,
    this.enrollId,
    this.studentId,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      userId: json['user_id'] ?? '',
      name: json['name'] ?? '',
      email: json['email'] ?? '',
      mobileNo: json['mobile_no'] ?? '',
      photo: json['photo'] ?? '',
      role: json['role'] ?? '',
      roleId: json['role_id'] ?? '',
      branchId: json['branch_id'] ?? '',
      sessionId: json['session_id'] ?? '',
      enrollId: json['enroll_id'],
      studentId: json['student_id'],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'user_id': userId,
      'name': name,
      'email': email,
      'mobile_no': mobileNo,
      'photo': photo,
      'role': role,
      'role_id': roleId,
      'branch_id': branchId,
      'session_id': sessionId,
      'enroll_id': enrollId,
      'student_id': studentId,
    };
  }
}
