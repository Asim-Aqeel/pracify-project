<?php
require_once 'database.php';
require_once 'session.php';

class Auth {
    private $db;
    private $session;
    
    public function __construct() {
        $this->db = new Database();
        $this->session = new Session();
    }
    
    // Register new user
    public function register($data) {
        // Check if user exists
        $this->db->query("SELECT id FROM users WHERE email = :email OR username = :username");
        $this->db->bind(':email', $data['email']);
        $this->db->bind(':username', $data['username']);
        
        if ($this->db->single()) {
            return ['success' => false, 'message' => 'Email or username already exists'];
        }
        
        // Generate referral code
        $referral_code = $this->generateReferralCode();
        
        // Handle referral
        $referred_by_id = null;
        if (!empty($data['referred_by'])) {
            $referred_by_id = $this->getUserIdByReferralCode($data['referred_by']);
        }
        
        // Insert user
        $this->db->query("INSERT INTO users (username, email, password, user_type, full_name, phone, city, country, referral_code, referred_by) 
                         VALUES (:username, :email, :password, :user_type, :full_name, :phone, :city, :country, :referral_code, :referred_by)");
        
        $this->db->bind(':username', $data['username']);
        $this->db->bind(':email', $data['email']);
        $this->db->bind(':password', password_hash($data['password'], PASSWORD_DEFAULT));
        $this->db->bind(':user_type', $data['user_type']);
        $this->db->bind(':full_name', $data['full_name']);
        $this->db->bind(':phone', $data['phone']);
        $this->db->bind(':city', $data['city']);
        $this->db->bind(':country', $data['country']);
        $this->db->bind(':referral_code', $referral_code);
        $this->db->bind(':referred_by', $referred_by_id);
        
        if ($this->db->execute()) {
            $user_id = $this->db->lastInsertId();
            
            // Handle referral bonus
            if ($referred_by_id) {
                $this->processReferral($referred_by_id, $user_id);
            }
            
            // Auto login after registration
            $this->login($data['email'], $data['password']);
            
            return ['success' => true, 'message' => 'Registration successful!'];
        }
        
        return ['success' => false, 'message' => 'Registration failed'];
    }
    
    // Login user
    public function login($email, $password) {
        $this->db->query("SELECT * FROM users WHERE email = :email AND status = 'active'");
        $this->db->bind(':email', $email);
        $user = $this->db->single();
        
        if ($user && password_verify($password, $user['password'])) {
            // Set session
            $this->session->set('user_id', $user['id']);
            $this->session->set('username', $user['username']);
            $this->session->set('user_type', $user['user_type']);
            $this->session->set('full_name', $user['full_name']);
            $this->session->set('profile_pic', $user['profile_picture']);
            
            // Update last login
            $this->db->query("UPDATE users SET last_login = NOW() WHERE id = :id");
            $this->db->bind(':id', $user['id']);
            $this->db->execute();
            
            // Redirect based on user type
            return ['success' => true, 'user_type' => $user['user_type']];
        }
        
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    // Logout user
    public function logout() {
        $this->session->destroy();
        return true;
    }
    
    // Check if user is logged in
    public function isLoggedIn() {
        return $this->session->get('user_id') !== null;
    }
    
    // Get current user
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) return null;
        
        $user_id = $this->session->get('user_id');
        $this->db->query("SELECT * FROM users WHERE id = :id");
        $this->db->bind(':id', $user_id);
        return $this->db->single();
    }
    
    // Generate referral code
    private function generateReferralCode() {
        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code = '';
        
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $characters[rand(0, strlen($characters) - 1)];
            }
            
            // Check if code exists
            $this->db->query("SELECT id FROM users WHERE referral_code = :code");
            $this->db->bind(':code', $code);
        } while ($this->db->single());
        
        return $code;
    }
    
    // Process referral bonus
    private function processReferral($referrer_id, $referred_id) {
        // Add referral record
        $this->db->query("INSERT INTO referrals (referrer_id, referred_id, referral_code, reward_type, reward_amount, conversion_type) 
                         VALUES (:referrer_id, :referred_id, :code, 'wallet_credit', :bonus, 'signup')");
        
        $this->db->bind(':referrer_id', $referrer_id);
        $this->db->bind(':referred_id', $referred_id);
        $this->db->bind(':code', $this->getReferralCode($referrer_id));
        $this->db->bind(':bonus', REFERRAL_BONUS);
        $this->db->execute();
        
        // Update referrer's wallet
        $this->db->query("UPDATE users SET balance = balance + :bonus WHERE id = :id");
        $this->db->bind(':bonus', REFERRAL_BONUS);
        $this->db->bind(':id', $referrer_id);
        $this->db->execute();
        
        // Send notification to referrer
        $this->sendNotification($referrer_id, 'Referral Bonus', 'You earned PKR ' . REFERRAL_BONUS . ' for referring a new user!', 'payment');
    }
    
    // Get referral code for user
    public function getReferralCode($user_id) {
        $this->db->query("SELECT referral_code FROM users WHERE id = :id");
        $this->db->bind(':id', $user_id);
        $result = $this->db->single();
        return $result['referral_code'] ?? null;
    }
    
    // Get user ID by referral code
    private function getUserIdByReferralCode($referral_code) {
        $this->db->query("SELECT id FROM users WHERE referral_code = :code");
        $this->db->bind(':code', $referral_code);
        $result = $this->db->single();
        return $result['id'] ?? null;
    }
    
    // Send notification
    public function sendNotification($user_id, $title, $message, $type = 'system') {
        $this->db->query("INSERT INTO notifications (user_id, title, message, type) 
                         VALUES (:user_id, :title, :message, :type)");
        $this->db->bind(':user_id', $user_id);
        $this->db->bind(':title', $title);
        $this->db->bind(':message', $message);
        $this->db->bind(':type', $type);
        return $this->db->execute();
    }
}

// Initialize Auth
$auth = new Auth();
?>