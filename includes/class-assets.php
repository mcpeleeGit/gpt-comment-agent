<?php
namespace GPTCommentAgent;

class Assets {
    
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_footer', array($this, 'render_floating_button'));
        add_action('wp_footer', array($this, 'render_popup_template'));
    }
    
    /**
     * 프론트엔드 에셋 로딩
     */
    public function enqueue_frontend_assets() {
        // 플러그인이 비활성화되어 있으면 로딩하지 않음
        if (!get_option('gpt_comment_agent_enabled', '0')) {
            return;
        }
        
        // API Key가 없으면 로딩하지 않음
        if (empty(get_option('gpt_comment_agent_openai_api_key', ''))) {
            return;
        }
        
        // 단일 포스트나 페이지에서만 로딩
        if (!is_singular()) {
            return;
        }
        
        wp_enqueue_style(
            'gpt-comment-agent-frontend',
            GPT_COMMENT_AGENT_PLUGIN_URL . 'assets/admin.css',
            array(),
            GPT_COMMENT_AGENT_VERSION
        );
        
        wp_enqueue_script(
            'gpt-comment-agent-frontend',
            GPT_COMMENT_AGENT_PLUGIN_URL . 'assets/admin.js',
            array('jquery'),
            GPT_COMMENT_AGENT_VERSION,
            true
        );
        
        // JavaScript에 필요한 데이터 전달
        wp_localize_script('gpt-comment-agent-frontend', 'gptCommentAgent', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'restUrl' => rest_url('gpt-agent/v1/'),
            'nonce' => wp_create_nonce('gpt_comment_agent_nonce'),
            'ajaxNonce' => wp_create_nonce('gpt_comment_agent_nonce'),
            'postId' => get_the_ID(),
            'postTitle' => get_the_title(),
            'strings' => array(
                'loading' => '로딩 중...',
                'error' => '오류가 발생했습니다.',
                'success' => '댓글이 생성되었습니다.',
                'insertComment' => '댓글창에 넣기',
                'close' => '닫기',
                'generate' => '생성하기'
            )
        ));
    }
    
    /**
     * 관리자 에셋 로딩
     */
    public function enqueue_admin_assets($hook) {
        // 설정 페이지에서만 로딩
        if ($hook !== 'settings_page_gpt-comment-agent') {
            return;
        }
        
        wp_enqueue_style(
            'gpt-comment-agent-admin',
            GPT_COMMENT_AGENT_PLUGIN_URL . 'assets/admin.css',
            array(),
            GPT_COMMENT_AGENT_VERSION
        );
        
        wp_enqueue_script(
            'gpt-comment-agent-admin',
            GPT_COMMENT_AGENT_PLUGIN_URL . 'assets/admin.js',
            array('jquery'),
            GPT_COMMENT_AGENT_VERSION,
            true
        );
    }
    
    /**
     * 플로팅 버튼 렌더링
     */
    public function render_floating_button() {
        // 플러그인이 비활성화되어 있으면 표시하지 않음
        if (!get_option('gpt_comment_agent_enabled', '0')) {
            return;
        }
        
        // API Key가 없으면 표시하지 않음
        if (empty(get_option('gpt_comment_agent_openai_api_key', ''))) {
            return;
        }
        
        // 단일 포스트나 페이지에서만 표시
        if (!is_singular()) {
            return;
        }
        
        // 로그인한 사용자만 표시 (관리자, 에디터, 작성자)
        if (!current_user_can('edit_posts')) {
            return;
        }
        
        ?>
        <div id="gpt-comment-agent-floating" class="gpt-comment-agent-floating">
            <button type="button" class="gpt-agent-btn" id="gpt-agent-trigger">
                <span class="gpt-agent-icon">🤖</span>
                <span class="gpt-agent-text">GPT Agent</span>
            </button>
        </div>
        <?php
    }
    
    /**
     * 팝업 템플릿 렌더링
     */
    public function render_popup_template() {
        // 플러그인이 비활성화되어 있으면 표시하지 않음
        if (!get_option('gpt_comment_agent_enabled', '0')) {
            return;
        }
        
        // API Key가 없으면 표시하지 않음
        if (empty(get_option('gpt_comment_agent_openai_api_key', ''))) {
            return;
        }
        
        // 단일 포스트나 페이지에서만 표시
        if (!is_singular()) {
            return;
        }
        
        // 로그인한 사용자만 표시
        if (!current_user_can('edit_posts')) {
            return;
        }
        
        ?>
        <div id="gpt-comment-agent-popup" class="gpt-comment-agent-popup" style="display: none;">
            <div class="gpt-popup-overlay"></div>
            <div class="gpt-popup-container">
                <div class="gpt-popup-header">
                    <h3>GPT Comment Agent</h3>
                    <button type="button" class="gpt-popup-close" id="gpt-popup-close">&times;</button>
                </div>
                
                <div class="gpt-popup-content">
                    <div class="gpt-context-panel">
                        <h4>게시글 정보</h4>
                        <div class="gpt-post-info">
                            <div class="gpt-post-title">
                                <strong>제목:</strong> <span id="gpt-post-title"></span>
                            </div>
                            <div class="gpt-post-category">
                                <strong>카테고리:</strong> <span id="gpt-post-category"></span>
                            </div>
                            <div class="gpt-post-tags">
                                <strong>태그:</strong> <span id="gpt-post-tags"></span>
                            </div>
                            <div class="gpt-post-excerpt">
                                <strong>요약:</strong> <span id="gpt-post-excerpt"></span>
                            </div>
                        </div>
                        
                        <h4>최근 댓글</h4>
                        <div class="gpt-recent-comments" id="gpt-recent-comments">
                            <div class="gpt-loading">로딩 중...</div>
                        </div>
                    </div>
                    
                    <div class="gpt-chat-panel">
                        <div class="gpt-prompt-templates">
                            <h4>프롬프트 템플릿</h4>
                            <div class="gpt-template-buttons">
                                <button type="button" class="gpt-template-btn" data-template="summary">독자가 이해하기 쉽게 3문장 요약 코멘트</button>
                                <button type="button" class="gpt-template-btn" data-template="professional">정중한 톤의 운영자 답글</button>
                                <button type="button" class="gpt-template-btn" data-template="friendly">친근한 톤의 댓글</button>
                                <button type="button" class="gpt-template-btn" data-template="question">질문에 대한 답변</button>
                            </div>
                        </div>
                        
                        <div class="gpt-chat-input">
                            <textarea id="gpt-user-input" placeholder="원하는 댓글 스타일이나 내용을 입력하세요..."></textarea>
                            <button type="button" id="gpt-generate-btn" class="gpt-generate-btn">생성하기</button>
                        </div>
                        
                        <div class="gpt-chat-response">
                            <div id="gpt-response-content" class="gpt-response-content" style="display: none;">
                                <h4>생성된 댓글 (편집 가능)</h4>
                                <textarea 
                                    id="gpt-response-text" 
                                    class="gpt-response-textarea"
                                    placeholder="생성된 댓글이 여기에 표시됩니다. 필요에 따라 편집하세요..."
                                    rows="6"
                                ></textarea>
                                <div class="gpt-response-actions">
                                    <button type="button" id="gpt-insert-btn" class="gpt-insert-btn">
                                        댓글창에 넣기
                                    </button>
                                    <small class="gpt-edit-note">💡 위 텍스트를 편집한 후 '댓글창에 넣기' 버튼을 클릭하세요</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
