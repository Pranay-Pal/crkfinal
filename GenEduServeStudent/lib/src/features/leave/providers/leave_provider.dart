import 'package:flutter/material.dart';
import '../../../../src/services/api_service.dart';
import '../../../../src/core/constants/api_constants.dart';

class LeaveProvider with ChangeNotifier {
  final ApiService _apiService = ApiService();

  List<Map<String, dynamic>> _leaveList = [];
  bool _isLoading = false;
  String? _error;
  bool _isSubmitting = false;

  List<Map<String, dynamic>> get leaveList => _leaveList;
  bool get isLoading => _isLoading;
  String? get error => _error;
  bool get isSubmitting => _isSubmitting;

  Future<void> loadLeaveRequests(String studentId) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiService.get(
        ApiConstants.parentLeaveRequest,
        queryParameters: {'student_id': studentId},
      );

      if (response.data['status'] == true) {
        _leaveList = List<Map<String, dynamic>>.from(response.data['data']);
      } else {
        _error = response.data['message'] ?? 'Failed to load leave requests';
      }
    } catch (e) {
      _error = 'Error loading leave requests: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> applyLeave({
    required String studentId,
    required String leaveCategory,
    required String startDate,
    required String endDate,
    required String reason,
    // File? attachment, // TODO: Implement file upload
  }) async {
    _isSubmitting = true;
    notifyListeners();

    try {
      final response = await _apiService.post(
        ApiConstants.parentLeaveRequest,
        data: {
          'student_id': studentId,
          'leave_category': leaveCategory,
          'start_date': startDate,
          'end_date': endDate,
          'reason': reason,
        },
      );

      if (response.data['status'] == true) {
        // Reload list
        await loadLeaveRequests(studentId);
        _isSubmitting = false;
        notifyListeners();
        return true;
      } else {
        _error = response.data['message'] ?? 'Failed to apply leave';
        _isSubmitting = false;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _error = 'Error applying leave: $e';
      _isSubmitting = false;
      notifyListeners();
      return false;
    }
  }
}
