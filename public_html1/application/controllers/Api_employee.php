<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Api_employee extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
        $this->load->model('employee_model');
        $this->load->model('email_model');
        $this->load->helper('jwt');
        
        // Load dependencies similar to Employee controller
        // We might not need all helpers, but custom_fields is used in Employee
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

        // 2. Check Permissions (Only Super Admin (1) and Admin (2) can create)
        if (!in_array($requester_role, [1, 2])) {
            $this->output->set_status_header(403)
                ->set_output(json_encode(['status' => false, 'message' => 'Access Denied. Only Admins can register employees.']));
            return;
        }

        // 3. Get Input Data
        // Handle JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            // Fallback to standard POST for multipart/form-data
            $input = $this->input->post();
        }
        
        // Merge input into $_POST for form_validation library to work
        if (!empty($input)) {
            $_POST = array_merge($_POST, $input);
        }

        // 4. Validate Data
        // Common rules
        $this->form_validation->set_rules('name', 'Name', 'trim|required');
        $this->form_validation->set_rules('role_id', 'Role', 'trim|required|numeric');
        $this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email|is_unique[login_credential.username]'); // Username is email usually
        $this->form_validation->set_rules('mobileno', 'Mobile No', 'trim|required');
        $this->form_validation->set_rules('designation_id', 'Designation', 'trim|required|numeric');
        $this->form_validation->set_rules('department_id', 'Department', 'trim|required|numeric');
        $this->form_validation->set_rules('joining_date', 'Joining Date', 'trim|required');
        $this->form_validation->set_rules('password', 'Password', 'trim|required|min_length[4]');
        $this->form_validation->set_rules('gender', 'Gender', 'trim|required'); // sex in db
        
        // Branch validation
        if ($requester_role == 1) { // Super Admin must provide branch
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

        // 5. Prepare Data for Model
        // The model expects specific keys. We need to map our API keys to Model keys.
        $branch_id = ($requester_role == 1) ? $input['branch_id'] : $requester_branch;
        
        // Check strict role permission (Admin can't create Super Admin)
        if ($requester_role == 2 && $input['role_id'] == 1) {
             $this->output->set_status_header(403)
                ->set_output(json_encode(['status' => false, 'message' => 'Admins cannot create Super Admins.']));
            return;
        }
        
        // Data mapping for Employee_model::save()
        // Note: Model expects 'sex' but API uses 'gender' for better naming
        // Model expects 'user_role' but API uses 'role_id'
        $data = array(
            'name' => $input['name'],
            'sex' => $input['gender'],
            'religion' => isset($input['religion']) ? $input['religion'] : '',
            'blood_group' => isset($input['blood_group']) ? $input['blood_group'] : '',
            'birthday' => isset($input['birthday']) ? $input['birthday'] : '',
            'mobile_no' => $input['mobileno'],
            'present_address' => isset($input['present_address']) ? $input['present_address'] : '',
            'permanent_address' => isset($input['permanent_address']) ? $input['permanent_address'] : '',
            'designation_id' => $input['designation_id'],
            'department_id' => $input['department_id'],
            'joining_date' => $input['joining_date'],
            'qualification' => isset($input['qualification']) ? $input['qualification'] : '',
            'experience_details' => isset($input['experience_details']) ? $input['experience_details'] : '',
            'total_experience' => isset($input['total_experience']) ? $input['total_experience'] : '',
            'email' => $input['email'],
            'facebook' => isset($input['facebook']) ? $input['facebook'] : '',
            'linkedin' => isset($input['linkedin']) ? $input['linkedin'] : '',
            'twitter' => isset($input['twitter']) ? $input['twitter'] : '',
            'username' => $input['email'], // Use email as username by default
            'user_role' => $input['role_id'],
            'password' => $input['password'],
            'chkskipped' => 1 // Skip bank details for API for now
        );

        // Hack: The model calls $this->application_model->get_branch_id() which usually gets from session.
        // Since we are stateless, we might need to manually set it or ensure the model handles passed branch_id.
        // Looking at Employee_model::save():
        // 'branch_id' => $this->application_model->get_branch_id(),
        // We cannot easily inject branch_id into the model without modifying it or simulating session.
        // However, we can trick it by setting the config or session strictly for this request.
        // Or better: Re-implement just the insert logic here to avoid messing with session state?
        // Re-implementing is safer for API stability.
        
        /* 
           RE-IMPLEMENTATION of user creation to avoid session dependency in Model 
        */
        
        $inser_data1 = array(
            'branch_id' => $branch_id,
            'name' => $data['name'],
            'sex' => $data['sex'],
            'religion' => $data['religion'],
            'blood_group' => $data['blood_group'],
            'birthday' => !empty($data['birthday']) ? date("Y-m-d", strtotime($data['birthday'])) : null,
            'mobileno' => $data['mobile_no'],
            'present_address' => $data['present_address'],
            'permanent_address' => $data['permanent_address'],
            'photo' => 'defualt.png', // Default photo
            'designation' => $data['designation_id'],
            'department' => $data['department_id'],
            'joining_date' => date("Y-m-d", strtotime($data['joining_date'])),
            'qualification' => $data['qualification'],
            'experience_details' => $data['experience_details'],
            'total_experience' => $data['total_experience'],
            'email' => $data['email'],
            'facebook_url' => $data['facebook'],
            'linkedin_url' => $data['linkedin'],
            'twitter_url' => $data['twitter'],
        );
        
        // Random staff ID
        $this->load->helper('string'); // Load string helper if needed for random
        // app_generate_hash() is a custom helper function, assuming it's available.
        // If not, use random string.
        if (function_exists('app_generate_hash')) {
             $inser_data1['staff_id'] = substr(app_generate_hash(), 3, 7);
        } else {
             $inser_data1['staff_id'] =  substr(hash('sha256', mt_rand() . microtime()), 0, 7);
        }

        $this->db->insert('staff', $inser_data1);
        $employeeID = $this->db->insert_id();

        // Credentials
        $inser_data2 = array(
            'username' => $data['username'],
            'role' => $data['user_role'],
            'active' => 1,
            'user_id' => $employeeID,
            'password' => $this->app_lib->pass_hashed($data['password'])
        );
        $this->db->insert('login_credential', $inser_data2);

        // Send Email (Optional, catch error to not fail response)
        try {
             // We reuse the email model logic but we need to match its expected array format
             // The model uses $post array.
             $this->email_model->sentStaffRegisteredAccount($data);
        } catch (Exception $e) {
            // Log error but continue
        }

        $this->output->set_status_header(200)
            ->set_output(json_encode([
                'status' => true,
                'message' => 'Employee created successfully',
                'staff_id' => $employeeID,
                'user_id' => $employeeID
            ]));
    }
}
