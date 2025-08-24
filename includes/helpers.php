<?php
namespace GPTCommentAgent;

/**
 * 공통 헬퍼 함수들
 */

/**
 * API Key 암호화
 */
function encrypt_api_key($api_key) {
    if (empty($api_key)) {
        return '';
    }
    
    // 간단한 암호화 (실제 운영에서는 더 강력한 암호화 사용 권장)
    $encrypted = base64_encode($api_key);
    return $encrypted;
}

/**
 * API Key 복호화
 */
function decrypt_api_key($encrypted_key) {
    if (empty($encrypted_key)) {
        return '';
    }
    
    try {
        $decrypted = base64_decode($encrypted_key);
        return $decrypted;
    } catch (Exception $e) {
        return '';
    }
}

/**
 * 안전한 API Key 저장
 */
function save_api_key_safely($api_key) {
    if (empty($api_key)) {
        delete_option('gpt_comment_agent_openai_api_key');
        return true;
    }
    
    $encrypted = encrypt_api_key($api_key);
    return update_option('gpt_comment_agent_openai_api_key', $encrypted);
}

/**
 * 안전한 API Key 조회
 */
function get_api_key_safely() {
    $encrypted = get_option('gpt_comment_agent_openai_api_key', '');
    if (empty($encrypted)) {
        return '';
    }
    
    return decrypt_api_key($encrypted);
}

/**
 * 플러그인 상태 확인
 */
function is_plugin_ready() {
    $enabled = get_option('gpt_comment_agent_enabled', '0');
    $api_key = get_api_key_safely();
    
    return $enabled && !empty($api_key);
}

/**
 * 사용자 권한 확인
 */
function can_use_gpt_agent() {
    if (!is_user_logged_in()) {
        return false;
    }
    
    return current_user_can('edit_posts');
}

/**
 * 게시글 타입 확인
 */
function is_supported_post_type($post_type = null) {
    if (!$post_type) {
        $post_type = get_post_type();
    }
    
    $supported_types = array('post', 'page');
    return in_array($post_type, $supported_types);
}

/**
 * 로그 기록
 */
function log_gpt_activity($action, $data = array()) {
    if (!get_option('gpt_comment_agent_logging_enabled', '0')) {
        return;
    }
    
    $log_entry = array(
        'timestamp' => current_time('mysql'),
        'user_id' => get_current_user_id(),
        'action' => $action,
        'data' => $data,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    );
    
    $logs = get_option('gpt_comment_agent_activity_log', array());
    $logs[] = $log_entry;
    
    // 로그 크기 제한 (최근 1000개만 유지)
    if (count($logs) > 1000) {
        $logs = array_slice($logs, -1000);
    }
    
    update_option('gpt_comment_agent_activity_log', $logs);
}

/**
 * 에러 로그 기록
 */
function log_gpt_error($error_message, $context = array()) {
    $error_data = array(
        'message' => $error_message,
        'context' => $context,
        'backtrace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3)
    );
    
    log_gpt_activity('error', $error_data);
}

/**
 * 성공 로그 기록
 */
function log_gpt_success($action, $data = array()) {
    log_gpt_activity('success_' . $action, $data);
}

/**
 * 사용량 통계 조회
 */
function get_gpt_usage_stats($days = 30) {
    $usage_log = get_option('gpt_comment_agent_usage_log', array());
    $cutoff_date = date('Y-m-d', strtotime("-{$days} days"));
    
    $stats = array(
        'total_requests' => 0,
        'total_tokens' => 0,
        'daily_average' => 0,
        'cost_estimate' => 0,
        'success_rate' => 0,
        'error_count' => 0
    );
    
    $valid_days = 0;
    $success_count = 0;
    
    foreach ($usage_log as $date => $data) {
        if ($date >= $cutoff_date) {
            $stats['total_requests'] += $data['requests'];
            $stats['total_tokens'] += $data['total_tokens'];
            $valid_days++;
            
            if (isset($data['success_count'])) {
                $success_count += $data['success_count'];
            }
        }
    }
    
    if ($valid_days > 0) {
        $stats['daily_average'] = round($stats['total_requests'] / $valid_days, 2);
    }
    
    if ($stats['total_requests'] > 0) {
        $stats['success_rate'] = round(($success_count / $stats['total_requests']) * 100, 2);
        $stats['error_count'] = $stats['total_requests'] - $success_count;
    }
    
            // 비용 추정 (GPT-5-mini 기준)
        $stats['cost_estimate'] = round(($stats['total_tokens'] / 1000) * 0.001, 4);
    
    return $stats;
}

/**
 * 설정 검증
 */
function validate_gpt_settings() {
    $errors = array();
    
    $enabled = get_option('gpt_comment_agent_enabled', '0');
    $api_key = get_api_key_safely();
    $model = get_option('gpt_comment_agent_model', 'gpt-5-mini');
    $max_tokens = get_option('gpt_comment_agent_max_tokens', '150');
    
    if ($enabled && empty($api_key)) {
        $errors[] = '플러그인이 활성화되어 있지만 API Key가 설정되지 않았습니다.';
    }
    
    if (!empty($api_key) && !preg_match('/^sk-[\w-]{32,}$|^sk-proj-[\w-]{32,}$/', $api_key)) {
        $errors[] = 'API Key 형식이 올바르지 않습니다.';
    }
    
    $valid_models = array('gpt-5', 'gpt-5-mini', 'gpt-5-nano');
    if (!in_array($model, $valid_models)) {
        $errors[] = '지원하지 않는 GPT 모델입니다.';
    }
    
    if ($max_tokens < 50 || $max_tokens > 500) {
        $errors[] = '최대 토큰 수는 50-500 사이여야 합니다.';
    }
    
    return $errors;
}

/**
 * 플러그인 상태 요약
 */
function get_plugin_status_summary() {
    $status = array(
        'enabled' => get_option('gpt_comment_agent_enabled', '0'),
        'api_key_configured' => !empty(get_api_key_safely()),
        'model' => get_option('gpt_comment_agent_model', 'gpt-5-mini'),
        'tone' => get_option('gpt_comment_agent_tone', 'professional'),
        'max_tokens' => get_option('gpt_comment_agent_max_tokens', '150'),
        'validation_errors' => validate_gpt_settings(),
        'usage_stats' => get_gpt_usage_stats(7) // 최근 7일
    );
    
    $status['ready'] = $status['enabled'] && $status['api_key_configured'] && empty($status['validation_errors']);
    
    return $status;
}

/**
 * 보안 nonce 생성
 */
function create_gpt_nonce($action = 'gpt_comment_agent') {
    return wp_create_nonce($action);
}

/**
 * 보안 nonce 검증
 */
function verify_gpt_nonce($nonce, $action = 'gpt_comment_agent') {
    return wp_verify_nonce($nonce, $action);
}

/**
 * 디버그 모드 확인
 */
function is_gpt_debug_mode() {
    return defined('WP_DEBUG') && WP_DEBUG;
}

/**
 * 디버그 로그 기록
 */
function gpt_debug_log($message, $data = null) {
    if (!is_gpt_debug_mode()) {
        return;
    }
    
    $log_message = '[GPT Comment Agent] ' . $message;
    if ($data !== null) {
        $log_message .= ' - ' . json_encode($data);
    }
    
    error_log($log_message);
}
