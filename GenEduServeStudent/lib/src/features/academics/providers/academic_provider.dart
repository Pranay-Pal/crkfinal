import 'package:flutter/material.dart';
import '../../../../src/services/api_service.dart';
import '../../../../src/core/constants/api_constants.dart';
import '../models/academic_models.dart';

class AcademicProvider with ChangeNotifier {
  final ApiService _apiService = ApiService();

  List<TeacherModel> _teachers = [];
  List<SubjectModel> _subjects = [];
  Map<String, List<dynamic>> _schedule = {}; // Simplified for now
  bool _isLoading = false;
  String? _error;

  List<TeacherModel> get teachers => _teachers;
  List<SubjectModel> get subjects => _subjects;
  Map<String, List<dynamic>> get schedule => _schedule;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> loadTeachers(String studentId) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiService.get(
        ApiConstants.parentTeachers,
        queryParameters: {'student_id': studentId},
      );

      if (response.data['status'] == true) {
        _teachers = (response.data['data'] as List)
            .map((e) => TeacherModel.fromJson(e))
            .toList();
      } else {
        _error = response.data['message'] ?? 'Failed to load teachers';
      }
    } catch (e) {
      _error = 'Error loading teachers: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> loadSubjects(String studentId) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiService.get(
        ApiConstants.parentSubjects,
        queryParameters: {'student_id': studentId},
      );

      if (response.data['status'] == true) {
        _subjects = (response.data['data'] as List)
            .map((e) => SubjectModel.fromJson(e))
            .toList();
      } else {
        _error = response.data['message'] ?? 'Failed to load subjects';
      }
    } catch (e) {
      _error = 'Error loading subjects: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> loadSchedule(String studentId) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiService.get(
        ApiConstants.parentClassSchedule,
        queryParameters: {'student_id': studentId},
      );

      if (response.data['status'] == true) {
        _schedule = Map<String, List<dynamic>>.from(response.data['data']);
      } else {
        _error = response.data['message'] ?? 'Failed to load schedule';
      }
    } catch (e) {
      _error = 'Error loading schedule: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
