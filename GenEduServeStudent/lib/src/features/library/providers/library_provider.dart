import 'package:flutter/material.dart';
import '../../../../src/services/api_service.dart';
import '../../../../src/core/constants/api_constants.dart';

class LibraryProvider with ChangeNotifier {
  final ApiService _apiService = ApiService();

  List<Map<String, dynamic>> _bookList = [];
  List<Map<String, dynamic>> _issuedBooks = [];
  bool _isLoading = false;
  String? _error;

  List<Map<String, dynamic>> get bookList => _bookList;
  List<Map<String, dynamic>> get issuedBooks => _issuedBooks;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> loadBookList(String studentId) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiService.get(
        ApiConstants.parentBookList,
        queryParameters: {'student_id': studentId},
      );

      if (response.data['status'] == true) {
        _bookList = List<Map<String, dynamic>>.from(response.data['data']);
      } else {
        _error = response.data['message'] ?? 'Failed to load book list';
      }
    } catch (e) {
      _error = 'Error loading book list: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> loadIssuedBooks(String studentId) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiService.get(
        ApiConstants.parentBookIssued,
        queryParameters: {'student_id': studentId},
      );

      if (response.data['status'] == true) {
        _issuedBooks = List<Map<String, dynamic>>.from(response.data['data']);
      } else {
        _error = response.data['message'] ?? 'Failed to load issued books';
      }
    } catch (e) {
      _error = 'Error loading issued books: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
