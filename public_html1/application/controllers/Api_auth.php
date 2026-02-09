<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Api_auth extends Authentication_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
        $this->load->helper('jwt');
    }

    public function login()
    {
        $this->output->set_content_type('application/json');

        if ($this->input->server('REQUEST_METHOD') !== 'POST') {
             $this->output->set_output(json_encode([
                'status' => false,
                'message' => 'Invalid Request Method'
            ]));
            return;
        }

        // Get Input Data
        $input_data = file_get_contents('php://input');
        $request = json_decode($input_data, true);
        
        if (json_last_error() === JSON_ERROR_NONE && !empty($request)) {
            $email = isset($request['email']) ? $request['email'] : '';
            $password = isset($request['password']) ? $request['password'] : '';
        } else {
            $email = $this->input->post('email');
            $password = $this->input->post('password');
        }

        if (empty($email) || empty($password)) {
             $this->output->set_output(json_encode([
                'status' => false,
                'message' => 'Email and Password are required'
            ]));
            return;
        }

        $login_credential = $this->authentication_model->login_credential($email, $password);
        
        if ($login_credential) {
            if ($login_credential->active) {
                // Get Global Settings for default session and language
                $getConfig = $this->db->select('translation,session_id')->get_where('global_settings', array('id' => 1))->row();
                $language = $getConfig->translation;
                $sessionID = $getConfig->session_id;

                $getUser = $this->authentication_model->getUserNameByRoleID($login_credential->role, $login_credential->user_id);
                
                // SAAS Check
                if($this->app_lib->isExistingAddon('saas')) {
                    if ($login_credential->role != 1) {
                         $schoolSettings = $this->db->select('id,translation')->where(array('id' => $getUser['branch_id'], 'status' => 1))->get('branch')->row();
                         if (empty($schoolSettings)) {
                             $this->output->set_output(json_encode(['status' => false, 'message' => translate('inactive_school')]));
                             return;
                         }
                    }
                    if ($login_credential->role != 1) {
                         // Update language based on school settings
                         if(isset($schoolSettings->translation)){
                            $language = $schoolSettings->translation;
                         }
                    }
                }

                $userType = '';
                $enrollID = '';

                if ($login_credential->role == 6) {
                    $userType = 'parent';
                    $getParentLoginStatus = $this->authentication_model->getParentLoginStatus($getUser['branch_id']);
                    if ($getParentLoginStatus == 0) {
                         $this->output->set_output(json_encode(['status' => false, 'message' => translate('parent_login_has_been_disabled')]));
                         return;
                    }
                } elseif($login_credential->role == 7) {
                    $userType = 'student';
                    $studentID = $getUser['id'];
                    $getStudentLoginStatus = $this->authentication_model->getStudentLoginStatus($getUser['branch_id']);
                    if ($getStudentLoginStatus == 0) {
                        $this->output->set_output(json_encode(['status' => false, 'message' => translate('student_login_has_been_disabled')]));
                        return;
                    }
                    
                    // Logic to get correct session for student
                     $studentSession = $this->application_model->getEnrollID($studentID, $sessionID);
                     if (is_array($studentSession)) {
                        $enrollID = $studentSession['id'];
                        $sessionID = $studentSession['session_id'];
                     } else {
                        $enrollID = $studentSession;
                     }
                } else {
                    $userType = 'staff';
                }

                $photoUrl = get_image_url($userType, isset($getUser['photo']) ? $getUser['photo'] : 'defualt.png');

                // Update Last Login and Log
                $this->db->update('login_credential', array('last_login' => date('Y-m-d H:i:s')), array('id' => $login_credential->id));
                $this->authentication_model->loginLog($login_credential->user_id, $login_credential->role, $getUser['branch_id']);
                
                // Generate JWT Token
                $tokenData = array(
                    'user_id'       => $login_credential->user_id,
                    'role_id'       => $login_credential->role,
                    'branch_id'     => $getUser['branch_id'],
                    'session_id'    => $sessionID,
                    'role'          => $userType,
                    'student_id'    => ($userType == 'student' ? $getUser['id'] : null),
                    'enroll_id'     => ($userType == 'student' ? $enrollID : null)
                );
                $token = generate_jwt_token($tokenData);

                // Construct Response
                $responseData = [
                    'status' => true,
                    'message' => 'Login Successful',
                    'token' => $token,
                    'data' => [
                        'user_id' => $login_credential->user_id,
                        'name' => isset($getUser['name']) ? $getUser['name'] : '',
                        'email' => isset($getUser['email']) ? $getUser['email'] : '',
                        'mobile_no' => isset($getUser['mobileno']) ? $getUser['mobileno'] : '',
                        'photo' => $photoUrl,
                        'role' => $userType,
                        'role_id' => $login_credential->role,
                        'branch_id' => $getUser['branch_id'],
                        'session_id' => $sessionID,
                    ]
                ];
                
                if($userType == 'student') {
                    $responseData['data']['enroll_id'] = $enrollID;
                    $responseData['data']['student_id'] = $getUser['id'];
                }

                $this->output->set_output(json_encode($responseData));

            } else {
                $this->output->set_output(json_encode(['status' => false, 'message' => translate('inactive_account')]));
            }
        } else {
            $this->output->set_output(json_encode(['status' => false, 'message' => translate('username_password_incorrect')]));
        }
    }

    public function logout()
    {
        $this->session->sess_destroy();
        $this->output->set_content_type('application/json')
                     ->set_output(json_encode(['status' => true, 'message' => 'Logged out successfully']));
    }

    public function forgot_password()
    {
        $this->output->set_content_type('application/json');
        
        if ($this->input->server('REQUEST_METHOD') !== 'POST') {
             $this->output->set_output(json_encode([
                'status' => false,
                'message' => 'Invalid Request Method'
            ]));
            return;
        }

        // Get Input Data
        $input_data = file_get_contents('php://input');
        $request = json_decode($input_data, true);
        
        if (json_last_error() === JSON_ERROR_NONE && !empty($request)) {
            $username = isset($request['username']) ? $request['username'] : '';
        } else {
            $username = $this->input->post('username');
        }

        if (empty($username)) {
             $this->output->set_output(json_encode([
                'status' => false,
                'message' => 'Username/Email is required'
            ]));
            return;
        }

        $res = $this->authentication_model->lose_password($username);
        if ($res == true) {
            $this->output->set_output(json_encode([
                'status' => true,
                'message' => 'Password reset link sent to your email'
            ]));
        } else {
             $this->output->set_output(json_encode([
                'status' => false,
                'message' => 'Username/Email not found'
            ]));
        }
    }
}
