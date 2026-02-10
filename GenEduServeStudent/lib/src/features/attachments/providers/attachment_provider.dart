import 'package:flutter/material.dart';
import '../../../../src/services/api_service.dart';
import '../../../../src/core/constants/api_constants.dart';

class AttachmentProvider with ChangeNotifier {
  final ApiService _apiService = ApiService();

  List<Map<String, dynamic>> _attachments = [];
  bool _isLoading = false;
  String? _error;

  List<Map<String, dynamic>> get attachments => _attachments;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> loadAttachments(String studentId) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiService.get(
        ApiConstants.parentAttachments,
        queryParameters: {'student_id': studentId},
      );

      if (response.data['status'] == true) {
        _attachments = List<Map<String, dynamic>>.from(response.data['data']);
      } else {
        _error = response.data['message'] ?? 'Failed to load attachments';
      }
    } catch (e) {
      _error = 'Error loading attachments: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
