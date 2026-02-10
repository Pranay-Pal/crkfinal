import 'package:flutter/material.dart';
import '../../../../src/services/api_service.dart';
import '../../../../src/core/constants/api_constants.dart';

class HomeworkProvider with ChangeNotifier {
  final ApiService _apiService = ApiService();

  List<Map<String, dynamic>> _homeworkList =
      []; // Using Map for now or create specific model if different from Dashboard's
  bool _isLoading = false;
  String? _error;

  List<Map<String, dynamic>> get homeworkList => _homeworkList;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> loadHomework(String studentId) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiService.get(
        ApiConstants.parentHomework,
        queryParameters: {'student_id': studentId},
      );

      if (response.data['status'] == true) {
        _homeworkList = List<Map<String, dynamic>>.from(response.data['data']);
      } else {
        _error = response.data['message'] ?? 'Failed to load homework';
      }
    } catch (e) {
      _error = 'Error loading homework: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
