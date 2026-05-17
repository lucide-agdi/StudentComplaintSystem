<?php
// includes/helpers.php

// Function to log activity
function logActivity($pdo, $user_id, $action, $ip_address) {
    $stmt = $pdo->prepare("INSERT INTO activities_logs (user_id, action, ip_address) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $action, $ip_address]);
}

// Function to create a notification
function createNotification($pdo, $user_id, $type, $reference_id, $message) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, reference_id, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $type, $reference_id, $message]);
}

// Function to classify complaint using Flask API
function classifyComplaint($text) {
    $url = 'http://localhost:3000';
    $data = json_encode(['query' => $text]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode == 200 && $response) {
        $result = json_decode($response, true);
        if (isset($result['category'])) {
            if (!isset($result['confidence'])) {
                $result['confidence'] = 1.0; // The new Node API does not return confidence
            }
            return $result;
        }
    }
    
    // Fallback if API fails
    return [
        'category' => 'other',
        'urgency' => 'medium',
        'confidence' => 0.0
    ];
}

function getUrgencyColor($level) {
    switch(strtolower($level)) {
        case 'critical':
            return 'bg-purple-100 text-purple-800 border-purple-200';
        case 'high':
            return 'bg-red-100 text-red-800 border-red-200';
        case 'medium':
            return 'bg-yellow-100 text-yellow-800 border-yellow-200';
        case 'low':
            return 'bg-green-100 text-green-800 border-green-200';
        default:
            return 'bg-gray-100 text-gray-800 border-gray-200';
    }
}

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>
