<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Api_parent extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
        $this->load->model('parents_model');
        $this->load->model('student_model');
        $this->load->model('attendance_model');
        $this->load->model('homework_model');
        $this->load->model('userrole_model');
        $this->load->model('dashboard_model');
        $this->load->helper('jwt');
    }

    private function _verify_token()
    {
        $headers = $this->input->request_headers();
        $token = null;

        if (isset($headers['Authorization'])) {
            $headers['Authorization'] = trim($headers['Authorization']);
            if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
                $token = $matches[1];
            }
        }

        if (!$token) {
            $this->output->set_status_header(401)
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'Authorization header is missing']))
                ->_display();
            exit;
        }

        $decoded = validate_jwt_token($token);
        if (!$decoded) {
            $this->output->set_status_header(401)
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'Invalid or expired token']))
                ->_display();
            exit;
        }

        return $decoded;
    }

    public function create()
    {
        $this->output->set_content_type('application/json');

        // 1. Verify Token
        $token_data = $this->_verify_token();
        $requester_role = $token_data['role_id'];
        $requester_branch = $token_data['branch_id'];

        if (!in_array($requester_role, [1, 2])) {
            $this->output->set_status_header(403)
                ->set_output(json_encode(['status' => false, 'message' => 'Access Denied']));
            return;
        }

        // 2. Get Input
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $this->input->post();
        }
        if (!empty($input)) {
            $_POST = array_merge($_POST, $input);
        }

        // 3. Validation
        $this->form_validation->set_rules('name', 'Name', 'trim|required');
        $this->form_validation->set_rules('relation', 'Relation', 'trim|required');
        $this->form_validation->set_rules('mobileno', 'Mobile No', 'trim|required');
        $this->form_validation->set_rules('occupation', 'Occupation', 'trim|required');
        $this->form_validation->set_rules('username', 'Username', 'trim|required|is_unique[login_credential.username]');
        $this->form_validation->set_rules('password', 'Password', 'trim|required|min_length[4]');
        
        if ($requester_role == 1) {
            $this->form_validation->set_rules('branch_id', 'Branch', 'trim|required|numeric');
        }

        if ($this->form_validation->run() == FALSE) {
            $this->output->set_status_header(400)
                ->set_output(json_encode([
                    'status' => false,
                    'message' => 'Validation Error',
                    'errors' => $this->form_validation->error_array()
                ]));
            return;
        }

        $branch_id = ($requester_role == 1) ? $input['branch_id'] : $requester_branch;

        // 4. Save
        $this->db->trans_start();

        $arrayParent = array(
            'name' => $input['name'],
            'relation' => $input['relation'],
            'occupation' => $input['occupation'],
            'income' => isset($input['income']) ? $input['income'] : 0,
            'education' => isset($input['education']) ? $input['education'] : '',
            'email' => isset($input['email']) ? $input['email'] : '',
            'mobileno' => $input['mobileno'],
            'address' => isset($input['address']) ? $input['address'] : '',
            'city' => isset($input['city']) ? $input['city'] : '',
            'state' => isset($input['state']) ? $input['state'] : '',
            'branch_id' => $branch_id,
            'photo' => 'defualt.png',
        );
        $this->db->insert('parent', $arrayParent);
        $parentID = $this->db->insert_id();

        $parent_credential = array(
            'username' => $input['username'],
            'role' => 6,
            'user_id' => $parentID,
            'active' => 1,
            'password' => $this->app_lib->pass_hashed($input['password']),
        );
        $this->db->insert('login_credential', $parent_credential);

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            $this->output->set_status_header(500)
                ->set_output(json_encode(['status' => false, 'message' => 'Database Transaction Error']));
        } else {
            $this->output->set_status_header(200)
                ->set_output(json_encode([
                    'status' => true,
                    'message' => 'Parent created successfully',
                    'parent_id' => $parentID
                ]));
        }
    }

    /**
     * Get My Children
     * 
     * Retrives a list of children associated with the logged-in parent.
     * 
     * @return JSON
     */
    public function my_children()
    {
        try {
            log_message('error', 'Api_parent: my_children called');
            $this->output->set_content_type('application/json');
            
            // 1. Verify Token
            $token_data = $this->_verify_token();
            log_message('error', 'Api_parent: token verified. User ID: ' . (isset($token_data['user_id']) ? $token_data['user_id'] : 'unset'));
            
            // Check if user is a parent (Role 6)
            if ($token_data['role_id'] != 6) {
                 $this->output->set_status_header(403)
                    ->set_output(json_encode(['status' => false, 'message' => 'Access Denied: Only parents can access this API']));
                return;
            }

            $parent_id = $token_data['user_id'];
            
            // 2. Fetch Children
            log_message('error', 'Api_parent: Fetching children for parent_id ' . $parent_id);
            if (!isset($this->parents_model)) {
                log_message('error', 'Api_parent: parents_model is not set!');
                throw new Exception("parents_model is not loaded");
            }

            $children = $this->parents_model->childsResult($parent_id);
            log_message('error', 'Api_parent: Children fetched. Count: ' . (is_array($children) ? count($children) : 'not array'));
            
            if (empty($children)) {
                 $this->output->set_output(json_encode(['status' => true, 'data' => [], 'message' => 'No children found']));
                 return;
            }

            // 3. Format Data (Image URLs)
            $formatted_children = [];
            foreach ($children as $child) {
                if (!function_exists('get_image_url')) {
                     log_message('error', 'Api_parent: get_image_url function does not exist');
                     throw new Exception("get_image_url helper function missing");
                }
                $child['photo'] = get_image_url('student', $child['photo']);
                $formatted_children[] = $child;
            }
            
            log_message('error', 'Api_parent: Sending successful response');

            $this->output->set_output(json_encode([
                'status' => true, 
                'data' => $formatted_children
            ]));
        } catch (Throwable $e) {
            log_message('error', 'Api_parent: CRASH :: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $this->output->set_status_header(500)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => false, 
                    'message' => 'Server Error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine()
                ]));
        }
    }

    /**
     * Child Dashboard
     * 
     * Retrives dashboard information (Attendance, Fees, Homework) for a specific child.
     * 
     * @param int $student_id (POST/GET)
     * @return JSON
     */
    public function dashboard()
    {
        try {
            $user_data = $this->_verify_token();
            $parent_id = $user_data['user_id']; 

            // Get student ID from request body (pushed from "My Children" selection)
            // For GET request we might need it as query param
            $student_id = $this->input->get('student_id');

            if (empty($student_id)) {
                $this->output->set_status_header(400)
                    ->set_content_type('application/json')
                    ->set_output(json_encode(['status' => false, 'message' => 'Student ID is required']))
                    ->_display();
                exit;
            }

            // Verify this student belongs to the parent
            $children = $this->parents_model->childsResult($parent_id);
            $is_valid_child = false;
            foreach ($children as $child) {
                if ($child['id'] == $student_id) {
                    $is_valid_child = true;
                    break;
                }
            }

            if (!$is_valid_child) {
                $this->output->set_status_header(403)
                    ->set_content_type('application/json')
                    ->set_output(json_encode(['status' => false, 'message' => 'Unauthorized access to this student']))
                    ->_display();
                exit;
            }

            $session_id = get_session_id();
            
            // 1. Fee Progress
            $fee_percentage = $this->student_model->getFeeProgress($student_id);
            $fee_summary = $this->_get_fee_summary($student_id, $session_id); // Keep the detailed summary

            // 2. Attendance Summary (Present, Absent, Late, Half Day)
            $attendance_summary = $this->_get_attendance_summary($student_id, $session_id);

            // 3. Recent Homework (Last 5)
            // Need class_id and section_id for homework
            $student_details_enroll = $this->_get_student_details($student_id); // Use the new private method
                
            $recent_homework = [];
            if ($student_details_enroll) {
                $recent_homework = $this->_get_recent_homework($student_details_enroll['class_id'], $student_details_enroll['section_id'], $session_id);
            }

            // 4. Other Dashboard Metrics (Matching View)
            $book_issued = $this->dashboard_model->getMonthlyBookIssued($student_id);
            $get_monthly_payment = $this->dashboard_model->getMonthlyPayment($student_id);
            $get_monthly_attachments = $this->dashboard_model->get_monthly_attachments($student_id, $student_details_enroll['branch_id']);
            
            // Count events for the last month
            $this->db->from('event');
            $this->db->where('start_date BETWEEN DATE_SUB(CURDATE() ,INTERVAL 1 MONTH) AND CURDATE() AND branch_id = "'. $student_details_enroll['branch_id'] .'"');
            $events_count = $this->db->get()->num_rows();


            // Fetch full student details for the dashboard display
            $student_full_details = null;
            foreach ($children as $child) { // Re-use children data to get full details
                if ($child['id'] == $student_id) {
                    $student_full_details = $child;
                    $student_full_details['photo'] = get_image_url('student', $student_full_details['photo']);
                    break;
                }
            }

            $dashboard_data = [
                'student' => $student_full_details,
                'homework' => $recent_homework,
                'attendance' => $attendance_summary,
                'fees' => $fee_summary,
                'stats' => [
                    'monthly_book_issued' => $book_issued,
                    'monthly_payment' => $get_monthly_payment,
                    'monthly_attachments' => $get_monthly_attachments,
                    'monthly_events' => $events_count
                ],
                'charts' => [
                    'annual_fee_summary' => $this->dashboard_model->annualFeessummaryCharts($student_details_enroll['branch_id'], $student_id),
                    'annual_attendance_overview' => $this->dashboard_model->getStudentAttendance($student_id)
                ]
            ];

            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => true,
                    'data' => $dashboard_data
                ]));
        } catch (Throwable $e) {
            log_message('error', 'Api_parent: DASHBOARD CRASH :: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $this->output->set_status_header(500)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => false, 
                    'message' => 'Dashboard Error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine()
                ]));
        }
    }

    /**
     * Get Teachers List
     *
     * @param int $student_id
     * @return json
     */
    public function teachers()
    {
        try {
            $user_data = $this->_verify_token();
            $student_id = $this->input->get('student_id');

            if (!$this->_validate_parent_child($user_data['user_id'], $student_id)) {
                return;
            }

            $student_details = $this->_get_student_details($student_id);
            if (empty($student_details)) {
                $this->output->set_status_header(404)
                    ->set_content_type('application/json')
                    ->set_output(json_encode(['status' => false, 'message' => 'Student enrollment not found']))
                    ->_display();
                exit;
            }

            $branch_id = $student_details['branch_id'];
            $teachers = $this->userrole_model->getTeachersList($branch_id);
            
            // Check if app_lib is loaded
            if (!isset($this->app_lib)) {
                 $this->load->library('app_lib');
            }
            
            $school_config = $this->app_lib->getSchoolConfig($branch_id, 'teacher_mobile_visible,teacher_email_visible');
            
            // Format response
            $data = [];
            foreach($teachers as $teacher) {
                $row = [
                    'id' => $teacher->id,
                    'name' => $teacher->name,
                    'department' => $teacher->department_name,
                    'designation' => $teacher->designation_name,
                    'photo' => get_image_url('staff', $teacher->photo)
                ];

                if (isset($school_config->teacher_email_visible) && $school_config->teacher_email_visible == 1) {
                    $row['email'] = $teacher->email;
                }

                if (isset($school_config->teacher_mobile_visible) && $school_config->teacher_mobile_visible == 1) {
                    $row['mobile_no'] = $teacher->mobileno;
                }
                
                $data[] = $row;
            }

            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => true, 'data' => $data]));
        } catch (Throwable $e) {
            log_message('error', 'Api_parent: TEACHERS CRASH :: ' . $e->getMessage());
            $this->output->set_status_header(500)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => false, 
                    'message' => 'Teachers Error: ' . $e->getMessage()
                ]));
        }
    }

    /**
     * Get Subjects List
     *
     * @param int $student_id
     * @return json
     */
    public function subjects()
    {
        $user_data = $this->_verify_token();
        $student_id = $this->input->get('student_id');

        if (!$this->_validate_parent_child($user_data['user_id'], $student_id)) { // Changed from $user_data['id']
            return;
        }

        $student_details = $this->_get_student_details($student_id);
        if (empty($student_details)) {
             $this->output->set_status_header(404)
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'Student enrollment not found']))
                ->_display();
            exit;
        }

        $session_id = get_session_id();
        $this->db->select('sa.subject_id, s.name as subject_name, s.subject_code, s.subject_type, t.name as teacher_name');
        $this->db->from('subject_assign as sa');
        $this->db->join('subject as s','s.id = sa.subject_id', 'left');
        $this->db->join('staff as t','t.id = sa.teacher_id', 'left');
        $this->db->where('sa.class_id', $student_details['class_id']);
         // Should we filter by section? Usually subject assign is by class, but let's check input from view.
         // View: $this->db->where('sa.class_id', $stu['class_id']); -> It filters only by class_id.
         // However, some schools assign subjects per section. But the original view code only checks class_id.
         // Wait, Subject_model::getSubjectByClassSection takes both.
         // Let's stick to the view 'userrole/subject' logic which uses 'subject_assign' table and filters by class_id only.
        $this->db->where('sa.session_id', $session_id); // Ensure session match
        $subjects = $this->db->get()->result_array();

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'data' => $subjects]));
    }

    /**
     * Get Class Schedule
     *
     * @param int $student_id
     * @return json
     */
    public function class_schedule()
    {
        $user_data = $this->_verify_token();
        $student_id = $this->input->get('student_id');

        if (!$this->_validate_parent_child($user_data['user_id'], $student_id)) { // Changed from $user_data['id']
            return;
        }

        $student_details = $this->_get_student_details($student_id);
        if (empty($student_details)) {
             $this->output->set_status_header(404)
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'Student enrollment not found']))
                ->_display();
            exit;
        }

        $session_id = get_session_id();
        $this->db->select('t.*, s.name as subject_name, st.name as teacher_name');
        $this->db->from('timetable_class as t');
        $this->db->join('subject as s', 's.id = t.subject_id', 'left');
        $this->db->join('staff as st', 'st.id = t.teacher_id', 'left');
        $this->db->where('t.class_id', $student_details['class_id']);
        $this->db->where('t.section_id', $student_details['section_id']); // Schedule is definitely section specific
        $this->db->where('t.session_id', $session_id);
        $this->db->order_by('t.day', 'asc'); // Ordering by day is tricky string wise, but let's just dump and sort in FE or handle structure here.
        // The view groups by day. Let's return the raw list or grouped? 
        // View logic: iterates $days array.
        // Let's return raw list, sorted by time.
        $this->db->order_by('t.time_start', 'asc');
        
        $timetables = $this->db->get()->result_array();
        
        // Let's organize by day for easier frontend consumption
        $schedule = [
            'sunday' => [], 'monday' => [], 'tuesday' => [], 'wednesday' => [], 
            'thursday' => [], 'friday' => [], 'saturday' => []
        ];

        foreach($timetables as $item) {
             $day = strtolower($item['day']);
             if (isset($schedule[$day])) {
                 $schedule[$day][] = [
                     'subject_name' => $item['break'] == 1 ? 'BREAK' : $item['subject_name'],
                     'teacher_name' => $item['teacher_name'],
                     'time_start' => $item['time_start'],
                     'time_end' => $item['time_end'],
                     'class_room' => $item['class_room'],
                     'is_break' => $item['break'] == 1
                 ];
             }
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'data' => $schedule]));
    }

    /**
     * Get Attachments
     * 
     * @param int $student_id
     * @return json
     */
    public function attachments() 
    {
        $user_data = $this->_verify_token();
        $student_id = $this->input->get('student_id');

        if (!$this->_validate_parent_child($user_data['user_id'], $student_id)) {
            return;
        }

        $student_details = $this->_get_student_details($student_id);
        $student_details = $this->_get_student_details($student_id);
        if (empty($student_details)) {
             $this->output->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Student enrollment not found']));
            return;
        }

        $session_id = get_session_id();
        
        $this->db->select('a.*, t.name as type_name, s.name as subject_name, st.name as uploader_name');
        $this->db->from('attachments as a');
        $this->db->join('attachments_type as t', 't.id = a.type_id', 'left');
        $this->db->join('subject as s', 's.id = a.subject_id', 'left');
        $this->db->join('staff as st', 'st.id = a.uploader_id', 'left'); // Assuming uploader is staff
        $this->db->where('a.branch_id', $student_details['branch_id']);
        $this->db->where('a.session_id', $session_id);
        $this->db->group_start();
        $this->db->where('a.class_id', $student_details['class_id']);
        $this->db->or_where('a.class_id', 'unfiltered');
        $this->db->group_end();
        $this->db->order_by('a.id', 'desc');
        $attachments = $this->db->get()->result_array();

        $data = [];
        foreach($attachments as $row) {
            $row['file_url'] = base_url('uploads/attachments/' . $row['enc_name']); // Direct download link logic
            // Check if subject is unfiltered
            if ($row['subject_id'] == 'unfiltered') {
                $row['subject_name'] = 'All Subjects';
            }
            $data[] = $row;
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'data' => $data]));
    }

    /**
     * Get Library Books List
     * 
     * @param int $student_id
     * @return json
     */
    public function book_list()
    {
        $user_data = $this->_verify_token();
        $student_id = $this->input->get('student_id');

        if (!$this->_validate_parent_child($user_data['user_id'], $student_id)) {
            return;
        }

        $student_details = $this->_get_student_details($student_id);
        
        $this->db->select('b.*, c.name as category_name');
        $this->db->from('book as b');
        $this->db->join('book_category as c', 'c.id = b.category_id', 'left');
        $this->db->where('b.branch_id', $student_details['branch_id']);
        $this->db->order_by('b.id', 'asc');
        $books = $this->db->get()->result_array();

        $data = [];
        foreach($books as $book) {
            $book['cover_url'] = $this->application_model->get_book_cover_image($book['cover']);
            $data[] = $book;
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'data' => $data]));
    }

    /**
     * Get Issued Books
     * 
     * @param int $student_id
     * @return json
     */
    public function book_issued() 
    {
        $user_data = $this->_verify_token();
        $student_id = $this->input->get('student_id');

        if (!$this->_validate_parent_child($user_data['user_id'], $student_id)) {
            return;
        }

        // Logic from Dashboard_model::getMonthlyBookIssued but for listing
        $session_id = get_session_id();
        $this->db->select('bi.*, b.title, b.cover, b.isbn_no, b.author');
        $this->db->from('book_issues as bi');
        $this->db->join('book as b', 'b.id = bi.book_id', 'left');
        $this->db->where('bi.user_id', $student_id);
        $this->db->where('bi.role_id', 7); // Student Role
        $this->db->where('bi.session_id', $session_id);
        $this->db->order_by('bi.id', 'desc');
        $issued = $this->db->get()->result_array();

        $data = [];
        foreach($issued as $row) {
            $row['cover_url'] = $this->application_model->get_book_cover_image($row['cover']);
            $data[] = $row;
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'data' => $data]));
    }

    private function _get_fee_summary($student_id, $session_id)
    {
        // Session ID passed as argument, so it is safe.
        // But let's check if it calls anything else that queries DB.
        // It does standard CI query. Safe if $session_id is passed correctly.
        // Wait, dashboard() calls this. dashboard() calls get_session_id() AFTER verifying child.
        // In dashboard(), I moved get_session_id() up? No wait, in previous step I didn't touch dashboard().
        // Let's check dashboard() again in the next tool call properly.
        // Actually, let's fix dashboard() first.
        $this->db->select('IFNULL(SUM(gd.amount), 0) as total_amount, IFNULL(SUM(p.amount), 0) as total_paid, IFNULL(SUM(p.discount),0) as total_discount');
        $this->db->from('fee_allocation as a');
        $this->db->join('fee_groups_details as gd', 'gd.fee_groups_id = a.group_id', 'inner');
        $this->db->join('fee_payment_history as p', 'p.allocation_id = a.id and p.type_id = gd.fee_type_id', 'left');
        $this->db->where('a.student_id', $student_id);
        $this->db->where('a.session_id', $session_id);
        $result = $this->db->get()->row_array();
        
        $total_amount = floatval($result['total_amount']);
        $total_paid = floatval($result['total_paid']);
        $total_discount = floatval($result['total_discount']);
        $total_due = $total_amount - ($total_paid + $total_discount);
        
        return [
            'total_amount' => $total_amount,
            'total_paid' => $total_paid,
            'total_discount' => $total_discount,
            'total_due' => max(0, $total_due)
        ];
    }

    private function _get_attendance_summary($student_id, $session_id)
    {
        // Get Enrollment ID first
        $enroll = $this->db->select('id')->where(['student_id' => $student_id, 'session_id' => $session_id])->get('enroll')->row();
        
        if (!$enroll) {
            return ['present' => 0, 'absent' => 0, 'late' => 0, 'half_day' => 0, 'percentage' => 0];
        }
        
        $enroll_id = $enroll->id;

        $this->db->select('status, COUNT(*) as count');
        $this->db->from('student_attendance');
        $this->db->where('enroll_id', $enroll_id);
        $this->db->group_by('status');
        $query = $this->db->get();
        $results = $query->result_array();

        $summary = ['present' => 0, 'absent' => 0, 'late' => 0, 'half_day' => 0];
        $total_days = 0;

        foreach ($results as $row) {
            $count = intval($row['count']);
            $total_days += $count;
            if ($row['status'] == 'P') $summary['present'] += $count;
            if ($row['status'] == 'A') $summary['absent'] += $count;
            if ($row['status'] == 'L') $summary['late'] += $count;
            if ($row['status'] == 'HD') $summary['half_day'] += $count;
        }
        
        // Calculate Percentage
        $present_calc = $summary['present'] + $summary['late'] + $summary['half_day'];
        $summary['percentage'] = ($total_days > 0) ? number_format(($present_calc / $total_days) * 100, 2) : 0;

        return $summary;
    }

    private function _get_recent_homework($class_id, $section_id, $session_id)
    {
        $this->db->select('homework.id, homework.date_of_homework, homework.date_of_submission, homework.description, subject.name as subject_name');
        $this->db->from('homework');
        $this->db->join('subject', 'subject.id = homework.subject_id', 'left');
        $this->db->where('homework.class_id', $class_id);
        $this->db->where('homework.section_id', $section_id);
        $this->db->where('homework.session_id', $session_id);
        $this->db->where('homework.status', 1); // Published
        $this->db->order_by('homework.date_of_homework', 'DESC');
        $this->db->limit(5); // Last 5 homeworks
        $query = $this->db->get();
        return $query->result_array();
    }
    /**
     * Leave Request API
     * 
     * GET: List leaves
     * POST: Create leave request
     * 
     * @param int $student_id
     */
    public function leave_request()
    {
        $user_data = $this->_verify_token();
        $student_id = $this->input->get_post('student_id'); // Support both for this endpoint

        if (!$this->_validate_parent_child($user_data['user_id'], $student_id)) {
            return;
        }

        $method = $this->input->method();

        if ($method == 'post') {
            $this->_create_leave_request($student_id);
        } else {
            $this->load->model('leave_model');
            $where = array('la.user_id' => $student_id, 'la.role_id' => 7);
            $leavelist = $this->leave_model->getLeaveList($where);
            
            // Format for API
            $data = [];
            foreach($leavelist as $row) {
                 if (!empty($row['enc_file_name'])) {
                     $row['file_url'] = base_url('uploads/attachments/leave/' . $row['enc_file_name']);
                 }
                 $data[] = $row;
            }

            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => true, 'data' => $data]));
        }
    }

    private function _create_leave_request($student_id)
    {
        $this->form_validation->set_rules('leave_category', 'Leave Category', 'required|numeric');
        $this->form_validation->set_rules('start_date', 'Start Date', 'required'); // Expected YYYY-MM-DD
        $this->form_validation->set_rules('end_date', 'End Date', 'required');     // Expected YYYY-MM-DD
        $this->form_validation->set_rules('reason', 'Reason', 'trim');

        if ($this->form_validation->run() == FALSE) {
            $this->output->set_status_header(400)
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'Validation Error', 'errors' => $this->form_validation->error_array()]));
            return;
        }

        $student_details = $this->_get_student_details($student_id);
        
        $leave_type_id = $this->input->post('leave_category');
        $start_date = $this->input->post('start_date');
        $end_date = $this->input->post('end_date');
        $reason = $this->input->post('reason');
        
        $reason = $this->input->post('reason');
        
        $apply_date = date("Y-m-d H:i:s");
        $session_id = get_session_id();
        $datetime1 = new DateTime($start_date);
        $datetime2 = new DateTime($end_date);
        $leave_days = $datetime2->diff($datetime1)->format("%a") + 1;
        
        $orig_file_name = '';
        $enc_file_name = '';

        // File Upload
        if (isset($_FILES["attachment_file"]) && !empty($_FILES['attachment_file']['name'])) {
            $config['upload_path'] = './uploads/attachments/leave/';
            $config['allowed_types'] = "*";
            $config['max_size'] = '2024';
            $config['encrypt_name'] = true;
            $this->load->library('upload', $config);
            if ($this->upload->do_upload("attachment_file")) {
                $orig_file_name = $this->upload->data('orig_name');
                $enc_file_name = $this->upload->data('file_name');
            } else {
                 $this->output->set_status_header(400)
                    ->set_content_type('application/json')
                    ->set_output(json_encode(['status' => false, 'message' => $this->upload->display_errors()]));
                return;
            }
        }

        $arrayData = array(
            'user_id' => $student_id,
            'role_id' => 7,
            'session_id' => $session_id,
            'category_id' => $leave_type_id,
            'reason' => $reason,
            'branch_id' => $student_details['branch_id'],
            'start_date' => date("Y-m-d", strtotime($start_date)),
            'end_date' => date("Y-m-d", strtotime($end_date)),
            'leave_days' => $leave_days,
            'status' => 1, // Pending
            'orig_file_name' => $orig_file_name,
            'enc_file_name' => $enc_file_name,
            'apply_date' => $apply_date,
        );

        $this->db->insert('leave_application', $arrayData);
        
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'message' => 'Leave request submitted successfully']));
    }

    /**
     * Get Homework List
     * 
     * @param int $student_id
     * @return json
     */
    public function homework() 
    {
        $user_data = $this->_verify_token();
        $student_id = $this->input->get('student_id');

        if (!$this->_validate_parent_child($user_data['user_id'], $student_id)) {
            return;
        }

        $student_details = $this->_get_student_details($student_id);
        if (empty($student_details)) {
             $this->output->set_status_header(404)
                ->set_output(json_encode(['status' => false, 'message' => 'Student enrollment not found']));
            return;
        }

        // Logic adapted from Userrole_model::getHomeworkListDT
        $session_id = get_session_id();
        $this->db->select('homework.*, subject.name as subject_name, subject.subject_code, he.status as ev_status, he.remark as ev_remarks, he.rank');
        $this->db->from('homework');
        // Join Enroll to ensure class/section match (Though we can just use class_id/section_id from details directly)
        // Optimization: Use student_details directly
        $this->db->join('homework_evaluation as he', 'he.homework_id = homework.id and he.student_id = ' . $this->db->escape($student_id), 'left');
        $this->db->join('subject', 'subject.id = homework.subject_id', 'left');
        $this->db->join('homework_submit as hs', 'hs.homework_id = homework.id and hs.student_id = ' . $this->db->escape($student_id), 'left');
        
        $this->db->where('homework.class_id', $student_details['class_id']);
        $this->db->where('homework.section_id', $student_details['section_id']);
        $this->db->where('homework.session_id', $session_id);
        $this->db->where('homework.status', 1); // Published
        $this->db->order_by('homework.date_of_homework', 'desc');
        
        $homeworks = $this->db->get()->result_array();

        $data = [];
        foreach($homeworks as $row) {
            // Determine Status (Incomplete, Submitted, Reviewed)
            if ($row['ev_status'] == 'u' || empty($row['ev_status'])) {
                 // Check submission
                 $is_submitted = $this->db->where(['student_id' => $student_id, 'homework_id' => $row['id']])->count_all_results('homework_submit');
                 if ($is_submitted > 0) {
                     $row['status'] = 'Submitted';
                     $row['label'] = 'info';
                 } else {
                     $row['status'] = 'Pending';
                     $row['label'] = 'danger';
                 }
            } else {
                 $row['status'] = 'Evaluated';
                 $row['label'] = 'success';
            }
            
            // Clean up nulls
            $row['rank'] = $row['rank'] ?? '-';
            $row['ev_remarks'] = $row['ev_remarks'] ?? '';

            $data[] = $row;
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => true, 'data' => $data]));
    }


    // --- Private Helper Methods ---

    private function _get_student_details($student_id)
    {
        $session_id = get_session_id();
        $this->db->select('e.class_id, e.section_id, e.branch_id, e.id as enroll_id');
        $this->db->from('enroll as e');
        $this->db->where('e.student_id', $student_id);
        $this->db->where('e.session_id', $session_id);
        return $this->db->get()->row_array();
    }

    private function _validate_parent_child($parent_id, $student_id)
    {
        if (empty($student_id)) {
            $this->output->set_status_header(400)
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'Student ID is required']));
            $this->output->_display();
            exit;
        }

        // Verify this student belongs to the parent
        $children = $this->parents_model->childsResult($parent_id);
        $is_valid_child = false;
        if (!empty($children)) {
            foreach ($children as $child) {
                if ($child['id'] == $student_id) {
                    $is_valid_child = true;
                    break;
                }
            }
        }

        if (!$is_valid_child) {
            $this->output->set_status_header(403)
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'Unauthorized access to this student']));
            $this->output->_display();
            exit;
        }

        return true;
    }
}
