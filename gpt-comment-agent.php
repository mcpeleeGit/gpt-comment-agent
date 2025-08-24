<?php
/**
 * Plugin Name: GPT Comment Agent
 * Plugin URI: https://github.com/your-username/gpt-comment-agent
 * Description: GPT를 활용하여 게시물 내용을 바탕으로 댓글 초안을 자동 생성하고 댓글창에 주입하는 플러그인
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: gpt-comment-agent
 * Domain Path: /languages
 */

// 직접 접근 방지
if (!defined('ABSPATH')) {
    exit;
}

// 플러그인 상수 정의
define('GPT_COMMENT_AGENT_VERSION', '1.0.0');
define('GPT_COMMENT_AGENT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GPT_COMMENT_AGENT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GPT_COMMENT_AGENT_PLUGIN_BASENAME', plugin_basename(__FILE__));

// 자동로더 함수
function gpt_comment_agent_autoloader($class) {
    $prefix = 'GPTCommentAgent\\';
    $base_dir = GPT_COMMENT_AGENT_PLUGIN_DIR . 'includes/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . 'class-' . str_replace('\\', '/', strtolower(str_replace('_', '-', $relative_class))) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
}

// 자동로더 등록
spl_autoload_register('gpt_comment_agent_autoloader');

// 플러그인 초기화
function gpt_comment_agent_init() {
    // 관리자 설정 페이지 초기화
    if (is_admin()) {
        new GPTCommentAgent\Admin_Settings();
    }
    
    // REST API 엔드포인트 초기화
    new GPTCommentAgent\REST();
    
    // 에셋 로딩 초기화
    new GPTCommentAgent\Assets();
    
    // 컨텍스트 수집 클래스 초기화
    new GPTCommentAgent\Context();
    
    // OpenAI API 래퍼 클래스 초기화
    new GPTCommentAgent\OpenAI();
    
    // 댓글 주입 헬퍼 클래스 초기화
    new GPTCommentAgent\Injector();
}

// AJAX 액션 등록
add_action('wp_ajax_gpt_generate_comment', 'gpt_comment_agent_generate_comment');
add_action('wp_ajax_nopriv_gpt_generate_comment', 'gpt_comment_agent_generate_comment');
add_action('wp_ajax_gpt_get_post_context', 'gpt_comment_agent_get_post_context');
add_action('wp_ajax_nopriv_gpt_get_post_context', 'gpt_comment_agent_get_post_context');

// AJAX 핸들러 함수
function gpt_comment_agent_generate_comment() {
    try {
        // 디버그 로그
        error_log('GPT Comment Agent: generate_comment 함수 시작');
        
        // POST 데이터 확인
        error_log('POST 데이터: ' . print_r($_POST, true));
        
        // 보안 검증
        if (!wp_verify_nonce($_POST['nonce'], 'gpt_comment_agent_nonce')) {
            error_log('GPT Comment Agent: nonce 검증 실패');
            wp_send_json_error('보안 검증 실패');
        }
        
        // 권한 확인
        if (!current_user_can('edit_posts')) {
            error_log('GPT Comment Agent: 권한 없음');
            wp_send_json_error('권한이 없습니다');
        }
        
        $post_id = intval($_POST['post_id']);
        $prompt = sanitize_textarea_field($_POST['prompt']);
        $tone = sanitize_text_field($_POST['tone']);
        
        error_log('GPT Comment Agent: post_id=' . $post_id . ', prompt=' . $prompt . ', tone=' . $tone);
        
        if (empty($prompt)) {
            wp_send_json_error('프롬프트를 입력해주세요.');
        }
        
        if (empty($post_id)) {
            wp_send_json_error('게시글 ID가 필요합니다.');
        }
        
        // 게시글 존재 확인
        $post = get_post($post_id);
        if (!$post) {
            wp_send_json_error('게시글을 찾을 수 없습니다.');
        }
        
        error_log('GPT Comment Agent: 게시글 확인 완료');
        
        // 컨텍스트 수집
        $context = new GPTCommentAgent\Context();
        $post_context = $context->get_post_context($post_id);
        
        error_log('GPT Comment Agent: 컨텍스트 수집 완료');
        
        // OpenAI API 호출
        $openai = new GPTCommentAgent\OpenAI();
        $result = $openai->generate_comment($post_context, $prompt, $tone);
        
        if (is_wp_error($result)) {
            error_log('GPT Comment Agent: OpenAI API 오류 - ' . $result->get_error_message());
            wp_send_json_error($result->get_error_message());
        }
        
        error_log('GPT Comment Agent: 댓글 생성 성공');
        
        wp_send_json_success(array(
            'comment' => $result,
            'context' => $post_context
        ));
        
    } catch (Exception $e) {
        error_log('GPT Comment Agent: 예외 발생 - ' . $e->getMessage());
        error_log('GPT Comment Agent: 스택 트레이스 - ' . $e->getTraceAsString());
        wp_send_json_error('서버 오류가 발생했습니다: ' . $e->getMessage());
    }
}

// 게시글 컨텍스트 조회 AJAX 핸들러
function gpt_comment_agent_get_post_context() {
    try {
        // 디버그 로그
        error_log('GPT Comment Agent: get_post_context 함수 시작');
        
        // POST 데이터 확인
        error_log('POST 데이터: ' . print_r($_POST, true));
        
        // 보안 검증
        if (!wp_verify_nonce($_POST['nonce'], 'gpt_comment_agent_nonce')) {
            error_log('GPT Comment Agent: nonce 검증 실패');
            wp_send_json_error('보안 검증 실패');
        }
        
        $post_id = intval($_POST['post_id']);
        
        error_log('GPT Comment Agent: post_id=' . $post_id);
        
        if (empty($post_id)) {
            wp_send_json_error('게시글 ID가 필요합니다.');
        }
        
        // 게시글 존재 확인
        $post = get_post($post_id);
        if (!$post) {
            wp_send_json_error('게시글을 찾을 수 없습니다.');
        }
        
        error_log('GPT Comment Agent: 게시글 확인 완료');
        
        // 컨텍스트 수집
        $context = new GPTCommentAgent\Context();
        $post_context = $context->get_post_context($post_id);
        
        error_log('GPT Comment Agent: 컨텍스트 수집 완료');
        
        wp_send_json_success($post_context);
        
    } catch (Exception $e) {
        error_log('GPT Comment Agent: 예외 발생 - ' . $e->getMessage());
        error_log('GPT Comment Agent: 스택 트레이스 - ' . $e->getTraceAsString());
        wp_send_json_error('서버 오류가 발생했습니다: ' . $e->getMessage());
    }
}

// WordPress 초기화 후 플러그인 로드
add_action('init', 'gpt_comment_agent_init');

// 플러그인 활성화 시 실행
register_activation_hook(__FILE__, 'gpt_comment_agent_activate');
function gpt_comment_agent_activate() {
    // 기본 옵션 설정
    add_option('gpt_comment_agent_enabled', '0');
    add_option('gpt_comment_agent_openai_api_key', '');
    add_option('gpt_comment_agent_model', 'gpt-5-mini');
    add_option('gpt_comment_agent_tone', 'professional');
    add_option('gpt_comment_agent_max_tokens', '150');
    
    // 플러그인 버전 저장
    update_option('gpt_comment_agent_version', GPT_COMMENT_AGENT_VERSION);
}

// 플러그인 비활성화 시 실행
register_deactivation_hook(__FILE__, 'gpt_comment_agent_deactivate');
function gpt_comment_agent_deactivate() {
    // 임시 데이터 정리
    delete_transient('gpt_comment_agent_cache');
}

// 플러그인 제거 시 실행
register_uninstall_hook(__FILE__, 'gpt_comment_agent_uninstall');
function gpt_comment_agent_uninstall() {
    // 모든 옵션 삭제
    delete_option('gpt_comment_agent_enabled');
    delete_option('gpt_comment_agent_openai_api_key');
    delete_option('gpt_comment_agent_model');
    delete_option('gpt_comment_agent_tone');
    delete_option('gpt_comment_agent_max_tokens');
    delete_option('gpt_comment_agent_version');
}
