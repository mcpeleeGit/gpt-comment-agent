<?php
/**
 * GPT Comment Agent 플러그인 테스트 파일
 * 
 * 이 파일은 플러그인의 기본 기능을 테스트하기 위한 것입니다.
 * 실제 WordPress 환경에서 테스트하세요.
 */

// WordPress 환경 확인
if (!defined('ABSPATH')) {
    echo "이 파일은 WordPress 환경에서 실행해야 합니다.\n";
    exit;
}

// 플러그인 활성화 확인
if (!function_exists('is_plugin_active')) {
    include_once(ABSPATH . 'wp-admin/includes/plugin.php');
}

if (!is_plugin_active('gpt-comment-agent/gpt-comment-agent.php')) {
    echo "GPT Comment Agent 플러그인이 활성화되어 있지 않습니다.\n";
    exit;
}

echo "=== GPT Comment Agent 플러그인 테스트 ===\n\n";

// 1. 플러그인 상태 확인
echo "1. 플러그인 상태 확인:\n";
$enabled = get_option('gpt_comment_agent_enabled', '0');
$api_key = get_option('gpt_comment_agent_openai_api_key', '');
$model = get_option('gpt_comment_agent_model', 'gpt-5-mini');
$tone = get_option('gpt_comment_agent_tone', 'professional');

echo "   - 활성화: " . ($enabled ? '예' : '아니오') . "\n";
echo "   - API Key: " . (!empty($api_key) ? '설정됨' : '설정되지 않음') . "\n";
echo "   - 모델: $model\n";
echo "   - 톤: $tone\n\n";

// 2. REST API 엔드포인트 확인
echo "2. REST API 엔드포인트 확인:\n";
$rest_url = rest_url('gpt-agent/v1/health');
echo "   - 헬스 체크: $rest_url\n";

// 3. 클래스 존재 확인
echo "\n3. 클래스 존재 확인:\n";
$classes = array(
    'GPTCommentAgent\\Admin_Settings',
    'GPTCommentAgent\\Assets',
    'GPTCommentAgent\\REST',
    'GPTCommentAgent\\Context',
    'GPTCommentAgent\\OpenAI',
    'GPTCommentAgent\\Injector'
);

foreach ($classes as $class) {
    $exists = class_exists($class);
    echo "   - $class: " . ($exists ? '존재' : '존재하지 않음') . "\n";
}

// 4. 함수 존재 확인
echo "\n4. 함수 존재 확인:\n";
$functions = array(
    'gpt_comment_agent_init',
    'gpt_comment_agent_activate',
    'gpt_comment_agent_deactivate'
);

foreach ($functions as $function) {
    $exists = function_exists($function);
    echo "   - $function: " . ($exists ? '존재' : '존재하지 않음') . "\n";
}

// 5. 옵션 값 확인
echo "\n5. 옵션 값 확인:\n";
$options = array(
    'gpt_comment_agent_enabled',
    'gpt_comment_agent_openai_api_key',
    'gpt_comment_agent_model',
    'gpt_comment_agent_tone',
    'gpt_comment_agent_max_tokens'
);

foreach ($options as $option) {
    $value = get_option($option, '설정되지 않음');
    if ($option === 'gpt_comment_agent_openai_api_key' && !empty($value)) {
        $value = '설정됨 (값 숨김)';
    }
    echo "   - $option: $value\n";
}

// 6. 현재 사용자 권한 확인
echo "\n6. 현재 사용자 권한 확인:\n";
if (is_user_logged_in()) {
    $user = wp_get_current_user();
    echo "   - 사용자: " . $user->display_name . "\n";
    echo "   - 역할: " . implode(', ', $user->roles) . "\n";
    echo "   - 댓글 작성 권한: " . (current_user_can('edit_posts') ? '있음' : '없음') . "\n";
} else {
    echo "   - 로그인되지 않음\n";
}

// 7. 테마 정보 확인
echo "\n7. 테마 정보 확인:\n";
$theme = wp_get_theme();
echo "   - 테마명: " . $theme->get('Name') . "\n";
echo "   - 버전: " . $theme->get('Version') . "\n";

// 8. 플러그인 디렉토리 확인
echo "\n8. 플러그인 디렉토리 확인:\n";
$plugin_dir = GPT_COMMENT_AGENT_PLUGIN_DIR;
$plugin_url = GPT_COMMENT_AGENT_PLUGIN_URL;
echo "   - 디렉토리: $plugin_dir\n";
echo "   - URL: $plugin_url\n";

// 9. 파일 존재 확인
echo "\n9. 파일 존재 확인:\n";
$files = array(
    'gpt-comment-agent.php',
    'includes/class-admin-settings.php',
    'includes/class-assets.php',
    'includes/class-rest.php',
    'includes/class-context.php',
    'includes/class-openai.php',
    'includes/class-injector.php',
    'includes/helpers.php',
    'assets/admin.css',
    'assets/admin.js',
    'views/popup.php'
);

foreach ($files as $file) {
    $full_path = $plugin_dir . $file;
    $exists = file_exists($full_path);
    echo "   - $file: " . ($exists ? '존재' : '존재하지 않음') . "\n";
}

echo "\n=== 테스트 완료 ===\n";

// 10. 권장사항
echo "\n권장사항:\n";
if (!$enabled) {
    echo "- 플러그인을 활성화하세요.\n";
}
if (empty($api_key)) {
    echo "- OpenAI API Key를 설정하세요.\n";
}
if (!current_user_can('edit_posts')) {
    echo "- 댓글 작성 권한이 있는 계정으로 로그인하세요.\n";
}

echo "\n플러그인을 테스트하려면:\n";
echo "1. 게시글 편집 화면으로 이동\n";
echo "2. 우하단의 'GPT Agent' 버튼 확인\n";
echo "3. 버튼 클릭하여 팝업 열기\n";
echo "4. 프롬프트 입력 후 댓글 생성 테스트\n";
?>
