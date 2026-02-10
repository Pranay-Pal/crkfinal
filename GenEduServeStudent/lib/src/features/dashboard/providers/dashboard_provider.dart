import 'package:flutter/material.dart';
import '../../../../src/services/api_service.dart';
import '../../../../src/core/constants/api_constants.dart';
import '../models/child_model.dart';
import '../models/dashboard_data_model.dart';

class DashboardProvider with ChangeNotifier {
  final ApiService _apiService = ApiService();

  List<ChildModel> _children = [];
  ChildModel? _selectedChild;
  DashboardData? _dashboardData;
  bool _isLoading = false;
  String? _error;

  List<ChildModel> get children => _children;
  ChildModel? get selectedChild => _selectedChild;
  DashboardData? get dashboardData => _dashboardData;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> loadChildren() async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiService.get(ApiConstants.parentMyChildren);
      if (response.data['status'] == true) {
        _children = (response.data['data'] as List)
            .map((e) => ChildModel.fromJson(e))
            .toList();

        if (_children.isNotEmpty) {
          _selectedChild = _children.first;
          await loadDashboardData();
        } else {
          _isLoading = false; // No children found
          notifyListeners();
        }
      } else {
        _error = response.data['message'] ?? 'Failed to load children';
        _isLoading = false;
        notifyListeners();
      }
    } catch (e) {
      _error = 'Error loading children: $e';
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> selectChild(ChildModel child) async {
    _selectedChild = child;
    await loadDashboardData();
  }

  Future<void> loadDashboardData() async {
    if (_selectedChild == null) return;

    _isLoading = true;
    _error = null;
    notifyListeners(); // Notify to show loading state

    try {
      // According to doc: GET or POST /api_parent/dashboard
      // Parameters: student_id (int)
      // I'll use GET with query param or POST. The doc says "GET or POST".
      // I will try GET with query params first as it's standard for fetching data.
      final response = await _apiService.get(
        ApiConstants.parentDashboard,
        queryParameters: {'student_id': _selectedChild!.id},
      );

      if (response.data['status'] == true) {
        _dashboardData = DashboardData.fromJson(response.data['data']);
      } else {
        _error = response.data['message'] ?? 'Failed to load dashboard data';
      }
    } catch (e) {
      _error = 'Error loading dashboard: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
