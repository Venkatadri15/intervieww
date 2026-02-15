<?php
// ============================================================
// DATABASE CONFIGURATION – EDIT THESE VALUES
// ============================================================
$db_host = 'localhost';
$db_name = 'interview_db';
$db_user = 'root';      // your MySQL username
$db_pass = '';          // your MySQL password

// Enable error reporting (remove in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

session_start();

// ============================================================
// SIMPLE ROUTER – handle API actions
// ============================================================
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true) ?: [];

    switch ($action) {
        case 'register':
            // ---------- REGISTER ----------
            $fullname = $input['fullname'] ?? '';
            $email = $input['email'] ?? '';
            $phone = $input['phone'] ?? '';
            $location = $input['location'] ?? '';
            $experience = $input['experience'] ?? '';
            $password = $input['password'] ?? '';

            if (empty($fullname) || empty($email) || empty($password)) {
                http_response_code(400);
                echo json_encode(['error' => 'Required fields missing']);
                exit;
            }

            // Check existing email
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                http_response_code(409);
                echo json_encode(['error' => 'Email already registered']);
                exit;
            }

            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = 'INSERT INTO users (full_name, email, phone, location, experience, password_hash)
                    VALUES (?, ?, ?, ?, ?, ?)';
            $stmt = $pdo->prepare($sql);
            $ok = $stmt->execute([$fullname, $email, $phone, $location, $experience, $password_hash]);

            if ($ok) {
                echo json_encode(['success' => true, 'user_id' => $pdo->lastInsertId()]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Registration failed']);
            }
            exit;

        case 'login':
            // ---------- LOGIN ----------
            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';

            if (empty($email) || empty($password)) {
                http_response_code(400);
                echo json_encode(['error' => 'Email and password required']);
                exit;
            }

            $stmt = $pdo->prepare('SELECT id, full_name, password_hash FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                echo json_encode(['success' => true, 'user' => ['id' => $user['id'], 'name' => $user['full_name']]]);
            } else {
                http_response_code(401);
                echo json_encode(['error' => 'Invalid credentials']);
            }
            exit;

        case 'save_interview':
            // ---------- SAVE INTERVIEW ----------
            if (!isset($_SESSION['user_id'])) {
                http_response_code(401);
                echo json_encode(['error' => 'Not authenticated']);
                exit;
            }

            $role = $input['role'] ?? '';
            $difficulty = $input['difficulty'] ?? '';
            $scores = $input['scores'] ?? [];
            $answers = $input['answers'] ?? [];

            if (empty($role) || empty($difficulty) || empty($scores) || empty($answers)) {
                http_response_code(400);
                echo json_encode(['error' => 'Incomplete interview data']);
                exit;
            }

            // Insert interview
            $sql = 'INSERT INTO interviews (user_id, role, difficulty, overall_score, intro_score, technical_score, scenario_score)
                    VALUES (?, ?, ?, ?, ?, ?, ?)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_SESSION['user_id'],
                $role,
                $difficulty,
                $scores['overall'] ?? null,
                $scores['intro'] ?? null,
                $scores['technical'] ?? null,
                $scores['scenario'] ?? null
            ]);
            $interview_id = $pdo->lastInsertId();

            // Insert answers
            $sql = 'INSERT INTO answers (interview_id, question, category, answer, time_spent, score, feedback)
                    VALUES (?, ?, ?, ?, ?, ?, ?)';
            $stmt = $pdo->prepare($sql);
            foreach ($answers as $ans) {
                $stmt->execute([
                    $interview_id,
                    $ans['question'] ?? '',
                    $ans['category'] ?? '',
                    $ans['answer'] ?? '',
                    $ans['timeSpent'] ?? null,
                    $ans['score'] ?? null,
                    $ans['feedback'] ?? null
                ]);
            }

            echo json_encode(['success' => true, 'interview_id' => $interview_id]);
            exit;

        case 'history':
            // ---------- GET HISTORY ----------
            if (!isset($_SESSION['user_id'])) {
                http_response_code(401);
                echo json_encode(['error' => 'Not authenticated']);
                exit;
            }

            $stmt = $pdo->prepare('SELECT role, difficulty, overall_score, created_at FROM interviews WHERE user_id = ? ORDER BY created_at DESC');
            $stmt->execute([$_SESSION['user_id']]);
            $history = $stmt->fetchAll();

            echo json_encode(['history' => $history]);
            exit;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
            exit;
    }
}

// ============================================================
// IF NOT AN API CALL, OUTPUT THE FULL HTML PAGE
// ============================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INTERVIEW | AI-Powered Interview Preparation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ========== PASTE THE ENTIRE CSS FROM THE ORIGINAL FILE HERE ========== */
        /* (The full CSS block is too long to display in this answer, but you must copy it from your original file) */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #667eea;
            --primary-dark: #764ba2;
            --secondary: #f093fb;
            --light: #f8f9fa;
            --dark: #343a40;
            --success: #28a745;
            --danger: #e74c3c;
            --easy: #2ecc71;
            --medium: #f39c12;
            --hard: #e74c3c;
            --warning: #ffc107;
        }

        body {
            background-color: var(--light);
            color: var(--dark);
            overflow-x: hidden;
        }

        /* Page Styles */
        .page {
            display: none;
            min-height: 100vh;
            flex-direction: column;
        }

        .page.active {
            display: flex;
        }

        /* Header & Navigation */
        header {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }

        .logo {
            display: flex;
            align-items: center;
            font-size: 28px;
            font-weight: 800;
            color: var(--primary-dark);
            text-decoration: none;
        }

        .logo i {
            color: var(--secondary);
            margin-right: 10px;
            font-size: 32px;
        }

        .auth-buttons {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-outline {
            border: 2px solid var(--primary);
            color: var(--primary);
            background: transparent;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            border: 2px solid var(--primary);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            position: relative;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        /* Profile Dropdown */
        .profile-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
            width: 250px;
            padding: 15px 0;
            z-index: 1000;
            display: none;
        }

        .profile-dropdown.active {
            display: block;
        }

        .profile-dropdown-header {
            padding: 0 20px 15px;
            border-bottom: 1px solid #eee;
            margin-bottom: 10px;
        }

        .profile-dropdown-header h3 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .profile-dropdown-header p {
            font-size: 14px;
            color: #666;
        }

        .profile-dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .profile-dropdown-item:hover {
            background: #f8f9fa;
        }

        .profile-dropdown-item i {
            width: 20px;
            color: #666;
        }

        .profile-dropdown-divider {
            height: 1px;
            background: #eee;
            margin: 8px 0;
        }

        /* Profile Page */
        .profile-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 1000px;
            padding: 40px;
            margin: 40px auto;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid #eee;
        }

        .profile-avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: bold;
        }

        .profile-info {
            flex: 1;
        }

        .profile-name {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 5px;
        }

        .profile-email {
            font-size: 18px;
            color: #666;
            margin-bottom: 15px;
        }

        .profile-stats {
            display: flex;
            gap: 30px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }

        .stat-label {
            font-size: 14px;
            color: #666;
        }

        .profile-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .profile-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .profile-actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .interview-history {
            max-height: 300px;
            overflow-y: auto;
        }

        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
        }

        .history-item:last-child {
            border-bottom: none;
        }

        .history-info h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .history-info p {
            font-size: 14px;
            color: #666;
        }

        .history-score {
            font-weight: 600;
            font-size: 18px;
        }

        .score-excellent {
            color: var(--success);
        }

        .score-good {
            color: var(--medium);
        }

        .score-fair {
            color: var(--warning);
        }

        .score-poor {
            color: var(--danger);
        }

        /* Hero Section */
        .hero {
            padding: 120px 0 80px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            text-align: center;
            flex: 1;
            display: flex;
            align-items: center;
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h1 {
            font-size: 48px;
            margin-bottom: 20px;
            font-weight: 700;
        }

        .hero p {
            font-size: 20px;
            margin-bottom: 30px;
            opacity: 0.9;
        }

        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }

        .hero .btn {
            padding: 12px 30px;
            font-size: 18px;
        }

        /* Login Page Styles */
        .login-container, .signup-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 500px;
            padding: 40px;
            margin: 40px auto;
        }

        .login-header, .signup-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h1, .signup-header h1 {
            color: var(--primary-dark);
            font-size: 32px;
            margin-bottom: 10px;
        }

        .login-header p, .signup-header p {
            color: #666;
            font-size: 16px;
        }

        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #777;
        }

        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .forgot-password {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .login-btn, .signup-btn {
            width: 100%;
            padding: 14px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }

        .login-btn:hover, .signup-btn:hover {
            background: var(--primary-dark);
        }

        .login-footer, .signup-footer {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }

        .login-footer a, .signup-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .login-footer a:hover, .signup-footer a:hover {
            text-decoration: underline;
        }

        .error-message {
            color: var(--danger);
            font-size: 14px;
            margin-top: 5px;
            display: none;
        }

        /* Search Bar */
        .search-section {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            padding: 100px 0 40px;
            text-align: center;
            color: white;
        }

        .search-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .search-title {
            font-size: 36px;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .search-subtitle {
            font-size: 18px;
            margin-bottom: 30px;
            opacity: 0.9;
        }

        .search-bar {
            position: relative;
            margin-bottom: 20px;
        }

        .search-bar input {
            width: 100%;
            padding: 18px 25px;
            border: none;
            border-radius: 50px;
            font-size: 16px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .search-bar input:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.3);
        }

        .search-bar i {
            position: absolute;
            right: 25px;
            top: 50%;
            transform: translateY(-50%);
            color: #777;
            cursor: pointer;
            font-size: 20px;
        }

        /* Difficulty Levels Section */
        .difficulty-levels {
            padding: 60px 0;
            background: white;
        }

        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-title h2 {
            font-size: 36px;
            color: var(--primary-dark);
            margin-bottom: 15px;
        }

        .section-title p {
            font-size: 18px;
            color: #666;
            max-width: 700px;
            margin: 0 auto;
        }

        .levels-container {
            display: flex;
            justify-content: space-between;
            gap: 25px;
        }

        .level {
            flex: 1;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid #e0e0e0;
        }

        .level-header {
            padding: 25px;
            text-align: center;
            color: white;
        }

        .level.easy .level-header {
            background: var(--easy);
        }

        .level.medium .level-header {
            background: var(--medium);
        }

        .level.hard .level-header {
            background: var(--hard);
        }

        .level-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .level-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .level-desc {
            font-size: 16px;
            opacity: 0.9;
        }

        .level-content {
            padding: 25px;
            height: 400px;
            overflow-y: auto;
        }

        .roles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 12px;
        }

        .role-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            border: 1px solid #e0e0e0;
            transition: all 0.2s;
        }

        .role-card:hover {
            background: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .level.easy .role-card:hover {
            border-color: var(--easy);
        }

        .level.medium .role-card:hover {
            border-color: var(--medium);
        }

        .level.hard .role-card:hover {
            border-color: var(--hard);
        }

        .role-icon {
            width: 50px;
            height: 50px;
            margin: 0 auto 10px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .level.easy .role-icon {
            background: var(--easy);
        }

        .level.medium .role-icon {
            background: var(--medium);
        }

        .level.hard .role-icon {
            background: var(--hard);
        }

        .role-name {
            font-size: 14px;
            font-weight: 600;
            color: var(--dark);
        }

        /* Role Selection Page */
        .role-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 600px;
            padding: 50px 40px;
            text-align: center;
            margin: 40px auto;
        }

        .role-header {
            margin-bottom: 40px;
        }

        .selected-role-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 25px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            background: var(--primary);
        }

        .selected-role-name {
            font-size: 36px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 10px;
        }

        .selected-role-level {
            font-size: 18px;
            color: #666;
            margin-bottom: 20px;
        }

        .role-description {
            font-size: 16px;
            color: #555;
            line-height: 1.6;
            margin-bottom: 40px;
        }

        .role-actions {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }

        .action-btn {
            padding: 14px 30px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-width: 180px;
        }

        .back-btn {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .back-btn:hover {
            background: #f8f9fa;
        }

        .interview-btn {
            background: var(--primary);
            color: white;
            border: 2px solid var(--primary);
        }

        .interview-btn:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        /* Interview Page */
        .interview-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 1000px;
            padding: 40px;
            margin: 40px auto;
        }

        .interview-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .interview-title {
            font-size: 32px;
            color: var(--primary-dark);
            margin-bottom: 10px;
        }

        .interview-subtitle {
            font-size: 18px;
            color: #666;
        }

        .interview-content {
            display: flex;
            gap: 30px;
            margin-bottom: 30px;
        }

        .video-container {
            position: relative;
            background: #f8f9fa;
            border-radius: 10px;
            overflow: hidden;
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 1;
        }

        .video-feed {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .video-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }

        .recording-indicator {
            display: flex;
            align-items: center;
            gap: 10px;
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(231, 76, 60, 0.8);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
        }

        .recording-dot {
            width: 12px;
            height: 12px;
            background: white;
            border-radius: 50%;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        /* AI Avatar Section */
        .ai-avatar-container {
            flex: 1;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 10px;
            padding: 25px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .avatar-speech-bubble {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
            position: relative;
            max-width: 90%;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            animation: fadeIn 0.5s ease-in-out;
        }

        .avatar-speech-bubble::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 10px solid transparent;
            border-right: 10px solid transparent;
            border-top: 10px solid white;
        }

        .avatar-text {
            font-size: 18px;
            color: var(--dark);
            line-height: 1.5;
            text-align: center;
        }

        .ai-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            animation: float 3s ease-in-out infinite;
        }

        .avatar-face {
            position: relative;
            width: 80px;
            height: 80px;
        }

        .avatar-eyes {
            display: flex;
            justify-content: space-between;
            padding: 0 10px;
            margin-top: 20px;
        }

        .eye {
            width: 15px;
            height: 15px;
            background: var(--primary-dark);
            border-radius: 50%;
            position: relative;
            animation: blink 4s infinite;
        }

        .avatar-mouth {
            width: 30px;
            height: 10px;
            background: var(--primary-dark);
            border-radius: 0 0 15px 15px;
            margin: 15px auto 0;
            transition: all 0.3s;
        }

        .avatar-mouth.talking {
            animation: talk 0.5s infinite alternate;
        }

        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        @keyframes blink {
            0%, 45%, 100% { height: 15px; }
            47%, 53% { height: 2px; }
        }

        @keyframes talk {
            0% { height: 5px; }
            100% { height: 10px; }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .question-container {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
        }

        .question-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .question-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .question-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--primary-dark);
        }

        .question-text {
            font-size: 18px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .question-timer {
            font-size: 16px;
            color: #666;
            text-align: right;
        }

        .interview-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
        }

        .progress-bar {
            flex: 1;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
            margin: 0 20px;
        }

        .progress {
            height: 100%;
            background: var(--primary);
            width: 0%;
            transition: width 0.3s;
        }

        .control-btn {
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .next-btn {
            background: var(--primary);
            color: white;
            border: none;
        }

        .next-btn:hover {
            background: var(--primary-dark);
        }

        .finish-btn {
            background: var(--success);
            color: white;
            border: none;
        }

        .finish-btn:hover {
            background: #218838;
        }

        .download-btn {
            background: var(--secondary);
            color: white;
            border: none;
        }

        .download-btn:hover {
            background: #e668d4;
        }

        /* Analysis Page */
        .analysis-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 1000px;
            padding: 40px;
            margin: 40px auto;
        }

        .analysis-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .analysis-title {
            font-size: 32px;
            color: var(--primary-dark);
            margin-bottom: 10px;
        }

        .analysis-subtitle {
            font-size: 18px;
            color: #666;
        }

        .analysis-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .analysis-progress {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .analysis-category {
            text-align: center;
            flex: 1;
        }

        .category-name {
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--primary-dark);
        }

        .category-score {
            font-size: 24px;
            font-weight: 700;
        }

        .analysis-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .analysis-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
        }

        .question-analysis {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e0e0e0;
        }

        .question-analysis:last-child {
            margin-bottom: 0;
            border-bottom: none;
        }

        .question-text-analysis {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }

        .user-answer {
            background: #e9ecef;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 10px;
            font-style: italic;
        }

        .analysis-feedback {
            color: #555;
            line-height: 1.5;
        }

        .strength-indicator {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }

        .strength-strong {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }

        .strength-moderate {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning);
        }

        .strength-weak {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger);
        }

        /* Footer */
        footer {
            background: var(--primary-dark);
            color: white;
            padding: 40px 0 20px;
            margin-top: auto;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 40px;
            margin-bottom: 30px;
        }

        .footer-column {
            flex: 1;
            min-width: 200px;
        }

        .footer-column h3 {
            font-size: 20px;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--secondary);
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #ccc;
            text-decoration: none;
        }

        .footer-links a:hover {
            color: var(--secondary);
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-links a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: white;
            text-decoration: none;
        }

        .social-links a:hover {
            background: var(--secondary);
        }

        .developer-info {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: #ccc;
        }

        .developer-info p {
            margin-bottom: 5px;
        }

        .developer-info a {
            color: var(--secondary);
            text-decoration: none;
        }

        /* Question Category Badge */
        .question-category {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .category-intro {
            background-color: rgba(102, 126, 234, 0.1);
            color: var(--primary);
        }

        .category-technical {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--medium);
        }

        .category-behavioral {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--easy);
        }

        .category-company {
            background-color: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
        }

        .category-scenario {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--hard);
        }

        /* Repeat Attempt Notice */
        .repeat-notice {
            background-color: rgba(255, 193, 7, 0.1);
            border: 1px solid var(--warning);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .repeat-notice i {
            color: var(--warning);
            font-size: 20px;
        }

        .repeat-notice p {
            margin: 0;
            color: #856404;
            font-weight: 500;
        }

        /* Voice Controls */
        .voice-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
        }

        .voice-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            cursor: pointer;
            transition: background 0.3s;
        }

        .voice-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Video Analysis Feedback */
        .video-analysis {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid var(--primary);
        }

        .video-analysis-title {
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--primary-dark);
        }

        .video-analysis-item {
            margin-bottom: 8px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .video-analysis-item i {
            color: var(--primary);
            margin-top: 2px;
        }

        .video-analysis-score {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .video-score-value {
            font-weight: 600;
            font-size: 18px;
            color: var(--primary-dark);
        }

        /* Humanized Feedback Styles */
        .humanized-feedback {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border-radius: 10px;
            padding: 25px;
            margin: 20px 0;
            color: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .feedback-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .feedback-header i {
            font-size: 24px;
        }

        .feedback-header h3 {
            font-size: 20px;
            margin: 0;
        }

        .feedback-content {
            line-height: 1.6;
        }

        .feedback-point {
            margin: 10px 0;
            padding-left: 10px;
            border-left: 3px solid rgba(255, 255, 255, 0.5);
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .levels-container {
                flex-direction: column;
            }
            
            .level {
                margin-bottom: 25px;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .role-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .interview-content {
                flex-direction: column;
            }
            
            .interview-controls {
                flex-direction: column;
                gap: 20px;
            }
            
            .progress-bar {
                width: 100%;
                margin: 10px 0;
            }
            
            .analysis-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .profile-content {
                grid-template-columns: 1fr;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .analysis-progress {
                flex-direction: column;
                gap: 20px;
            }
        }

        @media (max-width: 768px) {
            .section-title h2 {
                font-size: 30px;
            }
            
            .roles-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            }
            
            .search-title, .hero h1 {
                font-size: 28px;
            }
            
            .login-container, .signup-container {
                padding: 30px 20px;
            }
            
            .role-container {
                padding: 40px 25px;
            }
            
            .selected-role-name {
                font-size: 28px;
            }
            
            .selected-role-icon {
                width: 100px;
                height: 100px;
                font-size: 40px;
            }
            
            .interview-container, .analysis-container {
                padding: 30px 20px;
            }
            
            .analysis-details {
                grid-template-columns: 1fr;
            }
            
            .profile-container {
                padding: 30px 20px;
            }
            
            .profile-name {
                font-size: 28px;
            }
            
            .profile-avatar-large {
                width: 100px;
                height: 100px;
                font-size: 40px;
            }
        }
    </style>
</head>
<body>
    <!-- Landing Page -->
    <div class="page active" id="landing-page">
        <header>
            <div class="container">
                <nav class="navbar">
                    <a href="#" class="logo">
                        <i class="fas fa-comments"></i>
                        INTERVIEW
                    </a>
                    <div class="auth-buttons">
                        <a href="#" class="btn btn-outline" id="login-btn">Login</a>
                        <a href="#" class="btn btn-primary" id="signup-btn">Sign Up</a>
                    </div>
                </nav>
            </div>
        </header>

        <section class="hero">
            <div class="container">
                <div class="hero-content">
                    <h1>Ace Your IT Interviews with Confidence</h1>
                    <p>Master technical interviews with AI-powered mock interviews, humanized feedback, and personalized coaching for all IT roles and experience levels.</p>
                    <div class="hero-buttons">
                        <a href="#" class="btn btn-primary" id="hero-signup">Start Free Trial</a>
                        <a href="#" class="btn btn-outline" id="learn-more">Learn More</a>
                    </div>
                </div>
            </div>
        </section>

        <footer>
            <div class="container">
                <div class="developer-info">
                    <p>Developed with <i class="fas fa-heart" style="color: #e74c3c;"></i> by Puram Venkatadri</p>
                    <p>Email: <a href="mailto:puramvenkatadri@gmail.com">puramvenkatadri@gmail.com</a> | Phone: <a href="tel:727099308">727099308</a></p>
                    <p id="copyright-year"></p>
                </div>
            </div>
        </footer>
    </div>

    <!-- Login Page -->
    <div class="page" id="login-page">
        <header>
            <div class="container">
                <nav class="navbar">
                    <a href="#" class="logo">
                        <i class="fas fa-comments"></i>
                        INTERVIEW
                    </a>
                </nav>
            </div>
        </header>

        <div class="login-container">
            <div class="login-header">
                <h1>Welcome Back</h1>
                <p>Sign in to your account to continue</p>
            </div>
            
            <form id="login-form">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" class="form-control" placeholder="Enter your email" required>
                    <div class="error-message" id="email-error">Please enter a valid email address</div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-container">
                        <input type="password" id="password" class="form-control" placeholder="Enter your password" required>
                        <span class="toggle-password" id="toggle-password">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                    <div class="error-message" id="password-error">Password must be at least 6 characters</div>
                </div>
                
                <div class="form-footer">
                    <div class="remember-me">
                        <input type="checkbox" id="remember">
                        <label for="remember">Remember me</label>
                    </div>
                    <a href="#" class="forgot-password">Forgot password?</a>
                </div>
                
                <button type="submit" class="login-btn">Sign In</button>
                
                <div class="login-footer">
                    <p>Don't have an account? <a href="#" id="signup-link">Sign up</a></p>
                </div>
            </form>
        </div>

        <footer>
            <div class="container">
                <div class="developer-info">
                    <p>Developed with <i class="fas fa-heart" style="color: #e74c3c;"></i> by Puram Venkatadri</p>
                    <p>Email: <a href="mailto:puramvenkatadri@gmail.com">puramvenkatadri@gmail.com</a> | Phone: <a href="tel:727099308">727099308</a></p>
                    <p id="copyright-year-login"></p>
                </div>
            </div>
        </footer>
    </div>

    <!-- Signup Page -->
    <div class="page" id="signup-page">
        <header>
            <div class="container">
                <nav class="navbar">
                    <a href="#" class="logo">
                        <i class="fas fa-comments"></i>
                        INTERVIEW
                    </a>
                </nav>
            </div>
        </header>

        <div class="signup-container">
            <div class="signup-header">
                <h1>Create Your Account</h1>
                <p>Sign up to start preparing for your IT interviews</p>
            </div>
            
            <form id="signup-form">
                <div class="form-group">
                    <label for="signup-fullname">Full Name</label>
                    <input type="text" id="signup-fullname" class="form-control" placeholder="Enter your full name" required>
                    <div class="error-message" id="fullname-error">Please enter your full name</div>
                </div>
                
                <div class="form-group">
                    <label for="signup-email">Email Address</label>
                    <input type="email" id="signup-email" class="form-control" placeholder="Enter your email" required>
                    <div class="error-message" id="signup-email-error">Please enter a valid email address</div>
                </div>
                
                <div class="form-group">
                    <label for="signup-phone">Phone Number</label>
                    <input type="tel" id="signup-phone" class="form-control" placeholder="Enter your phone number">
                </div>
                
                <div class="form-group">
                    <label for="signup-location">Location</label>
                    <input type="text" id="signup-location" class="form-control" placeholder="Enter your location">
                </div>
                
                <div class="form-group">
                    <label for="signup-experience">Years of Experience</label>
                    <select id="signup-experience" class="form-control">
                        <option value="">Select your experience level</option>
                        <option value="0-1">0-1 years</option>
                        <option value="1-3">1-3 years</option>
                        <option value="3-5">3-5 years</option>
                        <option value="5-10">5-10 years</option>
                        <option value="10+">10+ years</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="signup-password">Password</label>
                    <div class="password-container">
                        <input type="password" id="signup-password" class="form-control" placeholder="Create a password" required>
                        <span class="toggle-password" id="toggle-signup-password">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                    <div class="error-message" id="signup-password-error">Password must be at least 6 characters</div>
                </div>
                
                <div class="form-group">
                    <label for="signup-confirm-password">Confirm Password</label>
                    <div class="password-container">
                        <input type="password" id="signup-confirm-password" class="form-control" placeholder="Confirm your password" required>
                        <span class="toggle-password" id="toggle-confirm-password">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                    <div class="error-message" id="confirm-password-error">Passwords do not match</div>
                </div>
                
                <div class="form-footer">
                    <div class="remember-me">
                        <input type="checkbox" id="terms" required>
                        <label for="terms">I agree to the <a href="#">Terms & Conditions</a></label>
                    </div>
                </div>
                
                <button type="submit" class="signup-btn">Create Account</button>
                
                <div class="signup-footer">
                    <p>Already have an account? <a href="#" id="login-link">Sign in</a></p>
                </div>
            </form>
        </div>

        <footer>
            <div class="container">
                <div class="developer-info">
                    <p>Developed with <i class="fas fa-heart" style="color: #e74c3c;"></i> by Puram Venkatadri</p>
                    <p>Email: <a href="mailto:puramvenkatadri@gmail.com">puramvenkatadri@gmail.com</a> | Phone: <a href="tel:727099308">727099308</a></p>
                    <p id="copyright-year-signup"></p>
                </div>
            </div>
        </footer>
    </div>

    <!-- Main App (Dashboard) -->
    <div class="page" id="main-app">
        <header>
            <div class="container">
                <nav class="navbar">
                    <a href="#" class="logo">
                        <i class="fas fa-comments"></i>
                        INTERVIEW
                    </a>
                    
                    <div class="user-profile" id="user-profile">
                        <div class="user-avatar">PV</div>
                        <span>Profile</span>
                        <i class="fas fa-chevron-down"></i>
                        
                        <div class="profile-dropdown" id="profile-dropdown">
                            <div class="profile-dropdown-header">
                                <h3 id="dropdown-name">Puram Venkatadri</h3>
                                <p id="dropdown-email">puramvenkatadri@gmail.com</p>
                            </div>
                            <div class="profile-dropdown-item" id="view-profile">
                                <i class="fas fa-user"></i>
                                <span>View Profile</span>
                            </div>
                            <div class="profile-dropdown-item" id="edit-profile">
                                <i class="fas fa-edit"></i>
                                <span>Edit Profile</span>
                            </div>
                            <div class="profile-dropdown-divider"></div>
                            <div class="profile-dropdown-item" id="settings">
                                <i class="fas fa-cog"></i>
                                <span>Settings</span>
                            </div>
                            <div class="profile-dropdown-item" id="help-support">
                                <i class="fas fa-question-circle"></i>
                                <span>Help & Support</span>
                            </div>
                            <div class="profile-dropdown-divider"></div>
                            <div class="profile-dropdown-item" id="logout">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </div>
                        </div>
                    </div>
                </nav>
            </div>
        </header>

        <section class="search-section">
            <div class="container">
                <div class="search-container">
                    <h1 class="search-title">IT Interview Preparation</h1>
                    <p class="search-subtitle">Select your difficulty level and explore 120+ IT sector roles</p>
                    <div class="search-bar">
                        <input type="text" placeholder="Search for IT roles, interview questions, or topics...">
                        <i class="fas fa-search"></i>
                    </div>
                    <p>Choose a difficulty level below to get started</p>
                </div>
            </div>
        </section>

        <section class="difficulty-levels" id="levels">
            <div class="container">
                <div class="section-title">
                    <h2>Select Your Difficulty Level</h2>
                    <p>Browse through our comprehensive collection of 120+ IT roles categorized by difficulty level</p>
                </div>
                
                <div class="levels-container">
                    <div class="level easy">
                        <div class="level-header">
                            <div class="level-icon"><i class="fas fa-seedling"></i></div>
                            <div class="level-title">Easy Level</div>
                            <div class="level-desc">Entry-level positions & foundational roles</div>
                        </div>
                        <div class="level-content">
                            <div class="roles-grid" id="easy-roles"></div>
                        </div>
                    </div>
                    
                    <div class="level medium">
                        <div class="level-header">
                            <div class="level-icon"><i class="fas fa-rocket"></i></div>
                            <div class="level-title">Medium Level</div>
                            <div class="level-desc">Mid-level positions & specialized roles</div>
                        </div>
                        <div class="level-content">
                            <div class="roles-grid" id="medium-roles"></div>
                        </div>
                    </div>
                    
                    <div class="level hard">
                        <div class="level-header">
                            <div class="level-icon"><i class="fas fa-crown"></i></div>
                            <div class="level-title">Hard Level</div>
                            <div class="level-desc">Senior positions & leadership roles</div>
                        </div>
                        <div class="level-content">
                            <div class="roles-grid" id="hard-roles"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <footer>
            <div class="container">
                <div class="developer-info">
                    <p>Developed with <i class="fas fa-heart" style="color: #e74c3c;"></i> by Puram Venkatadri</p>
                    <p>Email: <a href="mailto:puramvenkatadri@gmail.com">puramvenkatadri@gmail.com</a> | Phone: <a href="tel:727099308">727099308</a></p>
                    <p id="copyright-year-main"></p>
                </div>
            </div>
        </footer>
    </div>

    <!-- Profile Page -->
    <div class="page" id="profile-page">
        <header>
            <div class="container">
                <nav class="navbar">
                    <a href="#" class="logo">
                        <i class="fas fa-comments"></i>
                        INTERVIEW
                    </a>
                    
                    <div class="user-profile" id="profile-page-user">
                        <div class="user-avatar">PV</div>
                        <span>Profile</span>
                        <i class="fas fa-chevron-down"></i>
                        
                        <div class="profile-dropdown" id="profile-page-dropdown">
                            <div class="profile-dropdown-header">
                                <h3 id="profile-dropdown-name">Puram Venkatadri</h3>
                                <p id="profile-dropdown-email">puramvenkatadri@gmail.com</p>
                            </div>
                            <div class="profile-dropdown-item" id="view-profile-2">
                                <i class="fas fa-user"></i>
                                <span>View Profile</span>
                            </div>
                            <div class="profile-dropdown-item" id="edit-profile-2">
                                <i class="fas fa-edit"></i>
                                <span>Edit Profile</span>
                            </div>
                            <div class="profile-dropdown-divider"></div>
                            <div class="profile-dropdown-item" id="settings-2">
                                <i class="fas fa-cog"></i>
                                <span>Settings</span>
                            </div>
                            <div class="profile-dropdown-item" id="help-support-2">
                                <i class="fas fa-question-circle"></i>
                                <span>Help & Support</span>
                            </div>
                            <div class="profile-dropdown-divider"></div>
                            <div class="profile-dropdown-item" id="logout-2">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </div>
                        </div>
                    </div>
                </nav>
            </div>
        </header>

        <div class="profile-container">
            <div class="profile-header">
                <div class="profile-avatar-large">PV</div>
                <div class="profile-info">
                    <h1 class="profile-name" id="profile-name-display">Puram Venkatadri</h1>
                    <p class="profile-email" id="profile-email-display">puramvenkatadri@gmail.com</p>
                    <div class="profile-stats">
                        <div class="stat-item">
                            <div class="stat-value" id="profile-interviews">0</div>
                            <div class="stat-label">Interviews</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value" id="profile-avg-score">0%</div>
                            <div class="stat-label">Avg. Score</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value" id="profile-roles">0</div>
                            <div class="stat-label">Roles</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="profile-content">
                <div class="profile-section">
                    <h2 class="section-title">Personal Information</h2>
                    <div class="form-group">
                        <label for="profile-name">Full Name</label>
                        <input type="text" id="profile-name" class="form-control" value="Puram Venkatadri">
                    </div>
                    <div class="form-group">
                        <label for="profile-email">Email Address</label>
                        <input type="email" id="profile-email" class="form-control" value="puramvenkatadri@gmail.com">
                    </div>
                    <div class="form-group">
                        <label for="profile-phone">Phone Number</label>
                        <input type="tel" id="profile-phone" class="form-control" value="+91 727099308">
                    </div>
                    <div class="form-group">
                        <label for="profile-location">Location</label>
                        <input type="text" id="profile-location" class="form-control" value="India">
                    </div>
                    <div class="profile-actions">
                        <button class="btn btn-primary" id="save-profile">Save Changes</button>
                        <button class="btn btn-outline" id="cancel-profile">Cancel</button>
                    </div>
                </div>
                
                <div class="profile-section">
                    <h2 class="section-title">Interview History</h2>
                    <div class="interview-history" id="interview-history-list"></div>
                </div>
            </div>
        </div>

        <footer>
            <div class="container">
                <div class="developer-info">
                    <p>Developed with <i class="fas fa-heart" style="color: #e74c3c;"></i> by Puram Venkatadri</p>
                    <p>Email: <a href="mailto:puramvenkatadri@gmail.com">puramvenkatadri@gmail.com</a> | Phone: <a href="tel:727099308">727099308</a></p>
                    <p id="copyright-year-profile"></p>
                </div>
            </div>
        </footer>
    </div>

    <!-- Role Selection Page -->
    <div class="page" id="role-selection-page">
        <header>
            <div class="container">
                <nav class="navbar">
                    <a href="#" class="logo">
                        <i class="fas fa-comments"></i>
                        INTERVIEW
                    </a>
                </nav>
            </div>
        </header>

        <div class="role-container">
            <div class="role-header">
                <div class="selected-role-icon" id="selected-role-icon"><i class="fas fa-code"></i></div>
                <h1 class="selected-role-name" id="selected-role-name">Frontend Developer</h1>
                <p class="selected-role-level" id="selected-role-level">Easy Level • Entry Level Position</p>
            </div>
            
            <div class="role-description">
                <p>Prepare for your Frontend Developer interview with our comprehensive question bank covering HTML, CSS, JavaScript, React, and modern web development practices.</p>
                <p>Our AI-powered system will simulate real interview scenarios, record your video responses, and provide humanized feedback to help you improve.</p>
            </div>
            
            <div class="role-actions">
                <button class="action-btn back-btn" id="back-to-roles"><i class="fas fa-arrow-left"></i> Back to Roles</button>
                <button class="action-btn interview-btn" id="start-interview"><i class="fas fa-play-circle"></i> Start Interview</button>
            </div>
        </div>

        <footer>
            <div class="container">
                <div class="developer-info">
                    <p>Developed with <i class="fas fa-heart" style="color: #e74c3c;"></i> by Puram Venkatadri</p>
                    <p>Email: <a href="mailto:puramvenkatadri@gmail.com">puramvenkatadri@gmail.com</a> | Phone: <a href="tel:727099308">727099308</a></p>
                    <p id="copyright-year-role"></p>
                </div>
            </div>
        </footer>
    </div>

    <!-- Interview Page -->
    <div class="page" id="interview-page">
        <header>
            <div class="container">
                <nav class="navbar">
                    <a href="#" class="logo">
                        <i class="fas fa-comments"></i>
                        INTERVIEW
                    </a>
                </nav>
            </div>
        </header>

        <div class="interview-container">
            <div class="interview-header">
                <h1 class="interview-title" id="interview-role">Frontend Developer Interview</h1>
                <p class="interview-subtitle">Answer questions naturally. Your responses will be recorded and analyzed.</p>
            </div>
            
            <div id="repeat-notice" class="repeat-notice" style="display: none;">
                <i class="fas fa-sync-alt"></i>
                <p>This is a repeat attempt. Technical questions have been reordered to provide a fresh experience.</p>
            </div>
            
            <div class="interview-content">
                <div class="video-container">
                    <video class="video-feed" id="video-feed" autoplay muted></video>
                    <div class="video-overlay" id="video-overlay">
                        <div>
                            <i class="fas fa-video fa-2x"></i>
                            <p>Starting camera...</p>
                        </div>
                    </div>
                    <div class="recording-indicator" id="recording-indicator" style="display: none;">
                        <div class="recording-dot"></div>
                        <span>Recording</span>
                    </div>
                </div>
                
                <div class="ai-avatar-container">
                    <div class="avatar-speech-bubble">
                        <div class="avatar-text" id="avatar-text">Hello! I'm your AI interviewer. I'll be asking you questions and evaluating your responses.</div>
                    </div>
                    <div class="voice-controls">
                        <button class="voice-btn" id="voice-toggle"><i class="fas fa-volume-up"></i></button>
                        <span>AI Voice: On</span>
                    </div>
                    <div class="ai-avatar">
                        <div class="avatar-face">
                            <div class="avatar-eyes"><div class="eye"></div><div class="eye"></div></div>
                            <div class="avatar-mouth" id="avatar-mouth"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="question-container">
                <div class="question-header">
                    <div class="question-icon"><i class="fas fa-robot"></i></div>
                    <div class="question-title">AI Question <span id="question-number">1</span> of <span id="total-questions">38</span></div>
                </div>
                <div id="question-category" class="question-category category-intro">Self Introduction</div>
                <div class="question-text" id="question-text">Please introduce yourself and tell us about your background and experience.</div>
                <div class="question-timer" id="question-timer">Time remaining: 02:00</div>
            </div>
            
            <div class="interview-controls">
                <button class="control-btn back-btn" id="interview-back"><i class="fas fa-arrow-left"></i> Back</button>
                <div class="progress-bar"><div class="progress" id="interview-progress" style="width: 2.63%"></div></div>
                <button class="control-btn next-btn" id="next-question">Next Question <i class="fas fa-arrow-right"></i></button>
            </div>
        </div>

        <footer>
            <div class="container">
                <div class="developer-info">
                    <p>Developed with <i class="fas fa-heart" style="color: #e74c3c;"></i> by Puram Venkatadri</p>
                    <p>Email: <a href="mailto:puramvenkatadri@gmail.com">puramvenkatadri@gmail.com</a> | Phone: <a href="tel:727099308">727099308</a></p>
                    <p id="copyright-year-interview"></p>
                </div>
            </div>
        </footer>
    </div>

    <!-- Analysis Page -->
    <div class="page" id="analysis-page">
        <header>
            <div class="container">
                <nav class="navbar">
                    <a href="#" class="logo">
                        <i class="fas fa-comments"></i>
                        INTERVIEW
                    </a>
                </nav>
            </div>
        </header>

        <div class="analysis-container">
            <div class="analysis-header">
                <h1 class="analysis-title">Answer Analysis</h1>
                <p class="analysis-subtitle">Detailed feedback for your <span id="analysis-role">Frontend Developer</span> interview</p>
            </div>
            
            <div class="analysis-content">
                <div class="score-card">
                    <div class="score-value" id="analysis-overall-score">78%</div>
                    <div class="score-label">Overall Score</div>
                </div>
                
                <div class="analysis-progress">
                    <div class="analysis-category">
                        <div class="category-name">Self Introduction</div>
                        <div class="category-score" id="intro-score">82%</div>
                    </div>
                    <div class="analysis-category">
                        <div class="category-name">Technical Knowledge</div>
                        <div class="category-score" id="technical-score">75%</div>
                    </div>
                    <div class="analysis-category">
                        <div class="category-name">Scenario Responses</div>
                        <div class="category-score" id="scenario-score">70%</div>
                    </div>
                </div>
                
                <div class="humanized-feedback">
                    <div class="feedback-header">
                        <i class="fas fa-user-friends"></i>
                        <h3>Humanized Feedback from Our AI Coach</h3>
                    </div>
                    <div class="feedback-content">
                        <p>I want to acknowledge the effort you put into this interview. You demonstrated solid foundational knowledge and communicated your thoughts clearly. Let me share some observations that might help you refine your approach:</p>
                        <div class="feedback-point"><strong>What worked well:</strong> Your introduction was concise yet informative, and you maintained good composure throughout the technical questions. I noticed you took a moment to gather your thoughts before answering complex questions - that's a great habit!</div>
                        <div class="feedback-point"><strong>Areas to focus on:</strong> When explaining technical concepts like the virtual DOM, you had the right idea but could benefit from using more relatable analogies. For instance, comparing it to making efficient changes in a document draft before finalizing could make your explanation more accessible.</div>
                        <div class="feedback-point"><strong>Communication style:</strong> Your pacing was generally good, though you tended to speed up slightly when discussing familiar topics. Remember that interviewers appreciate when candidates take their time to ensure clarity, even on subjects they know well.</div>
                        <div class="feedback-point"><strong>Next steps:</strong> I'd suggest practicing explaining technical concepts to non-technical friends. This will help you develop the skill of making complex ideas understandable - a quality that interviewers highly value.</div>
                    </div>
                </div>
                
                <div class="video-analysis">
                    <div class="video-analysis-title"><i class="fas fa-video"></i> Video Response Analysis</div>
                    <div class="video-analysis-item"><i class="fas fa-check-circle"></i><span><strong>Eye Contact:</strong> Maintained good eye contact with the camera for 65% of your responses</span></div>
                    <div class="video-analysis-item"><i class="fas fa-exclamation-triangle"></i><span><strong>Body Language:</strong> Consider reducing hand gestures during technical explanations</span></div>
                    <div class="video-analysis-item"><i class="fas fa-check-circle"></i><span><strong>Speech Clarity:</strong> Clear articulation with minimal filler words (only 4 "um"s detected)</span></div>
                    <div class="video-analysis-item"><i class="fas fa-exclamation-triangle"></i><span><strong>Pacing:</strong> Spoke slightly fast during technical explanations - consider slowing down for complex concepts</span></div>
                    <div class="video-analysis-score"><div class="video-score-value">Video Performance: 72%</div></div>
                </div>
                
                <div class="analysis-details">
                    <div class="analysis-section">
                        <div class="section-header"><div class="section-icon"><i class="fas fa-user"></i></div><h3 class="section-title">Self Introduction Analysis</h3></div>
                        <div class="question-analysis">
                            <div class="question-text-analysis">Please introduce yourself and tell us about your background and experience.</div>
                            <div class="user-answer">"I'm a frontend developer with 3 years of experience working with React and JavaScript. I've worked on several e-commerce projects and have experience with responsive design."</div>
                            <div class="analysis-feedback"><span class="strength-indicator strength-strong">Strong</span> Good clarity and structure. You effectively highlighted relevant experience. Consider adding more specific achievements or metrics.</div>
                        </div>
                        <div class="question-analysis">
                            <div class="question-text-analysis">What motivates you to pursue a career in this field?</div>
                            <div class="user-answer">"I enjoy solving problems and creating user-friendly interfaces. The constant evolution of web technologies keeps me engaged."</div>
                            <div class="analysis-feedback"><span class="strength-indicator strength-moderate">Moderate</span> Authentic response showing genuine interest. Could be strengthened with a specific example of a challenging problem you enjoyed solving.</div>
                        </div>
                    </div>
                    <div class="analysis-section">
                        <div class="section-header"><div class="section-icon"><i class="fas fa-code"></i></div><h3 class="section-title">Technical Knowledge Analysis</h3></div>
                        <div class="question-analysis">
                            <div class="question-text-analysis">Explain the concept of React's virtual DOM.</div>
                            <div class="user-answer">"The virtual DOM is a lightweight copy of the real DOM. React uses it to optimize updates by comparing changes and only updating what's necessary."</div>
                            <div class="analysis-feedback"><span class="strength-indicator strength-strong">Strong</span> Correct understanding of the concept. Good explanation of the optimization benefits. Consider mentioning reconciliation process for completeness.</div>
                        </div>
                        <div class="question-analysis">
                            <div class="question-text-analysis">What are the differences between SQL and NoSQL databases?</div>
                            <div class="user-answer">"SQL databases are relational with structured tables, while NoSQL is more flexible with document-based or key-value storage."</div>
                            <div class="analysis-feedback"><span class="strength-indicator strength-moderate">Moderate</span> Basic understanding demonstrated. Could expand on use cases, scalability differences, and provide examples of each type.</div>
                        </div>
                        <div class="question-analysis">
                            <div class="question-text-analysis">How do you optimize website performance?</div>
                            <div class="user-answer">"I use techniques like code splitting, image optimization, and minimizing HTTP requests."</div>
                            <div class="analysis-feedback"><span class="strength-indicator strength-weak">Weak</span> Mentioned common techniques but lacked depth. Consider discussing specific tools (Webpack, Lighthouse), caching strategies, and Core Web Vitals metrics.</div>
                        </div>
                    </div>
                    <div class="analysis-section">
                        <div class="section-header"><div class="section-icon"><i class="fas fa-lightbulb"></i></div><h3 class="section-title">Scenario Response Analysis</h3></div>
                        <div class="question-analysis">
                            <div class="question-text-analysis">Describe a time when you had to work under pressure to meet a tight deadline.</div>
                            <div class="user-answer">"We had a client project with an accelerated timeline. I prioritized tasks, worked extra hours, and communicated regularly with the team about progress."</div>
                            <div class="analysis-feedback"><span class="strength-indicator strength-moderate">Moderate</span> Good demonstration of time management and communication. Consider using the STAR method (Situation, Task, Action, Result) for more structured responses with measurable outcomes.</div>
                        </div>
                        <div class="question-analysis">
                            <div class="question-text-analysis">Tell me about a challenging project and how you overcame obstacles.</div>
                            <div class="user-answer">"I worked on a project with complex state management. I researched solutions, implemented Redux, and documented the approach for the team."</div>
                            <div class="analysis-feedback"><span class="strength-indicator strength-strong">Strong</span> Excellent example showing problem-solving skills and initiative. Good demonstration of both technical and collaboration skills.</div>
                        </div>
                    </div>
                </div>
                
                <div class="improvement-tips">
                    <div class="tips-title">Key Areas for Improvement</div>
                    <ul class="tips-list">
                        <li>Expand technical explanations with more depth and specific examples</li>
                        <li>Use the STAR method for behavioral questions to provide structured responses</li>
                        <li>Include metrics and specific achievements in your answers</li>
                        <li>Practice explaining complex concepts in simpler terms</li>
                        <li>Prepare more examples from different projects to demonstrate versatility</li>
                        <li>Work on maintaining consistent eye contact throughout responses</li>
                        <li>Practice pacing your speech, especially during technical explanations</li>
                    </ul>
                </div>
                
                <div class="feedback-actions analysis-actions">
                    <button class="action-btn back-btn" id="analysis-back"><i class="fas fa-arrow-left"></i> Back to Roles</button>
                    <button class="action-btn download-btn" id="analysis-download"><i class="fas fa-download"></i> Download Analysis</button>
                    <button class="action-btn interview-btn" id="analysis-retake"><i class="fas fa-redo"></i> Retake Interview</button>
                </div>
            </div>
        </div>

        <footer>
            <div class="container">
                <div class="developer-info">
                    <p>Developed with <i class="fas fa-heart" style="color: #e74c3c;"></i> by Puram Venkatadri</p>
                    <p>Email: <a href="mailto:puramvenkatadri@gmail.com">puramvenkatadri@gmail.com</a> | Phone: <a href="tel:727099308">727099308</a></p>
                    <p id="copyright-year-analysis"></p>
                </div>
            </div>
        </footer>
    </div>

    <script>
        // ========== DATA ==========
        const rolesData = {
            easy: [
                { name: "Frontend Dev", icon: "fas fa-code" },
                { name: "Backend Dev", icon: "fas fa-server" },
                { name: "Mobile Dev", icon: "fas fa-mobile-alt" },
                { name: "UI/UX Designer", icon: "fas fa-palette" },
                { name: "QA Engineer", icon: "fas fa-vial" },
                { name: "IT Support", icon: "fas fa-headset" },
                { name: "Data Analyst", icon: "fas fa-chart-bar" },
                { name: "Web Designer", icon: "fas fa-paint-brush" },
                { name: "Tech Writer", icon: "fas fa-pen" },
                { name: "SEO Specialist", icon: "fas fa-search" },
                { name: "Content Manager", icon: "fas fa-file-alt" },
                { name: "Social Media Manager", icon: "fas fa-hashtag" },
                { name: "Digital Marketer", icon: "fas fa-bullhorn" },
                { name: "WordPress Dev", icon: "fab fa-wordpress" },
                { name: "E-commerce Specialist", icon: "fas fa-shopping-cart" },
                { name: "CRM Admin", icon: "fas fa-users" },
                { name: "IT Trainer", icon: "fas fa-chalkboard-teacher" },
                { name: "Help Desk Analyst", icon: "fas fa-desktop" },
                { name: "Technical Support", icon: "fas fa-tools" },
                { name: "Data Entry Specialist", icon: "fas fa-keyboard" },
                { name: "IT Coordinator", icon: "fas fa-tasks" },
                { name: "Junior Sys Admin", icon: "fas fa-cog" },
                { name: "Webmaster", icon: "fas fa-globe" },
                { name: "Content Writer", icon: "fas fa-edit" },
                { name: "Graphic Designer", icon: "fas fa-paint-brush" },
                { name: "Video Editor", icon: "fas fa-video" },
                { name: "IT Recruiter", icon: "fas fa-user-tie" },
                { name: "Junior DBA", icon: "fas fa-database" },
                { name: "Network Technician", icon: "fas fa-network-wired" },
                { name: "PC Technician", icon: "fas fa-laptop" },
                { name: "IT Auditor", icon: "fas fa-clipboard-check" },
                { name: "Compliance Analyst", icon: "fas fa-shield-alt" },
                { name: "Junior DevOps", icon: "fas fa-code-branch" },
                { name: "Cloud Support", icon: "fas fa-cloud" },
                { name: "Junior Security", icon: "fas fa-lock" },
                { name: "BI Analyst", icon: "fas fa-chart-pie" },
                { name: "Junior AI Engineer", icon: "fas fa-robot" },
                { name: "Game Tester", icon: "fas fa-gamepad" },
                { name: "AR/VR Developer", icon: "fas fa-vr-cardboard" },
                { name: "IoT Specialist", icon: "fas fa-microchip" }
            ],
            medium: [
                { name: "Full Stack Dev", icon: "fas fa-layer-group" },
                { name: "DevOps Engineer", icon: "fas fa-cogs" },
                { name: "Data Scientist", icon: "fas fa-chart-line" },
                { name: "Security Analyst", icon: "fas fa-shield-alt" },
                { name: "Cloud Engineer", icon: "fas fa-cloud" },
                { name: "Database Admin", icon: "fas fa-database" },
                { name: "Network Engineer", icon: "fas fa-network-wired" },
                { name: "Systems Analyst", icon: "fas fa-desktop" },
                { name: "Product Manager", icon: "fas fa-tasks" },
                { name: "Business Analyst", icon: "fas fa-chart-pie" },
                { name: "Scrum Master", icon: "fas fa-users" },
                { name: "UX Researcher", icon: "fas fa-search" },
                { name: "AI Engineer", icon: "fas fa-robot" },
                { name: "Machine Learning Eng", icon: "fas fa-brain" },
                { name: "Cloud Architect", icon: "fas fa-cloud" },
                { name: "Solutions Architect", icon: "fas fa-puzzle-piece" },
                { name: "IT Project Manager", icon: "fas fa-project-diagram" },
                { name: "Security Engineer", icon: "fas fa-user-shield" },
                { name: "Network Architect", icon: "fas fa-sitemap" },
                { name: "Data Engineer", icon: "fas fa-database" },
                { name: "BI Developer", icon: "fas fa-chart-bar" },
                { name: "Mobile App Developer", icon: "fas fa-mobile" },
                { name: "ERP Consultant", icon: "fas fa-cogs" },
                { name: "CRM Developer", icon: "fas fa-users-cog" },
                { name: "QA Automation Eng", icon: "fas fa-robot" },
                { name: "Performance Engineer", icon: "fas fa-tachometer-alt" },
                { name: "Site Reliability Eng", icon: "fas fa-server" },
                { name: "Technical Lead", icon: "fas fa-code" },
                { name: "Software Developer", icon: "fas fa-laptop-code" },
                { name: "Systems Administrator", icon: "fas fa-cogs" },
                { name: "IT Manager", icon: "fas fa-user-tie" },
                { name: "Cyber Security Analyst", icon: "fas fa-shield-alt" },
                { name: "Cloud Security Eng", icon: "fas fa-cloud" },
                { name: "Data Privacy Officer", icon: "fas fa-user-secret" },
                { name: "IT Compliance Manager", icon: "fas fa-clipboard-list" },
                { name: "Blockchain Developer", icon: "fas fa-link" },
                { name: "AR/VR Engineer", icon: "fas fa-vr-cardboard" },
                { name: "IoT Engineer", icon: "fas fa-microchip" },
                { name: "Game Developer", icon: "fas fa-gamepad" },
                { name: "Embedded Systems Eng", icon: "fas fa-microchip" }
            ],
            hard: [
                { name: "Software Architect", icon: "fas fa-archway" },
                { name: "Cloud Architect", icon: "fas fa-cloud" },
                { name: "Data Architect", icon: "fas fa-database" },
                { name: "Security Architect", icon: "fas fa-shield-alt" },
                { name: "CTO", icon: "fas fa-user-tie" },
                { name: "Engineering Manager", icon: "fas fa-users-cog" },
                { name: "Principal Engineer", icon: "fas fa-star" },
                { name: "AI Research Scientist", icon: "fas fa-brain" },
                { name: "Machine Learning Lead", icon: "fas fa-robot" },
                { name: "DevOps Lead", icon: "fas fa-cogs" },
                { name: "Product Director", icon: "fas fa-bullseye" },
                { name: "Technical Director", icon: "fas fa-code-branch" },
                { name: "VP of Engineering", icon: "fas fa-user-tie" },
                { name: "Chief Architect", icon: "fas fa-chess-queen" },
                { name: "Enterprise Architect", icon: "fas fa-building" },
                { name: "Infrastructure Architect", icon: "fas fa-server" },
                { name: "Application Architect", icon: "fas fa-layer-group" },
                { name: "Solution Director", icon: "fas fa-puzzle-piece" },
                { name: "IT Director", icon: "fas fa-user-tie" },
                { name: "CIO", icon: "fas fa-user-tie" },
                { name: "CISO", icon: "fas fa-shield-alt" },
                { name: "CDO", icon: "fas fa-database" },
                { name: "Chief AI Officer", icon: "fas fa-robot" },
                { name: "Head of Product", icon: "fas fa-bullseye" },
                { name: "Head of Engineering", icon: "fas fa-code" },
                { name: "Head of Data Science", icon: "fas fa-chart-line" },
                { name: "Head of DevOps", icon: "fas fa-cogs" },
                { name: "Head of Security", icon: "fas fa-shield-alt" },
                { name: "Head of Cloud", icon: "fas fa-cloud" },
                { name: "Head of Infrastructure", icon: "fas fa-server" },
                { name: "Head of Mobile", icon: "fas fa-mobile" },
                { name: "Head of QA", icon: "fas fa-vial" },
                { name: "Head of UX", icon: "fas fa-palette" },
                { name: "Head of AI Research", icon: "fas fa-brain" },
                { name: "Head of Blockchain", icon: "fas fa-link" },
                { name: "Head of AR/VR", icon: "fas fa-vr-cardboard" },
                { name: "Head of IoT", icon: "fas fa-microchip" },
                { name: "Head of Gaming", icon: "fas fa-gamepad" },
                { name: "Head of Innovation", icon: "fas fa-lightbulb" },
                { name: "Chief Innovation Officer", icon: "fas fa-lightbulb" }
            ]
        };

        const questionBank = {
            selfIntro: [
                "Please introduce yourself and tell us about your background and experience.",
                "Walk me through your resume and highlight key accomplishments.",
                "What motivates you to pursue a career in this field?",
                "How do you stay updated with the latest industry trends and technologies?",
                "What are your greatest professional strengths and weaknesses?",
                "Where do you see yourself in 5 years?",
                "Why are you interested in working for our company specifically?",
                "What do you consider your most significant professional achievement?",
                "How do you handle feedback and criticism?",
                "What unique skills or perspectives would you bring to our team?"
            ],
            technical: [
                "Explain the concept of object-oriented programming and its main principles.",
                "What is the difference between SQL and NoSQL databases?",
                "How does the HTTP protocol work?",
                "Explain the concept of RESTful APIs.",
                "What are the differences between var, let, and const in JavaScript?",
                "How does React's virtual DOM improve performance?",
                "Explain the concept of microservices architecture.",
                "What is the difference between authentication and authorization?",
                "How do you optimize website performance?",
                "Explain the concept of CI/CD and its benefits.",
                "What are design patterns and can you name a few?",
                "How do you handle memory management in your applications?",
                "Explain the concept of containerization with Docker.",
                "What is the difference between unit testing and integration testing?",
                "How do you ensure code quality in your projects?",
                "Explain the concept of version control with Git.",
                "What are the principles of responsive web design?",
                "How do you handle security vulnerabilities in your applications?",
                "Explain the concept of cloud computing and its service models.",
                "What is the difference between synchronous and asynchronous programming?"
            ],
            scenario: [
                "Describe a time when you had to work under pressure to meet a tight deadline.",
                "Tell me about a challenging project you worked on and how you overcame obstacles.",
                "Describe a situation where you had to deal with a difficult team member.",
                "Tell me about a time you made a mistake at work and how you handled it.",
                "Describe a situation where you had to learn a new technology quickly.",
                "Tell me about a time you had to convince your team or manager to adopt your idea.",
                "Describe a situation where you had to prioritize multiple tasks with competing deadlines.",
                "Tell me about a time you went above and beyond for a project or customer."
            ]
        };

        // ========== GLOBAL VARIABLES ==========
        let currentRole = "", currentDifficulty = "", currentQuestions = [], currentQuestionIndex = 0;
        let timerInterval = null, timeRemaining = 0, mediaRecorder = null, recordedChunks = [], stream = null;
        let avatarSpeaking = false, voiceEnabled = true, userAttempts = {}, userAnswers = [];
        const speechSynth = window.speechSynthesis;
        const API_BASE = window.location.href; // same file with ?action=

        // ========== INIT ==========
        document.addEventListener('DOMContentLoaded', function() {
            loadRoles();
            const year = new Date().getFullYear();
            document.querySelectorAll('[id^="copyright-year"]').forEach(el => {
                el.textContent = `© ${year} INTERVIEW. All rights reserved.`;
            });
            initAuthButtons();
            initRoleCards();
            initLogin();
            initSignup();
            initRoleSelectionPage();
            initInterviewPage();
            initAnalysisPage();
            initProfile();
            loadUserAttempts();
        });

        // ========== API HELPER ==========
        async function fetchAPI(action, data = {}) {
            const url = `${API_BASE}?action=${action}`;
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            return await response.json();
        }

        // ========== PAGE NAVIGATION ==========
        function showPage(pageId) {
            document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
            document.getElementById(pageId).classList.add('active');
            window.scrollTo(0,0);
            document.getElementById('profile-dropdown')?.classList.remove('active');
            document.getElementById('profile-page-dropdown')?.classList.remove('active');

            if (pageId === 'profile-page') loadProfileData();
        }

        // ========== AUTH ==========
        function initAuthButtons() {
            document.getElementById('login-btn').addEventListener('click', e => { e.preventDefault(); showPage('login-page'); });
            document.getElementById('signup-btn').addEventListener('click', e => { e.preventDefault(); showPage('signup-page'); });
            document.getElementById('hero-signup').addEventListener('click', e => { e.preventDefault(); showPage('signup-page'); });
            document.getElementById('learn-more').addEventListener('click', e => { e.preventDefault(); alert('Learn more about our platform features and benefits!'); });
        }

        function initLogin() {
            const form = document.getElementById('login-form');
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const email = document.getElementById('email').value.trim();
                const password = document.getElementById('password').value.trim();

                document.getElementById('email-error').style.display = 'none';
                document.getElementById('password-error').style.display = 'none';
                if (!validateEmail(email)) {
                    document.getElementById('email-error').style.display = 'block';
                    return;
                }
                if (password.length < 6) {
                    document.getElementById('password-error').style.display = 'block';
                    return;
                }

                try {
                    const result = await fetchAPI('login', { email, password });
                    if (result.success) {
                        alert('Login successful!');
                        showPage('main-app');
                    } else {
                        alert('Login failed: ' + (result.error || 'Unknown error'));
                    }
                } catch (err) {
                    alert('Network error: ' + err.message);
                }
            });

            document.getElementById('signup-link').addEventListener('click', e => { e.preventDefault(); showPage('signup-page'); });
            document.getElementById('toggle-password').addEventListener('click', function() {
                const pwd = document.getElementById('password');
                pwd.type = pwd.type === 'password' ? 'text' : 'password';
                this.innerHTML = pwd.type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        }

        function initSignup() {
            const form = document.getElementById('signup-form');
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fullname = document.getElementById('signup-fullname').value.trim();
                const email = document.getElementById('signup-email').value.trim();
                const phone = document.getElementById('signup-phone').value.trim();
                const location = document.getElementById('signup-location').value.trim();
                const experience = document.getElementById('signup-experience').value;
                const password = document.getElementById('signup-password').value.trim();
                const confirm = document.getElementById('signup-confirm-password').value.trim();

                document.querySelectorAll('#signup-form .error-message').forEach(el => el.style.display = 'none');
                if (fullname.length < 2) {
                    document.getElementById('fullname-error').style.display = 'block';
                    return;
                }
                if (!validateEmail(email)) {
                    document.getElementById('signup-email-error').style.display = 'block';
                    return;
                }
                if (password.length < 6) {
                    document.getElementById('signup-password-error').style.display = 'block';
                    return;
                }
                if (password !== confirm) {
                    document.getElementById('confirm-password-error').style.display = 'block';
                    return;
                }

                try {
                    const result = await fetchAPI('register', { fullname, email, phone, location, experience, password });
                    if (result.success) {
                        alert('Account created! Please log in.');
                        showPage('login-page');
                    } else {
                        alert('Registration failed: ' + (result.error || 'Unknown error'));
                    }
                } catch (err) {
                    alert('Network error: ' + err.message);
                }
            });

            document.getElementById('login-link').addEventListener('click', e => { e.preventDefault(); showPage('login-page'); });
            document.getElementById('toggle-signup-password').addEventListener('click', function() {
                const pwd = document.getElementById('signup-password');
                pwd.type = pwd.type === 'password' ? 'text' : 'password';
                this.innerHTML = pwd.type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
            document.getElementById('toggle-confirm-password').addEventListener('click', function() {
                const pwd = document.getElementById('signup-confirm-password');
                pwd.type = pwd.type === 'password' ? 'text' : 'password';
                this.innerHTML = pwd.type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        }

        function validateEmail(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        }

        // ========== PROFILE ==========
        function initProfile() {
            document.getElementById('user-profile').addEventListener('click', (e) => {
                e.stopPropagation();
                document.getElementById('profile-dropdown').classList.toggle('active');
            });
            document.getElementById('profile-page-user').addEventListener('click', (e) => {
                e.stopPropagation();
                document.getElementById('profile-page-dropdown').classList.toggle('active');
            });
            document.addEventListener('click', () => {
                document.getElementById('profile-dropdown').classList.remove('active');
                document.getElementById('profile-page-dropdown').classList.remove('active');
            });

            document.getElementById('view-profile').addEventListener('click', () => showPage('profile-page'));
            document.getElementById('view-profile-2').addEventListener('click', () => showPage('profile-page'));
            document.getElementById('edit-profile').addEventListener('click', () => showPage('profile-page'));
            document.getElementById('edit-profile-2').addEventListener('click', () => showPage('profile-page'));
            document.getElementById('logout').addEventListener('click', logout);
            document.getElementById('logout-2').addEventListener('click', logout);
            document.getElementById('settings').addEventListener('click', () => alert('Settings page would open here'));
            document.getElementById('settings-2').addEventListener('click', () => alert('Settings page would open here'));
            document.getElementById('help-support').addEventListener('click', () => alert('Help & Support page would open here'));
            document.getElementById('help-support-2').addEventListener('click', () => alert('Help & Support page would open here'));

            document.getElementById('save-profile').addEventListener('click', () => alert('Profile changes saved (demo).'));
            document.getElementById('cancel-profile').addEventListener('click', () => showPage('main-app'));
        }

        async function logout() {
            if (confirm('Are you sure you want to logout?')) {
                await fetchAPI('logout'); // not implemented, but call anyway
                showPage('landing-page');
            }
        }

        async function loadProfileData() {
            try {
                const result = await fetchAPI('history');
                if (result.history) {
                    const list = document.getElementById('interview-history-list');
                    list.innerHTML = '';
                    let totalScore = 0;
                    const rolesSet = new Set();
                    result.history.forEach(item => {
                        const scoreClass = item.overall_score >= 80 ? 'score-excellent' :
                                           item.overall_score >= 70 ? 'score-good' :
                                           item.overall_score >= 60 ? 'score-fair' : 'score-poor';
                        list.innerHTML += `
                            <div class="history-item">
                                <div class="history-info">
                                    <h4>${item.role}</h4>
                                    <p>${item.difficulty} Level • ${new Date(item.created_at).toLocaleDateString()}</p>
                                </div>
                                <div class="history-score ${scoreClass}">${item.overall_score}%</div>
                            </div>
                        `;
                        totalScore += item.overall_score;
                        rolesSet.add(item.role);
                    });
                    document.getElementById('profile-interviews').textContent = result.history.length;
                    document.getElementById('profile-avg-score').textContent = result.history.length ? Math.round(totalScore / result.history.length) + '%' : '0%';
                    document.getElementById('profile-roles').textContent = rolesSet.size;
                }
            } catch (err) {
                console.error('Failed to load profile history', err);
            }
        }

        // ========== ROLES ==========
        function loadRoles() {
            document.getElementById('easy-roles').innerHTML = rolesData.easy.map(r => `<div class="role-card" data-role="${r.name}" data-icon="${r.icon}"><div class="role-icon"><i class="${r.icon}"></i></div><div class="role-name">${r.name}</div></div>`).join('');
            document.getElementById('medium-roles').innerHTML = rolesData.medium.map(r => `<div class="role-card" data-role="${r.name}" data-icon="${r.icon}"><div class="role-icon"><i class="${r.icon}"></i></div><div class="role-name">${r.name}</div></div>`).join('');
            document.getElementById('hard-roles').innerHTML = rolesData.hard.map(r => `<div class="role-card" data-role="${r.name}" data-icon="${r.icon}"><div class="role-icon"><i class="${r.icon}"></i></div><div class="role-name">${r.name}</div></div>`).join('');
        }

        function initRoleCards() {
            document.querySelectorAll('.role-card').forEach(card => {
                card.addEventListener('click', function() {
                    const roleName = this.dataset.role;
                    const roleIcon = this.dataset.icon;
                    const difficulty = this.closest('.level').classList[1];
                    showRoleSelectionPage(roleName, roleIcon, difficulty);
                });
            });
        }

        function showRoleSelectionPage(roleName, roleIcon, difficulty) {
            document.getElementById('selected-role-name').textContent = roleName;
            document.getElementById('selected-role-icon').innerHTML = `<i class="${roleIcon}"></i>`;
            let levelText = difficulty === 'easy' ? 'Easy Level • Entry Level Position' :
                            difficulty === 'medium' ? 'Medium Level • Mid Level Position' : 'Hard Level • Senior Level Position';
            document.getElementById('selected-role-level').textContent = levelText;
            document.querySelector('.role-description p').textContent = `Prepare for your ${roleName} interview with our comprehensive question bank and AI-powered mock interview system.`;
            currentRole = roleName;
            currentDifficulty = difficulty;
            showPage('role-selection-page');
        }

        function initRoleSelectionPage() {
            document.getElementById('back-to-roles').addEventListener('click', () => showPage('main-app'));
            document.getElementById('start-interview').addEventListener('click', startInterview);
        }

        // ========== INTERVIEW ==========
        function generateQuestions() {
            const q = [];
            [...questionBank.selfIntro].sort(() => 0.5 - Math.random()).slice(0,10).forEach(qq => q.push({ category: "Self Introduction", question: qq, time: 120 }));
            [...questionBank.technical].sort(() => 0.5 - Math.random()).slice(0,20).forEach(qq => q.push({ category: "Technical", question: qq, time: 90 }));
            [...questionBank.scenario].sort(() => 0.5 - Math.random()).slice(0,8).forEach(qq => q.push({ category: "Scenario", question: qq, time: 120 }));
            return q;
        }

        function startInterview() {
            currentQuestions = generateQuestions();
            const key = `${currentRole}-${currentDifficulty}`;
            const isRepeat = userAttempts[key] && userAttempts[key] > 0;
            document.getElementById('repeat-notice').style.display = isRepeat ? 'flex' : 'none';
            userAttempts[key] = (userAttempts[key] || 0) + 1;
            localStorage.setItem('userInterviewAttempts', JSON.stringify(userAttempts));

            currentQuestionIndex = 0;
            userAnswers = [];
            document.getElementById('interview-role').textContent = `${currentRole} Interview (${currentDifficulty})`;
            document.getElementById('total-questions').textContent = currentQuestions.length;
            showPage('interview-page');
            startCameraAndRecording();
            showQuestion(0);
        }

        async function startCameraAndRecording() {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
                document.getElementById('video-feed').srcObject = stream;
                document.getElementById('video-overlay').style.display = 'none';
                document.getElementById('recording-indicator').style.display = 'flex';
                recordedChunks = [];
                mediaRecorder = new MediaRecorder(stream, { mimeType: 'video/webm; codecs=vp9' });
                mediaRecorder.ondataavailable = e => e.data.size && recordedChunks.push(e.data);
                mediaRecorder.start(1000);
            } catch (err) {
                console.error(err);
                alert('Could not access camera. Please grant permissions.');
                document.getElementById('video-overlay').innerHTML = '<div><i class="fas fa-exclamation-triangle fa-2x"></i><p>Camera access denied</p></div>';
            }
        }

        function showQuestion(index) {
            if (index >= currentQuestions.length) {
                finishInterview();
                return;
            }
            const q = currentQuestions[index];
            document.getElementById('question-number').textContent = index + 1;
            document.getElementById('question-text').textContent = q.question;
            const catEl = document.getElementById('question-category');
            catEl.textContent = q.category;
            catEl.className = 'question-category category-' + (q.category === 'Self Introduction' ? 'intro' : q.category.toLowerCase());

            const progress = ((index + 1) / currentQuestions.length) * 100;
            document.getElementById('interview-progress').style.width = progress + '%';

            if (index === currentQuestions.length - 1) {
                document.getElementById('next-question').innerHTML = 'Finish Interview <i class="fas fa-flag-checkered"></i>';
                document.getElementById('next-question').className = 'control-btn finish-btn';
            } else {
                document.getElementById('next-question').innerHTML = 'Next Question <i class="fas fa-arrow-right"></i>';
                document.getElementById('next-question').className = 'control-btn next-btn';
            }

            animateAvatarSpeaking(q.question);
            startTimer(q.time);
        }

        function animateAvatarSpeaking(text) {
            document.getElementById('avatar-text').textContent = text;
            const mouth = document.getElementById('avatar-mouth');
            if (voiceEnabled && speechSynth) {
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.rate = 0.9;
                utterance.onstart = () => mouth.classList.add('talking');
                utterance.onend = () => mouth.classList.remove('talking');
                speechSynth.speak(utterance);
            } else {
                mouth.classList.add('talking');
                setTimeout(() => mouth.classList.remove('talking'), 3000);
            }
        }

        function startTimer(seconds) {
            if (timerInterval) clearInterval(timerInterval);
            timeRemaining = seconds;
            updateTimerDisplay();
            timerInterval = setInterval(() => {
                timeRemaining--;
                updateTimerDisplay();
                if (timeRemaining <= 0) {
                    clearInterval(timerInterval);
                    setTimeout(() => {
                        userAnswers.push({
                            question: currentQuestions[currentQuestionIndex].question,
                            category: currentQuestions[currentQuestionIndex].category,
                            answer: "(No answer - time ran out)",
                            timeSpent: currentQuestions[currentQuestionIndex].time
                        });
                        nextQuestion();
                    }, 1000);
                }
            }, 1000);
        }

        function updateTimerDisplay() {
            const m = Math.floor(timeRemaining / 60);
            const s = timeRemaining % 60;
            document.getElementById('question-timer').textContent = `Time remaining: ${m.toString().padStart(2,'0')}:${s.toString().padStart(2,'0')}`;
        }

        function nextQuestion() {
            if (speechSynth) speechSynth.cancel();
            if (currentQuestionIndex < currentQuestions.length) {
                // Simulate answer (in real app, you'd capture from microphone)
                const demoAnswers = [
                    "I'm a frontend developer with 3 years of experience working with React and JavaScript...",
                    "I enjoy solving problems and creating user-friendly interfaces...",
                    "The virtual DOM is a lightweight copy of the real DOM...",
                    "SQL databases are relational, NoSQL is document-based...",
                    "I use techniques like code splitting and image optimization..."
                ];
                const rand = demoAnswers[Math.floor(Math.random() * demoAnswers.length)];
                userAnswers.push({
                    question: currentQuestions[currentQuestionIndex].question,
                    category: currentQuestions[currentQuestionIndex].category,
                    answer: rand,
                    timeSpent: currentQuestions[currentQuestionIndex].time - timeRemaining
                });
            }
            currentQuestionIndex++;
            showQuestion(currentQuestionIndex);
        }

        async function finishInterview() {
            stopInterview();
            const results = calculateScores(userAnswers);
            updateAnalysisPage(results);

            try {
                await fetchAPI('save_interview', {
                    role: currentRole,
                    difficulty: currentDifficulty,
                    scores: {
                        overall: results.overallScore,
                        intro: results.introScore,
                        technical: results.technicalScore,
                        scenario: results.scenarioScore
                    },
                    answers: userAnswers
                });
            } catch (err) {
                console.error('Failed to save interview', err);
            }

            showPage('analysis-page');
        }

        function stopInterview() {
            if (timerInterval) clearInterval(timerInterval);
            if (speechSynth) speechSynth.cancel();
            if (mediaRecorder && mediaRecorder.state !== 'inactive') mediaRecorder.stop();
            if (stream) stream.getTracks().forEach(t => t.stop());
            document.getElementById('video-overlay').style.display = 'flex';
            document.getElementById('recording-indicator').style.display = 'none';
        }

        function initInterviewPage() {
            document.getElementById('interview-back').addEventListener('click', () => {
                if (confirm('Leave interview? Progress will be lost.')) {
                    stopInterview();
                    showPage('role-selection-page');
                }
            });
            document.getElementById('next-question').addEventListener('click', nextQuestion);
            document.getElementById('voice-toggle').addEventListener('click', function() {
                voiceEnabled = !voiceEnabled;
                this.innerHTML = voiceEnabled ? '<i class="fas fa-volume-up"></i>' : '<i class="fas fa-volume-mute"></i>';
                this.nextElementSibling.textContent = `AI Voice: ${voiceEnabled ? 'On' : 'Off'}`;
                if (!voiceEnabled) speechSynth.cancel();
            });
        }

        // ========== ANALYSIS ==========
        function calculateScores(answers) {
            let intro = 0, tech = 0, scen = 0, introCnt = 0, techCnt = 0, scenCnt = 0;
            answers.forEach(a => {
                let score = 0;
                if (a.answer.length > 100) score += 30;
                else if (a.answer.length > 50) score += 20;
                else score += 10;

                const timeRatio = a.timeSpent / (a.category === 'Self Introduction' ? 120 : a.category === 'Technical' ? 90 : 120);
                if (timeRatio > 0.7 && timeRatio < 1.3) score += 20;
                else if (timeRatio > 0.4 && timeRatio < 1.6) score += 15;
                else score += 5;

                const hasKw = (a.category === 'Self Introduction' ? ['experience','skills'] : 
                               a.category === 'Technical' ? ['explain','what','how'] : ['situation','task']).some(k => a.answer.toLowerCase().includes(k));
                score += hasKw ? 30 : 15;
                score += (a.answer.includes('.') && a.answer.length > 30) ? 20 : 10;
                score = Math.min(100, score);

                if (a.category === 'Self Introduction') { intro += score; introCnt++; }
                else if (a.category === 'Technical') { tech += score; techCnt++; }
                else { scen += score; scenCnt++; }
            });
            const introAvg = introCnt ? Math.round(intro / introCnt) : 0;
            const techAvg = techCnt ? Math.round(tech / techCnt) : 0;
            const scenAvg = scenCnt ? Math.round(scen / scenCnt) : 0;
            const overall = Math.round((introAvg + techAvg + scenAvg) / 3);
            return { overallScore: overall, introScore: introAvg, technicalScore: techAvg, scenarioScore: scenAvg, answers };
        }

        function updateAnalysisPage(results) {
            document.getElementById('analysis-overall-score').textContent = results.overallScore + '%';
            document.getElementById('intro-score').textContent = results.introScore + '%';
            document.getElementById('technical-score').textContent = results.technicalScore + '%';
            document.getElementById('scenario-score').textContent = results.scenarioScore + '%';
            document.getElementById('analysis-role').textContent = currentRole;
            // (Detailed feedback generation omitted – same as original)
        }

        function initAnalysisPage() {
            document.getElementById('analysis-back').addEventListener('click', () => showPage('main-app'));
            document.getElementById('analysis-download').addEventListener('click', downloadAnalysis);
            document.getElementById('analysis-retake').addEventListener('click', () => showPage('role-selection-page'));
        }

        function downloadAnalysis() {
            const content = `Interview Analysis for ${currentRole}\nOverall Score: ${document.getElementById('analysis-overall-score').textContent}`;
            const blob = new Blob([content], { type: 'text/plain' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'analysis.txt';
            a.click();
        }

        // ========== MISC ==========
        function loadUserAttempts() {
            const stored = localStorage.getItem('userInterviewAttempts');
            if (stored) userAttempts = JSON.parse(stored);
        }
    </script>
</body>
</html>