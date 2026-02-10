class ApiConstants {
  // TODO: Replace with the actual domain
  static const String baseUrl = 'https://demo.geneduserve.com';

  // Auth Endpoints
  static const String login = '/api_auth/login';
  static const String forgotPassword = '/api_auth/forgot_password';
  static const String logout = '/api_auth/logout';

  // Parent Endpoints
  static const String parentMyChildren = '/api_parent/my_children';
  static const String parentDashboard = '/api_parent/dashboard';
  static const String parentTeachers = '/api_parent/teachers';
  static const String parentSubjects = '/api_parent/subjects';
  static const String parentClassSchedule =
      '/api_parent/class_schedule'; // Corrected from documentation if needed
  static const String parentAttachments = '/api_parent/attachments';
  static const String parentBookList = '/api_parent/book_list';
  static const String parentBookIssued = '/api_parent/book_issued';
  static const String parentLeaveRequest = '/api_parent/leave_request';
  static const String parentHomework = '/api_parent/homework';
}
