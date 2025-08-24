<?php
namespace GPTCommentAgent;

class REST {
    
    public function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }
    
    /**
     * REST API 라우트 등록
     */
    public function register_routes() {
        register_rest_route('gpt-agent/v1', '/context/(?P<post_id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_post_context'),
            'permission_callback' => array($this, 'check_permissions'),
            'args' => array(
                'post_id' => array(
                    'validate_callback' => function($param) {
                        return is_numeric($param);
                    }
                )
            )
        ));
        
        register_rest_route('gpt-agent/v1', '/generate', array(
            'methods' => 'POST',
            'callback' => array($this, 'generate_comment'),
            'permission_callback' => array($this, 'check_permissions'),
            'args' => array(
                'post_id' => array(
                    'required' => true,
                    'validate_callback' => function($param) {
                        return is_numeric($param);
                    }
                ),
                'prompt' => array(
                    'required' => true,
                    'sanitize_callback' => 'sanitize_textarea_field'
                ),
                'tone' => array(
                    'required' => false,
                    'sanitize_callback' => 'sanitize_text_field'
                )
            )
        ));
        
        register_rest_route('gpt-agent/v1', '/health', array(
            'methods' => 'GET',
            'callback' => array($this, 'health_check'),
            'permission_callback' => '__return_true'
        ));
    }
    
    /**
     * 권한 확인
     */
    public function check_permissions() {
        // 로그인한 사용자만 접근 가능
        if (!is_user_logged_in()) {
            return false;
        }
        
        // 댓글 작성 권한이 있는 사용자만 접근 가능
        return current_user_can('edit_posts');
    }
    
    /**
     * 게시글 컨텍스트 조회
     */
    public function get_post_context($request) {
        $post_id = intval($request['post_id']);
        
        // 게시글 존재 확인
        $post = get_post($post_id);
        if (!$post) {
            return new \WP_Error('post_not_found', '게시글을 찾을 수 없습니다.', array('status' => 404));
        }
        
        // 컨텍스트 수집
        $context = new Context();
        $post_context = $context->get_post_context($post_id);
        
        return rest_ensure_response($post_context);
    }
    
    /**
     * 댓글 생성
     */
    public function generate_comment($request) {
        $post_id = intval($request['post_id']);
        $prompt = $request['prompt'];
        $tone = $request['tone'] ?: get_option('gpt_comment_agent_tone', 'professional');
        
        // 게시글 존재 확인
        $post = get_post($post_id);
        if (!$post) {
            return new \WP_Error('post_not_found', '게시글을 찾을 수 없습니다.', array('status' => 404));
        }
        
        // API Key 확인
        $api_key = get_option('gpt_comment_agent_openai_api_key', '');
        if (empty($api_key)) {
            return new \WP_Error('api_key_missing', 'OpenAI API Key가 설정되지 않았습니다.', array('status' => 400));
        }
        
        // 컨텍스트 수집
        $context = new Context();
        $post_context = $context->get_post_context($post_id);
        
        // OpenAI API 호출
        $openai = new OpenAI();
        $result = $openai->generate_comment($post_context, $prompt, $tone);
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        return rest_ensure_response(array(
            'success' => true,
            'comment' => $result,
            'context' => $post_context
        ));
    }
    
    /**
     * 헬스 체크
     */
    public function health_check() {
        $api_key = get_option('gpt_comment_agent_openai_api_key', '');
        $enabled = get_option('gpt_comment_agent_enabled', '0');
        
        return rest_ensure_response(array(
            'status' => 'ok',
            'plugin_enabled' => (bool) $enabled,
            'api_key_configured' => !empty($api_key),
            'version' => GPT_COMMENT_AGENT_VERSION
        ));
    }
}
