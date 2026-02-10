class ChildModel {
  final String id;
  final String photo;
  final String fullname;
  final String className;
  final String sectionName;

  ChildModel({
    required this.id,
    required this.photo,
    required this.fullname,
    required this.className,
    required this.sectionName,
  });

  factory ChildModel.fromJson(Map<String, dynamic> json) {
    return ChildModel(
      id: json['id'] ?? '',
      photo: json['photo'] ?? '',
      fullname: json['fullname'] ?? '',
      className: json['class_name'] ?? '',
      sectionName: json['section_name'] ?? '',
    );
  }
}
