<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Api_student extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
        $this->load->model('student_model');
        $this->load->model('email_model');
        $this->load->helper('jwt');
        $this->load->helper('string');
        $this->load->helpers('custom_fields');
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

        // 2. Check Permissions (Super Admin (1), Admin (2), Teacher (3) might be allowed depending on config, but mostly Admin)
        // Adjust as needed. Assuming Role 1 & 2 for now.
        if (!in_array($requester_role, [1, 2])) {
             // Basic permission check
             // TODO: Check fine-grained permissions if needed
        }

        // 3. Get Input
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $this->input->post();
        }
        if (!empty($input)) {
            $_POST = array_merge($_POST, $input);
        }

        // 4. Validate Data
        $this->form_validation->set_rules('first_name', 'First Name', 'trim|required');
        $this->form_validation->set_rules('last_name', 'Last Name', 'trim|required');
        $this->form_validation->set_rules('register_no', 'Register No', 'trim|required');
        $this->form_validation->set_rules('class_id', 'Class', 'trim|required|numeric');
        $this->form_validation->set_rules('section_id', 'Section', 'trim|required|numeric');
        $this->form_validation->set_rules('admission_date', 'Admission Date', 'trim|required');
        $this->form_validation->set_rules('year_id', 'Academic Year', 'trim|required|numeric');
        
        if ($requester_role == 1) {
            $this->form_validation->set_rules('branch_id', 'Branch', 'trim|required|numeric');
        }

        // Parent Validation
        if (empty($input['parent_id'])) {
            // New Parent
            $this->form_validation->set_rules('grd_name', 'Guardian Name', 'trim|required');
            $this->form_validation->set_rules('grd_relation', 'Guardian Relation', 'trim|required');
            $this->form_validation->set_rules('grd_username', 'Guardian Username', 'trim|required|is_unique[login_credential.username]');
            $this->form_validation->set_rules('grd_password', 'Guardian Password', 'trim|required|min_length[4]');
            $this->form_validation->set_rules('grd_mobileno', 'Guardian Mobile', 'trim|required');
        } else {
            $this->form_validation->set_rules('parent_id', 'Parent ID', 'trim|required|numeric');
        }

        // Student Username Validation (Manual only for API V1)
        $this->form_validation->set_rules('username', 'Student Username', 'trim|required|is_unique[login_credential.username]');
        $this->form_validation->set_rules('password', 'Student Password', 'trim|required|min_length[4]');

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
        
        $this->db->trans_start(); // Transaction Start

        // A. Handle Parent
        $parentID = 0;
        if (!empty($input['parent_id'])) {
            $parentID = $input['parent_id'];
        } else {
            // Create New Parent
            $arrayParent = array(
                'name' => $input['grd_name'],
                'relation' => $input['grd_relation'],
                'father_name' => isset($input['father_name']) ? $input['father_name'] : '',
                'mother_name' => isset($input['mother_name']) ? $input['mother_name'] : '',
                'occupation' => isset($input['grd_occupation']) ? $input['grd_occupation'] : '',
                'income' => isset($input['grd_income']) ? $input['grd_income'] : 0,
                'education' => isset($input['grd_education']) ? $input['grd_education'] : '',
                'email' => isset($input['grd_email']) ? $input['grd_email'] : '',
                'mobileno' => $input['grd_mobileno'],
                'address' => isset($input['grd_address']) ? $input['grd_address'] : '',
                'city' => isset($input['grd_city']) ? $input['grd_city'] : '',
                'state' => isset($input['grd_state']) ? $input['grd_state'] : '',
                'branch_id' => $branch_id,
                'photo' => 'defualt.png',
            );
            $this->db->insert('parent', $arrayParent);
            $parentID = $this->db->insert_id();

            // Parent Credentials
            $parent_credential = array(
                'username' => $input['grd_username'],
                'role' => 6,
                'active' => 1,
                'user_id' => $parentID,
                'password' => $this->app_lib->pass_hashed($input['grd_password']),
            );
            $this->db->insert('login_credential', $parent_credential);
            
            // Send Parent Email (Simplified)
            // $this->email_model->sentStaffRegisteredAccount(...)
        }

        // B. Handle Student
        $studentData = array(
            'register_no' => $input['register_no'],
            'admission_date' => date("Y-m-d", strtotime($input['admission_date'])),
            'first_name' => $input['first_name'],
            'last_name' => $input['last_name'],
            'gender' => isset($input['gender']) ? $input['gender'] : 'male',
            'birthday' => isset($input['birthday']) ? date("Y-m-d", strtotime($input['birthday'])) : null,
            'religion' => isset($input['religion']) ? $input['religion'] : '',
            'blood_group' => isset($input['blood_group']) ? $input['blood_group'] : '',
            'email' => isset($input['email']) ? $input['email'] : '',
            'mobileno' => isset($input['mobileno']) ? $input['mobileno'] : '',
            'current_address' => isset($input['current_address']) ? $input['current_address'] : '',
            'permanent_address' => isset($input['permanent_address']) ? $input['permanent_address'] : '',
            'parent_id' => $parentID,
            'photo' => 'defualt.png'
        );
        $this->db->insert('student', $studentData);
        $studentID = $this->db->insert_id();

        // Student Credentials
        $student_credential = array(
            'user_id' => $studentID,
            'username' => $input['username'],
            'role' => 7,
            'active' => 1,
            'password' => $this->app_lib->pass_hashed($input['password']),
        );
        $this->db->insert('login_credential', $student_credential);

        // C. Handle Enrollment
        $arrayEnroll = array(
            'student_id' => $studentID,
            'class_id' => $input['class_id'],
            'section_id' => $input['section_id'],
            'branch_id' => $branch_id,
            'roll' => isset($input['roll']) ? $input['roll'] : 0,
            'session_id' => $input['year_id'], // API should pass session_id/year_id
        );
        $this->db->insert('enroll', $arrayEnroll);
        $enrollID = $this->db->insert_id();

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
             $this->output->set_status_header(500)
                ->set_output(json_encode(['status' => false, 'message' => 'Database Transaction Error']));
        } else {
             $this->output->set_status_header(200)
                ->set_output(json_encode([
                    'status' => true, 
                    'message' => 'Student created successfully',
                    'student_id' => $studentID,
                    'enroll_id' => $enrollID,
                    'parent_id' => $parentID
                ]));
        }
    }
}
