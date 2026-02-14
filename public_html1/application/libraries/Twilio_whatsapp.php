<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

use Twilio\Rest\Client;

class Twilio_whatsapp
{
    private $sid;
    private $authToken;
    private $number;
    private $client;

    public function __construct()
    {
        $ci = &get_instance();
        
        // Ensure school_model is loaded
        if (!isset($ci->school_model)) {
            $ci->load->model('school_model');
        }
        
        $ci->db->where('branch_id', $ci->school_model->getBranchID());
        
        // Safe check for multi-provider column
        if ($ci->db->field_exists('sms_api_id', 'whatsapp_credential')) {
             $ci->db->where('sms_api_id', 1);
        }
        
        $twilioConfig = $ci->db->get('whatsapp_credential')->row();

        if (!empty($twilioConfig)) {
            $this->sid = $twilioConfig->field_one;
            $this->authToken = $twilioConfig->field_two;
            $this->number = $twilioConfig->field_three;
            
            // Initialize Twilio Client
            try {
                $this->client = new Client($this->sid, $this->authToken);
            } catch (Exception $e) {
                log_message('error', 'Twilio WhatsApp Init Error: ' . $e->getMessage());
            }
        }
    }

    public function send_message($to, $body)
    {
        if (empty($this->client)) {
            return false;
        }

        // Validate number format (simple check, Twilio handles the rest but usually requires E.164)
        // Prepend whatsapp: scheme
        $from = "whatsapp:" . $this->number;
        $to = "whatsapp:" . $to;

        try {
            $message = $this->client->messages->create(
                $to,
                array(
                    'from' => $from,
                    'body' => $body
                )
            );
            return $message->sid;
        } catch (Exception $e) {
            log_message('error', 'Twilio WhatsApp Send Error: ' . $e->getMessage());
            return false;
        }
    }
}
